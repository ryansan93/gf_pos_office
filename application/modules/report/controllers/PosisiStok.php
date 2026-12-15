<?php defined('BASEPATH') OR exit('No direct script access allowed');

class PosisiStok extends Public_Controller {

    private $pathView = 'report/posisi_stok/';
    private $url;
    private $hakAkses;

    function __construct()
    {
        parent::__construct();
        $this->url = $this->current_base_uri;
        $this->hakAkses = hakAkses($this->url);
    }

    /**************************************************************************************
     * PUBLIC FUNCTIONS
     **************************************************************************************/
    /**
     * Default
     */
    public function index()
    {
        if ( $this->hakAkses['a_view'] == 1 ) {
            $this->add_external_js(
                array(
                    "assets/select2/js/select2.min.js",
                    'assets/report/posisi_stok/js/posisi-stok.js'
                )
            );
            $this->add_external_css(
                array(
                    "assets/select2/css/select2.min.css",
                    'assets/report/posisi_stok/css/posisi-stok.css'
                )
            );
            $data = $this->includes;

            $content['report'] = $this->load->view($this->pathView . 'report', null, TRUE);
            $content['gudang'] = $this->getGudang();
            $content['item'] = $this->getItem();
            $content['group_item'] = $this->getGroupItem();

            $content['akses'] = $this->hakAkses;

            $data['title_menu'] = 'Laporan Posisi Stok';
            $data['view'] = $this->load->view($this->pathView . 'index', $content, TRUE);

            $this->load->view($this->template, $data);
        } else {
            showErrorAkses();
        }
    }

    public function getGudang()
    {
        $m_gdg = new \Model\Storage\Gudang_model();
        $d_gdg = $m_gdg->orderBy('nama', 'asc')->get();

        $data = null;
        if ( $d_gdg->count() > 0 ) {
            $data = $d_gdg->toArray();
        }

        return $data;
    }

    public function getItem()
    {
        $m_item = new \Model\Storage\Item_model();
        $d_item = $m_item->with(['group'])->orderBy('nama', 'asc')->get();

        $data_item = null;
        if ( $d_item->count() > 0 ) {
            $data_item = $d_item->toArray();
        }

        return $data_item;
    }

    public function getGroupItem()
    {
        $m_gi = new \Model\Storage\GroupItem_model();
        $d_gi = $m_gi->orderBy('nama', 'asc')->get();

        $data_gi = null;
        if ( $d_gi->count() > 0 ) {
            $data_gi = $d_gi->toArray();
        }

        return $data_gi;
    }

    public function getLists()
    {
        $params = $this->input->post('params');

        try {
            $tgl_stok_opname = $this->config->item('tgl_stok_opname');

            $start_date = $params['start_date'];
            $end_date = $params['end_date'];
            $gudang = $params['gudang'];
            $item = $params['item'];
            $group_item = $params['group_item'];

            // $m_stokt = new \Model\Storage\StokTanggal_model();
            // $d_stokt = $m_stokt->whereBetween('tanggal', [$start_date, $end_date])->where('gudang_kode', $gudang)->with(['gudang'])->orderBy('tanggal', 'asc')->get();

            // $data = null;
            // if ( $d_stokt->count() > 0 ) {
            //     $data = $d_stokt->toArray();
            // }

            // $mappingDataReport = $this->mappingDataReport( $data, $item, $gudang, $group_item );

            $mappingDataReport = $this->mappingDataReportNew($start_date, $end_date, $gudang, $item, $group_item);
            
            // cetak_r( $mappingDataReport, 1 );

            $content_report['data'] = $mappingDataReport;
            $html_report = $this->load->view($this->pathView . 'list', $content_report, TRUE);

            $list_html = array(
                'list_report' => $html_report
            );

            $this->result['status'] = 1;
            $this->result['content'] = $list_html;
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    /**
     * Harga terakhir (harga > 0) tiap item di gudang sampai tanggal tertentu.
     * $pasangan : array( array(item_kode, tanggal), ... )
     * Hasil     : array( 'item_kode|tanggal' => harga ), pasangan tanpa harga tidak ikut.
     */
    private function getHargaTerakhir($gudang, $pasangan) {
        $hasil = array();
        if ( empty($pasangan) ) {
            return $hasil;
        }

        $kutip = function ($list) {
            return "'".implode("','", array_map(function ($x) { return str_replace("'", "''", $x); }, $list))."'";
        };

        $item = array();
        $tanggal = array();
        foreach ($pasangan as $v_pasangan) {
            $item[ $v_pasangan[0] ] = $v_pasangan[0];
            $tanggal[ $v_pasangan[1] ] = $v_pasangan[1];
        }

        // 1) Harga yang tercatat langsung pada posisi stok di tanggal tersebut (kasus terbanyak)
        $m_conf = new \Model\Storage\Conf();
        $d_langsung = $m_conf->hydrateRaw(
            "
                select st.tanggal, sh.item_kode, sh.harga
                from stok_harga sh
                join
                    stok_tanggal st
                    on
                        sh.id_header = st.id
                where
                    st.gudang_kode = ? and
                    st.tanggal in (".$kutip($tanggal).") and
                    sh.harga > 0
                order by
                    sh.id asc
            ",
            array($gudang)
        );
        foreach ($d_langsung->toArray() as $v_harga) {
            $key = $v_harga['item_kode'].'|'.substr($v_harga['tanggal'], 0, 10);
            if ( isset($pasangan[ $key ]) && !isset($hasil[ $key ]) ) {
                $hasil[ $key ] = $v_harga['harga'];
            }
        }

        // 2) Sisanya: cari harga di tanggal sebelumnya, hanya untuk item yang memang pernah punya harga
        $sisa = array();
        foreach ($pasangan as $key => $v_pasangan) {
            if ( !isset($hasil[ $key ]) ) {
                $sisa[ $key ] = $v_pasangan;
            }
        }

        if ( !empty($sisa) ) {
            $item_sisa = array();
            foreach ($sisa as $v_sisa) {
                $item_sisa[ $v_sisa[0] ] = $v_sisa[0];
            }

            $m_conf = new \Model\Storage\Conf();
            $d_awal = $m_conf->hydrateRaw(
                "
                    select sh.item_kode, min(st.tanggal) as tgl_awal
                    from stok_harga sh
                    join
                        stok_tanggal st
                        on
                            sh.id_header = st.id
                    where
                        st.gudang_kode = ? and
                        sh.harga > 0 and
                        sh.item_kode in (".$kutip($item_sisa).")
                    group by
                        sh.item_kode
                ",
                array($gudang)
            );
            $tgl_awal = array();
            foreach ($d_awal->toArray() as $v_awal) {
                $tgl_awal[ $v_awal['item_kode'] ] = substr($v_awal['tgl_awal'], 0, 10);
            }

            $cari = array();
            foreach ($sisa as $key => $v_sisa) {
                if ( isset($tgl_awal[ $v_sisa[0] ]) && $tgl_awal[ $v_sisa[0] ] <= $v_sisa[1] ) {
                    $cari[ $key ] = "('".str_replace("'", "''", $v_sisa[0])."','".str_replace("'", "''", $v_sisa[1])."')";
                }
            }

            foreach (array_chunk($cari, 300, true) as $v_chunk) {
                $m_conf = new \Model\Storage\Conf();
                $d_harga = $m_conf->hydrateRaw(
                    "
                        select p.item_kode, p.tgl, h.harga
                        from (values ".implode(',', $v_chunk).") p(item_kode, tgl)
                        outer apply
                            (
                                select top 1 sh.harga
                                from stok_harga sh
                                join
                                    stok_tanggal st
                                    on
                                        sh.id_header = st.id
                                where
                                    st.gudang_kode = ? and
                                    sh.item_kode = p.item_kode and
                                    sh.harga > 0 and
                                    st.tanggal <= p.tgl
                                order by
                                    st.tanggal desc,
                                    sh.id asc
                            ) h
                    ",
                    array($gudang)
                );
                foreach ($d_harga->toArray() as $v_harga) {
                    if ( $v_harga['harga'] !== null ) {
                        $hasil[ $v_harga['item_kode'].'|'.$v_harga['tgl'] ] = $v_harga['harga'];
                    }
                }
            }
        }

        return $hasil;
    }

    public function mappingDataReportNew($start_date, $end_date, $gudang, $item, $group_item) {
        $sql_item = null;
        if ( !in_array('all', $item) ) {
            if ( empty($sql_item) ) {
                $sql_item = "where i.kode in ('".implode("', '", $item)."')";
            } else {
                $sql_item .= "and i.kode in ('".implode("', '", $item)."')";
            }
        }

        if ( !in_array('all', $group_item) ) {
            if ( empty($sql_item) ) {
                $sql_item = "where gi.kode in ('".implode("', '", $group_item)."')";
            } else {
                $sql_item .= "and gi.kode in ('".implode("', '", $group_item)."')";
            }
        }

        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select
                (select top 1 kode_gudang from gudang where kode_gudang = '".$gudang."') as gudang_kode,
                (select top 1 nama from gudang where kode_gudang = '".$gudang."') as gudang_nama,
                s.tgl_stok as tanggal,
                i.kode as item_kode,
                i.nama,
                i.group_kode,
                i.nama_group,
                i.satuan,
                sum(s.sisa_stok) as sisa_stok
            from
            (
                select 
                    i.kode,
                    i.nama,
                    i.group_kode,
                    gi.nama as nama_group,
                    isatuan.satuan
                from item i
                left join
                    group_item gi
                    on
                        i.group_kode = gi.kode
                left join
                    (
                        select is1.* from item_satuan is1
                        right join
                            (
                                select max(id) as id, item_kode from item_satuan where pengali = 1 group by item_kode
                            ) is2
                            on
                                is1.id = is2.id

                    ) isatuan
                    on
                        i.kode = isatuan.item_kode
                ".$sql_item."
            ) i
            left join
                (
                    select s.*, st.tanggal as tgl_stok from stok s
                    left join
                        stok_tanggal st
                        on
                            s.id_header = st.id
                    where
                        st.tanggal between '".$start_date."' and '".$end_date."' and
                        st.gudang_kode = '".$gudang."'
                ) s
                on
                    i.kode = s.item_kode
            group by
				s.tgl_stok,
                i.kode,
                i.nama,
                i.group_kode,
                i.nama_group,
                i.satuan
            order by
                s.tgl_stok asc,
                i.nama asc
        ";
        $d_conf = $m_conf->hydrateRaw( $sql );

        $data = null;
        if ( $d_conf->count() ) {
            // Tanggal stok terakhir (untuk baris yang tidak punya stok di rentang tanggal)
            // dan harga terakhir dicari sekaligus untuk semua baris, bukan satu query per baris.
            $m_conf = new \Model\Storage\Conf();
            $d_tgl_terakhir = $m_conf->hydrateRaw(
                "
                    select s.item_kode, max(st.tanggal) as tgl_stok
                    from stok s
                    join
                        stok_tanggal st
                        on
                            s.id_header = st.id
                    where
                        st.gudang_kode = ?
                    group by
                        s.item_kode
                ",
                array($gudang)
            );
            $tgl_terakhir = array();
            foreach ($d_tgl_terakhir->toArray() as $v_tgl) {
                $tgl_terakhir[ $v_tgl['item_kode'] ] = $v_tgl['tgl_stok'];
            }

            $tgl_baris = array();
            $pasangan = array();
            foreach ($d_conf as $key => $v_data) {
                $tgl_stok = $v_data['tanggal'];
                if ( empty($tgl_stok) && isset($tgl_terakhir[ $v_data['item_kode'] ]) ) {
                    $tgl_stok = $tgl_terakhir[ $v_data['item_kode'] ];
                }

                $tgl_baris[ $key ] = $tgl_stok;
                if ( !empty($tgl_stok) ) {
                    $pasangan[ $v_data['item_kode'].'|'.$tgl_stok ] = array($v_data['item_kode'], $tgl_stok);
                }
            }

            $harga_terakhir = $this->getHargaTerakhir( $gudang, $pasangan );

            foreach ($d_conf as $key => $v_data) {
                $tgl_stok = $tgl_baris[ $key ];

                $harga_beli = 0;
                if ( !empty($tgl_stok) && isset($harga_terakhir[ $v_data['item_kode'].'|'.$tgl_stok ]) ) {
                    $harga_beli = $harga_terakhir[ $v_data['item_kode'].'|'.$tgl_stok ];
                }

                if ( !isset($data[ $v_data['gudang_kode'] ]) ) {
                    $data[ $v_data['gudang_kode'] ]['kode'] = $v_data['gudang_kode'];
                    $data[ $v_data['gudang_kode'] ]['nama'] = $v_data['gudang_nama'];
                }

                if ( !isset($data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]) ) {
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['kode'] = $v_data['group_kode'];
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['nama'] = $v_data['nama_group'];
                }

                $key_item = $v_data['nama'].' | '.$v_data['item_kode'];
                if ( !isset($data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]) ) {
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['kode'] = $v_data['item_kode'];
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['nama'] = $v_data['nama'];
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['satuan'] = $v_data['satuan'];
                }

                $tanggal = !empty($v_data['tanggal']) ? $v_data['tanggal'] : $start_date;

                $key_tanggal = str_replace('-', '', $tanggal);
                if ( !isset($data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]) ) {
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['tanggal'] = $tanggal;
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['jumlah'] = !empty($v_data['sisa_stok']) ? $v_data['sisa_stok'] : 0;
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['harga'] = $harga_beli;
                    $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['nilai_stok'] = $v_data['sisa_stok'] * $harga_beli;
                }

                ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'] );
                ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $v_data['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'] );
            }
        }



        return $data;
    }

    public function mappingDataReport($_data, $_item, $_gudang, $_group_item)
    {
        $data = null;
        if ( !empty($_data) ) {
            foreach ($_data as $k_data => $v_data) {
                $data[ $v_data['gudang_kode'] ]['kode'] = $v_data['gudang_kode'];
                $data[ $v_data['gudang_kode'] ]['nama'] = $v_data['gudang']['nama'];

                $sql_item = null;
                if ( !in_array('all', $_item) ) {
                    $sql_item = "and s.item_kode in ('".implode("', '", $_item)."')";
                }

                $sql_group_item = null;
                if ( !in_array('all', $_group_item) ) {
                    $sql_group_item = "and gi.kode in ('".implode("', '", $_group_item)."')";
                }

                $id_stok_tanggal = $v_data['id'];
                $kode_gudang = $v_data['gudang_kode'];

                $conf = new \Model\Storage\Conf();
                // stok dijumlahkan per item lebih dulu, baru digabung dengan data item (jauh lebih cepat)
                $sql = "
                    select
                        x.id_header,
                        x.item_kode,
                        st.tanggal,
                        x.sisa_stok,
                        i.nama as nama,
                        i.group_kode,
                        gi.nama as nama_group,
                        isatuan.satuan
                    from
                        (
                            select
                                s.id_header,
                                s.item_kode,
                                sum(s.sisa_stok) as sisa_stok
                            from stok s
                            where
                                s.id_header = $id_stok_tanggal and
                                s.gudang_kode = '$kode_gudang'
                                ".$sql_item."
                            group by
                                s.id_header,
                                s.item_kode
                        ) x
                    join
                        stok_tanggal st
                        on
                            x.id_header = st.id
                    join
                        item i
                        on
                            x.item_kode = i.kode
                    join
                        group_item gi
                        on
                            i.group_kode = gi.kode
                    join
                        (
                            select is1.* from item_satuan is1
                            right join
                                (
                                    select max(id) as id, item_kode from item_satuan where pengali = 1 group by item_kode
                                ) is2
                                on
                                    is1.id = is2.id

                        ) isatuan
                        on
                            i.kode = isatuan.item_kode
                    where
                        1 = 1
                        ".$sql_group_item."
                ";

                $d_conf_stok = $conf->hydrateRaw($sql);

                if ( $d_conf_stok->count() > 0 ) {
                    $d_conf_stok = $d_conf_stok->toArray();

                    // harga seluruh item pada posisi stok ini diambil sekaligus
                    $conf = new \Model\Storage\Conf();
                    $d_harga_header = $conf->hydrateRaw("select sh.item_kode, sh.harga from stok_harga sh where sh.id_header = $id_stok_tanggal order by sh.id asc");
                    $harga_header = array();
                    foreach ($d_harga_header->toArray() as $v_harga_header) {
                        if ( !array_key_exists($v_harga_header['item_kode'], $harga_header) ) {
                            $harga_header[ $v_harga_header['item_kode'] ] = $v_harga_header['harga'];
                        }
                    }

                    foreach ($d_conf_stok as $k_det => $v_det) {
                        $id_header = $v_det['id_header'];
                        $item_kode = $v_det['item_kode'];
                        $tanggal = substr($v_det['tanggal'], 0, 10);

                        $harga_beli = array_key_exists($item_kode, $harga_header) ? $harga_header[ $item_kode ] : 0;

                        $key_item = $v_det['nama'].' | '.$v_det['item_kode'];

                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['kode'] = $v_det['group_kode'];
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['nama'] = $v_det['nama_group'];

                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['kode'] = $v_det['item_kode'];
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['nama'] = $v_det['nama'];
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['satuan'] = $v_det['satuan'];

                        $key_tanggal = str_replace('-', '', substr($v_data['tanggal'], 0, 10));

                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['tanggal'] = $v_data['tanggal'];
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['jumlah'] = $v_det['sisa_stok'];
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['harga'] = $harga_beli;
                        $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['nilai_stok'] = $v_det['sisa_stok'] * $harga_beli;

                        ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'] );
                        ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $v_det['group_kode'] ]['detail'][ $key_item ]['detail_tanggal'] );
                    }
                }
                
                $conf = new \Model\Storage\Conf();
                $sql = "
                    select top 1
                        i.kode,
                        i.nama,
                        i.group_kode,
                        gi.nama as group_nama,
                        st.satuan
                    from item i
                    right join
                        group_item gi
                        on
                            i.group_kode = gi.kode
                    left join
                        item_satuan st
                        on
                            st.item_kode = i.kode
                    where
                        i.kode in ('".implode("', '", $_item)."') and
                        st.pengali = 1
                ";
                $d_item = $conf->hydrateRaw($sql);

                if ( $d_item->count() > 0 ) {
                    $d_item = $d_item->toArray();

                    foreach ($d_item as $k_item => $v_item) {
                        $nama_item = $v_item['nama'];
                        $satuan = $v_item['satuan'];
                        $group_kode = $v_item['group_kode'];
                        $group_nama = $v_item['group_nama'];

                        $conf = new \Model\Storage\Conf();
                        $sql = "
                            select top 1
                                * 
                            from stok_harga sh
                            where
                                sh.id_header = ".$id_stok_tanggal." and
                                sh.item_kode = '".$v_item['kode']."'
                        ";
                        $d_harga = $conf->hydrateRaw($sql);

                        $harga = 0;
                        if ( $d_harga->count() > 0 ) {
                            $harga = $d_harga->toArray()[0]['harga'];
                        }

                        $key_item = $nama_item.' | '.$v_item['kode'];

                        if ( !isset($data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]) ) {
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['kode'] = $group_kode;
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['nama'] = $group_nama;

                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['kode'] = $v_item['kode'];
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['nama'] = $nama_item;
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['satuan'] = $satuan;

                            $key_tanggal = str_replace('-', '', substr($v_data['tanggal'], 0, 10));

                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['tanggal'] = $v_data['tanggal'];
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['jumlah'] = 0;
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['harga'] = $harga;
                            $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['detail_tanggal'][ $key_tanggal ]['nilai_stok'] = 0;

                            ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'] );
                            ksort( $data[ $v_data['gudang_kode'] ]['group_item'][ $group_kode ]['detail'][ $key_item ]['detail_tanggal'] );
                        }
                    }
                }
            }
        }

        return $data;
    }

    public function excryptParamsExportExcel()
    {
        $params = $this->input->post('params');

        try {
            $paramsEncrypt = exEncrypt( json_encode($params) );

            $this->result['status'] = 1;
            $this->result['content'] = array('data' => $paramsEncrypt);
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function exportExcel($_params) {
        $_data_params = json_decode( exDecrypt( $_params ), true );

        $tgl_stok_opname = $this->config->item('tgl_stok_opname');

        $start_date = $_data_params['start_date'];
        $end_date = $_data_params['end_date'];
        $gudang = $_data_params['gudang'];
        $item = $_data_params['item'];
        $group_item = $_data_params['group_item'];

        $m_stokt = new \Model\Storage\StokTanggal_model();
        $d_stokt = $m_stokt->whereBetween('tanggal', [$start_date, $end_date])->where('gudang_kode', $gudang)->with(['gudang'])->orderBy('tanggal', 'asc')->get();

        $_data = null;
        if ( $d_stokt->count() > 0 ) {
            $_data = $d_stokt->toArray();
        }

        $data = $this->mappingDataReport( $_data, $item, $gudang, $group_item );

        $filename = 'export-posisi-stok-';
        $filename = $filename.str_replace('-', '', substr($start_date, 0, 10)).'_'.str_replace('-', '', substr($end_date, 0, 10));

        $arr_column = null;

        $idx = 0;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'LAPORAN POSISI STOK', 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none')
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => '', 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'Gudang', 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
            'F' => array('value' => ': '.$data[$gudang]['nama'], 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none', 'colspan' => array('B','F')),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'PERIODE', 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
            'F' => array('value' => ': '.str_replace('-', '/', substr($start_date, 0, 10)).' - '.str_replace('-', '/', substr($end_date, 0, 10)), 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none', 'colspan' => array('B','F')),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'Tanggal', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'B' => array('value' => 'Kode Terima', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'C' => array('value' => 'Kode PO', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'D' => array('value' => 'Supplier', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'E' => array('value' => 'NPWP', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'F' => array('value' => 'Gudang', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'G' => array('value' => 'Nama Item', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'H' => array('value' => 'COA SAP', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
        );
        $idx++;

        $start_row_header = $idx;

        $arr_header = array('A','B','C','D','E','F','G','H');
        if ( !empty($data) && count($data) > 0 ) {
            $grand_total_jumlah = 0;
            $grand_total_nilai = 0;

            foreach ($data as $k_gudang => $v_gudang) {
                $arr_column[ $idx ] = array(
                    'H' => array('value' => $v_gudang['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border', 'colspan' => array('A','H'), 'text_style' => 'bold'),
                );
                $idx++;

                foreach ($v_gudang['group_item'] as $k_gi => $v_gi) {
                    $idx_gi = 0;
                    $total_jumlah_gi = 0;
                    $total_nilai_gi = 0;

                    $rowspan_gi = 0;
                    foreach ($v_gi['detail'] as $k_item => $v_item) {
                        $rowspan_gi += count($v_item['detail_tanggal']);
                    }

                    foreach ($v_gi['detail'] as $k_item => $v_item) {
                        $idx_tgl = 0; 
                        $key_tgl = null;

                        foreach ($v_item['detail_tanggal'] as $k_tgl => $v_tgl) {
                            $arr_column[ $idx ] = array(
                                'A' => array('value' => $v_gi['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                'B' => array('value' => $v_item['kode'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                'C' => array('value' => $v_item['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                'D' => array('value' => $v_tgl['tanggal'], 'data_type' => 'date', 'align' => 'left', 'border' => 'border'),
                                'E' => array('value' => $v_tgl['jumlah'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                'F' => array('value' => $v_item['satuan'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                'G' => array('value' => $v_tgl['harga'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                'H' => array('value' => $v_tgl['nilai_stok'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                            );
                            $idx++;

                            $grand_total_jumlah += $v_tgl['jumlah'];
                            $grand_total_nilai += $v_tgl['nilai_stok'];

                            if ( (count($v_item['detail_tanggal'])-1) == $idx_tgl ) {
                                $total_jumlah_gi += $v_tgl['jumlah'];
                                $total_nilai_gi += $v_tgl['nilai_stok'];
                            }

                            $idx_gi++;
                            $idx_tgl++;
                        }
                    }
                    $arr_column[ $idx ] = array(
                        'D' => array('value' => 'TOTAL', 'data_type' => 'string', 'align' => 'right', 'border' => 'border', 'colspan' => array('A','D'), 'text_style' => 'bold'),
                        'E' => array('value' => $total_jumlah_gi, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border', 'text_style' => 'bold'),
                        'G' => array('value' => '', 'data_type' => 'string', 'align' => 'right', 'border' => 'border', 'colspan' => array('F','G'), 'text_style' => 'bold'),
                        'H' => array('value' => $total_nilai_gi, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border', 'text_style' => 'bold'),
                    );
                    $idx++;
                }
            }
        } else {
            $arr_column[ $idx ] = array(
                'H' => array('value' => 'Data tidak ditemukan.', 'data_type' => 'string', 'align' => 'left', 'border' => 'border', 'colspan' => array('A','H'), 'text_style' => 'bold')
            );
        }

        Modules::run( 'base/ExportExcel/exportExcelUsingSpreadSheet', $filename, $arr_header, $arr_column, $start_row_header, 0 );

        $this->load->helper('download');
        force_download('export_excel/'.$filename.'.xlsx', NULL);
    }

    public function exportExcelOld($_params)
    {
        $_data_params = json_decode( exDecrypt( $_params ), true );

        $tgl_stok_opname = $this->config->item('tgl_stok_opname');

        $start_date = $_data_params['start_date'];
        $end_date = $_data_params['end_date'];
        $gudang = $_data_params['gudang'];
        $item = $_data_params['item'];
        $group_item = $_data_params['group_item'];

        $m_stokt = new \Model\Storage\StokTanggal_model();
        $d_stokt = $m_stokt->whereBetween('tanggal', [$start_date, $end_date])->where('gudang_kode', $gudang)->with(['gudang'])->orderBy('tanggal', 'asc')->get();

        $data = null;
        if ( $d_stokt->count() > 0 ) {
            $data = $d_stokt->toArray();
        }

        $mappingDataReport = $this->mappingDataReport( $data, $item, $gudang, $group_item );

        $content['data'] = $mappingDataReport;
        $res_view_html = $this->load->view('report/posisi_stok/export_excel', $content, true);

        $filename = 'export-posisi-stok-'.str_replace('-', '', $_data_params['start_date']).str_replace('-', '', $_data_params['end_date']).'.xls';

        header("Content-type: application/xls");
        header("Content-Disposition: attachment; filename=".$filename."");
        echo $res_view_html;
    }
}
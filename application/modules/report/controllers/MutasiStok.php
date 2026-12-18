<?php defined('BASEPATH') OR exit('No direct script access allowed');

class MutasiStok extends Public_Controller {

    private $pathView = 'report/mutasi_stok/';
    private $url;
    private $hakAkses;
    private $_mappingDataReport;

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
                    'assets/report/mutasi_stok/js/mutasi-stok.js'
                )
            );
            $this->add_external_css(
                array(
                    "assets/select2/css/select2.min.css",
                    'assets/report/mutasi_stok/css/mutasi-stok.css'
                )
            );
            $data = $this->includes;

            $content['report'] = $this->load->view($this->pathView . 'report', null, TRUE);
            $content['gudang'] = $this->getGudang();
            $content['item'] = $this->getItem();
            $content['akses'] = $this->hakAkses;

            $data['title_menu'] = 'Laporan Mutasi Stok';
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

    public function getLists()
    {
        $params = $this->input->post('params');

        try {
            $tgl_stok_opname = $this->config->item('tgl_stok_opname');

            $start_date = ($params['start_date'] >= $tgl_stok_opname) ? $params['start_date'] : $tgl_stok_opname;
            $end_date = $params['end_date'];
            $gudang = $params['gudang'];
            $item = $params['item'];

            // $m_stokt = new \Model\Storage\StokTanggal_model();
            // $d_stokt = $m_stokt->whereBetween('tanggal', [$start_date, $end_date])->where('gudang_kode', $gudang)->with(['gudang'])->orderBy('tanggal', 'asc')->get();

            // $data = null;
            // if ( $d_stokt->count() > 0 ) {
            //     $data = $d_stokt->toArray();
            // }

            $this->_mappingDataReport = $this->mappingDataReport( null, $item, $gudang, $start_date, $end_date );

            $content_report['data'] = $this->_mappingDataReport;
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
     * Menu pada satu faktur / waste menu yang memotong stok sebuah item
     */
    public function detailMenu()
    {
        $params = $this->input->post('params');

        try {
            $kode_trans = isset($params['kode_trans']) ? trim($params['kode_trans']) : '';
            $item_kode = isset($params['item_kode']) ? trim($params['item_kode']) : '';

            if ( !preg_match('/^(FAK-)?[0-9]+$/', $kode_trans) || !preg_match('/^[A-Za-z0-9*]+$/', $item_kode) ) {
                throw new Exception('Data transaksi tidak dikenali.');
            }

            $content = $this->getMenuPemotong($kode_trans, $item_kode);
            $content['kode_trans'] = $kode_trans;
            $content['item_kode'] = $item_kode;
            $content['terpotong'] = isset($params['jumlah']) ? (float) $params['jumlah'] : 0;

            $this->result['status'] = 1;
            $this->result['content'] = array(
                'html' => $this->load->view($this->pathView . 'detail_menu', $content, TRUE)
            );
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    private function queryData($sql)
    {
        $m_conf = new \Model\Storage\Conf();
        $d_conf = $m_conf->hydrateRaw( $sql );

        return ( $d_conf->count() > 0 ) ? $d_conf->toArray() : array();
    }

    private function getMenuPemotong($kode_trans, $item_kode)
    {
        $waste = ctype_digit($kode_trans);

        /* menu yang dicatat saat closing order, ambil closing order yang paling akhir saja */
        $d_menu = $this->queryData("
            select
                com.menu_kode,
                com.bom_id,
                sum(com.jumlah) as jumlah,
                convert(varchar(10), co.tanggal, 120) as tanggal
            from closing_order_menu com
            inner join
                closing_order co
                on
                    co.kode = com.closing_order_kode
            where
                com.kode_trans = '".$kode_trans."' and
                com.tbl_name = '".($waste ? 'waste_menu' : 'jual')."' and
                com.closing_order_kode = (
                    select max(closing_order_kode) from closing_order_menu
                    where kode_trans = '".$kode_trans."' and tbl_name = '".($waste ? 'waste_menu' : 'jual')."'
                )
            group by
                com.menu_kode,
                com.bom_id,
                co.tanggal
        ");

        /* belum masuk closing order, ambil langsung dari faktur / waste menu */
        if ( empty($d_menu) ) {
            if ( $waste ) {
                $d_menu = $this->queryData("
                    select wmi.menu_kode, 0 as bom_id, sum(wmi.jumlah) as jumlah, convert(varchar(10), wm.tanggal, 120) as tanggal
                    from waste_menu_item wmi
                    inner join waste_menu wm on wm.id = wmi.id_header
                    where wmi.id_header = ".$kode_trans."
                    group by wmi.menu_kode, wm.tanggal
                ");
            } else {
                $d_menu = $this->queryData("
                    select ji.menu_kode, 0 as bom_id, sum(ji.jumlah) as jumlah, convert(varchar(10), j.tgl_trans, 120) as tanggal
                    from jual_item ji
                    inner join jual j on j.kode_faktur = ji.faktur_kode
                    where ji.faktur_kode = '".$kode_trans."'
                    group by ji.menu_kode, j.tgl_trans
                ");
            }
        }

        $item = $this->queryData("
            select top 1 i.nama, isatuan.satuan
            from item i
            left join item_satuan isatuan on isatuan.item_kode = i.kode and isatuan.pengali = 1
            where i.kode = '".$item_kode."'
            order by isatuan.id desc
        ");

        $menu_pakai = array();
        $menu_lain = array();
        foreach ($d_menu as $v_menu) {
            $bom_id = (int) $v_menu['bom_id'];
            if ( $bom_id <= 0 ) {
                $d_bom = $this->queryData("
                    select top 1 id from bom
                    where menu_kode = '".$v_menu['menu_kode']."' and tgl_berlaku <= '".substr($v_menu['tanggal'], 0, 10)."'
                    order by tgl_berlaku desc, id desc
                ");
                $bom_id = !empty($d_bom) ? (int) $d_bom[0]['id'] : 0;
            }

            $nama = $this->queryData("select top 1 nama from menu where kode_menu = '".$v_menu['menu_kode']."' order by id desc");
            $per_porsi = $this->pakaiPerPorsi($bom_id, $item_kode);

            $row = array(
                'kode' => $v_menu['menu_kode'],
                'nama' => !empty($nama) ? $nama[0]['nama'] : $v_menu['menu_kode'],
                'jumlah' => (float) $v_menu['jumlah'],
                'per_porsi' => $per_porsi,
                'total' => $per_porsi * $v_menu['jumlah']
            );

            if ( $per_porsi > 0 ) {
                $menu_pakai[] = $row;
            } else {
                $menu_lain[] = $row;
            }
        }

        return array(
            'item_nama' => !empty($item) ? $item[0]['nama'] : $item_kode,
            'satuan' => !empty($item) ? $item[0]['satuan'] : '',
            'menu_pakai' => $menu_pakai,
            'menu_lain' => $menu_lain
        );
    }

    /* jumlah item (satuan terkecil) untuk satu porsi, termasuk resep di dalam resep */
    private function pakaiPerPorsi($bom_id, $item_kode, $level = 0)
    {
        if ( $bom_id <= 0 || $level > 5 ) {
            return 0;
        }

        $d_det = $this->queryData("
            select bd.item_kode, bd.jumlah, bd.pengali, bd.jenis, b.jml_porsi
            from bom_det bd
            inner join bom b on b.id = bd.id_header
            where bd.id_header = ".$bom_id."
        ");

        $total = 0;
        foreach ($d_det as $v_det) {
            if ( $v_det['jenis'] == 'bom' ) {
                $total += $this->pakaiPerPorsi((int) $v_det['item_kode'], $item_kode, $level + 1);
            } else if ( trim($v_det['item_kode']) == $item_kode ) {
                $porsi = ($v_det['jml_porsi'] > 0) ? $v_det['jml_porsi'] : 1;
                $total += ($v_det['jumlah'] * $v_det['pengali']) / $porsi;
            }
        }

        return $total;
    }

    public function mappingDataReport($_data, $_item, $_gudang, $start_date, $end_date)
    {
        $sql_item = null;
        if ( !in_array('all', $_item) ) {
            $sql_item = "and s.item_kode in ('".implode("', '", $_item)."')";
        }

        $sql_item_sh = null;
        if ( !in_array('all', $_item) ) {
            $sql_item_sh = "where item_kode in ('".implode("', '", $_item)."')";
        }

        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select
                data.*,
                g.nama as nama_gudang,
                i.nama as nama_barang,
                isatuan.satuan
            from
            (
                /* Saldo Awal */
                select
                    d_masuk.*
                    ,sh.harga
                    ,isnull(strans.jumlah, 0) as jml_pakai
                    ,d_masuk.sisa_stok + isnull(strans.jumlah, 0) as debet
                    ,0 as kredit
                    ,'0' as jenis
                from
                (
                    select
                        stid.id,
                        d_masuk.gudang_kode,
                        d_masuk.tanggal as tanggal,
                        d_masuk.kode_trans as kode_trans,
                        d_masuk.item_kode,
                        d_masuk.sisa_stok
                    from
                    (
                        select
                            d_masuk.tgl_st,
                            d_masuk.gudang_kode,
                            d_masuk.tanggal,
                            d_masuk.kode_trans,
                            d_masuk.item_kode,
                            sum(d_masuk.sisa_stok) as sisa_stok
                        from
                        (
                            select
                                min(st.tanggal) as tgl_st,
                                st.gudang_kode,
                                '".$start_date."' as tanggal,
                                'Saldo Awal' as kode_trans,
                                s.item_kode,
                                sum(s.sisa_stok) as sisa_stok
                            from stok_tanggal st
                            left join
                                stok s
                                on
                                    st.id = s.id_header
                            where
                                -- st.tanggal between '".$start_date."' and '".$end_date."' and
                                st.tanggal = '".$start_date."' and
                                s.tanggal < '".$start_date."' and
                                st.gudang_kode = '".$_gudang."'
                                ".$sql_item."
                            group by
                                st.gudang_kode,
                                s.tanggal,
                                s.kode_trans,
                                s.item_kode
                        ) d_masuk
                        group by
                            d_masuk.tgl_st,
                            d_masuk.gudang_kode,
                            d_masuk.tanggal,
                            d_masuk.kode_trans,
                            d_masuk.item_kode
                    ) d_masuk
                    left join
                        stok_tanggal stid
                        on
                            d_masuk.tgl_st = stid.tanggal and
                            d_masuk.gudang_kode = stid.gudang_kode
                ) d_masuk
                left join
                    (
                        select 
                            s.item_kode, s.gudang_kode, sum(strans.jumlah) as jumlah
                            -- strans.*
                        from stok_tanggal st
                        left join
                            stok s
                            on
                                st.id = s.id_header
                        left join
                            stok_trans strans
                            on
                                s.id = strans.id_header
                        where
                            -- st.tanggal between '".$start_date."' and '".$end_date."' and
                            st.tanggal = '".$start_date."' and
                            st.gudang_kode = '".$_gudang."'
                            ".$sql_item."
                        group by
                            s.item_kode, s.gudang_kode
                    ) strans
                    on
                        -- d_masuk.kode_trans = strans.kode_trans and
                        d_masuk.item_kode = strans.item_kode and
                        d_masuk.gudang_kode = strans.gudang_kode
                left join
                    (
                        select
                        *
                        from stok_harga
                        ".$sql_item_sh."
                    ) sh
                    on
                        sh.id_header = d_masuk.id and
                        sh.item_kode = d_masuk.item_kode

                /* End - Saldo Awal */

                union all

                /* Data Masuk */
                select
                    d_masuk.*
                    ,isnull(strans.jumlah, 0) as jml_pakai
                    ,d_masuk.sisa_stok + isnull(strans.jumlah, 0) as debet
                    ,0 as kredit
                    ,'1' as jenis
                from
                (
                    select
                        stid.id,
                        d_masuk.gudang_kode,
                        d_masuk.tanggal,
                        d_masuk.kode_trans,
                        d_masuk.item_kode,
                        d_masuk.sisa_stok,
                        d_masuk.harga
                    from
                    (
                        select
                            min(st.tanggal) as tgl_st,
                            st.gudang_kode,
                            s.tanggal,
                            s.kode_trans,
                            s.item_kode,
                            min(s.sisa_stok) as sisa_stok,
                            s.harga_beli as harga
                            -- ,isnull(sum(strans.jumlah), 0) as jml_pakai
                        from stok_tanggal st
                        left join
                            stok s
                            on
                                st.id = s.id_header
                        where                        
                            s.tanggal between '".$start_date."' and '".$end_date."' and
                            st.tanggal between '".$start_date."' and '".$end_date."' and
                            st.gudang_kode = '".$_gudang."'
                            ".$sql_item."
                        group by
                            st.gudang_kode,
                            s.tanggal,
                            s.kode_trans,
                            s.item_kode,
                            s.harga_beli
                    ) d_masuk
                    left join
                        stok_tanggal stid
                        on
                            d_masuk.tgl_st = stid.tanggal and
                            d_masuk.gudang_kode = stid.gudang_kode
                ) d_masuk
                left join
                    (
                        select 
                            s.kode_trans, s.item_kode, s.gudang_kode, sum(strans.jumlah) as jumlah
                            -- strans.*
                        from stok_tanggal st
                        left join
                            stok s
                            on
                                st.id = s.id_header
                        left join
                            stok_trans strans
                            on
                                s.id = strans.id_header
                        where
                            st.tanggal between '".$start_date."' and '".$end_date."' and
                            st.gudang_kode = '".$_gudang."'
                            ".$sql_item."
                        group by
                            s.kode_trans, s.item_kode, s.gudang_kode
                    ) strans
                    on
                        d_masuk.kode_trans = strans.kode_trans and
                        d_masuk.item_kode = strans.item_kode and
                        d_masuk.gudang_kode = strans.gudang_kode
                /* END - Data Masuk */

                union all

                /* Data Keluar */
                select 
                    st.id,
                    s.gudang_kode, 
                    st.tanggal, 
                    strans.kode_trans, 
                    s.item_kode,
                    0 as sisa_stok,
                    sh.harga,
                    0 as jml_pakai,
                    0 as debet,
                    sum(strans.jumlah) as kredit,
                    '2' as jenis
                    -- strans.*
                from stok_tanggal st
                left join
                    stok s
                    on
                        st.id = s.id_header
                left join
                    stok_trans strans
                    on
                        s.id = strans.id_header
                left join
                    (
                        select
                        *
                        from stok_harga
                        ".$sql_item_sh."
                    ) sh
                    on
                        sh.id_header = st.id and
                        sh.item_kode = s.item_kode
                where
                    st.tanggal between '".$start_date."' and '".$end_date."' and
                    st.gudang_kode = '".$_gudang."'
                    and strans.jumlah > 0
                    ".$sql_item."
                group by
                    st.id,
                    s.gudang_kode, 
                    st.tanggal, 
                    strans.kode_trans, 
                    s.item_kode,
                    sh.harga
                /* END - Data Keluar */
            ) data
            left join
                gudang g
                on
                    g.kode_gudang = data.gudang_kode
            left join
                item i
                on
                    i.kode = data.item_kode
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
        ";
        // cetak_r( $sql, 1 );
        $d_conf = $m_conf->hydrateRaw( $sql );

        $data = null;
        if ( $d_conf->count() > 0 ) {
            $d_conf = $d_conf->toArray();

            foreach ($d_conf as $key => $value) {
                if ( !isset($data[ $value['gudang_kode'] ]) ) {
                    $data[ $value['gudang_kode'] ]['kode'] = $value['gudang_kode'];
                    $data[ $value['gudang_kode'] ]['nama'] = $value['nama_gudang'];
                }

                $key_item = $value['nama_barang'].' | '.$value['item_kode'];
                if ( !isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]) ) {
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['kode'] = $value['item_kode'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['nama'] = $value['nama_barang'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['satuan'] = $value['satuan'];
                }

                $key_masuk_sa = str_replace('-', '', substr($start_date, 0, 10)).'-0'; 
                $key_masuk = str_replace('-', '', substr($value['tanggal'], 0, 10)).'-'.$value['kode_trans']; 
                $key_keluar = str_replace('-', '', substr($value['tanggal'], 0, 10)).'-'.$value['kode_trans']; 

                if ( $value['jenis'] == '0' ) {
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['kode'] = $value['kode_trans'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['tgl_trans'] = substr($start_date, 0, 10);
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['masuk'] = $value['debet'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['keluar'] = $value['kredit'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['harga'] = $value['harga'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['nilai'] = ($value['debet'] * $value['harga']);
                }

                if ( $value['jenis'] == '1' ) {
                    if ( !isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]) ) {
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['kode'] = $value['kode_trans'];
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['tgl_trans'] = substr($value['tanggal'], 0, 10);
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['masuk'] = $value['debet'];
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['keluar'] = $value['kredit'];
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['harga'] = $value['harga'];
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['nilai'] = ($value['debet'] * $value['harga']);
                    }
                }

                if ( $value['jenis'] == '2' ) {
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['kode'] = $value['kode_trans'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['tgl_trans'] = substr($value['tanggal'], 0, 10);
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['masuk'] = $value['debet'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['keluar'] = $value['kredit'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['harga'] = $value['harga'];
                    $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar'][ $key_keluar ]['nilai'] = ($value['kredit'] * $value['harga']);
                }

                if ( !isset($data[ $key+1 ]) || $value['gudang_kode'] <> $data[ $key+1 ]['gudang_kode'] || $value['item_kode'] <> $data[ $key+1 ]['item_kode'] ) {
                    if ( !isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]) ) {
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['kode'] = 'Saldo Awal';
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['tgl_trans'] = substr($start_date, 0, 10);
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['masuk'] = 0;
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['keluar'] = 0;
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['harga'] = 0;
                        $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($start_date, 0, 10) ]['masuk'][ $key_masuk_sa ]['nilai'] = 0;
                    }
                }

                if ( isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk']) && !empty($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk']) ) {
                    ksort( $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['masuk']);
                }

                if ( isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar']) && !empty($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar']) ) {
                    ksort( $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($value['tanggal'], 0, 10) ]['keluar']);
                }

                if ( isset($data[ $value['gudang_kode'] ]['detail']) ) {
                    ksort( $data[ $value['gudang_kode'] ]['detail'] );
                }

                if ( isset($data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail']) ) {
                    ksort( $data[ $value['gudang_kode'] ]['detail'][ $key_item ]['detail'] );
                }
            }
        }

        // cetak_r( $data, 1 );

        /*
        cetak_r($d_conf, 1);

        $kode_item = array();
        if ( !empty( $_item ) ) {
            foreach ($_item as $k_item => $v_item) {
                if ( stristr($v_item, 'all') !== FALSE ) {
                    $m_item = new \Model\Storage\Item_model();
                    $d_item = $m_item->orderBy('nama', 'asc')->get()->toArray();

                    foreach ($d_item as $k_item => $v_item) {
                        $kode_item[] = trim($v_item['kode']);
                    }

                    break;
                } else {
                    $m_item = new \Model\Storage\Item_model();
                    $d_item = $m_item->where('kode', $v_item)->orderBy('nama', 'asc')->get()->toArray();

                    foreach ($d_item as $k_item => $v_item) {
                        $kode_item[] = trim($v_item['kode']);
                    }
                }
            }
        }

        $data = null;
        if ( !empty($_data) ) {
            foreach ($_data as $k_data => $v_data) {
                $data[ $v_data['gudang_kode'] ]['kode'] = $v_data['gudang_kode'];
                $data[ $v_data['gudang_kode'] ]['nama'] = $v_data['gudang']['nama'];

                $_kode_item = "'".implode("', '", $kode_item)."'";

                $id_stok_tanggal = $v_data['id'];
                $kode_gudang = $v_data['gudang_kode'];

                $conf = new \Model\Storage\Conf();
                $sql = "
                    select 
                        s.id_header,
                        s.item_kode,
                        s.tgl_trans,
                        s.tanggal,
                        s.kode_trans,
                        s.harga_beli,
                        sum(s.sisa_stok) as sisa_stok,
                        i.nama as nama,
                        isatuan.satuan
                    from stok s
                    right join
                        item i
                        on
                            s.item_kode = i.kode
                    right join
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
                        s.id_header = $id_stok_tanggal and
                        s.gudang_kode = '$kode_gudang' and
                        s.item_kode in ($_kode_item)
                    group by
                        s.id_header,
                        s.item_kode,
                        s.tgl_trans,
                        s.tanggal,
                        s.kode_trans,
                        s.harga_beli,
                        i.nama,
                        isatuan.satuan
                ";

                $d_conf_stok = $conf->hydrateRaw($sql);

                if ( $d_conf_stok->count() > 0 ) {
                    $d_conf_stok = $d_conf_stok->toArray();

                    // cetak_r( $d_conf_stok );

                    foreach ($d_conf_stok as $k_det => $v_det) {
                        $id_header = $v_det['id_header'];
                        $item_kode = $v_det['item_kode'];
                        $tanggal = substr($v_det['tanggal'], 0, 10);
                        $kode_trans = $v_det['kode_trans'];

                        $conf = new \Model\Storage\Conf();
                        $sql = "
                            select * from stok_harga sh
                            where
                                sh.id_header = $id_header and
                                sh.item_kode = '$item_kode'
                        ";
                        $d_harga = $conf->hydrateRaw($sql);

                        $harga_beli = $v_det['harga_beli'];
                        $harga_rata = 0;
                        if ( $d_harga->count() > 0 ) {
                            $d_harga = $d_harga->toArray();

                            $harga_rata = $d_harga[0]['harga'];
                        }

                        $conf = new \Model\Storage\Conf();
                        $sql = "
                            select st.* from stok_trans st
                            left join
                                stok s
                                on
                                    st.id_header = s.id
                            where
                                s.id_header = $id_header and
                                s.item_kode = '$item_kode' and
                                s.tanggal = '$tanggal' and
                                s.kode_trans = '$kode_trans'
                        ";

                        $d_conf_stokt = $conf->hydrateRaw($sql);
                        $data_stokt = null;
                        if ( $d_conf_stokt->count() > 0 ) {
                            $data_stokt = $d_conf_stokt->toArray();
                        }

                        $key_item = $v_det['nama'].' | '.$v_det['item_kode'];

                        $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['kode'] = $v_det['item_kode'];
                        $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['nama'] = $v_det['nama'];
                        $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['satuan'] = $v_det['satuan'];

                        // $key_masuk = str_replace('-', '', substr($v_det['tanggal'], 0, 10)).'-'.$v_det['kode_trans'].'-'.$harga_beli; 
                        $key_masuk = str_replace('-', '', substr($v_det['tanggal'], 0, 10)).'-'.$v_det['kode_trans']; 

                        if ( !isset($data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]) ) {
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['kode'] = $v_det['kode_trans'];
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['tgl_trans'] = substr($v_det['tanggal'], 0, 10);
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['masuk'] = $v_det['sisa_stok'];
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['keluar'] = 0;
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['stok_akhir'] = $v_det['sisa_stok'];
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['harga'] = $harga_rata;
                            $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['nilai'] = ($v_det['sisa_stok'] * $harga_rata);

                            // if ( !empty($data_stokt) ) {
                            //     foreach ($data_stokt as $k => $v) {
                            //         $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['masuk'] += $v['jumlah'];
                            //         $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['stok_akhir'] += $v['jumlah'];
                            //         $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['nilai'] += ($v['jumlah'] * $harga_rata);
                            //     }
                            // }
                        }

                        if ( !empty($data_stokt) ) {
                            foreach ($data_stokt as $k_detd => $v_detd) {                                
                                $tanggal = null;
                                $m_conf = new \Model\Storage\Conf();

                                $tbl_name = $v_detd['tbl_name'];
                                $column_name = null;
                                $kode_trans_nama = null;

                                if ( $tbl_name == 'closing_order' ) { 
                                    if ( is_numeric($v_detd['kode_trans']) ) {
                                        $tbl_name = 'waste_menu';
                                        $column_name = 'id';

                                        $sql = "
                                            select pesanan_kode from waste_menu_item where id_header = ".$v_detd['kode_trans']." group by pesanan_kode
                                        ";

                                        $d_conf = $m_conf->hydrateRaw($sql);
                                        if ( $d_conf->count() > 0 ) {
                                            $d_conf = $d_conf->toArray();

                                            $kode_trans_nama = 'WM ('.$d_conf[0]['pesanan_kode'].')';
                                        } else {
                                            $kode_trans_nama = 'WM';
                                        }
                                    } else {
                                        $tbl_name = 'jual';
                                        $column_name = 'kode_faktur'; 
                                        $kode_trans_nama = $v_detd['kode_trans'];
                                    }
                                } else if ( $tbl_name == 'jual' ) { 
                                    $column_name = 'kode_faktur'; 
                                    $kode_trans_nama = $v_detd['kode_trans'];
                                } else if ( $tbl_name == 'waste_menu' ) {
                                    $column_name = 'id';

                                    $sql = "
                                        select pesanan_kode from waste_menu_item where id_header = ".$v_detd['kode_trans']." group by pesanan_kode
                                    ";

                                    $d_conf = $m_conf->hydrateRaw($sql);
                                    if ( $d_conf->count() > 0 ) {
                                        $d_conf = $d_conf->toArray();

                                        $kode_trans_nama = 'WM ('.$d_conf[0]['pesanan_kode'].')';
                                    } else {
                                        $kode_trans_nama = 'WM';
                                    }
                                } else {
                                    $column_name = 'kode_'.$tbl_name;
                                    $kode_trans_nama = $v_detd['kode_trans'];
                                }

                                $kode_trans = $v_detd['kode_trans'];

                                $sql = "
                                    select * from $tbl_name where $column_name = '$kode_trans'
                                ";

                                $d_conf = $m_conf->hydrateRaw($sql);
                                if ( $d_conf->count() > 0 ) {
                                    $d_trans = $d_conf->toArray();

                                    foreach ($d_trans as $k_trans => $v_trans) {
                                        $column_name = null;

                                        if ( $tbl_name == 'closing_order' ) { 
                                            if ( is_numeric($v_detd['kode_trans']) ) {
                                                $column_name = 'tanggal';
                                            } else {
                                                $column_name = 'tgl_trans'; 
                                            }
                                        } else if ( $tbl_name == 'jual' ) { 
                                            $column_name = 'tgl_trans'; 
                                        } else if ( $tbl_name == 'waste_menu' ) {
                                            $column_name = 'tanggal';
                                        } else {
                                            $column_name = 'tgl_'.$tbl_name;
                                        }

                                        $tanggal = $v_trans[$column_name];
                                    }
                                }

                                $key_keluar = str_replace('-', '', substr($tanggal, 0, 10)).'-'.$v_detd['id'];

                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['kode'] = $kode_trans_nama;
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['tgl_trans'] = substr($tanggal, 0, 10);
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['masuk'] = 0;
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['keluar'] = $v_detd['jumlah'];
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['stok_akhir'] = $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk'][ $key_masuk ]['masuk'] - $v_detd['jumlah'];
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['harga'] = $harga_rata;
                                $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($tanggal, 0, 10) ]['keluar'][ $key_keluar ]['nilai'] = ($v_detd['jumlah'] * $harga_rata);
                            }

                            if ( isset($data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk']) && !empty($data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk']) ) {
                                ksort( $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['masuk']);
                            }

                            if ( isset($data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['keluar']) && !empty($data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['keluar']) ) {
                                ksort( $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'][ substr($v_det['tanggal'], 0, 10) ]['keluar']);
                            }
                        }

                        ksort( $data[ $v_data['gudang_kode'] ]['detail'] );
                        ksort( $data[ $v_data['gudang_kode'] ]['detail'][ $key_item ]['detail'] );
                    }
                }
            }
        }
        */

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

        $start_date = ($_data_params['start_date'] >= $tgl_stok_opname) ? $_data_params['start_date'] : $tgl_stok_opname;
        $end_date = $_data_params['end_date'];
        $gudang = $_data_params['gudang'];
        $item = $_data_params['item'];

        $data = $this->mappingDataReport( null, $item, $gudang, $start_date, $end_date );

        $gudang_nama = $data[ $gudang ]['nama'];

        $filename = 'export-mutasi-stok-';
        $filename = $filename.str_replace('-', '', substr($start_date, 0, 10)).'_'.str_replace('-', '', substr($end_date, 0, 10));

        $arr_column = null;

        $idx = 0;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'LAPORAN MUTASI STOK', 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none')
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => '', 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'Gudang', 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
            'F' => array('value' => ': '.$gudang_nama, 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none', 'colspan' => array('B','F')),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'PERIODE', 'data_type' => 'string', 'align' => 'left', 'text_style' => 'bold', 'border' => 'none'),
            'F' => array('value' => ': '.str_replace('-', '/', substr($start_date, 0, 10)).' - '.str_replace('-', '/', substr($end_date, 0, 10)), 'data_type' => 'string', 'colspan' => array('A','F'), 'align' => 'left', 'text_style' => 'bold', 'border' => 'none', 'colspan' => array('B','F')),
        );
        $idx++;
        $arr_column[ $idx ] = array(
            'A' => array('value' => 'Kode Brg', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'B' => array('value' => 'Nama Brg', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'C' => array('value' => 'Tanggal', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'D' => array('value' => 'Transaksi', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'E' => array('value' => 'Debit', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'F' => array('value' => 'Kredit', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'G' => array('value' => 'Satuan', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'H' => array('value' => 'Hrg (Rp.)', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'I' => array('value' => 'Sub Total (Rp.)', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'J' => array('value' => 'Stok', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
            'K' => array('value' => 'Nilai Stok (Rp.)', 'data_type' => 'string', 'align' => 'center', 'text_style' => 'bold', 'border' => 'border'),
        );
        $idx++;

        $start_row_header = $idx;

        $arr_header = array('A','B','C','D','E','F','G','H','I','J','K');
        if ( !empty($data) && count($data) > 0 ) {
            foreach ($data as $k_gudang => $v_gudang) {
                $arr_column[ $idx ] = array(
                    'K' => array('value' => $v_gudang['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border', 'text_style' => 'bold', 'colspan' => array('A','K')),
                );
                $idx++;

                $urut_item = 0;
                foreach ($v_gudang['detail'] as $k_item => $v_item) {
                    $saldo = 0;
					$nilai_saldo = 0;
					$idx_item = 0;
					
                    $rowspan_item = 0;
                    foreach ($v_item['detail'] as $k_tgl => $v_tgl) {
                        $count_tgl_masuk = isset($v_tgl['masuk']) ? count($v_tgl['masuk']) : 0;
                        $count_tgl_keluar = isset($v_tgl['keluar']) ? count($v_tgl['keluar']) : 0;
                        $rowspan_item += $count_tgl_masuk + $count_tgl_keluar;
                    }

                    foreach ($v_item['detail'] as $k_tgl => $v_tgl) {
                        $idx_tgl = 0;
                        $count_tgl_masuk = isset($v_tgl['masuk']) ? count($v_tgl['masuk']) : 0;
                        $count_tgl_keluar = isset($v_tgl['keluar']) ? count($v_tgl['keluar']) : 0;
                        $rowspan_tanggal = $count_tgl_masuk + $count_tgl_keluar; 

                        if ( isset($v_tgl['masuk']) ) {
                            foreach ($v_tgl['masuk'] as $k_masuk => $v_masuk) {
                                $saldo += $v_masuk['masuk'];
                                $nilai_saldo += ($v_masuk['masuk'] * $v_masuk['harga']);

                                $arr_column[ $idx ] = array(
                                    'A' => array('value' => $v_item['kode'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'B' => array('value' => $v_item['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'C' => array('value' => $v_masuk['tgl_trans'], 'data_type' => 'date', 'align' => 'left', 'border' => 'border'),
                                    'D' => array('value' => $v_masuk['kode'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'E' => array('value' => $v_masuk['masuk'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'F' => array('value' => 0, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'G' => array('value' => $v_item['satuan'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'H' => array('value' => $v_masuk['harga'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'I' => array('value' => $v_masuk['nilai'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'J' => array('value' => $saldo, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'K' => array('value' => $nilai_saldo, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                );
                                $idx++;
                            }
                        }

                        if ( isset($v_tgl['keluar']) ) {
                            foreach ($v_tgl['keluar'] as $k_keluar => $v_keluar) {
                                $saldo -= $v_keluar['keluar'];
                                $nilai_saldo -= ($v_keluar['keluar'] * $v_keluar['harga']);

                                $arr_column[ $idx ] = array(
                                    'A' => array('value' => $v_item['kode'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'B' => array('value' => $v_item['nama'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'C' => array('value' => $v_keluar['tgl_trans'], 'data_type' => 'date', 'align' => 'left', 'border' => 'border'),
                                    'D' => array('value' => $v_keluar['kode'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'E' => array('value' => 0, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'F' => array('value' => $v_keluar['keluar'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'G' => array('value' => $v_item['satuan'], 'data_type' => 'string', 'align' => 'left', 'border' => 'border'),
                                    'H' => array('value' => $v_keluar['harga'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'I' => array('value' => $v_keluar['nilai'], 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'J' => array('value' => $saldo, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                    'K' => array('value' => $nilai_saldo, 'data_type' => 'decimal2', 'align' => 'right', 'border' => 'border'),
                                );
                                $idx++;
                            }
                        }
                    }
                }
            }
        } else {
            $arr_column[ $idx ] = array(
                'K' => array('value' => 'Data tidak ditemukan.', 'data_type' => 'string', 'align' => 'left', 'border' => 'border', 'colspan' => array('A','K'), 'text_style' => 'bold')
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

        $start_date = ($_data_params['start_date'] >= $tgl_stok_opname) ? $_data_params['start_date'] : $tgl_stok_opname;
        $end_date = $_data_params['end_date'];
        $gudang = $_data_params['gudang'];
        $item = $_data_params['item'];

        // $m_stokt = new \Model\Storage\StokTanggal_model();
        // $d_stokt = $m_stokt->whereBetween('tanggal', [$start_date, $end_date])->where('gudang_kode', $gudang)->with(['gudang'])->orderBy('tanggal', 'asc')->get();

        // $data = null;
        // if ( $d_stokt->count() > 0 ) {
        //     $data = $d_stokt->toArray();
        // }

        $this->_mappingDataReport = $this->mappingDataReport( null, $item, $gudang, $start_date, $end_date );

        $gudang_nama = $this->_mappingDataReport[ $gudang ]['nama'];

        $content['nama_gudang'] = $gudang_nama;
        $content['start_date'] = $start_date;
        $content['end_date'] = $end_date;
        $content['data'] = $this->_mappingDataReport;
        $res_view_html = $this->load->view('report/mutasi_stok/export_excel', $content, true);

        $filename = 'export-mutasi-stok-'.str_replace('-', '', $_data_params['start_date']).str_replace('-', '', $_data_params['end_date']).'.xls';

        header("Content-type: application/xls");
        header("Content-Disposition: attachment; filename=".$filename."");
        echo $res_view_html;
    }

    public function cekBarang()
    {
        $data_barang_excel = array(
            array('AYAM DADA 1A', 'PCS'),
            array('AYAM SAYAP', 'PCS'),
            array('AYAM PAHA BAWAH', 'PCS'),
            array('AYAM DADA 4A', 'PCS'),
            array('AYAM PAHA ATAS', 'PCS'),
            array('PATTY', 'PCS'),
            array('CRISPY CHICKEN STEAK', 'PCS'),
            array('GRILL CHICKEN STEAK', 'PCS'),
            array('CHICKEN SKIN', 'GRAM'),
            array('TEPUNG SEGITIGA BIRU 4KG', 'PCS'),
            array('TEPUNG MAIZENA GORENG 300G', 'PCS'),
            array('TEPUNG RAHASIA', 'PCS'),
            array('MINYAK GORENG FORTUNE 1LT', 'L'),
            array('BERAS PULEN ONDE 5KG', 'KG'),
            array('GULA LOKAL 1KG', 'PCS'),
            array('TEH SARIWANGI', 'PACK'),
            array('SAOS TOMAT SACHET', 'PACK'),
            array('SAOS SAMBAL SACHET', 'PACK'),
            array('SAMBAL BAWANG LVL 1', 'PCS'),
            array('SAMBAL BAWANG LVL 2', 'PCS'),
            array('SAMBAL BAWANG LVL 3', 'PCS'),
            array('SAMBAL BAWANG LVL 4', 'PCS'),
            array('SAMBAL IJO', 'PCS'),
            array('SAMBAL MATAH ', 'PCS'),
            array('SAUS TOMAT 1KG ', 'KG'),
            array('SAUS SAMBAL 1KG', 'KG'),
            array('SAUS MAYONAISE', 'GRAM'),
            array('SAUS KEJU TOPPING', 'GRAM'),
            array('SAUS KEJU KULIT', 'GRAM'),
            array('SAUS BLACKPAPER', 'PCS'),
            array('KEJU MOZARELLA', 'PCS'),
            array('SUSU ULTRA UHT', 'PCS'),
            array('TEPUNG MAIZENA STEAK 1KG', 'GRAM'),
            array('TISU HANDTOWEL', 'PACK'),
            array('PAPER BAG ALA CARTE', 'PACK'),
            array('KERTAS KENTANG', 'PACK'),
            array('MARGARIN', 'PCS'),
            array('ROTI BURGER', 'PCS'),
            array('FRENCH FRIES', 'GRAM'),
            array('SARUNG TANGAN', 'PACK'),
            array('LUNCH BOX M', 'PCS'),
            array('SEALER', 'PCS'),
            array('KERTAS NASI', 'PACK'),
            array('STIKER', 'PCS'),
            array('CUP TEH', 'PACK'),
            array('LUNCH BOX L', 'PCS'),
            array('TEMPAT SAMBAL DINE IN', 'PACK'),
            array('PLASTIK 1 KG', 'PACK'),
            array('CUP SAMBAL 35', 'PACK'),
            array('CUP SAMBAL 25', 'PACK'),
            array('SEDOTAN', 'PACK'),
            array('KRESEK 24', 'PACK'),
            array('KRESEK 28', 'PACK'),
            array('KRESEK 35', 'PACK'),
            array('TISU TOILET', 'PACK'),
            array('KRESEK SAMPAH', 'PCS'),
            array('STELLA REFIL SPRAY', 'PCS'),
            array('SABUN CUCI TANGAN', 'PCS'),
            array('SABUN TOILET', 'PCS'),
            array('CLING', 'PCS'),
            array('SUNLIGHT', 'PCS'),
            array('VIXAL', 'PCS'),
            array('KAPUR BARUS', 'PCS'),
            array('DETERGEN', 'PCS'),
            array('PEMBERSIH TOILET DUDUK', 'PCS'),
            array('PEMBERSIH WASTAFEL', 'PCS'),
            array('SUPER PEL', 'PCS'),
            array('REFIL HANDSANITIZER', 'PCS'),
            array('KRESEK 10', 'PACK'),
            array('BIG COLA', 'PCS'),
            array('KENTANG', 'KG'),
            array('BUNCIS', 'KG'),
            array('SELADA', 'KG'),
            array('TIMUN', 'KG'),
            array('WORTEL', 'KG'),
            array('TOMAT MERAH', 'KG'),
            array('BAWANG PUTIH', 'KG'),
            array('GARAM 250gr', 'PCS'),
            array('BOX BENTO/KOTAK STEAK', 'PCS'),
            array('SASA MICIN 250 gr', 'PCS'),
            array('OBAT MINYAK', 'GRAM'),
        );

        $data_tidak_ditemukan = null;
        foreach ($data_barang_excel as $key => $value) {
            $m_item = new \Model\Storage\Item_model();
            $d_item = $m_item->where('nama', 'like', '%'.$value[0].'%')->orderBy('nama', 'asc')->first();

            if ( !$d_item ) {
                $m_item = new \Model\Storage\Item_model();

                $kode = $m_item->getNextId();

                $m_item->kode = $kode;
                $m_item->nama = $value[0];
                $m_item->brand = NULL;
                $m_item->satuan = strtoupper($value[1]);
                $m_item->group_kode = NULL;
                $m_item->keterangan = NULL;
                $m_item->save();
            } else {
                $m_item = new \Model\Storage\Item_model();

                $kode = $m_item->getNextId();

                $m_item->where('kode', $kode)->update(
                    array(
                        'satuan' => strtoupper($value[1])
                    )
                );
            }
        }
    }

    public function insertStokOpname()
    {
        $data_barang_excel = array(
            array('AYAM DADA 1A', 144.00, 0.00),
            array('AYAM SAYAP', 85.00, 0.00),
            array('AYAM PAHA BAWAH', 80.00, 0.00),
            array('AYAM DADA 4A', 66.00, 0.00),
            array('AYAM PAHA ATAS', 30.00, 0.00),
            array('PATTY', 6.00, 0.00),
            array('CRISPY CHICKEN STEAK', 6.00, 0.00),
            array('GRILL CHICKEN STEAK', 23.00, 0.00),
            array('CHICKEN SKIN', 719.00, 0.00),
            array('TEPUNG SEGITIGA BIRU 4KG', 4.00, 40640.00),
            array('TEPUNG MAIZENA GORENG 300G', 5.00, 3780.00),
            array('TEPUNG RAHASIA', 4.00, 0.00),
            array('MINYAK GORENG FORTUNE 1LT', 13.00, 12800.00),
            array('BERAS PULEN ONDE 5KG', 28.00, 51000.00),
            array('GULA LOKAL 1KG', 10.00, 12350.00),
            array('TEH SARIWANGI', 6.00, 5120.00),
            array('SAOS TOMAT SACHET', 4.00, 5300.00),
            array('SAOS SAMBAL SACHET', 4.00, 6250.00),
            array('SAMBAL BAWANG LVL 1', 4.00, 0.00),
            array('SAMBAL BAWANG LVL 2', 4.00, 0.00),
            array('SAMBAL BAWANG LVL 3', 4.00, 0.00),
            array('SAMBAL BAWANG LVL 4', 4.00, 0.00),
            array('SAMBAL IJO', 3.00, 0.00),
            array('SAMBAL MATAH ', 3.00, 0.00),
            array('SAUS TOMAT 1KG ', 2.00, 15000.00),
            array('SAUS SAMBAL 1KG', 1.00, 19500.00),
            array('SAUS MAYONAISE', 384.00, 0.00),
            array('SAUS KEJU TOPPING', 0.00, 0.00),
            array('SAUS KEJU KULIT', 0.00, 0.00),
            array('SAUS BLACKPAPER', 1.00, 0.00),
            array('KEJU MOZARELLA', 0.00, 26000.00),
            array('SUSU ULTRA UHT', 2.00, 17000.00),
            array('TEPUNG MAIZENA STEAK 1KG', 834.00, 12600.00),
            array('TISU HANDTOWEL', 4.00, 8100.00),
            array('PAPER BAG ALA CARTE', 0.00, 80000.00),
            array('KERTAS KENTANG', 2.00, 20000.00),
            array('MARGARIN', 3.00, 6000.00),
            array('ROTI BURGER', 13.00, 11111.00),
            array('FRENCH FRIES', 2735.00, 27.50),
            array('SARUNG TANGAN', 4.00, 7000.00),
            array('LUNCH BOX M', 13.00, 800.00),
            array('SEALER', 2.00, 65000.00),
            array('KERTAS NASI', 5.00, 8500.00),
            array('STIKER', 497.00, 103.50),
            array('CUP TEH', 6.00, 9125.00),
            array('LUNCH BOX L', 150.00, 1500.00),
            array('TEMPAT SAMBAL DINE IN', 25.00, 0.00),
            array('PLASTIK 1 KG', 3.00, 7600.00),
            array('CUP SAMBAL 35', 5.00, 7200.00),
            array('CUP SAMBAL 25', 5.00, 6000.00),
            array('SEDOTAN', 4.00, 20000.00),
            array('KRESEK 24', 5.00, 7200.00),
            array('KRESEK 28', 3.00, 7200.00),
            array('KRESEK 35', 3.00, 11500.00),
            array('TISU TOILET', 4.00, 8500.00),
            array('KRESEK SAMPAH', 91.00, 60000.00),
            array('STELLA REFIL SPRAY', 2.00, 30500.00),
            array('SABUN CUCI TANGAN', 4.00, 18900.00),
            array('SABUN TOILET', 4.00, 11700.00),
            array('CLING', 3.00, 3230.00),
            array('SUNLIGHT', 1.00, 22000.00),
            array('VIXAL', 1.00, 16500.00),
            array('KAPUR BARUS', 5.00, 20000.00),
            array('DETERGEN', 3.00, 5000.00),
            array('PEMBERSIH TOILET DUDUK', 1.00, 14000.00),
            array('PEMBERSIH WASTAFEL', 0.00, 51000.00),
            array('SUPER PEL', 0.00, 14000.00),
            array('REFIL HANDSANITIZER', 1.00, 37000.00),
            array('KRESEK 10', 4.00, 4200.00),
            array('BIG COLA', 1.00, 20500.00),
            array('KENTANG', 0.00, 0.00),
            array('BUNCIS', 0.00, 0.00),
            array('SELADA', 0.00, 0.00),
            array('TIMUN', 0.00, 0.00),
            array('WORTEL', 0.00, 0.00),
            array('TOMAT MERAH', 0.00, 0.00),
            array('BAWANG PUTIH', 0.00, 0.00),
            array('GARAM 250gr', 0.00, 1800.00),
            array('BOX BENTO/KOTAK STEAK', 41.00, 1750.00),
            array('SASA MICIN 250 gr', 0.00, 12187.00),
            array('OBAT MINYAK', 200.00, 213.26),
        );

        $m_adjin = new \Model\Storage\Adjin_model();
        $now = $m_adjin->getDate();

        $kode_adjin = $m_adjin->getNextIdRibuan();

        $m_adjin->kode_adjin = $kode_adjin;
        $m_adjin->tgl_adjin = '2022-10-13';
        $m_adjin->branch_kode = 'JBR1';
        $m_adjin->keterangan = 'STOK OPNAME';
        $m_adjin->save();

        foreach ($data_barang_excel as $key => $value) {
            $m_item = new \Model\Storage\Item_model();
            $d_item = $m_item->where('nama', 'like', '%'.$value[0].'%')->orderBy('nama', 'asc')->first();

            if ( $d_item ) {
                $m_adjini = new \Model\Storage\AdjinItem_model();
                $m_adjini->adjin_kode = $kode_adjin;
                $m_adjini->item_kode = $d_item->kode;
                $m_adjini->jumlah = $value[1];
                $m_adjini->harga = $value[2];
                $m_adjini->save();

                $m_stok = new \Model\Storage\Stok_model();
                $m_stok->id_header = 1028;
                $m_stok->tgl_trans = '2022-10-13 12:00:00';
                $m_stok->tanggal = '2022-10-13';
                $m_stok->kode_trans = $kode_adjin;
                $m_stok->branch_kode = 'JBR1';
                $m_stok->item_kode = $d_item->kode;
                $m_stok->harga_beli = $value[2];
                $m_stok->harga_jual = $value[2];
                $m_stok->jumlah = $value[1];
                $m_stok->sisa_stok = $value[1];
                $m_stok->tbl_name = $m_adjin->getTable();
                $m_stok->save();
            }
        }
    }
}

<?php defined('BASEPATH') OR exit('No direct script access allowed');

class HistoryTransaksi extends Public_Controller {

    private $pathView = 'report/history_transaksi/';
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
                    'assets/report/history_transaksi/js/history-transaksi.js'
                )
            );
            $this->add_external_css(
                array(
                    "assets/select2/css/select2.min.css",
                    'assets/report/history_transaksi/css/history-transaksi.css'
                )
            );
            $data = $this->includes;

            $content['report'] = $this->load->view($this->pathView . 'report', null, TRUE);
            $content['branch'] = $this->getBranch();
            $content['akses'] = $this->hakAkses;

            $data['title_menu'] = 'Laporan History Transaksi';
            $data['view'] = $this->load->view($this->pathView . 'index', $content, TRUE);

            $this->load->view($this->template, $data);
        } else {
            showErrorAkses();
        }
    }

    public function getBranch()
    {
        $m_branch = new \Model\Storage\Branch_model();
        $d_branch = $m_branch->orderBy('nama', 'asc')->get();

        $data = null;
        if ( $d_branch->count() > 0 ) {
            $data = $d_branch->toArray();
        }

        return $data;
    }

    public function getLists()
    {
        $params = $this->input->post('params');

        try {
            $branch = $params['branch'];
            $tanggal = $params['tanggal'];

            $start_date = $tanggal.' 00:00:00.001';
            $end_date = $tanggal.' 23:59:59.999';

            /*
             * Semua log milik bill outlet ini. Log menempel pada faktur, pesanan, atau pembayaran.
             * Berangkat dari log pada tanggal itu, lalu bill dicari lewat primary key.
             */
            $m_conf = new \Model\Storage\Conf();
            $sql = "
                select
                    lt.id,
                    lt.tbl_name,
                    lt.tbl_id,
                    lt.user_id,
                    lt.waktu,
                    lt.deskripsi,
                    lt._action,
                    cast(lt.keterangan as varchar(max)) as keterangan,
                    coalesce(j.kode_faktur, jb.kode_faktur) as kode_faktur,
                    coalesce(j.pesanan_kode, jb.pesanan_kode, p.kode_pesanan) as pesanan_kode
                from log_tables lt
                left join jual j
                    on lt.tbl_name = 'jual' and j.kode_faktur = lt.tbl_id
                left join pesanan p
                    on lt.tbl_name = 'pesanan' and p.kode_pesanan = lt.tbl_id
                left join bayar b
                    on lt.tbl_name = 'bayar' and b.id = try_cast(lt.tbl_id as bigint)
                left join jual jb
                    on jb.kode_faktur = b.faktur_kode
                where
                    lt.waktu between ? and ? and
                    lt.tbl_name in ('jual', 'pesanan', 'bayar') and
                    coalesce(j.branch, jb.branch, p.branch) = CAST(? AS VARCHAR(10))
                order by
                    pesanan_kode desc,
                    lt.waktu desc,
                    lt.id desc
            ";
            $d_history = $m_conf->hydrateRaw( $sql, array($start_date, $end_date, $branch) );

            $data = null;
            if ( $d_history->count() > 0 ) {
                $data = $this->lengkapiRincianBayar( $this->lengkapiFakturPengganti( $d_history->toArray() ) );

                // foreach ($d_history as $key => $value) {
                //     $key = $value['pesanan_kode'].' | '.$value['kode_faktur'].' | '.$value['waktu'];

                //     $data[ $key ] = $value;
                // }

                // krsort( $data );
            }

            $content['data'] = $data;
            $html = $this->load->view($this->pathView . 'list', $content, TRUE);

            $this->result['status'] = 1;
            $this->result['content'] = array(
                'list_report' => $html
            );
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    /* Faktur yang digantikan faktur lain saat pesanan diedit: isi kode penggantinya */
    private function lengkapiFakturPengganti($data)
    {
        $faktur = array();
        foreach ($data as $v_data) {
            if ( $v_data['tbl_name'] == 'jual' && strpos($v_data['deskripsi'], 'di-delete') === 0 ) {
                $faktur[ $v_data['tbl_id'] ] = $v_data['tbl_id'];
            }
        }

        $m_conf = new \Model\Storage\Conf();

        $pengganti = array();
        foreach (array_chunk(array_values($faktur), 1000) as $chunk) {
            $tanda = implode(',', array_fill(0, count($chunk), 'CAST(? AS VARCHAR(20))'));
            $d_jual = $m_conf->hydrateRaw( "select kode_faktur, kode_faktur_asal from jual where kode_faktur_asal in (".$tanda.") order by kode_faktur", $chunk )->toArray();

            foreach ($d_jual as $v_jual) {
                $pengganti[ $v_jual['kode_faktur_asal'] ] = $v_jual['kode_faktur'];
            }
        }

        foreach ($data as $k_data => $v_data) {
            if ( $v_data['tbl_name'] == 'jual' && isset($pengganti[ $v_data['tbl_id'] ]) ) {
                $data[ $k_data ]['faktur_pengganti'] = $pengganti[ $v_data['tbl_id'] ];
            }
        }

        return $data;
    }

    /*
     * Untuk log pembayaran: metode bayarnya, serta id dan metode pembayaran sebelumnya pada bill
     * yang sama. Diambil terpisah karena bayar dan bayar_det tidak punya index pencarinya.
     */
    private function lengkapiRincianBayar($data)
    {
        $id_log = array();
        $faktur = array();
        foreach ($data as $v_data) {
            if ( $v_data['tbl_name'] == 'bayar' ) {
                $id_log[ $v_data['tbl_id'] ] = $v_data['tbl_id'];
                $faktur[ $v_data['kode_faktur'] ] = $v_data['kode_faktur'];
            }
        }
        if ( empty($id_log) ) {
            return $data;
        }

        $m_conf = new \Model\Storage\Conf();

        $sebelum = array();
        foreach (array_chunk(array_values($faktur), 1000) as $chunk) {
            $tanda = implode(',', array_fill(0, count($chunk), 'CAST(? AS VARCHAR(20))'));
            $d_bayar = $m_conf->hydrateRaw( "select id, faktur_kode from bayar where faktur_kode in (".$tanda.") order by id", $chunk )->toArray();

            $terakhir = array();
            foreach ($d_bayar as $v_bayar) {
                if ( isset($terakhir[ $v_bayar['faktur_kode'] ]) ) {
                    $sebelum[ $v_bayar['id'] ] = $terakhir[ $v_bayar['faktur_kode'] ];
                }
                $terakhir[ $v_bayar['faktur_kode'] ] = $v_bayar['id'];
            }
        }

        $id_bayar = $id_log;
        foreach ($id_log as $id) {
            if ( isset($sebelum[ $id ]) ) {
                $id_bayar[ $sebelum[ $id ] ] = $sebelum[ $id ];
            }
        }

        $metode = array();
        foreach (array_chunk(array_values($id_bayar), 1000) as $chunk) {
            $tanda = implode(',', array_fill(0, count($chunk), '?'));
            $d_bayard = $m_conf->hydrateRaw( "select id_header, jenis_bayar, nominal from bayar_det where id_header in (".$tanda.") order by id", $chunk )->toArray();

            foreach ($d_bayard as $v_bayard) {
                $metode[ $v_bayard['id_header'] ][] = $v_bayard['jenis_bayar'].' '.number_format($v_bayard['nominal'], 0, ',', '.');
            }
        }

        foreach ($data as $k_data => $v_data) {
            if ( $v_data['tbl_name'] != 'bayar' ) {
                continue;
            }

            $id = $v_data['tbl_id'];
            $id_sebelum = isset($sebelum[ $id ]) ? $sebelum[ $id ] : null;

            $data[ $k_data ]['rincian_bayar'] = isset($metode[ $id ]) ? implode(' + ', $metode[ $id ]) : null;
            $data[ $k_data ]['id_bayar_sebelum'] = $id_sebelum;
            $data[ $k_data ]['rincian_sebelum'] = isset($metode[ $id_sebelum ]) ? implode(' + ', $metode[ $id_sebelum ]) : '-';
        }

        return $data;
    }
}
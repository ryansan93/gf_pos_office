<?php defined('BASEPATH') OR exit('No direct script access allowed');

class AdjustmentIn extends Public_Controller {

    private $pathView = 'transaksi/adjustment_in/';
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
    public function index($segment=0)
    {
        if ( $this->hakAkses['a_view'] == 1 ) {
            $this->add_external_js(array(
                "assets/select2/js/select2.min.js",
                "assets/jquery/list.min.js",
                "assets/transaksi/adjustment_in/js/adjustment-in.js"
            ));
            $this->add_external_css(array(
                "assets/select2/css/select2.min.css",
                "assets/transaksi/adjustment_in/css/adjustment-in.css"
            ));

            $data = $this->includes;

            $content['akses'] = $this->hakAkses;
            $r_content['gudang'] = $this->getGudang();
            $content['riwayat'] = $this->load->view($this->pathView . 'riwayat', $r_content, TRUE);
            $content['add_form'] = $this->addForm();
            $content['title_panel'] = 'Adjustment In';

            // Load Indexx
            $data['title_menu'] = 'Adjustment In';
            $data['view'] = $this->load->view($this->pathView . 'index', $content, TRUE);
            $this->load->view($this->template, $data);
        } else {
            showErrorAkses();
        }
    }

    public function getGudang()
    {
        $m_gudang = new \Model\Storage\Gudang_model();
        $d_gudang = $m_gudang->orderBy('nama', 'asc')->get();

        $data = null;
        if ( $d_gudang->count() > 0 ) {
            $data = $d_gudang->toArray();
        }

        return $data;
    }

    public function getItem()
    {
        $m_item = new \Model\Storage\Item_model();
        $d_item = $m_item->with(['satuan'])->orderBy('nama', 'asc')->get();

        $data_item = null;
        if ( $d_item->count() > 0 ) {
            $data_item = $d_item->toArray();
        }

        return $data_item;
    }

    public function loadForm()
    {
        $id = $this->input->get('id');
        $resubmit = $this->input->get('resubmit');

        $html = null;
        if ( !empty($id) && empty($resubmit) ) {
            $html = $this->viewForm($id);
        } else if ( !empty($id) && !empty($resubmit) ) {
            $html = $this->editForm($id);
        } else {
            $html = $this->addForm();
        }

        echo $html;
    }

    public function getLists()
    {
        $params = $this->input->get('params');

        $tgl_stok_opname = $this->config->item('tgl_stok_opname');

        $start_date = ($params['start_date'] >= $tgl_stok_opname) ? $params['start_date'] : $tgl_stok_opname;
        $end_date = $params['end_date'];

        $m_adjin = new \Model\Storage\Adjin_model();
        $d_adjin = $m_adjin->whereBetween('tgl_adjin', [$start_date, $end_date])->whereIn('gudang_kode', $params['gudang_kode'])->with(['gudang'])->orderBy('tgl_adjin', 'desc')->get();

        $data = null;
        if ( $d_adjin->count() > 0 ) {
            $data = $d_adjin->toArray();
        }

        $content['data'] = $data;
        $html = $this->load->view($this->pathView . 'list', $content, true);

        echo $html;
    }

    public function viewForm($kode)
    {
        $m_adjin = new \Model\Storage\Adjin_model();
        $d_adjin = $m_adjin->where('kode_adjin', $kode)->with(['gudang', 'detail', 'logs'])->first();

        $data = null;
        if ( $d_adjin ) {
            $data = $d_adjin->toArray();
        }

        $content['akses'] = $this->hakAkses;
        $content['data'] = $data;

        $html = $this->load->view($this->pathView . 'viewForm', $content, TRUE);

        return $html;
    }

    public function addForm()
    {
        $content['item'] = $this->getItem();
        $content['gudang'] = $this->getGudang();

        $html = $this->load->view($this->pathView . 'addForm', $content, TRUE);

        return $html;
    }

    public function save()
    {
        $params = $this->input->post('params');

        try {
            
            $m_adjin = new \Model\Storage\Adjin_model();
            $now = $m_adjin->getDate();

            $kode_adjin = $m_adjin->getNextIdRibuan();

            $conf = new \Model\Storage\Conf();
            $sql = "EXEC sp_hitung_stok_awal @tanggal = '".$params['tgl_adjust']."'";

            $d_conf = $conf->hydrateRaw($sql);

            $m_adjin->kode_adjin = $kode_adjin;
            $m_adjin->tgl_adjin = $params['tgl_adjust'];
            $m_adjin->gudang_kode = $params['gudang'];
            $m_adjin->keterangan = $params['keterangan'];
            $m_adjin->save();

            foreach ($params['detail'] as $k_det => $v_det) {
                $m_adjini = new \Model\Storage\AdjinItem_model();
                $m_adjini->adjin_kode = $kode_adjin;
                $m_adjini->item_kode = $v_det['item_kode'];
                $m_adjini->jumlah = $v_det['jumlah'];
                $m_adjini->harga = $v_det['harga'];
                $m_adjini->satuan = $v_det['satuan'];
                $m_adjini->pengali = $v_det['pengali'];
                $m_adjini->save();
            }

            $deskripsi_log = 'di-submit oleh ' . $this->userdata['detail_user']['nama_detuser'];
            Modules::run( 'base/event/save', $m_adjin, $deskripsi_log, $kode_adjin );

            $this->result['status'] = 1;
            $this->result['content'] = array('id' => $kode_adjin);
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function editForm($kode)
    {
        $m_adjin = new \Model\Storage\Adjin_model();
        $d_adjin = $m_adjin->where('kode_adjin', $kode)->with(['gudang', 'detail'])->first();

        $data = null;
        if ( $d_adjin ) {
            $data = $d_adjin->toArray();
        }

        $content['akses'] = $this->hakAkses;
        $content['data'] = $data;
        $content['item'] = $this->getItem();
        $content['gudang'] = $this->getGudang();

        $html = $this->load->view($this->pathView . 'editForm', $content, TRUE);

        return $html;
    }

    /**
     * Tanggal, gudang, dan item pada isian edit dipakai langsung untuk hitung stok, jadi dicek dulu.
     */
    private function validasiEdit($params)
    {
        if ( !preg_match('/^\d{4}-\d{2}-\d{2}$/', $params['tgl_adjust']) ) {
            throw new Exception('Tanggal tidak valid.');
        }

        $m_gudang = new \Model\Storage\Gudang_model();
        if ( !$m_gudang->where('kode_gudang', $params['gudang'])->first() ) {
            throw new Exception('Gudang tidak ditemukan.');
        }

        if ( empty($params['detail']) ) {
            throw new Exception('Detail item kosong.');
        }

        $kode_item = array_unique(array_column($params['detail'], 'item_kode'));
        $m_item = new \Model\Storage\Item_model();
        if ( $m_item->whereIn('kode', $kode_item)->count() != count($kode_item) ) {
            throw new Exception('Kode barang tidak valid.');
        }
    }

    /**
     * Data dokumen untuk hitung stok: gudang, tanggal, dan daftar item.
     */
    private function dokumenStok($gudang_kode, $tanggal, $arr_item)
    {
        $detail = array();
        foreach ($arr_item as $item_kode) {
            $detail[] = array('item_kode' => $item_kode);
        }

        return array('gudang_kode' => $gudang_kode, 'tanggal' => substr($tanggal, 0, 10), 'detail' => $detail);
    }

    public function edit()
    {
        $params = $this->input->post('params');

        try {
            $kode_adjin = $params['kode'];
            $this->validasiEdit( $params );

            $m_adjin = new \Model\Storage\Adjin_model();
            $d_old = $m_adjin->where('kode_adjin', $kode_adjin)->first();

            if ( !$d_old ) {
                throw new Exception('Data tidak ditemukan.');
            }

            $m_adjini = new \Model\Storage\AdjinItem_model();
            $item_old = array_column($m_adjini->where('adjin_kode', $kode_adjin)->get()->toArray(), 'item_kode');

            $dok_lama = $this->dokumenStok($d_old->gudang_kode, $d_old->tgl_adjin, $item_old);
            $conf = new \Model\Storage\Conf();
            $conf->hydrateRaw("EXEC sp_hitung_stok_awal @tanggal = '".$params['tgl_adjust']."'");

            $conn = $m_adjin->getConnection();
            $conn->beginTransaction();
            try {
                $m_adjin->where('kode_adjin', $kode_adjin)->update(
                    array(
                        'tgl_adjin' => $params['tgl_adjust'],
                        'gudang_kode' => $params['gudang'],
                        'keterangan' => $params['keterangan']
                    )
                );

                $m_adjini = new \Model\Storage\AdjinItem_model();
                $m_adjini->where('adjin_kode', $kode_adjin)->delete();

                $item_baru = array();
                foreach ($params['detail'] as $k_det => $v_det) {
                    $m_adjini = new \Model\Storage\AdjinItem_model();
                    $m_adjini->adjin_kode = $kode_adjin;
                    $m_adjini->item_kode = $v_det['item_kode'];
                    $m_adjini->jumlah = $v_det['jumlah'];
                    $m_adjini->harga = $v_det['harga'];
                    $m_adjini->satuan = $v_det['satuan'];
                    $m_adjini->pengali = $v_det['pengali'];
                    $m_adjini->save();

                    $item_baru[] = $v_det['item_kode'];
                }

                $d_new = $m_adjin->where('kode_adjin', $kode_adjin)->first();

                $deskripsi_log = 'di-update oleh ' . $this->userdata['detail_user']['nama_detuser'];
                Modules::run( 'base/event/update', $d_new, $deskripsi_log, $kode_adjin );

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

            // stok dihitung ulang dari tanggal paling awal (lama / baru), untuk item lama & baru
            $this->hitungStokDokumen( array(
                $dok_lama,
                $this->dokumenStok($params['gudang'], $params['tgl_adjust'], $item_baru)
            ) );

            $this->result['status'] = 1;
            $this->result['content'] = array('id' => $kode_adjin);
            $this->result['message'] = 'Data berhasil di update.';
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function delete()
    {
        $params = $this->input->post('params');

        try {
            $kode_adjin = $params['kode'];

            $m_adjin = new \Model\Storage\Adjin_model();
            $d_old = $m_adjin->where('kode_adjin', $kode_adjin)->first();

            if ( !$d_old ) {
                throw new Exception('Data tidak ditemukan.');
            }

            $m_adjini = new \Model\Storage\AdjinItem_model();
            $item_old = array_column($m_adjini->where('adjin_kode', $kode_adjin)->get()->toArray(), 'item_kode');

            $dok_lama = $this->dokumenStok($d_old->gudang_kode, $d_old->tgl_adjin, $item_old);

            $conn = $m_adjin->getConnection();
            $conn->beginTransaction();
            try {
                $m_adjini = new \Model\Storage\AdjinItem_model();
                $m_adjini->where('adjin_kode', $kode_adjin)->delete();
                $m_adjin->where('kode_adjin', $kode_adjin)->delete();

                $deskripsi_log = 'di-hapus oleh ' . $this->userdata['detail_user']['nama_detuser'];
                Modules::run( 'base/event/delete', $d_old, $deskripsi_log, $kode_adjin );

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

            $this->hitungStokDokumen( array($dok_lama) );

            $this->result['status'] = 1;
            $this->result['content'] = array('id' => $kode_adjin);
            $this->result['message'] = 'Data berhasil di hapus.';
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function hitungStok()
    {
        $params = $this->input->post('params');

        try {
            $kode = $params['kode'];

            // $conf = new \Model\Storage\Conf();
            // $sql = "EXEC sp_tambah_stok @kode = '".$kode."', @table = 'adjin'";

            $m_conf = new \Model\Storage\Conf();

            $tgl_transaksi = null;
            $gudang = null;
            $barang = null;

            $sql_tgl_dan_gudang = "
                select a.* from adjin a
                where
                    a.kode_adjin = '".$kode."'
            ";
            $d_tgl_dan_gudang = $m_conf->hydrateRaw( $sql_tgl_dan_gudang );
            if ( $d_tgl_dan_gudang->count() > 0 ) {
                $d_tgl_dan_gudang = $d_tgl_dan_gudang->toArray()[0];
                $tgl_transaksi = $d_tgl_dan_gudang['tgl_adjin'];
                $gudang = $d_tgl_dan_gudang['gudang_kode'];
            }

            $sql_barang = "
                select a.tgl_adjin, ai.item_kode from adjin_item ai
                right join
                    adjin a
                    on
                        a.kode_adjin = ai.adjin_kode
                where
                    ai.adjin_kode = '".$kode."'
                group by
                    a.tgl_adjin,
                    ai.item_kode
            ";
            $d_barang = $m_conf->hydrateRaw( $sql_barang );
            if ( $d_barang->count() > 0 ) {
                $d_barang = $d_barang->toArray();

                foreach ($d_barang as $key => $value) {
                    $barang[] = $value['item_kode'];
                }
            }

            $sql = "EXEC sp_hitung_stok_by_barang @barang = '".str_replace('"', '', str_replace(']', '', str_replace('[', '', json_encode($barang))))."', @tgl_transaksi = '".$tgl_transaksi."', @gudang = '".str_replace('"', '', str_replace(']', '', str_replace('[', '', json_encode($gudang))))."'";

            $d_conf = $m_conf->hydrateRaw($sql);

            $this->result['status'] = 1;
            $this->result['message'] = 'Data berhasil di simpan.';
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    /**************************************************************************************
     * IMPORT EXCEL - harus di-cek dulu (Cek Data), baru bisa di-import
     **************************************************************************************/
    private function libImport()
    {
        $this->load->library('adjustment_import', array('tipe' => 'in'));

        return $this->adjustment_import;
    }

    public function importForm()
    {
        $d_content['akses'] = $this->hakAkses;
        $d_content['arr_header'] = $this->libImport()->arrHeader();

        $html = $this->load->view($this->pathView . 'importForm', $d_content, TRUE);

        echo $html;
    }

    public function downloadTemplateImport()
    {
        $fileName = 'template_import_adjustment_in';
        $arr_header = $this->libImport()->arrHeader();

        $arr_column[0] = array(
            'TANGGAL' => array('value' => '2026-05-01', 'data_type' => 'date', 'data_format' => 'yyyy-mm-dd'),
            'GUDANG' => array('value' => 'GDG.GTR', 'data_type' => 'string'),
            'KETERANGAN' => array('value' => 'KOREKSI STOK', 'data_type' => 'string'),
            'KODE_ITEM' => array('value' => 'BRG2302018', 'data_type' => 'string'),
            'SATUAN' => array('value' => 'KG', 'data_type' => 'string'),
            'JUMLAH' => array('value' => '6', 'data_type' => 'decimal2'),
            'HARGA' => array('value' => '30', 'data_type' => 'decimal2')
        );
        $arr_column[1] = array(
            'TANGGAL' => array('value' => '2026-05-01', 'data_type' => 'date', 'data_format' => 'yyyy-mm-dd'),
            'GUDANG' => array('value' => 'GDG.GTR', 'data_type' => 'string'),
            'KETERANGAN' => array('value' => 'KOREKSI STOK', 'data_type' => 'string'),
            'KODE_ITEM' => array('value' => 'BRG2302061', 'data_type' => 'string'),
            'SATUAN' => array('value' => 'KG', 'data_type' => 'string'),
            'JUMLAH' => array('value' => '2.5', 'data_type' => 'decimal2'),
            'HARGA' => array('value' => '45', 'data_type' => 'decimal2')
        );

        Modules::run( 'base/ExportExcel/exportExcelUsingSpreadSheet', $fileName, $arr_header, $arr_column );

        $this->load->helper('download');
        force_download('export_excel/'.$fileName.'.xlsx', NULL);
    }

    /**
     * Upload file excel & validasi isinya. Kalau lengkap, path file disimpan di session
     * supaya hanya file yang sudah lolos cek ini yang bisa diproses oleh importExcel().
     */
    public function cekImport()
    {
        $file = isset($_FILES['file']) ? $_FILES['file'] : null;

        try {
            if ( !empty($file) ) {
                $upload_path = FCPATH . "//uploads/import_file/";
                $moved = uploadFile($file, $upload_path);

                if ( !empty($moved['status']) ) {
                    $path_name = $moved['path'];

                    $lib = $this->libImport();
                    $data = $lib->baca( FCPATH.'uploads/import_file/'.$path_name );

                    if ( !empty($data) ) {
                        list($err, $ket) = $lib->validasi( $data );

                        if ( $err == 0 ) {
                            $this->session->set_userdata('adjin_import_path', $path_name);

                            $this->result['status'] = 1;
                            $this->result['message'] = 'Data lengkap ('.count($data).' baris menjadi '.count($lib->kelompok($data)).' dokumen), siap untuk di-import.';
                        } else {
                            $this->session->unset_userdata('adjin_import_path');

                            $this->result['status'] = 2;
                            $this->result['content'] = '<span><b>Data belum lengkap, harap cek kembali.</b><br><br>'.$ket.'</span>';
                        }
                    } else {
                        $this->session->unset_userdata('adjin_import_path');
                        $this->result['message'] = 'Data yang anda upload kosong.';
                    }
                } else {
                    $this->result['message'] = 'File gagal terupload, segera hubungi tim IT.';
                }
            } else {
                $this->result['message'] = 'Harap isi lampiran terlebih dahulu.';
            }
        } catch (Exception $e) {
            $this->result['message'] = 'GAGAL : '.$e->getMessage();
        }

        display_json( $this->result );
    }

    /**
     * Simpan data dari excel menjadi dokumen Adjustment In (satu dokumen per kombinasi
     * TANGGAL + GUDANG + KETERANGAN), lalu hitung stok seperti simpan manual.
     * Hanya bisa berjalan kalau cekImport() sudah lolos untuk file yang sama.
     */
    public function importExcel()
    {
        try {
            $path_name = $this->session->userdata('adjin_import_path');

            if ( empty($path_name) ) {
                $this->result['message'] = 'Harap Cek Data terlebih dahulu sebelum melakukan Import.';
            } else {
                $lib = $this->libImport();
                $data = $lib->baca( FCPATH.'uploads/import_file/'.$path_name );

                if ( empty($data) ) {
                    $this->session->unset_userdata('adjin_import_path');
                    $this->result['message'] = 'Data yang akan di-import kosong.';
                } else {
                    list($err, $ket) = $lib->validasi( $data );

                    if ( $err != 0 ) {
                        $this->session->unset_userdata('adjin_import_path');

                        $this->result['status'] = 2;
                        $this->result['content'] = '<span><b>Data berubah / tidak valid lagi, harap Cek Data ulang.</b><br><br>'.$ket.'</span>';
                    } else {
                        set_time_limit(0);

                        $dokumen = $lib->kelompok( $data );

                        $conf = new \Model\Storage\Conf();
                        foreach (array_unique(array_column($dokumen, 'tanggal')) as $tgl) {
                            $conf->hydrateRaw("EXEC sp_hitung_stok_awal @tanggal = '".$tgl."'");
                        }

                        // semua dokumen disimpan sekaligus: gagal satu = batal semua
                        $m_adjin = new \Model\Storage\Adjin_model();
                        $conn = $m_adjin->getConnection();
                        $conn->beginTransaction();

                        $arr_kode = array();
                        try {
                            foreach ($dokumen as $doc) {
                                $m_adjin = new \Model\Storage\Adjin_model();
                                $kode_adjin = $m_adjin->getNextIdRibuan();

                                $m_adjin->kode_adjin = $kode_adjin;
                                $m_adjin->tgl_adjin = $doc['tanggal'];
                                $m_adjin->gudang_kode = $doc['gudang_kode'];
                                $m_adjin->keterangan = $doc['keterangan'];
                                $m_adjin->save();

                                foreach ($doc['detail'] as $det) {
                                    $m_adjini = new \Model\Storage\AdjinItem_model();
                                    $m_adjini->adjin_kode = $kode_adjin;
                                    $m_adjini->item_kode = $det['item_kode'];
                                    $m_adjini->jumlah = $det['jumlah'];
                                    $m_adjini->harga = $det['harga'];
                                    $m_adjini->satuan = $det['satuan'];
                                    $m_adjini->pengali = $det['pengali'];
                                    $m_adjini->save();
                                }

                                $deskripsi_log = 'di-import dari excel oleh ' . $this->userdata['detail_user']['nama_detuser'];
                                Modules::run( 'base/event/save', $m_adjin, $deskripsi_log, $kode_adjin );

                                $arr_kode[] = $kode_adjin;
                            }

                            $conn->commit();
                        } catch (Exception $e) {
                            $conn->rollBack();
                            throw $e;
                        }

                        $this->session->unset_userdata('adjin_import_path');

                        $ket_kode = count($arr_kode) > 1 ? $arr_kode[0].' s/d '.end($arr_kode) : $arr_kode[0];

                        try {
                            $this->hitungStokDokumen( $dokumen );

                            $this->result['status'] = 1;
                            $this->result['message'] = count($arr_kode).' dokumen Adjustment In berhasil di-import ('.$ket_kode.').';
                        } catch (Exception $e) {
                            $this->result['message'] = count($arr_kode).' dokumen ('.$ket_kode.') sudah tersimpan, tetapi hitung stok GAGAL : '.$e->getMessage().' Segera hubungi tim IT.';
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $this->result['message'] = 'GAGAL : '.$e->getMessage();
        }

        display_json( $this->result );
    }

    /**
     * Hitung stok per gudang: mulai dari tanggal adjustment paling awal, untuk semua barang
     * yang ada di dokumen gudang tersebut.
     */
    private function hitungStokDokumen( $dokumen )
    {
        $per_gudang = array();
        foreach ($dokumen as $doc) {
            $gdg = $doc['gudang_kode'];

            if ( !isset($per_gudang[$gdg]) ) {
                $per_gudang[$gdg] = array('tanggal' => $doc['tanggal'], 'barang' => array());
            }
            if ( $doc['tanggal'] < $per_gudang[$gdg]['tanggal'] ) {
                $per_gudang[$gdg]['tanggal'] = $doc['tanggal'];
            }
            foreach ($doc['detail'] as $det) {
                $per_gudang[$gdg]['barang'][ $det['item_kode'] ] = $det['item_kode'];
            }
        }

        $m_conf = new \Model\Storage\Conf();
        foreach ($per_gudang as $gdg => $v) {
            $sql = "EXEC sp_hitung_stok_by_barang @barang = '".implode(',', $v['barang'])."', @tgl_transaksi = '".$v['tanggal']."', @gudang = '".$gdg."'";

            $m_conf->hydrateRaw($sql);
        }
    }

    public function tes()
    {
        $kode = 'AI23020001';

        $m_conf = new \Model\Storage\Conf();

        $tgl_transaksi = null;
        $gudang = null;
        $barang = null;

        $sql_tgl_dan_gudang = "
            select a.* from adjin a
            where
                a.kode_adjin = '".$kode."'
        ";
        $d_tgl_dan_gudang = $m_conf->hydrateRaw( $sql_tgl_dan_gudang );
        if ( $d_tgl_dan_gudang->count() > 0 ) {
            $d_tgl_dan_gudang = $d_tgl_dan_gudang->toArray()[0];
            $tgl_transaksi = $d_tgl_dan_gudang['tgl_adjin'];
            $gudang = $d_tgl_dan_gudang['gudang_kode'];
        }

        $sql_barang = "
            select a.tgl_adjin, ai.item_kode from adjin_item ai
            right join
                adjin a
                on
                    a.kode_adjin = ai.adjin_kode
            where
                ai.adjin_kode = '".$kode."'
            group by
                a.tgl_adjin,
                ai.item_kode
        ";
        $d_barang = $m_conf->hydrateRaw( $sql_barang );
        if ( $d_barang->count() > 0 ) {
            $d_barang = $d_barang->toArray();

            foreach ($d_barang as $key => $value) {
                $barang[] = $value['item_kode'];
            }
        }

        cetak_r( $tgl_transaksi );
        cetak_r( $gudang );
        cetak_r( $barang );

        // $sql = "EXEC sp_hitung_stok_by_barang @barang = '".str_replace('"', '', str_replace(']', '', str_replace('[', '', json_encode($barang))))."', @tgl_transaksi = '".$tgl_transaksi."', @gudang = '".str_replace('"', '', str_replace(']', '', str_replace('[', '', json_encode($gudang))))."'";
    }
}
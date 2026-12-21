<?php defined('BASEPATH') OR exit('No direct script access allowed');

class BillOfMaterial extends Public_Controller {

    private $pathView = 'parameter/bom/';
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
                "assets/parameter/bom/js/bom.js",
            ));
            $this->add_external_css(array(
                "assets/select2/css/select2.min.css",
                "assets/parameter/bom/css/bom.css",
            ));

            $data = $this->includes;

            $content['akses'] = $this->hakAkses;
            $content['add_form'] = $this->addForm();
            $content['title_panel'] = 'Master Bill Of Material';

            $content['riwayat'] = $this->load->view($this->pathView . 'riwayat', NULL, TRUE);

            // Load Indexx
            $data['title_menu'] = 'Master Bill Of Material';
            $data['view'] = $this->load->view($this->pathView . 'index', $content, TRUE);
            $this->load->view($this->template, $data);
        } else {
            showErrorAkses();
        }
    }

    public function getMenu()
    {
        $m_menu = new \Model\Storage\Menu_model();
        $d_menu = $m_menu->where('status', 1)->orderBy('nama', 'asc')->get();

        $data = null;
        if ( $d_menu->count() > 0 ) {
            $data = $d_menu->toArray();
        }

        return $data;
    }

    public function getItem()
    {
        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select * from (
                select items.satuan, items.pengali, cast(i.kode as varchar(20)) as kode, i.nama, 'item' as jenis from item i 
                right join
                    item_satuan items
                    on
                        i.kode = items.item_kode
                        
                union all
                
                select bs.satuan, bs.pengali, cast(b.id as varchar(20)) as kode, b.nama, 'bom' as jenis from bom b 
                right join
                    bom_satuan bs 
                    on
                        b.id = bs.id_header 
                where
                    b.additional = 1
            ) as data
            where
                data.satuan is not null
        ";
        $d_item = $m_conf->hydrateRaw( $sql );

        // $m_item = new \Model\Storage\Item_model();
        // $d_item = $m_item->with(['satuan'])->orderBy('nama', 'asc')->get();

        $data_item = null;
        if ( $d_item->count() > 0 ) {
            $d_item = $d_item->toArray();

            foreach ($d_item as $k_di => $v_di) {
                $data_item[ $v_di['kode'] ]['kode'] = $v_di['kode'];
                $data_item[ $v_di['kode'] ]['nama'] = $v_di['nama'];
                $data_item[ $v_di['kode'] ]['jenis'] = $v_di['jenis'];
                $data_item[ $v_di['kode'] ]['satuan'][] = array(
                    'satuan' => $v_di['satuan'],
                    'pengali' => $v_di['pengali']
                );
            }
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

        // $start_date = $params['start_date'];
        // $end_date = $params['end_date'];
        $menu_kode = $params['menu_kode'];

        $kondisi = '';
        if ( $menu_kode[0] != 'all' ) {
            $kondisi = "where m.kode_menu in ('".implode("', '", $menu_kode)."')";
        }

        $m_bom = new \Model\Storage\Bom_model();
        $sql = "
            select b.id, b.tgl_berlaku, m.nama as nama_menu, b.nama as nama_bom, br.nama as nama_branch from bom b
            left join
                menu m
                on
                    b.menu_kode = m.kode_menu
            left join
                branch br
                on
                    m.branch_kode = br.kode_branch
            ".$kondisi."
            order by
                b.tgl_berlaku desc,
                m.nama asc
        ";
        $d_bom = $m_bom->hydrateRaw( $sql );

        $data = null;
        if ( $d_bom->count() > 0 ) {
            $data = $d_bom->toArray();
        }

        $content['data'] = $data;
        $html = $this->load->view($this->pathView . 'list', $content, TRUE);

        echo $html;
    }

    public function getData( $id ) {
        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select
                b.id,
                b.nama as nama_bom,
                m.kode_menu as kode_menu,
                m.nama as nama_menu,
                b.tgl_berlaku,
                b.additional,
                b.jml_porsi,
                bd.item_kode,
                i.nama,
                bd.satuan,
                bd.jumlah
            from bom b
            left join
                menu m
                on
                    b.menu_kode = m.kode_menu
            left join
                bom_det bd
                on
                    b.id = bd.id_header
            left join
                (
                    select * from (
                        select cast(i.kode as varchar(20)) as kode, i.nama, 'item' as jenis from item i 
                        right join
                            item_satuan items
                            on
                                i.kode = items.item_kode
                                
                        union all
                        
                        select cast(b.id as varchar(20)) as kode, b.nama, 'bom' as jenis from bom b 
                        right join
                            bom_satuan bs 
                            on
                                b.id = bs.id_header 
                        where
                            b.additional = 1
                    ) as data
                ) i
                on
                    bd.item_kode = i.kode
            where
                b.id = ".$id."
            group by
                b.id,
                b.nama,
                m.kode_menu,
                m.nama,
                b.tgl_berlaku,
                b.additional,
                b.jml_porsi,
                bd.item_kode,
                i.nama,
                bd.satuan,
                bd.jumlah
        ";
        $d_bom = $m_conf->hydrateRaw( $sql );

        $data = null;
        if ( $d_bom->count() > 0 ) {
            $d_bom = $d_bom->toArray();

            $m_conf = new \Model\Storage\Conf();
            $sql = "
                select
                    *
                from bom_satuan bs
                where
                    bs.id_header = ".$id."
            ";
            $d_bom_satuan = $m_conf->hydrateRaw( $sql );

            $data = array(
                'id' => $d_bom[0]['id'],
                'nama_bom' => $d_bom[0]['nama_bom'],
                'kode_menu' => $d_bom[0]['kode_menu'],
                'nama_menu' => $d_bom[0]['nama_menu'],
                'tgl_berlaku' => $d_bom[0]['tgl_berlaku'],
                'additional' => $d_bom[0]['additional'],
                'jml_porsi' => $d_bom[0]['jml_porsi'],
                'satuan' => ($d_bom_satuan->count() > 0) ? $d_bom_satuan->toArray() : null
            );

            foreach ($d_bom as $k_bom => $v_bom) {
                if ( $v_bom['jumlah'] > 0 ) {
                    $data['detail'][ $k_bom ] = array(
                        'item_kode' => $v_bom['item_kode'],
                        'nama' => $v_bom['nama'],
                        'satuan' => $v_bom['satuan'],
                        'jumlah' => $v_bom['jumlah']
                    );
                }
            }
        }

        return $data;
    }

    public function addForm()
    {
        $content['item'] = $this->getItem();
        $content['menu'] = $this->getMenu();

        $html = $this->load->view($this->pathView . 'addForm', $content, TRUE);

        return $html;
    }

    public function viewForm($id)
    {
        // $m_bom = new \Model\Storage\Bom_model();
        // $d_bom = $m_bom->where('id', $id)->with(['menu', 'detail'])->first()->toArray();

        $list = $this->getDataCetak( array($id) );
        $content['data'] = !empty($list) ? $list[0] : null;

        $html = $this->load->view($this->pathView . 'viewForm', $content, TRUE);

        return $html;
    }

    public function editForm($id)
    {
        // $m_bom = new \Model\Storage\Bom_model();
        // $d_bom = $m_bom->where('id', $id)->with(['menu', 'detail'])->first()->toArray();

        $data = $this->getData( $id );
        $content['data'] = $data;
        $content['item'] = $this->getItem();
        $content['menu'] = $this->getMenu();

        $html = $this->load->view($this->pathView . 'editForm', $content, TRUE);

        return $html;
    }

    public function copyForm()
    {
        $id = $this->input->get('id');
        // $m_bom = new \Model\Storage\Bom_model();
        // $d_bom = $m_bom->where('id', $id)->with(['menu', 'detail'])->first()->toArray();

        $data = $this->getData( $id );
        $content['data'] = $data;
        $content['item'] = $this->getItem();
        $content['menu'] = $this->getMenu();

        $html = $this->load->view($this->pathView . 'copyForm', $content, TRUE);

        echo $html;
    }

    public function save()
    {
        $params = $this->input->post('params');

        try {
            $id = null;
            if ( isset($params['menu_kode']) && !empty($params['menu_kode']) ) {
                if ( is_array($params['menu_kode']) ) {
                    foreach ($params['menu_kode'] as $k_menu => $v_menu) {
                        $m_bom = new \Model\Storage\Bom_model();
                        $m_bom->tgl_berlaku = $params['tanggal'];
                        $m_bom->menu_kode = $v_menu;
                        $m_bom->additional = $params['additional'];
                        $m_bom->nama = $params['nama'];
                        $m_bom->jml_porsi = $params['jml_porsi'];
                        $m_bom->save();

                        foreach ($params['list_item'] as $k_lm => $v_lm) {
                            $m_bd = new \Model\Storage\BomDet_model();
                            $m_bd->id_header = $m_bom->id;
                            $m_bd->item_kode = $v_lm['item_kode'];
                            $m_bd->satuan = $v_lm['satuan'];
                            $m_bd->pengali = $v_lm['pengali'];
                            $m_bd->jumlah = $v_lm['jumlah'];
                            $m_bd->jenis = isset($v_lm['jenis']) ? $v_lm['jenis'] : null;
                            $m_bd->save();
                        }

                        if ( isset($params['bom_satuan']) && !empty($params['bom_satuan']) ) {
                            foreach ($params['bom_satuan'] as $k_bs => $v_bs) {
                                $m_bs = new \Model\Storage\BomSatuan_model();
                                $m_bs->id_header = $m_bom->id;
                                $m_bs->satuan = $v_bs['satuan'];
                                $m_bs->pengali = $v_bs['pengali'];
                                $m_bs->save();
                            }
                        }

                        $id = $m_bom->id;

                        $deskripsi_log = 'di-submit oleh ' . $this->userdata['detail_user']['nama_detuser'];
                        Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
                    }
                } else {
                    $m_bom = new \Model\Storage\Bom_model();
                    $m_bom->tgl_berlaku = $params['tanggal'];
                    $m_bom->menu_kode = $params['menu_kode'];
                    $m_bom->additional = $params['additional'];
                    $m_bom->nama = $params['nama'];
                    $m_bom->jml_porsi = $params['jml_porsi'];
                    $m_bom->save();

                    foreach ($params['list_item'] as $k_lm => $v_lm) {
                        $m_bd = new \Model\Storage\BomDet_model();
                        $m_bd->id_header = $m_bom->id;
                        $m_bd->item_kode = $v_lm['item_kode'];
                        $m_bd->satuan = $v_lm['satuan'];
                        $m_bd->pengali = $v_lm['pengali'];
                        $m_bd->jumlah = $v_lm['jumlah'];
                        $m_bd->jenis = isset($v_lm['jenis']) ? $v_lm['jenis'] : null;
                        $m_bd->save();
                    }

                    if ( isset($params['bom_satuan']) && !empty($params['bom_satuan']) ) {
                        foreach ($params['bom_satuan'] as $k_bs => $v_bs) {
                            $m_bs = new \Model\Storage\BomSatuan_model();
                            $m_bs->id_header = $m_bom->id;
                            $m_bs->satuan = $v_bs['satuan'];
                            $m_bs->pengali = $v_bs['pengali'];
                            $m_bs->save();
                        }
                    }

                    $id = $m_bom->id;

                    $deskripsi_log = 'di-submit oleh ' . $this->userdata['detail_user']['nama_detuser'];
                    Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
                }
            } else {
                $m_bom = new \Model\Storage\Bom_model();
                $m_bom->tgl_berlaku = $params['tanggal'];
                $m_bom->menu_kode = null;
                $m_bom->additional = $params['additional'];
                $m_bom->nama = $params['nama'];
                $m_bom->jml_porsi = $params['jml_porsi'];
                $m_bom->save();

                foreach ($params['list_item'] as $k_lm => $v_lm) {
                    $m_bd = new \Model\Storage\BomDet_model();
                    $m_bd->id_header = $m_bom->id;
                    $m_bd->item_kode = $v_lm['item_kode'];
                    $m_bd->satuan = $v_lm['satuan'];
                    $m_bd->pengali = $v_lm['pengali'];
                    $m_bd->jumlah = $v_lm['jumlah'];
                    $m_bd->jenis = $v_lm['jenis'];
                    $m_bd->save();
                }

                if ( isset($params['bom_satuan']) && !empty($params['bom_satuan']) ) {
                    foreach ($params['bom_satuan'] as $k_bs => $v_bs) {
                        $m_bs = new \Model\Storage\BomSatuan_model();
                        $m_bs->id_header = $m_bom->id;
                        $m_bs->satuan = $v_bs['satuan'];
                        $m_bs->pengali = $v_bs['pengali'];
                        $m_bs->save();
                    }
                }

                $id = $m_bom->id;

                $deskripsi_log = 'di-submit oleh ' . $this->userdata['detail_user']['nama_detuser'];
                Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
            }
            
            $this->result['status'] = 1;
            $this->result['message'] = 'Data berhasil di simpan.';
            $this->result['content'] = array('id' => $id);
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function edit()
    {
        $params = $this->input->post('params');

        try {
            $m_bom = new \Model\Storage\Bom_model();
            $m_bom->where('id', $params['id'])->update(
                array(
                    'tgl_berlaku' => $params['tanggal'],
                    'menu_kode' => $params['menu_kode'],
                    'additional' => $params['additional'],
                    'nama' => $params['nama'],
                    'jml_porsi' => $params['jml_porsi']
                )
            );

            $m_bd = new \Model\Storage\BomDet_model();
            $m_bd->where('id_header', $params['id'])->delete();

            foreach ($params['list_item'] as $k_lm => $v_lm) {
                $m_bd = new \Model\Storage\BomDet_model();
                $m_bd->id_header = $params['id'];
                $m_bd->item_kode = $v_lm['item_kode'];
                $m_bd->satuan = $v_lm['satuan'];
                $m_bd->pengali = $v_lm['pengali'];
                $m_bd->jumlah = $v_lm['jumlah'];
                $m_bd->save();
            }

            $m_bs = new \Model\Storage\BomSatuan_model();
            $m_bs->where('id_header', $params['id'])->delete();

            if ( isset($params['bom_satuan']) && !empty($params['bom_satuan']) ) {
                foreach ($params['bom_satuan'] as $k_bs => $v_bs) {
                    $m_bs = new \Model\Storage\BomSatuan_model();
                    $m_bs->id_header = $m_bom->id;
                    $m_bs->satuan = $v_bs['satuan'];
                    $m_bs->pengali = $v_bs['pengali'];
                    $m_bs->save();
                }
            }

            $deskripsi_log = 'di-update oleh ' . $this->userdata['detail_user']['nama_detuser'];
            Modules::run( 'base/event/update', $m_bom, $deskripsi_log );
            
            $this->result['status'] = 1;
            $this->result['message'] = 'Data berhasil di update.';
            $this->result['content'] = array('id' => $params['id']);
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function delete()
    {
        $params = $this->input->post('params');

        try {
            $m_bom = new \Model\Storage\Bom_model();
            $d_bom = $m_bom->where('id', $params['id'])->first();

            $m_bd = new \Model\Storage\BomDet_model();
            $m_bd->where('id_header', $params['id'])->delete();

            $m_bom->where('id', $params['id'])->delete();

            $deskripsi_log = 'di-delete oleh ' . $this->userdata['detail_user']['nama_detuser'];
            Modules::run( 'base/event/delete', $d_bom, $deskripsi_log );
            
            $this->result['status'] = 1;
            $this->result['message'] = 'Data berhasil di hapus.';
        } catch (Exception $e) {
            $this->result['message'] = $e->getMessage();
        }

        display_json( $this->result );
    }

    public function importForm()
    {
        $d_content['akses'] = $this->hakAkses;
		$html = $this->load->view($this->pathView.'/importForm', $d_content, true);

		echo $html;
    }

    public function import() {
        $file = isset($_FILES['file']) ? $_FILES['file'] : null;

        try {
            if ( !empty($file) ) {
                $upload_path = FCPATH . "//uploads/import_file/";
                $moved = uploadFile($file, $upload_path);
                if ( $moved ) {
                    $path_name = $moved['path'];

                    $data = $this->getDataExcelUsingSpreadSheet( $path_name );

                    // cetak_r( $data, 1 );

                    if ( !empty($data) && count($data) > 0 ) {
                        $ket_belum_siap = '';

                        /* CEK KODE MENU */
                        $siap_injek = 1;
                        foreach ($data as $key => $value) {
                            $m_menu = new \Model\Storage\Menu_model();
                            $d_menu = $m_menu->where('kode_menu', $value['kode_menu'])->first();

                            if ( !$d_menu ) {
                                $ket_belum_siap .= 'KODE MENU '.$value['kode_menu'].' TIDAK DI TEMUKAN<br>';
                                // cetak_r('KODE MENU '.$value['kode_menu'].' TIDAK DI TEMUKAN');
                                $siap_injek = 0;
                            }
                        }
                        /* END - CEK KODE MENU */

                        /* CEK KODE BARANG */
                        $siap_injek = 1;
                        foreach ($data as $key => $value) {
                            if ( !empty($value['kode_item']) ) {
                                $m_brg = new \Model\Storage\Item_model();
                                $d_brg = $m_brg->where('kode', $value['kode_item'])->first();
    
                                if ( !$d_brg ) {
                                    $ket_belum_siap .= 'KODE BARANG '.$value['kode_item'].' TIDAK DI TEMUKAN<br>';
                                    // cetak_r('KODE BARANG '.$value['kode_item'].' TIDAK DI TEMUKAN');
                                    $siap_injek = 0;
                                }
                            }
                        }
                        /* END - CEK KODE BARANG */

                        /* INJEK */
                        if ( $siap_injek == 1 ) {
                            /* END - INJEK */
                            foreach ($data as $key => $value) {
                                $tanggal = null;
                                if ( stristr($value['tanggal'], '/') !== false ) {
                                    $_tanggal = explode('/',trim(preg_replace('/\s/u', ' ', $value['tanggal'])));
                                    
                                    $tahun = null;
                                    $bulan = null;
                                    $hari = null;
                                    if ( count($_tanggal) < 3 ) {
                                        $tahun = date("Y");
                                        $bulan = ( strlen(preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-1])) > 1 ) ? preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-1]) : '0'.preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-1]);
                                        $hari = ( strlen(preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2])) > 0 ) ? preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2]) : '0'.preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2]);
                                    } else {
                                        $tahun = preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-1]);
                                        $bulan = ( strlen(preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2])) > 1 ) ? preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2]) : '0'.preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-2]);
                                        $hari = ( strlen(preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-3])) > 0 ) ? preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-3]) : '0'.preg_replace('/\s/u', ' ', $_tanggal[count($_tanggal)-3]);
                                    }

                                    if ( $bulan > 12 ) {
                                        $tanggal = $tahun.'-'.$hari.'-'.$bulan;
                                    } else {
                                        $tanggal = $tahun.'-'.$bulan.'-'.$hari;
                                    }
                                } else {
                                    $tanggal = $value['tanggal'];
                                }

                                $m_bom = new \Model\Storage\Bom_model();
                                $d_bom = $m_bom->where('tgl_berlaku', $tanggal)->where('menu_kode', $value['kode_menu'])->first();
                    
                                $bom_id = null;
                    
                                if ( !$d_bom ) {
                                    $m_bom = new \Model\Storage\Bom_model();
                                    $m_bom->tgl_berlaku = $tanggal;
                                    $m_bom->menu_kode = $value['kode_menu'];
                                    $m_bom->additional = 0;
                                    $m_bom->nama = null;
                                    $m_bom->jml_porsi = 1;
                                    $m_bom->save();
                    
                                    $bom_id = $m_bom->id;
                    
                                    $deskripsi_log = 'di-injek oleh ' . $this->userdata['detail_user']['nama_detuser'];
                                    Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
                                } else {
                                    $bom_id = $d_bom->id;
                                }
                    
                                $m_bomd = new \Model\Storage\BomDet_model();
                                $d_bomd = $m_bomd->where('id_header', $bom_id)->where('item_kode', $value['kode_item'])->first();

                                if ( !$d_bomd ) {
                                    $m_bd = new \Model\Storage\BomDet_model();
                                    $m_bd->id_header = $bom_id;
                                    $m_bd->item_kode = $value['kode_item'];
                                    $m_bd->satuan = $value['satuan'];
                                    $m_bd->pengali = 1;
                                    $m_bd->jumlah = $value['qty'];
                                    $m_bd->jenis = 'item';
                                    $m_bd->save();

                                    $deskripsi_log = 'di-import oleh ' . $this->userdata['detail_user']['nama_detuser'];
                                    Modules::run( 'base/event/save', $m_bd, $deskripsi_log, $bom_id );
                                } else {
                                    $m_bd = new \Model\Storage\BomDet_model();
                                    $m_bd->where('id', $d_bomd->id)->update(
                                        array(
                                            'jumlah' => ($d_bomd->jumlah + $value['qty'])
                                        )
                                    );
                                }
                            }

                            $this->result['status'] = 1;
                            $this->result['message'] = 'Data berhasil di import.';
                        } else {
                            $this->result['status'] = 1;
                            $this->result['content'] = '<span><b>Data belum lengkap, harap cek kembali.</b><br><br>'.$ket_belum_siap.'</span>';
                        }
                    } else {
                        $this->result['message'] = 'Data yang anda upload kosong.';
                    }
                } else {
                    $this->result['message'] = 'File gagal terupload, segera hubungi tim IT.';
                }
            }
        } catch (Exception $e) {
            $this->result['message'] = 'GAGAL : '.$e->getMessage();
        }

        display_json( $this->result );
    }

    public function exportExcel()
    {
        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select
                b.id,
                b.tgl_berlaku,
                b.nama as nama_bom,
                b.additional,
                b.jml_porsi,
                m.kode_menu,
                m.nama as nama_menu,
                br.nama as nama_branch,
                bd.item_kode,
                isnull(i.nama, case
                    when isnull(bs.nama, '') <> '' then bs.nama
                    else (select top 1 mn.nama from menu mn where mn.kode_menu = bs.menu_kode order by mn.id desc)
                end) as nama_item,
                bd.satuan,
                bd.pengali,
                bd.jumlah,
                case when bd.id is null then null when i.kode is null and bs.id is not null then 'bom' else 'item' end as jenis_item
            from bom b
            left join menu m on b.menu_kode = m.kode_menu
            left join branch br on m.branch_kode = br.kode_branch
            left join bom_det bd on b.id = bd.id_header
            left join item i on rtrim(i.kode) = rtrim(bd.item_kode)
            left join bom bs on cast(bs.id as varchar(20)) = rtrim(bd.item_kode) and (bs.additional = 1 or bd.jenis = 'bom') and i.kode is null
            order by
                b.tgl_berlaku desc,
                b.id,
                bd.id
        ";
        $d_bom = $m_conf->hydrateRaw( $sql );

        $fileName = 'export_bom_'.date('Ymd_His');
        $arr_header = array('TGL_BERLAKU', 'BRANCH', 'MENU', 'NAMA_BOM', 'ADDITIONAL', 'JML_PORSI', 'KODE_ITEM', 'NAMA_ITEM', 'JENIS_ITEM', 'SATUAN', 'JUMLAH', 'HARGA', 'HPP');
        $arr_column = array();
        if ( $d_bom->count() > 0 ) {
            $d_bom = $d_bom->toArray();
            $this->load->library('BomHpp');
            foreach ($d_bom as $k => $v) {
                $hrg = $this->bomhpp->harga( $v['item_kode'], $v['jenis_item'], $v['pengali'], $v['satuan'] );
                $arr_column[] = array(
                    'TGL_BERLAKU' => array('value' => $v['tgl_berlaku'], 'data_type' => 'date', 'data_format' => 'yyyy-mm-dd'),
                    'BRANCH' => array('value' => !empty($v['nama_branch']) ? $v['nama_branch'] : '-', 'data_type' => 'string'),
                    'MENU' => array('value' => !empty($v['nama_menu']) ? $v['nama_menu'] : '-', 'data_type' => 'string'),
                    'NAMA_BOM' => array('value' => !empty($v['nama_bom']) ? $v['nama_bom'] : '-', 'data_type' => 'string'),
                    'ADDITIONAL' => array('value' => ($v['additional'] == 1) ? 'Ya' : 'Tidak', 'data_type' => 'string'),
                    'JML_PORSI' => array('value' => $v['jml_porsi'], 'data_type' => 'integer'),
                    'KODE_ITEM' => array('value' => !empty($v['item_kode']) ? $v['item_kode'] : '-', 'data_type' => 'string'),
                    'NAMA_ITEM' => array('value' => !empty($v['nama_item']) ? $v['nama_item'] : '-', 'data_type' => 'string'),
                    'JENIS_ITEM' => array('value' => !empty($v['jenis_item']) ? $v['jenis_item'] : '-', 'data_type' => 'string'),
                    'SATUAN' => array('value' => !empty($v['satuan']) ? $v['satuan'] : '-', 'data_type' => 'string'),
                    'JUMLAH' => array('value' => !empty($v['jumlah']) ? (float) $v['jumlah'] : 0, 'data_type' => 'decimal2'),
                    'HARGA' => ($hrg['harga'] === null) ? array('value' => '-', 'data_type' => 'string') : array('value' => round($hrg['harga'], 2), 'data_type' => 'decimal2'),
                    'HPP' => ($hrg['harga'] === null) ? array('value' => '-', 'data_type' => 'string') : array('value' => round($hrg['harga'] * $v['jumlah'], 2), 'data_type' => 'decimal2')
                );
            }
        }

        Modules::run( 'base/ExportExcel/exportExcelUsingSpreadSheet', $fileName, $arr_header, $arr_column );

        $this->load->helper('download');
        force_download('export_excel/'.$fileName.'.xlsx', NULL);
    }

    /**
     * Data BOM untuk cetakan PDF (header + daftar bahan), urutan sesuai $ids
     */
    private function getDataCetak( $ids )
    {
        $ids = array_values(array_unique(array_map('intval', (array) $ids)));
        if ( empty($ids) ) {
            return array();
        }

        $m_conf = new \Model\Storage\Conf();
        $sql = "
            select
                b.id,
                b.tgl_berlaku,
                b.nama as nama_bom,
                b.additional,
                b.jml_porsi,
                m.kode_menu,
                m.nama as nama_menu,
                br.nama as nama_branch,
                bd.id as id_det,
                bd.item_kode,
                isnull(i.nama, case
                    when isnull(bs.nama, '') <> '' then bs.nama
                    else (select top 1 mn.nama from menu mn where mn.kode_menu = bs.menu_kode order by mn.id desc)
                end) as nama_item,
                case when i.kode is null and bs.id is not null then 'bom' else 'item' end as jenis_item,
                bd.satuan,
                bd.pengali,
                bd.jumlah
            from bom b
            left join menu m on b.menu_kode = m.kode_menu
            left join branch br on m.branch_kode = br.kode_branch
            left join bom_det bd on b.id = bd.id_header
            left join item i on rtrim(i.kode) = rtrim(bd.item_kode)
            left join bom bs on cast(bs.id as varchar(20)) = rtrim(bd.item_kode) and (bs.additional = 1 or bd.jenis = 'bom') and i.kode is null
            where
                b.id in (".implode(', ', $ids).")
            order by
                b.id,
                bd.id
        ";
        $d_bom = $m_conf->hydrateRaw( $sql );

        $this->load->library('BomHpp');

        $data = array();
        if ( $d_bom->count() > 0 ) {
            foreach ($d_bom->toArray() as $v) {
                $id = $v['id'];

                if ( !isset($data[ $id ]) ) {
                    $data[ $id ] = array(
                        'id' => $id,
                        'tgl_berlaku' => $v['tgl_berlaku'],
                        'nama_bom' => $v['nama_bom'],
                        'nama_menu' => $v['nama_menu'],
                        'kode_menu' => $v['kode_menu'],
                        'nama_branch' => $v['nama_branch'],
                        'additional' => $v['additional'],
                        'jml_porsi' => $v['jml_porsi'],
                        'satuan' => array(),
                        'detail' => array(),
                        'total_hpp' => 0,
                        'tanpa_harga' => 0
                    );
                }

                if ( !empty($v['id_det']) && $v['jumlah'] > 0 ) {
                    $hrg = $this->bomhpp->harga( $v['item_kode'], $v['jenis_item'], $v['pengali'], $v['satuan'] );
                    $hpp = ($hrg['harga'] === null) ? null : $hrg['harga'] * $v['jumlah'];
                    $data[ $id ]['total_hpp'] += (float) $hpp;
                    $data[ $id ]['tanpa_harga'] += $hrg['kurang'] ? 1 : 0;

                    $data[ $id ]['detail'][] = array(
                        'item_kode' => trim($v['item_kode']),
                        'nama' => !empty($v['nama_item']) ? $v['nama_item'] : '(item tidak ditemukan)',
                        'jenis' => $v['jenis_item'],
                        'satuan' => $v['satuan'],
                        'jumlah' => $v['jumlah'],
                        'harga' => $hrg['harga'],
                        'hpp' => $hpp,
                        'kurang' => $hrg['kurang']
                    );
                }
            }

            $m_conf = new \Model\Storage\Conf();
            $d_satuan = $m_conf->hydrateRaw( "select id_header, satuan, pengali from bom_satuan where id_header in (".implode(', ', $ids).")" );
            if ( $d_satuan->count() > 0 ) {
                foreach ($d_satuan->toArray() as $v) {
                    if ( isset($data[ $v['id_header'] ]) ) {
                        $data[ $v['id_header'] ]['satuan'][] = array('satuan' => $v['satuan'], 'pengali' => $v['pengali']);
                    }
                }
            }
        }

        /* urutkan sesuai $ids */
        $result = array();
        foreach ($ids as $id) {
            if ( isset($data[ $id ]) ) {
                $result[] = $data[ $id ];
            }
        }

        return $result;
    }

    /**
     * Cetak BOM (satu BOM) dalam bentuk PDF
     */
    public function cetakPdf( $id = null )
    {
        if ( $this->hakAkses['a_view'] != 1 ) {
            showErrorAkses();
            return;
        }

        $list = ctype_digit((string) $id) ? $this->getDataCetak( array($id) ) : array();
        if ( empty($list) ) {
            show_404();
            return;
        }

        $data = $list[0];
        $nama = !empty($data['nama_menu']) ? $data['nama_menu'] : $data['nama_bom'];
        $nama = trim(preg_replace('/[^A-Za-z0-9 _-]+/', '', $nama));

        $this->renderCetakPdf( $list, 'BOM '.$nama.' '.substr($data['tgl_berlaku'], 0, 10) );
    }

    /**
     * Cetak semua BOM (sesuai filter menu di riwayat), satu BOM satu halaman
     */
    public function cetakPdfAll()
    {
        if ( $this->hakAkses['a_view'] != 1 ) {
            showErrorAkses();
            return;
        }

        $menu_kode = (array) $this->input->get('menu_kode');
        $menu_kode = array_values(array_filter(array_map('trim', $menu_kode), 'strlen'));
        if ( empty($menu_kode) ) {
            show_404();
            return;
        }

        $kondisi = '';
        if ( !in_array('all', $menu_kode) ) {
            $kondisi = "where b.menu_kode in ('".implode("', '", str_replace("'", "''", $menu_kode))."')";
        }

        /* urutan sama dengan daftar riwayat */
        $m_conf = new \Model\Storage\Conf();
        $d_id = $m_conf->hydrateRaw( "
            select b.id from bom b
            left join menu m on b.menu_kode = m.kode_menu
            ".$kondisi."
            order by b.tgl_berlaku desc, m.nama asc, b.id
        " );

        $ids = array();
        if ( $d_id->count() > 0 ) {
            foreach ($d_id->toArray() as $v) {
                $ids[] = $v['id'];
            }
        }

        if ( empty($ids) ) {
            show_404();
            return;
        }

        $this->renderCetakPdf( $this->getDataCetak( $ids ), 'BOM SEMUA '.date('Ymd') );
    }

    private function renderCetakPdf( $list, $filename )
    {
        $this->load->library('BomPdf');

        $pdf = $this->bompdf->render( $list, $this->userdata['detail_user']['nama_detuser'] );

        if ( ob_get_length() ) {
            @ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="'.$filename.'.pdf"');
        header('Content-Length: '.strlen($pdf));
        echo $pdf;
    }

    public function downloadTemplate() {
        $fileName = 'template_import_bom';
        $arr_header = array('TGL_BERLAKU', 'KODE_MENU', 'KODE_ITEM', 'SATUAN', 'QTY');
        $arr_column[0] = array(
            'TGL_BERLAKU' => array('value' => '2026-03-01', 'data_type' => 'date', 'data_format' => 'yyyy-mm-dd'),
            'KODE_MENU' => array('value' => 'MNU2309034', 'data_type' => 'string'),
            'KODE_ITEM' => array('value' => 'BRG2302042', 'data_type' => 'string'),
            'SATUAN' => array('value' => 'GRAM', 'data_type' => 'string'),
            'QTY' => array('value' => '150', 'data_type' => 'decimal2')
        );

        Modules::run( 'base/ExportExcel/exportExcelUsingSpreadSheet', $fileName, $arr_header, $arr_column );

        $this->load->helper('download');
        force_download('export_excel/'.$fileName.'.xlsx', NULL);
    }

    public function getDataExcelUsingSpreadSheet( $path_name ) {
        $path = 'uploads/import_file/'.$path_name;

        $data = null;

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($path, \PhpOffice\PhpSpreadsheet\Reader\IReader::LOAD_WITH_CHARTS); // Load file yang tadi diupload ke folder tmp
        // $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path, \PhpOffice\PhpSpreadsheet\Reader\IReader::LOAD_WITH_CHARTS);
        $sheet = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        $numrow = 1;
        $key = null;

        foreach($sheet as $row){
            // Ambil data pada excel sesuai Kolom
            $tanggal = $row['A'];
            $kode_menu = $row['B'];
            $kode_item = $row['C'];
            $satuan = $row['D'];
            $qty = preg_replace('/\s/u', '', str_replace(',', '', $row['E']));
            // Cek jika semua data tidak diisi
            if($tanggal == "" && $kode_menu == "" && $kode_item == "" && $satuan == "" && $qty == "")
            continue; // Lewat data pada baris ini (masuk ke looping selanjutnya / baris selanjutnya)
            // Cek $numrow apakah lebih dari 1
            // Artinya karena baris pertama adalah nama-nama kolom
            // Jadi dilewat saja, tidak usah diimport
            if($numrow > 1){
                $key = str_replace('-', '', $tanggal).'|'.$kode_menu.'|'.$kode_item.'|'.$satuan;

                if( !isset($data[ $key ]) ){
                    $data[ $key ] = array(
                        'tanggal' => $tanggal,
                        'kode_menu' => $kode_menu,
                        'kode_item' => $kode_item,
                        'satuan' => $satuan,
                        'qty' => (float) $qty
                    );
                } else {
                    $data[ $key ]['qty'] += (float) $qty;
                }
            }
            $numrow++; // Tambah 1 setiap kali looping
        }

        return $data;
    }

    public function injekBomTr() {
        /* TR */
        $data = array(
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302048', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302415', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302041', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302099', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302097', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302044', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302041', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302303', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302263', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302341', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302489', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302097', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302043', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302232', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302061', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302139', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302281', 'GRAM', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302467', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302032', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302098', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302420', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302402', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302402', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302342', 'ML', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302393', 'ML', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302343', 'ML', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501033', 0, 1, 'BRG2302196', 'GRAM', 0,04, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2310010', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302366', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2504002', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302413', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302230', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302329', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302014', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302109', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501034', 0, 1, 'BRG2302472', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2508011', 'GRAM', 0,003, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2508012', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302425', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2408010', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302570', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302378', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302442', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2308004', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302191', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302280', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2310006', 'ML', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2508012', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302425', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2408010', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302570', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302378', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302442', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302093', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302505', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501035', 0, 1, 'BRG2302085', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302229', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302420', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302235', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302400', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302542', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2504002', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302230', 'GRAM', 0,02, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302393', 'ML', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2310006', 'ML', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302036', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2505001', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501036', 0, 1, 'BRG2302358', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302510', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2308004', 'ML', 75, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302025', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302161', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302252', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302041', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302263', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501039', 0, 1, 'BRG2302291', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2502002', 'GRM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302099', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302097', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302400', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302252', 'GRAM', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302388', 'ML', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302312', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302426', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302161', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302041', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302166', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501040', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302140', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302099', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302097', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302400', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302252', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302388', 'ML', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302312', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302161', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302041', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302166', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501043', 0, 1, 'BRG2302267', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2311005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302510', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302084', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302472', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302406', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302196', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302099', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302116', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302342', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501044', 0, 1, 'BRG2302230', 'GRAM', 0,05, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302151', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302252', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302365', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302307', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2506002', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302406', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302085', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302038', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302039', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302343', 'ML', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501045', 0, 1, 'BRG2302570', 'ML', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302432', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302349', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2309001', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302483', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302218', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302362', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501046', 0, 1, 'BRG2302400', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302510', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302041', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302426', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302218', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302097', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302099', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2309071', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302085', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501047', 0, 1, 'BRG2302342', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302212', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302480', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302311', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302043', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302165', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302480', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302116', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501048', 0, 1, 'BRG2302043', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2407005', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302349', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302570', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302098', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302101', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302515', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501049', 0, 1, 'BRG2302043', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302548', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302341', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302044', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302099', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302139', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302165', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302467', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302472', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302237', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302025', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302251', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302195', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501051', 0, 1, 'BRG2302230', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302418', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302403', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302400', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302406', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302570', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302252', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302230', 'GRAM', 0,05, 1, 'item'),
            array('2025-12-01', 'MNU2501052', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501055', 0, 1, 'BRG2302245', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501055', 0, 1, 'BRG2302425', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501055', 0, 1, 'BRG2302248', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501055', 0, 1, 'BRG2308003', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501055', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501056', 0, 1, 'BRG2302124', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501056', 0, 1, 'BRG2302085', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501056', 0, 1, 'BRG2309071', 'ML', 250, 1, 'item'),
            array('2025-12-01', 'MNU2501057', 0, 1, 'BRG2302165', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501057', 0, 1, 'BRG2302425', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501057', 0, 1, 'BRG2302248', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501057', 0, 1, 'BRG2308003', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501057', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501058', 0, 1, 'BRG2302469', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501058', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501060', 0, 1, 'BRG2302397', 'GRAM', 300, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302081', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302194', 'GRM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302472', 'GRAM', 68, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302505', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302094', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302131', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302188', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301662', 0, 1, 'BRG2302034', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302142', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302066', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302295', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302498', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302236', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302426', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302161', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302335', 'GRAM', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2408005', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302546', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302407', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302039', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302424', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302429', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302267', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302004', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302252', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302477', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302314', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302495', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302362', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302364', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302287', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302043', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302542', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302549', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302114', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302422', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302329', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302407', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302136', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302480', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302472', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302484', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302350', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511001', 0, 1, 'BRG2302329', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302390', 'SLICE', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302314', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302256', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302295', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302329', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302199', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302199', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301579', 0, 1, 'BRG2302054', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302390', 'SLICE', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302314', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302256', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302477', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302295', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302329', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302407', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302407', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511002', 0, 1, 'BRG2302331', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302038', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302139', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302477', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302497', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302346', 'GRAM', 550, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302403', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302403', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302472', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302109', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302364', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302362', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302053', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302477', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302472', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302043', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2409001', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302082', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302300', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302410', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2302478', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302339', 'GRM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302295', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302416', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302040', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302472', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302002', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302293', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302089', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302096', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2408004', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302193', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302045', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302477', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302204', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302470', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302468', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302291', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302039', 'GRAM', 16, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302475', 'GRAM', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302040', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302042', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302489', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301695', 0, 1, 'BRG2302410', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302042', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301690', 0, 1, 'BRG2302196', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302139', 'GRAM', 165, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302319', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302089', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302101', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302042', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302252', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2309021', 'PCS', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302091', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302090', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302091', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302252', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302090', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302091', 'GRAM', 170, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302230', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302252', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302090', 'GRAM', 170, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302099', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302040', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302191', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302045', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302485', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302371', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302460', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302226', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302143', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302295', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302485', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302074', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302543', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302038', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511010', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511010', 0, 1, 'BRG2302371', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2511010', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511010', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511010', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2309071', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302081', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302085', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302191', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302505', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302472', 'GRAM', 68, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302194', 'GRM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301676', 0, 1, 'BRG2302117', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302066', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302081', 'GRAM', 38, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302393', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302023', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302485', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302188', 'ML', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301668', 0, 1, 'BRG2302382', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2302093', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2302127', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2302125', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2302085', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2302472', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2508011', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511017', 0, 1, 'BRG2508010', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2310006', 'ML', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2302044', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2302098', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2310011', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2302441', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301577', 0, 1, 'BRG2302366', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302505', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302392', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302510', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302240', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2503002', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302485', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302191', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302392', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302346', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302340', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302051', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302505', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302191', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302392', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302346', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302505', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302094', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302392', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302362', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302364', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302400', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302348', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2310001', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302346', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302173', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302140', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302099', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302291', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302334', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302023', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302360', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302426', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302312', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302460', 'POTONG', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302068', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302166', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505035', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302151', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302252', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302365', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302307', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2506002', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302085', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302542', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505041', 0, 1, 'BRG2302570', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302204', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302099', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302097', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302400', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302252', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302388', 'ML', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302312', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302426', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302398', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501038', 0, 1, 'BRG2302166', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2310006', 'ML', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2302044', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2302098', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2310011', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2302441', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301576', 0, 1, 'BRG2302366', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302185', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302158', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301574', 0, 1, 'BRG2302311', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302476', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302493', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302543', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302038', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302348', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302420', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302423', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302497', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505021', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2502001', 'GRM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302545', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302362', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302493', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302167', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302047', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302178', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505022', 0, 1, 'BRG2302131', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302432', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302267', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302493', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302348', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302420', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302423', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302497', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505023', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302497', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302187', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2310010', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302153', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302233', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302281', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302140', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302545', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302362', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302493', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302348', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302047', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302178', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505024', 0, 1, 'BRG2302131', 'ML', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302432', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302364', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302362', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302281', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302233', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302365', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302497', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302346', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302497', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302497', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302165', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302041', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301580', 0, 1, 'BRG2302099', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302510', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2503002', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302348', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302161', 'GRAM', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302312', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302460', 'POTONG', 9, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302426', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302497', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302165', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302497', 'GRAM', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302230', 'GRAM', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2301727', 0, 1, 'BRG2302342', 'ML', 0,002, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302477', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302466', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302041', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302166', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302165', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302426', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302172', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302161', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302312', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302281', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302191', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302341', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302043', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302467', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302497', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302061', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302023', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302365', 'GRAM', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302467', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302032', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302099', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302420', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302402', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302342', 'ML', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302393', 'ML', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302542', 'GRAM', 0,01, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505009', 0, 1, 'BRG2302196', 'GRAM', 0,04, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302229', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302420', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302467', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302497', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302542', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2504002', 'GRAM', 0,005, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302230', 'GRAM', 0,02, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302393', 'ML', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2310006', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302157', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2505001', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505012', 0, 1, 'BRG2302358', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302505', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302094', 'GRAM', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2309071', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302340', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302044', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302041', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302039', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302319', 'PCS', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302472', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302029', 'GRAM', 0,002, 1, 'item'),
            array('2025-12-01', 'MNU2505007', 0, 1, 'BRG2302085', 'GRAM', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2505071', 0, 1, 'BRG2302231', 'GRAM', 300, 1, 'item'),
            array('2025-12-01', 'MNU2505071', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2505071', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505071', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301488', 0, 1, 'BRG2302220', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301488', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301488', 0, 1, 'BRG2309071', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301488', 0, 1, 'BRG2410002', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2505079', 0, 1, 'BRG2302061', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2505079', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2505079', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505079', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301493', 0, 1, 'BRG2302230', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301493', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301493', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301493', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301492', 0, 1, 'BRG2302230', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301492', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301492', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301492', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511011', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511011', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511011', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2511012', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511012', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511012', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2505096', 0, 1, 'BRG2302123', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505096', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505096', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2505097', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2505097', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505097', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301517', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301517', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301517', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301517', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301516', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301516', 0, 1, 'BRG2309071', 'ML', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301516', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301516', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301520', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301520', 0, 1, 'BRG2302188', 'ML', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301520', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301520', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301519', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301519', 0, 1, 'BRG2302188', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301519', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301519', 0, 1, 'BRG2309086', 'PCS', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301523', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301523', 0, 1, 'BRG2302188', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301523', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301523', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301522', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301522', 0, 1, 'BRG2302188', 'ML', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301522', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301522', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301479', 0, 1, 'BRG2302570', 'ML', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301479', 0, 1, 'BRG2302230', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301479', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301479', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2302123', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2302454', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2302455', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2302188', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301537', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2302454', 'ML', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2302455', 'ML', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2302188', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2410002', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301536', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301539', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301539', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301539', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301539', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511019', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2511019', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511019', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301538', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301538', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301538', 0, 1, 'BRG2302196', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301538', 0, 1, 'BRG2410002', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2309071', 'ML', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2302333', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2302167', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301413', 0, 1, 'BRG2302101', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301414', 0, 1, 'BRG2302575', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301414', 0, 1, 'BRG2302495', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301414', 0, 1, 'BRG2302230', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301414', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301412', 0, 1, 'BRG2302426', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301412', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301412', 0, 1, 'BRG2302311', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301412', 0, 1, 'BRG2302310', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301411', 0, 1, 'BRG2302231', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301411', 0, 1, 'BRG2508012', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301411', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301411', 0, 1, 'BRG2302460', 'POTONG', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301411', 0, 1, 'BRG2302458', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301409', 0, 1, 'BRG2302442', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301409', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301409', 0, 1, 'BRG2508012', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301409', 0, 1, 'BRG2302575', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301409', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301407', 0, 1, 'BRG2302167', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301407', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301407', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301407', 0, 1, 'BRG2302575', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301408', 0, 1, 'BRG2508012', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301408', 0, 1, 'BRG2302398', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301408', 0, 1, 'BRG2508012', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301410', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301410', 0, 1, 'BRG2302557', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301410', 0, 1, 'BRG2302495', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301410', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301410', 0, 1, 'BRG2302575', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301553', 0, 1, 'BRG2302124', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301553', 0, 1, 'BRG2302125', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301553', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301553', 0, 1, 'BRG2302188', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301549', 0, 1, 'BRG2302124', 'GRAM', 18, 1, 'item'),
            array('2025-12-01', 'MNU2301549', 0, 1, 'BRG2302188', 'ML', 56, 1, 'item'),
            array('2025-12-01', 'MNU2301549', 0, 1, 'BRG2309071', 'ML', 28, 1, 'item'),
            array('2025-12-01', 'MNU2302365', 0, 1, 'BRG2302560', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301428', 0, 1, 'BRG2302561', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301415', 0, 1, 'BRG2302563', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511021', 0, 1, 'BRG2302564', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301429', 0, 1, 'BRG2302567', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2505055', 0, 1, 'BRG2311003', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301420', 0, 1, 'BRG2302572', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301424', 0, 1, 'BRG2302576', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2505111', 0, 1, 'BRG2302571', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2309014', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302497', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302281', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301617', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301730', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302237', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302044', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302195', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302025', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301663', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302045', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302042', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2502007', 'GRM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302263', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302341', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302489', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302097', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302043', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501041', 0, 1, 'BRG2302233', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302247', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302344', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302284', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302570', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302249', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301621', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301711', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301712', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302392', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302485', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2309071', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302472', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302082', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302393', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302188', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505004', 0, 1, 'BRG2302542', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302179', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302482', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302237', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302371', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2505036', 0, 1, 'BRG2302252', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302044', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302179', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511005', 0, 1, 'BRG2302002', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302485', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2309071', 'ML', 80, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302472', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302392', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302188', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2302082', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309032', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302038', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302496', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302047', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302358', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2309009', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302038', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302496', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302047', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302358', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2309007', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302038', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302496', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302047', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302358', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2309006', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302038', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302496', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302047', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302358', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2309008', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302196', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302303', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302068', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302309', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302280', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302233', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301714', 0, 1, 'BRG2302285', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302237', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302371', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301618', 0, 1, 'BRG2302252', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301713', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302098', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301673', 0, 1, 'BRG2302365', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302487', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302486', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302479', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301679', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302480', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302486', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301674', 0, 1, 'BRG2302335', 'GRAM', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302097', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302101', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302045', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301728', 0, 1, 'BRG2302341', 'ML', 15, 1, 'item'),
        );
        /* END - TR */

        /* CEK KODE MENU */
        $siap_injek = 1;
        foreach ($data as $key => $value) {
            $m_menu = new \Model\Storage\Menu_model();
            $d_menu = $m_menu->where('kode_menu', $value[1])->first();

            if ( !$d_menu ) {
                cetak_r('KODE MENU '.$value[1].' TIDAK DI TEMUKAN');
                $siap_injek = 0;
            }
        }
        /* END - CEK KODE MENU */

        /* CEK KODE BARANG */
        $siap_injek = 1;
        foreach ($data as $key => $value) {
            $m_brg = new \Model\Storage\Item_model();
            $d_brg = $m_brg->where('kode', $value[4])->first();

            if ( !$d_brg ) {
                cetak_r('KODE BARANG '.$value[4].' TIDAK DI TEMUKAN');
                $siap_injek = 0;
            }
        }
        /* END - CEK KODE BARANG */

        /* INJEK */
        if ( $siap_injek == 1 ) {
            /* END - INJEK */
            foreach ($data as $key => $value) {
                $m_bom = new \Model\Storage\Bom_model();
                $d_bom = $m_bom->where('tgl_berlaku', $value[0])->where('menu_kode', $value[1])->first();
    
                $bom_id = null;
    
                if ( !$d_bom ) {
                    $m_bom = new \Model\Storage\Bom_model();
                    $m_bom->tgl_berlaku = $value[0];
                    $m_bom->menu_kode = $value[1];
                    $m_bom->additional = $value[2];
                    $m_bom->nama = null;
                    $m_bom->jml_porsi = $value[3];
                    $m_bom->save();
    
                    $bom_id = $m_bom->id;
    
                    $deskripsi_log = 'di-injek oleh ' . $this->userdata['detail_user']['nama_detuser'];
                    Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
                } else {
                    $bom_id = $d_bom->id;
                }
    
                $m_bomd = new \Model\Storage\BomDet_model();
                $d_bomd = $m_bomd->where('id_header', $bom_id)->where('item_kode', $value[4])->first();

                if ( !$d_bomd ) {
                    $m_bd = new \Model\Storage\BomDet_model();
                    $m_bd->id_header = $bom_id;
                    $m_bd->item_kode = $value[4];
                    $m_bd->satuan = $value[5];
                    $m_bd->pengali = $value[7];
                    $m_bd->jumlah = $value[6];
                    $m_bd->jenis = $value[8];
                    $m_bd->save();
                } else {
                    $m_bd = new \Model\Storage\BomDet_model();
                    $m_bd->where('id', $d_bomd->id)->update(
                        array(
                            'jumlah' => ($d_bomd->jumlah + $value[6])
                        )
                    );
                }
            }
        }
    }

    public function injekBomGtr() {
        /* GTR */
        $data = array(
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302477', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302477', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302339', 'GRM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302477', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302226', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302101', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302224', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302331', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302339', 'GRM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302477', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302226', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302101', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302224', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302331', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302240', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302516', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302339', 'GRM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302240', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302101', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302224', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302516', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302136', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302240', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302516', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302074', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302240', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302516', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302096', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302038', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302271', 'GRAM', 140, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302188', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302086', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302032', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302084', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501022', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302140', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302543', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302038', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302545', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302362', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302357', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302349', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302044', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302041', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302348', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302047', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302178', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501024', 0, 1, 'BRG2302131', 'ML', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301283', 0, 1, 'BRG2302187', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302066', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302139', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302301', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302102', 'GRAM', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302502', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302343', 'ML', 6, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2502003', 0, 1, 'BRG2302196', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302197', 'GRAM', 420, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2408005', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2502001', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302143', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302101', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302040', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302486', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302324', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302342', 'ML', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302343', 'ML', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302114', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301210', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302143', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2408005', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302410', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302426', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302161', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302498', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302101', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302042', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301211', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302143', 'GRAM', 350, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302218', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302043', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302101', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302342', 'ML', 4, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302343', 'ML', 6, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302410', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302045', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302546', 'PCS', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302429', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302004', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302339', 'GRM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302199', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302039', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302424', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2508002', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302429', 'PCS', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302267', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302295', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302004', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302252', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302048', 'GRAM', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302326', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302477', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302364', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302362', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302331', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302477', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302364', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302362', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302331', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302477', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302314', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302495', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302362', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302364', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302287', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302043', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302542', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302549', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302114', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302422', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302329', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302407', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302075', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302226', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302196', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302101', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302075', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302477', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302196', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302331', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501012', 0, 1, 'BRG2302101', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302075', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302038', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302196', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302136', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302516', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302101', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301280', 0, 1, 'BRG2302425', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301280', 0, 1, 'BRG2302333', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301280', 0, 1, 'BRG2408010', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301280', 0, 1, 'BRG2302352', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301280', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302066', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302301', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302102', 'GRAM', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302502', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302473', 'PCS', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302288', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302023', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302019', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302196', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301277', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301312', 0, 1, 'BRG2302032', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301312', 0, 1, 'BRG2302477', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301312', 0, 1, 'BRG2302114', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302139', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302082', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2308001', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302362', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302364', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302307', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302114', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301271', 0, 1, 'BRG2302472', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302467', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302042', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302045', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302099', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302039', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302335', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302114', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301313', 0, 1, 'BRG2302206', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302136', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302480', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302472', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302484', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302350', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301281', 0, 1, 'BRG2302329', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302139', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302546', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302086', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302417', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302543', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302249', 'ML', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302084', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302096', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301314', 0, 1, 'BRG2302101', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302256', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302314', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302498', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302390', 'SLICE', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302329', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302199', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302199', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302472', 'GRAM', 65, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302400', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301329', 0, 1, 'BRG2302422', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302139', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302084', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302086', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302032', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302350', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302390', 'SLICE', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302314', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302256', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302295', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302329', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302199', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302199', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301331', 0, 1, 'BRG2302054', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302390', 'SLICE', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302314', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302256', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302477', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302267', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302295', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302329', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302407', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302407', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511003', 0, 1, 'BRG2302331', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2407005', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302042', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302101', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302497', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302309', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302172', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302460', 'PCS', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302398', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302410', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302335', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301219', 0, 1, 'BRG2302230', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301282', 0, 1, 'BRG2302423', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301282', 0, 1, 'BRG2302346', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302211', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2408005', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302211', 'GRAM', 400, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2408005', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302211', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302295', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302497', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302236', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2408005', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302477', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302205', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302547', 'GRAM', 85, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302139', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2409006', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302350', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301335', 0, 1, 'BRG2302366', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302319', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302460', 'PCS', 0,15, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302475', 'GRAM', 0,3, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302267', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302472', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302495', 'GRAM', 65, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302497', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302467', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302236', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302295', 'GRAM', 55, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302314', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302088', 'GRAM', 0,15, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302252', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302267', 'GRAM', 300, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302045', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302358', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302082', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302036', 'ML', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301284', 0, 1, 'BRG2302335', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302213', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302101', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302040', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302485', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302099', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302343', 'ML', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302472', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302480', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302213', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302402', 'ML', 65, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302295', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302042', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2508012', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302485', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302343', 'ML', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302472', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302480', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302213', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302470', 'PCS', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302485', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302480', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302343', 'ML', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302472', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302082', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301226', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302271', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302346', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302314', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302329', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302497', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302131', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302350', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302188', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301228', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302197', 'GRAM', 400, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302252', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302295', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302495', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302497', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302236', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302422', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2408005', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302197', 'GRAM', 420, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2408005', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302197', 'GRAM', 420, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302295', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302309', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302236', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302410', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302230', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2408005', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302224', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302136', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302461', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302249', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302101', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302038', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302543', 'GRAM', 55, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302461', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302401', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302477', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302193', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302032', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302284', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302247', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302114', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302196', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301248', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302240', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302261', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2408005', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302139', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302417', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302226', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302040', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302305', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302416', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302298', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302040', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301164', 0, 1, 'BRG2302295', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301164', 0, 1, 'BRG2302497', 'GRAM', 55, 1, 'item'),
            array('2025-12-01', 'MNU2301164', 0, 1, 'BRG2302236', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301164', 0, 1, 'BRG2302495', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301164', 0, 1, 'BRG2302314', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302282', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302283', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302319', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302066', 'GRAM', 110, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302410', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302286', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302300', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302219', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302038', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302543', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302295', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302410', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2408010', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301289', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2302300', 'GRAM', 75, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2302298', 'GRAM', 140, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2408010', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2302295', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301288', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302477', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302472', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302043', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2409001', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302082', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302300', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302410', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2302151', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302339', 'GRM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302416', 'GRAM', 65, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302139', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302472', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302045', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302075', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302416', 'GRAM', 65, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302139', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302472', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302045', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302548', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302139', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302546', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302497', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302422', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302407', 'ML', 14, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302226', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302040', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302339', 'GRM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302295', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302416', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302040', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302075', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302295', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302416', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302096', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302040', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301294', 0, 1, 'BRG2302320', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301294', 0, 1, 'BRG2302403', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301294', 0, 1, 'BRG2302407', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301294', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302045', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302139', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302040', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302066', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302472', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302139', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302020', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302546', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302086', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302219', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302417', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302543', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302038', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302416', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302084', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302226', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302486', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302472', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302240', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302136', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302096', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302193', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302410', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302114', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302196', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302226', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302295', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302467', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302339', 'GRM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302472', 'GRAM', 95, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302045', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302271', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302193', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302342', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302410', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302196', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301262', 0, 1, 'BRG2302343', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302472', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302240', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302136', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302193', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302343', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301263', 0, 1, 'BRG2302342', 'ML', 9, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302472', 'GRAM', 90, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302139', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302002', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302293', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302089', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302096', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2408004', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302193', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302040', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302045', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302477', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302114', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302467', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302236', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302295', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302550', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302475', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302089', 'GRAM', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302460', 'PCS', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302475', 'GRAM', 0,2, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302378', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302257', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302454', 'ML', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302066', 'GRAM', 85, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302472', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302237', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301165', 0, 1, 'BRG2302161', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302395', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302350', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302395', 'GRAM', 140, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302131', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302543', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302086', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302032', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302084', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302185', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302364', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302362', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301268', 0, 1, 'BRG2302038', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302271', 'GRAM', 140, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302086', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302032', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302187', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302084', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302038', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302082', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302042', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302489', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301166', 0, 1, 'BRG2302410', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302309', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302099', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302042', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302230', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302261', 'GRAM', 0,1, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511006', 0, 1, 'BRG2302196', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302139', 'GRAM', 165, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302319', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302089', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302101', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302042', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302252', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2309021', 'PCS', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302438', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302452', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302317', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302218', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302553', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302143', 'GRAM', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302472', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302295', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302456', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302291', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302230', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302267', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302040', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302150', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302472', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302063', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302293', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302040', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302424', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302204', 'GRAM', 300, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302099', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302042', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302303', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302263', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302309', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302398', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302063', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302291', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302040', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301201', 0, 1, 'BRG2302497', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302091', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302090', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302091', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302038', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302252', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302090', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302091', 'GRAM', 170, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302267', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302543', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302230', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302252', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302090', 'GRAM', 170, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302197', 'GRAM', 210, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302414', 'GRAM', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302461', 'PCS', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302042', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302309', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302410', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302196', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302114', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302204', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302414', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302309', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302039', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302063', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302291', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302040', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302204', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302414', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302309', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302161', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302039', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302218', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302042', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302063', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302291', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302252', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302204', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302414', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302040', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302309', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302063', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302291', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302252', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302424', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302039', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302271', 'GRAM', 110, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302461', 'PCS', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302400', 'ML', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302101', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302303', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302061', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302042', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302045', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302161', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302230', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2408005', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302114', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302039', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302040', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302271', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302461', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302400', 'ML', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302101', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302303', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302061', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302042', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302161', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302066', 'GRAM', 110, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302230', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302066', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2408005', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302410', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302196', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301206', 0, 1, 'BRG2302114', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302543', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302086', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302417', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302222', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302227', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302416', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302219', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302139', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302054', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302053', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302191', 'GRAM', 4, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302546', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302114', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302515', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301207', 0, 1, 'BRG2302249', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302101', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302039', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302099', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302040', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302191', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302045', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302485', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302371', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302460', 'PCS', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302226', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302143', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302295', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302485', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302074', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302543', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302038', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302045', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302191', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302410', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302335', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301301', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301301', 0, 1, 'BRG2302371', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301301', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301301', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301301', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302472', 'GRAM', 70, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302066', 'GRAM', 125, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302475', 'GRAM', 0,25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302460', 'PCS', 0,15, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302205', 'GRAM', 14, 1, 'item'),
            array('2025-12-01', 'MNU2301321', 0, 1, 'BRG2302475', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301321', 0, 1, 'BRG2302371', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301321', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301321', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301321', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301167', 0, 1, 'BRG2302459', 'PCS', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301167', 0, 1, 'BRG2302371', 'GRAM', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301167', 0, 1, 'BRG2302096', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301167', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301167', 0, 1, 'BRG2302191', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302505', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302392', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302085', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302472', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302186', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302191', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302093', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301278', 0, 1, 'BRG2302188', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2302093', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2302127', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2302125', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2302085', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2302472', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2508011', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2402016', 0, 1, 'BRG2508010', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302445', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302366', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302472', 'GRAM', 67, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302441', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302044', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302094', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301340', 0, 1, 'BRG2302131', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302441', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302044', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302041', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302550', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302366', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302153', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302400', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302400', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302135', 'ML', 0,001, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302358', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302047', 'GRAM', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301339', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301087', 0, 1, 'BRG2302231', 'GRAM', 500, 1, 'item'),
            array('2025-12-01', 'MNU2301087', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301087', 0, 1, 'BRG2309071', 'ML', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301087', 0, 1, 'BRG2410002', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301072', 0, 1, 'BRG2302543', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301072', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301072', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301072', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301075', 0, 1, 'BRG2302220', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301075', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301075', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301075', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301099', 0, 1, 'BRG2302497', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301099', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301099', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301099', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301098', 0, 1, 'BRG2302497', 'GRAM', 300, 1, 'item'),
            array('2025-12-01', 'MNU2301098', 0, 1, 'BRG2302196', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301098', 0, 1, 'BRG2309071', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301098', 0, 1, 'BRG2410002', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2301101', 0, 1, 'BRG2302425', 'GRAM', 350, 1, 'item'),
            array('2025-12-01', 'MNU2301101', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301101', 0, 1, 'BRG2309071', 'ML', 75, 1, 'item'),
            array('2025-12-01', 'MNU2301101', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301100', 0, 1, 'BRG2302425', 'GRAM', 700, 1, 'item'),
            array('2025-12-01', 'MNU2301100', 0, 1, 'BRG2302196', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301100', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301100', 0, 1, 'BRG2410002', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301071', 0, 1, 'BRG2302378', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301071', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301071', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301071', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301070', 0, 1, 'BRG2302378', 'PCS', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301070', 0, 1, 'BRG2302196', 'GRAM', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301070', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301070', 0, 1, 'BRG2410002', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301079', 0, 1, 'BRG2302230', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301079', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301079', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301079', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301078', 0, 1, 'BRG2302230', 'GRAM', 200, 1, 'item'),
            array('2025-12-01', 'MNU2301078', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301078', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301078', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301119', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301119', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301119', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301118', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301118', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301118', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2511013', 0, 1, 'BRG2302123', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511013', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511013', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2511014', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2511014', 0, 1, 'BRG2309071', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511014', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301103', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301103', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301103', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301103', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301102', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301102', 0, 1, 'BRG2309071', 'ML', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301102', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301102', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301109', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301109', 0, 1, 'BRG2302188', 'ML', 80, 1, 'item'),
            array('2025-12-01', 'MNU2301109', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301109', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301108', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301108', 0, 1, 'BRG2302188', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301108', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301108', 0, 1, 'BRG2309086', 'PCS', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301107', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301107', 0, 1, 'BRG2302188', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301107', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301107', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301106', 0, 1, 'BRG2302123', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301106', 0, 1, 'BRG2302188', 'ML', 120, 1, 'item'),
            array('2025-12-01', 'MNU2301106', 0, 1, 'BRG2309071', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301106', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301065', 0, 1, 'BRG2302570', 'ML', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301065', 0, 1, 'BRG2302230', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301065', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301065', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2302123', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2302454', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2302455', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2302188', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301121', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2302123', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2302454', 'ML', 40, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2302455', 'ML', 45, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2302188', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2410002', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2309071', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301120', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301033', 0, 1, 'BRG2302125', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301033', 0, 1, 'BRG2302188', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301033', 0, 1, 'BRG2309071', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301033', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301032', 0, 1, 'BRG2302125', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301032', 0, 1, 'BRG2302188', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301032', 0, 1, 'BRG2309071', 'ML', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301032', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301126', 0, 1, 'BRG2302469', 'GRAM', 0,3, 1, 'item'),
            array('2025-12-01', 'MNU2301126', 0, 1, 'BRG2302230', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301126', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301126', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301126', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301124', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301124', 0, 1, 'BRG2302230', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301124', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301124', 0, 1, 'BRG2302196', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301124', 0, 1, 'BRG2410002', 'GRAM', 160, 1, 'item'),
            array('2025-12-01', 'MNU2301123', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301123', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301123', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301123', 0, 1, 'BRG2410002', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511018', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2511018', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511018', 0, 1, 'BRG2309086', 'PCS', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301122', 0, 1, 'BRG2302469', 'GRAM', 0,5, 1, 'item'),
            array('2025-12-01', 'MNU2301122', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301122', 0, 1, 'BRG2302196', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301122', 0, 1, 'BRG2410002', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2302038', 0, 1, 'BRG2302560', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301014', 0, 1, 'BRG2302561', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301001', 0, 1, 'BRG2302563', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2511020', 0, 1, 'BRG2302564', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301015', 0, 1, 'BRG2302567', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301018', 0, 1, 'BRG2311003', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301006', 0, 1, 'BRG2302572', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301010', 0, 1, 'BRG2302576', 'CAN', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301744', 0, 1, 'BRG2302571', 'BTL', 1, 1, 'item'),
            array('2025-12-01', 'MNU2301745', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302301', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301193', 0, 1, 'BRG2302139', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302281', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302495', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302261', 'GRAM', 0.08, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302295', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302236', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302393', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301215', 0, 1, 'BRG2302196', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302336', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302388', 'ML', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302324', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302393', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301322', 0, 1, 'BRG2302407', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302135', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302324', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302384', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302407', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302403', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302570', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301323', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302247', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302344', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302284', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302570', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302249', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301324', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302179', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301256', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301243', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501017', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302196', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511004', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511007', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511008', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302393', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302196', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2502011', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302221', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302082', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302485', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302188', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302045', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302038', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301218', 0, 1, 'BRG2302393', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301221', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301222', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302497', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301223', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302497', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302281', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302495', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302261', 'GRAM', 0.08, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302295', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302236', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302477', 'GRAM', 110, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302309', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302280', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302233', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302195', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301325', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301315', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302480', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302486', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302098', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301224', 0, 1, 'BRG2302365', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302480', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302486', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301225', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302247', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302344', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302284', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302570', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302249', 'ML', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302283', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302196', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301229', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2306004', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302497', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301231', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301246', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501018', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501014', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501019', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301247', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301232', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501015', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301249', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302044', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302179', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302002', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301250', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501020', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302303', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302161', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302280', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302233', 'GRAM', 7, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301194', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501016', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302495', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302134', 'ML', 7, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302096', 'GRAM', 8, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302099', 'GRAM', 9, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302543', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302191', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501021', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302179', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302155', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302196', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302388', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302252', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301252', 0, 1, 'BRG2302288', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302098', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301258', 0, 1, 'BRG2302365', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301259', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302406', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302335', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302343', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302388', 'ML', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301260', 0, 1, 'BRG2302342', 'ML', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302179', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301261', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302143', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302237', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302371', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301264', 0, 1, 'BRG2302252', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302044', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302179', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302196', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301265', 0, 1, 'BRG2302002', 'GRAM', 35, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302301', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302139', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2302234', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302479', 'GRAM', 250, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302486', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302237', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302472', 'GRAM', 65, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302045', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302161', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2302280', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301316', 0, 1, 'BRG2309071', 'ML', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302487', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302082', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302524', 'GRAM', 3, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302472', 'GRAM', 62, 1, 'item'),
            array('2025-12-01', 'MNU2301296', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302400', 'ML', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302230', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301267', 0, 1, 'BRG2302393', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302237', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302371', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301270', 0, 1, 'BRG2302252', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302237', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302044', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302195', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302196', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302025', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301279', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302344', 'ML', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302284', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302570', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301198', 0, 1, 'BRG2302129', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302303', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302161', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302517', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302424', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301199', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302303', 'GRAM', 30, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302218', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302161', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302196', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302517', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301200', 0, 1, 'BRG2302424', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301202', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301203', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302497', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302489', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302196', 'GRAM', 12, 1, 'item'),
            array('2025-12-01', 'MNU2311015', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2511009', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2309071', 'ML', 220, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302043', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302360', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302038', 'GRAM', 100, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302196', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302335', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301204', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302497', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301205', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302098', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302196', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302116', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301298', 0, 1, 'BRG2302365', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302487', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302486', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302479', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301299', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302480', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302486', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302034', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302114', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2301300', 0, 1, 'BRG2302335', 'GRAM', 1,5, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302101', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302099', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302393', 'ML', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302196', 'GRAM', 6, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302042', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302045', 'GRAM', 50, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302172', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302161', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302426', 'GRAM', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302309', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302195', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302252', 'ML', 20, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302489', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302281', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302233', 'GRAM', 2, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302025', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302495', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302261', 'GRAM', 0.08, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302295', 'GRAM', 60, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302236', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2408005', 'GRAM', 150, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302281', 'GRAM', 15, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302191', 'GRAM', 10, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302410', 'GRAM', 25, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302196', 'GRAM', 5, 1, 'item'),
            array('2025-12-01', 'MNU2501029', 0, 1, 'BRG2302263', 'GRAM', 15, 1, 'item'),
        );
        /* END - GTR */

        /* CEK KODE MENU */
        $siap_injek = 1;
        foreach ($data as $key => $value) {
            $m_menu = new \Model\Storage\Menu_model();
            $d_menu = $m_menu->where('kode_menu', $value[1])->first();

            if ( !$d_menu ) {
                cetak_r('KODE MENU '.$value[1].' TIDAK DI TEMUKAN');
                $siap_injek = 0;
            }
        }
        /* END - CEK KODE MENU */

        /* CEK KODE BARANG */
        $siap_injek = 1;
        foreach ($data as $key => $value) {
            $m_brg = new \Model\Storage\Item_model();
            $d_brg = $m_brg->where('kode', $value[4])->first();

            if ( !$d_brg ) {
                cetak_r('KODE BARANG '.$value[4].' TIDAK DI TEMUKAN');
                $siap_injek = 0;
            }
        }
        /* END - CEK KODE BARANG */

        /* INJEK */
        if ( $siap_injek == 1 ) {
            /* END - INJEK */
            foreach ($data as $key => $value) {
                $m_bom = new \Model\Storage\Bom_model();
                $d_bom = $m_bom->where('tgl_berlaku', $value[0])->where('menu_kode', $value[1])->first();
    
                $bom_id = null;
    
                if ( !$d_bom ) {
                    $m_bom = new \Model\Storage\Bom_model();
                    $m_bom->tgl_berlaku = $value[0];
                    $m_bom->menu_kode = $value[1];
                    $m_bom->additional = $value[2];
                    $m_bom->nama = null;
                    $m_bom->jml_porsi = $value[3];
                    $m_bom->save();
    
                    $bom_id = $m_bom->id;
    
                    $deskripsi_log = 'di-injek oleh ' . $this->userdata['detail_user']['nama_detuser'];
                    Modules::run( 'base/event/save', $m_bom, $deskripsi_log );
                } else {
                    $bom_id = $d_bom->id;
                }
    
                $m_bomd = new \Model\Storage\BomDet_model();
                $d_bomd = $m_bomd->where('id_header', $bom_id)->where('item_kode', $value[4])->first();

                if ( !$d_bomd ) {
                    $m_bd = new \Model\Storage\BomDet_model();
                    $m_bd->id_header = $bom_id;
                    $m_bd->item_kode = $value[4];
                    $m_bd->satuan = $value[5];
                    $m_bd->pengali = $value[7];
                    $m_bd->jumlah = $value[6];
                    $m_bd->jenis = $value[8];
                    $m_bd->save();
                } else {
                    $m_bd = new \Model\Storage\BomDet_model();
                    $m_bd->where('id', $d_bomd->id)->update(
                        array(
                            'jumlah' => ($d_bomd->jumlah + $value[6])
                        )
                    );
                }
            }
        }
    }
}
<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Laporan cost per menu: HPP (dari BOM) dibandingkan harga jual, per resto dan periode.
 *
 * - Penjualan: faktur aktif (mstatus = 1) beserta faktur gabungannya.
 * - HPP: BOM menu yang berlaku di tanggal penjualan, harga bahan terakhir sampai Tgl Akhir.
 * - Penjualan bersih = total item dikurangi PPN dan service charge (harga jual sudah termasuk keduanya).
 */
class CostMenu extends Public_Controller {

    private $pathView = 'report/cost_menu/';
    private $url;
    private $hakAkses;

    private $bom = null;
    private $bomDet = array();
    private $hppBom = array();

    function __construct()
    {
        parent::__construct();
        $this->url = $this->current_base_uri;
        $this->hakAkses = hakAkses($this->url);
    }

    public function index()
    {
        if ( $this->hakAkses['a_view'] == 1 ) {
            $this->add_external_js(
                array(
                    "assets/select2/js/select2.min.js",
                    'assets/report/cost_menu/js/cost-menu.js'
                )
            );
            $this->add_external_css(
                array(
                    "assets/select2/css/select2.min.css"
                )
            );
            $data = $this->includes;

            $content['branch'] = $this->getBranch();

            $data['title_menu'] = 'Laporan Cost per Menu';
            $data['view'] = $this->load->view($this->pathView . 'index', $content, TRUE);

            $this->load->view($this->template, $data);
        } else {
            showErrorAkses();
        }
    }

    public function getLists()
    {
        if ( $this->hakAkses['a_view'] != 1 ) {
            showErrorAkses();
            return;
        }

        $filter = $this->getFilter();
        if ( empty($filter) ) {
            echo '<h4>Tanggal atau resto tidak valid.</h4>';
            return;
        }

        $content['data'] = $this->getData( $filter );
        $this->load->view($this->pathView . 'list', $content);
    }

    public function exportExcel()
    {
        if ( $this->hakAkses['a_view'] != 1 ) {
            showErrorAkses();
            return;
        }

        $filter = $this->getFilter();
        if ( empty($filter) ) {
            show_404();
            return;
        }

        $data = $this->getData( $filter );

        $arr_header = array('RESTO', 'KODE_MENU', 'MENU', 'HPP_PER_PORSI', 'HARGA_JUAL', 'HARGA_BERSIH', 'COST_PERSEN', 'QTY', 'PENJUALAN', 'PENJUALAN_BERSIH', 'TOTAL_HPP', 'MARGIN', 'KETERANGAN');
        $angka = function ($v) {
            return ($v === null) ? array('value' => '-', 'data_type' => 'string') : array('value' => round($v, 2), 'data_type' => 'decimal2');
        };

        $arr_column = array();
        foreach ($data['rows'] as $v) {
            $arr_column[] = array(
                'RESTO' => array('value' => $v['resto'], 'data_type' => 'string'),
                'KODE_MENU' => array('value' => $v['menu_kode'], 'data_type' => 'string'),
                'MENU' => array('value' => $v['menu_nama'], 'data_type' => 'string'),
                'HPP_PER_PORSI' => $angka($v['hpp']),
                'HARGA_JUAL' => $angka($v['harga']),
                'HARGA_BERSIH' => $angka($v['harga_bersih']),
                'COST_PERSEN' => $angka($v['cost']),
                'QTY' => $angka($v['qty']),
                'PENJUALAN' => $angka($v['total']),
                'PENJUALAN_BERSIH' => $angka($v['bersih']),
                'TOTAL_HPP' => $angka($v['total_hpp']),
                'MARGIN' => $angka($v['margin']),
                'KETERANGAN' => array('value' => $v['ket'], 'data_type' => 'string')
            );
        }

        $fileName = 'export_cost_menu_'.str_replace('-', '', $filter['start_date']).'_'.str_replace('-', '', $filter['end_date']).'_'.date('His');

        Modules::run( 'base/ExportExcel/exportExcelUsingSpreadSheet', $fileName, $arr_header, $arr_column );

        $this->load->helper('download');
        force_download('export_excel/'.$fileName.'.xlsx', NULL);
    }

    private function getBranch()
    {
        $m_branch = new \Model\Storage\Branch_model();
        $d_branch = $m_branch->orderBy('nama', 'asc')->get();

        return ($d_branch->count() > 0) ? $d_branch->toArray() : array();
    }

    /* parameter dari URL; null bila tidak valid */
    private function getFilter()
    {
        $start_date = (string) $this->input->get('start_date');
        $end_date = (string) $this->input->get('end_date');
        $branch = (string) $this->input->get('branch');

        $pola = '/^\d{4}-\d{2}-\d{2}$/';
        if ( !preg_match($pola, $start_date) || !preg_match($pola, $end_date) || $start_date > $end_date ) {
            return null;
        }

        $kode_branch = array_map(function ($v) { return trim($v['kode_branch']); }, $this->getBranch());
        if ( $branch != 'all' && !in_array($branch, $kode_branch) ) {
            return null;
        }

        return array(
            'start_date' => $start_date,
            'end_date' => $end_date,
            'branch' => $branch,
            'semua_menu' => ($this->input->get('semua_menu') == 1)
        );
    }

    private function query($sql)
    {
        $m_conf = new \Model\Storage\Conf();
        $d = $m_conf->hydrateRaw( $sql );

        return ($d->count() > 0) ? $d->toArray() : array();
    }

    private function getData( $filter )
    {
        $this->load->library('BomHpp');
        $this->bomhpp->setTanggal( $filter['end_date'] );

        $nama_resto = array();
        foreach ($this->getBranch() as $v) {
            $nama_resto[ trim($v['kode_branch']) ] = $v['nama'];
        }

        $menu = array();
        foreach ($this->query("select kode_menu, nama, harga_jual, branch_kode, ppn, service_charge, status from menu order by id") as $v) {
            $menu[ trim($v['kode_menu']) ] = $v;
        }

        $rows = array();
        foreach ($this->getPenjualan( $filter ) as $v) {
            $kode = trim($v['menu_kode']);
            $resto = trim($v['branch']);
            $key = $resto.'|'.$kode;

            if ( !isset($rows[ $key ]) ) {
                $rows[ $key ] = $this->barisBaru($resto, $nama_resto, $kode, isset($menu[ $kode ]) ? $menu[ $kode ]['nama'] : $v['menu_nama']);
            }

            $rows[ $key ]['qty'] += (float) $v['jumlah'];
            $rows[ $key ]['total'] += (float) $v['total'];
            $rows[ $key ]['bersih'] += (float) $v['bersih'];

            $hpp = $this->hppMenu($kode, $v['tanggal']);
            if ( $hpp === null ) {
                $rows[ $key ]['tanpa_hpp'] = true;
            } else {
                $rows[ $key ]['total_hpp'] += $hpp['hpp'] * $v['jumlah'];
                $rows[ $key ]['kurang'] = $rows[ $key ]['kurang'] || $hpp['kurang'];
            }
        }

        foreach ($rows as $key => $v) {
            /* sebagian penjualan tanpa BOM: total HPP tidak bisa dipakai */
            if ( $v['tanpa_hpp'] || $v['qty'] == 0 ) {
                $rows[ $key ]['total_hpp'] = null;
                $rows[ $key ]['ket'] = 'Belum ada BOM';
            }
            $r = &$rows[ $key ];
            if ( $r['qty'] != 0 ) {
                $r['harga'] = $r['total'] / $r['qty'];
                $r['harga_bersih'] = $r['bersih'] / $r['qty'];
            }
            if ( $r['total_hpp'] !== null ) {
                $r['hpp'] = $r['total_hpp'] / $r['qty'];
                $r['margin'] = $r['bersih'] - $r['total_hpp'];
                $r['cost'] = ($r['bersih'] > 0) ? $r['total_hpp'] / $r['bersih'] * 100 : null;
                $r['ket'] = $r['kurang'] ? 'Harga bahan belum lengkap' : '';
            }
            unset($r);
        }

        /* menu aktif yang tidak terjual di periode ini */
        if ( $filter['semua_menu'] ) {
            foreach ($menu as $kode => $m) {
                $resto = trim($m['branch_kode']);
                $key = $resto.'|'.$kode;

                if ( $m['status'] != 1 || isset($rows[ $key ]) || ($filter['branch'] != 'all' && $resto != $filter['branch']) ) {
                    continue;
                }

                $r = $this->barisBaru($resto, $nama_resto, $kode, $m['nama']);
                $r['harga'] = (float) $m['harga_jual'];
                $r['harga_bersih'] = $r['harga'] / (($m['ppn'] == 1) ? 1.1 : 1) / (($m['service_charge'] == 1) ? 1.1 : 1);

                $hpp = $this->hppMenu($kode, $filter['end_date']);
                if ( $hpp === null ) {
                    $r['total_hpp'] = null;
                    $r['ket'] = 'Belum ada BOM';
                } else {
                    $r['hpp'] = $hpp['hpp'];
                    $r['cost'] = ($r['harga_bersih'] > 0) ? $hpp['hpp'] / $r['harga_bersih'] * 100 : null;
                    $r['kurang'] = $hpp['kurang'];
                    $r['ket'] = $hpp['kurang'] ? 'Harga bahan belum lengkap' : '';
                }

                $rows[ $key ] = $r;
            }
        }

        $rows = array_values($rows);
        usort($rows, function ($a, $b) {
            if ( $a['resto'] != $b['resto'] ) {
                return strcmp($a['resto'], $b['resto']);
            }
            if ( $a['total'] != $b['total'] ) {
                return ($a['total'] < $b['total']) ? 1 : -1;
            }
            return strcmp($a['menu_nama'], $b['menu_nama']);
        });

        $sum = array('qty' => 0, 'total' => 0, 'bersih' => 0, 'bersih_hpp' => 0, 'total_hpp' => 0, 'tanpa_bom' => 0, 'penjualan_tanpa_bom' => 0, 'kurang' => 0);
        foreach ($rows as $v) {
            $sum['qty'] += $v['qty'];
            $sum['total'] += $v['total'];
            $sum['bersih'] += $v['bersih'];
            if ( $v['total_hpp'] === null ) {
                $sum['tanpa_bom']++;
                $sum['penjualan_tanpa_bom'] += $v['bersih'];
            } else {
                $sum['bersih_hpp'] += $v['bersih'];
                $sum['total_hpp'] += $v['total_hpp'];
                $sum['kurang'] += $v['kurang'] ? 1 : 0;
            }
        }
        $sum['margin'] = $sum['bersih_hpp'] - $sum['total_hpp'];
        $sum['cost'] = ($sum['bersih_hpp'] > 0) ? $sum['total_hpp'] / $sum['bersih_hpp'] * 100 : null;

        return array('rows' => $rows, 'sum' => $sum);
    }

    private function barisBaru($resto, $nama_resto, $kode, $nama)
    {
        return array(
            'resto' => isset($nama_resto[ $resto ]) ? $nama_resto[ $resto ] : $resto,
            'menu_kode' => $kode,
            'menu_nama' => $nama,
            'qty' => 0,
            'total' => 0,
            'bersih' => 0,
            'harga' => null,
            'harga_bersih' => null,
            'hpp' => null,
            'cost' => null,
            'total_hpp' => 0,
            'margin' => null,
            'tanpa_hpp' => false,
            'kurang' => false,
            'ket' => ''
        );
    }

    /* penjualan per resto, menu, dan tanggal */
    private function getPenjualan( $filter )
    {
        $periode = "j.mstatus = 1 and j.tgl_trans >= '".$filter['start_date']."' and j.tgl_trans < dateadd(day, 1, '".$filter['end_date']."')";
        if ( $filter['branch'] != 'all' ) {
            $periode .= " and j.branch = '".$filter['branch']."'";
        }

        return $this->query("
            select
                f.branch,
                ji.menu_kode,
                max(ji.menu_nama) as menu_nama,
                f.tanggal,
                sum(ji.jumlah) as jumlah,
                sum(ji.total) as total,
                sum(ji.total - isnull(ji.ppn, 0) - isnull(ji.service_charge, 0)) as bersih
            from jual_item ji
            inner join
                (
                    select kode_faktur, max(branch) as branch, convert(varchar(10), min(tgl_trans), 120) as tanggal
                    from
                    (
                        select j.kode_faktur, j.branch, j.tgl_trans from jual j where ".$periode."

                        union all

                        select jg.faktur_kode_gabungan, j.branch, j.tgl_trans
                        from jual_gabungan jg
                        inner join jual j on j.kode_faktur = jg.faktur_kode
                        where ".$periode."
                    ) x
                    group by kode_faktur
                ) f
                on
                    f.kode_faktur = ji.faktur_kode
            group by
                f.branch,
                ji.menu_kode,
                f.tanggal
        ");
    }

    /* HPP per porsi memakai BOM yang berlaku di tanggal itu; null bila menu belum punya BOM */
    private function hppMenu($menu_kode, $tanggal)
    {
        if ( $this->bom === null ) {
            $this->bom = array();
            /* urut naik: BOM terakhir yang cocok = tgl_berlaku terbaru, lalu id terbesar */
            foreach ($this->query("select id, menu_kode, convert(varchar(10), tgl_berlaku, 120) as tgl_berlaku, jml_porsi from bom where menu_kode is not null order by tgl_berlaku, id") as $v) {
                $this->bom[ trim($v['menu_kode']) ][] = $v;
            }
            foreach ($this->query("select id_header, item_kode, satuan, pengali, jumlah, jenis from bom_det where jumlah > 0") as $v) {
                $this->bomDet[ $v['id_header'] ][] = $v;
            }
        }

        $bom = null;
        if ( isset($this->bom[ $menu_kode ]) ) {
            foreach ($this->bom[ $menu_kode ] as $v) {
                if ( $v['tgl_berlaku'] <= $tanggal ) {
                    $bom = $v;
                }
            }
        }
        if ( empty($bom) || empty($this->bomDet[ $bom['id'] ]) ) {
            return null;
        }

        if ( !isset($this->hppBom[ $bom['id'] ]) ) {
            $total = 0;
            $kurang = false;
            foreach ($this->bomDet[ $bom['id'] ] as $v) {
                $h = $this->bomhpp->harga($v['item_kode'], $v['jenis'], $v['pengali'], $v['satuan']);
                $total += ($h['harga'] === null) ? 0 : $h['harga'] * $v['jumlah'];
                $kurang = $kurang || $h['kurang'];
            }

            $porsi = ($bom['jml_porsi'] > 0) ? $bom['jml_porsi'] : 1;
            $this->hppBom[ $bom['id'] ] = array('hpp' => $total / $porsi, 'kurang' => $kurang);
        }

        return $this->hppBom[ $bom['id'] ];
    }
}

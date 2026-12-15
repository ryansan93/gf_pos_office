<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends Public_Controller
{
	function __construct()
	{
		parent::__construct();
	}

	public function index()
	{
		$this->add_external_js(array(
            "assets/chart/chart.js",
            "assets/home/js/home.js",
        ));
        $this->add_external_css(array(
        ));

		$data = $this->includes;

		$data['title_menu'] = 'Dashboard';

		$content = null;
		$data['view'] = $this->load->view('home/dashboard', $content, true);

		$this->load->view($this->template, $data);
	}

	public function getDataPenjualan()
	{
		$today     = date('Y-m-d');
		$tomorrow  = date('Y-m-d', strtotime('+1 day'));
		$prev_date = prev_date($today, 13);

		// Kerangka 14 hari agar setiap branch punya array total yang aligned
		$date_range = [];
		for ($i = 13; $i >= 0; $i--) {
			$date_range[] = date('Y-m-d', strtotime("-{$i} days"));
		}

		// Warna untuk tiap outlet (bisa ditambah jika lebih dari 4 branch)
		$warna_list = [
			['r' => 255, 'g' => 0,   'b' => 0  ],
			['r' => 0,   'g' => 0,   'b' => 255 ],
			['r' => 0,   'g' => 180, 'b' => 0  ],
			['r' => 255, 'g' => 140, 'b' => 0  ],
		];

		$m_branch = new \Model\Storage\Branch_model();
		$d_branch = $m_branch->orderBy('nama', 'asc')->get()->toArray();

		$_list_outlet = [];
		foreach ($d_branch as $idx => $v_branch) {
			$_list_outlet[ $v_branch['kode_branch'] ] = [
				'nama'       => $v_branch['nama'],
				'warna'      => $warna_list[ $idx % count($warna_list) ],
				'list_total' => [],
			];
		}

		// Query 1x untuk semua branch — JOIN dihapus karena nama sudah ada dari query branch
		$m_conf = new \Model\Storage\Conf();
		$sql = "
			SELECT
				CAST(j.tgl_trans AS DATE) AS tgl_trans,
				j.branch,
				SUM(j.grand_total) AS total
			FROM jual j
			WHERE j.mstatus = 1
			  AND j.tgl_trans >= '{$prev_date} 00:00:00'
			  AND j.tgl_trans <  '{$tomorrow} 00:00:00'
			GROUP BY CAST(j.tgl_trans AS DATE), j.branch
			ORDER BY CAST(j.tgl_trans AS DATE), j.branch
		";
		$d_jual = $m_conf->hydrateRaw($sql);

		// Index hasil query: [kode_branch][tgl] = total
		$total_map = [];
		if ($d_jual->count() > 0) {
			foreach ($d_jual->toArray() as $row) {
				$tgl = substr($row['tgl_trans'], 0, 10);
				$total_map[ $row['branch'] ][ $tgl ] = (float) $row['total'];
			}
		}

		// Label sumbu X chart
		$list_hari = [];
		foreach ($date_range as $tgl) {
			$list_hari[] = substr(strtoupper(tglIndonesia($tgl, '-', ' ')), 0, 6);
		}

		// Isi list_total tiap branch — 0 untuk hari yang tidak ada penjualan
		foreach ($_list_outlet as $kode_branch => &$outlet) {
			$totals = [];
			foreach ($date_range as $tgl) {
				$totals[] = isset($total_map[$kode_branch][$tgl]) ? $total_map[$kode_branch][$tgl] : 0;
			}
			$outlet['list_total'] = $totals;
		}
		unset($outlet);

		$this->result['status']  = 1;
		$this->result['content'] = [
			'list_hari'   => $list_hari,
			'list_outlet' => array_values($_list_outlet),
		];

		display_json($this->result);
	}
}
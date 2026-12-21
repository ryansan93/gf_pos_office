<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * HPP bahan BOM berdasarkan harga terakhir tiap barang.
 *
 * Harga barang (per satuan dasar): penerimaan barang terakhir; bila belum pernah diterima,
 * adjustment in / stok opname terakhir.
 *
 * Konversi satuan: di master satuan, sebagian barang menyimpan pengali terbalik, misal
 * CHEERS 19 LTR: satuan dasar GLN, ML pengali 19000 (artinya 1 GLN = 19000 ML). Untuk
 * GRAM/ML/PCS terhadap satuan dasar berupa kemasan, pengali dipakai sebagai pembagi.
 *
 * Bahan berupa resep (BOM lain): biaya resep dibagi total isi resep (jumlah semua
 * bahannya, KG/LITER dihitung 1000), karena BOM tidak menyimpan hasil jadi resep.
 */
class BomHpp
{
    private $harga = null;
    private $tanggal = null;
    private $item = array();
    private $dasar = array();
    private $master = array();
    private $resep = array();
    private $isi = array();
    private $memo = array();

    /**
     * Pakai harga terakhir sampai tanggal tertentu (yyyy-mm-dd). Bila barang belum punya
     * harga sebelum tanggal itu, dipakai harga pertama sesudahnya. null = harga terbaru.
     */
    public function setTanggal($tanggal)
    {
        $this->tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal) ? $tanggal : null;
        $this->harga = null;
        $this->memo = array();
        $this->item = $this->dasar = $this->master = $this->resep = $this->isi = array();
    }

    /**
     * @return array harga per satuan baris (null bila tidak ada harga), dan apakah
     *               ada bahan yang belum punya harga (kurang)
     */
    public function harga($item_kode, $jenis, $pengali, $satuan)
    {
        $this->muat();

        $kode = trim($item_kode);

        list($dasar, $kurang) = $this->hargaDasar($kode, $jenis, 0);
        $faktor = $this->faktor($kode, $satuan, $pengali);

        return array(
            'harga' => ($dasar === null || $faktor === null) ? null : $dasar * $faktor,
            'kurang' => $kurang || $faktor === null
        );
    }

    /**
     * Jumlah satuan dasar dalam 1 satuan baris BOM; null bila konversinya tidak diketahui.
     * Konversi diambil dari master satuan, pengali di baris BOM hanya cadangan.
     */
    private function faktor($kode, $satuan, $pengali)
    {
        $pengali = (float) $pengali;
        if ( !isset($this->dasar[ $kode ]) ) {
            return ($pengali > 0) ? $pengali : 1;
        }

        $satuan = strtoupper(trim($satuan));
        $dasar = $this->dasar[ $kode ];
        $kecil = array('GRAM', 'ML');
        $besar = array('KG', 'LITER', 'LTR');

        if ( $satuan == $dasar || (in_array($dasar, $kecil) && in_array($satuan, $kecil)) ) {
            return 1;
        }
        if ( in_array($dasar, $kecil) && in_array($satuan, $besar) ) {
            return 1000;
        }
        if ( in_array($dasar, $besar) && in_array($satuan, $kecil) ) {
            return 1 / 1000;
        }

        if ( isset($this->master[ $kode ][ $satuan ]) ) {
            $pg = $this->master[ $kode ][ $satuan ];
        } else if ( $pengali > 1 ) {
            $pg = $pengali;
        } else {
            return null;
        }

        if ( !in_array($dasar, $kecil) && in_array($satuan, array('GRAM', 'ML', 'PCS')) ) {
            if ( $pg > 1 ) {
                return 1 / $pg;
            }
            /* 1 gram / ml tidak mungkin sama dengan 1 kemasan */
            return in_array($satuan, $kecil) ? null : $pg;
        }

        return $pg;
    }

    /* harga per satuan dasar */
    private function hargaDasar($kode, $jenis, $level)
    {
        if ( isset($this->item[ $kode ]) || !$this->adalahResep($kode, $jenis) ) {
            return isset($this->harga[ $kode ]) ? array($this->harga[ $kode ], false) : array(null, true);
        }

        if ( isset($this->memo[ $kode ]) ) {
            return $this->memo[ $kode ];
        }

        /* batasi kedalaman supaya resep yang saling memakai tidak berputar terus */
        if ( $level > 5 || empty($this->isi[ $kode ]) ) {
            return array(null, true);
        }

        $biaya = 0;
        $total_isi = 0;
        $kurang = false;
        $ada_harga = false;
        foreach ($this->isi[ $kode ] as $v) {
            $total_isi += $v['jumlah'] * (in_array($v['satuan'], array('KG', 'LITER', 'LTR')) ? 1000 : 1);

            list($h, $k) = $this->hargaDasar($v['item_kode'], $v['jenis'], $level + 1);
            $f = $this->faktor($v['item_kode'], $v['satuan'], $v['pengali']);
            $kurang = $kurang || $k || $f === null;
            if ( $h !== null && $f !== null ) {
                $biaya += $v['jumlah'] * $f * $h;
                $ada_harga = true;
            }
        }

        $hasil = ($ada_harga && $total_isi > 0) ? array($biaya / $total_isi, $kurang) : array(null, true);
        $this->memo[ $kode ] = $hasil;

        return $hasil;
    }

    private function adalahResep($kode, $jenis)
    {
        return isset($this->resep[ $kode ]) && ($this->resep[ $kode ] == 1 || $jenis == 'bom');
    }

    private function muat()
    {
        if ( $this->harga !== null ) {
            return;
        }

        $this->harga = array();

        $urut = "x.prioritas, x.tgl desc, x.kode desc";
        if ( $this->tanggal ) {
            $sebelum = "case when x.tgl < dateadd(day, 1, '".$this->tanggal."')";
            $urut = $sebelum." then 0 else 1 end, x.prioritas, ".$sebelum." then x.tgl end desc, x.tgl, x.kode desc";
        }

        foreach ($this->query("
            select item_kode, harga from
            (
                select
                    x.item_kode,
                    x.harga,
                    row_number() over (partition by x.item_kode order by ".$urut.") as urut
                from
                (
                    select rtrim(d.item_kode) as item_kode, d.harga / d.pengali as harga, h.tgl_terima as tgl, 1 as prioritas, h.kode_terima as kode
                    from terima_item d join terima h on h.kode_terima = d.terima_kode
                    where d.harga > 0 and d.pengali > 0
                    union all
                    select rtrim(d.item_kode), d.harga / d.pengali, h.tgl_adjin, 2, h.kode_adjin
                    from adjin_item d join adjin h on h.kode_adjin = d.adjin_kode
                    where d.harga > 0 and d.pengali > 0
                    union all
                    select rtrim(d.item_kode), d.harga / d.pengali, h.tanggal, 2, h.kode_stok_opname
                    from stok_opname_det d join stok_opname h on h.id = d.id_header
                    where d.harga > 0 and d.pengali > 0
                ) x
            ) y
            where
                y.urut = 1
        ") as $v) {
            $this->harga[ $v['item_kode'] ] = (float) $v['harga'];
        }

        foreach ($this->query("select rtrim(kode) as kode from item") as $v) {
            $this->item[ $v['kode'] ] = true;
        }

        foreach ($this->query("select rtrim(item_kode) as kode, satuan, pengali from item_satuan where pengali > 0 order by id") as $v) {
            $this->master[ $v['kode'] ][ strtoupper(trim($v['satuan'])) ] = (float) $v['pengali'];
        }

        /* satuan dasar (pengali 1) tiap barang */
        foreach ($this->query("select rtrim(item_kode) as kode, satuan from item_satuan where pengali = 1 order by id") as $v) {
            $this->dasar[ $v['kode'] ] = strtoupper(trim($v['satuan']));
        }

        foreach ($this->query("select id, additional from bom") as $v) {
            $this->resep[ $v['id'] ] = $v['additional'];
        }

        foreach ($this->query("select id_header, rtrim(item_kode) as item_kode, satuan, jumlah, pengali, jenis from bom_det where jumlah > 0") as $v) {
            $this->isi[ $v['id_header'] ][] = array(
                'item_kode' => $v['item_kode'],
                'jumlah' => (float) $v['jumlah'],
                'pengali' => $v['pengali'],
                'satuan' => strtoupper(trim($v['satuan'])),
                'jenis' => $v['jenis']
            );
        }
    }

    private function query($sql)
    {
        $m_conf = new \Model\Storage\Conf();
        $d = $m_conf->hydrateRaw( $sql );

        return ($d->count() > 0) ? $d->toArray() : array();
    }
}

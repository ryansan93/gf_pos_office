<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Baca & validasi file Excel untuk import Adjustment In / Adjustment Out.
 *
 * Format kolom (baris pertama = judul kolom):
 *   Adjustment In  : TANGGAL, GUDANG, KETERANGAN, KODE_ITEM, SATUAN, JUMLAH, HARGA
 *   Adjustment Out : TANGGAL, GUDANG, KETERANGAN, KODE_ITEM, SATUAN, JUMLAH
 *
 * Baris dengan TANGGAL + GUDANG + KETERANGAN yang sama digabung menjadi satu dokumen adjustment.
 */
class Adjustment_import
{
    private $tipe = 'in';

    public function __construct($config = array())
    {
        if ( !empty($config['tipe']) ) {
            $this->tipe = $config['tipe'];
        }
    }

    public function adaHarga()
    {
        return $this->tipe == 'in';
    }

    public function arrHeader()
    {
        $header = array('TANGGAL', 'GUDANG', 'KETERANGAN', 'KODE_ITEM', 'SATUAN', 'JUMLAH');
        if ( $this->adaHarga() ) {
            $header[] = 'HARGA';
        }

        return $header;
    }

    /**
     * Baca file excel menjadi array baris (belum divalidasi).
     */
    public function baca( $path )
    {
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($path);
        // formatData = false -> tanggal & angka dibaca apa adanya, tidak tergantung format sel
        $sheet = $spreadsheet->getActiveSheet()->toArray(null, true, false, true);

        $data = array();
        $numrow = 0;
        foreach ($sheet as $row) {
            $numrow++;

            // Baris pertama adalah judul kolom
            if ( $numrow == 1 ) {
                continue;
            }

            $tanggal = $this->normalTanggal( $row['A'] );
            $gudang_kode = trim((string) $row['B']);
            $keterangan = strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $row['C'])));
            $item_kode = trim((string) $row['D']);
            $satuan = trim((string) $row['E']);
            $jumlah = $this->normalAngka( $row['F'] );
            $harga = $this->adaHarga() ? $this->normalAngka( $row['G'] ) : '';

            // Lewati baris yang benar-benar kosong
            if ( $tanggal == '' && $gudang_kode == '' && $keterangan == '' && $item_kode == '' && $satuan == '' && $jumlah == '' && $harga == '' ) {
                continue;
            }

            $data[] = array(
                'baris' => $numrow,
                'tanggal' => $tanggal,
                'gudang_kode' => $gudang_kode,
                'keterangan' => $keterangan,
                'item_kode' => $item_kode,
                'satuan' => $satuan,
                'jumlah' => $jumlah,
                'harga' => $harga
            );
        }

        return $data;
    }

    /**
     * Validasi tiap baris: tanggal, gudang, keterangan, item, satuan, jumlah (> 0) dan harga (untuk In).
     * Return array($err, $keterangan_error).
     */
    public function validasi( $data )
    {
        // ambil master sekali saja (bukan per baris)
        $gudang = $this->masterGudang( $data );
        $satuan = $this->masterSatuan( $data );

        $err = 0;
        $ket = null;
        foreach ($data as $value) {
            $pesan = array();

            if ( $value['tanggal'] == '' ) {
                $pesan[] = 'TANGGAL KOSONG';
            } else if ( !$this->tanggalValid($value['tanggal']) ) {
                $pesan[] = 'TANGGAL '.$value['tanggal'].' TIDAK VALID (format yyyy-mm-dd)';
            }

            if ( $value['gudang_kode'] == '' ) {
                $pesan[] = 'GUDANG KOSONG';
            } else if ( !isset($gudang[ $value['gudang_kode'] ]) ) {
                $pesan[] = 'GUDANG '.$value['gudang_kode'].' TIDAK DITEMUKAN';
            }

            if ( $value['keterangan'] == '' ) {
                $pesan[] = 'KETERANGAN KOSONG';
            }

            if ( $value['item_kode'] == '' ) {
                $pesan[] = 'KODE BARANG KOSONG';
            } else if ( !isset($satuan[ $value['item_kode'] ]) ) {
                $pesan[] = 'KODE BRG '.$value['item_kode'].' TIDAK DITEMUKAN';
            } else if ( $value['satuan'] == '' ) {
                $pesan[] = 'SATUAN KOSONG';
            } else if ( !isset($satuan[ $value['item_kode'] ][ $value['satuan'] ]) ) {
                $pesan[] = 'SATUAN '.$value['satuan'].' PADA KODE BRG '.$value['item_kode'].' TIDAK DITEMUKAN';
            }

            if ( !is_numeric($value['jumlah']) || (float) $value['jumlah'] <= 0 ) {
                $pesan[] = 'JUMLAH HARUS ANGKA LEBIH DARI 0';
            }

            if ( $this->adaHarga() && (!is_numeric($value['harga']) || (float) $value['harga'] < 0) ) {
                $pesan[] = 'HARGA HARUS ANGKA (BOLEH 0)';
            }

            if ( count($pesan) > 0 ) {
                $err = 1;
                $ket .= ( empty($ket) ? '' : '<br>' ) . 'BARIS '.$value['baris'].' : '.implode(', ', $pesan);
            }
        }

        return array($err, $ket);
    }

    /**
     * Kelompokkan baris (yang sudah valid) menjadi dokumen adjustment.
     * Tiap dokumen: tanggal, gudang_kode, keterangan, detail[item_kode, satuan, pengali, jumlah, harga].
     */
    public function kelompok( $data )
    {
        $satuan = $this->masterSatuan( $data );

        $dokumen = array();
        foreach ($data as $value) {
            $key = $value['tanggal'].'|'.$value['gudang_kode'].'|'.$value['keterangan'];

            if ( !isset($dokumen[$key]) ) {
                $dokumen[$key] = array(
                    'tanggal' => $value['tanggal'],
                    'gudang_kode' => $value['gudang_kode'],
                    'keterangan' => $value['keterangan'],
                    'detail' => array()
                );
            }

            $dokumen[$key]['detail'][] = array(
                'item_kode' => $value['item_kode'],
                'satuan' => $value['satuan'],
                'pengali' => $satuan[ $value['item_kode'] ][ $value['satuan'] ],
                'jumlah' => (float) $value['jumlah'],
                'harga' => $this->adaHarga() ? (float) $value['harga'] : null
            );
        }

        // dokumen paling lama diproses lebih dulu
        uasort($dokumen, function($a, $b) {
            return strcmp($a['tanggal'], $b['tanggal']);
        });

        return array_values($dokumen);
    }

    private function masterGudang( $data )
    {
        $kode = array();
        foreach ($data as $value) {
            if ( $value['gudang_kode'] != '' ) {
                $kode[ $value['gudang_kode'] ] = $value['gudang_kode'];
            }
        }

        $result = array();
        foreach (array_chunk(array_values($kode), 500) as $chunk) {
            $m_gudang = new \Model\Storage\Gudang_model();
            foreach ($m_gudang->whereIn('kode_gudang', $chunk)->get() as $d) {
                $result[ $d->kode_gudang ] = 1;
            }
        }

        return $result;
    }

    /**
     * Return array[item_kode][satuan] = pengali, hanya untuk item yang ada di file.
     */
    private function masterSatuan( $data )
    {
        $kode = array();
        foreach ($data as $value) {
            if ( $value['item_kode'] != '' ) {
                $kode[ $value['item_kode'] ] = $value['item_kode'];
            }
        }

        $result = array();
        foreach (array_chunk(array_values($kode), 500) as $chunk) {
            $m_item = new \Model\Storage\Item_model();
            foreach ($m_item->whereIn('kode', $chunk)->get() as $d) {
                $result[ $d->kode ] = array();
            }

            $m_is = new \Model\Storage\ItemSatuan_model();
            foreach ($m_is->whereIn('item_kode', $chunk)->get() as $d) {
                $result[ $d->item_kode ][ $d->satuan ] = (float) $d->pengali;
            }
        }

        return $result;
    }

    private function normalAngka( $val )
    {
        if ( is_int($val) || is_float($val) ) {
            return (string) $val;
        }

        return trim(preg_replace('/\s/u', '', str_replace(',', '', (string) $val)));
    }

    /**
     * Terima tanggal bertipe tanggal Excel (angka), yyyy-mm-dd, atau dd/mm/yyyy. Hasil: yyyy-mm-dd
     * (kalau tidak dikenali, dikembalikan apa adanya supaya tampil di pesan error).
     */
    private function normalTanggal( $val )
    {
        if ( is_int($val) || is_float($val) ) {
            $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject( $val );
            return $dt->format('Y-m-d');
        }

        $val = trim(preg_replace('/\s/u', ' ', (string) $val));

        if ( preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $val, $m) ) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        if ( preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $val, $m) ) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $val;
    }

    private function tanggalValid( $tanggal )
    {
        if ( !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m) ) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}

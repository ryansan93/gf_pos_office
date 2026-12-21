<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cetakan BOM (PDF) yang digambar langsung lewat canvas Dompdf (tanpa HTML),
 * supaya ratusan BOM sekaligus tetap cepat dan hemat memori. Satu BOM satu halaman
 * (BOM yang bahannya panjang berlanjut ke halaman berikutnya).
 */
class BomPdf
{
    const FONT = 'Helvetica';
    const FONT_BOLD = 'Helvetica-Bold';
    const FONT_ITALIC = 'Helvetica-Oblique';

    private $canvas;
    private $w;
    private $h;
    private $ml = 42;
    private $mt = 42;
    private $mb = 48;
    private $y;

    /**
     * @param array  $list      hasil BillOfMaterial::getDataCetak()
     * @param string $nama_user nama pencetak
     * @return string isi PDF
     */
    public function render($list, $nama_user)
    {
        $this->canvas = new \Dompdf\Adapter\CPDF('a4', 'portrait');
        $this->w = $this->canvas->get_width();
        $this->h = $this->canvas->get_height();

        $cetak = 'Dicetak oleh '.strtoupper($this->txt($nama_user)).' pada '.date('d-m-Y H:i');

        $first = true;
        foreach ($list as $bom) {
            if ( !$first ) {
                $this->canvas->new_page();
            }
            $first = false;

            $this->drawBom($bom);
            $this->text($this->ml, $this->y + 18, $cetak, self::FONT, 8, array(0.27, 0.27, 0.27));
        }

        return $this->canvas->output();
    }

    /* ---------------------------------------------------------------- */

    private function drawBom($bom)
    {
        $c = $this->canvas;
        $right = $this->w - $this->ml;
        $this->y = $this->mt;

        $this->text($this->ml, $this->y, 'BILL OF MATERIAL (BOM)', self::FONT_BOLD, 14);
        $this->y += 20;
        $c->line($this->ml, $this->y, $right, $this->y, array(0, 0, 0), 1.5);
        $this->y += 12;

        $info = array();
        if ( !empty($bom['nama_menu']) ) {
            $info[] = array('Menu', strtoupper($bom['nama_menu']).(!empty($bom['kode_menu']) ? ' ('.$bom['kode_menu'].')' : ''), true);
        }
        if ( !empty($bom['nama_bom']) ) {
            $info[] = array('Nama BOM', strtoupper($bom['nama_bom']), false);
        }
        if ( !empty($bom['nama_branch']) ) {
            $info[] = array('Branch', strtoupper($bom['nama_branch']), false);
        }
        $info[] = array('Tgl Berlaku', strtoupper($this->tgl($bom['tgl_berlaku'])), false);
        $info[] = array('Jumlah Porsi', $this->angka($bom['jml_porsi'], 0), false);
        $info[] = array('Additional', ($bom['additional'] == 1) ? 'YA' : 'TIDAK', false);

        foreach ($info as $row) {
            $this->text($this->ml, $this->y, $row[0], self::FONT, 10);
            $this->text($this->ml + 90, $this->y, ':', self::FONT, 10);
            $this->text($this->ml + 100, $this->y, $row[1], $row[2] ? self::FONT_BOLD : self::FONT, 10);
            $this->y += 14;
        }
        $this->y += 6;

        /* tabel satuan (BOM additional) */
        if ( $bom['additional'] == 1 && !empty($bom['satuan']) ) {
            $this->text($this->ml, $this->y, 'Satuan', self::FONT_BOLD, 10);
            $this->y += 14;

            $cols = array(array(200, 'Satuan', 'L'), array(100, 'Pengali', 'R'));
            $this->tableRow($cols, array('Satuan', 'Pengali'), true);
            foreach ($bom['satuan'] as $s) {
                $this->tableRow($cols, array($s['satuan'], $this->angka($s['pengali'], 0)), false, $bom);
            }
            $this->y += 10;
        }

        /* tabel bahan */
        $this->text($this->ml, $this->y, 'Daftar Bahan', self::FONT_BOLD, 10);
        $this->y += 14;

        $lebar = $this->w - 2 * $this->ml;
        $cols = array(
            array(24, 'No', 'C'),
            array(70, 'Kode', 'L'),
            array($lebar - 24 - 70 - 42 - 52 - 58 - 70, 'Item', 'L'),
            array(42, 'Satuan', 'C'),
            array(52, 'Jumlah', 'R'),
            array(58, 'Harga', 'R'),
            array(70, 'HPP', 'R')
        );
        $head = array('No', 'Kode', 'Item', 'Satuan', 'Jumlah', 'Harga', 'HPP');
        $this->tableRow($cols, $head, true);

        if ( empty($bom['detail']) ) {
            $this->tableRow(array(array($lebar, '', 'L')), array('Data tidak ditemukan.'), false, $bom, $cols, $head);
        } else {
            $no = 0;
            foreach ($bom['detail'] as $d) {
                $no++;
                $nama = strtoupper($d['nama']).(($d['jenis'] == 'bom') ? ' (resep)' : '');
                $this->tableRow($cols, array($no, strtoupper($d['item_kode']), $nama, $d['satuan'], $this->angka($d['jumlah'], 2),
                    ($d['harga'] === null) ? '-' : $this->angka($d['harga'], 2),
                    ($d['hpp'] === null) ? '-' : $this->angka($d['hpp'], 2).($d['kurang'] ? ' *' : '')
                ), false, $bom, $cols, $head);
            }

            $label = array(array($lebar - 70, '', 'R'), array(70, '', 'R'));
            $porsi = ($bom['jml_porsi'] > 0) ? $bom['jml_porsi'] : 1;
            $this->tableRow($label, array('Total HPP', $this->angka($bom['total_hpp'], 2)), false, $bom, $cols, $head);
            $this->tableRow($label, array('HPP per Porsi', $this->angka($bom['total_hpp'] / $porsi, 2)), false, $bom, $cols, $head);

            if ( !empty($bom['tanpa_harga']) ) {
                $this->text($this->ml, $this->y + 4, '* '.$bom['tanpa_harga'].' bahan belum punya harga atau konversi satuan yang lengkap, total HPP lebih kecil dari seharusnya.', self::FONT_ITALIC, 8);
                $this->y += 12;
            }
        }
    }

    /**
     * Satu baris tabel (nama item panjang dibungkus ke baris berikutnya).
     * Bila tidak muat di halaman, pindah ke halaman baru dan ulang judul kolom.
     */
    private function tableRow($cols, $cells, $header, $bom = null, $headCols = null, $headCells = null)
    {
        $size = 9;
        $pad = 4;
        $lh = 11;

        /* bungkus teks tiap sel */
        $lines = array();
        $maxLines = 1;
        foreach ($cols as $i => $col) {
            $font = $header ? self::FONT_BOLD : self::FONT;
            $lines[$i] = $this->wrap($this->txt($cells[$i]), $font, $size, $col[0] - 2 * $pad);
            $maxLines = max($maxLines, count($lines[$i]));
        }
        $rowH = $maxLines * $lh + 2 * $pad - 2;

        if ( !$header && $this->y + $rowH > $this->h - $this->mb ) {
            $this->canvas->new_page();
            $this->y = $this->mt;
            if ( $headCols ) {
                $this->tableRow($headCols, $headCells, true);
            }
        }

        $x = $this->ml;
        foreach ($cols as $i => $col) {
            if ( $header ) {
                $this->canvas->filled_rectangle($x, $this->y, $col[0], $rowH, array(0.93, 0.93, 0.93));
            }
            $this->canvas->rectangle($x, $this->y, $col[0], $rowH, array(0, 0, 0), 0.5);

            $font = $header ? self::FONT_BOLD : self::FONT;
            $ty = $this->y + $pad - 1;
            foreach ($lines[$i] as $ln) {
                $tw = $this->canvas->get_text_width($ln, $font, $size);
                if ( $col[2] == 'R' ) {
                    $tx = $x + $col[0] - $pad - $tw;
                } else if ( $col[2] == 'C' ) {
                    $tx = $x + ($col[0] - $tw) / 2;
                } else {
                    $tx = $x + $pad;
                }
                $this->text($tx, $ty, $ln, $font, $size);
                $ty += $lh;
            }
            $x += $col[0];
        }

        $this->y += $rowH;
    }

    private function wrap($text, $font, $size, $maxw)
    {
        $text = trim($text);
        if ( $text === '' || $this->canvas->get_text_width($text, $font, $size) <= $maxw ) {
            return array($text);
        }

        $lines = array();
        $cur = '';
        foreach (preg_split('/\s+/', $text) as $word) {
            $try = ($cur === '') ? $word : $cur.' '.$word;
            if ( $this->canvas->get_text_width($try, $font, $size) <= $maxw ) {
                $cur = $try;
                continue;
            }
            if ( $cur !== '' ) {
                $lines[] = $cur;
            }
            /* satu kata lebih panjang dari kolom: potong per huruf */
            while ( $this->canvas->get_text_width($word, $font, $size) > $maxw && strlen($word) > 1 ) {
                $n = strlen($word);
                while ( $n > 1 && $this->canvas->get_text_width(substr($word, 0, $n), $font, $size) > $maxw ) {
                    $n--;
                }
                $lines[] = substr($word, 0, $n);
                $word = substr($word, $n);
            }
            $cur = $word;
        }
        if ( $cur !== '' ) {
            $lines[] = $cur;
        }

        return $lines;
    }

    private function text($x, $y, $text, $font, $size, $color = array(0, 0, 0))
    {
        $this->canvas->text($x, $y, $this->txt($text), $font, $size, $color);
    }

    /* Dompdf menerima UTF-8 dan mengonversi ke font PDF sendiri */
    private function txt($s)
    {
        return (string) $s;
    }

    private function angka($n, $dec)
    {
        return number_format((float) $n, $dec, '.', ',');
    }

    private function tgl($tgl)
    {
        $bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
        $t = strtotime(substr($tgl, 0, 10));

        return $t ? date('d', $t).' '.$bulan[(int) date('n', $t)].' '.date('Y', $t) : '-';
    }
}

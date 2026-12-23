<?php
/**
 * TaniLoka - pembuat PDF sederhana (PHP murni, tanpa Composer dan tanpa pustaka luar).
 *
 * Dipakai oleh laporan_pdf.php untuk rekap penjualan. Hanya memakai dua huruf bawaan PDF
 * (Helvetica dan Helvetica-Bold, penyandian WinAnsi/Windows-1252), jadi tidak ada berkas huruf
 * yang perlu ikut dipasang dan hasilnya bisa dibuka di semua pembaca PDF.
 * Koordinat dalam satuan point (1 pt = 1/72 inci) dengan titik (0,0) di pojok kiri atas halaman.
 * Kode kompatibel PHP 5.4 ke atas (juga PHP 7.4 32-bit pada Laragon).
 */
class TlPdf
{
    const PAGE_W = 595.28;   // A4 tegak
    const PAGE_H = 841.89;

    private $pages = array();
    private $cur = -1;
    private $meta = array('title' => '', 'author' => '', 'creator' => 'TaniLoka');
    private $footerLeft = '';
    private static $w = array();

    public function __construct($title = '', $author = '')
    {
        $this->meta['title'] = (string)$title;
        $this->meta['author'] = (string)$author;
    }

    public function setFooterText($text)
    {
        $this->footerLeft = (string)$text;
    }

    public function addPage()
    {
        $this->pages[] = '';
        $this->cur = count($this->pages) - 1;
        return $this->cur + 1;
    }

    public function pageCount()
    {
        return count($this->pages);
    }

    /** Lebar tiap byte (satuan 1/1000 em) untuk Helvetica reguler dan tebal, byte 0-255 (Windows-1252). */
    private static function widths($bold)
    {
        if (!self::$w) {
            self::$w[0] = array(
        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584, 761,
        556, 0, 222, 556, 333, 1000, 556, 556, 333, 1000, 667, 333, 1000, 0, 611, 0,
        0, 222, 222, 333, 333, 350, 556, 1000, 333, 1000, 500, 333, 944, 0, 500, 667,
        278, 333, 556, 556, 556, 556, 260, 556, 333, 737, 370, 556, 584, 333, 737, 333,
        400, 584, 333, 333, 333, 556, 537, 278, 333, 333, 365, 556, 834, 834, 834, 611,
        667, 667, 667, 667, 667, 667, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278,
        722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611,
        556, 556, 556, 556, 556, 556, 889, 500, 556, 556, 556, 556, 278, 278, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 584, 611, 556, 556, 556, 556, 500, 556, 500
            );
            self::$w[1] = array(
        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
        0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584, 761,
        556, 0, 278, 556, 500, 1000, 556, 556, 333, 1000, 667, 333, 1000, 0, 611, 0,
        0, 278, 278, 500, 500, 350, 556, 1000, 333, 1000, 556, 333, 944, 0, 500, 667,
        278, 333, 556, 556, 556, 556, 280, 556, 333, 737, 370, 556, 584, 333, 737, 333,
        400, 584, 333, 333, 333, 611, 556, 278, 333, 333, 365, 556, 834, 834, 834, 611,
        722, 722, 722, 722, 722, 722, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278,
        722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611,
        556, 556, 556, 556, 556, 556, 889, 556, 556, 556, 556, 556, 278, 278, 278, 278,
        611, 611, 611, 611, 611, 611, 611, 584, 611, 611, 611, 611, 611, 556, 611, 556
            );
        }
        return self::$w[$bold ? 1 : 0];
    }

    /** Ubah teks UTF-8 menjadi satu byte per karakter (Windows-1252). Karakter di luar tabel menjadi '?'. */
    public static function enc($s)
    {
        $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', (string)$s);
        $s = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', $s);
        $o = false;
        if (function_exists('mb_convert_encoding')) {
            $o = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        } elseif (function_exists('iconv')) {
            $o = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        }
        if ($o === false || $o === null) {
            $o = preg_replace('/[^\x20-\x7E]/', '?', $s);
        }
        return $o;
    }

    /** Lebar teks yang sudah disandikan, dalam point. */
    private function encWidth($e, $size, $bold)
    {
        $w = self::widths($bold);
        $sum = 0;
        $n = strlen($e);
        for ($i = 0; $i < $n; $i++) {
            $sum += $w[ord($e[$i])];
        }
        return $sum * $size / 1000;
    }

    public function textWidth($utf8, $size = 10, $bold = false)
    {
        return $this->encWidth(self::enc($utf8), $size, $bold);
    }

    /** Potong teks (sudah disandikan) agar muat dalam $maxw; bila terpotong diakhiri "..". */
    private function encFit($e, $maxw, $size, $bold)
    {
        if ($this->encWidth($e, $size, $bold) <= $maxw) {
            return $e;
        }
        $dots = '..';
        $e = rtrim($e);
        while ($e !== '' && $this->encWidth($e . $dots, $size, $bold) > $maxw) {
            $e = substr($e, 0, -1);
        }
        return rtrim($e) . $dots;
    }

    /** Pecah teks panjang menjadi beberapa baris sesuai lebar $maxw (pemisah: spasi). */
    public function wrap($utf8, $maxw, $size = 10, $bold = false)
    {
        $words = explode(' ', self::enc($utf8));
        $lines = array();
        $line = '';
        foreach ($words as $wd) {
            if ($wd === '') {
                continue;
            }
            $try = $line === '' ? $wd : $line . ' ' . $wd;
            if ($line !== '' && $this->encWidth($try, $size, $bold) > $maxw) {
                $lines[] = $line;
                $line = $this->encFit($wd, $maxw, $size, $bold);
            } else {
                $line = $this->encFit($try, $maxw, $size, $bold);
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        return $lines;
    }

    private static function n($v)
    {
        // %F (bukan %f) supaya tanda desimal selalu titik, apa pun pengaturan locale server
        $s = sprintf('%.2F', $v);
        return rtrim(rtrim($s, '0'), '.');
    }

    private static function rgb($hex)
    {
        $hex = ltrim((string)$hex, '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            $hex = '000000';
        }
        return self::n(hexdec(substr($hex, 0, 2)) / 255) . ' ' . self::n(hexdec(substr($hex, 2, 2)) / 255) . ' ' . self::n(hexdec(substr($hex, 4, 2)) / 255);
    }

    private function put($s)
    {
        if ($this->cur < 0) {
            $this->addPage();
        }
        $this->pages[$this->cur] .= $s . "\n";
    }

    private static function esc($e)
    {
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $e);
    }

    /** Kotak: $fill dan $stroke berupa warna heksa ('RRGGBB') atau null. */
    public function rect($x, $y, $w, $h, $fill = null, $stroke = null, $lw = 0.5)
    {
        $op = '';
        $cmd = '';
        if ($fill !== null) {
            $cmd .= self::rgb($fill) . ' rg ';
            $op = 'f';
        }
        if ($stroke !== null) {
            $cmd .= self::rgb($stroke) . ' RG ' . self::n($lw) . ' w ';
            $op = $fill !== null ? 'B' : 'S';
        }
        if ($op === '') {
            return;
        }
        $this->put($cmd . self::n($x) . ' ' . self::n(self::PAGE_H - $y - $h) . ' ' . self::n($w) . ' ' . self::n($h) . ' re ' . $op);
    }

    public function line($x1, $y1, $x2, $y2, $color = '000000', $lw = 0.5)
    {
        $this->put(self::rgb($color) . ' RG ' . self::n($lw) . ' w ' . self::n($x1) . ' ' . self::n(self::PAGE_H - $y1) . ' m ' . self::n($x2) . ' ' . self::n(self::PAGE_H - $y2) . ' l S');
    }

    /**
     * Teks satu baris dalam kotak lebar $w dan tinggi $h (pojok kiri atas di $x,$y), rata kiri/tengah/kanan,
     * tegak di tengah kotak. Teks yang terlalu panjang dipotong dengan "..".
     */
    public function cell($x, $y, $w, $h, $utf8, $align = 'L', $size = 10, $bold = false, $color = '000000', $pad = 3)
    {
        $e = $this->encFit(self::enc($utf8), max(0, $w - 2 * $pad), $size, $bold);
        if ($e === '') {
            return;
        }
        $tw = $this->encWidth($e, $size, $bold);
        if ($align === 'R') {
            $tx = $x + $w - $pad - $tw;
        } elseif ($align === 'C') {
            $tx = $x + ($w - $tw) / 2;
        } else {
            $tx = $x + $pad;
        }
        $base = $y + $h / 2 + $size * 0.35;
        $this->put('BT ' . self::rgb($color) . ' rg /' . ($bold ? 'F2' : 'F1') . ' ' . self::n($size) . ' Tf ' . self::n($tx) . ' ' . self::n(self::PAGE_H - $base) . ' Td (' . self::esc($e) . ') Tj ET');
    }

    private function footers()
    {
        $total = count($this->pages);
        foreach ($this->pages as $i => $unused) {
            $this->cur = $i;
            $this->line(40, self::PAGE_H - 36, self::PAGE_W - 40, self::PAGE_H - 36, 'BBC4B8', 0.5);
            $this->cell(40, self::PAGE_H - 34, 380, 16, $this->footerLeft, 'L', 8, false, '667368', 0);
            $this->cell(self::PAGE_W - 40 - 140, self::PAGE_H - 34, 140, 16, 'Halaman ' . ($i + 1) . ' dari ' . $total, 'R', 8, false, '667368', 0);
        }
    }

    /** Susun seluruh berkas PDF dan kembalikan sebagai string biner. */
    public function output()
    {
        if (!$this->pages) {
            $this->addPage();
        }
        $this->footers();
        $count = count($this->pages);
        $objs = array();
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = array();
        for ($i = 0; $i < $count; $i++) {
            $kids[] = (6 + 2 * $i) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $o = date('O');
        $zone = substr($o, 0, 3) . "'" . substr($o, 3, 2) . "'";
        $objs[5] = '<< /Title (' . self::esc(self::enc($this->meta['title'])) . ') /Author (' . self::esc(self::enc($this->meta['author'])) . ') /Creator (' . self::esc(self::enc($this->meta['creator'])) . ') /Producer (TaniLoka) /CreationDate (D:' . date('YmdHis') . $zone . ') >>';
        $flate = function_exists('gzcompress');
        for ($i = 0; $i < $count; $i++) {
            $pn = 6 + 2 * $i;
            $cn = $pn + 1;
            $objs[$pn] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n(self::PAGE_W) . ' ' . self::n(self::PAGE_H) . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $cn . ' 0 R >>';
            $data = $this->pages[$i];
            if ($flate) {
                $z = gzcompress($data);
                if ($z !== false) {
                    $objs[$cn] = '<< /Length ' . strlen($z) . ' /Filter /FlateDecode >>' . "\nstream\n" . $z . "\nendstream";
                    continue;
                }
            }
            $objs[$cn] = '<< /Length ' . strlen($data) . ' >>' . "\nstream\n" . $data . "endstream";
        }
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array();
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $n = count($objs) + 1;
        $out .= "xref\n0 " . $n . "\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= sprintf('%010d', $off) . " 00000 n \n";
        }
        $out .= "trailer\n<< /Size " . $n . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $out;
    }
}

<?php
/** Menyusun PDF rekap penjualan (harian, mingguan, bulanan, tahunan) dari data yang sama dengan halaman laporan. */

/**
 * Tabel dengan judul bagian, baris judul kolom, baris data, dan (opsional) baris total.
 * Pindah halaman otomatis; judul kolom diulang di halaman berikutnya.
 * $cols: array(array('h' => teks, 'w' => lebar, 'a' => 'L'|'R'|'C'), ...)
 * $rows: array(array('c' => array(teks, ...), 'off' => bool), ...)
 */
function rpt_pdf_table(TlPdf $pdf, &$y, $title, array $cols, array $rows, $foot = null, $empty = 'Belum ada data.')
{
    $L = 40;
    $limit = TlPdf::PAGE_H - 48;
    $rh = 15;
    $header = function () use ($pdf, &$y, $cols, $L, $rh) {
        $x = $L;
        $w = 0;
        foreach ($cols as $c) {
            $w += $c['w'];
        }
        $pdf->rect($L, $y, $w, $rh, 'E3F0E6', null);
        foreach ($cols as $c) {
            $pdf->cell($x, $y, $c['w'], $rh, $c['h'], $c['a'], 8.5, true, '1B472C');
            $x += $c['w'];
        }
        $y += $rh;
    };
    $need = 26 + $rh * 3;
    if ($y + $need > $limit) {
        $pdf->addPage();
        $y = 40;
    }
    $pdf->cell($L, $y, 515, 18, $title, 'L', 11, true, '1F2A22', 0);
    $y += 22;
    $header();
    $width = 0;
    foreach ($cols as $c) {
        $width += $c['w'];
    }
    if (!$rows) {
        $pdf->cell($L, $y, $width, $rh, $empty, 'L', 8.5, false, '667368');
        $pdf->line($L, $y + $rh, $L + $width, $y + $rh, 'E0E6DA', 0.5);
        $y += $rh;
    }
    foreach ($rows as $r) {
        if ($y + $rh > $limit) {
            $pdf->addPage();
            $y = 40;
            $header();
        }
        $off = !empty($r['off']);
        $x = $L;
        foreach ($cols as $i => $c) {
            $pdf->cell($x, $y, $c['w'], $rh, isset($r['c'][$i]) ? $r['c'][$i] : '', $c['a'], 8.5, false, $off ? '8A938B' : '1F2A22');
            $x += $c['w'];
        }
        $pdf->line($L, $y + $rh, $L + $width, $y + $rh, 'E0E6DA', 0.5);
        $y += $rh;
    }
    if ($foot !== null) {
        if ($y + $rh > $limit) {
            $pdf->addPage();
            $y = 40;
            $header();
        }
        $pdf->rect($L, $y, $width, $rh, 'F6F8F3', null);
        $pdf->line($L, $y, $L + $width, $y, '245C3A', 0.8);
        $x = $L;
        foreach ($cols as $i => $c) {
            $pdf->cell($x, $y, $c['w'], $rh, isset($foot[$i]) ? $foot[$i] : '', $c['a'], 8.5, true, '1B472C');
            $x += $c['w'];
        }
        $y += $rh;
    }
    $y += 14;
}

/** Bangun seluruh PDF rekap untuk periode $P (hasil rpt_period_from_request) dan kembalikan sebagai string. */
function rpt_pdf_build(array $P, array $user)
{
    $from = $P['from'];
    $to = $P['to'];
    $mode = $P['mode'];
    $store = store_info();
    $sum = rpt_summary($from, $to);
    $canc = rpt_cancelled($from, $to);
    $top = rpt_top_products($from, $to, 10);
    $cats = rpt_by_category($from, $to);
    $kind = array('harian' => 'HARIAN', 'mingguan' => 'MINGGUAN', 'bulanan' => 'BULANAN', 'tahunan' => 'TAHUNAN');
    $printed = tgl_panjang(time()) . ', pukul ' . date('H.i');
    $by = isset($user['name']) ? (string)$user['name'] : '';

    $heading = 'Rekap Penjualan ' . substr($P['name'], strlen('Laporan ')) . ' - ' . $P['short'];
    $pdf = new TlPdf($heading, $store['store_name']);
    $pdf->setFooterText('TaniLoka | ' . $store['store_name'] . ' | ' . $heading);
    $pdf->addPage();
    $y = 40;

    // Kepala: identitas toko
    $pdf->cell(40, $y, 515, 22, $store['store_name'], 'L', 16, true, '245C3A', 0);
    $y += 22;
    $phone = trim((string)$store['phone']);
    if ($phone !== '' && stripos($phone, 'telp') !== 0 && stripos($phone, 'hp') !== 0) {
        $phone = 'Telp. ' . $phone;
    }
    foreach (array((string)$store['address'], $phone) as $info) {
        if (trim($info) !== '') {
            $pdf->cell(40, $y, 515, 12, $info, 'L', 9, false, '667368', 0);
            $y += 12;
        }
    }
    $y += 6;
    $pdf->line(40, $y, 40 + 515, $y, '245C3A', 1.4);
    $y += 12;
    $pdf->cell(40, $y, 515, 18, 'REKAP PENJUALAN ' . $kind[$mode], 'L', 13, true, '1F2A22', 0);
    $y += 19;
    $pdf->cell(40, $y, 515, 15, 'Periode: ' . $P['label'], 'L', 10.5, true, '1B472C', 0);
    $y += 15;
    $pdf->cell(40, $y, 515, 13, 'Dicetak oleh ' . ($by !== '' ? $by . ' (Pemilik)' : 'Pemilik') . ' pada ' . $printed, 'L', 8.5, false, '667368', 0);
    $y += 22;

    // Ringkasan
    $stats = array(
        array('Total Penjualan', rupiah($sum['total']), 'dari transaksi selesai'),
        array('Jumlah Transaksi', angka($sum['count']), 'transaksi selesai'),
        array('Barang Terjual', angka($sum['items']), 'jumlah semua barang'),
        array('Rata-rata per Transaksi', rupiah($sum['avg']), 'total penjualan : transaksi'),
    );
    $bw = (515 - 3 * 8) / 4;
    foreach ($stats as $i => $st) {
        $bx = 40 + $i * ($bw + 8);
        $pdf->rect($bx, $y, $bw, 50, 'F6F8F3', 'E0E6DA', 0.6);
        $pdf->cell($bx, $y + 4, $bw, 13, $st[0], 'L', 8, false, '667368', 7);
        $vs = 12.5;                                   // angka besar dikecilkan agar tidak terpotong
        while ($vs > 8 && $pdf->textWidth($st[1], $vs, true) > $bw - 14) {
            $vs -= 0.5;
        }
        $pdf->cell($bx, $y + 17, $bw, 18, $st[1], 'L', $vs, true, '1B472C', 7);
        $pdf->cell($bx, $y + 35, $bw, 11, $st[2], 'L', 7.5, false, '667368', 7);
    }
    $y += 58;
    $note = $canc['count'] > 0
        ? 'Transaksi dibatalkan pada periode ini: ' . angka($canc['count']) . ' (senilai ' . rupiah($canc['total']) . '), tidak dihitung pada angka di atas.'
        : 'Tidak ada transaksi dibatalkan pada periode ini.';
    $pdf->cell(40, $y, 515, 13, $note, 'L', 8.5, false, '667368', 0);
    $y += 24;

    // Rincian menurut jenis laporan
    if ($mode === 'harian') {
        $rows = array();
        foreach (rpt_sales_list($from, $to, 'ASC') as $i => $s) {
            $off = $s['status'] === 'cancelled';
            $rows[] = array('off' => $off, 'c' => array($i + 1, fmt_jam($s['transaction_date']), $s['transaction_number'], $s['cashier'], angka($s['items']), rupiah($s['total']), $off ? 'Dibatalkan' : 'Selesai'));
        }
        rpt_pdf_table($pdf, $y, 'Rincian Transaksi', array(
            array('h' => 'No', 'w' => 24, 'a' => 'C'), array('h' => 'Jam', 'w' => 36, 'a' => 'L'),
            array('h' => 'Nomor Transaksi', 'w' => 128, 'a' => 'L'), array('h' => 'Kasir', 'w' => 104, 'a' => 'L'),
            array('h' => 'Barang', 'w' => 40, 'a' => 'R'), array('h' => 'Total', 'w' => 100, 'a' => 'R'),
            array('h' => 'Status', 'w' => 83, 'a' => 'C'),
        ), $rows, array('', '', 'Total transaksi selesai', '', angka($sum['items']), rupiah($sum['total']), ''), 'Belum ada transaksi pada tanggal ini.');
    } else {
        $cols = array(array('h' => '', 'w' => 215, 'a' => 'L'), array('h' => 'Transaksi', 'w' => 90, 'a' => 'R'), array('h' => 'Barang', 'w' => 90, 'a' => 'R'), array('h' => 'Penjualan', 'w' => 120, 'a' => 'R'));
        $rows = array();
        if ($mode === 'tahunan') {
            $cols[0]['h'] = 'Bulan';
            foreach (rpt_by_month($P['tahun']) as $m) {
                $rows[] = array('c' => array(nama_bulan($m['month']) . ' ' . $P['tahun'], angka($m['count']), angka($m['items']), rupiah($m['total'])));
            }
            $title = 'Penjualan per Bulan';
            $empty = 'Belum ada penjualan pada tahun ini.';
        } else {
            $cols[0]['h'] = 'Tanggal';
            $days = $mode === 'mingguan' ? rpt_days_filled($from, $to) : rpt_by_day($from, $to);
            foreach ($days as $d) {
                $rows[] = array('c' => array(tgl_panjang(strtotime($d['day'] . ' 12:00:00')), angka($d['count']), angka($d['items']), rupiah($d['total'])));
            }
            $title = 'Penjualan per Hari';
            $empty = 'Belum ada penjualan pada periode ini.';
        }
        rpt_pdf_table($pdf, $y, $title, $cols, $rows, array('Total', angka($sum['count']), angka($sum['items']), rupiah($sum['total'])), $empty);
    }

    // Produk terlaris (10 teratas)
    $rows = array();
    foreach ($top as $i => $t) {
        $rows[] = array('c' => array($i + 1, $t['name'], angka($t['qty']) . ' ' . $t['unit'], rupiah($t['amount'])));
    }
    rpt_pdf_table($pdf, $y, 'Produk Terlaris', array(
        array('h' => '#', 'w' => 24, 'a' => 'C'), array('h' => 'Produk', 'w' => 281, 'a' => 'L'),
        array('h' => 'Terjual', 'w' => 100, 'a' => 'R'), array('h' => 'Penjualan', 'w' => 110, 'a' => 'R'),
    ), $rows, null, 'Belum ada data.');

    // Penjualan per kategori
    $cat_total = 0;
    foreach ($cats as $c) {
        $cat_total += (float)$c['amount'];
    }
    $rows = array();
    foreach ($cats as $c) {
        $pct = $cat_total > 0 ? $c['amount'] / $cat_total * 100 : 0;
        $rows[] = array('c' => array($c['name'], rupiah($c['amount']), (int)round($pct) . '%'));
    }
    rpt_pdf_table($pdf, $y, 'Penjualan per Kategori', array(
        array('h' => 'Kategori', 'w' => 295, 'a' => 'L'), array('h' => 'Penjualan', 'w' => 130, 'a' => 'R'), array('h' => 'Bagian', 'w' => 90, 'a' => 'R'),
    ), $rows, null, 'Belum ada data.');

    // Catatan
    $notes = array('Hanya transaksi berstatus selesai yang dihitung sebagai penjualan; transaksi dibatalkan dicatat terpisah.');
    if ($mode === 'mingguan') {
        $notes[] = 'Minggu dihitung dari Senin sampai Minggu.';
    } elseif ($mode === 'bulanan') {
        $notes[] = 'Tabel per hari hanya memuat hari yang ada penjualan.';
    } elseif ($mode === 'tahunan') {
        $notes[] = 'Tahun dihitung menurut kalender, 1 Januari sampai 31 Desember.';
    }
    $notes[] = 'Dokumen ini dibuat otomatis oleh TaniLoka ' . APP_VERSION . ' dari data penjualan yang sama dengan halaman Laporan Penjualan.';
    if ($y + 13 + 11 * count($notes) > TlPdf::PAGE_H - 48) {
        $pdf->addPage();
        $y = 40;
    }
    $pdf->cell(40, $y, 515, 12, 'Catatan', 'L', 8.5, true, '1F2A22', 0);
    $y += 13;
    foreach ($notes as $n) {
        foreach ($pdf->wrap($n, 515, 8, false) as $ln) {
            $pdf->cell(40, $y, 515, 11, $ln, 'L', 8, false, '667368', 0);
            $y += 11;
        }
    }
    return $pdf->output();
}

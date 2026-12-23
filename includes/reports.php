<?php
/** Query laporan penjualan. Hanya transaksi berstatus completed yang dihitung sebagai penjualan. */

/** Rentang waktu [awal, akhir) untuk satu hari, satu minggu (Senin-Minggu), satu bulan, atau satu tahun. */
function rpt_range_day($ymd)
{
    $t = strtotime($ymd . ' 00:00:00');
    return array(date('Y-m-d H:i:s', $t), date('Y-m-d H:i:s', strtotime('+1 day', $t)));
}

/** Minggu ISO: Senin sampai Minggu yang memuat tanggal $ymd. */
function rpt_range_week($ymd)
{
    $t = strtotime($ymd . ' 12:00:00');   // jam 12 supaya aman dari pergeseran waktu
    $mon = strtotime('-' . ((int)date('N', $t) - 1) . ' days', $t);
    return array(date('Y-m-d', $mon) . ' 00:00:00', date('Y-m-d', strtotime('+7 days', $mon)) . ' 00:00:00');
}

function rpt_range_month($year, $month)
{
    $ny = $month >= 12 ? $year + 1 : $year;      // dihitung tanpa strtotime agar aman di PHP 32-bit
    $nm = $month >= 12 ? 1 : $month + 1;
    return array(sprintf('%04d-%02d-01 00:00:00', $year, $month), sprintf('%04d-%02d-01 00:00:00', $ny, $nm));
}

function rpt_range_year($year)
{
    return array(sprintf('%04d-01-01 00:00:00', $year), sprintf('%04d-01-01 00:00:00', $year + 1));
}

/**
 * Baca pilihan periode dari alamat (mode, tanggal, bulan, tahun), rapikan nilainya, dan kembalikan
 * semua yang dibutuhkan halaman laporan, CSV, dan PDF agar ketiganya selalu memakai periode yang sama.
 * mode: harian | mingguan | bulanan | tahunan. Nilai yang tidak sah diganti nilai hari ini.
 */
function rpt_period_from_request()
{
    $mode = get_str('mode', 10);
    if (!in_array($mode, array('harian', 'mingguan', 'bulanan', 'tahunan'), true)) {
        $mode = 'harian';
    }
    $max_year = PHP_INT_SIZE >= 8 ? 2100 : 2037;      // PHP 32-bit hanya mengenal tanggal sampai 2038
    $tanggal = valid_date(get_str('tanggal', 10));
    if (!$tanggal || (int)substr($tanggal, 0, 4) < 2000 || (int)substr($tanggal, 0, 4) > $max_year) {
        $tanggal = date('Y-m-d');
    }
    $bulan = get_int('bulan', (int)date('n'));
    $tahun = get_int('tahun', (int)date('Y'));
    if ($bulan < 1 || $bulan > 12) {
        $bulan = (int)date('n');
    }
    if ($tahun < 2000 || $tahun > $max_year) {
        $tahun = (int)date('Y');
    }

    if ($mode === 'harian') {
        list($from, $to) = rpt_range_day($tanggal);
        $name = 'Laporan Harian';
        $label = tgl_panjang(strtotime($tanggal));
        $short = fmt_tgl($tanggal);
        $stem = 'Harian-' . $tanggal;
    } elseif ($mode === 'mingguan') {
        list($from, $to) = rpt_range_week($tanggal);
        $d1 = strtotime(substr($from, 0, 10) . ' 12:00:00');
        $d2 = strtotime(substr($to, 0, 10) . ' 12:00:00 -1 day');
        $label = tgl_panjang($d1) . ' s.d. ' . tgl_panjang($d2);
        $name = 'Laporan Mingguan';
        $short = date('d/m/Y', $d1) . ' - ' . date('d/m/Y', $d2);
        $stem = 'Mingguan-' . date('Y-m-d', $d1) . '-sd-' . date('Y-m-d', $d2);
    } elseif ($mode === 'bulanan') {
        list($from, $to) = rpt_range_month($tahun, $bulan);
        $name = 'Laporan Bulanan';
        $label = nama_bulan($bulan) . ' ' . $tahun;
        $short = $label;
        $stem = 'Bulanan-' . $tahun . '-' . sprintf('%02d', $bulan);
    } else {
        list($from, $to) = rpt_range_year($tahun);
        $name = 'Laporan Tahunan';
        $label = 'Tahun ' . $tahun;
        $short = (string)$tahun;
        $stem = 'Tahunan-' . $tahun;
    }
    $last = date('Y-m-d', strtotime(substr($to, 0, 10) . ' 12:00:00 -1 day'));
    return array(
        'mode' => $mode, 'tanggal' => $tanggal, 'bulan' => $bulan, 'tahun' => $tahun,
        'from' => $from, 'to' => $to, 'first' => substr($from, 0, 10), 'last' => $last,
        'name' => $name, 'label' => $label, 'judul' => $name . ' - ' . $label, 'h2' => $name . ': ' . $label,
        'short' => $short, 'stem' => $stem,
    );
}

function rpt_summary($from, $to)
{
    $r = db_one("SELECT COUNT(*) AS c, COALESCE(SUM(total), 0) AS t FROM sales WHERE status = 'completed' AND transaction_date >= ? AND transaction_date < ?", array($from, $to));
    $items = tl_num(db_val("SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE s.status = 'completed' AND s.transaction_date >= ? AND s.transaction_date < ?", array($from, $to)));
    $c = (int)$r['c'];
    $t = tl_num($r['t']);
    return array('count' => $c, 'total' => $t, 'items' => $items, 'avg' => $c > 0 ? tl_num(round($t / $c)) : 0);
}

function rpt_cancelled($from, $to)
{
    $r = db_one("SELECT COUNT(*) AS c, COALESCE(SUM(total), 0) AS t FROM sales WHERE status = 'cancelled' AND transaction_date >= ? AND transaction_date < ?", array($from, $to));
    return array('count' => (int)$r['c'], 'total' => tl_num($r['t']));
}

/** Daftar transaksi (selesai dan dibatalkan) pada rentang waktu, dari yang terbaru. */
function rpt_sales_list($from, $to, $order = 'DESC')
{
    $order = $order === 'ASC' ? 'ASC' : 'DESC';
    return db_all(
        'SELECT s.id, s.transaction_number, s.transaction_date, s.total, s.amount_paid, s.change_amount, s.status, u.name AS cashier,
                (SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si WHERE si.sale_id = s.id) AS items
         FROM sales s JOIN users u ON u.id = s.cashier_id
         WHERE s.transaction_date >= ? AND s.transaction_date < ?
         ORDER BY s.transaction_date ' . $order . ', s.id ' . $order,
        array($from, $to)
    );
}

/** Rekap per hari: tanggal, jumlah transaksi, barang, penjualan (hanya transaksi selesai). */
function rpt_by_day($from, $to)
{
    $days = array();
    foreach (db_all("SELECT SUBSTR(transaction_date, 1, 10) AS d, COUNT(*) AS c, SUM(total) AS t FROM sales WHERE status = 'completed' AND transaction_date >= ? AND transaction_date < ? GROUP BY SUBSTR(transaction_date, 1, 10) ORDER BY d", array($from, $to)) as $r) {
        $days[$r['d']] = array('day' => $r['d'], 'count' => (int)$r['c'], 'total' => tl_num($r['t']), 'items' => 0);
    }
    foreach (db_all("SELECT SUBSTR(s.transaction_date, 1, 10) AS d, SUM(si.quantity) AS q FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE s.status = 'completed' AND s.transaction_date >= ? AND s.transaction_date < ? GROUP BY SUBSTR(s.transaction_date, 1, 10)", array($from, $to)) as $r) {
        if (isset($days[$r['d']])) {
            $days[$r['d']]['items'] = (int)$r['q'];
        }
    }
    return array_values($days);
}

/** Rekap seluruh hari dalam rentang (hari tanpa penjualan tampil dengan angka 0), dipakai untuk laporan mingguan. */
function rpt_days_filled($from, $to)
{
    $have = array();
    foreach (rpt_by_day($from, $to) as $d) {
        $have[$d['day']] = $d;
    }
    $rows = array();
    $day = substr($from, 0, 10);
    $end = substr($to, 0, 10);
    $guard = 0;
    while ($day < $end && $guard++ < 400) {
        $rows[] = isset($have[$day]) ? $have[$day] : array('day' => $day, 'count' => 0, 'total' => 0, 'items' => 0);
        $day = date('Y-m-d', strtotime($day . ' 12:00:00 +1 day'));
    }
    return $rows;
}

/** Rekap 12 bulan dalam satu tahun (bulan tanpa penjualan tampil 0), dipakai untuk laporan tahunan. */
function rpt_by_month($year)
{
    list($from, $to) = rpt_range_year($year);
    $rows = array();
    for ($m = 1; $m <= 12; $m++) {
        $rows[$m] = array('month' => $m, 'count' => 0, 'total' => 0, 'items' => 0);
    }
    foreach (db_all("SELECT SUBSTR(transaction_date, 6, 2) AS m, COUNT(*) AS c, SUM(total) AS t FROM sales WHERE status = 'completed' AND transaction_date >= ? AND transaction_date < ? GROUP BY SUBSTR(transaction_date, 6, 2)", array($from, $to)) as $r) {
        $m = (int)$r['m'];
        if (isset($rows[$m])) {
            $rows[$m]['count'] = (int)$r['c'];
            $rows[$m]['total'] = tl_num($r['t']);
        }
    }
    foreach (db_all("SELECT SUBSTR(s.transaction_date, 6, 2) AS m, SUM(si.quantity) AS q FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE s.status = 'completed' AND s.transaction_date >= ? AND s.transaction_date < ? GROUP BY SUBSTR(s.transaction_date, 6, 2)", array($from, $to)) as $r) {
        $m = (int)$r['m'];
        if (isset($rows[$m])) {
            $rows[$m]['items'] = tl_num($r['q']);
        }
    }
    return array_values($rows);
}

function rpt_top_products($from, $to, $limit = 5)
{
    return db_all(
        "SELECT si.product_id, si.product_name_snapshot AS name, SUM(si.quantity) AS qty, SUM(si.subtotal) AS amount, MAX(p.unit) AS unit
         FROM sale_items si JOIN sales s ON s.id = si.sale_id JOIN products p ON p.id = si.product_id
         WHERE s.status = 'completed' AND s.transaction_date >= ? AND s.transaction_date < ?
         GROUP BY si.product_id, si.product_name_snapshot
         ORDER BY qty DESC, amount DESC, name ASC LIMIT " . (int)$limit,
        array($from, $to)
    );
}

function rpt_by_category($from, $to)
{
    return db_all(
        "SELECT c.name AS name, SUM(si.subtotal) AS amount
         FROM sale_items si JOIN sales s ON s.id = si.sale_id JOIN products p ON p.id = si.product_id JOIN categories c ON c.id = p.category_id
         WHERE s.status = 'completed' AND s.transaction_date >= ? AND s.transaction_date < ?
         GROUP BY c.id, c.name ORDER BY amount DESC, name ASC",
        array($from, $to)
    );
}

/** Netralkan sel CSV yang diawali karakter rumus agar tidak dijalankan Excel (formula injection). */
function csv_safe($v)
{
    $v = (string)$v;
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) {
        return "'" . $v;
    }
    return $v;
}

function csv_line(array $cells)
{
    $out = array();
    foreach ($cells as $c) {
        $c = (string)$c;
        if (preg_match('/[;"\r\n]/', $c)) {
            $c = '"' . str_replace('"', '""', $c) . '"';
        }
        $out[] = $c;
    }
    return implode(';', $out) . "\r\n";
}

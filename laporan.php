<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');

$P = rpt_period_from_request();
$mode = $P['mode'];
$tanggal = $P['tanggal'];
$bulan = $P['bulan'];
$tahun = $P['tahun'];
$from = $P['from'];
$to = $P['to'];
$judul = $P['judul'];
$sum = rpt_summary($from, $to);
$canc = rpt_cancelled($from, $to);
$top = rpt_top_products($from, $to, 5);
$cats = rpt_by_category($from, $to);
$days = array();
$months = array();
$list = array();
if ($mode === 'bulanan') {
    $days = rpt_by_day($from, $to);
} elseif ($mode === 'mingguan') {
    $days = rpt_days_filled($from, $to);
} elseif ($mode === 'tahunan') {
    $months = rpt_by_month($tahun);
} else {
    $list = rpt_sales_list($from, $to, 'ASC');
}

if (get_str('unduh', 5) === 'csv') {
    $out = "\xEF\xBB\xBF";
    $out .= csv_line(array(csv_safe($judul)));
    $out .= csv_line(array('Toko', csv_safe(store_info()['store_name'])));
    $out .= csv_line(array('Total Penjualan', $sum['total']));
    $out .= csv_line(array('Jumlah Transaksi', $sum['count']));
    $out .= csv_line(array('Barang Terjual', $sum['items']));
    $out .= csv_line(array('Rata-rata per Transaksi', $sum['avg']));
    $out .= csv_line(array('Transaksi dibatalkan (tidak dihitung)', $canc['count']));
    $out .= csv_line(array('Nilai transaksi dibatalkan (tidak dihitung)', $canc['total']));
    $out .= csv_line(array());
    if ($mode === 'harian') {
        $out .= csv_line(array('No', 'Nomor Transaksi', 'Waktu', 'Kasir', 'Jumlah Barang', 'Total', 'Status'));
        foreach ($list as $i => $s) {
            $out .= csv_line(array($i + 1, csv_safe($s['transaction_number']), fmt_tgl_jam($s['transaction_date']), csv_safe($s['cashier']), $s['items'], $s['total'], $s['status'] === 'completed' ? 'Selesai' : 'Dibatalkan'));
        }
    } elseif ($mode === 'tahunan') {
        $out .= csv_line(array('Bulan', 'Jumlah Transaksi', 'Barang Terjual', 'Total Penjualan'));
        foreach ($months as $m) {
            $out .= csv_line(array(nama_bulan($m['month']) . ' ' . $tahun, $m['count'], $m['items'], $m['total']));
        }
    } else {
        $out .= csv_line(array('Tanggal', 'Jumlah Transaksi', 'Barang Terjual', 'Total Penjualan'));
        foreach ($days as $d) {
            $out .= csv_line(array(fmt_tgl($d['day']), $d['count'], $d['items'], $d['total']));
        }
    }
    $out .= csv_line(array());
    $out .= csv_line(array('Produk Terlaris', 'Jumlah Terjual', 'Penjualan'));
    foreach ($top as $t) {
        $out .= csv_line(array(csv_safe($t['name']), $t['qty'], $t['amount']));
    }
    $out .= csv_line(array());
    $out .= csv_line(array('Kategori', 'Penjualan'));
    foreach ($cats as $c) {
        $out .= csv_line(array(csv_safe($c['name']), $c['amount']));
    }
    $fname = 'laporan-' . strtolower($P['stem']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '.csv"');
    header('Cache-Control: no-store');
    echo $out;
    exit;
}

$cat_total = 0;
foreach ($cats as $c) {
    $cat_total += (float)$c['amount'];
}
$max_day = 0;
foreach ($days as $d) {
    $max_day = max($max_day, $d['total']);
}
$max_month = 0;
foreach ($months as $m) {
    $max_month = max($max_month, $m['total']);
}
$q_base = array('mode' => $mode, 'tanggal' => $tanggal, 'bulan' => $bulan, 'tahun' => $tahun);
$q_csv = http_build_query($q_base + array('unduh' => 'csv'));
$q_pdf = http_build_query($q_base);
$year_now = (int)date('Y');
$years = range($year_now, $year_now - 4);
if (!in_array($tahun, $years, true)) {
    $years[] = $tahun;
    rsort($years);
}
$page_title = 'Laporan Penjualan';
$active = 'laporan';
require __DIR__ . '/partials/header.php';
?>
<div class="tl-pagebar">
    <div>
        <h1>Laporan Penjualan</h1>
        <p class="tl-sub mb-0">Ringkasan penjualan per hari, minggu, bulan, atau tahun. Hanya transaksi yang selesai yang dihitung. Rekap bisa diunduh sebagai PDF atau CSV.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        <a class="btn btn-tl" href="laporan_pdf.php?<?= e($q_pdf) ?>">Unduh PDF</a>
        <a class="btn btn-tl-outline" href="laporan.php?<?= e($q_csv) ?>">Unduh CSV</a>
        <button type="button" class="btn btn-tl-outline" data-print>Cetak Laporan</button>
    </div>
</div>

<form class="tl-filter no-print" method="get" action="laporan.php">
    <div>
        <label class="small fw-bold tl-muted d-block mb-1">Jenis laporan</label>
        <div class="tl-toggle">
            <a href="laporan.php?mode=harian" class="<?= $mode === 'harian' ? 'on' : '' ?>">Harian</a>
            <a href="laporan.php?mode=mingguan" class="<?= $mode === 'mingguan' ? 'on' : '' ?>">Mingguan</a>
            <a href="laporan.php?mode=bulanan" class="<?= $mode === 'bulanan' ? 'on' : '' ?>">Bulanan</a>
            <a href="laporan.php?mode=tahunan" class="<?= $mode === 'tahunan' ? 'on' : '' ?>">Tahunan</a>
        </div>
    </div>
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <?php if ($mode === 'harian'): ?>
        <div class="f"><label for="tanggal">Tanggal</label><input class="form-control" type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>"></div>
    <?php elseif ($mode === 'mingguan'): ?>
        <div class="f"><label for="tanggal">Tanggal dalam minggu (Senin-Minggu)</label><input class="form-control" type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>"></div>
    <?php else: ?>
        <?php if ($mode === 'bulanan'): ?>
        <div class="f">
            <label for="bulan">Bulan</label>
            <select class="form-select" id="bulan" name="bulan">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m === $bulan ? 'selected' : '' ?>><?= e(nama_bulan($m)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="f">
            <label for="tahun">Tahun</label>
            <select class="form-select" id="tahun" name="tahun">
                <?php foreach ($years as $yv): ?>
                    <option value="<?= (int)$yv ?>" <?= (int)$yv === $tahun ? 'selected' : '' ?>><?= (int)$yv ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div><button class="btn btn-tl" type="submit">Tampilkan</button></div>
</form>

<h2 class="mb-3"><?= e($P['h2']) ?></h2>

<div class="tl-stats">
    <div class="tl-stat"><div class="lbl">Total Penjualan</div><div class="val"><?= e(rupiah($sum['total'])) ?></div><div class="hint">dari transaksi selesai</div></div>
    <div class="tl-stat"><div class="lbl">Jumlah Transaksi</div><div class="val"><?= angka($sum['count']) ?></div><div class="hint">transaksi selesai</div></div>
    <div class="tl-stat"><div class="lbl">Barang Terjual</div><div class="val"><?= angka($sum['items']) ?></div><div class="hint">jumlah semua barang</div></div>
    <div class="tl-stat"><div class="lbl">Rata-rata per Transaksi</div><div class="val"><?= e(rupiah($sum['avg'])) ?></div><div class="hint">total penjualan &divide; transaksi</div></div>
</div>
<div class="tl-sumline">
    <?php if ($canc['count'] > 0): ?>
        Transaksi dibatalkan pada periode ini: <?= angka($canc['count']) ?> (senilai <?= e(rupiah($canc['total'])) ?>), tidak dihitung pada angka di atas.
    <?php else: ?>
        Tidak ada transaksi dibatalkan pada periode ini.
    <?php endif; ?>
</div>

<?php if ($mode === 'harian'): ?>
    <div class="tl-card tl-card-flush mb-3">
        <div class="p-3 pb-2"><h2 class="mb-0">Rincian Transaksi</h2></div>
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>Jam</th><th>Nomor Transaksi</th><th>Kasir</th><th class="r">Barang</th><th class="r">Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$list): ?><tr><td colspan="6" class="tl-empty">Belum ada transaksi pada tanggal ini.</td></tr><?php endif; ?>
            <?php foreach ($list as $s): $off = $s['status'] === 'cancelled'; ?>
                <tr class="<?= $off ? 'is-off' : '' ?>">
                    <td><?= e(fmt_jam($s['transaction_date'])) ?></td>
                    <td><a href="transaksi_detail.php?id=<?= (int)$s['id'] ?>"><?= e($s['transaction_number']) ?></a></td>
                    <td><?= e($s['cashier']) ?></td>
                    <td class="r"><?= angka($s['items']) ?></td>
                    <td class="r"><?= e(rupiah($s['total'])) ?></td>
                    <td><span class="tl-badge <?= $off ? 'b-habis' : 'b-selesai' ?>"><?= $off ? 'Dibatalkan' : 'Selesai' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php elseif ($mode === 'tahunan'): ?>
    <div class="tl-card tl-card-flush mb-3">
        <div class="p-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mb-0">Penjualan per Bulan</h2>
            <a class="no-print" href="riwayat.php?dari=<?= e($P['first']) ?>&amp;sampai=<?= e($P['last']) ?>">Lihat semua transaksi tahun ini</a>
        </div>
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>Bulan</th><th class="r">Transaksi</th><th class="r">Barang</th><th class="r">Penjualan</th><th style="width:28%"></th></tr></thead>
            <tbody>
            <?php foreach ($months as $m): $pct = $max_month > 0 ? round($m['total'] / $max_month * 100) : 0; ?>
                <tr>
                    <td><a href="laporan.php?mode=bulanan&amp;bulan=<?= (int)$m['month'] ?>&amp;tahun=<?= (int)$tahun ?>"><?= e(nama_bulan($m['month'])) ?> <?= (int)$tahun ?></a></td>
                    <td class="r"><?= angka($m['count']) ?></td>
                    <td class="r"><?= angka($m['items']) ?></td>
                    <td class="r"><?= e(rupiah($m['total'])) ?></td>
                    <td><div class="tl-bar"><i style="width: <?= (int)$pct ?>%"></i></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php else: ?>
    <div class="tl-card tl-card-flush mb-3">
        <div class="p-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mb-0">Penjualan per Hari</h2>
            <a class="no-print" href="riwayat.php?dari=<?= e($P['first']) ?>&amp;sampai=<?= e($P['last']) ?>">Lihat semua transaksi <?= $mode === 'mingguan' ? 'minggu' : 'bulan' ?> ini</a>
        </div>
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>Tanggal</th><th class="r">Transaksi</th><th class="r">Barang</th><th class="r">Penjualan</th><th style="width:28%"></th></tr></thead>
            <tbody>
            <?php if (!$days): ?><tr><td colspan="5" class="tl-empty">Belum ada penjualan pada bulan ini.</td></tr><?php endif; ?>
            <?php foreach ($days as $d): $pct = $max_day > 0 ? round($d['total'] / $max_day * 100) : 0; $ts = strtotime($d['day'] . ' 12:00:00'); ?>
                <tr>
                    <td><?= e(fmt_tgl($d['day'])) ?> <span class="tl-muted small"><?= e(tgl_panjang($ts)) ?></span></td>
                    <td class="r"><?= angka($d['count']) ?></td>
                    <td class="r"><?= angka($d['items']) ?></td>
                    <td class="r"><?= e(rupiah($d['total'])) ?></td>
                    <td><div class="tl-bar"><i style="width: <?= (int)$pct ?>%"></i></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php endif; ?>

<div class="tl-two">
    <div class="tl-card tl-card-flush">
        <div class="p-3 pb-2"><h2 class="mb-0">Produk Terlaris</h2></div>
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>#</th><th>Produk</th><th class="r">Terjual</th><th class="r">Penjualan</th></tr></thead>
            <tbody>
            <?php if (!$top): ?><tr><td colspan="4" class="tl-empty">Belum ada data.</td></tr><?php endif; ?>
            <?php foreach ($top as $i => $t): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($t['name']) ?></td><td class="r"><?= angka($t['qty']) ?> <?= e($t['unit']) ?></td><td class="r"><?= e(rupiah($t['amount'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <div class="tl-card">
        <h2>Penjualan per Kategori</h2>
        <?php if (!$cats): ?><div class="tl-empty">Belum ada data.</div><?php endif; ?>
        <?php foreach ($cats as $c): $pct = $cat_total > 0 ? $c['amount'] / $cat_total * 100 : 0; ?>
            <div class="tl-catline"><span><?= e($c['name']) ?></span><span class="tl-num"><?= e(rupiah($c['amount'])) ?> (<?= (int)round($pct) ?>%)</span></div>
            <div class="tl-bar"><i style="width: <?= (int)round($pct) ?>%"></i></div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

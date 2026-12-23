<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$no = get_str('nomor', 30);
$dari = valid_date(get_str('dari', 10));
$sampai = valid_date(get_str('sampai', 10));
$kasir = get_int('kasir');
$status = get_str('status', 12);
$where = array('1 = 1');
$par = array();
if ($no !== '') {
    $where[] = "s.transaction_number LIKE ? ESCAPE '!'";
    $par[] = '%' . str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $no) . '%';
}
if ($dari) {
    $where[] = 's.transaction_date >= ?';
    $par[] = $dari . ' 00:00:00';
}
if ($sampai) {
    $where[] = 's.transaction_date < ?';
    $par[] = rpt_range_day($sampai)[1];
}
if ($kasir > 0) {
    $where[] = 's.cashier_id = ?';
    $par[] = $kasir;
}
if ($status === 'completed' || $status === 'cancelled') {
    $where[] = 's.status = ?';
    $par[] = $status;
}
$w = implode(' AND ', $where);
$total = (int)db_val('SELECT COUNT(*) FROM sales s WHERE ' . $w, $par);
$pg = paginate($total);
$rows = db_all('SELECT s.id, s.transaction_number, s.transaction_date, s.total, s.status, us.name AS cashier, (SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si WHERE si.sale_id = s.id) AS items FROM sales s JOIN users us ON us.id = s.cashier_id WHERE ' . $w . ' ORDER BY s.transaction_date DESC, s.id DESC LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'], $par);
$agg = db_one("SELECT COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.total ELSE 0 END), 0) AS sold, COALESCE(SUM(CASE WHEN s.status = 'cancelled' THEN 1 ELSE 0 END), 0) AS canc FROM sales s WHERE " . $w, $par);
$cashiers = db_all("SELECT id, name FROM users WHERE role = 'cashier' ORDER BY name");
$page_title = 'Riwayat Transaksi';
$active = 'riwayat';
require __DIR__ . '/partials/header.php';
?>
<h1>Riwayat Transaksi</h1>
<p class="tl-sub">Daftar transaksi dari yang terbaru. Buka detail untuk melihat barang, mencetak ulang struk, atau membatalkan transaksi.</p>
<form class="tl-filter" method="get" action="riwayat.php">
    <div class="f wide"><label for="nomor">Nomor transaksi</label><input class="form-control" id="nomor" name="nomor" value="<?= e($no) ?>" maxlength="30" placeholder="mis. TL-20261208"></div>
    <div class="f"><label for="dari">Dari tanggal</label><input class="form-control" type="date" id="dari" name="dari" value="<?= e((string)$dari) ?>"></div>
    <div class="f"><label for="sampai">Sampai tanggal</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= e((string)$sampai) ?>"></div>
    <div class="f">
        <label for="kasir">Kasir</label>
        <select class="form-select" id="kasir" name="kasir">
            <option value="0">Semua kasir</option>
            <?php foreach ($cashiers as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $kasir === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="status">Status</label>
        <select class="form-select" id="status" name="status">
            <option value="">Semua</option>
            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Selesai</option>
            <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
    </div>
    <div><button class="btn btn-tl" type="submit">Cari</button></div>
</form>
<div class="tl-sumline"><?= angka($total) ?> transaksi &middot; penjualan selesai <?= e(rupiah($agg['sold'])) ?> &middot; <?= angka($agg['canc']) ?> dibatalkan</div>
<div class="tl-card tl-card-flush">
    <div class="tl-table-wrap">
    <table class="tl-table">
        <thead><tr><th>No</th><th>Nomor Transaksi</th><th>Waktu</th><th>Kasir</th><th class="r">Barang</th><th class="r">Total</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="tl-empty">Belum ada transaksi yang cocok.</td></tr><?php endif; ?>
        <?php foreach ($rows as $i => $s): $off = $s['status'] === 'cancelled'; ?>
            <tr class="<?= $off ? 'is-off' : '' ?>">
                <td><?= $pg['offset'] + $i + 1 ?></td>
                <td><a href="transaksi_detail.php?id=<?= (int)$s['id'] ?>"><?= e($s['transaction_number']) ?></a></td>
                <td class="tl-when2"><?= e(fmt_tgl($s['transaction_date'])) ?><small><?= e(fmt_jam($s['transaction_date'])) ?></small></td>
                <td><?= e($s['cashier']) ?></td>
                <td class="r"><?= angka($s['items']) ?></td>
                <td class="r"><?= e(rupiah($s['total'])) ?></td>
                <td><span class="tl-badge <?= $off ? 'b-batal' : 'b-selesai' ?>"><?= $off ? 'Dibatalkan' : 'Selesai' ?></span></td>
                <td><a class="btn btn-sm btn-tl-outline" href="transaksi_detail.php?id=<?= (int)$s['id'] ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?= pager_html($pg) ?>
<div class="tl-showing"><?= e(showing_text($pg, 'transaksi')) ?></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$prod = get_int('produk');
$jenis = get_str('jenis', 12);
$dari = valid_date(get_str('dari', 10));
$sampai = valid_date(get_str('sampai', 10));
$where = array('1 = 1');
$par = array();
if ($prod > 0) {
    $where[] = 'm.product_id = ?';
    $par[] = $prod;
}
if (in_array($jenis, array('initial', 'sale', 'cancel', 'adjustment'), true)) {
    $where[] = 'm.type = ?';
    $par[] = $jenis;
}
if ($dari) {
    $where[] = 'm.created_at >= ?';
    $par[] = $dari . ' 00:00:00';
}
if ($sampai) {
    $where[] = 'm.created_at < ?';
    $par[] = rpt_range_day($sampai)[1];
}
$w = implode(' AND ', $where);
$total = (int)db_val('SELECT COUNT(*) FROM stock_movements m WHERE ' . $w, $par);
$pg = paginate($total);
$rows = db_all('SELECT m.*, p.name AS pname, p.unit, us.name AS who, s.transaction_number AS trx FROM stock_movements m JOIN products p ON p.id = m.product_id JOIN users us ON us.id = m.user_id LEFT JOIN sales s ON s.id = m.sale_id WHERE ' . $w . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'], $par);
$products = db_all('SELECT id, name FROM products ORDER BY name');
$page_title = 'Riwayat Perubahan Stok';
$active = 'stok';
require __DIR__ . '/partials/header.php';
?>
<div class="tl-pagebar">
    <div>
        <h1>Riwayat Perubahan Stok</h1>
        <p class="tl-sub mb-0"><a href="stok.php">&laquo; Kembali ke Stok</a></p>
    </div>
</div>
<form class="tl-filter" method="get" action="stok_riwayat.php">
    <div class="f wide">
        <label for="produk">Produk</label>
        <select class="form-select" id="produk" name="produk">
            <option value="0">Semua produk</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $prod === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="jenis">Jenis</label>
        <select class="form-select" id="jenis" name="jenis">
            <option value="">Semua</option>
            <?php foreach (array('initial', 'sale', 'cancel', 'adjustment') as $t): ?>
                <option value="<?= e($t) ?>" <?= $jenis === $t ? 'selected' : '' ?>><?= e(movement_label($t)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f"><label for="dari">Dari tanggal</label><input class="form-control" type="date" id="dari" name="dari" value="<?= e((string)$dari) ?>"></div>
    <div class="f"><label for="sampai">Sampai tanggal</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= e((string)$sampai) ?>"></div>
    <div><button class="btn btn-tl" type="submit">Cari</button></div>
</form>
<div class="tl-card tl-card-flush">
    <div class="tl-table-wrap">
    <table class="tl-table">
        <thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th class="r">Perubahan</th><th class="r">Stok Setelahnya</th><th>Oleh</th><th>Keterangan</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="tl-empty">Belum ada perubahan stok yang cocok.</td></tr><?php endif; ?>
        <?php foreach ($rows as $m): $ch = (int)$m['quantity_change']; ?>
            <tr>
                <td class="tl-when2"><?= e(fmt_tgl($m['created_at'])) ?><small><?= e(fmt_jam($m['created_at'])) ?></small></td>
                <td><?= e($m['pname']) ?></td>
                <td><span class="tl-badge <?= e(array('initial' => 'm-initial', 'sale' => 'm-sale', 'cancel' => 'm-batal', 'adjustment' => 'm-adjust')[$m['type']]) ?>"><?= e(movement_label($m['type'])) ?></span></td>
                <td class="r"><b><?= $ch > 0 ? '+' : '' ?><?= angka($ch) ?> <?= e($m['unit']) ?></b></td>
                <td class="r"><?= angka($m['stock_after']) ?> <?= e($m['unit']) ?></td>
                <td><?= e($m['who']) ?></td>
                <td>
                    <?php if ($m['sale_id'] !== null && $m['trx']): ?>
                        <a href="transaksi_detail.php?id=<?= (int)$m['sale_id'] ?>"><?= e($m['trx']) ?></a>
                    <?php else: ?>
                        <span class="tl-muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?= pager_html($pg) ?>
<div class="tl-showing"><?= e(showing_text($pg, 'catatan')) ?></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

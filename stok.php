<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$q = get_str('q', 60);
$cat = get_int('kategori');
$sstat = get_str('status', 10);
$where = array('1 = 1');
$par = array();
if ($q !== '') {
    $like = '%' . str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $q) . '%';
    $where[] = "(p.name LIKE ? ESCAPE '!' OR p.sku LIKE ? ESCAPE '!')";
    $par[] = $like;
    $par[] = $like;
}
if ($cat > 0) {
    $where[] = 'p.category_id = ?';
    $par[] = $cat;
}
if ($sstat === 'aman') {
    $where[] = 'p.stock > p.low_stock_threshold';
} elseif ($sstat === 'menipis') {
    $where[] = 'p.stock > 0 AND p.stock <= p.low_stock_threshold';
} elseif ($sstat === 'habis') {
    $where[] = 'p.stock <= 0';
}
$w = implode(' AND ', $where);
$total = (int)db_val('SELECT COUNT(*) FROM products p WHERE ' . $w, $par);
$pg = paginate($total);
$rows = db_all('SELECT p.id, p.sku, p.name, p.stock, p.unit, p.low_stock_threshold, p.price, p.is_active, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . $w . ' ORDER BY p.name ASC, p.id ASC LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'], $par);
$cats = db_all('SELECT id, name FROM categories ORDER BY name');
$value = tl_num(db_val('SELECT COALESCE(SUM(price * stock), 0) FROM products WHERE is_active = 1'));
$n_low = (int)db_val('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock > 0 AND stock <= low_stock_threshold');
$n_out = (int)db_val('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= 0');
$n_active = (int)db_val('SELECT COUNT(*) FROM products WHERE is_active = 1');
$page_title = 'Stok';
$active = 'stok';
require __DIR__ . '/partials/header.php';
?>
<div class="tl-pagebar">
    <div>
        <h1>Stok</h1>
        <p class="tl-sub mb-0">Pantau stok dan nilai persediaan produk aktif, lalu sesuaikan bila ada barang masuk atau selisih hitungan.</p>
    </div>
    <a class="btn btn-tl-outline" href="stok_riwayat.php">Riwayat Perubahan Stok</a>
</div>

<div class="tl-stats">
    <div class="tl-stat">
        <div class="lbl">Nilai Stok</div>
        <div class="val"><?= e(rupiah($value)) ?></div>
        <div class="hint">harga jual &times; stok, <?= angka($n_active) ?> produk aktif</div>
    </div>
    <div class="tl-stat warn">
        <div class="lbl">Stok Menipis</div>
        <div class="val"><?= angka($n_low) ?> produk</div>
        <div class="hint"><a href="stok.php?status=menipis">Tampilkan yang menipis</a></div>
    </div>
    <div class="tl-stat">
        <div class="lbl">Stok Habis</div>
        <div class="val"><?= angka($n_out) ?> produk</div>
        <div class="hint"><a href="stok.php?status=habis">Tampilkan yang habis</a></div>
    </div>
</div>

<form class="tl-filter" method="get" action="stok.php">
    <div class="f wide">
        <label for="q">Cari nama atau SKU</label>
        <input class="form-control" id="q" name="q" value="<?= e($q) ?>" maxlength="60">
    </div>
    <div class="f">
        <label for="kategori">Kategori</label>
        <select class="form-select" id="kategori" name="kategori">
            <option value="0">Semua kategori</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f">
        <label for="status">Status stok</label>
        <select class="form-select" id="status" name="status">
            <option value="">Semua</option>
            <option value="aman" <?= $sstat === 'aman' ? 'selected' : '' ?>>Aman</option>
            <option value="menipis" <?= $sstat === 'menipis' ? 'selected' : '' ?>>Menipis</option>
            <option value="habis" <?= $sstat === 'habis' ? 'selected' : '' ?>>Habis</option>
        </select>
    </div>
    <div><button class="btn btn-tl" type="submit">Cari</button></div>
</form>

<div class="tl-card tl-card-flush">
    <div class="tl-table-wrap">
    <table class="tl-table">
        <thead><tr><th>No</th><th>Nama Produk</th><th>Kategori</th><th class="r">Harga</th><th class="r">Stok</th><th>Status Stok</th><th class="r">Nilai Stok</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="tl-empty">Produk tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $i => $p): ?>
            <tr class="<?= (int)$p['is_active'] === 1 ? '' : 'is-off' ?>">
                <td><?= $pg['offset'] + $i + 1 ?></td>
                <td><?= e($p['name']) ?><?= (int)$p['is_active'] === 1 ? '' : ' <span class="tl-badge b-nonaktif">Nonaktif</span>' ?><div class="sku"><?= e($p['sku']) ?></div></td>
                <td><?= e($p['category']) ?></td>
                <td class="r"><?= e(rupiah($p['price'])) ?></td>
                <td class="r"><?= angka($p['stock']) ?> <?= e($p['unit']) ?></td>
                <td><?= stock_badge($p['stock'], $p['low_stock_threshold']) ?></td>
                <td class="r"><?= e(rupiah($p['price'] * $p['stock'])) ?></td>
                <td class="actions">
                    <a class="btn btn-sm btn-tl-add" href="stok_sesuaikan.php?id=<?= (int)$p['id'] ?>">Sesuaikan</a>
                    <a class="btn btn-sm btn-tl-plain" href="stok_riwayat.php?produk=<?= (int)$p['id'] ?>">Riwayat</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?= pager_html($pg) ?>
<div class="tl-showing"><?= e(showing_text($pg, 'produk')) ?></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

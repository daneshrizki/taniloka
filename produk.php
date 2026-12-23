<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');

if (is_post()) {
    require_post_csrf();
    $action = post_str('action', 20);
    $id = post_int('id');
    $p = $id > 0 ? db_one('SELECT id, name, is_active FROM products WHERE id = ?', array($id)) : null;
    if (!$p) {
        flash_set('danger', 'Produk tidak ditemukan.');
    } elseif ($action === 'toggle') {
        $new = (int)$p['is_active'] === 1 ? 0 : 1;
        db_exec('UPDATE products SET is_active = ? WHERE id = ?', array($new, $id));
        flash_set('success', 'Produk "' . $p['name'] . '" ' . ($new ? 'diaktifkan.' : 'dinonaktifkan. Produk tidak tampil di kasir.'));
    } elseif ($action === 'delete') {
        $used = (int)db_val('SELECT COUNT(*) FROM sale_items WHERE product_id = ?', array($id));
        if ($used > 0) {
            flash_set('danger', 'Produk "' . $p['name'] . '" tidak bisa dihapus karena sudah dipakai di ' . $used . ' baris transaksi. Nonaktifkan saja produk ini.');
        } else {
            db_transaction(function () use ($id) {
                db_exec('DELETE FROM stock_movements WHERE product_id = ?', array($id));
                db_exec('DELETE FROM products WHERE id = ?', array($id));
            });
            flash_set('success', 'Produk "' . $p['name'] . '" dihapus.');
        }
    }
    redirect('produk.php?' . qs());
}

$q = get_str('q', 60);
$cat = get_int('kategori');
$sstat = get_str('status_stok', 10);
$act = get_str('status', 10);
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
if ($act === 'aktif') {
    $where[] = 'p.is_active = 1';
} elseif ($act === 'nonaktif') {
    $where[] = 'p.is_active = 0';
}
$w = implode(' AND ', $where);
$total = (int)db_val('SELECT COUNT(*) FROM products p WHERE ' . $w, $par);
$pg = paginate($total);
$rows = db_all('SELECT p.id, p.sku, p.name, p.price, p.stock, p.unit, p.low_stock_threshold, p.is_active, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . $w . ' ORDER BY p.name ASC, p.id ASC LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'], $par);
$cats = db_all('SELECT id, name FROM categories ORDER BY name');
$page_title = 'Data Produk';
$active = 'produk';
require __DIR__ . '/partials/header.php';
?>
<div class="tl-pagebar">
    <div>
        <h1>Data Produk</h1>
        <p class="tl-sub mb-0">Daftar produk beserta harga, stok, dan status stok.</p>
    </div>
    <a class="btn btn-tl" href="produk_form.php">+ Tambah Produk</a>
</div>

<form class="tl-filter" method="get" action="produk.php">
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
        <label for="status_stok">Status stok</label>
        <select class="form-select" id="status_stok" name="status_stok">
            <option value="">Semua</option>
            <option value="aman" <?= $sstat === 'aman' ? 'selected' : '' ?>>Aman</option>
            <option value="menipis" <?= $sstat === 'menipis' ? 'selected' : '' ?>>Menipis</option>
            <option value="habis" <?= $sstat === 'habis' ? 'selected' : '' ?>>Habis</option>
        </select>
    </div>
    <div class="f">
        <label for="status">Status</label>
        <select class="form-select" id="status" name="status">
            <option value="">Semua</option>
            <option value="aktif" <?= $act === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $act === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
    </div>
    <div><button class="btn btn-tl" type="submit">Cari</button></div>
</form>

<div class="tl-card tl-card-flush">
    <div class="tl-table-wrap">
    <table class="tl-table">
        <thead>
            <tr><th>No</th><th>Nama Produk</th><th>Kategori</th><th class="r">Harga</th><th class="r">Stok</th><th>Status Stok</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="8" class="tl-empty">Produk tidak ditemukan.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $i => $p): ?>
            <tr class="<?= (int)$p['is_active'] === 1 ? '' : 'is-off' ?>">
                <td><?= $pg['offset'] + $i + 1 ?></td>
                <td><?= e($p['name']) ?><div class="sku"><?= e($p['sku']) ?></div></td>
                <td><?= e($p['category']) ?></td>
                <td class="r"><?= e(rupiah($p['price'])) ?></td>
                <td class="r"><?= angka($p['stock']) ?> <?= e($p['unit']) ?></td>
                <td><?= stock_badge($p['stock'], $p['low_stock_threshold']) ?></td>
                <td><span class="tl-badge <?= (int)$p['is_active'] === 1 ? 'b-aktif' : 'b-nonaktif' ?>"><?= (int)$p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td class="actions">
                    <a class="btn btn-sm btn-tl-outline" href="produk_form.php?id=<?= (int)$p['id'] ?>">Ubah</a>
                    <form method="post" action="produk.php?<?= e(qs()) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <input type="hidden" name="action" value="toggle">
                        <button class="btn btn-sm btn-tl-plain" type="submit"><?= (int)$p['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" action="produk.php?<?= e(qs()) ?>" data-confirm="Hapus produk &quot;<?= e($p['name']) ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn-sm btn-tl-danger" type="submit">Hapus</button>
                    </form>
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

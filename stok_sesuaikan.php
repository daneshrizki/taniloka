<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$id = is_post() ? post_int('id') : get_int('id');
$p = $id > 0 ? db_one('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', array($id)) : null;
if (!$p) {
    abort_404();
}
$mode = 'tambah';
$qty_text = '';
if (is_post()) {
    require_post_csrf();
    $mode = post_str('mode', 10);
    $qty_text = post_str('qty', 12);
    $qty = parse_int_text($qty_text, 0, 1000000);
    if ($qty === null) {
        flash_set('danger', 'Jumlah harus berupa angka bulat, tidak minus.');
    } else {
        try {
            $r = tl_adjust_stock($id, $mode, $qty, $u['id']);
            flash_set('success', 'Stok "' . $r['name'] . '" disesuaikan dari ' . $r['old'] . ' menjadi ' . $r['new'] . ' ' . $r['unit'] . '.');
            redirect('stok.php');
        } catch (TlUserError $ex) {
            flash_set('danger', $ex->getMessage());
        }
    }
    $p = db_one('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', array($id));
}
$page_title = 'Sesuaikan Stok';
$active = 'stok';
$extra_js = array('stok');
require __DIR__ . '/partials/header.php';
?>
<h1>Sesuaikan Stok</h1>
<p class="tl-sub"><a href="stok.php">&laquo; Kembali ke Stok</a></p>
<div class="tl-adjust">
    <div class="tl-card">
        <form method="post" action="stok_sesuaikan.php?id=<?= (int)$p['id'] ?>" id="adjust-form" data-stock="<?= (int)$p['stock'] ?>" data-unit="<?= e($p['unit']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <div class="form-label">Jenis penyesuaian</div>
            <div class="tl-modepick mb-3">
                <label><input type="radio" name="mode" value="tambah" <?= $mode === 'tambah' ? 'checked' : '' ?>><span><b>Tambah stok</b><small>barang masuk atau restok</small></span></label>
                <label><input type="radio" name="mode" value="kurangi" <?= $mode === 'kurangi' ? 'checked' : '' ?>><span><b>Kurangi stok</b><small>rusak, hilang, atau kedaluwarsa</small></span></label>
                <label><input type="radio" name="mode" value="atur" <?= $mode === 'atur' ? 'checked' : '' ?>><span><b>Atur sesuai hasil hitung</b><small>stok sama dengan hitungan fisik di rak</small></span></label>
            </div>
            <div class="mb-2">
                <label class="form-label" for="qty" id="qty-label">Jumlah yang ditambahkan</label>
                <div class="input-group" style="max-width: 280px">
                    <input class="form-control" id="qty" name="qty" inputmode="numeric" value="<?= e($qty_text) ?>" required>
                    <span class="input-group-text"><?= e($p['unit']) ?></span>
                </div>
            </div>
            <div class="tl-preview" id="preview" aria-live="polite">Stok setelah penyesuaian: <span id="preview-val"><?= angka($p['stock']) ?></span> <?= e($p['unit']) ?></div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-tl" type="submit">Simpan Penyesuaian</button>
                <a class="btn btn-tl-outline" href="stok.php">Batal</a>
            </div>
        </form>
    </div>
    <div class="tl-card">
        <h2>Produk</h2>
        <dl class="tl-kv">
            <dt>Nama</dt><dd><?= e($p['name']) ?></dd>
            <dt>SKU</dt><dd><?= e($p['sku']) ?></dd>
            <dt>Kategori</dt><dd><?= e($p['category']) ?></dd>
            <dt>Stok saat ini</dt><dd><b><?= angka($p['stock']) ?> <?= e($p['unit']) ?></b> <?= stock_badge($p['stock'], $p['low_stock_threshold']) ?></dd>
            <dt>Batas menipis</dt><dd><?= angka($p['low_stock_threshold']) ?> <?= e($p['unit']) ?></dd>
        </dl>
        <div class="mt-3"><a href="stok_riwayat.php?produk=<?= (int)$p['id'] ?>">Lihat riwayat perubahan stok produk ini</a></div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

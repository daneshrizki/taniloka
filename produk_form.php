<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$id = is_post() ? post_int('id') : get_int('id');
$edit = null;
if ($id > 0) {
    $edit = db_one('SELECT * FROM products WHERE id = ?', array($id));
    if (!$edit) {
        abort_404();
    }
}
$cats = db_all('SELECT id, name FROM categories ORDER BY name');
$errors = array();
$f = $edit ? array(
    'name' => $edit['name'], 'sku' => $edit['sku'], 'category_id' => (string)$edit['category_id'], 'price' => (string)$edit['price'],
    'stock' => (string)$edit['stock'], 'unit' => $edit['unit'], 'low' => (string)$edit['low_stock_threshold'],
    'description' => (string)$edit['description'], 'active' => (int)$edit['is_active'],
) : array(
    'name' => '', 'sku' => '', 'category_id' => '', 'price' => '', 'stock' => '0', 'unit' => 'pcs', 'low' => '5', 'description' => '', 'active' => 1,
);

if (is_post()) {
    require_post_csrf();
    $f['name'] = post_str('name', 100);
    $f['sku'] = strtoupper(post_str('sku', 30));
    $f['category_id'] = post_str('category_id', 10);
    $f['price'] = post_str('price', 15);
    $f['stock'] = post_str('stock', 12);
    $f['unit'] = post_str('unit', 20);
    $f['low'] = post_str('low', 12);
    $f['description'] = post_str('description', 500);
    $f['active'] = isset($_POST['active']) ? 1 : 0;

    if (str_len($f['name']) < 2) {
        $errors['name'] = 'Nama produk wajib diisi (minimal 2 karakter).';
    }
    $cid = preg_match('/^\d{1,9}$/', $f['category_id']) ? (int)$f['category_id'] : 0;
    if ($cid < 1 || !db_one('SELECT id FROM categories WHERE id = ?', array($cid))) {
        $errors['category_id'] = 'Pilih kategori.';
    }
    $price = parse_int_text($f['price'], 0, 1000000000);
    if ($price === null) {
        $errors['price'] = 'Harga jual harus berupa angka bulat, tidak minus.';
    }
    $stock = null;
    if (!$edit) {
        $stock = parse_int_text($f['stock'] === '' ? '0' : $f['stock'], 0, 100000000);
        if ($stock === null) {
            $errors['stock'] = 'Stok harus berupa angka bulat, tidak minus.';
        }
    }
    if ($f['unit'] === '') {
        $errors['unit'] = 'Satuan wajib diisi.';
    }
    $low = parse_int_text($f['low'] === '' ? '0' : $f['low'], 0, 100000000);
    if ($low === null) {
        $errors['low'] = 'Batas stok menipis harus berupa angka bulat, tidak minus.';
    }
    if ($f['sku'] !== '' && !preg_match('/^[A-Z0-9][A-Z0-9._-]{0,29}$/', $f['sku'])) {
        $errors['sku'] = 'SKU hanya boleh huruf, angka, titik, minus, dan garis bawah.';
    }
    if (!$errors && $f['sku'] !== '') {
        $dup = db_one('SELECT id FROM products WHERE sku = ? AND id <> ?', array($f['sku'], $edit ? (int)$edit['id'] : 0));
        if ($dup) {
            $errors['sku'] = 'SKU sudah dipakai produk lain.';
        }
    }
    if (!$errors) {
        $desc = $f['description'] === '' ? null : $f['description'];
        if ($edit) {
            db_exec('UPDATE products SET sku = ?, name = ?, category_id = ?, price = ?, unit = ?, low_stock_threshold = ?, description = ?, is_active = ? WHERE id = ?',
                array($f['sku'] === '' ? $edit['sku'] : $f['sku'], $f['name'], $cid, $price, $f['unit'], $low, $desc, $f['active'], (int)$edit['id']));
            flash_set('success', 'Perubahan produk "' . $f['name'] . '" disimpan.');
        } else {
            $newid = db_transaction(function () use ($f, $cid, $price, $stock, $low, $desc, $u) {
                $sku = $f['sku'] === '' ? tl_next_sku() : $f['sku'];
                $pid = db_insert('INSERT INTO products (sku, name, category_id, price, stock, unit, low_stock_threshold, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    array($sku, $f['name'], $cid, $price, $stock, $f['unit'], $low, $desc, $f['active']));
                if ($stock > 0) {
                    tl_move_stock($pid, $u['id'], 'initial', $stock, $stock, null, tl_now());
                }
                return $pid;
            });
            flash_set('success', 'Produk "' . $f['name'] . '" ditambahkan.');
        }
        redirect('produk.php');
    }
}
$page_title = $edit ? 'Ubah Produk' : 'Tambah Produk';
$active = 'produk';
require __DIR__ . '/partials/header.php';
$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<div class="invalid-msg">' . e($errors[$k]) . '</div>' : '';
};
?>
<h1><?= e($page_title) ?></h1>
<p class="tl-sub"><a href="produk.php">&laquo; Kembali ke Data Produk</a><?= $edit ? ' &middot; Stok diubah lewat menu Stok agar tercatat di riwayat.' : '' ?></p>
<?php if ($errors): ?>
    <div class="alert alert-danger tl-alert" role="alert">Data belum bisa disimpan. Periksa isian yang ditandai.</div>
<?php endif; ?>
<div class="tl-card" style="max-width: 760px">
    <form method="post" action="produk_form.php<?= $edit ? '?id=' . (int)$edit['id'] : '' ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="name">Nama produk</label>
                <input class="form-control" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="100" required>
                <?= $err('name') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="sku">SKU / kode produk</label>
                <input class="form-control" id="sku" name="sku" value="<?= e($f['sku']) ?>" maxlength="30" placeholder="Kosongkan = otomatis">
                <?= $err('sku') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category_id">Kategori</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $f['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category_id') ?>
                <?php if (!$cats): ?><div class="form-text">Belum ada kategori. <a href="kategori.php">Buat kategori dulu</a>.</div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="price">Harga jual (Rp)</label>
                <input class="form-control" id="price" name="price" inputmode="numeric" value="<?= e($f['price']) ?>" placeholder="Contoh: 85000" required>
                <?= $err('price') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="stock">Stok</label>
                <input class="form-control" id="stock" name="stock" inputmode="numeric" value="<?= e($f['stock']) ?>" <?= $edit ? 'disabled' : '' ?>>
                <?php if ($edit): ?><div class="form-text">Ubah lewat menu Stok.</div><?php endif; ?>
                <?= $err('stock') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="unit">Satuan</label>
                <input class="form-control" id="unit" name="unit" value="<?= e($f['unit']) ?>" maxlength="20" required>
                <?= $err('unit') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="low">Batas stok menipis</label>
                <input class="form-control" id="low" name="low" inputmode="numeric" value="<?= e($f['low']) ?>">
                <div class="form-text">Stok sama dengan atau di bawah angka ini ditandai "Menipis".</div>
                <?= $err('low') ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Deskripsi (opsional)</label>
                <textarea class="form-control" id="description" name="description" rows="3" maxlength="500"><?= e($f['description']) ?></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="active" name="active" value="1" <?= $f['active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="active">Produk aktif (tampil dan bisa dijual)</label>
                </div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-tl" type="submit">Simpan</button>
            <a class="btn btn-tl-outline" href="produk.php">Batal</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

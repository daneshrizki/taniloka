<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');

if (is_post()) {
    require_post_csrf();
    $action = post_str('action', 20);
    $name = post_str('name', 60);
    $id = post_int('id');
    if ($action === 'add') {
        if (str_len($name) < 2) {
            flash_set('danger', 'Nama kategori minimal 2 karakter.');
        } elseif (db_one('SELECT id FROM categories WHERE LOWER(name) = LOWER(?)', array($name))) {
            flash_set('danger', 'Kategori "' . $name . '" sudah ada.');
        } else {
            db_insert('INSERT INTO categories (name) VALUES (?)', array($name));
            flash_set('success', 'Kategori "' . $name . '" ditambahkan.');
        }
    } elseif ($action === 'rename') {
        $c = db_one('SELECT id, name FROM categories WHERE id = ?', array($id));
        if (!$c) {
            flash_set('danger', 'Kategori tidak ditemukan.');
        } elseif (str_len($name) < 2) {
            flash_set('danger', 'Nama kategori minimal 2 karakter.');
        } elseif (db_one('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?', array($name, $id))) {
            flash_set('danger', 'Kategori "' . $name . '" sudah ada.');
        } else {
            db_exec('UPDATE categories SET name = ? WHERE id = ?', array($name, $id));
            flash_set('success', 'Nama kategori diubah menjadi "' . $name . '".');
        }
    } elseif ($action === 'delete') {
        $c = db_one('SELECT id, name FROM categories WHERE id = ?', array($id));
        if (!$c) {
            flash_set('danger', 'Kategori tidak ditemukan.');
        } else {
            $used = (int)db_val('SELECT COUNT(*) FROM products WHERE category_id = ?', array($id));
            if ($used > 0) {
                flash_set('danger', 'Kategori "' . $c['name'] . '" tidak bisa dihapus karena dipakai ' . $used . ' produk.');
            } else {
                db_exec('DELETE FROM categories WHERE id = ?', array($id));
                flash_set('success', 'Kategori "' . $c['name'] . '" dihapus.');
            }
        }
    }
    redirect('kategori.php');
}

$cats = db_all('SELECT c.id, c.name, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS n FROM categories c ORDER BY c.name');
$page_title = 'Kategori';
$active = 'kategori';
require __DIR__ . '/partials/header.php';
?>
<h1>Kategori Produk</h1>
<p class="tl-sub">Kelompokkan produk agar mudah dicari. Kategori yang masih dipakai produk tidak bisa dihapus.</p>
<div class="tl-two wide">
    <div class="tl-card tl-card-flush">
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>Nama kategori</th><th class="r">Produk</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$cats): ?><tr><td colspan="3" class="tl-empty">Belum ada kategori.</td></tr><?php endif; ?>
            <?php foreach ($cats as $c): ?>
                <tr>
                    <td>
                        <form method="post" action="kategori.php" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="rename">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <input class="form-control form-control-sm" name="name" value="<?= e($c['name']) ?>" maxlength="60" aria-label="Nama kategori" required>
                            <button class="btn btn-sm btn-tl-outline" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td class="r"><?= angka($c['n']) ?></td>
                    <td class="actions">
                        <form method="post" action="kategori.php" data-confirm="Hapus kategori &quot;<?= e($c['name']) ?>&quot;?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm btn-tl-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <div class="tl-card">
        <h2>Tambah kategori</h2>
        <form method="post" action="kategori.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="mb-3">
                <label class="form-label" for="newname">Nama kategori</label>
                <input class="form-control" id="newname" name="name" maxlength="60" placeholder="Contoh: Pupuk" required>
            </div>
            <button class="btn btn-tl w-100" type="submit">Tambah</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

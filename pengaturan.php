<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');

$errors = array();
$store = store_info();
$f = array(
    'store_name' => $store['store_name'],
    'address' => $store['address'],
    'phone' => $store['phone'],
    'receipt_footer' => $store['receipt_footer'],
);

if (is_post()) {
    require_post_csrf();
    $action = post_str('action', 20);
    if ($action === 'backup') {
        $name = 'taniloka_cadangan_' . date('Ymd_His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        tl_backup_stream(function ($chunk) {
            echo $chunk;
        });
        exit;
    }
    if ($action === 'toko') {
        foreach ($f as $k => $_) {
            $f[$k] = post_str($k, $k === 'receipt_footer' ? 200 : ($k === 'address' ? 200 : ($k === 'phone' ? 40 : 100)));
        }
        if (str_len($f['store_name']) < 2) {
            $errors[] = 'Nama toko wajib diisi (minimal 2 karakter).';
        }
        if ($f['receipt_footer'] === '') {
            $errors[] = 'Teks di bawah struk wajib diisi (boleh pendek, misalnya "Terima kasih").';
        }
        if (!$errors) {
            if (db_one('SELECT id FROM store_settings ORDER BY id LIMIT 1')) {
                db_exec('UPDATE store_settings SET store_name = ?, address = ?, phone = ?, receipt_footer = ?', array($f['store_name'], $f['address'], $f['phone'], $f['receipt_footer']));
            } else {
                db_insert('INSERT INTO store_settings (store_name, address, phone, receipt_footer) VALUES (?, ?, ?, ?)', array($f['store_name'], $f['address'], $f['phone'], $f['receipt_footer']));
            }
            flash_set('success', 'Pengaturan toko disimpan. Perubahan langsung tampil pada struk berikutnya.');
            redirect('pengaturan.php');
        }
    }
}

$db_version = '';
try {
    $db_version = tl_is_mysql() ? (string)db_val('SELECT VERSION()') : 'SQLite ' . (string)db_val('SELECT sqlite_version()');
} catch (Exception $ex) {
    $db_version = '-';
}
$counts = array();
foreach (array('products' => 'Produk', 'sales' => 'Transaksi', 'users' => 'Pengguna') as $t => $label) {
    $counts[$label] = (int)db_val('SELECT COUNT(*) FROM ' . $t);
}
$page_title = 'Pengaturan';
$active = 'pengaturan';
require __DIR__ . '/partials/header.php';
?>
<h1>Pengaturan</h1>
<p class="tl-sub">Identitas toko yang tampil di struk, cadangan data, dan informasi sistem.</p>
<div class="tl-two wide">
    <div>
        <div class="tl-card">
            <h2>Identitas toko</h2>
            <?php if ($errors): ?>
                <div class="alert alert-danger tl-alert" role="alert"><ul class="mb-0 ps-3"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="pengaturan.php" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toko">
                <div class="mb-3">
                    <label class="form-label" for="store_name">Nama toko</label>
                    <input class="form-control" id="store_name" name="store_name" value="<?= e($f['store_name']) ?>" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="address">Alamat</label>
                    <input class="form-control" id="address" name="address" value="<?= e($f['address']) ?>" maxlength="200" placeholder="Contoh: Jl. Subak No. 12, Denpasar">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Telepon</label>
                    <input class="form-control" id="phone" name="phone" value="<?= e($f['phone']) ?>" maxlength="40" placeholder="Contoh: 0361-123456">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="receipt_footer">Teks di bawah struk</label>
                    <input class="form-control" id="receipt_footer" name="receipt_footer" value="<?= e($f['receipt_footer']) ?>" maxlength="200" required>
                    <div class="form-text">Tampil pada baris terakhir struk.</div>
                </div>
                <button class="btn btn-tl" type="submit">Simpan pengaturan</button>
            </form>
        </div>
    </div>
    <div>
        <div class="tl-card">
            <h2>Cadangan data</h2>
            <p class="tl-muted mb-3">Unduh seluruh data (pengguna, produk, transaksi, dan riwayat stok) sebagai berkas SQL. Simpan di tempat yang aman, misalnya sebulan sekali atau sebelum memindahkan toko ke hosting. Berkas ini memuat hash kata sandi pengguna.</p>
            <form method="post" action="pengaturan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="backup">
                <button class="btn btn-tl-outline w-100" type="submit">Unduh cadangan (.sql)</button>
            </form>
            <div class="small tl-muted mt-2">Cara memulihkan: buat database kosong, impor <code>database/taniloka.sql</code>, lalu impor berkas cadangan.</div>
        </div>
        <div class="tl-card mt-3">
            <h2>Informasi sistem</h2>
            <dl class="tl-kv mb-0">
                <dt>Versi TaniLoka</dt><dd><?= e(APP_VERSION) ?></dd>
                <dt>PHP</dt><dd><?= e(PHP_VERSION) ?> (<?= PHP_INT_SIZE * 8 ?>-bit)</dd>
                <dt>Database</dt><dd><?= e($db_version) ?></dd>
                <dt>Zona waktu</dt><dd><?= e(APP_TIMEZONE) ?></dd>
                <dt>Data</dt><dd><?= angka($counts['Produk']) ?> produk, <?= angka($counts['Transaksi']) ?> transaksi, <?= angka($counts['Pengguna']) ?> pengguna</dd>
            </dl>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

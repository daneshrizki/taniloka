<?php
/**
 * Pemasangan awal TaniLoka.
 * - Di komputer sendiri (Laragon): dibuka dari localhost, tanpa syarat tambahan.
 * - Di hosting: buat berkas kosong storage/allow_install lebih dulu (File Manager / FTP); berkas itu dihapus otomatis setelah pemasangan.
 * Setelah terpasang, halaman ini hanya menampilkan "Sudah terpasang" dan tidak mengubah apa pun.
 */
require __DIR__ . '/includes/bootstrap.php';

$installed = tl_installed();
if (!$installed && !tl_install_allowed()) {
    tl_error_page(403, 'Pemasangan dikunci', 'Dari luar komputer ini, pemasangan hanya dibuka bila ada berkas kosong bernama allow_install di folder storage/. Buat berkas itu lewat File Manager atau FTP, muat ulang halaman ini, dan berkas akan terhapus otomatis setelah pemasangan selesai.');
}

$f = array('host' => '127.0.0.1', 'port' => '3306', 'user' => 'root', 'pass' => '', 'name' => 'taniloka');
$o = array('name' => '', 'store_name' => '', 'email' => '', 'username' => '');
$sample = true;
$demo = false;
$error = '';
$log = array();
$done = false;
$owner = null;
$remote = !in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true);
$checks = tl_env_checks();
$blocked = false;
foreach ($checks as $c) {
    if ($c[1] === 'fail') {
        $blocked = true;
    }
}
if ($remote) {
    $f['host'] = 'localhost';
    $f['user'] = '';
}
if (is_post() && !$installed) {
    require_post_csrf();
    $f['host'] = post_str('host', 100);
    $f['port'] = post_str('port', 6);
    $f['user'] = post_str('user', 60);
    $f['pass'] = isset($_POST['pass']) && is_string($_POST['pass']) ? $_POST['pass'] : '';
    $f['name'] = post_str('name', 64);
    foreach ($o as $k => $_) {
        $o[$k] = post_str('o_' . $k, 120);
    }
    $opw = isset($_POST['o_password']) && is_string($_POST['o_password']) ? $_POST['o_password'] : '';
    $opw2 = isset($_POST['o_password2']) && is_string($_POST['o_password2']) ? $_POST['o_password2'] : '';
    $sample = isset($_POST['sample']);
    $demo = isset($_POST['demo']) && !$remote;
    try {
        if ($blocked) {
            throw new TlUserError('Perbaiki dulu butir bertanda merah pada "Pemeriksaan lingkungan".');
        }
        if (!preg_match('/^\d{2,5}$/', $f['port']) || $f['host'] === '') {
            throw new TlUserError('Host dan port tidak valid.');
        }
        $any_owner = $o['name'] !== '' || $o['store_name'] !== '' || $o['email'] !== '' || $o['username'] !== '' || $opw !== '';
        if (!$demo && ($any_owner || $remote)) {
            $owner = array('name' => $o['name'], 'store_name' => $o['store_name'], 'email' => $o['email'], 'username' => $o['username'], 'password' => $opw, 'password2' => $opw2);
        }
        $log = tl_install_mysql($f['host'], (int)$f['port'], $f['user'], $f['pass'], $f['name'], $sample, $demo, $owner);
        $done = true;
    } catch (TlUserError $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        $error = 'Tidak bisa terhubung ke MySQL: ' . $ex->getMessage() . ' (Laragon: pastikan MySQL berjalan lewat tombol "Start All". Hosting: periksa host, pengguna, kata sandi, dan nama database dari panel.)';
    }
}
$page_title = 'Pemasangan';
require __DIR__ . '/partials/public_header.php';
?>
<div class="tl-authwrap" style="max-width: 640px">
    <div class="tl-authhead">
        <div class="n">TaniLoka</div>
        <div class="s">Pemasangan awal</div>
    </div>
    <?php if ($done): ?>
        <div class="tl-card">
            <h2>Pemasangan selesai</h2>
            <ul><?php foreach ($log as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
            <?php if ($demo): ?>
                <div class="tl-note">Akun demo (kata sandi sama: <b>TaniLoka123</b>): pemilik <b>pemilik</b>, kasir <b>kasir</b>. Jangan pakai opsi demo untuk toko sungguhan.</div>
            <?php elseif (!$owner): ?>
                <p>Langkah berikutnya: daftar sebagai <b>Pemilik</b> (kode toko untuk kasir akan tampil di Dashboard).</p>
            <?php endif; ?>
            <a class="btn btn-tl" href="login.php">Lanjut ke halaman masuk</a>
            <p class="mt-3 mb-0 tl-muted small">Penting: setelah selesai, hapus atau ganti nama <code>install.php</code>. Pemasangan sudah dikunci (<code>storage/installed.lock</code>), tetapi berkas yang tidak dipakai sebaiknya tidak dibiarkan.</p>
        </div>
    <?php elseif ($installed): ?>
        <div class="tl-card">
            <h2>Sudah terpasang</h2>
            <p>TaniLoka sudah terpasang, jadi pemasangan tidak dijalankan lagi supaya data tidak tertimpa. Untuk memasang ulang dari nol: hapus database, hapus <code>storage/installed.lock</code>, lalu buka halaman ini lagi.</p>
            <a class="btn btn-tl" href="login.php">Ke halaman masuk</a>
        </div>
    <?php else: ?>
        <div class="tl-card mb-3">
            <h2>Pemeriksaan lingkungan</h2>
            <ul class="list-unstyled mb-0">
                <?php foreach ($checks as $c): ?>
                    <li class="mb-1">
                        <span class="tl-badge <?= $c[1] === 'ok' ? 'b-aktif' : ($c[1] === 'warn' ? 'b-menipis' : 'b-habis') ?>"><?= $c[1] === 'ok' ? 'OK' : ($c[1] === 'warn' ? 'Catatan' : 'Perbaiki') ?></span>
                        <b><?= e($c[0]) ?></b> <span class="tl-muted small"><?= e($c[2]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="tl-card">
            <h2>Koneksi database</h2>
            <?php if ($remote): ?>
                <p class="tl-muted">Isi data dari panel hosting (MySQL Databases). Host biasanya <code>localhost</code>. Database sebaiknya sudah dibuat di panel.</p>
            <?php else: ?>
                <p class="tl-muted">Bawaan Laragon: host 127.0.0.1, port 3306, pengguna <code>root</code>, kata sandi kosong. Database <code>taniloka</code> akan dibuat otomatis.</p>
            <?php endif; ?>
            <?php if ($error !== ''): ?><div class="alert alert-danger tl-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="install.php" autocomplete="off">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-8"><label class="form-label" for="host">Host</label><input class="form-control" id="host" name="host" value="<?= e($f['host']) ?>" required></div>
                    <div class="col-4"><label class="form-label" for="port">Port</label><input class="form-control" id="port" name="port" value="<?= e($f['port']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="user">Pengguna</label><input class="form-control" id="user" name="user" value="<?= e($f['user']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="pass">Kata sandi</label><input class="form-control" id="pass" name="pass" type="password" value=""></div>
                    <div class="col-12"><label class="form-label" for="name">Nama database</label><input class="form-control" id="name" name="name" value="<?= e($f['name']) ?>" required></div>
                </div>
                <h2 class="mt-4">Akun pemilik<?= $remote ? '' : ' <small class="tl-muted fw-normal">(opsional di komputer sendiri)</small>' ?></h2>
                <p class="tl-muted small mb-3"><?= $remote ? 'Wajib di hosting: akun pemilik dibuat sekarang agar tidak ada orang lain yang sempat mendaftar lebih dulu.' : 'Boleh dikosongkan, lalu daftar sebagai Pemilik lewat halaman Daftar.' ?></p>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="o_store_name">Nama usaha</label><input class="form-control" id="o_store_name" name="o_store_name" value="<?= e($o['store_name']) ?>" maxlength="100" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-12"><label class="form-label" for="o_name">Nama lengkap pemilik</label><input class="form-control" id="o_name" name="o_name" value="<?= e($o['name']) ?>" maxlength="100" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-md-6"><label class="form-label" for="o_email">Email</label><input class="form-control" id="o_email" name="o_email" type="email" value="<?= e($o['email']) ?>" maxlength="120" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-md-6"><label class="form-label" for="o_username">Username</label><input class="form-control" id="o_username" name="o_username" value="<?= e($o['username']) ?>" maxlength="30" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-md-6"><label class="form-label" for="o_password">Kata sandi</label><input class="form-control" id="o_password" name="o_password" type="password" maxlength="100" autocomplete="new-password" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-md-6"><label class="form-label" for="o_password2">Ulangi kata sandi</label><input class="form-control" id="o_password2" name="o_password2" type="password" maxlength="100" autocomplete="new-password" <?= $remote ? 'required' : '' ?>></div>
                    <div class="col-12 form-text mt-0">Kata sandi minimal 8 karakter, kombinasi huruf dan angka.</div>
                    <div class="col-12">
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="sample" name="sample" value="1" <?= $sample ? 'checked' : '' ?>><label class="form-check-label" for="sample">Isi 10 produk contoh toko pertanian (4 kategori)</label></div>
                        <?php if (!$remote): ?>
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="demo" name="demo" value="1" <?= $demo ? 'checked' : '' ?>><label class="form-check-label" for="demo">Buat akun demo dan transaksi contoh (untuk presentasi; abaikan akun pemilik di atas)</label></div>
                        <?php endif; ?>
                    </div>
                </div>
                <button class="btn btn-tl w-100 mt-4" type="submit" <?= $blocked ? 'disabled' : '' ?>>Pasang TaniLoka</button>
            </form>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/public_footer.php'; ?>

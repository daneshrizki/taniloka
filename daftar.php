<?php
require __DIR__ . '/includes/bootstrap.php';
if (!tl_db_ready()) {
    redirect('install.php');
}
if (current_user()) {
    redirect('dashboard.php');
}
$has_owner = (int)db_val("SELECT COUNT(*) FROM users WHERE role = 'owner'") > 0;
$role = (isset($_POST['role']) && in_array($_POST['role'], array('owner', 'cashier'), true)) ? $_POST['role'] : ($has_owner ? 'cashier' : 'owner');
$errors = array();
$f = array('name' => '', 'store_name' => '', 'store_code' => '', 'email' => '', 'username' => '');
$done_code = '';
if (is_post()) {
    require_post_csrf();
    foreach ($f as $k => $_) {
        $f[$k] = post_str($k, 120);
    }
    $pw = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $pw2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';
    $in = $f;
    $in['password'] = $pw;
    $in['password2'] = $pw2;
    $r = auth_register($role, $in);
    if ($r['ok']) {
        if ($role === 'owner') {
            flash_set('success', 'Akun pemilik berhasil dibuat. Silakan masuk. Kode toko untuk kasir tampil di Dashboard setelah Anda masuk.');
        } else {
            flash_set('success', 'Akun kasir berhasil dibuat. Silakan masuk.');
        }
        redirect('login.php?peran=' . $role);
    }
    $errors = $r['errors'];
}
$page_title = 'Daftar';
$tab = 'daftar';
require __DIR__ . '/partials/public_header.php';
?>
<div class="tl-authwrap">
    <?php require __DIR__ . '/partials/auth_tabs.php'; ?>
        <h2>Buat akun baru</h2>
        <?php if ($errors): ?>
            <div class="alert alert-danger tl-alert" role="alert">
                <ul class="mb-0 ps-3"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" action="daftar.php" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-label">Saya mendaftar sebagai</div>
            <div class="tl-rolecards">
                <div>
                    <input type="radio" name="role" id="r-owner" value="owner" data-role-toggle <?= $role === 'owner' ? 'checked' : '' ?>>
                    <label for="r-owner"><b>Pemilik</b><span>Pemilik usaha yang mengelola toko</span></label>
                </div>
                <div>
                    <input type="radio" name="role" id="r-cashier" value="cashier" data-role-toggle <?= $role === 'cashier' ? 'checked' : '' ?>>
                    <label for="r-cashier"><b>Kasir</b><span>Karyawan atau staf administrasi</span></label>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="100" placeholder="Contoh: Ayu Lestari" required>
            </div>
            <div class="mb-3" data-for-role="owner" <?= $role === 'owner' ? '' : 'hidden' ?>>
                <label class="form-label" for="store_name">Nama usaha</label>
                <input class="form-control" id="store_name" name="store_name" value="<?= e($f['store_name']) ?>" maxlength="100" placeholder="Contoh: Toko Tani Makmur" required>
                <div class="form-text">Nama toko yang akan tampil di aplikasi.</div>
            </div>
            <div class="mb-3" data-for-role="cashier" <?= $role === 'cashier' ? '' : 'hidden' ?>>
                <label class="form-label" for="store_code">Kode toko</label>
                <input class="form-control" id="store_code" name="store_code" value="<?= e($f['store_code']) ?>" maxlength="12" placeholder="Contoh: TL-9547C6" required>
                <div class="form-text">Minta kode toko kepada pemilik. Kode tampil di Dashboard pemilik.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="<?= e($f['email']) ?>" maxlength="120" placeholder="nama@email.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= e($f['username']) ?>" maxlength="30" placeholder="huruf kecil, angka, titik, garis bawah" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control" id="password" name="password" type="password" maxlength="100" required autocomplete="new-password">
                <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password2">Ulangi kata sandi</label>
                <input class="form-control" id="password2" name="password2" type="password" maxlength="100" required autocomplete="new-password">
            </div>
            <button class="btn btn-tl w-100" type="submit">Buat akun</button>
        </form>
        <a class="btn btn-tl-outline w-100 mt-2" href="index.php">Kembali ke Beranda</a>
    </div>
</div>
<?php require __DIR__ . '/partials/public_footer.php'; ?>

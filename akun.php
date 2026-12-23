<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();

$errors = array();
$perrors = array();
$f = array('name' => $u['name'], 'email' => $u['email']);

if (is_post()) {
    require_post_csrf();
    $action = post_str('action', 20);
    if ($action === 'profil') {
        $f['name'] = post_str('name', 100);
        $f['email'] = post_str('email', 120);
        $r = auth_update_profile($u, $f['name'], $f['email']);
        if ($r['ok']) {
            flash_set('success', 'Data akun disimpan.');
            redirect('akun.php');
        }
        $errors = $r['errors'];
    } elseif ($action === 'sandi') {
        $cur = isset($_POST['current']) && is_string($_POST['current']) ? $_POST['current'] : '';
        $new = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $new2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';
        $r = auth_change_password($u, $cur, $new, $new2);
        if ($r['ok']) {
            flash_set('success', 'Kata sandi diganti. Gunakan kata sandi baru saat masuk berikutnya.');
            redirect('akun.php');
        }
        $perrors = $r['errors'];
        // Terlalu banyak salah kata sandi saat ini: akun terkunci sementara dan sesi ditutup (sama seperti saat masuk).
        $chk = db_one('SELECT locked_until FROM users WHERE id = ?', array((int)$u['id']));
        if ($chk && !empty($chk['locked_until']) && $chk['locked_until'] > tl_now()) {
            auth_logout();
            session_start();
            flash_set('danger', 'Terlalu banyak percobaan yang salah. Akun dikunci sementara selama 5 menit.');
            redirect('login.php');
        }
    }
}
$page_title = 'Akun';
$active = '';
require __DIR__ . '/partials/header.php';
?>
<h1>Akun saya</h1>
<p class="tl-sub">Peran: <?= $u['role'] === 'owner' ? 'Pemilik' : 'Kasir' ?> &middot; Username: <b><?= e($u['username']) ?></b> (username tidak bisa diubah).</p>
<div class="tl-two">
    <div class="tl-card">
        <h2>Data akun</h2>
        <?php if ($errors): ?>
            <div class="alert alert-danger tl-alert" role="alert"><ul class="mb-0 ps-3"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" action="akun.php" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <div class="mb-3">
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="<?= e($f['email']) ?>" maxlength="120" required>
            </div>
            <button class="btn btn-tl" type="submit">Simpan</button>
        </form>
    </div>
    <div class="tl-card">
        <h2>Ganti kata sandi</h2>
        <?php if ($perrors): ?>
            <div class="alert alert-danger tl-alert" role="alert"><ul class="mb-0 ps-3"><?php foreach ($perrors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" action="akun.php" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sandi">
            <div class="mb-3">
                <label class="form-label" for="current">Kata sandi saat ini</label>
                <input class="form-control" id="current" name="current" type="password" maxlength="200" required autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata sandi baru</label>
                <input class="form-control" id="password" name="password" type="password" maxlength="100" required autocomplete="new-password">
                <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password2">Ulangi kata sandi baru</label>
                <input class="form-control" id="password2" name="password2" type="password" maxlength="100" required autocomplete="new-password">
            </div>
            <button class="btn btn-tl" type="submit">Ganti kata sandi</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

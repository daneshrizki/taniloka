<?php
require __DIR__ . '/includes/bootstrap.php';
if (!tl_db_ready()) {
    redirect('install.php');
}
if (current_user()) {
    redirect('dashboard.php');
}
$peran = isset($_POST['peran']) ? $_POST['peran'] : (isset($_GET['peran']) ? $_GET['peran'] : 'owner');
$peran = in_array($peran, array('owner', 'cashier'), true) ? $peran : 'owner';
$error = '';
$ident = '';
if (is_post()) {
    require_post_csrf();
    $ident = post_str('ident', 120);
    $pw = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $r = auth_login($ident, $pw, $peran);
    if ($r['ok']) {
        redirect('dashboard.php');
    }
    $error = $r['msg'];
}
$page_title = 'Masuk';
$tab = $peran;
require __DIR__ . '/partials/public_header.php';
?>
<div class="tl-authwrap">
    <?php require __DIR__ . '/partials/auth_tabs.php'; ?>
        <h2>Masuk sebagai <?= $peran === 'owner' ? 'Pemilik' : 'Kasir' ?></h2>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger tl-alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="login.php?peran=<?= e($peran) ?>" autocomplete="on">
            <?= csrf_field() ?>
            <input type="hidden" name="peran" value="<?= e($peran) ?>">
            <div class="mb-3">
                <label class="form-label" for="ident">Username atau email</label>
                <input class="form-control" id="ident" name="ident" type="text" value="<?= e($ident) ?>" maxlength="120" required autofocus autocomplete="username">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control" id="password" name="password" type="password" maxlength="200" required autocomplete="current-password">
            </div>
            <button class="btn btn-tl w-100" type="submit">Masuk</button>
        </form>
        <a class="btn btn-tl-outline w-100 mt-2" href="index.php">Kembali ke Beranda</a>
    </div>
</div>
<?php require __DIR__ . '/partials/public_footer.php'; ?>

<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');

if (is_post()) {
    require_post_csrf();
    $action = post_str('action', 20);
    $id = post_int('id');
    if ($action === 'newcode') {
        $code = generate_store_code();
        db_exec("UPDATE users SET store_code = ? WHERE id = ? AND role = 'owner'", array($code, (int)$u['id']));
        flash_set('success', 'Kode toko diganti menjadi ' . $code . '. Kode lama tidak bisa dipakai lagi untuk mendaftar. Kasir yang sudah punya akun tidak terpengaruh.');
        redirect('pengguna.php');
    }
    $t = $id > 0 ? db_one('SELECT id, name, username, role, is_active FROM users WHERE id = ?', array($id)) : null;
    if (!$t || $t['role'] !== 'cashier') {
        flash_set('danger', 'Akun kasir tidak ditemukan.');
    } elseif ($action === 'toggle') {
        $new = (int)$t['is_active'] === 1 ? 0 : 1;
        db_exec('UPDATE users SET is_active = ? WHERE id = ?', array($new, $id));
        flash_set('success', 'Akun ' . $t['name'] . ' (' . $t['username'] . ') ' . ($new ? 'diaktifkan kembali.' : 'dinonaktifkan. Kasir ini tidak bisa masuk lagi; riwayat transaksinya tetap tersimpan.'));
    } elseif ($action === 'reset') {
        $pw = tl_temp_password();
        db_exec('UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($pw, PASSWORD_DEFAULT), $id));
        flash_set('success', 'Kata sandi sementara untuk ' . $t['username'] . ': ' . $pw . ' (tampil sekali ini saja). Berikan kepada kasir dan minta menggantinya di menu Akun.');
    } elseif ($action === 'unlock') {
        db_exec('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', array($id));
        flash_set('success', 'Kunci akun ' . $t['username'] . ' dibuka.');
    }
    redirect('pengguna.php');
}

$now = tl_now();
$users = db_all("SELECT u.id, u.name, u.username, u.email, u.role, u.is_active, u.locked_until, (SELECT COUNT(*) FROM sales s WHERE s.cashier_id = u.id) AS n_sales FROM users u ORDER BY CASE WHEN u.role = 'owner' THEN 0 ELSE 1 END, u.name ASC, u.id ASC");
$page_title = 'Pengguna';
$active = 'pengguna';
require __DIR__ . '/partials/header.php';
?>
<h1>Pengguna</h1>
<p class="tl-sub">Kelola akun kasir: nonaktifkan karyawan yang sudah tidak bekerja, atur ulang kata sandi yang lupa, dan kendalikan kode toko untuk pendaftaran.</p>

<div class="tl-code-panel tl-codepanel">
    <div>
        <div class="fw-bold">Kode toko untuk pendaftaran kasir</div>
        <div class="small tl-muted">
            <?php if (TL_ALLOW_CASHIER_REG): ?>
                Siapa pun yang memegang kode ini bisa mendaftar sebagai kasir. Buat kode baru bila kode bocor.
            <?php else: ?>
                Pendaftaran kasir sedang ditutup oleh pengaturan server, jadi kode ini belum dipakai.
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="tl-codepill code"><?= e($u['store_code']) ?></div>
        <form method="post" action="pengguna.php" data-confirm="Buat kode toko baru? Kode lama tidak bisa dipakai lagi untuk mendaftar.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="newcode">
            <button class="btn btn-sm btn-tl-outline" type="submit">Buat kode baru</button>
        </form>
    </div>
</div>

<div class="tl-card tl-card-flush">
    <div class="tl-table-wrap">
    <table class="tl-table stack">
        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th class="r">Transaksi</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($users as $r):
            $locked = !empty($r['locked_until']) && $r['locked_until'] > $now;
            $is_self = (int)$r['id'] === (int)$u['id'];
            ?>
            <tr class="<?= (int)$r['is_active'] === 1 ? '' : 'is-off' ?>">
                <td class="first"><?= e($r['name']) ?><?= $is_self ? ' <span class="tl-muted">(Anda)</span>' : '' ?><div class="sku"><?= e($r['email']) ?></div></td>
                <td data-label="Username"><?= e($r['username']) ?></td>
                <td data-label="Peran"><?= $r['role'] === 'owner' ? 'Pemilik' : 'Kasir' ?></td>
                <td data-label="Status">
                    <?php if ((int)$r['is_active'] !== 1): ?><span class="tl-badge b-nonaktif">Nonaktif</span>
                    <?php elseif ($locked): ?><span class="tl-badge b-menipis">Terkunci</span>
                    <?php else: ?><span class="tl-badge b-aktif">Aktif</span><?php endif; ?>
                </td>
                <td class="r" data-label="Transaksi"><?= angka($r['n_sales']) ?></td>
                <td class="actions">
                    <?php if ($r['role'] === 'cashier'): ?>
                        <div class="d-flex gap-1 flex-wrap">
                            <form method="post" action="pengguna.php">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-tl-plain" type="submit"><?= (int)$r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                            <form method="post" action="pengguna.php" data-confirm="Atur ulang kata sandi <?= e($r['username']) ?>? Kata sandi lama tidak berlaku lagi.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-tl-outline" type="submit">Atur ulang kata sandi</button>
                            </form>
                            <?php if ($locked): ?>
                            <form method="post" action="pengguna.php">
                                <?= csrf_field() ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-tl-amber" type="submit">Buka kunci</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <span class="tl-muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<p class="small tl-muted mt-3">Akun kasir yang dinonaktifkan tidak dihapus, sehingga transaksi dan riwayat stok atas namanya tetap utuh. Pemilik mengganti kata sandinya sendiri di menu Akun.</p>
<?php require __DIR__ . '/partials/footer.php'; ?>

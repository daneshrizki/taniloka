<?php
/** Sesi, login, pendaftaran, dan pembatasan akses per peran. */

/** Folder sesi sendiri (tidak berbagi /tmp dengan situs lain di hosting). Gagal membuatnya bukan masalah: dipakai bawaan PHP. */
function tl_session_setup()
{
    $dir = TL_ROOT . '/storage/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
        // Pembersihan sesi lama (1 dari 50 permintaan), karena beberapa server mematikan pembersih bawaan PHP.
        if (mt_rand(1, 50) === 1) {
            $cut = time() - SESSION_LIFETIME;
            $files = @glob($dir . '/sess_*');
            if ($files) {
                foreach ($files as $f) {
                    if (@filemtime($f) < $cut) {
                        @unlink($f);
                    }
                }
            }
        }
    }
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
}

function auth_boot()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    send_security_headers();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    tl_session_setup();
    session_name('TLSESS');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => tl_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

function current_user()
{
    static $cache = array();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $uid = (int)$_SESSION['uid'];
    if (!isset($cache[$uid])) {
        $row = db_one('SELECT id, name, email, username, role, store_code, is_active FROM users WHERE id = ?', array($uid));
        if (!$row || (int)$row['is_active'] !== 1) {
            unset($_SESSION['uid']);
            return null;
        }
        $cache[$uid] = $row;
    }
    return $cache[$uid];
}

function require_login()
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    return $u;
}

function require_role($role)
{
    $u = require_login();
    if ($u['role'] !== $role) {
        abort_403();
    }
    return $u;
}

function store_info()
{
    $s = db_one('SELECT store_name, address, phone, receipt_footer FROM store_settings ORDER BY id LIMIT 1');
    if (!$s) {
        $s = array('store_name' => 'Toko Pertanian', 'address' => '', 'phone' => '', 'receipt_footer' => 'Terima kasih sudah berbelanja di TaniLoka.');
    }
    return $s;
}

const LOGIN_FAIL_MSG = 'Username atau kata sandi salah. Jika sudah gagal beberapa kali, akun dikunci sementara selama 5 menit.';

/** Mencatat satu kegagalan kata sandi; setelah LOGIN_MAX_FAILS kali, akun dikunci LOGIN_LOCK_SECONDS detik. */
function auth_note_failure(array $user)
{
    $fails = (int)$user['failed_logins'] + 1;
    if ($fails >= LOGIN_MAX_FAILS) {
        db_exec('UPDATE users SET failed_logins = 0, locked_until = ? WHERE id = ?', array(tl_now(time() + LOGIN_LOCK_SECONDS), (int)$user['id']));
    } else {
        db_exec('UPDATE users SET failed_logins = ? WHERE id = ?', array($fails, (int)$user['id']));
    }
}

/**
 * Mencoba masuk. Mengembalikan array('ok' => bool, 'msg' => string, 'user' => ?array).
 * Pesan gagal selalu sama agar tidak membocorkan apakah akun ada atau sedang terkunci.
 */
function auth_login($ident, $password, $expected_role = null)
{
    $ident = strtolower(trim($ident));
    $fail = array('ok' => false, 'msg' => LOGIN_FAIL_MSG, 'user' => null);
    if ($ident === '' || $password === '' || strlen($password) > 200) {
        return $fail;
    }
    $user = db_one('SELECT * FROM users WHERE username = ? OR email = ?', array($ident, $ident));
    if (!$user) {
        // Pekerjaan semu agar waktu respons tidak membedakan akun ada atau tidak.
        password_verify($password, '$2y$10$dQ3BD5AVkQ2IkkzA6ktsqumhLxiMP55n4V77bQXmasGOAT1UU1F6G');
        return $fail;
    }
    $now = tl_now();
    if (!empty($user['locked_until']) && $user['locked_until'] > $now) {
        return $fail;
    }
    if ((int)$user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
        auth_note_failure($user);
        return $fail;
    }
    if ($expected_role !== null && $user['role'] !== $expected_role) {
        return array('ok' => false, 'msg' => 'Peran yang dipilih tidak sesuai dengan akun ini. Pilih peran yang benar di atas.', 'user' => null);
    }
    db_exec('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', array((int)$user['id']));
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    unset($_SESSION['checkout']);
    return array('ok' => true, 'msg' => '', 'user' => $user);
}

function auth_logout()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function generate_store_code()
{
    for ($i = 0; $i < 20; $i++) {
        $code = 'TL-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        if (!db_one('SELECT 1 AS x FROM users WHERE store_code = ?', array($code))) {
            return $code;
        }
    }
    throw new RuntimeException('Gagal membuat kode toko.');
}

function validate_password($pw, $pw2)
{
    $err = array();
    if (strlen($pw) < PASSWORD_MIN) {
        $err[] = 'Kata sandi minimal ' . PASSWORD_MIN . ' karakter.';
    } elseif (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        $err[] = 'Kata sandi harus berisi huruf dan angka.';
    } elseif (strlen($pw) > 100) {
        $err[] = 'Kata sandi terlalu panjang (maksimal 100 karakter).';
    }
    if ($pw !== $pw2) {
        $err[] = 'Ulangi kata sandi tidak sama.';
    }
    return $err;
}

/** Memeriksa isian akun (tanpa menyentuh database). Mengembalikan daftar pesan galat. */
function auth_validate_account($name, $email, $username, $pw, $pw2)
{
    $err = array();
    if (str_len($name) < 2 || str_len($name) > 100) {
        $err[] = 'Nama lengkap wajib diisi (2-100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $err[] = 'Email tidak valid.';
    }
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
        $err[] = 'Username 3-30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    }
    return array_merge($err, validate_password($pw, $pw2));
}

/**
 * Mendaftarkan akun. $role = 'owner' atau 'cashier'.
 * $in: name, store_name (owner), store_code (cashier), email, username, password, password2.
 * Mengembalikan array('ok' => bool, 'errors' => array).
 */
function auth_register($role, array $in)
{
    $name = trim($in['name']);
    $email = strtolower(trim($in['email']));
    $username = strtolower(trim($in['username']));
    $pw = $in['password'];
    $err = auth_validate_account($name, $email, $username, $pw, $in['password2']);

    $store_name = '';
    $store_code = '';
    if ($role === 'owner') {
        $store_name = trim($in['store_name']);
        if (str_len($store_name) < 2 || str_len($store_name) > 100) {
            $err[] = 'Nama usaha wajib diisi (2-100 karakter).';
        }
        if (db_val('SELECT COUNT(*) FROM users WHERE role = ?', array('owner')) > 0) {
            $err[] = 'Toko ini sudah memiliki pemilik. Minta kode toko kepada pemilik untuk mendaftar sebagai kasir.';
        }
    } else {
        if (!TL_ALLOW_CASHIER_REG) {
            $err[] = 'Pendaftaran kasir sedang ditutup. Minta pemilik toko untuk membuka pendaftaran atau memberi akses.';
        }
        $store_code = strtoupper(trim($in['store_code']));
        $owner = $store_code !== '' ? db_one('SELECT id FROM users WHERE role = ? AND store_code = ?', array('owner', $store_code)) : null;
        if (!$owner) {
            $err[] = 'Kode toko tidak ditemukan. Minta kode yang benar kepada pemilik toko.';
        }
    }
    if (!$err) {
        if (db_one('SELECT 1 AS x FROM users WHERE username = ?', array($username))) {
            $err[] = 'Username sudah dipakai.';
        }
        if (db_one('SELECT 1 AS x FROM users WHERE email = ?', array($email))) {
            $err[] = 'Email sudah terdaftar.';
        }
    }
    if ($err) {
        return array('ok' => false, 'errors' => $err);
    }
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $new_id = 0;
    db_transaction(function () use ($role, $name, $email, $username, $hash, $store_name, &$store_code, &$new_id) {
        if ($role === 'owner') {
            $store_code = generate_store_code();
            if (db_one('SELECT id FROM store_settings ORDER BY id LIMIT 1')) {
                db_exec('UPDATE store_settings SET store_name = ?', array($store_name));
            } else {
                db_insert('INSERT INTO store_settings (store_name, address, phone, receipt_footer) VALUES (?, ?, ?, ?)', array($store_name, '', '', 'Terima kasih sudah berbelanja di TaniLoka.'));
            }
        }
        $new_id = db_insert(
            'INSERT INTO users (name, email, username, password_hash, role, store_code, is_active, failed_logins, locked_until) VALUES (?, ?, ?, ?, ?, ?, 1, 0, NULL)',
            array($name, $email, $username, $hash, $role, $store_code)
        );
        if ($role === 'owner') {
            tl_apply_pending_seed($new_id);
        }
    });
    return array('ok' => true, 'errors' => array(), 'store_code' => $store_code);
}

/** Kata sandi sementara: 10 karakter huruf dan angka (tanpa karakter yang mirip: 0 O 1 l I). */
function tl_temp_password()
{
    $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $digits = '23456789';
    $all = $letters . $digits;
    $pw = $letters[random_int(0, strlen($letters) - 1)] . $digits[random_int(0, strlen($digits) - 1)];
    for ($i = 0; $i < 8; $i++) {
        $pw .= $all[random_int(0, strlen($all) - 1)];
    }
    return str_shuffle($pw);
}

/** Mengganti kata sandi akun yang sedang masuk. Mengembalikan array('ok' => bool, 'errors' => array). */
function auth_change_password(array $user, $current, $new, $new2)
{
    $row = db_one('SELECT id, password_hash, failed_logins FROM users WHERE id = ?', array((int)$user['id']));
    if (!$row) {
        return array('ok' => false, 'errors' => array('Akun tidak ditemukan.'));
    }
    if ($current === '' || strlen($current) > 200 || !password_verify($current, $row['password_hash'])) {
        auth_note_failure($row);
        return array('ok' => false, 'errors' => array('Kata sandi saat ini salah.'));
    }
    $err = validate_password($new, $new2);
    if (!$err && $new === $current) {
        $err[] = 'Kata sandi baru harus berbeda dari kata sandi saat ini.';
    }
    if ($err) {
        return array('ok' => false, 'errors' => $err);
    }
    db_exec('UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($new, PASSWORD_DEFAULT), (int)$row['id']));
    session_regenerate_id(true);
    return array('ok' => true, 'errors' => array());
}

/** Mengubah nama dan email akun yang sedang masuk. */
function auth_update_profile(array $user, $name, $email)
{
    $name = trim($name);
    $email = strtolower(trim($email));
    $err = array();
    if (str_len($name) < 2 || str_len($name) > 100) {
        $err[] = 'Nama lengkap wajib diisi (2-100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $err[] = 'Email tidak valid.';
    } elseif (db_one('SELECT 1 AS x FROM users WHERE email = ? AND id <> ?', array($email, (int)$user['id']))) {
        $err[] = 'Email sudah dipakai akun lain.';
    }
    if ($err) {
        return array('ok' => false, 'errors' => $err);
    }
    db_exec('UPDATE users SET name = ?, email = ? WHERE id = ?', array($name, $email, (int)$user['id']));
    return array('ok' => true, 'errors' => array());
}

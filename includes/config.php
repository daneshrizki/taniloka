<?php
/**
 * TaniLoka - pengaturan dasar.
 * Nilai koneksi database dan pilihan lingkungan dibaca dari includes/config.local.php
 * (dibuat otomatis oleh install.php). Jika berkas itu belum ada, dipakai bawaan Laragon:
 * 127.0.0.1, port 3306, user root, tanpa password.
 *
 * Kunci yang dikenali di config.local.php (semuanya opsional kecuali koneksi):
 *   driver, host, port, name, user, pass   koneksi database
 *   timezone                               mis. 'Asia/Jakarta' (bawaan 'Asia/Makassar')
 *   https                                  'auto' (bawaan), 'proxy' (percaya X-Forwarded-Proto), atau 'on' (selalu HTTPS)
 *   allow_cashier_registration             false = pendaftaran kasir ditutup (halaman Daftar tidak menerima kasir baru)
 *   debug                                  true = tampilkan pesan galat (jangan dipakai di hosting)
 */
if (!defined('TL_ROOT')) {
    define('TL_ROOT', dirname(__DIR__));
}

define('APP_NAME', 'TaniLoka');
define('APP_VERSION', '1.0');
define('PAGE_SIZE', 10);                    // baris per halaman tabel
define('PASSWORD_MIN', 8);
define('LOGIN_MAX_FAILS', 5);               // gagal berturut-turut sebelum akun dikunci
define('LOGIN_LOCK_SECONDS', 300);          // lama kunci: 5 menit
define('MAX_CART_LINES', 50);
define('SESSION_LIFETIME', 28800);          // sesi tidak aktif dibuang setelah 8 jam

$tl_local = array();
$tl_local_file = TL_ROOT . '/includes/config.local.php';
if (is_file($tl_local_file)) {
    $tl_loaded = include $tl_local_file;
    if (is_array($tl_loaded)) {
        $tl_local = $tl_loaded;
    }
}

$tl_env_driver = getenv('TANILOKA_DB_DRIVER');
define('DB_DRIVER', $tl_env_driver ? $tl_env_driver : (isset($tl_local['driver']) ? $tl_local['driver'] : 'mysql'));
define('DB_HOST', getenv('TANILOKA_DB_HOST') ? getenv('TANILOKA_DB_HOST') : (isset($tl_local['host']) ? $tl_local['host'] : '127.0.0.1'));
define('DB_PORT', (int)(getenv('TANILOKA_DB_PORT') ? getenv('TANILOKA_DB_PORT') : (isset($tl_local['port']) ? $tl_local['port'] : 3306)));
define('DB_NAME', getenv('TANILOKA_DB_NAME') ? getenv('TANILOKA_DB_NAME') : (isset($tl_local['name']) ? $tl_local['name'] : 'taniloka'));
define('DB_USER', getenv('TANILOKA_DB_USER') !== false ? getenv('TANILOKA_DB_USER') : (isset($tl_local['user']) ? $tl_local['user'] : 'root'));
define('DB_PASS', getenv('TANILOKA_DB_PASS') !== false ? getenv('TANILOKA_DB_PASS') : (isset($tl_local['pass']) ? $tl_local['pass'] : ''));
define('DB_SQLITE_FILE', getenv('TANILOKA_SQLITE_FILE') ? getenv('TANILOKA_SQLITE_FILE') : TL_ROOT . '/storage/taniloka.sqlite');

$tl_tz = isset($tl_local['timezone']) && is_string($tl_local['timezone']) && in_array($tl_local['timezone'], timezone_identifiers_list(), true)
    ? $tl_local['timezone'] : 'Asia/Makassar';
define('APP_TIMEZONE', $tl_tz);             // WITA bawaan. Ganti ke Asia/Jakarta (WIB) atau Asia/Jayapura (WIT) bila perlu.

$tl_https = getenv('TANILOKA_HTTPS') ? getenv('TANILOKA_HTTPS') : (isset($tl_local['https']) ? $tl_local['https'] : 'auto');
define('TL_HTTPS_MODE', in_array($tl_https, array('auto', 'proxy', 'on'), true) ? $tl_https : 'auto');
define('TL_ALLOW_CASHIER_REG', !isset($tl_local['allow_cashier_registration']) || (bool)$tl_local['allow_cashier_registration']);
define('TL_DEBUG', getenv('TANILOKA_DEBUG') === '1' || !empty($tl_local['debug']));

unset($tl_local, $tl_local_file, $tl_loaded, $tl_env_driver, $tl_tz, $tl_https);

date_default_timezone_set(APP_TIMEZONE);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

/* Galat PHP tidak ditampilkan ke pengunjung (bocor path server) kecuali mode debug; semuanya dicatat di storage/logs. */
error_reporting(E_ALL);
ini_set('display_errors', TL_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', TL_ROOT . '/storage/logs/php_error.log');

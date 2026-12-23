<?php
/** Dimuat oleh setiap halaman: pengaturan, database, fungsi bantu, login, dan sesi. */
define('TL_ROOT', dirname(__DIR__));
require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/sales.php';
require __DIR__ . '/reports.php';
require __DIR__ . '/installer.php';
require __DIR__ . '/backup.php';

if (!is_dir(TL_ROOT . '/storage/logs')) {
    @mkdir(TL_ROOT . '/storage/logs', 0775, true);
}

set_exception_handler(function ($ex) {
    $dir = TL_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . '] ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine() . "\n", FILE_APPEND);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $msg = 'Terjadi kesalahan pada server. Periksa bahwa database MySQL berjalan dan install.php sudah dijalankan. Rincian galat ada di storage/logs/error.log.';
    if (TL_DEBUG) {
        $msg .= ' [' . $ex->getMessage() . ']';
    }
    if (function_exists('tl_error_page') && is_file(TL_ROOT . '/partials/head.php')) {
        tl_error_page(500, 'Terjadi kesalahan', $msg);
    }
    echo e($msg);
    exit;
});

auth_boot();

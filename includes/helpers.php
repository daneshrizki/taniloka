<?php
/** Fungsi bantu umum: escape, format, flash, CSRF, paginasi. */

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Bilangan dari database: int bila muat, float bila lebih dari batas int (PHP 32-bit/x86 hanya sampai 2.147.483.647). */
function tl_num($v)
{
    $f = (float)$v;
    return (abs($f) < 2147483647) ? (int)$f : $f;
}

function rupiah($n)
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function angka($n)
{
    return number_format((float)$n, 0, ',', '.');
}

function tl_now($ts = null)
{
    return date('Y-m-d H:i:s', $ts === null ? time() : $ts);
}

/** '2026-12-08 14:12:00' => '08/12/2026' */
function fmt_tgl($dt)
{
    $t = strtotime($dt);
    return $t ? date('d/m/Y', $t) : '';
}

/** '2026-12-08 14:12:00' => '14.12' */
function fmt_jam($dt)
{
    $t = strtotime($dt);
    return $t ? date('H.i', $t) : '';
}

function fmt_tgl_jam($dt)
{
    $t = strtotime($dt);
    return $t ? date('d/m/Y H.i', $t) : '';
}

function nama_bulan($m)
{
    $b = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    return isset($b[(int)$m]) ? $b[(int)$m] : '';
}

function nama_hari($ts)
{
    $h = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    return $h[(int)date('w', $ts)];
}

/** 'Selasa, 8 Desember 2026' */
function tgl_panjang($ts)
{
    return nama_hari($ts) . ', ' . (int)date('j', $ts) . ' ' . nama_bulan(date('n', $ts)) . ' ' . date('Y', $ts);
}

/** Tanggal yang valid dalam format YYYY-MM-DD, atau null. */
function valid_date($s)
{
    if (!is_string($s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
        return null;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : null;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/* ---------- pesan sementara (flash) ---------- */
function flash_set($type, $msg)
{
    $_SESSION['flash'][] = array('type' => $type, 'msg' => $msg);
}

function flash_get()
{
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($given)
{
    return is_string($given) && $given !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $given);
}

/** Wajib dipanggil di awal setiap penanganan POST. */
function require_post_csrf()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Metode tidak diizinkan.');
    }
    $given = isset($_POST['_csrf']) ? $_POST['_csrf'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
    if (!csrf_valid($given)) {
        http_response_code(403);
        tl_error_page(403, 'Sesi formulir kedaluwarsa', 'Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.');
    }
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- input ---------- */
function post_str($key, $max = 255)
{
    $v = isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v);
    if (function_exists('mb_substr')) {
        return mb_substr($v, 0, $max, 'UTF-8');
    }
    return substr($v, 0, $max);
}

function get_str($key, $max = 100)
{
    $v = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v);
    if (function_exists('mb_substr')) {
        return mb_substr($v, 0, $max, 'UTF-8');
    }
    return substr($v, 0, $max);
}

function get_int($key, $default = 0)
{
    return isset($_GET[$key]) && is_string($_GET[$key]) && preg_match('/^\d{1,9}$/', $_GET[$key]) ? (int)$_GET[$key] : $default;
}

function post_int($key, $default = 0)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) && preg_match('/^\d{1,9}$/', $_POST[$key]) ? (int)$_POST[$key] : $default;
}

/** Bilangan bulat rupiah/jumlah dari teks. Titik dan spasi pemisah ribuan diabaikan. Mengembalikan null bila tidak valid. */
function parse_int_text($s, $min = 0, $max = 2000000000)
{
    if (!is_string($s)) {
        return null;
    }
    $s = trim(str_replace(array('.', ' '), '', $s));
    if (!preg_match('/^\d{1,12}$/', $s)) {
        return null;
    }
    $n = (int)$s;
    return ($n < $min || $n > $max) ? null : $n;
}

function str_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/* ---------- paginasi ---------- */
function paginate($total, $per = PAGE_SIZE)
{
    $pages = max(1, (int)ceil($total / $per));
    $page = max(1, min($pages, get_int('hal', 1)));
    return array('page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total);
}

/** Gabungkan query string saat ini dengan nilai baru. */
function qs(array $override = array())
{
    $q = $_GET;
    foreach ($override as $k => $v) {
        if ($v === null) {
            unset($q[$k]);
        } else {
            $q[$k] = $v;
        }
    }
    return http_build_query($q);
}

function pager_html(array $p)
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $h = '<nav class="tl-pager" aria-label="Halaman">';
    if ($p['page'] > 1) {
        $h .= '<a href="?' . e(qs(array('hal' => $p['page'] - 1))) . '">&laquo; Sebelumnya</a>';
    } else {
        $h .= '<span class="off">&laquo; Sebelumnya</span>';
    }
    $from = max(1, $p['page'] - 2);
    $to = min($p['pages'], $p['page'] + 2);
    for ($i = $from; $i <= $to; $i++) {
        if ($i === $p['page']) {
            $h .= '<span class="cur">' . $i . '</span>';
        } else {
            $h .= '<a href="?' . e(qs(array('hal' => $i))) . '">' . $i . '</a>';
        }
    }
    if ($p['page'] < $p['pages']) {
        $h .= '<a href="?' . e(qs(array('hal' => $p['page'] + 1))) . '">Berikutnya &raquo;</a>';
    } else {
        $h .= '<span class="off">Berikutnya &raquo;</span>';
    }
    return $h . '</nav>';
}

function showing_text(array $p, $noun)
{
    if ($p['total'] === 0) {
        return 'Tidak ada ' . $noun . '.';
    }
    $from = $p['offset'] + 1;
    $to = min($p['total'], $p['offset'] + $p['per']);
    return 'Menampilkan ' . $from . '-' . $to . ' dari ' . $p['total'] . ' ' . $noun . '.';
}

/* ---------- status stok ---------- */
function stock_status($stock, $low)
{
    if ((int)$stock <= 0) {
        return 'habis';
    }
    return ((int)$stock <= (int)$low) ? 'menipis' : 'aman';
}

function stock_badge($stock, $low)
{
    $s = stock_status($stock, $low);
    $label = array('aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis');
    return '<span class="tl-badge b-' . $s . '">' . $label[$s] . '</span>';
}

/* ---------- keamanan header & galat ---------- */
/** True bila permintaan ini lewat HTTPS (langsung, lewat proxy tepercaya bila diaktifkan, atau dipaksa 'on'). */
function tl_is_https()
{
    if (TL_HTTPS_MODE === 'on') {
        return true;
    }
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (TL_HTTPS_MODE === 'proxy' && isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO']);
        return strtolower(trim($parts[0])) === 'https';
    }
    return false;
}

function send_security_headers()
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (tl_is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'");
}

function tl_error_page($code, $title, $message)
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    $page_title = $title;
    $u = function_exists('current_user') ? current_user() : null;
    $home = $u ? 'dashboard.php' : 'index.php';
    require TL_ROOT . '/partials/head.php';
    echo '<body class="tl-public"><main class="tl-errbox"><div class="tl-card"><div class="tl-errcode">' . (int)$code . '</div><h1>' . e($title) . '</h1><p>' . e($message) . '</p><a class="btn btn-tl" href="' . e($home) . '">Kembali</a></div></main></body></html>';
    exit;
}

function abort_403()
{
    tl_error_page(403, 'Akses ditolak', 'Halaman atau aksi ini tidak tersedia untuk peran Anda.');
}

function abort_404()
{
    tl_error_page(404, 'Tidak ditemukan', 'Data yang Anda cari tidak ada.');
}

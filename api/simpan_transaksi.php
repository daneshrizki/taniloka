<?php
/** Menyimpan transaksi dari halaman kasir. Menerima dan mengembalikan JSON. Khusus peran kasir. */
require __DIR__ . '/../includes/bootstrap.php';

function api_out($status, array $data)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        api_out(405, array('ok' => false, 'error' => 'Metode tidak diizinkan.'));
    }
    $u = current_user();
    if (!$u) {
        api_out(401, array('ok' => false, 'error' => 'Sesi berakhir. Silakan masuk lagi.'));
    }
    if ($u['role'] !== 'cashier') {
        api_out(403, array('ok' => false, 'error' => 'Hanya kasir yang boleh mencatat transaksi.'));
    }
    $hdr = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if (!csrf_valid($hdr)) {
        api_out(403, array('ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman kasir.'));
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 20000) {
        api_out(400, array('ok' => false, 'error' => 'Data terlalu besar atau kosong.'));
    }
    $body = json_decode($raw, true);
    if (!is_array($body) || !isset($body['items']) || !is_array($body['items']) || !isset($body['paid']) || !isset($body['token'])) {
        api_out(400, array('ok' => false, 'error' => 'Data transaksi tidak lengkap.'));
    }
    $co = isset($_SESSION['checkout']) ? $_SESSION['checkout'] : null;
    if (!is_array($co) || !is_string($body['token']) || !hash_equals($co['token'], $body['token'])) {
        api_out(409, array('ok' => false, 'error' => 'Sesi kasir sudah berganti. Muat ulang halaman Transaksi Kasir.'));
    }
    // Sudah pernah disimpan dengan token ini (klik ganda atau kirim ulang): kembalikan transaksi yang sama.
    if (!empty($co['sale_id'])) {
        api_out(200, array('ok' => true, 'duplicate' => true, 'redirect' => 'struk.php?id=' . (int)$co['sale_id']));
    }
    $lines = array();
    foreach ($body['items'] as $it) {
        $lines[] = is_array($it) ? array('id' => isset($it['id']) ? $it['id'] : null, 'qty' => isset($it['qty']) ? $it['qty'] : null) : array('id' => null, 'qty' => null);
    }
    $r = tl_create_sale($lines, $body['paid'], (int)$u['id']);
    $_SESSION['checkout']['sale_id'] = (int)$r['id'];
    flash_set('success', 'Transaksi berhasil disimpan. Stok produk sudah diperbarui.');
    api_out(200, array('ok' => true, 'duplicate' => false, 'redirect' => 'struk.php?id=' . (int)$r['id'], 'number' => $r['number']));
} catch (TlUserError $ex) {
    api_out(422, array('ok' => false, 'error' => $ex->getMessage()));
} catch (Throwable $ex) {
    $dir = TL_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . '] API ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine() . "\n", FILE_APPEND);
    api_out(500, array('ok' => false, 'error' => 'Terjadi kesalahan pada server. Transaksi tidak tersimpan.'));
}

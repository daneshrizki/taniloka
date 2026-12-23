<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = get_int('id');
$sale = $id > 0 ? db_one('SELECT s.*, us.name AS cashier FROM sales s JOIN users us ON us.id = s.cashier_id WHERE s.id = ?', array($id)) : null;
if (!$sale) {
    abort_404();
}
if ($u['role'] === 'cashier' && (int)$sale['cashier_id'] !== (int)$u['id']) {
    abort_403();
}
$items = db_all('SELECT product_name_snapshot AS name, unit_price, quantity, subtotal FROM sale_items WHERE sale_id = ? ORDER BY id', array($id));
$count = 0;
foreach ($items as $it) {
    $count += (int)$it['quantity'];
}
$store = store_info();

// Ukuran kertas cetak. Pilihan disimpan di cookie peramban (bukan di database).
$papers = array(
    'auto' => array('label' => 'Otomatis (ikuti kertas di dialog cetak)', 'w' => 80, 'm' => 4, 'roll' => false, 'auto' => true),
    '58' => array('label' => 'Struk 58 mm', 'w' => 58, 'm' => 3, 'roll' => true),
    '80' => array('label' => 'Struk 80 mm', 'w' => 80, 'm' => 4, 'roll' => true),
    'a5' => array('label' => 'A5 (148 x 210 mm)', 'w' => 148, 'h' => 210, 'm' => 10, 'roll' => false),
    'a4' => array('label' => 'A4 (210 x 297 mm)', 'w' => 210, 'h' => 297, 'm' => 12, 'roll' => false),
);
$kertas = get_str('kertas', 4);
if (!isset($papers[$kertas])) {
    $kertas = isset($_COOKIE['tl_kertas']) && is_string($_COOKIE['tl_kertas']) && isset($papers[$_COOKIE['tl_kertas']]) ? $_COOKIE['tl_kertas'] : 'auto';
} elseif (!isset($_COOKIE['tl_kertas']) || $_COOKIE['tl_kertas'] !== $kertas) {
    setcookie('tl_kertas', $kertas, array('expires' => time() + 31536000, 'path' => '/', 'secure' => tl_is_https(), 'httponly' => true, 'samesite' => 'Lax'));
}
$pp = $papers[$kertas];
if (!empty($pp['auto'])) {
    // Tanpa ukuran halaman: Chrome memakai kertas yang dipilih di dialog cetak. Margin 0 menghilangkan tanggal dan alamat halaman di kepala/kaki cetak.
    $page_rule = '@page { margin: 0; }';
} else {
    $page_h = $pp['roll'] ? 200 : $pp['h'];
    $page_rule = '@page { size: ' . $pp['w'] . 'mm ' . $page_h . 'mm; margin: 0; }';
}
$head_extra = '<style id="tl-page-size">' . $page_rule . '</style>' . "\n";
$page_title = 'Struk ' . $sale['transaction_number'];
$active = $u['role'] === 'owner' ? 'riwayat' : 'kasir';
require __DIR__ . '/partials/header.php';
?>
<h1 class="no-print">Struk Transaksi</h1>
<p class="tl-sub no-print"><?= $u['role'] === 'cashier' ? 'Transaksi sudah tersimpan. Cetak struk atau mulai transaksi berikutnya.' : 'Salinan struk untuk dicetak ulang.' ?></p>
<form method="get" action="struk.php" class="tl-paper no-print">
    <input type="hidden" name="id" value="<?= (int)$sale['id'] ?>">
    <label for="kertas">Ukuran kertas</label>
    <select name="kertas" id="kertas" class="form-select" data-autosubmit>
        <?php foreach ($papers as $k => $pv): ?>
            <option value="<?= e($k) ?>"<?= (string)$k === $kertas ? ' selected' : '' ?>><?= e($pv['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-tl-outline" data-js-hide>Terapkan</button>
    <div class="tl-sub w-100 mb-0">Otomatis: struk menyesuaikan ukuran kertas yang dipilih di dialog cetak. Pilihan lain mengunci ukuran halaman (cocok untuk Simpan sebagai PDF atau printer yang mendukung ukuran itu).</div>
</form>
<div class="tl-struk-wrap paper-<?= e($kertas) ?>">
    <div class="tl-struk" data-paper="<?= e($kertas) ?>" data-w="<?= (int)$pp['w'] ?>" data-m="<?= (int)$pp['m'] ?>"<?= $pp['roll'] ? ' data-roll="1"' : '' ?>>
        <h2><?= e($store['store_name']) ?></h2>
        <?php if ($store['address'] !== ''): ?><div class="c"><?= e($store['address']) ?></div><?php endif; ?>
        <?php if ($store['phone'] !== ''): ?><div class="c"><?= e($store['phone']) ?></div><?php endif; ?>
        <hr>
        <?php if ($sale['status'] === 'cancelled'): ?><div class="cancelled">TRANSAKSI DIBATALKAN</div><?php endif; ?>
        <div class="row2"><span>No. Transaksi</span><span><?= e($sale['transaction_number']) ?></span></div>
        <div class="row2"><span>Tanggal</span><span><?= e(fmt_tgl_jam($sale['transaction_date'])) ?></span></div>
        <div class="row2"><span>Kasir</span><span><?= e($sale['cashier']) ?></span></div>
        <hr>
        <?php foreach ($items as $it): ?>
            <div class="it">
                <div class="nm"><?= e($it['name']) ?></div>
                <div class="row2"><span><?= angka($it['quantity']) ?> &times; <?= e(rupiah($it['unit_price'])) ?></span><span><?= e(rupiah($it['subtotal'])) ?></span></div>
            </div>
        <?php endforeach; ?>
        <hr>
        <div class="row2"><span>Jumlah barang</span><span><?= angka($count) ?></span></div>
        <div class="row2 tot"><span>Total</span><span><?= e(rupiah($sale['total'])) ?></span></div>
        <div class="row2"><span>Dibayar</span><span><?= e(rupiah($sale['amount_paid'])) ?></span></div>
        <div class="row2"><span>Kembalian</span><span><?= e(rupiah($sale['change_amount'])) ?></span></div>
        <hr>
        <div class="c"><?= e($store['receipt_footer']) ?></div>
    </div>
    <div class="d-flex gap-2 mt-3 no-print flex-wrap">
        <button type="button" class="btn btn-tl" data-print>Cetak Struk</button>
        <?php if ($u['role'] === 'cashier'): ?>
            <a class="btn btn-tl-outline" href="kasir.php">Transaksi Baru</a>
        <?php else: ?>
            <a class="btn btn-tl-outline" href="transaksi_detail.php?id=<?= (int)$sale['id'] ?>">&laquo; Detail Transaksi</a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

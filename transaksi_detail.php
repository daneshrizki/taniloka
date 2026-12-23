<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('owner');
$id = is_post() ? post_int('id') : get_int('id');
$sale = $id > 0 ? db_one('SELECT s.*, us.name AS cashier FROM sales s JOIN users us ON us.id = s.cashier_id WHERE s.id = ?', array($id)) : null;
if (!$sale) {
    abort_404();
}
if (is_post()) {
    require_post_csrf();
    try {
        $no = tl_cancel_sale($id, (int)$u['id']);
        flash_set('success', 'Transaksi ' . $no . ' dibatalkan. Stok barang sudah dikembalikan.');
    } catch (TlUserError $ex) {
        flash_set('danger', $ex->getMessage());
    }
    redirect('transaksi_detail.php?id=' . $id);
}
$items = db_all('SELECT product_name_snapshot AS name, unit_price, quantity, subtotal FROM sale_items WHERE sale_id = ? ORDER BY id', array($id));
$count = 0;
foreach ($items as $it) {
    $count += (int)$it['quantity'];
}
$cancel = null;
if ($sale['status'] === 'cancelled') {
    $cancel = db_one("SELECT m.created_at, us.name AS who FROM stock_movements m JOIN users us ON us.id = m.user_id WHERE m.sale_id = ? AND m.type = 'cancel' ORDER BY m.created_at ASC, m.id ASC LIMIT 1", array($id));
}
$page_title = 'Detail Transaksi';
$active = 'riwayat';
require __DIR__ . '/partials/header.php';
?>
<div class="tl-pagebar">
    <div>
        <h1>Detail Transaksi</h1>
        <p class="tl-sub mb-0"><a href="riwayat.php">&laquo; Kembali ke Riwayat Transaksi</a></p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-start">
        <?php if ($sale['status'] === 'cancelled'): ?><span class="tl-badge b-habis" style="font-size:.9rem;padding:.35rem .9rem">Dibatalkan</span><?php endif; ?>
        <?php if ($sale['status'] === 'completed'): ?>
            <form method="post" action="transaksi_detail.php?id=<?= (int)$sale['id'] ?>" data-confirm="Batalkan transaksi <?= e($sale['transaction_number']) ?>? Stok barang akan dikembalikan dan transaksi tidak dihitung di laporan.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$sale['id'] ?>">
                <button class="btn btn-tl-danger" type="submit">Batalkan Transaksi</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php if ($sale['status'] === 'cancelled'): ?>
    <div class="tl-banner cancel">
        Transaksi ini sudah dibatalkan<?= $cancel ? ' oleh <b>' . e($cancel['who']) . '</b> pada ' . e(fmt_tgl_jam($cancel['created_at'])) : '' ?>. Stok barang sudah dikembalikan dan transaksi tidak dihitung pada dashboard dan laporan penjualan.
    </div>
<?php endif; ?>
<div class="tl-two wide">
    <div class="tl-card tl-card-flush">
        <div class="p-3 pb-2"><h2 class="mb-0">Rincian Barang</h2></div>
        <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>Produk</th><th class="r">Harga</th><th class="r">Jumlah</th><th class="r">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['name']) ?></td>
                    <td class="r"><?= e(rupiah($it['unit_price'])) ?></td>
                    <td class="r"><?= angka($it['quantity']) ?></td>
                    <td class="r"><?= e(rupiah($it['subtotal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr><td colspan="2" class="r tl-muted">Jumlah barang</td><td class="r"><?= angka($count) ?></td><td></td></tr>
            <tr><td colspan="3" class="r"><b>Total</b></td><td class="r"><b><?= e(rupiah($sale['total'])) ?></b></td></tr>
            </tbody>
        </table>
        </div>
    </div>
    <div class="tl-card">
        <h2>Informasi Transaksi</h2>
        <dl class="tl-kv">
            <dt>No. Transaksi</dt><dd><?= e($sale['transaction_number']) ?></dd>
            <dt>Tanggal</dt><dd><?= e(fmt_tgl_jam($sale['transaction_date'])) ?></dd>
            <dt>Kasir</dt><dd><?= e($sale['cashier']) ?></dd>
            <dt>Status</dt><dd><span class="tl-badge <?= $sale['status'] === 'cancelled' ? 'b-batal' : 'b-selesai' ?>"><?= $sale['status'] === 'cancelled' ? 'Dibatalkan' : 'Selesai' ?></span></dd>
            <dt>Dibayar</dt><dd><?= e(rupiah($sale['amount_paid'])) ?></dd>
            <dt>Kembalian</dt><dd><?= e(rupiah($sale['change_amount'])) ?></dd>
        </dl>
        <a class="btn btn-tl-outline w-100 mt-3" href="struk.php?id=<?= (int)$sale['id'] ?>">Lihat Struk</a>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

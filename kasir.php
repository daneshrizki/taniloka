<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('cashier');
// Token sekali pakai untuk satu sesi transaksi. Klik ganda "Simpan" tetap menghasilkan satu transaksi.
$_SESSION['checkout'] = array('token' => bin2hex(random_bytes(16)), 'sale_id' => null);
$products = db_all('SELECT id, sku, name, price, stock, unit, low_stock_threshold FROM products WHERE is_active = 1 ORDER BY name ASC, id ASC');
$page_title = 'Transaksi Kasir';
$active = 'kasir';
$extra_js = array('kasir');
require __DIR__ . '/partials/header.php';
?>
<h1>Transaksi Kasir</h1>
<p class="tl-sub">Pilih produk, lalu lihat total belanja di keranjang.</p>

<div class="tl-kasir" id="kasir" data-csrf="<?= e(csrf_token()) ?>" data-token="<?= e($_SESSION['checkout']['token']) ?>" data-endpoint="api/simpan_transaksi.php">
    <section>
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <h2 class="mb-0">Pilih Produk</h2>
            <input class="form-control" type="search" id="cari" placeholder="Cari produk..." aria-label="Cari produk" autocomplete="off" style="max-width: 280px">
        </div>
        <div class="tl-prodgrid" id="prodgrid">
            <?php foreach ($products as $p):
                $st = stock_status($p['stock'], $p['low_stock_threshold']); ?>
                <div class="tl-prod <?= $st === 'habis' ? 'out' : '' ?>" data-id="<?= (int)$p['id'] ?>" data-name="<?= e($p['name']) ?>" data-price="<?= (int)$p['price'] ?>" data-stock="<?= (int)$p['stock'] ?>" data-unit="<?= e($p['unit']) ?>" data-search="<?= e(strtolower($p['name'] . ' ' . $p['sku'])) ?>">
                    <div class="nm"><?= e($p['name']) ?></div>
                    <div class="pr"><?= e(rupiah($p['price'])) ?></div>
                    <div class="st <?= $st === 'menipis' ? 'low' : '' ?>">Stok <?= angka($p['stock']) ?> <?= e($p['unit']) ?><?= $st === 'menipis' ? ' (menipis)' : '' ?></div>
                    <div class="inc" data-incart></div>
                    <button type="button" class="btn btn-tl-add btn-sm" data-add <?= $st === 'habis' ? 'disabled' : '' ?>><?= $st === 'habis' ? 'Stok habis' : 'Tambah' ?></button>
                </div>
            <?php endforeach; ?>
            <?php if (!$products): ?><div class="tl-empty" style="grid-column: 1 / -1">Belum ada produk aktif. Minta pemilik menambahkan produk.</div><?php endif; ?>
        </div>
        <div class="tl-empty" id="noresult" hidden>Produk tidak ditemukan.</div>
    </section>

    <aside class="tl-cart">
        <div class="tl-card" id="cart-card">
            <h2>Keranjang</h2>
            <div id="cart-lines"></div>
            <div class="tl-cart-total"><span>Total Belanja</span><span id="cart-total">Rp 0</span></div>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-tl" id="btn-pay" disabled>Pembayaran</button>
                <button type="button" class="btn btn-tl-outline" id="btn-clear" disabled>Kosongkan Keranjang</button>
            </div>
        </div>
        <div class="tl-card tl-paycard" id="pay-card" hidden>
            <h2>Pembayaran</h2>
            <div class="tl-pay-summary" id="pay-summary"></div>
            <label class="form-label" for="paid">Uang yang dibayarkan (Rp)</label>
            <input class="form-control" id="paid" inputmode="numeric" autocomplete="off">
            <div class="tl-pay-quick" id="quick">
                <button type="button" class="btn btn-sm btn-tl-outline" data-quick="pas">Uang pas</button>
                <button type="button" class="btn btn-sm btn-tl-outline" data-quick="50000">50.000</button>
                <button type="button" class="btn btn-sm btn-tl-outline" data-quick="100000">100.000</button>
                <button type="button" class="btn btn-sm btn-tl-outline" data-quick="200000">200.000</button>
            </div>
            <div class="tl-change"><span>Kembalian</span><span id="change">Rp 0</span></div>
            <div class="tl-pay-err" id="pay-err" role="alert"></div>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-tl" id="btn-save" disabled>Simpan Transaksi</button>
                <button type="button" class="btn btn-tl-outline" id="btn-back">Kembali ke Keranjang</button>
            </div>
        </div>
    </aside>
</div>
<div class="tl-mobilebar" id="mbar" hidden>
    <div><b id="mbar-count">0 barang</b><br><span id="mbar-total">Rp 0</span></div>
    <button type="button" class="btn btn-tl" id="mbar-go">Lihat Keranjang</button>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

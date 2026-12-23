<?php
require __DIR__ . '/includes/bootstrap.php';
$ready = tl_db_ready();
$u = $ready ? current_user() : null;
$page_title = 'Beranda';
require __DIR__ . '/partials/public_header.php';
?>
<div class="tl-hero tl-center">
    <div class="tl-brandline">TaniLoka</div>
    <div class="tl-eyebrow">PENJUALAN TOKO PERTANIAN</div>
    <h1>Catat penjualan toko pertanian dengan rapi.</h1>
    <p class="lead">TaniLoka membantu pemilik dan kasir toko pertanian mencatat transaksi, mengelola produk, dan memantau stok dalam satu website.</p>
    <?php if (!$ready): ?>
        <div class="alert alert-warning tl-alert mt-3" role="alert">Database belum disiapkan. Buka <a href="install.php">install.php</a> sekali untuk membuat database dan tabel.</div>
    <?php endif; ?>
    <div class="tl-feature-grid">
        <div class="tl-feature">
            <h3>Transaksi Kasir</h3>
            <p>Pilih produk, total belanja dan kembalian dihitung otomatis, lalu cetak struk.</p>
        </div>
        <div class="tl-feature">
            <h3>Data Produk dan Stok</h3>
            <p>Kelola kategori, harga, dan stok. Stok berkurang setiap ada penjualan, dan produk yang menipis ditandai.</p>
        </div>
        <div class="tl-feature">
            <h3>Ringkasan Toko</h3>
            <p>Lihat transaksi hari ini, stok menipis, dan aktivitas terbaru dalam satu halaman dashboard.</p>
        </div>
    </div>
    <div>
        <?php if ($u): ?>
            <a class="btn btn-tl btn-lg" href="dashboard.php">Buka Dashboard</a>
        <?php else: ?>
            <a class="btn btn-tl btn-lg" href="login.php">Masuk ke TaniLoka</a>
        <?php endif; ?>
    </div>
</div>
<div class="tl-footer-public">TaniLoka &middot; Proyek Pengembangan TI &middot; ITB STIKOM Bali</div>
<?php require __DIR__ . '/partials/public_footer.php'; ?>

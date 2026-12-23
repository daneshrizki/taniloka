<?php /* Pilihan peran di halaman Masuk dan Daftar. Variabel: $tab = owner | cashier | daftar */ ?>
<div class="tl-authhead">
    <div class="n">TaniLoka</div>
    <div class="s">Penjualan toko pertanian</div>
</div>
<div class="tl-card">
    <h2>Silakan pilih</h2>
    <div class="tl-optrow">
        <a href="login.php?peran=owner" class="<?= $tab === 'owner' ? 'on' : '' ?>"><b>Pemilik</b><span>Melihat produk, riwayat, dan laporan</span></a>
        <a href="login.php?peran=cashier" class="<?= $tab === 'cashier' ? 'on' : '' ?>"><b>Kasir</b><span>Mencatat transaksi</span></a>
        <a href="daftar.php" class="<?= $tab === 'daftar' ? 'on' : '' ?>"><b>Daftar Pengguna</b><span>Buat akun baru</span></a>
    </div>

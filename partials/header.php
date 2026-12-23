<?php
/* Kerangka halaman setelah login. Variabel yang dipakai: $page_title, $active, $u (pengguna). */
require __DIR__ . '/head.php';
$u = isset($u) ? $u : current_user();
$is_owner = $u['role'] === 'owner';
$menu = $is_owner
    ? array(
        'dashboard' => array('dashboard.php', 'Dashboard'),
        'produk' => array('produk.php', 'Data Produk'),
        'kategori' => array('kategori.php', 'Kategori'),
        'stok' => array('stok.php', 'Stok'),
        'riwayat' => array('riwayat.php', 'Riwayat Transaksi'),
        'laporan' => array('laporan.php', 'Laporan Penjualan'),
        'pengguna' => array('pengguna.php', 'Pengguna'),
        'pengaturan' => array('pengaturan.php', 'Pengaturan'),
    )
    : array(
        'dashboard' => array('dashboard.php', 'Dashboard'),
        'kasir' => array('kasir.php', 'Transaksi Kasir'),
    );
$active = isset($active) ? $active : '';
?>
<body class="tl-app">
<div class="tl-topbar">
    <button type="button" class="tl-burger" data-sidebar-toggle aria-label="Buka menu">&#9776;</button>
    <span class="tl-topbar-brand">TaniLoka</span>
</div>
<div class="tl-backdrop" data-sidebar-toggle></div>
<aside class="tl-sidebar" id="tl-sidebar">
    <div class="tl-brand">
        <div class="tl-brand-name">TaniLoka</div>
        <div class="tl-brand-sub">Penjualan toko pertanian</div>
    </div>
    <nav class="tl-nav" aria-label="Menu utama">
        <?php foreach ($menu as $key => $m): ?>
            <a href="<?= e($m[0]) ?>" class="<?= $key === $active ? 'on' : '' ?>"><?= e($m[1]) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="tl-side-foot">
        <div>
            <div class="tl-role"><?= $is_owner ? 'Pemilik' : 'Kasir' ?></div>
            <div class="tl-who"><a href="akun.php" title="Akun saya: ganti kata sandi"><?= e($u['name']) ?></a></div>
        </div>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm tl-logout">Keluar</button>
        </form>
    </div>
</aside>
<main class="tl-main">
<?php foreach (flash_get() as $tl_flash): ?>
    <div class="alert alert-<?= e($tl_flash['type']) ?> alert-dismissible tl-alert" role="alert"><?= e($tl_flash['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endforeach; ?>

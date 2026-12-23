<?php
/* Kerangka halaman publik (Beranda, Masuk, Daftar). */
require __DIR__ . '/head.php';
?>
<body class="tl-public">
<?php foreach (flash_get() as $tl_flash): ?>
    <div class="alert alert-<?= e($tl_flash['type']) ?> alert-dismissible tl-alert tl-alert-public" role="alert"><?= e($tl_flash['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endforeach; ?>

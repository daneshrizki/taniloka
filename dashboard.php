<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$is_owner = $u['role'] === 'owner';
$store = store_info();
list($from, $to) = rpt_range_day(date('Y-m-d'));
$total_products = (int)db_val('SELECT COUNT(*) FROM products WHERE is_active = 1');
$trx_today = rpt_summary($from, $to);
$cancel_today = (int)db_val("SELECT COUNT(DISTINCT sale_id) FROM stock_movements WHERE type = 'cancel' AND created_at >= ? AND created_at < ?", array($from, $to));
$low = db_all('SELECT p.id, p.sku, p.name, p.stock, p.unit, p.low_stock_threshold, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND p.stock <= p.low_stock_threshold ORDER BY p.stock ASC, p.name ASC LIMIT 10');
$low_count = (int)db_val('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= low_stock_threshold');
$activity = tl_recent_activity(5);
$page_title = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/partials/header.php';
?>
<h1>Selamat datang, <?= e($u['name']) ?></h1>
<p class="tl-sub">Toko: <?= e($store['store_name']) ?>. Berikut ringkasan hari ini, <?= e(tgl_panjang(time())) ?>.</p>

<div class="tl-stats">
    <div class="tl-stat">
        <div class="lbl">Total Produk</div>
        <div class="val"><?= angka($total_products) ?></div>
        <div class="hint">jenis produk aktif di toko</div>
    </div>
    <div class="tl-stat">
        <div class="lbl">Transaksi Hari Ini</div>
        <div class="val"><?= angka($trx_today['count']) ?></div>
        <div class="hint">transaksi selesai pada hari ini</div>
    </div>
    <div class="tl-stat warn">
        <div class="lbl">Stok Menipis</div>
        <div class="val"><?= angka($low_count) ?> produk</div>
        <div class="hint">
            <?php if ($is_owner): ?>
                <a href="stok.php?status=menipis">Lihat di Stok</a>
            <?php else: ?>
                informasikan ke pemilik
            <?php endif; ?>
        </div>
    </div>
    <div class="tl-stat">
        <div class="lbl">Transaksi Dibatalkan</div>
        <div class="val"><?= angka($cancel_today) ?></div>
        <div class="hint">dibatalkan pada hari ini</div>
    </div>
</div>

<?php if ($is_owner): ?>
    <div class="tl-code-panel tl-codepanel">
        <div>
            <div class="fw-bold">Kode toko untuk kasir</div>
            <div class="small tl-muted">Berikan kode ini kepada karyawan. Mereka memakainya saat mendaftar sebagai Kasir.</div>
        </div>
        <div class="tl-codepill code"><?= e($u['store_code']) ?></div>
    </div>
<?php else: ?>
    <div class="mb-3"><a class="btn btn-tl" href="kasir.php">Buka Transaksi Kasir</a></div>
<?php endif; ?>

<div class="tl-card">
    <h2>Aktivitas Terbaru</h2>
    <?php if (!$activity): ?>
        <div class="tl-empty">Belum ada aktivitas.</div>
    <?php else: ?>
        <ul class="tl-activity">
            <?php foreach ($activity as $a): ?>
                <li>
                    <span class="when"><?php if (substr($a['at'], 0, 10) === date('Y-m-d')): ?><?= e(fmt_jam($a['at'])) ?><?php else: ?><?= e(date('d/m', strtotime($a['at']))) ?><small><?= e(fmt_jam($a['at'])) ?></small><?php endif; ?></span>
                    <span><?= e($a['text']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="tl-card tl-card-flush mt-3">
    <div class="p-3 pb-2"><h2 class="mb-0">Produk dengan stok menipis</h2></div>
    <div class="tl-table-wrap">
    <table class="tl-table">
        <thead><tr><th>Produk</th><th class="r">Stok</th><th class="r">Batas</th></tr></thead>
        <tbody>
        <?php if (!$low): ?>
            <tr><td colspan="3" class="tl-empty">Semua stok produk aman.</td></tr>
        <?php endif; ?>
        <?php foreach ($low as $p): ?>
            <tr>
                <td><?= e($p['name']) ?> <?= stock_badge($p['stock'], $p['low_stock_threshold']) ?><div class="sku"><?= e($p['sku']) ?></div></td>
                <td class="r"><?= angka($p['stock']) ?> <?= e($p['unit']) ?></td>
                <td class="r tl-muted"><?= angka($p['low_stock_threshold']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

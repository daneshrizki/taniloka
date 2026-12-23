<?php
/** Unduh rekap penjualan sebagai PDF (harian, mingguan, bulanan, atau tahunan). Hanya untuk pemilik. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/pdf.php';
require __DIR__ . '/includes/reports_pdf.php';
$u = require_role('owner');

$P = rpt_period_from_request();
$pdf = rpt_pdf_build($P, $u);

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Rekap-Penjualan-' . $P['stem'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: no-store');
echo $pdf;
exit;

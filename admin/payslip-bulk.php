<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$runId = (int)($_GET['run_id'] ?? 0);
if (!$runId) { die("Run ID required"); }

// Get all payslips
$stmt = $pdo->prepare("
    SELECT p.id FROM payslips p
    WHERE p.payroll_run_id = ?
    ORDER BY p.id
");
$stmt->execute([$runId]);
$payslipIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($payslipIds)) { die("No payslips found"); }

$count = count($payslipIds);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Bulk Payslips — Print</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/work-portal/assets/css/admin-pages/payslip-bulk.css">
</head>
<body>

<div class="toolbar">
    <button onclick="printAll()">
        <i>🖨️</i> Print All
    </button>
    <span class="count-badge">
        <?= $count ?> payslip<?= $count > 1 ? 's' : '' ?> to print
    </span>
    <a href="payroll-run-view.php?id=<?= $runId ?>" class="back-btn">
        ← Back
    </a>
</div>

<div class="payslips-wrap">
    <?php foreach ($payslipIds as $pid): ?>
        <iframe 
            src="payslip-view.php?id=<?= $pid ?>&hide_toolbar=1"
            class="payslip-frame"
            id="frame_<?= $pid ?>"
            onload="resizeFrame(this)"
            scrolling="no">
        </iframe>
    <?php endforeach; ?>
</div>

<script src="/work-portal/assets/js/admin-pages/payslip-bulk.js"></script>

</body>
</html>
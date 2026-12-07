<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('payroll.php'); }

$stmt = $pdo->prepare("
    SELECT p.*, u.full_name, u.employee_code, u.email, u.designation, u.avatar,
           u.joining_date, d.name AS dept_name,
           ss.bank_name, ss.account_number, ss.ifsc_code, ss.pan_number, ss.pf_number
    FROM payslips p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN salary_structures ss ON ss.user_id = u.id AND ss.is_active = 1
    WHERE p.id = ?
");
$stmt->execute([$id]);
$payslip = $stmt->fetch();
if (!$payslip) { redirect('payroll.php'); }

// Get items
$stmt = $pdo->prepare("
    SELECT * FROM payslip_items 
    WHERE payslip_id = ?
    ORDER BY type DESC, id
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$earnings = array_filter($items, fn($i) => $i['type'] === 'earning');
$deductions = array_filter($items, fn($i) => $i['type'] === 'deduction');

// Amount in words
function amountInWords($num) {
    $ones = ['', 'One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tens = ['', '', 'Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    
    $num = (int)$num;
    if ($num === 0) return 'Zero';
    
    $words = '';
    
    if ($num >= 10000000) {
        $words .= amountInWords(intval($num / 10000000)) . ' Crore ';
        $num %= 10000000;
    }
    if ($num >= 100000) {
        $words .= amountInWords(intval($num / 100000)) . ' Lakh ';
        $num %= 100000;
    }
    if ($num >= 1000) {
        $words .= amountInWords(intval($num / 1000)) . ' Thousand ';
        $num %= 1000;
    }
    if ($num >= 100) {
        $words .= $ones[intval($num / 100)] . ' Hundred ';
        $num %= 100;
    }
    if ($num >= 20) {
        $words .= $tens[intval($num / 10)] . ' ';
        $num %= 10;
    }
    if ($num > 0) {
        $words .= $ones[$num] . ' ';
    }
    
    return trim($words);
}

$monthName = date('F', mktime(0, 0, 0, $payslip['month'], 1, $payslip['year']));
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Payslip — <?= e($payslip['full_name']) ?> — <?= $monthName ?> <?= $payslip['year'] ?></title>
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/payslip-view.css">
</head>
<body>

<div class="toolbar">
    <button onclick="window.print()" class="btn-print">🖨️ Print Payslip</button>
    <a href="payroll.php" class="btn-back">← Back</a>
</div>

<div class="payslip">

    <!-- Header -->
    <div class="payslip-header">
        <div class="company-info">
            <h1>Work Portal</h1>
            <p>Technology Solutions Pvt. Ltd.</p>
            <p>Mumbai, India | www.workportal.local</p>
        </div>
        <div class="payslip-title">
            <h2>PAYSLIP</h2>
            <p><?= $monthName ?> <?= $payslip['year'] ?></p>
            <p style="margin-top: 4px; font-family: monospace;"><?= e($payslip['payslip_number']) ?></p>
        </div>
    </div>

    <!-- Employee Info -->
    <div class="payslip-info">
        <div class="info-group">
            <h3>Employee Details</h3>
            <div class="info-row"><span class="label">Name:</span><span class="value"><?= e($payslip['full_name']) ?></span></div>
            <div class="info-row"><span class="label">Employee ID:</span><span class="value"><?= e($payslip['employee_code'] ?? '—') ?></span></div>
            <div class="info-row"><span class="label">Designation:</span><span class="value"><?= e($payslip['designation'] ?? '—') ?></span></div>
            <div class="info-row"><span class="label">Department:</span><span class="value"><?= e($payslip['dept_name'] ?? '—') ?></span></div>
            <div class="info-row"><span class="label">Joining Date:</span><span class="value"><?= $payslip['joining_date'] ? date('d M Y', strtotime($payslip['joining_date'])) : '—' ?></span></div>
        </div>
        <div class="info-group">
            <h3>Payment Details</h3>
            <div class="info-row"><span class="label">Pay Period:</span><span class="value"><?= date('d M', strtotime($payslip['period_start'])) ?> - <?= date('d M Y', strtotime($payslip['period_end'])) ?></span></div>
            <div class="info-row"><span class="label">Payment Date:</span><span class="value"><?= $payslip['payment_date'] ? date('d M Y', strtotime($payslip['payment_date'])) : '—' ?></span></div>
            <div class="info-row"><span class="label">Working Days:</span><span class="value"><?= $payslip['working_days'] ?></span></div>
            <div class="info-row"><span class="label">Bank:</span><span class="value"><?= e($payslip['bank_name'] ?? '—') ?></span></div>
            <div class="info-row"><span class="label">Account:</span><span class="value"><?= e($payslip['account_number'] ? 'XXXX' . substr($payslip['account_number'], -4) : '—') ?></span></div>
        </div>
    </div>

    <!-- Salary Breakdown -->
    <div class="salary-table">
        <div class="salary-grid">

            <!-- Earnings -->
            <div class="section earnings">
                <h4>EARNINGS</h4>
                <?php foreach ($earnings as $item): ?>
                    <div class="line-item">
                        <span class="name"><?= e($item['component_name']) ?></span>
                        <span class="value">₹<?= number_format($item['amount'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="section-total">
                    <span>Total Earnings</span>
                    <span>₹<?= number_format($payslip['gross_earnings'], 2) ?></span>
                </div>
            </div>

            <!-- Deductions -->
            <div class="section deductions">
                <h4>DEDUCTIONS</h4>
                <?php if (empty($deductions)): ?>
                    <div class="line-item"><span class="name">No deductions</span><span class="value">₹0.00</span></div>
                <?php else: foreach ($deductions as $item): ?>
                    <div class="line-item">
                        <span class="name"><?= e($item['component_name']) ?></span>
                        <span class="value">₹<?= number_format($item['amount'], 2) ?></span>
                    </div>
                <?php endforeach; endif; ?>
                <div class="section-total">
                    <span>Total Deductions</span>
                    <span>₹<?= number_format($payslip['total_deductions'], 2) ?></span>
                </div>
            </div>

        </div>
    </div>

    <!-- Net Pay -->
    <div class="net-pay-banner">
        <div>
            <div class="label">NET PAY</div>
            <div class="value">₹<?= number_format($payslip['net_pay'], 2) ?></div>
            <div class="words"><?= amountInWords($payslip['net_pay']) ?> Rupees Only</div>
        </div>
        <div style="text-align: right;">
            <div class="label">STATUS</div>
            <div style="font-size: 18px; font-weight: 800; text-transform: uppercase; margin-top: 4px;">
                <?= e($payslip['status']) ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="payslip-footer">
        <div>
            This is a computer-generated payslip and does not require signature.
        </div>
        <div>
            Generated on <?= date('d M Y, h:i A') ?>
        </div>
    </div>

</div>

</body>
</html>
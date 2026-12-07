<?php
require_once __DIR__ . '/includes/header.php';

$year = (int)($_GET['year'] ?? date('Y'));

$stmt = $pdo->prepare("
    SELECT * FROM payslips
    WHERE user_id = ? AND year = ?
    ORDER BY month DESC
");
$stmt->execute([$empUserId, $year]);
$payslips = $stmt->fetchAll();

// Year total
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_payslips,
        COALESCE(SUM(net_pay), 0) AS total_net,
        COALESCE(SUM(gross_earnings), 0) AS total_gross,
        COALESCE(SUM(total_deductions), 0) AS total_deductions
    FROM payslips WHERE user_id = ? AND year = ?
");
$stmt->execute([$empUserId, $year]);
$yearStats = $stmt->fetch();

// Last payslip
$lastPayslip = !empty($payslips) ? $payslips[0] : null;

$monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
?>

<style>
.ps-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.ps-title { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); margin: 0 0 6px; letter-spacing: -0.5px; }
.ps-sub { font-size: 14px; color: var(--emp-text-muted); margin: 0; }

.ps-year-picker {
    padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700;
    background: var(--emp-card-bg); color: var(--emp-text-primary);
    border: 1.5px solid var(--emp-border); cursor: pointer;
    font-family: inherit;
}

.ps-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
.ps-stat {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; padding: 22px; position: relative; overflow: hidden;
    transition: all 0.3s;
}
.ps-stat::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--stat-color); }
.ps-stat:hover { transform: translateY(-4px); box-shadow: var(--emp-shadow-lg); }
.ps-stat-icon {
    width: 44px; height: 44px; border-radius: 11px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; margin-bottom: 12px;
    background: var(--stat-bg); color: var(--stat-color);
}
.ps-stat-label { font-size: 11.5px; color: var(--emp-text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 6px; }
.ps-stat-value { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); line-height: 1; letter-spacing: -1px; }

.ps-last-card {
    background: linear-gradient(135deg, #065f46 0%, #10b981 100%);
    border-radius: 20px; padding: 32px; color: #fff; margin-bottom: 24px;
    position: relative; overflow: hidden;
}
.ps-last-card::before {
    content: ''; position: absolute; top: -50%; right: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent 60%);
    border-radius: 50%;
}
.ps-last-inner { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
.ps-last-label { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.9; font-weight: 700; margin-bottom: 6px; }
.ps-last-amount { font-size: 42px; font-weight: 900; letter-spacing: -2px; line-height: 1; }
.ps-last-period { font-size: 14px; opacity: 0.9; margin-top: 6px; }
.ps-last-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 14px 26px; border-radius: 12px;
    background: #fff; color: #065f46;
    text-decoration: none; font-weight: 800; font-size: 14px;
    transition: all 0.2s;
}
.ps-last-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(0,0,0,0.2); color: #065f46; }

.ps-list {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; overflow: hidden;
}
.ps-list-header {
    padding: 18px 22px; border-bottom: 1px solid var(--emp-border);
    display: flex; justify-content: space-between; align-items: center;
}
.ps-list-header h3 { font-size: 15px; font-weight: 800; color: var(--emp-text-primary); margin: 0; display: flex; align-items: center; gap: 10px; }
.ps-list-header h3 i { color: var(--emp-accent); }

.ps-row {
    display: grid; grid-template-columns: 100px 1fr auto auto auto;
    gap: 20px; align-items: center;
    padding: 16px 22px; border-bottom: 1px solid var(--emp-border);
    transition: background 0.15s;
}
.ps-row:last-child { border-bottom: none; }
.ps-row:hover { background: var(--emp-bg-tertiary); }

.ps-month-badge {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    width: 60px; height: 60px; border-radius: 14px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff; flex-shrink: 0;
}
.ps-month-num { font-size: 22px; font-weight: 900; line-height: 1; }
.ps-month-year { font-size: 10px; opacity: 0.8; font-weight: 600; margin-top: 2px; }

.ps-row-info { min-width: 0; }
.ps-row-title { font-size: 13.5px; font-weight: 700; color: var(--emp-text-primary); margin-bottom: 3px; }
.ps-row-code { font-size: 11px; color: var(--emp-text-muted); font-family: monospace; }

.ps-row-amount { text-align: right; min-width: 100px; }
.ps-row-label { font-size: 10.5px; color: var(--emp-text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.3px; margin-bottom: 2px; }
.ps-row-value { font-size: 15px; font-weight: 800; color: var(--emp-text-primary); }
.ps-row-value.green { color: #059669; }
.ps-row-value.red { color: #dc2626; }

.ps-row-status {
    padding: 5px 12px; border-radius: 20px; font-size: 10.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.3px;
}
.ps-paid { background: #d1fae5; color: #059669; }
.ps-generated { background: #dbeafe; color: #1e40af; }
.ps-hold { background: #fef3c7; color: #d97706; }
[data-theme="dark"] .ps-paid { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .ps-generated { background: rgba(37,99,235,0.2); color: #93c5fd; }
[data-theme="dark"] .ps-hold { background: rgba(245,158,11,0.15); color: #fcd34d; }

.ps-view-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 16px; border-radius: 10px;
    background: var(--emp-bg-tertiary); color: var(--emp-text-secondary);
    text-decoration: none; font-weight: 700; font-size: 12.5px;
    transition: all 0.2s; white-space: nowrap;
}
.ps-view-btn:hover {
    background: var(--emp-accent); color: #fff;
}

.ps-empty { text-align: center; padding: 60px 20px; }
.ps-empty-icon { width: 88px; height: 88px; margin: 0 auto 20px; border-radius: 50%; background: rgba(37,99,235,0.08); color: var(--emp-accent); display: flex; align-items: center; justify-content: center; font-size: 40px; }
.ps-empty h3 { font-size: 18px; font-weight: 800; color: var(--emp-text-primary); margin-bottom: 6px; }
.ps-empty p { font-size: 13.5px; color: var(--emp-text-muted); margin: 0; }

@media (max-width: 991px) {
    .ps-row { grid-template-columns: 60px 1fr auto; gap: 12px; }
    .ps-row-amount, .ps-row-status { display: none; }
}
@media (max-width: 576px) {
    .ps-title { font-size: 20px; }
    .ps-last-amount { font-size: 32px; }
    .ps-month-badge { width: 50px; height: 50px; }
}
</style>

<div class="ps-header">
    <div>
        <h1 class="ps-title">My Payslips</h1>
        <p class="ps-sub">View and download your monthly salary slips</p>
    </div>
    <form method="GET">
        <select name="year" class="ps-year-picker" onchange="this.form.submit()">
            <?php for ($y = date('Y'); $y >= date('Y') - 4; $y--): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<!-- Last Payslip Highlight -->
<?php if ($lastPayslip): ?>
<div class="ps-last-card">
    <div class="ps-last-inner">
        <div>
            <div class="ps-last-label">Latest Payslip</div>
            <div class="ps-last-amount">₹<?= number_format($lastPayslip['net_pay'], 2) ?></div>
            <div class="ps-last-period">
                <?= $monthNames[(int)$lastPayslip['month']] ?> <?= $lastPayslip['year'] ?> • 
                <?= ucfirst($lastPayslip['status']) ?>
            </div>
        </div>
        <a href="../admin/payslip-view.php?id=<?= $lastPayslip['id'] ?>" target="_blank" class="ps-last-btn">
            <i class="bi bi-file-earmark-pdf-fill"></i> View Payslip
        </a>
    </div>
</div>
<?php endif; ?>

<!-- Year Stats -->
<div class="ps-stats">
    <div class="ps-stat" style="--stat-color: #2563EB; --stat-bg: #eff6ff;">
        <div class="ps-stat-icon"><i class="bi bi-file-earmark-text"></i></div>
        <div class="ps-stat-label">Payslips</div>
        <div class="ps-stat-value"><?= (int)$yearStats['total_payslips'] ?></div>
    </div>
    <div class="ps-stat" style="--stat-color: #059669; --stat-bg: #d1fae5;">
        <div class="ps-stat-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="ps-stat-label">Total Earned</div>
        <div class="ps-stat-value">₹<?= number_format($yearStats['total_net'] / 1000, 0) ?>K</div>
    </div>
    <div class="ps-stat" style="--stat-color: #8b5cf6; --stat-bg: #ede9fe;">
        <div class="ps-stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
        <div class="ps-stat-label">Gross</div>
        <div class="ps-stat-value">₹<?= number_format($yearStats['total_gross'] / 1000, 0) ?>K</div>
    </div>
    <div class="ps-stat" style="--stat-color: #dc2626; --stat-bg: #fee2e2;">
        <div class="ps-stat-icon"><i class="bi bi-dash-circle-fill"></i></div>
        <div class="ps-stat-label">Deductions</div>
        <div class="ps-stat-value">₹<?= number_format($yearStats['total_deductions'] / 1000, 0) ?>K</div>
    </div>
</div>

<!-- Payslips List -->
<div class="ps-list">
    <div class="ps-list-header">
        <h3><i class="bi bi-clock-history"></i> All Payslips (<?= count($payslips) ?>)</h3>
        <span style="font-size: 12.5px; color: var(--emp-text-muted); font-weight: 600;"><?= $year ?></span>
    </div>

    <?php if (empty($payslips)): ?>
        <div class="ps-empty">
            <div class="ps-empty-icon"><i class="bi bi-file-earmark-x"></i></div>
            <h3>No Payslips Yet</h3>
            <p>Your payslips for <?= $year ?> will appear here once processed</p>
        </div>
    <?php else: foreach ($payslips as $p): 
        $statusClass = match($p['status']) {
            'paid' => 'ps-paid',
            'on_hold' => 'ps-hold',
            default => 'ps-generated'
        };
    ?>
        <div class="ps-row">
            <div class="ps-month-badge">
                <div class="ps-month-num"><?= $monthNames[(int)$p['month']] ?></div>
                <div class="ps-month-year"><?= $p['year'] ?></div>
            </div>

            <div class="ps-row-info">
                <div class="ps-row-title"><?= date('F Y', mktime(0,0,0,$p['month'],1,$p['year'])) ?></div>
                <div class="ps-row-code"><?= htmlspecialchars($p['payslip_number']) ?></div>
            </div>

            <div class="ps-row-amount">
                <div class="ps-row-label">Gross</div>
                <div class="ps-row-value">₹<?= number_format($p['gross_earnings']) ?></div>
            </div>

            <div class="ps-row-amount">
                <div class="ps-row-label">Net Pay</div>
                <div class="ps-row-value green">₹<?= number_format($p['net_pay']) ?></div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="ps-row-status <?= $statusClass ?>"><?= ucfirst($p['status']) ?></span>
                <a href="../admin/payslip-view.php?id=<?= $p['id'] ?>" target="_blank" class="ps-view-btn">
                    <i class="bi bi-eye"></i> View
                </a>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/header.php';

$year = (int)($_GET['year'] ?? date('Y'));

$stmt = $pdo->prepare("
    SELECT lb.*, lt.name, lt.code, lt.color, lt.days_per_year, lt.is_paid
    FROM leave_balance lb
    JOIN leave_types lt ON lb.leave_type_id = lt.id
    WHERE lb.user_id = ? AND lb.year = ?
    ORDER BY lt.id
");
$stmt->execute([$empUserId, $year]);
$balances = $stmt->fetchAll();

// Total allocated, used, balance
$totalAllocated = array_sum(array_column($balances, 'allocated'));
$totalUsed = array_sum(array_column($balances, 'used'));
$totalPending = array_sum(array_column($balances, 'pending'));
$totalBalance = array_sum(array_column($balances, 'balance'));

// Usage this year
$stmt = $pdo->prepare("
    SELECT lr.*, lt.name AS leave_name, lt.code, lt.color
    FROM leave_requests lr
    JOIN leave_types lt ON lr.leave_type_id = lt.id
    WHERE lr.user_id = ? AND lr.status = 'approved' AND YEAR(lr.from_date) = ?
    ORDER BY lr.from_date DESC
");
$stmt->execute([$empUserId, $year]);
$usage = $stmt->fetchAll();
?>

<style>
.lb-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.lb-title { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); margin: 0 0 6px; letter-spacing: -0.5px; }
.lb-sub { font-size: 14px; color: var(--emp-text-muted); margin: 0; }

.lb-year-picker {
    padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700;
    background: var(--emp-card-bg); color: var(--emp-text-primary);
    border: 1.5px solid var(--emp-border); cursor: pointer;
    font-family: inherit;
}

.lb-overview {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 50%, #8b5cf6 100%);
    border-radius: 20px; padding: 32px; color: #fff; margin-bottom: 24px;
    position: relative; overflow: hidden;
}
.lb-overview::before {
    content: ''; position: absolute; top: -50%; right: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent 60%);
    border-radius: 50%;
}
.lb-overview-inner { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 24px; }
.lb-ov-item { text-align: center; }
.lb-ov-value { font-size: 38px; font-weight: 900; letter-spacing: -2px; line-height: 1; margin-bottom: 6px; }
.lb-ov-label { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85; font-weight: 700; }

.lb-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 24px; }

.lb-card {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; padding: 22px; position: relative; overflow: hidden;
    transition: all 0.3s;
}
.lb-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--lt-color); }
.lb-card:hover { transform: translateY(-4px); box-shadow: var(--emp-shadow-lg); }

.lb-card-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
.lb-card-name { font-size: 14px; font-weight: 800; color: var(--emp-text-primary); margin-bottom: 4px; }
.lb-card-code { font-size: 11px; color: var(--emp-text-muted); font-family: monospace; font-weight: 700; letter-spacing: 0.5px; }
.lb-card-big { font-size: 40px; font-weight: 900; line-height: 1; letter-spacing: -2px; }

.lb-card-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
.lb-card-stat { text-align: center; padding: 8px; background: var(--emp-bg-tertiary); border-radius: 8px; }
.lb-card-stat-value { font-size: 15px; font-weight: 800; color: var(--emp-text-primary); line-height: 1; }
.lb-card-stat-label { font-size: 10px; color: var(--emp-text-muted); text-transform: uppercase; letter-spacing: 0.3px; font-weight: 700; margin-top: 3px; }

.lb-progress { height: 8px; background: var(--emp-bg-tertiary); border-radius: 20px; overflow: hidden; margin-bottom: 6px; }
.lb-progress-fill { height: 100%; border-radius: 20px; transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1); }
.lb-progress-label { font-size: 11px; color: var(--emp-text-muted); text-align: right; font-weight: 600; }

.lb-history {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; overflow: hidden;
}
.lb-history-header {
    padding: 18px 22px; border-bottom: 1px solid var(--emp-border);
    display: flex; justify-content: space-between; align-items: center;
}
.lb-history-header h3 { font-size: 15px; font-weight: 800; color: var(--emp-text-primary); margin: 0; display: flex; align-items: center; gap: 10px; }
.lb-history-header h3 i { color: var(--emp-accent); }

.lb-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.lb-table thead th {
    background: var(--emp-bg-tertiary); color: var(--emp-text-muted);
    font-weight: 700; font-size: 11px; text-transform: uppercase;
    letter-spacing: 0.5px; padding: 12px 20px; text-align: left;
}
.lb-table tbody td { padding: 14px 20px; border-bottom: 1px solid var(--emp-border); color: var(--emp-text-secondary); }
.lb-table tbody tr:hover { background: var(--emp-bg-tertiary); }
.lb-table tbody tr:last-child td { border-bottom: none; }

.lb-empty { text-align: center; padding: 44px 20px; color: var(--emp-text-muted); }

@media (max-width: 576px) {
    .lb-title { font-size: 20px; }
    .lb-ov-value { font-size: 30px; }
    .lb-overview { padding: 22px; }
    .lb-card-big { font-size: 32px; }
}
</style>

<div class="lb-header">
    <div>
        <h1 class="lb-title">Leave Balance</h1>
        <p class="lb-sub">Your available leaves and usage summary</p>
    </div>
    <form method="GET">
        <select name="year" class="lb-year-picker" onchange="this.form.submit()">
            <?php for ($y = date('Y') + 1; $y >= date('Y') - 3; $y--): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<!-- Overview -->
<div class="lb-overview">
    <div class="lb-overview-inner">
        <div class="lb-ov-item">
            <div class="lb-ov-value"><?= number_format($totalAllocated, 1) ?></div>
            <div class="lb-ov-label">Allocated</div>
        </div>
        <div class="lb-ov-item">
            <div class="lb-ov-value"><?= number_format($totalUsed, 1) ?></div>
            <div class="lb-ov-label">Used</div>
        </div>
        <div class="lb-ov-item">
            <div class="lb-ov-value"><?= number_format($totalPending, 1) ?></div>
            <div class="lb-ov-label">Pending</div>
        </div>
        <div class="lb-ov-item">
            <div class="lb-ov-value"><?= number_format($totalBalance, 1) ?></div>
            <div class="lb-ov-label">Available</div>
        </div>
    </div>
</div>

<!-- Leave Type Cards -->
<div class="lb-grid">
    <?php foreach ($balances as $b): 
        $usedPct = $b['allocated'] > 0 ? round(($b['used'] / $b['allocated']) * 100) : 0;
    ?>
        <div class="lb-card" style="--lt-color: <?= htmlspecialchars($b['color']) ?>;">
            <div class="lb-card-head">
                <div>
                    <div class="lb-card-name"><?= htmlspecialchars($b['name']) ?></div>
                    <div class="lb-card-code"><?= htmlspecialchars($b['code']) ?></div>
                </div>
                <div class="lb-card-big" style="color: <?= htmlspecialchars($b['color']) ?>;">
                    <?= (float)$b['balance'] ?>
                </div>
            </div>

            <div class="lb-card-stats">
                <div class="lb-card-stat">
                    <div class="lb-card-stat-value"><?= (float)$b['allocated'] ?></div>
                    <div class="lb-card-stat-label">Total</div>
                </div>
                <div class="lb-card-stat">
                    <div class="lb-card-stat-value" style="color: #d97706;"><?= (float)$b['used'] ?></div>
                    <div class="lb-card-stat-label">Used</div>
                </div>
            </div>

            <div class="lb-progress">
                <div class="lb-progress-fill" style="width: <?= $usedPct ?>%; background: <?= htmlspecialchars($b['color']) ?>;"></div>
            </div>
            <div class="lb-progress-label"><?= $usedPct ?>% used</div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Usage History -->
<div class="lb-history">
    <div class="lb-history-header">
        <h3><i class="bi bi-clock-history"></i> Usage History <?= $year ?></h3>
        <span style="font-size: 12.5px; color: var(--emp-text-muted); font-weight: 600;">
            <?= count($usage) ?> approved leave<?= count($usage) != 1 ? 's' : '' ?>
        </span>
    </div>

    <?php if (empty($usage)): ?>
        <div class="lb-empty">
            <i class="bi bi-inbox" style="font-size: 40px; opacity: 0.4; display: block; margin-bottom: 10px;"></i>
            No approved leaves this year
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="lb-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Days</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usage as $u): ?>
                    <tr>
                        <td>
                            <span style="padding: 4px 10px; background: <?= htmlspecialchars($u['color']) ?>20; color: <?= htmlspecialchars($u['color']) ?>; border-radius: 6px; font-size: 11px; font-weight: 800; font-family: monospace;">
                                <?= htmlspecialchars($u['code']) ?>
                            </span>
                        </td>
                        <td><strong><?= date('d M Y', strtotime($u['from_date'])) ?></strong></td>
                        <td><strong><?= date('d M Y', strtotime($u['to_date'])) ?></strong></td>
                        <td><strong style="color: var(--emp-text-primary);"><?= (float)$u['total_days'] ?></strong></td>
                        <td><small style="color: var(--emp-text-muted);"><?= htmlspecialchars(substr($u['reason'], 0, 50)) ?><?= strlen($u['reason']) > 50 ? '...' : '' ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php
/**
 * Leave Balance v3.0 — Modern Advanced
 * - Balance cards with circular progress
 * - Monthly usage chart
 * - Usage distribution doughnut
 * - Year selector, export, print
 * - Column-safe queries, dark mode
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$userId = (int)$_SESSION['user_id'];

// ============================================================
// COLUMN DETECTION
// ============================================================
function getTableColumns($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[$c['Field']] = true;
        return $cache[$table] = $cols;
    } catch (Exception $e) {
        return $cache[$table] = [];
    }
}
function tableExists($pdo, $table) {
    try { $pdo->query("SELECT 1 FROM `$table` LIMIT 1"); return true; }
    catch (Exception $e) { return false; }
}
$lbCols = getTableColumns($pdo, 'leave_balance');
$ltCols = getTableColumns($pdo, 'leave_types');
$lrCols = getTableColumns($pdo, 'leave_requests');
function hc($cols, $n) { return isset($cols[$n]); }

$hasAllocated  = hc($lbCols, 'allocated');
$hasUsed       = hc($lbCols, 'used');
$hasPending    = hc($lbCols, 'pending');
$hasBalance    = hc($lbCols, 'balance');

$hasLeaveColor = hc($ltCols, 'color');
$hasLeaveCode  = hc($ltCols, 'code');
$hasLeavePaid  = hc($ltCols, 'is_paid');
$hasDaysYear   = hc($ltCols, 'days_per_year');

$hasTotalDays  = hc($lrCols, 'total_days');
$hasStatus     = hc($lrCols, 'status');
$hasReason     = hc($lrCols, 'reason');

$hasBalanceTable = tableExists($pdo, 'leave_balance');
$hasTypesTable   = tableExists($pdo, 'leave_types');

// ============================================================
// FILTERS
// ============================================================
$year = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));

// ============================================================
// FETCH BALANCES
// ============================================================
$balances = [];
if ($hasBalanceTable && $hasTypesTable) {
    try {
        $sql = "SELECT lb.*, lt.name, lt.color";
        if ($hasLeaveCode) $sql .= ", lt.code";
        if ($hasLeavePaid) $sql .= ", lt.is_paid";
        if ($hasDaysYear)  $sql .= ", lt.days_per_year";
        $sql .= " FROM leave_balance lb
                  JOIN leave_types lt ON lb.leave_type_id = lt.id
                  WHERE lb.user_id = ? AND lb.year = ?
                  ORDER BY lt.id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $year]);
        $balances = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// Fallback: build from leave_types if no balance rows
if (empty($balances) && $hasTypesTable) {
    try {
        $types = $pdo->query("SELECT * FROM leave_types ORDER BY id")->fetchAll();
        foreach ($types as $t) {
            $balances[] = array_merge($t, [
                'allocated' => $t['days_per_year'] ?? 0,
                'used'      => 0,
                'pending'   => 0,
                'balance'   => $t['days_per_year'] ?? 0,
            ]);
        }
    } catch (Exception $e) {}
}

// ============================================================
// USAGE HISTORY (approved)
// ============================================================
$usage = [];
try {
    $sql = "SELECT lr.*, lt.name AS leave_name";
    if ($hasLeaveCode)  $sql .= ", lt.code";
    if ($hasLeaveColor) $sql .= ", lt.color";
    $sql .= " FROM leave_requests lr
              " . ($hasTypesTable ? "JOIN leave_types lt ON lr.leave_type_id = lt.id" : "") . "
              WHERE lr.user_id = ?";
    if ($hasStatus) $sql .= " AND lr.status = 'approved'";
    $sql .= " AND YEAR(lr.from_date) = ?
              ORDER BY lr.from_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $year]);
    $usage = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// PENDING LEAVES
// ============================================================
$pending = [];
try {
    $sql = "SELECT lr.*, lt.name AS leave_name";
    if ($hasLeaveColor) $sql .= ", lt.color";
    $sql .= " FROM leave_requests lr
              " . ($hasTypesTable ? "JOIN leave_types lt ON lr.leave_type_id = lt.id" : "") . "
              WHERE lr.user_id = ?";
    if ($hasStatus) $sql .= " AND lr.status = 'pending'";
    $sql .= " ORDER BY lr.from_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $pending = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// UPCOMING (next 30 days)
// ============================================================
$upcoming = [];
try {
    $sql = "SELECT lr.*, lt.name AS leave_name";
    if ($hasLeaveColor) $sql .= ", lt.color";
    $sql .= " FROM leave_requests lr
              " . ($hasTypesTable ? "LEFT JOIN leave_types lt ON lr.leave_type_id = lt.id" : "") . "
              WHERE lr.user_id = ?";
    if ($hasStatus) $sql .= " AND lr.status = 'approved'";
    $sql .= " AND lr.from_date >= CURDATE()
              AND lr.from_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
              ORDER BY lr.from_date ASC LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $upcoming = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// STATS
// ============================================================
$stats = [
    'total_allocated' => 0,
    'total_used'      => 0,
    'total_pending'   => 0,
    'total_balance'   => 0,
    'leave_types'     => count($balances),
    'approved_count'  => count($usage),
    'pending_count'   => count($pending),
    'days_taken'      => 0,
];

foreach ($balances as $b) {
    $alloc = (float)($b['allocated'] ?? 0);
    $used  = (float)($b['used'] ?? 0);
    $pend  = (float)($b['pending'] ?? 0);
    $bal   = $hasBalance ? (float)($b['balance'] ?? 0) : ($alloc - $used - $pend);

    $stats['total_allocated'] += $alloc;
    $stats['total_used']      += $used;
    $stats['total_pending']   += $pend;
    $stats['total_balance']   += $bal;
}

// Days taken from usage
foreach ($usage as $u) {
    $stats['days_taken'] += (float)($u['total_days'] ?? 0);
}

$overallUsedPct = $stats['total_allocated'] > 0
    ? round(($stats['total_used'] / $stats['total_allocated']) * 100)
    : 0;

// ============================================================
// MONTHLY USAGE TREND
// ============================================================
$monthlyTrend = array_fill(1, 12, 0);
foreach ($usage as $u) {
    if (!empty($u['from_date'])) {
        $m = (int)date('n', strtotime($u['from_date']));
        $days = (float)($u['total_days'] ?? 1);
        $monthlyTrend[$m] += $days;
    }
}

// ============================================================
// USAGE BY TYPE (for doughnut)
// ============================================================
$usageByType = [];
foreach ($usage as $u) {
    $key = $u['leave_name'] ?? 'Other';
    $days = (float)($u['total_days'] ?? 1);
    if (!isset($usageByType[$key])) {
        $usageByType[$key] = ['days' => 0, 'color' => $u['color'] ?? '#2563EB'];
    }
    $usageByType[$key]['days'] += $days;
}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leave_balance_' . $year . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Leave Balance Report - ' . $year]);
    fputcsv($out, ['Generated', date('d M Y H:i')]);
    fputcsv($out, []);
    fputcsv($out, ['Leave Type', 'Code', 'Paid', 'Allocated', 'Used', 'Pending', 'Balance', 'Used %']);

    foreach ($balances as $b) {
        $alloc = (float)($b['allocated'] ?? 0);
        $used  = (float)($b['used'] ?? 0);
        $pend  = (float)($b['pending'] ?? 0);
        $bal   = $hasBalance ? (float)($b['balance'] ?? 0) : ($alloc - $used - $pend);
        $pct   = $alloc > 0 ? round(($used / $alloc) * 100) : 0;

        fputcsv($out, [
            $b['name'] ?? '',
            $b['code'] ?? '',
            ($b['is_paid'] ?? 1) ? 'Paid' : 'Unpaid',
            $alloc, $used, $pend, $bal, $pct . '%',
        ]);
    }

    fputcsv($out, []);
    fputcsv($out, ['Usage History']);
    fputcsv($out, ['From', 'To', 'Days', 'Type', 'Reason']);
    foreach ($usage as $u) {
        fputcsv($out, [
            $u['from_date'] ?? '',
            $u['to_date'] ?? '',
            $u['total_days'] ?? '',
            $u['leave_name'] ?? '',
            mb_substr($u['reason'] ?? '', 0, 100),
        ]);
    }

    fclose($out);
    exit;
}

// ============================================================
// HELPER
// ============================================================
function leaveColor($b) {
    return !empty($b['color']) ? $b['color'] : '#2563EB';
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leave-balance.css">

<div class="lb-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="lb-hero">
        <div class="lb-hero-inner">
            <div>
                <h1>💼 Leave Balance</h1>
                <p>Your entitlements, usage, and history for <?= $year ?></p>
            </div>
            <div class="lb-hero-actions">
                <select class="lb-year-select" onchange="location.href='?year='+this.value">
                    <?php for ($y = date('Y') + 1; $y >= date('Y') - 5; $y--): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="lb-hero-btn">
                    <i class="bi bi-download"></i> Export
                </a>
                <button type="button" class="lb-hero-btn" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
                <a href="leave-request.php" class="lb-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Apply Leave
                </a>
            </div>
        </div>
    </div>

    <!-- Pending banner -->
    <?php if (!empty($pending)): ?>
    <div class="lb-pending-banner">
        <i class="bi bi-hourglass-split"></i>
        <span>You have <strong><?= count($pending) ?></strong> pending leave request<?= count($pending) != 1 ? 's' : '' ?> awaiting approval</span>
        <a href="leave.php?status=pending" class="lb-hero-btn" style="background:#92400e;border-color:transparent;color:#fff;">
            View <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <?php endif; ?>

    <!-- KPI -->
    <div class="lb-kpi-grid">
        <div class="lb-kpi" style="--c:#2563EB;--bg:#eff6ff;">
            <div class="lb-kpi-icon"><i class="bi bi-wallet2"></i></div>
            <div class="lb-kpi-val"><?= number_format($stats['total_balance'], 1) ?></div>
            <div class="lb-kpi-lbl">Available Balance</div>
            <div class="lb-kpi-sub">of <?= number_format($stats['total_allocated'], 1) ?> days</div>
        </div>
        <div class="lb-kpi" style="--c:#f59e0b;--bg:#fef3c7;">
            <div class="lb-kpi-icon"><i class="bi bi-check2-circle"></i></div>
            <div class="lb-kpi-val"><?= number_format($stats['total_used'], 1) ?></div>
            <div class="lb-kpi-lbl">Days Used</div>
            <div class="lb-kpi-sub"><?= $overallUsedPct ?>% of total</div>
        </div>
        <div class="lb-kpi" style="--c:#8b5cf6;--bg:#ede9fe;">
            <div class="lb-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="lb-kpi-val"><?= number_format($stats['total_pending'], 1) ?></div>
            <div class="lb-kpi-lbl">Pending</div>
            <div class="lb-kpi-sub"><?= $stats['pending_count'] ?> request<?= $stats['pending_count'] != 1 ? 's' : '' ?></div>
        </div>
        <div class="lb-kpi" style="--c:#10b981;--bg:#d1fae5;">
            <div class="lb-kpi-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="lb-kpi-val"><?= number_format($stats['days_taken'], 1) ?></div>
            <div class="lb-kpi-lbl">Days Taken <?= $year ?></div>
            <div class="lb-kpi-sub"><?= $stats['approved_count'] ?> approved</div>
        </div>
    </div>

    <!-- BALANCE CARDS -->
    <?php if (empty($balances)): ?>
        <div class="lb-card">
            <div class="lb-empty">
                <i class="bi bi-wallet2"></i>
                <h4 style="color:#475569;font-size:16px;font-weight:800;margin-bottom:6px;">No leave balance found</h4>
                <p>Contact HR to allocate leave balances for <?= $year ?></p>
            </div>
        </div>
    <?php else: ?>

    <div class="lb-balance-grid">
        <?php foreach ($balances as $b): 
            $alloc = (float)($b['allocated'] ?? 0);
            $used  = (float)($b['used'] ?? 0);
            $pend  = (float)($b['pending'] ?? 0);
            $bal   = $hasBalance ? (float)($b['balance'] ?? 0) : ($alloc - $used - $pend);
            $pct   = $alloc > 0 ? min(100, round(($used / $alloc) * 100)) : 0;
            $color = leaveColor($b);
        ?>
            <div class="lb-balance-card" style="--c:<?= e($color) ?>;">
                <div class="lb-balance-head">
                    <div>
                        <div class="lb-balance-name">
                            <?= e($b['name'] ?? 'Leave') ?>
                            <?php if (!empty($b['code'])): ?>
                                <span class="lb-badge code"><?= e($b['code']) ?></span>
                            <?php endif; ?>
                            <?php if (isset($b['is_paid'])): ?>
                                <span class="lb-badge <?= $b['is_paid'] ? 'paid' : 'unpaid' ?>">
                                    <?= $b['is_paid'] ? 'Paid' : 'Unpaid' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Circular progress -->
                    <div class="lb-donut-wrap">
                        <canvas id="donut_<?= $b['id'] ?? md5($b['name'] ?? 'x') ?>" width="90" height="90"></canvas>
                        <div class="lb-donut-inner">
                            <div class="lb-donut-val"><?= $bal ?></div>
                            <div class="lb-donut-lbl">Left</div>
                        </div>
                    </div>
                </div>

                <div class="lb-stat-row">
                    <div class="lb-stat">
                        <div class="lb-stat-val"><?= $alloc ?></div>
                        <div class="lb-stat-lbl">Allocated</div>
                    </div>
                    <div class="lb-stat">
                        <div class="lb-stat-val used"><?= $used ?></div>
                        <div class="lb-stat-lbl">Used</div>
                    </div>
                    <div class="lb-stat">
                        <div class="lb-stat-val pending"><?= $pend ?></div>
                        <div class="lb-stat-lbl">Pending</div>
                    </div>
                </div>

                <div class="lb-bar">
                    <div class="lb-bar-fill" style="width:<?= $pct ?>%;background:<?= e($color) ?>;"></div>
                </div>
                <div class="lb-balance-meta">
                    <span><?= $pct ?>% used</span>
                    <span><?= ($alloc - $used) ?> days remaining</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>

    <!-- CHARTS -->
    <?php if (!empty($usage) || !empty($balances)): ?>
    <div class="lb-charts-row">

        <div class="lb-card">
            <div class="lb-card-head">
                <h5 class="lb-card-title"><i class="bi bi-graph-up"></i> Monthly Usage — <?= $year ?></h5>
            </div>
            <div class="lb-card-body">
                <div class="lb-chart-box"><canvas id="monthlyChart"></canvas></div>
            </div>
        </div>

        <div class="lb-card">
            <div class="lb-card-head">
                <h5 class="lb-card-title"><i class="bi bi-pie-chart-fill"></i> Usage by Type</h5>
            </div>
            <div class="lb-card-body">
                <div class="lb-chart-box"><canvas id="typeChart"></canvas></div>
            </div>
        </div>

    </div>
    <?php endif; ?>

    <!-- USAGE HISTORY -->
    <div class="lb-card" style="margin-bottom:20px;">
        <div class="lb-card-head">
            <h5 class="lb-card-title"><i class="bi bi-clock-history"></i> Usage History — <?= $year ?></h5>
            <small style="color:#64748b;font-weight:700;"><?= count($usage) ?> approved</small>
        </div>
        <?php if (empty($usage)): ?>
            <div class="lb-empty">
                <i class="bi bi-calendar-x"></i>
                <p>No approved leaves in <?= $year ?></p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="lb-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>From</th>
                            <th>To</th>
                            <th style="text-align:center;">Days</th>
                            <th>Reason</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usage as $u): 
                            $color = $u['color'] ?? '#2563EB';
                            $days = (float)($u['total_days'] ?? 1);
                        ?>
                            <tr>
                                <td>
                                    <span class="lb-type-badge" style="background:<?= e($color) ?>20;color:<?= e($color) ?>;">
                                        <i class="bi bi-bookmark-fill"></i>
                                        <?= e($u['leave_name'] ?? $u['code'] ?? 'Leave') ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="font-size:12.5px;">
                                        <?= !empty($u['from_date']) ? date('d M Y', strtotime($u['from_date'])) : '—' ?>
                                    </strong>
                                </td>
                                <td>
                                    <strong style="font-size:12.5px;">
                                        <?= !empty($u['to_date']) ? date('d M Y', strtotime($u['to_date'])) : '—' ?>
                                    </strong>
                                </td>
                                <td style="text-align:center;">
                                    <span class="lb-badge code" style="font-size:11px;"><?= $days ?>d</span>
                                </td>
                                <td>
                                    <small style="color:#64748b;">
                                        <?= e(mb_substr($u['reason'] ?? '—', 0, 60)) ?>
                                        <?= mb_strlen($u['reason'] ?? '') > 60 ? '...' : '' ?>
                                    </small>
                                </td>
                                <td style="text-align:right;">
                                    <a href="leave.php" class="lb-hero-btn" style="background:#eff6ff;color:#2563EB;border-color:transparent;padding:6px 10px;font-size:11.5px;">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- UPCOMING + PENDING -->
    <div class="lb-charts-row">
        <div class="lb-card">
            <div class="lb-card-head">
                <h5 class="lb-card-title"><i class="bi bi-calendar-event"></i> Upcoming Leaves (Next 30 days)</h5>
            </div>
            <div class="lb-card-body">
                <?php if (empty($upcoming)): ?>
                    <div class="lb-empty" style="padding:30px 20px;">
                        <i class="bi bi-calendar-check"></i>
                        <p style="font-size:13px;">No upcoming approved leaves</p>
                    </div>
                <?php else: foreach ($upcoming as $u): 
                    $dateObj = new DateTime($u['from_date']);
                    $color = $u['color'] ?? '#2563EB';
                ?>
                    <div class="lb-upcoming-item">
                        <div class="lb-upcoming-date" style="background:<?= e($color) ?>20;color:<?= e($color) ?>;">
                            <div class="day"><?= $dateObj->format('d') ?></div>
                            <div class="mon"><?= strtoupper($dateObj->format('M')) ?></div>
                        </div>
                        <div class="lb-upcoming-body">
                            <div class="lb-upcoming-title"><?= e($u['leave_name'] ?? 'Leave') ?></div>
                            <div class="lb-upcoming-meta">
                                <?= date('d M', strtotime($u['from_date'])) ?> → <?= date('d M Y', strtotime($u['to_date'])) ?>
                                • <?= (float)($u['total_days'] ?? 1) ?>d
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="lb-card">
            <div class="lb-card-head">
                <h5 class="lb-card-title"><i class="bi bi-hourglass-split"></i> Pending Requests</h5>
                <a href="leave.php?status=pending" style="color:#2563EB;font-size:12px;font-weight:800;text-decoration:none;">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="lb-card-body">
                <?php if (empty($pending)): ?>
                    <div class="lb-empty" style="padding:30px 20px;">
                        <i class="bi bi-check-circle"></i>
                        <p style="font-size:13px;">No pending requests</p>
                    </div>
                <?php else: foreach (array_slice($pending, 0, 5) as $u): 
                    $dateObj = new DateTime($u['from_date']);
                    $color = $u['color'] ?? '#f59e0b';
                ?>
                    <div class="lb-upcoming-item">
                        <div class="lb-upcoming-date" style="background:<?= e($color) ?>20;color:<?= e($color) ?>;">
                            <div class="day"><?= $dateObj->format('d') ?></div>
                            <div class="mon"><?= strtoupper($dateObj->format('M')) ?></div>
                        </div>
                        <div class="lb-upcoming-body">
                            <div class="lb-upcoming-title"><?= e($u['leave_name'] ?? 'Leave') ?></div>
                            <div class="lb-upcoming-meta">
                                <?= date('d M', strtotime($u['from_date'])) ?> → <?= date('d M Y', strtotime($u['to_date'])) ?>
                                • <?= (float)($u['total_days'] ?? 1) ?>d
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
/* ============================================================
   LEAVE BALANCE v3 — Charts + Donuts
   ============================================================ */

if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';
}

/* ---------- Circular progress donuts ---------- */
<?php foreach ($balances as $idx => $b): 
    $alloc = (float)($b['allocated'] ?? 0);
    $used  = (float)($b['used'] ?? 0);
    $bal   = $hasBalance ? (float)($b['balance'] ?? 0) : ($alloc - (float)($b['used'] ?? 0) - (float)($b['pending'] ?? 0));
    $pct   = $alloc > 0 ? min(100, ($bal / $alloc) * 100) : 0;
    $color = leaveColor($b);
    $canvasId = 'donut_' . ($b['id'] ?? md5($b['name'] ?? 'x') . $idx);
?>
(function() {
    const canvas = document.getElementById('<?= $canvasId ?>');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const size = 90;
    const lineWidth = 8;
    const radius = (size - lineWidth) / 2;
    const center = size / 2;
    const pct = <?= round($pct) ?>;

    // Background circle
    ctx.beginPath();
    ctx.arc(center, center, radius, 0, 2 * Math.PI);
    ctx.strokeStyle = '<?= (isset($_GET['theme']) && $_GET['theme'] === 'dark') ? '#1e293b' : '#f1f5f9' ?>';
    ctx.lineWidth = lineWidth;
    ctx.stroke();

    // Progress arc (from top clockwise)
    const startAngle = -Math.PI / 2;
    const endAngle = startAngle + (2 * Math.PI * pct / 100);

    ctx.beginPath();
    ctx.arc(center, center, radius, startAngle, endAngle);
    ctx.strokeStyle = '<?= e($color) ?>';
    ctx.lineWidth = lineWidth;
    ctx.lineCap = 'round';
    ctx.stroke();
})();
<?php endforeach; ?>

/* ---------- Monthly usage chart ---------- */
(function() {
    const canvas = document.getElementById('monthlyChart');
    if (!canvas) return;

    const data = <?= json_encode(array_values($monthlyTrend)) ?>;
    const labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Days Taken',
                data: data,
                backgroundColor: data.map(v => v > 0 ? '#2563EB' : '#e2e8f0'),
                borderRadius: 8,
                barPercentage: 0.7
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.parsed.y} day(s)`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, callback: v => v + 'd' },
                    grid: { color: '#f1f5f9' }
                },
                x: { grid: { display: false } }
            }
        }
    });
})();

/* ---------- Usage by type doughnut ---------- */
(function() {
    const canvas = document.getElementById('typeChart');
    if (!canvas) return;

    const data = <?= json_encode(array_values($usageByType)) ?>;
    if (data.length === 0) {
        canvas.parentElement.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#94a3b8;font-size:13px;font-weight:700;">No usage data yet</div>';
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: data.map(d => Object.keys(<?= json_encode($usageByType) ?>).length ? null : '') || <?= json_encode(array_keys($usageByType)) ?>,
            datasets: [{
                data: data.map(d => d.days),
                backgroundColor: data.map(d => d.color),
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 12, boxWidth: 10, font: { size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.label}: ${ctx.parsed} day(s)`
                    }
                }
            }
        }
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * Admin — Attendance Analytics (Late / Early / Overtime)
 * v1.0 — Insights Dashboard
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('e')) {
    function e($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
}

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE: Add late_minutes + early_minutes + overtime_hours
// ============================================================
function aa_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);

        $required = [
            'late_minutes'    => "ALTER TABLE attendance ADD COLUMN `late_minutes` INT DEFAULT 0",
            'early_minutes'   => "ALTER TABLE attendance ADD COLUMN `early_minutes` INT DEFAULT 0",
            'overtime_minutes'=> "ALTER TABLE attendance ADD COLUMN `overtime_minutes` INT DEFAULT 0",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
aa_ensure_columns($pdo);

// ============================================================
// FILTERS
// ============================================================
$range = $_GET['range'] ?? 'this_month';
$from  = $_GET['from'] ?? date('Y-m-01');
$to    = $_GET['to']   ?? date('Y-m-t');

// Quick range presets
switch ($range) {
    case 'today':       $from = date('Y-m-d'); $to = date('Y-m-d'); break;
    case 'yesterday':   $from = date('Y-m-d', strtotime('-1 day')); $to = $from; break;
    case 'this_week':   $from = date('Y-m-d', strtotime('monday this week')); $to = date('Y-m-d', strtotime('sunday this week')); break;
    case 'last_week':   $from = date('Y-m-d', strtotime('monday last week')); $to = date('Y-m-d', strtotime('sunday last week')); break;
    case 'this_month':  $from = date('Y-m-01'); $to = date('Y-m-t'); break;
    case 'last_month':  $from = date('Y-m-01', strtotime('first day of last month')); $to = date('Y-m-t', strtotime('last day of last month')); break;
    case 'last_30':     $from = date('Y-m-d', strtotime('-29 days')); $to = date('Y-m-d'); break;
    case 'last_90':     $from = date('Y-m-d', strtotime('-89 days')); $to = date('Y-m-d'); break;
    case 'custom':      break;
    default:            $from = date('Y-m-01'); $to = date('Y-m-t');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-t');
if ($from > $to) { [$from, $to] = [$to, $from]; }

$deptFilter = (int)($_GET['dept'] ?? 0);
$search     = trim($_GET['q'] ?? '');

// ============================================================
// FETCH DATA
// ============================================================
$where = ["a.attendance_date BETWEEN ? AND ?", "a.status IN ('present','wfh','half_day')"];
$params = [$from, $to];

if ($search) {
    $where[] = "(u.full_name LIKE ? OR u.employee_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($deptFilter) {
    $where[] = "u.department_id = ?";
    $params[] = $deptFilter;
}

$records = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name, u.email, u.employee_code, u.avatar, u.designation
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.attendance_date DESC
        LIMIT 5000
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ============================================================
// ANALYTICS CALCULATION
// ============================================================
$lateThreshold = '09:45:00';    // Late if check_in > 09:45
$earlyThreshold = '17:30:00';   // Early if check_out < 17:30
$overtimeThresholdMin = 30;     // OT if > 30 min beyond 18:00

$userStats = [];   // Per user: late count, early count, total late mins, OT mins
$dailyStats = [];  // Per day: late count, early count
$lateRanking = [];
$earlyRanking = [];
$otRanking = [];
$totalLateMin = 0;
$totalEarlyMin = 0;
$totalOTMin = 0;

foreach ($records as $r) {
    $uid = (int)$r['user_id'];
    $date = $r['attendance_date'];

    if (!isset($userStats[$uid])) {
        $userStats[$uid] = [
            'name' => $r['full_name'],
            'email' => $r['email'],
            'code' => $r['employee_code'],
            'avatar' => $r['avatar'],
            'designation' => $r['designation'],
            'late_count' => 0,
            'early_count' => 0,
            'late_minutes' => 0,
            'early_minutes' => 0,
            'overtime_minutes' => 0,
            'total_present' => 0,
        ];
    }

    // Get check-in/out times
    $checkIn  = $r['check_in'] ?? null;
    $checkOut = $r['check_out'] ?? null;

    // Late check
    if ($checkIn && $checkIn > $lateThreshold) {
        $lateMin = (strtotime($checkIn) - strtotime($lateThreshold)) / 60;
        $userStats[$uid]['late_count']++;
        $userStats[$uid]['late_minutes'] += $lateMin;
        $totalLateMin += $lateMin;

        // Update DB
        try {
            $pdo->prepare("UPDATE attendance SET late_minutes = ? WHERE id = ?")
                ->execute([(int)$lateMin, (int)$r['id']]);
        } catch (Exception $e) {}
    }

    // Early exit
    if ($checkOut && $checkOut < $earlyThreshold && $checkOut !== '00:00:00') {
        $earlyMin = (strtotime($earlyThreshold) - strtotime($checkOut)) / 60;
        $userStats[$uid]['early_count']++;
        $userStats[$uid]['early_minutes'] += $earlyMin;
        $totalEarlyMin += $earlyMin;

        try {
            $pdo->prepare("UPDATE attendance SET early_minutes = ? WHERE id = ?")
                ->execute([(int)$earlyMin, (int)$r['id']]);
        } catch (Exception $e) {}
    }

    // Overtime
    if ($checkOut && $checkOut > '18:00:00') {
        $otMin = (strtotime($checkOut) - strtotime('18:00:00')) / 60;
        if ($otMin >= $overtimeThresholdMin) {
            $userStats[$uid]['overtime_minutes'] += $otMin;
            $totalOTMin += $otMin;

            try {
                $pdo->prepare("UPDATE attendance SET overtime_minutes = ? WHERE id = ?")
                    ->execute([(int)$otMin, (int)$r['id']]);
            } catch (Exception $e) {}
        }
    }

    $userStats[$uid]['total_present']++;

    // Daily stats
    if (!isset($dailyStats[$date])) {
        $dailyStats[$date] = ['late' => 0, 'early' => 0, 'present' => 0];
    }
    $dailyStats[$date]['present']++;
    if ($checkIn && $checkIn > $lateThreshold) $dailyStats[$date]['late']++;
    if ($checkOut && $checkOut < $earlyThreshold && $checkOut !== '00:00:00') $dailyStats[$date]['early']++;
}

// Sort rankings
$lateRanking = $userStats;
uasort($lateRanking, fn($a, $b) => $b['late_minutes'] <=> $a['late_minutes']);
$lateRanking = array_slice(array_filter($lateRanking, fn($x) => $x['late_count'] > 0), 0, 10);

$earlyRanking = $userStats;
uasort($earlyRanking, fn($a, $b) => $b['early_minutes'] <=> $a['early_minutes']);
$earlyRanking = array_slice(array_filter($earlyRanking, fn($x) => $x['early_count'] > 0), 0, 10);

$otRanking = $userStats;
uasort($otRanking, fn($a, $b) => $b['overtime_minutes'] <=> $a['overtime_minutes']);
$otRanking = array_slice(array_filter($otRanking, fn($x) => $x['overtime_minutes'] > 0), 0, 10);

// Overall stats
$totalRecords = count($records);
$uniqueUsers = count($userStats);
$lateCount = 0; $earlyCount = 0;
foreach ($userStats as $us) {
    $lateCount += $us['late_count'];
    $earlyCount += $us['early_count'];
}

$latePct  = $totalRecords > 0 ? round(($lateCount / $totalRecords) * 100, 1) : 0;
$earlyPct = $totalRecords > 0 ? round(($earlyCount / $totalRecords) * 100, 1) : 0;

// Departments
$departments = [];
try {
    $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Format helpers
function fmt_minutes($min) {
    $min = (int)$min;
    if ($min <= 0) return '—';
    $h = floor($min / 60);
    $m = $min % 60;
    if ($h > 0) return "{$h}h {$m}m";
    return "{$m}m";
}

$rangeLabel = date('d M Y', strtotime($from)) . ' — ' . date('d M Y', strtotime($to));

$pageTitle = 'Attendance Analytics';
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance-analytics.css">

<div class="aa-page">

    <!-- HERO -->
    <div class="aa-hero">
        <div class="aa-hero-inner">
            <div>
                <h1>📈 Attendance Analytics</h1>
                <p>Late arrivals, early exits & overtime insights • <strong><?= e($rangeLabel) ?></strong></p>
            </div>
            <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="aa-btn primary" style="background:#fff;color:#1B365D;border-color:#fff;">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="aa-toolbar">
        <div class="aa-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search employee...">
        </div>

        <?php if (!empty($departments)): ?>
        <select name="dept" class="aa-select" onchange="this.form.submit()">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>

        <input type="date" name="from" value="<?= e($from) ?>" class="aa-date">
        <span style="color:#94a3b8;">→</span>
        <input type="date" name="to" value="<?= e($to) ?>" class="aa-date">

        <button type="submit" class="aa-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
        <a href="attendance-analytics.php" class="aa-btn"><i class="bi bi-x-lg"></i> Reset</a>
    </form>

    <!-- QUICK PRESETS -->
    <div class="aa-presets" style="padding: 10px 14px; background:#fff; border-radius:12px; margin-bottom:16px; border:1px solid #e2e8f0;">
        <span style="font-size:11px; font-weight:800; color:#94a3b8; align-self:center; margin-right:6px; text-transform:uppercase; letter-spacing:0.5px;">Quick:</span>
        <?php
        $presets = [
            'today'      => 'Today',
            'yesterday'  => 'Yesterday',
            'this_week'  => 'This Week',
            'last_week'  => 'Last Week',
            'this_month' => 'This Month',
            'last_month' => 'Last Month',
            'last_30'    => 'Last 30 Days',
            'last_90'    => 'Last 90 Days',
        ];
        foreach ($presets as $key => $label):
        ?>
            <a href="?range=<?= $key ?>" class="aa-preset <?= $range === $key ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <!-- KPI -->
    <div class="aa-kpi-grid">
        <div class="aa-kpi" style="--kpi-c:#dc2626;--kpi-bg:#fee2e2;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-clock-fill"></i></div>
                <span class="aa-kpi-badge down"><?= $latePct ?>%</span>
            </div>
            <div class="aa-kpi-label">Late Arrivals</div>
            <div class="aa-kpi-val"><?= number_format($lateCount) ?></div>
            <div class="aa-kpi-sub">Total <?= fmt_minutes($totalLateMin) ?> late</div>
        </div>

        <div class="aa-kpi" style="--kpi-c:#f59e0b;--kpi-bg:#fef3c7;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-box-arrow-right"></i></div>
                <span class="aa-kpi-badge info"><?= $earlyPct ?>%</span>
            </div>
            <div class="aa-kpi-label">Early Exits</div>
            <div class="aa-kpi-val"><?= number_format($earlyCount) ?></div>
            <div class="aa-kpi-sub">Total <?= fmt_minutes($totalEarlyMin) ?> early</div>
        </div>

        <div class="aa-kpi" style="--kpi-c:#059669;--kpi-bg:#d1fae5;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                <span class="aa-kpi-badge up">OT</span>
            </div>
            <div class="aa-kpi-label">Overtime Hours</div>
            <div class="aa-kpi-val"><?= number_format($totalOTMin / 60, 1) ?>h</div>
            <div class="aa-kpi-sub"><?= number_format($totalOTMin) ?> minutes total</div>
        </div>

        <div class="aa-kpi" style="--kpi-c:#2563EB;--kpi-bg:#eff6ff;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-people-fill"></i></div>
            </div>
            <div class="aa-kpi-label">Active Employees</div>
            <div class="aa-kpi-val"><?= number_format($uniqueUsers) ?></div>
            <div class="aa-kpi-sub"><?= number_format($totalRecords) ?> records</div>
        </div>
    </div>

    <?php if (empty($records)): ?>
        <div class="aa-empty" style="background:#fff; border-radius:16px; border:1px solid #e2e8f0;">
            <i class="bi bi-inbox"></i>
            <h3 style="color:#475569; font-size:16px; font-weight:800;">No attendance data</h3>
            <p>Try adjusting the date range or check if attendance is marked.</p>
        </div>
    <?php else: ?>

    <!-- CHARTS ROW -->
    <div class="aa-charts-row">
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-graph-up"></i> Daily Late vs Early Trend</h5>
            </div>
            <div class="aa-card-body">
                <div class="aa-chart-box"><canvas id="trendChart"></canvas></div>
            </div>
        </div>
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-pie-chart-fill"></i> Attendance Quality</h5>
            </div>
            <div class="aa-card-body">
                <div class="aa-chart-box"><canvas id="qualityChart"></canvas></div>
            </div>
        </div>
    </div>

    <!-- RANKINGS -->
    <div class="aa-rank-grid" style="margin-bottom: 20px;">
        <!-- Late Ranking -->
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-clock-history" style="color:#dc2626;"></i> Most Late Arrivals</h5>
                <span style="font-size:11px; color:#94a3b8; font-weight:700;">TOP <?= count($lateRanking) ?></span>
            </div>
            <div class="aa-card-body" style="padding: 8px 20px;">
                <?php if (empty($lateRanking)): ?>
                    <div style="text-align:center; padding:30px; color:#94a3b8; font-size:13px;">🎉 No late arrivals!</div>
                <?php else: foreach ($lateRanking as $i => $u): 
                    $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'normal'));
                ?>
                    <div class="aa-rank-item">
                        <div class="aa-rank-pos <?= $posClass ?>"><?= $i + 1 ?></div>
                        <img src="<?= e(get_avatar_url($u['avatar'] ?? null, $u['name'])) ?>" class="aa-rank-avatar" alt="">
                        <div class="aa-rank-info">
                            <div class="aa-rank-name"><?= e($u['name']) ?></div>
                            <div class="aa-rank-meta"><?= $u['late_count'] ?> times late • <?= e($u['code'] ?? '') ?></div>
                        </div>
                        <div class="aa-rank-value" style="--rank-c:#dc2626;">
                            <?= fmt_minutes($u['late_minutes']) ?>
                            <small><?= $u['late_count'] ?>x</small>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Early Exit Ranking -->
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-box-arrow-right" style="color:#f59e0b;"></i> Most Early Exits</h5>
                <span style="font-size:11px; color:#94a3b8; font-weight:700;">TOP <?= count($earlyRanking) ?></span>
            </div>
            <div class="aa-card-body" style="padding: 8px 20px;">
                <?php if (empty($earlyRanking)): ?>
                    <div style="text-align:center; padding:30px; color:#94a3b8; font-size:13px;">🎉 No early exits!</div>
                <?php else: foreach ($earlyRanking as $i => $u): 
                    $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'normal'));
                ?>
                    <div class="aa-rank-item">
                        <div class="aa-rank-pos <?= $posClass ?>"><?= $i + 1 ?></div>
                        <img src="<?= e(get_avatar_url($u['avatar'] ?? null, $u['name'])) ?>" class="aa-rank-avatar" alt="">
                        <div class="aa-rank-info">
                            <div class="aa-rank-name"><?= e($u['name']) ?></div>
                            <div class="aa-rank-meta"><?= $u['early_count'] ?> times early • <?= e($u['code'] ?? '') ?></div>
                        </div>
                        <div class="aa-rank-value" style="--rank-c:#f59e0b;">
                            <?= fmt_minutes($u['early_minutes']) ?>
                            <small><?= $u['early_count'] ?>x</small>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Overtime Ranking -->
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-lightning-charge-fill" style="color:#059669;"></i> Top Overtime Contributors</h5>
                <span style="font-size:11px; color:#94a3b8; font-weight:700;">TOP <?= count($otRanking) ?></span>
            </div>
            <div class="aa-card-body" style="padding: 8px 20px;">
                <?php if (empty($otRanking)): ?>
                    <div style="text-align:center; padding:30px; color:#94a3b8; font-size:13px;">No overtime recorded</div>
                <?php else: foreach ($otRanking as $i => $u): 
                    $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'normal'));
                ?>
                    <div class="aa-rank-item">
                        <div class="aa-rank-pos <?= $posClass ?>"><?= $i + 1 ?></div>
                        <img src="<?= e(get_avatar_url($u['avatar'] ?? null, $u['name'])) ?>" class="aa-rank-avatar" alt="">
                        <div class="aa-rank-info">
                            <div class="aa-rank-name"><?= e($u['name']) ?></div>
                            <div class="aa-rank-meta"><?= e($u['designation'] ? mb_substr($u['designation'], 0, 30) : 'Employee') ?></div>
                        </div>
                        <div class="aa-rank-value" style="--rank-c:#059669;">
                            <?= number_format($u['overtime_minutes'] / 60, 1) ?>h
                            <small>OT</small>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- EMPLOYEE TABLE -->
    <div class="aa-card">
        <div class="aa-card-head">
            <h5 class="aa-card-title"><i class="bi bi-table"></i> Employee Breakdown</h5>
            <span style="font-size:11.5px; color:#94a3b8; font-weight:700;"><?= count($userStats) ?> employees</span>
        </div>
        <div style="overflow:auto; max-height: 500px;">
            <table class="aa-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th style="text-align:center;">Present</th>
                        <th style="text-align:center;">Late</th>
                        <th style="text-align:center;">Early</th>
                        <th style="text-align:center;">OT</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sorted = $userStats;
                    uasort($sorted, fn($a, $b) => $b['total_present'] <=> $a['total_present']);
                    foreach ($sorted as $uid => $u):
                        $lateRatio = $u['total_present'] > 0 ? round(($u['late_count'] / $u['total_present']) * 100) : 0;
                        $perfClass = $lateRatio <= 5 ? 'green' : ($lateRatio <= 20 ? 'amber' : 'red');
                        $perfLabel = $lateRatio <= 5 ? 'Excellent' : ($lateRatio <= 20 ? 'Good' : 'Needs Attention');
                    ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <img src="<?= e(get_avatar_url($u['avatar'] ?? null, $u['name'])) ?>"
                                         style="width:34px;height:34px;border-radius:50%;object-fit:cover;" alt="">
                                    <div>
                                        <div style="font-weight:800; font-size:13px;"><?= e($u['name']) ?></div>
                                        <div style="font-size:11px; color:#94a3b8;"><?= e($u['code'] ?? '') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:center;"><strong><?= $u['total_present'] ?></strong></td>
                            <td style="text-align:center;">
                                <?php if ($u['late_count'] > 0): ?>
                                    <span class="aa-pill red"><i class="bi bi-clock-fill"></i> <?= $u['late_count'] ?> • <?= fmt_minutes($u['late_minutes']) ?></span>
                                <?php else: ?>
                                    <span class="aa-pill green"><i class="bi bi-check"></i> 0</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($u['early_count'] > 0): ?>
                                    <span class="aa-pill amber"><i class="bi bi-box-arrow-right"></i> <?= $u['early_count'] ?> • <?= fmt_minutes($u['early_minutes']) ?></span>
                                <?php else: ?>
                                    <span class="aa-pill green"><i class="bi bi-check"></i> 0</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($u['overtime_minutes'] > 0): ?>
                                    <span class="aa-pill purple"><i class="bi bi-lightning-fill"></i> <?= number_format($u['overtime_minutes'] / 60, 1) ?>h</span>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="aa-pill <?= $perfClass ?>"><?= $perfLabel ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>

</div>

<script>
<?php if (!empty($records)): 
    // Prepare chart data
    $dailyLabels = [];
    $dailyLate = [];
    $dailyEarly = [];
    foreach ($dailyStats as $date => $st) {
        $dailyLabels[] = date('d M', strtotime($date));
        $dailyLate[] = $st['late'];
        $dailyEarly[] = $st['early'];
    }
?>
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    // Trend chart
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($dailyLabels) ?>,
            datasets: [
                {
                    label: 'Late Arrivals',
                    data: <?= json_encode($dailyLate) ?>,
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220,38,38,0.1)',
                    fill: true, tension: 0.4, borderWidth: 2.5, pointRadius: 3
                },
                {
                    label: 'Early Exits',
                    data: <?= json_encode($dailyEarly) ?>,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245,158,11,0.1)',
                    fill: true, tension: 0.4, borderWidth: 2.5, pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 12 } } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Quality doughnut
    const onTime = <?= $totalRecords - $lateCount ?>;
    const lateCount = <?= $lateCount ?>;
    const earlyCount = <?= $earlyCount ?>;

    new Chart(document.getElementById('qualityChart'), {
        type: 'doughnut',
        data: {
            labels: ['On Time', 'Late', 'Early Exit'],
            datasets: [{
                data: [onTime, lateCount, earlyCount],
                backgroundColor: ['#10b981', '#dc2626', '#f59e0b'],
                borderWidth: 0, hoverOffset: 10
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '65%',
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 12 } } }
        }
    });
}
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
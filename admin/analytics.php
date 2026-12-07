<?php
/**
 * Analytics Dashboard v2.0
 * Comprehensive business intelligence
 * - Multi-period filters
 * - Department filter
 * - 12+ KPI cards with trends
 * - 8 interactive charts
 * - Activity heatmap
 * - Top performers
 * - Peak hours analysis
 * - CSV export
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('report.view');

$user = current_user();

// ============================================================
// FILTERS
// ============================================================
$periodOptions = [
    '7d'   => ['days' => 7,   'label' => 'Last 7 Days'],
    '30d'  => ['days' => 30,  'label' => 'Last 30 Days'],
    '90d'  => ['days' => 90,  'label' => 'Last 90 Days'],
    '1y'   => ['days' => 365, 'label' => 'Last 12 Months'],
    'all'  => ['days' => 0,   'label' => 'All Time'],
];

$period = $_GET['period'] ?? '30d';
if (!isset($periodOptions[$period])) $period = '30d';
$days = $periodOptions[$period]['days'];

$deptFilter = (int)($_GET['dept'] ?? 0);
$deptCond   = $deptFilter > 0 ? "AND u.department_id = " . (int)$deptFilter : '';

// Date range helper
$fromDate = $days > 0 ? date('Y-m-d', strtotime("-{$days} days")) : '1970-01-01';
$prevFromDate = $days > 0 ? date('Y-m-d', strtotime("-" . ($days * 2) . " days")) : '1970-01-01';
$prevToDate   = $days > 0 ? date('Y-m-d', strtotime("-{$days} days")) : '1970-01-01';

// ============================================================
// SAFE QUERY HELPERS
// ============================================================
function q($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log('Analytics query error: ' . $e->getMessage());
        return [];
    }
}
function q1($pdo, $sql, $params = [], $default = 0) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// ============================================================
// KPI STATS (current period)
// ============================================================
$totalTasks = (int)q1($pdo, "
    SELECT COUNT(*) FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.deleted_at IS NULL
      AND DATE(t.created_at) >= :from
      $deptCond
", [':from' => $fromDate]);

$completedTasks = (int)q1($pdo, "
    SELECT COUNT(*) FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE s.name = 'Completed' AND t.deleted_at IS NULL
      AND DATE(t.completed_at) >= :from
      $deptCond
", [':from' => $fromDate]);

$overdueTasks = (int)q1($pdo, "
    SELECT COUNT(*) FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE s.name <> 'Completed' AND t.deleted_at IS NULL
      AND t.due_date < CURDATE() AND t.due_date >= :from
      $deptCond
", [':from' => $fromDate]);

$totalEmployees = (int)q1($pdo, "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND is_active = 1");
$newEmployees   = (int)q1($pdo, "
    SELECT COUNT(*) FROM users
    WHERE deleted_at IS NULL AND DATE(created_at) >= :from
", [':from' => $fromDate]);

$totalLogins = (int)q1($pdo, "
    SELECT COUNT(*) FROM login_logs
    WHERE status = 'success' AND DATE(created_at) >= :from
", [':from' => $fromDate]);

$totalEmails = (int)q1($pdo, "
    SELECT COUNT(*) FROM email_logs
    WHERE status = 'sent' AND DATE(created_at) >= :from
", [':from' => $fromDate]);

$presentDays = (int)q1($pdo, "
    SELECT COUNT(*) FROM attendance a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date >= :from AND a.status IN ('present','late')
      $deptCond
", [':from' => $fromDate]);

$absentDays = (int)q1($pdo, "
    SELECT COUNT(*) FROM attendance a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date >= :from AND a.status = 'absent'
      $deptCond
", [':from' => $fromDate]);

$approvedLeaves = (int)q1($pdo, "
    SELECT COUNT(*) FROM leave_requests lr
    LEFT JOIN users u ON lr.user_id = u.id
    WHERE lr.status = 'approved' AND DATE(lr.created_at) >= :from
      $deptCond
", [':from' => $fromDate]);

$totalApplications = (int)q1($pdo, "
    SELECT COUNT(*) FROM job_applications
    WHERE DATE(created_at) >= :from
", [':from' => $fromDate]);

$hiredCandidates = (int)q1($pdo, "
    SELECT COUNT(*) FROM job_applications
    WHERE status = 'selected' AND DATE(created_at) >= :from
", [':from' => $fromDate]);

// ============================================================
// PREVIOUS PERIOD (for trends)
// ============================================================
$prevTasks = (int)q1($pdo, "
    SELECT COUNT(*) FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.deleted_at IS NULL
      AND DATE(t.created_at) >= :pfrom AND DATE(t.created_at) < :pto
      $deptCond
", [':pfrom' => $prevFromDate, ':pto' => $prevToDate]);

$prevCompleted = (int)q1($pdo, "
    SELECT COUNT(*) FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE s.name = 'Completed' AND t.deleted_at IS NULL
      AND DATE(t.completed_at) >= :pfrom AND DATE(t.completed_at) < :pto
      $deptCond
", [':pfrom' => $prevFromDate, ':pto' => $prevToDate]);

$prevLogins = (int)q1($pdo, "
    SELECT COUNT(*) FROM login_logs
    WHERE status = 'success' AND DATE(created_at) >= :pfrom AND DATE(created_at) < :pto
", [':pfrom' => $prevFromDate, ':pto' => $prevToDate]);

$prevApps = (int)q1($pdo, "
    SELECT COUNT(*) FROM job_applications
    WHERE DATE(created_at) >= :pfrom AND DATE(created_at) < :pto
", [':pfrom' => $prevFromDate, ':pto' => $prevToDate]);

function trendPct($current, $prev) {
    if ($prev <= 0) return $current > 0 ? 100 : 0;
    return round((($current - $prev) / $prev) * 100);
}
$completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;

// ============================================================
// CHART DATA
// ============================================================

// 1. Daily tasks trend (created vs completed)
$dailyTasks = q($pdo, "
    SELECT 
        DATE(t.created_at) AS d,
        COUNT(*) AS created,
        SUM(CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END) AS completed
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.deleted_at IS NULL
      AND DATE(t.created_at) >= :from
      $deptCond
    GROUP BY DATE(t.created_at)
    ORDER BY d ASC
", [':from' => $fromDate]);

// 2. Task status distribution
$statusDist = q($pdo, "
    SELECT s.name, COUNT(t.id) AS cnt
    FROM statuses s
    LEFT JOIN tasks t ON t.status_id = s.id AND t.deleted_at IS NULL
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE 1=1 $deptCond
    GROUP BY s.id, s.name
    HAVING COUNT(t.id) > 0
    ORDER BY cnt DESC
");

// 3. Priority distribution
$priorityDist = q($pdo, "
    SELECT p.name, COUNT(t.id) AS cnt
    FROM priorities p
    LEFT JOIN tasks t ON t.priority_id = p.id AND t.deleted_at IS NULL
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE 1=1 $deptCond
    GROUP BY p.id, p.name
    ORDER BY FIELD(p.name,'Critical','High','Medium','Low')
");

// 4. Department performance
$deptPerf = q($pdo, "
    SELECT d.name,
           COUNT(t.id) AS total,
           SUM(CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END) AS completed,
           SUM(CASE WHEN s.name <> 'Completed' AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue
    FROM departments d
    LEFT JOIN users u ON u.department_id = d.id
    LEFT JOIN tasks t ON t.assignee_id = u.id AND t.deleted_at IS NULL AND DATE(t.created_at) >= :from
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE d.is_active = 1
    GROUP BY d.id, d.name
    HAVING COUNT(t.id) > 0
    ORDER BY total DESC
    LIMIT 8
", [':from' => $fromDate]);

// 5. Login trend (daily)
$loginTrend = q($pdo, "
    SELECT DATE(created_at) AS d,
           SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS ok,
           SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS fail
    FROM login_logs
    WHERE DATE(created_at) >= :from
    GROUP BY DATE(created_at)
    ORDER BY d ASC
", [':from' => $fromDate]);

// 6. Applications funnel
$appFunnel = q($pdo, "
    SELECT status, COUNT(*) AS cnt
    FROM job_applications
    WHERE DATE(created_at) >= :from
    GROUP BY status
    ORDER BY cnt DESC
", [':from' => $fromDate]);

// 7. Attendance breakdown
$attendanceBreak = q($pdo, "
    SELECT a.status, COUNT(*) AS cnt
    FROM attendance a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date >= :from
      $deptCond
    GROUP BY a.status
", [':from' => $fromDate]);

// 8. Peak hours (logins)
$peakHours = q($pdo, "
    SELECT HOUR(created_at) AS hr, COUNT(*) AS cnt
    FROM login_logs
    WHERE status = 'success' AND DATE(created_at) >= :from
    GROUP BY HOUR(created_at)
    ORDER BY hr
", [':from' => $fromDate]);

// 9. Activity heatmap (last 30 days)
$heatmapData = q($pdo, "
    SELECT DATE(t.created_at) AS d, COUNT(*) AS cnt
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.deleted_at IS NULL
      AND DATE(t.created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
      $deptCond
    GROUP BY DATE(t.created_at)
", []);

$heatmapMap = [];
foreach ($heatmapData as $h) $heatmapMap[$h['d']] = (int)$h['cnt'];
$maxHeat = max(1, ...array_values($heatmapMap ?: [1]));

// 10. Top performers
$topPerformers = q($pdo, "
    SELECT u.id, u.full_name, u.avatar, u.designation, d.name AS dept,
           COUNT(t.id) AS completed,
           ROUND(AVG(t.completion_percent) * 100, 0) AS avg_pct
    FROM users u
    JOIN tasks t ON t.assignee_id = u.id
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE s.name = 'Completed' AND t.deleted_at IS NULL
      AND DATE(t.completed_at) >= :from
      $deptCond
    GROUP BY u.id, d.name
    ORDER BY completed DESC
    LIMIT 5
", [':from' => $fromDate]);

// 11. Monthly trend (12 months)
$monthlyTrend = q($pdo, "
    SELECT 
        DATE_FORMAT(t.created_at, '%Y-%m') AS ym,
        DATE_FORMAT(t.created_at, '%b') AS m,
        COUNT(*) AS created,
        SUM(CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END) AS completed
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.deleted_at IS NULL
      AND DATE(t.created_at) >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
      $deptCond
    GROUP BY DATE_FORMAT(t.created_at, '%Y-%m'), DATE_FORMAT(t.created_at, '%b')
    ORDER BY ym ASC
");

// 12. Departments list (for filter)
$allDepts = q($pdo, "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name");

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="analytics_' . $period . '_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');

    fputcsv($out, ['=== ANALYTICS REPORT ===']);
    fputcsv($out, ['Period', $periodOptions[$period]['label']]);
    fputcsv($out, ['Generated', date('Y-m-d H:i:s')]);
    fputcsv($out, []);

    fputcsv($out, ['=== KPIs ===']);
    fputcsv($out, ['Total Tasks', $totalTasks]);
    fputcsv($out, ['Completed Tasks', $completedTasks]);
    fputcsv($out, ['Overdue Tasks', $overdueTasks]);
    fputcsv($out, ['Completion Rate %', $completionRate]);
    fputcsv($out, ['Total Employees', $totalEmployees]);
    fputcsv($out, ['New Employees', $newEmployees]);
    fputcsv($out, ['Total Logins', $totalLogins]);
    fputcsv($out, ['Total Emails', $totalEmails]);
    fputcsv($out, ['Present Days', $presentDays]);
    fputcsv($out, ['Absent Days', $absentDays]);
    fputcsv($out, ['Approved Leaves', $approvedLeaves]);
    fputcsv($out, ['Applications', $totalApplications]);
    fputcsv($out, ['Hired', $hiredCandidates]);
    fputcsv($out, []);

    fputcsv($out, ['=== TOP PERFORMERS ===']);
    fputcsv($out, ['Rank', 'Name', 'Dept', 'Completed', 'Avg %']);
    foreach ($topPerformers as $i => $p) {
        fputcsv($out, [$i + 1, $p['full_name'], $p['dept'] ?? '', $p['completed'], $p['avg_pct']]);
    }
    fputcsv($out, []);

    fputcsv($out, ['=== DEPARTMENT PERFORMANCE ===']);
    fputcsv($out, ['Department', 'Total', 'Completed', 'Overdue']);
    foreach ($deptPerf as $d) {
        fputcsv($out, [$d['name'], $d['total'], $d['completed'], $d['overdue']]);
    }
    fclose($out);
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/analytics.css">

<div class="page-container">

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="an-hero">
        <div class="an-hero-inner">
            <div>
                <h1>📊 Analytics Dashboard</h1>
                <p>
                    <?= e($periodOptions[$period]['label']) ?>
                    <?php if ($deptFilter > 0): 
                        $dn = '';
                        foreach ($allDepts as $d) if ((int)$d['id'] === $deptFilter) $dn = $d['name'];
                    ?>
                        • <strong><?= e($dn) ?></strong>
                    <?php endif; ?>
                    • Updated <?= date('d M, H:i') ?>
                </p>
            </div>
            <div class="an-hero-filters">
                <select onchange="location.href='?period='+this.value+'&dept=<?= $deptFilter ?>'">
                    <?php foreach ($periodOptions as $k => $o): ?>
                        <option value="<?= $k ?>" <?= $period===$k?'selected':'' ?>><?= e($o['label']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select onchange="location.href='?period=<?= e($period) ?>&dept='+this.value">
                    <option value="0">All Departments</option>
                    <?php foreach ($allDepts as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $deptFilter==(int)$d['id']?'selected':'' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="button" class="refresh-toggle" id="refreshBtn" title="Auto refresh every 60s">
                    <span class="refresh-dot"></span> Live
                </button>

                <a href="?period=<?= e($period) ?>&dept=<?= $deptFilter ?>&export=csv" class="an-btn primary">
                    <i class="bi bi-download"></i> Export
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================================
         PRIMARY KPIs
         ============================================================ -->
    <div class="an-section"><i class="bi bi-speedometer2"></i> Key Metrics</div>
    <div class="an-kpi-grid">

        <?php 
        $t = trendPct($totalTasks, $prevTasks);
        $cls = $t > 0 ? 'up' : ($t < 0 ? 'down' : 'flat');
        $ico = $t > 0 ? 'arrow-up' : ($t < 0 ? 'arrow-down' : 'dash');
        ?>
        <div class="an-kpi" style="--kpi-c:#2563EB;--kpi-bg:#eff6ff;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-list-check"></i></div>
                <span class="an-trend <?= $cls ?>">
                    <i class="bi bi-<?= $ico ?>"></i> <?= abs($t) ?>%
                </span>
            </div>
            <div class="an-kpi-val"><?= number_format($totalTasks) ?></div>
            <div class="an-kpi-lbl">Total Tasks</div>
            <div class="an-kpi-sub">vs <?= number_format($prevTasks) ?> previous</div>
        </div>

        <?php 
        $t = trendPct($completedTasks, $prevCompleted);
        $cls = $t > 0 ? 'up' : ($t < 0 ? 'down' : 'flat');
        $ico = $t > 0 ? 'arrow-up' : ($t < 0 ? 'arrow-down' : 'dash');
        ?>
        <div class="an-kpi" style="--kpi-c:#10b981;--kpi-bg:#d1fae5;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
                <span class="an-trend <?= $cls ?>">
                    <i class="bi bi-<?= $ico ?>"></i> <?= abs($t) ?>%
                </span>
            </div>
            <div class="an-kpi-val"><?= number_format($completedTasks) ?></div>
            <div class="an-kpi-lbl">Completed</div>
            <div class="an-kpi-sub"><?= $completionRate ?>% completion rate</div>
        </div>

        <div class="an-kpi" style="--kpi-c:#dc2626;--kpi-bg:#fee2e2;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <?php if ($overdueTasks > 0): ?>
                    <span class="an-trend down"><i class="bi bi-exclamation-circle"></i> Urgent</span>
                <?php endif; ?>
            </div>
            <div class="an-kpi-val"><?= number_format($overdueTasks) ?></div>
            <div class="an-kpi-lbl">Overdue Tasks</div>
            <div class="an-kpi-sub">Needs attention</div>
        </div>

        <?php 
        $t = trendPct($totalLogins, $prevLogins);
        $cls = $t > 0 ? 'up' : ($t < 0 ? 'down' : 'flat');
        $ico = $t > 0 ? 'arrow-up' : ($t < 0 ? 'arrow-down' : 'dash');
        ?>
        <div class="an-kpi" style="--kpi-c:#8b5cf6;--kpi-bg:#ede9fe;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                <span class="an-trend <?= $cls ?>">
                    <i class="bi bi-<?= $ico ?>"></i> <?= abs($t) ?>%
                </span>
            </div>
            <div class="an-kpi-val"><?= number_format($totalLogins) ?></div>
            <div class="an-kpi-lbl">Successful Logins</div>
            <div class="an-kpi-sub">vs <?= number_format($prevLogins) ?> previous</div>
        </div>

        <div class="an-kpi" style="--kpi-c:#ec4899;--kpi-bg:#fce7f3;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-envelope-fill"></i></div>
            </div>
            <div class="an-kpi-val"><?= number_format($totalEmails) ?></div>
            <div class="an-kpi-lbl">Emails Sent</div>
            <div class="an-kpi-sub">All types</div>
        </div>

        <div class="an-kpi" style="--kpi-c:#0ea5e9;--kpi-bg:#e0f2fe;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-people-fill"></i></div>
                <?php if ($newEmployees > 0): ?>
                    <span class="an-trend up"><i class="bi bi-person-plus"></i> +<?= $newEmployees ?></span>
                <?php endif; ?>
            </div>
            <div class="an-kpi-val"><?= number_format($totalEmployees) ?></div>
            <div class="an-kpi-lbl">Active Employees</div>
            <div class="an-kpi-sub"><?= $newEmployees ?> new in period</div>
        </div>

        <div class="an-kpi" style="--kpi-c:#14b8a6;--kpi-bg:#ccfbf1;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
            </div>
            <div class="an-kpi-val"><?= number_format($presentDays) ?></div>
            <div class="an-kpi-lbl">Present Days</div>
            <div class="an-kpi-sub"><?= $absentDays ?> absent • <?= $approvedLeaves ?> leaves</div>
        </div>

        <?php 
        $t = trendPct($totalApplications, $prevApps);
        $cls = $t > 0 ? 'up' : ($t < 0 ? 'down' : 'flat');
        $ico = $t > 0 ? 'arrow-up' : ($t < 0 ? 'arrow-down' : 'dash');
        ?>
        <div class="an-kpi" style="--kpi-c:#f59e0b;--kpi-bg:#fef3c7;">
            <div class="an-kpi-top">
                <div class="an-kpi-icon"><i class="bi bi-file-person-fill"></i></div>
                <span class="an-trend <?= $cls ?>">
                    <i class="bi bi-<?= $ico ?>"></i> <?= abs($t) ?>%
                </span>
            </div>
            <div class="an-kpi-val"><?= number_format($totalApplications) ?></div>
            <div class="an-kpi-lbl">Applications</div>
            <div class="an-kpi-sub"><?= $hiredCandidates ?> hired</div>
        </div>

    </div>

    <!-- ============================================================
         ACTIVITY TRENDS
         ============================================================ -->
    <div class="an-section"><i class="bi bi-graph-up-arrow"></i> Activity Trends</div>
    <div class="row g-3 mb-2">
        <div class="col-lg-8">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-activity"></i> Task Activity Over Time
                    </h5>
                </div>
                <div class="an-chart-body tall">
                    <canvas id="taskTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-pie-chart-fill"></i> Task Status Distribution
                    </h5>
                </div>
                <div class="an-chart-body tall">
                    <canvas id="statusDistChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         COMPARISONS
         ============================================================ -->
    <div class="an-section"><i class="bi bi-bar-chart-fill"></i> Comparisons</div>
    <div class="row g-3 mb-2">
        <div class="col-lg-6">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-flag-fill"></i> Priority Distribution
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="priorityChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-building"></i> Department Performance
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="deptChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-2">
        <div class="col-lg-8">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-key-fill"></i> Login Activity
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="loginTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-pie-chart"></i> Attendance
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         HEATMAP + TOP PERFORMERS
         ============================================================ -->
    <div class="an-section"><i class="bi bi-fire"></i> Activity & Performance</div>
    <div class="row g-3 mb-2">
        <div class="col-lg-7">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-grid-3x3-gap-fill"></i> Daily Activity Heatmap — Last 30 Days
                    </h5>
                    <small class="text-muted"><?= array_sum($heatmapMap) ?> tasks</small>
                </div>
                <div class="heatmap-grid">
                    <?php 
                    $today = new DateTime();
                    for ($i = 29; $i >= 0; $i--):
                        $d = clone $today;
                        $d->sub(new DateInterval("P{$i}D"));
                        $dateKey = $d->format('Y-m-d');
                        $cnt = $heatmapMap[$dateKey] ?? 0;
                        $intensity = $maxHeat > 0 ? $cnt / $maxHeat : 0;

                        if ($cnt === 0) $bg = '#f1f5f9';
                        elseif ($intensity < 0.3) $bg = '#a7f3d0';
                        elseif ($intensity < 0.6) $bg = '#34d399';
                        elseif ($intensity < 0.85) $bg = '#059669';
                        else $bg = '#065f46';
                    ?>
                        <div class="heat-cell" 
                             style="background:<?= $bg ?>;"
                             title="<?= $d->format('d M Y') ?>: <?= $cnt ?> tasks">
                            <?= $cnt ?: '' ?>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="heat-legend">
                    <span>Less</span>
                    <div class="heat-legend-bar">
                        <span class="heat-legend-item" style="background:#f1f5f9;"></span>
                        <span class="heat-legend-item" style="background:#a7f3d0;"></span>
                        <span class="heat-legend-item" style="background:#34d399;"></span>
                        <span class="heat-legend-item" style="background:#059669;"></span>
                        <span class="heat-legend-item" style="background:#065f46;"></span>
                    </div>
                    <span>More</span>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-trophy-fill"></i> Top Performers
                    </h5>
                    <a href="leaderboard.php" class="small fw-bold" style="color:#2563EB;text-decoration:none;">
                        View all <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="tp-list">
                    <?php if (empty($topPerformers)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:34px;opacity:0.3;display:block;margin-bottom:8px;"></i>
                            No completed tasks yet
                        </div>
                    <?php else: foreach ($topPerformers as $i => $p):
                        $rc = $i === 0 ? 'r1' : ($i === 1 ? 'r2' : ($i === 2 ? 'r3' : 'rn'));
                    ?>
                        <div class="tp-item">
                            <div class="tp-rank <?= $rc ?>"><?= $i + 1 ?></div>
                            <img src="<?= e(get_avatar_url($p['avatar'], $p['full_name'])) ?>" class="tp-avatar">
                            <div class="tp-info">
                                <div class="tp-name"><?= e($p['full_name']) ?></div>
                                <div class="tp-dept">
                                    <?= e($p['dept'] ?? '—') ?>
                                    <?php if ($p['avg_pct']): ?>
                                        • <strong><?= (int)$p['avg_pct'] ?>%</strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="tp-count"><?= (int)$p['completed'] ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MONTHLY TREND + PEAK HOURS + APP FUNNEL
         ============================================================ -->
    <div class="an-section"><i class="bi bi-calendar3"></i> Patterns & Trends</div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-calendar-range"></i> 12-Month Trend
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="an-chart">
                <div class="an-chart-head">
                    <h5 class="an-chart-title">
                        <i class="bi bi-clock-fill"></i> Peak Hours — Logins
                    </h5>
                </div>
                <div class="an-chart-body">
                    <canvas id="peakHoursChart"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
/* ============================================================
   CHART CONFIG
   ============================================================ */
const C = {
    blue: '#2563EB', green: '#10b981', amber: '#f59e0b', red: '#ef4444',
    purple: '#8b5cf6', pink: '#ec4899', teal: '#14b8a6', slate: '#64748b',
    navy: '#1B365D', cyan: '#0ea5e9'
};

if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';
    Chart.defaults.plugins.tooltip.backgroundColor = '#1e293b';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };
}

/* 1. Task Trend */
(function() {
    const data = <?= json_encode($dailyTasks) ?>;
    if (!data.length || !document.getElementById('taskTrendChart')) return;

    new Chart(document.getElementById('taskTrendChart'), {
        type: 'line',
        data: {
            labels: data.map(d => {
                const dt = new Date(d.d);
                return dt.getDate() + ' ' + dt.toLocaleString('en', { month: 'short' });
            }),
            datasets: [
                {
                    label: 'Created',
                    data: data.map(d => d.created),
                    borderColor: C.blue,
                    backgroundColor: 'rgba(37,99,235,0.08)',
                    fill: true, tension: 0.4, borderWidth: 2.5,
                    pointRadius: 3, pointHoverRadius: 6
                },
                {
                    label: 'Completed',
                    data: data.map(d => d.completed),
                    borderColor: C.green,
                    backgroundColor: 'rgba(16,185,129,0.08)',
                    fill: true, tension: 0.4, borderWidth: 2.5,
                    pointRadius: 3, pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 20 } }
            }
        }
    });
})();

/* 2. Status Distribution */
(function() {
    const data = <?= json_encode($statusDist) ?>;
    if (!data.length || !document.getElementById('statusDistChart')) return;

    new Chart(document.getElementById('statusDistChart'), {
        type: 'doughnut',
        data: {
            labels: data.map(d => d.name),
            datasets: [{
                data: data.map(d => d.cnt),
                backgroundColor: [C.blue, C.green, C.amber, C.red, C.purple, C.teal, C.pink, C.slate, C.cyan, C.navy],
                borderWidth: 0, hoverOffset: 10
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10, font: { size: 11 } } } }
        }
    });
})();

/* 3. Priority Chart */
(function() {
    const data = <?= json_encode($priorityDist) ?>;
    if (!data.length || !document.getElementById('priorityChart')) return;

    new Chart(document.getElementById('priorityChart'), {
        type: 'bar',
        data: {
            labels: data.map(d => d.name),
            datasets: [{
                data: data.map(d => d.cnt),
                backgroundColor: data.map(d => ({
                    'Critical': C.red, 'High': C.amber, 'Medium': C.blue, 'Low': C.slate
                }[d.name] || C.blue)),
                borderRadius: 8, barThickness: 38
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
})();

/* 4. Department Performance */
(function() {
    const data = <?= json_encode($deptPerf) ?>;
    if (!data.length || !document.getElementById('deptChart')) return;

    new Chart(document.getElementById('deptChart'), {
        type: 'bar',
        data: {
            labels: data.map(d => d.name),
            datasets: [
                {
                    label: 'Completed', data: data.map(d => d.completed),
                    backgroundColor: C.green, borderRadius: 6, stack: 'a'
                },
                {
                    label: 'Overdue', data: data.map(d => d.overdue),
                    backgroundColor: C.red, borderRadius: 6, stack: 'a'
                },
                {
                    label: 'Other', data: data.map(d => d.total - d.completed - d.overdue),
                    backgroundColor: '#cbd5e1', borderRadius: 6, stack: 'a'
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } },
            scales: {
                y: { beginAtZero: true, stacked: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { stacked: true, grid: { display: false } }
            }
        }
    });
})();

/* 5. Login Trend */
(function() {
    const data = <?= json_encode($loginTrend) ?>;
    if (!data.length || !document.getElementById('loginTrendChart')) return;

    new Chart(document.getElementById('loginTrendChart'), {
        type: 'bar',
        data: {
            labels: data.map(d => {
                const dt = new Date(d.d);
                return dt.getDate() + ' ' + dt.toLocaleString('en', { month: 'short' });
            }),
            datasets: [
                {
                    label: 'Success', data: data.map(d => d.ok),
                    backgroundColor: C.green, borderRadius: 5, barThickness: 'flex'
                },
                {
                    label: 'Failed', data: data.map(d => d.fail),
                    backgroundColor: C.red, borderRadius: 5, barThickness: 'flex'
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } },
            scales: {
                y: { beginAtZero: true, stacked: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { stacked: true, grid: { display: false } }
            }
        }
    });
})();

/* 6. Attendance */
(function() {
    const data = <?= json_encode($attendanceBreak) ?>;
    if (!data.length || !document.getElementById('attendanceChart')) return;

    const colorMap = {
        'present': C.green,
        'late': C.amber,
        'absent': C.red,
        'leave': C.purple,
        'half_day': C.cyan
    };

    new Chart(document.getElementById('attendanceChart'), {
        type: 'doughnut',
        data: {
            labels: data.map(d => d.status.charAt(0).toUpperCase() + d.status.slice(1)),
            datasets: [{
                data: data.map(d => d.cnt),
                backgroundColor: data.map(d => colorMap[d.status] || C.slate),
                borderWidth: 0, hoverOffset: 10
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } }
        }
    });
})();

/* 7. Monthly Trend */
(function() {
    const data = <?= json_encode($monthlyTrend) ?>;
    if (!data.length || !document.getElementById('monthlyChart')) return;

    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: data.map(d => d.m),
            datasets: [
                {
                    label: 'Created', data: data.map(d => d.created),
                    borderColor: C.blue, backgroundColor: 'rgba(37,99,235,0.1)',
                    fill: true, tension: 0.4, borderWidth: 2.5
                },
                {
                    label: 'Completed', data: data.map(d => d.completed),
                    borderColor: C.green, backgroundColor: 'rgba(16,185,129,0.1)',
                    fill: true, tension: 0.4, borderWidth: 2.5
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
})();

/* 8. Peak Hours */
(function() {
    const raw = <?= json_encode($peakHours) ?>;
    if (!raw.length || !document.getElementById('peakHoursChart')) return;

    const hoursMap = {};
    raw.forEach(d => hoursMap[parseInt(d.hr)] = parseInt(d.cnt));
    const labels = [];
    const counts = [];
    for (let h = 0; h < 24; h++) {
        labels.push(h.toString().padStart(2, '0') + ':00');
        counts.push(hoursMap[h] || 0);
    }

    new Chart(document.getElementById('peakHoursChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                data: counts,
                backgroundColor: counts.map(c => {
                    const max = Math.max(...counts);
                    if (c === 0) return '#f1f5f9';
                    if (c / max > 0.7) return C.red;
                    if (c / max > 0.4) return C.amber;
                    return C.blue;
                }),
                borderRadius: 5,
                barPercentage: 0.85
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { font: { size: 9 } } }
            }
        }
    });
})();

/* ============================================================
   LIVE REFRESH TOGGLE
   ============================================================ */
(function() {
    const btn = document.getElementById('refreshBtn');
    if (!btn) return;

    let intervalId = null;
    const KEY = 'analytics_live_refresh';

    function enable() {
        btn.classList.add('active');
        intervalId = setInterval(() => {
            // preserve scroll
            const scrollY = window.scrollY;
            location.href = location.pathname + location.search;
        }, 60000);
        localStorage.setItem(KEY, '1');
    }

    function disable() {
        btn.classList.remove('active');
        if (intervalId) clearInterval(intervalId);
        intervalId = null;
        localStorage.setItem(KEY, '0');
    }

    btn.addEventListener('click', function() {
        if (btn.classList.contains('active')) disable();
        else enable();
    });

    // Auto-enable if previously enabled
    if (localStorage.getItem(KEY) === '1') enable();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
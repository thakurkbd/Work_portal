<?php
/**
 * Attendance Report v3.0 — Advanced Analytics
 * - Multiple report types (Summary, Daily, Department, Late, Absent)
 * - Date range filters with quick presets
 * - Department & employee filters
 * - Charts (trend, distribution, heatmap)
 * - CSV export per report
 * - Print-friendly
 * - Column-safe queries
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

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
$aCols = getTableColumns($pdo, 'attendance');
$uCols = getTableColumns($pdo, 'users');
function hasCol($cols, $name) { return isset($cols[$name]); }

$hasLateMinutes  = hasCol($aCols, 'late_minutes');
$hasWorkingHours = hasCol($aCols, 'working_hours');
$hasOvertime     = hasCol($aCols, 'overtime_hours');
$hasEmployeeCode = hasCol($uCols, 'employee_code');
$hasDeptId       = hasCol($uCols, 'department_id');

// ============================================================
// FILTERS
// ============================================================
$today = date('Y-m-d');

$reportType = $_GET['type'] ?? 'summary';
$validTypes = ['summary', 'daily', 'dept', 'late', 'absent'];
if (!in_array($reportType, $validTypes)) $reportType = 'summary';

$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo   = $_GET['to'] ?? $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo))   $dateTo = $today;

// Swap if range reversed
if ($dateFrom > $dateTo) { $tmp = $dateFrom; $dateFrom = $dateTo; $dateTo = $tmp; }

$deptId     = (int)($_GET['dept'] ?? 0);
$employeeId = (int)($_GET['employee'] ?? 0);
$statusF    = $_GET['status'] ?? '';

// ============================================================
// BASE WHERE
// ============================================================
$baseWhere = ["a.attendance_date BETWEEN ? AND ?"];
$baseParams = [$dateFrom, $dateTo];

if ($deptId && $hasDeptId) {
    $baseWhere[] = "u.department_id = ?";
    $baseParams[] = $deptId;
}
if ($employeeId) {
    $baseWhere[] = "u.id = ?";
    $baseParams[] = $employeeId;
}
if ($statusF) {
    $baseWhere[] = "a.status = ?";
    $baseParams[] = $statusF;
}

$baseWhereClause = implode(' AND ', $baseWhere);

// ============================================================
// DATE RANGE INFO
// ============================================================
$fromTs = strtotime($dateFrom);
$toTs   = strtotime($dateTo);
$dayCount = (int)round(($toTs - $fromTs) / 86400) + 1;

// ============================================================
// LOOKUPS
// ============================================================
$departments = [];
if ($hasDeptId) {
    try {
        $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
    } catch (Exception $e) {}
}

$employees = [];
try {
    $sql = "SELECT id, full_name";
    if ($hasEmployeeCode) $sql .= ", employee_code";
    $sql .= " FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name LIMIT 500";
    $employees = $pdo->query($sql)->fetchAll();
} catch (Exception $e) {}

// ============================================================
// QUICK STATS (KPIs)
// ============================================================
$kpi = [
    'total_records' => 0,
    'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0,
    'wfh' => 0, 'half_day' => 0, 'holiday' => 0,
    'total_hours' => 0, 'total_late_min' => 0, 'total_ot' => 0,
    'unique_employees' => 0, 'working_days' => 0,
];

try {
    $hoursExpr = $hasWorkingHours ? "COALESCE(SUM(a.working_hours),0)" : "0";
    $lateExpr  = $hasLateMinutes ? "COALESCE(SUM(a.late_minutes),0)" : "0";
    $otExpr    = $hasOvertime ? "COALESCE(SUM(a.overtime_hours),0)" : "0";

    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_records,
            SUM(CASE WHEN a.status IN ('present') THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent,
            SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) AS `leave`,
            SUM(CASE WHEN a.status = 'wfh' THEN 1 ELSE 0 END) AS wfh,
            SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) AS half_day,
            SUM(CASE WHEN a.status = 'holiday' THEN 1 ELSE 0 END) AS holiday,
            $hoursExpr AS total_hours,
            $lateExpr AS total_late_min,
            $otExpr AS total_ot,
            COUNT(DISTINCT a.user_id) AS unique_employees,
            COUNT(DISTINCT a.attendance_date) AS working_days
        FROM attendance a
        INNER JOIN users u ON a.user_id = u.id
        WHERE $baseWhereClause
    ");
    $stmt->execute($baseParams);
    $row = $stmt->fetch();
    if ($row) $kpi = array_merge($kpi, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {
    error_log('attendance-report KPI error: ' . $e->getMessage());
}

$totalMarked = $kpi['present'] + $kpi['late'] + $kpi['absent'] + $kpi['leave'] + $kpi['wfh'] + $kpi['half_day'];
$presentCount = $kpi['present'] + $kpi['late'] + $kpi['wfh'];
$attendanceRate = $totalMarked > 0 ? round(($presentCount / $totalMarked) * 100, 1) : 0;
$avgHoursPerDay = $kpi['working_days'] > 0 ? round($kpi['total_hours'] / max(1, $kpi['unique_employees']), 1) : 0;

// ============================================================
// REPORT DATA — per type
// ============================================================

// 1. SUMMARY — per employee
$summaryRows = [];
if ($reportType === 'summary') {
    try {
        $hoursExpr = $hasWorkingHours ? "COALESCE(SUM(a.working_hours),0)" : "0";
        $lateExpr  = $hasLateMinutes ? "COALESCE(SUM(a.late_minutes),0)" : "0";

        $stmt = $pdo->prepare("
            SELECT 
                u.id, u.full_name, u.avatar, u.designation,
                " . ($hasEmployeeCode ? "u.employee_code," : "") . "
                " . ($hasDeptId ? "d.name AS dept_name," : "NULL AS dept_name,") . "
                COUNT(a.id) AS total_days,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS present,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent,
                SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) AS `leave`,
                SUM(CASE WHEN a.status = 'wfh' THEN 1 ELSE 0 END) AS wfh,
                SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) AS half_day,
                $hoursExpr AS total_hours,
                $lateExpr AS late_minutes
            FROM users u
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date BETWEEN ? AND ?
            " . ($hasDeptId ? "LEFT JOIN departments d ON u.department_id = d.id" : "") . "
            WHERE u.is_active = 1 AND u.deleted_at IS NULL
            " . ($deptId && $hasDeptId ? "AND u.department_id = ?" : "") . "
            " . ($employeeId ? "AND u.id = ?" : "") . "
            GROUP BY u.id" . ($hasDeptId ? ", d.name" : "") . "
            HAVING COUNT(a.id) > 0
            ORDER BY present DESC, total_hours DESC
            LIMIT 500
        ");
        $params = [$dateFrom, $dateTo];
        if ($deptId && $hasDeptId) $params[] = $deptId;
        if ($employeeId) $params[] = $employeeId;
        $stmt->execute($params);
        $summaryRows = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log('Summary error: ' . $e->getMessage());
    }
}

// 2. DAILY — per date
$dailyRows = [];
if ($reportType === 'daily') {
    try {
        $hoursExpr = $hasWorkingHours ? "COALESCE(SUM(a.working_hours),0)" : "0";
        $stmt = $pdo->prepare("
            SELECT 
                a.attendance_date,
                COUNT(a.id) AS total,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS present,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent,
                SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) AS `leave`,
                SUM(CASE WHEN a.status = 'wfh' THEN 1 ELSE 0 END) AS wfh,
                $hoursExpr AS total_hours
            FROM attendance a
            INNER JOIN users u ON a.user_id = u.id
            WHERE $baseWhereClause
            GROUP BY a.attendance_date
            ORDER BY a.attendance_date ASC
        ");
        $stmt->execute($baseParams);
        $dailyRows = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// 3. DEPARTMENT
$deptRows = [];
if ($reportType === 'dept' && $hasDeptId) {
    try {
        $hoursExpr = $hasWorkingHours ? "COALESCE(SUM(a.working_hours),0)" : "0";
        $lateExpr  = $hasLateMinutes ? "COALESCE(SUM(a.late_minutes),0)" : "0";
        $stmt = $pdo->prepare("
            SELECT 
                d.id, d.name AS dept_name,
                COUNT(DISTINCT u.id) AS total_employees,
                COUNT(a.id) AS total_records,
                SUM(CASE WHEN a.status IN ('present','late','wfh') THEN 1 ELSE 0 END) AS present,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent,
                SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) AS `leave`,
                $hoursExpr AS total_hours,
                $lateExpr AS late_minutes
            FROM departments d
            LEFT JOIN users u ON u.department_id = d.id AND u.is_active = 1 AND u.deleted_at IS NULL
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date BETWEEN ? AND ?
            WHERE d.is_active = 1
            GROUP BY d.id
            ORDER BY present DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        $deptRows = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// 4. LATE
$lateRows = [];
if ($reportType === 'late') {
    try {
        $lateExpr = $hasLateMinutes ? "COALESCE(a.late_minutes,0)" : "0";
        $stmt = $pdo->prepare("
            SELECT 
                a.attendance_date, a.check_in, a.check_out, a.status,
                u.id AS user_id, u.full_name, u.avatar, u.designation
                " . ($hasEmployeeCode ? ", u.employee_code" : "") . "
                " . ($hasDeptId ? ", d.name AS dept_name" : ", NULL AS dept_name") . "
                " . ($hasLateMinutes ? ", a.late_minutes" : ", 0 AS late_minutes") . "
                " . ($hasWorkingHours ? ", a.working_hours" : ", 0 AS working_hours") . "
            FROM attendance a
            INNER JOIN users u ON a.user_id = u.id
            " . ($hasDeptId ? "LEFT JOIN departments d ON u.department_id = d.id" : "") . "
            WHERE a.status = 'late' AND $baseWhereClause
            ORDER BY a.attendance_date DESC, late_minutes DESC
            LIMIT 500
        ");
        $stmt->execute($baseParams);
        $lateRows = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// 5. ABSENT
$absentRows = [];
if ($reportType === 'absent') {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                a.attendance_date, a.status,
                u.id AS user_id, u.full_name, u.avatar, u.designation
                " . ($hasEmployeeCode ? ", u.employee_code" : "") . "
                " . ($hasDeptId ? ", d.name AS dept_name" : ", NULL AS dept_name") . "
            FROM attendance a
            INNER JOIN users u ON a.user_id = u.id
            " . ($hasDeptId ? "LEFT JOIN departments d ON u.department_id = d.id" : "") . "
            WHERE a.status = 'absent' AND $baseWhereClause
            ORDER BY a.attendance_date DESC
            LIMIT 500
        ");
        $stmt->execute($baseParams);
        $absentRows = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// CHART DATA
// ============================================================

// Daily trend (used in multiple reports)
$chartTrend = [];
try {
    $hoursExpr = $hasWorkingHours ? "COALESCE(SUM(a.working_hours),0)" : "0";
    $stmt = $pdo->prepare("
        SELECT 
            a.attendance_date,
            SUM(CASE WHEN a.status IN ('present','late','wfh') THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late,
            $hoursExpr AS hours
        FROM attendance a
        INNER JOIN users u ON a.user_id = u.id
        WHERE $baseWhereClause
        GROUP BY a.attendance_date
        ORDER BY a.attendance_date ASC
    ");
    $stmt->execute($baseParams);
    $chartTrend = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    $filename = 'attendance_' . $reportType . '_' . $dateFrom . '_to_' . $dateTo . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');

    if ($reportType === 'summary') {
        fputcsv($out, ['Employee', 'Code', 'Department', 'Present', 'Late', 'Absent', 'Leave', 'WFH', 'Half Day', 'Total Days', 'Hours', 'Late Min']);
        foreach ($summaryRows as $r) {
            fputcsv($out, [
                $r['full_name'], $r['employee_code'] ?? '', $r['dept_name'] ?? '',
                $r['present'], $r['late'], $r['absent'], $r['leave'], $r['wfh'], $r['half_day'],
                $r['total_days'], number_format((float)$r['total_hours'], 2), (int)$r['late_minutes']
            ]);
        }
    } elseif ($reportType === 'daily') {
        fputcsv($out, ['Date', 'Total', 'Present', 'Late', 'Absent', 'Leave', 'WFH', 'Hours']);
        foreach ($dailyRows as $r) {
            fputcsv($out, [
                $r['attendance_date'], $r['total'], $r['present'], $r['late'],
                $r['absent'], $r['leave'], $r['wfh'], number_format((float)$r['total_hours'], 2)
            ]);
        }
    } elseif ($reportType === 'dept') {
        fputcsv($out, ['Department', 'Employees', 'Records', 'Present', 'Late', 'Absent', 'Leave', 'Hours', 'Late Min']);
        foreach ($deptRows as $r) {
            fputcsv($out, [
                $r['dept_name'], $r['total_employees'], $r['total_records'],
                $r['present'], $r['late'], $r['absent'], $r['leave'],
                number_format((float)$r['total_hours'], 2), (int)$r['late_minutes']
            ]);
        }
    } elseif ($reportType === 'late') {
        fputcsv($out, ['Date', 'Employee', 'Code', 'Department', 'Check In', 'Check Out', 'Late (min)', 'Hours']);
        foreach ($lateRows as $r) {
            fputcsv($out, [
                $r['attendance_date'], $r['full_name'], $r['employee_code'] ?? '', $r['dept_name'] ?? '',
                !empty($r['check_in']) ? date('h:i A', strtotime($r['check_in'])) : '',
                !empty($r['check_out']) ? date('h:i A', strtotime($r['check_out'])) : '',
                (int)$r['late_minutes'], number_format((float)$r['working_hours'], 2)
            ]);
        }
    } elseif ($reportType === 'absent') {
        fputcsv($out, ['Date', 'Employee', 'Code', 'Department', 'Status']);
        foreach ($absentRows as $r) {
            fputcsv($out, [
                $r['attendance_date'], $r['full_name'], $r['employee_code'] ?? '', $r['dept_name'] ?? '', $r['status']
            ]);
        }
    }
    fclose($out);
    exit;
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance-report.css">

<div class="ar-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="ar-hero">
        <div class="ar-hero-inner">
            <div>
                <h1>📊 Attendance Report</h1>
                <p>Comprehensive attendance analytics and insights</p>
                <div class="ar-hero-meta">
                    <span class="ar-hero-chip">
                        <i class="bi bi-calendar-range"></i>
                        <?= date('d M Y', $fromTs) ?> — <?= date('d M Y', $toTs) ?>
                    </span>
                    <span class="ar-hero-chip">
                        <i class="bi bi-calendar-check"></i>
                        <?= $dayCount ?> day<?= $dayCount != 1 ? 's' : '' ?>
                    </span>
                    <?php if ($deptId && $hasDeptId): 
                        $deptName = '';
                        foreach ($departments as $d) if ((int)$d['id'] === $deptId) $deptName = $d['name'];
                    ?>
                        <span class="ar-hero-chip">
                            <i class="bi bi-building"></i>
                            <?= e($deptName) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="ar-hero-actions">
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" 
                   class="ar-hero-btn">
                    <i class="bi bi-download"></i> Export CSV
                </a>
                <button type="button" class="ar-hero-btn primary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>

    <!-- FILTER PANEL -->
    <form method="GET" class="ar-filter">
        <input type="hidden" name="type" value="<?= e($reportType) ?>">

        <div class="ar-filter-grid">
            <div class="ar-field">
                <label><i class="bi bi-calendar-event"></i> From Date</label>
                <input type="date" name="from" value="<?= e($dateFrom) ?>" max="<?= e($today) ?>">
            </div>
            <div class="ar-field">
                <label><i class="bi bi-calendar-check"></i> To Date</label>
                <input type="date" name="to" value="<?= e($dateTo) ?>" max="<?= e($today) ?>">
            </div>

            <?php if ($hasDeptId && !empty($departments)): ?>
            <div class="ar-field">
                <label><i class="bi bi-building"></i> Department</label>
                <select name="dept">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $deptId==$d['id']?'selected':'' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if ($reportType !== 'dept'): ?>
            <div class="ar-field">
                <label><i class="bi bi-person"></i> Employee</label>
                <select name="employee">
                    <option value="">All Employees</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>" <?= $employeeId==$emp['id']?'selected':'' ?>>
                            <?= e($emp['full_name']) ?><?= !empty($emp['employee_code']) ? ' (' . e($emp['employee_code']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if (in_array($reportType, ['summary', 'late', 'absent'])): ?>
            <div class="ar-field">
                <label><i class="bi bi-flag"></i> Status</label>
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="present" <?= $statusF==='present'?'selected':'' ?>>Present</option>
                    <option value="late" <?= $statusF==='late'?'selected':'' ?>>Late</option>
                    <option value="absent" <?= $statusF==='absent'?'selected':'' ?>>Absent</option>
                    <option value="leave" <?= $statusF==='leave'?'selected':'' ?>>Leave</option>
                    <option value="wfh" <?= $statusF==='wfh'?'selected':'' ?>>WFH</option>
                    <option value="half_day" <?= $statusF==='half_day'?'selected':'' ?>>Half Day</option>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick presets -->
        <div class="ar-presets">
            <span style="font-size:11px;font-weight:800;color:#94a3b8;align-self:center;margin-right:6px;text-transform:uppercase;letter-spacing:0.5px;">
                Quick:
            </span>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => $today, 'to' => $today])) ?>" 
               class="ar-preset <?= $dateFrom === $today && $dateTo === $today ? 'active' : '' ?>">
                Today
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => date('Y-m-d', strtotime('-6 days')), 'to' => $today])) ?>" 
               class="ar-preset <?= $dateFrom === date('Y-m-d', strtotime('-6 days')) && $dateTo === $today ? 'active' : '' ?>">
                Last 7 Days
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => date('Y-m-d', strtotime('-29 days')), 'to' => $today])) ?>" 
               class="ar-preset <?= $dateFrom === date('Y-m-d', strtotime('-29 days')) && $dateTo === $today ? 'active' : '' ?>">
                Last 30 Days
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => date('Y-m-01'), 'to' => date('Y-m-t')])) ?>" 
               class="ar-preset <?= $dateFrom === date('Y-m-01') && $dateTo === date('Y-m-t') ? 'active' : '' ?>">
                This Month
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => date('Y-m-01', strtotime('-1 month')), 'to' => date('Y-m-t', strtotime('-1 month'))])) ?>" 
               class="ar-preset">
                Last Month
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['from' => date('Y-01-01'), 'to' => date('Y-12-31')])) ?>" 
               class="ar-preset">
                This Year
            </a>
        </div>

        <div class="ar-filter-actions">
            <a href="attendance-report.php" class="ar-btn ghost">
                <i class="bi bi-x-lg"></i> Reset
            </a>
            <button type="submit" class="ar-btn primary">
                <i class="bi bi-funnel-fill"></i> Apply Filters
            </button>
        </div>
    </form>

    <!-- REPORT TYPE TABS -->
    <div class="ar-tabs">
        <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'summary'])) ?>" 
           class="ar-tab <?= $reportType === 'summary' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Employee Summary
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'daily'])) ?>" 
           class="ar-tab <?= $reportType === 'daily' ? 'active' : '' ?>">
            <i class="bi bi-calendar3"></i> Daily Breakdown
        </a>
        <?php if ($hasDeptId): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'dept'])) ?>" 
           class="ar-tab <?= $reportType === 'dept' ? 'active' : '' ?>">
            <i class="bi bi-building"></i> Department-wise
        </a>
        <?php endif; ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'late'])) ?>" 
           class="ar-tab <?= $reportType === 'late' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Late Arrivals
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'absent'])) ?>" 
           class="ar-tab <?= $reportType === 'absent' ? 'active' : '' ?>">
            <i class="bi bi-person-x-fill"></i> Absences
        </a>
    </div>

    <!-- KPI CARDS -->
    <div class="ar-kpi-grid">
        <div class="ar-kpi" style="--ar-c:#2563EB;--ar-bg:#eff6ff;">
            <div class="ar-kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="ar-kpi-val"><?= number_format($kpi['unique_employees']) ?></div>
            <div class="ar-kpi-lbl">Employees</div>
            <div class="ar-kpi-sub"><?= $kpi['total_records'] ?> records</div>
        </div>

        <div class="ar-kpi" style="--ar-c:#10b981;--ar-bg:#d1fae5;">
            <div class="ar-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
            <div class="ar-kpi-val"><?= number_format($kpi['present'] + $kpi['late'] + $kpi['wfh']) ?></div>
            <div class="ar-kpi-lbl">Present Days</div>
            <div class="ar-kpi-sub"><?= $attendanceRate ?>% attendance</div>
        </div>

        <div class="ar-kpi" style="--ar-c:#f59e0b;--ar-bg:#fef3c7;">
            <div class="ar-kpi-icon"><i class="bi bi-clock-history"></i></div>
            <div class="ar-kpi-val"><?= number_format($kpi['late']) ?></div>
            <div class="ar-kpi-lbl">Late Arrivals</div>
            <div class="ar-kpi-sub">
                <?php if ($hasLateMinutes): ?>
                    <?= number_format((int)$kpi['total_late_min']) ?> min total
                <?php else: ?>
                    Total count
                <?php endif; ?>
            </div>
        </div>

        <div class="ar-kpi" style="--ar-c:#dc2626;--ar-bg:#fee2e2;">
            <div class="ar-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
            <div class="ar-kpi-val"><?= number_format($kpi['absent']) ?></div>
            <div class="ar-kpi-lbl">Absences</div>
            <div class="ar-kpi-sub"><?= $kpi['leave'] ?> leaves</div>
        </div>

        <div class="ar-kpi" style="--ar-c:#8b5cf6;--ar-bg:#ede9fe;">
            <div class="ar-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="ar-kpi-val"><?= number_format((float)$kpi['total_hours'], 0) ?>h</div>
            <div class="ar-kpi-lbl">Total Hours</div>
            <div class="ar-kpi-sub">
                <?php if ($hasOvertime && (float)$kpi['total_ot'] > 0): ?>
                    +<?= number_format((float)$kpi['total_ot'], 1) ?>h OT
                <?php else: ?>
                    <?= $kpi['working_days'] ?> days
                <?php endif; ?>
            </div>
        </div>

        <div class="ar-kpi" style="--ar-c:#14b8a6;--ar-bg:#ccfbf1;">
            <div class="ar-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="ar-kpi-val"><?= $attendanceRate ?>%</div>
            <div class="ar-kpi-lbl">Attendance Rate</div>
            <div class="ar-progress">
                <div class="ar-progress-fill <?= $attendanceRate >= 90 ? 'green' : ($attendanceRate >= 75 ? 'amber' : 'red') ?>" 
                     style="width:<?= $attendanceRate ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- CHARTS -->
    <?php if (!empty($chartTrend)): ?>
    <div class="ar-charts-row">
        <div class="ar-card">
            <div class="ar-card-head">
                <h5 class="ar-card-title">
                    <i class="bi bi-graph-up"></i> Attendance Trend
                </h5>
            </div>
            <div class="ar-card-body">
                <div class="ar-chart-box">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>

        <div class="ar-card">
            <div class="ar-card-head">
                <h5 class="ar-card-title">
                    <i class="bi bi-pie-chart-fill"></i> Status Distribution
                </h5>
            </div>
            <div class="ar-card-body">
                <div class="ar-chart-box small">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================
         REPORT CONTENT — switches by type
         ============================================================ -->

    <?php if ($reportType === 'summary'): ?>

        <!-- SUMMARY REPORT -->
        <div class="ar-table-wrap">
            <div style="overflow-x:auto;">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">Leave</th>
                            <th class="text-center">WFH</th>
                            <th class="text-center">Total</th>
                            <th>Hours</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($summaryRows)): ?>
                        <tr>
                            <td colspan="11">
                                <div class="ar-empty">
                                    <i class="bi bi-inbox"></i>
                                    <h5>No data found</h5>
                                    <p>Try adjusting filters or date range</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($summaryRows as $i => $r): 
                        $totalDays = max(1, (int)$r['total_days']);
                        $presentish = (int)$r['present'] + (int)$r['late'] + (int)$r['wfh'];
                        $rate = round(($presentish / $totalDays) * 100);
                        $rateClass = $rate >= 90 ? 'green' : ($rate >= 75 ? 'amber' : 'red');
                    ?>
                        <tr>
                            <td><strong style="color:#94a3b8;"><?= $i + 1 ?></strong></td>
                            <td>
                                <div class="ar-emp-cell">
                                    <img src="<?= e(get_avatar_url($r['avatar'], $r['full_name'])) ?>" alt="">
                                    <div>
                                        <div class="ar-emp-name"><?= e($r['full_name']) ?></div>
                                        <?php if (!empty($r['employee_code'])): ?>
                                            <div class="ar-emp-code"><?= e($r['employee_code']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($r['dept_name'] ?? '—') ?></small></td>
                            <td class="text-center"><span class="ar-badge green"><?= (int)$r['present'] ?></span></td>
                            <td class="text-center"><span class="ar-badge amber"><?= (int)$r['late'] ?></span></td>
                            <td class="text-center"><span class="ar-badge red"><?= (int)$r['absent'] ?></span></td>
                            <td class="text-center"><span class="ar-badge purple"><?= (int)$r['leave'] ?></span></td>
                            <td class="text-center"><span class="ar-badge blue"><?= (int)$r['wfh'] ?></span></td>
                            <td class="text-center"><strong><?= (int)$r['total_days'] ?></strong></td>
                            <td><strong style="color:#2563EB;"><?= number_format((float)$r['total_hours'], 1) ?>h</strong></td>
                            <td class="ar-rate-cell">
                                <div class="ar-rate-num">
                                    <span><?= $rate ?>%</span>
                                    <span class="pct"><?= $presentish ?>/<?= $totalDays ?></span>
                                </div>
                                <div class="ar-progress">
                                    <div class="ar-progress-fill <?= $rateClass ?>" style="width:<?= $rate ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($reportType === 'daily'): ?>

        <!-- DAILY REPORT -->
        <div class="ar-table-wrap">
            <div style="overflow-x:auto;">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">Leave</th>
                            <th class="text-center">WFH</th>
                            <th class="text-center">Total</th>
                            <th>Hours</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($dailyRows)): ?>
                        <tr>
                            <td colspan="10">
                                <div class="ar-empty">
                                    <i class="bi bi-inbox"></i>
                                    <h5>No data found</h5>
                                    <p>Try adjusting filters or date range</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($dailyRows as $r): 
                        $total = max(1, (int)$r['total']);
                        $presentish = (int)$r['present'] + (int)$r['late'] + (int)$r['wfh'];
                        $rate = round(($presentish / $total) * 100);
                        $rateClass = $rate >= 90 ? 'green' : ($rate >= 75 ? 'amber' : 'red');
                        $isWeekend = (int)date('N', strtotime($r['attendance_date'])) >= 6;
                    ?>
                        <tr>
                            <td>
                                <strong style="font-size:13px;">
                                    <?= date('d M Y', strtotime($r['attendance_date'])) ?>
                                </strong>
                            </td>
                            <td>
                                <small class="<?= $isWeekend ? 'text-danger' : 'text-muted' ?>">
                                    <?= date('l', strtotime($r['attendance_date'])) ?>
                                </small>
                            </td>
                            <td class="text-center"><span class="ar-badge green"><?= (int)$r['present'] ?></span></td>
                            <td class="text-center"><span class="ar-badge amber"><?= (int)$r['late'] ?></span></td>
                            <td class="text-center"><span class="ar-badge red"><?= (int)$r['absent'] ?></span></td>
                            <td class="text-center"><span class="ar-badge purple"><?= (int)$r['leave'] ?></span></td>
                            <td class="text-center"><span class="ar-badge blue"><?= (int)$r['wfh'] ?></span></td>
                            <td class="text-center"><strong><?= (int)$r['total'] ?></strong></td>
                            <td><strong style="color:#2563EB;"><?= number_format((float)$r['total_hours'], 1) ?>h</strong></td>
                            <td class="ar-rate-cell">
                                <div class="ar-rate-num">
                                    <span><?= $rate ?>%</span>
                                    <span class="pct"><?= $presentish ?>/<?= $total ?></span>
                                </div>
                                <div class="ar-progress">
                                    <div class="ar-progress-fill <?= $rateClass ?>" style="width:<?= $rate ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($reportType === 'dept'): ?>

        <!-- DEPARTMENT REPORT -->
        <div class="ar-table-wrap">
            <div style="overflow-x:auto;">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>
                            <th>Department</th>
                            <th class="text-center">Employees</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">Leave</th>
                            <th>Total Hours</th>
                            <th>Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($deptRows)): ?>
                        <tr>
                            <td colspan="9">
                                <div class="ar-empty">
                                    <i class="bi bi-inbox"></i>
                                    <h5>No data found</h5>
                                    <p>No departments with attendance records</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($deptRows as $i => $r): 
                        $total = max(1, (int)$r['total_records']);
                        $presentish = (int)$r['present'];
                        $rate = round(($presentish / $total) * 100);
                        $rateClass = $rate >= 90 ? 'green' : ($rate >= 75 ? 'amber' : 'red');
                    ?>
                        <tr>
                            <td><strong style="color:#94a3b8;"><?= $i + 1 ?></strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;color:#2563EB;display:flex;align-items:center;justify-content:center;font-size:16px;">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <strong><?= e($r['dept_name']) ?></strong>
                                </div>
                            </td>
                            <td class="text-center"><strong><?= (int)$r['total_employees'] ?></strong></td>
                            <td class="text-center"><span class="ar-badge green"><?= (int)$r['present'] ?></span></td>
                            <td class="text-center"><span class="ar-badge amber"><?= (int)$r['late'] ?></span></td>
                            <td class="text-center"><span class="ar-badge red"><?= (int)$r['absent'] ?></span></td>
                            <td class="text-center"><span class="ar-badge purple"><?= (int)$r['leave'] ?></span></td>
                            <td><strong style="color:#2563EB;"><?= number_format((float)$r['total_hours'], 1) ?>h</strong></td>
                            <td class="ar-rate-cell">
                                <div class="ar-rate-num">
                                    <span><?= $rate ?>%</span>
                                    <span class="pct"><?= $presentish ?>/<?= $total ?></span>
                                </div>
                                <div class="ar-progress">
                                    <div class="ar-progress-fill <?= $rateClass ?>" style="width:<?= $rate ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($reportType === 'late'): ?>

        <!-- LATE ARRIVALS REPORT -->
        <div class="ar-table-wrap">
            <div style="overflow-x:auto;">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <?php if ($hasLateMinutes): ?><th class="text-center">Late</th><?php endif; ?>
                            <?php if ($hasWorkingHours): ?><th>Hours</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($lateRows)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="ar-empty">
                                    <i class="bi bi-check-circle"></i>
                                    <h5>Great!</h5>
                                    <p>No late arrivals in this period</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($lateRows as $r): 
                        $lateMin = (int)($r['late_minutes'] ?? 0);
                        $lateClass = $lateMin > 60 ? 'red' : ($lateMin > 30 ? 'amber' : 'gray');
                    ?>
                        <tr>
                            <td>
                                <strong style="font-size:12.5px;">
                                    <?= date('d M Y', strtotime($r['attendance_date'])) ?>
                                </strong>
                                <br>
                                <small class="text-muted"><?= date('l', strtotime($r['attendance_date'])) ?></small>
                            </td>
                            <td>
                                <div class="ar-emp-cell">
                                    <img src="<?= e(get_avatar_url($r['avatar'], $r['full_name'])) ?>" alt="">
                                    <div>
                                        <div class="ar-emp-name"><?= e($r['full_name']) ?></div>
                                        <?php if (!empty($r['employee_code'])): ?>
                                            <div class="ar-emp-code"><?= e($r['employee_code']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($r['dept_name'] ?? '—') ?></small></td>
                            <td>
                                <span style="font-family:monospace;font-weight:800;color:#d97706;font-size:12.5px;">
                                    <?= !empty($r['check_in']) ? date('h:i A', strtotime($r['check_in'])) : '—' ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-family:monospace;font-size:12.5px;color:#64748b;">
                                    <?= !empty($r['check_out']) ? date('h:i A', strtotime($r['check_out'])) : '—' ?>
                                </span>
                            </td>
                            <?php if ($hasLateMinutes): ?>
                            <td class="text-center">
                                <span class="ar-badge <?= $lateClass ?>">
                                    <?= $lateMin ?> min
                                </span>
                            </td>
                            <?php endif; ?>
                            <?php if ($hasWorkingHours): ?>
                            <td>
                                <strong style="color:#059669;">
                                    <?= number_format((float)$r['working_hours'], 1) ?>h
                                </strong>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($reportType === 'absent'): ?>

        <!-- ABSENCES REPORT -->
        <div class="ar-table-wrap">
            <div style="overflow-x:auto;">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($absentRows)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="ar-empty">
                                    <i class="bi bi-emoji-smile"></i>
                                    <h5>Perfect attendance!</h5>
                                    <p>No absences in this period</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($absentRows as $r): ?>
                        <tr>
                            <td>
                                <strong style="font-size:12.5px;">
                                    <?= date('d M Y', strtotime($r['attendance_date'])) ?>
                                </strong>
                                <br>
                                <small class="text-muted"><?= date('l', strtotime($r['attendance_date'])) ?></small>
                            </td>
                            <td>
                                <div class="ar-emp-cell">
                                    <img src="<?= e(get_avatar_url($r['avatar'], $r['full_name'])) ?>" alt="">
                                    <div>
                                        <div class="ar-emp-name"><?= e($r['full_name']) ?></div>
                                        <?php if (!empty($r['employee_code'])): ?>
                                            <div class="ar-emp-code"><?= e($r['employee_code']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($r['dept_name'] ?? '—') ?></small></td>
                            <td class="text-center">
                                <span class="ar-badge red">Absent</span>
                            </td>
                            <td class="text-end">
                                <a href="all-attendance.php?date=<?= e($r['attendance_date']) ?>&q=<?= urlencode($r['full_name']) ?>" 
                                   class="ar-btn ghost" style="padding:6px 12px;font-size:11.5px;">
                                    <i class="bi bi-pencil-square"></i> Mark
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>

<script>
/* ============================================================
   ATTENDANCE REPORT SCRIPT
   ============================================================ */
<?php if (!empty($chartTrend)): ?>
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    // Trend Chart
    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas) {
        const trendData = <?= json_encode($chartTrend) ?>;
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendData.map(d => {
                    const dt = new Date(d.attendance_date + 'T12:00:00');
                    return dt.getDate() + ' ' + dt.toLocaleString('en', { month: 'short' });
                }),
                datasets: [
                    {
                        label: 'Present',
                        data: trendData.map(d => d.present),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16,185,129,0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Late',
                        data: trendData.map(d => d.late),
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245,158,11,0.08)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Absent',
                        data: trendData.map(d => d.absent),
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239,68,68,0.08)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkipPadding: 20 }
                    }
                }
            }
        });
    }

    // Status Chart
    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Late', 'Absent', 'Leave', 'WFH'],
                datasets: [{
                    data: [
                        <?= (int)$kpi['present'] ?>,
                        <?= (int)$kpi['late'] ?>,
                        <?= (int)$kpi['absent'] ?>,
                        <?= (int)$kpi['leave'] ?>,
                        <?= (int)$kpi['wfh'] ?>
                    ],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#0ea5e9'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 14, boxWidth: 10, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                                return `${ctx.label}: ${ctx.parsed} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
}
<?php endif; ?>

/* Keyboard shortcut: / to focus first filter input */
document.addEventListener('keydown', function(e) {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) {
        e.preventDefault();
        document.querySelector('.ar-filter input[type="date"]')?.focus();
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
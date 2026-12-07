<?php
/**
 * My Attendance v3.0 — Modern Advanced
 * - Monthly calendar + yearly heatmap
 * - Day detail modal
 * - Charts, CSV export, print
 * - Column-safe queries
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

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
function hasCol($cols, $name) { return isset($cols[$name]); }
$hasLateMinutes = hasCol($aCols, 'late_minutes');
$hasOvertime = hasCol($aCols, 'overtime_hours');
$hasWorkingHours = hasCol($aCols, 'working_hours');

$userId = (int)$_SESSION['user_id'];

// ============================================================
// FILTERS
// ============================================================
$month = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$year  = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));
$view  = $_GET['view'] ?? 'month';
if (!in_array($view, ['month', 'year'])) $view = 'month';

$monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];

// ============================================================
// FETCH MONTH DATA
// ============================================================
$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startWeekday = (int)date('N', $firstDay);

// Attendance records
$records = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM attendance 
        WHERE user_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ?
        ORDER BY attendance_date
    ");
    $stmt->execute([$userId, $month, $year]);
    foreach ($stmt->fetchAll() as $r) {
        $records[(int)date('j', strtotime($r['attendance_date']))] = $r;
    }
} catch (Exception $e) {}

// Holidays
$holidays = [];
if (tableExists($pdo, 'holidays')) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM holidays WHERE MONTH(holiday_date) = ? AND YEAR(holiday_date) = ?");
        $stmt->execute([$month, $year]);
        foreach ($stmt->fetchAll() as $h) {
            $holidays[(int)date('j', strtotime($h['holiday_date']))] = $h;
        }
    } catch (Exception $e) {}
}

// Leave days
$leaveDays = [];
if (tableExists($pdo, 'leave_requests') && tableExists($pdo, 'leave_types')) {
    try {
        $stmt = $pdo->prepare("
            SELECT lr.*, lt.name AS leave_name, lt.color
            FROM leave_requests lr
            JOIN leave_types lt ON lr.leave_type_id = lt.id
            WHERE lr.user_id = ? AND lr.status = 'approved'
              AND ((MONTH(lr.from_date) = ? AND YEAR(lr.from_date) = ?) 
                OR (MONTH(lr.to_date) = ? AND YEAR(lr.to_date) = ?))
        ");
        $stmt->execute([$userId, $month, $year, $month, $year]);
        foreach ($stmt->fetchAll() as $lr) {
            $start = strtotime($lr['from_date']);
            $end = strtotime($lr['to_date']);
            for ($d = $start; $d <= $end; $d += 86400) {
                if (date('n', $d) == $month && date('Y', $d) == $year) {
                    $leaveDays[(int)date('j', $d)] = $lr;
                }
            }
        }
    } catch (Exception $e) {}
}

// ============================================================
// MONTH STATS
// ============================================================
$stats = ['present' => 0, 'absent' => 0, 'late' => 0, 'total_hours' => 0, 'overtime' => 0, 'late_minutes' => 0, 'half_day' => 0, 'wfh' => 0];
try {
    $sql = "SELECT 
        SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) AS half_day,
        SUM(CASE WHEN status = 'wfh' THEN 1 ELSE 0 END) AS wfh";
    if ($hasWorkingHours) $sql .= ", COALESCE(SUM(working_hours), 0) AS total_hours";
    if ($hasOvertime) $sql .= ", COALESCE(SUM(overtime_hours), 0) AS overtime";
    if ($hasLateMinutes) $sql .= ", COALESCE(SUM(late_minutes), 0) AS late_minutes";
    $sql .= " FROM attendance WHERE user_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $month, $year]);
    $row = $stmt->fetch();
    if ($row) $stats = array_merge($stats, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {}

// ============================================================
// WORKING DAYS IN MONTH
// ============================================================
$workingDays = 0;
$today = date('Y-m-d');
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dateStr = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($d, 2, '0', STR_PAD_LEFT);
    $dow = (int)date('N', strtotime($dateStr));
    if ($dow >= 6) continue;
    if (isset($holidays[$d])) continue;
    if ($dateStr > $today) continue;
    $workingDays++;
}

$attendanceRate = $workingDays > 0 ? round(($stats['present'] / $workingDays) * 100) : 0;

// ============================================================
// STREAK (consecutive present days)
// ============================================================
$streak = 0;
try {
    $stmt = $pdo->prepare("
        SELECT attendance_date, status 
        FROM attendance 
        WHERE user_id = ? AND attendance_date <= ?
        ORDER BY attendance_date DESC 
        LIMIT 90
    ");
    $stmt->execute([$userId, $today]);
    $recentRecs = $stmt->fetchAll();

    $expectedDate = strtotime($today);
    if (empty($recentRecs) || $recentRecs[0]['attendance_date'] !== $today) {
        $expectedDate = strtotime('-1 day');
    }

    foreach ($recentRecs as $r) {
        $recDate = strtotime($r['attendance_date']);
        $dow = (int)date('N', $recDate);
        if ($dow >= 6) continue;
        if ($recDate > $expectedDate) continue;

        if (abs($recDate - $expectedDate) < 86400) {
            if (in_array($r['status'], ['present', 'late', 'wfh'])) {
                $streak++;
                $expectedDate = strtotime('-1 day', $expectedDate);
                while ((int)date('N', $expectedDate) >= 6) {
                    $expectedDate = strtotime('-1 day', $expectedDate);
                }
            } else {
                break;
            }
        }
    }
} catch (Exception $e) {}

// ============================================================
// YEAR HEATMAP (365 days)
// ============================================================
$yearData = [];
if ($view === 'year') {
    try {
        $stmt = $pdo->prepare("
            SELECT attendance_date, status, working_hours 
            FROM attendance 
            WHERE user_id = ? AND YEAR(attendance_date) = ?
        ");
        $stmt->execute([$userId, $year]);
        foreach ($stmt->fetchAll() as $r) {
            $yearData[$r['attendance_date']] = $r;
        }
    } catch (Exception $e) {}
}

// ============================================================
// CHART DATA — Daily hours for the month
// ============================================================
$chartLabels = [];
$chartHours = [];
$chartLate = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $rec = $records[$d] ?? null;
    $chartLabels[] = $d;
    $chartHours[] = $rec && $hasWorkingHours ? round((float)$rec['working_hours'], 1) : 0;
    $chartLate[] = $rec && $hasLateMinutes ? (int)$rec['late_minutes'] : 0;
}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="my_attendance_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Day', 'Check In', 'Check Out', 'Hours', 'Overtime', 'Late Min', 'Status', 'Notes']);

    ksort($records);
    foreach ($records as $day => $r) {
        fputcsv($out, [
            $r['attendance_date'],
            date('l', strtotime($r['attendance_date'])),
            !empty($r['check_in']) ? date('h:i A', strtotime($r['check_in'])) : '',
            !empty($r['check_out']) ? date('h:i A', strtotime($r['check_out'])) : '',
            $hasWorkingHours ? number_format((float)$r['working_hours'], 2) : '',
            $hasOvertime ? number_format((float)$r['overtime_hours'], 2) : '',
            $hasLateMinutes ? (int)$r['late_minutes'] : '',
            $r['status'] ?? '',
            $r['notes'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ============================================================
// NAVIGATION HELPERS
// ============================================================
$prevMonth = $month == 1 ? 12 : $month - 1;
$prevYear = $month == 1 ? $year - 1 : $year;
$nextMonth = $month == 12 ? 1 : $month + 1;
$nextYear = $month == 12 ? $year + 1 : $year;

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/my-attendance.css">

<div class="ma-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="ma-hero">
        <div class="ma-hero-inner">
            <div>
                <h1>📅 My Attendance</h1>
                <p>Track your attendance, working hours and performance</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <div class="ma-view-toggle">
                    <a href="?month=<?= $month ?>&year=<?= $year ?>&view=month" 
                       class="<?= $view==='month'?'active':'' ?>">
                        <i class="bi bi-calendar3"></i> Month
                    </a>
                    <a href="?month=<?= $month ?>&year=<?= $year ?>&view=year" 
                       class="<?= $view==='year'?'active':'' ?>">
                        <i class="bi bi-grid-3x3-gap-fill"></i> Year
                    </a>
                </div>

                <div class="ma-month-nav">
                    <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>&view=<?= $view ?>" class="ma-month-btn">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <div class="ma-month-label"><?= $monthNames[$month] ?> <?= $year ?></div>
                    <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>&view=<?= $view ?>" class="ma-month-btn">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         KPI GRID
         ============================================================ -->
    <div class="ma-kpi-grid">
        <div class="ma-kpi" style="--ma-c:#10b981;--ma-bg:#d1fae5;">
            <div class="ma-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
            <div class="ma-kpi-val"><?= (int)$stats['present'] ?></div>
            <div class="ma-kpi-lbl">Present Days</div>
            <div class="ma-kpi-sub">of <?= $workingDays ?> working days</div>
        </div>

        <div class="ma-kpi" style="--ma-c:#f59e0b;--ma-bg:#fef3c7;">
            <div class="ma-kpi-icon"><i class="bi bi-clock-history"></i></div>
            <div class="ma-kpi-val"><?= (int)$stats['late'] ?></div>
            <div class="ma-kpi-lbl">Late Arrivals</div>
            <div class="ma-kpi-sub">
                <?php if ($hasLateMinutes): ?>
                    <?= (int)$stats['late_minutes'] ?> min total
                <?php else: ?>
                    This month
                <?php endif; ?>
            </div>
        </div>

        <div class="ma-kpi" style="--ma-c:#dc2626;--ma-bg:#fee2e2;">
            <div class="ma-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
            <div class="ma-kpi-val"><?= (int)$stats['absent'] ?></div>
            <div class="ma-kpi-lbl">Absent</div>
            <div class="ma-kpi-sub">This month</div>
        </div>

        <div class="ma-kpi" style="--ma-c:#2563EB;--ma-bg:#eff6ff;">
            <div class="ma-kpi-icon"><i class="bi bi-clock-fill"></i></div>
            <div class="ma-kpi-val">
                <?= number_format((float)$stats['total_hours'], 1) ?><span style="font-size:14px;">h</span>
            </div>
            <div class="ma-kpi-lbl">Total Hours</div>
            <div class="ma-kpi-sub">
                <?php if ($hasOvertime && (float)$stats['overtime'] > 0): ?>
                    + <?= number_format((float)$stats['overtime'], 1) ?>h OT
                <?php else: ?>
                    This month
                <?php endif; ?>
            </div>
        </div>

        <div class="ma-kpi" style="--ma-c:#8b5cf6;--ma-bg:#ede9fe;">
            <div class="ma-kpi-icon"><i class="bi bi-fire"></i></div>
            <div class="ma-kpi-val"><?= (int)$streak ?></div>
            <div class="ma-kpi-lbl">Day Streak</div>
            <div class="ma-kpi-sub">Consecutive present</div>
        </div>

        <div class="ma-kpi" style="--ma-c:#14b8a6;--ma-bg:#ccfbf1;">
            <div class="ma-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="ma-kpi-val"><?= $attendanceRate ?><span style="font-size:14px;">%</span></div>
            <div class="ma-kpi-lbl">Attendance Rate</div>
            <div class="ma-rate-bar">
                <div class="ma-rate-track">
                    <div class="ma-rate-fill" 
                         style="width:<?= $attendanceRate ?>%;background:<?= $attendanceRate >= 90 ? '#10b981' : ($attendanceRate >= 75 ? '#f59e0b' : '#dc2626') ?>;"></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($view === 'month'): ?>

    <!-- ============================================================
         CALENDAR
         ============================================================ -->
    <div class="ma-card">
        <div class="ma-card-head">
            <h5 class="ma-card-title">
                <i class="bi bi-calendar3"></i> <?= $monthNames[$month] ?> <?= $year ?>
            </h5>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="?month=<?= $month ?>&year=<?= $year ?>&view=<?= $view ?>&export=csv" 
                   class="ma-btn">
                    <i class="bi bi-download"></i> Export CSV
                </a>
                <button type="button" class="ma-btn" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
        <div class="ma-card-body">

            <!-- Legend -->
            <div class="ma-legend" style="margin-bottom:18px;">
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#10b981;"></span> Present</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#f59e0b;"></span> Late</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#ef4444;"></span> Absent</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#8b5cf6;"></span> Leave</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#6366f1;"></span> Holiday</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#e2e8f0;"></span> Weekend</span>
            </div>

            <!-- Calendar grid -->
            <div class="ma-cal-grid">
                <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                    <div class="ma-cal-head"><?= $d ?></div>
                <?php endforeach; ?>

                <?php
                for ($i = 1; $i < $startWeekday; $i++) {
                    echo '<div class="ma-cal-cell empty"></div>';
                }

                for ($day = 1; $day <= $daysInMonth; $day++):
                    $currentDate = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                    $weekday = (int)date('N', strtotime($currentDate));
                    $isToday = $currentDate === date('Y-m-d');
                    $isWeekend = $weekday >= 6;
                    $isFuture = $currentDate > $today;
                    $rec = $records[$day] ?? null;
                    $holiday = $holidays[$day] ?? null;
                    $leave = $leaveDays[$day] ?? null;

                    $cls = '';
                    $statusText = '';
                    $hoursText = '';

                    if ($holiday) {
                        $cls = 'holiday';
                        $statusText = 'Holiday';
                    } elseif ($leave) {
                        $cls = 'leave';
                        $statusText = $leave['leave_name'] ?? 'Leave';
                    } elseif ($rec) {
                        $cls = $rec['status'] ?? 'present';
                        $statusText = str_replace('_', ' ', $rec['status'] ?? '');
                        if ($hasWorkingHours && (float)($rec['working_hours'] ?? 0) > 0) {
                            $hoursText = number_format((float)$rec['working_hours'], 1) . 'h';
                        }
                    } elseif ($isWeekend) {
                        $cls = 'weekend';
                        $statusText = 'Weekend';
                    } elseif ($isFuture) {
                        $statusText = '';
                    } else {
                        $cls = 'absent';
                        $statusText = 'Absent';
                    }

                    // Data for modal
                    $dataJson = json_encode([
                        'date' => $currentDate,
                        'status' => $cls,
                        'statusText' => $statusText,
                        'check_in' => $rec['check_in'] ?? null,
                        'check_out' => $rec['check_out'] ?? null,
                        'hours' => $hasWorkingHours ? ($rec['working_hours'] ?? 0) : 0,
                        'overtime' => $hasOvertime ? ($rec['overtime_hours'] ?? 0) : 0,
                        'late_min' => $hasLateMinutes ? ($rec['late_minutes'] ?? 0) : 0,
                        'notes' => $rec['notes'] ?? '',
                        'holiday' => $holiday['name'] ?? null,
                        'leave' => $leave['leave_name'] ?? null,
                    ], JSON_UNESCAPED_UNICODE);
                ?>
                    <div class="ma-cal-cell <?= $cls ?> <?= $isToday ? 'today' : '' ?>" 
                         data-day="<?= $dataJson ?>"
                         title="<?= e($statusText) ?><?= $hoursText ? ' — ' . $hoursText : '' ?>">
                        <div class="ma-cal-day"><?= $day ?></div>
                        <?php if ($statusText): ?>
                            <div class="ma-cal-status"><?= e(mb_substr($statusText, 0, 12)) ?></div>
                        <?php endif; ?>
                        <?php if ($hoursText): ?>
                            <div class="ma-cal-hours"><?= $hoursText ?></div>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         CHART
         ============================================================ -->
    <div class="ma-card">
        <div class="ma-card-head">
            <h5 class="ma-card-title">
                <i class="bi bi-bar-chart-fill"></i> Daily Working Hours — <?= $monthNames[$month] ?>
            </h5>
        </div>
        <div class="ma-card-body">
            <div class="ma-chart-box">
                <canvas id="hoursChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ============================================================
         DETAIL TABLE
         ============================================================ -->
    <div class="ma-card">
        <div class="ma-card-head">
            <h5 class="ma-card-title">
                <i class="bi bi-list-ul"></i> Detailed Records
            </h5>
        </div>
        <div class="ma-card-body no-pad">
            <div style="overflow-x:auto;">
                <table class="ma-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <?php if ($hasLateMinutes): ?><th>Late</th><?php endif; ?>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($records) && empty($leaveDays)): ?>
                        <tr>
                            <td colspan="<?= $hasLateMinutes ? 7 : 6 ?>">
                                <div class="ma-empty">
                                    <i class="bi bi-inbox"></i>
                                    <p>No records for this month</p>
                                </div>
                            </td>
                        </tr>
                    <?php else:
                        ksort($records);
                        foreach ($records as $day => $r):
                            $statusKey = $r['status'] ?? 'present';
                    ?>
                        <tr>
                            <td>
                                <strong style="font-size:12.5px;"><?= date('d M Y', strtotime($r['attendance_date'])) ?></strong>
                            </td>
                            <td><small><?= date('l', strtotime($r['attendance_date'])) ?></small></td>
                            <td>
                                <?php if (!empty($r['check_in'])): ?>
                                    <span style="font-family:monospace;font-weight:700;font-size:12.5px;<?= $statusKey === 'late' ? 'color:#d97706;' : '' ?>">
                                        <?= date('h:i A', strtotime($r['check_in'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($r['check_out'])): ?>
                                    <span style="font-family:monospace;font-weight:700;font-size:12.5px;">
                                        <?= date('h:i A', strtotime($r['check_out'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasWorkingHours && (float)($r['working_hours'] ?? 0) > 0): ?>
                                    <strong style="color:#059669;font-size:12.5px;">
                                        <?= number_format((float)$r['working_hours'], 1) ?>h
                                    </strong>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($hasLateMinutes): ?>
                            <td>
                                <?php if ((int)($r['late_minutes'] ?? 0) > 0): ?>
                                    <span style="color:#dc2626;font-weight:800;font-size:12px;">
                                        <?= (int)$r['late_minutes'] ?> min
                                    </span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="ma-badge <?= e($statusKey) ?>">
                                    <?= ucfirst(str_replace('_', ' ', $statusKey)) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php else: // YEAR VIEW ?>

    <!-- ============================================================
         YEAR HEATMAP
         ============================================================ -->
    <div class="ma-card">
        <div class="ma-card-head">
            <h5 class="ma-card-title">
                <i class="bi bi-grid-3x3-gap-fill"></i> Year Overview — <?= $year ?>
            </h5>
            <a href="?month=<?= $month ?>&year=<?= $year ?>&view=year&export=csv" class="ma-btn">
                <i class="bi bi-download"></i> Export
            </a>
        </div>
        <div class="ma-card-body">

            <div class="ma-legend" style="margin-bottom:18px;">
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#10b981;"></span> Present</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#f59e0b;"></span> Late</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#ef4444;"></span> Absent</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#8b5cf6;"></span> Leave</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#6366f1;"></span> Holiday</span>
                <span class="ma-legend-item"><span class="ma-legend-dot" style="background:#e2e8f0;"></span> Weekend</span>
            </div>

            <div class="ma-heatmap-wrap">
                <div class="ma-heatmap-months">
                    <?php for ($m = 1; $m <= 12; $m++): 
                        $mStart = mktime(0, 0, 0, $m, 1, $year);
                        $daysInM = (int)date('t', $mStart);
                        $startDow = (int)date('N', $mStart);
                    ?>
                        <div class="ma-heatmap-month">
                            <div class="ma-heatmap-month-label"><?= substr($monthNames[$m], 0, 3) ?></div>
                            <div class="ma-heatmap-days">
                                <?php 
                                // Pad start
                                for ($i = 1; $i < $startDow; $i++) {
                                    echo '<div class="ma-heat-cell empty"></div>';
                                }
                                for ($day = 1; $day <= $daysInM; $day++):
                                    $dateStr = "$year-" . str_pad($m, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                                    $dow = (int)date('N', strtotime($dateStr));
                                    $isFuture = $dateStr > $today;
                                    $rec = $yearData[$dateStr] ?? null;
                                    $isHoliday = false;
                                    $isLeave = false;

                                    // Check holidays (fetch once per month)
                                    static $holCache = [];
                                    if (!isset($holCache[$m])) {
                                        $holCache[$m] = [];
                                        if (tableExists($pdo, 'holidays')) {
                                            try {
                                                $hs = $pdo->prepare("SELECT holiday_date FROM holidays WHERE MONTH(holiday_date) = ? AND YEAR(holiday_date) = ?");
                                                $hs->execute([$m, $year]);
                                                foreach ($hs->fetchAll(PDO::FETCH_COLUMN) as $hd) {
                                                    $holCache[$m][$hd] = true;
                                                }
                                            } catch (Exception $e) {}
                                        }
                                    }
                                    $isHoliday = isset($holCache[$m][$dateStr]);

                                    $cls = '';
                                    if ($isHoliday) $cls = 'holiday';
                                    elseif ($rec) $cls = $rec['status'] ?? 'present';
                                    elseif ($dow >= 6) $cls = 'weekend';
                                    elseif ($isFuture) $cls = 'future';

                                    $title = date('d M Y', strtotime($dateStr));
                                    if ($rec) {
                                        $title .= ' — ' . ucfirst($rec['status']);
                                        if ($hasWorkingHours && (float)($rec['working_hours'] ?? 0) > 0) {
                                            $title .= ' (' . number_format((float)$rec['working_hours'], 1) . 'h)';
                                        }
                                    } elseif ($isHoliday) {
                                        $title .= ' — Holiday';
                                    } elseif ($dow >= 6) {
                                        $title .= ' — Weekend';
                                    }
                                ?>
                                    <div class="ma-heat-cell <?= $cls ?>" title="<?= e($title) ?>"></div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Year stats summary -->
            <?php 
            // Aggregate year stats
            $yearStats = ['present' => 0, 'absent' => 0, 'late' => 0, 'hours' => 0];
            foreach ($yearData as $r) {
                $st = $r['status'] ?? 'present';
                if (in_array($st, ['present', 'wfh'])) $yearStats['present']++;
                elseif ($st === 'late') { $yearStats['present']++; $yearStats['late']++; }
                elseif ($st === 'absent') $yearStats['absent']++;
                if ($hasWorkingHours) $yearStats['hours'] += (float)($r['working_hours'] ?? 0);
            }
            ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:20px;padding-top:20px;border-top:1px dashed #f1f5f9;">
                <div>
                    <div style="font-size:22px;font-weight:900;color:#059669;"><?= $yearStats['present'] ?></div>
                    <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-top:2px;">Days Present</div>
                </div>
                <div>
                    <div style="font-size:22px;font-weight:900;color:#dc2626;"><?= $yearStats['absent'] ?></div>
                    <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-top:2px;">Days Absent</div>
                </div>
                <div>
                    <div style="font-size:22px;font-weight:900;color:#f59e0b;"><?= $yearStats['late'] ?></div>
                    <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-top:2px;">Late Marks</div>
                </div>
                <div>
                    <div style="font-size:22px;font-weight:900;color:#2563EB;"><?= number_format($yearStats['hours'], 0) ?>h</div>
                    <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-top:2px;">Total Hours</div>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     DAY DETAIL MODAL
     ============================================================ -->
<div class="ma-modal-overlay" id="dayModal">
    <div class="ma-modal">
        <div class="ma-modal-head">
            <h5 class="ma-modal-title" id="dayModalTitle">
                <i class="bi bi-calendar-day"></i> Day Details
            </h5>
            <button type="button" class="ma-modal-close" onclick="closeDayModal()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="ma-modal-body" id="dayModalBody">
            <!-- filled by JS -->
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="ma-toast" id="maToast"></div>

<script>
/* ============================================================
   MY ATTENDANCE SCRIPT
   ============================================================ */

/* Day Click → Modal */
document.querySelectorAll('.ma-cal-cell:not(.empty)').forEach(cell => {
    cell.addEventListener('click', function() {
        try {
            const data = JSON.parse(this.dataset.day);
            openDayModal(data);
        } catch(e) {}
    });
});

function openDayModal(data) {
    const title = document.getElementById('dayModalTitle');
    const body = document.getElementById('dayModalBody');

    const dateObj = new Date(data.date + 'T12:00:00');
    title.innerHTML = `<i class="bi bi-calendar-day"></i> ${dateObj.toLocaleDateString('en-GB', { 
        weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' 
    })}`;

    const statusBadges = {
        'present': { cls: 'present', icon: 'check-circle-fill', label: 'Present' },
        'late': { cls: 'late', icon: 'clock-history', label: 'Late' },
        'absent': { cls: 'absent', icon: 'x-circle-fill', label: 'Absent' },
        'half_day': { cls: 'half_day', icon: 'circle-half', label: 'Half Day' },
        'leave': { cls: 'leave', icon: 'airplane-fill', label: 'Leave' },
        'holiday': { cls: 'holiday', icon: 'star-fill', label: 'Holiday' },
        'weekend': { cls: 'weekend', icon: 'calendar-x', label: 'Weekend' },
        'wfh': { cls: 'wfh', icon: 'house-fill', label: 'WFH' }
    };
    const sb = statusBadges[data.status] || statusBadges.present;

    function fmtTime(t) {
        if (!t) return '—';
        try {
            const d = new Date('1970-01-01T' + t);
            return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        } catch { return t; }
    }

    body.innerHTML = `
        <div style="display:flex;justify-content:center;margin-bottom:16px;">
            <span class="ma-badge ${sb.cls}" style="font-size:13px;padding:6px 16px;">
                <i class="bi bi-${sb.icon}"></i> ${sb.label}
            </span>
        </div>

        ${data.holiday ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Holiday</span>
            <span class="ma-detail-val">${escHtml(data.holiday)}</span>
        </div>` : ''}

        ${data.leave ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Leave Type</span>
            <span class="ma-detail-val">${escHtml(data.leave)}</span>
        </div>` : ''}

        ${data.check_in ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Check In</span>
            <span class="ma-detail-val" style="font-family:monospace;">
                <i class="bi bi-box-arrow-in-right" style="color:#10b981;"></i>
                ${fmtTime(data.check_in)}
            </span>
        </div>` : ''}

        ${data.check_out ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Check Out</span>
            <span class="ma-detail-val" style="font-family:monospace;">
                <i class="bi bi-box-arrow-right" style="color:#dc2626;"></i>
                ${fmtTime(data.check_out)}
            </span>
        </div>` : ''}

        ${data.hours > 0 ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Working Hours</span>
            <span class="ma-detail-val" style="color:#059669;font-size:15px;">
                ${data.hours.toFixed(2)}h
            </span>
        </div>` : ''}

        ${data.overtime > 0 ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Overtime</span>
            <span class="ma-detail-val" style="color:#8b5cf6;font-weight:900;">
                +${data.overtime.toFixed(2)}h
            </span>
        </div>` : ''}

        ${data.late_min > 0 ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Late By</span>
            <span class="ma-detail-val" style="color:#dc2626;font-weight:900;">
                ${data.late_min} minutes
            </span>
        </div>` : ''}

        ${data.notes ? `
        <div class="ma-detail-row">
            <span class="ma-detail-lbl">Notes</span>
            <span class="ma-detail-val" style="font-size:12.5px;font-weight:600;">${escHtml(data.notes)}</span>
        </div>` : ''}
    `;

    document.getElementById('dayModal').classList.add('show');
}

function closeDayModal() {
    document.getElementById('dayModal').classList.remove('show');
}

document.getElementById('dayModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDayModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDayModal();
});

function escHtml(s) {
    if (s == null) return '';
    return String(s).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

/* Chart */
<?php if ($view === 'month'): ?>
(function() {
    const canvas = document.getElementById('hoursChart');
    if (!canvas || typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    const hours = <?= json_encode($chartHours) ?>;
    const late = <?= json_encode($chartLate) ?>;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Hours',
                data: hours,
                backgroundColor: hours.map(h => {
                    if (h === 0) return '#e2e8f0';
                    if (h >= 9) return '#10b981';
                    if (h >= 6) return '#2563EB';
                    if (h >= 3) return '#f59e0b';
                    return '#dc2626';
                }),
                borderRadius: 6,
                barPercentage: 0.7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: (items) => 'Day ' + items[0].label,
                        label: (ctx) => {
                            const i = ctx.dataIndex;
                            const lines = [`Hours: ${hours[i]}h`];
                            if (late[i] > 0) lines.push(`Late: ${late[i]} min`);
                            return lines;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => v + 'h', precision: 0 },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10 } }
                }
            }
        }
    });
})();
<?php endif; ?>

/* Keyboard nav */
document.addEventListener('keydown', function(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (e.ctrlKey || e.metaKey) return;
    if (e.key === 'ArrowLeft') {
        location.href = '?month=<?= $prevMonth ?>&year=<?= $prevYear ?>&view=<?= $view ?>';
    }
    if (e.key === 'ArrowRight') {
        location.href = '?month=<?= $nextMonth ?>&year=<?= $nextYear ?>&view=<?= $view ?>';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
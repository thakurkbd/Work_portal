<?php
/**
 * Attendance v3.0 — Modern Advanced
 * - Live timer + real-time clock
 * - KPI cards, heatmap, charts
 * - Regularization + quick leave
 * - Column-safe queries
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$today = date('Y-m-d');
$now = new DateTime();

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

// ============================================================
// TODAY'S ATTENDANCE
// ============================================================
$todayAtt = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND attendance_date = ?");
    $stmt->execute([$userId, $today]);
    $todayAtt = $stmt->fetch();
} catch (Exception $e) {}

$action = 'checkin';
$checkInTime = null;
$elapsedSeconds = 0;
$expectedEnd = null;

if ($todayAtt && !empty($todayAtt['check_in']) && empty($todayAtt['check_out'])) {
    $action = 'checkout';
    $checkInTime = $todayAtt['check_in'];
    $elapsedSeconds = time() - strtotime($checkInTime);
} elseif ($todayAtt && !empty($todayAtt['check_out'])) {
    $action = 'done';
}

// ============================================================
// LATE DETECTION (office start time = 09:30)
// ============================================================
$officeStart = '09:30:00';
$officeStartTs = strtotime($today . ' ' . $officeStart);
$isLate = false;
$lateMinutes = 0;
if ($action === 'checkin') {
    $currentTs = time();
    $isLate = $currentTs > $officeStartTs;
    if ($isLate) $lateMinutes = (int)(($currentTs - $officeStartTs) / 60);
} elseif ($checkInTime && strtotime($checkInTime) > $officeStartTs) {
    $isLate = true;
    $lateMinutes = (int)((strtotime($checkInTime) - $officeStartTs) / 60);
}

// ============================================================
// MONTH STATS
// ============================================================
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$monthStats = ['present' => 0, 'late' => 0, 'absent' => 0, 'half_day' => 0, 'total_hours' => 0, 'overtime' => 0, 'total_days' => 0];

try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_days,
            SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN status='late' THEN 1 ELSE 0 END) AS late,
            SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) AS absent,
            SUM(CASE WHEN status='half_day' THEN 1 ELSE 0 END) AS half_day,
            COALESCE(SUM(working_hours), 0) AS total_hours,
            COALESCE(SUM(overtime_hours), 0) AS overtime
        FROM attendance
        WHERE user_id = ? AND attendance_date BETWEEN ? AND ?
    ");
    $stmt->execute([$userId, $monthStart, $monthEnd]);
    $row = $stmt->fetch();
    if ($row) $monthStats = array_merge($monthStats, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {}

// ============================================================
// WEEK STATS
// ============================================================
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));
$weekStats = ['present' => 0, 'hours' => 0];
try {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS present,
            COALESCE(SUM(working_hours), 0) AS hours
        FROM attendance
        WHERE user_id = ? AND attendance_date BETWEEN ? AND ?
    ");
    $stmt->execute([$userId, $weekStart, $weekEnd]);
    $row = $stmt->fetch();
    if ($row) $weekStats = array_merge($weekStats, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {}

// ============================================================
// ATTENDANCE STREAK (consecutive present days)
// ============================================================
$streak = 0;
try {
    $stmt = $pdo->prepare("
        SELECT attendance_date, status 
        FROM attendance 
        WHERE user_id = ? AND attendance_date <= ?
        ORDER BY attendance_date DESC 
        LIMIT 60
    ");
    $stmt->execute([$userId, $today]);
    $records = $stmt->fetchAll();

    $expectedDate = strtotime($today);
    // If today not yet marked, start from yesterday
    if (empty($records) || $records[0]['attendance_date'] !== $today) {
        $expectedDate = strtotime('-1 day');
    }

    foreach ($records as $r) {
        $recDate = strtotime($r['attendance_date']);
        $dayOfWeek = (int)date('N', $recDate);

        // Skip weekends
        if ($dayOfWeek >= 6) continue;

        if ($recDate > $expectedDate) continue;

        if ($recDate === $expectedDate || abs($recDate - $expectedDate) < 86400) {
            if (in_array($r['status'], ['present', 'late'])) {
                $streak++;
                $expectedDate = strtotime('-1 day', $expectedDate);
                // Skip weekend back
                while ((int)date('N', $expectedDate) >= 6) {
                    $expectedDate = strtotime('-1 day', $expectedDate);
                }
            } else {
                break;
            }
        } else {
            break;
        }
    }
} catch (Exception $e) {}

// ============================================================
// RECENT ATTENDANCE
// ============================================================
$recent = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM attendance 
        WHERE user_id = ? 
        ORDER BY attendance_date DESC 
        LIMIT 30
    ");
    $stmt->execute([$userId]);
    $recent = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// WEEKLY HEATMAP DATA (last 28 days)
// ============================================================
$heatmapDays = [];
try {
    $stmt = $pdo->prepare("
        SELECT attendance_date, status, working_hours 
        FROM attendance 
        WHERE user_id = ? AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 28 DAY)
    ");
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $r) {
        $heatmapDays[$r['attendance_date']] = $r;
    }
} catch (Exception $e) {}

// ============================================================
// CHART DATA — last 7 days hours
// ============================================================
$chart7Days = [];
$chart7Labels = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart7Labels[] = date('D', strtotime($d));
    $chart7Days[] = isset($heatmapDays[$d]) ? (float)$heatmapDays[$d]['working_hours'] : 0;
}

// Monthly trend (last 6 months)
$monthlyTrend = [];
$monthlyLabels = [];
for ($i = 5; $i >= 0; $i--) {
    $mStart = date('Y-m-01', strtotime("-$i months"));
    $mEnd = date('Y-m-t', strtotime("-$i months"));
    $monthlyLabels[] = date('M', strtotime($mStart));

    try {
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(working_hours), 0) 
            FROM attendance 
            WHERE user_id = ? AND attendance_date BETWEEN ? AND ?
        ");
        $stmt->execute([$userId, $mStart, $mEnd]);
        $monthlyTrend[] = round((float)$stmt->fetchColumn(), 1);
    } catch (Exception $e) {
        $monthlyTrend[] = 0;
    }
}

// ============================================================
// LEAVE BALANCE
// ============================================================
$leaves = [];
$hasLeaveBalance = tableExists($pdo, 'leave_balance');
if ($hasLeaveBalance) {
    try {
        $stmt = $pdo->prepare("
            SELECT lb.*, lt.name, lt.code, lt.color
            FROM leave_balance lb
            JOIN leave_types lt ON lb.leave_type_id = lt.id
            WHERE lb.user_id = ? AND lb.year = ?
            ORDER BY lt.id
        ");
        $stmt->execute([$userId, date('Y')]);
        $leaves = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// PENDING LEAVES
// ============================================================
$pendingLeaves = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$userId]);
    $pendingLeaves = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// ============================================================
// MONTHLY CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . date('Y-m') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Day', 'Check In', 'Check Out', 'Hours', 'Overtime', 'Status', 'Notes']);

    try {
        $stmt = $pdo->prepare("
            SELECT * FROM attendance 
            WHERE user_id = ? AND attendance_date BETWEEN ? AND ?
            ORDER BY attendance_date DESC
        ");
        $stmt->execute([$userId, $monthStart, $monthEnd]);
        foreach ($stmt->fetchAll() as $r) {
            fputcsv($out, [
                $r['attendance_date'],
                date('l', strtotime($r['attendance_date'])),
                $r['check_in'] ? date('h:i A', strtotime($r['check_in'])) : '',
                $r['check_out'] ? date('h:i A', strtotime($r['check_out'])) : '',
                number_format((float)($r['working_hours'] ?? 0), 2),
                number_format((float)($r['overtime_hours'] ?? 0), 2),
                $r['status'] ?? '',
                $r['notes'] ?? ''
            ]);
        }
    } catch (Exception $e) {}
    fclose($out);
    exit;
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance.css">

<div class="att-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- ============================================================
         HERO + CHECK IN/OUT
         ============================================================ -->
    <div class="att-hero">
        <div class="att-hero-inner">
            <div>
                <div class="att-hero-date"><?= date('l, d F Y') ?></div>
                <h2 class="att-hero-day" id="liveDate">Today</h2>
                <div class="att-hero-clock" id="liveClock">
                    00:00:00<span class="ampm">AM</span>
                </div>
            </div>
            <div class="att-hero-status">
                <div class="att-hero-status-lbl">Status</div>
                <div class="att-hero-status-val">
                    <?php if ($action === 'checkin'): ?>
                        <i class="bi bi-circle-fill" style="font-size:8px;color:#fbbf24;"></i> Not Checked In
                    <?php elseif ($action === 'checkout'): ?>
                        <i class="bi bi-circle-fill" style="font-size:8px;color:#10b981;"></i> Working
                    <?php else: ?>
                        <i class="bi bi-circle-fill" style="font-size:8px;color:#3b82f6;"></i> Completed
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($action === 'checkout'): ?>
        <div class="att-timer">
            <div class="att-timer-lbl">Working Duration</div>
            <div class="att-timer-val" id="workTimer">
                00:00<span class="sec">:00</span>
            </div>
            <div class="att-timer-meta">
                <span><i class="bi bi-box-arrow-in-right"></i> In: <?= date('h:i A', strtotime($checkInTime)) ?></span>
                <span><i class="bi bi-clock"></i> Started <?= time_ago($checkInTime) ?></span>
                <?php if ($isLate): ?>
                    <span style="color:#fca5a5;"><i class="bi bi-exclamation-triangle-fill"></i> Late by <?= $lateMinutes ?> min</span>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($action === 'done'): ?>
        <div class="att-timer">
            <div class="att-timer-lbl">Total Working Hours Today</div>
            <div class="att-timer-val">
                <?= number_format((float)($todayAtt['working_hours'] ?? 0), 1) ?><span class="sec">h</span>
            </div>
            <div class="att-timer-meta">
                <span><i class="bi bi-box-arrow-in-right"></i> In: <?= $todayAtt['check_in'] ? date('h:i A', strtotime($todayAtt['check_in'])) : '—' ?></span>
                <span><i class="bi bi-box-arrow-right"></i> Out: <?= $todayAtt['check_out'] ? date('h:i A', strtotime($todayAtt['check_out'])) : '—' ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($action === 'checkin' && $isLate): ?>
        <div class="att-late-warning">
            <i class="bi bi-exclamation-triangle-fill" style="font-size:20px;"></i>
            <div>
                <div>You're running late by <strong><?= $lateMinutes ?> min</strong></div>
                <div style="font-size:11px;opacity:0.85;margin-top:2px;">Office hours start at 9:30 AM</div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($action === 'checkin'): ?>
            <button type="button" class="att-cta checkin" id="checkInBtn" onclick="doCheckIn()">
                <i class="bi bi-box-arrow-in-right" style="font-size:20px;"></i>
                Check In Now
            </button>
        <?php elseif ($action === 'checkout'): ?>
            <button type="button" class="att-cta checkout" id="checkOutBtn" onclick="doCheckOut()">
                <i class="bi bi-box-arrow-right" style="font-size:20px;"></i>
                Check Out & End Session
            </button>
        <?php else: ?>
            <button type="button" class="att-cta done" disabled>
                <i class="bi bi-check-circle-fill" style="font-size:20px;"></i>
                Great Work Today!
            </button>
        <?php endif; ?>
    </div>

    <!-- ============================================================
         KPI GRID
         ============================================================ -->
    <div class="att-kpi-grid">
        <div class="att-kpi" style="--att-c:#10b981;--att-bg:#d1fae5;">
            <div class="att-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
            <div class="att-kpi-val"><?= (int)$monthStats['present'] ?></div>
            <div class="att-kpi-lbl">Present (Month)</div>
            <div class="att-kpi-sub"><?= date('F Y') ?></div>
        </div>

        <div class="att-kpi" style="--att-c:#f59e0b;--att-bg:#fef3c7;">
            <div class="att-kpi-icon"><i class="bi bi-clock-history"></i></div>
            <div class="att-kpi-val"><?= (int)$monthStats['late'] ?></div>
            <div class="att-kpi-lbl">Late Marks</div>
            <div class="att-kpi-sub">This month</div>
        </div>

        <div class="att-kpi" style="--att-c:#dc2626;--att-bg:#fee2e2;">
            <div class="att-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
            <div class="att-kpi-val"><?= (int)$monthStats['absent'] ?></div>
            <div class="att-kpi-lbl">Absent</div>
            <div class="att-kpi-sub">This month</div>
        </div>

        <div class="att-kpi" style="--att-c:#2563EB;--att-bg:#eff6ff;">
            <div class="att-kpi-icon"><i class="bi bi-clock-fill"></i></div>
            <div class="att-kpi-val"><?= number_format((float)$monthStats['total_hours'], 1) ?><span style="font-size:14px;">h</span></div>
            <div class="att-kpi-lbl">Total Hours</div>
            <div class="att-kpi-sub">+ <?= number_format((float)$monthStats['overtime'], 1) ?>h OT</div>
        </div>

        <div class="att-kpi" style="--att-c:#8b5cf6;--att-bg:#ede9fe;">
            <div class="att-kpi-icon"><i class="bi bi-fire"></i></div>
            <div class="att-kpi-val"><?= (int)$streak ?></div>
            <div class="att-kpi-lbl">Day Streak</div>
            <div class="att-kpi-sub">Consecutive present</div>
        </div>

        <div class="att-kpi" style="--att-c:#14b8a6;--att-bg:#ccfbf1;">
            <div class="att-kpi-icon"><i class="bi bi-calendar-week"></i></div>
            <div class="att-kpi-val"><?= (int)$weekStats['present'] ?><span style="font-size:14px;">/5</span></div>
            <div class="att-kpi-lbl">This Week</div>
            <div class="att-kpi-sub"><?= number_format((float)$weekStats['hours'], 1) ?>h worked</div>
        </div>
    </div>

    <!-- ============================================================
         HEATMAP + CHART ROW
         ============================================================ -->
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-grid-3x3-gap-fill"></i> Attendance Heatmap — Last 28 Days
                    </h5>
                    <a href="?export=csv" class="btn btn-sm btn-light" style="font-size:12px;font-weight:700;">
                        <i class="bi bi-download"></i> Export
                    </a>
                </div>
                <div class="att-card-body">
                    <div class="heatmap-grid">
                        <?php 
                        for ($i = 27; $i >= 0; $i--):
                            $d = date('Y-m-d', strtotime("-$i days"));
                            $dayNum = date('j', strtotime($d));
                            $dow = (int)date('N', strtotime($d));
                            $rec = $heatmapDays[$d] ?? null;

                            $status = 'weekend';
                            if ($rec) {
                                $status = $rec['status'];
                            } elseif ($dow < 6) {
                                if ($d === $today) $status = 'pending';
                                else $status = 'absent';
                            }

                            $statusClass = in_array($status, ['present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'weekend', 'wfh']) 
                                ? 'status-' . $status 
                                : '';
                            $isToday = $d === $today;
                        ?>
                            <div class="heatmap-cell <?= $statusClass ?> <?= $isToday ? 'today' : '' ?>"
                                 title="<?= date('d M Y', strtotime($d)) ?> — <?= ucfirst($status) ?><?= $rec && $rec['working_hours'] ? ' (' . number_format((float)$rec['working_hours'], 1) . 'h)' : '' ?>">
                                <?= $dayNum ?>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <div class="heatmap-legend">
                        <span class="heatmap-legend-item"><span class="heatmap-legend-dot" style="background:#10b981;"></span> Present</span>
                        <span class="heatmap-legend-item"><span class="heatmap-legend-dot" style="background:#f59e0b;"></span> Late</span>
                        <span class="heatmap-legend-item"><span class="heatmap-legend-dot" style="background:#ef4444;"></span> Absent</span>
                        <span class="heatmap-legend-item"><span class="heatmap-legend-dot" style="background:#8b5cf6;"></span> Leave</span>
                        <span class="heatmap-legend-item"><span class="heatmap-legend-dot" style="background:#cbd5e1;"></span> Weekend</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-bar-chart-fill"></i> This Week's Hours
                    </h5>
                </div>
                <div class="att-card-body">
                    <div class="chart-box">
                        <canvas id="weekChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MONTHLY TREND + LEAVE BALANCE
         ============================================================ -->
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-graph-up"></i> Monthly Trend — Last 6 Months
                    </h5>
                </div>
                <div class="att-card-body">
                    <div class="chart-box">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-calendar-check"></i> Leave Balance <?= date('Y') ?>
                    </h5>
                    <a href="leave-request.php" class="btn btn-sm btn-primary" style="font-size:12px;font-weight:700;">
                        <i class="bi bi-plus"></i> Request
                    </a>
                </div>
                <div class="att-card-body">
                    <?php if (empty($leaves)): ?>
                        <div class="att-empty">
                            <i class="bi bi-calendar-x"></i>
                            <p>No leave data available</p>
                        </div>
                    <?php else: foreach ($leaves as $l):
                        $allocated = (float)$l['allocated'];
                        $used = (float)$l['used'];
                        $balance = (float)$l['balance'];
                        $pct = $allocated > 0 ? min(100, round(($used / $allocated) * 100)) : 0;
                    ?>
                        <div class="leave-item">
                            <div class="leave-row">
                                <div class="leave-name">
                                    <?= e($l['name']) ?>
                                    <?php if (!empty($l['code'])): ?>
                                        <span class="leave-code"><?= e($l['code']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="leave-bal" style="color:<?= e($l['color'] ?? '#2563EB') ?>;">
                                    <?= $balance ?>
                                    <span style="font-size:11px;color:#94a3b8;font-weight:600;">/<?= $allocated ?></span>
                                </div>
                            </div>
                            <div class="leave-bar-track">
                                <div class="leave-bar-fill" 
                                     style="width:<?= $pct ?>%;background:<?= e($l['color'] ?? '#2563EB') ?>;"></div>
                            </div>
                            <div class="leave-meta">
                                <span>Used: <?= $used ?> days</span>
                                <span>Available: <?= $balance ?> days</span>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         QUICK ACTIONS + RECENT
         ============================================================ -->
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-lightning-charge-fill"></i> Quick Actions
                    </h5>
                </div>
                <div class="att-card-body">
                    <a href="my-attendance.php" class="quick-action">
                        <div class="quick-action-icon" style="background:#dbeafe;color:#1e40af;">
                            <i class="bi bi-calendar3"></i>
                        </div>
                        <div class="quick-action-info">
                            <div class="quick-action-name">Attendance History</div>
                            <div class="quick-action-sub">View all records</div>
                        </div>
                        <i class="bi bi-chevron-right" style="color:#94a3b8;"></i>
                    </a>

                    <button type="button" class="quick-action" style="width:100%;text-align:left;border:none;cursor:pointer;" onclick="openRegularize()">
                        <div class="quick-action-icon" style="background:#fef3c7;color:#92400e;">
                            <i class="bi bi-pencil-square"></i>
                        </div>
                        <div class="quick-action-info">
                            <div class="quick-action-name">Regularize Attendance</div>
                            <div class="quick-action-sub">Missed check-in/out?</div>
                        </div>
                        <i class="bi bi-chevron-right" style="color:#94a3b8;"></i>
                    </button>

                    <a href="leave.php" class="quick-action">
                        <div class="quick-action-icon" style="background:#ede9fe;color:#6d28d9;">
                            <i class="bi bi-list-ul"></i>
                        </div>
                        <div class="quick-action-info">
                            <div class="quick-action-name">My Leaves
                                <?php if ($pendingLeaves > 0): ?>
                                    <span style="background:#fef3c7;color:#92400e;padding:1px 7px;border-radius:10px;font-size:10px;margin-left:6px;">
                                        <?= $pendingLeaves ?> pending
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="quick-action-sub">Requests & history</div>
                        </div>
                        <i class="bi bi-chevron-right" style="color:#94a3b8;"></i>
                    </a>

                    <?php if (can('attendance.manage')): ?>
                    <a href="all-attendance.php" class="quick-action">
                        <div class="quick-action-icon" style="background:#ccfbf1;color:#0f766e;">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="quick-action-info">
                            <div class="quick-action-name">Team Attendance</div>
                            <div class="quick-action-sub">All employees</div>
                        </div>
                        <i class="bi bi-chevron-right" style="color:#94a3b8;"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="att-card">
                <div class="att-card-head">
                    <h5 class="att-card-title">
                        <i class="bi bi-clock-history"></i> Recent Attendance
                    </h5>
                    <a href="my-attendance.php" class="btn btn-sm btn-light" style="font-size:12px;font-weight:700;">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="att-card-body no-pad">
                    <div style="overflow-x:auto;">
                        <table class="att-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Hours</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($recent)): ?>
                                <tr><td colspan="5">
                                    <div class="att-empty">
                                        <i class="bi bi-inbox"></i>
                                        <p>No attendance records yet</p>
                                    </div>
                                </td></tr>
                            <?php else: foreach (array_slice($recent, 0, 8) as $r): 
                                $statusKey = $r['status'] ?? 'present';
                                $isLate = $statusKey === 'late';
                            ?>
                                <tr>
                                    <td>
                                        <strong style="font-size:12.5px;"><?= date('d M', strtotime($r['attendance_date'])) ?></strong>
                                        <br>
                                        <small style="color:#94a3b8;font-size:10.5px;"><?= date('l', strtotime($r['attendance_date'])) ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['check_in'])): ?>
                                            <span style="font-family:monospace;font-weight:700;font-size:12.5px;<?= $isLate ? 'color:#d97706;' : '' ?>">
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
                                        <?php if ((float)($r['working_hours'] ?? 0) > 0): ?>
                                            <strong style="color:#059669;font-size:12.5px;">
                                                <?= number_format((float)$r['working_hours'], 1) ?>h
                                            </strong>
                                        <?php else: ?>
                                            <span style="color:#cbd5e1;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="att-badge <?= e($statusKey) ?>">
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
        </div>
    </div>

</div>

<!-- ============================================================
     REGULARIZE MODAL
     ============================================================ -->
<div class="att-modal-overlay" id="regModal">
    <div class="att-modal">
        <div class="att-modal-head">
            <h5 class="att-modal-title">
                <i class="bi bi-pencil-square"></i> Regularize Attendance
            </h5>
            <button type="button" class="att-modal-close" onclick="closeRegularize()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="att-modal-body">
            <p style="font-size:13px;color:#64748b;margin-bottom:16px;">
                Forgot to check in/out? Submit a regularization request and your manager will review it.
            </p>

            <label class="att-label">Date</label>
            <input type="date" class="att-input" id="regDate" max="<?= $today ?>" value="<?= $today ?>">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label class="att-label">Check In Time</label>
                    <input type="time" class="att-input" id="regCheckIn">
                </div>
                <div>
                    <label class="att-label">Check Out Time</label>
                    <input type="time" class="att-input" id="regCheckOut">
                </div>
            </div>

            <label class="att-label">Reason</label>
            <textarea class="att-textarea" id="regReason" rows="3" 
                      placeholder="e.g. Forgot to check out, system error, etc."></textarea>
        </div>
        <div class="att-modal-actions">
            <button type="button" class="att-modal-btn ghost" onclick="closeRegularize()">Cancel</button>
            <button type="button" class="att-modal-btn primary" id="regSubmitBtn" onclick="submitRegularize()">
                <i class="bi bi-send"></i> Submit Request
            </button>
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="att-toast" id="attToast"></div>

<script>
/* ============================================================
   ATTENDANCE v3 SCRIPT
   ============================================================ */
const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
const CSRF_VAL  = '<?= csrf_token() ?>';
const ACTION    = '<?= $action ?>';
const CHECK_IN_TS = <?= $checkInTime ? strtotime($checkInTime) * 1000 : 0 ?>;

/* Toast */
function showAttToast(msg, type = '') {
    const t = document.getElementById('attToast');
    t.className = 'att-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 3000);
}

/* Live Clock */
(function() {
    function update() {
        const el = document.getElementById('liveClock');
        if (!el) return;
        const now = new Date();
        const h24 = now.getHours();
        const h = h24 % 12 || 12;
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        const ampm = h24 >= 12 ? 'PM' : 'AM';
        el.innerHTML = `${String(h).padStart(2,'0')}:${m}:${s}<span class="ampm">${ampm}</span>`;
    }
    update();
    setInterval(update, 1000);
})();

/* Live Work Timer */
<?php if ($action === 'checkout'): ?>
(function() {
    function update() {
        const el = document.getElementById('workTimer');
        if (!el) return;
        const now = Date.now();
        const elapsed = Math.max(0, Math.floor((now - CHECK_IN_TS) / 1000));
        const h = String(Math.floor(elapsed / 3600)).padStart(2, '0');
        const m = String(Math.floor((elapsed % 3600) / 60)).padStart(2, '0');
        const s = String(elapsed % 60).padStart(2, '0');
        el.innerHTML = `${h}:${m}<span class="sec">:${s}</span>`;
    }
    update();
    setInterval(update, 1000);
})();
<?php endif; ?>

/* Check In / Out */
async function doCheckIn() {
    if (!confirm('Check in now?')) return;
    const btn = document.getElementById('checkInBtn');
    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:20px;height:20px;"></span> Checking in...';

    try {
        const res = await fetch('api/check-in.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'csrf=' + encodeURIComponent(CSRF_VAL)
        });
        const data = await res.json();

        if (data.success) {
            showAttToast('✅ Checked in at ' + (data.time || new Date().toLocaleTimeString()), 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showAttToast('❌ ' + (data.message || 'Error'), 'error');
            btn.disabled = false;
            btn.innerHTML = original;
        }
    } catch (e) {
        showAttToast('❌ Network error', 'error');
        btn.disabled = false;
        btn.innerHTML = original;
    }
}

async function doCheckOut() {
    if (!confirm('Check out now? This will end your work session.')) return;
    const btn = document.getElementById('checkOutBtn');
    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:20px;height:20px;"></span> Checking out...';

    try {
        const res = await fetch('api/check-out.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'csrf=' + encodeURIComponent(CSRF_VAL)
        });
        const data = await res.json();

        if (data.success) {
            showAttToast('✅ Checked out. Worked: <strong>' + (data.hours || '0') + 'h</strong>', 'success');
            setTimeout(() => location.reload(), 1100);
        } else {
            showAttToast('❌ ' + (data.message || 'Error'), 'error');
            btn.disabled = false;
            btn.innerHTML = original;
        }
    } catch (e) {
        showAttToast('❌ Network error', 'error');
        btn.disabled = false;
        btn.innerHTML = original;
    }
}

/* Regularize Modal */
function openRegularize() {
    document.getElementById('regModal').classList.add('show');
}
function closeRegularize() {
    document.getElementById('regModal').classList.remove('show');
}
document.getElementById('regModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeRegularize();
});

async function submitRegularize() {
    const date = document.getElementById('regDate').value;
    const ci = document.getElementById('regCheckIn').value;
    const co = document.getElementById('regCheckOut').value;
    const reason = document.getElementById('regReason').value.trim();

    if (!date || !reason) {
        showAttToast('Please fill date and reason', 'error');
        return;
    }
    if (!ci && !co) {
        showAttToast('Provide at least check-in or check-out time', 'error');
        return;
    }

    const btn = document.getElementById('regSubmitBtn');
    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Submitting...';

    try {
        const res = await fetch('api/attendance-regularize.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                [CSRF_NAME]: CSRF_VAL,
                date: date,
                check_in: ci,
                check_out: co,
                reason: reason
            })
        });
        const data = await res.json();

        if (data.success) {
            showAttToast('✓ Regularization request submitted', 'success');
            closeRegularize();
            setTimeout(() => location.reload(), 1200);
        } else {
            showAttToast('❌ ' + (data.message || 'Error'), 'error');
            btn.disabled = false;
            btn.innerHTML = original;
        }
    } catch (e) {
        showAttToast('❌ Network error', 'error');
        btn.disabled = false;
        btn.innerHTML = original;
    }
}

/* Charts */
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    // Week chart
    const weekCanvas = document.getElementById('weekChart');
    if (weekCanvas) {
        new Chart(weekCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart7Labels) ?>,
                datasets: [{
                    label: 'Hours',
                    data: <?= json_encode($chart7Days) ?>,
                    backgroundColor: <?= json_encode($chart7Days) ?>.map(h => 
                        h === 0 ? '#e2e8f0' : (h >= 8 ? '#10b981' : (h >= 4 ? '#f59e0b' : '#2563EB'))
                    ),
                    borderRadius: 8,
                    barThickness: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, callback: v => v + 'h' },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Monthly chart
    const monthCanvas = document.getElementById('monthlyChart');
    if (monthCanvas) {
        new Chart(monthCanvas, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthlyLabels) ?>,
                datasets: [{
                    label: 'Hours Worked',
                    data: <?= json_encode($monthlyTrend) ?>,
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37,99,235,0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,
                    pointRadius: 5,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#2563EB',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: v => v + 'h' },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }
}

/* Auto-refresh timer every minute for checkout state */
<?php if ($action === 'checkout'): ?>
setTimeout(() => location.reload(), 600000); // 10 min
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
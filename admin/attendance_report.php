<?php
/**
 * Attendance Report v2.0 — ULTRA ADVANCED
 * Single-user (?user=ID) or all-users summary view
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.view');

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}
function getCols($pdo, $t) {
    static $cache = [];
    if (isset($cache[$t])) return $cache[$t];
    try {
        $rows = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        $c = [];
        foreach ($rows as $r) $c[$r['Field']] = true;
        return $cache[$t] = $c;
    } catch (Exception $e) { return $cache[$t] = []; }
}
function hasCol($c, $n) { return isset($c[$n]); }

$aCols = getCols($pdo, 'attendance');
$uCols = getCols($pdo, 'users');

$hasCheckIn    = hasCol($aCols, 'check_in');
$hasCheckOut   = hasCol($aCols, 'check_out');
$hasHours      = hasCol($aCols, 'working_hours');
$hasLate       = hasCol($aCols, 'late_minutes');
$hasNotes      = hasCol($aCols, 'notes');
$hasAvatar     = hasCol($uCols, 'avatar');
$hasEmpCode    = hasCol($uCols, 'employee_code');
$hasDesig      = hasCol($uCols, 'designation');
$hasDeptId     = hasCol($uCols, 'department_id');
$hasLocation   = hasCol($uCols, 'location');
$hasLastLogin  = hasCol($uCols, 'last_login_at');

$CURRENT_UID = current_user_id();

// ============================================================
// FILTERS
// ============================================================
$userId  = (int)($_GET['user'] ?? 0);
$month   = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$year    = max(2020, min(2100, (int)($_GET['year'] ?? date('Y'))));
$statusF = trim($_GET['status'] ?? '');
$search  = trim($_GET['q'] ?? '');

$daysInMonth = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
$fromDate = sprintf('%04d-%02d-01', $year, $month);
$toDate   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);
$monthName = date('F Y', mktime(0, 0, 0, $month, 1, $year));

// ============================================================
// LOAD USER
// ============================================================
$user = null;
if ($userId) {
    $sel = ['u.id', 'u.full_name', 'u.email'];
    foreach (['avatar','employee_code','designation','department_id','location','last_login_at'] as $c) {
        if (hasCol($uCols, $c)) $sel[] = "u.$c";
    }
    $sql = "SELECT " . implode(', ', $sel)
         . (hasCol($uCols, 'department_id') ? ", d.name AS department_name" : "")
         . " FROM users u"
         . (hasCol($uCols, 'department_id') ? " LEFT JOIN departments d ON u.department_id = d.id" : "")
         . " WHERE u.id = ? AND u.deleted_at IS NULL LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) { flash_error('Employee not found'); redirect('employees.php'); }

    // Permission: only self, or employee.view
    if ($userId !== $CURRENT_UID && !can('employee.view')) {
        flash_error('Permission denied');
        redirect('attendance_report.php');
    }
}

// ============================================================
// LOAD ATTENDANCE FOR MONTH
// ============================================================
$attendance = [];
$statusCounts = ['present' => 0, 'absent' => 0, 'leave' => 0, 'wfh' => 0, 'half_day' => 0, 'holiday' => 0, 'weekend' => 0];
$totalHours = 0;
$totalLate = 0;

if ($userId) {
    try {
        $sql = "SELECT attendance_date, status"
             . ($hasCheckIn ? ", check_in" : ", NULL AS check_in")
             . ($hasCheckOut ? ", check_out" : ", NULL AS check_out")
             . ($hasHours ? ", working_hours" : ", 0 AS working_hours")
             . ($hasLate ? ", late_minutes" : ", 0 AS late_minutes")
             . ($hasNotes ? ", notes" : ", NULL AS notes")
             . " FROM attendance WHERE user_id = ? AND attendance_date BETWEEN ? AND ?"
             . " ORDER BY attendance_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $fromDate, $toDate]);
        foreach ($stmt->fetchAll() as $r) {
            $attendance[$r['attendance_date']] = $r;
            $st = $r['status'] ?? '';
            if ($st === 'half_day') $statusCounts['half_day']++;
            elseif (isset($statusCounts[$st])) $statusCounts[$st]++;
            $totalHours += (float)($r['working_hours'] ?? 0);
            $totalLate += (int)($r['late_minutes'] ?? 0);
        }
    } catch (Exception $e) {}
}

$totalRecords = array_sum(array_intersect_key($statusCounts, array_flip(['present','absent','leave','wfh','half_day','holiday'])));
$workDays = (int)$statusCounts['present'] + (int)$statusCounts['wfh'] + (int)$statusCounts['half_day'] * 0.5;
$attendanceRate = $totalRecords > 0 ? round(($workDays / $totalRecords) * 100, 1) : 0;

// ============================================================
// STREAKS
// ============================================================
$bestStreak = 0; $currentStreak = 0;
$streakStart = null;
$allDays = [];
$cur = strtotime($fromDate);
$end = strtotime($toDate);
$tempStreak = 0;
while ($cur <= $end) {
    $d = date('Y-m-d', $cur);
    $dow = (int)date('N', $cur);
    $isWeekend = $dow >= 6;
    $rec = $attendance[$d] ?? null;
    $isPresent = $rec && in_array($rec['status'], ['present', 'wfh', 'half_day']);
    if ($isPresent) {
        $tempStreak++;
        if ($tempStreak > $bestStreak) $bestStreak = $tempStreak;
    } elseif (!$isWeekend) {
        $tempStreak = 0;
    }
    $allDays[] = [
        'date' => $d,
        'day' => (int)date('j', $cur),
        'dow' => $dow,
        'weekend' => $isWeekend,
        'today' => $d === date('Y-m-d'),
        'record' => $rec,
    ];
    $cur = strtotime('+1 day', $cur);
}
// Current streak (up to today)
$curStreakVal = 0;
for ($i = count($allDays) - 1; $i >= 0; $i--) {
    $day = $allDays[$i];
    if ($day['date'] > date('Y-m-d')) continue;
    $rec = $day['record'];
    if ($rec && in_array($rec['status'], ['present', 'wfh', 'half_day'])) $curStreakVal++;
    elseif ($day['weekend']) continue;
    else break;
}

// ============================================================
// COMPANY AVERAGE (for comparison)
// ============================================================
$companyAvg = 0;
if ($hasDeptId && $user && !empty($user['department_id'])) {
    try {
        $s = $pdo->prepare("SELECT COUNT(*) AS cnt,
            SUM(CASE WHEN a.status IN ('present','wfh','half_day') THEN 1 ELSE 0 END) AS worked
            FROM attendance a
            JOIN users u ON a.user_id = u.id
            WHERE u.department_id = ? AND a.attendance_date BETWEEN ? AND ? AND u.deleted_at IS NULL");
        $s->execute([$user['department_id'], $fromDate, $toDate]);
        $r = $s->fetch();
        if ($r && $r['cnt'] > 0) $companyAvg = round(($r['worked'] / $r['cnt']) * 100, 1);
    } catch (Exception $e) {}
}

// ============================================================
// ALL USERS SUMMARY (if no user selected)
// ============================================================
$allUsersSummary = [];
if (!$userId) {
    try {
        $s = $pdo->prepare("
            SELECT u.id, u.full_name" . ($hasAvatar ? ", u.avatar" : "") . ($hasEmpCode ? ", u.employee_code" : "") . ($hasDesig ? ", u.designation" : "") . ",
                COUNT(a.id) AS total,
                SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) AS present,
                SUM(CASE WHEN a.status='absent' THEN 1 ELSE 0 END) AS absent,
                SUM(CASE WHEN a.status='leave' THEN 1 ELSE 0 END) AS `leave`,
                SUM(CASE WHEN a.status='wfh' THEN 1 ELSE 0 END) AS wfh,
                SUM(CASE WHEN a.status='half_day' THEN 1 ELSE 0 END) AS half_day,
                " . ($hasHours ? "SUM(a.working_hours)" : "0") . " AS hours
            FROM users u
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date BETWEEN ? AND ?
            WHERE u.deleted_at IS NULL AND u.is_active = 1
            GROUP BY u.id
            ORDER BY u.full_name
            LIMIT 500
        ");
        $s->execute([$fromDate, $toDate]);
        $allUsersSummary = $s->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $userId) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . ($user['employee_code'] ?? $userId) . '_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Employee', $user['full_name']]);
    fputcsv($out, ['Period', $monthName]);
    fputcsv($out, ['Generated', date('d M Y H:i')]);
    fputcsv($out, []);
    $header = ['Date', 'Day', 'Status'];
    if ($hasCheckIn) $header[] = 'Check In';
    if ($hasCheckOut) $header[] = 'Check Out';
    if ($hasHours) $header[] = 'Hours';
    if ($hasLate) $header[] = 'Late (min)';
    if ($hasNotes) $header[] = 'Notes';
    fputcsv($out, $header);

    foreach ($allDays as $day) {
        $rec = $day['record'];
        $row = [
            $day['date'],
            date('D', strtotime($day['date'])),
            $rec ? ucfirst(str_replace('_', ' ', $rec['status'])) : ($day['weekend'] ? 'Weekend' : '—'),
        ];
        if ($hasCheckIn)  $row[] = $rec['check_in'] ?? '';
        if ($hasCheckOut) $row[] = $rec['check_out'] ?? '';
        if ($hasHours)    $row[] = $rec['working_hours'] ?? '';
        if ($hasLate)     $row[] = $rec['late_minutes'] ?? '';
        if ($hasNotes)    $row[] = $rec['notes'] ?? '';
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$STATUS_MAP = [
    'present'  => ['label' => 'Present',  'color' => '#059669', 'bg' => '#d1fae5', 'icon' => 'check-circle-fill'],
    'absent'   => ['label' => 'Absent',   'color' => '#dc2626', 'bg' => '#fee2e2', 'icon' => 'x-circle-fill'],
    'leave'    => ['label' => 'Leave',    'color' => '#7c3aed', 'bg' => '#ede9fe', 'icon' => 'airplane-fill'],
    'wfh'      => ['label' => 'WFH',      'color' => '#0369a1', 'bg' => '#e0f2fe', 'icon' => 'house-fill'],
    'half_day' => ['label' => 'Half Day', 'color' => '#0e7490', 'bg' => '#cffafe', 'icon' => 'circle-half'],
    'holiday'  => ['label' => 'Holiday',  'color' => '#6366f1', 'bg' => '#e0e7ff', 'icon' => 'star-fill'],
    'weekend'  => ['label' => 'Weekend',  'color' => '#94a3b8', 'bg' => '#f1f5f9', 'icon' => 'calendar-x'],
];

// Filtered records for table
$filteredDays = $allDays;
if ($statusF) $filteredDays = array_filter($filteredDays, fn($d) => $d['record'] && $d['record']['status'] === $statusF);
if ($search) $filteredDays = array_filter($filteredDays, fn($d) => 
    stripos($d['record']['notes'] ?? '', $search) !== false || stripos($d['date'], $search) !== false
);
$filteredDays = array_reverse($filteredDays);

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js" defer></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance_report.css">

<div class="ar-page">
<div class="ar-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?php if ($user): ?>
    <!-- ==================== SINGLE USER VIEW ==================== -->

    <!-- HERO -->
    <div class="ar-hero">
        <div class="ar-hero-inner">
            <img src="<?= e(get_avatar_url($user['avatar'] ?? null, $user['full_name'])) ?>" class="ar-hero-avatar" alt="">
            <div class="ar-hero-info">
                <h1 class="ar-hero-name"><?= e($user['full_name']) ?></h1>
                <div class="ar-hero-sub">
                    <?php if (!empty($user['employee_code'])): ?>
                        <span><i class="bi bi-hash"></i> <?= e($user['employee_code']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($user['designation'])): ?>
                        <span><i class="bi bi-briefcase"></i> <?= e($user['designation']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($user['department_name'])): ?>
                        <span><i class="bi bi-building"></i> <?= e($user['department_name']) ?></span>
                    <?php endif; ?>
                    <span><i class="bi bi-calendar3"></i> <?= e($monthName) ?></span>
                </div>
            </div>
            <div class="ar-hero-actions">
                <a href="employee-profile.php?id=<?= (int)$user['id'] ?>" class="ar-hero-btn">
                    <i class="bi bi-person-badge"></i> Profile
                </a>
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="ar-hero-btn">
                    <i class="bi bi-download"></i> CSV
                </a>
                <button type="button" class="ar-hero-btn" onclick="exportXlsx()">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Excel
                </button>
                <button type="button" class="ar-hero-btn primary" onclick="window.print()">
                    <i class="bi bi-printer-fill"></i> PDF
                </button>
            </div>
        </div>
    </div>

    <!-- MONTH NAV -->
    <div class="ar-month-nav">
        <a href="?<?= http_build_query(array_merge($_GET, ['month' => $month == 1 ? 12 : $month - 1, 'year' => $month == 1 ? $year - 1 : $year])) ?>"
           class="ar-month-btn" title="Previous month (←)">
            <i class="bi bi-chevron-left"></i>
        </a>
        <div class="ar-month-nav-center">
            <h3 class="ar-month-title"><?= e($monthName) ?></h3>
            <form method="GET" style="display:inline-flex;gap:6px;align-items:center;">
                <input type="hidden" name="user" value="<?= (int)$userId ?>">
                <select name="month" class="ar-month-select" onchange="this.form.submit()">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1,2000)) ?></option>
                    <?php endfor; ?>
                </select>
                <select name="year" class="ar-month-select" onchange="this.form.submit()">
                    <?php for ($y = date('Y') - 3; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="ar-month-btn" title="Apply"><i class="bi bi-funnel-fill"></i></button>
            </form>
            <a href="?user=<?= (int)$userId ?>" class="ar-month-btn" title="Current month">
                <i class="bi bi-calendar-check"></i>
            </a>
        </div>
        <a href="?<?= http_build_query(array_merge($_GET, ['month' => $month == 12 ? 1 : $month + 1, 'year' => $month == 12 ? $year + 1 : $year])) ?>"
           class="ar-month-btn" title="Next month (→)">
            <i class="bi bi-chevron-right"></i>
        </a>
    </div>

    <!-- KPI -->
    <div class="ar-kpi-grid">
        <?php
        $kpiItems = [
            ['present', 'Present', '#10b981', 'rgba(16,185,129,0.1)', 'check-circle-fill'],
            ['absent', 'Absent', '#dc2626', 'rgba(220,38,38,0.1)', 'x-circle-fill'],
            ['leave', 'Leave', '#7c3aed', 'rgba(124,58,237,0.1)', 'airplane-fill'],
            ['wfh', 'WFH', '#0369a1', 'rgba(3,105,161,0.1)', 'house-fill'],
            ['half_day', 'Half Day', '#0e7490', 'rgba(14,116,144,0.1)', 'circle-half'],
            ['holiday', 'Holiday', '#6366f1', 'rgba(99,102,241,0.1)', 'star-fill'],
        ];
        foreach ($kpiItems as [$key, $label, $color, $bg, $icon]):
            $val = $statusCounts[$key] ?? 0;
            $isActive = $statusF === $key;
            $url = $isActive ? '?' . http_build_query(array_diff_key($_GET, ['status' => 1])) : '?' . http_build_query(array_merge($_GET, ['status' => $key]));
        ?>
            <a href="<?= $url ?>" class="ar-kpi <?= $isActive ? 'active-filter' : '' ?>" style="--kc:<?= $color ?>;--kbg:<?= $bg ?>;">
                <div class="ar-kpi-icon"><i class="bi bi-<?= $icon ?>"></i></div>
                <div class="ar-kpi-val"><?= (int)$val ?></div>
                <div class="ar-kpi-lbl"><?= $label ?></div>
            </a>
        <?php endforeach; ?>
        <div class="ar-kpi" style="--kc:#2563eb;--kbg:rgba(37,99,235,0.1);">
            <div class="ar-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="ar-kpi-val"><?= $attendanceRate ?>%</div>
            <div class="ar-kpi-lbl">Attendance Rate</div>
        </div>
    </div>

    <!-- COMPANY COMPARISON -->
    <?php if ($companyAvg > 0): ?>
    <div class="ar-compare">
        <div class="ar-compare-item">
            <div class="ar-compare-val" style="color:#2563EB;"><?= $attendanceRate ?>%</div>
            <div class="ar-compare-lbl"><?= e($user['full_name']) ?></div>
        </div>
        <div class="ar-compare-vs">vs</div>
        <div class="ar-compare-item">
            <div class="ar-compare-val" style="color:#7c3aed;"><?= $companyAvg ?>%</div>
            <div class="ar-compare-lbl">Dept Average</div>
        </div>
        <div class="ar-compare-item">
            <?php $diff = round($attendanceRate - $companyAvg, 1); ?>
            <div class="ar-compare-val" style="color:<?= $diff >= 0 ? '#10b981' : '#dc2626' ?>;">
                <?= $diff >= 0 ? '+' : '' ?><?= $diff ?>%
            </div>
            <div class="ar-compare-lbl">Difference</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- CHARTS -->
    <div class="ar-chart-row">
        <div class="ar-card">
            <div class="ar-card-head">
                <h5 class="ar-card-title"><i class="bi bi-graph-up"></i> Daily Trend (<?= e($monthName) ?>)</h5>
            </div>
            <div class="ar-card-body">
                <div class="ar-chart-box"><canvas id="trendChart"></canvas></div>
            </div>
        </div>
        <div class="ar-card">
            <div class="ar-card-head">
                <h5 class="ar-card-title"><i class="bi bi-pie-chart-fill"></i> Status Distribution</h5>
            </div>
            <div class="ar-card-body">
                <div class="ar-chart-box"><canvas id="distChart"></canvas></div>
            </div>
        </div>
    </div>

    <!-- CALENDAR -->
    <div class="ar-card">
        <div class="ar-card-head">
            <h5 class="ar-card-title"><i class="bi bi-calendar3"></i> Attendance Calendar</h5>
            <div style="display:flex;gap:10px;flex-wrap:wrap;font-size:11px;color:var(--ar-muted);">
                <?php foreach ($STATUS_MAP as $k => $m): ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;">
                        <span style="width:12px;height:12px;border-radius:3px;background:<?= $m['bg'] ?>;border:1px solid <?= $m['color'] ?>33;"></span>
                        <?= e($m['label']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="ar-card-body">
            <?php
            $firstDow = (int)date('N', strtotime($fromDate));
            $daysArr = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
            ?>
            <div class="ar-cal">
                <?php foreach ($daysArr as $d): ?>
                    <div class="ar-cal-head"><?= $d ?></div>
                <?php endforeach; ?>
                <?php for ($i = 1; $i < $firstDow; $i++): ?>
                    <div class="ar-cal-cell empty"></div>
                <?php endfor; ?>
                <?php foreach ($allDays as $day):
                    $rec = $day['record'];
                    $meta = $rec ? ($STATUS_MAP[$rec['status']] ?? null) : null;
                    $cls = 'ar-cal-cell';
                    $style = '';
                    $code = '';
                    if ($meta) {
                        $cls .= ' has-record';
                        $style = "background:{$meta['bg']};color:{$meta['color']};";
                        $code = strtoupper(substr($rec['status'], 0, 3));
                        if ($rec['status'] === 'half_day') $code = 'HD';
                        if ($rec['status'] === 'present') $code = 'P';
                        if ($rec['status'] === 'absent') $code = 'A';
                        if ($rec['status'] === 'leave') $code = 'L';
                        if ($rec['status'] === 'holiday') $code = 'HO';
                    } elseif ($day['weekend']) {
                        $cls .= ' weekend';
                    }
                    if ($day['today']) $cls .= ' today';
                    if (!$rec && !$day['weekend'] && !$day['today'] && strtotime($day['date']) > time()) $cls .= ' future';
                    $title = $day['date'] . ' • ' . ($rec ? ucfirst(str_replace('_',' ',$rec['status'])) : ($day['weekend'] ? 'Weekend' : 'No record'));
                    if (!empty($rec['notes'])) $title .= ' • ' . $rec['notes'];
                    if (!empty($rec['check_in'])) $title .= ' • In: ' . $rec['check_in'];
                    if (!empty($rec['check_out'])) $title .= ' • Out: ' . $rec['check_out'];
                ?>
                    <div class="<?= $cls ?>" style="<?= $style ?>" title="<?= e($title) ?>">
                        <span><?= (int)$day['day'] ?></span>
                        <?php if ($code): ?><span class="ar-cal-code"><?= $code ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- RECORDS TABLE -->
    <div class="ar-card">
        <div class="ar-card-head">
            <h5 class="ar-card-title"><i class="bi bi-list-ul"></i> Detailed Records (<?= count($filteredDays) ?>)</h5>
            <div class="ar-filter-bar">
                <div class="ar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" id="recSearch" placeholder="Search notes/date..." value="<?= e($search) ?>">
                </div>
                <?php if ($statusF): ?>
                    <a href="?<?= http_build_query(array_diff_key($_GET, ['status' => 1])) ?>"
                       style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;background:rgba(37,99,235,0.1);color:var(--ar-primary);border:1px solid rgba(37,99,235,0.25);border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;">
                        Filter: <?= e($STATUS_MAP[$statusF]['label'] ?? $statusF) ?>
                        <i class="bi bi-x-circle"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php if (empty($filteredDays)): ?>
            <div class="ar-empty">
                <i class="bi bi-inbox"></i>
                <h5>No records found</h5>
                <p>Try changing the month or clearing filters.</p>
            </div>
        <?php else: ?>
        <div class="ar-table-scroll">
            <table class="ar-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Status</th>
                        <?php if ($hasCheckIn): ?><th>Check In</th><?php endif; ?>
                        <?php if ($hasCheckOut): ?><th>Check Out</th><?php endif; ?>
                        <?php if ($hasHours): ?><th>Hours</th><?php endif; ?>
                        <?php if ($hasLate): ?><th>Late</th><?php endif; ?>
                        <?php if ($hasNotes): ?><th>Notes</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filteredDays as $day):
                        $rec = $day['record'];
                        $meta = $rec ? ($STATUS_MAP[$rec['status']] ?? null) : null;
                    ?>
                    <tr>
                        <td><strong><?= date('d M Y', strtotime($day['date'])) ?></strong></td>
                        <td><small style="color:var(--ar-muted);"><?= date('D', strtotime($day['date'])) ?></small></td>
                        <td>
                            <?php if ($meta): ?>
                                <span class="ar-status-pill" style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;">
                                    <?= e($meta['label']) ?>
                                </span>
                            <?php elseif ($day['weekend']): ?>
                                <span class="ar-status-pill" style="background:#f1f5f9;color:#94a3b8;">Weekend</span>
                            <?php else: ?>
                                <span style="color:var(--ar-muted-2);">—</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($hasCheckIn):  ?><td><small><?= e($rec['check_in'] ?? '—') ?></small></td><?php endif; ?>
                        <?php if ($hasCheckOut): ?><td><small><?= e($rec['check_out'] ?? '—') ?></small></td><?php endif; ?>
                        <?php if ($hasHours): ?>
                            <td>
                                <?php if (!empty($rec['working_hours'])): ?>
                                    <strong style="color:var(--ar-primary);"><?= number_format((float)$rec['working_hours'], 1) ?>h</strong>
                                <?php else: ?><small style="color:var(--ar-muted-2);">—</small><?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($hasLate): ?>
                            <td>
                                <?php if (!empty($rec['late_minutes'])): ?>
                                    <span style="color:#d97706;font-weight:800;"><?= (int)$rec['late_minutes'] ?>m</span>
                                <?php else: ?><small style="color:var(--ar-muted-2);">—</small><?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($hasNotes): ?>
                            <td>
                                <?php if (!empty($rec['notes'])): ?>
                                    <span style="font-size:12px;"><?= e($rec['notes']) ?></span>
                                <?php else: ?><small style="color:var(--ar-muted-2);">—</small><?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- STREAKS -->
    <div class="ar-kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
        <div class="ar-kpi" style="--kc:#f59e0b;--kbg:rgba(245,158,11,0.1);">
            <div class="ar-kpi-icon"><i class="bi bi-fire"></i></div>
            <div class="ar-kpi-val"><?= $bestStreak ?></div>
            <div class="ar-kpi-lbl">Best Streak</div>
        </div>
        <div class="ar-kpi" style="--kc:#10b981;--kbg:rgba(16,185,129,0.1);">
            <div class="ar-kpi-icon"><i class="bi bi-lightning-charge-fill"></i></div>
            <div class="ar-kpi-val"><?= $curStreakVal ?></div>
            <div class="ar-kpi-lbl">Current Streak</div>
        </div>
        <?php if ($hasHours): ?>
        <div class="ar-kpi" style="--kc:#2563eb;--kbg:rgba(37,99,235,0.1);">
            <div class="ar-kpi-icon"><i class="bi bi-clock-history"></i></div>
            <div class="ar-kpi-val"><?= number_format($totalHours, 1) ?>h</div>
            <div class="ar-kpi-lbl">Total Hours</div>
        </div>
        <?php endif; ?>
        <?php if ($hasLate): ?>
        <div class="ar-kpi" style="--kc:#dc2626;--kbg:rgba(220,38,38,0.1);">
            <div class="ar-kpi-icon"><i class="bi bi-alarm-fill"></i></div>
            <div class="ar-kpi-val"><?= $totalLate ?>m</div>
            <div class="ar-kpi-lbl">Total Late</div>
        </div>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <!-- ==================== ALL USERS SUMMARY ==================== -->

    <div class="ar-hero">
        <div class="ar-hero-inner">
            <div class="ar-hero-info">
                <h1 class="ar-hero-name">📊 Attendance Report</h1>
                <div class="ar-hero-sub">
                    <span><i class="bi bi-calendar3"></i> <?= e($monthName) ?></span>
                    <span><i class="bi bi-people-fill"></i> <?= count($allUsersSummary) ?> employees</span>
                </div>
            </div>
            <div class="ar-hero-actions">
                <a href="employees.php" class="ar-hero-btn">
                    <i class="bi bi-people"></i> All Employees
                </a>
                <a href="monthly_attendance-report_manage.php" class="ar-hero-btn primary">
                    <i class="bi bi-grid-3x3-gap-fill"></i> Full Grid
                </a>
            </div>
        </div>
    </div>

    <div class="ar-month-nav">
        <a href="?<?= http_build_query(array_merge($_GET, ['month' => $month == 1 ? 12 : $month - 1, 'year' => $month == 1 ? $year - 1 : $year])) ?>" class="ar-month-btn"><i class="bi bi-chevron-left"></i></a>
        <div class="ar-month-nav-center">
            <h3 class="ar-month-title"><?= e($monthName) ?></h3>
        </div>
        <a href="?<?= http_build_query(array_merge($_GET, ['month' => $month == 12 ? 1 : $month + 1, 'year' => $month == 12 ? $year + 1 : $year])) ?>" class="ar-month-btn"><i class="bi bi-chevron-right"></i></a>
    </div>

    <div class="ar-card">
        <div class="ar-card-head">
            <h5 class="ar-card-title"><i class="bi bi-people-fill"></i> Employee Attendance Summary</h5>
        </div>
        <?php if (empty($allUsersSummary)): ?>
            <div class="ar-empty">
                <i class="bi bi-people"></i>
                <h5>No employees found</h5>
            </div>
        <?php else: ?>
        <div class="ar-table-scroll">
            <table class="ar-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Code</th>
                        <th style="text-align:center;">Present</th>
                        <th style="text-align:center;">Absent</th>
                        <th style="text-align:center;">Leave</th>
                        <th style="text-align:center;">WFH</th>
                        <th style="text-align:center;">Half</th>
                        <th style="text-align:center;">Total</th>
                        <?php if ($hasHours): ?><th style="text-align:center;">Hours</th><?php endif; ?>
                        <th style="text-align:center;">Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsersSummary as $row):
                        $tot = (int)$row['present'] + (int)$row['absent'] + (int)$row['leave'] + (int)$row['wfh'] + (int)$row['half_day'];
                        $rate = $tot > 0 ? round((($row['present'] + $row['wfh'] + $row['half_day'] * 0.5) / $tot) * 100) : 0;
                    ?>
                    <tr onclick="location.href='?user=<?= (int)$row['id'] ?>&month=<?= $month ?>&year=<?= $year ?>'" style="cursor:pointer;">
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <?php if ($hasAvatar): ?>
                                    <img src="<?= e(get_avatar_url($row['avatar'] ?? null, $row['full_name'])) ?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover;" alt="">
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight:800;font-size:13px;"><?= e($row['full_name']) ?></div>
                                    <?php if ($hasDesig && !empty($row['designation'])): ?>
                                        <div style="font-size:11px;color:var(--ar-muted-2);"><?= e($row['designation']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><small style="font-family:monospace;"><?= e($row['employee_code'] ?? '—') ?></small></td>
                        <td style="text-align:center;"><span class="ar-badge" style="background:rgba(16,185,129,0.15);color:#059669;"><?= (int)$row['present'] ?></span></td>
                        <td style="text-align:center;"><span class="ar-badge" style="background:rgba(220,38,38,0.15);color:#dc2626;"><?= (int)$row['absent'] ?></span></td>
                        <td style="text-align:center;"><span class="ar-badge" style="background:rgba(124,58,237,0.15);color:#7c3aed;"><?= (int)$row['leave'] ?></span></td>
                        <td style="text-align:center;"><span class="ar-badge" style="background:rgba(3,105,161,0.15);color:#0369a1;"><?= (int)$row['wfh'] ?></span></td>
                        <td style="text-align:center;"><span class="ar-badge" style="background:rgba(14,116,144,0.15);color:#0e7490;"><?= (int)$row['half_day'] ?></span></td>
                        <td style="text-align:center;"><strong><?= $tot ?></strong></td>
                        <?php if ($hasHours): ?><td style="text-align:center;"><strong style="color:var(--ar-primary);"><?= number_format((float)$row['hours'], 1) ?>h</strong></td><?php endif; ?>
                        <td style="text-align:center;">
                            <strong style="color:<?= $rate >= 90 ? '#10b981' : ($rate >= 75 ? '#f59e0b' : '#dc2626') ?>;"><?= $rate ?>%</strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

</div>
</div>

<div class="ar-toast" id="arToast"></div>

<script>
/* Toast */
function arToast(msg) {
    const t = document.getElementById('arToast');
    t.innerHTML = msg;
    t.classList.add('show');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2400);
}

/* Records search */
(function() {
    const inp = document.getElementById('recSearch');
    if (!inp) return;
    inp.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.ar-table tbody tr').forEach(tr => {
            const text = tr.textContent.toLowerCase();
            tr.style.display = text.includes(q) ? '' : 'none';
        });
    });
})();

/* Keyboard: arrow keys for month nav */
document.addEventListener('keydown', function(e) {
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
    const prev = document.querySelector('.ar-month-nav a:first-child');
    const next = document.querySelector('.ar-month-nav a:last-child');
    if (e.key === 'ArrowLeft' && prev) prev.click();
    if (e.key === 'ArrowRight' && next) next.click();
    if (e.key.toLowerCase() === 'p' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); window.print(); }
});

/* Excel export */
function exportXlsx() {
    if (typeof XLSX === 'undefined') { arToast('⏳ Excel loading...'); return; }
    const table = document.querySelector('.ar-table');
    if (!table) { arToast('❌ No table'); return; }
    const wb = XLSX.utils.table_to_book(table, { sheet: 'Attendance' });
    XLSX.writeFile(wb, 'attendance_<?= $user ? ($user['employee_code'] ?? $userId) : 'all' ?>_<?= $year ?>_<?= str_pad($month, 2, '0', STR_PAD_LEFT) ?>.xlsx');
    arToast('✅ Excel downloaded');
}

<?php if ($user): ?>
/* Charts */
const monthlyData = <?= json_encode(array_map(fn($d) => [
    'd' => $d['day'],
    'status' => $d['record']['status'] ?? '',
], $allDays)) ?>;
const statusCounts = <?= json_encode($statusCounts) ?>;

window.addEventListener('load', function() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    // Trend chart — count per status per day (single day per date)
    const labels = monthlyData.map(x => x.d);
    const present = monthlyData.map(x => x.status === 'present' ? 1 : 0);
    const absent  = monthlyData.map(x => x.status === 'absent' ? 1 : 0);
    const leave   = monthlyData.map(x => x.status === 'leave' ? 1 : 0);
    const wfh     = monthlyData.map(x => x.status === 'wfh' ? 1 : 0);

    new Chart(document.getElementById('trendChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Present', data: present, backgroundColor: '#10b981', stack: 'a' },
                { label: 'WFH', data: wfh, backgroundColor: '#0369a1', stack: 'a' },
                { label: 'Leave', data: leave, backgroundColor: '#7c3aed', stack: 'a' },
                { label: 'Absent', data: absent, backgroundColor: '#dc2626', stack: 'a' },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 10, boxWidth: 10 } } },
            scales: {
                y: { beginAtZero: true, max: 1, ticks: { stepSize: 1, precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { font: { size: 9 } } }
            }
        }
    });

    new Chart(document.getElementById('distChart'), {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Leave', 'WFH', 'Half Day', 'Holiday'],
            datasets: [{
                data: [statusCounts.present, statusCounts.absent, statusCounts.leave, statusCounts.wfh, statusCounts.half_day, statusCounts.holiday],
                backgroundColor: ['#10b981', '#dc2626', '#7c3aed', '#0369a1', '#0e7490', '#6366f1'],
                borderWidth: 0, hoverOffset: 8
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } }
        }
    });
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * All Employees Attendance v3.2 — with Super Admin Mark/Edit + Back-Date
 * - Column-safe queries
 * - Mark/Edit/Delete attendance (permission-gated)
 * - Bulk mark with custom date
 * - Back-date support (future dates blocked)
 * - Quick actions, notes, live hours preview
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
$hasLateMinutes   = hasCol($aCols, 'late_minutes');
$hasWorkingHours  = hasCol($aCols, 'working_hours');
$hasOvertime      = hasCol($aCols, 'overtime_hours');
$hasNotes         = hasCol($aCols, 'notes');
$hasEmployeeCode  = hasCol($uCols, 'employee_code');
$hasUpdatedAt     = hasCol($aCols, 'updated_at');

$canManageAtt = can('attendance.manage');
$today = date('Y-m-d');

// ============================================================
// HANDLE: Mark / Edit Attendance (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_attendance') {
    if (!$canManageAtt) {
        flash_error('You do not have permission to modify attendance');
        redirect('all-attendance.php');
    }
    verify_csrf();

    $userId    = (int)($_POST['user_id'] ?? 0);
    $markDate  = trim($_POST['mark_date'] ?? '');
    $status    = trim($_POST['status'] ?? '');
    $checkIn   = trim($_POST['check_in'] ?? '');
    $checkOut  = trim($_POST['check_out'] ?? '');
    $lateMin   = (int)($_POST['late_minutes'] ?? 0);
    $notes     = trim($_POST['notes'] ?? '');
    $redirect  = $_POST['redirect'] ?? ('all-attendance.php?date=' . urlencode($markDate));

    $validStatuses = ['present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'wfh'];
    if (!in_array($status, $validStatuses)) $status = 'present';

    if (!$userId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $markDate)) {
        flash_error('Invalid user or date');
        redirect('all-attendance.php');
    }

    // Block future dates
    if ($markDate > $today) {
        flash_error('Cannot mark attendance for future dates');
        redirect($redirect);
    }

    // Convert HH:MM to H:i:s
    $toTimeStr = function($t) {
        if (!$t) return null;
        if (!preg_match('/^\d{1,2}:\d{2}/', $t)) return null;
        return date('H:i:s', strtotime($t));
    };
    $checkInTime  = $toTimeStr($checkIn);
    $checkOutTime = $toTimeStr($checkOut);

    // Calculate working hours
    $workingHours = 0;
    $overtime = 0;
    if ($checkInTime && $checkOutTime) {
        $in  = strtotime($markDate . ' ' . $checkInTime);
        $out = strtotime($markDate . ' ' . $checkOutTime);
        if ($out > $in) {
            $workingHours = round(($out - $in) / 3600, 2);
            if ($workingHours > 8) $overtime = round($workingHours - 8, 2);
        }
    }

    // Auto-calc late minutes
    if ($status === 'late' && $lateMin <= 0 && $checkInTime) {
        $officeStart = strtotime($markDate . ' 09:30:00');
        $actualIn = strtotime($markDate . ' ' . $checkInTime);
        if ($actualIn > $officeStart) {
            $lateMin = (int)(($actualIn - $officeStart) / 60);
        }
    }

    try {
        $fields = ['user_id', 'attendance_date', 'status'];
        $vals   = [$userId, $markDate, $status];
        $updates = ['status = VALUES(status)'];

        if ($checkInTime !== null) {
            $fields[] = 'check_in'; $vals[] = $checkInTime; $updates[] = 'check_in = VALUES(check_in)';
        } elseif (in_array($status, ['absent', 'leave', 'holiday'])) {
            $fields[] = 'check_in'; $vals[] = null; $updates[] = 'check_in = NULL';
        }

        if ($checkOutTime !== null) {
            $fields[] = 'check_out'; $vals[] = $checkOutTime; $updates[] = 'check_out = VALUES(check_out)';
        } elseif (in_array($status, ['absent', 'leave', 'holiday'])) {
            $fields[] = 'check_out'; $vals[] = null; $updates[] = 'check_out = NULL';
        }

        if ($hasWorkingHours) {
            $fields[] = 'working_hours'; $vals[] = $workingHours; $updates[] = 'working_hours = VALUES(working_hours)';
        }
        if ($hasOvertime) {
            $fields[] = 'overtime_hours'; $vals[] = $overtime; $updates[] = 'overtime_hours = VALUES(overtime_hours)';
        }
        if ($hasLateMinutes) {
            $fields[] = 'late_minutes'; $vals[] = $lateMin; $updates[] = 'late_minutes = VALUES(late_minutes)';
        }
        if ($hasNotes && $notes !== '') {
            $fields[] = 'notes'; $vals[] = $notes; $updates[] = 'notes = VALUES(notes)';
        }

        $placeholders = implode(',', array_fill(0, count($fields), '?'));
        $fieldList = implode(', ', array_map(fn($f) => "`$f`", $fields));
        $sql = "INSERT INTO `attendance` ($fieldList) VALUES ($placeholders)
                ON DUPLICATE KEY UPDATE " . implode(', ', $updates);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($vals);

        if (function_exists('log_audit')) {
            log_audit(
                'mark_attendance', 'attendance', $userId, null, null, null,
                "Manual mark: user=$userId date=$markDate status=$status" . ($notes ? " notes=$notes" : "")
            );
        }

        $dateLabel = date('d M Y', strtotime($markDate));
        $isBackDate = $markDate < $today;
        flash_success(($isBackDate ? "Back-date attendance marked for " : "Attendance marked for ") . $dateLabel);

    } catch (Exception $e) {
        flash_error('Failed to mark attendance: ' . $e->getMessage());
    }

    redirect($redirect);
}

// ============================================================
// HANDLE: Delete Attendance (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_attendance') {
    if (!$canManageAtt) {
        flash_error('Permission denied');
        redirect('all-attendance.php');
    }
    verify_csrf();

    $userId   = (int)($_POST['user_id'] ?? 0);
    $markDate = trim($_POST['mark_date'] ?? '');
    $redirect = $_POST['redirect'] ?? ('all-attendance.php?date=' . urlencode($markDate));

    if ($userId && preg_match('/^\d{4}-\d{2}-\d{2}$/', $markDate)) {
        try {
            $stmt = $pdo->prepare("DELETE FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $stmt->execute([$userId, $markDate]);

            if (function_exists('log_audit')) {
                log_audit('delete_attendance', 'attendance', $userId, null, null, null, "Deleted: $markDate");
            }
            flash_success('Attendance record deleted');
        } catch (Exception $e) {
            flash_error('Delete failed: ' . $e->getMessage());
        }
    }
    redirect($redirect);
}

// ============================================================
// HANDLE: Bulk Mark (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_mark') {
    if (!$canManageAtt) {
        flash_error('Permission denied');
        redirect('all-attendance.php');
    }
    verify_csrf();

    $markDate = trim($_POST['bulk_date'] ?? '');
    $status   = trim($_POST['bulk_status'] ?? 'present');
    $userIds  = array_map('intval', (array)($_POST['user_ids'] ?? []));
    $redirect = $_POST['redirect'] ?? ('all-attendance.php?date=' . urlencode($markDate));

    $validStatuses = ['present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'wfh'];
    if (!in_array($status, $validStatuses)) $status = 'present';

    if (!$markDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $markDate) || empty($userIds)) {
        flash_error('Please select employees and a valid date');
        redirect($redirect);
    }

    // Block future dates
    if ($markDate > $today) {
        flash_error('Cannot mark attendance for future dates');
        redirect($redirect);
    }

    try {
        $pdo->beginTransaction();

        $defaultIn = null;
        $defaultOut = null;
        $defaultHours = 0;
        if (in_array($status, ['present', 'wfh'])) {
            $defaultIn = '09:30:00';
            $defaultOut = '18:00:00';
            $defaultHours = 8.5;
        } elseif ($status === 'late') {
            $defaultIn = '10:30:00';
            $defaultOut = '18:00:00';
            $defaultHours = 7.5;
        } elseif ($status === 'half_day') {
            $defaultIn = '09:30:00';
            $defaultOut = '13:30:00';
            $defaultHours = 4;
        }

        foreach ($userIds as $uid) {
            $fields = ['user_id', 'attendance_date', 'status'];
            $vals   = [$uid, $markDate, $status];
            $updates = ['status = VALUES(status)'];

            if ($defaultIn !== null) {
                $fields[] = 'check_in'; $vals[] = $defaultIn; $updates[] = 'check_in = VALUES(check_in)';
            }
            if ($defaultOut !== null) {
                $fields[] = 'check_out'; $vals[] = $defaultOut; $updates[] = 'check_out = VALUES(check_out)';
            }
            if ($hasWorkingHours) {
                $fields[] = 'working_hours'; $vals[] = $defaultHours; $updates[] = 'working_hours = VALUES(working_hours)';
            }
            if ($hasLateMinutes) {
                $fields[] = 'late_minutes'; $vals[] = ($status === 'late' ? 60 : 0); $updates[] = 'late_minutes = VALUES(late_minutes)';
            }
            if ($hasNotes) {
                $fields[] = 'notes'; $vals[] = 'Bulk marked by admin'; $updates[] = 'notes = VALUES(notes)';
            }

            $ph = implode(',', array_fill(0, count($fields), '?'));
            $fList = implode(', ', array_map(fn($f) => "`$f`", $fields));
            $sql = "INSERT INTO `attendance` ($fList) VALUES ($ph)
                    ON DUPLICATE KEY UPDATE " . implode(', ', $updates);

            $stmt = $pdo->prepare($sql);
            $stmt->execute($vals);
        }

        $pdo->commit();
        $count = count($userIds);

        if (function_exists('log_audit')) {
            log_audit('bulk_mark_attendance', 'attendance', null, null, null, null,
                "Bulk marked $count employees as $status on $markDate");
        }

        $dateLabel = date('d M Y', strtotime($markDate));
        $isBackDate = $markDate < $today;
        flash_success(($isBackDate ? "Back-date: " : "") . "Bulk marked $count employee(s) as " . ucfirst($status) . " on $dateLabel");

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Bulk mark failed: ' . $e->getMessage());
    }

    redirect($redirect);
}

// ============================================================
// FILTERS
// ============================================================
$date        = $_GET['date'] ?? $today;
$dateTo      = $_GET['date_to'] ?? '';
$dept        = (int)($_GET['dept'] ?? 0);
$statusF     = $_GET['status'] ?? '';
$search      = trim($_GET['q'] ?? '');
$viewMode    = $_GET['view'] ?? 'table';
$rangeMode   = !empty($dateTo) ? 'range' : 'single';
if (!in_array($viewMode, ['table', 'grid', 'dept'])) $viewMode = 'table';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = $today;
if ($dateTo && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';

// ============================================================
// BUILD WHERE
// ============================================================
$userWhere = ["u.is_active = 1", "u.deleted_at IS NULL"];
$userParams = [];

if ($dept)   { $userWhere[] = "u.department_id = ?"; $userParams[] = $dept; }
if ($search) {
    $searchParts = ["u.full_name LIKE ?", "u.email LIKE ?"];
    $s = "%$search%";
    $userParams[] = $s;
    $userParams[] = $s;
    if ($hasEmployeeCode) { $searchParts[] = "u.employee_code LIKE ?"; $userParams[] = $s; }
    $userWhere[] = "(" . implode(" OR ", $searchParts) . ")";
}

$userWhereClause = implode(' AND ', $userWhere);

// ============================================================
// FETCH EMPLOYEES + ATTENDANCE
// ============================================================
$employees = [];
try {
    $sql = "SELECT u.id AS user_id, u.full_name, u.avatar, u.email";
    if ($hasEmployeeCode) $sql .= ", u.employee_code";
    $sql .= ", u.designation, u.department_id, d.name AS dept_name";

    if ($rangeMode === 'range') {
        $sql .= ", 
            (SELECT COUNT(*) FROM attendance WHERE user_id = u.id AND attendance_date BETWEEN ? AND ? AND status IN ('present','late','wfh')) AS present_days,
            (SELECT COUNT(*) FROM attendance WHERE user_id = u.id AND attendance_date BETWEEN ? AND ? AND status = 'late') AS late_days,
            (SELECT COUNT(*) FROM attendance WHERE user_id = u.id AND attendance_date BETWEEN ? AND ? AND status = 'absent') AS absent_days,
            (SELECT COUNT(*) FROM attendance WHERE user_id = u.id AND attendance_date BETWEEN ? AND ? AND status = 'leave') AS leave_days,
            " . ($hasWorkingHours ? "(SELECT COALESCE(SUM(working_hours),0) FROM attendance WHERE user_id = u.id AND attendance_date BETWEEN ? AND ?)" : "0") . " AS total_hours
        ";
        $sql .= " FROM users u
                  LEFT JOIN departments d ON u.department_id = d.id
                  WHERE $userWhereClause
                  ORDER BY u.full_name";

        $rangeParams = [$date, $dateTo, $date, $dateTo, $date, $dateTo, $date, $dateTo, $date, $dateTo];
        $params = array_merge($rangeParams, $userParams);

    } else {
        $sql .= ", a.check_in, a.check_out, a.status AS att_status";
        if ($hasWorkingHours) $sql .= ", a.working_hours";
        if ($hasLateMinutes)  $sql .= ", a.late_minutes";
        if ($hasOvertime)     $sql .= ", a.overtime_hours";
        if ($hasNotes)        $sql .= ", a.notes";
        $sql .= " FROM users u
                  LEFT JOIN departments d ON u.department_id = d.id
                  LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
                  WHERE $userWhereClause
                  ORDER BY u.full_name";
        $params = array_merge([$date], $userParams);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('all-attendance error: ' . $e->getMessage());
}

// Apply status filter
if ($statusF && $rangeMode === 'single') {
    $employees = array_values(array_filter($employees, function($e) use ($statusF) {
        if ($statusF === 'not_marked') return empty($e['att_status']);
        return ($e['att_status'] ?? '') === $statusF;
    }));
}

// ============================================================
// STATS
// ============================================================
$stats = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'not_marked' => 0, 'wfh' => 0, 'half_day' => 0];
$totalEmployees = count($employees);
foreach ($employees as $e) {
    $st = $e['att_status'] ?? null;
    if (!$st) $stats['not_marked']++;
    elseif (isset($stats[$st])) $stats[$st]++;
}

// ============================================================
// DEPT STATS
// ============================================================
$deptStats = [];
if ($rangeMode === 'single') {
    foreach ($employees as $e) {
        $dn = $e['dept_name'] ?? 'Unassigned';
        if (!isset($deptStats[$dn])) {
            $deptStats[$dn] = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'not_marked' => 0, 'total' => 0];
        }
        $deptStats[$dn]['total']++;
        $st = $e['att_status'] ?? null;
        if (!$st) $deptStats[$dn]['not_marked']++;
        elseif (isset($deptStats[$dn][$st])) $deptStats[$dn][$st]++;
    }
    uasort($deptStats, fn($a, $b) => $b['total'] - $a['total']);
}

// ============================================================
// HOURLY PATTERN
// ============================================================
$hourlyPattern = array_fill(0, 24, 0);
if ($rangeMode === 'single') {
    foreach ($employees as $e) {
        if (!empty($e['check_in'])) {
            $h = (int)date('G', strtotime($e['check_in']));
            if ($h >= 0 && $h < 24) $hourlyPattern[$h]++;
        }
    }
}

// ============================================================
// DEPARTMENTS
// ============================================================
$departments = [];
try {
    $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
} catch (Exception $e) {}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . $date . ($dateTo ? '_to_' . $dateTo : '') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($rangeMode === 'range') {
        fputcsv($out, ['Employee', 'Department', 'Present Days', 'Late Days', 'Absent Days', 'Leave Days', 'Total Hours']);
        foreach ($employees as $e) {
            fputcsv($out, [
                $e['full_name'], $e['dept_name'] ?? '',
                $e['present_days'] ?? 0, $e['late_days'] ?? 0,
                $e['absent_days'] ?? 0, $e['leave_days'] ?? 0,
                number_format((float)($e['total_hours'] ?? 0), 1)
            ]);
        }
    } else {
        fputcsv($out, ['Employee', 'Code', 'Department', 'Check In', 'Check Out', 'Hours', 'Late (min)', 'Status', 'Notes']);
        foreach ($employees as $e) {
            fputcsv($out, [
                $e['full_name'], $e['employee_code'] ?? '', $e['dept_name'] ?? '',
                !empty($e['check_in']) ? date('h:i A', strtotime($e['check_in'])) : '',
                !empty($e['check_out']) ? date('h:i A', strtotime($e['check_out'])) : '',
                $hasWorkingHours ? number_format((float)($e['working_hours'] ?? 0), 2) : '',
                $hasLateMinutes ? (int)($e['late_minutes'] ?? 0) : '',
                $e['att_status'] ?? 'not_marked',
                $e['notes'] ?? ''
            ]);
        }
    }
    fclose($out);
    exit;
}

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
$isToday = $date === $today;
$isPastDate = $date < $today;

function qs($overrides = []) {
    return http_build_query(array_merge($_GET, $overrides));
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/all-attendance.css">

<div class="aa-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="aa-hero">
        <div class="aa-hero-inner">
            <div>
                <h1>👥 All Employees Attendance</h1>
                <p>Monitor & manage daily attendance across the organization</p>
                <div style="margin-top:12px;">
                    <span class="aa-live">
                        <span class="aa-live-dot"></span>
                        Live • <?= date('h:i A') ?>
                    </span>
                </div>
            </div>
            <div class="aa-hero-actions">
                <div class="aa-date-nav">
                    <a href="?<?= qs(['date' => $prevDate]) ?>" class="aa-date-btn" title="Previous day">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <div class="aa-date-label">
                        <?= date('d M Y', strtotime($date)) ?>
                        <span class="aa-date-sub">
                            <?= date('l', strtotime($date)) ?>
                            <?= $isToday ? ' • Today' : ($isPastDate ? ' • Past Date' : '') ?>
                        </span>
                    </div>
                    <a href="?<?= qs(['date' => $nextDate]) ?>" 
                       class="aa-date-btn <?= $isToday ? 'disabled' : '' ?>"
                       title="Next day">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <?php if ($canManageAtt && $rangeMode === 'single'): ?>
                <button type="button" class="aa-hero-btn primary" onclick="openMarkModal()">
                    <i class="bi bi-pencil-square"></i> Mark Attendance
                </button>
                <?php endif; ?>

                <a href="?<?= qs(['export' => 'csv']) ?>" class="aa-hero-btn">
                    <i class="bi bi-download"></i> Export
                </a>
            </div>
        </div>
    </div>

    <?php if ($canManageAtt && $rangeMode === 'single'): ?>
    <div>
        <span class="aa-admin-hint">
            <i class="bi bi-shield-check"></i>
            Admin Mode: Mark, edit or delete any employee's attendance
        </span>
        <?php if ($isPastDate): ?>
        <span class="aa-past-date-hint">
            <i class="bi bi-clock-history"></i>
            Back-date mode: <?= date('d M Y', strtotime($date)) ?>
        </span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- QUICK DATE TABS -->
    <div class="aa-quick-dates">
        <a href="?date=<?= date('Y-m-d') ?>" 
           class="aa-quick-date <?= $isToday ? 'active' : '' ?>">
            <i class="bi bi-calendar-day"></i> Today
        </a>
        <a href="?date=<?= date('Y-m-d', strtotime('-1 day')) ?>" 
           class="aa-quick-date <?= $date === date('Y-m-d', strtotime('-1 day')) ? 'active' : '' ?>">
            <i class="bi bi-calendar-minus"></i> Yesterday
        </a>
        <a href="?date=<?= date('Y-m-d', strtotime('-7 days')) ?>&date_to=<?= date('Y-m-d') ?>" 
           class="aa-quick-date <?= $rangeMode === 'range' && $date === date('Y-m-d', strtotime('-7 days')) ? 'active' : '' ?>">
            <i class="bi bi-calendar-week"></i> Last 7 Days
        </a>
        <a href="?date=<?= date('Y-m-01') ?>&date_to=<?= date('Y-m-t') ?>" 
           class="aa-quick-date <?= $rangeMode === 'range' && $date === date('Y-m-01') ? 'active' : '' ?>">
            <i class="bi bi-calendar-month"></i> This Month
        </a>
    </div>

    <!-- KPI GRID -->
    <div class="aa-kpi-grid">
        <a href="?<?= qs(['status' => '']) ?>" class="aa-kpi <?= $statusF === '' ? 'active' : '' ?>" 
           style="--aa-c:#2563EB;--aa-bg:#eff6ff;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-people-fill"></i></div>
                <span class="aa-kpi-pct">100%</span>
            </div>
            <div class="aa-kpi-val"><?= $totalEmployees ?></div>
            <div class="aa-kpi-lbl">Total</div>
        </a>

        <a href="?<?= qs(['status' => 'present']) ?>" class="aa-kpi <?= $statusF === 'present' ? 'active' : '' ?>" 
           style="--aa-c:#10b981;--aa-bg:#d1fae5;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
                <span class="aa-kpi-pct"><?= $totalEmployees > 0 ? round(($stats['present'] / $totalEmployees) * 100) : 0 ?>%</span>
            </div>
            <div class="aa-kpi-val"><?= $stats['present'] ?></div>
            <div class="aa-kpi-lbl">Present</div>
        </a>

        <a href="?<?= qs(['status' => 'late']) ?>" class="aa-kpi <?= $statusF === 'late' ? 'active' : '' ?>" 
           style="--aa-c:#f59e0b;--aa-bg:#fef3c7;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-clock-history"></i></div>
                <span class="aa-kpi-pct"><?= $totalEmployees > 0 ? round(($stats['late'] / $totalEmployees) * 100) : 0 ?>%</span>
            </div>
            <div class="aa-kpi-val"><?= $stats['late'] ?></div>
            <div class="aa-kpi-lbl">Late</div>
        </a>

        <a href="?<?= qs(['status' => 'absent']) ?>" class="aa-kpi <?= $statusF === 'absent' ? 'active' : '' ?>" 
           style="--aa-c:#dc2626;--aa-bg:#fee2e2;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
                <span class="aa-kpi-pct"><?= $totalEmployees > 0 ? round(($stats['absent'] / $totalEmployees) * 100) : 0 ?>%</span>
            </div>
            <div class="aa-kpi-val"><?= $stats['absent'] ?></div>
            <div class="aa-kpi-lbl">Absent</div>
        </a>

        <a href="?<?= qs(['status' => 'leave']) ?>" class="aa-kpi <?= $statusF === 'leave' ? 'active' : '' ?>" 
           style="--aa-c:#8b5cf6;--aa-bg:#ede9fe;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-airplane-fill"></i></div>
                <span class="aa-kpi-pct"><?= $totalEmployees > 0 ? round(($stats['leave'] / $totalEmployees) * 100) : 0 ?>%</span>
            </div>
            <div class="aa-kpi-val"><?= $stats['leave'] ?></div>
            <div class="aa-kpi-lbl">Leave</div>
        </a>

        <a href="?<?= qs(['status' => 'not_marked']) ?>" class="aa-kpi <?= $statusF === 'not_marked' ? 'active' : '' ?>" 
           style="--aa-c:#94a3b8;--aa-bg:#f1f5f9;">
            <div class="aa-kpi-top">
                <div class="aa-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
                <span class="aa-kpi-pct"><?= $totalEmployees > 0 ? round(($stats['not_marked'] / $totalEmployees) * 100) : 0 ?>%</span>
            </div>
            <div class="aa-kpi-val"><?= $stats['not_marked'] ?></div>
            <div class="aa-kpi-lbl">Not Marked</div>
        </a>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="aa-toolbar" id="aaFilterForm">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <?php if ($dateTo): ?><input type="hidden" name="date_to" value="<?= e($dateTo) ?>"><?php endif; ?>
        <?php if ($statusF): ?><input type="hidden" name="status" value="<?= e($statusF) ?>"><?php endif; ?>
        <?php if ($viewMode !== 'table'): ?><input type="hidden" name="view" value="<?= e($viewMode) ?>"><?php endif; ?>

        <div class="aa-toolbar-left">
            <div class="aa-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="aaSearch" value="<?= e($search) ?>" 
                       placeholder="Search employee..." autocomplete="off">
            </div>

            <select name="dept" class="aa-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $dept==$d['id']?'selected':'' ?>>
                        <?= e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!empty($search) || $dept): ?>
                <a href="all-attendance.php?date=<?= e($date) ?>" class="aa-tool-btn" style="color:#dc2626;">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
            <?php endif; ?>
        </div>

        <div class="aa-toolbar-right">
            <?php if ($canManageAtt && $rangeMode === 'single' && !empty($employees)): ?>
                <button type="button" class="aa-tool-btn" id="selectAllBtn">
                    <i class="bi bi-check2-square"></i> Select All
                </button>
            <?php endif; ?>

            <div class="aa-view-toggle">
                <a href="?<?= qs(['view' => 'table']) ?>" class="<?= $viewMode === 'table' ? 'active' : '' ?>" title="Table">
                    <i class="bi bi-table"></i>
                </a>
                <a href="?<?= qs(['view' => 'grid']) ?>" class="<?= $viewMode === 'grid' ? 'active' : '' ?>" title="Grid">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </a>
                <a href="?<?= qs(['view' => 'dept']) ?>" class="<?= $viewMode === 'dept' ? 'active' : '' ?>" title="By Department">
                    <i class="bi bi-diagram-3-fill"></i>
                </a>
            </div>

            <button type="button" class="aa-tool-btn" id="refreshBtn" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
    </form>

    <!-- CHARTS -->
    <?php if ($rangeMode === 'single' && $totalEmployees > 0): ?>
    <div class="aa-charts-row">
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-graph-up"></i> Check-in Pattern (Hourly)</h5>
            </div>
            <div class="aa-card-body">
                <div class="aa-chart-box"><canvas id="hourlyChart"></canvas></div>
            </div>
        </div>
        <div class="aa-card">
            <div class="aa-card-head">
                <h5 class="aa-card-title"><i class="bi bi-pie-chart-fill"></i> Status Distribution</h5>
            </div>
            <div class="aa-card-body">
                <div class="aa-chart-box"><canvas id="statusChart"></canvas></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- CONTENT -->
    <?php if (empty($employees)): ?>

        <div class="aa-card">
            <div class="aa-empty">
                <i class="bi bi-people"></i>
                <h5>No employees found</h5>
                <p>Try adjusting filters or selecting a different date</p>
            </div>
        </div>

    <?php elseif ($viewMode === 'table'): ?>

        <div class="aa-table-wrap">
            <div style="overflow-x:auto;">
                <table class="aa-table">
                    <thead>
                        <?php if ($rangeMode === 'range'): ?>
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th style="text-align:center;">Present</th>
                                <th style="text-align:center;">Late</th>
                                <th style="text-align:center;">Absent</th>
                                <th style="text-align:center;">Leave</th>
                                <th style="text-align:center;">Total Hours</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <?php if ($canManageAtt): ?>
                                    <th style="width:36px;"><input type="checkbox" class="aa-check" id="selectAllCheck"></th>
                                <?php endif; ?>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <?php if ($hasLateMinutes): ?><th>Late</th><?php endif; ?>
                                <th>Status</th>
                                <?php if ($canManageAtt): ?><th style="text-align:right;">Actions</th><?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                    <?php if ($rangeMode === 'range'): 
                        foreach ($employees as $e): ?>
                        <tr>
                            <td>
                                <div class="aa-emp-cell">
                                    <img src="<?= e(get_avatar_url($e['avatar'], $e['full_name'])) ?>" alt="">
                                    <div>
                                        <div class="aa-emp-name"><?= e($e['full_name']) ?></div>
                                        <?php if (!empty($e['employee_code'])): ?>
                                            <div class="aa-emp-code"><?= e($e['employee_code']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($e['dept_name'] ?? '—') ?></small></td>
                            <td style="text-align:center;"><span class="aa-badge present"><?= (int)($e['present_days'] ?? 0) ?></span></td>
                            <td style="text-align:center;"><span class="aa-badge late"><?= (int)($e['late_days'] ?? 0) ?></span></td>
                            <td style="text-align:center;"><span class="aa-badge absent"><?= (int)($e['absent_days'] ?? 0) ?></span></td>
                            <td style="text-align:center;"><span class="aa-badge leave"><?= (int)($e['leave_days'] ?? 0) ?></span></td>
                            <td style="text-align:center;"><strong style="color:#2563EB;font-size:13px;"><?= number_format((float)($e['total_hours'] ?? 0), 1) ?>h</strong></td>
                        </tr>
                    <?php endforeach; else:
                        foreach ($employees as $e):
                            $statusKey = $e['att_status'] ?? 'not_marked';
                            $empData = [
                                "id" => (int)$e["user_id"],
                                "name" => $e["full_name"],
                                "code" => $e["employee_code"] ?? "",
                                "email" => $e["email"] ?? "",
                                "designation" => $e["designation"] ?? "",
                                "dept" => $e["dept_name"] ?? "",
                                "avatar" => get_avatar_url($e["avatar"], $e["full_name"]),
                                "check_in" => $e["check_in"] ?? null,
                                "check_out" => $e["check_out"] ?? null,
                                "hours" => $hasWorkingHours ? (float)($e["working_hours"] ?? 0) : 0,
                                "late_min" => $hasLateMinutes ? (int)($e["late_minutes"] ?? 0) : 0,
                                "notes" => $e["notes"] ?? "",
                                "status" => $statusKey,
                                "date" => $date
                            ];
                    ?>
                        <tr data-emp='<?= e(json_encode($empData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
                            <?php if ($canManageAtt): ?>
                                <td>
                                    <input type="checkbox" class="aa-check emp-check" 
                                           value="<?= $e['user_id'] ?>"
                                           data-name="<?= e($e['full_name']) ?>">
                                </td>
                            <?php endif; ?>
                            <td>
                                <div class="aa-emp-cell">
                                    <img src="<?= e(get_avatar_url($e['avatar'], $e['full_name'])) ?>" alt="">
                                    <div>
                                        <div class="aa-emp-name"><?= e($e['full_name']) ?></div>
                                        <?php if (!empty($e['employee_code'])): ?>
                                            <div class="aa-emp-code"><?= e($e['employee_code']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($e['dept_name'] ?? '—') ?></small></td>
                            <td>
                                <?php if (!empty($e['check_in'])): ?>
                                    <span style="font-family:monospace;font-weight:700;font-size:12.5px;<?= $statusKey === 'late' ? 'color:#d97706;' : '' ?>">
                                        <?= date('h:i A', strtotime($e['check_in'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($e['check_out'])): ?>
                                    <span style="font-family:monospace;font-weight:700;font-size:12.5px;">
                                        <?= date('h:i A', strtotime($e['check_out'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasWorkingHours && (float)($e['working_hours'] ?? 0) > 0): ?>
                                    <strong style="color:#059669;font-size:12.5px;"><?= number_format((float)$e['working_hours'], 1) ?>h</strong>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($hasLateMinutes): ?>
                            <td>
                                <?php if ((int)($e['late_minutes'] ?? 0) > 0): ?>
                                    <span style="color:#dc2626;font-weight:800;font-size:12px;"><?= (int)$e['late_minutes'] ?>m</span>
                                <?php else: ?>
                                    <span style="color:#cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="aa-badge <?= e($statusKey) ?>">
                                    <?= ucfirst(str_replace('_', ' ', $statusKey)) ?>
                                </span>
                            </td>
                            <?php if ($canManageAtt): ?>
                            <td style="text-align:right;">
                                <div class="aa-row-actions">
                                    <button type="button" class="aa-icon-btn mark" 
                                            onclick='openMarkModal(<?= json_encode($empData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                                            title="Mark/Edit Attendance">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <?php if ($statusKey !== 'not_marked'): ?>
                                    <button type="button" class="aa-icon-btn delete"
                                            onclick="deleteAttendance(<?= (int)$e['user_id'] ?>, '<?= e($e['full_name']) ?>')"
                                            title="Delete Record">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($viewMode === 'grid'): ?>

        <div class="aa-grid">
            <?php foreach ($employees as $e): 
                $statusKey = $e['att_status'] ?? 'not_marked';
                $empData = [
                    "id" => (int)$e["user_id"],
                    "name" => $e["full_name"],
                    "code" => $e["employee_code"] ?? "",
                    "email" => $e["email"] ?? "",
                    "designation" => $e["designation"] ?? "",
                    "dept" => $e["dept_name"] ?? "",
                    "avatar" => get_avatar_url($e["avatar"], $e["full_name"]),
                    "check_in" => $e["check_in"] ?? null,
                    "check_out" => $e["check_out"] ?? null,
                    "hours" => $hasWorkingHours ? (float)($e["working_hours"] ?? 0) : 0,
                    "late_min" => $hasLateMinutes ? (int)($e["late_minutes"] ?? 0) : 0,
                    "notes" => $e["notes"] ?? "",
                    "status" => $statusKey,
                    "date" => $date
                ];
            ?>
                <div class="aa-grid-card <?= e($statusKey) ?>" data-emp='<?= e(json_encode($empData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
                    <div class="aa-grid-head">
                        <img src="<?= e(get_avatar_url($e['avatar'], $e['full_name'])) ?>" class="aa-grid-avatar" alt="">
                        <div class="aa-grid-info">
                            <div class="aa-grid-name"><?= e($e['full_name']) ?></div>
                            <div class="aa-grid-role"><?= e($e['designation'] ?? $e['dept_name'] ?? '—') ?></div>
                        </div>
                        <?php if ($canManageAtt): ?>
                        <button type="button" class="aa-icon-btn mark" 
                                onclick='event.stopPropagation(); openMarkModal(<?= json_encode($empData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                                title="Mark/Edit">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <div class="aa-grid-time">
                        <div class="aa-grid-time-item">
                            <div class="aa-grid-time-lbl">In</div>
                            <div class="aa-grid-time-val"><?= !empty($e['check_in']) ? date('h:i A', strtotime($e['check_in'])) : '—' ?></div>
                        </div>
                        <div class="aa-grid-time-item">
                            <div class="aa-grid-time-lbl">Out</div>
                            <div class="aa-grid-time-val"><?= !empty($e['check_out']) ? date('h:i A', strtotime($e['check_out'])) : '—' ?></div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="aa-badge <?= e($statusKey) ?>">
                            <?= ucfirst(str_replace('_', ' ', $statusKey)) ?>
                        </span>
                        <?php if ($hasWorkingHours && (float)($e['working_hours'] ?? 0) > 0): ?>
                            <strong style="color:#2563EB;font-size:13px;"><?= number_format((float)$e['working_hours'], 1) ?>h</strong>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: // DEPT ?>

        <?php if (empty($deptStats)): ?>
            <div class="aa-card">
                <div class="aa-empty">
                    <i class="bi bi-building"></i>
                    <h5>No data to display</h5>
                    <p>Department view only available for single-day reports</p>
                </div>
            </div>
        <?php else: ?>
            <div class="aa-dept-list">
                <?php foreach ($deptStats as $deptName => $ds): 
                    $total = max(1, $ds['total']);
                ?>
                    <div class="aa-dept-row">
                        <div class="aa-dept-head">
                            <div class="aa-dept-name">
                                <i class="bi bi-building" style="color:#2563EB;"></i>
                                <?= e($deptName) ?>
                            </div>
                            <div class="aa-dept-count"><?= $ds['total'] ?> employee<?= $ds['total'] != 1 ? 's' : '' ?></div>
                        </div>
                        <div class="aa-dept-bar">
                            <?php if ($ds['present'] > 0): ?>
                                <div class="aa-dept-bar-seg" style="width:<?= ($ds['present'] / $total) * 100 ?>%;background:#10b981;"></div>
                            <?php endif; ?>
                            <?php if ($ds['late'] > 0): ?>
                                <div class="aa-dept-bar-seg" style="width:<?= ($ds['late'] / $total) * 100 ?>%;background:#f59e0b;"></div>
                            <?php endif; ?>
                            <?php if ($ds['absent'] > 0): ?>
                                <div class="aa-dept-bar-seg" style="width:<?= ($ds['absent'] / $total) * 100 ?>%;background:#ef4444;"></div>
                            <?php endif; ?>
                            <?php if ($ds['leave'] > 0): ?>
                                <div class="aa-dept-bar-seg" style="width:<?= ($ds['leave'] / $total) * 100 ?>%;background:#8b5cf6;"></div>
                            <?php endif; ?>
                            <?php if ($ds['not_marked'] > 0): ?>
                                <div class="aa-dept-bar-seg" style="width:<?= ($ds['not_marked'] / $total) * 100 ?>%;background:#cbd5e1;"></div>
                            <?php endif; ?>
                        </div>
                        <div class="aa-dept-legend">
                            <span class="aa-dept-legend-item"><span class="aa-dept-legend-dot" style="background:#10b981;"></span> Present: <strong><?= $ds['present'] ?></strong></span>
                            <span class="aa-dept-legend-item"><span class="aa-dept-legend-dot" style="background:#f59e0b;"></span> Late: <strong><?= $ds['late'] ?></strong></span>
                            <span class="aa-dept-legend-item"><span class="aa-dept-legend-dot" style="background:#ef4444;"></span> Absent: <strong><?= $ds['absent'] ?></strong></span>
                            <span class="aa-dept-legend-item"><span class="aa-dept-legend-dot" style="background:#8b5cf6;"></span> Leave: <strong><?= $ds['leave'] ?></strong></span>
                            <span class="aa-dept-legend-item"><span class="aa-dept-legend-dot" style="background:#cbd5e1;"></span> Not Marked: <strong><?= $ds['not_marked'] ?></strong></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<!-- ============================================================
     MARK ATTENDANCE MODAL (with back-date support)
     ============================================================ -->
<?php if ($canManageAtt): ?>
<div class="aa-modal-overlay" id="markModal">
    <form class="aa-modal" method="POST" id="markForm" onsubmit="return prepareSubmit()">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="mark_attendance">
        <input type="hidden" name="user_id" id="markUserId">
        <input type="hidden" name="redirect" value="<?= e(qs()) ?>">

        <div class="aa-modal-head">
            <div>
                <h5 class="aa-modal-title">
                    <i class="bi bi-pencil-square"></i> Mark Attendance
                </h5>
                <div class="aa-modal-sub" id="markSub">Set manual attendance for the selected employee</div>
            </div>
            <button type="button" class="aa-modal-close" onclick="closeMarkModal()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="aa-modal-body">

            <!-- Date Picker (back-date support) -->
            <div class="aa-field-group">
                <label class="aa-label">
                    <i class="bi bi-calendar-event"></i> Attendance Date <span style="color:#dc2626;">*</span>
                </label>
                <input type="date" 
                       class="aa-input" 
                       name="mark_date" 
                       id="markDate" 
                       value="<?= e($date) ?>" 
                       max="<?= e($today) ?>" 
                       required
                       onchange="onDateChange(this.value)">
                <div class="aa-date-warning" id="dateWarning" style="display:none;">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>Back-date marking: <strong id="dateWarningText"></strong></span>
                </div>
            </div>

            <!-- Employee picker (when opened via hero button) -->
            <div class="aa-field-group" id="empPickerGroup" style="display:none;">
                <label class="aa-label">
                    <i class="bi bi-person-badge"></i> Select Employee <span style="color:#dc2626;">*</span>
                </label>
                <select class="aa-emp-select" id="empPicker" onchange="onEmployeeChange(this.value)">
                    <option value="">— Choose an employee —</option>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= (int)$e['user_id'] ?>"
                                data-emp='<?= e(json_encode([
                                    "id" => (int)$e["user_id"],
                                    "name" => $e["full_name"],
                                    "code" => $e["employee_code"] ?? "",
                                    "email" => $e["email"] ?? "",
                                    "designation" => $e["designation"] ?? "",
                                    "dept" => $e["dept_name"] ?? "",
                                    "avatar" => get_avatar_url($e["avatar"], $e["full_name"]),
                                    "check_in" => $e["check_in"] ?? null,
                                    "check_out" => $e["check_out"] ?? null,
                                    "hours" => $hasWorkingHours ? (float)($e["working_hours"] ?? 0) : 0,
                                    "late_min" => $hasLateMinutes ? (int)($e["late_minutes"] ?? 0) : 0,
                                    "notes" => $e["notes"] ?? "",
                                    "status" => $e["att_status"] ?? 'not_marked',
                                    "date" => $date
                                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
                            <?= e($e['full_name']) ?><?= !empty($e['employee_code']) ? ' (' . e($e['employee_code']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Employee preview -->
            <div class="aa-modal-emp" id="markEmpPreview">
                <img src="" alt="" id="markEmpAvatar">
                <div>
                    <div class="aa-modal-emp-name" id="markEmpName">—</div>
                    <div class="aa-modal-emp-role" id="markEmpRole">—</div>
                </div>
            </div>

            <!-- Quick actions -->
            <label class="aa-label">Quick Actions</label>
            <div class="aa-quick-mark">
                <button type="button" class="aa-quick-btn" onclick="quickMark('present')" style="--q-color:#10b981;">
                    <i class="bi bi-check-circle-fill"></i> Present
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('late')" style="--q-color:#f59e0b;">
                    <i class="bi bi-clock-history"></i> Late
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('half_day')" style="--q-color:#06b6d4;">
                    <i class="bi bi-circle-half"></i> Half Day
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('absent')" style="--q-color:#dc2626;">
                    <i class="bi bi-x-circle-fill"></i> Absent
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('leave')" style="--q-color:#8b5cf6;">
                    <i class="bi bi-airplane-fill"></i> Leave
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('wfh')" style="--q-color:#0ea5e9;">
                    <i class="bi bi-house-fill"></i> WFH
                </button>
                <button type="button" class="aa-quick-btn" onclick="quickMark('holiday')" style="--q-color:#6366f1;">
                    <i class="bi bi-star-fill"></i> Holiday
                </button>
            </div>

            <!-- Status -->
            <div class="aa-field-group">
                <label class="aa-label">Status</label>
                <div class="aa-status-picker">
                    <?php 
                    $statusOptions = [
                        'present'  => ['label' => 'Present', 'icon' => 'check-circle-fill', 'color' => '#10b981'],
                        'late'     => ['label' => 'Late', 'icon' => 'clock-history', 'color' => '#f59e0b'],
                        'half_day' => ['label' => 'Half', 'icon' => 'circle-half', 'color' => '#06b6d4'],
                        'absent'   => ['label' => 'Absent', 'icon' => 'x-circle-fill', 'color' => '#dc2626'],
                        'leave'    => ['label' => 'Leave', 'icon' => 'airplane-fill', 'color' => '#8b5cf6'],
                        'wfh'      => ['label' => 'WFH', 'icon' => 'house-fill', 'color' => '#0ea5e9'],
                        'holiday'  => ['label' => 'Holiday', 'icon' => 'star-fill', 'color' => '#6366f1'],
                    ];
                    foreach ($statusOptions as $key => $opt):
                    ?>
                        <div class="aa-status-opt" style="--s-color:<?= $opt['color'] ?>;">
                            <input type="radio" id="status_<?= $key ?>" name="status" value="<?= $key ?>" 
                                   onchange="onStatusChange(this.value)">
                            <label for="status_<?= $key ?>">
                                <i class="bi bi-<?= $opt['icon'] ?>"></i>
                                <?= $opt['label'] ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Times -->
            <div class="aa-grid-2">
                <div class="aa-field-group">
                    <label class="aa-label">Check In</label>
                    <input type="time" class="aa-input" name="check_in" id="markCheckIn" step="60">
                </div>
                <div class="aa-field-group">
                    <label class="aa-label">Check Out</label>
                    <input type="time" class="aa-input" name="check_out" id="markCheckOut" step="60">
                </div>
            </div>

            <!-- Preview -->
            <div class="aa-preview" id="markPreview">
                <i class="bi bi-clock-fill"></i>
                <span class="label">Working hours:</span>
                <span id="markHoursPreview" style="font-weight:900;">0.00h</span>
            </div>

            <?php if ($hasLateMinutes): ?>
            <div class="aa-field-group">
                <label class="aa-label">Late Minutes (optional)</label>
                <input type="number" class="aa-input" name="late_minutes" id="markLateMin" 
                       value="0" min="0" max="480" step="1">
            </div>
            <?php endif; ?>

            <?php if ($hasNotes): ?>
            <div class="aa-field-group">
                <label class="aa-label">Notes / Reason</label>
                <textarea class="aa-textarea" name="notes" id="markNotes" 
                          placeholder="e.g. Client meeting, forgot to punch out, medical emergency..."></textarea>
            </div>
            <?php endif; ?>
        </div>

        <div class="aa-modal-actions">
            <button type="button" class="aa-modal-btn ghost" onclick="closeMarkModal()">
                Cancel
            </button>
            <button type="submit" class="aa-modal-btn primary" id="markSubmitBtn">
                <i class="bi bi-check-lg"></i> Save Attendance
            </button>
        </div>
    </form>
</div>

<!-- Hidden delete form -->
<form method="POST" id="deleteForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="delete_attendance">
    <input type="hidden" name="user_id" id="delUserId">
    <input type="hidden" name="mark_date" id="delDate" value="<?= e($date) ?>">
    <input type="hidden" name="redirect" value="<?= e(qs()) ?>">
</form>

<!-- Hidden bulk form -->
<form method="POST" id="bulkForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="bulk_mark">
    <input type="hidden" name="bulk_date" id="bulkDateHidden" value="<?= e($date) ?>">
    <input type="hidden" name="bulk_status" id="bulkStatus" value="present">
    <input type="hidden" name="redirect" value="<?= e(qs()) ?>">
    <div id="bulkUsersContainer"></div>
</form>

<!-- Bulk action bar -->
<div class="aa-bulk-bar" id="bulkBar">
    <span class="aa-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:13px;">selected</span>
    <span style="opacity:0.5;">|</span>

    <!-- Back-date picker -->
    <div style="display:flex;align-items:center;gap:6px;">
        <span style="font-weight:700;font-size:12px;opacity:0.85;">
            <i class="bi bi-calendar-event"></i> Date:
        </span>
        <input type="date" 
               class="aa-bulk-date-input" 
               id="bulkDate" 
               value="<?= e($date) ?>" 
               max="<?= e($today) ?>"
               onchange="document.getElementById('bulkDateHidden').value = this.value">
    </div>

    <span style="opacity:0.5;">|</span>
    <span style="font-weight:700;font-size:12.5px;opacity:0.85;">Mark as:</span>
    <button type="button" class="aa-bulk-btn primary" onclick="bulkMark('present')">
        <i class="bi bi-check-circle-fill"></i> Present
    </button>
    <button type="button" class="aa-bulk-btn" onclick="bulkMark('late')">
        <i class="bi bi-clock-history"></i> Late
    </button>
    <button type="button" class="aa-bulk-btn" onclick="bulkMark('absent')">
        <i class="bi bi-x-circle-fill"></i> Absent
    </button>
    <button type="button" class="aa-bulk-btn" onclick="bulkMark('leave')">
        <i class="bi bi-airplane-fill"></i> Leave
    </button>
    <button type="button" class="aa-bulk-btn" onclick="bulkMark('wfh')">
        <i class="bi bi-house-fill"></i> WFH
    </button>
    <button type="button" class="aa-bulk-btn" onclick="clearSelection()">
        <i class="bi bi-x-lg"></i>
    </button>
</div>
<?php endif; ?>

<!-- TOAST -->
<div class="aa-toast" id="aaToast"></div>

<script>
/* ============================================================
   ALL ATTENDANCE v3.2 SCRIPT
   ============================================================ */
const AA_DATE = '<?= e($date) ?>';
const AA_TODAY = '<?= e($today) ?>';
const AA_CAN_MANAGE = <?= $canManageAtt ? 'true' : 'false' ?>;

/* Toast */
function aaToast(msg, type = '') {
    const t = document.getElementById('aaToast');
    t.className = 'aa-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 3200);
}

/* Search debounce */
(function() {
    const input = document.getElementById('aaSearch');
    const form = document.getElementById('aaFilterForm');
    if (!input || !form) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 600);
    });
})();

/* Refresh button */
document.getElementById('refreshBtn')?.addEventListener('click', function() {
    const icon = this.querySelector('i');
    icon.style.animation = 'spin 0.6s linear';
    setTimeout(() => location.reload(), 300);
});

/* ============================================================
   MARK ATTENDANCE MODAL
   ============================================================ */
let currentEmp = null;

window.openMarkModal = function(emp = null) {
    if (!AA_CAN_MANAGE) return;
    const modal = document.getElementById('markModal');
    if (!modal) return;

    currentEmp = emp;

    // Reset form
    document.getElementById('markForm').reset();

    // Set date = current view date
    const dateEl = document.getElementById('markDate');
    if (dateEl) {
        dateEl.value = AA_DATE;
        onDateChange(AA_DATE);
    }
    document.getElementById('bulkDateHidden') && (document.getElementById('bulkDateHidden').value = AA_DATE);

    const empPickerGroup = document.getElementById('empPickerGroup');
    const empPreview = document.getElementById('markEmpPreview');

    if (emp) {
        // Specific employee clicked from row
        if (empPickerGroup) empPickerGroup.style.display = 'none';
        if (empPreview) empPreview.style.display = 'flex';

        document.getElementById('markUserId').value = emp.id;
        document.getElementById('markEmpAvatar').src = emp.avatar;
        document.getElementById('markEmpName').textContent = emp.name;
        document.getElementById('markEmpRole').textContent =
            [emp.designation, emp.dept].filter(Boolean).join(' • ') || '—';

        document.querySelectorAll('input[name=status]').forEach(r => r.checked = false);
        if (emp.status && emp.status !== 'not_marked') {
            const radio = document.getElementById('status_' + emp.status);
            if (radio) radio.checked = true;
        }

        document.getElementById('markCheckIn').value = emp.check_in ? emp.check_in.substring(0, 5) : '';
        document.getElementById('markCheckOut').value = emp.check_out ? emp.check_out.substring(0, 5) : '';

        const lateEl = document.getElementById('markLateMin');
        if (lateEl && emp.late_min) lateEl.value = emp.late_min;

        const notesEl = document.getElementById('markNotes');
        if (notesEl && emp.notes) notesEl.value = emp.notes;

        document.getElementById('markSub').textContent =
            'Editing attendance for ' + new Date(AA_DATE + 'T12:00:00').toLocaleDateString('en-GB', {
                day: '2-digit', month: 'long', year: 'numeric'
            });
    } else {
        // Hero button — show employee picker
        if (empPickerGroup) empPickerGroup.style.display = 'block';
        if (empPreview) empPreview.style.display = 'none';

        const picker = document.getElementById('empPicker');
        if (picker) picker.value = '';
        document.getElementById('markUserId').value = '';

        document.querySelectorAll('input[name=status]').forEach(r => r.checked = false);
        document.getElementById('markCheckIn').value = '';
        document.getElementById('markCheckOut').value = '';
        const lateEl = document.getElementById('markLateMin');
        if (lateEl) lateEl.value = 0;
        const notesEl = document.getElementById('markNotes');
        if (notesEl) notesEl.value = '';

        document.getElementById('markSub').textContent =
            'Select an employee and date to mark attendance';
    }

    updateHoursPreview();
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
};

window.closeMarkModal = function() {
    document.getElementById('markModal')?.classList.remove('show');
    document.body.style.overflow = '';
};

document.getElementById('markModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeMarkModal();
});

/* Date change handler (back-date warning) */
window.onDateChange = function(newDate) {
    const warning = document.getElementById('dateWarning');
    const warningText = document.getElementById('dateWarningText');
    if (!warning || !warningText) return;

    if (newDate && newDate < AA_TODAY) {
        warning.style.display = 'flex';
        warningText.textContent = new Date(newDate + 'T12:00:00').toLocaleDateString('en-GB', {
            weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'
        });
    } else {
        warning.style.display = 'none';
    }
};

/* Employee picker change */
window.onEmployeeChange = function(userId) {
    const select = document.getElementById('empPicker');
    const opt = select ? select.options[select.selectedIndex] : null;
    const preview = document.getElementById('markEmpPreview');

    if (!opt || !opt.value) {
        document.getElementById('markUserId').value = '';
        if (preview) preview.style.display = 'none';
        return;
    }

    try {
        const emp = JSON.parse(opt.dataset.emp);

        document.getElementById('markUserId').value = emp.id;
        if (preview) preview.style.display = 'flex';

        document.getElementById('markEmpAvatar').src = emp.avatar;
        document.getElementById('markEmpName').textContent = emp.name;
        document.getElementById('markEmpRole').textContent =
            [emp.designation, emp.dept].filter(Boolean).join(' • ') || '—';

        document.querySelectorAll('input[name=status]').forEach(r => r.checked = false);
        if (emp.status && emp.status !== 'not_marked') {
            const radio = document.getElementById('status_' + emp.status);
            if (radio) radio.checked = true;
        }

        document.getElementById('markCheckIn').value = emp.check_in ? emp.check_in.substring(0, 5) : '';
        document.getElementById('markCheckOut').value = emp.check_out ? emp.check_out.substring(0, 5) : '';

        const lateEl = document.getElementById('markLateMin');
        if (lateEl) lateEl.value = emp.late_min || 0;

        const notesEl = document.getElementById('markNotes');
        if (notesEl) notesEl.value = emp.notes || '';

        updateHoursPreview();
    } catch (e) {}
};

/* Status change */
window.onStatusChange = function(status) {
    const inEl = document.getElementById('markCheckIn');
    const outEl = document.getElementById('markCheckOut');
    if (!inEl || !outEl) return;

    if (status === 'present') {
        inEl.value = '09:30'; outEl.value = '18:00';
    } else if (status === 'late') {
        inEl.value = '10:30'; outEl.value = '18:00';
        const lateEl = document.getElementById('markLateMin');
        if (lateEl && !parseInt(lateEl.value)) lateEl.value = 60;
    } else if (status === 'half_day') {
        inEl.value = '09:30'; outEl.value = '13:30';
    } else if (status === 'wfh') {
        inEl.value = '09:30'; outEl.value = '18:00';
    } else {
        inEl.value = ''; outEl.value = '';
    }
    updateHoursPreview();
};

/* Quick mark */
window.quickMark = function(status) {
    const radio = document.getElementById('status_' + status);
    if (radio) {
        radio.checked = true;
        onStatusChange(status);
    }
};

/* Live hours preview */
function updateHoursPreview() {
    const inEl = document.getElementById('markCheckIn');
    const outEl = document.getElementById('markCheckOut');
    const prev = document.getElementById('markHoursPreview');
    const dateEl = document.getElementById('markDate');
    if (!inEl || !outEl || !prev) return;

    const inV = inEl.value;
    const outV = outEl.value;
    const dateV = dateEl && dateEl.value ? dateEl.value : AA_DATE;

    if (!inV || !outV) {
        prev.textContent = '0.00h';
        return;
    }

    const inTs = new Date(dateV + 'T' + inV + ':00').getTime();
    const outTs = new Date(dateV + 'T' + outV + ':00').getTime();
    const diff = (outTs - inTs) / 3600000;

    if (diff > 0) {
        prev.textContent = diff.toFixed(2) + 'h';
        if (diff > 8) {
            prev.textContent += ` (+${(diff - 8).toFixed(2)}h OT)`;
        }
    } else {
        prev.textContent = '0.00h';
    }
}

document.getElementById('markCheckIn')?.addEventListener('input', updateHoursPreview);
document.getElementById('markCheckOut')?.addEventListener('input', updateHoursPreview);

/* Submit handler */
window.prepareSubmit = function() {
    const userId = document.getElementById('markUserId').value;
    const status = document.querySelector('input[name=status]:checked');
    const markDate = document.getElementById('markDate').value;

    if (!userId) {
        aaToast('Please select an employee', 'error');
        return false;
    }
    if (!status) {
        aaToast('Please select a status', 'error');
        return false;
    }
    if (!markDate) {
        aaToast('Please select a date', 'error');
        return false;
    }
    if (markDate > AA_TODAY) {
        aaToast('❌ Cannot mark attendance for future dates', 'error');
        return false;
    }

    // Update redirect to marked date
    const redirectInput = document.querySelector('#markForm input[name="redirect"]');
    if (redirectInput) redirectInput.value = 'all-attendance.php?date=' + markDate;

    const btn = document.getElementById('markSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
    return true;
};

/* ============================================================
   DELETE ATTENDANCE
   ============================================================ */
window.deleteAttendance = function(userId, userName) {
    if (!AA_CAN_MANAGE) return;
    if (!confirm(`Delete attendance record for ${userName} on ${AA_DATE}?\n\nThis cannot be undone.`)) return;

    document.getElementById('delUserId').value = userId;
    document.getElementById('delDate').value = AA_DATE;
    document.getElementById('deleteForm').submit();
};

/* ============================================================
   BULK SELECTION
   ============================================================ */
const selectAllCheck = document.getElementById('selectAllCheck');
const bulkBar = document.getElementById('bulkBar');
const bulkCount = document.getElementById('bulkCount');

function getSelectedEmployees() {
    return Array.from(document.querySelectorAll('.emp-check:checked'))
        .map(cb => ({ id: cb.value, name: cb.dataset.name }));
}

function updateBulkBar() {
    if (!bulkBar || !bulkCount) return;
    const selected = getSelectedEmployees();
    bulkCount.textContent = selected.length;
    bulkBar.classList.toggle('show', selected.length > 0);
}

selectAllCheck?.addEventListener('change', function() {
    document.querySelectorAll('.emp-check').forEach(cb => {
        cb.checked = this.checked;
    });
    updateBulkBar();
});

document.querySelectorAll('.emp-check').forEach(cb => {
    cb.addEventListener('change', function() {
        if (selectAllCheck) {
            const total = document.querySelectorAll('.emp-check').length;
            const checked = document.querySelectorAll('.emp-check:checked').length;
            selectAllCheck.checked = checked === total;
            selectAllCheck.indeterminate = checked > 0 && checked < total;
        }
        updateBulkBar();
    });
});

window.clearSelection = function() {
    document.querySelectorAll('.emp-check').forEach(cb => cb.checked = false);
    if (selectAllCheck) {
        selectAllCheck.checked = false;
        selectAllCheck.indeterminate = false;
    }
    updateBulkBar();
};

document.getElementById('selectAllBtn')?.addEventListener('click', function() {
    const allChecked = document.querySelectorAll('.emp-check:checked').length === document.querySelectorAll('.emp-check').length;
    if (allChecked) {
        clearSelection();
    } else {
        document.querySelectorAll('.emp-check').forEach(cb => cb.checked = true);
        if (selectAllCheck) selectAllCheck.checked = true;
        updateBulkBar();
    }
});

/* Bulk mark — with back-date support */
window.bulkMark = function(status) {
    const selected = getSelectedEmployees();
    if (selected.length === 0) return;

    const bulkDateEl = document.getElementById('bulkDate');
    const bulkDate = bulkDateEl ? bulkDateEl.value : AA_DATE;

    if (!bulkDate) {
        aaToast('Please select a date', 'error');
        return;
    }
    if (bulkDate > AA_TODAY) {
        aaToast('❌ Cannot mark attendance for future dates', 'error');
        return;
    }

    const dateLabel = new Date(bulkDate + 'T12:00:00').toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric'
    });
    const statusLabel = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');

    if (!confirm(`Mark ${selected.length} employee(s) as "${statusLabel}" on ${dateLabel}?\n\nThis will overwrite existing attendance for these employees.`)) {
        return;
    }

    const form = document.getElementById('bulkForm');
    document.getElementById('bulkStatus').value = status;

    // Set the bulk date
    const bulkDateInput = form.querySelector('input[name="bulk_date"]');
    if (bulkDateInput) bulkDateInput.value = bulkDate;

    // Update redirect to marked date
    const redirectInput = form.querySelector('input[name="redirect"]');
    if (redirectInput) redirectInput.value = 'all-attendance.php?date=' + bulkDate;

    const container = document.getElementById('bulkUsersContainer');
    container.innerHTML = '';
    selected.forEach(s => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'user_ids[]';
        input.value = s.id;
        container.appendChild(input);
    });
    form.submit();
};

/* ============================================================
   ROW CLICK → open mark modal
   ============================================================ */
if (AA_CAN_MANAGE) {
    document.querySelectorAll('tr[data-emp]').forEach(row => {
        row.addEventListener('click', function(e) {
            if (e.target.closest('.aa-check, button, a')) return;
            try {
                const emp = JSON.parse(this.dataset.emp);
                openMarkModal(emp);
            } catch(err) {}
        });
        row.style.cursor = 'pointer';
    });

    document.querySelectorAll('.aa-grid-card[data-emp]').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('button, a')) return;
            try {
                const emp = JSON.parse(this.dataset.emp);
                openMarkModal(emp);
            } catch(err) {}
        });
    });
}

/* ============================================================
   CHARTS
   ============================================================ */
<?php if ($rangeMode === 'single' && $totalEmployees > 0): ?>
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';

    const hourlyCanvas = document.getElementById('hourlyChart');
    if (hourlyCanvas) {
        const hourlyData = <?= json_encode($hourlyPattern) ?>;
        new Chart(hourlyCanvas, {
            type: 'bar',
            data: {
                labels: hourlyData.map((_, i) => String(i).padStart(2, '0')),
                datasets: [{
                    label: 'Check-ins',
                    data: hourlyData,
                    backgroundColor: hourlyData.map((v, i) => {
                        if (v === 0) return '#e2e8f0';
                        if (i === 9) return '#f59e0b';
                        return '#2563EB';
                    }),
                    borderRadius: 6,
                    barPercentage: 0.85
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false }, ticks: { font: { size: 9 } } }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Late', 'Absent', 'Leave', 'Not Marked'],
                datasets: [{
                    data: [
                        <?= $stats['present'] ?>,
                        <?= $stats['late'] ?>,
                        <?= $stats['absent'] ?>,
                        <?= $stats['leave'] ?>,
                        <?= $stats['not_marked'] ?>
                    ],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#cbd5e1'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 14, boxWidth: 10, font: { size: 11 } } }
                }
            }
        });
    }
}
<?php endif; ?>

/* Keyboard shortcuts */
document.addEventListener('keydown', function(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (e.ctrlKey || e.metaKey) return;

    if (e.key === '/') {
        e.preventDefault();
        document.getElementById('aaSearch')?.focus();
    }
    if (e.key === 'Escape') {
        closeMarkModal();
        clearSelection();
    }
    if (e.key === 'ArrowLeft') {
        location.href = '?<?= qs(['date' => $prevDate]) ?>';
    }
    if (e.key === 'ArrowRight' && !<?= $isToday ? 'true' : 'false' ?>) {
        location.href = '?<?= qs(['date' => $nextDate]) ?>';
    }
});
</script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/all-attendance-2.css">

<?php include __DIR__ . '/../includes/footer.php'; ?>
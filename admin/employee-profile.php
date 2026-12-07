<?php
/**
 * Employee Profile v3.5 — FIXED (Super Admin Data Shows)
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}
function tableExists($pdo, $t) {
    static $cache = [];
    if (isset($cache[$t])) return $cache[$t];
    try { $s = $pdo->prepare("SHOW TABLES LIKE ?"); $s->execute([$t]); return $cache[$t] = (bool)$s->fetchColumn(); }
    catch (Exception $e) { return $cache[$t] = false; }
}
function getCols($pdo, $t) {
    static $cache = [];
    if (isset($cache[$t])) return $cache[$t];
    try {
        $rows = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        $c = []; foreach ($rows as $r) $c[$r['Field']] = true;
        return $cache[$t] = $c;
    } catch (Exception $e) { return $cache[$t] = []; }
}
function hasCol($c, $n) { return isset($c[$n]); }
function firstCol($cols, $names) { foreach ($names as $n) if (isset($cols[$n])) return $n; return null; }

/**
 * NORMALIZE STATUS — handles ALL possible values
 */
function normalizeStatus($raw) {
    $s = strtolower(trim((string)$raw));
    if ($s === '') return '';
    // Remove spaces, dashes, underscores
    $clean = str_replace([' ', '-', '_', '.'], '', $s);

    // Present variants
    if (in_array($clean, ['p', 'present', '1', 'yes', 'y', 'full', 'fullday', 'working', 'work']) ||
        $clean === 'presentday') return 'present';

    // Absent variants
    if (in_array($clean, ['a', 'absent', '0', 'no', 'n', 'ab']) ||
        strpos($clean, 'absent') !== false) return 'absent';

    // Half day
    if (in_array($clean, ['hd', 'halfday', 'half', '0.5']) ||
        strpos($clean, 'half') !== false) return 'half_day';

    // WFH variants
    if (in_array($clean, ['wfh', 'workfromhome', 'remote', 'wfhp']) ||
        strpos($clean, 'workfromhome') !== false) return 'wfh';

    // Holiday variants
    if (in_array($clean, ['h', 'ho', 'holiday', 'hol']) ||
        strpos($clean, 'holiday') !== false) return 'holiday';

    // Weekend / Week off
    if (in_array($clean, ['wo', 'weekend', 'weekoff', 'off']) ||
        strpos($clean, 'week') !== false) return 'weekend';

    // Leave variants (any leave type)
    if (in_array($clean, ['l', 'leave', 'cl', 'pl', 'sl', 'el', 'ml', 'casual', 'paid', 'sick', 'earned', 'maternity', 'unpaid']) ||
        strpos($clean, 'leave') !== false) return 'leave';

    return $s; // Unknown
}

$CURRENT_UID = current_user_id();
$uCols = getCols($pdo, 'users');

// ============================================================
// LOAD EMPLOYEE
// ============================================================
$id = (int)($_GET['id'] ?? 0);
if (!$id) $id = $CURRENT_UID;

$sel = ['u.id', 'u.full_name', 'u.email'];
$optional = ['avatar','designation','employee_code','department_id','role_id','manager_id',
             'is_active','is_email_verified','phone','mobile','location','joining_date',
             'date_of_joining','last_login_at','created_at','dob','date_of_birth','gender',
             'blood_group','address','city','state','pincode','emergency_contact','about'];
foreach ($optional as $c) if (hasCol($uCols, $c)) $sel[] = "u.$c";

$phoneCol = firstCol($uCols, ['phone', 'mobile']);
$joinCol  = firstCol($uCols, ['joining_date', 'date_of_joining']);
$dobCol   = firstCol($uCols, ['dob', 'date_of_birth']);

$sql = "SELECT " . implode(', ', $sel)
     . (hasCol($uCols, 'role_id') ? ", r.display_name AS role_display" : "")
     . (hasCol($uCols, 'department_id') ? ", d.name AS department_name" : "")
     . (hasCol($uCols, 'manager_id') ? ", m.full_name AS manager_name, m.avatar AS manager_avatar, m.id AS manager_id_val" : ", NULL AS manager_name, NULL AS manager_avatar, NULL AS manager_id_val")
     . " FROM users u"
     . (hasCol($uCols, 'role_id') ? " LEFT JOIN roles r ON u.role_id = r.id" : "")
     . (hasCol($uCols, 'department_id') ? " LEFT JOIN departments d ON u.department_id = d.id" : "")
     . (hasCol($uCols, 'manager_id') ? " LEFT JOIN users m ON u.manager_id = m.id" : "")
     . " WHERE u.id = ? AND u.deleted_at IS NULL";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$employee = $stmt->fetch();
if (!$employee) { flash_error('Employee not found'); redirect('employees.php'); }

// ============================================================
// ✅ ATTENDANCE — ROBUST QUERY
// ============================================================
$attMonth = max(1, min(12, (int)($_GET['att_month'] ?? date('n'))));
$attYear  = max(2020, min(2100, (int)($_GET['att_year'] ?? date('Y'))));
$daysInMonth = (int)date('t', mktime(0, 0, 0, $attMonth, 1, $attYear));
$attFrom = sprintf('%04d-%02d-01', $attYear, $attMonth);
$attTo   = sprintf('%04d-%02d-%02d', $attYear, $attMonth, $daysInMonth);
$attMonthName = date('F Y', mktime(0, 0, 0, $attMonth, 1, $attYear));

$attendanceDays = [];
$attendanceStats = ['present' => 0, 'absent' => 0, 'leave' => 0, 'wfh' => 0, 'half_day' => 0, 'holiday' => 0, 'weekend' => 0, 'total' => 0];
$totalHours = 0; $totalLate = 0;
$attDebug = '';
$attColumnsFound = [];

if (tableExists($pdo, 'attendance')) {
    $aCols = getCols($pdo, 'attendance');
    $attColumnsFound = array_keys($aCols);

    $dateCol    = firstCol($aCols, ['attendance_date', 'date', 'day', 'work_date', 'att_date', 'punch_date']);
    $statusCol  = firstCol($aCols, ['status', 'attendance_status', 'state', 'att_status']);
    $userColA   = firstCol($aCols, ['user_id', 'employee_id', 'staff_id', 'emp_id']);
    $hasHours   = hasCol($aCols, 'working_hours');
    $hasHours2  = hasCol($aCols, 'hours');
    $hasLate    = hasCol($aCols, 'late_minutes');
    $hasNotes2  = hasCol($aCols, 'notes');
    $hasCheckIn = hasCol($aCols, 'check_in');
    $hasCheckOut = hasCol($aCols, 'check_out');

    if (!$dateCol || !$userColA) {
        $attDebug = "Missing columns. Found: " . implode(', ', $attColumnsFound);
    } else {
        try {
            $selectParts = ["`$dateCol` AS att_date"];
            $selectParts[] = $statusCol ? "`$statusCol` AS raw_status" : "'present' AS raw_status";
            $selectParts[] = $hasHours ? "working_hours" : ($hasHours2 ? "hours AS working_hours" : "0 AS working_hours");
            $selectParts[] = $hasLate ? "late_minutes" : "0 AS late_minutes";
            $selectParts[] = $hasNotes2 ? "notes" : "NULL AS notes";
            $selectParts[] = $hasCheckIn ? "check_in" : "NULL AS check_in";
            $selectParts[] = $hasCheckOut ? "check_out" : "NULL AS check_out";

            $sql = "SELECT " . implode(', ', $selectParts)
                 . " FROM attendance WHERE `$userColA` = ? AND `$dateCol` BETWEEN ? AND ?"
                 . " ORDER BY `$dateCol`";
            $s = $pdo->prepare($sql);
            $s->execute([$id, $attFrom, $attTo]);
            $rows = $s->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $r) {
                $dateKey = substr($r['att_date'], 0, 10);
                $normStatus = normalizeStatus($r['raw_status']);

                $attendanceDays[$dateKey] = [
                    'date' => $dateKey,
                    'raw_status' => $r['raw_status'],
                    'status' => $normStatus,
                    'hours' => (float)$r['working_hours'],
                    'late' => (int)$r['late_minutes'],
                    'notes' => $r['notes'],
                    'check_in' => $r['check_in'],
                    'check_out' => $r['check_out'],
                ];

                if (isset($attendanceStats[$normStatus])) $attendanceStats[$normStatus]++;
                $attendanceStats['total']++;
                $totalHours += (float)$r['working_hours'];
                $totalLate += (int)$r['late_minutes'];
            }

            if (empty($rows)) {
                $attDebug = "No records found for $attMonthName (user_id=$id). Records exist? Try another month.";
            }
        } catch (Exception $e) {
            $attDebug = 'Query error: ' . $e->getMessage();
        }
    }
} else {
    $attDebug = 'Attendance table does not exist';
}

// Attendance Rate (same as my-attendance.php)
$workDays = $attendanceStats['present'] + $attendanceStats['wfh'] + ($attendanceStats['half_day'] * 0.5);
$totalMarked = $attendanceStats['present'] + $attendanceStats['absent'] + $attendanceStats['leave'] + $attendanceStats['wfh'] + $attendanceStats['half_day'];
$attendanceRate = $totalMarked > 0 ? round(($workDays / $totalMarked) * 100, 1) : 0;

// Streak (consecutive present up to most recent)
$streak = 0;
$checkDate = new DateTime();
$tempStreak = 0;
for ($i = 0; $i < 60; $i++) {
    $d = $checkDate->format('Y-m-d');
    $dow = (int)$checkDate->format('N');
    if ($dow >= 6) { $checkDate->modify('-1 day'); continue; }
    if (isset($attendanceDays[$d])) {
        if (in_array($attendanceDays[$d]['status'], ['present', 'wfh', 'half_day'])) $tempStreak++;
        else break;
    } else {
        // Skip future dates or days without record
        if ($d > date('Y-m-d')) { $checkDate->modify('-1 day'); continue; }
        if ($i > 0) break;
    }
    $checkDate->modify('-1 day');
}
$streak = $tempStreak;

// ============================================================
// TASKS
// ============================================================
$taskStats = ['total' => 0, 'completed' => 0, 'in_progress' => 0, 'pending' => 0, 'overdue' => 0];
$recentTasks = [];
$taskDebug = '';

if (tableExists($pdo, 'tasks')) {
    $tCols = getCols($pdo, 'tasks');
    $assigneeCol = firstCol($tCols, ['assignee_id', 'assigned_to', 'assigned_user_id', 'user_id', 'employee_id']);
    $statusIdCol = firstCol($tCols, ['status_id']);
    $statusStrCol = firstCol($tCols, ['status']);
    $priorityIdCol = firstCol($tCols, ['priority_id']);
    $priorityStrCol = firstCol($tCols, ['priority']);
    $dueCol = firstCol($tCols, ['due_date', 'deadline', 'due_on']);
    $titleCol = firstCol($tCols, ['title', 'task_title', 'name']);
    $taskIdCol = firstCol($tCols, ['task_id', 'code']);
    $createdCol = firstCol($tCols, ['created_at', 'created']);

    if (!$assigneeCol) {
        $taskDebug = 'No assignee column in tasks';
    } else {
        try {
            $statusJoin = ''; $statusExpr = "'unknown'";
            if ($statusIdCol && tableExists($pdo, 'statuses')) {
                $sCols = getCols($pdo, 'statuses');
                $sName = firstCol($sCols, ['name', 'title']);
                if ($sName) { $statusJoin = " LEFT JOIN statuses s ON t.$statusIdCol = s.id"; $statusExpr = "s.$sName"; }
            }
            if ($statusExpr === "'unknown'" && $statusStrCol) $statusExpr = "t.$statusStrCol";

            $orderCol = $createdCol ?: 't.id';

            $statsSql = "SELECT COUNT(*) AS total,
                SUM(CASE WHEN LOWER($statusExpr) IN ('completed','done','closed','resolved') THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN LOWER($statusExpr) IN ('in progress','in_progress','inprogress','working','ongoing') THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN LOWER($statusExpr) NOT IN ('completed','done','closed','resolved')" . ($dueCol ? " AND t.$dueCol < CURDATE()" : "") . " THEN 1 ELSE 0 END) AS overdue
                FROM tasks t $statusJoin WHERE t.$assigneeCol = ?";
            $s = $pdo->prepare($statsSql);
            $s->execute([$id]);
            $r = $s->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $taskStats['total'] = (int)$r['total'];
                $taskStats['completed'] = (int)$r['completed'];
                $taskStats['in_progress'] = (int)$r['in_progress'];
                $taskStats['overdue'] = (int)$r['overdue'];
                $taskStats['pending'] = max(0, $taskStats['total'] - $taskStats['completed'] - $taskStats['in_progress']);
            }

            $priorityJoin = ''; $priorityExpr = "NULL";
            if ($priorityIdCol && tableExists($pdo, 'priorities')) {
                $pCols = getCols($pdo, 'priorities');
                $pName = firstCol($pCols, ['name', 'title', 'level']);
                if ($pName) { $priorityJoin = " LEFT JOIN priorities p ON t.$priorityIdCol = p.id"; $priorityExpr = "p.$pName"; }
            }
            if ($priorityExpr === 'NULL' && $priorityStrCol) $priorityExpr = "t.$priorityStrCol";

            $titleExpr = $titleCol ? "t.$titleCol" : "'Untitled'";
            $taskIdExpr = $taskIdCol ? "t.$taskIdCol" : "t.id";

            $recentSql = "SELECT t.id, $taskIdExpr AS task_code, $titleExpr AS title, $statusExpr AS status_name, $priorityExpr AS priority_name"
                . ($dueCol ? ", t.$dueCol AS due_date" : ", NULL AS due_date")
                . " FROM tasks t $statusJoin $priorityJoin WHERE t.$assigneeCol = ? ORDER BY $orderCol DESC LIMIT 15";
            $s = $pdo->prepare($recentSql);
            $s->execute([$id]);
            $recentTasks = $s->fetchAll();
        } catch (Exception $e) {
            $taskDebug = 'Task query error: ' . $e->getMessage();
        }
    }
} else {
    $taskDebug = 'Tasks table does not exist';
}

$completionRate = $taskStats['total'] > 0 ? round(($taskStats['completed'] / $taskStats['total']) * 100, 1) : 0;

// ============================================================
// ACTIVITY
// ============================================================
$activities = [];
$activityDebug = '';
if (tableExists($pdo, 'activity_log')) {
    $aCols = getCols($pdo, 'activity_log');
    $userCols = array_filter(['user_id', 'actor_id', 'admin_id', 'created_by', 'performed_by'], fn($c) => hasCol($aCols, $c));
    $descCol = firstCol($aCols, ['description', 'message', 'details', 'action']);
    $timeCol = firstCol($aCols, ['created_at', 'created', 'timestamp', 'date']);
    $orderCol = hasCol($aCols, 'id') ? 'id' : ($timeCol ?: '1');

    if (empty($userCols)) {
        $activityDebug = 'No user FK column in activity_log';
    } else {
        try {
            $whereParts = [];
            $params = [];
            foreach ($userCols as $c) { $whereParts[] = "`$c` = ?"; $params[] = $id; }
            $sql = "SELECT * FROM activity_log WHERE (" . implode(' OR ', $whereParts) . ") ORDER BY $orderCol DESC LIMIT 20";
            $s = $pdo->prepare($sql);
            $s->execute($params);
            $activities = $s->fetchAll();
        } catch (Exception $e) {
            $activityDebug = 'Activity error: ' . $e->getMessage();
        }
    }
} else {
    $activityDebug = 'activity_log table does not exist';
}

// ============================================================
// TEAM
// ============================================================
$teamMembers = [];
if (hasCol($uCols, 'department_id') && !empty($employee['department_id'])) {
    try {
        $s = $pdo->prepare("SELECT id, full_name, avatar, designation, is_active FROM users WHERE department_id = ? AND id != ? AND deleted_at IS NULL ORDER BY full_name LIMIT 12");
        $s->execute([$employee['department_id'], $id]);
        $teamMembers = $s->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// MANAGER CHAIN
// ============================================================
$managerChain = [];
$curMgrId = (int)($employee['manager_id_val'] ?? 0);
$guard = 0;
while ($curMgrId && $guard < 6) {
    try {
        $s = $pdo->prepare("SELECT id, full_name, avatar, designation, manager_id FROM users WHERE id = ? LIMIT 1");
        $s->execute([$curMgrId]);
        $m = $s->fetch();
        if (!$m) break;
        $managerChain[] = $m;
        $curMgrId = (int)$m['manager_id'];
        $guard++;
    } catch (Exception $e) { break; }
}

// ============================================================
// NOTES
// ============================================================
$NOTES_TABLE = 'employee_notes';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `$NOTES_TABLE` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `author_id` INT NOT NULL,
        `note` TEXT,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_note') {
    verify_csrf();
    $note = trim($_POST['note'] ?? '');
    if ($note) {
        try {
            $pdo->prepare("INSERT INTO `$NOTES_TABLE` (user_id, author_id, note) VALUES (?,?,?)")->execute([$id, $CURRENT_UID, $note]);
            flash_success('Note added');
        } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
    }
    redirect('employee-profile.php?id=' . $id . '#notes');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_note') {
    verify_csrf();
    $nid = (int)($_POST['note_id'] ?? 0);
    try { $pdo->prepare("DELETE FROM `$NOTES_TABLE` WHERE id = ? AND author_id = ?")->execute([$nid, $CURRENT_UID]); flash_success('Note deleted'); } catch (Exception $e) {}
    redirect('employee-profile.php?id=' . $id . '#notes');
}
$notes = [];
try {
    $s = $pdo->prepare("SELECT n.*, u.full_name AS author_name FROM `$NOTES_TABLE` n LEFT JOIN users u ON n.author_id = u.id WHERE n.user_id = ? ORDER BY n.id DESC LIMIT 20");
    $s->execute([$id]);
    $notes = $s->fetchAll();
} catch (Exception $e) {}

// ============================================================
// MISC
// ============================================================
$isOnline = false;
if (!empty($employee['last_login_at'])) {
    $isOnline = (time() - strtotime($employee['last_login_at'])) < 600;
}
$tenure = '';
if ($joinCol && !empty($employee[$joinCol])) {
    $diff = (new DateTime($employee[$joinCol]))->diff(new DateTime());
    $tenure = $diff->y . 'y ' . $diff->m . 'm';
}

$STATUS_MAP = [
    'present'  => ['label'=>'Present', 'color'=>'#059669', 'bg'=>'#d1fae5', 'code'=>'P'],
    'absent'   => ['label'=>'Absent',  'color'=>'#dc2626', 'bg'=>'#fee2e2', 'code'=>'A'],
    'leave'    => ['label'=>'Leave',   'color'=>'#7c3aed', 'bg'=>'#ede9fe', 'code'=>'L'],
    'wfh'      => ['label'=>'WFH',     'color'=>'#0369a1', 'bg'=>'#e0f2fe', 'code'=>'WFH'],
    'half_day' => ['label'=>'Half Day','color'=>'#0e7490', 'bg'=>'#cffafe', 'code'=>'HD'],
    'holiday'  => ['label'=>'Holiday', 'color'=>'#6366f1', 'bg'=>'#e0e7ff', 'code'=>'HO'],
    'weekend'  => ['label'=>'Weekend', 'color'=>'#94a3b8', 'bg'=>'#f1f5f9', 'code'=>'WO'],
];

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/employee-profile.css">

<div class="pr-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show" style="max-width: 1200px; margin: 12px auto;">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="pr-hero">
        <div class="pr-hero-cover"></div>
        <div class="pr-hero-inner">
            <div class="pr-hero-avatar-wrap">
                <img src="<?= e(get_avatar_url($employee['avatar'] ?? null, $employee['full_name'])) ?>" class="pr-hero-avatar" alt="">
                <div class="pr-hero-online <?= $isOnline ? 'on' : '' ?>" title="<?= $isOnline ? 'Online' : 'Offline' ?>"></div>
            </div>
            <div class="pr-hero-info">
                <h1 class="pr-hero-name">
                    <?= e($employee['full_name']) ?>
                    <button type="button" class="star-toggle" id="starToggle" title="Star"><i class="bi bi-star-fill"></i></button>
                </h1>
                <div class="pr-hero-sub">
                    <span><i class="bi bi-briefcase-fill"></i> <?= e($employee['designation'] ?? 'Employee') ?></span>
                    <?php if (!empty($employee['department_name'])): ?>
                        <span><i class="bi bi-building"></i> <?= e($employee['department_name']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($employee['employee_code'])): ?>
                        <span><i class="bi bi-hash"></i> <?= e($employee['employee_code']) ?></span>
                    <?php endif; ?>
                    <?php if ($tenure): ?>
                        <span><i class="bi bi-clock-history"></i> <?= e($tenure) ?> with us</span>
                    <?php endif; ?>
                </div>
                <div class="pr-hero-badges">
                    <span class="pr-badge <?= !empty($employee['is_active']) ? 'green' : 'red' ?>">
                        <i class="bi bi-<?= !empty($employee['is_active']) ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                        <?= !empty($employee['is_active']) ? 'Active' : 'Inactive' ?>
                    </span>
                    <?php if (isset($employee['is_email_verified'])): ?>
                        <span class="pr-badge <?= !empty($employee['is_email_verified']) ? '' : 'yellow' ?>">
                            <i class="bi bi-shield-<?= !empty($employee['is_email_verified']) ? 'check' : 'exclamation' ?>"></i>
                            <?= !empty($employee['is_email_verified']) ? 'Verified' : 'Unverified' ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($employee['role_display'])): ?>
                        <span class="pr-badge"><i class="bi bi-person-badge-fill"></i> <?= e($employee['role_display']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="pr-hero-actions">
                <?php if (can('employee.edit')): ?>
                    <a href="employee-edit.php?id=<?= $id ?>" class="pr-hero-btn primary"><i class="bi bi-pencil-fill"></i> Edit</a>
                <?php endif; ?>
                <a href="my-attendance.php" class="pr-hero-btn"><i class="bi bi-calendar3"></i> My Attendance</a>
                <a href="employees.php" class="pr-hero-btn"><i class="bi bi-arrow-left"></i> Back</a>
            </div>
        </div>
    </div>

    <div class="pr-container">

        <!-- QUICK BAR -->
        <div class="pr-quick-bar">
            <a href="mailto:<?= e($employee['email']) ?>" class="pr-quick-btn"><i class="bi bi-envelope-fill"></i> Email</a>
            <?php if ($phoneCol && !empty($employee[$phoneCol])): ?>
                <a href="tel:<?= e($employee[$phoneCol]) ?>" class="pr-quick-btn"><i class="bi bi-telephone-fill"></i> Call</a>
            <?php endif; ?>
            <button type="button" class="pr-quick-btn" onclick="copyText('<?= e($employee['email']) ?>', 'Email copied')"><i class="bi bi-clipboard-check"></i> Copy Email</button>
            <?php if (!empty($employee['employee_code'])): ?>
                <button type="button" class="pr-quick-btn" onclick="copyText('<?= e($employee['employee_code']) ?>', 'Code copied')"><i class="bi bi-hash"></i> Copy Code</button>
            <?php endif; ?>
            <a href="attendance_report.php?user=<?= $id ?>" class="pr-quick-btn"><i class="bi bi-calendar-check"></i> Attendance Report</a>
        </div>

        <!-- TABS -->
        <div class="pr-tabs">
            <a href="#overview" class="pr-tab active" data-tab="overview"><i class="bi bi-person-fill"></i> Overview</a>
            <a href="#attendance" class="pr-tab <?= $attendanceStats['total'] > 0 ? 'has-data' : '' ?>" data-tab="attendance">
                <i class="bi bi-calendar3"></i> Attendance
                <?php if ($attendanceStats['total']): ?><span class="cnt"><?= (int)$attendanceStats['total'] ?></span><?php endif; ?>
            </a>
            <a href="#tasks" class="pr-tab <?= $taskStats['total'] > 0 ? 'has-data' : '' ?>" data-tab="tasks">
                <i class="bi bi-list-task"></i> Tasks
                <?php if ($taskStats['total']): ?><span class="cnt"><?= (int)$taskStats['total'] ?></span><?php endif; ?>
            </a>
            <a href="#activity" class="pr-tab <?= count($activities) > 0 ? 'has-data' : '' ?>" data-tab="activity">
                <i class="bi bi-clock-history"></i> Activity
                <?php if (count($activities)): ?><span class="cnt"><?= count($activities) ?></span><?php endif; ?>
            </a>
            <a href="#notes" class="pr-tab <?= count($notes) > 0 ? 'has-data' : '' ?>" data-tab="notes">
                <i class="bi bi-journal-text"></i> Notes
                <?php if (count($notes)): ?><span class="cnt"><?= count($notes) ?></span><?php endif; ?>
            </a>
        </div>

        <!-- ==================== OVERVIEW ==================== -->
        <div class="pr-panel active" id="panel-overview">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="pr-card">
                        <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-person-lines-fill"></i> Contact</h5></div>
                        <div class="pr-card-body">
                            <div class="pr-info-grid">
                                <div class="pr-info-row">
                                    <div class="pr-info-icon"><i class="bi bi-envelope-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Email</div>
                                        <div class="pr-info-val"><?= e($employee['email']) ?> <i class="bi bi-clipboard copy-icon" onclick="copyText('<?= e($employee['email']) ?>', 'Email copied')"></i></div>
                                    </div>
                                </div>
                                <?php if ($phoneCol && !empty($employee[$phoneCol])): ?>
                                <div class="pr-info-row">
                                    <div class="pr-info-icon green"><i class="bi bi-telephone-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Phone</div>
                                        <div class="pr-info-val"><?= e($employee[$phoneCol]) ?> <i class="bi bi-clipboard copy-icon" onclick="copyText('<?= e($employee[$phoneCol]) ?>', 'Phone copied')"></i></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($employee['location'])): ?>
                                <div class="pr-info-row">
                                    <div class="pr-info-icon yellow"><i class="bi bi-geo-alt-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Location</div>
                                        <div class="pr-info-val"><?= e($employee['location']) ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($dobCol && !empty($employee[$dobCol])): ?>
                                <div class="pr-info-row">
                                    <div class="pr-info-icon pink"><i class="bi bi-gift-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Birthday</div>
                                        <div class="pr-info-val"><?= date('d M Y', strtotime($employee[$dobCol])) ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($joinCol && !empty($employee[$joinCol])): ?>
                                <div class="pr-info-row">
                                    <div class="pr-info-icon purple"><i class="bi bi-calendar-check-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Joined</div>
                                        <div class="pr-info-val"><?= date('d M Y', strtotime($employee[$joinCol])) ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($employee['blood_group'])): ?>
                                <div class="pr-info-row">
                                    <div class="pr-info-icon pink"><i class="bi bi-droplet-fill"></i></div>
                                    <div class="pr-info-content">
                                        <div class="pr-info-lbl">Blood Group</div>
                                        <div class="pr-info-val"><?= e($employee['blood_group']) ?></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($teamMembers)): ?>
                    <div class="pr-card">
                        <div class="pr-card-head">
                            <h5 class="pr-card-title"><i class="bi bi-people-fill"></i> Team (<?= count($teamMembers) ?>)</h5>
                            <a href="employees.php?dept=<?= (int)$employee['department_id'] ?>" style="font-size:12px;color:var(--pr-primary);font-weight:700;text-decoration:none;">View all <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="pr-card-body">
                            <div class="pr-team-grid">
                                <?php foreach ($teamMembers as $tm): ?>
                                    <a href="employee-profile.php?id=<?= (int)$tm['id'] ?>" class="pr-team-item">
                                        <img src="<?= e(get_avatar_url($tm['avatar'] ?? null, $tm['full_name'])) ?>" class="pr-team-avatar" alt="">
                                        <div class="pr-team-name"><?= e($tm['full_name']) ?></div>
                                        <div class="pr-team-role"><?= e($tm['designation'] ?? '') ?></div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="pr-card">
                        <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-graph-up-arrow"></i> Performance</h5></div>
                        <div class="pr-card-body">
                            <div class="pr-perf-wrap">
                                <div class="pr-ring">
                                    <svg width="130" height="130" viewBox="0 0 130 130">
                                        <defs><linearGradient id="prGrad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#2563EB"/><stop offset="100%" stop-color="#7c3aed"/></linearGradient></defs>
                                        <circle class="pr-ring-bg" cx="65" cy="65" r="55"/>
                                        <?php $r = 55; $circ = 2 * M_PI * $r; $offset = $circ - ($completionRate / 100) * $circ; ?>
                                        <circle class="pr-ring-fill" cx="65" cy="65" r="<?= $r ?>" stroke-dasharray="<?= round($circ, 2) ?>" stroke-dashoffset="<?= round($offset, 2) ?>"/>
                                    </svg>
                                    <div class="pr-ring-text">
                                        <div class="pr-ring-val"><?= $completionRate ?>%</div>
                                        <div class="pr-ring-lbl">Tasks Done</div>
                                    </div>
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:12.5px;color:var(--pr-muted);line-height:1.6;">
                                        Based on <strong style="color:var(--pr-text);"><?= (int)$taskStats['total'] ?></strong> tasks
                                    </div>
                                    <div style="font-size:12.5px;color:var(--pr-muted);margin-top:8px;line-height:1.6;">
                                        Attendance: <strong style="color:#10b981;"><?= $attendanceRate ?>%</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="pr-stat-grid" style="margin-top:20px;grid-template-columns:1fr 1fr;">
                                <div class="pr-stat" style="--sc:#10b981;"><div class="pr-stat-icon"><i class="bi bi-check-circle-fill"></i></div><div class="pr-stat-val"><?= (int)$taskStats['completed'] ?></div><div class="pr-stat-lbl">Completed</div></div>
                                <div class="pr-stat" style="--sc:#2563eb;"><div class="pr-stat-icon"><i class="bi bi-hourglass-split"></i></div><div class="pr-stat-val"><?= (int)$taskStats['in_progress'] ?></div><div class="pr-stat-lbl">In Progress</div></div>
                                <div class="pr-stat" style="--sc:#dc2626;"><div class="pr-stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div><div class="pr-stat-val"><?= (int)$taskStats['overdue'] ?></div><div class="pr-stat-lbl">Overdue</div></div>
                                <div class="pr-stat" style="--sc:#7c3aed;"><div class="pr-stat-icon"><i class="bi bi-list-task"></i></div><div class="pr-stat-val"><?= (int)$taskStats['total'] ?></div><div class="pr-stat-lbl">Total</div></div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($managerChain)): ?>
                    <div class="pr-card">
                        <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-diagram-3-fill"></i> Reporting Chain</h5></div>
                        <div class="pr-card-body">
                            <div class="pr-mgr-chain">
                                <?php foreach ($managerChain as $i => $mgr): ?>
                                    <a href="employee-profile.php?id=<?= (int)$mgr['id'] ?>" class="pr-mgr-item">
                                        <img src="<?= e(get_avatar_url($mgr['avatar'] ?? null, $mgr['full_name'])) ?>" class="pr-mgr-avatar" alt="">
                                        <div class="pr-mgr-info">
                                            <div class="pr-mgr-name"><?= e($mgr['full_name']) ?></div>
                                            <div class="pr-mgr-role"><?= e($mgr['designation'] ?? 'Manager') ?></div>
                                        </div>
                                        <div class="pr-mgr-level">L<?= $i + 1 ?></div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ==================== ATTENDANCE ==================== -->
        <div class="pr-panel" id="panel-attendance">
            <?php if ($attDebug): ?>
                <div class="pr-debug">
                    <i class="bi bi-info-circle-fill"></i>
                    <div><strong>Attendance Debug:</strong> <?= e($attDebug) ?>
                    <?php if ($attColumnsFound): ?><br><code>Columns: <?= e(implode(', ', $attColumnsFound)) ?></code><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Month Nav -->
            <div class="pr-card">
                <div class="pr-card-head">
                    <div class="pr-month-nav">
                        <a href="?id=<?= $id ?>&att_month=<?= $attMonth == 1 ? 12 : $attMonth - 1 ?>&att_year=<?= $attMonth == 1 ? $attYear - 1 : $attYear ?>#attendance" class="pr-month-btn"><i class="bi bi-chevron-left"></i></a>
                        <h6 class="pr-month-title"><?= e($attMonthName) ?></h6>
                        <a href="?id=<?= $id ?>&att_month=<?= $attMonth == 12 ? 1 : $attMonth + 1 ?>&att_year=<?= $attMonth == 12 ? $attYear + 1 : $attYear ?>#attendance" class="pr-month-btn"><i class="bi bi-chevron-right"></i></a>
                        <a href="?id=<?= $id ?>#attendance" class="pr-month-btn" title="Current month"><i class="bi bi-calendar-check"></i></a>
                    </div>
                </div>
                <div class="pr-card-body">
                    <?php if ($attendanceStats['total'] > 0): ?>
                        <!-- KPI Row (like my-attendance) -->
                        <div class="pr-stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(130px,1fr));margin-bottom:22px;">
                            <div class="pr-stat" style="--sc:#10b981;">
                                <div class="pr-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                                <div class="pr-stat-val"><?= $attendanceStats['present'] ?></div>
                                <div class="pr-stat-lbl">Present Days</div>
                            </div>
                            <div class="pr-stat" style="--sc:#f59e0b;">
                                <div class="pr-stat-icon"><i class="bi bi-alarm-fill"></i></div>
                                <div class="pr-stat-val"><?= $totalLate ?></div>
                                <div class="pr-stat-lbl">Late (min)</div>
                            </div>
                            <div class="pr-stat" style="--sc:#dc2626;">
                                <div class="pr-stat-icon"><i class="bi bi-x-circle-fill"></i></div>
                                <div class="pr-stat-val"><?= $attendanceStats['absent'] ?></div>
                                <div class="pr-stat-lbl">Absent</div>
                            </div>
                            <div class="pr-stat" style="--sc:#2563eb;">
                                <div class="pr-stat-icon"><i class="bi bi-clock-history"></i></div>
                                <div class="pr-stat-val"><?= number_format($totalHours, 1) ?>h</div>
                                <div class="pr-stat-lbl">Total Hours</div>
                            </div>
                            <div class="pr-stat" style="--sc:#f59e0b;">
                                <div class="pr-stat-icon"><i class="bi bi-fire"></i></div>
                                <div class="pr-stat-val"><?= $streak ?></div>
                                <div class="pr-stat-lbl">Day Streak</div>
                            </div>
                            <div class="pr-stat" style="--sc:#8b5cf6;">
                                <div class="pr-stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                                <div class="pr-stat-val"><?= $attendanceRate ?>%</div>
                                <div class="pr-stat-lbl">Attendance Rate</div>
                            </div>
                        </div>

                        <!-- Legend -->
                        <div class="pr-cal-legend">
                            <?php foreach ($STATUS_MAP as $k => $m): ?>
                                <span><span class="dot" style="background:<?= $m['bg'] ?>;border:1.5px solid <?= $m['color'] ?>55;"></span><?= e($m['label']) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <!-- Calendar -->
                        <?php
                        $firstDow = (int)date('N', strtotime($attFrom));
                        $today = date('Y-m-d');
                        ?>
                        <div class="pr-cal">
                            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                                <div class="pr-cal-head"><?= $d ?></div>
                            <?php endforeach; ?>
                            <?php for ($i = 1; $i < $firstDow; $i++): ?>
                                <div class="pr-cal-cell empty"></div>
                            <?php endfor; ?>
                            <?php for ($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++):
                                $dateStr = sprintf('%04d-%02d-%02d', $attYear, $attMonth, $dayNum);
                                $dow = (int)date('N', strtotime($dateStr));
                                $isWeekend = $dow >= 6;
                                $rec = $attendanceDays[$dateStr] ?? null;
                                $status = $rec['status'] ?? ($isWeekend ? 'weekend' : '');
                                $classes = 'pr-cal-cell';
                                if ($status) $classes .= ' status-' . $status;
                                if ($rec) $classes .= ' has-record';
                                if ($dateStr === $today) $classes .= ' today';

                                $statusLabel = '';
                                if ($rec) {
                                    $statusLabel = $STATUS_MAP[$status]['label'] ?? strtoupper($status);
                                } elseif ($isWeekend) {
                                    $statusLabel = 'WEEKEND';
                                }
                                $tooltip = $dateStr;
                                if ($rec) {
                                    $tooltip .= ' • ' . ($STATUS_MAP[$status]['label'] ?? $status);
                                    if ($rec['hours'] > 0) $tooltip .= ' • ' . $rec['hours'] . 'h';
                                    if ($rec['check_in']) $tooltip .= ' • In: ' . $rec['check_in'];
                                    if ($rec['check_out']) $tooltip .= ' • Out: ' . $rec['check_out'];
                                    if ($rec['notes']) $tooltip .= ' • ' . $rec['notes'];
                                } elseif ($isWeekend) { $tooltip .= ' • Weekend'; }
                                else { $tooltip .= ' • No record'; }
                            ?>
                                <div class="<?= $classes ?>" title="<?= e($tooltip) ?>">
                                    <div class="pr-cal-day"><?= $dayNum ?></div>
                                    <?php if ($statusLabel): ?>
                                        <div class="pr-cal-status"><?= e($statusLabel) ?></div>
                                    <?php endif; ?>
                                    <?php if ($rec && $rec['hours'] > 0): ?>
                                        <div class="pr-cal-meta"><?= number_format($rec['hours'], 1) ?>h</div>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <div class="pr-empty">
                            <i class="bi bi-calendar-x"></i>
                            <h5>No attendance for <?= e($attMonthName) ?></h5>
                            <p>Try a different month using the navigation above.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ==================== TASKS ==================== -->
        <div class="pr-panel" id="panel-tasks">
            <?php if ($taskDebug): ?>
                <div class="pr-debug"><i class="bi bi-info-circle-fill"></i> <div><strong>Tasks Debug:</strong> <?= e($taskDebug) ?></div></div>
            <?php endif; ?>

            <?php if (!empty($recentTasks)): ?>
                <div class="pr-card">
                    <div class="pr-card-head">
                        <h5 class="pr-card-title"><i class="bi bi-list-task"></i> Recent Tasks (<?= count($recentTasks) ?>)</h5>
                        <a href="tasks.php?assignee=<?= $id ?>" class="pr-quick-btn" style="flex:0;min-width:auto;padding:6px 12px;">View all <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="pr-card-body" style="padding:0;overflow-x:auto;">
                        <table class="pr-table">
                            <thead><tr><th>Task</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentTasks as $t): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($t['task_code'])): ?><span class="pr-task-id"><?= e($t['task_code']) ?></span><?php endif; ?>
                                        <strong style="margin-left:6px;"><?= e($t['title'] ?? '—') ?></strong>
                                    </td>
                                    <td><?php if (!empty($t['priority_name'])): ?><span class="pr-task-badge <?= strtolower(str_replace(' ', '-', $t['priority_name'])) ?>"><?= e($t['priority_name']) ?></span><?php else: ?><span style="color:var(--pr-muted-2);">—</span><?php endif; ?></td>
                                    <td><?php if (!empty($t['status_name'])): ?><span class="pr-task-badge <?= strtolower(str_replace(' ', '-', $t['status_name'])) ?>"><?= e($t['status_name']) ?></span><?php else: ?><span style="color:var(--pr-muted-2);">—</span><?php endif; ?></td>
                                    <td><?php if (!empty($t['due_date'])): ?><small><?= date('d M Y', strtotime($t['due_date'])) ?></small><?php else: ?><small style="color:var(--pr-muted-2);">—</small><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ($taskStats['total'] > 0): ?>
                <div class="pr-card">
                    <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-pie-chart-fill"></i> Task Distribution</h5></div>
                    <div class="pr-card-body"><div class="pr-chart-box"><canvas id="taskChart2"></canvas></div></div>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="pr-card">
                    <div class="pr-card-body">
                        <div class="pr-empty">
                            <i class="bi bi-inbox"></i>
                            <h5>No tasks assigned</h5>
                            <p>This employee has no tasks in the system.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- ==================== ACTIVITY ==================== -->
        <div class="pr-panel" id="panel-activity">
            <?php if ($activityDebug): ?>
                <div class="pr-debug"><i class="bi bi-info-circle-fill"></i> <div><strong>Activity Debug:</strong> <?= e($activityDebug) ?></div></div>
            <?php endif; ?>

            <div class="pr-card">
                <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-clock-history"></i> Recent Activity (<?= count($activities) ?>)</h5></div>
                <div class="pr-card-body">
                    <?php if (empty($activities)): ?>
                        <div class="pr-empty">
                            <i class="bi bi-activity"></i>
                            <h5>No activity logged</h5>
                            <p>Activity will appear here as this employee uses the system.</p>
                        </div>
                    <?php else: ?>
                        <div class="pr-timeline">
                            <?php foreach ($activities as $a):
                                $action = strtolower($a['action_type'] ?? $a['action'] ?? 'activity');
                                $color = 'primary';
                                if (str_contains($action, 'delete') || str_contains($action, 'remove')) $color = 'red';
                                elseif (str_contains($action, 'create') || str_contains($action, 'add') || str_contains($action, 'complete')) $color = 'green';
                                elseif (str_contains($action, 'update') || str_contains($action, 'edit')) $color = 'yellow';
                                $desc = $a['description'] ?? $a['message'] ?? $a['details'] ?? $a['action'] ?? 'Activity';
                                $time = $a['created_at'] ?? $a['created'] ?? $a['timestamp'] ?? $a['date'] ?? null;
                            ?>
                                <div class="pr-tl-item">
                                    <div class="pr-tl-dot <?= $color ?>"><i class="bi bi-<?= $color === 'green' ? 'check' : ($color === 'red' ? 'trash' : ($color === 'yellow' ? 'pencil' : 'dot')) ?>"></i></div>
                                    <div class="pr-tl-title"><?= e($desc) ?></div>
                                    <div class="pr-tl-meta"><?php if ($time): ?><i class="bi bi-clock"></i> <?= function_exists('time_ago') ? time_ago($time) : date('d M Y H:i', strtotime($time)) ?><?php endif; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ==================== NOTES ==================== -->
        <div class="pr-panel" id="panel-notes">
            <div class="pr-card">
                <div class="pr-card-head">
                    <h5 class="pr-card-title"><i class="bi bi-journal-text"></i> Private Notes</h5>
                    <span style="font-size:11.5px;color:var(--pr-muted);">Visible only to you</span>
                </div>
                <div class="pr-card-body">
                    <form method="POST" action="#notes" style="margin-bottom:20px;">
                        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="save_note">
                        <textarea name="note" class="pr-note-input" required placeholder="Add a note about this employee..."></textarea>
                        <div style="display:flex;justify-content:flex-end;margin-top:10px;">
                            <button type="submit" style="padding:10px 20px;border-radius:10px;background:linear-gradient(135deg,#2563EB,#7c3aed);color:#fff;border:none;font-size:13px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;">
                                <i class="bi bi-send-fill"></i> Add Note
                            </button>
                        </div>
                    </form>

                    <?php if (empty($notes)): ?>
                        <div class="pr-empty" style="padding:30px 20px;"><i class="bi bi-journal"></i><p style="font-size:13px;">No notes yet.</p></div>
                    <?php else: ?>
                        <?php foreach ($notes as $n): ?>
                            <div class="pr-note-item">
                                <?php if ($n['author_id'] == $CURRENT_UID): ?>
                                <form method="POST" action="#notes" style="display:inline;">
                                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_note">
                                    <input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="pr-note-del" onclick="return confirm('Delete this note?')"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php endif; ?>
                                <div class="pr-note-head">
                                    <div class="pr-note-author"><i class="bi bi-person-circle"></i> <?= e($n['author_name'] ?? 'Unknown') ?></div>
                                    <div class="pr-note-time"><?= !empty($n['created_at']) ? date('d M Y, H:i', strtotime($n['created_at'])) : '' ?></div>
                                </div>
                                <div class="pr-note-body"><?= e($n['note']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const EMP_ID = <?= $id ?>;
const STAR_KEY = 'emp_star_' + EMP_ID;

function prToast(msg) {
    let t = document.getElementById('prToast');
    if (!t) {
        t = document.createElement('div');
        t.id = 'prToast';
        t.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(120%);background:#1e293b;color:#fff;padding:12px 22px;border-radius:12px;font-size:13.5px;font-weight:700;box-shadow:0 12px 32px rgba(0,0,0,0.25);z-index:10000;transition:transform 0.3s;';
        document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.transform = 'translateX(-50%) translateY(0)';
    clearTimeout(t._t);
    t._t = setTimeout(() => { t.style.transform = 'translateX(-50%) translateY(120%)'; }, 2600);
}
function copyText(txt, label) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(txt).then(() => prToast('📋 ' + (label || 'Copied')));
    } else {
        const ta = document.createElement('textarea');
        ta.value = txt; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
        prToast('📋 ' + (label || 'Copied'));
    }
}

/* TABS */
document.querySelectorAll('.pr-tab').forEach(tab => {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        const target = this.dataset.tab;
        document.querySelectorAll('.pr-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        document.querySelectorAll('.pr-panel').forEach(p => p.classList.remove('active'));
        document.getElementById('panel-' + target)?.classList.add('active');
        localStorage.setItem('pr_active_tab', target);
        history.replaceState(null, '', '#' + target);
    });
});
(function restoreTab() {
    const hash = location.hash.replace('#', '');
    const saved = localStorage.getItem('pr_active_tab');
    const target = hash || saved;
    if (target && target !== 'overview') {
        const tab = document.querySelector(`.pr-tab[data-tab="${target}"]`);
        if (tab) tab.click();
    }
})();

/* STAR */
(function initStar() {
    const btn = document.getElementById('starToggle');
    if (!btn) return;
    const on = localStorage.getItem(STAR_KEY) === '1';
    btn.classList.toggle('on', on);
    btn.addEventListener('click', () => {
        const cur = localStorage.getItem(STAR_KEY) === '1';
        localStorage.setItem(STAR_KEY, cur ? '0' : '1');
        btn.classList.toggle('on', !cur);
        prToast(!cur ? '⭐ Starred' : 'Removed');
    });
})();

/* Task Chart */
<?php if ($taskStats['total'] > 0): ?>
window.addEventListener('load', function() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';
    const el = document.getElementById('taskChart2');
    if (!el) return;
    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'In Progress', 'Pending', 'Overdue'],
            datasets: [{
                data: [<?= (int)$taskStats['completed'] ?>, <?= (int)$taskStats['in_progress'] ?>, <?= (int)$taskStats['pending'] ?>, <?= (int)$taskStats['overdue'] ?>],
                backgroundColor: ['#10b981', '#2563eb', '#94a3b8', '#dc2626'],
                borderWidth: 0, hoverOffset: 8
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 10 } } } }
    });
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
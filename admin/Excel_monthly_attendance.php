<?php
/**
 * Excel Monthly Attendance Sheet — FINAL v9.0
 * ════════════════════════════════════════════════════════════
 * ✨ FEATURES:
 *   • Perfect PDF with signatures on EVERY page
 *   • Row grouping (Project/Designation/Location)
 *   • Favorites (star employees)
 *   • Multi-select + bulk actions
 *   • Auto-save with indicator
 *   • Compare periods
 *   • Custom status colors
 *   • Audit log with export
 *   • Freeze columns
 *   • Advanced filter builder
 *   • Analytics dashboard with charts
 *   • Employee detail modal
 *   • Command palette (Ctrl+K)
 *   • Sound feedback
 *   • Notes & time entry
 *   • Full keyboard shortcuts
 *   • Data-safe auto SAT/SUN
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}
$CURRENT_UID = current_user_id();

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION
   ═══════════════════════════════════════════════ */
try {
    $uCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $uCols = array_map('strtolower', $uCols);
    if (!in_array('is_attendance_hidden', $uCols, true))
        try { $pdo->exec("ALTER TABLE users ADD COLUMN `is_attendance_hidden` TINYINT(1) DEFAULT 0"); } catch (Exception $e) {}
    if (!in_array('attendance_hidden_reason', $uCols, true))
        try { $pdo->exec("ALTER TABLE users ADD COLUMN `attendance_hidden_reason` VARCHAR(200) NULL"); } catch (Exception $e) {}
    if (!in_array('attendance_hidden_at', $uCols, true))
        try { $pdo->exec("ALTER TABLE users ADD COLUMN `attendance_hidden_at` DATETIME NULL"); } catch (Exception $e) {}
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   AJAX: Save Cells
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_cells') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $cells = json_decode($_POST['cells'] ?? '[]', true);
        if (!is_array($cells)) throw new Exception('Invalid cells');

        $aCols = [];
        try { $aCols = $pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN); $aCols = array_map('strtolower', $aCols); } catch (Exception $e) {}
        $hasWorkingHours = in_array('working_hours', $aCols);
        $hasLate = in_array('late_minutes', $aCols);
        $hasCreated = in_array('created_at', $aCols);
        $statusMap = ['P'=>'present','A'=>'absent','L'=>'leave','WFH'=>'wfh','HD'=>'half_day','HO'=>'holiday','WO'=>'weekend'];

        $pdo->beginTransaction();
        $saved = 0; $deleted = 0;
        foreach ($cells as $c) {
            $uid = (int)($c['u'] ?? 0);
            $date = trim($c['d'] ?? '');
            $val = strtoupper(trim($c['v'] ?? ''));
            if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) continue;

            $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $chk->execute([$uid, $date]);
            $attId = $chk->fetchColumn();

            if ($val === '' || !isset($statusMap[$val])) {
                if ($attId) { $pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([$attId]); $deleted++; }
                continue;
            }

            $status = $statusMap[$val];
            $checkIn = $checkOut = null; $hours = 0;
            if (in_array($status, ['present','wfh'])) { $checkIn='09:30:00'; $checkOut='18:00:00'; $hours=8.5; }
            elseif ($status === 'half_day') { $checkIn='09:30:00'; $checkOut='13:30:00'; $hours=4; }

            if ($attId) {
                $uf=['status = ?']; $up=[$status];
                if ($hasWorkingHours) { $uf[]='working_hours = ?'; $up[]=$hours; }
                if ($checkIn)  { $uf[]='check_in = ?';  $up[]=$checkIn; }
                if ($checkOut) { $uf[]='check_out = ?'; $up[]=$checkOut; }
                $up[]=$attId;
                $pdo->prepare("UPDATE attendance SET ".implode(', ',$uf)." WHERE id = ?")->execute($up);
            } else {
                $f=['user_id','attendance_date','status']; $v=[$uid,$date,$status]; $p=['?','?','?'];
                if ($hasWorkingHours) { $f[]='working_hours'; $v[]=$hours; $p[]='?'; }
                if ($checkIn)  { $f[]='check_in';  $v[]=$checkIn;  $p[]='?'; }
                if ($checkOut) { $f[]='check_out'; $v[]=$checkOut; $p[]='?'; }
                if ($hasLate) { $f[]='late_minutes'; $v[]=0; $p[]='?'; }
                if ($hasCreated) { $f[]='created_at'; $v[]=date('Y-m-d H:i:s'); $p[]='?'; }
                $pdo->prepare("INSERT INTO attendance (".implode(',',$f).") VALUES (".implode(',',$p).")")->execute($v);
            }
            $saved++;
        }
        $pdo->commit();
        echo json_encode(['success'=>true,'saved'=>$saved,'deleted'=>$deleted]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Auto-fill
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'auto_fill') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $pattern = $_POST['pattern'] ?? 'weekdays';
        $overwrite = ($_POST['overwrite'] ?? '0') === '1';
        $userIds = array_map('intval', (array)($_POST['user_ids'] ?? []));
        $from = $_POST['from'] ?? ''; $to = $_POST['to'] ?? '';
        if (empty($userIds)) throw new Exception('No employees selected');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) throw new Exception('Invalid date range');

        $holidays = [];
        try { $hStmt=$pdo->prepare("SELECT holiday_date FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?"); $hStmt->execute([$from,$to]); foreach ($hStmt->fetchAll(PDO::FETCH_COLUMN) as $hd) $holidays[$hd]=true; } catch (Exception $e) {}

        $aCols=[]; try { $aCols=$pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN); $aCols=array_map('strtolower',$aCols); } catch (Exception $e) {}
        $hasWorkingHours=in_array('working_hours',$aCols);
        $hasCreated=in_array('created_at',$aCols);

        $pdo->beginTransaction();
        $count=0; $skipped=0; $curTs=strtotime($from); $endTs=strtotime($to); $guard=0;
        while ($curTs <= $endTs && $guard < 400) {
            $dateStr=date('Y-m-d',$curTs); $dow=(int)date('N',$curTs);
            $isWeekend=$dow>=6; $isHoliday=isset($holidays[$dateStr]);
            $status=null;
            if ($pattern==='weekdays') { if ($isHoliday) $status='holiday'; elseif ($isWeekend) $status='weekend'; else $status='present'; }
            elseif ($pattern==='present') $status='present';
            elseif ($pattern==='fill_empty') $status='present';

            if ($status !== null) {
                foreach ($userIds as $uid) {
                    $chk=$pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                    $chk->execute([$uid,$dateStr]); $attId=$chk->fetchColumn();
                    if ($attId && ($pattern === 'fill_empty' || !$overwrite)) { $skipped++; continue; }
                    $hours=in_array($status,['present','wfh'])?8.5:($status==='half_day'?4:0);
                    if ($attId) {
                        $uf=['status = ?']; $up=[$status];
                        if ($hasWorkingHours) { $uf[]='working_hours = ?'; $up[]=$hours; }
                        $up[]=$attId;
                        $pdo->prepare("UPDATE attendance SET ".implode(', ',$uf)." WHERE id = ?")->execute($up);
                    } else {
                        $f=['user_id','attendance_date','status']; $v=[$uid,$dateStr,$status]; $p=['?','?','?'];
                        if ($hasWorkingHours) { $f[]='working_hours'; $v[]=$hours; $p[]='?'; }
                        if ($hasCreated) { $f[]='created_at'; $v[]=date('Y-m-d H:i:s'); $p[]='?'; }
                        $pdo->prepare("INSERT INTO attendance (".implode(',',$f).") VALUES (".implode(',',$p).")")->execute($v);
                    }
                    $count++;
                }
            }
            $curTs=strtotime('+1 day',$curTs); $guard++;
        }
        $pdo->commit();
        echo json_encode(['success'=>true,'count'=>$count,'skipped'=>$skipped]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Save note
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_note') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $uid=(int)($_POST['user_id'] ?? 0); $date=trim($_POST['date'] ?? ''); $note=trim($_POST['note'] ?? '');
        if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) throw new Exception('Invalid');
        $aCols=$pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN);
        $aCols=array_map('strtolower',$aCols);
        if (in_array('notes',$aCols)) {
            $chk=$pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $chk->execute([$uid,$date]); $attId=$chk->fetchColumn();
            if ($attId) { $pdo->prepare("UPDATE attendance SET notes = ? WHERE id = ?")->execute([$note ?: null, $attId]); }
            else if ($note) { $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, notes, created_at) VALUES (?, ?, 'present', ?, NOW())")->execute([$uid,$date,$note]); }
            echo json_encode(['success'=>true,'note'=>$note]);
        } else {
            $_SESSION['xl_notes'][$uid.'|'.$date]=$note;
            echo json_encode(['success'=>true,'note'=>$note,'fallback'=>true]);
        }
    } catch (Exception $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Save time
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_time') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $uid=(int)($_POST['user_id'] ?? 0); $date=trim($_POST['date'] ?? '');
        $checkIn=trim($_POST['check_in'] ?? ''); $checkOut=trim($_POST['check_out'] ?? '');
        if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) throw new Exception('Invalid');
        $aCols=$pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN);
        $aCols=array_map('strtolower',$aCols);
        $hasCheckIn=in_array('check_in',$aCols); $hasCheckOut=in_array('check_out',$aCols);
        $hasHours=in_array('working_hours',$aCols); $hasCreated=in_array('created_at',$aCols);
        if (!$hasCheckIn || !$hasCheckOut) throw new Exception('Times not supported');
        $hours=0;
        if ($checkIn && $checkOut) { $t1=strtotime($checkIn); $t2=strtotime($checkOut); if ($t2>$t1) $hours=round(($t2-$t1)/3600,2); }
        $chk=$pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
        $chk->execute([$uid,$date]); $attId=$chk->fetchColumn();
        if ($attId) {
            $uf=['check_in = ?','check_out = ?']; $up=[$checkIn ?: null,$checkOut ?: null];
            if ($hasHours) { $uf[]='working_hours = ?'; $up[]=$hours; }
            $up[]=$attId;
            $pdo->prepare("UPDATE attendance SET ".implode(', ',$uf)." WHERE id = ?")->execute($up);
        } else {
            $f=['user_id','attendance_date','status','check_in','check_out'];
            $v=[$uid,$date,'present',$checkIn ?: null,$checkOut ?: null]; $p=['?','?','?','?','?'];
            if ($hasHours) { $f[]='working_hours'; $v[]=$hours; $p[]='?'; }
            if ($hasCreated) { $f[]='created_at'; $v[]=date('Y-m-d H:i:s'); $p[]='?'; }
            $pdo->prepare("INSERT INTO attendance (".implode(',',$f).") VALUES (".implode(',',$p).")")->execute($v);
        }
        echo json_encode(['success'=>true,'hours'=>$hours]);
    } catch (Exception $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Employee Detail (v9)
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'employee_detail') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $uid = (int)($_POST['user_id'] ?? 0);
        if (!$uid) throw new Exception('Invalid user');

        $uCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $uCols = array_map('strtolower', $uCols);
        $select = ['id', 'full_name'];
        if (in_array('email', $uCols))         $select[] = 'email';
        if (in_array('employee_code', $uCols)) $select[] = 'employee_code';
        if (in_array('designation', $uCols))   $select[] = 'designation';
        if (in_array('location', $uCols))      $select[] = 'location';

        $sql = "SELECT " . implode(', ', $select) . " FROM users WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$uid]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) throw new Exception('Employee not found');
        foreach (['email','employee_code','designation','location'] as $k) if (!isset($emp[$k])) $emp[$k] = '';

        $from = $_POST['from'] ?? date('Y-m-01');
        $to   = $_POST['to']   ?? date('Y-m-t');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-t');

        $att = $pdo->prepare("SELECT attendance_date, status, check_in, check_out, working_hours FROM attendance WHERE user_id = ? AND attendance_date BETWEEN ? AND ? ORDER BY attendance_date");
        $att->execute([$uid, $from, $to]);
        $days = $att->fetchAll(PDO::FETCH_ASSOC);

        $stats = ['P'=>0,'A'=>0,'L'=>0,'WFH'=>0,'HD'=>0,'HO'=>0,'WO'=>0];
        $map = ['present'=>'P','absent'=>'A','leave'=>'L','wfh'=>'WFH','half_day'=>'HD','holiday'=>'HO','weekend'=>'WO'];
        foreach ($days as &$d) { $code = $map[$d['status']] ?? ''; $d['code'] = $code; if (isset($stats[$code])) $stats[$code]++; }
        unset($d);

        echo json_encode(['success'=>true,'employee'=>$emp,'days'=>$days,'stats'=>$stats]);
    } catch (Exception $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Email absentees
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'email_absentees') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $date=trim($_POST['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) throw new Exception('Invalid date');
        $stmt=$pdo->prepare("SELECT u.full_name, u.email, a.status FROM attendance a JOIN users u ON a.user_id = u.id WHERE a.attendance_date = ? AND a.status IN ('absent','leave') AND u.deleted_at IS NULL");
        $stmt->execute([$date]);
        $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success'=>true,'count'=>count($rows),'recipients'=>$rows]);
    } catch (Exception $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   HIDE / UNHIDE
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['hide_emp','unhide_emp'])) {
    verify_csrf();
    $uid=(int)($_POST['user_id'] ?? 0); $reason=trim($_POST['reason'] ?? '');
    try {
        if ($_POST['action'] === 'hide_emp') {
            $pdo->prepare("UPDATE users SET is_attendance_hidden = 1, attendance_hidden_reason = ?, attendance_hidden_at = NOW() WHERE id = ?")->execute([$reason ?: 'Hidden from Excel sheet', $uid]);
            flash_success('Employee hidden from sheet');
        } else {
            $pdo->prepare("UPDATE users SET is_attendance_hidden = 0, attendance_hidden_reason = NULL, attendance_hidden_at = NULL WHERE id = ?")->execute([$uid]);
            flash_success('Employee restored');
        }
    } catch (Exception $e) { flash_error('Failed: '.$e->getMessage()); }
    redirect('Excel_monthly_attendance.php?'.http_build_query($_GET));
}

/* ═══════════════════════════════════════════════
   FILTERS
   ═══════════════════════════════════════════════ */
$today=date('Y-m-d'); $defaultFrom=date('Y-m-01'); $defaultTo=date('Y-m-t');
$dateFrom=trim($_GET['from'] ?? $defaultFrom); $dateTo=trim($_GET['to'] ?? $defaultTo);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateFrom)) $dateFrom=$defaultFrom;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateTo))   $dateTo=$defaultTo;
if ($dateFrom > $dateTo) { [$dateFrom,$dateTo]=[$dateTo,$dateFrom]; }
$diffDays=(int)((strtotime($dateTo)-strtotime($dateFrom))/86400);
if ($diffDays>92) { $dateTo=date('Y-m-d', strtotime($dateFrom.' +92 days')); }

$deptFilter=(int)($_GET['dept'] ?? 0);
$search=trim($_GET['q'] ?? '');
$locFilter=trim($_GET['loc'] ?? '');
$statusFilter=trim($_GET['status'] ?? '');
$showHidden=($_GET['show_hidden'] ?? '0') === '1';
$hasAbsencesFilter=($_GET['has_absences'] ?? '0') === '1';
$sortBy=trim($_GET['sort'] ?? 'name');

$attendancePeriodLabel=date('jS F Y', strtotime($dateFrom)).' to '.date('jS F Y', strtotime($dateTo));
$rangeFileLabel=date('d-M-Y', strtotime($dateFrom)).'_to_'.date('d-M-Y', strtotime($dateTo));

/* ═══════════════════════════════════════════════
   PROJECT MASTER
   ═══════════════════════════════════════════════ */
$PROJECT_BY_CODE = [
    'DIC-320'=>'Kisan Sarathi 2.0','DIC-542'=>'Kisan Sarathi 2.0','DIC-328'=>'Kisan Sarathi 2.0','DIC-558'=>'Kisan Sarathi 2.0',
    'DIC-451'=>'Kisan Sarathi 2.0','DIC-361'=>'Kisan Sarathi 2.0','DIC-305'=>'Kisan Sarathi 2.0','DIC-578'=>'Kisan Sarathi 2.0',
    'DIC-582'=>'Kisan Sarathi 2.0','DIC-610'=>'Kisan Sarathi 2.0','DIC-541'=>'E-Saras','DIC-395'=>'E-Saras','DIC-492'=>'E-Saras',
    'DIC-431'=>'E-Saras','DIC-203'=>'MOT','DIC-455'=>'MOT','DIC-458'=>'MOT','DIC-326'=>'MOT','DIC-R062'=>'MOT','DIC-449'=>'MOT',
    'DIC-440'=>'MOT','DIC-442'=>'MOT','DIC-499'=>'MOT','DIC-462'=>'MOT','DIC-454'=>'MOT','DIC-423'=>'MOT','DIC-311'=>'MOT',
    'DIC-416'=>'MOT','DIC-318'=>'MOT','DIC-315'=>'MOT','DIC-366'=>'MOT','DIC-393'=>'MOT','DIC-425'=>'MOT','DIC-430'=>'MOT',
    'DIC-383'=>'MOT','DIC-456'=>'MOT','DIC-443'=>'MOT','DIC-360'=>'MOT','DIC-357'=>'MOT','DIC-401'=>'MOT','DIC-428'=>'MOT',
    'DIC-307'=>'MOT','DIC-364'=>'MOT','DIC-420'=>'MOT','DIC-595'=>'MOT','DIC-604'=>'MOT','DIC-583'=>'NCB Manas','DIC-457'=>'NCB Manas',
    'DIC-523'=>'NCB Manas','DIC-566'=>'NCB Manas','DIC-545'=>'NCB Manas','DIC-485'=>'NCW','DIC-410'=>'NCW','DIC-374'=>'NCW',
    'DIC-556'=>'NCW','DIC-310'=>'NCW','DIC-415'=>'NCW','DIC-502'=>'MYBharat','DIC-498'=>'MYBharat','DIC-501'=>'MYBharat',
    'DIC-487'=>'MYBharat','DIC-504'=>'MYBharat','DIC-507'=>'MYBharat','DIC-481'=>'MYBharat','DIC-479'=>'MYBharat','DIC-510'=>'MYBharat',
    'DIC-483'=>'MYBharat','DIC-490'=>'MYBharat','DIC-540'=>'MYBharat','DIC-538'=>'MYBharat','DIC-NeGD-080'=>'MYBharat',
    'DIC-NeGD-229'=>'MYBharat','DIC-589'=>'MYBharat','DIC-323'=>'MYBharat','DIC-306'=>'MYBharat','DIC-543'=>'MYBharat',
    'DIC-544'=>'MYBharat','DIC-525'=>'MYBharat','DIC-527'=>'MYBharat','DIC-614'=>'MYBharat','DIC-616'=>'MYBharat',
    'DIC-617'=>'MYBharat','DIC-619'=>'MYBharat','DIC-613'=>'MYBharat','DIC-624'=>'E-Saras','DIC-625'=>'NCW','DIC-626'=>'Kisan Sarathi 2.0',
    'DIC-621'=>'Manas','DIC-622'=>'Kisan Sarathi 2.0',
];

/* ═══════════════════════════════════════════════
   LOAD HOLIDAYS
   ═══════════════════════════════════════════════ */
$holidaysMap = [];
try {
    $chk=$pdo->query("SHOW TABLES LIKE 'attendance_holidays'");
    if ($chk->fetchColumn()) {
        $hStmt=$pdo->prepare("SELECT holiday_date, name, type FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?");
        $hStmt->execute([$dateFrom,$dateTo]);
        foreach ($hStmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $type = strtolower((string)($h['type'] ?? 'public'));
            $h['code'] = $type === 'public' ? 'GH' : 'RH';
            $holidaysMap[$h['holiday_date']] = $h;
        }
    }
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   LOAD EMPLOYEES
   ═══════════════════════════════════════════════ */
$employees=[]; $hiddenEmployees=[];
try {
    $uCols=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $uCols=array_map('strtolower',$uCols);
    $hasEmpCode=in_array('employee_code',$uCols);
    $hasDesig=in_array('designation',$uCols);
    $hasLoc=in_array('location',$uCols);
    $hasDept=in_array('department_id',$uCols);
    $hasHidden=in_array('is_attendance_hidden',$uCols);

    $sql="SELECT u.id, u.full_name";
    if ($hasEmpCode) $sql.=", u.employee_code";
    if ($hasDesig) $sql.=", u.designation";
    if ($hasLoc) $sql.=", u.location";
    if ($hasDept) $sql.=", u.department_id";
    if ($hasHidden) $sql.=", u.is_attendance_hidden, u.attendance_hidden_reason";
    $sql.=" FROM users u WHERE u.is_active = 1 AND u.deleted_at IS NULL";

    $params=[];
    if ($hasDept && $deptFilter) { $sql.=" AND u.department_id = ?"; $params[]=$deptFilter; }
    if ($hasLoc && $locFilter) { $sql.=" AND u.location = ?"; $params[]=$locFilter; }
    if ($search) {
        $sql.=" AND (u.full_name LIKE ?"; $params[]="%$search%";
        if ($hasEmpCode) { $sql.=" OR u.employee_code LIKE ?"; $params[]="%$search%"; }
        $sql.=")";
    }
    $sql.=" ORDER BY u.full_name LIMIT 300";
    $stmt=$pdo->prepare($sql); $stmt->execute($params);
    $allEmps=$stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allEmps as $emp) {
        if ($hasHidden && !empty($emp['is_attendance_hidden']) && !$showHidden) $hiddenEmployees[]=$emp;
        else $employees[]=$emp;
    }
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   LOAD ATTENDANCE
   ═══════════════════════════════════════════════ */
$attendanceMap=[];
try {
    $stmt=$pdo->prepare("SELECT user_id, attendance_date, status FROM attendance WHERE attendance_date BETWEEN ? AND ?");
    $stmt->execute([$dateFrom,$dateTo]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $attendanceMap[(int)$r['user_id']][$r['attendance_date']]=$r['status'];
} catch (Exception $e) {}

$codeMap = ['present'=>'P','absent'=>'A','leave'=>'L','wfh'=>'WFH','half_day'=>'HD','holiday'=>'HO','weekend'=>'WO'];

/* ═══════════════════════════════════════════════
   BUILD RANGE DAYS
   ═══════════════════════════════════════════════ */
$rangeDays=[]; $curTs=strtotime($dateFrom); $endTs=strtotime($dateTo); $guard=0; $prevMonth=null;
while ($curTs <= $endTs && $guard < 400) {
    $dateStr=date('Y-m-d',$curTs); $dow=(int)date('N',$curTs); $m=(int)date('n',$curTs);
    $showMonthStart=($prevMonth !== $m); $prevMonth=$m;
    $holiday = $holidaysMap[$dateStr] ?? null;
    $rangeDays[] = [
        'date'=>$dateStr,'d'=>(int)date('j',$curTs),'m'=>$m,'y'=>(int)date('Y',$curTs),
        'mon_short'=>strtoupper(date('M',$curTs)),'dow'=>$dow,'dow_short'=>substr(date('D',$curTs),0,1),
        'weekend'=>$dow>=6,'saturday'=>$dow===6,'sunday'=>$dow===7,
        'holiday'=>$holiday['name'] ?? null,'holiday_type'=>$holiday['type'] ?? null,
        'holiday_code'=>$holiday['code'] ?? null,'today'=>$dateStr===$today,'month_start'=>$showMonthStart,
    ];
    $curTs=strtotime('+1 day',$curTs); $guard++;
}
$monthGroups=[];
foreach ($rangeDays as $rd) {
    $key=$rd['y'].'-'.$rd['m'];
    if (empty($monthGroups) || end($monthGroups)['key'] !== $key) {
        $monthGroups[]=['key'=>$key,'label'=>'Months of '.date('F -Y', strtotime($rd['date'])),'count'=>1];
    } else {
        $monthGroups[count($monthGroups)-1]['count']++;
    }
}

/* ═══════════════════════════════════════════════
   BUILD GRID
   ═══════════════════════════════════════════════ */
$gridData=[];
foreach ($employees as $emp) {
    $uid=(int)$emp['id'];
    $row = [
        'id'=>$uid,'name'=>$emp['full_name'],
        'code'=>$emp['employee_code'] ?? '','designation'=>$emp['designation'] ?? '',
        'location'=>$emp['location'] ?? '','project'=>$PROJECT_BY_CODE[$emp['employee_code'] ?? ''] ?? '',
        'is_hidden'=>!empty($emp['is_attendance_hidden']),'days'=>[],
    ];
    foreach ($rangeDays as $rd) {
        $st=$attendanceMap[$uid][$rd['date']] ?? '';
        $row['days'][$rd['date']]=$codeMap[$st] ?? '';
    }
    $gridData[]=$row;
}

if ($statusFilter) $gridData=array_values(array_filter($gridData, fn($row) => in_array($statusFilter, $row['days'])));
if ($hasAbsencesFilter) $gridData=array_values(array_filter($gridData, fn($row) => in_array('A', $row['days'])));

usort($gridData, function($a,$b) use ($sortBy) {
    switch ($sortBy) {
        case 'code': return strcmp($a['code'],$b['code']);
        case 'project': return strcmp($a['project'],$b['project']);
        case 'present':
            $ap=count(array_filter($a['days'], fn($v)=>$v==='P'||$v==='WFH'));
            $bp=count(array_filter($b['days'], fn($v)=>$v==='P'||$v==='WFH'));
            return $bp-$ap;
        case 'absences':
            $aa=count(array_filter($a['days'], fn($v)=>$v==='A'));
            $ba=count(array_filter($b['days'], fn($v)=>$v==='A'));
            return $ba-$aa;
        default: return strcmp($a['name'],$b['name']);
    }
});

/* ═══════════════════════════════════════════════
   STATS
   ═══════════════════════════════════════════════ */
$totalStats=['P'=>0,'A'=>0,'L'=>0,'WFH'=>0,'HD'=>0,'HO'=>0,'WO'=>0];
foreach ($gridData as $row) foreach ($row['days'] as $v) if (isset($totalStats[$v])) $totalStats[$v]++;

$dayWiseStats=[];
foreach ($rangeDays as $rd) {
    $dayWiseStats[$rd['date']] = ['P'=>0,'A'=>0,'L'=>0,'WFH'=>0,'HD'=>0,'total'=>0];
    foreach ($gridData as $row) {
        $v=$row['days'][$rd['date']] ?? '';
        if ($v && isset($dayWiseStats[$rd['date']][$v])) { $dayWiseStats[$rd['date']][$v]++; $dayWiseStats[$rd['date']]['total']++; }
    }
}

$departments=[]; try { $departments=$pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
$locations=[]; try { if ($hasLoc) $locations=$pdo->query("SELECT DISTINCT location FROM users WHERE location IS NOT NULL AND location != '' AND is_active = 1 ORDER BY location")->fetchAll(PDO::FETCH_COLUMN); } catch (Exception $e) {}

$flash=get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/Excel_monthly_attendance.css?v=8">

<div class="xl-page"
    data-csrf="<?= e(csrf_token()) ?>"
    data-csrf-name="<?= e(CSRF_TOKEN_NAME) ?>"
    data-date-from="<?= e($dateFrom) ?>"
    data-date-to="<?= e($dateTo) ?>"
    data-range-file-label="<?= e($rangeFileLabel) ?>"
    data-range-days="<?= e(json_encode(array_map(fn($day) => ['date'=>$day['date'],'d'=>$day['d'],'dow_short'=>$day['dow_short'],'sat'=>$day['saturday'],'sun'=>$day['sunday'],'hol'=>$day['holiday'],'holidayCode'=>$day['holiday_code']], $rangeDays), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"
    data-day-wise-stats="<?= e(json_encode($dayWiseStats, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">

    <!-- RIBBON -->
    <div class="xl-ribbon">
        <div class="xl-ribbon-top">
            <div class="xl-ribbon-title">
                <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                <span>Attendance Sheet</span>
                <span class="xl-ribbon-badge"><?= count($rangeDays) ?> days</span>
            </div>
            <div class="xl-ribbon-actions">
                <button type="button" class="xl-btn" onclick="openCommandPalette()" title="Command Palette (Ctrl+K)"><i class="bi bi-command"></i></button>
                <button type="button" class="xl-btn" onclick="openAnalytics()" title="Analytics"><i class="bi bi-graph-up-arrow"></i> Analytics</button>
                <button type="button" class="xl-btn" onclick="openCompareModal()" title="Compare Periods"><i class="bi bi-columns-gap"></i> Compare</button>
                <button type="button" class="xl-btn" id="freezeBtn" onclick="toggleFreeze()" title="Freeze Name Column"><i class="bi bi-lock"></i></button>
                <button type="button" class="xl-btn" onclick="openGroupMenu(event)" title="Group By"><i class="bi bi-collection"></i> Group</button>
                <span class="xl-autosave-indicator" id="autoSaveIndicator" style="display:none;"><span class="dot"></span> Auto-save ON</span>
                <button type="button" class="xl-btn" onclick="undo()" title="Undo (Ctrl+Z)"><i class="bi bi-arrow-counterclockwise"></i></button>
                <button type="button" class="xl-btn" onclick="redo()" title="Redo (Ctrl+Y)"><i class="bi bi-arrow-clockwise"></i></button>
                <button type="button" class="xl-btn" onclick="openFindReplace()" title="Find (Ctrl+F)"><i class="bi bi-search"></i> Find</button>
                <button type="button" class="xl-btn" onclick="openAutoFill()" title="Auto-fill"><i class="bi bi-magic"></i> Auto-Fill</button>
                <button type="button" class="xl-btn" onclick="openSettings('pdf')" title="PDF Design"><i class="bi bi-file-earmark-pdf"></i> PDF Design</button>
                <button type="button" class="xl-btn" onclick="openSettings('general')" title="Settings (Ctrl+,)"><i class="bi bi-gear-fill"></i> Settings</button>
                <button type="button" class="xl-btn primary" id="saveBtn" onclick="saveChanges()" title="Save (Ctrl+S)"><i class="bi bi-cloud-check"></i> Save <span id="dirtyCount"></span></button>
                <div class="xl-menu-wrap">
                    <button type="button" class="xl-btn" onclick="toggleExportMenu(event)"><i class="bi bi-download"></i> Export <i class="bi bi-chevron-down" style="font-size:9px;opacity:0.7;"></i></button>
                    <div class="xl-menu-dropdown" id="exportMenu">
                        <div class="xl-menu-item" onclick="exportCSV()"><i class="bi bi-filetype-csv"></i> Export CSV</div>
                        <div class="xl-menu-item" onclick="exportXLSX()"><i class="bi bi-file-earmark-excel"></i> Export Excel (.xls)</div>
                        <div class="xl-menu-item" onclick="exportJSON()"><i class="bi bi-filetype-json"></i> Export JSON</div>
                        <div class="xl-menu-sep"></div>
                        <div class="xl-menu-item" onclick="openPrintPreview()"><i class="bi bi-eye"></i> Print Preview</div>
                        <div class="xl-menu-item" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save as PDF</div>
                    </div>
                </div>
                <button type="button" class="xl-btn" onclick="openSidePanel('leave')" title="Summary"><i class="bi bi-clipboard-data"></i></button>
                <button type="button" class="xl-btn" onclick="openSidePanel('datewise')" title="Day-wise"><i class="bi bi-calendar3"></i></button>
                <button type="button" class="xl-btn" onclick="openSidePanel('history')" title="History"><i class="bi bi-clock-history"></i></button>
                <button type="button" class="xl-btn" onclick="openEmailAbsentees()" title="Email absentees"><i class="bi bi-envelope-exclamation"></i></button>
                <button type="button" class="xl-btn" onclick="openShortcuts()" title="Shortcuts (?)"><i class="bi bi-keyboard"></i></button>
                <button type="button" class="xl-btn" onclick="reloadData()"><i class="bi bi-arrow-repeat"></i></button>
                <a href="monthly_attendance_report_manage.php" class="xl-btn"><i class="bi bi-arrow-left"></i> Back</a>
            </div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="xl-toolbar">
        <input type="text" class="xl-cellref" id="cellRefBox" value="A1" readonly>
        <div class="xl-formula-wrap">
            <span class="xl-fx">fx</span>
            <input type="text" class="xl-formula-input" id="formulaInput" placeholder="Select a cell to see its value..." onkeydown="formulaKeydown(event)">
        </div>
        <div class="xl-quick-marks">
            <button type="button" class="xl-qm-btn" data-v="P" onclick="quickMark('P')">P</button>
            <button type="button" class="xl-qm-btn" data-v="A" onclick="quickMark('A')">A</button>
            <button type="button" class="xl-qm-btn" data-v="L" onclick="quickMark('L')">L</button>
            <button type="button" class="xl-qm-btn" data-v="WFH" onclick="quickMark('WFH')">WFH</button>
            <button type="button" class="xl-qm-btn" data-v="HD" onclick="quickMark('HD')">HD</button>
            <button type="button" class="xl-qm-btn" data-v="HO" onclick="quickMark('HO')">HO</button>
            <button type="button" class="xl-qm-btn" data-v="WO" onclick="quickMark('WO')">WO</button>
            <button type="button" class="xl-qm-btn" data-v="" onclick="quickMark('')">✕</button>
        </div>
        <div class="xl-filters">
            <div class="xl-daterange-wrap">
                <span class="lbl">📅 Range</span>
                <input type="date" id="fFrom" value="<?= e($dateFrom) ?>" onchange="applyFilter()">
                <span class="arrow">→</span>
                <input type="date" id="fTo" value="<?= e($dateTo) ?>" onchange="applyFilter()">
            </div>
            <select id="fDept" onchange="applyFilter()">
                <option value="">All Depts</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($locations)): ?>
            <select id="fLoc" onchange="applyFilter()">
                <option value="">All Locations</option>
                <?php foreach ($locations as $l): ?>
                    <option value="<?= e($l) ?>" <?= $locFilter === $l ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <select id="fStatus" onchange="applyFilter()">
                <option value="">All Status</option>
                <option value="P" <?= $statusFilter === 'P' ? 'selected' : '' ?>>Has Present</option>
                <option value="A" <?= $statusFilter === 'A' ? 'selected' : '' ?>>Has Absent</option>
                <option value="L" <?= $statusFilter === 'L' ? 'selected' : '' ?>>Has Leave</option>
                <option value="WFH" <?= $statusFilter === 'WFH' ? 'selected' : '' ?>>Has WFH</option>
            </select>
            <div class="xl-sort-wrap">
                <label>Sort</label>
                <select id="fSort" onchange="applyFilter()">
                    <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Name A-Z</option>
                    <option value="code" <?= $sortBy === 'code' ? 'selected' : '' ?>>Code</option>
                    <option value="project" <?= $sortBy === 'project' ? 'selected' : '' ?>>Project</option>
                    <option value="present" <?= $sortBy === 'present' ? 'selected' : '' ?>>Most Present</option>
                    <option value="absences" <?= $sortBy === 'absences' ? 'selected' : '' ?>>Most Absent</option>
                </select>
            </div>
            <input type="text" id="fSearch" placeholder="🔍 Search..." value="<?= e($search) ?>" onkeydown="if(event.key==='Enter')applyFilter()" style="min-width:140px;">
            <label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:var(--xl-muted);cursor:pointer;padding:0 6px;">
                <input type="checkbox" id="fShowHidden" <?= $showHidden ? 'checked' : '' ?> onchange="applyFilter()"> Show hidden
            </label>
            <label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:var(--xl-muted);cursor:pointer;padding:0 6px;">
                <input type="checkbox" id="fHasAbsences" <?= $hasAbsencesFilter ? 'checked' : '' ?> onchange="applyFilter()"> Has Absences
            </label>
            <div class="xl-zoom-group">
                <button type="button" class="xl-zoom-btn" onclick="setZoom(75, this)">75%</button>
                <button type="button" class="xl-zoom-btn active" onclick="setZoom(100, this)">100%</button>
                <button type="button" class="xl-zoom-btn" onclick="setZoom(125, this)">125%</button>
            </div>
        </div>
    </div>

    <!-- PRESETS -->
    <div class="xl-presets-bar">
        <span class="lbl">Quick Range:</span>
        <?php
        $q = ceil(date('n') / 3);
        $qStart = date('Y-m-d', mktime(0,0,0, ($q-1)*3 + 1, 1, (int)date('Y')));
        $qEnd = date('Y-m-d', mktime(0,0,0, $q*3 + 1, 0, (int)date('Y')));
        $presets = [
            'Today' => [date('Y-m-d'), date('Y-m-d')],
            'Yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
            'This Week' => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))],
            'This Month' => [date('Y-m-01'), date('Y-m-t')],
            'Last Month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
            'Last 7 Days' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')],
            'Last 30 Days' => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
            'This Quarter' => [$qStart, $qEnd],
            'This Year' => [date('Y-01-01'), date('Y-12-31')],
        ];
        foreach ($presets as $label => [$f, $t]):
            $active = ($dateFrom === $f && $dateTo === $t);
        ?>
            <button type="button" class="xl-preset-chip <?= $active ? 'active' : '' ?>" onclick="setDateRange('<?= $f ?>', '<?= $t ?>')"><?= $label ?></button>
        <?php endforeach; ?>
        <button type="button" class="xl-preset-chip" onclick="openCustomRange()"><i class="bi bi-calendar-range"></i> Custom...</button>
    </div>

    <!-- STATS -->
    <div class="xl-stats">
        <div class="xl-stat-chip" data-k="P"><span class="lbl">Present:</span> <span id="statP"><?= $totalStats['P'] ?></span></div>
        <div class="xl-stat-chip" data-k="A"><span class="lbl">Absent:</span> <span id="statA"><?= $totalStats['A'] ?></span></div>
        <div class="xl-stat-chip" data-k="L"><span class="lbl">Leave:</span> <span id="statL"><?= $totalStats['L'] ?></span></div>
        <div class="xl-stat-chip" data-k="WFH"><span class="lbl">WFH:</span> <span id="statW"><?= $totalStats['WFH'] ?></span></div>
        <div class="xl-stat-chip" data-k="HD"><span class="lbl">Half:</span> <span id="statHD"><?= $totalStats['HD'] ?></span></div>
        <div class="xl-stat-chip" data-k="HO"><span class="lbl">Holiday:</span> <span id="statHO"><?= $totalStats['HO'] ?></span></div>
        <div class="xl-stat-chip" data-k="WO"><span class="lbl">Week Off:</span> <span id="statWO"><?= $totalStats['WO'] ?></span></div>
        <?php if (count($hiddenEmployees) > 0): ?>
            <span class="xl-hidden-tag"><i class="bi bi-eye-slash-fill"></i> <?= count($hiddenEmployees) ?> hidden</span>
        <?php endif; ?>
    </div>

    <!-- GRID -->
    <div class="xl-grid-wrap" id="gridWrap">
        <table class="xl-grid" id="attGrid">
            <thead>
                <tr>
                    <th class="xl-corner" rowspan="2" onclick="selectAll()">◢</th>
                    <th class="xl-col-letter" rowspan="2" data-col="name" style="min-width:180px;">Employee Name</th>
                    <th class="xl-col-letter" rowspan="2" data-col="code" style="min-width:80px;">Code</th>
                    <th class="xl-col-letter" rowspan="2" data-col="project" style="min-width:110px;">Project</th>
                    <th class="xl-col-letter" rowspan="2" data-col="designation" style="min-width:150px;">Designation</th>
                    <th class="xl-col-letter" rowspan="2" data-col="location" style="min-width:80px;">Location</th>
                    <?php foreach ($rangeDays as $rd):
                        $cls = 'xl-col-day';
                        if ($rd['holiday']) $cls .= ' hol';
                        if ($rd['holiday_code']) $cls .= ' ' . strtolower($rd['holiday_code']);
                        elseif ($rd['sunday']) $cls .= ' sun';
                        elseif ($rd['saturday']) $cls .= ' sat';
                        if ($rd['today']) $cls .= ' today';
                        if ($rd['month_start']) $cls .= ' month-start';
                    ?>
                        <th class="<?= $cls ?>" data-col="day-<?= $rd['date'] ?>" data-date="<?= $rd['date'] ?>" title="<?= date('D, d M Y', strtotime($rd['date'])) ?><?= $rd['holiday'] ? ' — ' . e($rd['holiday']) : '' ?>">
                            <?php if ($rd['month_start']): ?><div class="mon-lbl"><?= $rd['mon_short'] ?></div><?php endif; ?>
                            <div style="font-weight:900;font-size:11px;"><?= $rd['d'] ?></div>
                            <div style="font-size:9px;opacity:0.75;font-weight:600;"><?= $rd['dow_short'] ?></div>
                            <?php if ($rd['holiday_code']): ?><div class="xl-calendar-code <?= strtolower($rd['holiday_code']) ?>" title="<?= e($rd['holiday']) ?>"><?= e($rd['holiday_code']) ?></div>
                            <?php elseif ($rd['saturday']): ?><div class="xl-calendar-code sat">SAT</div>
                            <?php elseif ($rd['sunday']): ?><div class="xl-calendar-code sun">SUN</div><?php endif; ?>
                            <span class="xl-col-menu-btn" onclick="event.stopPropagation();showColMenu(event,'<?= $rd['date'] ?>')" title="Column actions">▼</span>
                        </th>
                    <?php endforeach; ?>
                    <th class="xl-col-letter" data-col="sum-p" style="background:#d1fae5;color:#059669;min-width:40px;">P</th>
                    <th class="xl-col-letter" data-col="sum-a" style="background:#fee2e2;color:#dc2626;min-width:40px;">A</th>
                    <th class="xl-col-letter" data-col="sum-l" style="background:#ede9fe;color:#7c3aed;min-width:40px;">L</th>
                    <th class="xl-col-letter" data-col="sum-w" style="background:#e0f2fe;color:#0369a1;min-width:44px;">WFH</th>
                    <th class="xl-col-letter" data-col="sum-hd" style="background:#cffafe;color:#0e7490;min-width:44px;">HD</th>
                    <th class="xl-col-letter" data-col="sum-rate" style="background:#fef3c7;color:#d97706;min-width:48px;">%</th>
                </tr>
            </thead>
            <tbody id="gridBody">
                <?php foreach ($gridData as $rIdx => $row):
                    $p=0;$a=0;$l=0;$w=0;$hd=0;
                    foreach ($row['days'] as $v) {
                        if ($v==='P') $p++; elseif ($v==='A') $a++; elseif ($v==='L') $l++;
                        elseif ($v==='WFH') $w++; elseif ($v==='HD') $hd++;
                    }
                    $total=$p+$a+$l+$w+$hd;
                    $rate=$total>0?round((($p+$w+$hd*0.5)/$total)*100):0;
                ?>
                <tr data-user-id="<?= (int)$row['id'] ?>">
                    <td class="xl-row-num" onclick="selectRow(<?= $rIdx ?>)"><?= $rIdx + 1 ?></td>
                    <td class="xl-cell text-cell" data-r="<?= $rIdx ?>" data-c="name" data-col="name" data-user-id="<?= (int)$row['id'] ?>" data-field="name" title="Click for details" style="position:relative;" ondblclick="openEmployeeDetail(<?= (int)$row['id'] ?>)">
                        <span class="xl-employee-avatar" style="background:<?= 'hsl(' . (abs(crc32($row['name'])) % 360) . ',60%,50%)' ?>;"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                        <?= e($row['name']) ?>
                        <?php if ($row['is_hidden']): ?>
                            <span class="xl-hidden-badge">Hidden</span>
                            <form method="POST" style="display:inline;position:absolute;right:4px;top:50%;transform:translateY(-50%);">
                                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="unhide_emp">
                                <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="xl-hide-btn" style="opacity:1;background:rgba(16,185,129,0.15);color:#10b981;" title="Restore"><i class="bi bi-eye-fill"></i></button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="xl-hide-btn" title="Hide" onclick="event.stopPropagation();hideEmployee(<?= (int)$row['id'] ?>, '<?= e(addslashes($row['name'])) ?>')"><i class="bi bi-eye-slash-fill"></i></button>
                        <?php endif; ?>
                    </td>
                    <td class="xl-cell text-cell" data-r="<?= $rIdx ?>" data-c="code" data-col="code" data-user-id="<?= (int)$row['id'] ?>" data-field="code"><?= e($row['code']) ?></td>
                    <td class="xl-cell text-cell" data-r="<?= $rIdx ?>" data-c="project" data-col="project" data-user-id="<?= (int)$row['id'] ?>" data-field="project"><?= e($row['project']) ?></td>
                    <td class="xl-cell text-cell" data-r="<?= $rIdx ?>" data-c="designation" data-col="designation" data-user-id="<?= (int)$row['id'] ?>" data-field="designation" title="<?= e($row['designation']) ?>"><?= e($row['designation']) ?></td>
                    <td class="xl-cell text-cell" data-r="<?= $rIdx ?>" data-c="location" data-col="location" data-user-id="<?= (int)$row['id'] ?>" data-field="location"><?= e($row['location']) ?></td>
                    <?php foreach ($rangeDays as $rd):
                        $v = $row['days'][$rd['date']] ?? '';
                        $cellCls = 'xl-cell';
                        if ($rd['holiday']) $cellCls .= ' hol-cell';
                        elseif ($rd['sunday']) $cellCls .= ' sun-cell';
                        elseif ($rd['saturday']) $cellCls .= ' sat-cell';
                        $bg=''; $fg='';
                        if ($v==='P'){ $bg='#d1fae5'; $fg='#065f46'; }
                        elseif ($v==='A'){ $bg='#fee2e2'; $fg='#991b1b'; }
                        elseif ($v==='L'){ $bg='#ede9fe'; $fg='#5b21b6'; }
                        elseif ($v==='WFH'){ $bg='#e0f2fe'; $fg='#075985'; }
                        elseif ($v==='HD'){ $bg='#cffafe'; $fg='#0e7490'; }
                        elseif ($v==='HO'){ $bg='#fed7aa'; $fg='#9a3412'; }
                        elseif ($v==='WO'){ $bg='#f1f5f9'; $fg='#64748b'; }
                        $style = $bg ? "background:$bg;color:$fg;" : '';
                    ?>
                        <td class="<?= $cellCls ?>" data-r="<?= $rIdx ?>" data-c="day-<?= $rd['date'] ?>" data-col="day-<?= $rd['date'] ?>"
                            data-user-id="<?= (int)$row['id'] ?>" data-date="<?= $rd['date'] ?>" data-day="<?= $rd['d'] ?>" data-field="attendance"
                            data-dow="<?= $rd['dow'] ?>" data-weekend="<?= $rd['weekend'] ? '1' : '0' ?>"
                            data-saturday="<?= $rd['saturday'] ? '1' : '0' ?>" data-sunday="<?= $rd['sunday'] ? '1' : '0' ?>"
                            data-actual="<?= e($v) ?>" data-orig="<?= e($v) ?>" style="<?= $style ?>"
                            title="<?= e($row['name']) ?> • <?= date('d M', strtotime($rd['date'])) ?><?= $rd['holiday'] ? ' • ' . e($rd['holiday']) : '' ?>"><?= e($v) ?></td>
                    <?php endforeach; ?>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-p" style="background:#d1fae5;color:#059669;font-weight:900;"><?= $p ?: '' ?></td>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-a" style="background:#fee2e2;color:#dc2626;font-weight:900;"><?= $a ?: '' ?></td>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-l" style="background:#ede9fe;color:#7c3aed;font-weight:900;"><?= $l ?: '' ?></td>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-w" style="background:#e0f2fe;color:#0369a1;font-weight:900;"><?= $w ?: '' ?></td>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-hd" style="background:#cffafe;color:#0e7490;font-weight:900;"><?= $hd ?: '' ?></td>
                    <td class="xl-cell" data-r="<?= $rIdx ?>" data-c="sum-rate" style="background:#fef3c7;color:#d97706;font-weight:900;"><?= $rate ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- BULK ACTIONS BAR -->
    <div class="xl-bulk-bar" id="bulkBar">
        <span class="bb-count"><span id="bulkCount">0</span> selected</span>
        <button type="button" onclick="bulkMark('P')">✓ P</button>
        <button type="button" onclick="bulkMark('A')">✗ A</button>
        <button type="button" onclick="bulkMark('L')">L</button>
        <button type="button" onclick="bulkMark('WFH')">WFH</button>
        <button type="button" onclick="bulkMark('')">Clear</button>
        <button type="button" onclick="bulkClearSelection()" style="background:rgba(255,255,255,0.3);">✕</button>
    </div>

    <!-- STATUS -->
    <div class="xl-status">
        <div class="xl-status-item"><i class="bi bi-circle-fill" style="font-size:8px;color:#10b981;"></i> <span class="lbl">Ready</span></div>
        <div class="xl-status-item"><span class="lbl">Selection:</span> <span id="selInfo">—</span></div>
        <div class="xl-status-item"><span class="lbl">Count:</span> <span id="countInfo">0</span></div>
        <div class="xl-status-item"><span class="lbl">Sum:</span> <span id="sumInfo">0</span></div>
        <div class="xl-status-item"><span class="lbl">Avg:</span> <span id="avgInfo">0</span></div>
        <div class="xl-status-right">
            <div class="xl-status-item"><span class="lbl">Rows:</span> <?= count($gridData) ?></div>
            <div class="xl-status-item"><span class="lbl">Days:</span> <?= count($rangeDays) ?></div>
            <div class="xl-status-item" title="Command Palette"><i class="bi bi-command"></i> Ctrl+K</div>
        </div>
    </div>

    <!-- SHEET TABS -->
    <div class="xl-sheets">
        <button type="button" class="xl-sheet-tab active"><i class="bi bi-table"></i> Attendance</button>
        <a href="monthly_attendance_report_manage.php" class="xl-sheet-tab"><i class="bi bi-bar-chart-fill"></i> Report</a>
        <a href="pdf_report.php" class="xl-sheet-tab"><i class="bi bi-palette-fill"></i> PDF Designer</a>
        <a href="attendance_holidays.php" class="xl-sheet-tab"><i class="bi bi-calendar-event"></i> Holidays</a>
    </div>

</div>

<!-- ═══════════════════════════════════════════════
     PRINT DOCUMENT — PERFECT PDF
     ═══════════════════════════════════════════════ -->
<div class="xl-print-doc" id="printDoc">
    <!-- HEADER -->
    <div class="xp-header">
        <div class="xp-company">Digital India Corporation</div>
        <div class="xp-title"><?= e('Attendance from '.$attendancePeriodLabel) ?></div>
    </div>

    <!-- TABLE -->
    <table class="xp-table">
        <colgroup>
            <col class="xp-col-sno">
            <col class="xp-col-project">
            <col class="xp-col-name">
            <col class="xp-col-designation">
            <col class="xp-col-location">
            <?php foreach ($rangeDays as $rd): ?><col class="xp-col-day"><?php endforeach; ?>
        </colgroup>
        <thead>
            <tr class="xp-month-row">
                <th colspan="5" class="xp-employee-details">Employee Details</th>
                <?php foreach ($monthGroups as $group): ?>
                    <th colspan="<?= (int)$group['count'] ?>"><?= e($group['label']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr class="xp-date-row">
                <th class="xp-sno-col">S. No.</th>
                <th class="xp-project-col">Project Name</th>
                <th class="xp-name-col">Employee Name</th>
                <th class="xp-desig-col">Designation</th>
                <th class="xp-loc-col">DIC/Client Location</th>
                <?php foreach ($rangeDays as $rd):
                    $cls = '';
                    if ($rd['holiday_code'] === 'GH') $cls = 'xp-hol xp-gh';
                    elseif ($rd['holiday_code'] === 'RH') $cls = 'xp-hol xp-rh';
                    elseif ($rd['sunday']) $cls = 'xp-sun';
                    elseif ($rd['saturday']) $cls = 'xp-sat';
                    if ($rd['today']) $cls .= ' xp-today';
                    if ($rd['month_start']) $cls .= ' xp-month-start';
                ?>
                    <th class="xp-day-col <?= e($cls) ?>" scope="col" data-date="<?= e($rd['date']) ?>" title="<?= e(date('l, d F Y', strtotime($rd['date']))) ?><?= $rd['holiday'] ? ' — ' . e($rd['holiday']) : '' ?>">
                        <span class="xp-date-number"><?= $rd['d'] ?></span>
                        <?php if ($rd['holiday_code']): ?><span class="xp-calendar-code"><?= e($rd['holiday_code']) ?></span>
                        <?php elseif ($rd['saturday']): ?><span class="xp-calendar-code">SAT</span>
                        <?php elseif ($rd['sunday']): ?><span class="xp-calendar-code">SUN</span><?php endif; ?>
                    </th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($gridData as $idx => $row): ?>
                <tr>
                    <td class="xp-sno xp-sno-col"><?= $idx + 1 ?></td>
                    <td class="xp-project"><?= e($row['project']) ?></td>
                    <td class="xp-name"><?= e($row['name']) ?></td>
                    <td class="xp-desig"><?= e(mb_substr($row['designation'],0,32)) ?></td>
                    <td class="xp-loc"><?= e($row['location']) ?></td>
                    <?php foreach ($rangeDays as $rd): $v = $row['days'][$rd['date']] ?? ''; ?>
                        <td class="xp-day <?= e($v) ?>"><?= e($v) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>

<!-- SIDE PANEL -->
<div class="xl-side-panel" id="sidePanel">
    <div class="xl-side-head">
        <h5 class="xl-side-title" id="sidePanelTitle"><i class="bi bi-clipboard-data"></i> Summary</h5>
        <button type="button" class="xl-modal-close" onclick="closeSidePanel()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="xl-side-body" id="sidePanelBody"></div>
</div>

<!-- CONTEXT MENU -->
<div class="xl-context-menu" id="ctxMenu">
    <div class="xl-ctx-item" onclick="ctxAction('copy')"><i class="bi bi-clipboard"></i> Copy <span class="kbd">Ctrl+C</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('cut')"><i class="bi bi-scissors"></i> Cut <span class="kbd">Ctrl+X</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('paste')"><i class="bi bi-clipboard-check"></i> Paste <span class="kbd">Ctrl+V</span></div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="ctxAction('clear')"><i class="bi bi-eraser"></i> Clear <span class="kbd">Del</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('copyDown')"><i class="bi bi-arrow-down"></i> Fill Down <span class="kbd">Ctrl+D</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('fillRight')"><i class="bi bi-arrow-right"></i> Fill Right</div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="ctxAction('note')"><i class="bi bi-journal-text"></i> Add Note <span class="kbd">Ctrl+N</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('time')"><i class="bi bi-clock"></i> Time Entry <span class="kbd">Shift+Dbl</span></div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="ctxAction('find')"><i class="bi bi-search"></i> Find <span class="kbd">Ctrl+F</span></div>
    <div class="xl-ctx-item" onclick="ctxAction('goto')"><i class="bi bi-arrow-right-short"></i> Go To <span class="kbd">Ctrl+G</span></div>
</div>

<!-- COLUMN MENU -->
<div class="xl-context-menu" id="colMenu" style="min-width:220px;">
    <div class="xl-ctx-item" onclick="colAction('markAllP')"><i class="bi bi-check-circle-fill" style="color:#059669;"></i> Mark all Present</div>
    <div class="xl-ctx-item" onclick="colAction('markAllA')"><i class="bi bi-x-circle-fill" style="color:#dc2626;"></i> Mark all Absent</div>
    <div class="xl-ctx-item" onclick="colAction('markAllWO')"><i class="bi bi-dash-circle-fill" style="color:#64748b;"></i> Mark all Week Off</div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="colAction('fillEmptyP')"><i class="bi bi-magic" style="color:#7c3aed;"></i> Fill Empty → Present</div>
    <div class="xl-ctx-item" onclick="colAction('clearAll')"><i class="bi bi-eraser" style="color:#dc2626;"></i> Clear all cells</div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="colAction('selectCol')"><i class="bi bi-selection"></i> Select entire column</div>
</div>

<!-- GROUP MENU -->
<div class="xl-context-menu" id="groupMenu" style="min-width:220px;">
    <div class="xl-ctx-item" onclick="setGroupBy('none')"><i class="bi bi-x-circle"></i> No Grouping</div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="setGroupBy('project')"><i class="bi bi-briefcase"></i> Group by Project</div>
    <div class="xl-ctx-item" onclick="setGroupBy('designation')"><i class="bi bi-person-badge"></i> Group by Designation</div>
    <div class="xl-ctx-item" onclick="setGroupBy('location')"><i class="bi bi-geo-alt"></i> Group by Location</div>
    <div class="xl-ctx-item" onclick="setGroupBy('code')"><i class="bi bi-hash"></i> Group by Code</div>
    <div class="xl-ctx-sep"></div>
    <div class="xl-ctx-item" onclick="collapseAllGroups()"><i class="bi bi-arrows-collapse"></i> Collapse All</div>
    <div class="xl-ctx-item" onclick="expandAllGroups()"><i class="bi bi-arrows-expand"></i> Expand All</div>
</div>

<!-- SETTINGS MODAL -->
<div class="xl-modal-overlay" id="settingsModal">
    <div class="xl-modal" style="max-width:840px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-gear-fill"></i> Settings</h5>
            <button type="button" class="xl-modal-close" onclick="closeSettings()"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="xl-tabs">
            <button type="button" class="xl-tab active" data-tab="general" onclick="switchSettingsTab('general')"><i class="bi bi-sliders"></i> General</button>
            <button type="button" class="xl-tab" data-tab="pdf" onclick="switchSettingsTab('pdf')"><i class="bi bi-file-earmark-pdf"></i> PDF Design</button>
            <button type="button" class="xl-tab" data-tab="advanced" onclick="switchSettingsTab('advanced')"><i class="bi bi-rocket-takeoff"></i> Advanced</button>
            <button type="button" class="xl-tab" data-tab="preview" onclick="switchSettingsTab('preview')"><i class="bi bi-eye"></i> Live Preview</button>
        </div>

        <div class="xl-modal-body">
            <!-- TAB: GENERAL -->
            <div class="xl-tab-pane active" id="tab-general">
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-columns-gap"></i> Screen Column Visibility</h6>
                    <div class="xl-settings-grid">
                        <label class="xl-print-opt"><input type="checkbox" id="setShowColCode"><span>Show Code</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setShowColProject"><span>Show Project</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setShowColDesignation"><span>Show Designation</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setShowColLocation"><span>Show Location</span></label>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-calendar-week"></i> Auto SAT / SUN Labels</h6>
                    <label class="xl-print-opt" style="margin-bottom:8px;">
                        <input type="checkbox" id="setAutoSatSun">
                        <span>Show "SAT" / "SUN" on weekends (data safe ✅)</span>
                    </label>
                    <label class="xl-print-opt">
                        <input type="checkbox" id="setLockSatSun">
                        <span>Lock SAT / SUN cells (prevent editing)</span>
                    </label>
                </div>
            </div>

            <!-- TAB: PDF DESIGN -->
            <div class="xl-tab-pane" id="tab-pdf">
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-image-fill"></i> Company Logo</h6>
                    <div class="xl-logo-preview">
                        <div id="logoPreviewBox"><div class="fallback">DIC</div></div>
                        <div style="flex:1;">
                            <input type="file" id="logoFileInput" accept="image/*" style="font-size:12px;">
                            <div style="font-size:11px;color:var(--xl-muted);margin-top:6px;">PNG/JPG/SVG, max 2MB.</div>
                            <button type="button" class="xl-modal-btn ghost" style="margin-top:8px;padding:6px 12px;font-size:11.5px;" onclick="removeLogo()"><i class="bi bi-trash"></i> Remove</button>
                        </div>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-file-earmark-text"></i> Page Setup</h6>
                    <div class="xl-settings-grid cols-3">
                        <div class="xl-modal-field" style="margin:0;">
                            <label>Paper Size</label>
                            <select id="setPaperSize"><option value="A4">A4</option><option value="A3">A3</option><option value="Letter">Letter</option><option value="Legal">Legal</option></select>
                        </div>
                        <div class="xl-modal-field" style="margin:0;">
                            <label>Orientation</label>
                            <select id="setOrientation"><option value="landscape">Landscape</option><option value="portrait">Portrait</option></select>
                        </div>
                        <div class="xl-modal-field" style="margin:0;">
                            <label>Row Density</label>
                            <select id="setRowDensity"><option value="compact">Compact</option><option value="normal">Normal</option><option value="spacious">Spacious</option></select>
                        </div>
                    </div>
                    <div class="xl-modal-field" style="margin-top:14px;">
                        <label>Font Scale (<span id="fontScaleVal">100</span>%)</label>
                        <input type="range" id="setFontScale" min="60" max="150" value="100" style="padding:0;">
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-palette-fill"></i> Theme Colors</h6>
                    <div class="xl-settings-grid cols-3">
                        <div class="xl-color-row"><input type="color" id="setPrimaryColor" value="#217346"><span class="lbl">Primary</span></div>
                        <div class="xl-color-row"><input type="color" id="setHeaderColor" value="#1B365D"><span class="lbl">Header</span></div>
                        <div class="xl-color-row"><input type="color" id="setAccentColor" value="#2563eb"><span class="lbl">Accent</span></div>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-card-heading"></i> Header Text</h6>
                    <div class="xl-modal-field"><label>Company Name</label><input type="text" id="setCompanyName" maxlength="50"></div>
                    <div class="xl-settings-grid">
                        <div class="xl-modal-field"><label>Subtitle</label><input type="text" id="setSubtitle" maxlength="60"></div>
                        <div class="xl-modal-field"><label>Report Title</label><input type="text" id="setTitle" maxlength="50"></div>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-columns"></i> PDF Column Visibility</h6>
                    <div class="xl-settings-grid">
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowNames"><span>Show Employee Names</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowCode"><span>Show Code</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowProject"><span>Show Project</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowDesignation"><span>Show Designation</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowLocation"><span>Show Location</span></label>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-layout-text-window"></i> PDF Sections</h6>
                    <div class="xl-settings-grid">
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowSummary"><span>Show summary block</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowGenerated"><span>Show generated date</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowSignatures"><span>Show signatures (every page)</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowLegend"><span>Show legend</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowHeader"><span>Show header (every page)</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setPdfShowFooter"><span>Show footer</span></label>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-pencil-square"></i> Signature Names</h6>
                    <div class="xl-settings-grid cols-3">
                        <div class="xl-modal-field" style="margin:0;"><label>Prepared By</label><input type="text" id="setSigPrepared" maxlength="40"></div>
                        <div class="xl-modal-field" style="margin:0;"><label>Verified By</label><input type="text" id="setSigVerified" maxlength="40"></div>
                        <div class="xl-modal-field" style="margin:0;"><label>Approved By</label><input type="text" id="setSigApproved" maxlength="40"></div>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-droplet-half"></i> Watermark</h6>
                    <div class="xl-settings-grid">
                        <div class="xl-modal-field" style="margin:0;"><label>Watermark Text</label><input type="text" id="setWatermarkText" placeholder="e.g. CONFIDENTIAL" maxlength="30"></div>
                        <div class="xl-modal-field" style="margin:0;"><label>Opacity (<span id="wmOpacityVal">5</span>%)</label><input type="range" id="setWatermarkOpacity" min="1" max="20" value="5" style="padding:0;"></div>
                    </div>
                </div>
            </div>

            <!-- TAB: ADVANCED -->
            <div class="xl-tab-pane" id="tab-advanced">
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-clock-history"></i> Auto-Save</h6>
                    <label class="xl-print-opt" style="margin-bottom:8px;">
                        <input type="checkbox" id="setAutoSave">
                        <span>Auto-save after delay</span>
                    </label>
                    <div class="xl-modal-field" style="margin:10px 0 0;">
                        <label>Delay (<span id="autoSaveDelayVal">5</span>s)</label>
                        <input type="range" id="setAutoSaveDelay" min="2" max="30" value="5" style="padding:0;">
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-star-fill"></i> Favorites & Display</h6>
                    <div class="xl-settings-grid">
                        <label class="xl-print-opt"><input type="checkbox" id="setShowFavBtn"><span>Show favorite (★) button</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setFavoritesFirst"><span>Sort favorites on top</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setFreezeName"><span>Freeze Name column</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setShowRowCheckbox"><span>Show row checkboxes</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setSoundOn"><span>Sound feedback</span></label>
                        <label class="xl-print-opt"><input type="checkbox" id="setShowGroupStats"><span>Show group statistics</span></label>
                    </div>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-palette"></i> Custom Status Colors</h6>
                    <div class="xl-settings-grid cols-3" id="statusColorsGrid"></div>
                    <button type="button" class="xl-modal-btn ghost" style="margin-top:10px;padding:6px 14px;font-size:11.5px;" onclick="resetStatusColors()"><i class="bi bi-arrow-counterclockwise"></i> Reset Colors</button>
                </div>
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-shield-check"></i> Tools</h6>
                    <div class="xl-settings-grid">
                        <button type="button" class="xl-modal-btn ghost" onclick="openAuditLog()"><i class="bi bi-list-check"></i> View Audit Log</button>
                        <button type="button" class="xl-modal-btn ghost" onclick="clearAuditLog()"><i class="bi bi-trash"></i> Clear Audit Log</button>
                        <button type="button" class="xl-modal-btn ghost" onclick="exportAuditLog()"><i class="bi bi-download"></i> Export Audit Log</button>
                        <button type="button" class="xl-modal-btn ghost" onclick="openAdvancedFilter()"><i class="bi bi-funnel"></i> Advanced Filter</button>
                    </div>
                </div>
            </div>

            <!-- TAB: PREVIEW -->
            <div class="xl-tab-pane" id="tab-preview">
                <div class="xl-settings-section">
                    <h6 class="xl-settings-section-title"><i class="bi bi-eye"></i> Live PDF Preview</h6>
                    <div style="padding:16px;background:#e5e7eb;border-radius:10px;text-align:center;">
                        <div id="previewFrame" style="display:inline-block;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,0.15);border-radius:6px;overflow:hidden;">
                            <div style="padding:10px;min-width:340px;min-height:200px;font-family:Arial,sans-serif;text-align:left;">
                                <div style="display:flex;align-items:center;gap:8px;border-bottom:2px solid var(--pdf-header);padding-bottom:6px;margin-bottom:8px;">
                                    <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--pdf-header),var(--pdf-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;overflow:hidden;">
                                        <img id="pvLogoImg" style="width:100%;height:100%;object-fit:cover;display:none;">
                                        <span id="pvLogoFallback">DIC</span>
                                    </div>
                                    <div style="flex:1;">
                                        <div id="pvCompany" style="font-size:11px;font-weight:900;color:var(--pdf-header);">DIC OFFICE</div>
                                        <div id="pvSubtitle" style="font-size:8px;color:#64748b;">Monthly Attendance Register</div>
                                    </div>
                                    <div style="text-align:right;">
                                        <div id="pvTitle" style="font-size:10px;font-weight:900;color:var(--pdf-header);">ATTENDANCE SHEET</div>
                                        <div style="font-size:7px;color:#333;">01 Nov 2025 — 30 Nov 2025</div>
                                    </div>
                                </div>
                                <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:4px 6px;border-radius:3px;font-size:7.5px;margin-bottom:6px;display:flex;gap:10px;">
                                    <span><b>Employees:</b> <?= count($gridData) ?></span>
                                    <span style="color:#059669;"><b>P:</b> <?= $totalStats['P'] ?></span>
                                    <span style="color:#dc2626;"><b>A:</b> <?= $totalStats['A'] ?></span>
                                    <span style="color:#7c3aed;"><b>L:</b> <?= $totalStats['L'] ?></span>
                                </div>
                                <div style="border:1px solid #999;font-size:7px;">
                                    <div style="background:#e8ecf1;padding:3px;font-weight:800;border-bottom:1px solid #999;display:flex;">
                                        <div style="flex:2;border-right:1px solid #999;padding:0 3px;">Name</div>
                                        <div style="flex:0.7;border-right:1px solid #999;padding:0 3px;text-align:center;">Code</div>
                                        <div style="flex:0.5;padding:0 3px;text-align:center;">P</div>
                                    </div>
                                    <div style="padding:3px;display:flex;border-bottom:1px solid #eee;">
                                        <div style="flex:2;padding:0 3px;">Sample Employee</div>
                                        <div style="flex:0.7;padding:0 3px;text-align:center;font-family:monospace;">DIC-320</div>
                                        <div style="flex:0.5;padding:0 3px;text-align:center;color:#059669;font-weight:700;">22</div>
                                    </div>
                                </div>
                                <div style="margin-top:8px;display:flex;justify-content:space-between;font-size:7px;">
                                    <div style="border-top:1px solid #000;padding-top:4px;width:70px;text-align:center;" id="pvSig1">Prepared By</div>
                                    <div style="border-top:1px solid #000;padding-top:4px;width:70px;text-align:center;" id="pvSig2">Verified By</div>
                                    <div style="border-top:1px solid #000;padding-top:4px;width:70px;text-align:center;" id="pvSig3">Approved By</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="resetSettings()"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
            <button type="button" class="xl-modal-btn ghost" onclick="previewPDF()"><i class="bi bi-eye"></i> Preview PDF</button>
            <button type="button" class="xl-modal-btn primary" onclick="saveSettings()"><i class="bi bi-check-lg"></i> Save Settings</button>
        </div>
    </div>
</div>

<!-- ANALYTICS MODAL -->
<div class="xl-modal-overlay" id="analyticsModal">
    <div class="xl-modal" style="max-width:960px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-graph-up-arrow"></i> Analytics Dashboard</h5>
            <button type="button" class="xl-modal-close" onclick="closeAnalytics()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-analytics-grid">
                <div class="xl-analytics-card green"><div class="ac-lbl">Total Present</div><div class="ac-val" id="anTotalP">0</div><div class="ac-sub" id="anPctP">0%</div></div>
                <div class="xl-analytics-card red"><div class="ac-lbl">Total Absent</div><div class="ac-val" id="anTotalA">0</div><div class="ac-sub" id="anPctA">0%</div></div>
                <div class="xl-analytics-card purple"><div class="ac-lbl">Total Leave</div><div class="ac-val" id="anTotalL">0</div><div class="ac-sub" id="anPctL">0%</div></div>
                <div class="xl-analytics-card blue"><div class="ac-lbl">Total WFH</div><div class="ac-val" id="anTotalW">0</div><div class="ac-sub">Work From Home</div></div>
                <div class="xl-analytics-card orange"><div class="ac-lbl">Employees</div><div class="ac-val" id="anEmps">0</div><div class="ac-sub">Active</div></div>
                <div class="xl-analytics-card"><div class="ac-lbl">Overall Rate</div><div class="ac-val" id="anRate">0%</div><div class="ac-sub">Attendance %</div></div>
            </div>
            <div style="margin-top:16px;">
                <h6 style="font-size:12.5px;font-weight:800;color:var(--xl-primary);text-transform:uppercase;letter-spacing:0.6px;margin-bottom:10px;"><i class="bi bi-bar-chart-line-fill"></i> Day-wise Trend</h6>
                <div class="xl-chart" id="anChart" style="display:flex;align-items:flex-end;gap:2px;height:120px;padding:8px 4px;background:var(--xl-header);border-radius:10px;overflow-x:auto;border:1px solid var(--xl-border);"></div>
                <div class="xl-chart-labels" id="anChartLabels" style="display:flex;gap:2px;margin-top:4px;padding:0 4px;"></div>
            </div>
            <div style="margin-top:16px;display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div><h6 style="font-size:12.5px;font-weight:800;color:#dc2626;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:10px;"><i class="bi bi-exclamation-triangle-fill"></i> Top Absentees</h6><div id="anTopAbsent" style="background:var(--xl-header);border-radius:10px;padding:10px;"></div></div>
                <div><h6 style="font-size:12.5px;font-weight:800;color:#059669;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:10px;"><i class="bi bi-trophy-fill"></i> Top Performers</h6><div id="anTopPresent" style="background:var(--xl-header);border-radius:10px;padding:10px;"></div></div>
            </div>
        </div>
    </div>
</div>

<!-- EMPLOYEE DETAIL MODAL -->
<div class="xl-modal-overlay" id="empDetailModal">
    <div class="xl-modal" style="max-width:620px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-person-badge-fill"></i> Employee Detail</h5>
            <button type="button" class="xl-modal-close" onclick="closeEmployeeDetail()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body" id="empDetailBody"></div>
    </div>
</div>

<!-- COMMAND PALETTE -->
<div class="xl-modal-overlay" id="cmdkOverlay" style="align-items:flex-start;padding-top:12vh;">
    <div class="xl-modal" style="max-width:560px;">
        <input type="text" id="cmdkInput" placeholder="Type a command... (Esc to close)" style="width:100%;padding:16px 20px;border:none;outline:none;font-size:15px;font-weight:600;background:transparent;color:var(--xl-text);font-family:inherit;border-bottom:1px solid var(--xl-border);" oninput="filterCmdk()">
        <div id="cmdkList" style="max-height:360px;overflow-y:auto;padding:6px;"></div>
    </div>
</div>

<!-- COMPARE MODAL -->
<div class="xl-modal-overlay" id="compareModal">
    <div class="xl-modal" style="max-width:780px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-columns-gap"></i> Compare Two Periods</h5>
            <button type="button" class="xl-modal-close" onclick="closeCompareModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <div class="xl-modal-field" style="margin:0;"><label>Period A — From</label><input type="date" id="cmpAFrom"></div>
                <div class="xl-modal-field" style="margin:0;"><label>Period A — To</label><input type="date" id="cmpATo"></div>
                <div class="xl-modal-field" style="margin:0;"><label>Period B — From</label><input type="date" id="cmpBFrom"></div>
                <div class="xl-modal-field" style="margin:0;"><label>Period B — To</label><input type="date" id="cmpBTo"></div>
            </div>
            <button type="button" class="xl-modal-btn primary" onclick="runCompare()" style="width:100%;justify-content:center;"><i class="bi bi-play-fill"></i> Compare</button>
            <div id="compareResult" style="margin-top:20px;display:none;"></div>
        </div>
    </div>
</div>

<!-- ADVANCED FILTER MODAL -->
<div class="xl-modal-overlay" id="advFilterModal">
    <div class="xl-modal" style="max-width:700px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-funnel-fill"></i> Advanced Filter Builder</h5>
            <button type="button" class="xl-modal-close" onclick="closeAdvancedFilter()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-modal-field" style="margin-bottom:14px;">
                <label>Match</label>
                <select id="advFilterLogic" style="width:100%;"><option value="AND">All conditions (AND)</option><option value="OR">Any condition (OR)</option></select>
            </div>
            <div id="advFilterRows"></div>
            <button type="button" class="xl-modal-btn ghost" onclick="addFilterRow()" style="margin-top:8px;"><i class="bi bi-plus-lg"></i> Add Condition</button>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="clearAdvancedFilter()">Clear All</button>
            <button type="button" class="xl-modal-btn ghost" onclick="closeAdvancedFilter()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="applyAdvancedFilter()"><i class="bi bi-check-lg"></i> Apply</button>
        </div>
    </div>
</div>

<!-- AUDIT LOG MODAL -->
<div class="xl-modal-overlay" id="auditModal">
    <div class="xl-modal" style="max-width:720px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-list-check"></i> Audit Log</h5>
            <button type="button" class="xl-modal-close" onclick="closeAuditLog()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body" id="auditBody"></div>
    </div>
</div>

<!-- FIND / REPLACE -->
<div class="xl-modal-overlay" id="findModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-search"></i> Find & Replace</h5>
            <button type="button" class="xl-modal-close" onclick="closeFindReplace()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-modal-field"><label>Find</label><input type="text" id="findInput" placeholder="P, A, L, WFH..." onkeydown="if(event.key==='Enter')findNext()"></div>
            <div class="xl-modal-field"><label>Replace with</label><input type="text" id="replaceInput" placeholder="New value..."></div>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="findNext()">Find Next</button>
            <button type="button" class="xl-modal-btn ghost" onclick="replaceOne()">Replace</button>
            <button type="button" class="xl-modal-btn primary" onclick="replaceAll()">Replace All</button>
        </div>
    </div>
</div>

<!-- AUTO-FILL -->
<div class="xl-modal-overlay" id="autoFillModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-magic"></i> Auto-Fill Pattern</h5>
            <button type="button" class="xl-modal-close" onclick="closeAutoFill()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-modal-field">
                <label>Pattern</label>
                <select id="afPattern">
                    <option value="weekdays">Weekdays → Present (Weekends → Week Off)</option>
                    <option value="present">All days → Present</option>
                    <option value="fill_empty">Only Empty Cells → Present</option>
                </select>
            </div>
            <div class="xl-modal-field">
                <label>Apply to</label>
                <select id="afScope"><option value="all">All Employees</option><option value="selected">Selected Rows Only</option></select>
            </div>
            <label class="xl-print-opt">
                <input type="checkbox" id="afOverwrite">
                <span>Overwrite existing attendance marks</span>
            </label>
            <p class="xl-autofill-note">Existing attendance is preserved unless you explicitly enable overwrite.</p>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="closeAutoFill()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="applyAutoFill()"><i class="bi bi-magic"></i> Apply</button>
        </div>
    </div>
</div>

<!-- GO TO -->
<div class="xl-modal-overlay" id="gotoModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-arrow-right-short"></i> Go To Cell</h5>
            <button type="button" class="xl-modal-close" onclick="closeGoto()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-modal-field"><label>Cell Reference (e.g. D5)</label><input type="text" id="gotoInput" placeholder="A1" onkeydown="if(event.key==='Enter')doGoto()"></div>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="closeGoto()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="doGoto()">Go</button>
        </div>
    </div>
</div>

<!-- HIDE -->
<div class="xl-modal-overlay" id="hideModal">
    <form class="xl-modal" method="POST">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="hide_emp">
        <input type="hidden" name="user_id" id="hideUserId">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title" style="color:#dc2626;"><i class="bi bi-eye-slash-fill"></i> Hide Employee</h5>
            <button type="button" class="xl-modal-close" onclick="closeHideModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <p style="margin:0 0 12px;font-size:13px;color:var(--xl-muted);">Hiding <strong id="hideEmpName">employee</strong> from sheet.</p>
            <div class="xl-modal-field"><label>Reason (optional)</label><input type="text" name="reason" id="hideReason"></div>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="closeHideModal()">Cancel</button>
            <button type="submit" class="xl-modal-btn danger"><i class="bi bi-eye-slash-fill"></i> Hide</button>
        </div>
    </form>
</div>

<!-- NOTE MODAL -->
<div class="xl-modal-overlay" id="noteModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-journal-text"></i> Cell Note</h5>
            <button type="button" class="xl-modal-close" onclick="closeNoteModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <p style="font-size:12.5px;color:var(--xl-muted);margin:0 0 10px;"><strong id="noteEmpName">Employee</strong> • <span id="noteDate"></span></p>
            <div class="xl-modal-field"><label>Note</label><textarea id="noteText" rows="4"></textarea></div>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="deleteNote()">Delete</button>
            <button type="button" class="xl-modal-btn ghost" onclick="closeNoteModal()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="saveNote()"><i class="bi bi-check-lg"></i> Save</button>
        </div>
    </div>
</div>

<!-- TIME MODAL -->
<div class="xl-modal-overlay" id="timeModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-clock"></i> Check-in / Check-out</h5>
            <button type="button" class="xl-modal-close" onclick="closeTimeModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <p style="font-size:12.5px;color:var(--xl-muted);margin:0 0 12px;"><strong id="timeEmpName"></strong> • <span id="timeDate"></span></p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="xl-modal-field"><label>Check-in</label><input type="time" id="timeCheckIn" value="09:30"></div>
                <div class="xl-modal-field"><label>Check-out</label><input type="time" id="timeCheckOut" value="18:00"></div>
            </div>
            <p style="font-size:11.5px;color:var(--xl-muted);margin:0;">Total: <strong id="timeTotalHours">8.5</strong>h</p>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="closeTimeModal()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="saveTime()"><i class="bi bi-check-lg"></i> Save</button>
        </div>
    </div>
</div>

<!-- EMAIL -->
<div class="xl-modal-overlay" id="emailModal">
    <div class="xl-modal">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title" style="color:#dc2626;"><i class="bi bi-envelope-exclamation"></i> Email Absentees</h5>
            <button type="button" class="xl-modal-close" onclick="closeEmailModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-modal-field"><label>Date</label><input type="date" id="emailDate" value="<?= date('Y-m-d') ?>"></div>
            <div class="xl-modal-field"><label>Message</label><textarea id="emailMessage" rows="4">Dear Team Member, Kindly provide the reason for your absence. Regards, HR</textarea></div>
            <div id="emailPreview" style="margin-top:12px;padding:10px;background:var(--xl-header);border-radius:8px;font-size:12.5px;display:none;"></div>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="previewEmailAbsentees()">Preview</button>
            <button type="button" class="xl-modal-btn ghost" onclick="closeEmailModal()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="sendEmailToAbsentees()"><i class="bi bi-send"></i> Queue</button>
        </div>
    </div>
</div>

<!-- SHORTCUTS -->
<div class="xl-modal-overlay" id="shortcutsModal">
    <div class="xl-modal" style="max-width:680px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-keyboard"></i> Keyboard Shortcuts</h5>
            <button type="button" class="xl-modal-close" onclick="closeShortcuts()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div class="xl-shortcuts-grid">
                <div class="xl-shortcut"><span>Command Palette</span><div class="keys"><span class="key">Ctrl</span><span class="key">K</span></div></div>
                <div class="xl-shortcut"><span>Analytics</span><div class="keys"><span class="key">Ctrl</span><span class="key">Shift</span><span class="key">A</span></div></div>
                <div class="xl-shortcut"><span>Print Preview</span><div class="keys"><span class="key">Ctrl</span><span class="key">P</span></div></div>
                <div class="xl-shortcut"><span>Save</span><div class="keys"><span class="key">Ctrl</span><span class="key">S</span></div></div>
                <div class="xl-shortcut"><span>Undo / Redo</span><div class="keys"><span class="key">Ctrl</span><span class="key">Z / Y</span></div></div>
                <div class="xl-shortcut"><span>Copy / Paste</span><div class="keys"><span class="key">Ctrl</span><span class="key">C / V</span></div></div>
                <div class="xl-shortcut"><span>Find</span><div class="keys"><span class="key">Ctrl</span><span class="key">F</span></div></div>
                <div class="xl-shortcut"><span>Fill Down</span><div class="keys"><span class="key">Ctrl</span><span class="key">D</span></div></div>
                <div class="xl-shortcut"><span>Go To Cell</span><div class="keys"><span class="key">Ctrl</span><span class="key">G</span></div></div>
                <div class="xl-shortcut"><span>Settings</span><div class="keys"><span class="key">Ctrl</span><span class="key">,</span></div></div>
                <div class="xl-shortcut"><span>Emp Detail</span><div class="keys"><span class="key">Dbl-click</span></div></div>
                <div class="xl-shortcut"><span>Clear Cell</span><div class="keys"><span class="key">Delete</span></div></div>
                <div class="xl-shortcut"><span>Help</span><div class="keys"><span class="key">?</span></div></div>
            </div>
        </div>
    </div>
</div>

<!-- CUSTOM RANGE -->
<div class="xl-modal-overlay" id="customRangeModal">
    <div class="xl-modal" style="max-width:420px;">
        <div class="xl-modal-head">
            <h5 class="xl-modal-title"><i class="bi bi-calendar-range"></i> Custom Date Range</h5>
            <button type="button" class="xl-modal-close" onclick="closeCustomRange()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="xl-modal-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="xl-modal-field"><label>From</label><input type="date" id="crFrom" value="<?= e($dateFrom) ?>"></div>
                <div class="xl-modal-field"><label>To</label><input type="date" id="crTo" value="<?= e($dateTo) ?>"></div>
            </div>
            <p style="font-size:11.5px;color:var(--xl-muted);margin:0;"><i class="bi bi-info-circle"></i> Max 90 days.</p>
        </div>
        <div class="xl-modal-actions">
            <button type="button" class="xl-modal-btn ghost" onclick="closeCustomRange()">Cancel</button>
            <button type="button" class="xl-modal-btn primary" onclick="applyCustomRange()">Apply</button>
        </div>
    </div>
</div>

<div class="xl-toast" id="xlToast"></div>

<script src="/work-portal/assets/js/admin-pages/Excel_monthly_attendance.js?v=3" defer></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
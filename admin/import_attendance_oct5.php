<?php
/**
 * One-time Import Script (FIXED for role_id FK)
 * Imports employees from "DIC OFFICE Attendance 5 Oct 2026" sheet
 * AND marks attendance for 2026-10-05
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

$ATTENDANCE_DATE = '2026-10-05';

// ============================================================
// MASTER DATA FROM SHEET
// ============================================================
$SHEET_DATA = [
    [1,  'Kisan Sarathi 2.0', 'Neha Upadhyay',                'Assistant Manager (Programe Execution)',          'Present', ''],
    [2,  'E-Saras',           'Vikas Singh',                  'Manager (Data Analyst)',                          'Leave',   ''],
    [3,  'E-Saras',           'Ankit Goel',                   'Deputy Manager (UI/UX Designer)',                 'Present', 'WFH'],
    [4,  'E-Saras',           'SATYA PRAKASH SINGH',          'Deputy Manager (Magento Development)',            'Present', 'WFH'],
    [5,  'E-Saras',           'KUMARI ANURADHA VATSA',        'Deputy Manager (Software/Magento Dev.)',          'Present', ''],
    [6,  'Kisan Sarathi 2.0', 'Tapeesh Sharma',              'Manager (Business Analytics)',                    'Present', ''],
    [7,  'Kisan Sarathi 2.0', 'Sailu Pandula',               'Manager (Project Management)',                    'Present', ''],
    [8,  'Kisan Sarathi 2.0', 'KM SAKSHI SINGH',             'Support System Executive',                        'Present', ''],
    [9,  'Kisan Sarathi 2.0', 'Ramyash Rajbhar',             'Sr. Manager (Software Tester)',                   'Present', ''],
    [10, 'Kisan Sarathi 2.0', 'DHEERAJ KUMAR SINGH',         'Fullstack Developer',                             'Present', ''],
    [11, 'Kisan Sarathi 2.0', 'Harish Kumar',                'Manager (PHP Developer)',                         'Present', ''],
    [12, 'Kisan Sarathi 2.0', 'Ritu Pandey',                 'Graphic Designer',                                'Leave',   ''],
    [13, 'Kisan Sarathi 2.0', 'Prerna Tawar',                'Executive (Tech. Support)',                       'Present', ''],
    [14, 'Kisan Sarathi 2.0', 'Prerna Jakhar',               'Tech Support Executive',                          'Present', ''],
    [15, 'MOT',               'Sangeeta',                    'Executive (Accounts & Finance)',                  'Present', 'MeitY'],
    [16, 'MOT',               'Ajay Mittal',                 'Senior Executive (GST/Taxation)',                 'Present', 'MeitY'],
    [17, 'MOT',               'Sunita Devi',                 'Assistant Manager',                               'Present', ''],
    [18, 'MOT',               'Priti Sharma',                'Sr. Research Scientist',                          'Present', ''],
    [19, 'MOT',               'Sunaina Singh',               'Content Manager/Writer',                          'Present', ''],
    [20, 'MOT',               'Ankita Kaushik',              'Content Manager',                                 'Present', ''],
    [21, 'MOT',               'Manish Singh',                'Senior Executive (Onboarding & Seller Support)', 'Present', ''],
    [22, 'MOT',               'Gaurav Kumar',                'Assistant Manager (Onboarding & Seller Support)','Present', ''],
    [23, 'MOT',               'Swamini Sanjay Binsale',      'Assistant Manager (Onboarding & Seller Support)','Present', 'Mumbai'],
    [24, 'MOT',               'Kishor Bhikanrao Karlekar',   'Deputy Manager (Graphic Designing)',              'Present', 'Mumbai'],
    [25, 'MOT',               'Ram Chandra Chaurasia',       'Deputy Manager (Frontend Developer)',             'Present', ''],
    [26, 'MOT',               'Jayshreyesh Kaushik',         'Content Manager',                                 'Present', ''],
    [27, 'MOT',               'Himanshu Gupta',              'Deputy Manager (Mobile App. Developer)',          'Present', ''],
    [28, 'MOT',               'Shefali Girotra',             'Content Manager',                                 'Present', ''],
    [29, 'MOT',               'Sahil Kumar',                 'Executive',                                       'Present', ''],
    [30, 'MOT',               'Anish Singh',                 'Assistant Manager (SEO)',                         'Present', 'WFH'],
    [31, 'MOT',               'Anish Kumar',                 'Designer (Web/UI)',                               'Present', ''],
    [32, 'MOT',               'Lakshmi Narayanan S',         'Software Tester',                                 'Present', 'WFH'],
    [33, 'MOT',               'Karan Singh Bisht',           'Assistant Manager (PHP Developer)',               'Present', ''],
    [34, 'MOT',               'Manoj Kumar',                 'Assistant Manager (Customer Support)',            'Present', ''],
    [35, 'Kisan Sarathi 2.0', 'Nitish Kumar Ojha',           'Manager, Backend Developer',                      'Present', ''],
    [36, 'NCB Manas',         'Rohit Sindhu',                'Assistant Manager (Content Management)',          'Present', 'NCB'],
    [37, 'NCB Manas',         'Jitender Chauhan',            'Assistant Manager (System Administration)',       'Present', 'NCB'],
    [38, 'NCB Manas',         'ADITYA RAJ SINGH',            'Assistant Manager (Maintenance & Tech Dev.)',     'Present', ''],
    [39, 'NCW',               'Govind Sharma',               'Assistant Manager (Developer)',                   'Present', ''],
    [40, 'NCW',               'Shilpi Kumari',               'Deputy Manager (T)',                              'Present', ''],
    [41, 'NCW',               'Vikas Tomar',                 'Deputy Manager (Web Developer)',                  'Present', ''],
    [42, 'NCW',               'Preeti Thakur',               'Deputy Manager (UI/UX Designer)',                 'Present', ''],
    [43, 'NCW',               'Dipankar Sarkar',             'Manager (PHP Web Developer)',                     'Present', 'WFH'],
    [44, 'NCW',               'Bindu K S',                   'Sr. Manager (PHP Development)',                   'Present', 'WFH'],
    [45, 'MOT',               'Govind Ramchandra Bhelonde',  'Deputy Manager (Software Tester)',                'Present', ''],
    [46, 'MOT',               'Jaya Hari Singh',             'Mobile App. Developer',                           'Present', 'WFH'],
    [47, 'NCW',               'Gaurav Raval',                'Manager (Web Developer)',                         'Present', 'WFH'],
    [48, 'NCW',               'Rahul Gupta (Trigyn)',        'Sr. Technical Analyst/Developer',                 'Leave',   ''],
    [49, 'NCW/Manas/MOT',     'Anamika Karki',               'Assistant Manager (Project Coordination)',        'Present', ''],
    [50, 'MOT',               'Aditya Joshi',                'Dy. Manager (Web)',                               'Present', ''],
    [51, 'MOT',               'Abhinav Srivastava',          'Marketing And Operation Manager',                 'Present', ''],
    [52, 'MOT',               'RAHUL PATTANASHETTI',         'Assistant Manager (Cloud Administration)',        'Present', ''],
    [53, 'MOT',               'Prashant Kumar',              '',                                                'Present', ''],
    [54, 'E-Saras',           'Swapnil vyas',                'Marketing Executive',                             'Present', ''],
    [55, 'NCW',               'Varalika',                    'Deputy Manager - Technical Support',              'Present', ''],
    [56, 'Kisan Sarathi 2.0', 'Vaishali',                    'Deputy Manager – Program Execution',              'Present', ''],
    [57, 'Manas',             'SAURABH KATYAL',              'General Manager - Product Cum Project',           'Present', 'NCB'],
    [58, 'Kisan Sarathi 2.0', 'Medoju Shiva Teja',           'Junior Developer',                                'Present', ''],
];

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
$uCols = getTableColumns($pdo, 'users');
$aCols = getTableColumns($pdo, 'attendance');
function hc($cols, $n) { return isset($cols[$n]); }

$hasEmpCode   = hc($uCols, 'employee_code');
$hasDesig     = hc($uCols, 'designation');
$hasEmail     = hc($uCols, 'email');
$hasPassword  = hc($uCols, 'password');
$hasIsActive  = hc($uCols, 'is_active');
$hasDeptId    = hc($uCols, 'department_id');
$hasRoleId    = hc($uCols, 'role_id');
$hasDeletedAt = hc($uCols, 'deleted_at');

$hasWorkingHours = hc($aCols, 'working_hours');
$hasNotes        = hc($aCols, 'notes');
$hasLateMinutes  = hc($aCols, 'late_minutes');

// ============================================================
// FIND DEFAULT ROLE (fix for FK error)
// ============================================================
$defaultRoleId = 0;
if ($hasRoleId) {
    try {
        // Try common role names in priority order
        $roleNames = ['employee', 'Employee', 'user', 'User', 'staff', 'Staff'];
        foreach ($roleNames as $rn) {
            $r = $pdo->prepare("SELECT id FROM roles WHERE LOWER(name) = LOWER(?) LIMIT 1");
            $r->execute([$rn]);
            $rid = (int)$r->fetchColumn();
            if ($rid) { $defaultRoleId = $rid; break; }
        }
        // Fallback: any role with lowest id
        if (!$defaultRoleId) {
            $defaultRoleId = (int)$pdo->query("SELECT MIN(id) FROM roles")->fetchColumn();
        }
    } catch (Exception $e) {}
}

if ($hasRoleId && !$defaultRoleId) {
    die('❌ No roles found in `roles` table. Please create at least one role first (e.g. "employee").');
}

// ============================================================
// DEFAULT DEPARTMENT
// ============================================================
$deptId = 0;
if ($hasDeptId) {
    try {
        $d = $pdo->query("SELECT id FROM departments WHERE name = 'DIC' LIMIT 1")->fetchColumn();
        if ($d) $deptId = (int)$d;
        else {
            $pdo->exec("INSERT INTO departments (name, is_active, created_at) VALUES ('DIC', 1, NOW())");
            $deptId = (int)$pdo->lastInsertId();
        }
    } catch (Exception $e) {}
}

// ============================================================
// STATUS MAPPER
// ============================================================
function mapStatus($status, $remarks) {
    $s = strtolower(trim($status));
    $r = strtoupper(trim($remarks));
    if (strpos($r, 'WFH') !== false) return 'wfh';
    if ($s === 'present' || $s === 'p') return 'present';
    if ($s === 'leave' || $s === 'l' || strpos($s, 'leave') !== false) return 'leave';
    if ($s === 'absent' || $s === 'aa') return 'absent';
    if ($s === 'half day' || $s === 'hd') return 'half_day';
    if ($s === 'holiday' || $s === 'ho') return 'holiday';
    return 'present';
}

// ============================================================
// RUN IMPORT
// ============================================================
$insertedUsers = 0;
$updatedUsers  = 0;
$insertedAtt   = 0;
$updatedAtt    = 0;
$errors        = [];
$log = [];

$pdo->beginTransaction();

try {
    foreach ($SHEET_DATA as $row) {
        [$sno, $project, $name, $designation, $status, $remarks] = $row;
        $name = trim($name);
        if ($name === '') continue;

        // Find user by case-insensitive name
        $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(TRIM(full_name)) = LOWER(?) " . ($hasDeletedAt ? "AND deleted_at IS NULL" : "") . " LIMIT 1");
        $stmt->execute([$name]);
        $userId = (int)$stmt->fetchColumn();

        if ($userId) {
            // Update designation if provided
            if ($hasDesig && $designation !== '') {
                $pdo->prepare("UPDATE users SET designation = ? WHERE id = ?")
                    ->execute([$designation, $userId]);
            }
            $updatedUsers++;
            $log[] = "UPD: $name (#$userId)";
        } else {
            // Insert new user
            $fields = ['full_name'];
            $vals   = [$name];
            $ph     = ['?'];

            // ⚠️ IMPORTANT: Set role_id FIRST (FK constraint)
            if ($hasRoleId && $defaultRoleId) {
                $fields[] = 'role_id'; $vals[] = $defaultRoleId; $ph[] = '?';
            }
            if ($hasEmpCode) {
                $code = 'DIC-AUTO-' . str_pad($sno, 3, '0', STR_PAD_LEFT);
                // Ensure uniqueness
                $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE employee_code = ?");
                $chk->execute([$code]);
                if ((int)$chk->fetchColumn() > 0) {
                    $code .= '-' . time();
                }
                $fields[] = 'employee_code'; $vals[] = $code; $ph[] = '?';
            }
            if ($hasDesig && $designation !== '') {
                $fields[] = 'designation'; $vals[] = $designation; $ph[] = '?';
            }
            if ($hasIsActive) {
                $fields[] = 'is_active'; $vals[] = 1; $ph[] = '?';
            }
            if ($hasDeptId && $deptId) {
                $fields[] = 'department_id'; $vals[] = $deptId; $ph[] = '?';
            }
            if ($hasEmail) {
                $email = strtolower(preg_replace('/[^a-z0-9]/i', '.', $name)) . '.' . $sno . '@dic.local';
                $fields[] = 'email'; $vals[] = $email; $ph[] = '?';
            }
            if ($hasPassword) {
                $fields[] = 'password'; $vals[] = password_hash('Welcome@2026', PASSWORD_DEFAULT); $ph[] = '?';
            }
            if (hc($uCols, 'created_at')) {
                $fields[] = 'created_at'; $vals[] = date('Y-m-d H:i:s'); $ph[] = '?';
            }

            $sql = "INSERT INTO users (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")";
            $pdo->prepare($sql)->execute($vals);
            $userId = (int)$pdo->lastInsertId();
            $insertedUsers++;
            $log[] = "INS: $name (#$userId) role=$defaultRoleId";
        }

        // ============================================================
        // MARK ATTENDANCE
        // ============================================================
        $attStatus = mapStatus($status, $remarks);

        $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
        $chk->execute([$userId, $ATTENDANCE_DATE]);
        $attId = $chk->fetchColumn();

        $checkIn = null; $checkOut = null; $hours = 0;
        if ($attStatus === 'present' || $attStatus === 'wfh') {
            $checkIn = '09:30:00'; $checkOut = '18:00:00'; $hours = 8.5;
        } elseif ($attStatus === 'half_day') {
            $checkIn = '09:30:00'; $checkOut = '13:30:00'; $hours = 4;
        }

        $noteText = 'Imported from sheet';
        if ($remarks) $noteText .= ' | ' . $remarks;
        if ($project) $noteText .= ' | Project: ' . $project;

        if ($attId) {
            $updates = ['status = ?'];
            $params = [$attStatus];
            if ($hasWorkingHours) { $updates[] = 'working_hours = ?'; $params[] = $hours; }
            if ($hasNotes)        { $updates[] = 'notes = ?';         $params[] = $noteText; }
            if ($checkIn)         { $updates[] = 'check_in = ?';      $params[] = $checkIn; }
            if ($checkOut)        { $updates[] = 'check_out = ?';     $params[] = $checkOut; }
            $params[] = $attId;
            $pdo->prepare("UPDATE attendance SET " . implode(', ', $updates) . " WHERE id = ?")->execute($params);
            $updatedAtt++;
        } else {
            $fields = ['user_id', 'attendance_date', 'status'];
            $vals   = [$userId, $ATTENDANCE_DATE, $attStatus];
            $ph     = ['?', '?', '?'];

            if ($hasWorkingHours) { $fields[] = 'working_hours'; $vals[] = $hours; $ph[] = '?'; }
            if ($hasNotes)        { $fields[] = 'notes';         $vals[] = $noteText; $ph[] = '?'; }
            if ($checkIn)         { $fields[] = 'check_in';      $vals[] = $checkIn; $ph[] = '?'; }
            if ($checkOut)        { $fields[] = 'check_out';     $vals[] = $checkOut; $ph[] = '?'; }
            if ($hasLateMinutes)  { $fields[] = 'late_minutes';  $vals[] = 0; $ph[] = '?'; }
            if (hc($aCols, 'created_at')) {
                $fields[] = 'created_at'; $vals[] = date('Y-m-d H:i:s'); $ph[] = '?';
            }

            $sql = "INSERT INTO attendance (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")";
            $pdo->prepare($sql)->execute($vals);
            $insertedAtt++;
        }
    }

    $pdo->commit();

    if (function_exists('log_audit')) {
        log_audit('import_attendance', 'attendance', null, null, null, null,
            "Oct 5, 2026 sheet import — Users: +$insertedUsers / ~$updatedUsers, Attendance: +$insertedAtt / ~$updatedAtt");
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $errors[] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Import Result — Oct 5, 2026</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/import_attendance_oct5.css">
</head>
<body>

<div class="imp-card">
    <div class="imp-head">
        <h1>🎉 Import Complete</h1>
        <p>DIC Office Attendance — 5 October 2026</p>
    </div>
    <div class="imp-body">

        <?php foreach ($errors as $err): ?>
            <div class="imp-error">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($err) ?>
            </div>
        <?php endforeach; ?>

        <?php if (empty($errors)): ?>
            <div class="imp-stat" style="--c:#2563EB;--bg:#eff6ff;">
                <div class="imp-stat-icon"><i class="bi bi-person-plus-fill"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $insertedUsers ?></div>
                    <div class="imp-stat-lbl">New Employees Inserted</div>
                </div>
            </div>
            <div class="imp-stat" style="--c:#8b5cf6;--bg:#ede9fe;">
                <div class="imp-stat-icon"><i class="bi bi-person-check-fill"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $updatedUsers ?></div>
                    <div class="imp-stat-lbl">Existing Employees Updated</div>
                </div>
            </div>
            <div class="imp-stat" style="--c:#10b981;--bg:#d1fae5;">
                <div class="imp-stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $insertedAtt ?></div>
                    <div class="imp-stat-lbl">New Attendance Records</div>
                </div>
            </div>
            <div class="imp-stat" style="--c:#f59e0b;--bg:#fef3c7;">
                <div class="imp-stat-icon"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $updatedAtt ?></div>
                    <div class="imp-stat-lbl">Attendance Updated</div>
                </div>
            </div>
            <div class="imp-stat" style="--c:#14b8a6;--bg:#ccfbf1;">
                <div class="imp-stat-icon"><i class="bi bi-calendar-event"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $ATTENDANCE_DATE ?></div>
                    <div class="imp-stat-lbl">Attendance Date Marked</div>
                </div>
            </div>
            <div class="imp-stat" style="--c:#0ea5e9;--bg:#e0f2fe;">
                <div class="imp-stat-icon"><i class="bi bi-shield-check"></i></div>
                <div>
                    <div class="imp-stat-val"><?= $defaultRoleId ?></div>
                    <div class="imp-stat-lbl">Role ID Assigned (FK)</div>
                </div>
            </div>
        <?php endif; ?>

        <hr style="margin: 20px 0; border: none; border-top: 1px dashed #e2e8f0;">

        <a href="monthly_attendance-report_manage.php?month=10&year=2026" class="imp-btn primary">
            <i class="bi bi-grid-3x3-gap-fill"></i> View October 2026 Report
        </a>
        <a href="all-attendance.php?date=2026-10-05" class="imp-btn ghost">
            <i class="bi bi-list-check"></i> View Day Attendance
        </a>

        <?php if (!empty($log)): ?>
            <div class="imp-log">
                <?php foreach ($log as $line): ?>
                    <?= htmlspecialchars($line) ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
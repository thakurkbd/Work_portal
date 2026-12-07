<?php
/**
 * Monthly Attendance Report Manager — v15.0 FINAL
 * ═══════════════════════════════════════════════════════════════
 * + Auto SAT/SUN labels (data-safe)
 * + All v14 features (Modern UI, FAB, Drawer, Insights, etc.)
 * + Fixed thead structure + cell rendering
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

if (session_status() === PHP_SESSION_NONE) @session_start();

function mar_log_action($action, $details) {
    if (!isset($_SESSION['mar_activity_log'])) $_SESSION['mar_activity_log'] = [];
    array_unshift($_SESSION['mar_activity_log'], [
        'time' => date('Y-m-d H:i:s'), 'action' => $action,
        'details' => $details, 'user' => current_user_id(),
    ]);
    $_SESSION['mar_activity_log'] = array_slice($_SESSION['mar_activity_log'], 0, 30);
}
function mar_save_undo($pdo, $userId, $date, $oldStatus) {
    if (!isset($_SESSION['mar_undo_stack'])) $_SESSION['mar_undo_stack'] = [];
    $_SESSION['mar_undo_stack'][] = ['user_id'=>$userId,'date'=>$date,'old_status'=>$oldStatus,'time'=>time()];
    $_SESSION['mar_undo_stack'] = array_slice($_SESSION['mar_undo_stack'], -500);
}

/* AUTO-MIGRATION */
function mar_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        if (!in_array('is_attendance_hidden', $cols, true)) try { $pdo->exec("ALTER TABLE users ADD COLUMN `is_attendance_hidden` TINYINT(1) DEFAULT 0"); } catch (Exception $e) {}
        if (!in_array('attendance_hidden_reason', $cols, true)) try { $pdo->exec("ALTER TABLE users ADD COLUMN `attendance_hidden_reason` VARCHAR(200) NULL"); } catch (Exception $e) {}
        if (!in_array('attendance_hidden_at', $cols, true)) try { $pdo->exec("ALTER TABLE users ADD COLUMN `attendance_hidden_at` DATETIME NULL"); } catch (Exception $e) {}
        $acols = $pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN);
        $acols = array_map('strtolower', $acols);
        if (!in_array('notes', $acols, true)) try { $pdo->exec("ALTER TABLE attendance ADD COLUMN `notes` VARCHAR(255) NULL"); } catch (Exception $e) {}
    } catch (Exception $e) {}
}
mar_ensure_columns($pdo);

/* PDF CONFIG */
function pdf_default_config() {
    return [
        'report_title' => 'Monthly Status Report (Summary Report)',
        'report_subtitle' => 'Monthly Attendance Summary',
        'company_name' => 'Digital India Corporation',
        'logo_url' => '', 'show_logo' => true, 'show_generated_at' => true,
        'show_signatures' => true,
        'signature1' => 'Prepared By', 'signature2' => 'Verified By', 'signature3' => 'Approved By',
        'footer_text' => 'This is a computer-generated report.',
        'watermark_text' => 'CONFIDENTIAL', 'show_watermark' => false,
        'paper_size' => 'A4', 'paper_orientation' => 'landscape',
        'margin_top' => 8, 'margin_bottom' => 10, 'margin_left' => 6, 'margin_right' => 6,
        'font_size' => 8,
        'header_bg' => '#f0f4f8', 'header_text' => '#1B365D',
        'vertical_labels' => false,
        'columns' => [
            ['id'=>'sno','label'=>'S.No','enabled'=>true,'width'=>24,'align'=>'center'],
            ['id'=>'project','label'=>'Project','enabled'=>true,'width'=>70,'align'=>'left'],
            ['id'=>'name','label'=>'Employee Name','enabled'=>true,'width'=>160,'align'=>'left'],
            ['id'=>'designation','label'=>'Designation','enabled'=>true,'width'=>150,'align'=>'left'],
            ['id'=>'location','label'=>'Location','enabled'=>true,'width'=>60,'align'=>'left'],
        ],
        'merged_columns' => [],
        'status_colors' => [
            'P' => ['bg'=>'#ecfdf5','fg'=>'#000000'],
            'A' => ['bg'=>'#fef2f2','fg'=>'#b91c1c'],
            'L' => ['bg'=>'#f5f3ff','fg'=>'#6d28d9'],
            'WFH' => ['bg'=>'#f0f9ff','fg'=>'#0369a1'],
            'HD' => ['bg'=>'#ecfeff','fg'=>'#0e7490'],
            'HO' => ['bg'=>'#fed7aa','fg'=>'#9a3412'],
        ],
    ];
}
$PDF_CONFIG = pdf_default_config();
if (!empty($_SESSION['pdf_config']) && is_array($_SESSION['pdf_config'])) {
    $PDF_CONFIG = array_merge($PDF_CONFIG, $_SESSION['pdf_config']);
    $PDF_CONFIG['vertical_labels'] = false;
}
if (!empty($_SESSION['pdf_config']['columns'])) $PDF_CONFIG['columns'] = $_SESSION['pdf_config']['columns'];
if (!empty($_SESSION['pdf_config']['merged_columns'])) $PDF_CONFIG['merged_columns'] = $_SESSION['pdf_config']['merged_columns'];
if (!empty($_SESSION['pdf_config']['status_colors'])) $PDF_CONFIG['status_colors'] = $_SESSION['pdf_config']['status_colors'];
$PDF_CONFIG['report_title'] = trim((string)($PDF_CONFIG['report_title'] ?? ''));
$PDF_CONFIG['report_subtitle'] = trim((string)($PDF_CONFIG['report_subtitle'] ?? ''));
$PDF_CONFIG['company_name'] = trim((string)($PDF_CONFIG['company_name'] ?? ''));
if ($PDF_CONFIG['report_title'] === '' || $PDF_CONFIG['report_title'] === 'DIC OFFICE — MONTHLY ATTENDANCE SHEET') {
    $PDF_CONFIG['report_title'] = 'Monthly Status Report (Summary Report)';
}
if ($PDF_CONFIG['report_subtitle'] === '' || $PDF_CONFIG['report_subtitle'] === 'Monthly Attendance Report') {
    $PDF_CONFIG['report_subtitle'] = 'Monthly Attendance Summary';
}
if ($PDF_CONFIG['company_name'] === '' || $PDF_CONFIG['company_name'] === 'DIC Office') {
    $PDF_CONFIG['company_name'] = 'Digital India Corporation';
}
$PDF_CONFIG['paper_size'] = 'A4';
$PDF_CONFIG['paper_orientation'] = 'landscape';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_pdf_config') {
    verify_csrf();
    $configJson = (string)($_POST['pdf_config'] ?? '');
    $config = strlen($configJson) <= 65536 ? json_decode($configJson, true) : null;
    if (!is_array($config)) {
        flash_error('PDF settings could not be saved. Please review the designer settings and try again.');
        redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
    }

    $allowedConfig = array_intersect_key($config, $PDF_CONFIG);
    $_SESSION['pdf_config'] = array_merge($PDF_CONFIG, $allowedConfig);
    $_SESSION['pdf_config']['paper_size'] = 'A4';
    $_SESSION['pdf_config']['paper_orientation'] = 'landscape';

    $returnParams = array_intersect_key($_GET, array_flip(['from', 'to', 'month', 'year', 'department', 'status', 'search', 'view', 'tab']));
    $returnParams['auto_print'] = '1';
    redirect('monthly_attendance-report_manage.php?' . http_build_query($returnParams));
}

/* EMPLOYEE MASTER */
$MASTER_EMPLOYEES = [
    ['DIC-320', 'Neha Upadhyay', 'Assistant Manager (Programe Execution)', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-542', 'Tapeesh Sharma', 'Manager (Business Analytics)', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-328', 'Sailu Pandula', 'Manager (Project Management)', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-558', 'Km Sakshi Singh', 'Tech Support Executive', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-451', 'Dheeraj Kumar Singh', 'Fullstack Developer', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-361', 'Harish Kumar', 'Manager (PHP Developer)', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-305', 'Ritu Pandey', 'Graphic Designer', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-578', 'Prerna Tawar', 'Executive (Tech. Support)', 'Kisan Sarathi 2.0', 'DIC Delhi'],
    ['DIC-582', 'Ankit Jain', 'Product Manager', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-610', 'Prerna Jakhar', 'Tech Support Executive', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-541', 'Vikas Singh', 'Manager (Data Analyst)', 'E-Saras', 'DIC'],
    ['DIC-395', 'Ankit Goel', 'Deputy Manager (UI/UX Designer)', 'E-Saras', 'DIC'],
    ['DIC-492', 'Satya Prakash Singh', 'Deputy Manager (Magento Developer)', 'E-Saras', 'DIC'],
    ['DIC-431', 'Kumari Anuradha Vatsa', 'Deputy Manager (Software/Magento Dev.)', 'E-Saras', 'DIC'],
    ['DIC-203', 'Ramyash Rajbhar', 'Sr. Manager (Software Tester)', 'MOT', 'DIC'],
    ['DIC-455', 'Sangeeta', 'Executive (Accounts & Finance)', 'MOT', 'DIC Delhi'],
    ['DIC-458', 'Ajay Mittal', 'Senior Executive (GST/Taxation)', 'MOT', 'DIC Delhi'],
    ['DIC-326', 'Sunita Devi', 'Assistant Manager', 'MOT', 'DIC'],
    ['DIC-R062', 'Priti Sharma', 'Sr. Research Scientist', 'MOT', 'DIC'],
    ['DIC-449', 'Sumitra', 'Content Manager', 'MOT', 'DIC'],
    ['DIC-440', 'Sunaina Singh', 'Content Manager', 'MOT', 'DIC'],
    ['DIC-442', 'Ankita Kaushik', 'Content Manager', 'MOT', 'DIC'],
    ['DIC-499', 'Manish Singh', 'Sr. Executive (Onboarding & Seller Support)', 'MOT', 'DIC'],
    ['DIC-462', 'Gaurav Kumar', 'Executive (Onboarding & Seller Support)', 'MOT', 'DIC'],
    ['DIC-454', 'Swamini Sanjay Binsale', 'Executive (Onboarding and Seller Support)', 'MOT', 'Mumbai Office'],
    ['DIC-423', 'Kishor Bhikanrao Karlekar', 'Graphics Designer', 'MOT', 'Mumbai Office'],
    ['DIC-311', 'Ram Chandra Chaurasia', 'Deputy Manager (Frontend Developer)', 'MOT', 'DIC'],
    ['DIC-416', 'Jayshreyesh Kaushik', 'Content Manager', 'MOT', 'DIC'],
    ['DIC-318', 'Himanshu Gupta', 'Deputy Manager (Mobile App. Developer)', 'MOT', 'DIC'],
    ['DIC-315', 'Shefali Girotra', 'Content Manager', 'MOT', 'DIC'],
    ['DIC-366', 'Sahil Kumar', 'Executive', 'MOT', 'DIC'],
    ['DIC-393', 'Anish Singh', 'Assistant Manager (SEO)', 'MOT', 'Remote'],
    ['DIC-425', 'Anish Kumar', 'Designer (Web/UI)', 'MOT', 'DIC'],
    ['DIC-430', 'Lakshmi Narayanan S', 'Software Tester', 'MOT', 'DIC'],
    ['DIC-383', 'Karan Singh Bisht', 'Assistant Manager (PHP Developer)', 'MOT', 'DIC'],
    ['DIC-456', 'Manoj Kumar', 'Assistant Manager (Customer Support)', 'MOT', 'DIC'],
    ['DIC-443', 'Ritu', 'Graphics Designer', 'MOT', 'DIC'],
    ['DIC-360', 'Govind Sharma', 'Assistant Manager (Developer)', 'MOT', 'DIC'],
    ['DIC-357', 'Dipankar Sarkar', 'Manager (PHP Web Developer)', 'MOT', 'DIC/Remote'],
    ['DIC-401', 'Bindu K S', 'Sr. Manager (PHP Development)', 'MOT', 'DIC/Remote'],
    ['DIC-428', 'Govind Ramchandra Bhelonde', 'Deputy Manager (Software Tester)', 'MOT', 'DIC'],
    ['DIC-307', 'Jaya Hari Singh', 'Mobile App. Developer', 'MOT', 'DIC/Remote'],
    ['DIC-364', 'Gaurav Raval', 'Manager (Web Developer)', 'MOT', 'DIC/Remote'],
    ['DIC-420', 'Anamika Karki', 'Assistant Manager (Project Coordination)', 'MOT', 'DIC'],
    ['DIC-595', 'Aditya Joshi', 'Dy. Manager (Web)', 'MOT', 'DIC'],
    ['DIC-604', 'Abhinav Srivastava', 'Manager Marketing', 'MOT', 'DIC'],
    ['DIC-583', 'Brijendra Singh', 'Product Manager', 'NCB Manas', 'NCB Office'],
    ['DIC-457', 'Nitish Kumar Ojha', 'Manager, Backend Developer', 'NCB Manas', 'DIC'],
    ['DIC-523', 'Rohit Sindhu', 'Assistant Manager (Content Management)', 'NCB Manas', 'NCB Office'],
    ['DIC-566', 'Jitender Chauhan', 'Assistant Manager (System Administration)', 'NCB Manas', 'NCB Office'],
    ['DIC-545', 'Aditya Raj Singh', 'Assistant Manager (Maintenance & Tech Dev.)', 'NCB Manas', 'DIC'],
    ['DIC-485', 'Jatinder Singh Bhambra', 'Tech. Manager', 'NCW', 'DIC'],
    ['DIC-410', 'Mohit Pargai', 'Technical Support', 'NCW', 'DIC'],
    ['DIC-374', 'Shilpi Kumari', 'Deputy Manager (T)', 'NCW', 'DIC'],
    ['DIC-556', 'Vanshika Lamba', 'Manager (Dashboard Data Analytics)', 'NCW', 'DIC/Remote'],
    ['DIC-310', 'Vikas Tomar', 'Deputy Manager (Web Developer)', 'NCW', 'DIC'],
    ['DIC-415', 'Preeti Thakur', 'Deputy Manager (UI/UX Designer)', 'NCW', 'DIC'],
    ['DIC-502', 'Neeraj Yadav', 'Deputy Manager - Business Development', 'MYBharat', 'DIC'],
    ['DIC-498', 'Meenakshi Gautam', 'Executive - Business Development', 'MYBharat', 'DIC'],
    ['DIC-501', 'Laxmi Gurung', 'Deputy Manager (Awareness & Communication)', 'MYBharat', 'DIC'],
    ['DIC-487', 'Nishant Sharma', 'Manager (Qa)', 'MYBharat', 'DIC/Remote'],
    ['DIC-504', 'Ankita Kumari', 'Senior Manager (Mobile Development)', 'MYBharat', 'DIC/Remote'],
    ['DIC-507', 'Abhishek Kumar', 'Deputy General Manager - Data Analyst', 'MYBharat', 'DIC/Remote'],
    ['DIC-481', 'Sunder Lal Samota', 'Deputy Manager (Frontend Development)', 'MYBharat', 'DIC/Remote'],
    ['DIC-479', 'Barkha Rani', 'Deputy General Manager (Backend Development)', 'MYBharat', 'DIC/Remote'],
    ['DIC-510', 'Mohd Junaid', 'Assistant Manager', 'MYBharat', 'DIC'],
    ['DIC-483', 'Pooja Gupta', 'General Manager', 'MYBharat', 'DIC'],
    ['DIC-490', 'Priyadarshini Dey', 'Deputy General Manager', 'MYBharat', 'DIC'],
    ['DIC-540', 'Abhay Kumar Singh', 'Assistant Manager (Tech. Support)', 'MYBharat', 'DIC'],
    ['DIC-538', 'Merlin Arul Rajan', 'Deputy Manager (Tech. Support)', 'MYBharat', 'DIC'],
    ['DIC-NeGD-080', 'Prashant Kumar', 'Deputy Manager', 'MYBharat', 'DIC/Remote'],
    ['DIC-NeGD-229', 'Shashank Tayal', 'Deputy Manager (Development)', 'MYBharat', 'DIC'],
    ['DIC-589', 'Mritunjay', 'Assistant Manager - Digital Marketing', 'MYBharat', 'DIC'],
    ['DIC-323', 'Pratap Narayan', 'Manager (Programme Management)', 'MYBharat', 'DIC'],
    ['DIC-306', 'Bidwan Kishore Raymohapatra', 'Manager (Project Management)', 'MYBharat', 'DIC'],
    ['DIC-543', 'Shivalika Dev', 'Manager - Business Analytics', 'MYBharat', 'DIC'],
    ['DIC-544', 'Babita Arora', 'Manager - UI/UX Designing', 'MYBharat', 'DIC'],
    ['DIC-525', 'Athira Babu', 'Assistant Manager (Frontend & Backend Dev.)', 'MYBharat', 'DIC/Remote'],
    ['DIC-527', 'Mohit Kumar', 'Assistant Manager (Qa Testing)', 'MYBharat', 'DIC'],
    ['DIC-614', 'Kajal Mishra', 'IT Support Engineer', 'MYBharat', 'DIC'],
    ['DIC-616', 'Sonali Kumari', 'Front End Developer', 'MYBharat', 'DIC'],
    ['DIC-617', 'Ashu Sood', 'IT Support Engineer (Senior Manager)', 'MYBharat', 'DIC'],
    ['DIC-619', 'Aishwarya Singh', 'Front-End Developer', 'MYBharat', 'DIC'],
    ['DIC-613', 'Simran Joshi', 'Business Analyst', 'MYBharat', 'DIC'],
    ['DIC-627', 'Sonam Srivastava', '', 'Others', 'DIC'],
    ['DIC-629', 'Sagar Chauhan', '', 'Others', 'DIC'],
    ['DIC-624', 'Swapnil vyas', 'Marketing Executive', 'E-Saras', 'DIC'],
    ['DIC-625', 'Varalika', 'Deputy Manager - Technical Support', 'NCW', 'DIC'],
    ['DIC-626', 'Vaishali', 'Deputy Manager – Program Execution', 'Kisan Sarathi 2.0', 'DIC'],
    ['DIC-621', 'Saurabh Katyal', 'General Manager - Product Cum Project', 'Manas', 'NCB Office'],
    ['DIC-622', 'Medoju Shiva Teja', 'Junior Developer', 'Kisan Sarathi 2.0', 'DIC'],
];

$PROJECT_BY_CODE = [];
foreach ($MASTER_EMPLOYEES as $me) $PROJECT_BY_CODE[$me[0]] = $me[3];

$STATUS_MAP = [
    'P' => ['label'=>'Present','full'=>'present','color'=>'#059669','bg'=>'#d1fae5','code'=>'P'],
    'AA' => ['label'=>'Absent','full'=>'absent','color'=>'#dc2626','bg'=>'#fee2e2','code'=>'AA'],
    'CL' => ['label'=>'Casual Leave','full'=>'leave','color'=>'#7c3aed','bg'=>'#ede9fe','code'=>'CL'],
    'PL' => ['label'=>'Paid Leave','full'=>'leave','color'=>'#7c3aed','bg'=>'#ede9fe','code'=>'PL'],
    'LL-MT' => ['label'=>'Maternity Leave','full'=>'leave','color'=>'#ec4899','bg'=>'#fce7f3','code'=>'MT'],
    'WO' => ['label'=>'Week Off','full'=>'weekend','color'=>'#94a3b8','bg'=>'#f1f5f9','code'=>'WO'],
    'WFH' => ['label'=>'Work From Home','full'=>'wfh','color'=>'#0369a1','bg'=>'#e0f2fe','code'=>'WFH'],
    'HD' => ['label'=>'Half Day','full'=>'half_day','color'=>'#0e7490','bg'=>'#cffafe','code'=>'HD'],
    'OD' => ['label'=>'On Duty','full'=>'present','color'=>'#059669','bg'=>'#d1fae5','code'=>'OD'],
];

/* COLUMN DETECTION */
function getTableColumns($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[$c['Field']] = true;
        return $cache[$table] = $cols;
    } catch (Exception $e) { return $cache[$table] = []; }
}
$uCols = getTableColumns($pdo, 'users');
$aCols = getTableColumns($pdo, 'attendance');
function hc($cols, $n) { return isset($cols[$n]); }

$hasEmpCode = hc($uCols, 'employee_code');
$hasDeptId = hc($uCols, 'department_id');
$hasDesig = hc($uCols, 'designation');
$hasLocation = hc($uCols, 'location');
$hasRoleId = hc($uCols, 'role_id');
$hasIsActive = hc($uCols, 'is_active');
$hasHidden = hc($uCols, 'is_attendance_hidden');
$hasWorkingHours = hc($aCols, 'working_hours');
$hasNotes = hc($aCols, 'notes');
$hasRawStatus    = hc($aCols, 'raw_status');
$hasLateMinutes  = hc($aCols, 'late_minutes');
$hasEarlyMinutes = hc($aCols, 'early_minutes');
$hasEarlyLeaveMinutes = hc($aCols, 'early_leave_minutes');
$hasOvertimeHours = hc($aCols, 'overtime_hours');
$hasOvertimeMinutes = hc($aCols, 'overtime_minutes');
$hasLateMinutes = hc($aCols, 'late_minutes');
$hasEmail = hc($uCols, 'email');

$defaultRoleId = 0;
if ($hasRoleId) {
    try {
        foreach (['employee','Employee','user','User','staff'] as $rn) {
            $r = $pdo->prepare("SELECT id FROM roles WHERE LOWER(name) = LOWER(?) LIMIT 1");
            $r->execute([$rn]);
            $rid = (int)$r->fetchColumn();
            if ($rid) { $defaultRoleId = $rid; break; }
        }
        if (!$defaultRoleId) $defaultRoleId = (int)$pdo->query("SELECT MIN(id) FROM roles")->fetchColumn();
    } catch (Exception $e) {}
}

/* ═══ ACTION HANDLERS ═══ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sync_employees') {
    verify_csrf();
    $inserted = 0; $updated = 0;
    try {
        $deptId = 0;
        if ($hasDeptId) {
            $d = $pdo->prepare("SELECT id FROM departments WHERE name = 'DIC' LIMIT 1");
            $d->execute();
            $deptId = (int)$d->fetchColumn();
            if (!$deptId) {
                $pdo->exec("INSERT INTO departments (name, is_active, created_at) VALUES ('DIC', 1, NOW())");
                $deptId = (int)$pdo->lastInsertId();
            }
        }
        foreach ($MASTER_EMPLOYEES as $emp) {
            [$code, $name, $designation, $project, $location] = $emp;
            if (!$hasEmpCode) continue;
            $chk = $pdo->prepare("SELECT id FROM users WHERE employee_code = ? LIMIT 1");
            $chk->execute([$code]);
            $existingId = (int)$chk->fetchColumn();
            if ($existingId) {
                $uf = ['full_name = ?']; $up = [$name];
                if ($hasDesig) { $uf[] = 'designation = ?'; $up[] = $designation; }
                if ($hasLocation) { $uf[] = 'location = ?'; $up[] = $location; }
                if ($hasDeptId && $deptId) { $uf[] = 'department_id = ?'; $up[] = $deptId; }
                $up[] = $existingId;
                $pdo->prepare("UPDATE users SET " . implode(', ', $uf) . " WHERE id = ?")->execute($up);
                $updated++;
            } else {
                $f = ['full_name']; $v = [$name]; $p = ['?'];
                if ($hasRoleId && $defaultRoleId) { $f[] = 'role_id'; $v[] = $defaultRoleId; $p[] = '?'; }
                $f[] = 'employee_code'; $v[] = $code; $p[] = '?';
                if ($hasDesig) { $f[] = 'designation'; $v[] = $designation; $p[] = '?'; }
                if ($hasLocation) { $f[] = 'location'; $v[] = $location; $p[] = '?'; }
                if ($hasDeptId && $deptId) { $f[] = 'department_id'; $v[] = $deptId; $p[] = '?'; }
                if ($hasIsActive) { $f[] = 'is_active'; $v[] = 1; $p[] = '?'; }
                if ($hasEmail) { $f[] = 'email'; $v[] = strtolower(preg_replace('/[^a-z0-9]/', '.', $code)) . '@dic.local'; $p[] = '?'; }
                if (hc($uCols, 'password')) { $f[] = 'password'; $v[] = password_hash('Welcome@2026', PASSWORD_DEFAULT); $p[] = '?'; }
                if (hc($uCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                $pdo->prepare("INSERT INTO users (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
                $inserted++;
            }
        }
        mar_log_action('sync_employees', "In: $inserted, Up: $updated");
        flash_success("Sync complete: $inserted inserted, $updated updated");
    } catch (Exception $e) { flash_error('Sync failed: ' . $e->getMessage()); }
    redirect('monthly_attendance-report_manage.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['hide_employee','unhide_employee','bulk_hide'])) {
    verify_csrf();
    $action = $_POST['action'];
    $reason = trim($_POST['reason'] ?? '');
    try {
        if ($action === 'hide_employee') {
            $uid = (int)($_POST['user_id'] ?? 0);
            $pdo->prepare("UPDATE users SET is_attendance_hidden = 1, attendance_hidden_reason = ?, attendance_hidden_at = NOW() WHERE id = ?")->execute([$reason ?: 'Hidden', $uid]);
            flash_success('Hidden');
        } elseif ($action === 'unhide_employee') {
            $uid = (int)($_POST['user_id'] ?? 0);
            $pdo->prepare("UPDATE users SET is_attendance_hidden = 0, attendance_hidden_reason = NULL, attendance_hidden_at = NULL WHERE id = ?")->execute([$uid]);
            flash_success('Restored');
        } elseif ($action === 'bulk_hide') {
            $ids = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
            if (!empty($ids)) {
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $pdo->prepare("UPDATE users SET is_attendance_hidden = 1, attendance_hidden_reason = ?, attendance_hidden_at = NOW() WHERE id IN ($ph)")->execute([$reason ?: 'Bulk hidden', ...$ids]);
                flash_success(count($ids) . " hidden");
            }
        }
    } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_attendance') {
    verify_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $date = trim($_POST['date'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $valid = ['present','absent','leave','wfh','half_day','holiday','weekend'];
    if ($status !== '' && !in_array($status, $valid)) $status = 'present';
    if (!$userId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    try {
        $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND attendance_date = ?");
        $chk->execute([$userId, $date]);
        $existing = $chk->fetch(PDO::FETCH_ASSOC);
        $oldStatus = $existing ? $existing['status'] : '';
        $attId = $existing ? (int)$existing['id'] : 0;
        mar_save_undo($pdo, $userId, $date, $oldStatus);
        if ($status === '') {
            if ($attId) { $pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([$attId]); flash_success("Cleared " . date('d M Y', strtotime($date))); }
        } else {
            $checkIn = $checkOut = null; $hours = 0;
            if (in_array($status, ['present','wfh'])) { $checkIn = '09:30:00'; $checkOut = '18:00:00'; $hours = 8.5; }
            elseif ($status === 'half_day') { $checkIn = '09:30:00'; $checkOut = '13:30:00'; $hours = 4; }
            if ($attId) {
                $uf = ['status = ?']; $up = [$status];
                if ($hasWorkingHours) { $uf[] = 'working_hours = ?'; $up[] = $hours; }
                if ($checkIn) { $uf[] = 'check_in = ?'; $up[] = $checkIn; }
                if ($checkOut) { $uf[] = 'check_out = ?'; $up[] = $checkOut; }
                if ($hasNotes) { $uf[] = 'notes = ?'; $up[] = $note ?: null; }
                $up[] = $attId;
                $pdo->prepare("UPDATE attendance SET " . implode(', ', $uf) . " WHERE id = ?")->execute($up);
            } else {
                $f = ['user_id','attendance_date','status']; $v = [$userId,$date,$status]; $p = ['?','?','?'];
                if ($hasWorkingHours) { $f[] = 'working_hours'; $v[] = $hours; $p[] = '?'; }
                if ($checkIn) { $f[] = 'check_in'; $v[] = $checkIn; $p[] = '?'; }
                if ($checkOut) { $f[] = 'check_out'; $v[] = $checkOut; $p[] = '?'; }
                if ($hasNotes) { $f[] = 'notes'; $v[] = $note ?: null; $p[] = '?'; }
                if ($hasLateMinutes) { $f[] = 'late_minutes'; $v[] = 0; $p[] = '?'; }
                if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
            }
            flash_success("Updated " . date('d M Y', strtotime($date)));
        }
    } catch (Exception $e) { flash_error('Update failed: ' . $e->getMessage()); }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    verify_csrf();
    $userIds = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
    $date = trim($_POST['date'] ?? '');
    $status = trim($_POST['status'] ?? 'present');
    $valid = ['present','absent','leave','wfh','half_day','holiday'];
    if (!in_array($status, $valid)) $status = 'present';
    if (empty($userIds) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    try {
        $pdo->beginTransaction();
        $checkIn = $checkOut = null; $hours = 0;
        if (in_array($status, ['present','wfh'])) { $checkIn = '09:30:00'; $checkOut = '18:00:00'; $hours = 8.5; }
        elseif ($status === 'half_day') { $checkIn = '09:30:00'; $checkOut = '13:30:00'; $hours = 4; }
        $updated = 0;
        foreach ($userIds as $uid) {
            $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $chk->execute([$uid, $date]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);
            mar_save_undo($pdo, $uid, $date, $existing ? $existing['status'] : '');
            if ($existing) {
                $uf = ['status = ?']; $up = [$status];
                if ($hasWorkingHours) { $uf[] = 'working_hours = ?'; $up[] = $hours; }
                $up[] = (int)$existing['id'];
                $pdo->prepare("UPDATE attendance SET " . implode(', ', $uf) . " WHERE id = ?")->execute($up);
            } else {
                $f = ['user_id','attendance_date','status']; $v = [$uid,$date,$status]; $p = ['?','?','?'];
                if ($hasWorkingHours) { $f[] = 'working_hours'; $v[] = $hours; $p[] = '?'; }
                if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
            }
            $updated++;
        }
        $pdo->commit();
        mar_log_action('bulk_action', "Marked $status for $updated employees on $date");
        flash_success("Marked $updated employees");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_edit_advanced') {
    verify_csrf();
    $userIds = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
    $status = trim($_POST['status'] ?? 'present');
    $dateFrom = trim($_POST['date_from'] ?? '');
    $dateTo = trim($_POST['date_to'] ?? '');
    $skipWeekends = ($_POST['skip_weekends'] ?? '0') === '1';
    $skipHolidays = ($_POST['skip_holidays'] ?? '0') === '1';
    $skipExisting = ($_POST['skip_existing'] ?? '0') === '1';
    $note = trim($_POST['note'] ?? '');
    $valid = ['present','absent','leave','wfh','half_day','holiday'];
    if (!in_array($status, $valid)) $status = 'present';
    if (empty($userIds) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    if ($dateFrom > $dateTo) { [$dateFrom, $dateTo] = [$dateTo, $dateFrom]; }
    $holidaySet = [];
    try {
        $hStmt = $pdo->prepare("SELECT holiday_date FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?");
        $hStmt->execute([$dateFrom, $dateTo]);
        foreach ($hStmt->fetchAll(PDO::FETCH_COLUMN) as $hd) $holidaySet[$hd] = true;
    } catch (Exception $e) {}
    try {
        $pdo->beginTransaction();
        $checkIn = $checkOut = null; $hours = 0;
        if (in_array($status, ['present','wfh'])) { $checkIn = '09:30:00'; $checkOut = '18:00:00'; $hours = 8.5; }
        elseif ($status === 'half_day') { $checkIn = '09:30:00'; $checkOut = '13:30:00'; $hours = 4; }
        $updated = 0; $skipped = 0;
        $curTs = strtotime($dateFrom); $endTs = strtotime($dateTo);
        while ($curTs <= $endTs) {
            $dateStr = date('Y-m-d', $curTs);
            $dow = (int)date('N', $curTs);
            $isWeekend = $dow >= 6;
            $isHoliday = isset($holidaySet[$dateStr]);
            if ($skipWeekends && $isWeekend) { $curTs = strtotime('+1 day', $curTs); continue; }
            if ($skipHolidays && $isHoliday) { $curTs = strtotime('+1 day', $curTs); continue; }
            foreach ($userIds as $uid) {
                $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $chk->execute([$uid, $dateStr]);
                $existing = $chk->fetch(PDO::FETCH_ASSOC);
                if ($skipExisting && $existing) { $skipped++; continue; }
                mar_save_undo($pdo, $uid, $dateStr, $existing ? $existing['status'] : '');
                if ($existing) {
                    $uf = ['status = ?']; $up = [$status];
                    if ($hasWorkingHours) { $uf[] = 'working_hours = ?'; $up[] = $hours; }
                    if ($hasNotes && $note) { $uf[] = 'notes = ?'; $up[] = $note; }
                    $up[] = (int)$existing['id'];
                    $pdo->prepare("UPDATE attendance SET " . implode(', ', $uf) . " WHERE id = ?")->execute($up);
                } else {
                    $f = ['user_id','attendance_date','status']; $v = [$uid,$dateStr,$status]; $p = ['?','?','?'];
                    if ($hasWorkingHours) { $f[] = 'working_hours'; $v[] = $hours; $p[] = '?'; }
                    if ($hasNotes && $note) { $f[] = 'notes'; $v[] = $note; $p[] = '?'; }
                    if ($hasLateMinutes) { $f[] = 'late_minutes'; $v[] = 0; $p[] = '?'; }
                    if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                    $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
                }
                $updated++;
            }
            $curTs = strtotime('+1 day', $curTs);
        }
        $pdo->commit();
        mar_log_action('bulk_edit', "Bulk $status: " . count($userIds) . " employees × $dateFrom to $dateTo ($updated updated)");
        flash_success("Bulk edit complete: $updated updated, $skipped skipped");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Bulk edit failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_cell_mark') {
    verify_csrf();
    $cellsJson = $_POST['cells'] ?? '[]';
    $status = trim($_POST['status'] ?? 'present');
    $cells = json_decode($cellsJson, true);
    $valid = ['present','absent','leave','wfh','half_day','holiday'];
    if (!in_array($status, $valid) || !is_array($cells)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    try {
        $pdo->beginTransaction();
        $checkIn = $checkOut = null; $hours = 0;
        if (in_array($status, ['present','wfh'])) { $checkIn = '09:30:00'; $checkOut = '18:00:00'; $hours = 8.5; }
        elseif ($status === 'half_day') { $checkIn = '09:30:00'; $checkOut = '13:30:00'; $hours = 4; }
        $updated = 0;
        foreach ($cells as $c) {
            $uid = (int)($c['u'] ?? 0);
            $date = trim($c['d'] ?? '');
            if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) continue;
            $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $chk->execute([$uid, $date]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);
            mar_save_undo($pdo, $uid, $date, $existing ? $existing['status'] : '');
            if ($existing) {
                $uf = ['status = ?']; $up = [$status];
                if ($hasWorkingHours) { $uf[] = 'working_hours = ?'; $up[] = $hours; }
                $up[] = (int)$existing['id'];
                $pdo->prepare("UPDATE attendance SET " . implode(', ', $uf) . " WHERE id = ?")->execute($up);
            } else {
                $f = ['user_id','attendance_date','status']; $v = [$uid,$date,$status]; $p = ['?','?','?'];
                if ($hasWorkingHours) { $f[] = 'working_hours'; $v[] = $hours; $p[] = '?'; }
                if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
            }
            $updated++;
        }
        $pdo->commit();
        flash_success("Marked $updated cells");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'copy_from_date') {
    verify_csrf();
    $userIds = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
    $sourceDate = trim($_POST['source_date'] ?? '');
    $targetFrom = trim($_POST['target_from'] ?? '');
    $targetTo = trim($_POST['target_to'] ?? '');
    $overwrite = ($_POST['overwrite'] ?? '1') === '1';
    if (empty($userIds) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sourceDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetTo)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    if ($targetFrom > $targetTo) { [$targetFrom, $targetTo] = [$targetTo, $targetFrom]; }
    try {
        $pdo->beginTransaction();
        $updated = 0;
        $curTs = strtotime($targetFrom); $endTs = strtotime($targetTo);
        while ($curTs <= $endTs) {
            $dateStr = date('Y-m-d', $curTs);
            foreach ($userIds as $uid) {
                $src = $pdo->prepare("SELECT status FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $src->execute([$uid, $sourceDate]);
                $srcStatus = $src->fetchColumn();
                if (!$srcStatus) { $curTs = strtotime('+1 day', $curTs); continue 2; }
                $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $chk->execute([$uid, $dateStr]);
                $existing = $chk->fetch(PDO::FETCH_ASSOC);
                if ($existing && !$overwrite) { $curTs = strtotime('+1 day', $curTs); continue 2; }
                mar_save_undo($pdo, $uid, $dateStr, $existing ? $existing['status'] : '');
                if ($existing) {
                    $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$srcStatus, (int)$existing['id']]);
                } else {
                    $f = ['user_id','attendance_date','status']; $v = [$uid,$dateStr,$srcStatus]; $p = ['?','?','?'];
                    if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                    $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
                }
                $updated++;
            }
            $curTs = strtotime('+1 day', $curTs);
        }
        $pdo->commit();
        flash_success("Copied: $updated cells");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Copy failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_delete_attendance') {
    verify_csrf();
    $userIds = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
    $dateFrom = trim($_POST['date_from'] ?? '');
    $dateTo = trim($_POST['date_to'] ?? '');
    if (empty($userIds) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) { flash_error('Invalid input'); redirect('monthly_attendance-report_manage.php'); }
    if ($dateFrom > $dateTo) { [$dateFrom, $dateTo] = [$dateTo, $dateFrom]; }
    try {
        $pdo->beginTransaction();
        $ph = implode(',', array_fill(0, count($userIds), '?'));
        $sel = $pdo->prepare("SELECT user_id, attendance_date, status FROM attendance WHERE user_id IN ($ph) AND attendance_date BETWEEN ? AND ?");
        $sel->execute([...$userIds, $dateFrom, $dateTo]);
        foreach ($sel->fetchAll(PDO::FETCH_ASSOC) as $row) {
            mar_save_undo($pdo, (int)$row['user_id'], $row['attendance_date'], $row['status']);
        }
        $del = $pdo->prepare("DELETE FROM attendance WHERE user_id IN ($ph) AND attendance_date BETWEEN ? AND ?");
        $del->execute([...$userIds, $dateFrom, $dateTo]);
        $count = $del->rowCount();
        $pdo->commit();
        flash_success("Deleted $count records");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Delete failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'undo') {
    verify_csrf();
    $stack = $_SESSION['mar_undo_stack'] ?? [];
    if (empty($stack)) { flash_error('Nothing to undo'); redirect('monthly_attendance-report_manage.php'); }
    $reversed = array_reverse($stack);
    $undone = 0;
    try {
        $pdo->beginTransaction();
        foreach ($reversed as $item) {
            if (time() - $item['time'] > 1800) break;
            $uid = (int)$item['user_id'];
            $date = $item['date'];
            $oldStatus = $item['old_status'];
            if ($oldStatus === '') {
                $pdo->prepare("DELETE FROM attendance WHERE user_id = ? AND attendance_date = ?")->execute([$uid, $date]);
            } else {
                $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $chk->execute([$uid, $date]);
                $attId = $chk->fetchColumn();
                if ($attId) {
                    $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$oldStatus, $attId]);
                } else {
                    $f = ['user_id','attendance_date','status']; $v = [$uid,$date,$oldStatus]; $p = ['?','?','?'];
                    if (hc($aCols, 'created_at')) { $f[] = 'created_at'; $v[] = date('Y-m-d H:i:s'); $p[] = '?'; }
                    $pdo->prepare("INSERT INTO attendance (" . implode(',', $f) . ") VALUES (" . implode(',', $p) . ")")->execute($v);
                }
            }
            $undone++;
        }
        $pdo->commit();
        $_SESSION['mar_undo_stack'] = [];
        flash_success("Undo complete: $undone changes restored");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Undo failed: ' . $e->getMessage());
    }
    redirect('monthly_attendance-report_manage.php?' . http_build_query($_GET));
}

if (isset($_GET['clear_undo'])) {
    $_SESSION['mar_undo_stack'] = [];
    flash_success('Undo history cleared');
    redirect('monthly_attendance-report_manage.php');
}

/* FILTERS */
$month = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$year = max(2020, min(2100, (int)($_GET['year'] ?? date('Y'))));
$search = trim($_GET['q'] ?? '');
$deptFilter = (int)($_GET['dept'] ?? 0);
$locFilter = trim($_GET['loc'] ?? '');
$tab = $_GET['tab'] ?? 'grid';
$viewMode = $_GET['view'] ?? 'grid';
$includeHidden = ($_GET['hidden'] ?? '0') === '1';
$statusFilter = trim($_GET['status_filter'] ?? '');
if (!in_array($tab, ['grid','summary','analytics','hidden','insights'])) $tab = 'grid';
if (!in_array($viewMode, ['grid','compact','heatmap'])) $viewMode = 'grid';

$daysInMonth = (int)date('t', mktime(0,0,0,$month,1,$year));
$defaultFrom = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
$defaultTo = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($daysInMonth, 2, '0', STR_PAD_LEFT);

$dateFrom = trim($_GET['from'] ?? $defaultFrom);
$dateTo = trim($_GET['to'] ?? $defaultTo);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = $defaultFrom;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = $defaultTo;
if ($dateFrom > $dateTo) { [$dateFrom, $dateTo] = [$dateTo, $dateFrom]; }

$holidaysMap = [];
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'attendance_holidays'");
    if ($chk->fetchColumn()) {
        $hStmt = $pdo->prepare("SELECT holiday_date, name, type FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?");
        $hStmt->execute([$dateFrom, $dateTo]);
        foreach ($hStmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $h['code'] = strtolower((string)($h['type'] ?? 'public')) === 'public' ? 'GH' : 'RH';
            $holidaysMap[$h['holiday_date']] = $h;
        }
    }
} catch (Exception $e) {}

$fromTs = strtotime($dateFrom);
$toTs = strtotime($dateTo);

$rangeDays = [];
$cur = $fromTs; $guard = 0;
while ($cur <= $toTs && $guard < 400) {
    $dateStr = date('Y-m-d', $cur);
    $dow = (int)date('N', $cur);
    $holiday = $holidaysMap[$dateStr] ?? null;
    $rangeDays[] = [
        'date'=>$dateStr,'d'=>(int)date('j',$cur),'m'=>(int)date('n',$cur),'y'=>(int)date('Y',$cur),
        'dow'=>$dow,'dow_short'=>substr(date('D',$cur),0,1),
        'weekend'=>$dow>=6,'saturday'=>$dow===6,'sunday'=>$dow===7,
        'holiday'=>$holiday,'holiday_code'=>$holiday['code'] ?? null,
        'is_holiday'=>isset($holidaysMap[$dateStr]),
        'today'=>$dateStr === date('Y-m-d'),
    ];
    $cur = strtotime('+1 day', $cur);
    $guard++;
}
$monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
$rangeLabel = date('d M Y', $fromTs) . ' — ' . date('d M Y', $toTs);
$rangeFileLabel = date('d-M-Y', $fromTs) . '_to_' . date('d-M-Y', $toTs);

$departments = [];
try { $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}

/* LOAD EMPLOYEES */
$employees = [];
$hiddenEmployees = [];
try {
    $sql = "SELECT u.id, u.full_name, u.avatar";
    if ($hasEmpCode) $sql .= ", u.employee_code";
    if ($hasDesig) $sql .= ", u.designation";
    if ($hasLocation) $sql .= ", u.location";
    if ($hasDeptId) $sql .= ", u.department_id";
    if ($hasEmail) $sql .= ", u.email";
    if ($hasHidden) $sql .= ", u.is_attendance_hidden, u.attendance_hidden_reason";
    $sql .= " FROM users u WHERE u.is_active = 1 AND u.deleted_at IS NULL";
    $params = [];
    if ($hasHidden && !$includeHidden && $tab !== 'hidden') $sql .= " AND (u.is_attendance_hidden = 0 OR u.is_attendance_hidden IS NULL)";
    if ($search) {
        $sql .= " AND (u.full_name LIKE ?"; $params[] = "%$search%";
        if ($hasEmpCode) { $sql .= " OR u.employee_code LIKE ?"; $params[] = "%$search%"; }
        $sql .= ")";
    }
    if ($deptFilter && $hasDeptId) { $sql .= " AND u.department_id = ?"; $params[] = $deptFilter; }
    if ($locFilter && $hasLocation) { $sql .= " AND u.location = ?"; $params[] = $locFilter; }
    $sql .= " ORDER BY u.full_name LIMIT 500";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $allEmps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allEmps as $e) {
        if ($hasHidden && !empty($e['is_attendance_hidden'])) $hiddenEmployees[] = $e;
        else $employees[] = $e;
    }
} catch (Exception $e) {}

/* LOAD ATTENDANCE */
$attendanceMap = [];
$attendanceNoteMap = [];
try {
    $attendanceFields = [
        'user_id',
        'attendance_date',
        'status',
        $hasWorkingHours ? 'working_hours' : '0 AS working_hours',
        $hasNotes ? 'notes' : 'NULL AS notes',
        $hasRawStatus ? 'raw_status' : 'NULL AS raw_status',
        $hasLateMinutes ? 'late_minutes' : '0 AS late_minutes',
        $hasEarlyMinutes ? 'early_minutes' : '0 AS early_minutes',
        $hasEarlyLeaveMinutes ? 'early_leave_minutes' : '0 AS early_leave_minutes',
        $hasOvertimeHours ? 'overtime_hours' : '0 AS overtime_hours',
        $hasOvertimeMinutes ? 'overtime_minutes' : '0 AS overtime_minutes',
    ];
    $stmt = $pdo->prepare("SELECT " . implode(', ', $attendanceFields) . " FROM attendance WHERE attendance_date BETWEEN ? AND ?");
    $stmt->execute([$dateFrom, $dateTo]);
    foreach ($stmt->fetchAll() as $r) {
        $uid = (int)$r['user_id'];
        $dateKey = $r['attendance_date'];
        $attendanceMap[$uid][$dateKey] = $r;
        if (!empty($r['notes'])) $attendanceNoteMap[$uid][$dateKey] = $r['notes'];
    }
} catch (Exception $e) {}

function statusMeta($status, $map) {
    $codeMap = ['present'=>'P','absent'=>'AA','leave'=>'CL','wfh'=>'WFH','half_day'=>'HD','holiday'=>'HO','weekend'=>'WO'];
    $code = $codeMap[$status] ?? 'P';
    return $map[$code] ?? $map['P'];
}

if ($statusFilter) {
    $filteredEmps = [];
    foreach ($employees as $e) {
        $uid = (int)$e['id'];
        $days = $attendanceMap[$uid] ?? [];
        $match = false;
        foreach ($days as $r) { if (($r['status'] ?? '') === $statusFilter) { $match = true; break; } }
        if ($match) $filteredEmps[] = $e;
    }
    $employees = $filteredEmps;
}

/* STATS */
$stats = ['emp'=>count($employees),'present'=>0,'absent'=>0,'leave'=>0,'wfh'=>0,'half'=>0,'holiday'=>0,'records'=>0,'hours'=>0];
$validEmpIds = array_column($employees, 'id');
foreach ($attendanceMap as $uid => $days) {
    if (!in_array($uid, $validEmpIds)) continue;
    foreach ($days as $dateKey => $r) {
        $stats['records']++;
        $st = $r['status'] ?? '';
        if ($st === 'present') $stats['present']++;
        elseif ($st === 'absent') $stats['absent']++;
        elseif ($st === 'leave') $stats['leave']++;
        elseif ($st === 'wfh') $stats['wfh']++;
        elseif ($st === 'half_day') $stats['half']++;
        elseif ($st === 'holiday') $stats['holiday']++;
        if ($hasWorkingHours) $stats['hours'] += (float)$r['working_hours'];
    }
}
$totalMarks = $stats['present'] + $stats['absent'] + $stats['leave'] + $stats['wfh'] + $stats['half'];
$attendanceRate = $totalMarks > 0 ? round((($stats['present'] + $stats['wfh'] + $stats['half'] * 0.5) / $totalMarks) * 100, 1) : 0;

/* SUMMARY + INSIGHTS */
$summary = [];
foreach ($employees as $e) {
    $uid = (int)$e['id'];
    $empDays = $attendanceMap[$uid] ?? [];
    $row = ['emp'=>$e,'present'=>0,'absent'=>0,'leave'=>0,'wfh'=>0,'half'=>0,'total'=>0,'hours'=>0,'not_marked'=>0];
    foreach ($empDays as $dateKey => $r) {
        $row['total']++;
        $st = $r['status'] ?? '';
        if ($st === 'half_day') $row['half']++;
        elseif (isset($row[$st])) $row[$st]++;
        if ($hasWorkingHours) $row['hours'] += (float)$r['working_hours'];
    }
    $weekdays = count(array_filter($rangeDays, fn($rd) => !$rd['weekend']));
    $row['not_marked'] = max(0, $weekdays - $row['total']);
    $row['rate'] = $row['total'] > 0 ? round((($row['present'] + $row['wfh'] + $row['half'] * 0.5) / $row['total']) * 100, 1) : 0;
    $summary[] = $row;
}
usort($summary, fn($a, $b) => $b['present'] <=> $a['present']);

$insights = ['top_performer'=>$summary[0] ?? null,'most_absent'=>null,'needs_attention'=>[],'perfect_attendance'=>[],'avg_rate'=>0];
$absentSorted = $summary;
usort($absentSorted, fn($a, $b) => $b['absent'] <=> $a['absent']);
if (!empty($absentSorted) && $absentSorted[0]['absent'] > 0) $insights['most_absent'] = $absentSorted[0];
foreach ($summary as $s) {
    if ($s['rate'] >= 95 && $s['total'] > 0) $insights['perfect_attendance'][] = $s;
    if ($s['rate'] < 70 && $s['total'] > 0) $insights['needs_attention'][] = $s;
}
if (!empty($summary)) $insights['avg_rate'] = round(array_sum(array_column($summary, 'rate')) / count($summary), 1);

/* EMPLOYEE DETAIL PAYLOAD */
$employeeDetailJson = [];
foreach ($employees as $e) {
    $uid = (int)$e['id'];
    $empDays = $attendanceMap[$uid] ?? [];
    $detailDays = [];
    $bestStreak = 0; $curStreak = 0;
    foreach ($rangeDays as $rd) {
        $rec = $empDays[$rd['date']] ?? null;
        $code = ''; $label = 'Not Marked'; $color = '#94a3b8'; $bg = 'transparent';
        if ($rec) {
            $m = statusMeta($rec['status'] ?? '', $STATUS_MAP);
            $code = $m['code']; $label = $m['label']; $color = $m['color']; $bg = $m['bg'];
            if (in_array($rec['status'], ['present','wfh','half_day'])) { $curStreak++; $bestStreak = max($bestStreak, $curStreak); }
            else { $curStreak = 0; }
        } elseif ($rd['is_holiday']) {
            $code = 'HO'; $label = $rd['holiday']['name'] ?? 'Holiday'; $color = '#6366f1'; $bg = '#e0e7ff'; $curStreak = 0;
        } elseif ($rd['sunday']) {
            $code = 'SUN'; $label = 'Sunday (Week Off)'; $color = '#991b1b'; $bg = '#fecaca'; $curStreak = 0;
        } elseif ($rd['saturday']) {
            $code = 'SAT'; $label = 'Saturday (Week Off)'; $color = '#b45309'; $bg = '#fde68a'; $curStreak = 0;
        } elseif ($rd['weekend']) {
            $code = 'WO'; $label = 'Week Off'; $color = '#94a3b8'; $bg = '#f1f5f9'; $curStreak = 0;
        } else { $curStreak = 0; }
        $detailDays[] = [
            'date'=>$rd['date'],'day'=>$rd['d'],'dow'=>$rd['dow'],
            'code'=>$code,'label'=>$label,'color'=>$color,'bg'=>$bg,
            'weekend'=>$rd['weekend'],'note'=>$attendanceNoteMap[$uid][$rd['date']] ?? ''
        ];
    }
    $employeeDetailJson[$uid] = [
        'id'=>$uid,'name'=>$e['full_name'],
        'code'=>$e['employee_code'] ?? '','designation'=>$e['designation'] ?? '',
        'location'=>$e['location'] ?? '','email'=>$e['email'] ?? '',
        'avatar'=>get_avatar_url($e['avatar'] ?? null, $e['full_name']),
        'days'=>$detailDays,'streak'=>$bestStreak,
    ];
}

$locations = [];
try {
    if ($hasLocation) $locations = $pdo->query("SELECT DISTINCT location FROM users WHERE location IS NOT NULL AND location != '' AND is_active = 1 ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

$departmentName = 'All Departments';
if ($deptFilter) {
    foreach ($departments as $department) {
        if ((int)$department['id'] === $deptFilter) {
            $departmentName = $department['name'];
            break;
        }
    }
}

$activityLog = $_SESSION['mar_activity_log'] ?? [];
$undoCount = count($_SESSION['mar_undo_stack'] ?? []);

/* PDF SUMMARY */
$reportRows = [];
$summaryCodes = ['P','A','H','HP','WO','OP','CL','PL','SL','other_leave'];
$rawCodeMap = [
    'P'=>'P', 'PRESENT'=>'P', 'LATE'=>'P',
    'A'=>'A', 'AA'=>'A', 'ABSENT'=>'A',
    'H'=>'H', 'HO'=>'H', 'HOLIDAY'=>'H',
    'HP'=>'HP', 'HD'=>'HP', 'HALF_DAY'=>'HP', 'HALF DAY'=>'HP',
    'WO'=>'WO', 'SAT'=>'WO', 'SUN'=>'WO', 'WEEKEND'=>'WO', 'WEEK OFF'=>'WO',
    'OP'=>'OP', 'OD'=>'OP', 'ON DUTY'=>'OP', 'WFH'=>'OP',
    'CL'=>'CL', 'CASUAL LEAVE'=>'CL',
    'PL'=>'PL', 'PAID LEAVE'=>'PL', 'PRIVILEGE LEAVE'=>'PL',
    'SL'=>'SL', 'SICK LEAVE'=>'SL',
    'EL'=>'other_leave', 'OL'=>'other_leave', 'OTHER LEAVE'=>'other_leave',
];
foreach ($employees as $employee) {
    $userId = (int)$employee['id'];
    $counts = array_fill_keys($summaryCodes, 0);
    $overtimeMinutes = 0;
    $lateDays = 0;
    $earlyDays = 0;
    $recordedDates = [];

    foreach ($attendanceMap[$userId] ?? [] as $date => $record) {
        $recordedDates[$date] = true;
        $status = strtolower(trim((string)($record['status'] ?? '')));
        $rawStatus = strtoupper(trim((string)($record['raw_status'] ?? '')));
        $code = $rawCodeMap[$rawStatus] ?? null;
        if ($code === null) {
            if (in_array($status, ['present','late'], true)) $code = 'P';
            elseif ($status === 'absent') $code = 'A';
            elseif ($status === 'holiday') $code = 'H';
            elseif ($status === 'half_day') $code = 'HP';
            elseif (in_array($status, ['weekend','week_off'], true)) $code = 'WO';
            elseif (in_array($status, ['wfh','on_duty','od'], true)) $code = 'OP';
            elseif ($status === 'leave') $code = 'other_leave';
        }
        if ($code !== null && isset($counts[$code])) $counts[$code]++;

        $otHours = (float)($record['overtime_hours'] ?? 0);
        $overtimeMinutes += $otHours > 0
            ? (int)round($otHours * 60)
            : max(0, (int)($record['overtime_minutes'] ?? 0));
        if ($status === 'late' || (int)($record['late_minutes'] ?? 0) > 0) $lateDays++;
        if ((int)($record['early_minutes'] ?? 0) > 0 || (int)($record['early_leave_minutes'] ?? 0) > 0) $earlyDays++;
    }

    foreach ($rangeDays as $rangeDay) {
        if ($rangeDay['is_holiday'] && empty($recordedDates[$rangeDay['date']])) $counts['H']++;
    }

    $totalLeave = $counts['CL'] + $counts['PL'] + $counts['SL'] + $counts['other_leave'];
    $totalPresent = $counts['P'] + $counts['HP'] + $counts['OP'];
    $totalPayDays = $counts['P'] + $counts['OP'] + ($counts['HP'] * 0.5);
    $reportRows[] = [
        'employee_code' => $employee['employee_code'] ?? '',
        'name' => $employee['full_name'],
        'counts' => $counts,
        'total_leave' => $totalLeave,
        'total_present' => $totalPresent,
        'total_pay_days' => $totalPayDays,
        'total_pay_days_display' => $totalPayDays == floor($totalPayDays)
            ? (string)(int)$totalPayDays
            : number_format($totalPayDays, 1, '.', ''),
        'overtime' => sprintf('%02d:%02d', intdiv($overtimeMinutes, 60), $overtimeMinutes % 60),
        'late_days' => $lateDays,
        'early_days' => $earlyDays,
    ];
}

/* CSV EXPORT */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . $rangeFileLabel . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Monthly Status Report (Summary Report)']);
    fputcsv($out, ['Company: ' . $PDF_CONFIG['company_name']]);
    fputcsv($out, ['Department: ' . $departmentName]);
    fputcsv($out, ['Period: ' . $rangeLabel]);
    fputcsv($out, ['Printed On: ' . date('M d Y H:i')]);
    fputcsv($out, []);
    fputcsv($out, ['Emp. Code','Employee Name','P','A','H','HP','WO','OP','CL','PL','SL','Other Leave','Total Leave','Total Present','Total Pay Days','Total OT in Hrs','Total Late By','Total Early By']);
    foreach ($reportRows as $row) {
        fputcsv($out, [
            $row['employee_code'], $row['name'],
            $row['counts']['P'], $row['counts']['A'], $row['counts']['H'], $row['counts']['HP'],
            $row['counts']['WO'], $row['counts']['OP'], $row['counts']['CL'], $row['counts']['PL'],
            $row['counts']['SL'], $row['counts']['other_leave'], $row['total_leave'],
            $row['total_present'], $row['total_pay_days_display'],
            $row['overtime'], $row['late_days'], $row['early_days'],
        ]);
    }
    fclose($out);
    exit;
}

$flash = get_flashes();
$analyticsData = [];
if ($tab === 'analytics') {
    $dailyTrend = [];
    foreach ($rangeDays as $rd) $dailyTrend[$rd['date']] = ['present'=>0,'absent'=>0,'leave'=>0,'wfh'=>0];
    foreach ($attendanceMap as $uid => $days) {
        if (!in_array($uid, $validEmpIds)) continue;
        foreach ($days as $dateKey => $record) {
            if (!isset($dailyTrend[$dateKey])) continue;
            $status = $record['status'] ?? '';
            if (isset($dailyTrend[$dateKey][$status])) $dailyTrend[$dateKey][$status]++;
        }
    }
    $topData = array_slice($summary, 0, 10);
    $absentData = $summary;
    usort($absentData, fn($a, $b) => $b['absent'] <=> $a['absent']);
    $absentData = array_slice(array_filter($absentData, fn($row) => $row['absent'] > 0), 0, 10);
    $analyticsData = [
        'trend' => [
            'labels' => array_map(fn($date) => date('d M', strtotime($date)), array_keys($dailyTrend)),
            'present' => array_column($dailyTrend, 'present'),
            'absent' => array_column($dailyTrend, 'absent'),
            'leave' => array_column($dailyTrend, 'leave'),
            'wfh' => array_column($dailyTrend, 'wfh'),
        ],
        'stats' => array_intersect_key($stats, array_flip(['present','absent','leave','wfh','half','holiday'])),
        'top' => [
            'labels' => array_map(fn($row) => explode(' ', $row['emp']['full_name'])[0], $topData),
            'present' => array_column($topData, 'present'),
        ],
        'absent' => [
            'labels' => array_map(fn($row) => explode(' ', $row['emp']['full_name'])[0], $absentData),
            'absent' => array_column($absentData, 'absent'),
        ],
    ];
}
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance-summary-report-print.css">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/monthly-attendance-report-manager.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js" defer></script>


<div class="mar-page"
    data-csrf="<?= e(csrf_token()) ?>"
    data-csrf-name="<?= e(CSRF_TOKEN_NAME) ?>"
    data-employee-details="<?= e(json_encode($employeeDetailJson, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"
    data-range-file-label="<?= e($rangeFileLabel) ?>"
    data-auto-print="<?= isset($_GET['auto_print']) && $_GET['auto_print'] === '1' ? '1' : '0' ?>"
    data-chart-config="<?= e(json_encode($analyticsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="mar-hero">
        <div class="mar-hero-inner">
            <div>
                <h1><i class="bi bi-bar-chart-line-fill"></i> Attendance Report</h1>
                <p>
                    <span class="mar-hero-pill"><i class="bi bi-calendar3"></i> <?= e($rangeLabel) ?></span>
                    <span class="mar-hero-pill"><?= count($rangeDays) ?> days</span>
                    <span class="mar-hero-pill"><?= number_format($stats['records']) ?> records</span>
                    <?php if ($attendanceRate > 0): ?>
                    <span class="mar-hero-pill"><i class="bi bi-graph-up-arrow"></i> <?= $attendanceRate ?>% rate</span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="mar-hero-actions">
                <button type="button" class="mar-hero-btn primary" onclick="openPdfDesigner()"><i class="bi bi-palette-fill"></i> PDF Designer</button>
                <button type="button" class="mar-hero-btn" onclick="openBulkAdvancedModal()"><i class="bi bi-sliders"></i> Bulk</button>
                <button type="button" class="mar-hero-btn ghost-icon" onclick="openShortcutsModal()" title="Shortcuts (?)"><i class="bi bi-keyboard"></i></button>
                <button type="button" class="mar-hero-btn" onclick="downloadPDF()" title="Print / Save summary report as PDF"><i class="bi bi-file-earmark-pdf"></i> Print / Save PDF</button>
                <button type="button" class="mar-hero-btn ghost-icon" onclick="exportXlsx()" title="Excel"><i class="bi bi-file-earmark-spreadsheet"></i></button>
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="mar-hero-btn ghost-icon" title="CSV"><i class="bi bi-download"></i></a>
            </div>
        </div>
    </div>

    <!-- STICKY TOOLBAR -->
    <div class="mar-sticky-toolbar" id="stickyToolbar">
        <div class="mar-sticky-title"><i class="bi bi-funnel-fill" style="color:var(--mar-primary);"></i> Filters</div>
        <div style="font-size:12px;color:var(--mar-muted);font-weight:600;" class="d-none d-md-block">
            <?= count($employees) ?> employees shown
        </div>
        <div class="mar-sticky-actions">
            <div class="mar-view-switch">
                <button class="mar-view-btn <?= $viewMode === 'grid' ? 'active' : '' ?>" onclick="setViewMode('grid')"><i class="bi bi-grid-3x3-gap-fill"></i> Grid</button>
                <button class="mar-view-btn <?= $viewMode === 'compact' ? 'active' : '' ?>" onclick="setViewMode('compact')"><i class="bi bi-list-ul"></i> Compact</button>
                <button class="mar-view-btn <?= $viewMode === 'heatmap' ? 'active' : '' ?>" onclick="setViewMode('heatmap')"><i class="bi bi-grid-fill"></i> Heatmap</button>
            </div>
            <button type="button" class="mar-btn" onclick="toggleFullscreen()"><i class="bi bi-arrows-fullscreen"></i></button>
        </div>
    </div>

    <!-- KPI -->
    <div class="mar-kpi-grid">
        <div class="mar-kpi" style="--mar-c:#4f46e5;--mar-bg:#eef2ff;">
            <div class="mar-kpi-top">
                <div class="mar-kpi-icon"><i class="bi bi-people-fill"></i></div>
                <span class="mar-kpi-trend neutral"><i class="bi bi-activity"></i> Active</span>
            </div>
            <div class="mar-kpi-val"><?= number_format($stats['emp']) ?></div>
            <div class="mar-kpi-lbl">Employees</div>
            <div class="mar-kpi-spark">
                <?php for ($i = 0; $i < 12; $i++): ?><div class="mar-kpi-spark-bar" style="height: <?= rand(40, 100) ?>%;"></div><?php endfor; ?>
            </div>
        </div>
        <div class="mar-kpi" style="--mar-c:#10b981;--mar-bg:#d1fae5;">
            <div class="mar-kpi-top">
                <div class="mar-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
                <span class="mar-kpi-trend"><i class="bi bi-arrow-up"></i> Present</span>
            </div>
            <div class="mar-kpi-val"><?= number_format($stats['present']) ?></div>
            <div class="mar-kpi-lbl">Present Records</div>
            <div class="mar-kpi-spark">
                <?php for ($i = 0; $i < 12; $i++): ?><div class="mar-kpi-spark-bar" style="height: <?= rand(50, 100) ?>%;"></div><?php endfor; ?>
            </div>
        </div>
        <div class="mar-kpi" style="--mar-c:#ef4444;--mar-bg:#fee2e2;">
            <div class="mar-kpi-top">
                <div class="mar-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
                <span class="mar-kpi-trend <?= $stats['absent'] > 0 ? 'down' : '' ?>"><i class="bi bi-arrow-down"></i> Absent</span>
            </div>
            <div class="mar-kpi-val"><?= number_format($stats['absent']) ?></div>
            <div class="mar-kpi-lbl">Absent Records</div>
        </div>
        <div class="mar-kpi" style="--mar-c:#a855f7;--mar-bg:#f3e8ff;">
            <div class="mar-kpi-top"><div class="mar-kpi-icon"><i class="bi bi-airplane-fill"></i></div></div>
            <div class="mar-kpi-val"><?= number_format($stats['leave']) ?></div>
            <div class="mar-kpi-lbl">Leave</div>
        </div>
        <div class="mar-kpi" style="--mar-c:#0ea5e9;--mar-bg:#e0f2fe;">
            <div class="mar-kpi-top"><div class="mar-kpi-icon"><i class="bi bi-house-fill"></i></div></div>
            <div class="mar-kpi-val"><?= number_format($stats['wfh']) ?></div>
            <div class="mar-kpi-lbl">WFH</div>
        </div>
        <div class="mar-kpi" style="--mar-c:#14b8a6;--mar-bg:#ccfbf1;">
            <div class="mar-kpi-top">
                <div class="mar-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <span class="mar-kpi-trend <?= $attendanceRate >= 90 ? '' : ($attendanceRate >= 75 ? 'neutral' : 'down') ?>">
                    <?= $attendanceRate >= 90 ? 'Excellent' : ($attendanceRate >= 75 ? 'Good' : 'Low') ?>
                </span>
            </div>
            <div class="mar-kpi-val"><?= $attendanceRate ?>%</div>
            <div class="mar-kpi-lbl">Attendance Rate</div>
            <div class="mar-rate-bar" style="margin-top:8px;">
                <div class="mar-rate-fill" style="width:<?= $attendanceRate ?>%;background:<?= $attendanceRate >= 90 ? '#10b981' : ($attendanceRate >= 75 ? '#f59e0b' : '#ef4444') ?>;"></div>
            </div>
        </div>
    </div>

    <!-- ACTIVITY -->
    <?php if (!empty($activityLog)): ?>
    <div class="mar-activity-panel">
        <div class="mar-activity-title">
            <i class="bi bi-clock-history" style="color:var(--mar-primary);"></i> Recent Activity
            <a href="?clear_undo=1" style="margin-left:auto;font-size:11px;color:var(--mar-muted);text-decoration:none;font-weight:700;" onclick="return confirm('Clear undo history?');">
                <i class="bi bi-x-circle"></i> Clear
            </a>
        </div>
        <div class="mar-activity-list">
            <?php foreach (array_slice($activityLog, 0, 6) as $log): ?>
                <div class="mar-activity-item">
                    <span><strong><?= e($log['action']) ?>:</strong> <?= e($log['details']) ?></span>
                    <span class="mar-activity-time"><?= date('H:i:s', strtotime($log['time'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABS -->
    <div class="mar-tabs">
        <a href="?<?= http_build_query(array_merge($_GET, ['tab'=>'grid'])) ?>" class="mar-tab <?= $tab === 'grid' ? 'active' : '' ?>"><i class="bi bi-grid-3x3-gap-fill"></i> Grid</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['tab'=>'summary'])) ?>" class="mar-tab <?= $tab === 'summary' ? 'active' : '' ?>"><i class="bi bi-table"></i> Summary</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['tab'=>'insights'])) ?>" class="mar-tab <?= $tab === 'insights' ? 'active' : '' ?>"><i class="bi bi-lightbulb-fill"></i> Insights</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['tab'=>'analytics'])) ?>" class="mar-tab <?= $tab === 'analytics' ? 'active' : '' ?>"><i class="bi bi-bar-chart-fill"></i> Analytics</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['tab'=>'hidden'])) ?>" class="mar-tab <?= $tab === 'hidden' ? 'active' : '' ?>">
            <i class="bi bi-eye-slash-fill"></i> Hidden
            <?php if (count($hiddenEmployees) > 0): ?><span class="tab-count"><?= count($hiddenEmployees) ?></span><?php endif; ?>
        </a>
        <button type="button" class="mar-tab" onclick="openPdfDesigner()"><i class="bi bi-palette-fill"></i> PDF Designer</button>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" class="mar-filter-bar" id="filterForm">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input type="hidden" name="view" value="<?= e($viewMode) ?>">
        <div class="mar-filter-row">
            <div class="mar-search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="marSearch" value="<?= e($search) ?>" placeholder="Search employee or code...">
                <span class="mar-search-kbd">/</span>
            </div>
            <?php if (!empty($departments)): ?>
            <select name="dept" class="mar-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <?php if (!empty($locations)): ?>
            <select name="loc" class="mar-select" onchange="this.form.submit()">
                <option value="">All Locations</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= e($loc) ?>" <?= $locFilter === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <select name="status_filter" class="mar-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="present" <?= $statusFilter === 'present' ? 'selected' : '' ?>>Has Present</option>
                <option value="absent" <?= $statusFilter === 'absent' ? 'selected' : '' ?>>Has Absent</option>
                <option value="leave" <?= $statusFilter === 'leave' ? 'selected' : '' ?>>Has Leave</option>
                <option value="wfh" <?= $statusFilter === 'wfh' ? 'selected' : '' ?>>Has WFH</option>
            </select>
            <select name="month" class="mar-select" onchange="this.form.submit()">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= substr($monthNames[$m], 0, 3) ?></option>
                <?php endfor; ?>
            </select>
            <select name="year" class="mar-select" onchange="this.form.submit()">
                <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                    <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <div class="mar-date-pill">
                <i class="bi bi-calendar-range"></i>
                <input type="date" name="from" value="<?= e($dateFrom) ?>">
                <span style="opacity:0.5;">→</span>
                <input type="date" name="to" value="<?= e($dateTo) ?>">
            </div>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;color:var(--mar-muted);padding:0 8px;cursor:pointer;">
                <input type="checkbox" name="hidden" value="1" <?= $includeHidden ? 'checked' : '' ?> onchange="this.form.submit()"> Hidden
            </label>
            <button type="submit" class="mar-btn primary"><i class="bi bi-check-lg"></i> Apply</button>
            <a href="monthly_attendance-report_manage.php" class="mar-btn"><i class="bi bi-x-lg"></i></a>
        </div>
        <div class="mar-chips">
            <span class="mar-chips-lbl">Quick:</span>
            <?php
            $presets = [
                'Today' => [date('Y-m-d'), date('Y-m-d')],
                'This Month' => [date('Y-m-01'), date('Y-m-t')],
                'Last Month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
                'Last 7 Days' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')],
                'Last 30 Days' => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
                'This Year' => [date('Y-01-01'), date('Y-12-31')],
            ];
            foreach ($presets as $label => [$f, $t]):
                $isActive = ($dateFrom === $f && $dateTo === $t);
            ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['from'=>$f,'to'=>$t])) ?>" class="mar-chip <?= $isActive ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
            <span style="font-size:11px;color:var(--mar-muted-2);margin-left:auto;font-weight:700;">
                <?= date('d M Y', $fromTs) ?> — <?= date('d M Y', $toTs) ?>
            </span>
        </div>
    </form>

    <!-- CONTENT -->
    <?php if ($tab === 'hidden'): ?>
        <div style="background:rgba(245,158,11,0.08);border:1.5px solid rgba(245,158,11,0.3);border-radius:14px;padding:16px 20px;margin-bottom:16px;">
            <strong><i class="bi bi-eye-slash-fill"></i> Hidden Employees</strong> — These don't appear in the sheet.
        </div>
        <?php if (empty($hiddenEmployees)): ?>
            <div class="mar-grid-wrap"><div style="padding:80px 20px;text-align:center;color:var(--mar-muted-2);">
                <i class="bi bi-eye-slash" style="font-size:60px;opacity:0.3;display:block;margin-bottom:14px;"></i>
                <h5 style="margin:0 0 6px;">No hidden employees</h5>
            </div></div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;">
                <?php foreach ($hiddenEmployees as $e): ?>
                    <div style="background:var(--mar-card);border:1.5px solid var(--mar-border);border-radius:14px;padding:16px;display:flex;align-items:center;gap:12px;">
                        <img src="<?= e(get_avatar_url($e['avatar'] ?? null, $e['full_name'])) ?>" style="width:46px;height:46px;border-radius:50%;" alt="">
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:13.5px;font-weight:800;"><?= e($e['full_name']) ?></div>
                            <div style="font-size:11.5px;color:var(--mar-muted-2);margin-top:2px;"><?= e($e['employee_code'] ?? '') ?></div>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="unhide_employee">
                            <input type="hidden" name="user_id" value="<?= (int)$e['id'] ?>">
                            <button type="submit" class="mar-btn primary" style="padding:8px 12px;font-size:11.5px;"><i class="bi bi-eye-fill"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'insights'): ?>
        <div class="mar-insight-grid">
            <?php if (!empty($insights['top_performer'])): $tp = $insights['top_performer']; ?>
            <div class="mar-insight-card" style="--ic:#fbbf24;--ic-soft:#fef3c7;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-trophy-fill"></i></div><div class="mar-insight-title">Top Performer</div></div>
                <div class="mar-insight-name"><?= e($tp['emp']['full_name']) ?></div>
                <div class="mar-insight-sub"><?= e($tp['emp']['designation'] ?? '') ?></div>
                <div class="mar-insight-big" style="margin-top:12px;"><?= $tp['rate'] ?>%</div>
                <div style="font-size:11.5px;color:var(--mar-muted);margin-top:6px;font-weight:700;"><?= $tp['present'] ?> present days</div>
            </div>
            <?php endif; ?>

            <?php if (!empty($insights['most_absent'])): $ma = $insights['most_absent']; ?>
            <div class="mar-insight-card" style="--ic:#ef4444;--ic-soft:#fee2e2;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-exclamation-triangle-fill"></i></div><div class="mar-insight-title">Needs Attention</div></div>
                <div class="mar-insight-name"><?= e($ma['emp']['full_name']) ?></div>
                <div class="mar-insight-sub"><?= e($ma['emp']['designation'] ?? '') ?></div>
                <div class="mar-insight-big" style="margin-top:12px;"><?= $ma['absent'] ?></div>
                <div style="font-size:11.5px;color:var(--mar-muted);margin-top:6px;font-weight:700;">absent days</div>
            </div>
            <?php endif; ?>

            <div class="mar-insight-card" style="--ic:#4f46e5;--ic-soft:#eef2ff;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-bar-chart-fill"></i></div><div class="mar-insight-title">Team Average</div></div>
                <div class="mar-insight-big"><?= $insights['avg_rate'] ?>%</div>
                <div class="mar-insight-sub" style="margin-top:8px;">Overall rate</div>
                <div class="mar-rate-bar" style="margin-top:12px;"><div class="mar-rate-fill" style="width:<?= $insights['avg_rate'] ?>%;background:<?= $insights['avg_rate'] >= 90 ? '#10b981' : ($insights['avg_rate'] >= 75 ? '#f59e0b' : '#ef4444') ?>;"></div></div>
            </div>

            <div class="mar-insight-card" style="--ic:#10b981;--ic-soft:#d1fae5;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-star-fill"></i></div><div class="mar-insight-title">Perfect Attendance</div></div>
                <div class="mar-insight-big"><?= count($insights['perfect_attendance']) ?></div>
                <div class="mar-insight-sub" style="margin-top:8px;">employees with 95%+ rate</div>
                <?php if (!empty($insights['perfect_attendance'])): ?>
                <div class="mar-insight-list">
                    <?php foreach (array_slice($insights['perfect_attendance'], 0, 5) as $p): ?>
                    <div class="mar-insight-list-item">
                        <span class="mar-insight-list-name"><?= e($p['emp']['full_name']) ?></span>
                        <span class="mar-insight-list-val" style="color:#10b981;"><?= $p['rate'] ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($insights['needs_attention'])): ?>
        <div class="mar-insight-card" style="--ic:#f59e0b;--ic-soft:#fef3c7;margin-bottom:16px;">
            <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-exclamation-circle-fill"></i></div><div class="mar-insight-title">Attention Required</div></div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;margin-top:12px;">
                <?php foreach ($insights['needs_attention'] as $na): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:12px;background:var(--mar-card-2);border-radius:10px;cursor:pointer;" onclick="openDrawer(<?= (int)$na['emp']['id'] ?>)">
                    <img src="<?= e(get_avatar_url($na['emp']['avatar'] ?? null, $na['emp']['full_name'])) ?>" style="width:38px;height:38px;border-radius:50%;" alt="">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:12.5px;font-weight:800;"><?= e($na['emp']['full_name']) ?></div>
                        <div style="font-size:10.5px;color:var(--mar-muted);margin-top:2px;"><?= $na['absent'] ?> absences • <?= $na['rate'] ?>%</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    <?php elseif ($tab === 'grid'): ?>
        <?php if (empty($employees)): ?>
            <div class="mar-grid-wrap"><div style="padding:80px 20px;text-align:center;color:var(--mar-muted-2);">
                <i class="bi bi-people" style="font-size:60px;opacity:0.3;display:block;margin-bottom:14px;"></i>
                <h5 style="margin:0 0 6px;color:var(--mar-text);">No employees found</h5>
                <form method="POST" style="display:inline;margin-top:10px;">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="sync_employees">
                    <button type="submit" class="mar-btn primary"><i class="bi bi-cloud-upload-fill"></i> Sync Employees</button>
                </form>
            </div></div>
        <?php else: ?>
            <div class="mar-grid-wrap" id="gridWrap">
                <div class="mar-grid-scroll">
                    <table class="mar-grid" id="attGrid">
                        <thead>
                            <tr>
                                <th class="sticky-col"><input type="checkbox" class="mar-check" id="selectAllTop" onchange="toggleAllFromTop(this)"></th>
                                <th class="sticky-col-2">Employee / Designation</th>
                                <?php foreach ($rangeDays as $rd):
                                    $cls = [];
                                    if ($rd['weekend']) $cls[] = 'weekend';
                                    if ($rd['saturday']) $cls[] = 'saturday';
                                    if ($rd['is_holiday']) $cls[] = 'holiday-col';
                                    if ($rd['today']) $cls[] = 'today-col';
                                ?>
                                    <th class="<?= implode(' ', $cls) ?>" title="<?= date('D, d M Y', strtotime($rd['date'])) ?><?= $rd['is_holiday'] ? ' — ' . e($rd['holiday']['name']) : '' ?>">
                                        <?= $rd['d'] ?>
                                        <div style="font-size:8px;opacity:0.7;font-weight:600;"><?= $rd['dow_short'] ?></div>
                                    </th>
                                <?php endforeach; ?>
                                <th style="background:#d1fae5;color:#059669;min-width:34px;">P</th>
                                <th style="background:#fee2e2;color:#dc2626;min-width:34px;">A</th>
                                <th style="background:#ede9fe;color:#7c3aed;min-width:34px;">L</th>
                                <th style="background:#e0f2fe;color:#0369a1;min-width:38px;">W</th>
                                <th style="background:#fef3c7;color:#d97706;min-width:42px;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $idx => $e):
                                $uid = (int)$e['id'];
                                $empDays = $attendanceMap[$uid] ?? [];
                                $cnt = ['present' => 0, 'absent' => 0, 'leave' => 0, 'wfh' => 0, 'half' => 0];
                                foreach ($empDays as $dateKey => $r) {
                                    $st = $r['status'] ?? '';
                                    if ($st === 'half_day') $cnt['half']++;
                                    elseif (isset($cnt[$st])) $cnt[$st]++;
                                }
                                $totalMarks = $cnt['present'] + $cnt['absent'] + $cnt['leave'] + $cnt['wfh'] + $cnt['half'];
                                $rate = $totalMarks > 0 ? round((($cnt['present'] + $cnt['wfh'] + $cnt['half'] * 0.5) / $totalMarks) * 100) : 0;
                            ?>
                                <tr data-user-id="<?= $uid ?>">
                                    <td class="sticky-col">
                                        <input type="checkbox" class="mar-check row-check" value="<?= $uid ?>" onchange="updateBulkBar()">
                                    </td>
                                    <td class="sticky-col-2">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                            <div style="min-width:0;flex:1;cursor:pointer;display:flex;align-items:center;gap:10px;" onclick="openDrawer(<?= $uid ?>)">
                                                <img src="<?= e(get_avatar_url($e['avatar'] ?? null, $e['full_name'])) ?>" style="width:34px;height:34px;border-radius:50%;flex-shrink:0;" alt="">
                                                <div style="min-width:0;">
                                                    <div class="mar-emp-name mar-emp-name-click"><?= e($e['full_name']) ?></div>
                                                    <?php if (!empty($e['designation'])): ?>
                                                        <div class="mar-emp-meta"><?= e(mb_substr($e['designation'], 0, 40)) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <button type="button" class="mar-hide-btn" onclick="event.stopPropagation();hideEmployee(<?= $uid ?>, '<?= e(addslashes($e['full_name'])) ?>')" title="Hide">
                                                <i class="bi bi-eye-slash"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <?php foreach ($rangeDays as $rd):
                                        $rec = $empDays[$rd['date']] ?? null;
                                        $displayCode = '';
                                        $meta = null;
                                        $hasNote = !empty($attendanceNoteMap[$uid][$rd['date']]);
                                        $cellClass = [];
                                        $isAutoWknd = false;
                                        $cellStyle = '';

                                        if ($rd['weekend']) $cellClass[] = 'weekend';
                                        if ($rd['saturday']) $cellClass[] = 'saturday-cell';
                                        if ($rd['is_holiday']) $cellClass[] = 'holiday-cell';

                                        // AUTO SAT/SUN LOGIC (data-safe)
                                        if ($rd['holiday']) {
                                            $displayCode = 'HO';
                                            if ($rec) {
                                                $meta = statusMeta($rec['status'] ?? '', $STATUS_MAP);
                                                $cellClass[] = 'has-underlying-data';
                                                $cellStyle = "background:{$meta['bg']};color:{$meta['color']};";
                                            }
                                        } elseif ($rd['sunday']) {
                                            $displayCode = 'SUN';
                                            $isAutoWknd = true;
                                            $cellClass[] = 'auto-sun';
                                            $cellStyle = 'background:linear-gradient(135deg,#fee2e2,#fecaca);color:#991b1b;';
                                            if ($rec) {
                                                $meta = statusMeta($rec['status'] ?? '', $STATUS_MAP);
                                                $cellClass[] = 'has-underlying-data';
                                            }
                                        } elseif ($rd['saturday']) {
                                            $displayCode = 'SAT';
                                            $isAutoWknd = true;
                                            $cellClass[] = 'auto-sat';
                                            $cellStyle = 'background:linear-gradient(135deg,#fef3c7,#fde68a);color:#b45309;';
                                            if ($rec) {
                                                $meta = statusMeta($rec['status'] ?? '', $STATUS_MAP);
                                                $cellClass[] = 'has-underlying-data';
                                            }
                                        } elseif ($rec) {
                                            $meta = statusMeta($rec['status'] ?? '', $STATUS_MAP);
                                            $displayCode = $meta['code'];
                                            $cellStyle = "background:{$meta['bg']};color:{$meta['color']};";
                                        } else {
                                            $cellClass[] = 'not-marked';
                                        }

                                        // Title
                                        $titleParts = [e($e['full_name']), date('d M Y', strtotime($rd['date']))];
                                        if ($isAutoWknd) {
                                            $titleParts[] = $rd['sunday'] ? 'Sunday (Week Off)' : 'Saturday (Week Off)';
                                            if ($rec && $meta) $titleParts[] = 'Actual: ' . ($meta['label'] ?? '');
                                        } elseif ($rd['is_holiday']) {
                                            $titleParts[] = e($rd['holiday']['name']);
                                        } elseif ($rec && $meta) {
                                            $titleParts[] = $meta['label'] ?? '';
                                        } else {
                                            $titleParts[] = 'Not Marked';
                                        }
                                    ?>
                                        <td class="<?= implode(' ', $cellClass) ?>"
                                            style="<?= $cellStyle ?>"
                                            data-user-id="<?= $uid ?>" data-date="<?= $rd['date'] ?>"
                                            data-day="<?= $rd['d'] ?>" data-name="<?= e($e['full_name']) ?>"
                                            data-designation="<?= e($e['designation'] ?? '') ?>"
                                            data-avatar="<?= e(get_avatar_url($e['avatar'] ?? null, $e['full_name'])) ?>"
                                            data-status="<?= $rec ? e($rec['status'] ?? '') : '' ?>"
                                            data-actual-code="<?= $rec && $meta ? e($meta['code'] ?? '') : '' ?>"
                                            data-auto-wknd="<?= $isAutoWknd ? '1' : '0' ?>"
                                            data-note="<?= $hasNote ? e($attendanceNoteMap[$uid][$rd['date']]) : '' ?>"
                                            title="<?= implode(' • ', $titleParts) ?>"
                                            onclick="openEditModal(this)">
                                            <?= e($displayCode) ?>
                                            <?php if ($hasNote): ?><span style="position:absolute;top:1px;right:2px;font-size:8px;color:#f59e0b;">📝</span><?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td style="background:#d1fae5;color:#059669;font-weight:900;"><?= $cnt['present'] ?: '' ?></td>
                                    <td style="background:#fee2e2;color:#dc2626;font-weight:900;"><?= $cnt['absent'] ?: '' ?></td>
                                    <td style="background:#ede9fe;color:#7c3aed;font-weight:900;"><?= $cnt['leave'] ?: '' ?></td>
                                    <td style="background:#e0f2fe;color:#0369a1;font-weight:900;"><?= $cnt['wfh'] ?: '' ?></td>
                                    <td style="background:#fef3c7;color:#d97706;font-weight:900;"><?= $rate ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mar-legend">
                <strong style="color:var(--mar-muted);">Legend:</strong>
                <?php foreach (['P','AA','CL','WFH','HD','OD'] as $code):
                    if (!isset($STATUS_MAP[$code])) continue;
                    $m = $STATUS_MAP[$code];
                ?>
                    <span class="mar-legend-item">
                        <span class="mar-legend-dot" style="background:<?= $m['bg'] ?>;color:<?= $m['color'] ?>;"><?= e($m['code']) ?></span>
                        <?= e($m['label']) ?>
                    </span>
                <?php endforeach; ?>
                <span class="mar-legend-item">
                    <span class="mar-legend-dot" style="background:#fde68a;color:#b45309;">SAT</span> Saturday
                </span>
                <span class="mar-legend-item">
                    <span class="mar-legend-dot" style="background:#fecaca;color:#991b1b;">SUN</span> Sunday
                </span>
                <span style="margin-left:auto;color:var(--mar-muted-2);font-weight:600;font-size:11px;">
                    <i class="bi bi-info-circle"></i> Click cell • <b>Shift+Drag</b> multi • <b>P/A/L/W/H</b> mark
                </span>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'summary'): ?>
        <div class="mar-grid-wrap">
            <div style="overflow: auto; max-height: 72vh;">
                <table class="mar-summary-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Employee</th><th>Designation</th>
                            <th style="text-align:center;">Present</th>
                            <th style="text-align:center;">Absent</th>
                            <th style="text-align:center;">Leave</th>
                            <th style="text-align:center;">WFH</th>
                            <th style="text-align:center;">Half</th>
                            <th style="text-align:center;">Total</th>
                            <th style="text-align:center;">Not Marked</th>
                            <th style="text-align:center;">Hours</th>
                            <th>Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary as $i => $r):
                            $rateClass = $r['rate'] >= 90 ? 'green' : ($r['rate'] >= 75 ? 'amber' : 'red');
                        ?>
                            <tr>
                                <td><strong style="color:var(--mar-muted-2);"><?= $i + 1 ?></strong></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;cursor:pointer;" onclick="openDrawer(<?= (int)$r['emp']['id'] ?>)">
                                        <img src="<?= e(get_avatar_url($r['emp']['avatar'] ?? null, $r['emp']['full_name'])) ?>" style="width:38px;height:38px;border-radius:50%;object-fit:cover;" alt="">
                                        <div>
                                            <div style="font-weight:800;font-size:13px;"><?= e($r['emp']['full_name']) ?></div>
                                            <?php if (!empty($r['emp']['employee_code'])): ?>
                                                <div style="font-size:10.5px;color:var(--mar-muted-2);font-family:monospace;margin-top:2px;"><?= e($r['emp']['employee_code']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><small style="color:var(--mar-muted);font-weight:600;"><?= e($r['emp']['designation'] ?? '—') ?></small></td>
                                <td style="text-align:center;"><span style="background:#d1fae5;color:#059669;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['present'] ?></span></td>
                                <td style="text-align:center;"><span style="background:#fee2e2;color:#dc2626;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['absent'] ?></span></td>
                                <td style="text-align:center;"><span style="background:#ede9fe;color:#7c3aed;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['leave'] ?></span></td>
                                <td style="text-align:center;"><span style="background:#e0f2fe;color:#0369a1;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['wfh'] ?></span></td>
                                <td style="text-align:center;"><span style="background:#cffafe;color:#0e7490;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['half'] ?></span></td>
                                <td style="text-align:center;"><strong><?= $r['total'] ?></strong></td>
                                <td style="text-align:center;"><?php if ($r['not_marked'] > 0): ?><span style="background:rgba(148,163,184,0.2);color:#64748b;padding:4px 12px;border-radius:20px;font-size:11.5px;font-weight:800;"><?= $r['not_marked'] ?></span><?php else: ?><span style="color:#10b981;font-size:16px;">✓</span><?php endif; ?></td>
                                <td style="text-align:center;"><strong style="color:var(--mar-primary);"><?= number_format($r['hours'], 1) ?>h</strong></td>
                                <td style="min-width:160px;">
                                    <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:800;"><span><?= $r['rate'] ?>%</span></div>
                                    <div class="mar-rate-bar"><div class="mar-rate-fill" style="width:<?= $r['rate'] ?>%;background:<?= $rateClass === 'green' ? '#10b981' : ($rateClass === 'amber' ? '#f59e0b' : '#ef4444') ?>;"></div></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:16px;margin-bottom:20px;">
            <div class="mar-insight-card" style="--ic:#4f46e5;--ic-soft:#eef2ff;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-graph-up"></i></div><div class="mar-insight-title">Daily Trend</div></div>
                <div style="position:relative;height:280px;"><canvas id="trendChart"></canvas></div>
            </div>
            <div class="mar-insight-card" style="--ic:#a855f7;--ic-soft:#f3e8ff;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-pie-chart-fill"></i></div><div class="mar-insight-title">Distribution</div></div>
                <div style="position:relative;height:280px;"><canvas id="statusChart"></canvas></div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="mar-insight-card" style="--ic:#10b981;--ic-soft:#d1fae5;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-trophy-fill"></i></div><div class="mar-insight-title">Top Performers</div></div>
                <div style="position:relative;height:280px;"><canvas id="topChart"></canvas></div>
            </div>
            <div class="mar-insight-card" style="--ic:#ef4444;--ic-soft:#fee2e2;">
                <div class="mar-insight-head"><div class="mar-insight-icon"><i class="bi bi-exclamation-triangle-fill"></i></div><div class="mar-insight-title">Most Absences</div></div>
                <div style="position:relative;height:280px;"><canvas id="absentChart"></canvas></div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- FAB -->
<div class="mar-fab-wrap">
    <div class="mar-fab-menu" id="fabMenu">
        <button class="mar-fab-item" onclick="openBulkAdvancedModal();toggleFAB()"><i class="bi bi-sliders"></i> Advanced Bulk</button>
        <button class="mar-fab-item" onclick="openCopyFromModal();toggleFAB()"><i class="bi bi-files"></i> Copy From Date</button>
        <button class="mar-fab-item" onclick="downloadPDF();toggleFAB()"><i class="bi bi-file-earmark-pdf"></i> Export PDF</button>
        <button class="mar-fab-item" onclick="openShortcutsModal();toggleFAB()"><i class="bi bi-keyboard"></i> Shortcuts</button>
    </div>
    <button class="mar-fab" id="fabBtn" onclick="toggleFAB()"><i class="bi bi-plus-lg"></i></button>
</div>

<!-- BULK ADVANCED MODAL -->
<div class="mar-modal-overlay" id="bulkAdvancedModal">
    <div class="mar-modal wide">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title"><i class="bi bi-sliders"></i> Advanced Bulk Edit</h5><div class="mar-modal-sub">Multiple employees × Date range</div></div>
            <button type="button" class="mar-modal-close" onclick="closeBulkAdvancedModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div class="mar-field">
                <label>Selected Employees</label>
                <div style="padding:12px 16px;background:var(--mar-primary-soft);border-radius:11px;font-size:13px;font-weight:700;">
                    <strong id="bulkAdvCount" style="color:var(--mar-primary);">0</strong> employee(s)
                </div>
            </div>
            <div class="mar-field-row">
                <div class="mar-field"><label>From Date</label><input type="date" id="bulkAdvFrom" value="<?= e($dateFrom) ?>"></div>
                <div class="mar-field"><label>To Date</label><input type="date" id="bulkAdvTo" value="<?= e($dateTo) ?>"></div>
            </div>
            <div class="mar-field">
                <label>Status to Apply</label>
                <select id="bulkAdvStatus">
                    <option value="present">Present (P)</option>
                    <option value="absent">Absent (A)</option>
                    <option value="leave">Leave (L)</option>
                    <option value="wfh">WFH</option>
                    <option value="half_day">Half Day (HD)</option>
                    <option value="holiday">Holiday (HO)</option>
                </select>
            </div>
            <label class="mar-check-line"><input type="checkbox" id="bulkAdvSkipWeekends" checked> Skip Weekends (Sat/Sun)</label>
            <label class="mar-check-line"><input type="checkbox" id="bulkAdvSkipHolidays" checked> Skip Gazetted Holidays</label>
            <label class="mar-check-line"><input type="checkbox" id="bulkAdvSkipExisting"> Skip Existing Records</label>
            <div class="mar-field" style="margin-top:14px;">
                <label>Note (optional)</label>
                <input type="text" id="bulkAdvNote" placeholder="e.g. Bulk mark from import...">
            </div>
        </div>
        <div class="mar-modal-actions">
            <button type="button" class="mar-modal-btn ghost" onclick="closeBulkAdvancedModal()">Cancel</button>
            <button type="button" class="mar-modal-btn primary" onclick="submitBulkAdvanced()"><i class="bi bi-check-lg"></i> Apply</button>
        </div>
    </div>
</div>

<!-- COPY FROM DATE -->
<div class="mar-modal-overlay" id="copyFromModal">
    <div class="mar-modal">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title"><i class="bi bi-files"></i> Copy From Date</h5><div class="mar-modal-sub">Copy attendance from one date to range</div></div>
            <button type="button" class="mar-modal-close" onclick="closeCopyFromModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div class="mar-field">
                <label>Selected Employees</label>
                <div style="padding:12px 16px;background:var(--mar-primary-soft);border-radius:11px;font-size:13px;font-weight:700;">
                    <strong id="copyFromCount" style="color:var(--mar-primary);">0</strong> employee(s)
                </div>
            </div>
            <div class="mar-field"><label>Source Date</label><input type="date" id="copyFromSource" value="<?= e($dateFrom) ?>"><small>Attendance copied from this date</small></div>
            <div class="mar-field-row">
                <div class="mar-field"><label>Target From</label><input type="date" id="copyFromTargetFrom" value="<?= e($dateFrom) ?>"></div>
                <div class="mar-field"><label>Target To</label><input type="date" id="copyFromTargetTo" value="<?= e($dateTo) ?>"></div>
            </div>
            <label class="mar-check-line"><input type="checkbox" id="copyFromOverwrite" checked> Overwrite existing records</label>
        </div>
        <div class="mar-modal-actions">
            <button type="button" class="mar-modal-btn ghost" onclick="closeCopyFromModal()">Cancel</button>
            <button type="button" class="mar-modal-btn primary" onclick="submitCopyFrom()"><i class="bi bi-files"></i> Copy</button>
        </div>
    </div>
</div>

<!-- BULK DELETE -->
<div class="mar-modal-overlay" id="bulkDeleteModal">
    <div class="mar-modal">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title" style="color:#dc2626;"><i class="bi bi-trash"></i> Bulk Delete Attendance</h5><div class="mar-modal-sub">Remove all records for selected employees</div></div>
            <button type="button" class="mar-modal-close" onclick="closeBulkDeleteModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div style="padding:14px;background:rgba(220,38,38,0.08);border:1.5px solid rgba(220,38,38,0.3);border-radius:12px;margin-bottom:16px;font-size:12.5px;color:#991b1b;font-weight:700;">
                <strong>⚠️ Warning:</strong> Can be undone within 30 minutes.
            </div>
            <div class="mar-field">
                <label>Selected Employees</label>
                <div style="padding:12px 16px;background:var(--mar-danger-soft);border-radius:11px;font-size:13px;font-weight:700;">
                    <strong id="bulkDeleteCount" style="color:#dc2626;">0</strong> employee(s)
                </div>
            </div>
            <div class="mar-field-row">
                <div class="mar-field"><label>From Date</label><input type="date" id="bulkDelFrom" value="<?= e($dateFrom) ?>"></div>
                <div class="mar-field"><label>To Date</label><input type="date" id="bulkDelTo" value="<?= e($dateTo) ?>"></div>
            </div>
        </div>
        <div class="mar-modal-actions">
            <button type="button" class="mar-modal-btn ghost" onclick="closeBulkDeleteModal()">Cancel</button>
            <button type="button" class="mar-modal-btn danger" onclick="submitBulkDelete()"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<!-- UNDO -->
<div class="mar-modal-overlay" id="undoModal">
    <div class="mar-modal">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title"><i class="bi bi-arrow-counterclockwise"></i> Undo Last Actions</h5><div class="mar-modal-sub">Revert changes (30 min window)</div></div>
            <button type="button" class="mar-modal-close" onclick="closeUndoModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div style="padding:20px;background:linear-gradient(135deg, var(--mar-primary-soft), var(--mar-purple-soft));border-radius:14px;margin-bottom:16px;text-align:center;">
                <div style="font-size:42px;font-weight:900;color:var(--mar-primary);"><?= $undoCount ?></div>
                <div style="font-size:12px;color:var(--mar-muted);font-weight:700;text-transform:uppercase;margin-top:6px;">changes available to undo</div>
            </div>
            <p style="font-size:13px;color:var(--mar-muted);line-height:1.7;">This will revert all recent bulk operations back to their original state.</p>
        </div>
        <div class="mar-modal-actions">
            <button type="button" class="mar-modal-btn ghost" onclick="closeUndoModal()">Cancel</button>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="undo">
                <button type="submit" class="mar-modal-btn danger" <?= $undoCount === 0 ? 'disabled style="opacity:0.5"' : '' ?>>
                    <i class="bi bi-arrow-counterclockwise"></i> Undo All
                </button>
            </form>
        </div>
    </div>
</div>

<!-- EDIT ATTENDANCE -->
<div class="mar-modal-overlay" id="editModal">
    <form class="mar-modal" method="POST" id="editForm">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="edit_attendance">
        <input type="hidden" name="user_id" id="editUserId">
        <input type="hidden" name="date" id="editDate">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title"><i class="bi bi-pencil-square"></i> Edit Attendance</h5><div class="mar-modal-sub" id="editSub">Mark attendance</div></div>
            <button type="button" class="mar-modal-close" onclick="closeEditModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div class="mar-emp-preview">
                <img src="" alt="" id="editAvatar">
                <div><div class="mar-emp-preview-name" id="editName">—</div><div class="mar-emp-preview-role" id="editRole">—</div></div>
            </div>
            <div class="mar-status-grid">
                <?php foreach ([
                    'present'=>['Present','check-circle-fill','#10b981'],
                    'wfh'=>['WFH','house-fill','#0ea5e9'],
                    'absent'=>['Absent','x-circle-fill','#ef4444'],
                    'leave'=>['Leave','airplane-fill','#a855f7'],
                    'half_day'=>['Half Day','circle-half','#0e7490'],
                    'holiday'=>['Holiday','star-fill','#6366f1'],
                    'weekend'=>['Weekend','calendar-x','#64748b'],
                    ''=>['Clear','trash','#94a3b8'],
                ] as $k => $opt): ?>
                    <div class="mar-status-opt" style="--s-color:<?= $opt[2] ?>;">
                        <input type="radio" id="est_<?= $k ?: 'clear' ?>" name="status" value="<?= $k ?>">
                        <label for="est_<?= $k ?: 'clear' ?>"><i class="bi bi-<?= $opt[1] ?>"></i><?= $opt[0] ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mar-field">
                <label><i class="bi bi-journal-text"></i> Note (optional)</label>
                <textarea name="note" id="editNote" rows="3" placeholder="Add a note..." style="resize:vertical;"></textarea>
            </div>
        </div>
        <div class="mar-modal-actions">
            <button type="button" class="mar-modal-btn ghost" onclick="closeEditModal()">Cancel</button>
            <button type="submit" class="mar-modal-btn primary"><i class="bi bi-check-lg"></i> Save</button>
        </div>
    </form>
</div>

<!-- SHORTCUTS -->
<div class="mar-modal-overlay" id="shortcutsModal">
    <div class="mar-modal">
        <div class="mar-modal-head">
            <div><h5 class="mar-modal-title"><i class="bi bi-keyboard"></i> Keyboard Shortcuts</h5><div class="mar-modal-sub">Boost productivity</div></div>
            <button type="button" class="mar-modal-close" onclick="closeShortcutsModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mar-modal-body">
            <div class="mar-shortcuts-grid">
                <div class="mar-shortcut"><span>Search</span><div class="mar-shortcut-keys"><span class="mar-key">/</span></div></div>
                <div class="mar-shortcut"><span>Print PDF</span><div class="mar-shortcut-keys"><span class="mar-key">P</span></div></div>
                <div class="mar-shortcut"><span>Mark Present</span><div class="mar-shortcut-keys"><span class="mar-key">P</span></div></div>
                <div class="mar-shortcut"><span>Mark Absent</span><div class="mar-shortcut-keys"><span class="mar-key">A</span></div></div>
                <div class="mar-shortcut"><span>Mark Leave</span><div class="mar-shortcut-keys"><span class="mar-key">L</span></div></div>
                <div class="mar-shortcut"><span>Mark WFH</span><div class="mar-shortcut-keys"><span class="mar-key">W</span></div></div>
                <div class="mar-shortcut"><span>Mark Half Day</span><div class="mar-shortcut-keys"><span class="mar-key">H</span></div></div>
                <div class="mar-shortcut"><span>Close modal</span><div class="mar-shortcut-keys"><span class="mar-key">Esc</span></div></div>
                <div class="mar-shortcut"><span>Multi-select</span><div class="mar-shortcut-keys"><span class="mar-key">Shift</span><span class="mar-key">Drag</span></div></div>
                <div class="mar-shortcut"><span>Navigate</span><div class="mar-shortcut-keys"><span class="mar-key">↑↓←→</span></div></div>
                <div class="mar-shortcut"><span>Edit</span><div class="mar-shortcut-keys"><span class="mar-key">Enter</span></div></div>
                <div class="mar-shortcut"><span>Shortcuts</span><div class="mar-shortcut-keys"><span class="mar-key">?</span></div></div>
            </div>
        </div>
    </div>
</div>

<!-- DRAWER -->
<div class="mar-drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>
<div class="mar-drawer" id="empDrawer">
    <div class="mar-drawer-head">
        <img src="" alt="" class="mar-drawer-avatar" id="drawerAvatar">
        <div class="mar-drawer-info">
            <h4 class="mar-drawer-name" id="drawerName">—</h4>
            <div class="mar-drawer-meta" id="drawerMeta">—</div>
        </div>
        <button type="button" class="mar-drawer-close" onclick="closeDrawer()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="mar-drawer-tabs">
        <button class="mar-drawer-tab active" data-tab="overview" onclick="switchDrawerTab('overview')"><i class="bi bi-grid-fill"></i> Overview</button>
        <button class="mar-drawer-tab" data-tab="calendar" onclick="switchDrawerTab('calendar')"><i class="bi bi-calendar3"></i> Calendar</button>
        <button class="mar-drawer-tab" data-tab="timeline" onclick="switchDrawerTab('timeline')"><i class="bi bi-list-ul"></i> Timeline</button>
        <button class="mar-drawer-tab" data-tab="actions" onclick="switchDrawerTab('actions')"><i class="bi bi-lightning-fill"></i> Actions</button>
    </div>
    <div class="mar-drawer-body">
        <div class="mar-drawer-pane active" id="pane-overview">
            <div class="mar-drawer-stats" id="drawerStats"></div>
            <div class="mar-drawer-section-title"><i class="bi bi-lightning-charge-fill"></i> Quick Mark Today</div>
            <div class="mar-quick-grid">
                <button type="button" class="mar-quick-btn" data-status="present" onclick="quickMarkDrawer('present')"><i class="bi bi-check-circle-fill"></i> Present</button>
                <button type="button" class="mar-quick-btn" data-status="absent" onclick="quickMarkDrawer('absent')"><i class="bi bi-x-circle-fill"></i> Absent</button>
                <button type="button" class="mar-quick-btn" data-status="leave" onclick="quickMarkDrawer('leave')"><i class="bi bi-airplane-fill"></i> Leave</button>
                <button type="button" class="mar-quick-btn" data-status="wfh" onclick="quickMarkDrawer('wfh')"><i class="bi bi-house-fill"></i> WFH</button>
                <button type="button" class="mar-quick-btn" data-status="half_day" onclick="quickMarkDrawer('half_day')"><i class="bi bi-circle-half"></i> Half Day</button>
                <button type="button" class="mar-quick-btn" data-status="" onclick="quickMarkDrawer('')"><i class="bi bi-trash"></i> Clear</button>
            </div>
        </div>
        <div class="mar-drawer-pane" id="pane-calendar">
            <div class="mar-drawer-section-title" style="margin-bottom:14px;">
                <i class="bi bi-calendar3"></i> Monthly Calendar
                <div style="margin-left:auto;display:flex;gap:4px;align-items:center;background:var(--mar-card-2);border-radius:8px;border:1px solid var(--mar-border);padding:2px 4px;">
                    <button type="button" onclick="drawerPrevMonth()" style="width:26px;height:26px;border-radius:6px;background:transparent;border:none;color:var(--mar-muted);cursor:pointer;"><i class="bi bi-chevron-left"></i></button>
                    <span id="drawerMonthLabel" style="font-size:11px;font-weight:800;min-width:80px;text-align:center;">—</span>
                    <button type="button" onclick="drawerNextMonth()" style="width:26px;height:26px;border-radius:6px;background:transparent;border:none;color:var(--mar-muted);cursor:pointer;"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
            <div class="mar-heatmap" id="drawerHeatmap"></div>
        </div>
        <div class="mar-drawer-pane" id="pane-timeline">
            <div class="mar-drawer-section-title" style="margin-bottom:14px;"><i class="bi bi-list-ul"></i> Recent Activity</div>
            <div class="mar-timeline" id="drawerTimeline"></div>
        </div>
        <div class="mar-drawer-pane" id="pane-actions">
            <div class="mar-drawer-section-title"><i class="bi bi-lightning-fill"></i> Actions</div>
            <div class="mar-drawer-actions">
                <a href="#" id="drawerEditProfileBtn" class="mar-btn primary" style="grid-column: 1 / -1;justify-content:center;"><i class="bi bi-person-gear"></i> Edit Profile</a>
                <a href="#" id="drawerViewProfileBtn" class="mar-btn" style="grid-column: 1 / -1;justify-content:center;"><i class="bi bi-person-badge"></i> Full Profile</a>
                <button type="button" class="mar-btn" onclick="drawerSendEmail()"><i class="bi bi-envelope-fill"></i> Email</button>
                <button type="button" class="mar-btn" onclick="drawerCopyContact()"><i class="bi bi-clipboard-check"></i> Copy</button>
                <button type="button" class="mar-btn" onclick="drawerExportAttendance()"><i class="bi bi-download"></i> CSV</button>
                <button type="button" class="mar-btn" onclick="drawerPrintProfile()"><i class="bi bi-printer"></i> Print</button>
                <button type="button" class="mar-btn" onclick="drawerJumpToGrid()" style="grid-column: 1 / -1;justify-content:center;"><i class="bi bi-grid-3x3-gap"></i> Show in Grid</button>
            </div>
        </div>
    </div>
</div>

<form id="pdfConfigSaveForm" method="POST" action="monthly_attendance-report_manage.php" class="mar-pdf-config-form">
    <input type="hidden" name="action" value="save_pdf_config">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="pdf_config" id="pdfConfigSaveInput">
</form>

<div class="mar-modal-overlay mar-pdf-designer-overlay" id="pdfDesignerModal" aria-hidden="true">
    <section class="mar-pdf-designer-modal" role="dialog" aria-modal="true" aria-labelledby="pdfDesignerTitle">
        <header class="mar-pdf-designer-head">
            <div>
                <h2 id="pdfDesignerTitle"><i class="bi bi-palette-fill"></i> PDF Report Designer</h2>
                <p>Adjust the report settings, then generate the PDF for this filtered attendance report.</p>
            </div>
            <button type="button" class="mar-modal-close" onclick="closePdfDesigner()" aria-label="Close PDF designer"><i class="bi bi-x-lg"></i></button>
        </header>
        <iframe id="pdfDesignerFrame" title="PDF Report Designer" loading="lazy"></iframe>
    </section>
</div>

<!-- PRINT DOC -->
<div class="mar-print-doc summary-report" id="printDoc">
    <table class="print-summary-table">
        <colgroup>
            <col class="summary-col-code">
            <col class="summary-col-name">
            <col class="summary-col-status"><col class="summary-col-status"><col class="summary-col-status">
            <col class="summary-col-status"><col class="summary-col-status"><col class="summary-col-status">
            <col class="summary-col-status"><col class="summary-col-status"><col class="summary-col-status">
            <col class="summary-col-other-leave">
            <col class="summary-col-total"><col class="summary-col-total"><col class="summary-col-total">
            <col class="summary-col-overtime">
            <col class="summary-col-duration"><col class="summary-col-duration">
        </colgroup>
        <thead>
            <tr class="summary-header-row">
                <td colspan="18">
                    <header class="summary-report-header">
                        <div class="summary-brand-row">
                            <div class="summary-brand ministry-brand">
                                <span class="brand-seal" aria-hidden="true">भारत<br><small>GOVT.</small></span>
                                <span>Ministry of Electronics &amp;<br>Information Technology<br><small>Government of India</small></span>
                            </div>
                            <div class="summary-brand dic-brand">
                                <?php if (!empty($PDF_CONFIG['show_logo']) && !empty($PDF_CONFIG['logo_url'])): ?>
                                    <img src="<?= e($PDF_CONFIG['logo_url']) ?>" alt="Digital India Corporation">
                                <?php else: ?>
                                    <span class="brand-dic-mark" aria-hidden="true">DIC</span>
                                <?php endif; ?>
                                <span>Digital India<br>Corporation</span>
                            </div>
                        </div>
                        <h1><?= e($PDF_CONFIG['report_title'] ?: 'Monthly Status Report (Summary Report)') ?></h1>
                        <div class="summary-report-period"><?= e(date('M d Y', $fromTs)) ?> To <?= e(date('M d Y', $toTs)) ?></div>
                    </header>
                </td>
            </tr>
            <tr class="summary-meta-row">
                <td colspan="18">
                    <div class="summary-report-meta">
                        <span><strong>Company:</strong> <?= e($PDF_CONFIG['company_name']) ?></span>
                        <span><strong>Printed On:</strong> <?= e(date('M d Y H:i')) ?></span>
                    </div>
                    <div class="summary-report-meta summary-report-department">
                        <span><strong>Department:</strong> <?= e($departmentName) ?></span>
                    </div>
                </td>
            </tr>
            <tr>
                <th>Emp. Code</th>
                <th>Employee Name</th>
                <th>P</th>
                <th>A</th>
                <th>H</th>
                <th>HP</th>
                <th>WO</th>
                <th>OP</th>
                <th>CL</th>
                <th>PL</th>
                <th>SL</th>
                <th>Other Leave</th>
                <th>Total Leave</th>
                <th>Total Present</th>
                <th>Total Pay Days</th>
                <th>Total OT in Hrs</th>
                <th>Total Late By</th>
                <th>Total Early By</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportRows as $row): ?>
                <tr>
                    <td class="summary-code"><?= e($row['employee_code']) ?></td>
                    <td class="summary-name"><?= e(mb_strtoupper($row['name'], 'UTF-8')) ?></td>
                    <td><?= $row['counts']['P'] ?></td>
                    <td><?= $row['counts']['A'] ?></td>
                    <td><?= $row['counts']['H'] ?></td>
                    <td><?= $row['counts']['HP'] ?></td>
                    <td><?= $row['counts']['WO'] ?></td>
                    <td><?= $row['counts']['OP'] ?></td>
                    <td><?= $row['counts']['CL'] ?></td>
                    <td><?= $row['counts']['PL'] ?></td>
                    <td><?= $row['counts']['SL'] ?></td>
                    <td><?= $row['counts']['other_leave'] ?></td>
                    <td><?= $row['total_leave'] ?></td>
                    <td><?= $row['total_present'] ?></td>
                    <td><?= e($row['total_pay_days_display']) ?></td>
                    <td><?= e($row['overtime']) ?></td>
                    <td><?= $row['late_days'] ?></td>
                    <td><?= $row['early_days'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reportRows): ?>
                <tr><td class="summary-empty" colspan="18">No employees match the selected filters.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- BULK BAR -->
<div class="mar-bulk-bar" id="bulkBar">
    <span class="mar-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:12.5px;">selected</span>
    <button type="button" class="mar-bulk-btn primary" onclick="openQuickBulkMark()"><i class="bi bi-lightning-fill"></i> Quick Mark</button>
    <button type="button" class="mar-bulk-btn accent" onclick="openBulkAdvancedModal()"><i class="bi bi-sliders"></i> Advanced</button>
    <button type="button" class="mar-bulk-btn" onclick="openCopyFromModal()"><i class="bi bi-files"></i> Copy</button>
    <button type="button" class="mar-bulk-btn danger" onclick="openBulkDeleteModal()"><i class="bi bi-trash"></i> Delete</button>
    <button type="button" class="mar-bulk-btn" onclick="clearSelection()"><i class="bi bi-x-lg"></i></button>
</div>

<!-- HIDDEN FORMS -->
<form method="POST" id="bulkForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="bulk_action">
    <input type="hidden" name="date" id="bulkFormDate">
    <input type="hidden" name="status" id="bulkFormStatus">
    <div id="bulkFormUsers"></div>
</form>
<form method="POST" id="bulkAdvForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="bulk_edit_advanced">
    <input type="hidden" name="date_from" id="bulkAdvFormFrom">
    <input type="hidden" name="date_to" id="bulkAdvFormTo">
    <input type="hidden" name="status" id="bulkAdvFormStatus">
    <input type="hidden" name="skip_weekends" id="bulkAdvFormSkipWeekends">
    <input type="hidden" name="skip_holidays" id="bulkAdvFormSkipHolidays">
    <input type="hidden" name="skip_existing" id="bulkAdvFormSkipExisting">
    <input type="hidden" name="note" id="bulkAdvFormNote">
    <div id="bulkAdvFormUsers"></div>
</form>
<form method="POST" id="bulkDeleteForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="bulk_delete_attendance">
    <input type="hidden" name="date_from" id="bulkDelFormFrom">
    <input type="hidden" name="date_to" id="bulkDelFormTo">
    <div id="bulkDelFormUsers"></div>
</form>
<form method="POST" id="copyFromForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="copy_from_date">
    <input type="hidden" name="source_date" id="copyFormSource">
    <input type="hidden" name="target_from" id="copyFormFrom">
    <input type="hidden" name="target_to" id="copyFormTo">
    <input type="hidden" name="overwrite" id="copyFormOverwrite">
    <div id="copyFormUsers"></div>
</form>
<form method="POST" id="hideForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="hide_employee">
    <input type="hidden" name="user_id" id="hideUserId">
    <input type="hidden" name="reason" id="hideReason" value="Manually hidden">
</form>

<div class="mar-toast-wrap" id="toastWrap"></div>

<script src="/work-portal/assets/js/admin-pages/monthly-attendance-report-manager.js" defer></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
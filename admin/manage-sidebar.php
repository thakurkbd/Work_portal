<?php
/**
 * Admin — Manage Sidebar (FINAL v3.0)
 * Features: Drag-drop reorder, Live preview, Duplicate, Search, Import/Export,
 *           Bulk actions, Icon search, Toast notifications, Keyboard shortcuts,
 *           Logo + Favicon management, Branding controls, Inline color preview
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-SETUP TABLES
// ============================================================
function sb_ensure_tables($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sidebar_groups` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_key` VARCHAR(60) NOT NULL UNIQUE,
                `group_title` VARCHAR(120) NOT NULL,
                `group_icon` VARCHAR(60) DEFAULT 'bi-folder-fill',
                `permission_slug` VARCHAR(100) NULL,
                `badge_source` VARCHAR(60) NULL,
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sidebar_items` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_id` INT NULL,
                `item_label` VARCHAR(120) NOT NULL,
                `item_url` VARCHAR(255) NOT NULL,
                `item_icon` VARCHAR(60) DEFAULT 'bi-circle',
                `permission_slug` VARCHAR(100) NULL,
                `active_pages` TEXT NULL,
                `badge_source` VARCHAR(60) NULL,
                `open_new_tab` TINYINT(1) DEFAULT 0,
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_group` (`group_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sidebar_settings` (
                `setting_key` VARCHAR(80) PRIMARY KEY,
                `setting_value` TEXT,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sidebar_permission_rules` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `rule_key` VARCHAR(60) NOT NULL UNIQUE,
                `rule_label` VARCHAR(120) NOT NULL,
                `rule_slug` VARCHAR(100) NULL,
                `sort_order` INT DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $defaults = [
            'brand_icon'         => 'bi-kanban-fill',
            'brand_logo'         => '',
            'favicon'            => '',
            'brand_name'         => 'Work Portal',
            'brand_subtitle'     => 'Admin Panel',
            'sidebar_bg_from'    => '#1B365D',
            'sidebar_bg_to'      => '#0f172a',
            'sidebar_accent'     => '#60a5fa',
            'sidebar_text'       => 'rgba(255,255,255,0.75)',
            'search_enabled'     => '1',
            'expand_all_btn'     => '1',
            'mini_mode_enabled'  => '1',
        ];
        $stmt = $pdo->prepare("INSERT IGNORE INTO sidebar_settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);

        $rules = [
            ['user.manage','User Management','user.manage',1],['settings.manage','Settings Management','settings.manage',2],
            ['role.manage','Role Management','role.manage',3],['report.view','Reports View','report.view',4],
            ['task.view','Tasks View','task.view',5],['project.view','Projects View','project.view',6],
            ['attendance.view','Attendance View','attendance.view',7],['leave.request','Leave Request','leave.request',8],
            ['leave.approve','Leave Approve','leave.approve',9],['payroll.view','Payroll View','payroll.view',10],
            ['offer.view','Offers View','offer.view',11],['chat.use','Chat Use','chat.use',12],
            ['announcement.view','Announcements','announcement.view',13],['knowledgebase.view','Knowledge Base','knowledgebase.view',14],
            ['audit.view','Audit Logs','audit.view',15],['backup.manage','Backup Management','backup.manage',16],
        ];
        $stmt = $pdo->prepare("INSERT IGNORE INTO sidebar_permission_rules (rule_key, rule_label, rule_slug, sort_order) VALUES (?, ?, ?, ?)");
        foreach ($rules as $r) $stmt->execute($r);

        $groupCount = (int)$pdo->query("SELECT COUNT(*) FROM sidebar_groups")->fetchColumn();
        if ($groupCount === 0) sb_seed_defaults($pdo);
    } catch (Exception $e) { error_log('Sidebar setup failed: ' . $e->getMessage()); }
}

function sb_seed_defaults($pdo) {
    $groups = [
        ['analytics','Analytics','bi-bar-chart-fill','report.view',null,10],
        ['work','Work','bi-list-check','task.view',null,20],
        ['attendance','Attendance','bi-clock-fill','attendance.view',null,30],
        ['leave','Leave','bi-calendar-x',null,'pending_leaves',40],
        ['people','People / HR','bi-people-fill','employee.view','unverified',50],
        ['finance','Finance','bi-cash-stack','payroll.view',null,60],
        ['careers','Careers','bi-briefcase-fill','offer.view','pending_offers',70],
        ['communication','Communication','bi-chat-dots-fill',null,'unread',80],
        ['website','Website','bi-globe2','user.manage',null,90],
        ['reports','Reports','bi-file-bar-graph','report.view',null,100],
        ['admin','Administration','bi-shield-lock',null,null,110],
        ['account','Account','bi-person-circle',null,null,120],
    ];
    $stmt = $pdo->prepare("INSERT INTO sidebar_groups (group_key, group_title, group_icon, permission_slug, badge_source, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
    $groupIds = [];
    foreach ($groups as $g) { $stmt->execute($g); $groupIds[$g[0]] = (int)$pdo->lastInsertId(); }

    $items = [
        ['analytics','Analytics','/work-portal/admin/analytics.php','bi-graph-up','report.view',null,null,1],
        ['analytics','Leaderboard','/work-portal/admin/leaderboard.php','bi-trophy','report.view',null,null,2],
        ['work','All Tasks','/work-portal/admin/tasks.php','bi-list-ul','task.view','tasks.php',null,1],
        ['work','Create Task','/work-portal/admin/task-add.php','bi-plus-square','task.create','task-add.php',null,2],
        ['work','Kanban Board','/work-portal/admin/tasks-kanban.php','bi-kanban','task.view','tasks-kanban.php',null,3],
        ['work','Calendar','/work-portal/admin/calendar.php','bi-calendar3','task.view','calendar.php',null,4],
        ['work','Projects','/work-portal/admin/projects.php','bi-folder','project.view','projects.php',null,5],
        ['work','New Project','/work-portal/admin/project-add.php','bi-folder-plus','project.create','project-add.php',null,6],
        ['attendance','Check In/Out','/work-portal/admin/attendance.php','bi-box-arrow-in-right','attendance.view','attendance.php',null,1],
        ['attendance','My Attendance','/work-portal/admin/my-attendance.php','bi-calendar-check','attendance.view','my-attendance.php',null,2],
        ['attendance','All Attendance','/work-portal/admin/all-attendance.php','bi-people-fill','attendance.manage','all-attendance.php',null,3],
        ['leave','My Leaves','/work-portal/admin/leave.php','bi-list-ul','leave.request','leave.php',null,1],
        ['leave','Request Leave','/work-portal/admin/leave-request.php','bi-plus-square','leave.request','leave-request.php',null,2],
        ['leave','Approve Leaves','/work-portal/admin/leave-approvals.php','bi-check2-square','leave.approve','leave-approvals.php','pending_leaves',5],
        ['people','Employees','/work-portal/admin/employees.php','bi-people','employee.view','employees.php',null,1],
        ['people','Users','/work-portal/admin/users.php','bi-person-badge','user.view','users.php',null,3],
        ['finance','Payroll Dashboard','/work-portal/admin/payroll.php','bi-speedometer2','payroll.view','payroll.php',null,1],
        ['communication','Chat','/work-portal/admin/chat.php','bi-chat-dots','chat.use','chat.php',null,1],
        ['communication','Notifications','/work-portal/admin/notifications.php','bi-bell',null,'notifications.php','unread',4],
        ['admin','System Settings','/work-portal/admin/settings.php','bi-gear','settings.manage','settings.php',null,2],
        ['account','My Profile','/work-portal/admin/profile.php','bi-person',null,'profile.php',null,1],
        ['account','Logout','/work-portal/admin/logout.php','bi-box-arrow-right',null,null,null,2],
    ];
    $stmt = $pdo->prepare("INSERT INTO sidebar_items (group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($items as $i) {
        $groupId = $groupIds[$i[0]] ?? null;
        $stmt->execute([$groupId, $i[1], $i[2], $i[3], $i[4] ?: null, $i[5], $i[6], $i[7]]);
    }
}
sb_ensure_tables($pdo);

$success = ''; $error = '';
$tab = $_GET['tab'] ?? 'groups';
$uploadDir = __DIR__ . '/../uploads/branding/';
$uploadUrl = '/work-portal/uploads/branding/';

// ============================================================
// AJAX: Reorder (drag & drop)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    header('Content-Type: application/json');
    try {
        $type = $_POST['type'] ?? 'item';
        $order = json_decode($_POST['order'] ?? '[]', true) ?: [];
        $table = $type === 'group' ? 'sidebar_groups' : 'sidebar_items';
        $stmt = $pdo->prepare("UPDATE {$table} SET sort_order = ? WHERE id = ?");
        foreach ($order as $i => $id) $stmt->execute([($i + 1) * 10, (int)$id]);
        echo json_encode(['ok' => true]);
    } catch (Exception $e) { echo json_encode(['ok' => false, 'error' => $e->getMessage()]); }
    exit;
}

// ============================================================
// AJAX: Upload logo / favicon
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_branding') {
    header('Content-Type: application/json');
    try {
        $kind = $_POST['kind'] ?? 'logo';
        $key  = $kind === 'favicon' ? 'favicon' : 'brand_logo';
        if (empty($_FILES['file']['tmp_name'])) throw new Exception('No file uploaded');
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception('Upload error: ' . $f['error']);
        if ($f['size'] > 2 * 1024 * 1024) throw new Exception('File too large (max 2MB)');

        $mime = mime_content_type($f['tmp_name']);
        $allowed = ['image/png'=>'png','image/jpeg'=>'jpg','image/jpg'=>'jpg','image/svg+xml'=>'svg','image/webp'=>'webp','image/x-icon'=>'ico','image/vnd.microsoft.icon'=>'ico'];
        if (!isset($allowed[$mime])) throw new Exception('Invalid file type. Allowed: PNG, JPG, SVG, WEBP, ICO');

        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $ext = $allowed[$mime];
        $filename = $key . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . $filename;
        if (!move_uploaded_file($f['tmp_name'], $target)) throw new Exception('Failed to save file');

        // Delete old file
        $old = $pdo->prepare("SELECT setting_value FROM sidebar_settings WHERE setting_key = ?");
        $old->execute([$key]);
        $oldVal = $old->fetchColumn();
        if ($oldVal && !preg_match('#^https?://#i', $oldVal)) {
            $oldPath = __DIR__ . '/../' . ltrim($oldVal, '/');
            if (is_file($oldPath)) @unlink($oldPath);
        }

        $url = $uploadUrl . $filename;
        $pdo->prepare("INSERT INTO sidebar_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$key, $url]);
        echo json_encode(['ok' => true, 'url' => $url]);
    } catch (Exception $e) { echo json_encode(['ok' => false, 'error' => $e->getMessage()]); }
    exit;
}

// ============================================================
// EXPORT
// ============================================================
if (isset($_GET['export'])) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="sidebar-backup-' . date('Y-m-d-His') . '.json"');
    echo json_encode([
        'version'     => 3,
        'exported_at' => date('c'),
        'groups'      => $pdo->query("SELECT group_key, group_title, group_icon, permission_slug, badge_source, sort_order, is_active FROM sidebar_groups ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC),
        'items'       => $pdo->query("SELECT group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab, sort_order, is_active FROM sidebar_items ORDER BY group_id, sort_order")->fetchAll(PDO::FETCH_ASSOC),
        'settings'    => $pdo->query("SELECT setting_key, setting_value FROM sidebar_settings")->fetchAll(PDO::FETCH_ASSOC),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// ============================================================
// HANDLERS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO sidebar_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($_POST['settings'] ?? [] as $k => $v) $stmt->execute([$k, trim($v)]);
        foreach (['search_enabled','expand_all_btn','mini_mode_enabled'] as $t) {
            if (!isset($_POST['settings'][$t])) $stmt->execute([$t, '0']);
        }
        $pdo->commit();
        $success = 'Settings saved successfully';
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'Save failed'; }
    $tab = 'settings';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_branding') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $key = ($_POST['kind'] ?? '') === 'favicon' ? 'favicon' : 'brand_logo';
    try {
        $old = $pdo->prepare("SELECT setting_value FROM sidebar_settings WHERE setting_key = ?");
        $old->execute([$key]);
        $oldVal = $old->fetchColumn();
        if ($oldVal && !preg_match('#^https?://#i', $oldVal)) {
            $oldPath = __DIR__ . '/../' . ltrim($oldVal, '/');
            if (is_file($oldPath)) @unlink($oldPath);
        }
        $pdo->prepare("INSERT INTO sidebar_settings (setting_key, setting_value) VALUES (?, '') ON DUPLICATE KEY UPDATE setting_value = ''")
            ->execute([$key]);
        $success = ucfirst($key === 'favicon' ? 'favicon' : 'logo') . ' removed';
    } catch (Exception $e) { $error = 'Failed to remove'; }
    $tab = 'settings';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_group') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'group_title'     => trim($_POST['group_title'] ?? ''),
        'group_icon'      => trim($_POST['group_icon'] ?? 'bi-folder-fill'),
        'permission_slug' => trim($_POST['permission_slug'] ?? '') ?: null,
        'badge_source'    => trim($_POST['badge_source'] ?? '') ?: null,
        'sort_order'      => (int)($_POST['sort_order'] ?? 0),
        'is_active'       => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($d['group_title'] === '') { $error = 'Title is required'; }
    else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE sidebar_groups SET group_title=?, group_icon=?, permission_slug=?, badge_source=?, sort_order=?, is_active=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Group updated';
            } else {
                $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['group_key'] ?? '')));
                if ($key === '') $key = 'grp_' . time();
                $pdo->prepare("INSERT INTO sidebar_groups (group_key, group_title, group_icon, permission_slug, badge_source, sort_order, is_active) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$key, ...array_values($d)]);
                $success = 'Group added';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
    $tab = 'groups';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_group') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM sidebar_items WHERE group_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM sidebar_groups WHERE id = ?")->execute([$id]);
    $success = 'Group and its items deleted';
    $tab = 'groups';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_group') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    $cur = $pdo->prepare("SELECT is_active FROM sidebar_groups WHERE id = ?");
    $cur->execute([$id]); $c = (int)$cur->fetchColumn();
    $pdo->prepare("UPDATE sidebar_groups SET is_active = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
    $success = $c ? 'Group disabled' : 'Group enabled';
    $tab = 'groups';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate_group') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    try {
        $g = $pdo->prepare("SELECT * FROM sidebar_groups WHERE id = ?");
        $g->execute([$id]); $group = $g->fetch(PDO::FETCH_ASSOC);
        if ($group) {
            $newKey = $group['group_key'] . '_copy_' . substr(time(), -5);
            $pdo->prepare("INSERT INTO sidebar_groups (group_key, group_title, group_icon, permission_slug, badge_source, sort_order, is_active) VALUES (?,?,?,?,?,?,?)")
                ->execute([$newKey, $group['group_title'] . ' (Copy)', $group['group_icon'], $group['permission_slug'], $group['badge_source'], $group['sort_order'] + 1, $group['is_active']]);
            $newId = (int)$pdo->lastInsertId();
            $items = $pdo->prepare("SELECT * FROM sidebar_items WHERE group_id = ? ORDER BY sort_order");
            $items->execute([$id]);
            $ins = $pdo->prepare("INSERT INTO sidebar_items (group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it) {
                $ins->execute([$newId, $it['item_label'], $it['item_url'], $it['item_icon'], $it['permission_slug'], $it['active_pages'], $it['badge_source'], $it['open_new_tab'], $it['sort_order'], $it['is_active']]);
            }
            $success = 'Group duplicated with all items';
        }
    } catch (Exception $e) { $error = 'Duplicate failed: ' . $e->getMessage(); }
    $tab = 'groups';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_item') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'group_id'        => (int)($_POST['group_id'] ?? 0) ?: null,
        'item_label'      => trim($_POST['item_label'] ?? ''),
        'item_url'        => trim($_POST['item_url'] ?? ''),
        'item_icon'       => trim($_POST['item_icon'] ?? 'bi-circle'),
        'permission_slug' => trim($_POST['permission_slug'] ?? '') ?: null,
        'active_pages'    => trim($_POST['active_pages'] ?? '') ?: null,
        'badge_source'    => trim($_POST['badge_source'] ?? '') ?: null,
        'open_new_tab'    => isset($_POST['open_new_tab']) ? 1 : 0,
        'sort_order'      => (int)($_POST['sort_order'] ?? 0),
        'is_active'       => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($d['item_label'] === '' || $d['item_url'] === '') { $error = 'Label and URL are required'; }
    else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE sidebar_items SET group_id=?, item_label=?, item_url=?, item_icon=?, permission_slug=?, active_pages=?, badge_source=?, open_new_tab=?, sort_order=?, is_active=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Item updated';
            } else {
                $pdo->prepare("INSERT INTO sidebar_items (group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $success = 'Item added';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
    $tab = 'items';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_item') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM sidebar_items WHERE id = ?")->execute([(int)$_POST['id']]);
    $success = 'Item deleted';
    $tab = 'items';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_item') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    $cur = $pdo->prepare("SELECT is_active FROM sidebar_items WHERE id = ?");
    $cur->execute([$id]); $c = (int)$cur->fetchColumn();
    $pdo->prepare("UPDATE sidebar_items SET is_active = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
    $success = $c ? 'Item disabled' : 'Item enabled';
    $tab = 'items';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate_item') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $g = $pdo->prepare("SELECT * FROM sidebar_items WHERE id = ?");
        $g->execute([(int)$_POST['id']]); $it = $g->fetch(PDO::FETCH_ASSOC);
        if ($it) {
            $pdo->prepare("INSERT INTO sidebar_items (group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$it['group_id'], $it['item_label'] . ' (Copy)', $it['item_url'], $it['item_icon'], $it['permission_slug'], $it['active_pages'], $it['badge_source'], $it['open_new_tab'], $it['sort_order'] + 1, $it['is_active']]);
            $success = 'Item duplicated';
        }
    } catch (Exception $e) { $error = 'Duplicate failed'; }
    $tab = 'items';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $op   = $_POST['op'] ?? '';
    $ids  = array_map('intval', $_POST['ids'] ?? []);
    $type = $_POST['type'] ?? 'item';
    $table = $type === 'group' ? 'sidebar_groups' : 'sidebar_items';
    if (!empty($ids)) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        if ($op === 'enable')  $pdo->prepare("UPDATE {$table} SET is_active=1 WHERE id IN ($ph)")->execute($ids);
        if ($op === 'disable') $pdo->prepare("UPDATE {$table} SET is_active=0 WHERE id IN ($ph)")->execute($ids);
        if ($op === 'delete') {
            if ($type === 'group') $pdo->prepare("DELETE FROM sidebar_items WHERE group_id IN ($ph)")->execute($ids);
            $pdo->prepare("DELETE FROM {$table} WHERE id IN ($ph)")->execute($ids);
        }
        $success = count($ids) . " item(s) " . $op . "d";
    }
    $tab = $type === 'group' ? 'groups' : 'items';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_json') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $raw = $_POST['json_data'] ?? '';
        if (!empty($_FILES['json_file']['tmp_name']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
            $raw = file_get_contents($_FILES['json_file']['tmp_name']);
        }
        $data = json_decode($raw, true);
        if (!$data || !isset($data['groups'])) throw new Exception('Invalid JSON structure');
        $pdo->beginTransaction();
        if (!empty($_POST['wipe'])) {
            $pdo->exec("DELETE FROM sidebar_items");
            $pdo->exec("DELETE FROM sidebar_groups");
        }
        $gStmt = $pdo->prepare("INSERT INTO sidebar_groups (group_key, group_title, group_icon, permission_slug, badge_source, sort_order, is_active) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE group_title=VALUES(group_title), group_icon=VALUES(group_icon)");
        $keyToId = [];
        foreach ($data['groups'] as $g) {
            $gStmt->execute([
                preg_replace('/[^a-z0-9_]/','_',strtolower($g['group_key'] ?? 'grp_'.rand())),
                $g['group_title'] ?? 'Group', $g['group_icon'] ?? 'bi-folder-fill',
                $g['permission_slug'] ?? null, $g['badge_source'] ?? null,
                (int)($g['sort_order'] ?? 0), (int)($g['is_active'] ?? 1)
            ]);
            $id = $pdo->lastInsertId();
            if (!$id) {
                $f = $pdo->prepare("SELECT id FROM sidebar_groups WHERE group_key = ?");
                $f->execute([$g['group_key']]); $id = $f->fetchColumn();
            }
            $keyToId[$g['group_key']] = (int)$id;
        }
        if (!empty($data['items'])) {
            $iStmt = $pdo->prepare("INSERT INTO sidebar_items (group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
            foreach ($data['items'] as $it) {
                $iStmt->execute([
                    $it['group_id'] ?? null, $it['item_label'] ?? 'Item', $it['item_url'] ?? '#',
                    $it['item_icon'] ?? 'bi-circle', $it['permission_slug'] ?? null,
                    $it['active_pages'] ?? null, $it['badge_source'] ?? null,
                    (int)($it['open_new_tab'] ?? 0), (int)($it['sort_order'] ?? 0), (int)($it['is_active'] ?? 1)
                ]);
            }
        }
        if (!empty($data['settings'])) {
            $sStmt = $pdo->prepare("INSERT INTO sidebar_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($data['settings'] as $st) {
                if (!empty($st['setting_key'])) $sStmt->execute([$st['setting_key'], $st['setting_value'] ?? '']);
            }
        }
        $pdo->commit();
        $success = 'Sidebar imported successfully!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Import failed: ' . $e->getMessage();
    }
    $tab = 'tools';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_defaults') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    if (($_POST['confirm'] ?? '') === 'YES') {
        $pdo->exec("DELETE FROM sidebar_items");
        $pdo->exec("DELETE FROM sidebar_groups");
        sb_seed_defaults($pdo);
        $success = 'Sidebar reset to defaults!';
    }
    $tab = 'settings';
}

// ============================================================
// FETCH
// ============================================================
$settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM sidebar_settings")->fetchAll() as $r) $settings[$r['setting_key']] = $r['setting_value'];
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$groups = $pdo->query("SELECT * FROM sidebar_groups ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
$items  = $pdo->query("SELECT * FROM sidebar_items ORDER BY group_id, sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
$rules  = $pdo->query("SELECT * FROM sidebar_permission_rules ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);

$itemsByGroup = [];
foreach ($items as $it) $itemsByGroup[$it['group_id'] ?? 0][] = $it;

$editGroup = null; $editItem = null;
if (!empty($_GET['edit_group'])) {
    $stmt = $pdo->prepare("SELECT * FROM sidebar_groups WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_group']]);
    $editGroup = $stmt->fetch(PDO::FETCH_ASSOC); $tab = 'groups';
}
if (!empty($_GET['edit_item'])) {
    $stmt = $pdo->prepare("SELECT * FROM sidebar_items WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_item']]);
    $editItem = $stmt->fetch(PDO::FETCH_ASSOC); $tab = 'items';
}

// Stats
$stats = [
    'groups'      => count($groups),
    'groups_on'   => count(array_filter($groups, fn($g) => $g['is_active'])),
    'items'       => count($items),
    'items_on'    => count(array_filter($items, fn($i) => $i['is_active'])),
    'permissions' => count($rules),
    'with_badge'  => count(array_filter($items, fn($i) => !empty($i['badge_source']))),
];

$badgeSources = [
    '' => 'None', 'pending_leaves' => 'Pending Leaves', 'pending_offers' => 'Pending Offers',
    'unread' => 'Unread Notifications', 'unverified' => 'Unverified Users',
];

$iconOptions = [
    'bi-folder-fill','bi-bar-chart-fill','bi-list-check','bi-clock-fill','bi-calendar-x','bi-people-fill',
    'bi-cash-stack','bi-briefcase-fill','bi-chat-dots-fill','bi-globe2','bi-file-bar-graph','bi-shield-lock',
    'bi-person-circle','bi-gear-fill','bi-kanban-fill','bi-house-gear-fill','bi-layout-text-window-reverse',
    'bi-question-circle-fill','bi-journal-richtext','bi-megaphone-fill','bi-bell-fill','bi-trophy-fill',
    'bi-star-fill','bi-heart-fill','bi-graph-up','bi-kanban','bi-calendar3','bi-folder','bi-folder-plus',
    'bi-list-ul','bi-plus-square','bi-box-arrow-in-right','bi-calendar-check','bi-table','bi-wallet2',
    'bi-check2-square','bi-gear','bi-people','bi-building','bi-person-badge','bi-person-vcard-fill',
    'bi-shield-check','bi-speedometer2','bi-clock-history','bi-play-circle-fill','bi-briefcase',
    'bi-sliders','bi-file-person-fill','bi-file-earmark-text-fill','bi-file-earmark-code-fill','bi-chat-dots',
    'bi-megaphone','bi-journal-text','bi-bell','bi-file-text-fill','bi-question-circle','bi-chat-quote',
    'bi-info-circle-fill','bi-telephone-fill','bi-envelope-fill','bi-envelope-paper','bi-download',
    'bi-heart-pulse','bi-person','bi-box-arrow-right','bi-lock-fill','bi-unlock-fill','bi-three-dots',
    'bi-grid-3x3-gap-fill','bi-boxes','bi-diagram-3-fill','bi-grid-1x2-fill','bi-pin-angle-fill',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<style>
:root {
    --sb-primary: #2563eb; --sb-primary-2: #7c3aed; --sb-accent: #60a5fa;
    --sb-bg: #f8fafc; --sb-card: #fff; --sb-border: #e2e8f0;
    --sb-text: #1e293b; --sb-muted: #64748b; --sb-danger: #dc2626; --sb-success: #10b981;
}
[data-theme="dark"] {
    --sb-bg: #0a0f1a; --sb-card: #0f1a2e; --sb-border: #1e293b;
    --sb-text: #f1f5f9; --sb-muted: #94a3b8;
}

.sb-page { padding: 20px 24px 60px; background: var(--sb-bg); min-height: calc(100vh - 70px); }

/* HERO */
.sb-hero { background: linear-gradient(135deg, #1B365D 0%, #2563EB 55%, #7c3aed 100%);
    border-radius: 22px; padding: 28px 32px; color: #fff; margin-bottom: 20px;
    position: relative; overflow: hidden; box-shadow: 0 20px 50px rgba(37,99,235,0.25); }
.sb-hero::before { content:''; position:absolute; top:-60%; right:-5%; width:500px; height:500px;
    background: radial-gradient(circle, rgba(255,255,255,0.14), transparent 60%); border-radius:50%; }
.sb-hero::after { content:''; position:absolute; bottom:-40%; left:-10%; width:400px; height:400px;
    background: radial-gradient(circle, rgba(255,255,255,0.08), transparent 60%); border-radius:50%; }
.sb-hero-inner { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
.sb-hero h1 { font-size: 26px; font-weight: 900; margin: 0 0 6px; color: #fff; letter-spacing: -0.5px; }
.sb-hero p { margin: 0; opacity: 0.9; font-size: 14px; }
.sb-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.sb-hero-btn { display: inline-flex; align-items: center; gap: 6px; padding: 11px 18px;
    background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.22);
    color: #fff; border-radius: 11px; font-size: 13px; font-weight: 700;
    text-decoration: none; cursor: pointer; transition: all 0.2s; font-family: inherit; }
.sb-hero-btn:hover { background: rgba(255,255,255,0.28); color: #fff; transform: translateY(-1px); }

/* STATS */
.sb-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 20px; position: relative; z-index: 1; }
.sb-stat { background: rgba(255,255,255,0.13); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.18);
    border-radius: 14px; padding: 14px 16px; }
.sb-stat-val { font-size: 24px; font-weight: 900; color: #fff; line-height: 1; }
.sb-stat-label { font-size: 11px; opacity: 0.85; margin-top: 5px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
.sb-stat-sub { font-size: 10.5px; opacity: 0.7; margin-top: 2px; }

/* TABS */
.sb-tabs { display: flex; gap: 4px; background: var(--sb-card); border: 1px solid var(--sb-border);
    border-radius: 14px; padding: 6px; margin-bottom: 18px; flex-wrap: wrap; }
.sb-tab { display: inline-flex; align-items: center; gap: 7px; padding: 10px 16px;
    border-radius: 10px; font-size: 13px; font-weight: 700; color: var(--sb-muted);
    text-decoration: none; transition: all 0.15s; }
.sb-tab:hover { background: #f1f5f9; color: var(--sb-primary); }
[data-theme="dark"] .sb-tab:hover { background: #1e293b; }
.sb-tab.active { background: linear-gradient(135deg, var(--sb-primary), var(--sb-primary-2)); color: #fff; box-shadow: 0 6px 16px rgba(37,99,235,0.35); }
.sb-tab .count { background: rgba(255,255,255,0.25); padding: 1px 7px; border-radius: 20px; font-size: 10.5px; }
.sb-tab:not(.active) .count { background: #f1f5f9; color: var(--sb-muted); }

/* LAYOUT */
.sb-layout { display: grid; grid-template-columns: 420px 1fr; gap: 20px; align-items: start; }
@media (max-width: 1100px) { .sb-layout { grid-template-columns: 1fr; } }
.sb-sticky { position: sticky; top: 80px; }

/* CARD */
.sb-card { background: var(--sb-card); border: 1px solid var(--sb-border); border-radius: 16px; padding: 22px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(15,23,42,0.04); }
.sb-card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; }
[data-theme="dark"] .sb-card-head { border-color: #1e293b; }
.sb-card-title { font-size: 15px; font-weight: 800; color: var(--sb-text); margin: 0; display: flex; align-items: center; gap: 8px; }
.sb-card-title i { color: var(--sb-primary); }

/* FORM */
.sb-fg { margin-bottom: 14px; }
.sb-fg label { display: block; font-size: 11.5px; font-weight: 800; color: var(--sb-muted);
    text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.sb-fg input[type=text], .sb-fg input[type=number], .sb-fg input[type=color],
.sb-fg textarea, .sb-fg select {
    width: 100%; padding: 11px 14px; border: 1.5px solid var(--sb-border); border-radius: 11px;
    font-size: 13.5px; background: var(--sb-card); color: var(--sb-text); outline: none;
    font-family: inherit; box-sizing: border-box; transition: all 0.15s;
}
.sb-fg input[type=color] { height: 44px; padding: 4px; cursor: pointer; }
.sb-fg input:focus, .sb-fg textarea:focus, .sb-fg select:focus { border-color: var(--sb-primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.sb-fg small { display: block; font-size: 11.5px; color: var(--sb-muted); margin-top: 5px; }
.sb-fg textarea { resize: vertical; min-height: 60px; font-family: 'SF Mono', Monaco, monospace; font-size: 12.5px; }
.sb-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

/* UPLOAD FIELD */
.sb-upload { display: flex; align-items: center; gap: 14px; padding: 14px;
    background: var(--sb-bg); border: 1.5px dashed var(--sb-border); border-radius: 12px; transition: all 0.15s; }
.sb-upload:hover { border-color: var(--sb-primary); }
.sb-upload-preview { width: 64px; height: 64px; border-radius: 12px; flex-shrink: 0;
    background: linear-gradient(135deg, #eff6ff, #dbeafe); border: 1px solid var(--sb-border);
    display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; }
[data-theme="dark"] .sb-upload-preview { background: rgba(37,99,235,0.15); }
.sb-upload-preview img { width: 100%; height: 100%; object-fit: contain; padding: 6px; }
.sb-upload-preview i { font-size: 26px; color: var(--sb-primary); }
.sb-upload-info { flex: 1; min-width: 0; }
.sb-upload-info strong { display: block; font-size: 13px; color: var(--sb-text); font-weight: 800; margin-bottom: 3px; }
.sb-upload-info small { font-size: 11.5px; color: var(--sb-muted); }
.sb-upload-actions { display: flex; gap: 6px; flex-shrink: 0; }
.sb-upload-actions .sb-btn { padding: 8px 12px; font-size: 12px; }
.sb-upload input[type=file] { display: none; }
.sb-upload-progress { position: absolute; inset: 0; background: rgba(37,99,235,0.85); color: #fff;
    display: none; align-items: center; justify-content: center; font-size: 14px; }
.sb-upload-progress.show { display: flex; }

/* TOGGLE */
.sb-toggle { display: flex; align-items: center; gap: 12px; padding: 12px 14px;
    background: var(--sb-bg); border: 1.5px solid var(--sb-border); border-radius: 11px;
    cursor: pointer; margin-bottom: 10px; transition: all 0.15s; }
.sb-toggle:hover { border-color: var(--sb-primary); }
.sb-toggle input { display: none; }
.sb-toggle-track { width: 42px; height: 22px; background: #cbd5e1; border-radius: 20px; position: relative; transition: background 0.25s; flex-shrink: 0; }
.sb-toggle input:checked + .sb-toggle-track { background: linear-gradient(135deg, var(--sb-success), #059669); }
.sb-toggle-track::after { content: ''; position: absolute; top: 2px; left: 2px;
    width: 18px; height: 18px; border-radius: 50%; background: #fff;
    transition: transform 0.25s; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
.sb-toggle input:checked + .sb-toggle-track::after { transform: translateX(20px); }
.sb-toggle-label { font-size: 13px; font-weight: 700; color: var(--sb-text); flex: 1; }

/* BUTTONS */
.sb-btn { display: inline-flex; align-items: center; gap: 6px; padding: 11px 18px;
    border-radius: 11px; font-size: 13px; font-weight: 700; cursor: pointer;
    text-decoration: none; border: 1.5px solid var(--sb-border); background: var(--sb-card);
    color: var(--sb-muted); font-family: inherit; transition: all 0.15s; }
.sb-btn:hover { border-color: var(--sb-primary); color: var(--sb-primary); transform: translateY(-1px); }
.sb-btn.primary { background: linear-gradient(135deg, var(--sb-primary), var(--sb-primary-2)); color: #fff; border-color: transparent; box-shadow: 0 6px 16px rgba(37,99,235,0.3); }
.sb-btn.primary:hover { color: #fff; box-shadow: 0 8px 22px rgba(37,99,235,0.4); }
.sb-btn.danger { color: var(--sb-danger); }
.sb-btn.danger:hover { background: #fee2e2; border-color: var(--sb-danger); color: var(--sb-danger); }
.sb-btn.success { color: var(--sb-success); }
.sb-btn.success:hover { background: #d1fae5; border-color: var(--sb-success); }
.sb-btn.sm { padding: 7px 12px; font-size: 12px; }
.sb-btn.icon-only { padding: 8px; width: 34px; height: 34px; justify-content: center; }

/* SEARCH BAR */
.sb-searchbar { display: flex; gap: 8px; margin-bottom: 16px; align-items: center; flex-wrap: wrap; }
.sb-search-wrap { position: relative; flex: 1; min-width: 200px; }
.sb-search-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--sb-muted); font-size: 14px; pointer-events: none; }
.sb-search-wrap input { width: 100%; padding: 11px 14px 11px 40px; border: 1.5px solid var(--sb-border); border-radius: 11px;
    font-size: 13.5px; background: var(--sb-card); color: var(--sb-text); outline: none; transition: all 0.15s; }
.sb-search-wrap input:focus { border-color: var(--sb-primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.sb-filter-chip { display: inline-flex; align-items: center; gap: 5px; padding: 7px 12px; border-radius: 20px;
    background: var(--sb-card); border: 1.5px solid var(--sb-border); font-size: 12px; font-weight: 700;
    color: var(--sb-muted); cursor: pointer; transition: all 0.15s; }
.sb-filter-chip:hover { border-color: var(--sb-primary); color: var(--sb-primary); }
.sb-filter-chip.active { background: var(--sb-primary); color: #fff; border-color: var(--sb-primary); }

/* GROUP CARD */
.sb-group-card { background: var(--sb-card); border: 1.5px solid var(--sb-border); border-radius: 16px; margin-bottom: 14px; overflow: hidden; transition: all 0.2s; }
.sb-group-card:hover { border-color: var(--sb-primary); box-shadow: 0 8px 24px rgba(37,99,235,0.1); }
.sb-group-card.dragging { opacity: 0.4; border: 2px dashed var(--sb-primary); }
.sb-group-head { padding: 16px 20px; background: var(--sb-bg); border-bottom: 1px solid var(--sb-border);
    display: flex; align-items: center; gap: 14px; }
[data-theme="dark"] .sb-group-head { background: #0a0f1a; }
.sb-drag-handle { cursor: grab; color: var(--sb-muted); font-size: 16px; padding: 4px; }
.sb-drag-handle:active { cursor: grabbing; }
.sb-group-icon { width: 44px; height: 44px; border-radius: 12px;
    background: linear-gradient(135deg, var(--sb-primary), var(--sb-primary-2)); color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.sb-group-info { flex: 1; min-width: 0; }
.sb-group-title { font-size: 15px; font-weight: 800; color: var(--sb-text);
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sb-group-key { font-size: 11px; color: var(--sb-muted); font-family: 'SF Mono', Monaco, monospace; margin-top: 3px; }
.sb-group-actions { display: flex; gap: 4px; flex-shrink: 0; }
.sb-group-items { padding: 14px 20px 14px 80px; }
.sb-group-empty { padding: 20px; text-align: center; color: var(--sb-muted); font-size: 13px; }

/* ITEM */
.sb-item { display: flex; align-items: center; gap: 14px; padding: 12px 16px;
    background: var(--sb-card); border: 1.5px solid var(--sb-border); border-radius: 12px; margin-bottom: 8px; transition: all 0.15s; }
.sb-item.dragging { opacity: 0.4; border: 2px dashed var(--sb-primary); }
.sb-item.disabled { opacity: 0.55; background: var(--sb-bg); }
.sb-item:hover { border-color: var(--sb-primary); box-shadow: 0 4px 12px rgba(37,99,235,0.08); }
.sb-item-icon { width: 40px; height: 40px; border-radius: 11px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe); color: var(--sb-primary);
    display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
[data-theme="dark"] .sb-item-icon { background: rgba(37,99,235,0.2); }
.sb-item-info { flex: 1; min-width: 0; }
.sb-item-label { font-size: 14px; font-weight: 800; color: var(--sb-text);
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sb-item-url { font-size: 11.5px; color: var(--sb-muted); font-family: 'SF Mono', Monaco, monospace; margin-top: 2px; }
.sb-item-meta { font-size: 11px; color: var(--sb-muted); margin-top: 3px; display: flex; gap: 10px; flex-wrap: wrap; }
.sb-item-actions { display: flex; gap: 4px; flex-shrink: 0; }

/* BADGES */
.sb-badge { display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 20px; font-size: 10.5px; font-weight: 800; }
.sb-badge.perm { background: #ede9fe; color: #7c3aed; }
.sb-badge.badge-src { background: #fef3c7; color: #92400e; }
.sb-badge.inactive { background: #f1f5f9; color: #64748b; }
.sb-badge.newtab { background: #dbeafe; color: #1e40af; }
.sb-badge.count { background: #dbeafe; color: #1e40af; }
[data-theme="dark"] .sb-badge.perm { background: rgba(139,92,246,0.2); color: #c4b5fd; }
[data-theme="dark"] .sb-badge.badge-src { background: rgba(245,158,11,0.2); color: #fcd34d; }
[data-theme="dark"] .sb-badge.inactive { background: rgba(148,163,184,0.15); color: #cbd5e1; }
[data-theme="dark"] .sb-badge.newtab { background: rgba(37,99,235,0.2); color: #93c5fd; }

/* EMPTY */
.sb-empty { text-align: center; padding: 60px 20px; color: var(--sb-muted); }
.sb-empty i { font-size: 56px; opacity: 0.35; display: block; margin-bottom: 16px; }
.sb-empty h3 { color: var(--sb-text); font-size: 18px; font-weight: 800; margin: 0 0 6px; }
.sb-empty p { font-size: 13px; margin: 0; }

/* SAVE BAR */
.sb-save-bar { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
    background: var(--sb-card); border: 2px solid var(--sb-border); border-radius: 16px;
    padding: 12px 22px; box-shadow: 0 20px 50px rgba(15,36,68,0.25);
    display: flex; gap: 12px; align-items: center; z-index: 900; animation: slideUp 0.3s ease; }
@keyframes slideUp { from { opacity: 0; transform: translate(-50%, 20px); } to { opacity: 1; transform: translate(-50%, 0); } }

/* ICON PICKER */
.sb-icon-search { margin-bottom: 8px; padding: 8px 12px; font-size: 12.5px; width: 100%;
    border: 1.5px solid var(--sb-border); border-radius: 10px; background: var(--sb-card); color: var(--sb-text); outline: none; }
.sb-icon-search:focus { border-color: var(--sb-primary); }
.sb-icon-picker { display: grid; grid-template-columns: repeat(auto-fill, minmax(44px, 1fr)); gap: 6px; max-height: 180px; overflow-y: auto; padding: 4px; }
.sb-icon-pick { position: relative; cursor: pointer; display: block; }
.sb-icon-pick input { position: absolute; opacity: 0; }
.sb-icon-pick span { display: flex; align-items: center; justify-content: center;
    height: 44px; border: 2px solid var(--sb-border); border-radius: 10px;
    background: var(--sb-card); color: var(--sb-muted); font-size: 17px; transition: all 0.15s; }
.sb-icon-pick span:hover { border-color: var(--sb-primary); color: var(--sb-primary); transform: scale(1.05); }
.sb-icon-pick input:checked + span { border-color: var(--sb-primary); background: #eff6ff; color: var(--sb-primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
[data-theme="dark"] .sb-icon-pick input:checked + span { background: rgba(37,99,235,0.2); }
.sb-icon-pick.hidden { display: none; }

/* PREVIEW DRAWER */
.sb-preview-overlay { position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(4px); z-index: 9400; opacity: 0; pointer-events: none; transition: opacity 0.25s; }
.sb-preview-overlay.open { opacity: 1; pointer-events: auto; }
.sb-preview-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: 340px; background: var(--sb-bg);
    box-shadow: -20px 0 60px rgba(15,23,42,0.3); z-index: 9401; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); overflow-y: auto; }
.sb-preview-drawer.open { transform: translateX(0); }
.sb-preview-head { padding: 20px; background: linear-gradient(135deg, #1B365D, #0f172a); color: #fff; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 2; }
.sb-preview-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
.sb-preview-close { background: rgba(255,255,255,0.15); border: none; color: #fff; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; font-size: 14px; }
.sb-preview-body { padding: 16px; }
.sb-preview-sidebar { background: linear-gradient(180deg, <?= htmlspecialchars($s('sidebar_bg_from','#1B365D')) ?>, <?= htmlspecialchars($s('sidebar_bg_to','#0f172a')) ?>); border-radius: 16px; padding: 16px; color: <?= htmlspecialchars($s('sidebar_text','rgba(255,255,255,0.75)')) ?>; overflow: hidden; }
.sb-preview-brand { display: flex; align-items: center; gap: 10px; padding-bottom: 14px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 14px; }
.sb-preview-brand-icon { width: 36px; height: 36px; border-radius: 10px; background: <?= htmlspecialchars($s('sidebar_accent','#60a5fa')) ?>; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 16px; overflow: hidden; flex-shrink: 0; }
.sb-preview-brand-icon img { width: 100%; height: 100%; object-fit: contain; padding: 4px; }
.sb-preview-brand-name { font-weight: 800; font-size: 14px; color: #fff; }
.sb-preview-brand-sub { font-size: 10.5px; opacity: 0.65; }
.sb-preview-search { display: flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 9px; background: rgba(255,255,255,0.08); font-size: 11.5px; margin-bottom: 12px; opacity: 0.7; }
.sb-preview-group { margin-bottom: 10px; }
.sb-preview-group-title { display: flex; align-items: center; gap: 8px; padding: 8px 10px; font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.6; }
.sb-preview-group-title i { color: <?= htmlspecialchars($s('sidebar_accent','#60a5fa')) ?>; }
.sb-preview-item { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 8px; font-size: 12.5px; color: rgba(255,255,255,0.75); text-decoration: none; transition: all 0.15s; }
.sb-preview-item:hover { background: rgba(255,255,255,0.08); color: #fff; }
.sb-preview-item i:first-child { color: <?= htmlspecialchars($s('sidebar_accent','#60a5fa')) ?>; width: 16px; }
.sb-preview-badge { margin-left: auto; background: #ef4444; color: #fff; padding: 1px 7px; border-radius: 20px; font-size: 9.5px; font-weight: 800; }

/* MODAL */
.sb-modal { position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(4px); z-index: 9500; display: none; align-items: center; justify-content: center; padding: 20px; animation: fadeIn 0.2s; }
.sb-modal.open { display: flex; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.sb-modal-inner { background: var(--sb-card); border-radius: 20px; max-width: 440px; width: 100%; padding: 28px; animation: popIn 0.25s cubic-bezier(0.4,0,0.2,1); }
@keyframes popIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
.sb-modal-icon { width: 62px; height: 62px; border-radius: 18px; background: linear-gradient(135deg,#fee2e2,#fecaca); color: var(--sb-danger); display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 16px; }
.sb-modal-title { font-size: 20px; font-weight: 900; text-align: center; color: var(--sb-text); margin: 0 0 8px; }
.sb-modal-msg { text-align: center; font-size: 14px; color: var(--sb-muted); margin: 0 0 24px; }

/* TOASTS */
.sb-toasts { position: fixed; top: 20px; right: 20px; z-index: 9800; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
.sb-toast { background: var(--sb-card); border-left: 4px solid var(--sb-primary); border-radius: 12px;
    padding: 14px 18px; box-shadow: 0 12px 32px rgba(15,23,42,0.18); display: flex; align-items: center; gap: 12px;
    min-width: 260px; max-width: 380px; animation: toastIn 0.3s cubic-bezier(0.4,0,0.2,1); pointer-events: auto; }
.sb-toast.success { border-left-color: var(--sb-success); }
.sb-toast.error { border-left-color: var(--sb-danger); }
.sb-toast i { font-size: 18px; }
.sb-toast.success i { color: var(--sb-success); }
.sb-toast.error i { color: var(--sb-danger); }
.sb-toast.info i { color: var(--sb-primary); }
.sb-toast-text { font-size: 13px; font-weight: 600; color: var(--sb-text); flex: 1; }
@keyframes toastIn { from { opacity: 0; transform: translateX(100%); } to { opacity: 1; transform: translateX(0); } }

/* BULK BAR */
.sb-bulk-bar { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: linear-gradient(135deg, #1e293b, #0f172a);
    color: #fff; padding: 12px 22px; border-radius: 16px; display: flex; gap: 12px; align-items: center;
    box-shadow: 0 20px 50px rgba(0,0,0,0.4); z-index: 900; animation: slideUp 0.3s ease; }
.sb-bulk-bar button { background: rgba(255,255,255,0.12); border: none; color: #fff; padding: 7px 14px; border-radius: 9px; font-size: 12.5px; font-weight: 700; cursor: pointer; transition: all 0.15s; font-family: inherit; }
.sb-bulk-bar button:hover { background: rgba(255,255,255,0.25); }
.sb-bulk-bar .sb-bulk-danger { background: rgba(220,38,38,0.3); }
.sb-bulk-bar .sb-bulk-danger:hover { background: rgba(220,38,38,0.5); }
.sb-checkbox { width: 18px; height: 18px; cursor: pointer; accent-color: var(--sb-primary); flex-shrink: 0; }

/* COLOR PREVIEW SWATCH */
.sb-color-swatch { display: inline-block; width: 14px; height: 14px; border-radius: 4px; border: 1px solid rgba(0,0,0,0.1); vertical-align: middle; margin-left: 6px; }

/* RESPONSIVE */
@media (max-width: 768px) {
    .sb-page { padding: 14px; }
    .sb-grid-2 { grid-template-columns: 1fr; }
    .sb-save-bar { left: 14px; right: 14px; transform: none; }
    .sb-group-items { padding-left: 20px; }
    .sb-item { flex-wrap: wrap; }
    .sb-preview-drawer { width: 100%; }
    .sb-stats { grid-template-columns: repeat(2, 1fr); }
    .sb-upload { flex-direction: column; align-items: stretch; text-align: center; }
    .sb-upload-preview { margin: 0 auto; }
}
</style>

<div class="sb-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show"><i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>
    <?php if ($success): ?><script>document.addEventListener('DOMContentLoaded',()=>showToast(<?= json_encode($success) ?>,'success'));</script><?php endif; ?>
    <?php if ($error): ?><script>document.addEventListener('DOMContentLoaded',()=>showToast(<?= json_encode($error) ?>,'error'));</script><?php endif; ?>

    <!-- HERO -->
    <div class="sb-hero">
        <div class="sb-hero-inner">
            <div>
                <h1>🎛️ Manage Sidebar</h1>
                <p>Drag to reorder · Live preview · Logo management · Import/Export · Duplicate · Bulk actions</p>
            </div>
            <div class="sb-hero-actions">
                <button class="sb-hero-btn" onclick="openPreview()"><i class="bi bi-eye"></i> Live Preview</button>
                <a href="/work-portal/admin/dashboard.php" class="sb-hero-btn"><i class="bi bi-box-arrow-up-right"></i> Dashboard</a>
                <a href="?export=1" class="sb-hero-btn"><i class="bi bi-download"></i> Export</a>
            </div>
        </div>
        <div class="sb-stats">
            <div class="sb-stat"><div class="sb-stat-val"><?= $stats['groups'] ?></div><div class="sb-stat-label">Groups</div><div class="sb-stat-sub"><?= $stats['groups_on'] ?> active</div></div>
            <div class="sb-stat"><div class="sb-stat-val"><?= $stats['items'] ?></div><div class="sb-stat-label">Items</div><div class="sb-stat-sub"><?= $stats['items_on'] ?> active</div></div>
            <div class="sb-stat"><div class="sb-stat-val"><?= $stats['permissions'] ?></div><div class="sb-stat-label">Permissions</div><div class="sb-stat-sub">available rules</div></div>
            <div class="sb-stat"><div class="sb-stat-val"><?= $stats['with_badge'] ?></div><div class="sb-stat-label">Badges</div><div class="sb-stat-sub">live counters</div></div>
        </div>
    </div>

    <!-- TABS -->
    <div class="sb-tabs">
        <a href="?tab=groups" class="sb-tab <?= $tab==='groups'?'active':'' ?>"><i class="bi bi-collection-fill"></i> Groups <span class="count"><?= count($groups) ?></span></a>
        <a href="?tab=items" class="sb-tab <?= $tab==='items'?'active':'' ?>"><i class="bi bi-list-ul"></i> Items <span class="count"><?= count($items) ?></span></a>
        <a href="?tab=tools" class="sb-tab <?= $tab==='tools'?'active':'' ?>"><i class="bi bi-tools"></i> Import / Export</a>
        <a href="?tab=settings" class="sb-tab <?= $tab==='settings'?'active':'' ?>"><i class="bi bi-gear-fill"></i> Settings</a>
    </div>

    <?php if ($tab === 'settings'): ?>

        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <!-- BRANDING -->
            <div class="sb-card">
                <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-briefcase-fill"></i> Branding</h5></div>

                <div class="sb-grid-2">
                    <div class="sb-fg">
                        <label>Brand Name</label>
                        <input type="text" name="settings[brand_name]" value="<?= htmlspecialchars($s('brand_name','Work Portal')) ?>">
                    </div>
                    <div class="sb-fg">
                        <label>Subtitle</label>
                        <input type="text" name="settings[brand_subtitle]" value="<?= htmlspecialchars($s('brand_subtitle','Admin Panel')) ?>">
                    </div>
                </div>

                <!-- LOGO UPLOAD -->
                <div class="sb-fg">
                    <label>Brand Logo</label>
                    <div class="sb-upload" id="logoUpload">
                        <div class="sb-upload-preview">
                            <?php if (!empty($s('brand_logo'))): ?>
                                <img src="<?= preg_match('#^https?://#i', $s('brand_logo')) ? htmlspecialchars($s('brand_logo')) : '/' . ltrim(htmlspecialchars($s('brand_logo')), '/') ?>" alt="Logo" id="logoPreviewImg">
                            <?php else: ?>
                                <i class="bi <?= htmlspecialchars($s('brand_icon','bi-kanban-fill')) ?>" id="logoPreviewIcon"></i>
                            <?php endif; ?>
                            <div class="sb-upload-progress" id="logoProgress"><i class="bi bi-arrow-repeat"></i></div>
                        </div>
                        <div class="sb-upload-info">
                            <strong>Upload Logo</strong>
                            <small>PNG, JPG, SVG, WEBP · Max 2MB · Replaces the icon</small>
                        </div>
                        <div class="sb-upload-actions">
                            <button type="button" class="sb-btn primary" onclick="document.getElementById('logoFile').click()"><i class="bi bi-upload"></i> Upload</button>
                            <?php if (!empty($s('brand_logo'))): ?>
                                <button type="button" class="sb-btn danger" onclick="removeBranding('logo')"><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </div>
                        <input type="file" id="logoFile" accept="image/png,image/jpeg,image/svg+xml,image/webp" onchange="uploadBranding(this,'logo')">
                    </div>
                </div>

                <!-- FAVICON UPLOAD -->
                <div class="sb-fg">
                    <label>Favicon</label>
                    <div class="sb-upload" id="faviconUpload">
                        <div class="sb-upload-preview">
                            <?php if (!empty($s('favicon'))): ?>
                                <img src="<?= preg_match('#^https?://#i', $s('favicon')) ? htmlspecialchars($s('favicon')) : '/' . ltrim(htmlspecialchars($s('favicon')), '/') ?>" alt="Favicon">
                            <?php else: ?>
                                <i class="bi bi-globe2"></i>
                            <?php endif; ?>
                            <div class="sb-upload-progress" id="faviconProgress"><i class="bi bi-arrow-repeat"></i></div>
                        </div>
                        <div class="sb-upload-info">
                            <strong>Upload Favicon</strong>
                            <small>ICO, PNG, SVG · Shown in browser tab</small>
                        </div>
                        <div class="sb-upload-actions">
                            <button type="button" class="sb-btn primary" onclick="document.getElementById('faviconFile').click()"><i class="bi bi-upload"></i> Upload</button>
                            <?php if (!empty($s('favicon'))): ?>
                                <button type="button" class="sb-btn danger" onclick="removeBranding('favicon')"><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </div>
                        <input type="file" id="faviconFile" accept="image/x-icon,image/png,image/svg+xml,image/vnd.microsoft.icon" onchange="uploadBranding(this,'favicon')">
                    </div>
                </div>

                <div class="sb-fg">
                    <label>Fallback Icon <span style="font-weight:500;text-transform:none;color:var(--sb-muted);">(used when no logo)</span></label>
                    <div class="sb-icon-picker" id="iconPickerBrand">
                        <?php foreach (array_slice($iconOptions, 0, 24) as $ic): ?>
                            <label class="sb-icon-pick" data-icon="<?= $ic ?>" title="<?= $ic ?>">
                                <input type="radio" name="settings[brand_icon]" value="<?= $ic ?>" <?= $s('brand_icon','bi-kanban-fill') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- COLORS -->
            <div class="sb-card">
                <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-palette2"></i> Colors</h5></div>
                <div class="sb-grid-2">
                    <div class="sb-fg"><label>Background From</label><input type="color" name="settings[sidebar_bg_from]" value="<?= htmlspecialchars($s('sidebar_bg_from','#1B365D')) ?>"></div>
                    <div class="sb-fg"><label>Background To</label><input type="color" name="settings[sidebar_bg_to]" value="<?= htmlspecialchars($s('sidebar_bg_to','#0f172a')) ?>"></div>
                    <div class="sb-fg"><label>Accent Color</label><input type="color" name="settings[sidebar_accent]" value="<?= htmlspecialchars($s('sidebar_accent','#60a5fa')) ?>"></div>
                    <div class="sb-fg"><label>Text Color</label><input type="text" name="settings[sidebar_text]" value="<?= htmlspecialchars($s('sidebar_text','rgba(255,255,255,0.75)')) ?>"></div>
                </div>
            </div>

            <!-- FEATURES -->
            <div class="sb-card">
                <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-sliders"></i> Features</h5></div>
                <label class="sb-toggle"><input type="checkbox" name="settings[search_enabled]" value="1" <?= $s('search_enabled','1')==='1'?'checked':'' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Search Bar</span></label>
                <label class="sb-toggle"><input type="checkbox" name="settings[expand_all_btn]" value="1" <?= $s('expand_all_btn','1')==='1'?'checked':'' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Expand / Collapse All Buttons</span></label>
                <label class="sb-toggle"><input type="checkbox" name="settings[mini_mode_enabled]" value="1" <?= $s('mini_mode_enabled','1')==='1'?'checked':'' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Mini Mode (icons-only)</span></label>
            </div>

            <div class="sb-save-bar">
                <button type="submit" class="sb-btn primary" style="padding:12px 24px;"><i class="bi bi-check-lg"></i> Save Settings</button>
                <span style="font-size:11.5px;color:var(--sb-muted);">Press <kbd>Ctrl</kbd>+<kbd>S</kbd></span>
            </div>
        </form>

        <!-- DANGER ZONE -->
        <div class="sb-card" style="border-color:#fecaca;background:#fef2f2;">
            <div class="sb-card-head" style="border-color:#fecaca;"><h5 class="sb-card-title" style="color:#991b1b;"><i class="bi bi-exclamation-triangle-fill"></i> Danger Zone</h5></div>
            <p style="font-size:13.5px;color:#7f1d1d;margin:0 0 14px;">Reset sidebar to default groups + items. All custom changes will be lost.</p>
            <form method="POST" onsubmit="return confirm('Delete ALL custom groups/items and reset to defaults?');">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="reset_defaults">
                <input type="hidden" name="confirm" value="YES">
                <button type="submit" class="sb-btn danger"><i class="bi bi-arrow-counterclockwise"></i> Reset to Defaults</button>
            </form>
        </div>

    <?php elseif ($tab === 'tools'): ?>

        <div class="sb-layout">
            <div class="sb-card sb-sticky">
                <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-upload"></i> Import Config</h5></div>
                <form method="POST" enctype="multipart/form-data">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="import_json">
                    <div class="sb-fg"><label>Upload JSON file</label><input type="file" name="json_file" accept=".json,application/json" style="padding:9px;"></div>
                    <div class="sb-fg"><label>Or paste JSON</label><textarea name="json_data" rows="6" placeholder='{"groups":[...],"items":[...]}'></textarea></div>
                    <label class="sb-toggle"><input type="checkbox" name="wipe" value="1"><span class="sb-toggle-track"></span><span class="sb-toggle-label">Wipe existing data first</span></label>
                    <button type="submit" class="sb-btn primary" style="width:100%;justify-content:center;"><i class="bi bi-cloud-upload"></i> Import</button>
                </form>
            </div>
            <div>
                <div class="sb-card">
                    <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-download"></i> Export / Backup</h5></div>
                    <p style="font-size:13px;color:var(--sb-muted);margin-bottom:14px;">Download the current sidebar configuration as a JSON file. Use it as a backup or transfer between environments.</p>
                    <a href="?export=1" class="sb-btn primary"><i class="bi bi-download"></i> Download JSON Backup</a>
                    <div style="margin-top:16px;padding:14px;background:var(--sb-bg);border-radius:11px;font-size:12px;color:var(--sb-muted);">
                        <strong style="color:var(--sb-text);display:block;margin-bottom:6px;"><i class="bi bi-info-circle"></i> What's included:</strong>
                        Groups · Items · Permissions · Badges · Settings (branding + colors) · Sort order
                    </div>
                </div>
                <div class="sb-card">
                    <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-lightning-charge-fill"></i> Quick Stats</h5></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div style="padding:14px;background:var(--sb-bg);border-radius:11px;">
                            <div style="font-size:22px;font-weight:900;color:var(--sb-primary);"><?= $stats['groups'] ?></div>
                            <div style="font-size:11px;color:var(--sb-muted);text-transform:uppercase;font-weight:700;">Groups</div>
                        </div>
                        <div style="padding:14px;background:var(--sb-bg);border-radius:11px;">
                            <div style="font-size:22px;font-weight:900;color:var(--sb-primary-2);"><?= $stats['items'] ?></div>
                            <div style="font-size:11px;color:var(--sb-muted);text-transform:uppercase;font-weight:700;">Items</div>
                        </div>
                        <div style="padding:14px;background:var(--sb-bg);border-radius:11px;">
                            <div style="font-size:22px;font-weight:900;color:var(--sb-success);"><?= $stats['items_on'] ?></div>
                            <div style="font-size:11px;color:var(--sb-muted);text-transform:uppercase;font-weight:700;">Active</div>
                        </div>
                        <div style="padding:14px;background:var(--sb-bg);border-radius:11px;">
                            <div style="font-size:22px;font-weight:900;color:var(--sb-danger);"><?= $stats['items'] - $stats['items_on'] ?></div>
                            <div style="font-size:11px;color:var(--sb-muted);text-transform:uppercase;font-weight:700;">Disabled</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'groups'): ?>

        <div class="sb-layout">
            <div class="sb-card sb-sticky">
                <div class="sb-card-head">
                    <h5 class="sb-card-title"><i class="bi <?= $editGroup ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i> <?= $editGroup ? 'Edit Group' : 'Add Group' ?></h5>
                </div>
                <form method="POST">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save_group">
                    <input type="hidden" name="id" value="<?= (int)($editGroup['id'] ?? 0) ?>">

                    <?php if (!$editGroup): ?>
                    <div class="sb-fg"><label>Group Key *</label><input type="text" name="group_key" required placeholder="e.g. my_group" oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '_')"><small>Lowercase, no spaces</small></div>
                    <?php endif; ?>

                    <div class="sb-fg"><label>Group Title *</label><input type="text" name="group_title" required value="<?= htmlspecialchars($editGroup['group_title'] ?? '') ?>" placeholder="e.g. Analytics"></div>

                    <div class="sb-fg">
                        <label>Icon</label>
                        <input type="text" class="sb-icon-search" placeholder="🔍 Search icons..." oninput="filterIcons(this,'group')">
                        <div class="sb-icon-picker" id="iconPickerGroup">
                            <?php foreach ($iconOptions as $ic): ?>
                                <label class="sb-icon-pick" data-icon="<?= $ic ?>" title="<?= $ic ?>">
                                    <input type="radio" name="group_icon" value="<?= $ic ?>" <?= ($editGroup['group_icon'] ?? 'bi-folder-fill') === $ic ? 'checked' : '' ?>>
                                    <span><i class="bi <?= $ic ?>"></i></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="sb-fg"><label>Permission (visibility)</label>
                        <select name="permission_slug">
                            <option value="">Always visible</option>
                            <?php foreach ($rules as $r): ?>
                                <option value="<?= htmlspecialchars($r['rule_slug']) ?>" <?= ($editGroup['permission_slug'] ?? '') === $r['rule_slug'] ? 'selected' : '' ?>><?= htmlspecialchars($r['rule_label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>Only show this group if user has this permission</small>
                    </div>

                    <div class="sb-fg"><label>Badge Source</label>
                        <select name="badge_source">
                            <?php foreach ($badgeSources as $k => $label): ?>
                                <option value="<?= $k ?>" <?= ($editGroup['badge_source'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sb-fg"><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)($editGroup['sort_order'] ?? 0) ?>"></div>

                    <label class="sb-toggle"><input type="checkbox" name="is_active" value="1" <?= ($editGroup['is_active'] ?? 1) ? 'checked' : '' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Active</span></label>

                    <button type="submit" class="sb-btn primary" style="width:100%;justify-content:center;"><i class="bi bi-check-lg"></i> <?= $editGroup ? 'Update' : 'Add Group' ?></button>
                    <?php if ($editGroup): ?><a href="?tab=groups" class="sb-btn" style="width:100%;justify-content:center;margin-top:8px;">Cancel</a><?php endif; ?>
                </form>
            </div>

            <div>
                <div class="sb-searchbar">
                    <div class="sb-search-wrap"><i class="bi bi-search"></i><input type="text" id="searchGroups" placeholder="Search groups..." oninput="filterGroups(this.value)"></div>
                    <button class="sb-filter-chip active" data-filter="all" onclick="setGroupFilter('all',this)">All</button>
                    <button class="sb-filter-chip" data-filter="active" onclick="setGroupFilter('active',this)">Active</button>
                    <button class="sb-filter-chip" data-filter="inactive" onclick="setGroupFilter('inactive',this)">Disabled</button>
                </div>

                <?php if (empty($groups)): ?>
                    <div class="sb-card sb-empty"><i class="bi bi-collection"></i><h3>No groups yet</h3><p>Add your first sidebar group from the left panel</p></div>
                <?php else: ?>
                    <div id="groupsList">
                        <?php foreach ($groups as $g): 
                            $grpItems = $itemsByGroup[$g['id']] ?? [];
                        ?>
                        <div class="sb-group-card" data-id="<?= (int)$g['id'] ?>" data-search="<?= htmlspecialchars(strtolower($g['group_title'] . ' ' . $g['group_key'])) ?>" data-active="<?= $g['is_active'] ? '1' : '0' ?>">
                            <div class="sb-group-head">
                                <input type="checkbox" class="sb-checkbox group-cb" value="<?= (int)$g['id'] ?>" onchange="updateBulkBar('group')">
                                <span class="sb-drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                                <div class="sb-group-icon"><i class="bi <?= htmlspecialchars($g['group_icon']) ?>"></i></div>
                                <div class="sb-group-info">
                                    <div class="sb-group-title">
                                        <?= htmlspecialchars($g['group_title']) ?>
                                        <?php if (!$g['is_active']): ?><span class="sb-badge inactive">Disabled</span><?php endif; ?>
                                        <?php if (!empty($grpItems)): ?><span class="sb-badge count"><?= count($grpItems) ?> items</span><?php endif; ?>
                                    </div>
                                    <div class="sb-group-key"><?= htmlspecialchars($g['group_key']) ?></div>
                                    <?php if ($g['permission_slug']): ?><div style="margin-top:5px;"><span class="sb-badge perm"><i class="bi bi-lock-fill"></i> <?= htmlspecialchars($g['permission_slug']) ?></span></div><?php endif; ?>
                                </div>
                                <div class="sb-group-actions">
                                    <a href="?edit_group=<?= (int)$g['id'] ?>" class="sb-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <button type="button" class="sb-btn sm icon-only" title="Duplicate" onclick="doAction('duplicate_group',<?= (int)$g['id'] ?>)"><i class="bi bi-files"></i></button>
                                    <button type="button" class="sb-btn sm icon-only" title="Toggle" onclick="doAction('toggle_group',<?= (int)$g['id'] ?>)"><i class="bi bi-toggle-<?= $g['is_active']?'on':'off' ?>"></i></button>
                                    <button type="button" class="sb-btn sm icon-only danger" title="Delete" onclick="confirmDelete('delete_group',<?= (int)$g['id'] ?>,'Delete group &quot;<?= htmlspecialchars(addslashes($g['group_title'])) ?>&quot; and all its items?')"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            <div class="sb-group-items" data-group-items="<?= (int)$g['id'] ?>">
                                <?php if (empty($grpItems)): ?>
                                    <div class="sb-group-empty">No items yet. Add from the Items tab.</div>
                                <?php else: foreach ($grpItems as $it): ?>
                                    <div class="sb-item <?= !$it['is_active'] ? 'disabled' : '' ?>" data-id="<?= (int)$it['id'] ?>" style="margin-bottom:6px;">
                                        <span class="sb-drag-handle" style="font-size:14px;"><i class="bi bi-grip-vertical"></i></span>
                                        <div class="sb-item-icon" style="width:34px;height:34px;font-size:15px;"><i class="bi <?= htmlspecialchars($it['item_icon']) ?>"></i></div>
                                        <div class="sb-item-info">
                                            <div class="sb-item-label" style="font-size:13px;">
                                                <?= htmlspecialchars($it['item_label']) ?>
                                                <?php if ($it['badge_source']): ?><span class="sb-badge badge-src"><?= htmlspecialchars($badgeSources[$it['badge_source']] ?? $it['badge_source']) ?></span><?php endif; ?>
                                            </div>
                                            <div class="sb-item-url" style="font-size:10.5px;"><?= htmlspecialchars($it['item_url']) ?></div>
                                        </div>
                                        <div class="sb-item-actions">
                                            <a href="?tab=items&edit_item=<?= (int)$it['id'] ?>" class="sb-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                                            <button type="button" class="sb-btn sm icon-only" title="Duplicate" onclick="doAction('duplicate_item',<?= (int)$it['id'] ?>)"><i class="bi bi-files"></i></button>
                                            <button type="button" class="sb-btn sm icon-only danger" onclick="confirmDelete('delete_item',<?= (int)$it['id'] ?>,'Delete item &quot;<?= htmlspecialchars(addslashes($it['item_label'])) ?>&quot;?')"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($tab === 'items'): ?>

        <div class="sb-layout">
            <div class="sb-card sb-sticky">
                <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi <?= $editItem ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i> <?= $editItem ? 'Edit Item' : 'Add Item' ?></h5></div>
                <form method="POST">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save_item">
                    <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">

                    <div class="sb-fg"><label>Group *</label>
                        <select name="group_id" required>
                            <option value="">— Select group —</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= (int)$g['id'] ?>" <?= ($editItem['group_id'] ?? 0) == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['group_title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sb-fg"><label>Label *</label><input type="text" name="item_label" required value="<?= htmlspecialchars($editItem['item_label'] ?? '') ?>" placeholder="e.g. All Tasks"></div>
                    <div class="sb-fg"><label>URL *</label><input type="text" name="item_url" required value="<?= htmlspecialchars($editItem['item_url'] ?? '') ?>" placeholder="/work-portal/admin/tasks.php"></div>

                    <div class="sb-fg">
                        <label>Icon</label>
                        <input type="text" class="sb-icon-search" placeholder="🔍 Search icons..." oninput="filterIcons(this,'item')">
                        <div class="sb-icon-picker" id="iconPickerItem">
                            <?php foreach ($iconOptions as $ic): ?>
                                <label class="sb-icon-pick" data-icon="<?= $ic ?>" title="<?= $ic ?>">
                                    <input type="radio" name="item_icon" value="<?= $ic ?>" <?= ($editItem['item_icon'] ?? 'bi-circle') === $ic ? 'checked' : '' ?>>
                                    <span><i class="bi <?= $ic ?>"></i></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="sb-fg"><label>Permission</label>
                        <select name="permission_slug">
                            <option value="">Always visible</option>
                            <?php foreach ($rules as $r): ?>
                                <option value="<?= htmlspecialchars($r['rule_slug']) ?>" <?= ($editItem['permission_slug'] ?? '') === $r['rule_slug'] ? 'selected' : '' ?>><?= htmlspecialchars($r['rule_label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sb-fg"><label>Active Pages (comma-separated)</label><input type="text" name="active_pages" value="<?= htmlspecialchars($editItem['active_pages'] ?? '') ?>" placeholder="tasks.php,task-add.php"><small>Highlight this item when these pages are open</small></div>

                    <div class="sb-fg"><label>Badge Source</label>
                        <select name="badge_source">
                            <?php foreach ($badgeSources as $k => $label): ?>
                                <option value="<?= $k ?>" <?= ($editItem['badge_source'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sb-fg"><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)($editItem['sort_order'] ?? 0) ?>"></div>

                    <label class="sb-toggle"><input type="checkbox" name="open_new_tab" value="1" <?= ($editItem['open_new_tab'] ?? 0) ? 'checked' : '' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Open in new tab</span></label>
                    <label class="sb-toggle"><input type="checkbox" name="is_active" value="1" <?= ($editItem['is_active'] ?? 1) ? 'checked' : '' ?>><span class="sb-toggle-track"></span><span class="sb-toggle-label">Active</span></label>

                    <button type="submit" class="sb-btn primary" style="width:100%;justify-content:center;"><i class="bi bi-check-lg"></i> <?= $editItem ? 'Update' : 'Add Item' ?></button>
                    <?php if ($editItem): ?><a href="?tab=items" class="sb-btn" style="width:100%;justify-content:center;margin-top:8px;">Cancel</a><?php endif; ?>
                </form>
            </div>

            <div>
                <div class="sb-searchbar">
                    <div class="sb-search-wrap"><i class="bi bi-search"></i><input type="text" id="searchItems" placeholder="Search items..." oninput="filterItems(this.value)"></div>
                    <button class="sb-filter-chip active" data-ifilter="all" onclick="setItemFilter('all',this)">All</button>
                    <button class="sb-filter-chip" data-ifilter="active" onclick="setItemFilter('active',this)">Active</button>
                    <button class="sb-filter-chip" data-ifilter="inactive" onclick="setItemFilter('inactive',this)">Disabled</button>
                </div>

                <div class="sb-card">
                    <div class="sb-card-head"><h5 class="sb-card-title"><i class="bi bi-list-ul"></i> All Items (<?= count($items) ?>)</h5></div>
                    <?php if (empty($items)): ?>
                        <div class="sb-empty"><i class="bi bi-list-ul"></i><h3>No items yet</h3><p>Add your first item from the left panel</p></div>
                    <?php else:
                        $groupedItems = [];
                        foreach ($items as $it) $groupedItems[$it['group_id'] ?? 0][] = $it;
                        foreach ($groups as $g):
                            $grpItems = $groupedItems[$g['id']] ?? [];
                            if (empty($grpItems)) continue;
                    ?>
                        <div style="margin-bottom:20px;" data-item-group>
                            <div style="font-size:12px;font-weight:800;color:var(--sb-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;display:flex;align-items:center;gap:6px;">
                                <i class="bi <?= htmlspecialchars($g['group_icon']) ?>" style="color:var(--sb-primary);"></i>
                                <?= htmlspecialchars($g['group_title']) ?>
                                <span style="background:var(--sb-bg);padding:2px 8px;border-radius:20px;font-size:10px;"><?= count($grpItems) ?></span>
                            </div>
                            <?php foreach ($grpItems as $it): ?>
                                <div class="sb-item <?= !$it['is_active'] ? 'disabled' : '' ?>" data-search="<?= htmlspecialchars(strtolower($it['item_label'] . ' ' . $it['item_url'])) ?>" data-active="<?= $it['is_active'] ? '1' : '0' ?>">
                                    <input type="checkbox" class="sb-checkbox item-cb" value="<?= (int)$it['id'] ?>" onchange="updateBulkBar('item')">
                                    <div class="sb-item-icon"><i class="bi <?= htmlspecialchars($it['item_icon']) ?>"></i></div>
                                    <div class="sb-item-info">
                                        <div class="sb-item-label">
                                            <?= htmlspecialchars($it['item_label']) ?>
                                            <?php if (!$it['is_active']): ?><span class="sb-badge inactive">Disabled</span><?php endif; ?>
                                            <?php if (!empty($it['open_new_tab'])): ?><span class="sb-badge newtab"><i class="bi bi-box-arrow-up-right"></i></span><?php endif; ?>
                                        </div>
                                        <div class="sb-item-url"><?= htmlspecialchars($it['item_url']) ?></div>
                                        <div class="sb-item-meta">
                                            <?php if ($it['permission_slug']): ?><span class="sb-badge perm"><i class="bi bi-lock-fill"></i> <?= htmlspecialchars($it['permission_slug']) ?></span><?php endif; ?>
                                            <?php if ($it['badge_source']): ?><span class="sb-badge badge-src"><?= htmlspecialchars($badgeSources[$it['badge_source']] ?? $it['badge_source']) ?></span><?php endif; ?>
                                            <span><i class="bi bi-sort-numeric-down"></i> <?= (int)$it['sort_order'] ?></span>
                                        </div>
                                    </div>
                                    <div class="sb-item-actions">
                                        <a href="?tab=items&edit_item=<?= (int)$it['id'] ?>" class="sb-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                                        <button type="button" class="sb-btn sm icon-only" title="Duplicate" onclick="doAction('duplicate_item',<?= (int)$it['id'] ?>)"><i class="bi bi-files"></i></button>
                                        <button type="button" class="sb-btn sm icon-only" onclick="doAction('toggle_item',<?= (int)$it['id'] ?>)"><i class="bi bi-toggle-<?= $it['is_active']?'on':'off' ?>"></i></button>
                                        <button type="button" class="sb-btn sm icon-only danger" onclick="confirmDelete('delete_item',<?= (int)$it['id'] ?>,'Delete item &quot;<?= htmlspecialchars(addslashes($it['item_label'])) ?>&quot;?')"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<!-- PREVIEW DRAWER -->
<div class="sb-preview-overlay" id="previewOverlay" onclick="closePreview()"></div>
<div class="sb-preview-drawer" id="previewDrawer">
    <div class="sb-preview-head">
        <h3><i class="bi bi-eye"></i> Live Preview</h3>
        <button class="sb-preview-close" onclick="closePreview()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="sb-preview-body">
        <div class="sb-preview-sidebar">
            <div class="sb-preview-brand">
                <div class="sb-preview-brand-icon">
                    <?php if (!empty($s('brand_logo'))): ?>
                        <img src="<?= preg_match('#^https?://#i', $s('brand_logo')) ? htmlspecialchars($s('brand_logo')) : '/' . ltrim(htmlspecialchars($s('brand_logo')), '/') ?>" alt="">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($s('brand_icon','bi-kanban-fill')) ?>"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="sb-preview-brand-name"><?= htmlspecialchars($s('brand_name','Work Portal')) ?></div>
                    <div class="sb-preview-brand-sub"><?= htmlspecialchars($s('brand_subtitle','Admin Panel')) ?></div>
                </div>
            </div>
            <?php if ($s('search_enabled','1')==='1'): ?>
                <div class="sb-preview-search"><i class="bi bi-search"></i> Search...</div>
            <?php endif; ?>
            <?php foreach ($groups as $g): if (!$g['is_active']) continue; $grpItems = $itemsByGroup[$g['id']] ?? []; ?>
                <div class="sb-preview-group">
                    <div class="sb-preview-group-title"><i class="bi <?= htmlspecialchars($g['group_icon']) ?>"></i> <?= htmlspecialchars($g['group_title']) ?></div>
                    <?php foreach ($grpItems as $it): if (!$it['is_active']) continue; ?>
                        <a href="#" class="sb-preview-item" onclick="event.preventDefault();">
                            <i class="bi <?= htmlspecialchars($it['item_icon']) ?>"></i>
                            <span><?= htmlspecialchars($it['item_label']) ?></span>
                            <?php if ($it['badge_source']): ?><span class="sb-preview-badge">3</span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- DELETE MODAL -->
<div class="sb-modal" id="deleteModal">
    <div class="sb-modal-inner">
        <div class="sb-modal-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <h3 class="sb-modal-title" id="deleteTitle">Delete?</h3>
        <p class="sb-modal-msg" id="deleteMsg"></p>
        <div style="display:flex;gap:10px;">
            <button type="button" class="sb-btn" onclick="closeDelete()" style="flex:1;justify-content:center;">Cancel</button>
            <button type="button" class="sb-btn danger" id="deleteConfirmBtn" style="flex:1;justify-content:center;"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<!-- BULK BAR -->
<div id="bulkBar" class="sb-bulk-bar" style="display:none;">
    <strong style="font-size:13px;"><span id="bulkCount">0</span> selected</strong>
    <button type="button" onclick="bulkOp('enable')"><i class="bi bi-check-circle"></i> Enable</button>
    <button type="button" onclick="bulkOp('disable')"><i class="bi bi-pause-circle"></i> Disable</button>
    <button type="button" class="sb-bulk-danger" onclick="bulkOp('delete')"><i class="bi bi-trash"></i> Delete</button>
    <button type="button" onclick="clearBulk()" style="background:transparent;"><i class="bi bi-x"></i></button>
</div>

<!-- TOASTS -->
<div class="sb-toasts" id="toasts"></div>

<!-- HIDDEN ACTION FORM -->
<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
    <input type="hidden" name="op" id="bulkOp">
    <input type="hidden" name="type" id="bulkType">
    <input type="hidden" name="ids" id="bulkIds">
</form>

<form method="POST" id="brandingForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="brandingAction">
    <input type="hidden" name="kind" id="brandingKind">
</form>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
const CSRF = <?= json_encode(function_exists('csrf_token') ? csrf_token() : '') ?>;
let pendingDelete = null;

/* ============================================================
   TOASTS
   ============================================================ */
function showToast(msg, type = 'info') {
    const icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    const el = document.createElement('div');
    el.className = 'sb-toast ' + type;
    el.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i><div class="sb-toast-text">${msg}</div>`;
    document.getElementById('toasts').appendChild(el);
    setTimeout(() => {
        el.style.transition = 'opacity 0.3s, transform 0.3s';
        el.style.opacity = '0';
        el.style.transform = 'translateX(100%)';
        setTimeout(() => el.remove(), 300);
    }, 3200);
}

/* ============================================================
   BRANDING UPLOAD
   ============================================================ */
function uploadBranding(input, kind) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const progressId = kind === 'favicon' ? 'faviconProgress' : 'logoProgress';
    const progress = document.getElementById(progressId);
    if (progress) progress.classList.add('show');

    const fd = new FormData();
    fd.append('action', 'upload_branding');
    fd.append('kind', kind);
    fd.append('file', file);
    fd.append('csrf_token', CSRF);

    fetch(window.location.pathname + window.location.search, {
        method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(d => {
        progress?.classList.remove('show');
        if (d.ok) {
            showToast(kind === 'favicon' ? 'Favicon updated' : 'Logo updated', 'success');
            setTimeout(() => location.reload(), 700);
        } else {
            showToast(d.error || 'Upload failed', 'error');
        }
    })
    .catch(() => { progress?.classList.remove('show'); showToast('Upload failed', 'error'); });
}

function removeBranding(kind) {
    if (!confirm(`Remove ${kind}?`)) return;
    document.getElementById('brandingAction').value = 'remove_branding';
    document.getElementById('brandingKind').value = kind;
    document.getElementById('brandingForm').submit();
}

/* ============================================================
   ACTIONS
   ============================================================ */
function doAction(action, id) {
    document.getElementById('actionName').value = action;
    document.getElementById('actionId').value = id;
    document.getElementById('actionForm').submit();
}

function confirmDelete(action, id, msg) {
    pendingDelete = { action, id };
    document.getElementById('deleteTitle').textContent = action.includes('group') ? 'Delete Group?' : 'Delete Item?';
    document.getElementById('deleteMsg').innerHTML = msg;
    document.getElementById('deleteModal').classList.add('open');
}
function closeDelete() {
    document.getElementById('deleteModal').classList.remove('open');
    pendingDelete = null;
}
document.getElementById('deleteConfirmBtn').addEventListener('click', () => {
    if (!pendingDelete) return;
    doAction(pendingDelete.action, pendingDelete.id);
});
document.getElementById('deleteModal').addEventListener('click', function(e) { if (e.target === this) closeDelete(); });

/* ============================================================
   PREVIEW
   ============================================================ */
function openPreview() {
    document.getElementById('previewOverlay').classList.add('open');
    document.getElementById('previewDrawer').classList.add('open');
}
function closePreview() {
    document.getElementById('previewOverlay').classList.remove('open');
    document.getElementById('previewDrawer').classList.remove('open');
}

/* ============================================================
   SEARCH & FILTER
   ============================================================ */
let groupFilter = 'all', itemFilter = 'all';

function filterGroups(q) {
    q = q.toLowerCase().trim();
    document.querySelectorAll('#groupsList .sb-group-card').forEach(card => {
        const matchSearch = !q || (card.dataset.search || '').includes(q);
        const matchFilter = groupFilter === 'all' || (groupFilter === 'active' ? card.dataset.active === '1' : card.dataset.active === '0');
        card.style.display = (matchSearch && matchFilter) ? '' : 'none';
    });
}
function setGroupFilter(f, btn) {
    groupFilter = f;
    document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterGroups(document.getElementById('searchGroups')?.value || '');
}

function filterItems(q) {
    q = q.toLowerCase().trim();
    document.querySelectorAll('[data-item-group]').forEach(group => {
        let visible = 0;
        group.querySelectorAll('.sb-item').forEach(it => {
            const matchSearch = !q || (it.dataset.search || '').includes(q);
            const matchFilter = itemFilter === 'all' || (itemFilter === 'active' ? it.dataset.active === '1' : it.dataset.active === '0');
            const show = matchSearch && matchFilter;
            it.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        group.style.display = visible ? '' : 'none';
    });
}
function setItemFilter(f, btn) {
    itemFilter = f;
    document.querySelectorAll('[data-ifilter]').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterItems(document.getElementById('searchItems')?.value || '');
}

/* ============================================================
   ICON SEARCH
   ============================================================ */
function filterIcons(input, which) {
    const q = input.value.toLowerCase().trim();
    const map = { group: 'iconPickerGroup', item: 'iconPickerItem', brand: 'iconPickerBrand' };
    const container = document.getElementById(map[which]);
    if (!container) return;
    container.querySelectorAll('.sb-icon-pick').forEach(pick => {
        const icon = (pick.dataset.icon || '').toLowerCase();
        pick.classList.toggle('hidden', q && !icon.includes(q));
    });
}

/* ============================================================
   BULK SELECTION
   ============================================================ */
function updateBulkBar(type) {
    const cbs = document.querySelectorAll(type + '-cb:checked');
    const bar = document.getElementById('bulkBar');
    document.getElementById('bulkCount').textContent = cbs.length;
    if (cbs.length > 0) {
        bar.style.display = 'flex';
        document.getElementById('bulkType').value = type;
    } else {
        bar.style.display = 'none';
    }
}
function clearBulk() {
    document.querySelectorAll('.sb-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('bulkBar').style.display = 'none';
}
function bulkOp(op) {
    const type = document.getElementById('bulkType').value;
    const ids = [...document.querySelectorAll(type + '-cb:checked')].map(cb => cb.value);
    if (!ids.length) return;
    if (op === 'delete' && !confirm(`Delete ${ids.length} item(s)? This cannot be undone.`)) return;
    document.getElementById('actionName').value = 'bulk_action';
    document.getElementById('bulkOp').value = op;
    document.getElementById('bulkIds').value = JSON.stringify(ids);
    document.getElementById('actionForm').submit();
}

/* ============================================================
   DRAG & DROP
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Sortable === 'undefined') return;
    const groupsList = document.getElementById('groupsList');
    if (groupsList) {
        new Sortable(groupsList, {
            animation: 180,
            handle: '.sb-drag-handle',
            ghostClass: 'dragging',
            onEnd: () => {
                const ids = [...groupsList.querySelectorAll('.sb-group-card')].map(c => c.dataset.id);
                saveOrder('group', ids);
            }
        });
    }
    document.querySelectorAll('[data-group-items]').forEach(container => {
        new Sortable(container, {
            animation: 180,
            handle: '.sb-drag-handle',
            ghostClass: 'dragging',
            group: 'items',
            onEnd: () => {
                const ids = [...container.querySelectorAll('.sb-item')].map(i => i.dataset.id).filter(Boolean);
                saveOrder('item', ids);
            }
        });
    });
});

function saveOrder(type, ids) {
    fetch(window.location.pathname + window.location.search, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: new URLSearchParams({ action: 'reorder', type, order: JSON.stringify(ids), csrf_token: CSRF })
    })
    .then(r => r.json())
    .then(d => { if (d.ok) showToast('Order saved', 'success'); })
    .catch(() => showToast('Could not save order', 'error'));
}

/* ============================================================
   KEYBOARD SHORTCUTS
   ============================================================ */
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeDelete(); closePreview(); }
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        const form = document.querySelector('form[method="POST"]:not([style*="display:none"])');
        if (form && document.activeElement.tagName !== 'TEXTAREA') {
            e.preventDefault();
            form.submit();
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
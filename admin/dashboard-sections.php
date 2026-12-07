<?php
/**
 * Dashboard Sections Manager v5.0 — FINAL
 * - Global tab (drag, presets, search, undo)
 * - Per-user tab with MODE: Inherit | Custom (whitelist)
 * - Auto-detects users table & columns
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$userId = (int)$_SESSION['user_id'];

// ============================================================
// HELPERS
// ============================================================
function tableExists($pdo, $table) {
    try { $pdo->query("SELECT 1 FROM `$table` LIMIT 1"); return true; }
    catch (Exception $e) { return false; }
}
function getTableColumns($pdo, $table) {
    try { return $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN); }
    catch (Exception $e) { return []; }
}

// ============================================================
// AUTO-SETUP TABLES
// ============================================================
if (!tableExists($pdo, 'dashboard_sections')) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `dashboard_sections` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `section_key` VARCHAR(50) NOT NULL UNIQUE,
                `label` VARCHAR(100) NOT NULL,
                `icon` VARCHAR(50) DEFAULT 'bi-grid-fill',
                `description` VARCHAR(255) DEFAULT '',
                `is_visible` TINYINT(1) DEFAULT 1,
                `sort_order` INT DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $defaults = [
            ['task-overview','Task Overview','bi-list-check','Total, Completed, In Progress, Overdue',1],
            ['team-attendance','Team & Attendance','bi-people-fill','Employees, Present, Late, Absent',2],
            ['leave-management','Leave Management','bi-calendar-x','Pending, Approved, Rejected leaves',3],
            ['careers-recruitment','Careers & Recruitment','bi-briefcase-fill','Jobs, Applications, Offers',4],
            ['finance-payroll','Finance & Payroll','bi-cash-stack','Payslips, Payroll runs, Salary',5],
            ['system-activity','System Activity','bi-activity','Logins, Emails, OTPs, Chats',6],
            ['charts-row-1','Analytics Charts','bi-graph-up-arrow','Login trends, Task status',7],
            ['charts-row-2','More Charts','bi-bar-chart-fill','Priority, Trend, Department',8],
            ['user-login-stats','User Login Stats','bi-person-lines-fill','Top 5 users by logins',9],
            ['activity-feeds','Recent Activity','bi-clock-history','Logins, Emails, Applications',10],
            ['tasks-performers','Tasks & Performers','bi-trophy-fill','Recent tasks, Top performers',11],
            ['quick-access','Quick Access','bi-grid-3x3-gap-fill','Module shortcuts',12],
        ];
        $ins = $pdo->prepare("INSERT IGNORE INTO dashboard_sections (section_key, label, icon, description, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($defaults as $d) $ins->execute($d);
    } catch (Exception $e) {
        die('<div style="padding:40px;text-align:center;font-family:Arial;"><h2 style="color:#dc2626;">⚠️ Setup Failed</h2><p>' . htmlspecialchars($e->getMessage()) . '</p></div>');
    }
}

if (!tableExists($pdo, 'user_dashboard_permissions')) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `user_dashboard_permissions` (
                `user_id` INT NOT NULL,
                `section_key` VARCHAR(50) NOT NULL,
                `is_allowed` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`user_id`, `section_key`),
                KEY `idx_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) { die('Failed to create user_dashboard_permissions: ' . htmlspecialchars($e->getMessage())); }
}

if (!tableExists($pdo, 'user_dashboard_settings')) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `user_dashboard_settings` (
                `user_id` INT NOT NULL PRIMARY KEY,
                `mode` ENUM('inherit','custom') NOT NULL DEFAULT 'inherit',
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {}
}

// ============================================================
// HANDLE: Save Global Sections
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_sections') {
    verify_csrf();
    $order = $_POST['order'] ?? [];
    $visibility = $_POST['visible'] ?? [];
    $labels = $_POST['label'] ?? [];
    $icons = $_POST['icon'] ?? [];

    try {
        $pdo->beginTransaction();
        $all = $pdo->query("SELECT id, section_key, label FROM dashboard_sections")->fetchAll();
        $idMap = [];
        foreach ($all as $s) $idMap[$s['section_key']] = ['id' => (int)$s['id'], 'label' => $s['label']];

        $upd = $pdo->prepare("UPDATE dashboard_sections SET sort_order = ?, is_visible = ?, label = ?, icon = ? WHERE id = ?");
        foreach ($order as $key => $position) {
            if (!isset($idMap[$key])) continue;
            $id = $idMap[$key]['id'];
            $pos = (int)$position;
            $vis = isset($visibility[$key]) ? 1 : 0;
            $lbl = trim($labels[$key] ?? '') ?: $idMap[$key]['label'];
            $ico = trim($icons[$key] ?? '') ?: 'bi-grid-fill';
            $upd->execute([$pos, $vis, $lbl, $ico, $id]);
        }
        $pdo->commit();
        if (function_exists('log_audit')) log_audit('update','dashboard_sections',null,null,null,null,'Updated dashboard sections');
        flash_success('✅ Dashboard sections saved');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Save failed: ' . $e->getMessage());
    }
    redirect('dashboard-sections.php');
}

// ============================================================
// HANDLE: Save Per-User Permissions + Mode
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_user_perms') {
    verify_csrf();
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);
    $allowed = $_POST['allowed'] ?? [];
    $mode = ($_POST['mode'] ?? 'inherit') === 'custom' ? 'custom' : 'inherit';

    if (!$targetUserId) { flash_error('No user selected'); redirect('dashboard-sections.php?tab=user'); }

    try {
        $pdo->beginTransaction();

        // Save mode
        $pdo->prepare("
            INSERT INTO user_dashboard_settings (user_id, mode) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE mode = VALUES(mode)
        ")->execute([$targetUserId, $mode]);

        // Save overrides
        $pdo->prepare("DELETE FROM user_dashboard_permissions WHERE user_id = ?")->execute([$targetUserId]);
        $ins = $pdo->prepare("INSERT INTO user_dashboard_permissions (user_id, section_key, is_allowed) VALUES (?, ?, ?)");

        foreach ($allowed as $sectionKey => $val) {
            if ($val === 'inherit') continue;
            $isAllowed = ($val === '1') ? 1 : 0;
            $ins->execute([$targetUserId, $sectionKey, $isAllowed]);
        }

        $pdo->commit();
        if (function_exists('log_audit')) log_audit('update','user_dashboard_permissions',$targetUserId,null,null,null,'Updated dashboard perms mode='.$mode);
        flash_success('✅ User permissions saved (mode: ' . $mode . ')');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Save failed: ' . $e->getMessage());
    }
    redirect('dashboard-sections.php?tab=user&user_id=' . $targetUserId);
}

// ============================================================
// HANDLE: Show All / Hide All
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['show_all','hide_all'])) {
    verify_csrf();
    $val = $_POST['action'] === 'show_all' ? 1 : 0;
    try {
        $pdo->prepare("UPDATE dashboard_sections SET is_visible = ?")->execute([$val]);
        flash_success($val ? '✅ All sections visible' : '✅ All sections hidden');
    } catch (Exception $e) { flash_error('Failed'); }
    redirect('dashboard-sections.php');
}

// ============================================================
// FETCH SECTIONS
// ============================================================
$sections = [];
try { $sections = $pdo->query("SELECT * FROM dashboard_sections ORDER BY sort_order ASC, id ASC")->fetchAll(); } catch (Exception $e) {}
$visible = 0; $hidden = 0;
foreach ($sections as $s) { if ($s['is_visible']) $visible++; else $hidden++; }

// ============================================================
// FETCH USERS (auto-detect)
// ============================================================
$users = [];
$usersTable = null; $nameCol = null; $emailCol = null;
try {
    foreach (['users','user','staff','employees','user_master','members','accounts'] as $t) {
        if (tableExists($pdo, $t)) { $usersTable = $t; break; }
    }
    if ($usersTable) {
        $cols = getTableColumns($pdo, $usersTable);
        foreach (['name','full_name','fullname','username','user_name','display_name','first_name','email'] as $c) {
            if (in_array($c, $cols, true)) { $nameCol = $c; break; }
        }
        foreach (['email','email_address','user_email'] as $c) {
            if (in_array($c, $cols, true)) { $emailCol = $c; break; }
        }
        if ($nameCol) {
            $selectName = "`$nameCol` AS name";
            $selectEmail = $emailCol ? ", `$emailCol` AS email" : ", '' AS email";
            $where = [];
            if (in_array('is_active', $cols, true)) $where[] = "`is_active` = 1";
            if (in_array('deleted_at', $cols, true)) $where[] = "`deleted_at` IS NULL";
            $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
            $sql = "SELECT `id`, $selectName $selectEmail FROM `$usersTable` $whereSql ORDER BY `$nameCol` ASC";
            $users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            if (empty($users) && $whereSql) {
                $sql2 = "SELECT `id`, $selectName $selectEmail FROM `$usersTable` ORDER BY `$nameCol` ASC";
                $users = $pdo->query($sql2)->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
} catch (Exception $e) {}
usort($users, fn($a,$b) => strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));

// ============================================================
// Active tab + target user
// ============================================================
$tab = ($_GET['tab'] ?? 'global') === 'user' ? 'user' : 'global';
$targetUserId = (int)($_GET['user_id'] ?? 0);

// ============================================================
// FETCH: Overrides + Mode for selected user
// ============================================================
$userOverrides = [];
$userMode = 'inherit';
if ($tab === 'user' && $targetUserId) {
    try {
        $stmt = $pdo->prepare("SELECT section_key, is_allowed FROM user_dashboard_permissions WHERE user_id = ?");
        $stmt->execute([$targetUserId]);
        foreach ($stmt->fetchAll() as $row) $userOverrides[$row['section_key']] = (int)$row['is_allowed'];
    } catch (Exception $e) {}
    try {
        $stmt = $pdo->prepare("SELECT mode FROM user_dashboard_settings WHERE user_id = ?");
        $stmt->execute([$targetUserId]);
        $userMode = $stmt->fetchColumn() ?: 'inherit';
    } catch (Exception $e) {}
}

$targetUserName = '';
foreach ($users as $u) if ((int)$u['id'] === $targetUserId) { $targetUserName = $u['name']; break; }

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/dashboard-sections.css">

<div class="ds-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="ds-hero">
        <div class="ds-hero-inner">
            <div>
                <h1>🎛️ Dashboard Sections</h1>
                <p>Global layout controls + per-user access permissions</p>
                <div class="ds-hero-stats">
                    <div class="ds-hero-stat"><span class="v"><?= count($sections) ?></span><span class="l">Sections</span></div>
                    <div class="ds-hero-stat"><span class="v" style="color:#86efac;"><?= $visible ?></span><span class="l">Visible</span></div>
                    <div class="ds-hero-stat"><span class="v" style="color:#fca5a5;"><?= $hidden ?></span><span class="l">Hidden</span></div>
                    <div class="ds-hero-stat"><span class="v" style="color:#c4b5fd;"><?= count($users) ?></span><span class="l">Users</span></div>
                </div>
            </div>
            <div class="ds-hero-actions">
                <a href="dashboard.php" class="ds-hero-btn"><i class="bi bi-eye"></i> Preview Dashboard</a>
            </div>
        </div>
    </div>

    <div class="ds-tabs">
        <a href="dashboard-sections.php?tab=global" class="ds-tab <?= $tab === 'global' ? 'active' : '' ?>">
            <i class="bi bi-globe2"></i> Global Settings
        </a>
        <a href="dashboard-sections.php?tab=user" class="ds-tab <?= $tab === 'user' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i> Per-User Permissions
        </a>
    </div>

    <?php if ($tab === 'global'): ?>

        <div class="ds-toolbar">
            <div class="ds-toolbar-left">
                <div class="ds-search">
                    <i class="bi bi-search"></i>
                    <input type="text" id="dsSearch" placeholder="Search sections... (press /)" autocomplete="off">
                </div>
            </div>
            <div class="ds-toolbar-right">
                <button type="button" class="ds-tool-btn success" onclick="submitAction('show_all')"><i class="bi bi-eye-fill"></i> Show All</button>
                <button type="button" class="ds-tool-btn danger" onclick="submitAction('hide_all')"><i class="bi bi-eye-slash-fill"></i> Hide All</button>
                <button type="button" class="ds-tool-btn" onclick="resetOrderVisual()"><i class="bi bi-arrow-counterclockwise"></i> Reset Order</button>
            </div>
        </div>

        <div class="ds-presets">
            <span class="ds-presets-label"><i class="bi bi-lightning-charge-fill"></i> Quick Presets:</span>
            <button type="button" class="ds-preset" onclick="applyPreset('minimal')"><i class="bi bi-dash-circle"></i> Minimal</button>
            <button type="button" class="ds-preset" onclick="applyPreset('analytics')"><i class="bi bi-graph-up"></i> Analytics Focus</button>
            <button type="button" class="ds-preset" onclick="applyPreset('hr')"><i class="bi bi-people"></i> HR Focus</button>
            <button type="button" class="ds-preset" onclick="applyPreset('all')"><i class="bi bi-check-all"></i> Show Everything</button>
        </div>

        <form method="POST" id="dsForm">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="save_sections">

            <div class="ds-list" id="sectionsList">
                <?php if (empty($sections)): ?>
                    <div class="ds-empty"><i class="bi bi-layout-text-window"></i><h4>No sections</h4></div>
                <?php else: foreach ($sections as $idx => $s):
                    $colors = ['#2563EB','#10b981','#f59e0b','#dc2626','#8b5cf6','#ec4899','#14b8a6','#0ea5e9','#6366f1','#84cc16','#f97316','#a855f7'];
                    $sectionColor = $colors[$idx % count($colors)];
                ?>
                    <div class="ds-item draggable <?= !$s['is_visible'] ? 'hidden-section' : '' ?>"
                         draggable="true" data-key="<?= e($s['section_key']) ?>"
                         data-search="<?= e(strtolower(($s['label'] ?? '') . ' ' . ($s['section_key'] ?? '') . ' ' . ($s['description'] ?? ''))) ?>"
                         style="--section-color: <?= $sectionColor ?>;">
                        <div class="ds-drag"><span></span><span></span><span></span></div>
                        <div class="ds-order"><?= $idx + 1 ?></div>
                        <div class="ds-icon <?= !$s['is_visible'] ? 'hidden-icon' : '' ?>"><i class="bi <?= e($s['icon'] ?: 'bi-grid-fill') ?>"></i></div>
                        <div class="ds-body">
                            <div class="ds-name" onclick="startEdit(this)"><?= e($s['label']) ?><span class="ds-name-edit">✏️ edit</span></div>
                            <input type="text" class="ds-edit-input" name="label[<?= e($s['section_key']) ?>]"
                                   value="<?= e($s['label']) ?>" maxlength="100"
                                   onblur="finishEdit(this)"
                                   onkeydown="if(event.key==='Enter'){this.blur();}else if(event.key==='Escape'){this.value=this.dataset.original;this.blur();}"
                                   data-original="<?= e($s['label']) ?>">
                            <span class="ds-key"><?= e($s['section_key']) ?></span>
                            <?php if (!empty($s['description'])): ?><div class="ds-desc"><?= e($s['description']) ?></div><?php endif; ?>
                        </div>
                        <div class="ds-actions">
                            <label class="ds-switch">
                                <input type="checkbox" name="visible[<?= e($s['section_key']) ?>]" value="1"
                                       <?= $s['is_visible'] ? 'checked' : '' ?> onchange="onVisibleChange(this)">
                                <span class="ds-switch-track"></span>
                                <span class="ds-switch-label"><?= $s['is_visible'] ? 'Visible' : 'Hidden' ?></span>
                            </label>
                            <input type="hidden" name="order[<?= e($s['section_key']) ?>]" value="<?= (int)($s['sort_order'] ?: ($idx + 1)) ?>" class="order-input">
                            <input type="hidden" name="icon[<?= e($s['section_key']) ?>]" value="<?= e($s['icon'] ?: 'bi-grid-fill') ?>">
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <div class="ds-save-bar" id="saveBar">
                <div class="ds-save-info"><span class="ds-dirty"><i class="bi bi-exclamation-circle-fill"></i> Unsaved changes</span></div>
                <button type="submit" class="ds-tool-btn primary" style="padding:11px 22px;font-size:13.5px;"><i class="bi bi-check-lg"></i> Save Changes</button>
            </div>
        </form>

    <?php else: ?>

        <div class="ds-user-panel">
            <div class="ds-user-panel-icon"><i class="bi bi-person-gear"></i></div>
            <div class="ds-user-panel-info">
                <h4>Select User</h4>
                <p>Choose a user to configure their dashboard section access.</p>
            </div>
            <select class="ds-user-select" id="userSelector" onchange="switchUser(this.value)">
                <option value="">— Select a user (<?= count($users) ?> available) —</option>
                <?php foreach ($users as $u):
                    $displayName = trim((string)($u['name'] ?? '')) ?: 'User #' . $u['id'];
                    $displayEmail = trim((string)($u['email'] ?? ''));
                ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $targetUserId === (int)$u['id'] ? 'selected' : '' ?>>
                        <?= e($displayName) ?><?= $displayEmail !== '' ? ' — ' . e($displayEmail) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (empty($users)): ?>
            <div class="ds-empty">
                <i class="bi bi-exclamation-triangle"></i>
                <h4>No users found</h4>
                <p>Table detected: <code><?= e($usersTable ?? 'NONE') ?></code><?php if ($nameCol): ?> · Name: <code><?= e($nameCol) ?></code><?php endif; ?></p>
            </div>
        <?php elseif (!$targetUserId): ?>
            <div class="ds-empty">
                <i class="bi bi-person-badge"></i>
                <h4>No user selected</h4>
                <p>Select a user from the dropdown above</p>
            </div>
        <?php else: ?>

            <!-- MODE SELECTOR -->
            <div class="ds-mode-panel">
                <span class="ds-mode-label"><i class="bi bi-sliders"></i> Access Mode:</span>
                <div class="ds-mode-options">
                    <label class="ds-mode-opt" title="Show all globally-visible sections">
                        <input type="radio" name="__mode_ui" value="inherit"
                               <?= $userMode === 'inherit' ? 'checked' : '' ?>
                               onchange="onModeChange('inherit')">
                        <span><i class="bi bi-globe2"></i> Inherit Global</span>
                    </label>
                    <label class="ds-mode-opt" title="Only show sections set to 'Allow'">
                        <input type="radio" name="__mode_ui" value="custom"
                               <?= $userMode === 'custom' ? 'checked' : '' ?>
                               onchange="onModeChange('custom')">
                        <span><i class="bi bi-funnel-fill"></i> Custom (Whitelist)</span>
                    </label>
                </div>
                <div class="ds-mode-hint" id="modeHint">
                    <?php if ($userMode === 'custom'): ?>
                        <strong>Custom Mode:</strong> Sirf wahi sections dikhenge jinke liye <strong>Allow</strong> set kiya hai.
                    <?php else: ?>
                        <strong>Inherit Mode:</strong> Global jo bhi visible hai wo dikhega, sirf jo <strong>Deny</strong> karo wo hat jayega.
                    <?php endif; ?>
                </div>
            </div>

            <div class="ds-toolbar">
                <div class="ds-toolbar-left">
                    <div class="ds-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="dsSearch" placeholder="Search sections... (press /)" autocomplete="off">
                    </div>
                </div>
                <div class="ds-toolbar-right">
                    <button type="button" class="ds-tool-btn success" onclick="setAllPerms('1')"><i class="bi bi-check-all"></i> Allow All</button>
                    <button type="button" class="ds-tool-btn danger" onclick="setAllPerms('0')"><i class="bi bi-x-circle"></i> Deny All</button>
                    <button type="button" class="ds-tool-btn" onclick="setAllPerms('inherit')"><i class="bi bi-arrow-counterclockwise"></i> Reset to Inherit</button>
                </div>
            </div>

            <form method="POST" id="dsUserForm">
                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="save_user_perms">
                <input type="hidden" name="target_user_id" value="<?= (int)$targetUserId ?>">
                <input type="hidden" name="mode" id="modeInput" value="<?= e($userMode) ?>">

                <div class="ds-list">
                    <?php if (empty($sections)): ?>
                        <div class="ds-empty"><i class="bi bi-layout-text-window"></i><h4>No sections</h4></div>
                    <?php else: foreach ($sections as $idx => $s):
                        $colors = ['#2563EB','#10b981','#f59e0b','#dc2626','#8b5cf6','#ec4899','#14b8a6','#0ea5e9','#6366f1','#84cc16','#f97316','#a855f7'];
                        $sectionColor = $colors[$idx % count($colors)];
                        $override = $userOverrides[$s['section_key']] ?? null;
                        $current  = $override === null ? 'inherit' : (string)$override;
                    ?>
                        <div class="ds-item <?= $current === '0' ? 'denied-item' : '' ?>"
                             data-key="<?= e($s['section_key']) ?>"
                             data-search="<?= e(strtolower(($s['label'] ?? '') . ' ' . ($s['section_key'] ?? '') . ' ' . ($s['description'] ?? ''))) ?>"
                             style="--section-color: <?= $sectionColor ?>;">
                            <div class="ds-drag no-drag"><span></span><span></span><span></span></div>
                            <div class="ds-order"><?= $idx + 1 ?></div>
                            <div class="ds-icon <?= !$s['is_visible'] ? 'hidden-icon' : '' ?>"><i class="bi <?= e($s['icon'] ?: 'bi-grid-fill') ?>"></i></div>
                            <div class="ds-body">
                                <div class="ds-name" style="cursor:default;">
                                    <?= e($s['label']) ?>
                                    <?php if (!$s['is_visible']): ?>
                                        <span class="ds-name-edit" style="opacity:1;background:#fee2e2;color:#991b1b;">GLOBAL: HIDDEN</span>
                                    <?php endif; ?>
                                </div>
                                <span class="ds-key"><?= e($s['section_key']) ?></span>
                                <?php if (!empty($s['description'])): ?><div class="ds-desc"><?= e($s['description']) ?></div><?php endif; ?>
                            </div>
                            <div class="ds-actions">
                                <div class="ds-perm-group">
                                    <label class="ds-perm-opt" title="Use global default (Inherit Mode) — hidden when Custom Mode">
                                        <input type="radio" name="allowed[<?= e($s['section_key']) ?>]" value="inherit"
                                               <?= $current === 'inherit' ? 'checked' : '' ?>
                                               onchange="onPermChange(this)">
                                        <span><i class="bi bi-arrow-left-right"></i> Inherit</span>
                                    </label>
                                    <label class="ds-perm-opt" title="Always show for this user">
                                        <input type="radio" name="allowed[<?= e($s['section_key']) ?>]" value="1"
                                               <?= $current === '1' ? 'checked' : '' ?>
                                               onchange="onPermChange(this)">
                                        <span><i class="bi bi-check-lg"></i> Allow</span>
                                    </label>
                                    <label class="ds-perm-opt" title="Always hide for this user">
                                        <input type="radio" name="allowed[<?= e($s['section_key']) ?>]" value="0"
                                               <?= $current === '0' ? 'checked' : '' ?>
                                               onchange="onPermChange(this)">
                                        <span><i class="bi bi-x-lg"></i> Deny</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="ds-save-bar" id="userSaveBar">
                    <div class="ds-save-info"><span class="ds-dirty"><i class="bi bi-exclamation-circle-fill"></i> Unsaved changes</span></div>
                    <button type="submit" class="ds-tool-btn primary" style="padding:11px 22px;font-size:13.5px;"><i class="bi bi-check-lg"></i> Save Permissions</button>
                </div>
            </form>

        <?php endif; ?>

    <?php endif; ?>

    <form method="POST" id="actionForm" style="display:none;">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" id="actionName">
    </form>

</div>

<div class="ds-toast" id="dsToast"></div>

<script>
const ACTIVE_TAB = <?= json_encode($tab) ?>;
let initialState = null;
let dragSrcEl = null;

function dsToast(msg) {
    const t = document.getElementById('dsToast');
    if (!t) return;
    t.className = 'ds-toast show';
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

function switchUser(userId) {
    location.href = 'dashboard-sections.php?tab=user' + (userId ? '&user_id=' + encodeURIComponent(userId) : '');
}

/* ---------- GLOBAL TAB ---------- */
function getState() {
    return Array.from(document.querySelectorAll('#sectionsList .ds-item')).map(el => ({
        key: el.dataset.key,
        visible: el.querySelector('input[type=checkbox]')?.checked,
        label: (el.querySelector('.ds-edit-input')?.value || '').trim()
    }));
}
function markDirty() {
    if (!initialState) return;
    const dirty = JSON.stringify(getState()) !== JSON.stringify(initialState);
    document.getElementById('saveBar')?.classList.toggle('show', dirty);
}
function onVisibleChange(cb) {
    const item = cb.closest('.ds-item');
    item.classList.toggle('hidden-section', !cb.checked);
    item.querySelector('.ds-icon').classList.toggle('hidden-icon', !cb.checked);
    const lbl = item.querySelector('.ds-switch-label');
    if (lbl) lbl.textContent = cb.checked ? 'Visible' : 'Hidden';
    markDirty();
}
function startEdit(el) {
    const item = el.closest('.ds-item');
    item.classList.add('editing');
    const input = item.querySelector('.ds-edit-input');
    input.dataset.original = input.value;
    input.focus(); input.select();
}
function finishEdit(input) {
    const item = input.closest('.ds-item');
    const nameEl = item.querySelector('.ds-name');
    let val = input.value.trim();
    if (val === '') { input.value = input.dataset.original; }
    else {
        nameEl.innerHTML = '';
        nameEl.appendChild(document.createTextNode(val + ' '));
        const badge = document.createElement('span');
        badge.className = 'ds-name-edit';
        badge.textContent = '✏️ edit';
        nameEl.appendChild(badge);
    }
    item.classList.remove('editing');
    markDirty();
}
const list = document.getElementById('sectionsList');
function updateOrderBadges() {
    document.querySelectorAll('#sectionsList .ds-item').forEach((item, idx) => {
        const badge = item.querySelector('.ds-order');
        if (badge) badge.textContent = idx + 1;
        const inp = item.querySelector('.order-input');
        if (inp) inp.value = idx + 1;
    });
}
if (list && ACTIVE_TAB === 'global') {
    list.addEventListener('dragstart', e => {
        const item = e.target.closest('.ds-item'); if (!item) return;
        dragSrcEl = item; item.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragend', e => {
        const item = e.target.closest('.ds-item'); if (item) item.classList.remove('dragging');
        list.querySelectorAll('.ds-item').forEach(i => i.classList.remove('drag-over'));
        dragSrcEl = null; updateOrderBadges(); markDirty();
    });
    list.addEventListener('dragover', e => {
        e.preventDefault();
        const target = e.target.closest('.ds-item');
        if (!target || target === dragSrcEl) return;
        target.classList.add('drag-over');
    });
    list.addEventListener('dragleave', e => {
        const target = e.target.closest('.ds-item');
        if (target) target.classList.remove('drag-over');
    });
    list.addEventListener('drop', e => {
        e.preventDefault();
        const target = e.target.closest('.ds-item');
        if (!target || !dragSrcEl || target === dragSrcEl) return;
        target.classList.remove('drag-over');
        const items = Array.from(list.querySelectorAll('.ds-item'));
        const srcIdx = items.indexOf(dragSrcEl);
        const tgtIdx = items.indexOf(target);
        if (srcIdx < tgtIdx) target.parentNode.insertBefore(dragSrcEl, target.nextSibling);
        else target.parentNode.insertBefore(dragSrcEl, target);
        updateOrderBadges(); markDirty();
        dsToast('<i class="bi bi-arrows-move"></i> Reordered');
    });
}
function resetOrderVisual() { if (confirm('Reset visual order to saved order?')) location.reload(); }
function applyPreset(preset) {
    const items = document.querySelectorAll('#sectionsList .ds-item');
    const presetMap = {
        minimal: ['task-overview','team-attendance','quick-access'],
        analytics: ['task-overview','charts-row-1','charts-row-2','user-login-stats'],
        hr: ['team-attendance','leave-management','careers-recruitment','tasks-performers'],
        all: null
    };
    items.forEach(el => {
        const key = el.dataset.key;
        const cb = el.querySelector('input[type=checkbox]');
        const shouldShow = preset === 'all' ? true : (presetMap[preset] || []).includes(key);
        if (cb.checked !== shouldShow) { cb.checked = shouldShow; onVisibleChange(cb); }
    });
    const labels = { minimal:'Minimal', analytics:'Analytics Focus', hr:'HR Focus', all:'Show All' };
    dsToast('✨ ' + labels[preset] + ' applied — click Save');
}
function submitAction(action) {
    if (action === 'hide_all' && !confirm('Hide all sections?')) return;
    if (action === 'show_all' && !confirm('Show all sections?')) return;
    document.getElementById('actionName').value = action;
    document.getElementById('actionForm').submit();
}

/* ---------- USER TAB ---------- */
let userInitialState = null;
let currentMode = <?= json_encode($userMode) ?>;

function captureUserState() {
    const obj = { mode: currentMode, perms: {} };
    document.querySelectorAll('#dsUserForm .ds-item').forEach(el => {
        const keyEl = el.querySelector('.ds-key');
        const key = keyEl ? keyEl.textContent.trim() : '';
        const checked = el.querySelector('input[type=radio]:checked');
        if (key && checked) obj.perms[key] = checked.value;
    });
    return obj;
}
function markUserDirty() {
    if (!userInitialState) return;
    const dirty = JSON.stringify(captureUserState()) !== JSON.stringify(userInitialState);
    document.getElementById('userSaveBar')?.classList.toggle('show', dirty);
}
function onPermChange(radio) {
    const item = radio.closest('.ds-item');
    item.classList.toggle('denied-item', radio.value === '0');
    markUserDirty();
}
function onModeChange(mode) {
    currentMode = mode;
    document.getElementById('modeInput').value = mode;
    const hint = document.getElementById('modeHint');
    if (hint) {
        hint.innerHTML = mode === 'custom'
            ? '<strong>Custom Mode:</strong> Sirf wahi sections dikhenge jinke liye <strong>Allow</strong> set kiya hai.'
            : '<strong>Inherit Mode:</strong> Global jo bhi visible hai wo dikhega, sirf jo <strong>Deny</strong> karo wo hat jayega.';
    }
    markUserDirty();
}
function setAllPerms(val) {
    if (val === 'inherit' && !confirm('Reset all to Inherit?')) return;
    if (val === '0' && !confirm('Deny all sections for this user?')) return;
    document.querySelectorAll('#dsUserForm .ds-item').forEach(el => {
        const radio = el.querySelector(`input[type=radio][value="${val}"]`);
        if (radio) { radio.checked = true; el.classList.toggle('denied-item', val === '0'); }
    });
    markUserDirty();
    dsToast('Applied — click Save Permissions');
}

/* ---------- SEARCH ---------- */
(function() {
    const inp = document.getElementById('dsSearch');
    if (!inp) return;
    inp.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        const scope = ACTIVE_TAB === 'global' ? '#sectionsList .ds-item' : '#dsUserForm .ds-item';
        let count = 0;
        document.querySelectorAll(scope).forEach(el => {
            const match = !q || (el.dataset.search || '').includes(q);
            el.classList.toggle('filtered-out', !match);
            if (match) count++;
        });
        if (q && count === 0) dsToast('No matching sections');
    });
})();

/* ---------- KEYBOARD ---------- */
document.addEventListener('keydown', e => {
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
    if (e.key === '/' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); document.getElementById('dsSearch')?.focus(); }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (ACTIVE_TAB === 'global') document.getElementById('dsForm')?.submit();
        else document.getElementById('dsUserForm')?.submit();
    }
});

/* ---------- INIT ---------- */
if (ACTIVE_TAB === 'global') {
    initialState = getState();
    updateOrderBadges();
    document.getElementById('dsForm')?.addEventListener('submit', () => { initialState = null; });
    window.addEventListener('beforeunload', e => {
        if (!initialState) return;
        if (JSON.stringify(getState()) !== JSON.stringify(initialState)) { e.preventDefault(); e.returnValue = ''; }
    });
} else {
    userInitialState = captureUserState();
    document.getElementById('dsUserForm')?.addEventListener('submit', () => { userInitialState = null; });
    window.addEventListener('beforeunload', e => {
        if (!userInitialState) return;
        if (JSON.stringify(captureUserState()) !== JSON.stringify(userInitialState)) { e.preventDefault(); e.returnValue = ''; }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * Admin — Role Permissions Manager (FINAL v3.0)
 * ✦ Self-contained (no external helper needed)
 * ✦ Save / Grant all / Clear all / Copy from another role
 * ✦ Cache clear on save (users see changes on next request)
 * ✦ Super admin auto-bypass
 * ✦ Premium design matching the rest of the app
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

// ============================================================
// SAFE HELPERS (self-contained, no external dependency)
// ============================================================
if (!function_exists('_rp_is_super_admin')) {
    function _rp_is_super_admin($user = null) {
        $user = $user ?: ($_SESSION ?? []);
        $level = (int)($user['role_level'] ?? ($_SESSION['role_level'] ?? 0));
        if ($level >= 100) return true;
        $roleName = strtolower($user['role_name'] ?? ($_SESSION['role_name'] ?? ''));
        return in_array($roleName, ['super_admin', 'super admin', 'superadmin', 'admin'], true);
    }
}

if (!function_exists('_rp_can')) {
    function _rp_can($slug, $userId = null) {
        // Try global can() first
        if (function_exists('can')) {
            try { return can($slug); } catch (Exception $e) {}
        }

        // Super admin bypass
        if (_rp_is_super_admin()) return true;

        if (empty($slug)) return true;

        global $pdo;
        $userId = $userId ?: ($_SESSION['user_id'] ?? 0);
        if (!$userId || !$pdo) return false;

        static $cache = [];
        $key = $userId . ':' . $slug;
        if (isset($cache[$key])) return $cache[$key];

        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM role_permissions rp
                JOIN permissions p ON p.id = rp.permission_id
                JOIN users u ON u.role_id = rp.role_id
                WHERE u.id = ? AND p.slug = ?
            ");
            $stmt->execute([$userId, $slug]);
            $result = (int)$stmt->fetchColumn() > 0;
        } catch (Exception $e) {
            $result = false;
        }

        return $cache[$key] = $result;
    }
}

if (!function_exists('_rp_clear_cache')) {
    function _rp_clear_cache($userId = null) {
        // Clear our session cache key for a user
        if ($userId) {
            unset($_SESSION['perm_' . $userId]);
        }
        // Clear current user's cache too
        $uid = $_SESSION['user_id'] ?? 0;
        if ($uid) unset($_SESSION['perm_' . $uid]);
    }
}

// ============================================================
// PERMISSION CHECK (must have role.manage)
// ============================================================
if (!_rp_can('role.manage')) {
    if (function_exists('flash_error')) {
        flash_error('You do not have permission to manage roles.');
    }
    $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
    header('Location: ' . $base . '/admin/dashboard.php');
    exit;
}

$userId     = $_SESSION['user_id'] ?? 0;
$isSuperAdmin = _rp_is_super_admin();

// ============================================================
// PERMISSIONS CATALOG
// ============================================================
$PERMISSION_GROUPS = [
    'Dashboard' => [
        'icon' => 'bi-grid-1x2-fill', 'color' => '#2563eb',
        'perms' => [
            'dashboard.view'   => 'View dashboard',
            'analytics.view'   => 'View analytics',
            'leaderboard.view' => 'View leaderboard',
        ],
    ],
    'Tasks & Projects' => [
        'icon' => 'bi-list-check', 'color' => '#0ea5e9',
        'perms' => [
            'task.view'      => 'View tasks',
            'task.create'    => 'Create tasks',
            'task.edit'      => 'Edit tasks',
            'task.delete'    => 'Delete tasks',
            'task.assign'    => 'Assign tasks',
            'project.view'   => 'View projects',
            'project.create' => 'Create projects',
            'project.edit'   => 'Edit projects',
            'project.delete' => 'Delete projects',
        ],
    ],
    'People & HR' => [
        'icon' => 'bi-people-fill', 'color' => '#7c3aed',
        'perms' => [
            'user.view'         => 'View users',
            'user.manage'       => 'Manage users',
            'user.create'       => 'Create users',
            'user.edit'         => 'Edit users',
            'user.delete'       => 'Delete users',
            'user.verify'       => 'Verify users',
            'employee.view'     => 'View employees',
            'employee.manage'   => 'Manage employees',
            'department.view'   => 'View departments',
            'department.manage' => 'Manage departments',
            'id_card.view'      => 'View ID cards',
            'id_card.manage'    => 'Generate ID cards',
        ],
    ],
    'Attendance & Leave' => [
        'icon' => 'bi-clock-history', 'color' => '#f59e0b',
        'perms' => [
            'attendance.view'   => 'View own attendance',
            'attendance.manage' => 'Manage all attendance',
            'leave.request'     => 'Request leave',
            'leave.approve'     => 'Approve leaves',
            'leave.manage'      => 'Manage leave types',
        ],
    ],
    'Finance & Payroll' => [
        'icon' => 'bi-cash-stack', 'color' => '#10b981',
        'perms' => [
            'payroll.view'      => 'View payroll',
            'payroll.manage'    => 'Run payroll',
            'salary.view'       => 'View salaries',
            'salary.manage'     => 'Manage salary structures',
            'salary.components' => 'Manage salary components',
        ],
    ],
    'Careers & Recruitment' => [
        'icon' => 'bi-briefcase-fill', 'color' => '#ec4899',
        'perms' => [
            'offer.view'         => 'View offers',
            'offer.manage'       => 'Manage offers',
            'offer.templates'    => 'Manage offer templates',
            'job.view'           => 'View job postings',
            'job.manage'         => 'Manage job postings',
            'application.view'   => 'View applications',
            'application.manage' => 'Manage applications',
        ],
    ],
    'Communication' => [
        'icon' => 'bi-chat-dots-fill', 'color' => '#14b8a6',
        'perms' => [
            'chat.use'             => 'Use chat',
            'announcement.view'    => 'View announcements',
            'announcement.manage'  => 'Manage announcements',
            'knowledgebase.view'   => 'View knowledge base',
            'knowledgebase.manage' => 'Manage knowledge base',
        ],
    ],
    'Website & Content' => [
        'icon' => 'bi-globe2', 'color' => '#06b6d4',
        'perms' => [
            'content.view'   => 'View content',
            'content.manage' => 'Manage website content',
            'blog.manage'    => 'Manage blog posts',
            'faq.manage'     => 'Manage FAQs',
        ],
    ],
    'Reports & Audit' => [
        'icon' => 'bi-file-bar-graph', 'color' => '#8b5cf6',
        'perms' => [
            'report.view'   => 'View reports',
            'report.export' => 'Export reports',
            'audit.view'    => 'View audit logs',
        ],
    ],
    'System & Settings' => [
        'icon' => 'bi-shield-lock-fill', 'color' => '#dc2626',
        'perms' => [
            'settings.manage' => 'Manage system settings',
            'role.manage'     => 'Manage roles & permissions',
            'backup.manage'   => 'Manage backups',
            'system.status'   => 'View system status',
            'sidebar.manage'  => 'Manage sidebar',
        ],
    ],
];

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
$flash = function_exists('get_flashes') ? get_flashes() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (function_exists('verify_csrf')) {
        try { verify_csrf(); } catch (Exception $e) {
            if (function_exists('flash_error')) flash_error('Security check failed. Please retry.');
        }
    }

    $action = $_POST['action'] ?? 'save_permissions';

    try {
        // ---------------- SAVE PERMISSIONS ----------------
        if ($action === 'save_permissions') {
            $roleId = (int)($_POST['role_id'] ?? 0);
            $slugs  = $_POST['permissions'] ?? [];
            if (!is_array($slugs)) $slugs = [];

            if (!$roleId) throw new Exception('No role selected');

            // Get role info
            $stmt = $pdo->prepare("SELECT id, name, level FROM roles WHERE id = ?");
            $stmt->execute([$roleId]);
            $role = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$role) throw new Exception('Role not found');

            // Prevent editing super admin role
            if ((int)$role['level'] >= 100) {
                throw new Exception('Super Admin always has all permissions — create a sub-role for limits.');
            }

            $pdo->beginTransaction();

            // Get all permission IDs
            $allPerms = $pdo->query("SELECT id, slug FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);

            // Clear existing
            $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);

            // Insert new
            $insert = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            $saved = 0;
            foreach ($slugs as $slug) {
                $slug = trim($slug);
                if (isset($allPerms[$slug])) {
                    $insert->execute([$roleId, $allPerms[$slug]]);
                    $saved++;
                }
            }

            $pdo->commit();

            // ⚡ CRITICAL: Clear session cache for all users with this role
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE role_id = ?");
                $stmt->execute([$roleId]);
                $affectedUserIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach ($affectedUserIds as $uid) {
                    _rp_clear_cache((int)$uid);
                }

                // Delete physical session files for affected users (immediate effect)
                $sessionPath = session_save_path();
                if (!$sessionPath || strpos($sessionPath, ';') !== false) {
                    $sessionPath = sys_get_temp_dir();
                }
                if (is_dir($sessionPath)) {
                    foreach ($affectedUserIds as $uid) {
                        // Session files typically contain "user_id|i:123;"
                        $pattern = $sessionPath . '/sess_*';
                        foreach (glob($pattern) as $file) {
                            if (!is_readable($file)) continue;
                            $content = @file_get_contents($file);
                            if ($content && strpos($content, 'user_id|i:' . $uid . ';') !== false) {
                                @unlink($file);
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                error_log('Cache clear warning: ' . $e->getMessage());
            }

            _rp_clear_cache();

            // Audit
            if (function_exists('log_audit')) {
                log_audit('update', 'role_permissions', $role['name'], null, null,
                    ['count' => $saved], "Updated permissions for role: {$role['name']}");
            }

            if (function_exists('flash_success')) {
                flash_success("Permissions saved — {$saved} granted. Affected users will see changes on next page load.");
            }
            header('Location: role-permissions.php?role=' . $roleId);
            exit;
        }

        // ---------------- GRANT ALL ----------------
        if ($action === 'grant_all') {
            $roleId = (int)($_POST['role_id'] ?? 0);
            if (!$roleId) throw new Exception('No role selected');

            $stmt = $pdo->prepare("SELECT name, level FROM roles WHERE id = ?");
            $stmt->execute([$roleId]);
            $role = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$role) throw new Exception('Role not found');
            if ((int)$role['level'] >= 100) throw new Exception('Super Admin already has all permissions');

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
            $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) SELECT ?, id FROM permissions")->execute([$roleId]);
            $pdo->commit();

            // Clear caches
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role_id = ?");
            $stmt->execute([$roleId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) _rp_clear_cache((int)$uid);

            if (function_exists('flash_success')) flash_success('All permissions granted to this role.');
            header('Location: role-permissions.php?role=' . $roleId);
            exit;
        }

        // ---------------- RESET ROLE ----------------
        if ($action === 'reset_role') {
            $roleId = (int)($_POST['role_id'] ?? 0);
            if (!$roleId) throw new Exception('No role selected');

            $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE role_id = ?");
            $stmt->execute([$roleId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) _rp_clear_cache((int)$uid);

            if (function_exists('flash_success')) flash_success('All permissions cleared from this role.');
            header('Location: role-permissions.php?role=' . $roleId);
            exit;
        }

        // ---------------- COPY FROM ----------------
        if ($action === 'copy_from') {
            $fromId = (int)($_POST['from_role'] ?? 0);
            $toId   = (int)($_POST['to_role'] ?? 0);
            if (!$fromId || !$toId) throw new Exception('Invalid roles');
            if ($fromId === $toId) throw new Exception('Cannot copy from itself');

            // Check target isn't super admin
            $stmt = $pdo->prepare("SELECT level FROM roles WHERE id = ?");
            $stmt->execute([$toId]);
            if ((int)$stmt->fetchColumn() >= 100) throw new Exception('Cannot modify Super Admin role');

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$toId]);
            $pdo->prepare("
                INSERT INTO role_permissions (role_id, permission_id)
                SELECT ?, permission_id FROM role_permissions WHERE role_id = ?
            ")->execute([$toId, $fromId]);
            $pdo->commit();

            $stmt = $pdo->prepare("SELECT id FROM users WHERE role_id = ?");
            $stmt->execute([$toId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) _rp_clear_cache((int)$uid);

            if (function_exists('flash_success')) flash_success('Permissions copied successfully.');
            header('Location: role-permissions.php?role=' . $toId);
            exit;
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (function_exists('flash_error')) flash_error('Error: ' . $e->getMessage());
    }
}

// ============================================================
// LOAD DATA
// ============================================================

// All roles
$roles = [];
try {
    $roles = $pdo->query("SELECT * FROM roles ORDER BY level DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    if (function_exists('flash_error')) flash_error('Roles table missing. Please run the schema.');
}

// Selected role
$selectedId = (int)($_GET['role'] ?? ($roles[0]['id'] ?? 0));
$selectedRole = null;
foreach ($roles as $r) if ((int)$r['id'] === $selectedId) { $selectedRole = $r; break; }
if (!$selectedRole && !empty($roles)) { $selectedRole = $roles[0]; $selectedId = (int)$selectedRole['id']; }

// Current role's permissions
$rolePerms = [];
if ($selectedRole) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.slug
            FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id = ?
        ");
        $stmt->execute([$selectedId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $slug) $rolePerms[$slug] = true;
    } catch (Exception $e) {}
}

// User count per role
$roleUserCounts = [];
try {
    $stmt = $pdo->query("SELECT role_id, COUNT(*) AS cnt FROM users WHERE deleted_at IS NULL GROUP BY role_id");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $roleUserCounts[(int)$row['role_id']] = (int)$row['cnt'];
    }
} catch (Exception $e) {}

$isSuper   = $selectedRole && (int)$selectedRole['level'] >= 100;
$totalPerms = 0;
foreach ($PERMISSION_GROUPS as $g) $totalPerms += count($g['perms']);
$grantedCount = $isSuper ? $totalPerms : count($rolePerms);

// Refresh flashes after redirect
$flash = function_exists('get_flashes') ? get_flashes() : [];

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/role-permissions.css">

<div class="rp-page">

    <div class="rp-toasts" id="toasts"></div>

    <!-- HERO -->
    <div class="rp-hero">
        <div class="rp-hero-inner">
            <div>
                <h1>🔐 Role Permissions</h1>
                <p>Control exactly what each role can see and do. Changes take effect on affected users' next page load.</p>
            </div>
            <div class="rp-hero-stats">
                <div class="rp-hero-stat">
                    <div class="val"><?= count($roles) ?></div>
                    <div class="lbl">Roles</div>
                </div>
                <div class="rp-hero-stat">
                    <div class="val"><?= $totalPerms ?></div>
                    <div class="lbl">Permissions</div>
                </div>
                <div class="rp-hero-stat">
                    <div class="val"><?= count($PERMISSION_GROUPS) ?></div>
                    <div class="lbl">Groups</div>
                </div>
            </div>
        </div>
    </div>

    <div class="rp-layout">

        <!-- ROLE LIST -->
        <aside class="rp-roles">
            <div class="rp-roles-title">
                <i class="bi bi-shield-shaded"></i> Select Role
            </div>

            <?php if (empty($roles)): ?>
                <div style="padding:24px 12px;text-align:center;color:var(--rp-muted);font-size:12.5px;">
                    <i class="bi bi-exclamation-triangle" style="font-size:28px;opacity:0.4;display:block;margin-bottom:8px;"></i>
                    No roles found
                </div>
            <?php else: foreach ($roles as $r):
                $isActive = (int)$r['id'] === $selectedId;
                $isSuperRole = (int)$r['level'] >= 100;
                $userCount = $roleUserCounts[(int)$r['id']] ?? 0;
                $iconGradient = $isSuperRole
                    ? 'linear-gradient(135deg, #fbbf24, #f59e0b)'
                    : 'linear-gradient(135deg, ' . ($isActive ? '#2563eb, #7c3aed' : '#94a3b8, #64748b') . ')';
            ?>
                <a href="?role=<?= (int)$r['id'] ?>" class="rp-role <?= $isActive ? 'active' : '' ?>">
                    <div class="rp-role-icon" style="background: <?= $iconGradient ?>;">
                        <i class="bi bi-<?= $isSuperRole ? 'shield-fill-check' : 'person-badge-fill' ?>"></i>
                    </div>
                    <div class="rp-role-info">
                        <div class="rp-role-name"><?= e($r['name']) ?></div>
                        <div class="rp-role-meta">
                            <span><?= $userCount ?> user<?= $userCount !== 1 ? 's' : '' ?></span>
                            <?php if ($isSuperRole): ?>
                                <span class="rp-role-badge super">Super</span>
                            <?php else: ?>
                                <span class="rp-role-badge">L<?= (int)$r['level'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; endif; ?>

            <div style="padding:12px 8px 4px;">
                <a href="roles.php" class="rp-btn" style="width:100%;justify-content:center;">
                    <i class="bi bi-plus-circle"></i> Manage Roles
                </a>
            </div>
        </aside>

        <!-- MAIN PANEL -->
        <main class="rp-panel">

            <?php if (!$selectedRole): ?>
                <div class="rp-empty">
                    <i class="bi bi-shield-slash"></i>
                    <h3>No role selected</h3>
                    <p>Select a role from the left to manage its permissions.</p>
                </div>
            <?php else: ?>

                <!-- PANEL HEAD -->
                <div class="rp-panel-head">
                    <div class="rp-panel-head-left">
                        <div class="rp-panel-icon" style="background: <?= $isSuper ? 'linear-gradient(135deg, #fbbf24, #f59e0b)' : 'linear-gradient(135deg, #2563eb, #7c3aed)' ?>;">
                            <i class="bi bi-<?= $isSuper ? 'shield-fill-check' : 'shield-check' ?>"></i>
                        </div>
                        <div class="rp-panel-title">
                            <h2><?= e($selectedRole['name']) ?></h2>
                            <p>
                                Level <?= (int)$selectedRole['level'] ?> ·
                                <?= $grantedCount ?> of <?= $totalPerms ?> granted ·
                                <?= ($roleUserCounts[$selectedId] ?? 0) ?> user(s)
                            </p>
                        </div>
                    </div>

                    <?php if (!$isSuper): ?>
                        <div class="rp-actions">
                            <button type="button" class="rp-btn" onclick="grantAll()">
                                <i class="bi bi-check-all"></i> Grant All
                            </button>
                            <button type="button" class="rp-btn danger" onclick="resetAll()">
                                <i class="bi bi-x-octagon"></i> Clear All
                            </button>
                            <button type="button" class="rp-btn" onclick="copyFrom()">
                                <i class="bi bi-files"></i> Copy From
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- STATS -->
                <div class="rp-mini-stats">
                    <div class="rp-mini-stat">
                        <div class="rp-mini-stat-icon" style="background: rgba(16,185,129,0.12); color: #10b981;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="rp-mini-stat-info">
                            <div class="rp-mini-stat-val"><?= $grantedCount ?></div>
                            <div class="rp-mini-stat-lbl">Granted</div>
                        </div>
                    </div>
                    <div class="rp-mini-stat">
                        <div class="rp-mini-stat-icon" style="background: rgba(148,163,184,0.12); color: #64748b;">
                            <i class="bi bi-dash-circle"></i>
                        </div>
                        <div class="rp-mini-stat-info">
                            <div class="rp-mini-stat-val"><?= $totalPerms - $grantedCount ?></div>
                            <div class="rp-mini-stat-lbl">Not Granted</div>
                        </div>
                    </div>
                    <div class="rp-mini-stat">
                        <div class="rp-mini-stat-icon" style="background: rgba(37,99,235,0.12); color: #2563eb;">
                            <i class="bi bi-percent"></i>
                        </div>
                        <div class="rp-mini-stat-info">
                            <div class="rp-mini-stat-val"><?= $totalPerms > 0 ? round($grantedCount / $totalPerms * 100) : 0 ?>%</div>
                            <div class="rp-mini-stat-lbl">Coverage</div>
                        </div>
                    </div>
                </div>

                <!-- SUPER WARNING -->
                <?php if ($isSuper): ?>
                    <div class="rp-super-warning">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>
                            <strong>Super Admin role</strong> automatically has ALL permissions regardless of this list.
                            You cannot restrict it — create a sub-role if you need a limited role.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- FORM -->
                <form method="POST" id="permForm">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input type="hidden" name="action" value="save_permissions">
                    <input type="hidden" name="role_id" value="<?= $selectedId ?>">

                    <?php foreach ($PERMISSION_GROUPS as $groupName => $group):
                        $groupGranted = 0;
                        foreach ($group['perms'] as $slug => $label) {
                            if ($isSuper || isset($rolePerms[$slug])) $groupGranted++;
                        }
                        $groupTotal = count($group['perms']);
                        $countClass = $groupGranted === $groupTotal ? 'all' : ($groupGranted === 0 ? 'none' : '');
                    ?>
                        <div class="rp-group" data-group="<?= htmlspecialchars($groupName) ?>">
                            <div class="rp-group-head" onclick="toggleGroup(this)">
                                <div class="rp-group-icon" style="background: linear-gradient(135deg, <?= $group['color'] ?>, <?= $group['color'] ?>cc);">
                                    <i class="bi <?= $group['icon'] ?>"></i>
                                </div>
                                <div class="rp-group-info">
                                    <h3><?= htmlspecialchars($groupName) ?></h3>
                                    <p data-group-info><?= $groupGranted ?> of <?= $groupTotal ?> permissions</p>
                                </div>
                                <span class="rp-group-count <?= $countClass ?>" data-count>
                                    <?= $groupGranted ?>/<?= $groupTotal ?>
                                </span>
                                <div class="rp-group-toggle" onclick="event.stopPropagation();toggleGroup(this.closest('.rp-group-head'));">
                                    <i class="bi bi-chevron-down"></i>
                                </div>
                            </div>
                            <div class="rp-group-body">
                                <?php foreach ($group['perms'] as $slug => $label):
                                    $checked = $isSuper || isset($rolePerms[$slug]);
                                    $locked = $isSuper;
                                ?>
                                    <label class="rp-perm <?= $checked ? 'checked' : '' ?> <?= $locked ? 'locked' : '' ?>"
                                           data-slug="<?= htmlspecialchars($slug) ?>">
                                        <input type="checkbox"
                                               name="permissions[]"
                                               value="<?= htmlspecialchars($slug) ?>"
                                               <?= $checked ? 'checked' : '' ?>
                                               <?= $locked ? 'disabled' : '' ?>
                                               onchange="updatePerm(this)">
                                        <div class="rp-perm-info">
                                            <div class="rp-perm-slug"><?= htmlspecialchars($slug) ?></div>
                                            <div class="rp-perm-label"><?= htmlspecialchars($label) ?></div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$isSuper): ?>
                        <div class="rp-save-bar hidden" id="saveBar">
                            <div class="rp-save-info">
                                <span class="dot"></span>
                                <span>Unsaved changes</span>
                            </div>
                            <button type="button" class="rp-btn" onclick="discardChanges()">
                                <i class="bi bi-arrow-counterclockwise"></i> Discard
                            </button>
                            <button type="submit" class="rp-btn primary">
                                <i class="bi bi-check-lg"></i> Save Permissions
                            </button>
                        </div>
                    <?php endif; ?>
                </form>

            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Hidden action form -->
<form method="POST" id="actionForm" style="display:none;">
    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="role_id" value="<?= $selectedId ?>">
    <input type="hidden" name="from_role" id="fromRole">
    <input type="hidden" name="to_role" value="<?= $selectedId ?>">
</form>

<script>
(function() {
    'use strict';

    /* TOASTS */
    function showToast(msg, type = 'success') {
        const icons = {
            success: 'bi-check-circle-fill',
            error: 'bi-exclamation-triangle-fill',
            warning: 'bi-exclamation-circle-fill',
            info: 'bi-info-circle-fill'
        };
        const el = document.createElement('div');
        el.className = 'rp-toast ' + type;
        el.innerHTML = `<i class="bi ${icons[type] || icons.success}"></i><div>${msg}</div>`;
        document.getElementById('toasts').appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.3s, transform 0.3s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(100%)';
            setTimeout(() => el.remove(), 300);
        }, 3600);
    }

    <?php foreach ($flash as $f): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($f['message']) ?>, <?= json_encode($f['type']) ?>);
        });
    <?php endforeach; ?>

    /* FORM STATE */
    const form = document.getElementById('permForm');
    const saveBar = document.getElementById('saveBar');
    let initialState = '';

    function serializeForm() {
        if (!form) return '';
        return [...form.querySelectorAll('input[name="permissions[]"]:checked')]
            .map(i => i.value).sort().join(',');
    }

    if (form) {
        initialState = serializeForm();
        form.addEventListener('change', () => {
            const changed = serializeForm() !== initialState;
            saveBar?.classList.toggle('hidden', !changed);
        });
    }

    /* UPDATE PERM */
    window.updatePerm = function(checkbox) {
        const label = checkbox.closest('.rp-perm');
        if (checkbox.checked) label.classList.add('checked');
        else label.classList.remove('checked');
        updateGroupCounts();
    };

    function updateGroupCounts() {
        document.querySelectorAll('.rp-group').forEach(group => {
            const total = group.querySelectorAll('input[name="permissions[]"]').length;
            const checked = group.querySelectorAll('input[name="permissions[]"]:checked').length;
            const badge = group.querySelector('[data-count]');
            const info = group.querySelector('[data-group-info]');
            if (badge) {
                badge.textContent = `${checked}/${total}`;
                badge.classList.remove('all', 'none');
                if (checked === total) badge.classList.add('all');
                else if (checked === 0) badge.classList.add('none');
            }
            if (info) info.textContent = `${checked} of ${total} permissions`;
        });
    }

    /* GROUP TOGGLE */
    window.toggleGroup = function(head) {
        const group = head.closest('.rp-group');
        if (group) group.classList.toggle('collapsed');
    };

    /* DISCARD */
    window.discardChanges = function() {
        if (!confirm('Discard all changes?')) return;
        location.reload();
    };

    /* GRANT ALL */
    window.grantAll = function() {
        if (!confirm('Grant ALL permissions to this role?')) return;
        document.getElementById('actionName').value = 'grant_all';
        document.getElementById('actionForm').submit();
    };

    /* RESET */
    window.resetAll = function() {
        if (!confirm('Remove ALL permissions from this role?')) return;
        document.getElementById('actionName').value = 'reset_role';
        document.getElementById('actionForm').submit();
    };

    /* COPY FROM */
    window.copyFrom = function() {
        const roles = <?= json_encode(array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name']], $roles)) ?>;
        const currentId = <?= $selectedId ?>;

        const available = roles.filter(r => r.id !== currentId);
        if (!available.length) {
            showToast('No other roles to copy from', 'warning');
            return;
        }

        let list = available.map((r, i) => `${i + 1}. ${r.name}`).join('\n');
        const pick = prompt(`Copy permissions from which role?\n\n${list}\n\nEnter number:`);
        if (!pick) return;

        const idx = parseInt(pick, 10) - 1;
        if (isNaN(idx) || idx < 0 || idx >= available.length) {
            showToast('Invalid selection', 'error');
            return;
        }

        if (!confirm(`Copy permissions from "${available[idx].name}"? Current permissions will be REPLACED.`)) return;

        document.getElementById('actionName').value = 'copy_from';
        document.getElementById('fromRole').value = available[idx].id;
        document.getElementById('actionForm').submit();
    };

    /* KEYBOARD */
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key === 's' && form) {
            e.preventDefault();
            if (!saveBar?.classList.contains('hidden')) form.submit();
            else showToast('No changes to save', 'info');
        }
    });

})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
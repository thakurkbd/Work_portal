<?php
/**
 * Roles & Permissions v3.0 — Modern Advanced
 * - Section-wise permission enforcement (even Super Admin)
 * - Modern card UI
 * - Add / Edit / Delete role
 * - Permission preview grid
 * - Column-safe queries
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('role.manage');

$userId = (int)$_SESSION['user_id'];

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

$rCols  = getTableColumns($pdo, 'roles');
$rpCols = getTableColumns($pdo, 'role_permissions');
$pCols  = getTableColumns($pdo, 'permissions');
$uCols  = getTableColumns($pdo, 'users');
function hc($cols, $n) { return isset($cols[$n]); }

$hasIsSystem   = hc($rCols, 'is_system');
$hasLevel      = hc($rCols, 'level');
$hasDesc       = hc($rCols, 'description');
$hasCreatedAt  = hc($rCols, 'created_at');
$hasRoleActive = hc($rCols, 'is_active');

$hasPermSlug   = hc($pCols, 'slug');
$hasPermName   = hc($pCols, 'name');
$hasPermModule = hc($pCols, 'module');
$hasPermGroup  = hc($pCols, 'group_name') ?: hc($pCols, 'section');
$groupCol      = hc($pCols, 'group_name') ? 'group_name' : (hc($pCols, 'section') ? 'section' : null);

$hasRolePermRole = hc($rpCols, 'role_id');
$hasRolePermPerm = hc($rpCols, 'permission_id');

$hasRolesTable = tableExists($pdo, 'roles');
$hasPermTable  = tableExists($pdo, 'permissions');
$hasRolePermT  = tableExists($pdo, 'role_permissions');

// ============================================================
// HANDLE: Create / Update Role
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create_role', 'update_role'])) {
    verify_csrf();

    $roleId      = (int)($_POST['role_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $displayName = trim($_POST['display_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level       = (int)($_POST['level'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    $errors = [];
    if ($name === '') $errors[] = 'Role code is required';
    elseif (!preg_match('/^[a-z0-9_]+$/i', $name)) $errors[] = 'Role code must be alphanumeric (underscore allowed)';
    if ($displayName === '') $errors[] = 'Display name is required';

    // Check duplicate name
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM roles WHERE name = ? AND id <> ?");
        $chk->execute([$name, $roleId]);
        if ($chk->fetchColumn()) $errors[] = 'Role code already exists';
    }

    if (!empty($errors)) {
        flash_error(implode('. ', $errors));
        redirect('roles.php');
    }

    try {
        if ($roleId) {
            // Update
            $fields = ['name = ?', 'display_name = ?'];
            $params = [$name, $displayName];
            if ($hasDesc) $fields[] = 'description = ?';
            if ($hasDesc) $params[] = $description;
            if ($hasLevel) { $fields[] = 'level = ?'; $params[] = $level; }
            if ($hasRoleActive) { $fields[] = 'is_active = ?'; $params[] = $isActive; }
            $params[] = $roleId;

            $pdo->prepare("UPDATE roles SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

            if (function_exists('log_audit')) {
                log_audit('update', 'role', $roleId, null, null, null, "Updated role: $name");
            }
            flash_success("✅ Role updated: $displayName");
        } else {
            // Insert
            $fields = ['name', 'display_name'];
            $params = [$name, $displayName];
            $ph = ['?', '?'];
            if ($hasDesc) { $fields[] = 'description'; $params[] = $description; $ph[] = '?'; }
            if ($hasLevel) { $fields[] = 'level'; $params[] = $level; $ph[] = '?'; }
            if ($hasRoleActive) { $fields[] = 'is_active'; $params[] = $isActive; $ph[] = '?'; }
            if ($hasIsSystem) { $fields[] = 'is_system'; $params[] = 0; $ph[] = '?'; }
            if ($hasCreatedAt) { $fields[] = 'created_at'; $params[] = date('Y-m-d H:i:s'); $ph[] = '?'; }

            $pdo->prepare("INSERT INTO roles (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")")
                ->execute($params);
            $newId = $pdo->lastInsertId();

            if (function_exists('log_audit')) {
                log_audit('create', 'role', $newId, null, null, null, "Created role: $name");
            }
            flash_success("✅ Role created: $displayName");
        }
    } catch (Exception $e) {
        flash_error('Failed: ' . $e->getMessage());
    }
    redirect('roles.php');
}

// ============================================================
// HANDLE: Delete Role
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_role') {
    verify_csrf();
    $roleId = (int)($_POST['role_id'] ?? 0);

    try {
        // Cannot delete system role
        $chk = $pdo->prepare("SELECT is_system, name, display_name FROM roles WHERE id = ?");
        $chk->execute([$roleId]);
        $role = $chk->fetch();

        if (!$role) {
            flash_error('Role not found');
        } elseif ($hasIsSystem && $role['is_system']) {
            flash_error('Cannot delete system role');
        } else {
            // Check users
            $uc = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = ? AND deleted_at IS NULL");
            $uc->execute([$roleId]);
            if ((int)$uc->fetchColumn() > 0) {
                flash_error('Cannot delete — role is assigned to users');
            } else {
                $pdo->prepare("DELETE FROM roles WHERE id = ?")->execute([$roleId]);
                if ($hasRolePermT && $hasRolePermRole) {
                    $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
                }
                if (function_exists('log_audit')) {
                    log_audit('delete', 'role', $roleId, null, null, null, "Deleted role: " . ($role['name'] ?? ''));
                }
                flash_success('✅ Role deleted');
            }
        }
    } catch (Exception $e) {
        flash_error('Failed: ' . $e->getMessage());
    }
    redirect('roles.php');
}

// ============================================================
// HANDLE: Toggle Role Active
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    verify_csrf();
    $roleId = (int)($_POST['role_id'] ?? 0);

    if ($roleId && $hasRoleActive) {
        try {
            $pdo->prepare("UPDATE roles SET is_active = 1 - is_active WHERE id = ?")->execute([$roleId]);
            flash_success('Role status updated');
        } catch (Exception $e) {
            flash_error('Failed: ' . $e->getMessage());
        }
    }
    redirect('roles.php');
}

// ============================================================
// FETCH ROLES
// ============================================================
$roles = [];
try {
    $sql = "SELECT r.*";
    $sql .= ",
        (SELECT COUNT(*) FROM users WHERE role_id = r.id AND deleted_at IS NULL) AS user_count";
    if ($hasRolePermT && $hasRolePermRole) {
        $sql .= ", (SELECT COUNT(*) FROM role_permissions WHERE role_id = r.id) AS perm_count";
    } else {
        $sql .= ", 0 AS perm_count";
    }
    $sql .= " FROM roles r";
    $sql .= $hasLevel ? " ORDER BY r.level DESC, r.id ASC" : " ORDER BY r.id ASC";
    $roles = $pdo->query($sql)->fetchAll();
} catch (Exception $e) {
    error_log('roles.php error: ' . $e->getMessage());
}

// ============================================================
// FETCH ALL PERMISSIONS (grouped by module/section)
// ============================================================
$allPermissions = [];
$groupedPermissions = [];
if ($hasPermTable) {
    try {
        $sql = "SELECT * FROM permissions";
        if ($groupCol) $sql .= " ORDER BY $groupCol, id";
        else $sql .= " ORDER BY id";
        $allPermissions = $pdo->query($sql)->fetchAll();

        // Group by module/section
        foreach ($allPermissions as $p) {
            $group = $groupCol ? ($p[$groupCol] ?: 'Other') : 'All';
            $groupedPermissions[$group][] = $p;
        }
    } catch (Exception $e) {}
}

// ============================================================
// FETCH PERMISSION MAP PER ROLE
// ============================================================
$rolePermMap = []; // [role_id][permission_id] = true
if ($hasRolePermT && $hasRolePermRole && $hasRolePermPerm) {
    try {
        $stmt = $pdo->query("SELECT role_id, permission_id FROM role_permissions");
        foreach ($stmt->fetchAll() as $rp) {
            $rolePermMap[(int)$rp['role_id']][(int)$rp['permission_id']] = true;
        }
    } catch (Exception $e) {}
}

// ============================================================
// STATS
// ============================================================
$stats = [
    'total_roles'      => count($roles),
    'total_users'      => 0,
    'total_perms'      => count($allPermissions),
    'system_roles'     => 0,
    'active_roles'     => 0,
    'permissions_granted' => 0,
];

foreach ($roles as $r) {
    $stats['total_users'] += (int)($r['user_count'] ?? 0);
    if ($hasIsSystem && !empty($r['is_system'])) $stats['system_roles']++;
    if (!$hasRoleActive || !empty($r['is_active'])) $stats['active_roles']++;
    $stats['permissions_granted'] += (int)($r['perm_count'] ?? 0);
}

$totalPossiblePerms = count($roles) * count($allPermissions);
$coveragePct = $totalPossiblePerms > 0
    ? round(($stats['permissions_granted'] / $totalPossiblePerms) * 100)
    : 0;

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/roles.css">

<div class="rl-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="rl-hero">
        <div class="rl-hero-inner">
            <div>
                <h1>🔐 Roles & Permissions</h1>
                <p>Manage system roles and section-wise access control</p>
            </div>
            <div class="rl-hero-actions">
                <button type="button" class="rl-hero-btn primary" onclick="openRoleModal()">
                    <i class="bi bi-plus-lg"></i> Add Role
                </button>
            </div>
        </div>
    </div>

    <!-- SECTION PERMISSION INFO -->
    <div class="rl-info">
        <i class="bi bi-shield-lock-fill"></i>
        <div>
            <strong>Section-wise Permission System:</strong>
            Har section (Tasks, Attendance, Leave, Payroll, etc.) ke liye explicit permission grant karni padti hai.
            <strong>Super Admin bhi automatically sab kuch access nahi kar sakta</strong> — usse bhi har section ke liye "Manage Permissions" se permission deni padegi.
            Iske liye kaunsi section kis role ke paas accessible hai woh <em>"Manage Permissions"</em> page pe set karo.
        </div>
    </div>

    <!-- KPI -->
    <div class="rl-kpi-grid">
        <div class="rl-kpi" style="--c:#2563EB;--bg:#eff6ff;">
            <div class="rl-kpi-icon"><i class="bi bi-shield-check"></i></div>
            <div class="rl-kpi-val"><?= number_format($stats['total_roles']) ?></div>
            <div class="rl-kpi-lbl">Total Roles</div>
        </div>
        <div class="rl-kpi" style="--c:#8b5cf6;--bg:#ede9fe;">
            <div class="rl-kpi-icon"><i class="bi bi-key-fill"></i></div>
            <div class="rl-kpi-val"><?= number_format($stats['total_perms']) ?></div>
            <div class="rl-kpi-lbl">Available Permissions</div>
        </div>
        <div class="rl-kpi" style="--c:#10b981;--bg:#d1fae5;">
            <div class="rl-kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="rl-kpi-val"><?= number_format($stats['total_users']) ?></div>
            <div class="rl-kpi-lbl">Assigned Users</div>
        </div>
        <div class="rl-kpi" style="--c:#f59e0b;--bg:#fef3c7;">
            <div class="rl-kpi-icon"><i class="bi bi-stars"></i></div>
            <div class="rl-kpi-val"><?= number_format($stats['system_roles']) ?></div>
            <div class="rl-kpi-lbl">System Roles</div>
        </div>
        <div class="rl-kpi" style="--c:#0ea5e9;--bg:#e0f2fe;">
            <div class="rl-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="rl-kpi-val"><?= $coveragePct ?>%</div>
            <div class="rl-kpi-lbl">Permission Coverage</div>
        </div>
    </div>

    <!-- ROLES GRID -->
    <?php if (empty($roles)): ?>
        <div class="rl-empty">
            <i class="bi bi-shield-slash"></i>
            <h4>No roles found</h4>
            <p>Click "Add Role" to create the first role</p>
        </div>
    <?php else: ?>

        <div class="rl-grid">
            <?php foreach ($roles as $r):
                $isSystem = $hasIsSystem && !empty($r['is_system']);
                $isActive = !$hasRoleActive || !empty($r['is_active']);
                $permCount = (int)($r['perm_count'] ?? 0);
                $totalPerms = count($allPermissions);
                $coverage = $totalPerms > 0 ? round(($permCount / $totalPerms) * 100) : 0;

                // Get top 5 permission slugs
                $myPerms = [];
                if (isset($rolePermMap[$r['id']]) && !empty($allPermissions)) {
                    foreach ($allPermissions as $p) {
                        if (isset($rolePermMap[$r['id']][$p['id']])) {
                            $myPerms[] = $p;
                        }
                    }
                }
                $visiblePerms = array_slice($myPerms, 0, 5);
                $moreCount = max(0, count($myPerms) - 5);

                $cardClass = 'rl-card';
                if ($isSystem) $cardClass .= ' system';
                if (!$isActive) $cardClass .= ' inactive';
            ?>
                <div class="<?= $cardClass ?>">
                    <div class="rl-card-head">
                        <div class="rl-card-title-wrap">
                            <h3 class="rl-card-title"><?= e($r['display_name'] ?? 'Unnamed') ?></h3>
                            <span class="rl-card-code"><?= e($r['name'] ?? '') ?></span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-end;">
                            <?php if ($isSystem): ?>
                                <span class="rl-card-badge system">
                                    <i class="bi bi-lock-fill"></i> System
                                </span>
                            <?php else: ?>
                                <span class="rl-card-badge custom">
                                    <i class="bi bi-person-fill"></i> Custom
                                </span>
                            <?php endif; ?>
                            <?php if (!$isActive): ?>
                                <span class="rl-card-badge inactive">
                                    <i class="bi bi-x-circle-fill"></i> Inactive
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="rl-card-desc">
                        <?= e($r['description'] ?? 'No description provided') ?>
                    </div>

                    <div class="rl-card-stats">
                        <div class="rl-stat">
                            <div class="rl-stat-val"><?= number_format((int)($r['user_count'] ?? 0)) ?></div>
                            <div class="rl-stat-lbl">Users</div>
                        </div>
                        <div class="rl-stat">
                            <div class="rl-stat-val" style="color:#2563EB;"><?= $permCount ?></div>
                            <div class="rl-stat-lbl">Permissions</div>
                        </div>
                        <div class="rl-stat">
                            <div class="rl-stat-val"><?= (int)($r['level'] ?? 0) ?></div>
                            <div class="rl-stat-lbl">Level</div>
                        </div>
                    </div>

                    <!-- Permission preview -->
                    <div class="rl-perm-strip">
                        <?php if (empty($visiblePerms)): ?>
                            <span class="rl-perm-empty">No permissions assigned</span>
                        <?php else: ?>
                            <?php foreach ($visiblePerms as $p): ?>
                                <span class="rl-perm-chip">
                                    <?= e($p['slug'] ?? $p['name'] ?? '—') ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if ($moreCount > 0): ?>
                                <span class="rl-perm-more">+<?= $moreCount ?> more</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Coverage bar -->
                    <div style="padding: 12px 20px 0;">
                        <div style="display:flex;justify-content:space-between;font-size:10.5px;font-weight:800;color:#64748b;margin-bottom:6px;">
                            <span>Permission Coverage</span>
                            <span><?= $coverage ?>%</span>
                        </div>
                        <div class="rl-cover-bar">
                            <div class="rl-cover-fill" style="width:<?= $coverage ?>%;"></div>
                        </div>
                    </div>

                    <div class="rl-card-foot">
                        <a href="role-permissions.php?id=<?= (int)$r['id'] ?>" class="rl-btn primary">
                            <i class="bi bi-shield-check"></i> Manage Permissions
                        </a>
                        <button type="button" class="rl-btn icon-only"
                                onclick='editRole(<?= json_encode([
                                    "id" => (int)$r["id"],
                                    "name" => $r["name"] ?? "",
                                    "display_name" => $r["display_name"] ?? "",
                                    "description" => $r["description"] ?? "",
                                    "level" => (int)($r["level"] ?? 0),
                                    "is_system" => $isSystem,
                                    "is_active" => $isActive
                                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                                title="Edit Role">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if (!$isSystem && (int)($r['user_count'] ?? 0) === 0): ?>
                            <button type="button" class="rl-btn icon-only danger"
                                    onclick="deleteRole(<?= (int)$r['id'] ?>, '<?= e(addslashes($r['display_name'] ?? '')) ?>')"
                                    title="Delete Role">
                                <i class="bi bi-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     ROLE MODAL (Add / Edit)
     ============================================================ -->
<div class="rl-modal-overlay" id="roleModal">
    <form class="rl-modal" method="POST">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" id="roleAction" value="create_role">
        <input type="hidden" name="role_id" id="roleId" value="0">

        <div class="rl-modal-head">
            <h5 class="rl-modal-title">
                <i class="bi bi-shield-plus"></i>
                <span id="roleModalTitle">Add New Role</span>
            </h5>
            <button type="button" class="rl-modal-close" onclick="closeRoleModal()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="rl-modal-body">

            <div class="rl-row">
                <div class="rl-field">
                    <label class="rl-label">
                        Role Code <span class="req">*</span>
                    </label>
                    <input type="text" name="name" id="roleName" class="rl-input"
                           placeholder="e.g. hr_manager" required
                           pattern="[a-zA-Z0-9_]+"
                           title="Only alphanumeric characters and underscores">
                </div>

                <div class="rl-field">
                    <label class="rl-label">
                        Level
                    </label>
                    <input type="number" name="level" id="roleLevel" class="rl-input"
                           value="10" min="0" max="100">
                    <div style="font-size:10.5px;color:#94a3b8;margin-top:4px;font-weight:600;">
                        Higher number = higher privilege
                    </div>
                </div>
            </div>

            <div class="rl-field">
                <label class="rl-label">
                    Display Name <span class="req">*</span>
                </label>
                <input type="text" name="display_name" id="roleDisplayName" class="rl-input"
                       placeholder="e.g. HR Manager" required maxlength="100">
            </div>

            <div class="rl-field">
                <label class="rl-label">Description</label>
                <textarea name="description" id="roleDescription" class="rl-textarea"
                          placeholder="Brief description of this role's responsibilities..."
                          maxlength="500"></textarea>
            </div>

            <?php if ($hasRoleActive): ?>
            <div class="rl-field">
                <label class="rl-switch">
                    <input type="checkbox" name="is_active" id="roleIsActive" value="1" checked>
                    <span class="rl-switch-track"></span>
                    <span class="rl-switch-label">Active (users can be assigned to this role)</span>
                </label>
            </div>
            <?php endif; ?>

            <div style="padding:12px 14px;background:#eff6ff;border-radius:10px;font-size:12px;color:#1e40af;font-weight:700;line-height:1.5;">
                <i class="bi bi-info-circle-fill"></i>
                Role create karne ke baad <strong>"Manage Permissions"</strong> page pe jao aur section-wise permissions grant karo.
            </div>
        </div>

        <div class="rl-modal-actions">
            <button type="button" class="rl-modal-btn ghost" onclick="closeRoleModal()">
                Cancel
            </button>
            <button type="submit" class="rl-modal-btn primary">
                <i class="bi bi-check-lg"></i> <span id="roleSubmitText">Create Role</span>
            </button>
        </div>
    </form>
</div>

<!-- Hidden delete form -->
<form method="POST" id="deleteRoleForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="delete_role">
    <input type="hidden" name="role_id" id="deleteRoleId">
</form>

<div class="rl-toast" id="rlToast"></div>

<script src="/work-portal/assets/js/admin-pages/roles.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
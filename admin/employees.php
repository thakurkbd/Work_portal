<?php
/**
 * Employees v4.0 — ULTRA ADVANCED
 * - Column-safe queries (works with any schema)
 * - 3 view modes (table/grid/compact) + density toggle
 * - Employee Quick Drawer with full details
 * - Favorites/Star, Column visibility, Filter presets
 * - Bulk activate/deactivate/delete, Export selected, xlsx
 * - Keyboard nav (j/k/Enter/Esc), copy to clipboard
 * - Active filter chips, sticky header, modern hero
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

// ============================================================
// COMPAT HELPERS
// ============================================================
if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}
$CURRENT_UID = current_user_id();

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
    } catch (Exception $e) { return $cache[$table] = []; }
}
$uCols = getTableColumns($pdo, 'users');
function hc($cols, $n) { return isset($cols[$n]); }

$hasEmpCode     = hc($uCols, 'employee_code');
$hasDesig       = hc($uCols, 'designation');
$hasDeptId      = hc($uCols, 'department_id');
$hasRoleId      = hc($uCols, 'role_id');
$hasManagerId   = hc($uCols, 'manager_id');
$hasIsActive    = hc($uCols, 'is_active');
$hasLastLogin   = hc($uCols, 'last_login_at');
$hasAvatar      = hc($uCols, 'avatar');
$hasLocation    = hc($uCols, 'location');
$hasJoiningDate = hc($uCols, 'joining_date') ?: hc($uCols, 'date_of_joining');
$hasIsVerified  = hc($uCols, 'is_email_verified');
$hasPhone       = hc($uCols, 'phone');
$hasCreatedAt   = hc($uCols, 'created_at');

// ============================================================
// HANDLE: Bulk Delete
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_delete') {
    verify_csrf();
    if (!can('employee.delete')) { flash_error('Permission denied'); redirect('employees.php'); }
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $ids = array_filter($ids, fn($id) => $id !== $CURRENT_UID);
    if (empty($ids)) { flash_error('Select at least one employee'); redirect('employees.php'); }
    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id IN ($ph)")->execute($ids);
        if (function_exists('log_audit')) log_audit('bulk_delete', 'users', null, null, null, null, count($ids) . ' employees');
        flash_success("✅ Deleted " . count($ids) . " employee(s)");
    } catch (Exception $e) { flash_error('Bulk delete failed: ' . $e->getMessage()); }
    redirect('employees.php?' . http_build_query($_GET));
}

// ============================================================
// HANDLE: Bulk Activate / Deactivate
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['bulk_activate','bulk_deactivate'])) {
    verify_csrf();
    if (!can('employee.edit')) { flash_error('Permission denied'); redirect('employees.php'); }
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $ids = array_filter($ids, fn($id) => $id !== $CURRENT_UID);
    $val = $_POST['action'] === 'bulk_activate' ? 1 : 0;
    if (empty($ids)) { flash_error('Select at least one employee'); redirect('employees.php'); }
    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id IN ($ph)")->execute([$val, ...$ids]);
        flash_success("✅ Updated " . count($ids) . " employee(s)");
    } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
    redirect('employees.php?' . http_build_query($_GET));
}

// ============================================================
// HANDLE: Toggle Status
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    verify_csrf();
    if (!can('employee.edit')) { flash_error('Permission denied'); redirect('employees.php'); }
    $id = (int)($_POST['id'] ?? 0);
    if ($id && $hasIsActive) {
        try {
            $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
            flash_success('Status updated');
        } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
    }
    redirect('employees.php?' . http_build_query($_GET));
}

// ============================================================
// FILTERS
// ============================================================
$search       = trim($_GET['q'] ?? '');
$deptFilter   = (int)($_GET['dept'] ?? 0);
$roleFilter   = (int)($_GET['role'] ?? 0);
$locFilter    = trim($_GET['loc'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$viewMode     = $_GET['view'] ?? 'table';
if (!in_array($viewMode, ['table', 'grid', 'compact'])) $viewMode = 'table';

$sortBy = $_GET['sort'] ?? 'id';
$sortDir = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)($_GET['per_page'] ?? 15);
$perPage = in_array($perPage, [10, 15, 25, 50, 100]) ? $perPage : 15;
$offset  = ($page - 1) * $perPage;

// Sort whitelist
$sortMap = ['id' => 'u.id'];
if (hc($uCols, 'full_name')) $sortMap['name'] = 'u.full_name';
if ($hasEmpCode)             $sortMap['code'] = 'u.employee_code';
if ($hasDesig)               $sortMap['designation'] = 'u.designation';
if ($hasDeptId)              $sortMap['dept'] = 'd.name';
if ($hasLastLogin)           $sortMap['last_login'] = 'u.last_login_at';
if (!isset($sortMap[$sortBy])) $sortBy = 'id';
$sortCol = $sortMap[$sortBy];

// ============================================================
// BUILD QUERY
// ============================================================
$where = ["u.deleted_at IS NULL"];
$params = [];

if ($search) {
    $searchCols = ["u.full_name LIKE ?", "u.email LIKE ?"];
    $s = "%$search%";
    array_push($params, $s, $s);
    if ($hasEmpCode) { $searchCols[] = "u.employee_code LIKE ?"; $params[] = $s; }
    if ($hasDesig)   { $searchCols[] = "u.designation LIKE ?";   $params[] = $s; }
    if ($hasPhone)   { $searchCols[] = "u.phone LIKE ?";         $params[] = $s; }
    $where[] = "(" . implode(" OR ", $searchCols) . ")";
}
if ($deptFilter && $hasDeptId) { $where[] = "u.department_id = ?"; $params[] = $deptFilter; }
if ($roleFilter && $hasRoleId) { $where[] = "u.role_id = ?";       $params[] = $roleFilter; }
if ($locFilter && $hasLocation) { $where[] = "u.location = ?";     $params[] = $locFilter; }
if ($hasIsActive) {
    if ($statusFilter === 'active')   $where[] = "u.is_active = 1";
    if ($statusFilter === 'inactive') $where[] = "u.is_active = 0";
}
if ($hasIsVerified && $statusFilter === 'unverified') $where[] = "u.is_email_verified = 0";

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// ============================================================
// FETCH
// ============================================================
$sel = ["u.id", "u.full_name", "u.email"];
foreach (['employee_code','designation','is_active','avatar','location',
          'last_login_at','department_id','role_id','manager_id',
          'is_email_verified','phone','created_at'] as $c) {
    if (hc($uCols, $c)) $sel[] = "u.$c";
}
$sql = "SELECT " . implode(', ', $sel)
     . ", r.display_name AS role_display, r.name AS role_name"
     . ", d.name AS department_name"
     . ($hasManagerId ? ", m.full_name AS manager_name" : ", NULL AS manager_name")
     . " FROM users u";
if ($hasRoleId)    $sql .= " LEFT JOIN roles r ON u.role_id = r.id";
if ($hasDeptId)    $sql .= " LEFT JOIN departments d ON u.department_id = d.id";
if ($hasManagerId) $sql .= " LEFT JOIN users m ON u.manager_id = m.id";
$sql .= " WHERE $whereClause ORDER BY $sortCol $sortDir LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

// ============================================================
// LOOKUPS
// ============================================================
$departments = $hasDeptId ? $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll() : [];
$roles = $hasRoleId ? $pdo->query("SELECT id, name, display_name FROM roles ORDER BY level DESC")->fetchAll() : [];
$locations = $hasLocation ? $pdo->query("SELECT DISTINCT location FROM users WHERE location IS NOT NULL AND location != '' AND deleted_at IS NULL ORDER BY location")->fetchAll(PDO::FETCH_COLUMN) : [];

// ============================================================
// STATS
// ============================================================
$stats = ['total' => $total,'active' => 0,'inactive' => 0,'verified' => 0,'unverified' => 0,'departments' => count($departments)];
try {
    if ($hasIsActive) {
        $stats['active']   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
        $stats['inactive'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 0 AND deleted_at IS NULL")->fetchColumn();
    }
    if ($hasIsVerified) {
        $stats['verified']   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_email_verified = 1 AND deleted_at IS NULL")->fetchColumn();
        $stats['unverified'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_email_verified = 0 AND deleted_at IS NULL")->fetchColumn();
    }
} catch (Exception $e) {}

// ============================================================
// DRAWER DATA (embed employee details)
// ============================================================
$drawerData = [];
foreach ($employees as $emp) {
    $uid = (int)$emp['id'];
    $drawerData[$uid] = [
        'id'            => $uid,
        'name'          => $emp['full_name'],
        'email'         => $emp['email'],
        'code'          => $emp['employee_code'] ?? '',
        'designation'   => $emp['designation'] ?? '',
        'department'    => $emp['department_name'] ?? '',
        'role'          => $emp['role_display'] ?? '',
        'manager'       => $emp['manager_name'] ?? '',
        'location'      => $emp['location'] ?? '',
        'phone'         => $emp['phone'] ?? '',
        'is_active'     => (int)($emp['is_active'] ?? 1),
        'is_verified'   => (int)($emp['is_email_verified'] ?? 0),
        'last_login'    => $emp['last_login_at'] ?? '',
        'joined'        => $emp['created_at'] ?? '',
        'avatar'        => function_exists('get_avatar_url') ? get_avatar_url($emp['avatar'] ?? null, $emp['full_name']) : '',
        'profile_url'   => 'employee-profile.php?id=' . $uid,
        'edit_url'      => 'employee-edit.php?id=' . $uid,
    ];
}

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d') . '.csv"');
    $sqlAll = str_replace("LIMIT $perPage OFFSET $offset", "", $sql);
    $stmt = $pdo->prepare($sqlAll);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Name','Email','Code','Department','Designation','Role','Manager','Location','Status','Verified','Last Login']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['full_name'], $r['email'],
            $r['employee_code'] ?? '', $r['department_name'] ?? '',
            $r['designation'] ?? '', $r['role_display'] ?? '',
            $r['manager_name'] ?? '', $r['location'] ?? '',
            ($r['is_active'] ?? 1) ? 'Active' : 'Inactive',
            ($r['is_email_verified'] ?? 0) ? 'Verified' : 'Unverified',
            $r['last_login_at'] ?? 'Never',
        ]);
    }
    fclose($out);
    exit;
}

// ============================================================
// EXPORT SELECTED (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'export_selected') {
    verify_csrf();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    if (empty($ids)) { flash_error('No employees selected'); redirect('employees.php'); }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="employees_selected_' . date('Y-m-d') . '.csv"');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT u.*, d.name AS department_name, r.display_name AS role_display
                           FROM users u
                           LEFT JOIN departments d ON u.department_id = d.id
                           LEFT JOIN roles r ON u.role_id = r.id
                           WHERE u.id IN ($ph) ORDER BY u.full_name");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Name','Email','Code','Department','Designation','Role','Location','Status','Verified']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['full_name'], $r['email'],
            $r['employee_code'] ?? '', $r['department_name'] ?? '',
            $r['designation'] ?? '', $r['role_display'] ?? '',
            $r['location'] ?? '',
            ($r['is_active'] ?? 1) ? 'Active' : 'Inactive',
            ($r['is_email_verified'] ?? 0) ? 'Verified' : 'Unverified',
        ]);
    }
    fclose($out);
    exit;
}

// ============================================================
// HELPER
// ============================================================
$currentQuery = $_GET;
unset($currentQuery['export']);
function qs($overrides = []) {
    global $currentQuery;
    return http_build_query(array_merge($currentQuery, $overrides));
}

// Active filter chips
$activeChips = [];
if ($search) $activeChips[] = ['label' => 'Search: ' . $search, 'remove' => qs(['q' => '', 'page' => 1])];
if ($deptFilter) {
    $dn = '';
    foreach ($departments as $d) if ($d['id'] == $deptFilter) { $dn = $d['name']; break; }
    $activeChips[] = ['label' => 'Dept: ' . ($dn ?: $deptFilter), 'remove' => qs(['dept' => '', 'page' => 1])];
}
if ($roleFilter) {
    $rn = '';
    foreach ($roles as $r) if ($r['id'] == $roleFilter) { $rn = $r['display_name'] ?? $r['name']; break; }
    $activeChips[] = ['label' => 'Role: ' . ($rn ?: $roleFilter), 'remove' => qs(['role' => '', 'page' => 1])];
}
if ($locFilter) $activeChips[] = ['label' => 'Loc: ' . $locFilter, 'remove' => qs(['loc' => '', 'page' => 1])];
if ($statusFilter !== 'all') $activeChips[] = ['label' => 'Status: ' . ucfirst($statusFilter), 'remove' => qs(['status' => 'all', 'page' => 1])];

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js" defer></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/employees.css">

<div class="emp-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="emp-hero">
        <div class="emp-hero-inner">
            <div>
                <h1>👥 Employees</h1>
                <p>Manage your organization's team members efficiently</p>
            </div>
            <div class="emp-hero-actions">
                <button type="button" class="emp-hero-btn" onclick="exportXlsx()">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Excel
                </button>
                <a href="?<?= qs(['export' => 'csv']) ?>" class="emp-hero-btn">
                    <i class="bi bi-download"></i> CSV
                </a>
                <button type="button" class="emp-hero-btn" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
                <?php if (can('employee.create')): ?>
                    <a href="employee-add.php" class="emp-hero-btn primary">
                        <i class="bi bi-person-plus-fill"></i> Add Employee
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- KPI (clickable filters) -->
    <div class="emp-kpi-grid">
        <a href="?<?= qs(['status' => 'all', 'page' => 1]) ?>" class="emp-kpi" style="--ec:#2563EB;--ebg:rgba(37,99,235,0.1); text-decoration:none; <?= $statusFilter==='all'?'':'opacity:0.85' ?>">
            <div class="emp-kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="emp-kpi-val"><?= number_format($stats['total']) ?></div>
            <div class="emp-kpi-lbl">Total</div>
        </a>
        <?php if ($hasIsActive): ?>
        <a href="?<?= qs(['status' => 'active', 'page' => 1]) ?>" class="emp-kpi <?= $statusFilter==='active'?'active-filter':'' ?>" style="--ec:#10b981;--ebg:rgba(16,185,129,0.1); text-decoration:none;">
            <div class="emp-kpi-icon"><i class="bi bi-person-check-fill"></i></div>
            <div class="emp-kpi-val"><?= number_format($stats['active']) ?></div>
            <div class="emp-kpi-lbl">Active</div>
        </a>
        <a href="?<?= qs(['status' => 'inactive', 'page' => 1]) ?>" class="emp-kpi <?= $statusFilter==='inactive'?'active-filter':'' ?>" style="--ec:#dc2626;--ebg:rgba(220,38,38,0.1); text-decoration:none;">
            <div class="emp-kpi-icon"><i class="bi bi-person-x-fill"></i></div>
            <div class="emp-kpi-val"><?= number_format($stats['inactive']) ?></div>
            <div class="emp-kpi-lbl">Inactive</div>
        </a>
        <?php endif; ?>
        <?php if ($hasDeptId): ?>
        <div class="emp-kpi" style="--ec:#8b5cf6;--ebg:rgba(139,92,246,0.1);">
            <div class="emp-kpi-icon"><i class="bi bi-building"></i></div>
            <div class="emp-kpi-val"><?= number_format($stats['departments']) ?></div>
            <div class="emp-kpi-lbl">Departments</div>
        </div>
        <?php endif; ?>
        <?php if ($hasIsVerified): ?>
        <a href="?<?= qs(['status' => 'unverified', 'page' => 1]) ?>" class="emp-kpi <?= $statusFilter==='unverified'?'active-filter':'' ?>" style="--ec:#f59e0b;--ebg:rgba(245,158,11,0.1); text-decoration:none;">
            <div class="emp-kpi-icon"><i class="bi bi-shield-exclamation"></i></div>
            <div class="emp-kpi-val"><?= number_format($stats['unverified']) ?></div>
            <div class="emp-kpi-lbl">Unverified</div>
        </a>
        <?php endif; ?>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="emp-toolbar" id="empFilterForm">
        <div class="emp-toolbar-left">
            <div class="emp-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="empSearch" value="<?= e($search) ?>"
                       placeholder="Search name, email, code... (press /)" autocomplete="off">
            </div>

            <?php if ($hasDeptId && !empty($departments)): ?>
            <select name="dept" class="emp-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if ($hasRoleId && !empty($roles)): ?>
            <select name="role" class="emp-select" onchange="this.form.submit()">
                <option value="">All Roles</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $roleFilter==$r['id']?'selected':'' ?>><?= e($r['display_name'] ?? $r['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if ($hasLocation && !empty($locations)): ?>
            <select name="loc" class="emp-select" onchange="this.form.submit()">
                <option value="">All Locations</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= e($loc) ?>" <?= $locFilter===$loc?'selected':'' ?>><?= e($loc) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if ($hasIsActive): ?>
            <select name="status" class="emp-select" onchange="this.form.submit()">
                <option value="all" <?= $statusFilter=='all'?'selected':'' ?>>All Status</option>
                <option value="active" <?= $statusFilter=='active'?'selected':'' ?>>Active</option>
                <option value="inactive" <?= $statusFilter=='inactive'?'selected':'' ?>>Inactive</option>
                <?php if ($hasIsVerified): ?>
                <option value="unverified" <?= $statusFilter=='unverified'?'selected':'' ?>>Unverified</option>
                <?php endif; ?>
            </select>
            <?php endif; ?>

            <button type="button" class="emp-tool-btn" onclick="savePreset()" title="Save current filters as preset">
                <i class="bi bi-bookmark-plus"></i> Save Filter
            </button>
            <button type="button" class="emp-tool-btn" onclick="openPresets()" title="Load saved filter">
                <i class="bi bi-bookmarks"></i> Presets
                <span class="badge-count" id="presetCount" style="display:none;">0</span>
            </button>
        </div>

        <div class="emp-toolbar-right">
            <select name="sort" class="emp-select" onchange="this.form.submit()">
                <option value="id" <?= $sortBy=='id'?'selected':'' ?>>Newest</option>
                <option value="name" <?= $sortBy=='name'?'selected':'' ?>>Name A-Z</option>
                <?php if ($hasEmpCode): ?><option value="code" <?= $sortBy=='code'?'selected':'' ?>>Code</option><?php endif; ?>
                <?php if ($hasDesig): ?><option value="designation" <?= $sortBy=='designation'?'selected':'' ?>>Designation</option><?php endif; ?>
                <?php if ($hasDeptId): ?><option value="dept" <?= $sortBy=='dept'?'selected':'' ?>>Department</option><?php endif; ?>
                <?php if ($hasLastLogin): ?><option value="last_login" <?= $sortBy=='last_login'?'selected':'' ?>>Last Login</option><?php endif; ?>
            </select>

            <select id="densitySelect" class="emp-select" onchange="setDensity(this.value)" title="Row density">
                <option value="comfortable">Comfortable</option>
                <option value="compact">Compact</option>
                <option value="dense">Dense</option>
            </select>

            <div class="emp-col-dd">
                <button type="button" class="emp-tool-btn" onclick="toggleColMenu(event)">
                    <i class="bi bi-layout-three-columns"></i> Columns
                </button>
                <div class="emp-col-menu" id="colMenu">
                    <label><input type="checkbox" data-col="code" checked> Code</label>
                    <label><input type="checkbox" data-col="dept" checked> Department</label>
                    <label><input type="checkbox" data-col="designation" checked> Designation</label>
                    <label><input type="checkbox" data-col="role" checked> Role</label>
                    <label><input type="checkbox" data-col="status" checked> Status</label>
                    <label><input type="checkbox" data-col="last_login" checked> Last Login</label>
                </div>
            </div>

            <div class="emp-view-toggle">
                <a href="?<?= qs(['view' => 'table']) ?>" class="<?= $viewMode === 'table' ? 'active' : '' ?>" title="Table"><i class="bi bi-table"></i></a>
                <a href="?<?= qs(['view' => 'grid']) ?>" class="<?= $viewMode === 'grid' ? 'active' : '' ?>" title="Grid"><i class="bi bi-grid-3x3-gap-fill"></i></a>
                <a href="?<?= qs(['view' => 'compact']) ?>" class="<?= $viewMode === 'compact' ? 'active' : '' ?>" title="Compact"><i class="bi bi-list-ul"></i></a>
            </div>
        </div>
    </form>

    <!-- ACTIVE FILTER CHIPS -->
    <?php if (!empty($activeChips)): ?>
    <div class="emp-chips">
        <span style="font-size:11.5px;font-weight:800;color:var(--emp-muted);align-self:center;margin-right:4px;">
            <i class="bi bi-funnel-fill"></i> Active:
        </span>
        <?php foreach ($activeChips as $c): ?>
            <span class="emp-chip">
                <?= e($c['label']) ?>
                <a href="?<?= $c['remove'] ?>" title="Remove filter">✕</a>
            </span>
        <?php endforeach; ?>
        <a href="employees.php" class="emp-chip" style="background:rgba(220,38,38,0.1);color:#dc2626;border-color:rgba(220,38,38,0.25);text-decoration:none;">
            <i class="bi bi-x-circle"></i> Clear All
        </a>
    </div>
    <?php endif; ?>

    <!-- CONTENT -->
    <?php if (empty($employees)): ?>
        <div class="emp-table-wrap">
            <div class="emp-empty">
                <i class="bi bi-people"></i>
                <h4>No employees found</h4>
                <p>Try adjusting filters or add a new employee</p>
                <?php if (can('employee.create')): ?>
                    <a href="employee-add.php" class="emp-tool-btn primary" style="display:inline-flex;margin-top:12px;">
                        <i class="bi bi-person-plus-fill"></i> Add Employee
                    </a>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($viewMode === 'table'): ?>

        <div class="emp-table-wrap">
            <div class="emp-table-scroll">
                <table class="emp-table" id="empTable">
                    <thead>
                        <tr>
                            <?php if (can('employee.delete')): ?>
                            <th style="width:36px;">
                                <input type="checkbox" class="emp-check" id="selectAllCheck">
                            </th>
                            <?php endif; ?>
                            <th style="width:36px;"></th>
                            <th>
                                <a href="?<?= qs(['sort' => 'name', 'dir' => ($sortBy==='name' && $sortDir==='ASC' ? 'DESC' : 'ASC')]) ?>"
                                   class="sort-link <?= $sortBy==='name'?'active':'' ?>">
                                    Employee
                                    <i class="bi bi-<?= $sortBy==='name' ? ($sortDir==='ASC'?'arrow-up':'arrow-down') : 'arrow-down-up' ?>"></i>
                                </a>
                            </th>
                            <?php if ($hasEmpCode): ?><th data-col="code">Code</th><?php endif; ?>
                            <?php if ($hasDeptId): ?><th data-col="dept">Department</th><?php endif; ?>
                            <?php if ($hasDesig): ?><th data-col="designation">Designation</th><?php endif; ?>
                            <?php if ($hasRoleId): ?><th data-col="role">Role</th><?php endif; ?>
                            <th data-col="status">Status</th>
                            <?php if ($hasLastLogin): ?><th data-col="last_login">Last Login</th><?php endif; ?>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="empTbody">
                    <?php foreach ($employees as $emp):
                        $uid = (int)$emp['id'];
                        $isSelf = $uid === $CURRENT_UID;
                    ?>
                        <tr data-id="<?= $uid ?>" tabindex="0">
                            <?php if (can('employee.delete')): ?>
                            <td>
                                <?php if (!$isSelf): ?>
                                <input type="checkbox" class="emp-check emp-row-check" value="<?= $uid ?>">
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <button type="button" class="emp-icon-btn star-btn" data-id="<?= $uid ?>"
                                        onclick="toggleStar(event, <?= $uid ?>)" title="Star">
                                    <i class="bi bi-star"></i>
                                </button>
                            </td>
                            <td>
                                <div class="emp-cell" onclick="openDrawer(<?= $uid ?>)">
                                    <img src="<?= e(get_avatar_url($emp['avatar'] ?? null, $emp['full_name'])) ?>"
                                         class="emp-avatar" alt="">
                                    <div>
                                        <div class="emp-name"><?= e($emp['full_name']) ?></div>
                                        <div class="emp-email">
                                            <?= e($emp['email']) ?>
                                            <span class="copy-btn" title="Copy email"
                                                  onclick="event.stopPropagation(); copyText('<?= e($emp['email']) ?>', 'Email copied')">
                                                <i class="bi bi-clipboard"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <?php if ($hasEmpCode): ?>
                            <td data-col="code">
                                <?php if (!empty($emp['employee_code'])): ?>
                                    <span class="emp-code" title="Click to copy"
                                          onclick="copyText('<?= e($emp['employee_code']) ?>', 'Code copied')">
                                        <?= e($emp['employee_code']) ?>
                                        <i class="bi bi-clipboard" style="font-size:9px;"></i>
                                    </span>
                                <?php else: ?><span style="color:#cbd5e1;">—</span><?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <?php if ($hasDeptId): ?>
                            <td data-col="dept"><small><?= e($emp['department_name'] ?? '—') ?></small></td>
                            <?php endif; ?>
                            <?php if ($hasDesig): ?>
                            <td data-col="designation"><small><?= e($emp['designation'] ?? '—') ?></small></td>
                            <?php endif; ?>
                            <?php if ($hasRoleId): ?>
                            <td data-col="role"><span class="emp-badge role"><?= e($emp['role_display'] ?? '—') ?></span></td>
                            <?php endif; ?>
                            <td data-col="status">
                                <?php if ($hasIsActive): ?>
                                    <span class="emp-badge <?= $emp['is_active'] ? 'active' : 'inactive' ?>">
                                        <i class="bi bi-<?= $emp['is_active'] ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                                        <?= $emp['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($hasIsVerified && empty($emp['is_email_verified'])): ?>
                                    <span class="emp-badge unverified"><i class="bi bi-shield-exclamation"></i></span>
                                <?php endif; ?>
                            </td>
                            <?php if ($hasLastLogin): ?>
                            <td data-col="last_login">
                                <small style="color:var(--emp-muted-2);">
                                    <?= !empty($emp['last_login_at']) ? (function_exists('time_ago') ? time_ago($emp['last_login_at']) : date('d M Y', strtotime($emp['last_login_at']))) : 'Never' ?>
                                </small>
                            </td>
                            <?php endif; ?>
                            <td class="text-end">
                                <div class="emp-actions">
                                    <button type="button" class="emp-icon-btn" title="Quick view"
                                            onclick="openDrawer(<?= $uid ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if (can('employee.edit')): ?>
                                        <a href="employee-edit.php?id=<?= $uid ?>" class="emp-icon-btn" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($hasIsActive): ?>
                                        <button type="button" class="emp-icon-btn <?= $emp['is_active'] ? '' : 'success' ?>"
                                                onclick="toggleStatus(<?= $uid ?>, <?= $emp['is_active'] ? 0 : 1 ?>)" 
                                                title="<?= $emp['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                            <i class="bi bi-<?= $emp['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                                        </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (can('employee.delete') && !$isSelf): ?>
                                        <button type="button" class="emp-icon-btn danger"
                                                onclick="deleteEmployee(<?= $uid ?>, '<?= e(addslashes($emp['full_name'])) ?>')"
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1 || $total > 0): ?>
            <div class="emp-pg">
                <div class="emp-pg-info">
                    Showing <?= min($offset + 1, $total) ?>–<?= min($offset + $perPage, $total) ?> of <?= number_format($total) ?>
                </div>
                <div class="emp-pg-controls">
                    <select onchange="location.href='?<?= qs(['per_page' => '__PP__', 'page' => 1]) ?>'.replace('__PP__', this.value)"
                            class="emp-select" style="padding:6px 10px;font-size:12px;">
                        <?php foreach ([10, 15, 25, 50, 100] as $n): ?>
                            <option value="<?= $n ?>" <?= $perPage==$n?'selected':'' ?>><?= $n ?> / page</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($totalPages > 1): ?>
                        <a href="?<?= qs(['page' => 1]) ?>" class="emp-pg-btn <?= $page==1?'disabled':'' ?>"><i class="bi bi-chevron-double-left"></i></a>
                        <a href="?<?= qs(['page' => max(1, $page - 1)]) ?>" class="emp-pg-btn <?= $page==1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
                        <?php
                        $start = max(1, $page - 2); $end = min($totalPages, $page + 2);
                        if ($start > 1): ?>
                            <a href="?<?= qs(['page' => 1]) ?>" class="emp-pg-btn">1</a>
                            <?php if ($start > 2): ?><span class="emp-pg-btn disabled">…</span><?php endif; ?>
                        <?php endif;
                        for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?<?= qs(['page' => $i]) ?>" class="emp-pg-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                        <?php endfor;
                        if ($end < $totalPages): ?>
                            <?php if ($end < $totalPages - 1): ?><span class="emp-pg-btn disabled">…</span><?php endif; ?>
                            <a href="?<?= qs(['page' => $totalPages]) ?>" class="emp-pg-btn"><?= $totalPages ?></a>
                        <?php endif; ?>
                        <a href="?<?= qs(['page' => min($totalPages, $page + 1)]) ?>" class="emp-pg-btn <?= $page==$totalPages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
                        <a href="?<?= qs(['page' => $totalPages]) ?>" class="emp-pg-btn <?= $page==$totalPages?'disabled':'' ?>"><i class="bi bi-chevron-double-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

    <?php elseif ($viewMode === 'grid'): ?>

        <div class="emp-grid">
            <?php foreach ($employees as $emp): $uid = (int)$emp['id']; ?>
                <div class="emp-card" data-id="<?= $uid ?>">
                    <button type="button" class="emp-card-star" data-id="<?= $uid ?>" onclick="toggleStar(event, <?= $uid ?>)" title="Star">
                        <i class="bi bi-star-fill"></i>
                    </button>
                    <img src="<?= e(get_avatar_url($emp['avatar'] ?? null, $emp['full_name'])) ?>"
                         class="emp-card-avatar" alt="" style="cursor:pointer;" onclick="openDrawer(<?= $uid ?>)">
                    <div class="emp-card-name">
                        <a href="#" onclick="event.preventDefault();openDrawer(<?= $uid ?>)"><?= e($emp['full_name']) ?></a>
                    </div>
                    <div class="emp-card-role"><?= e($emp['designation'] ?? $emp['role_display'] ?? '—') ?></div>
                    <div class="emp-card-badges">
                        <?php if ($hasIsActive): ?>
                            <span class="emp-badge <?= $emp['is_active'] ? 'active' : 'inactive' ?>" style="font-size:10px;">
                                <?= $emp['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($hasDeptId && !empty($emp['department_name'])): ?>
                            <span class="emp-badge dept" style="font-size:10px;"><?= e($emp['department_name']) ?></span>
                        <?php endif; ?>
                        <?php if ($hasEmpCode && !empty($emp['employee_code'])): ?>
                            <span class="emp-code" style="font-size:10px;"><?= e($emp['employee_code']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="emp-card-actions">
                        <a href="employee-profile.php?id=<?= $uid ?>" class="emp-icon-btn" title="View"><i class="bi bi-eye"></i></a>
                        <?php if (can('employee.edit')): ?>
                            <a href="employee-edit.php?id=<?= $uid ?>" class="emp-icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                        <?php if (can('employee.delete') && $uid !== $CURRENT_UID): ?>
                            <button type="button" class="emp-icon-btn danger"
                                    onclick="deleteEmployee(<?= $uid ?>, '<?= e(addslashes($emp['full_name'])) ?>')" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="emp-pg" style="background:var(--emp-card);border-radius:14px;border:1px solid var(--emp-border);margin-top:14px;">
            <div class="emp-pg-info">Page <?= $page ?> of <?= $totalPages ?></div>
            <div class="emp-pg-controls">
                <a href="?<?= qs(['page' => max(1, $page - 1)]) ?>" class="emp-pg-btn <?= $page==1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i> Prev</a>
                <a href="?<?= qs(['page' => min($totalPages, $page + 1)]) ?>" class="emp-pg-btn <?= $page==$totalPages?'disabled':'' ?>">Next <i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
        <?php endif; ?>

    <?php else: ?>

        <div class="emp-table-wrap">
            <?php foreach ($employees as $emp): $uid = (int)$emp['id']; ?>
                <div class="emp-compact-row" data-id="<?= $uid ?>" tabindex="0">
                    <button type="button" class="emp-icon-btn star-btn" data-id="<?= $uid ?>" onclick="toggleStar(event, <?= $uid ?>)" title="Star" style="width:26px;height:26px;font-size:11px;">
                        <i class="bi bi-star"></i>
                    </button>
                    <img src="<?= e(get_avatar_url($emp['avatar'] ?? null, $emp['full_name'])) ?>"
                         class="emp-avatar" style="width:34px;height:34px;cursor:pointer;" onclick="openDrawer(<?= $uid ?>)">
                    <div class="emp-compact-name" style="cursor:pointer;" onclick="openDrawer(<?= $uid ?>)"><?= e($emp['full_name']) ?></div>
                    <?php if ($hasEmpCode && !empty($emp['employee_code'])): ?>
                        <span class="emp-code" style="font-size:10px;"><?= e($emp['employee_code']) ?></span>
                    <?php endif; ?>
                    <div class="emp-compact-meta">
                        <?= e($emp['designation'] ?? '—') ?><?php if (!empty($emp['department_name'])): ?> • <?= e($emp['department_name']) ?><?php endif; ?>
                    </div>
                    <?php if ($hasIsActive): ?>
                        <span class="emp-badge <?= $emp['is_active'] ? 'active' : 'inactive' ?>" style="font-size:10px;">
                            <?= $emp['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    <?php endif; ?>
                    <div class="emp-actions">
                        <button type="button" class="emp-icon-btn" onclick="openDrawer(<?= $uid ?>)" title="Quick view"><i class="bi bi-eye"></i></button>
                        <?php if (can('employee.edit')): ?>
                            <a href="employee-edit.php?id=<?= $uid ?>" class="emp-icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>
            <div class="emp-pg">
                <div class="emp-pg-info">Page <?= $page ?> of <?= $totalPages ?></div>
                <div class="emp-pg-controls">
                    <a href="?<?= qs(['page' => max(1, $page - 1)]) ?>" class="emp-pg-btn <?= $page==1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i> Prev</a>
                    <a href="?<?= qs(['page' => min($totalPages, $page + 1)]) ?>" class="emp-pg-btn <?= $page==$totalPages?'disabled':'' ?>">Next <i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     EMPLOYEE DRAWER
     ============================================================ -->
<div class="emp-drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>
<div class="emp-drawer" id="empDrawer">
    <div class="emp-drawer-head">
        <button type="button" class="emp-drawer-close" onclick="closeDrawer()"><i class="bi bi-x-lg"></i></button>
        <div class="emp-drawer-head-inner">
            <img src="" alt="" class="emp-drawer-avatar" id="dAvatar">
            <h3 class="emp-drawer-name" id="dName">—</h3>
            <div class="emp-drawer-role" id="dRole">—</div>
        </div>
    </div>
    <div class="emp-drawer-body">
        <div class="emp-drawer-badges" id="dBadges"></div>
        <div class="emp-drawer-section-title"><i class="bi bi-person-lines-fill"></i> Contact</div>
        <div id="dContact"></div>
        <div class="emp-drawer-section-title" style="margin-top:18px;"><i class="bi bi-briefcase-fill"></i> Work</div>
        <div id="dWork"></div>
        <div class="emp-drawer-actions" id="dActions"></div>
    </div>
</div>

<!-- BULK BAR -->
<?php if (can('employee.delete') && !empty($employees)): ?>
<div class="emp-bulk-bar" id="bulkBar">
    <span class="emp-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:12.5px;">selected</span>
    <span style="opacity:0.5;">|</span>
    <?php if (can('employee.edit')): ?>
    <button type="button" class="emp-bulk-btn success" onclick="bulkStatus('activate')"><i class="bi bi-play-circle"></i> Activate</button>
    <button type="button" class="emp-bulk-btn warning" onclick="bulkStatus('deactivate')"><i class="bi bi-pause-circle"></i> Deactivate</button>
    <?php endif; ?>
    <button type="button" class="emp-bulk-btn" onclick="exportSelected()"><i class="bi bi-download"></i> Export</button>
    <?php if (can('employee.delete')): ?>
    <button type="button" class="emp-bulk-btn danger" onclick="bulkDelete()"><i class="bi bi-trash"></i> Delete</button>
    <?php endif; ?>
    <button type="button" class="emp-bulk-btn" onclick="clearSelection()"><i class="bi bi-x-lg"></i></button>
</div>

<form method="POST" id="bulkForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" id="bulkFormAction" value="bulk_delete">
    <div id="bulkFormIds"></div>
</form>

<form method="POST" id="exportForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="export_selected">
    <div id="exportFormIds"></div>
</form>
<?php endif; ?>

<div class="emp-toast" id="empToast"></div>

<script>
/* ============================================================
   EMPLOYEES v4 SCRIPT
   ============================================================ */

const DRAWER_DATA = <?= json_encode($drawerData) ?>;
const STAR_KEY = 'emp_stars_v1';
let starredIds = new Set(JSON.parse(localStorage.getItem(STAR_KEY) || '[]'));

/* Toast */
function empToast(msg) {
    const t = document.getElementById('empToast');
    t.className = 'emp-toast show';
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* Copy */
function copyText(txt, label) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(txt).then(() => empToast('📋 ' + (label || 'Copied')));
    } else {
        const ta = document.createElement('textarea');
        ta.value = txt; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
        empToast('📋 ' + (label || 'Copied'));
    }
}

/* ============================================================
   STAR / FAVORITES
   ============================================================ */
function toggleStar(e, id) {
    e.stopPropagation();
    if (starredIds.has(id)) starredIds.delete(id);
    else starredIds.add(id);
    localStorage.setItem(STAR_KEY, JSON.stringify([...starredIds]));
    applyStars();
    empToast(starredIds.has(id) ? '⭐ Starred' : 'Removed from starred');
}
function applyStars() {
    document.querySelectorAll('.star-btn').forEach(b => {
        const id = parseInt(b.dataset.id);
        const on = starredIds.has(id);
        b.classList.toggle('star-on', on);
        b.querySelector('i').className = on ? 'bi bi-star-fill' : 'bi bi-star';
    });
    document.querySelectorAll('.emp-card').forEach(c => {
        c.classList.toggle('starred', starredIds.has(parseInt(c.dataset.id)));
    });
    document.querySelectorAll('.emp-compact-row').forEach(r => {
        r.classList.toggle('starred', starredIds.has(parseInt(r.dataset.id)));
    });
    document.querySelectorAll('#empTbody tr').forEach(r => {
        r.classList.toggle('starred', starredIds.has(parseInt(r.dataset.id)));
    });
}

/* ============================================================
   DRAWER
   ============================================================ */
function openDrawer(id) {
    const d = DRAWER_DATA[id];
    if (!d) return;

    document.getElementById('dAvatar').src = d.avatar;
    document.getElementById('dName').textContent = d.name;
    document.getElementById('dRole').textContent = d.designation || d.role || '—';

    let badges = '';
    if (d.is_active) badges += `<span class="emp-badge active" style="background:rgba(255,255,255,0.25);color:#fff;"><i class="bi bi-check-circle-fill"></i> Active</span>`;
    else badges += `<span class="emp-badge inactive" style="background:rgba(220,38,38,0.4);color:#fff;"><i class="bi bi-x-circle-fill"></i> Inactive</span>`;
    if (d.is_verified) badges += `<span class="emp-badge verified" style="background:rgba(255,255,255,0.25);color:#fff;"><i class="bi bi-shield-check"></i> Verified</span>`;
    else badges += `<span class="emp-badge unverified" style="background:rgba(245,158,11,0.5);color:#fff;"><i class="bi bi-shield-exclamation"></i> Unverified</span>`;
    document.getElementById('dBadges').innerHTML = badges;

    document.getElementById('dContact').innerHTML = `
        <div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-envelope-fill"></i> Email</span>
            <span class="emp-drawer-row-val copyable" onclick="copyText('${d.email}', 'Email copied')">
                ${escapeHtml(d.email)} <i class="bi bi-clipboard"></i>
            </span>
        </div>
        ${d.phone ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-telephone-fill"></i> Phone</span>
            <span class="emp-drawer-row-val copyable" onclick="copyText('${d.phone}', 'Phone copied')">
                ${escapeHtml(d.phone)} <i class="bi bi-clipboard"></i>
            </span>
        </div>` : ''}
        ${d.location ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-geo-alt-fill"></i> Location</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.location)}</span>
        </div>` : ''}
    `;

    document.getElementById('dWork').innerHTML = `
        ${d.code ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-hash"></i> Code</span>
            <span class="emp-drawer-row-val copyable" onclick="copyText('${d.code}', 'Code copied')">
                ${escapeHtml(d.code)} <i class="bi bi-clipboard"></i>
            </span>
        </div>` : ''}
        ${d.department ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-building"></i> Department</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.department)}</span>
        </div>` : ''}
        ${d.designation ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-briefcase"></i> Designation</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.designation)}</span>
        </div>` : ''}
        ${d.role ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-person-badge"></i> Role</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.role)}</span>
        </div>` : ''}
        ${d.manager ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-person-up"></i> Manager</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.manager)}</span>
        </div>` : ''}
        ${d.last_login ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-clock-history"></i> Last Login</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.last_login)}</span>
        </div>` : ''}
        ${d.joined ? `<div class="emp-drawer-row">
            <span class="emp-drawer-row-lbl"><i class="bi bi-calendar-plus"></i> Joined</span>
            <span class="emp-drawer-row-val">${escapeHtml(d.joined.substring(0,10))}</span>
        </div>` : ''}
    `;

    let actions = '';
    actions += `<a href="${d.profile_url}" class="emp-drawer-btn primary full"><i class="bi bi-person-badge"></i> View Full Profile</a>`;
    actions += `<a href="${d.edit_url}" class="emp-drawer-btn"><i class="bi bi-pencil"></i> Edit</a>`;
    actions += `<button type="button" class="emp-drawer-btn" onclick="copyText('${d.email}', 'Email copied')"><i class="bi bi-envelope"></i> Copy Email</button>`;
    actions += `<button type="button" class="emp-drawer-btn full" onclick="jumpToRow(${id})"><i class="bi bi-arrow-right-square"></i> Show in list</button>`;
    document.getElementById('dActions').innerHTML = actions;

    document.getElementById('drawerOverlay').classList.add('show');
    document.getElementById('empDrawer').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeDrawer() {
    document.getElementById('drawerOverlay').classList.remove('show');
    document.getElementById('empDrawer').classList.remove('show');
    document.body.style.overflow = '';
}
function jumpToRow(id) {
    closeDrawer();
    setTimeout(() => {
        const row = document.querySelector(`#empTbody tr[data-id="${id}"]`) || document.querySelector(`.emp-card[data-id="${id}"]`);
        if (row) {
            row.scrollIntoView({behavior:'smooth', block:'center'});
            row.style.transition = 'background 0.5s';
            row.style.background = 'rgba(37,99,235,0.18)';
            setTimeout(() => row.style.background = '', 2000);
        }
    }, 400);
}
function escapeHtml(s) {
    return String(s||'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* ============================================================
   DELETE / STATUS
   ============================================================ */
function deleteEmployee(id, name) {
    if (!confirm(`Delete employee "${name}"?\n\nThis action cannot be undone.`)) return;
    const form = document.createElement('form');
    form.method = 'POST'; form.style.display = 'none';
    form.innerHTML = `<input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="bulk_delete">
        <input type="hidden" name="ids[]" value="${id}">`;
    document.body.appendChild(form); form.submit();
}
function toggleStatus(id, newVal) {
    const form = document.createElement('form');
    form.method = 'POST'; form.style.display = 'none';
    form.innerHTML = `<input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="id" value="${id}">`;
    document.body.appendChild(form); form.submit();
}

/* ============================================================
   BULK
   ============================================================ */
const bulkBar = document.getElementById('bulkBar');
const bulkCount = document.getElementById('bulkCount');
const selectAllCheck = document.getElementById('selectAllCheck');

function getSelected() {
    return Array.from(document.querySelectorAll('.emp-row-check:checked')).map(cb => cb.value);
}
function updateBulkBar() {
    if (!bulkBar) return;
    const selected = getSelected();
    bulkCount.textContent = selected.length;
    bulkBar.classList.toggle('show', selected.length > 0);
    if (selectAllCheck) {
        const total = document.querySelectorAll('.emp-row-check').length;
        selectAllCheck.checked = selected.length === total && total > 0;
        selectAllCheck.indeterminate = selected.length > 0 && selected.length < total;
    }
}
selectAllCheck?.addEventListener('change', function() {
    document.querySelectorAll('.emp-row-check').forEach(cb => cb.checked = this.checked);
    updateBulkBar();
});
document.querySelectorAll('.emp-row-check').forEach(cb => cb.addEventListener('change', updateBulkBar));

function clearSelection() {
    document.querySelectorAll('.emp-row-check').forEach(cb => cb.checked = false);
    if (selectAllCheck) selectAllCheck.checked = false;
    updateBulkBar();
}

function bulkDelete() {
    const ids = getSelected();
    if (!ids.length) return;
    if (!confirm(`Delete ${ids.length} employee(s)?\n\nThis action cannot be undone.`)) return;
    submitBulk('bulk_delete', ids);
}
function bulkStatus(mode) {
    const ids = getSelected();
    if (!ids.length) return;
    const action = mode === 'activate' ? 'bulk_activate' : 'bulk_deactivate';
    if (!confirm(`${mode === 'activate' ? 'Activate' : 'Deactivate'} ${ids.length} employee(s)?`)) return;
    submitBulk(action, ids);
}
function exportSelected() {
    const ids = getSelected();
    if (!ids.length) { empToast('❌ No rows selected'); return; }
    const container = document.getElementById('exportFormIds');
    container.innerHTML = '';
    ids.forEach(id => {
        const i = document.createElement('input');
        i.type='hidden'; i.name='ids[]'; i.value=id;
        container.appendChild(i);
    });
    document.getElementById('exportForm').submit();
}
function submitBulk(action, ids) {
    document.getElementById('bulkFormAction').value = action;
    const container = document.getElementById('bulkFormIds');
    container.innerHTML = '';
    ids.forEach(id => {
        const i = document.createElement('input');
        i.type='hidden'; i.name='ids[]'; i.value=id;
        container.appendChild(i);
    });
    document.getElementById('bulkForm').submit();
}

/* ============================================================
   SEARCH + KEYBOARD
   ============================================================ */
(function() {
    const input = document.getElementById('empSearch');
    const form = document.getElementById('empFilterForm');
    if (!input || !form) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 600);
    });
})();

let kbRowIdx = -1;
document.addEventListener('keydown', function(e) {
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) {
        if (e.key === 'Escape') e.target.blur();
        return;
    }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey) {
        e.preventDefault(); document.getElementById('empSearch')?.focus(); return;
    }
    if (e.key === 'Escape') { closeDrawer(); clearSelection(); return; }

    const rows = Array.from(document.querySelectorAll('#empTbody tr'));
    if (!rows.length) return;

    if (e.key === 'j' || e.key === 'ArrowDown') {
        e.preventDefault();
        kbRowIdx = Math.min(rows.length - 1, kbRowIdx + 1);
        focusRow(rows);
    } else if (e.key === 'k' || e.key === 'ArrowUp') {
        e.preventDefault();
        kbRowIdx = Math.max(0, kbRowIdx - 1);
        focusRow(rows);
    } else if (e.key === 'Enter' && kbRowIdx >= 0) {
        e.preventDefault();
        const id = parseInt(rows[kbRowIdx].dataset.id);
        if (id) openDrawer(id);
    }
});
function focusRow(rows) {
    rows.forEach(r => r.classList.remove('kb-focus'));
    const r = rows[kbRowIdx];
    if (r) {
        r.classList.add('kb-focus');
        r.scrollIntoView({block:'nearest', behavior:'smooth'});
    }
}

/* ============================================================
   COLUMN VISIBILITY
   ============================================================ */
const COL_KEY = 'emp_cols_v1';
function toggleColMenu(e) {
    e.stopPropagation();
    document.getElementById('colMenu').classList.toggle('show');
}
document.addEventListener('click', () => {
    document.getElementById('colMenu')?.classList.remove('show');
});
(function applyCols() {
    const saved = JSON.parse(localStorage.getItem(COL_KEY) || '{}');
    document.querySelectorAll('#colMenu input[data-col]').forEach(cb => {
        const col = cb.dataset.col;
        if (col in saved) cb.checked = saved[col];
        cb.addEventListener('change', () => {
            const cur = JSON.parse(localStorage.getItem(COL_KEY) || '{}');
            cur[col] = cb.checked;
            localStorage.setItem(COL_KEY, JSON.stringify(cur));
            applyColVisibility();
        });
    });
    applyColVisibility();
})();
function applyColVisibility() {
    const saved = JSON.parse(localStorage.getItem(COL_KEY) || '{}');
    document.querySelectorAll('[data-col]').forEach(el => {
        const col = el.dataset.col;
        if (col in saved) el.style.display = saved[col] ? '' : 'none';
    });
}

/* ============================================================
   DENSITY
   ============================================================ */
const DEN_KEY = 'emp_density_v1';
(function initDensity() {
    const saved = localStorage.getItem(DEN_KEY) || 'comfortable';
    const sel = document.getElementById('densitySelect');
    if (sel) sel.value = saved;
    applyDensity(saved);
})();
function setDensity(mode) {
    localStorage.setItem(DEN_KEY, mode);
    applyDensity(mode);
}
function applyDensity(mode) {
    const t = document.getElementById('empTable');
    if (!t) return;
    t.classList.remove('density-compact', 'density-dense');
    if (mode === 'compact') t.classList.add('density-compact');
    if (mode === 'dense') t.classList.add('density-dense');
}

/* ============================================================
   FILTER PRESETS
   ============================================================ */
const PRESET_KEY = 'emp_presets_v1';
function getPresets() { return JSON.parse(localStorage.getItem(PRESET_KEY) || '[]'); }
function setPresets(p) { localStorage.setItem(PRESET_KEY, JSON.stringify(p)); }
function savePreset() {
    const name = prompt('Preset name:', 'My Filter');
    if (!name) return;
    const qs = location.search.replace(/^\?/, '');
    const p = getPresets();
    p.push({ name, qs: qs + (qs ? '&' : '') + 'page=1' });
    setPresets(p);
    updatePresetCount();
    empToast('💾 Preset saved');
}
function openPresets() {
    const p = getPresets();
    if (!p.length) { empToast('No presets saved'); return; }
    const opts = p.map((x, i) => `${i + 1}. ${x.name}`).join('\n');
    const choice = prompt(`Saved presets:\n\n${opts}\n\nEnter number to load (or "d" to delete all):`, '1');
    if (!choice) return;
    if (choice.toLowerCase() === 'd') {
        if (confirm('Delete all presets?')) { setPresets([]); updatePresetCount(); empToast('🗑️ Cleared'); }
        return;
    }
    const idx = parseInt(choice) - 1;
    if (p[idx]) location.href = '?' + p[idx].qs;
}
function updatePresetCount() {
    const c = getPresets().length;
    const el = document.getElementById('presetCount');
    if (el) {
        el.textContent = c;
        el.style.display = c > 0 ? '' : 'none';
    }
}
updatePresetCount();

/* ============================================================
   XLSX EXPORT
   ============================================================ */
function exportXlsx() {
    if (typeof XLSX === 'undefined') { empToast('⏳ Excel library loading...'); return; }
    const table = document.getElementById('empTable');
    if (!table) { empToast('❌ Table view only'); return; }
    const clone = table.cloneNode(true);
    // Remove action column & checkboxes
    clone.querySelectorAll('tbody tr').forEach(tr => {
        tr.querySelectorAll('td:last-child, td:first-child').forEach(td => td.remove());
    });
    clone.querySelectorAll('thead tr').forEach(tr => {
        tr.querySelectorAll('th:last-child, th:first-child').forEach(th => th.remove());
    });
    const wb = XLSX.utils.table_to_book(clone, { sheet: 'Employees' });
    XLSX.writeFile(wb, `employees_<?= date('Y-m-d') ?>.xlsx`);
    empToast('✅ Excel downloaded');
}

/* Init */
applyStars();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
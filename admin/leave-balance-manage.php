<?php
/**
 * Leave Balance Manager v1.0 — All Employees
 * - Matrix view: Employees × Leave Types
 * - Add / Edit balance per employee
 * - Bulk initialize for all employees
 * - CSV import / export
 * - Filters: year, department, leave type
 * - Column-safe + modern UI
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('leave.approve');

$userId = (int)$_SESSION['user_id'];
$currentYear = (int)date('Y');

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
$lbCols = getTableColumns($pdo, 'leave_balance');
$ltCols = getTableColumns($pdo, 'leave_types');
$uCols  = getTableColumns($pdo, 'users');
function hc($cols, $n) { return isset($cols[$n]); }

$hasAllocated  = hc($lbCols, 'allocated');
$hasUsed       = hc($lbCols, 'used');
$hasPending    = hc($lbCols, 'pending');
$hasBalance    = hc($lbCols, 'balance');

$hasLeaveColor = hc($ltCols, 'color');
$hasLeaveCode  = hc($ltCols, 'code');
$hasDaysYear   = hc($ltCols, 'days_per_year');

$hasManagerId  = hc($uCols, 'manager_id');
$hasDeptId     = hc($uCols, 'department_id');
$hasEmpCode    = hc($uCols, 'employee_code');
$hasIsActive   = hc($uCols, 'is_active');

$hasBalanceTable = tableExists($pdo, 'leave_balance');
$hasTypesTable   = tableExists($pdo, 'leave_types');

if (!$hasBalanceTable) {
    die('<div style="padding:40px;text-align:center;font-family:Arial;">
        <h2 style="color:#dc2626;">⚠️ Missing Table</h2>
        <p>The <code>leave_balance</code> table does not exist. Please create it first.</p>
        </div>');
}

// ============================================================
// HANDLE: Save Balance (Add / Edit)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_balance') {
    verify_csrf();

    $targetUserId   = (int)($_POST['user_id'] ?? 0);
    $leaveTypeId    = (int)($_POST['leave_type_id'] ?? 0);
    $year           = (int)($_POST['year'] ?? $currentYear);
    $allocated      = (float)($_POST['allocated'] ?? 0);
    $used           = (float)($_POST['used'] ?? 0);
    $pending        = (float)($_POST['pending'] ?? 0);
    $balance        = (float)($_POST['balance'] ?? ($allocated - $used - $pending));

    if (!$targetUserId || !$leaveTypeId) {
        flash_error('Invalid user or leave type');
        redirect('leave-balance-manage.php?' . http_build_query($_GET));
    }

    try {
        // Check existing
        $chk = $pdo->prepare("SELECT id FROM leave_balance WHERE user_id = ? AND leave_type_id = ? AND year = ?");
        $chk->execute([$targetUserId, $leaveTypeId, $year]);
        $existing = $chk->fetchColumn();

        if ($existing) {
            // Update
            $fields = [];
            $params = [];
            if ($hasAllocated) { $fields[] = 'allocated = ?'; $params[] = $allocated; }
            if ($hasUsed)      { $fields[] = 'used = ?';      $params[] = $used; }
            if ($hasPending)   { $fields[] = 'pending = ?';   $params[] = $pending; }
            if ($hasBalance)   { $fields[] = 'balance = ?';   $params[] = $balance; }
            $params[] = $existing;

            if (!empty($fields)) {
                $pdo->prepare("UPDATE leave_balance SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
            }

            if (function_exists('log_audit')) {
                log_audit('update', 'leave_balance', $existing, null, null, null,
                    "Updated balance for user $targetUserId / type $leaveTypeId / year $year");
            }

            flash_success('✅ Balance updated');
        } else {
            // Insert
            $fields = ['user_id', 'leave_type_id', 'year'];
            $vals   = [$targetUserId, $leaveTypeId, $year];
            $ph     = ['?','?','?'];

            if ($hasAllocated) { $fields[] = 'allocated'; $vals[] = $allocated; $ph[] = '?'; }
            if ($hasUsed)      { $fields[] = 'used';      $vals[] = $used;      $ph[] = '?'; }
            if ($hasPending)   { $fields[] = 'pending';   $vals[] = $pending;   $ph[] = '?'; }
            if ($hasBalance)   { $fields[] = 'balance';   $vals[] = $balance;   $ph[] = '?'; }

            $pdo->prepare("INSERT INTO leave_balance (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")")
                ->execute($vals);

            if (function_exists('log_audit')) {
                log_audit('create', 'leave_balance', null, null, null, null,
                    "Created balance for user $targetUserId / type $leaveTypeId / year $year");
            }

            flash_success('✅ Balance created');
        }
    } catch (Exception $e) {
        flash_error('Failed: ' . $e->getMessage());
    }

    redirect('leave-balance-manage.php?' . http_build_query($_GET));
}

// ============================================================
// HANDLE: Delete Balance
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_balance') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if ($id) {
        try {
            $pdo->prepare("DELETE FROM leave_balance WHERE id = ?")->execute([$id]);
            if (function_exists('log_audit')) {
                log_audit('delete', 'leave_balance', $id, null, null, null, 'Deleted balance');
            }
            flash_success('✅ Balance deleted');
        } catch (Exception $e) {
            flash_error('Failed: ' . $e->getMessage());
        }
    }
    redirect('leave-balance-manage.php?' . http_build_query($_GET));
}

// ============================================================
// HANDLE: Bulk Initialize for All Employees
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_init') {
    verify_csrf();
    $year = (int)($_POST['year'] ?? $currentYear);
    $overwrite = isset($_POST['overwrite']);

    try {
        // Fetch all active employees
        $empWhere = ["deleted_at IS NULL"];
        if ($hasIsActive) $empWhere[] = "is_active = 1";
        $employees = $pdo->query("SELECT id FROM users WHERE " . implode(' AND ', $empWhere))->fetchAll(PDO::FETCH_COLUMN);

        // Fetch all leave types
        $types = [];
        if ($hasTypesTable) {
            $types = $pdo->query("SELECT * FROM leave_types")->fetchAll();
        }

        if (empty($employees) || empty($types)) {
            flash_error('No employees or leave types found');
            redirect('leave-balance-manage.php?' . http_build_query($_GET));
        }

        $pdo->beginTransaction();
        $created = 0; $skipped = 0;

        foreach ($employees as $empId) {
            foreach ($types as $t) {
                // Check exists
                $chk = $pdo->prepare("SELECT id FROM leave_balance WHERE user_id = ? AND leave_type_id = ? AND year = ?");
                $chk->execute([$empId, $t['id'], $year]);
                $exists = $chk->fetchColumn();

                if ($exists && !$overwrite) { $skipped++; continue; }

                $allocated = (float)($t['days_per_year'] ?? 0);
                $used = 0; $pending = 0; $balance = $allocated;

                $fields = ['user_id', 'leave_type_id', 'year'];
                $vals   = [$empId, $t['id'], $year];
                $ph     = ['?','?','?'];
                if ($hasAllocated) { $fields[] = 'allocated'; $vals[] = $allocated; $ph[] = '?'; }
                if ($hasUsed)      { $fields[] = 'used';      $vals[] = $used;      $ph[] = '?'; }
                if ($hasPending)   { $fields[] = 'pending';   $vals[] = $pending;   $ph[] = '?'; }
                if ($hasBalance)   { $fields[] = 'balance';   $vals[] = $balance;   $ph[] = '?'; }

                if ($exists && $overwrite) {
                    // Only update allocated & balance
                    $updFields = [];
                    $updParams = [];
                    if ($hasAllocated) { $updFields[] = 'allocated = ?'; $updParams[] = $allocated; }
                    if ($hasBalance)   { $updFields[] = 'balance = ?';   $updParams[] = $balance; }
                    $updParams[] = $exists;
                    if (!empty($updFields)) {
                        $pdo->prepare("UPDATE leave_balance SET " . implode(', ', $updFields) . " WHERE id = ?")
                            ->execute($updParams);
                    }
                } else {
                    $pdo->prepare("INSERT INTO leave_balance (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")")
                        ->execute($vals);
                    $created++;
                }
            }
        }

        $pdo->commit();

        if (function_exists('log_audit')) {
            log_audit('bulk_init', 'leave_balance', null, null, null, null,
                "Initialized for $year: created $created, skipped $skipped");
        }

        flash_success("✅ Bulk init complete — Created: $created, Skipped: $skipped");

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Bulk init failed: ' . $e->getMessage());
    }

    redirect('leave-balance-manage.php?' . http_build_query($_GET));
}

// ============================================================
// FILTERS
// ============================================================
$year    = max(2000, min(2100, (int)($_GET['year'] ?? $currentYear)));
$deptF   = (int)($_GET['dept'] ?? 0);
$search  = trim($_GET['q'] ?? '');
$view    = $_GET['view'] ?? 'matrix'; // matrix | list
if (!in_array($view, ['matrix', 'list'])) $view = 'matrix';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// ============================================================
// FETCH LEAVE TYPES
// ============================================================
$leaveTypes = [];
if ($hasTypesTable) {
    try {
        $leaveTypes = $pdo->query("SELECT * FROM leave_types ORDER BY id")->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// FETCH EMPLOYEES + BALANCES
// ============================================================
$where = ["u.deleted_at IS NULL"];
$params = [];
if ($hasIsActive) $where[] = "u.is_active = 1";
if ($deptF && $hasDeptId) { $where[] = "u.department_id = ?"; $params[] = $deptF; }
if ($search) {
    $searchCols = ["u.full_name LIKE ?", "u.email LIKE ?"];
    $s = "%$search%";
    array_push($params, $s, $s);
    if ($hasEmpCode) { $searchCols[] = "u.employee_code LIKE ?"; $params[] = $s; }
    $where[] = "(" . implode(' OR ', $searchCols) . ")";
}
$whereClause = implode(' AND ', $where);

// Count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// Fetch employees
$sql = "SELECT u.id, u.full_name, u.avatar";
if ($hasEmpCode) $sql .= ", u.employee_code";
if (hc($uCols, 'designation')) $sql .= ", u.designation";
if ($hasDeptId) $sql .= ", d.name AS dept_name";
$sql .= " FROM users u";
if ($hasDeptId) $sql .= " LEFT JOIN departments d ON u.department_id = d.id";
$sql .= " WHERE $whereClause ORDER BY u.full_name LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

// Fetch all balances for these employees (for current year)
$balanceMap = []; // [user_id][leave_type_id] = row
if (!empty($employees)) {
    $ids = array_column($employees, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT * FROM leave_balance WHERE user_id IN ($ph) AND year = ?");
        $stmt->execute(array_merge($ids, [$year]));
        foreach ($stmt->fetchAll() as $b) {
            $balanceMap[(int)$b['user_id']][(int)$b['leave_type_id']] = $b;
        }
    } catch (Exception $e) {}
}

// ============================================================
// STATS
// ============================================================
$stats = [
    'total_employees' => $total,
    'leave_types' => count($leaveTypes),
    'balances_filled' => 0,
    'balances_missing' => 0,
    'total_allocated' => 0,
    'total_used' => 0,
];

foreach ($employees as $e) {
    foreach ($leaveTypes as $t) {
        $b = $balanceMap[$e['id']][$t['id']] ?? null;
        if ($b) {
            $stats['balances_filled']++;
            $stats['total_allocated'] += (float)($b['allocated'] ?? 0);
            $stats['total_used'] += (float)($b['used'] ?? 0);
        } else {
            $stats['balances_missing']++;
        }
    }
}

// ============================================================
// LOOKUPS
// ============================================================
$departments = $hasDeptId
    ? $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll()
    : [];

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leave_balance_all_' . $year . '.csv"');

    // Fetch ALL matching employees (no pagination)
    $sqlAll = str_replace("LIMIT $perPage OFFSET $offset", "", $sql);
    $stmtAll = $pdo->prepare($sqlAll);
    $stmtAll->execute($params);
    $allEmps = $stmtAll->fetchAll();

    // Fetch all balances
    $allBalances = [];
    if (!empty($allEmps)) {
        $ids = array_column($allEmps, 'id');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmtB = $pdo->prepare("SELECT * FROM leave_balance WHERE user_id IN ($ph) AND year = ?");
        $stmtB->execute(array_merge($ids, [$year]));
        foreach ($stmtB->fetchAll() as $b) {
            $allBalances[(int)$b['user_id']][(int)$b['leave_type_id']] = $b;
        }
    }

    $out = fopen('php://output', 'w');
    // Header
    $header = ['Employee Code', 'Name', 'Department'];
    foreach ($leaveTypes as $t) {
        $header[] = ($t['code'] ?? $t['name']) . ' Allocated';
        $header[] = ($t['code'] ?? $t['name']) . ' Used';
        $header[] = ($t['code'] ?? $t['name']) . ' Pending';
        $header[] = ($t['code'] ?? $t['name']) . ' Balance';
    }
    fputcsv($out, $header);

    foreach ($allEmps as $e) {
        $row = [$e['employee_code'] ?? '', $e['full_name'], $e['dept_name'] ?? ''];
        foreach ($leaveTypes as $t) {
            $b = $allBalances[$e['id']][$t['id']] ?? null;
            $row[] = $b ? (float)($b['allocated'] ?? 0) : 0;
            $row[] = $b ? (float)($b['used'] ?? 0) : 0;
            $row[] = $b ? (float)($b['pending'] ?? 0) : 0;
            $row[] = $b ? (float)($b['balance'] ?? 0) : 0;
        }
        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leave-balance-manage.css">

<div class="lbm-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="lbm-hero">
        <div class="lbm-hero-inner">
            <div>
                <h1>💼 Leave Balance Manager</h1>
                <p>View, add, and edit leave balances for all employees</p>
            </div>
            <div class="lbm-hero-actions">
                <select class="lbm-year-select" onchange="location.href='?year='+this.value">
                    <?php for ($y = date('Y') + 1; $y >= date('Y') - 5; $y--): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>>Year: <?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <form method="POST" style="display:inline;" onsubmit="return confirmBulkInit()">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="bulk_init">
                    <input type="hidden" name="year" value="<?= $year ?>">
                    <button type="submit" class="lbm-hero-btn">
                        <i class="bi bi-magic"></i> Bulk Initialize
                    </button>
                </form>
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="lbm-hero-btn">
                    <i class="bi bi-download"></i> Export CSV
                </a>
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="lbm-kpi-grid">
        <div class="lbm-kpi" style="--c:#2563EB;--bg:#eff6ff;">
            <div class="lbm-kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['total_employees']) ?></div>
            <div class="lbm-kpi-lbl">Employees</div>
        </div>
        <div class="lbm-kpi" style="--c:#8b5cf6;--bg:#ede9fe;">
            <div class="lbm-kpi-icon"><i class="bi bi-bookmark-fill"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['leave_types']) ?></div>
            <div class="lbm-kpi-lbl">Leave Types</div>
        </div>
        <div class="lbm-kpi" style="--c:#10b981;--bg:#d1fae5;">
            <div class="lbm-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['balances_filled']) ?></div>
            <div class="lbm-kpi-lbl">Balances Filled</div>
        </div>
        <div class="lbm-kpi" style="--c:#dc2626;--bg:#fee2e2;">
            <div class="lbm-kpi-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['balances_missing']) ?></div>
            <div class="lbm-kpi-lbl">Missing</div>
        </div>
        <div class="lbm-kpi" style="--c:#f59e0b;--bg:#fef3c7;">
            <div class="lbm-kpi-icon"><i class="bi bi-wallet2"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['total_allocated'], 0) ?></div>
            <div class="lbm-kpi-lbl">Total Allocated</div>
        </div>
        <div class="lbm-kpi" style="--c:#0ea5e9;--bg:#e0f2fe;">
            <div class="lbm-kpi-icon"><i class="bi bi-check2-circle"></i></div>
            <div class="lbm-kpi-val"><?= number_format($stats['total_used'], 0) ?></div>
            <div class="lbm-kpi-lbl">Total Used</div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="lbm-toolbar">
        <input type="hidden" name="year" value="<?= $year ?>">

        <div class="lbm-toolbar-left">
            <div class="lbm-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="lbmSearch" value="<?= e($search) ?>"
                       placeholder="Search employee..." autocomplete="off">
            </div>

            <?php if (!empty($departments)): ?>
            <select name="dept" class="lbm-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptF==$d['id']?'selected':'' ?>>
                        <?= e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if ($search || $deptF): ?>
                <a href="leave-balance-manage.php?year=<?= $year ?>" class="lbm-btn" style="color:#dc2626;">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
            <?php endif; ?>
        </div>

        <div class="lbm-toolbar-right">
            <span style="font-size:12.5px;color:#64748b;font-weight:700;">
                <?= number_format($total) ?> employees • Year <?= $year ?>
            </span>
        </div>
    </form>

    <!-- MATRIX -->
    <?php if (empty($employees)): ?>
        <div class="lbm-matrix-wrap">
            <div class="lbm-empty">
                <i class="bi bi-people"></i>
                <h4>No employees found</h4>
                <p>Try adjusting filters or add employees first</p>
            </div>
        </div>
    <?php else: ?>

        <div class="lbm-matrix-wrap">
            <div class="lbm-matrix-scroll">
                <table class="lbm-matrix">
                    <thead>
                        <tr>
                            <th class="sticky-col">Employee</th>
                            <?php foreach ($leaveTypes as $t): 
                                $color = $hasLeaveColor && !empty($t['color']) ? $t['color'] : '#2563EB';
                            ?>
                                <th>
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                                        <span style="color:<?= e($color) ?>;">●</span>
                                        <?= e($t['name']) ?>
                                        <?php if ($hasLeaveCode && !empty($t['code'])): ?>
                                            <small style="font-size:9px;color:#94a3b8;font-weight:600;">
                                                <?= e($t['code']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </th>
                            <?php endforeach; ?>
                            <th style="background:#eff6ff;color:#1e40af;min-width:110px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $e): 
                            $totalBal = 0;
                        ?>
                            <tr>
                                <td class="sticky-col">
                                    <div class="lbm-emp-name"><?= e($e['full_name']) ?></div>
                                    <?php if (!empty($e['employee_code'])): ?>
                                        <span class="lbm-emp-code"><?= e($e['employee_code']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($e['dept_name'])): ?>
                                        <div style="font-size:10.5px;color:#94a3b8;margin-top:2px;">
                                            <?= e($e['dept_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <?php foreach ($leaveTypes as $t): 
                                    $b = $balanceMap[$e['id']][$t['id']] ?? null;
                                    $alloc = $b ? (float)($b['allocated'] ?? 0) : 0;
                                    $used = $b ? (float)($b['used'] ?? 0) : 0;
                                    $pend = $b ? (float)($b['pending'] ?? 0) : 0;
                                    $bal = $b ? (float)($b['balance'] ?? 0) : 0;
                                    if ($b) $totalBal += $bal;

                                    $cellClass = 'lbm-cell';
                                    if (!$b) $cellClass .= ' empty';
                                    elseif ($bal <= 0) $cellClass .= ' low';
                                    elseif ($bal >= $alloc && $alloc > 0) $cellClass .= ' full';
                                ?>
                                    <td>
                                        <div class="<?= $cellClass ?>"
                                             onclick='openBalanceModal(<?= json_encode([
                                                "user_id" => (int)$e["id"],
                                                "user_name" => $e["full_name"],
                                                "leave_type_id" => (int)$t["id"],
                                                "leave_name" => $t["name"],
                                                "year" => $year,
                                                "id" => $b ? (int)$b["id"] : 0,
                                                "allocated" => $alloc,
                                                "used" => $used,
                                                "pending" => $pend,
                                                "balance" => $bal
                                             ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                                             title="<?= $b ? "Click to edit" : "Click to add" ?>">
                                            <?php if ($b): ?>
                                                <span class="lbm-cell-val"><?= $bal ?></span>
                                                <span class="lbm-cell-meta"><?= $used ?>u / <?= $alloc ?>a</span>
                                            <?php else: ?>
                                                <span class="lbm-cell-add">+</span>
                                                <span class="lbm-cell-meta">Add</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                                <td style="background:#eff6ff;">
                                    <div style="font-size:15px;font-weight:900;color:#1e40af;">
                                        <?= $totalBal ?>
                                    </div>
                                    <div style="font-size:9.5px;color:#64748b;font-weight:700;">TOTAL</div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="lbm-pg">
                <div class="lbm-pg-info">
                    Page <?= $page ?> of <?= $totalPages ?>
                </div>
                <div class="lbm-pg-controls">
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>"
                       class="lbm-pg-btn <?= $page==1?'disabled':'' ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                           class="lbm-pg-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($totalPages, $page + 1)])) ?>"
                       class="lbm-pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     BALANCE EDIT MODAL
     ============================================================ -->
<div class="lbm-modal-overlay" id="balanceModal">
    <form class="lbm-modal" method="POST" id="balanceForm">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="save_balance">
        <input type="hidden" name="user_id" id="bUserId">
        <input type="hidden" name="leave_type_id" id="bLeaveTypeId">
        <input type="hidden" name="year" id="bYear">

        <div class="lbm-modal-head">
            <h5 class="lbm-modal-title">
                <i class="bi bi-wallet2"></i>
                <span id="bTitle">Add/Edit Balance</span>
            </h5>
            <button type="button" class="lbm-modal-close" onclick="closeBalanceModal()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="lbm-modal-body">
            <div style="padding:12px 14px;background:#f8fafc;border-radius:10px;margin-bottom:16px;">
                <div style="font-size:13px;font-weight:800;color:#1e293b;" id="bEmpName">—</div>
                <div style="font-size:11.5px;color:#94a3b8;margin-top:2px;" id="bLeaveName">—</div>
            </div>

            <div class="lbm-row">
                <div class="lbm-field">
                    <label class="lbm-label">Allocated</label>
                    <input type="number" name="allocated" id="bAllocated" class="lbm-input"
                           step="0.5" min="0" value="0"
                           oninput="autoCalc()">
                </div>
                <div class="lbm-field">
                    <label class="lbm-label">Used</label>
                    <input type="number" name="used" id="bUsed" class="lbm-input"
                           step="0.5" min="0" value="0"
                           oninput="autoCalc()">
                </div>
            </div>

            <div class="lbm-row">
                <div class="lbm-field">
                    <label class="lbm-label">Pending</label>
                    <input type="number" name="pending" id="bPending" class="lbm-input"
                           step="0.5" min="0" value="0"
                           oninput="autoCalc()">
                </div>
                <div class="lbm-field">
                    <label class="lbm-label">Balance</label>
                    <input type="number" name="balance" id="bBalance" class="lbm-input"
                           step="0.5" min="0" value="0">
                </div>
            </div>

            <div class="lbm-autocalc" id="autocalcInfo">
                <i class="bi bi-calculator"></i> Balance auto = Allocated − Used − Pending
            </div>

            <input type="hidden" name="record_id" id="bRecordId">
        </div>

        <div class="lbm-modal-actions">
            <button type="button" class="lbm-modal-btn ghost" onclick="closeBalanceModal()">Cancel</button>
            <button type="button" class="lbm-modal-btn danger" id="bDeleteBtn" style="display:none;"
                    onclick="deleteBalance()">
                <i class="bi bi-trash"></i> Delete
            </button>
            <button type="submit" class="lbm-modal-btn primary">
                <i class="bi bi-check-lg"></i> <span id="bSubmitText">Save</span>
            </button>
        </div>
    </form>
</div>

<!-- Hidden delete form -->
<form method="POST" id="deleteForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="delete_balance">
    <input type="hidden" name="id" id="deleteId">
</form>

<div class="lbm-toast" id="lbmToast"></div>

<script>
/* ============================================================
   LEAVE BALANCE MANAGER SCRIPT
   ============================================================ */

function lbmToast(msg, type = '') {
    const t = document.getElementById('lbmToast');
    t.className = 'lbm-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

let currentRecordId = 0;

function openBalanceModal(data) {
    document.getElementById('bUserId').value = data.user_id;
    document.getElementById('bLeaveTypeId').value = data.leave_type_id;
    document.getElementById('bYear').value = data.year;
    document.getElementById('bRecordId').value = data.id || 0;
    currentRecordId = data.id || 0;

    document.getElementById('bEmpName').textContent = data.user_name;
    document.getElementById('bLeaveName').textContent = data.leave_name + ' • ' + data.year;

    document.getElementById('bAllocated').value = data.allocated || 0;
    document.getElementById('bUsed').value = data.used || 0;
    document.getElementById('bPending').value = data.pending || 0;
    document.getElementById('bBalance').value = data.balance || 0;

    document.getElementById('bTitle').textContent = data.id ? 'Edit Balance' : 'Add Balance';
    document.getElementById('bSubmitText').textContent = data.id ? 'Update' : 'Create';
    document.getElementById('bDeleteBtn').style.display = data.id ? 'inline-flex' : 'none';

    document.getElementById('balanceModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeBalanceModal() {
    document.getElementById('balanceModal').classList.remove('show');
    document.body.style.overflow = '';
}

function autoCalc() {
    const alloc = parseFloat(document.getElementById('bAllocated').value) || 0;
    const used = parseFloat(document.getElementById('bUsed').value) || 0;
    const pend = parseFloat(document.getElementById('bPending').value) || 0;
    const bal = alloc - used - pend;
    document.getElementById('bBalance').value = bal.toFixed(2).replace(/\.00$/, '');
    document.getElementById('autocalcInfo').innerHTML =
        '<i class="bi bi-calculator"></i> ' + alloc + ' − ' + used + ' − ' + pend + ' = <strong>' + bal + '</strong>';
}

function deleteBalance() {
    if (!currentRecordId) return;
    if (!confirm('Delete this leave balance record?\n\nThis cannot be undone.')) return;
    document.getElementById('deleteId').value = currentRecordId;
    document.getElementById('deleteForm').submit();
}

document.getElementById('balanceModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeBalanceModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeBalanceModal();
});

/* Search debounce */
(function() {
    const input = document.getElementById('lbmSearch');
    if (!input) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => input.form.submit(), 600);
    });
})();

/* Bulk init confirmation */
function confirmBulkInit() {
    return confirm(
        'Bulk Initialize Leave Balances?\n\n' +
        'This will create leave balance rows for ALL active employees × ALL leave types for year <?= $year ?>.\n\n' +
        'Existing rows will NOT be overwritten.\n\n' +
        'Continue?'
    );
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
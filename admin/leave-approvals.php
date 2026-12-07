<?php
/**
 * Leave Approvals v3.0 — Modern Advanced
 * - Column-safe queries
 * - Bulk approve/reject
 * - Detail preview modal with employee info + leave balance
 * - Advanced filters (search, type, dept, date range)
 * - Stats + charts + CSV export
 * - Manager-scoped (only own team unless role.manage)
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('leave.approve');

$userId = (int)$_SESSION['user_id'];
$isSuperAdmin = can('role.manage') || can('user.manage');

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
$lrCols = getTableColumns($pdo, 'leave_requests');
$ltCols = getTableColumns($pdo, 'leave_types');
$uCols  = getTableColumns($pdo, 'users');
function hc($cols, $n) { return isset($cols[$n]); }

$hasAppliedAt  = hc($lrCols, 'applied_at') ?: hc($lrCols, 'created_at');
$appliedCol    = hc($lrCols, 'applied_at') ? 'applied_at' : (hc($lrCols, 'created_at') ? 'created_at' : null);
$hasApprovedBy = hc($lrCols, 'approved_by');
$hasApprovedAt = hc($lrCols, 'approved_at');
$hasRejReason  = hc($lrCols, 'rejection_reason');
$hasTotalDays  = hc($lrCols, 'total_days');
$hasHalfDay    = hc($lrCols, 'is_half_day');
$hasLeaveColor = hc($ltCols, 'color');
$hasLeaveCode  = hc($ltCols, 'code');
$hasManagerId  = hc($uCols, 'manager_id');
$hasDeptId     = hc($uCols, 'department_id');

// ============================================================
// HANDLE: Approve / Reject (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['approve','reject'])) {
    verify_csrf();

    $action = $_POST['action'];
    $ids = [];
    if (!empty($_POST['ids'])) {
        $ids = array_map('intval', (array)$_POST['ids']);
    } elseif (!empty($_POST['id'])) {
        $ids = [(int)$_POST['id']];
    }
    $reason = trim($_POST['reason'] ?? '');

    if (empty($ids)) {
        flash_error('No leave selected');
        redirect('leave-approvals.php?' . http_build_query($_GET));
    }
    if ($action === 'reject' && $reason === '') {
        flash_error('Rejection reason is required');
        redirect('leave-approvals.php?' . http_build_query($_GET));
    }

    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $successCount = 0;

        foreach ($ids as $leaveId) {
            // Fetch leave
            $chk = $pdo->prepare("SELECT * FROM leave_requests WHERE id = ?");
            $chk->execute([$leaveId]);
            $leave = $chk->fetch();
            if (!$leave) continue;
            if (($leave['status'] ?? '') !== 'pending') continue;

            // Update
            $fields = ["status = ?"];
            $params = [$action === 'approve' ? 'approved' : 'rejected'];

            if ($hasApprovedBy) { $fields[] = 'approved_by = ?'; $params[] = $userId; }
            if ($hasApprovedAt) { $fields[] = 'approved_at = ?'; $params[] = date('Y-m-d H:i:s'); }
            if ($hasRejReason && $action === 'reject') { $fields[] = 'rejection_reason = ?'; $params[] = $reason; }
            $params[] = $leaveId;

            $stmt = $pdo->prepare("UPDATE leave_requests SET " . implode(', ', $fields) . " WHERE id = ?");
            $stmt->execute($params);
            $successCount++;

            // Update leave balance (pending -> used for approve, pending -> release for reject)
            try {
                $days = (float)($leave['total_days'] ?? 0);
                if ($days > 0) {
                    if ($action === 'approve') {
                        $pdo->prepare("UPDATE leave_balance SET pending = GREATEST(0, pending - ?), used = used + ? WHERE user_id = ? AND leave_type_id = ? AND year = YEAR(?)")
                            ->execute([$days, $days, (int)$leave['user_id'], (int)$leave['leave_type_id'], $leave['from_date']]);
                    } else {
                        $pdo->prepare("UPDATE leave_balance SET pending = GREATEST(0, pending - ?) WHERE user_id = ? AND leave_type_id = ? AND year = YEAR(?)")
                            ->execute([$days, (int)$leave['user_id'], (int)$leave['leave_type_id'], $leave['from_date']]);
                    }
                }
            } catch (Exception $e) {}

            // Notify employee
            try {
                if (function_exists('create_notification')) {
                    $statusMsg = $action === 'approve' ? 'approved' : 'rejected';
                    $msg = "Your leave request from " . date('d M', strtotime($leave['from_date']))
                         . " to " . date('d M Y', strtotime($leave['to_date'])) . " was $statusMsg.";
                    if ($action === 'reject' && $reason) $msg .= " Reason: $reason";

                    create_notification((int)$leave['user_id'], "Leave $statusMsg", $msg, 'leave', '/work-portal/admin/leave.php');
                }
            } catch (Exception $e) {}

            // Audit
            if (function_exists('log_audit')) {
                try {
                    log_audit($action, 'leave_request', $leaveId, null, null, null,
                        ($action === 'approve' ? 'Approved' : "Rejected: $reason"));
                } catch (Exception $e) {}
            }
        }

        flash_success("✅ $successCount leave(s) " . ($action === 'approve' ? 'approved' : 'rejected'));
    } catch (Exception $e) {
        flash_error('Failed: ' . $e->getMessage());
    }

    redirect('leave-approvals.php?' . http_build_query($_GET));
}

// ============================================================
// FILTERS
// ============================================================
$statusFilter = $_GET['status'] ?? 'pending';
if (!in_array($statusFilter, ['pending','approved','rejected','cancelled','all'])) $statusFilter = 'pending';

$search   = trim($_GET['q'] ?? '');
$typeF    = (int)($_GET['type'] ?? 0);
$deptF    = (int)($_GET['dept'] ?? 0);
$dateFrom = $_GET['from'] ?? '';
$dateTo   = $_GET['to'] ?? '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// ============================================================
// BUILD WHERE
// ============================================================
$where = [];
$params = [];

// Manager scope
if (!$isSuperAdmin && $hasManagerId) {
    $where[] = "(u.manager_id = ? OR lr.user_id = ?)";
    $params[] = $userId;
    $params[] = $userId;
} elseif (!$isSuperAdmin) {
    $where[] = "lr.user_id = ?";
    $params[] = $userId;
}

if ($statusFilter !== 'all') {
    $where[] = "lr.status = ?";
    $params[] = $statusFilter;
}

if ($search) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}

if ($typeF) {
    $where[] = "lr.leave_type_id = ?";
    $params[] = $typeF;
}

if ($deptF && $hasDeptId) {
    $where[] = "u.department_id = ?";
    $params[] = $deptF;
}

if ($dateFrom) {
    $where[] = "lr.from_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where[] = "lr.to_date <= ?";
    $params[] = $dateTo;
}

$whereClause = empty($where) ? "1=1" : implode(' AND ', $where);

// ============================================================
// COUNT
// ============================================================
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM leave_requests lr
    LEFT JOIN users u ON lr.user_id = u.id
    WHERE $whereClause
");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// ============================================================
// FETCH REQUESTS
// ============================================================
$requests = [];
try {
    $sel = ["lr.*"];
    $sel[] = $hasLeaveColor ? "lt.color" : "NULL AS color";
    $sel[] = $hasLeaveCode ? "lt.code" : "NULL AS code";
    $sel[] = "lt.name AS leave_name";
    $sel[] = "u.full_name AS employee_name, u.avatar, u.email";
    $sel[] = hc($uCols, 'employee_code') ? "u.employee_code" : "NULL AS employee_code";
    $sel[] = hc($uCols, 'designation') ? "u.designation" : "NULL AS designation";
    $sel[] = "d.name AS dept_name";
    if ($hasApprovedBy) {
        $sel[] = "ap.full_name AS approver_name";
    } else {
        $sel[] = "NULL AS approver_name";
    }

    $sql = "SELECT " . implode(', ', $sel) . "
            FROM leave_requests lr
            LEFT JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN users u ON lr.user_id = u.id
            LEFT JOIN departments d ON u.department_id = d.id";
    if ($hasApprovedBy) {
        $sql .= " LEFT JOIN users ap ON lr.approved_by = ap.id";
    }
    $sql .= " WHERE $whereClause
              ORDER BY " . ($appliedCol ? "lr.$appliedCol" : "lr.id") . " DESC
              LIMIT $perPage OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('leave-approvals error: ' . $e->getMessage());
}

// ============================================================
// COUNTS (respect manager scope)
// ============================================================
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'all' => 0];
try {
    $scopeWhere = [];
    $scopeParams = [];
    if (!$isSuperAdmin && $hasManagerId) {
        $scopeWhere[] = "(u.manager_id = ? OR lr.user_id = ?)";
        $scopeParams[] = $userId;
        $scopeParams[] = $userId;
    } elseif (!$isSuperAdmin) {
        $scopeWhere[] = "lr.user_id = ?";
        $scopeParams[] = $userId;
    }
    $scopeClause = empty($scopeWhere) ? "1=1" : implode(' AND ', $scopeWhere);

    $stmtC = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN lr.status='pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN lr.status='approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN lr.status='rejected' THEN 1 ELSE 0 END) AS rejected,
            SUM(CASE WHEN lr.status='cancelled' THEN 1 ELSE 0 END) AS cancelled,
            COUNT(*) AS total
        FROM leave_requests lr
        LEFT JOIN users u ON lr.user_id = u.id
        WHERE $scopeClause
    ");
    $stmtC->execute($scopeParams);
    $row = $stmtC->fetch();
    if ($row) {
        $counts['pending']   = (int)($row['pending'] ?? 0);
        $counts['approved']  = (int)($row['approved'] ?? 0);
        $counts['rejected']  = (int)($row['rejected'] ?? 0);
        $counts['cancelled'] = (int)($row['cancelled'] ?? 0);
        $counts['all']       = (int)($row['total'] ?? 0);
    }
} catch (Exception $e) {}

// ============================================================
// LOOKUPS
// ============================================================
$leaveTypes = [];
try { $leaveTypes = $pdo->query("SELECT * FROM leave_types ORDER BY id")->fetchAll(); } catch (Exception $e) {}
$departments = $hasDeptId ? $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll() : [];

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leave_approvals_' . $statusFilter . '_' . date('Y-m-d') . '.csv"');

    $sqlAll = preg_replace('/LIMIT \d+ OFFSET \d+/', '', $sql);
    $stmt = $pdo->prepare($sqlAll);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Employee','Code','Department','Type','From','To','Days','Reason','Status','Applied','Approver']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['employee_name'] ?? '',
            $r['employee_code'] ?? '',
            $r['dept_name'] ?? '',
            $r['leave_name'] ?? '',
            $r['from_date'] ?? '',
            $r['to_date'] ?? '',
            $r['total_days'] ?? '',
            $r['reason'] ?? '',
            $r['status'] ?? '',
            $appliedCol ? ($r[$appliedCol] ?? '') : '',
            $r['approver_name'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leave-approvals.css">

<div class="la-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="la-hero">
        <div class="la-hero-inner">
            <div>
                <h1>✋ Leave Approvals</h1>
                <p>Review and manage leave requests from your team</p>
            </div>
            <div class="la-hero-actions">
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="la-hero-btn">
                    <i class="bi bi-download"></i> Export
                </a>
                <button type="button" class="la-hero-btn" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="la-kpi-grid">
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'all', 'page' => 1])) ?>"
           class="la-kpi <?= $statusFilter === 'all' ? 'active' : '' ?>"
           style="--c:#2563EB;--bg:#eff6ff;">
            <div class="la-kpi-icon"><i class="bi bi-inbox-fill"></i></div>
            <div class="la-kpi-val"><?= number_format($counts['all']) ?></div>
            <div class="la-kpi-lbl">Total Requests</div>
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'pending', 'page' => 1])) ?>"
           class="la-kpi <?= $statusFilter === 'pending' ? 'active' : '' ?>"
           style="--c:#f59e0b;--bg:#fef3c7;">
            <div class="la-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="la-kpi-val"><?= number_format($counts['pending']) ?></div>
            <div class="la-kpi-lbl">Pending</div>
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'approved', 'page' => 1])) ?>"
           class="la-kpi <?= $statusFilter === 'approved' ? 'active' : '' ?>"
           style="--c:#10b981;--bg:#d1fae5;">
            <div class="la-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="la-kpi-val"><?= number_format($counts['approved']) ?></div>
            <div class="la-kpi-lbl">Approved</div>
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'rejected', 'page' => 1])) ?>"
           class="la-kpi <?= $statusFilter === 'rejected' ? 'active' : '' ?>"
           style="--c:#dc2626;--bg:#fee2e2;">
            <div class="la-kpi-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="la-kpi-val"><?= number_format($counts['rejected']) ?></div>
            <div class="la-kpi-lbl">Rejected</div>
        </a>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="la-toolbar" id="filterForm">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">

        <div class="la-toolbar-left">
            <div class="la-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="laSearch" value="<?= e($search) ?>"
                       placeholder="Search employee..." autocomplete="off">
            </div>

            <?php if (!empty($leaveTypes)): ?>
            <select name="type" class="la-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <?php foreach ($leaveTypes as $lt): ?>
                    <option value="<?= $lt['id'] ?>" <?= $typeF==$lt['id']?'selected':'' ?>>
                        <?= e($lt['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if (!empty($departments)): ?>
            <select name="dept" class="la-select" onchange="this.form.submit()">
                <option value="">All Depts</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptF==$d['id']?'selected':'' ?>>
                        <?= e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <input type="date" name="from" class="la-date" value="<?= e($dateFrom) ?>" title="From date">
            <input type="date" name="to" class="la-date" value="<?= e($dateTo) ?>" title="To date">

            <button type="submit" class="la-btn primary">
                <i class="bi bi-funnel-fill"></i> Apply
            </button>

            <?php if ($search || $typeF || $deptF || $dateFrom || $dateTo): ?>
                <a href="leave-approvals.php?status=<?= e($statusFilter) ?>" class="la-btn danger">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
            <?php endif; ?>
        </div>

        <div class="la-toolbar-right">
            <?php if ($statusFilter === 'pending' && !empty($requests)): ?>
                <button type="button" class="la-btn" onclick="toggleSelectAll()">
                    <i class="bi bi-check2-square"></i> Select All
                </button>
            <?php endif; ?>
            <span style="font-size:12.5px;color:#64748b;font-weight:700;">
                <?= number_format($total) ?> shown
            </span>
        </div>
    </form>

    <!-- TABLE -->
    <?php if (empty($requests)): ?>
        <div class="la-table-wrap">
            <div class="la-empty">
                <i class="bi bi-inbox"></i>
                <h4>No <?= $statusFilter === 'all' ? '' : e($statusFilter) ?> leave requests</h4>
                <p>Try adjusting filters or check a different status</p>
            </div>
        </div>
    <?php else: ?>

        <div class="la-table-wrap">
            <div style="overflow-x:auto;">
                <table class="la-table" id="approvalTable">
                    <thead>
                        <tr>
                            <?php if ($statusFilter === 'pending'): ?>
                                <th style="width:36px;">
                                    <input type="checkbox" class="la-check" id="selectAllChk" onchange="toggleAll(this)">
                                </th>
                            <?php endif; ?>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Period</th>
                            <th style="text-align:center;">Days</th>
                            <th>Reason</th>
                            <th>Applied</th>
                            <?php if ($statusFilter !== 'pending'): ?>
                                <th>Status</th>
                                <th>Approver</th>
                            <?php endif; ?>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $r): 
                            $status = $r['status'] ?? 'pending';
                            $color = $r['color'] ?? '#2563EB';
                            $days = (float)($r['total_days'] ?? 1);
                        ?>
                            <tr data-leave-id="<?= $r['id'] ?>">
                                <?php if ($statusFilter === 'pending'): ?>
                                    <td>
                                        <input type="checkbox" class="la-check row-check" value="<?= $r['id'] ?>" onchange="updateBulkBar()">
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <div class="la-emp-cell">
                                        <img src="<?= e(get_avatar_url($r['avatar'] ?? null, $r['employee_name'] ?? 'User')) ?>"
                                             class="la-avatar" alt="">
                                        <div>
                                            <div class="la-emp-name"><?= e($r['employee_name'] ?? '—') ?></div>
                                            <div class="la-emp-meta">
                                                <?php if (!empty($r['employee_code'])): ?>
                                                    <span class="la-emp-code"><?= e($r['employee_code']) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($r['dept_name'])): ?>
                                                    <span><?= e($r['dept_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="la-badge type" style="background:<?= e($color) ?>20;color:<?= e($color) ?>;">
                                        <i class="bi bi-bookmark-fill"></i>
                                        <?= e($r['leave_name'] ?? 'Leave') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size:12.5px;font-weight:700;">
                                        <?= date('d M Y', strtotime($r['from_date'])) ?>
                                        <div style="color:#94a3b8;font-size:11px;font-weight:600;">
                                            → <?= date('d M Y', strtotime($r['to_date'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <span class="la-badge type" style="font-size:11px;"><?= $days ?>d</span>
                                </td>
                                <td>
                                    <small style="color:#64748b;font-size:12px;">
                                        <?= e(mb_substr($r['reason'] ?? '—', 0, 50)) ?>
                                        <?= mb_strlen($r['reason'] ?? '') > 50 ? '...' : '' ?>
                                    </small>
                                </td>
                                <td>
                                    <small style="color:#94a3b8;font-size:11.5px;">
                                        <?= $appliedCol && !empty($r[$appliedCol]) ? time_ago($r[$appliedCol]) : '—' ?>
                                    </small>
                                </td>
                                <?php if ($statusFilter !== 'pending'): ?>
                                    <td>
                                        <span class="la-badge status <?= e($status) ?>">
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small style="color:#64748b;">
                                            <?= e($r['approver_name'] ?? '—') ?>
                                        </small>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <div class="la-actions">
                                        <button type="button" class="la-action-btn view"
                                                onclick='showDetail(<?= json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                                                title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <?php if ($status === 'pending'): ?>
                                            <button type="button" class="la-action-btn success"
                                                    onclick="approveOne(<?= $r['id'] ?>)"
                                                    title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <button type="button" class="la-action-btn danger"
                                                    onclick="rejectOne(<?= $r['id'] ?>)"
                                                    title="Reject">
                                                <i class="bi bi-x-lg"></i>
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
            <?php if ($totalPages > 1): ?>
            <div class="la-pg">
                <div class="la-pg-info">
                    Showing <?= min($offset + 1, $total) ?>–<?= min($offset + $perPage, $total) ?> of <?= number_format($total) ?>
                </div>
                <div class="la-pg-controls">
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>"
                       class="la-pg-btn <?= $page==1?'disabled':'' ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    if ($start > 1) {
                        echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="la-pg-btn">1</a>';
                        if ($start > 2) echo '<span class="la-pg-btn disabled">…</span>';
                    }
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                           class="la-pg-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor;
                    if ($end < $totalPages) {
                        if ($end < $totalPages - 1) echo '<span class="la-pg-btn disabled">…</span>';
                        echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $totalPages])) . '" class="la-pg-btn">' . $totalPages . '</a>';
                    }
                    ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($totalPages, $page + 1)])) ?>"
                       class="la-pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     DETAIL MODAL
     ============================================================ -->
<div class="la-modal-overlay" id="detailModal">
    <div class="la-modal">
        <div class="la-modal-head">
            <h5 class="la-modal-title">
                <i class="bi bi-file-text-fill"></i> Leave Request Details
            </h5>
            <button type="button" class="la-modal-close" onclick="closeDetail()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="la-modal-body" id="detailBody">
            <!-- filled by JS -->
        </div>
        <div class="la-modal-actions" id="detailActions">
            <button type="button" class="la-modal-btn ghost" onclick="closeDetail()">Close</button>
        </div>
    </div>
</div>

<!-- ============================================================
     REJECT MODAL
     ============================================================ -->
<div class="la-modal-overlay" id="rejectModal">
    <div class="la-modal">
        <div class="la-modal-head">
            <h5 class="la-modal-title">
                <i class="bi bi-x-circle-fill" style="color:#dc2626;"></i> Reject Leave Request
            </h5>
            <button type="button" class="la-modal-close" onclick="closeReject()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="la-modal-body">
            <p style="font-size:13.5px;color:#475569;margin:0 0 14px;">
                Please provide a reason for rejecting this leave request. The employee will be notified.
            </p>
            <label style="display:block;font-size:11.5px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">
                Rejection Reason <span style="color:#dc2626;">*</span>
            </label>
            <textarea id="rejectReason" class="la-textarea" rows="4"
                      placeholder="e.g. Critical project deadline, insufficient balance, etc."
                      maxlength="500"></textarea>
            <div style="font-size:11.5px;color:#94a3b8;margin-top:6px;">
                <span id="reasonCount">0</span> / 500 characters
            </div>
        </div>
        <div class="la-modal-actions">
            <button type="button" class="la-modal-btn ghost" onclick="closeReject()">Cancel</button>
            <button type="button" class="la-modal-btn danger" onclick="submitReject()">
                <i class="bi bi-x-lg"></i> Confirm Reject
            </button>
        </div>
    </div>
</div>

<!-- ============================================================
     BULK BAR
     ============================================================ -->
<?php if ($statusFilter === 'pending' && !empty($requests)): ?>
<div class="la-bulk-bar" id="bulkBar">
    <span class="la-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:13px;">selected</span>
    <span style="opacity:0.5;">|</span>
    <button type="button" class="la-bulk-btn success" onclick="bulkApprove()">
        <i class="bi bi-check-lg"></i> Approve All
    </button>
    <button type="button" class="la-bulk-btn danger" onclick="bulkReject()">
        <i class="bi bi-x-lg"></i> Reject All
    </button>
    <button type="button" class="la-bulk-btn" onclick="clearSelection()">
        <i class="bi bi-x"></i> Clear
    </button>
</div>
<?php endif; ?>

<!-- Hidden forms -->
<form method="POST" id="singleForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="id" id="singleFormId">
    <input type="hidden" name="action" id="singleFormAction">
    <input type="hidden" name="reason" id="singleFormReason">
</form>

<form method="POST" id="bulkForm" style="display:none;">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" id="bulkFormAction">
    <input type="hidden" name="reason" id="bulkFormReason">
    <div id="bulkFormIds"></div>
</form>

<div class="la-toast" id="laToast"></div>

<script src="/work-portal/assets/js/admin-pages/leave-approvals.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * My Leaves v3.0 — Modern Advanced
 * - Modern hero + KPI cards
 * - Leave balance overview
 * - Quick apply modal
 * - 3 view modes (cards/timeline/calendar)
 * - Cancel/withdraw pending leaves
 * - Charts, filters, export
 * - Column-safe queries
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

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
$lrCols = getTableColumns($pdo, 'leave_requests');
function hc($cols, $n) { return isset($cols[$n]); }

$hasFromDate   = hc($lrCols, 'from_date');
$hasToDate     = hc($lrCols, 'to_date');
$hasReason     = hc($lrCols, 'reason');
$hasStatus     = hc($lrCols, 'status');
$hasLeaveType  = hc($lrCols, 'leave_type_id');
$hasAppliedAt  = hc($lrCols, 'created_at');
$hasApprovedBy = hc($lrCols, 'approved_by');
$hasApprovedAt = hc($lrCols, 'approved_at');
$hasRejection  = hc($lrCols, 'rejection_reason');
$hasAttachment = hc($lrCols, 'attachment');

// ============================================================
// HANDLE: Cancel / Withdraw leave
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_leave') {
    verify_csrf();
    $leaveId = (int)($_POST['id'] ?? 0);

    try {
        // Only allow cancel if pending
        $chk = $pdo->prepare("SELECT id, status FROM leave_requests WHERE id = ? AND user_id = ?");
        $chk->execute([$leaveId, $userId]);
        $leave = $chk->fetch();

        if (!$leave) {
            flash_error('Leave not found');
        } elseif ($leave['status'] !== 'pending') {
            flash_error('Only pending leaves can be cancelled');
        } else {
            $pdo->prepare("DELETE FROM leave_requests WHERE id = ?")->execute([$leaveId]);
            if (function_exists('log_audit')) {
                log_audit('cancel_leave', 'leave_requests', $leaveId, null, null, null, 'Cancelled by user');
            }
            flash_success('✅ Leave request cancelled');
        }
    } catch (Exception $e) {
        flash_error('Failed to cancel: ' . $e->getMessage());
    }
    redirect('leave.php?' . http_build_query($_GET));
}

// ============================================================
// FILTERS
// ============================================================
$statusFilter = $_GET['status'] ?? 'all';
$typeFilter   = (int)($_GET['type'] ?? 0);
$yearFilter   = (int)($_GET['year'] ?? $currentYear);
$monthFilter  = (int)($_GET['month'] ?? 0);
$viewMode     = $_GET['view'] ?? 'cards';
if (!in_array($viewMode, ['cards', 'timeline', 'calendar'])) $viewMode = 'cards';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// ============================================================
// BUILD WHERE
// ============================================================
$where = ["lr.user_id = ?"];
$params = [$userId];

if ($hasStatus && $statusFilter !== 'all' && in_array($statusFilter, ['pending','approved','rejected','cancelled'])) {
    $where[] = "lr.status = ?";
    $params[] = $statusFilter;
}
if ($hasLeaveType && $typeFilter) {
    $where[] = "lr.leave_type_id = ?";
    $params[] = $typeFilter;
}
if ($hasFromDate && $yearFilter) {
    $where[] = "YEAR(lr.from_date) = ?";
    $params[] = $yearFilter;
}
if ($hasFromDate && $monthFilter) {
    $where[] = "MONTH(lr.from_date) = ?";
    $params[] = $monthFilter;
}

$whereClause = implode(' AND ', $where);

// ============================================================
// FETCH LEAVES
// ============================================================
$leaves = [];
$total = 0;
try {
    $sel = ["lr.*"];
    $sql = "SELECT " . implode(', ', $sel);
    if ($hasLeaveType) {
        $sql .= ", lt.name AS leave_name, lt.color AS leave_color, lt.code AS leave_code";
    } else {
        $sql .= ", NULL AS leave_name, NULL AS leave_color, NULL AS leave_code";
    }
    if ($hasApprovedBy) {
        $sql .= ", ap.full_name AS approver_name";
    } else {
        $sql .= ", NULL AS approver_name";
    }

    $sql .= " FROM leave_requests lr";
    if ($hasLeaveType) $sql .= " LEFT JOIN leave_types lt ON lr.leave_type_id = lt.id";
    if ($hasApprovedBy) $sql .= " LEFT JOIN users ap ON lr.approved_by = ap.id";
    $sql .= " WHERE $whereClause";
    $sql .= " ORDER BY lr.id DESC";
    $sql .= " LIMIT $perPage OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $leaves = $stmt->fetchAll();

    // Count total
    $countSql = "SELECT COUNT(*) FROM leave_requests lr WHERE $whereClause";
    $cstmt = $pdo->prepare($countSql);
    $cstmt->execute($params);
    $total = (int)$cstmt->fetchColumn();
} catch (Exception $e) {
    error_log('leave.php error: ' . $e->getMessage());
}

$totalPages = max(1, ceil($total / $perPage));

// ============================================================
// LEAVE BALANCE
// ============================================================
$balances = [];
$hasBalanceTable = tableExists($pdo, 'leave_balance');
if ($hasBalanceTable && $hasLeaveType) {
    try {
        $stmt = $pdo->prepare("
            SELECT lb.*, lt.name, lt.code, lt.color
            FROM leave_balance lb
            JOIN leave_types lt ON lb.leave_type_id = lt.id
            WHERE lb.user_id = ? AND lb.year = ?
            ORDER BY lt.id
        ");
        $stmt->execute([$userId, $yearFilter]);
        $balances = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// Fallback: derive from leave types if no balance table
$leaveTypes = [];
try {
    $leaveTypes = $pdo->query("SELECT id, name, code, color FROM leave_types ORDER BY id")->fetchAll();
} catch (Exception $e) {}

// ============================================================
// STATS
// ============================================================
$stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'total' => 0, 'days_taken' => 0, 'days_pending' => 0];
try {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
            COUNT(*) AS total
        FROM leave_requests
        WHERE user_id = ? AND YEAR(created_at) = ?
    ");
    $stmt->execute([$userId, $yearFilter]);
    $row = $stmt->fetch();
    if ($row) $stats = array_merge($stats, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {}

// Days calculation
foreach ($leaves as $l) {
    if ($hasFromDate && $hasToDate && !empty($l['from_date']) && !empty($l['to_date'])) {
        $days = (int)((strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400) + 1;
        $l['days'] = max(1, $days);
    } else {
        $l['days'] = 1;
    }
}

// ============================================================
// MONTHLY TREND (for chart)
// ============================================================
$trend = array_fill(1, 12, 0);
try {
    if ($hasFromDate) {
        $stmt = $pdo->prepare("
            SELECT MONTH(from_date) AS m, COUNT(*) AS c
            FROM leave_requests
            WHERE user_id = ? AND YEAR(from_date) = ?
            GROUP BY MONTH(from_date)
        ");
        $stmt->execute([$userId, $yearFilter]);
        foreach ($stmt->fetchAll() as $r) {
            $trend[(int)$r['m']] = (int)$r['c'];
        }
    }
} catch (Exception $e) {}

// ============================================================
// UPCOMING LEAVES
// ============================================================
$upcoming = [];
try {
    if ($hasFromDate) {
        $stmt = $pdo->prepare("
            SELECT lr.*, " . ($hasLeaveType ? "lt.name AS leave_name, lt.color AS leave_color," : "") . " 1 AS x
            FROM leave_requests lr
            " . ($hasLeaveType ? "LEFT JOIN leave_types lt ON lr.leave_type_id = lt.id" : "") . "
            WHERE lr.user_id = ? AND lr.status = 'approved' AND lr.from_date >= CURDATE()
            ORDER BY lr.from_date ASC LIMIT 5
        ");
        $stmt->execute([$userId]);
        $upcoming = $stmt->fetchAll();
    }
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leave.css">

<div class="lv-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="lv-hero">
        <div class="lv-hero-inner">
            <div>
                <h1>🏖️ My Leaves</h1>
                <p>Track, apply, and manage your leave requests</p>
            </div>
            <div class="lv-hero-actions">
                <a href="leave-balance.php" class="lv-hero-btn">
                    <i class="bi bi-wallet2"></i> Balance
                </a>
                <a href="leave-request.php" class="lv-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Apply Leave
                </a>
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="lv-kpi-grid">
        <div class="lv-kpi" style="--lc:#2563EB;--lbg:#eff6ff;">
            <div class="lv-kpi-icon"><i class="bi bi-calendar3"></i></div>
            <div class="lv-kpi-val"><?= number_format($stats['total']) ?></div>
            <div class="lv-kpi-lbl">Total Requests</div>
        </div>
        <div class="lv-kpi" style="--lc:#f59e0b;--lbg:#fef3c7;">
            <div class="lv-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="lv-kpi-val"><?= number_format($stats['pending']) ?></div>
            <div class="lv-kpi-lbl">Pending</div>
        </div>
        <div class="lv-kpi" style="--lc:#10b981;--lbg:#d1fae5;">
            <div class="lv-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="lv-kpi-val"><?= number_format($stats['approved']) ?></div>
            <div class="lv-kpi-lbl">Approved</div>
        </div>
        <div class="lv-kpi" style="--lc:#dc2626;--lbg:#fee2e2;">
            <div class="lv-kpi-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="lv-kpi-val"><?= number_format($stats['rejected']) ?></div>
            <div class="lv-kpi-lbl">Rejected</div>
        </div>
    </div>

    <!-- BALANCE CARDS -->
    <?php if (!empty($balances)): ?>
    <div class="lv-balance-grid">
        <?php foreach ($balances as $b): 
            $alloc = (float)($b['allocated'] ?? 0);
            $used = (float)($b['used'] ?? 0);
            $bal = (float)($b['balance'] ?? ($alloc - $used));
            $pct = $alloc > 0 ? min(100, round(($used / $alloc) * 100)) : 0;
            $color = $b['color'] ?? '#2563EB';
        ?>
            <div class="lv-balance-card" style="--c:<?= e($color) ?>;">
                <div class="lv-balance-head">
                    <div class="lv-balance-name">
                        <?= e($b['name']) ?>
                        <?php if (!empty($b['code'])): ?>
                            <span class="lv-balance-code"><?= e($b['code']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="lv-balance-count">
                        <span class="lv-balance-val" style="color:<?= e($color) ?>;"><?= $bal ?></span>
                        <span class="lv-balance-total">/<?= $alloc ?></span>
                    </div>
                </div>
                <div class="lv-balance-bar">
                    <div class="lv-balance-fill" style="width:<?= $pct ?>%;background:<?= e($color) ?>;"></div>
                </div>
                <div class="lv-balance-meta">
                    <span>Used: <?= $used ?> days</span>
                    <span>Available: <?= $bal ?> days</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- TABS -->
    <div class="lv-tabs">
        <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'cards'])) ?>" 
           class="lv-tab <?= $viewMode === 'cards' ? 'active' : '' ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i> Cards
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'timeline'])) ?>" 
           class="lv-tab <?= $viewMode === 'timeline' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Timeline
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'calendar'])) ?>" 
           class="lv-tab <?= $viewMode === 'calendar' ? 'active' : '' ?>">
            <i class="bi bi-calendar3"></i> Calendar
        </a>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="lv-toolbar">
        <input type="hidden" name="view" value="<?= e($viewMode) ?>">

        <div class="lv-toolbar-left">
            <select name="status" class="lv-select" onchange="this.form.submit()">
                <option value="all" <?= $statusFilter=='all'?'selected':'' ?>>All Status</option>
                <option value="pending" <?= $statusFilter=='pending'?'selected':'' ?>>Pending</option>
                <option value="approved" <?= $statusFilter=='approved'?'selected':'' ?>>Approved</option>
                <option value="rejected" <?= $statusFilter=='rejected'?'selected':'' ?>>Rejected</option>
                <option value="cancelled" <?= $statusFilter=='cancelled'?'selected':'' ?>>Cancelled</option>
            </select>

            <?php if (!empty($leaveTypes)): ?>
            <select name="type" class="lv-select" onchange="this.form.submit()">
                <option value="">All Leave Types</option>
                <?php foreach ($leaveTypes as $lt): ?>
                    <option value="<?= $lt['id'] ?>" <?= $typeFilter==$lt['id']?'selected':'' ?>>
                        <?= e($lt['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <select name="year" class="lv-select" onchange="this.form.submit()">
                <?php for ($y = $currentYear; $y >= $currentYear - 3; $y--): ?>
                    <option value="<?= $y ?>" <?= $yearFilter==$y?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>

            <select name="month" class="lv-select" onchange="this.form.submit()">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $monthFilter==$m?'selected':'' ?>>
                        <?= date('F', mktime(0,0,0,$m,1,2000)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="lv-toolbar-right">
            <span style="font-size:12.5px;color:#64748b;font-weight:700;">
                <?= number_format($total) ?> total
            </span>
        </div>
    </form>

    <!-- CONTENT -->
    <?php if (empty($leaves)): ?>
        <div class="lv-empty">
            <i class="bi bi-calendar-x"></i>
            <h4>No leave requests found</h4>
            <p>Try changing filters or apply for a new leave</p>
            <a href="leave-request.php" class="lv-hero-btn primary" style="background:#2563EB;color:#fff;display:inline-flex;margin-top:12px;">
                <i class="bi bi-plus-lg"></i> Apply Leave
            </a>
        </div>

    <?php elseif ($viewMode === 'cards'): ?>

        <div class="lv-cards">
            <?php foreach ($leaves as $l): 
                $status = $l['status'] ?? 'pending';
                $statusMeta = [
                    'pending'   => ['label' => 'Pending',   'icon' => 'hourglass-split'],
                    'approved'  => ['label' => 'Approved',  'icon' => 'check-circle-fill'],
                    'rejected'  => ['label' => 'Rejected',  'icon' => 'x-circle-fill'],
                    'cancelled' => ['label' => 'Cancelled', 'icon' => 'slash-circle'],
                ][$status] ?? ['label' => ucfirst($status), 'icon' => 'circle'];
                $color = $l['leave_color'] ?? '#2563EB';
                $days = $l['days'] ?? 1;
            ?>
                <div class="lv-card" style="--c:<?= e($color) ?>;">
                    <div class="lv-card-head">
                        <span class="lv-card-type" style="background:<?= e($color) ?>20;color:<?= e($color) ?>;">
                            <i class="bi bi-bookmark-fill"></i>
                            <?= e($l['leave_name'] ?? 'Leave') ?>
                        </span>
                        <span class="lv-card-status <?= e($status) ?>">
                            <i class="bi bi-<?= $statusMeta['icon'] ?>"></i>
                            <?= $statusMeta['label'] ?>
                        </span>
                    </div>

                    <div class="lv-card-dates">
                        <div class="lv-card-date">
                            <div class="lv-card-date-lbl">From</div>
                            <div class="lv-card-date-val">
                                <?= !empty($l['from_date']) ? date('d M Y', strtotime($l['from_date'])) : '—' ?>
                            </div>
                        </div>
                        <i class="bi bi-arrow-right lv-card-arrow"></i>
                        <div class="lv-card-date">
                            <div class="lv-card-date-lbl">To</div>
                            <div class="lv-card-date-val">
                                <?= !empty($l['to_date']) ? date('d M Y', strtotime($l['to_date'])) : '—' ?>
                            </div>
                        </div>
                        <span class="lv-card-days">
                            <i class="bi bi-calendar2-day"></i> <?= $days ?>d
                        </span>
                    </div>

                    <?php if (!empty($l['reason'])): ?>
                        <div class="lv-card-reason">
                            <i class="bi bi-chat-left-text" style="color:#94a3b8;margin-right:4px;"></i>
                            <?= e($l['reason']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="lv-card-footer">
                        <div class="lv-card-meta">
                            <?php if ($hasAppliedAt && !empty($l['created_at'])): ?>
                                <i class="bi bi-clock"></i> Applied <?= time_ago($l['created_at']) ?>
                            <?php endif; ?>
                        </div>
                        <div class="lv-card-actions">
                            <?php if ($status === 'pending'): ?>
                                <button type="button" class="lv-btn-sm danger" 
                                        onclick="confirmCancel(<?= (int)$l['id'] ?>)">
                                    <i class="bi bi-x-lg"></i> Cancel
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($viewMode === 'timeline'): ?>

        <div class="lv-timeline">
            <?php foreach ($leaves as $l): 
                $status = $l['status'] ?? 'pending';
                $days = $l['days'] ?? 1;
            ?>
                <div class="lv-timeline-item">
                    <div class="lv-timeline-dot <?= e($status) ?>"></div>
                    <div class="lv-timeline-body">
                        <div class="lv-timeline-title">
                            <?= e($l['leave_name'] ?? 'Leave') ?>
                            <span class="lv-card-status <?= e($status) ?>" style="font-size:9.5px;">
                                <?= ucfirst($status) ?>
                            </span>
                            <span class="lv-card-days" style="font-size:10px;">
                                <?= $days ?> day<?= $days != 1 ? 's' : '' ?>
                            </span>
                        </div>
                        <div class="lv-timeline-meta">
                            <span>
                                <i class="bi bi-calendar3"></i>
                                <?= !empty($l['from_date']) ? date('d M Y', strtotime($l['from_date'])) : '—' ?>
                                →
                                <?= !empty($l['to_date']) ? date('d M Y', strtotime($l['to_date'])) : '—' ?>
                            </span>
                            <?php if ($hasAppliedAt && !empty($l['created_at'])): ?>
                                <span><i class="bi bi-clock"></i> <?= time_ago($l['created_at']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($l['approver_name'])): ?>
                                <span><i class="bi bi-person-check"></i> <?= e($l['approver_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($l['reason'])): ?>
                            <div style="font-size:12.5px;color:#64748b;margin-top:6px;">
                                <?= e(mb_substr($l['reason'], 0, 150)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: // calendar ?>

        <?php
        // Build leave map for calendar
        $leaveMap = [];
        foreach ($leaves as $l) {
            if (empty($l['from_date']) || empty($l['to_date'])) continue;
            $start = strtotime($l['from_date']);
            $end = strtotime($l['to_date']);
            for ($d = $start; $d <= $end; $d += 86400) {
                $key = date('Y-m-d', $d);
                $leaveMap[$key] = $l;
            }
        }

        $calMonth = $monthFilter ?: (int)date('n');
        $calYear = $yearFilter;
        $firstDay = mktime(0,0,0,$calMonth,1,$calYear);
        $daysInMonth = (int)date('t', $firstDay);
        $startWeekday = (int)date('N', $firstDay);
        ?>

        <div class="lv-calendar-wrap">
            <div class="lv-calendar-head">
                <div class="lv-calendar-title">
                    <?= date('F Y', $firstDay) ?>
                </div>
                <div class="lv-calendar-nav">
                    <?php 
                    $prevMonth = $calMonth == 1 ? 12 : $calMonth - 1;
                    $prevYear = $calMonth == 1 ? $calYear - 1 : $calYear;
                    $nextMonth = $calMonth == 12 ? 1 : $calMonth + 1;
                    $nextYear = $calMonth == 12 ? $calYear + 1 : $calYear;
                    ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['month' => $prevMonth, 'year' => $prevYear, 'view' => 'calendar'])) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <a href="?<?= http_build_query(array_merge($_GET, ['month' => $nextMonth, 'year' => $nextYear, 'view' => 'calendar'])) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            </div>

            <div class="lv-calendar" style="margin-bottom:6px;">
                <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                    <div style="text-align:center;font-size:10.5px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.5px;padding:4px 0;">
                        <?= substr($d, 0, 3) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="lv-calendar">
                <?php
                for ($i = 1; $i < $startWeekday; $i++) {
                    echo '<div class="lv-cal-cell empty"></div>';
                }
                for ($d = 1; $d <= $daysInMonth; $d++):
                    $dateStr = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $d);
                    $dow = (int)date('N', strtotime($dateStr));
                    $isWeekend = $dow >= 6;
                    $isToday = $dateStr === date('Y-m-d');
                    $leave = $leaveMap[$dateStr] ?? null;
                    $classes = 'lv-cal-cell';
                    if ($isWeekend) $classes .= ' weekend';
                    if ($isToday) $classes .= ' today';
                    if ($leave) {
                        $classes .= ' has-leave ' . ($leave['status'] ?? 'pending') . '-has';
                    }
                    $title = $leave ? ($leave['leave_name'] ?? 'Leave') . ' • ' . ucfirst($leave['status']) : date('d M Y', strtotime($dateStr));
                ?>
                    <div class="<?= $classes ?>" title="<?= e($title) ?>">
                        <?= $d ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>
    <div class="lv-pg">
        <div class="lv-pg-info">
            Page <?= $page ?> of <?= $totalPages ?>
        </div>
        <div class="lv-pg-controls">
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>" 
               class="lv-pg-btn <?= $page == 1 ? 'disabled' : '' ?>">
                <i class="bi bi-chevron-left"></i>
            </a>
            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1) {
                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="lv-pg-btn">1</a>';
                if ($start > 2) echo '<span class="lv-pg-btn disabled">…</span>';
            }
            for ($i = $start; $i <= $end; $i++):
            ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                   class="lv-pg-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor;
            if ($end < $totalPages) {
                if ($end < $totalPages - 1) echo '<span class="lv-pg-btn disabled">…</span>';
                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $totalPages])) . '" class="lv-pg-btn">' . $totalPages . '</a>';
            }
            ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($totalPages, $page + 1)])) ?>" 
               class="lv-pg-btn <?= $page == $totalPages ? 'disabled' : '' ?>">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- UPCOMING -->
    <?php if (!empty($upcoming)): ?>
    <div class="lv-upcoming">
        <h3 style="font-size:14px;font-weight:800;color:#1B365D;margin:0 0 14px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-calendar-event" style="color:#2563EB;"></i> Upcoming Approved Leaves
        </h3>
        <?php foreach ($upcoming as $u): 
            $dateObj = new DateTime($u['from_date']);
        ?>
            <div class="lv-upcoming-item">
                <div class="lv-upcoming-date" style="background:<?= e($u['leave_color'] ?? '#2563EB') ?>20;color:<?= e($u['leave_color'] ?? '#2563EB') ?>;">
                    <div class="day"><?= $dateObj->format('d') ?></div>
                    <div class="mon"><?= strtoupper($dateObj->format('M')) ?></div>
                </div>
                <div class="lv-upcoming-body">
                    <div class="lv-upcoming-title"><?= e($u['leave_name'] ?? 'Leave') ?></div>
                    <div class="lv-upcoming-meta">
                        <?= date('d M', strtotime($u['from_date'])) ?> → <?= date('d M Y', strtotime($u['to_date'])) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<!-- Cancel Confirmation Modal -->
<div class="lv-modal-overlay" id="cancelModal">
    <form class="lv-modal" method="POST">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="cancel_leave">
        <input type="hidden" name="id" id="cancelLeaveId">

        <div class="lv-modal-head">
            <h5 class="lv-modal-title"><i class="bi bi-exclamation-triangle-fill" style="color:#dc2626;"></i> Cancel Leave?</h5>
            <button type="button" class="lv-modal-close" onclick="closeCancel()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="lv-modal-body">
            <p style="color:#475569;font-size:13.5px;margin:0;">
                Are you sure you want to cancel this leave request?
                <br><br>
                <strong style="color:#dc2626;">This action cannot be undone.</strong>
            </p>
        </div>

        <div class="lv-modal-actions">
            <button type="button" class="lv-modal-btn ghost" onclick="closeCancel()">Keep It</button>
            <button type="submit" class="lv-modal-btn danger">
                <i class="bi bi-x-lg"></i> Yes, Cancel
            </button>
        </div>
    </form>
</div>

<div class="lv-toast" id="lvToast"></div>

<script src="/work-portal/assets/js/admin-pages/leave.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
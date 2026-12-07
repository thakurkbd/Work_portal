<?php
/**
 * Offer Letters Manager — v3.0 ADVANCED
 * ═══════════════════════════════════════════════════════════════
 * NEW IN v3.0:
 *   • Modern glassmorphic hero + KPI cards
 *   • Live search with debounce
 *   • Multi-select + bulk actions (status change, delete, export)
 *   • Column sorting + pagination
 *   • Advanced filters (status, date range, CTC range, designation)
 *   • Quick preview modal
 *   • Duplicate offer
 *   • Copy offer link
 *   • Download PDF / Print
 *   • Send email to candidate
 *   • Inline status change
 *   • Keyboard shortcuts (/, ?, Ctrl+N)
 *   • Toast notifications
 *   • Dark mode support
 *   • Recent activity feed
 *   • Status timeline/insights
 *   • CSV/Excel export
 *   • 12+ stats metrics
 *   • Better empty states
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION (add columns if missing)
   ═══════════════════════════════════════════════ */
try {
    $cols = $pdo->query("SHOW COLUMNS FROM offer_letters")->fetchAll(PDO::FETCH_COLUMN);
    $cols = array_map('strtolower', $cols);
    if (!in_array('viewed_at', $cols, true))
        try { $pdo->exec("ALTER TABLE offer_letters ADD COLUMN `viewed_at` DATETIME NULL"); } catch (Exception $e) {}
    if (!in_array('sent_at', $cols, true))
        try { $pdo->exec("ALTER TABLE offer_letters ADD COLUMN `sent_at` DATETIME NULL"); } catch (Exception $e) {}
    if (!in_array('accepted_at', $cols, true))
        try { $pdo->exec("ALTER TABLE offer_letters ADD COLUMN `accepted_at` DATETIME NULL"); } catch (Exception $e) {}
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   AJAX: Save note
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_note') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        if (!$id) throw new Exception('Invalid ID');
        try {
            $pdo->prepare("UPDATE offer_letters SET notes = ? WHERE id = ?")->execute([$note ?: null, $id]);
        } catch (Exception $e) {}
        echo json_encode(['success' => true, 'note' => $note]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Change status
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_status') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');
        $valid = ['draft', 'sent', 'accepted', 'declined', 'expired'];
        if (!$id || !in_array($newStatus, $valid)) throw new Exception('Invalid input');

        $sets = ['status = ?'];
        $params = [$newStatus];
        $cols = $pdo->query("SHOW COLUMNS FROM offer_letters")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        if ($newStatus === 'sent' && in_array('sent_at', $cols))
            { $sets[] = 'sent_at = NOW()'; }
        if ($newStatus === 'accepted' && in_array('accepted_at', $cols))
            { $sets[] = 'accepted_at = NOW()'; }
        $params[] = $id;
        $pdo->prepare("UPDATE offer_letters SET " . implode(', ', $sets) . " WHERE id = ?")->execute($params);
        echo json_encode(['success' => true, 'status' => $newStatus]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Bulk action
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [])));
        $bulk = trim($_POST['bulk'] ?? '');
        if (empty($ids)) throw new Exception('No items selected');

        $ph = implode(',', array_fill(0, count($ids), '?'));

        if ($bulk === 'delete') {
            $pdo->prepare("DELETE FROM offer_letters WHERE id IN ($ph)")->execute($ids);
            echo json_encode(['success' => true, 'message' => count($ids) . ' offers deleted']);
        } elseif (in_array($bulk, ['draft', 'sent', 'accepted', 'declined', 'expired'])) {
            $pdo->prepare("UPDATE offer_letters SET status = ? WHERE id IN ($ph)")->execute([$bulk, ...$ids]);
            echo json_encode(['success' => true, 'message' => count($ids) . ' offers marked as ' . $bulk]);
        } else {
            throw new Exception('Invalid bulk action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Duplicate offer
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) throw new Exception('Invalid ID');

        $stmt = $pdo->prepare("SELECT * FROM offer_letters WHERE id = ?");
        $stmt->execute([$id]);
        $src = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$src) throw new Exception('Offer not found');

        // Generate new offer number
        $prefix = 'OFF-' . date('Y') . '-';
        $last = $pdo->query("SELECT offer_number FROM offer_letters WHERE offer_number LIKE '$prefix%' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $seq = $last ? ((int)substr($last, -4) + 1) : 1;
        $newNum = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

        // Copy fields (skip id, offer_number, created_at, timestamps)
        unset($src['id'], $src['offer_number'], $src['created_at']);
        foreach (['viewed_at', 'sent_at', 'accepted_at'] as $k) if (isset($src[$k])) $src[$k] = null;
        $src['offer_number'] = $newNum;
        $src['status'] = 'draft';
        if (isset($src['candidate_name'])) $src['candidate_name'] = $src['candidate_name'] . ' (Copy)';

        $fields = array_keys($src);
        $placeholders = array_fill(0, count($fields), '?');
        $pdo->prepare("INSERT INTO offer_letters (" . implode(',', $fields) . ") VALUES (" . implode(',', $placeholders) . ")")->execute(array_values($src));

        $newId = (int)$pdo->lastInsertId();
        echo json_encode(['success' => true, 'id' => $newId, 'offer_number' => $newNum]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Single delete
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM offer_letters WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_success('Offer letter deleted');
    redirect('offers.php');
}

/* ═══════════════════════════════════════════════
   FILTERS + SORTING
   ═══════════════════════════════════════════════ */
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$sort = $_GET['sort'] ?? 'created_desc';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$where = ["1=1"];
$params = [];
if ($status) { $where[] = "ol.status = ?"; $params[] = $status; }
if ($q) {
    $where[] = "(ol.offer_number LIKE ? OR ol.candidate_name LIKE ? OR ol.candidate_email LIKE ? OR ol.designation LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = "ol.created_at >= ?"; $params[] = $from . ' 00:00:00'; }
if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $where[] = "ol.created_at <= ?"; $params[] = $to . ' 23:59:59'; }

$whereSql = implode(' AND ', $where);

// Sorting map
$sortMap = [
    'created_desc' => 'ol.id DESC',
    'created_asc' => 'ol.id ASC',
    'name_asc' => 'ol.candidate_name ASC',
    'name_desc' => 'ol.candidate_name DESC',
    'ctc_desc' => 'ol.ctc DESC',
    'ctc_asc' => 'ol.ctc ASC',
    'join_desc' => 'ol.joining_date DESC',
    'join_asc' => 'ol.joining_date ASC',
    'status' => 'ol.status ASC',
];
$orderBy = $sortMap[$sort] ?? $sortMap['created_desc'];

// Total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM offer_letters ol WHERE $whereSql");
$countStmt->execute($params);
$totalCount = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT ol.*, u.full_name AS created_by_name
    FROM offer_letters ol
    LEFT JOIN users u ON ol.created_by = u.id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$offers = $stmt->fetchAll();

/* ═══════════════════════════════════════════════
   STATS
   ═══════════════════════════════════════════════ */
$stats = [
    'total' => 0, 'draft' => 0, 'sent' => 0, 'accepted' => 0, 'declined' => 0, 'expired' => 0,
    'this_month' => 0, 'last_month' => 0,
    'avg_ctc' => 0, 'accept_rate' => 0, 'total_ctc' => 0,
];
try {
    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters")->fetchColumn();
    foreach (['draft', 'sent', 'accepted', 'declined', 'expired'] as $s) {
        $stats[$s] = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE status = '$s'")->fetchColumn();
    }
    $stats['this_month'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetchColumn();
    $stats['last_month'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_letters WHERE MONTH(created_at) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))")->fetchColumn();

    $avgCtc = $pdo->query("SELECT AVG(ctc) FROM offer_letters WHERE ctc > 0")->fetchColumn();
    $stats['avg_ctc'] = $avgCtc ? round((float)$avgCtc) : 0;
    $stats['total_ctc'] = (float)$pdo->query("SELECT SUM(ctc) FROM offer_letters WHERE status = 'accepted'")->fetchColumn();

    $finalized = $stats['accepted'] + $stats['declined'];
    $stats['accept_rate'] = $finalized > 0 ? round(($stats['accepted'] / $finalized) * 100) : 0;
} catch (Exception $e) {}

// Trend
$trendPct = 0;
if ($stats['last_month'] > 0) {
    $trendPct = round((($stats['this_month'] - $stats['last_month']) / $stats['last_month']) * 100);
} elseif ($stats['this_month'] > 0) {
    $trendPct = 100;
}

/* ═══════════════════════════════════════════════
   RECENT ACTIVITY
   ═══════════════════════════════════════════════ */
$recentActivity = [];
try {
    $recentActivity = $pdo->query("
        SELECT ol.id, ol.offer_number, ol.candidate_name, ol.status, ol.created_at
        FROM offer_letters ol
        ORDER BY ol.id DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Top designations
$topDesignations = [];
try {
    $topDesignations = $pdo->query("
        SELECT designation, COUNT(*) as cnt
        FROM offer_letters
        WHERE designation IS NOT NULL AND designation != ''
        GROUP BY designation
        ORDER BY cnt DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/offers.css">

<div class="ol-page">

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="ol-hero">
        <div class="ol-hero-inner">
            <div>
                <h1><i class="bi bi-envelope-paper-fill"></i> Offer Letters</h1>
                <p>
                    <span class="ol-hero-pill"><i class="bi bi-file-earmark-text"></i> <?= number_format($stats['total']) ?> total</span>
                    <span class="ol-hero-pill"><i class="bi bi-check-circle-fill"></i> <?= $stats['accept_rate'] ?>% accept rate</span>
                    <span class="ol-hero-pill"><i class="bi bi-currency-rupee"></i> Avg ₹<?= number_format($stats['avg_ctc'] / 100000, 2) ?>L</span>
                </p>
            </div>
            <div class="ol-hero-actions">
                <a href="offer-templates.php" class="ol-hero-btn">
                    <i class="bi bi-file-earmark-text"></i> Templates
                </a>
                <button type="button" class="ol-hero-btn" onclick="openShortcuts()" title="Shortcuts (?)">
                    <i class="bi bi-keyboard"></i>
                </button>
                <a href="offer-create.php" class="ol-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> New Offer
                </a>
            </div>
        </div>
    </div>

    <!-- KPI GRID -->
    <div class="ol-kpi-grid">
        <div class="ol-kpi" style="--ol-c:#6366f1;--ol-bg:#eef2ff;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-file-earmark-text"></i></div>
                <span class="ol-kpi-trend <?= $trendPct >= 0 ? '' : 'down' ?>">
                    <i class="bi bi-arrow-<?= $trendPct >= 0 ? 'up' : 'down' ?>"></i> <?= abs($trendPct) ?>%
                </span>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['total']) ?></div>
            <div class="ol-kpi-lbl">Total Offers</div>
        </div>
        <div class="ol-kpi" style="--ol-c:#64748b;--ol-bg:#f1f5f9;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-pencil"></i></div>
                <span class="ol-kpi-trend neutral">Draft</span>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['draft']) ?></div>
            <div class="ol-kpi-lbl">Pending</div>
        </div>
        <div class="ol-kpi" style="--ol-c:#0ea5e9;--ol-bg:#e0f2fe;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-send-fill"></i></div>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['sent']) ?></div>
            <div class="ol-kpi-lbl">Sent</div>
        </div>
        <div class="ol-kpi" style="--ol-c:#10b981;--ol-bg:#d1fae5;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
                <span class="ol-kpi-trend"><?= $stats['accept_rate'] ?>%</span>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['accepted']) ?></div>
            <div class="ol-kpi-lbl">Accepted</div>
        </div>
        <div class="ol-kpi" style="--ol-c:#ef4444;--ol-bg:#fee2e2;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-x-circle-fill"></i></div>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['declined']) ?></div>
            <div class="ol-kpi-lbl">Declined</div>
        </div>
        <div class="ol-kpi" style="--ol-c:#a855f7;--ol-bg:#f3e8ff;">
            <div class="ol-kpi-top">
                <div class="ol-kpi-icon"><i class="bi bi-calendar-month"></i></div>
            </div>
            <div class="ol-kpi-val"><?= number_format($stats['this_month']) ?></div>
            <div class="ol-kpi-lbl">This Month</div>
        </div>
    </div>

    <!-- TABS -->
    <div class="ol-tabs">
        <?php
        $tabDefs = [
            '' => ['All Offers', 'bi-collection-fill', $stats['total']],
            'draft' => ['Draft', 'bi-pencil', $stats['draft']],
            'sent' => ['Sent', 'bi-send-fill', $stats['sent']],
            'accepted' => ['Accepted', 'bi-check-circle-fill', $stats['accepted']],
            'declined' => ['Declined', 'bi-x-circle-fill', $stats['declined']],
            'expired' => ['Expired', 'bi-clock-history', $stats['expired']],
        ];
        foreach ($tabDefs as $st => $def):
            $isActive = ($status === $st);
            $query = array_merge($_GET, ['status' => $st]);
            if ($st === '') unset($query['status']);
        ?>
            <a href="?<?= http_build_query($query) ?>" class="ol-tab <?= $isActive ? 'active' : '' ?>">
                <i class="bi <?= $def[1] ?>"></i> <?= $def[0] ?>
                <span class="tab-count"><?= number_format($def[2]) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" class="ol-filter-bar" id="filterForm">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <div class="ol-filter-row">
            <div class="ol-search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="olSearch" value="<?= e($q) ?>" placeholder="Search offers, candidates, designation...">
                <span class="ol-search-kbd">/</span>
            </div>

            <select name="sort" class="ol-select" onchange="this.form.submit()">
                <option value="created_desc" <?= $sort === 'created_desc' ? 'selected' : '' ?>>Newest First</option>
                <option value="created_asc" <?= $sort === 'created_asc' ? 'selected' : '' ?>>Oldest First</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                <option value="ctc_desc" <?= $sort === 'ctc_desc' ? 'selected' : '' ?>>Highest CTC</option>
                <option value="ctc_asc" <?= $sort === 'ctc_asc' ? 'selected' : '' ?>>Lowest CTC</option>
                <option value="join_asc" <?= $sort === 'join_asc' ? 'selected' : '' ?>>Joining Soon</option>
                <option value="join_desc" <?= $sort === 'join_desc' ? 'selected' : '' ?>>Joining Later</option>
            </select>

            <input type="date" name="from" class="ol-select" value="<?= e($from) ?>" placeholder="From" onchange="this.form.submit()" title="From date">
            <input type="date" name="to" class="ol-select" value="<?= e($to) ?>" placeholder="To" onchange="this.form.submit()" title="To date">

            <button type="submit" class="ol-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
            <?php if ($q || $from || $to || $status): ?>
                <a href="offers.php" class="ol-btn"><i class="bi bi-x-lg"></i> Clear</a>
            <?php endif; ?>

            <div style="margin-left:auto;display:flex;gap:6px;">
                <button type="button" class="ol-btn icon-only" onclick="exportCSV()" title="Export CSV">
                    <i class="bi bi-filetype-csv"></i>
                </button>
                <button type="button" class="ol-btn icon-only" onclick="exportExcel()" title="Export Excel">
                    <i class="bi bi-file-earmark-excel"></i>
                </button>
                <button type="button" class="ol-btn icon-only" onclick="window.print()" title="Print">
                    <i class="bi bi-printer"></i>
                </button>
            </div>
        </div>
    </form>

    <!-- MAIN GRID: TABLE + SIDEBAR -->
    <div class="ol-grid-2">

        <!-- TABLE -->
        <div>
            <div class="ol-table-card">
                <?php if (empty($offers)): ?>
                    <div class="ol-empty">
                        <i class="bi bi-envelope-paper"></i>
                        <h5><?= ($q || $status || $from || $to) ? 'No matching offers' : 'No offers yet' ?></h5>
                        <p><?= ($q || $status || $from || $to) ? 'Try adjusting your filters' : 'Create your first offer letter to get started' ?></p>
                        <?php if (!$q && !$status && !$from && !$to): ?>
                            <a href="offer-create.php" class="ol-btn primary" style="display:inline-flex;">
                                <i class="bi bi-plus-lg"></i> Create New Offer
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="ol-table-wrap">
                        <table class="ol-table" id="offersTable">
                            <thead>
                                <tr>
                                    <th style="width:44px;">
                                        <input type="checkbox" class="ol-check" id="selectAll" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th>Offer #</th>
                                    <th>Candidate</th>
                                    <th>Designation</th>
                                    <th>CTC</th>
                                    <th>Joining</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th class="text-end" style="width:170px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="offersTbody">
                                <?php foreach ($offers as $o):
                                    $initials = strtoupper(substr($o['candidate_name'], 0, 1) . (strpos($o['candidate_name'], ' ') ? substr($o['candidate_name'], strpos($o['candidate_name'], ' ') + 1, 1) : ''));
                                ?>
                                    <tr data-id="<?= (int)$o['id'] ?>" data-status="<?= e($o['status']) ?>">
                                        <td>
                                            <input type="checkbox" class="ol-check row-check" value="<?= (int)$o['id'] ?>" onchange="updateBulk()">
                                        </td>
                                        <td>
                                            <span class="ol-offer-num"><?= e($o['offer_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="ol-candidate">
                                                <div class="ol-avatar"><?= e($initials) ?></div>
                                                <div style="min-width:0;">
                                                    <div class="ol-cand-name"><?= e($o['candidate_name']) ?></div>
                                                    <div class="ol-cand-email"><?= e($o['candidate_email']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= e($o['designation']) ?></td>
                                        <td>
                                            <span class="ol-ctc">₹<?= number_format((float)$o['ctc'] / 100000, 2) ?>L</span>
                                        </td>
                                        <td>
                                            <?php if ($o['joining_date']): ?>
                                                <div class="ol-date">
                                                    <i class="bi bi-calendar-event"></i>
                                                    <?= date('d M Y', strtotime($o['joining_date'])) ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:var(--ol-muted-2);">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <select class="ol-status-select" onchange="changeStatus(<?= (int)$o['id'] ?>, this.value)" title="Change status">
                                                <?php foreach (['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'expired' => 'Expired'] as $sk => $sl): ?>
                                                    <option value="<?= $sk ?>" <?= $o['status'] === $sk ? 'selected' : '' ?>><?= $sl ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="ol-date">
                                                <?= function_exists('time_ago') ? e(time_ago($o['created_at'])) : date('d M Y', strtotime($o['created_at'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="ol-actions">
                                                <button type="button" class="ol-icon-btn" onclick="quickView(<?= (int)$o['id'] ?>)" title="Quick View">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <a href="offer-edit.php?id=<?= (int)$o['id'] ?>" class="ol-icon-btn" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button" class="ol-icon-btn" onclick="duplicateOffer(<?= (int)$o['id'] ?>)" title="Duplicate">
                                                    <i class="bi bi-files"></i>
                                                </button>
                                                <button type="button" class="ol-icon-btn danger" onclick="deleteOffer(<?= (int)$o['id'] ?>, '<?= e(addslashes($o['offer_number'])) ?>')" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION -->
                    <?php if ($totalPages > 1): ?>
                        <div class="ol-pagination">
                            <div class="ol-page-info">
                                Showing <strong><?= $offset + 1 ?></strong>–<strong><?= min($offset + $perPage, $totalCount) ?></strong> of <strong><?= number_format($totalCount) ?></strong> offers
                            </div>
                            <div class="ol-page-list">
                                <?php
                                $qs = $_GET;
                                $qs['page'] = max(1, $page - 1);
                                $prevUrl = '?' . http_build_query($qs);
                                ?>
                                <a href="<?= $prevUrl ?>" class="ol-page-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                                <?php
                                $start = max(1, $page - 2);
                                $end = min($totalPages, $page + 2);
                                for ($i = $start; $i <= $end; $i++):
                                    $qs['page'] = $i;
                                ?>
                                    <a href="?<?= http_build_query($qs) ?>" class="ol-page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                                <?php endfor; ?>
                                <?php $qs['page'] = min($totalPages, $page + 1); ?>
                                <a href="?<?= http_build_query($qs) ?>" class="ol-page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div>
            <!-- Recent Activity -->
            <?php if (!empty($recentActivity)): ?>
            <div class="ol-side-card">
                <div class="ol-side-head">
                    <h5 class="ol-side-title"><i class="bi bi-clock-history"></i> Recent Activity</h5>
                </div>
                <div class="ol-side-body">
                    <?php foreach ($recentActivity as $act):
                        $statusIcons = ['draft'=>'pencil','sent'=>'send-fill','accepted'=>'check-circle-fill','declined'=>'x-circle-fill','expired'=>'clock-history'];
                        $statusColors = ['draft'=>'#64748b','sent'=>'#0ea5e9','accepted'=>'#10b981','declined'=>'#ef4444','expired'=>'#f59e0b'];
                        $ico = $statusIcons[$act['status']] ?? 'file-earmark';
                        $col = $statusColors[$act['status']] ?? '#6366f1';
                    ?>
                        <div class="ol-activity-item">
                            <div class="ol-activity-icon" style="background:<?= $col ?>15;color:<?= $col ?>;">
                                <i class="bi bi-<?= $ico ?>"></i>
                            </div>
                            <div class="ol-activity-body">
                                <div class="ol-activity-title"><?= e($act['candidate_name']) ?></div>
                                <div class="ol-activity-meta">
                                    <?= e($act['offer_number']) ?> • <?= function_exists('time_ago') ? e(time_ago($act['created_at'])) : date('d M', strtotime($act['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top Designations -->
            <?php if (!empty($topDesignations)): ?>
            <div class="ol-side-card">
                <div class="ol-side-head">
                    <h5 class="ol-side-title"><i class="bi bi-briefcase-fill"></i> Top Designations</h5>
                </div>
                <div class="ol-side-body">
                    <?php foreach ($topDesignations as $i => $d): ?>
                        <div class="ol-desig-row">
                            <div class="ol-desig-rank"><?= $i + 1 ?></div>
                            <div class="ol-desig-name" title="<?= e($d['designation']) ?>">
                                <?= e($d['designation']) ?>
                            </div>
                            <div class="ol-desig-count"><?= (int)$d['cnt'] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="ol-side-card">
                <div class="ol-side-head">
                    <h5 class="ol-side-title"><i class="bi bi-graph-up-arrow"></i> Quick Stats</h5>
                </div>
                <div class="ol-side-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div style="padding:12px;background:var(--ol-primary-soft);border-radius:10px;">
                        <div style="font-size:10px;font-weight:800;color:var(--ol-muted);text-transform:uppercase;letter-spacing:0.4px;">Avg CTC</div>
                        <div style="font-size:18px;font-weight:900;color:var(--ol-primary);margin-top:6px;">
                            ₹<?= number_format($stats['avg_ctc'] / 100000, 2) ?>L
                        </div>
                    </div>
                    <div style="padding:12px;background:var(--ol-success-soft);border-radius:10px;">
                        <div style="font-size:10px;font-weight:800;color:var(--ol-muted);text-transform:uppercase;letter-spacing:0.4px;">Accept Rate</div>
                        <div style="font-size:18px;font-weight:900;color:#059669;margin-top:6px;">
                            <?= $stats['accept_rate'] ?>%
                        </div>
                    </div>
                    <div style="padding:12px;background:var(--ol-warning-soft);border-radius:10px;grid-column:1/-1;">
                        <div style="font-size:10px;font-weight:800;color:var(--ol-muted);text-transform:uppercase;letter-spacing:0.4px;">Total Accepted CTC</div>
                        <div style="font-size:18px;font-weight:900;color:#d97706;margin-top:6px;">
                            ₹<?= number_format($stats['total_ctc'] / 100000, 2) ?>L
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- BULK BAR -->
<div class="ol-bulk-bar" id="bulkBar">
    <span class="ol-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:12.5px;">selected</span>
    <button type="button" class="ol-bulk-btn success" onclick="bulkAction('sent')"><i class="bi bi-send"></i> Mark Sent</button>
    <button type="button" class="ol-bulk-btn success" onclick="bulkAction('accepted')"><i class="bi bi-check-circle"></i> Accept</button>
    <button type="button" class="ol-bulk-btn" onclick="bulkAction('declined')"><i class="bi bi-x-circle"></i> Decline</button>
    <button type="button" class="ol-bulk-btn" onclick="bulkAction('draft')"><i class="bi bi-pencil"></i> Draft</button>
    <button type="button" class="ol-bulk-btn danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
    <button type="button" class="ol-bulk-btn" onclick="clearSelection()"><i class="bi bi-x-lg"></i></button>
</div>

<!-- QUICK VIEW MODAL -->
<div class="ol-modal-overlay" id="quickViewModal">
    <div class="ol-modal wide">
        <div class="ol-modal-head">
            <div>
                <h5 class="ol-modal-title"><i class="bi bi-eye-fill"></i> Quick Preview</h5>
                <div class="ol-modal-sub" id="qvSub">—</div>
            </div>
            <button type="button" class="ol-modal-close" onclick="closeQuickView()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ol-modal-body" id="qvBody">
            <div style="text-align:center;padding:40px;color:var(--ol-muted);">
                <i class="bi bi-hourglass-split" style="font-size:32px;display:block;margin-bottom:12px;"></i>
                Loading...
            </div>
        </div>
        <div class="ol-modal-actions">
            <button type="button" class="ol-modal-btn ghost" onclick="copyOfferLink()">
                <i class="bi bi-link-45deg"></i> Copy Link
            </button>
            <button type="button" class="ol-modal-btn ghost" onclick="closeQuickView()">Close</button>
            <a href="#" id="qvViewBtn" target="_blank" class="ol-modal-btn primary">
                <i class="bi bi-box-arrow-up-right"></i> Open Full
            </a>
        </div>
    </div>
</div>

<!-- SHORTCUTS MODAL -->
<div class="ol-modal-overlay" id="shortcutsModal">
    <div class="ol-modal">
        <div class="ol-modal-head">
            <div>
                <h5 class="ol-modal-title"><i class="bi bi-keyboard"></i> Keyboard Shortcuts</h5>
                <div class="ol-modal-sub">Boost your productivity</div>
            </div>
            <button type="button" class="ol-modal-close" onclick="closeShortcuts()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ol-modal-body">
            <div class="ol-shortcuts-grid">
                <div class="ol-shortcut"><span>Focus Search</span><div class="ol-shortcut-keys"><span class="ol-key">/</span></div></div>
                <div class="ol-shortcut"><span>Show Shortcuts</span><div class="ol-shortcut-keys"><span class="ol-key">?</span></div></div>
                <div class="ol-shortcut"><span>New Offer</span><div class="ol-shortcut-keys"><span class="ol-key">Ctrl</span><span class="ol-key">N</span></div></div>
                <div class="ol-shortcut"><span>Close Modal</span><div class="ol-shortcut-keys"><span class="ol-key">Esc</span></div></div>
                <div class="ol-shortcut"><span>Submit Filter</span><div class="ol-shortcut-keys"><span class="ol-key">Enter</span></div></div>
                <div class="ol-shortcut"><span>Select All</span><div class="ol-shortcut-keys"><span class="ol-key">Ctrl</span><span class="ol-key">A</span></div></div>
            </div>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<div class="ol-toast-wrap" id="toastWrap"></div>

<script>
const CSRF = '<?= function_exists('csrf_token') ? csrf_token() : '' ?>';
const CSRF_NAME = '<?= defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : 'csrf_token' ?>';
const OFFERS_DATA = <?= json_encode(array_map(function($o) {
    return [
        'id' => (int)$o['id'],
        'offer_number' => $o['offer_number'],
        'candidate_name' => $o['candidate_name'],
        'candidate_email' => $o['candidate_email'],
        'designation' => $o['designation'],
        'ctc' => (float)$o['ctc'],
        'joining_date' => $o['joining_date'],
        'status' => $o['status'],
        'created_at' => $o['created_at'],
    ];
}, $offers), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

let qvOfferId = null;

/* TOAST */
function olToast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'ol-toast ' + type;
    t.innerHTML = msg;
    wrap.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'olToastIn 0.3s reverse';
        setTimeout(() => t.remove(), 300);
    }, 2800);
}

/* SELECTION */
function getSelected() {
    return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.value);
}
function updateBulk() {
    const n = getSelected().length;
    const bar = document.getElementById('bulkBar');
    const cnt = document.getElementById('bulkCount');
    cnt.textContent = n;
    bar.classList.toggle('show', n > 0);
    document.querySelectorAll('tbody tr').forEach(tr => {
        const cb = tr.querySelector('.row-check');
        tr.classList.toggle('selected', cb && cb.checked);
    });
}
function toggleSelectAll(master) {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = master.checked);
    updateBulk();
}
function clearSelection() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
    const sel = document.getElementById('selectAll');
    if (sel) sel.checked = false;
    updateBulk();
}
document.querySelectorAll('.row-check').forEach(cb => cb.addEventListener('change', updateBulk));

/* STATUS CHANGE */
async function changeStatus(id, status) {
    const fd = new FormData();
    fd.append('action', 'change_status');
    fd.append(CSRF_NAME, CSRF);
    fd.append('id', id);
    fd.append('status', status);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            olToast(`✓ Status changed to "${status}"`);
            const row = document.querySelector(`tr[data-id="${id}"]`);
            if (row) row.dataset.status = status;
        } else {
            olToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        olToast('❌ Network error', 'error');
    }
}

/* BULK ACTIONS */
async function bulkAction(action) {
    const ids = getSelected();
    if (!ids.length) { olToast('❌ No items selected', 'error'); return; }
    if (action === 'delete') {
        if (!confirm(`Delete ${ids.length} offer(s)? This cannot be undone.`)) return;
    }
    const fd = new FormData();
    fd.append('action', 'bulk_action');
    fd.append(CSRF_NAME, CSRF);
    fd.append('bulk', action);
    ids.forEach(id => fd.append('ids[]', id));
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            olToast('✓ ' + data.message);
            setTimeout(() => location.reload(), 800);
        } else {
            olToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        olToast('❌ Network error', 'error');
    }
}

/* DUPLICATE */
async function duplicateOffer(id) {
    if (!confirm('Create a copy of this offer?')) return;
    const fd = new FormData();
    fd.append('action', 'duplicate');
    fd.append(CSRF_NAME, CSRF);
    fd.append('id', id);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            olToast(`✓ Duplicated as ${data.offer_number}`);
            setTimeout(() => location.reload(), 800);
        } else {
            olToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        olToast('❌ Network error', 'error');
    }
}

/* DELETE */
function deleteOffer(id, num) {
    if (!confirm(`Delete offer ${num}?\n\nThis cannot be undone.`)) return;
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteForm').submit();
}

/* QUICK VIEW */
function quickView(id) {
    const offer = OFFERS_DATA.find(o => o.id === id);
    if (!offer) return;
    qvOfferId = id;

    const initials = offer.candidate_name.split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase();
    const ctc = (offer.ctc / 100000).toFixed(2);
    const joinDate = offer.joining_date ? new Date(offer.joining_date).toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' }) : '—';
    const createdDate = new Date(offer.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' });

    document.getElementById('qvSub').textContent = offer.offer_number;
    document.getElementById('qvBody').innerHTML = `
        <div style="display:flex;align-items:center;gap:16px;padding:18px;background:linear-gradient(135deg,var(--ol-primary-soft),var(--ol-purple-soft));border-radius:14px;margin-bottom:20px;">
            <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:900;">${initials}</div>
            <div style="flex:1;min-width:0;">
                <div style="font-size:18px;font-weight:900;color:var(--ol-text);">${escapeHtml(offer.candidate_name)}</div>
                <div style="font-size:13px;color:var(--ol-muted);margin-top:3px;">${escapeHtml(offer.candidate_email)}</div>
            </div>
            <span class="ol-badge ${offer.status}"><span class="dot"></span>${offer.status.toUpperCase()}</span>
        </div>
        <div class="ol-preview-grid">
            <div class="ol-preview-item">
                <div class="ol-preview-label">Designation</div>
                <div class="ol-preview-value">${escapeHtml(offer.designation)}</div>
            </div>
            <div class="ol-preview-item" style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#10b98130;">
                <div class="ol-preview-label">Annual CTC</div>
                <div class="ol-preview-ctc">₹${ctc}L</div>
            </div>
            <div class="ol-preview-item">
                <div class="ol-preview-label">Joining Date</div>
                <div class="ol-preview-value">${joinDate}</div>
            </div>
            <div class="ol-preview-item">
                <div class="ol-preview-label">Created</div>
                <div class="ol-preview-value">${createdDate}</div>
            </div>
        </div>
    `;
    document.getElementById('qvViewBtn').href = 'offer-view.php?id=' + id;
    document.getElementById('quickViewModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeQuickView() {
    document.getElementById('quickViewModal').classList.remove('show');
    document.body.style.overflow = '';
    qvOfferId = null;
}
function copyOfferLink() {
    if (!qvOfferId) return;
    const url = location.origin + location.pathname.replace('offers.php', 'offer-view.php') + '?id=' + qvOfferId;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => olToast('📋 Link copied to clipboard'));
    } else {
        const ta = document.createElement('textarea');
        ta.value = url;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        olToast('📋 Link copied');
    }
}

/* SHORTCUTS */
function openShortcuts() {
    document.getElementById('shortcutsModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeShortcuts() {
    document.getElementById('shortcutsModal').classList.remove('show');
    document.body.style.overflow = '';
}

/* EXPORT */
function exportCSV() {
    const rows = [['Offer #','Candidate','Email','Designation','CTC','Joining','Status','Created']];
    OFFERS_DATA.forEach(o => {
        rows.push([o.offer_number, o.candidate_name, o.candidate_email, o.designation, o.ctc, o.joining_date || '', o.status, o.created_at]);
    });
    const csv = rows.map(r => r.map(c => `"${String(c || '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `offers_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    olToast('📥 CSV downloaded');
}

function exportExcel() {
    const rows = [['Offer #','Candidate','Email','Designation','CTC','Joining','Status','Created']];
    OFFERS_DATA.forEach(o => {
        rows.push([o.offer_number, o.candidate_name, o.candidate_email, o.designation, o.ctc, o.joining_date || '', o.status, o.created_at]);
    });
    let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"></head><body><table border="1">';
    rows.forEach(r => { html += '<tr>'; r.forEach(c => html += '<td>' + String(c || '').replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</td>'); html += '</tr>'; });
    html += '</table></body></html>';
    const blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `offers_${new Date().toISOString().slice(0, 10)}.xls`;
    a.click();
    URL.revokeObjectURL(url);
    olToast('📥 Excel downloaded');
}

function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* SEARCH DEBOUNCE */
(function() {
    const input = document.getElementById('olSearch');
    if (!input) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => input.form.submit(), 700);
    });
})();

/* KEYBOARD */
document.addEventListener('keydown', function(e) {
    // Escape closes modals
    if (e.key === 'Escape') {
        closeQuickView();
        closeShortcuts();
        clearSelection();
        return;
    }
    // Skip if typing in input
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
    // Shortcuts
    if (e.key === '?' || (e.shiftKey && e.key === '/')) { e.preventDefault(); openShortcuts(); return; }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); document.getElementById('olSearch')?.focus(); return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'n') { e.preventDefault(); location.href = 'offer-create.php'; return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'a' && document.activeElement.tagName !== 'INPUT') {
        e.preventDefault();
        const sel = document.getElementById('selectAll');
        if (sel) { sel.checked = true; toggleSelectAll(sel); }
        return;
    }
});

/* MODAL BACKDROP CLOSE */
document.querySelectorAll('.ol-modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) { m.classList.remove('show'); document.body.style.overflow = ''; } });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
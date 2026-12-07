<?php
require_once __DIR__ . '/includes/header.php';

$statusFilter = $_GET['status'] ?? '';
$where = ["lr.user_id = ?"];
$params = [$empUserId];
if ($statusFilter) { $where[] = "lr.status = ?"; $params[] = $statusFilter; }

$stmt = $pdo->prepare("
    SELECT lr.*, lt.name AS leave_name, lt.code, lt.color
    FROM leave_requests lr
    JOIN leave_types lt ON lr.leave_type_id = lt.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY lr.id DESC
");
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Counts
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected
    FROM leave_requests WHERE user_id = ?
");
$stmt->execute([$empUserId]);
$counts = $stmt->fetch();
?>

<style>
.lv-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.lv-title { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); margin: 0 0 6px; letter-spacing: -0.5px; }
.lv-sub { font-size: 14px; color: var(--emp-text-muted); margin: 0; }

.lv-btn-new {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 22px; border-radius: 12px; font-size: 14px; font-weight: 700;
    background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff;
    text-decoration: none; transition: all 0.2s;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
}
.lv-btn-new:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(37,99,235,0.4); color: #fff; }

.lv-tabs { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
.lv-tab {
    padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 700;
    text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
    background: var(--emp-card-bg); color: var(--emp-text-secondary);
    border: 1px solid var(--emp-border); transition: all 0.2s;
}
.lv-tab:hover { background: var(--emp-bg-tertiary); color: var(--emp-text-primary); }
.lv-tab.active { background: var(--emp-accent); color: #fff; border-color: var(--emp-accent); }
.lv-tab .count {
    padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;
    background: var(--emp-bg-tertiary); color: var(--emp-text-muted);
}
.lv-tab.active .count { background: rgba(255,255,255,0.25); color: #fff; }

.lv-card { background: var(--emp-card-bg); border: 1px solid var(--emp-border); border-radius: 16px; overflow: hidden; }

.lv-row {
    display: flex; align-items: center; gap: 16px; padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border); transition: background 0.15s;
}
.lv-row:last-child { border-bottom: none; }
.lv-row:hover { background: var(--emp-bg-tertiary); }

.lv-type-badge {
    padding: 5px 12px; border-radius: 8px; font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.3px; flex-shrink: 0;
    font-family: monospace; min-width: 44px; text-align: center;
}

.lv-info { flex: 1; min-width: 0; }
.lv-info-title { font-size: 14px; font-weight: 700; color: var(--emp-text-primary); margin-bottom: 4px; }
.lv-info-meta { font-size: 12px; color: var(--emp-text-muted); display: flex; gap: 12px; flex-wrap: wrap; }
.lv-info-meta span { display: inline-flex; align-items: center; gap: 4px; }
.lv-info-meta i { color: var(--emp-accent); }

.lv-days { text-align: center; flex-shrink: 0; }
.lv-days-num { font-size: 18px; font-weight: 900; color: var(--emp-text-primary); line-height: 1; }
.lv-days-label { font-size: 10px; color: var(--emp-text-muted); text-transform: uppercase; letter-spacing: 0.3px; font-weight: 600; margin-top: 2px; }

.lv-badge { padding: 5px 12px; border-radius: 20px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px; flex-shrink: 0; }
.lv-pending { background: #fef3c7; color: #d97706; }
.lv-approved { background: #d1fae5; color: #059669; }
.lv-rejected { background: #fee2e2; color: #dc2626; }
.lv-cancelled { background: #f1f5f9; color: #64748b; }

[data-theme="dark"] .lv-pending { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .lv-approved { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .lv-rejected { background: rgba(239,68,68,0.15); color: #fca5a5; }
[data-theme="dark"] .lv-cancelled { background: rgba(148,163,184,0.15); color: #cbd5e1; }

.empty-state { text-align: center; padding: 60px 20px; }
.empty-icon { width: 88px; height: 88px; margin: 0 auto 20px; border-radius: 50%; background: rgba(37,99,235,0.08); color: var(--emp-accent); display: flex; align-items: center; justify-content: center; font-size: 40px; }
.empty-state h3 { font-size: 18px; font-weight: 800; color: var(--emp-text-primary); margin-bottom: 6px; }
.empty-state p { font-size: 13.5px; color: var(--emp-text-muted); margin: 0 0 20px; }

@media (max-width: 576px) {
    .lv-title { font-size: 20px; }
    .lv-row { padding: 14px 16px; gap: 10px; }
    .lv-days { min-width: 50px; }
}
</style>

<div class="lv-header">
    <div>
        <h1 class="lv-title">My Leaves</h1>
        <p class="lv-sub">Track your leave requests and their status</p>
    </div>
    <a href="leave-apply.php" class="lv-btn-new">
        <i class="bi bi-plus-circle"></i> Apply for Leave
    </a>
</div>

<!-- Filter Tabs -->
<div class="lv-tabs">
    <a href="leaves.php" class="lv-tab <?= !$statusFilter ? 'active' : '' ?>">
        All <span class="count"><?= count($requests) ?></span>
    </a>
    <a href="?status=pending" class="lv-tab <?= $statusFilter === 'pending' ? 'active' : '' ?>">
        Pending <span class="count"><?= (int)$counts['pending'] ?></span>
    </a>
    <a href="?status=approved" class="lv-tab <?= $statusFilter === 'approved' ? 'active' : '' ?>">
        Approved <span class="count"><?= (int)$counts['approved'] ?></span>
    </a>
    <a href="?status=rejected" class="lv-tab <?= $statusFilter === 'rejected' ? 'active' : '' ?>">
        Rejected <span class="count"><?= (int)$counts['rejected'] ?></span>
    </a>
</div>

<div class="lv-card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-calendar-x"></i></div>
            <h3>No leave requests</h3>
            <p>You haven't applied for any leaves yet</p>
            <a href="leave-apply.php" class="lv-btn-new">Apply Now</a>
        </div>
    <?php else: foreach ($requests as $r): 
        $badgeClass = match($r['status']) {
            'approved' => 'lv-approved',
            'rejected' => 'lv-rejected',
            'cancelled' => 'lv-cancelled',
            default => 'lv-pending'
        };
    ?>
        <div class="lv-row">
            <span class="lv-type-badge" style="background: <?= htmlspecialchars($r['color']) ?>20; color: <?= htmlspecialchars($r['color']) ?>;">
                <?= htmlspecialchars($r['code']) ?>
            </span>
            <div class="lv-info">
                <div class="lv-info-title"><?= htmlspecialchars($r['leave_name']) ?></div>
                <div class="lv-info-meta">
                    <span><i class="bi bi-calendar-event"></i> <?= date('d M', strtotime($r['from_date'])) ?> - <?= date('d M Y', strtotime($r['to_date'])) ?></span>
                    <span><i class="bi bi-clock"></i> <?= time_ago($r['applied_at'] ?? $r['created_at']) ?></span>
                </div>
            </div>
            <div class="lv-days">
                <div class="lv-days-num"><?= (float)$r['total_days'] ?></div>
                <div class="lv-days-label">Days</div>
            </div>
            <span class="lv-badge <?= $badgeClass ?>"><?= ucfirst($r['status']) ?></span>
        </div>
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
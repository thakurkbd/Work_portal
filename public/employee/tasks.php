<?php
require_once __DIR__ . '/includes/header.php';

$statusFilter = $_GET['status'] ?? '';
$where = ["t.assignee_id = ?", "t.deleted_at IS NULL"];
$params = [$empUserId];

if ($statusFilter) {
    $where[] = "s.name = ?";
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("
    SELECT t.*, s.name AS status_name, p.name AS priority_name
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY 
        CASE WHEN t.due_date < CURDATE() AND s.name <> 'Completed' THEN 0 ELSE 1 END,
        t.due_date ASC, t.id DESC
");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Counts
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN s.name = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN s.name = 'Not Started' OR s.name IS NULL THEN 1 ELSE 0 END) AS not_started,
        SUM(CASE WHEN s.name <> 'Completed' AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE t.assignee_id = ? AND t.deleted_at IS NULL
");
$stmt->execute([$empUserId]);
$counts = $stmt->fetch();
?>

<style>
.tasks-header { margin-bottom: 24px; }
.tasks-title { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); margin: 0 0 6px; letter-spacing: -0.5px; }
.tasks-sub { font-size: 14px; color: var(--emp-text-muted); margin: 0; }

.tasks-tabs { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
.tasks-tab {
    padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 700;
    text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
    background: var(--emp-card-bg); color: var(--emp-text-secondary);
    border: 1px solid var(--emp-border); transition: all 0.2s;
}
.tasks-tab:hover { background: var(--emp-bg-tertiary); color: var(--emp-text-primary); }
.tasks-tab.active { background: var(--emp-accent); color: #fff; border-color: var(--emp-accent); }
.tasks-tab .count {
    padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;
    background: var(--emp-bg-tertiary); color: var(--emp-text-muted);
}
.tasks-tab.active .count { background: rgba(255,255,255,0.25); color: #fff; }

.tasks-card {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; overflow: hidden;
}

.task-row {
    display: flex; align-items: center; gap: 14px; padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border); text-decoration: none;
    color: inherit; transition: all 0.2s;
}
.task-row:last-child { border-bottom: none; }
.task-row:hover { background: var(--emp-bg-tertiary); padding-left: 26px; }
.task-bar { width: 4px; height: 48px; border-radius: 2px; flex-shrink: 0; }
.task-bar.critical { background: linear-gradient(180deg, #dc2626, #ef4444); }
.task-bar.high { background: linear-gradient(180deg, #f59e0b, #fbbf24); }
.task-bar.medium { background: linear-gradient(180deg, #2563EB, #3b82f6); }
.task-bar.low { background: linear-gradient(180deg, #94a3b8, #cbd5e1); }

.task-info { flex: 1; min-width: 0; }
.task-id { font-size: 10.5px; color: var(--emp-text-muted); font-weight: 700; letter-spacing: 0.5px; font-family: monospace; margin-bottom: 4px; }
.task-name { font-size: 14px; font-weight: 700; color: var(--emp-text-primary); margin-bottom: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.task-meta { display: flex; gap: 14px; flex-wrap: wrap; font-size: 11.5px; color: var(--emp-text-muted); }
.task-meta span { display: inline-flex; align-items: center; gap: 4px; }
.task-meta i { color: var(--emp-accent); }
.task-meta .overdue { color: #dc2626 !important; font-weight: 700; }
.task-meta .overdue i { color: #dc2626; }

.task-badge {
    padding: 5px 12px; border-radius: 20px; font-size: 10.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.3px; white-space: nowrap;
}
.tb-completed { background: #d1fae5; color: #059669; }
.tb-progress { background: #dbeafe; color: #1e40af; }
.tb-pending { background: #fef3c7; color: #d97706; }
.tb-review { background: #e0e7ff; color: #4338ca; }
.tb-blocked { background: #fee2e2; color: #dc2626; }

[data-theme="dark"] .tb-completed { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .tb-progress { background: rgba(37,99,235,0.2); color: #93c5fd; }
[data-theme="dark"] .tb-pending { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .tb-review { background: rgba(99,102,241,0.2); color: #a5b4fc; }
[data-theme="dark"] .tb-blocked { background: rgba(239,68,68,0.15); color: #fca5a5; }

.empty-state { text-align: center; padding: 60px 20px; }
.empty-icon { width: 88px; height: 88px; margin: 0 auto 20px; border-radius: 50%; background: rgba(37,99,235,0.08); color: var(--emp-accent); display: flex; align-items: center; justify-content: center; font-size: 40px; }
.empty-state h3 { font-size: 18px; font-weight: 800; color: var(--emp-text-primary); margin-bottom: 6px; }
.empty-state p { font-size: 13.5px; color: var(--emp-text-muted); margin: 0; }

@media (max-width: 576px) {
    .tasks-title { font-size: 20px; }
    .task-row { padding: 14px 16px; flex-wrap: wrap; }
    .task-name { font-size: 13px; }
}
</style>

<div class="tasks-header">
    <h1 class="tasks-title">My Tasks</h1>
    <p class="tasks-sub"><?= count($tasks) ?> task<?= count($tasks) != 1 ? 's' : '' ?> assigned to you</p>
</div>

<!-- Filter Tabs -->
<div class="tasks-tabs">
    <a href="tasks.php" class="tasks-tab <?= !$statusFilter ? 'active' : '' ?>">
        All <span class="count"><?= count($tasks) ?></span>
    </a>
    <a href="?status=In Progress" class="tasks-tab <?= $statusFilter === 'In Progress' ? 'active' : '' ?>">
        In Progress <span class="count"><?= (int)$counts['in_progress'] ?></span>
    </a>
    <a href="?status=Not Started" class="tasks-tab <?= $statusFilter === 'Not Started' ? 'active' : '' ?>">
        Not Started <span class="count"><?= (int)$counts['not_started'] ?></span>
    </a>
    <a href="?status=Completed" class="tasks-tab <?= $statusFilter === 'Completed' ? 'active' : '' ?>">
        Completed <span class="count"><?= (int)$counts['completed'] ?></span>
    </a>
</div>

<!-- Tasks List -->
<div class="tasks-card">
    <?php if (empty($tasks)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-check2-circle"></i></div>
            <h3>No tasks found</h3>
            <p>Nothing here for the selected filter</p>
        </div>
    <?php else: foreach ($tasks as $t): 
        $priority = strtolower($t['priority_name'] ?? 'medium');
        $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && ($t['status_name'] ?? '') !== 'Completed';
        $statusClass = match($t['status_name'] ?? '') {
            'Completed' => 'tb-completed',
            'In Progress' => 'tb-progress',
            'Under Review' => 'tb-review',
            'Blocked' => 'tb-blocked',
            default => 'tb-pending'
        };
    ?>
        <div class="task-row">
            <div class="task-bar <?= $priority ?>"></div>
            <div class="task-info">
                <div class="task-id"><?= htmlspecialchars($t['task_id']) ?></div>
                <div class="task-name"><?= htmlspecialchars($t['title']) ?></div>
                <div class="task-meta">
                    <?php if ($t['due_date']): ?>
                        <span class="<?= $isOverdue ? 'overdue' : '' ?>">
                            <i class="bi bi-calendar-event"></i>
                            <?= date('d M Y', strtotime($t['due_date'])) ?>
                            <?= $isOverdue ? ' (Overdue)' : '' ?>
                        </span>
                    <?php endif; ?>
                    <span><i class="bi bi-flag"></i> <?= htmlspecialchars($t['priority_name'] ?? '—') ?></span>
                </div>
            </div>
            <span class="task-badge <?= $statusClass ?>">
                <?= htmlspecialchars($t['status_name'] ?? 'Pending') ?>
            </span>
        </div>
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
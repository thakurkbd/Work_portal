<?php
require_once __DIR__ . '/includes/header.php';

// ============================================================
// GET STATS
// ============================================================
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN s.name = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN s.name <> 'Completed' AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE t.assignee_id = ? AND t.deleted_at IS NULL
");
$stmt->execute([$empUserId]);
$stats = $stmt->fetch();

$stats['total'] = (int)($stats['total'] ?? 0);
$stats['completed'] = (int)($stats['completed'] ?? 0);
$stats['in_progress'] = (int)($stats['in_progress'] ?? 0);
$stats['overdue'] = (int)($stats['overdue'] ?? 0);

// Today attendance
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND attendance_date = CURDATE()");
$stmt->execute([$empUserId]);
$todayAtt = $stmt->fetch();

// Recent tasks
$stmt = $pdo->prepare("
    SELECT t.*, s.name AS status_name, p.name AS priority_name
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    WHERE t.assignee_id = ? AND t.deleted_at IS NULL 
      AND (s.name <> 'Completed' OR s.name IS NULL)
    ORDER BY 
        CASE WHEN t.due_date < CURDATE() THEN 0 ELSE 1 END,
        t.due_date ASC
    LIMIT 5
");
$stmt->execute([$empUserId]);
$myTasks = $stmt->fetchAll();

// Leave balance
$stmt = $pdo->prepare("
    SELECT lb.*, lt.name, lt.code, lt.color
    FROM leave_balance lb
    JOIN leave_types lt ON lb.leave_type_id = lt.id
    WHERE lb.user_id = ? AND lb.year = ?
    ORDER BY lt.id LIMIT 4
");
$stmt->execute([$empUserId, date('Y')]);
$leaves = $stmt->fetchAll();
?>

<style>
/* ============================================================
   DASHBOARD SPECIFIC STYLES
   ============================================================ */

/* Welcome banner */
.dash-welcome {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 50%, #8b5cf6 100%);
    border-radius: 20px;
    padding: 32px;
    color: #fff;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}
.dash-welcome::before {
    content: '';
    position: absolute;
    top: -50%; right: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent 60%);
    border-radius: 50%;
    pointer-events: none;
}
.dash-welcome-inner {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}
.dash-welcome h2 {
    font-size: 26px;
    font-weight: 900;
    margin-bottom: 6px;
    color: #fff;
    letter-spacing: -0.5px;
}
.dash-welcome p {
    font-size: 14px;
    opacity: 0.9;
    margin: 0;
}
.dash-welcome-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.dash-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
    white-space: nowrap;
}
.dash-action-btn.primary {
    background: #fff;
    color: #1B365D;
}
.dash-action-btn.primary:hover {
    background: #f8fafc;
    color: #1B365D;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
.dash-action-btn.secondary {
    background: rgba(255,255,255,0.15);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.25);
}
.dash-action-btn.secondary:hover {
    background: rgba(255,255,255,0.25);
    color: #fff;
    transform: translateY(-2px);
}

/* Stat grid */
.dash-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.dash-stat {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    padding: 22px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s;
}
.dash-stat::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: var(--stat-color, #2563EB);
}
.dash-stat:hover {
    transform: translateY(-4px);
    box-shadow: var(--emp-shadow-lg);
}
.dash-stat-icon {
    width: 48px; height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 14px;
    background: var(--stat-bg, #eff6ff);
    color: var(--stat-color, #2563EB);
}
.dash-stat-label {
    font-size: 11.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.dash-stat-value {
    font-size: 32px;
    font-weight: 900;
    color: var(--emp-text-primary);
    line-height: 1;
    margin-bottom: 4px;
    letter-spacing: -1px;
}
.dash-stat-sub {
    font-size: 12.5px;
    color: var(--emp-text-muted);
}

/* Main grid */
.dash-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    align-items: start;
}

/* Card */
.dash-card {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 20px;
}
.dash-card:last-child { margin-bottom: 0; }
.dash-card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.dash-card-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--emp-text-primary);
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    letter-spacing: -0.2px;
}
.dash-card-title i {
    color: var(--emp-accent);
    font-size: 18px;
}
.dash-card-link {
    font-size: 13px;
    color: var(--emp-accent);
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.dash-card-link:hover {
    gap: 8px;
    color: var(--emp-accent);
}
.dash-card-body {
    padding: 22px;
}

/* Task items */
.task-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 22px;
    border-bottom: 1px solid var(--emp-border);
    text-decoration: none;
    color: inherit;
    transition: all 0.2s;
}
.task-item:last-child { border-bottom: none; }
.task-item:hover {
    background: var(--emp-bg-tertiary);
    padding-left: 26px;
}
.task-bar {
    width: 4px;
    height: 44px;
    border-radius: 2px;
    flex-shrink: 0;
}
.task-bar.critical { background: linear-gradient(180deg, #dc2626, #ef4444); }
.task-bar.high { background: linear-gradient(180deg, #f59e0b, #fbbf24); }
.task-bar.medium { background: linear-gradient(180deg, #2563EB, #3b82f6); }
.task-bar.low { background: linear-gradient(180deg, #94a3b8, #cbd5e1); }

.task-info { flex: 1; min-width: 0; }
.task-id {
    font-size: 10.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
    font-family: monospace;
}
.task-title {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--emp-text-primary);
    margin-bottom: 6px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.task-meta {
    display: flex;
    gap: 14px;
    font-size: 11.5px;
    color: var(--emp-text-muted);
    flex-wrap: wrap;
}
.task-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.task-meta i { color: var(--emp-accent); }
.task-meta .overdue {
    color: #dc2626 !important;
    font-weight: 700;
}
.task-meta .overdue i { color: #dc2626; }

.task-status {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
    flex-shrink: 0;
}
.status-completed { background: #d1fae5; color: #059669; }
.status-progress { background: #dbeafe; color: #1e40af; }
.status-pending { background: #fef3c7; color: #d97706; }
.status-review { background: #e0e7ff; color: #4338ca; }
.status-blocked { background: #fee2e2; color: #dc2626; }

[data-theme="dark"] .status-completed { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .status-progress { background: rgba(37,99,235,0.2); color: #93c5fd; }
[data-theme="dark"] .status-pending { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .status-review { background: rgba(99,102,241,0.2); color: #a5b4fc; }
[data-theme="dark"] .status-blocked { background: rgba(239,68,68,0.15); color: #fca5a5; }

/* Empty state */
.dash-empty {
    text-align: center;
    padding: 44px 20px;
}
.dash-empty-icon {
    width: 72px; height: 72px;
    margin: 0 auto 16px;
    border-radius: 50%;
    background: rgba(16,185,129,0.1);
    color: #10b981;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
}
.dash-empty h4 {
    font-size: 15px;
    font-weight: 700;
    color: var(--emp-text-primary);
    margin-bottom: 6px;
}
.dash-empty p {
    font-size: 13px;
    color: var(--emp-text-muted);
    margin: 0;
}

/* Attendance widget */
.attend-widget {
    text-align: center;
    padding: 8px 0;
}
.attend-icon-wrap {
    width: 72px; height: 72px;
    margin: 0 auto 16px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
}
.attend-icon-wrap.in { background: rgba(16,185,129,0.12); color: #10b981; }
.attend-icon-wrap.out { background: rgba(220,38,38,0.12); color: #dc2626; }
.attend-icon-wrap.pending { background: rgba(245,158,11,0.12); color: #f59e0b; }

.attend-label {
    font-size: 12px;
    color: var(--emp-text-muted);
    font-weight: 600;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.attend-time {
    font-size: 26px;
    font-weight: 900;
    font-family: monospace;
    color: var(--emp-text-primary);
    letter-spacing: -0.5px;
    margin-bottom: 4px;
}
.attend-note {
    font-size: 12.5px;
    color: var(--emp-text-muted);
    margin-bottom: 16px;
}
.attend-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    font-size: 13.5px;
    transition: all 0.2s;
}
.attend-btn.primary {
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
}
.attend-btn.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37,99,235,0.4);
    color: #fff;
}

/* Leave mini cards */
.leave-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
.leave-mini {
    background: var(--emp-bg-tertiary);
    border-radius: 10px;
    padding: 14px;
    text-align: center;
    transition: all 0.2s;
}
.leave-mini:hover {
    transform: translateY(-2px);
    box-shadow: var(--emp-shadow-md);
}
.leave-mini .count {
    font-size: 24px;
    font-weight: 900;
    line-height: 1;
    margin-bottom: 4px;
}
.leave-mini .label {
    font-size: 10.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.leave-mini .code {
    font-size: 10px;
    color: var(--emp-text-muted);
    margin-top: 2px;
    font-family: monospace;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 991px) {
    .dash-grid {
        grid-template-columns: 1fr;
    }
    .dash-welcome {
        padding: 24px;
    }
    .dash-welcome h2 {
        font-size: 22px;
    }
}
@media (max-width: 576px) {
    .dash-welcome { padding: 20px; border-radius: 16px; }
    .dash-welcome h2 { font-size: 20px; }
    .dash-welcome-actions > * { flex: 1; justify-content: center; }
    .dash-stat { padding: 18px; }
    .dash-stat-value { font-size: 26px; }
    .leave-grid { grid-template-columns: 1fr 1fr; }
}
</style>

<!-- ============================================================
     WELCOME BANNER
     ============================================================ -->
<div class="dash-welcome">
    <div class="dash-welcome-inner">
        <div>
            <h2>Hello, <?= htmlspecialchars(explode(' ', $empUser['full_name'])[0]) ?>! 👋</h2>
            <p>
                <?= htmlspecialchars($empUser['designation'] ?? 'Employee') ?>
                <?php if ($empUser['dept_name']): ?>
                    • <?= htmlspecialchars($empUser['dept_name']) ?>
                <?php endif; ?>
                • <?= date('l, d F Y') ?>
            </p>
        </div>
        <div class="dash-welcome-actions">
            <a href="tasks.php" class="dash-action-btn primary">
                <i class="bi bi-list-check"></i> My Tasks
            </a>
            <a href="attendance.php" class="dash-action-btn secondary">
                <i class="bi bi-fingerprint"></i> 
                <?= $todayAtt && $todayAtt['check_in'] ? 'View Attendance' : 'Check In' ?>
            </a>
        </div>
    </div>
</div>

<!-- ============================================================
     STAT CARDS
     ============================================================ -->
<div class="dash-stats">
    <div class="dash-stat" style="--stat-color: #2563EB; --stat-bg: #eff6ff;">
        <div class="dash-stat-icon"><i class="bi bi-list-check"></i></div>
        <div class="dash-stat-label">Total Tasks</div>
        <div class="dash-stat-value"><?= $stats['total'] ?></div>
        <div class="dash-stat-sub">All assigned to you</div>
    </div>

    <div class="dash-stat" style="--stat-color: #059669; --stat-bg: #d1fae5;">
        <div class="dash-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
        <div class="dash-stat-label">Completed</div>
        <div class="dash-stat-value"><?= $stats['completed'] ?></div>
        <div class="dash-stat-sub">Successfully done</div>
    </div>

    <div class="dash-stat" style="--stat-color: #d97706; --stat-bg: #fef3c7;">
        <div class="dash-stat-icon"><i class="bi bi-hourglass-split"></i></div>
        <div class="dash-stat-label">In Progress</div>
        <div class="dash-stat-value"><?= $stats['in_progress'] ?></div>
        <div class="dash-stat-sub">Currently working</div>
    </div>

    <div class="dash-stat" style="--stat-color: #dc2626; --stat-bg: #fee2e2;">
        <div class="dash-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div class="dash-stat-label">Overdue</div>
        <div class="dash-stat-value"><?= $stats['overdue'] ?></div>
        <div class="dash-stat-sub">Needs attention</div>
    </div>
</div>

<!-- ============================================================
     MAIN GRID
     ============================================================ -->
<div class="dash-grid">

    <!-- LEFT: Recent Tasks -->
    <div>
        <div class="dash-card">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="bi bi-clock-history"></i> Recent Tasks
                </h3>
                <a href="tasks.php" class="dash-card-link">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <?php if (empty($myTasks)): ?>
                <div class="dash-empty">
                    <div class="dash-empty-icon">
                        <i class="bi bi-check-lg"></i>
                    </div>
                    <h4>All caught up!</h4>
                    <p>You have no pending tasks.</p>
                </div>
            <?php else: ?>
                <?php foreach ($myTasks as $t): 
                    $priority = strtolower($t['priority_name'] ?? 'medium');
                    $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time();
                    
                    $statusClass = 'status-pending';
                    if (($t['status_name'] ?? '') === 'In Progress') $statusClass = 'status-progress';
                    elseif (($t['status_name'] ?? '') === 'Completed') $statusClass = 'status-completed';
                    elseif (($t['status_name'] ?? '') === 'Under Review') $statusClass = 'status-review';
                    elseif (($t['status_name'] ?? '') === 'Blocked') $statusClass = 'status-blocked';
                ?>
                    <a href="tasks.php?id=<?= $t['id'] ?>" class="task-item">
                        <div class="task-bar <?= $priority ?>"></div>
                        <div class="task-info">
                            <div class="task-id"><?= htmlspecialchars($t['task_id']) ?></div>
                            <div class="task-title"><?= htmlspecialchars($t['title']) ?></div>
                            <div class="task-meta">
                                <?php if ($t['due_date']): ?>
                                    <span class="<?= $isOverdue ? 'overdue' : '' ?>">
                                        <i class="bi bi-calendar-event"></i>
                                        <?= date('d M', strtotime($t['due_date'])) ?>
                                        <?= $isOverdue ? ' (Overdue)' : '' ?>
                                    </span>
                                <?php endif; ?>
                                <span>
                                    <i class="bi bi-flag"></i>
                                    <?= htmlspecialchars($t['priority_name'] ?? 'Medium') ?>
                                </span>
                            </div>
                        </div>
                        <span class="task-status <?= $statusClass ?>">
                            <?= htmlspecialchars($t['status_name'] ?? 'Pending') ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT: Attendance + Leaves -->
    <div>

        <!-- Attendance Widget -->
        <div class="dash-card">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="bi bi-clock-fill"></i> Today
                </h3>
                <span style="font-size: 12.5px; color: var(--emp-text-muted); font-weight: 600;">
                    <?= date('d M Y') ?>
                </span>
            </div>
            <div class="dash-card-body">
                <div class="attend-widget">
                    <?php if ($todayAtt && $todayAtt['check_in'] && !$todayAtt['check_out']): ?>
                        <div class="attend-icon-wrap in">
                            <i class="bi bi-fingerprint"></i>
                        </div>
                        <div class="attend-label">Currently Working</div>
                        <div class="attend-time"><?= date('h:i A', strtotime($todayAtt['check_in'])) ?></div>
                        <div class="attend-note">Checked in</div>
                    
                    <?php elseif ($todayAtt && $todayAtt['check_out']): ?>
                        <div class="attend-icon-wrap out">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="attend-label">Completed</div>
                        <div class="attend-time"><?= number_format($todayAtt['working_hours'], 1) ?>h</div>
                        <div class="attend-note">
                            In <?= date('h:i A', strtotime($todayAtt['check_in'])) ?> • 
                            Out <?= date('h:i A', strtotime($todayAtt['check_out'])) ?>
                        </div>
                    
                    <?php else: ?>
                        <div class="attend-icon-wrap pending">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="attend-label">Not Checked In</div>
                        <div class="attend-time">--:--</div>
                        <div class="attend-note">Start your day by checking in</div>
                    <?php endif; ?>

                    <a href="attendance.php" class="attend-btn primary">
                        <i class="bi bi-fingerprint"></i> 
                        <?= $todayAtt && $todayAtt['check_in'] ? 'View Attendance' : 'Check In Now' ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Leave Balance -->
        <div class="dash-card">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="bi bi-calendar-check"></i> Leave Balance
                </h3>
                <a href="leaves.php" class="dash-card-link">
                    Apply <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="dash-card-body">
                <?php if (empty($leaves)): ?>
                    <div class="dash-empty" style="padding: 24px;">
                        <p>No leave balance data</p>
                    </div>
                <?php else: ?>
                    <div class="leave-grid">
                        <?php foreach ($leaves as $l): ?>
                            <div class="leave-mini">
                                <div class="count" style="color: <?= htmlspecialchars($l['color']) ?>;">
                                    <?= (float)$l['balance'] ?>
                                </div>
                                <div class="label"><?= htmlspecialchars($l['code']) ?></div>
                                <div class="code"><?= (float)$l['allocated'] ?> total</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
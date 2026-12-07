<?php
require_once __DIR__ . '/../config/database.php';

// Check login
$userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
if (!$userId) {
    header('Location: login.php');
    exit;
}

// Fetch user
$stmt = $pdo->prepare("
    SELECT u.*, r.name AS role_name, r.display_name AS role_display, d.name AS dept_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE u.id = ? AND u.is_active = 1 AND (u.deleted_at IS NULL OR u.deleted_at = '0000-00-00 00:00:00')
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// ============================================================
// PERSONAL STATS
// ============================================================

// Task stats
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
$stmt->execute([$userId]);
$taskStats = $stmt->fetch();

$taskStats['completed'] = (int)$taskStats['completed'];
$taskStats['in_progress'] = (int)$taskStats['in_progress'];
$taskStats['overdue'] = (int)$taskStats['overdue'];
$completionRate = $taskStats['total'] > 0 ? round(($taskStats['completed'] / $taskStats['total']) * 100) : 0;

// Today attendance
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND attendance_date = CURDATE()");
$stmt->execute([$userId]);
$todayAtt = $stmt->fetch();

$attendanceStatus = 'Not Checked In';
$attendanceAction = 'checkin';
$checkInTime = null;
if ($todayAtt && $todayAtt['check_in'] && !$todayAtt['check_out']) {
    $attendanceStatus = 'Checked In';
    $attendanceAction = 'checkout';
    $checkInTime = $todayAtt['check_in'];
} elseif ($todayAtt && $todayAtt['check_out']) {
    $attendanceStatus = 'Completed';
    $attendanceAction = 'done';
}

// Leave balance
$stmt = $pdo->prepare("
    SELECT lb.*, lt.name, lt.code, lt.color
    FROM leave_balance lb
    JOIN leave_types lt ON lb.leave_type_id = lt.id
    WHERE lb.user_id = ? AND lb.year = ?
    ORDER BY lt.id LIMIT 4
");
$stmt->execute([$userId, date('Y')]);
$leaves = $stmt->fetchAll();

// My tasks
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
$stmt->execute([$userId]);
$myTasks = $stmt->fetchAll();

// My projects
$stmt = $pdo->prepare("
    SELECT p.*, pm.role_in_project
    FROM project_members pm
    JOIN projects p ON pm.project_id = p.id
    WHERE pm.user_id = ? AND p.status = 'active' AND p.deleted_at IS NULL
    LIMIT 4
");
$stmt->execute([$userId]);
$myProjects = $stmt->fetchAll();

// Unread notifications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$userId]);
$unreadCount = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard — <?= htmlspecialchars($user['full_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: #f4f6fb;
    color: #0f172a;
    min-height: 100vh;
}

/* ============================================================
   TOPBAR
   ============================================================ */
.emp-topbar {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 24px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
}
.emp-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
}
.emp-logo-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
}
.emp-logo-text strong {
    display: block;
    font-size: 15px;
    font-weight: 800;
    color: #1B365D;
    line-height: 1.1;
}
.emp-logo-text small {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
}
.emp-nav {
    display: flex;
    gap: 4px;
    align-items: center;
}
.emp-nav a {
    padding: 8px 14px;
    border-radius: 8px;
    color: #475569;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s;
}
.emp-nav a:hover { background: #f1f5f9; color: #2563EB; }
.emp-nav a.active { background: #eff6ff; color: #2563EB; font-weight: 600; }

.emp-user {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 6px 12px 6px 6px;
    border-radius: 12px;
    background: #f8fafc;
    cursor: pointer;
    border: 1px solid #e2e8f0;
    transition: all 0.15s;
}
.emp-user:hover { background: #f1f5f9; }
.emp-user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563EB, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 700;
    font-size: 14px;
}
.emp-user-name {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.2;
}
.emp-user-role {
    font-size: 11px;
    color: #64748b;
}

.mobile-menu-btn {
    display: none;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f1f5f9;
    border: none;
    font-size: 18px;
    color: #475569;
}

/* ============================================================
   CONTAINER
   ============================================================ */
.emp-container {
    max-width: 1320px;
    margin: 0 auto;
    padding: 28px 24px;
}

/* ============================================================
   WELCOME BANNER
   ============================================================ */
.welcome-banner {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 100%);
    border-radius: 20px;
    padding: 32px;
    color: #fff;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}
.welcome-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.1), transparent);
    border-radius: 50%;
}
.welcome-content {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}
.welcome-banner h1 {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 6px;
    letter-spacing: -0.5px;
}
.welcome-banner p { font-size: 14.5px; opacity: 0.85; margin: 0; }

.attendance-pill {
    background: rgba(255,255,255,0.15);
    padding: 14px 22px;
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    gap: 14px;
}
.attendance-pill .dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 6px rgba(16,185,129,0.25);
    animation: pulse 2s infinite;
}
.attendance-pill.checked-in .dot { background: #f59e0b; box-shadow: 0 0 0 6px rgba(245,158,11,0.25); }
.attendance-pill.done .dot { background: #10b981; }
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* ============================================================
   STAT CARDS
   ============================================================ */
.stat-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}
.emp-stat {
    background: #fff;
    border-radius: 16px;
    padding: 22px;
    border: 1px solid #e2e8f0;
    transition: all 0.2s;
    position: relative;
    overflow: hidden;
}
.emp-stat:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.08);
    border-color: transparent;
}
.emp-stat::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}
.emp-stat.blue::before { background: #2563EB; }
.emp-stat.green::before { background: #10b981; }
.emp-stat.amber::before { background: #f59e0b; }
.emp-stat.red::before { background: #ef4444; }

.emp-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 14px;
}
.emp-stat.blue .emp-stat-icon { background: #dbeafe; color: #1e40af; }
.emp-stat.green .emp-stat-icon { background: #d1fae5; color: #059669; }
.emp-stat.amber .emp-stat-icon { background: #fef3c7; color: #d97706; }
.emp-stat.red .emp-stat-icon { background: #fee2e2; color: #dc2626; }

.emp-stat-label {
    font-size: 11.5px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.emp-stat-value {
    font-size: 28px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -1px;
    line-height: 1;
    margin-bottom: 4px;
}
.emp-stat-sub {
    font-size: 12.5px;
    color: #94a3b8;
}

/* ============================================================
   CARDS
   ============================================================ */
.emp-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    margin-bottom: 24px;
}
.emp-card-header {
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.emp-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #1B365D;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}
.emp-card-title i { color: #2563EB; font-size: 17px; }
.emp-card-body { padding: 22px; }

/* ============================================================
   TASK LIST
   ============================================================ */
.task-list { padding: 0; }
.task-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 22px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
    text-decoration: none;
    color: inherit;
}
.task-item:hover { background: #f8fafc; }
.task-item:last-child { border-bottom: none; }
.task-priority-bar {
    width: 4px;
    height: 40px;
    border-radius: 2px;
    flex-shrink: 0;
}
.task-priority-bar.critical { background: #dc2626; }
.task-priority-bar.high { background: #f59e0b; }
.task-priority-bar.medium { background: #2563EB; }
.task-priority-bar.low { background: #94a3b8; }

.task-info { flex: 1; min-width: 0; }
.task-id {
    font-size: 10.5px;
    color: #94a3b8;
    font-weight: 700;
    margin-bottom: 2px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.task-title {
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
}
.task-meta {
    display: flex;
    gap: 12px;
    font-size: 11.5px;
    color: #64748b;
}
.task-meta span { display: inline-flex; align-items: center; gap: 4px; }
.task-due.overdue { color: #dc2626; font-weight: 600; }

.task-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    flex-shrink: 0;
}
.badge-completed { background: #d1fae5; color: #059669; }
.badge-progress { background: #dbeafe; color: #1e40af; }
.badge-pending { background: #fef3c7; color: #d97706; }
.badge-blocked { background: #fee2e2; color: #dc2626; }

/* ============================================================
   LEAVE GRID
   ============================================================ */
.leave-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
}
.leave-item {
    padding: 16px;
    background: #f8fafc;
    border-radius: 12px;
    text-align: center;
}
.leave-item .count {
    font-size: 26px;
    font-weight: 800;
    color: #1B365D;
    letter-spacing: -1px;
    line-height: 1;
    margin-bottom: 4px;
}
.leave-item .label {
    font-size: 11.5px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

/* ============================================================
   PROJECT CARD
   ============================================================ */
.project-mini {
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 10px;
    transition: all 0.15s;
}
.project-mini:hover {
    border-color: #2563EB;
    background: #f8fafc;
}
.project-mini .title {
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 6px;
}
.project-mini .meta {
    display: flex;
    justify-content: space-between;
    font-size: 11.5px;
    color: #64748b;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .emp-nav { display: none; }
    .mobile-menu-btn { display: flex; align-items: center; justify-content: center; }
}
@media (max-width: 576px) {
    .emp-container { padding: 20px 16px; }
    .welcome-banner { padding: 24px; }
    .welcome-banner h1 { font-size: 22px; }
    .emp-user-name, .emp-user-role { display: none; }
    .emp-user { padding: 4px; }
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="emp-topbar">
    <a href="dashboard.php" class="emp-logo">
        <div class="emp-logo-icon"><i class="bi bi-kanban-fill"></i></div>
        <div class="emp-logo-text">
            <strong>Work Portal</strong>
            <small>Employee Portal</small>
        </div>
    </a>

    <nav class="emp-nav">
        <a href="dashboard.php" class="active"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="/work-portal/admin/attendance.php"><i class="bi bi-clock-fill"></i> Attendance</a>
        <a href="/work-portal/admin/leave.php"><i class="bi bi-calendar-x"></i> Leaves</a>
        <a href="/work-portal/admin/tasks.php"><i class="bi bi-list-check"></i> My Tasks</a>
        <a href="/work-portal/admin/profile.php"><i class="bi bi-person-circle"></i> Profile</a>
    </nav>

    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="/work-portal/admin/notifications.php" style="position: relative; width: 40px; height: 40px; border-radius: 10px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #475569; text-decoration: none;">
            <i class="bi bi-bell"></i>
            <?php if ($unreadCount > 0): ?>
                <span style="position: absolute; top: 4px; right: 4px; background: #dc2626; color: #fff; font-size: 9px; font-weight: 700; padding: 2px 5px; border-radius: 10px; border: 2px solid #fff;"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
            <?php endif; ?>
        </a>

        <div class="dropdown">
            <div class="emp-user" data-bs-toggle="dropdown" style="cursor: pointer;">
                <div class="emp-user-avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                <div>
                    <div class="emp-user-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></div>
                    <div class="emp-user-role"><?= htmlspecialchars($user['role_display'] ?? 'Employee') ?></div>
                </div>
                <i class="bi bi-chevron-down" style="font-size: 12px; color: #64748b;"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <li class="dropdown-header">
                    <strong><?= htmlspecialchars($user['full_name']) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="/work-portal/admin/profile.php"><i class="bi bi-person me-2"></i> My Profile</a></li>
                <li><a class="dropdown-item" href="/work-portal/admin/attendance.php"><i class="bi bi-clock-history me-2"></i> Attendance</a></li>
                <li><a class="dropdown-item" href="/work-portal/admin/leave.php"><i class="bi bi-calendar-x me-2"></i> Leaves</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="emp-container">

    <!-- WELCOME BANNER -->
    <div class="welcome-banner">
        <div class="welcome-content">
            <div>
                <h1>Hello, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>! 👋</h1>
                <p>
                    <?= htmlspecialchars($user['designation'] ?? 'Employee') ?> 
                    <?php if ($user['dept_name']): ?>
                        • <?= htmlspecialchars($user['dept_name']) ?>
                    <?php endif; ?>
                </p>
            </div>

            <div class="attendance-pill <?= $attendanceAction === 'checkout' ? 'checked-in' : ($attendanceAction === 'done' ? 'done' : '') ?>">
                <div class="dot"></div>
                <div>
                    <div style="font-size: 12px; opacity: 0.85;">
                        <?php if ($attendanceAction === 'done'): ?>
                            Worked Today
                        <?php else: ?>
                            Attendance Status
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 15px; font-weight: 700;">
                        <?php if ($attendanceAction === 'checkin'): ?>
                            Not Checked In
                        <?php elseif ($attendanceAction === 'checkout'): ?>
                            Checked In — <?= date('h:i A', strtotime($checkInTime)) ?>
                        <?php else: ?>
                            <?= number_format($todayAtt['working_hours'], 2) ?>h Logged
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($attendanceAction !== 'done'): ?>
                    <a href="/work-portal/admin/attendance.php" style="background: #fff; color: #1B365D; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 700; white-space: nowrap;">
                        <?= $attendanceAction === 'checkin' ? 'Check In' : 'Check Out' ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="stat-row">
        <div class="emp-stat blue">
            <div class="emp-stat-icon"><i class="bi bi-list-check"></i></div>
            <div class="emp-stat-label">Total Tasks</div>
            <div class="emp-stat-value"><?= (int)$taskStats['total'] ?></div>
            <div class="emp-stat-sub">Assigned to me</div>
        </div>

        <div class="emp-stat green">
            <div class="emp-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="emp-stat-label">Completed</div>
            <div class="emp-stat-value"><?= $taskStats['completed'] ?></div>
            <div class="emp-stat-sub"><?= $completionRate ?>% completion rate</div>
        </div>

        <div class="emp-stat amber">
            <div class="emp-stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="emp-stat-label">In Progress</div>
            <div class="emp-stat-value"><?= $taskStats['in_progress'] ?></div>
            <div class="emp-stat-sub">Currently active</div>
        </div>

        <div class="emp-stat red">
            <div class="emp-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="emp-stat-label">Overdue</div>
            <div class="emp-stat-value"><?= $taskStats['overdue'] ?></div>
            <div class="emp-stat-sub">Needs attention</div>
        </div>
    </div>

    <!-- TWO COLUMN LAYOUT -->
    <div style="display: grid; grid-template-columns: 1fr 380px; gap: 24px;">

        <!-- LEFT: My Tasks -->
        <div>
            <div class="emp-card">
                <div class="emp-card-header">
                    <h5 class="emp-card-title"><i class="bi bi-list-task"></i> My Tasks</h5>
                    <a href="/work-portal/admin/tasks.php" style="font-size: 13px; color: #2563EB; text-decoration: none; font-weight: 600;">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <?php if (empty($myTasks)): ?>
                    <div class="emp-card-body text-center py-5">
                        <i class="bi bi-check-circle" style="font-size: 48px; color: #10b981; display: block; margin-bottom: 12px;"></i>
                        <h5 style="font-size: 16px; color: #1e293b; margin-bottom: 4px;">All caught up!</h5>
                        <p style="font-size: 13.5px; color: #64748b; margin: 0;">You have no pending tasks.</p>
                    </div>
                <?php else: ?>
                    <div class="task-list">
                        <?php foreach ($myTasks as $t): 
                            $priority = strtolower($t['priority_name'] ?? 'medium');
                            $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time();
                            $statusClass = 'badge-pending';
                            if (($t['status_name'] ?? '') === 'In Progress') $statusClass = 'badge-progress';
                            elseif (($t['status_name'] ?? '') === 'Completed') $statusClass = 'badge-completed';
                            elseif (($t['status_name'] ?? '') === 'Blocked') $statusClass = 'badge-blocked';
                        ?>
                            <a href="/work-portal/admin/task-detail.php?id=<?= $t['id'] ?>" class="task-item">
                                <div class="task-priority-bar <?= $priority ?>"></div>
                                <div class="task-info">
                                    <div class="task-id"><?= htmlspecialchars($t['task_id']) ?></div>
                                    <div class="task-title"><?= htmlspecialchars($t['title']) ?></div>
                                    <div class="task-meta">
                                        <?php if ($t['due_date']): ?>
                                            <span class="task-due <?= $isOverdue ? 'overdue' : '' ?>">
                                                <i class="bi bi-calendar-event"></i>
                                                <?= date('d M', strtotime($t['due_date'])) ?>
                                                <?= $isOverdue ? '(Overdue)' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <span><i class="bi bi-flag"></i> <?= htmlspecialchars($t['priority_name'] ?? 'Medium') ?></span>
                                    </div>
                                </div>
                                <div class="task-badge <?= $statusClass ?>">
                                    <?= htmlspecialchars($t['status_name'] ?? 'Pending') ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Leave Balance + Projects -->
        <div>
            <!-- Leave Balance -->
            <div class="emp-card">
                <div class="emp-card-header">
                    <h5 class="emp-card-title"><i class="bi bi-calendar-check"></i> Leave Balance</h5>
                    <a href="/work-portal/admin/leave-request.php" style="font-size: 13px; color: #2563EB; text-decoration: none; font-weight: 600;">
                        Apply <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="emp-card-body">
                    <?php if (empty($leaves)): ?>
                        <p style="color: #64748b; font-size: 13px; text-align: center; margin: 0;">No leave data</p>
                    <?php else: ?>
                        <div class="leave-grid">
                            <?php foreach ($leaves as $l): ?>
                                <div class="leave-item">
                                    <div class="count" style="color: <?= htmlspecialchars($l['color']) ?>;">
                                        <?= (float)$l['balance'] ?>
                                    </div>
                                    <div class="label"><?= htmlspecialchars($l['code']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Projects -->
            <div class="emp-card">
                <div class="emp-card-header">
                    <h5 class="emp-card-title"><i class="bi bi-folder-fill"></i> My Projects</h5>
                </div>
                <div class="emp-card-body">
                    <?php if (empty($myProjects)): ?>
                        <p style="color: #64748b; font-size: 13px; text-align: center; margin: 0;">No active projects</p>
                    <?php else: ?>
                        <?php foreach ($myProjects as $p): ?>
                            <a href="/work-portal/admin/project-view.php?id=<?= $p['id'] ?>" style="text-decoration: none; color: inherit;">
                                <div class="project-mini">
                                    <div class="title"><?= htmlspecialchars($p['name']) ?></div>
                                    <div class="meta">
                                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="bi bi-person-badge"></i> <?= htmlspecialchars($p['role_in_project'] ?? 'Member') ?>
                                        </span>
                                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="bi bi-calendar"></i> <?= $p['end_date'] ? date('d M', strtotime($p['end_date'])) : 'No deadline' ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
/**
 * Employee Portal — Modern Header + Sidebar
 * Simplified for employee self-service
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
$empUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
if (!$empUserId) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

// Get user data
$stmt = $pdo->prepare("
    SELECT u.*, r.display_name AS role_display, d.name AS dept_name 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.id = ?
");
$stmt->execute([$empUserId]);
$empUser = $stmt->fetch();

if (!$empUser) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// Unread notifications
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$empUserId]);
    $unreadCount = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// Pending leave count
$pendingLeaves = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$empUserId]);
    $pendingLeaves = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// Open task count
$openTasks = 0;
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tasks t
        LEFT JOIN statuses s ON t.status_id = s.id
        WHERE t.assignee_id = ? AND t.deleted_at IS NULL AND (s.name <> 'Completed' OR s.name IS NULL)
    ");
    $stmt->execute([$empUserId]);
    $openTasks = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// Check attendance today
$todayCheckedIn = false;
try {
    $stmt = $pdo->prepare("SELECT check_in FROM attendance WHERE user_id = ? AND attendance_date = CURDATE()");
    $stmt->execute([$empUserId]);
    $todayCheckedIn = !empty($stmt->fetchColumn());
} catch (Exception $e) {}

$empPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = $empPageTitles[$empPage] ?? ucwords(str_replace('_', ' ', $empPage));

// Helper: check if current page in list
function _is_emp_active($pages) {
    $current = basename($_SERVER['PHP_SELF']);
    return in_array($current, $pages);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — Employee Portal</title>

<!-- Prevent theme flash -->
<script>
(function() {
    try {
        const theme = localStorage.getItem('wp_emp_theme') 
            || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
})();
</script>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
/* ============================================================
   THEME VARIABLES
   ============================================================ */
:root {
    --emp-bg-primary: #f4f6fb;
    --emp-bg-secondary: #ffffff;
    --emp-bg-tertiary: #f8fafc;
    --emp-card-bg: #ffffff;
    --emp-text-primary: #0f172a;
    --emp-text-secondary: #1e293b;
    --emp-text-muted: #64748b;
    --emp-border: #e2e8f0;
    --emp-sidebar-bg: linear-gradient(180deg, #1B365D 0%, #0f2444 100%);
    --emp-shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
    --emp-shadow-md: 0 4px 12px rgba(0,0,0,0.06);
    --emp-shadow-lg: 0 12px 32px rgba(15,36,68,0.1);
    --emp-accent: #2563EB;
    --emp-accent-light: #60a5fa;
}

[data-theme="dark"] {
    --emp-bg-primary: #0a0f1a;
    --emp-bg-secondary: #0f1a2e;
    --emp-bg-tertiary: #1e293b;
    --emp-card-bg: #0f1a2e;
    --emp-text-primary: #f8fafc;
    --emp-text-secondary: #cbd5e1;
    --emp-text-muted: #94a3b8;
    --emp-border: #1e293b;
    --emp-sidebar-bg: linear-gradient(180deg, #050810 0%, #0a0f1a 100%);
    --emp-shadow-sm: 0 1px 3px rgba(0,0,0,0.3);
    --emp-shadow-md: 0 4px 12px rgba(0,0,0,0.4);
    --emp-shadow-lg: 0 12px 32px rgba(0,0,0,0.5);
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', -apple-system, sans-serif;
    background: var(--emp-bg-primary);
    color: var(--emp-text-primary);
    min-height: 100vh;
    overflow-x: hidden;
    transition: background 0.3s, color 0.3s;
}

/* ============================================================
   SIDEBAR
   ============================================================ */
.emp-sidebar {
    position: fixed;
    top: 0; left: 0;
    width: 260px;
    height: 100vh;
    background: var(--emp-sidebar-bg);
    color: #fff;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s ease;
    overflow-y: auto;
}
.emp-sidebar::-webkit-scrollbar { width: 4px; }
.emp-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }
.emp-sidebar::-webkit-scrollbar-track { background: transparent; }

.emp-sidebar-brand {
    padding: 22px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    flex-shrink: 0;
}
.emp-brand-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #2563EB, #60a5fa);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    box-shadow: 0 6px 16px rgba(37,99,235,0.4);
    flex-shrink: 0;
}
.emp-brand-text strong {
    display: block;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -0.3px;
    line-height: 1.2;
}
.emp-brand-text small {
    display: block;
    font-size: 11px;
    color: rgba(255,255,255,0.5);
    font-weight: 500;
    letter-spacing: 0.3px;
    margin-top: 2px;
}

.emp-nav {
    flex: 1;
    padding: 14px 12px;
    overflow-y: auto;
}
.emp-nav-title {
    color: rgba(255,255,255,0.35);
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    padding: 16px 12px 8px;
}
.emp-nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    color: rgba(255,255,255,0.75);
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 500;
    transition: all 0.2s ease;
    margin-bottom: 2px;
    position: relative;
}
.emp-nav-link:hover {
    background: rgba(255,255,255,0.08);
    color: #fff;
    transform: translateX(3px);
}
.emp-nav-link.active {
    background: linear-gradient(135deg, rgba(37,99,235,0.4), rgba(37,99,235,0.2));
    color: #fff;
    font-weight: 700;
    box-shadow: inset 3px 0 0 #60a5fa;
}
.emp-nav-link i {
    font-size: 17px;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}
.emp-nav-link .nav-badge {
    margin-left: auto;
    background: #dc2626;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
    min-width: 18px;
    text-align: center;
}
.emp-nav-link .nav-badge.amber { background: #f59e0b; }
.emp-nav-link .nav-badge.green { background: #10b981; }

/* Collapsible sidebar group */
.emp-nav-group {
    margin-bottom: 2px;
}
.emp-nav-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    background: transparent;
    border: none;
    padding: 11px 14px;
    border-radius: 10px;
    color: rgba(255,255,255,0.75);
    font-size: 13.5px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    text-align: left;
    font-family: inherit;
}
.emp-nav-toggle:hover {
    background: rgba(255,255,255,0.08);
    color: #fff;
}
.emp-nav-toggle .toggle-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
    min-width: 0;
}
.emp-nav-toggle i.toggle-icon {
    font-size: 17px;
    width: 20px;
    text-align: center;
    color: rgba(255,255,255,0.75);
    flex-shrink: 0;
}
.emp-nav-toggle .toggle-arrow {
    font-size: 11px;
    opacity: 0.6;
    transition: transform 0.25s;
    flex-shrink: 0;
}
.emp-nav-group.open .emp-nav-toggle .toggle-arrow {
    transform: rotate(90deg);
}
.emp-nav-group.open .emp-nav-toggle {
    color: #fff;
}
.emp-nav-children {
    display: none;
    padding-left: 8px;
    margin-left: 22px;
    border-left: 2px solid rgba(96,165,250,0.2);
    margin-bottom: 8px;
}
.emp-nav-group.open .emp-nav-children {
    display: block;
    animation: empSlideDown 0.25s ease;
}
@keyframes empSlideDown {
    from { opacity: 0; transform: translateY(-6px); }
    to { opacity: 1; transform: translateY(0); }
}
.emp-nav-children .emp-nav-link {
    padding: 8px 12px;
    font-size: 13px;
    border-radius: 6px;
}
.emp-nav-children .emp-nav-link i {
    font-size: 14px;
    width: 16px;
}

/* Sidebar footer */
.emp-sidebar-footer {
    padding: 16px;
    border-top: 1px solid rgba(255,255,255,0.08);
    flex-shrink: 0;
}
.emp-user-mini {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: rgba(255,255,255,0.05);
    border-radius: 12px;
    transition: background 0.2s;
    text-decoration: none;
    color: inherit;
}
.emp-user-mini:hover {
    background: rgba(255,255,255,0.1);
    color: inherit;
}
.emp-user-avatar {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563EB, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 15px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(37,99,235,0.4);
    color: #fff;
}
.emp-user-info { flex: 1; min-width: 0; }
.emp-user-name {
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
    color: #fff;
}
.emp-user-role {
    font-size: 10.5px;
    color: rgba(255,255,255,0.5);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

/* ============================================================
   MAIN AREA
   ============================================================ */
.emp-main {
    margin-left: 260px;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    transition: margin-left 0.3s;
}

/* TOPBAR */
.emp-topbar {
    background: var(--emp-bg-secondary);
    height: 68px;
    padding: 0 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--emp-border);
    position: sticky;
    top: 0;
    z-index: 100;
    transition: background 0.3s, border-color 0.3s;
}
.emp-topbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
    min-width: 0;
}
.emp-menu-btn {
    display: none;
    width: 42px; height: 42px;
    border-radius: 10px;
    border: none;
    background: var(--emp-bg-tertiary);
    color: var(--emp-text-secondary);
    font-size: 20px;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}
.emp-menu-btn:hover {
    background: var(--emp-accent);
    color: #fff;
}

.emp-page-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--emp-text-primary);
    letter-spacing: -0.3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.emp-topbar-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.emp-top-btn {
    width: 42px; height: 42px;
    border-radius: 12px;
    border: none;
    background: var(--emp-bg-tertiary);
    color: var(--emp-text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    font-size: 18px;
}
.emp-top-btn:hover {
    background: var(--emp-accent);
    color: #fff;
    transform: translateY(-1px);
}
.emp-top-btn .badge-dot {
    position: absolute;
    top: 8px; right: 8px;
    width: 10px; height: 10px;
    background: #dc2626;
    border-radius: 50%;
    border: 2px solid var(--emp-bg-secondary);
    animation: empPulse 2s infinite;
}
@keyframes empPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(220,38,38,0.7); }
    50% { box-shadow: 0 0 0 6px rgba(220,38,38,0); }
}

.emp-date-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    background: var(--emp-bg-tertiary);
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    color: var(--emp-text-secondary);
    white-space: nowrap;
}

/* Dark mode button */
.emp-theme-btn {
    width: 42px; height: 42px;
    border-radius: 12px;
    border: none;
    background: var(--emp-bg-tertiary);
    color: var(--emp-text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.25s;
    position: relative;
    overflow: hidden;
    font-size: 18px;
}
.emp-theme-btn:hover {
    background: var(--emp-accent);
    color: #fff;
}
.emp-theme-btn .icon-moon,
.emp-theme-btn .icon-sun {
    position: absolute;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.emp-theme-btn .icon-sun {
    opacity: 0;
    transform: rotate(180deg) scale(0);
}
[data-theme="dark"] .emp-theme-btn .icon-moon {
    opacity: 0;
    transform: rotate(180deg) scale(0);
}
[data-theme="dark"] .emp-theme-btn .icon-sun {
    opacity: 1;
    transform: rotate(0) scale(1);
    color: #fbbf24;
}

/* Profile avatar button */
.emp-profile-btn {
    width: 42px; height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563EB, #8b5cf6);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 15px;
    cursor: pointer;
    border: 2px solid var(--emp-border);
    transition: all 0.2s;
    text-decoration: none;
    flex-shrink: 0;
}
.emp-profile-btn:hover {
    transform: scale(1.08);
    box-shadow: 0 8px 20px rgba(37,99,235,0.4);
    color: #fff;
}

/* Content */
.emp-content {
    flex: 1;
    padding: 28px;
}
.emp-container {
    max-width: 1320px;
    margin: 0 auto;
}

/* Mobile overlay */
.emp-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    backdrop-filter: blur(2px);
}
.emp-overlay.show { display: block; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .emp-sidebar { transform: translateX(-100%); }
    .emp-sidebar.show { transform: translateX(0); }
    .emp-main { margin-left: 0; }
    .emp-menu-btn { display: flex; }
    .emp-page-title { font-size: 16px; }
}
@media (max-width: 576px) {
    .emp-content { padding: 20px 16px; }
    .emp-topbar { padding: 0 16px; height: 62px; }
    .emp-page-title { font-size: 15px; }
    .emp-date-chip { display: none; }
    .emp-top-btn, .emp-theme-btn, .emp-profile-btn { width: 38px; height: 38px; font-size: 16px; }
    .emp-profile-btn { font-size: 13px; }
}
</style>
</head>
<body>

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="emp-sidebar" id="empSidebar">

    <!-- Brand -->
    <div class="emp-sidebar-brand">
        <div class="emp-brand-icon">
            <i class="bi bi-kanban-fill"></i>
        </div>
        <div class="emp-brand-text">
            <strong>Employee Portal</strong>
            <small>Work Portal</small>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="emp-nav">

        <!-- MAIN -->
        <div class="emp-nav-title">MAIN</div>

        <a href="dashboard.php" class="emp-nav-link <?= _is_emp_active(['dashboard.php']) ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i> 
            <span>Dashboard</span>
        </a>

        <!-- WORK GROUP -->
        <div class="emp-nav-group <?= _is_emp_active(['tasks.php','task-detail.php','projects.php','project-view.php'])?'open':'' ?>">
            <button class="emp-nav-toggle" onclick="toggleEmpGroup(this)">
                <div class="toggle-left">
                    <i class="bi bi-list-check toggle-icon"></i>
                    <span>My Work</span>
                    <?php if ($openTasks > 0): ?>
                        <span class="nav-badge"><?= $openTasks ?></span>
                    <?php endif; ?>
                </div>
                <i class="bi bi-chevron-right toggle-arrow"></i>
            </button>
            <div class="emp-nav-children">
                <a href="tasks.php" class="emp-nav-link <?= _is_emp_active(['tasks.php','task-detail.php']) ? 'active' : '' ?>">
                    <i class="bi bi-list-ul"></i> <span>My Tasks</span>
                    <?php if ($openTasks > 0): ?>
                        <span class="nav-badge"><?= $openTasks ?></span>
                    <?php endif; ?>
                </a>
                <a href="projects.php" class="emp-nav-link <?= _is_emp_active(['projects.php','project-view.php']) ? 'active' : '' ?>">
                    <i class="bi bi-folder-fill"></i> <span>My Projects</span>
                </a>
                <a href="onboarding.php" class="emp-nav-link <?= _is_emp_active(['onboarding.php','onboarding.php']) ? 'active' : '' ?>">
                    <i class="bi bi-folder-fill"></i> <span>ON boading</span>
                </a>
            </div>
        </div>

        <!-- ATTENDANCE GROUP -->
        <div class="emp-nav-group <?= _is_emp_active(['attendance.php','attendance-history.php' , 'regularization-request.php'])?'open':'' ?>">
            <button class="emp-nav-toggle" onclick="toggleEmpGroup(this)">
                <div class="toggle-left">
                    <i class="bi bi-clock-fill toggle-icon"></i>
                    <span>Attendance</span>
                    <?php if ($todayCheckedIn): ?>
                        <span class="nav-badge green"><i class="bi bi-check"></i></span>
                    <?php endif; ?>
                </div>
                <i class="bi bi-chevron-right toggle-arrow"></i>
            </button>
            <div class="emp-nav-children">
                <a href="attendance.php" class="emp-nav-link <?= _is_emp_active(['attendance.php']) ? 'active' : '' ?>">
                    <i class="bi bi-fingerprint"></i> <span>Check In/Out</span>
                </a>
                 <a href="regularization-request.php" class="emp-nav-link <?= _is_emp_active(['regularization-request.php']) ? 'active' : '' ?>">
                    <i class="bi bi-fingerprint"></i> <span>regularization-request</span>
                </a>
                
                <a href="attendance-history.php" class="emp-nav-link <?= _is_emp_active(['attendance-history.php']) ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i> <span>My Attendance</span>
                </a>
            </div>
        </div>

        <!-- LEAVES GROUP -->
        <div class="emp-nav-group <?= _is_emp_active(['leaves.php','leave-apply.php','leave-balance.php'])?'open':'' ?>">
            <button class="emp-nav-toggle" onclick="toggleEmpGroup(this)">
                <div class="toggle-left">
                    <i class="bi bi-calendar-x toggle-icon"></i>
                    <span>Leaves</span>
                    <?php if ($pendingLeaves > 0): ?>
                        <span class="nav-badge amber"><?= $pendingLeaves ?></span>
                    <?php endif; ?>
                </div>
                <i class="bi bi-chevron-right toggle-arrow"></i>
            </button>
            <div class="emp-nav-children">
                <a href="leaves.php" class="emp-nav-link <?= _is_emp_active(['leaves.php']) ? 'active' : '' ?>">
                    <i class="bi bi-list-ul"></i> <span>My Leaves</span>
                </a>
                <a href="leave-apply.php" class="emp-nav-link <?= _is_emp_active(['leave-apply.php']) ? 'active' : '' ?>">
                    <i class="bi bi-plus-square"></i> <span>Apply for Leave</span>
                </a>
                <a href="leave-balance.php" class="emp-nav-link <?= _is_emp_active(['leave-balance.php']) ? 'active' : '' ?>">
                    <i class="bi bi-wallet2"></i> <span>Leave Balance</span>
                </a>
            </div>
        </div>

        <!-- FINANCE -->
        <div class="emp-nav-title">FINANCE</div>

        <a href="payslips.php" class="emp-nav-link <?= _is_emp_active(['payslips.php']) ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> 
            <span>My Payslips</span>
        </a>

        <!-- ACCOUNT -->
        <div class="emp-nav-title">ACCOUNT</div>

        <a href="profile.php" class="emp-nav-link <?= _is_emp_active(['profile.php']) ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> 
            <span>My Profile</span>
        </a>

        <a href="../index.php" class="emp-nav-link" target="_blank">
            <i class="bi bi-globe2"></i> 
            <span>Public Site</span>
        </a>

        <a href="../logout.php" class="emp-nav-link" style="color: #fca5a5;" 
           onclick="return confirm('Logout?');">
            <i class="bi bi-box-arrow-right"></i> 
            <span>Logout</span>
        </a>

    </nav>

    <!-- User Mini -->
    <div class="emp-sidebar-footer">
        <a href="profile.php" class="emp-user-mini">
            <div class="emp-user-avatar">
                <?= strtoupper(substr($empUser['full_name'], 0, 1)) ?>
            </div>
            <div class="emp-user-info">
                <div class="emp-user-name"><?= htmlspecialchars(explode(' ', $empUser['full_name'])[0]) ?></div>
                <div class="emp-user-role"><?= htmlspecialchars($empUser['role_display'] ?? 'Employee') ?></div>
            </div>
        </a>
    </div>

</aside>

<div class="emp-overlay" id="empOverlay"></div>

<!-- ============================================================
     MAIN AREA
     ============================================================ -->
<div class="emp-main">

    <!-- TOPBAR -->
    <header class="emp-topbar">
        <div class="emp-topbar-left">
            <button class="emp-menu-btn" id="empMenuBtn" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="emp-page-title"><?= htmlspecialchars($pageTitle) ?></h1>
        </div>

        <div class="emp-topbar-right">

            <!-- Date (desktop only) -->
            <div class="emp-date-chip d-none d-md-flex">
                <i class="bi bi-calendar3"></i>
                <span><?= date('d M Y') ?></span>
            </div>

            <!-- Dark mode toggle -->
            <button class="emp-theme-btn" id="empThemeBtn" title="Toggle theme" type="button">
                <i class="bi bi-moon-stars-fill icon-moon"></i>
                <i class="bi bi-sun-fill icon-sun"></i>
            </button>

            <!-- Notifications -->
            <a href="notifications.php" class="emp-top-btn" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge-dot"></span>
                <?php endif; ?>
            </a>

            <!-- Profile -->
            <a href="profile.php" class="emp-profile-btn" title="My Profile">
                <?= strtoupper(substr($empUser['full_name'], 0, 1)) ?>
            </a>

        </div>
    </header>

    <!-- CONTENT -->
    <div class="emp-content">
        <div class="emp-container">
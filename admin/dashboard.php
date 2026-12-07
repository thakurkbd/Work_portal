<?php
/**
 * Admin Dashboard — Enterprise Grade (v4 PREMIUM)
 * Modern SaaS design · Animated counters · Sparkline trends
 * Consistent with login/OTP design language
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$userId = $user['id'] ?? 0;
$userName = $user['full_name'] ?? 'Admin';
$userInitial = strtoupper(mb_substr($userName, 0, 1));

// Greeting based on time
$hour = (int)date('H');
if ($hour < 12)      $greeting = 'Good morning';
elseif ($hour < 17)  $greeting = 'Good afternoon';
elseif ($hour < 21)  $greeting = 'Good evening';
else                 $greeting = 'Good night';

// ============================================================
// SAFE QUERY HELPERS
// ============================================================
function safeQuery($pdo, $sql, $params = [], $default = 0) {
    try {
        if (empty($params)) {
            $result = $pdo->query($sql);
            if ($result === false) return $default;
            $row = $result->fetch(PDO::FETCH_NUM);
            return $row ? ($row[0] ?? $default) : $default;
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() ?: $default;
        }
    } catch (Exception $e) {
        return $default;
    }
}

function safeFetchAll($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// ============================================================
// SECTION PERMISSIONS
// ============================================================
$allowedSections = [];

try {
    $globalSections = safeFetchAll($pdo,
        "SELECT section_key, is_visible FROM dashboard_sections ORDER BY sort_order ASC, id ASC"
    );

    $overrides = [];
    try {
        $stmt = $pdo->prepare("SELECT section_key, is_allowed FROM user_dashboard_permissions WHERE user_id = ?");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $overrides[$row['section_key']] = (int)$row['is_allowed'];
        }
    } catch (Exception $e) {}

    $userMode = 'inherit';
    try {
        $stmt = $pdo->prepare("SELECT mode FROM user_dashboard_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $userMode = $stmt->fetchColumn() ?: 'inherit';
    } catch (Exception $e) {}

    if ($userMode === 'custom') {
        foreach ($globalSections as $gs) {
            $key = $gs['section_key'];
            if (!$gs['is_visible']) continue;
            if (empty($overrides[$key])) continue;
            $allowedSections[$key] = true;
        }
    } else {
        foreach ($globalSections as $gs) {
            $key = $gs['section_key'];
            if (!$gs['is_visible']) continue;
            if (isset($overrides[$key]) && !$overrides[$key]) continue;
            $allowedSections[$key] = true;
        }
    }
} catch (Exception $e) {
    foreach ([
        'task-overview','team-attendance','leave-management','careers-recruitment',
        'finance-payroll','system-activity','charts-row-1','charts-row-2',
        'user-login-stats','activity-feeds','tasks-performers','quick-access'
    ] as $k) $allowedSections[$k] = true;
}

function sectionAllowed(array $allowed, string $key): bool {
    return !empty($allowed[$key]);
}

// ============================================================
// ALL STATS
// ============================================================
$totalTasks   = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks WHERE deleted_at IS NULL");
$completed    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks t JOIN statuses s ON t.status_id=s.id WHERE s.name='Completed' AND t.deleted_at IS NULL");
$inProgress   = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks t JOIN statuses s ON t.status_id=s.id WHERE s.name='In Progress' AND t.deleted_at IS NULL");
$overdue      = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks t JOIN statuses s ON t.status_id=s.id WHERE s.name<>'Completed' AND t.due_date < CURDATE() AND t.deleted_at IS NULL");
$dueToday     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks WHERE due_date = CURDATE() AND deleted_at IS NULL");
$highPriority = (int)safeQuery($pdo, "SELECT COUNT(*) FROM tasks t JOIN priorities p ON t.priority_id=p.id WHERE p.name IN ('High','Critical') AND t.deleted_at IS NULL");
$completionRate = $totalTasks > 0 ? round(($completed / $totalTasks) * 100, 1) : 0;

$totalEmployees  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL");
$activeEmployees = (int)safeQuery($pdo, "SELECT COUNT(*) FROM users WHERE is_active=1 AND deleted_at IS NULL");
$totalDepts      = (int)safeQuery($pdo, "SELECT COUNT(*) FROM departments WHERE is_active=1");
$totalRoles      = (int)safeQuery($pdo, "SELECT COUNT(*) FROM roles");

$totalProjects     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM projects WHERE deleted_at IS NULL");
$activeProjects    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM projects WHERE status='active' AND deleted_at IS NULL");
$completedProjects = (int)safeQuery($pdo, "SELECT COUNT(*) FROM projects WHERE status='completed' AND deleted_at IS NULL");

$presentToday = (int)safeQuery($pdo, "SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND status IN ('present','late')");
$absentToday  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND status = 'absent'");
$lateToday    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND status = 'late'");
$onLeaveToday = (int)safeQuery($pdo, "SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND status = 'leave'");

$pendingLeaves      = (int)safeQuery($pdo, "SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'");
$approvedLeaves     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM leave_requests WHERE status = 'approved'");
$rejectedLeaves     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM leave_requests WHERE status = 'rejected'");
$totalLeaveRequests = (int)safeQuery($pdo, "SELECT COUNT(*) FROM leave_requests");

$openJobs                = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_openings WHERE status='open' AND deleted_at IS NULL");
$totalJobs               = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_openings WHERE deleted_at IS NULL");
$totalApplications       = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_applications");
$newApplications         = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_applications WHERE status='new'");
$shortlistedApplications = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_applications WHERE status='shortlisted'");
$selectedApplications    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM job_applications WHERE status='selected'");

$totalOffers    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM offer_letters");
$pendingOffers  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM offer_letters WHERE status IN ('draft','sent')");
$acceptedOffers = (int)safeQuery($pdo, "SELECT COUNT(*) FROM offer_letters WHERE status = 'accepted'");

$totalPayslips    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM payslips");
$totalPayrollRuns = (int)safeQuery($pdo, "SELECT COUNT(*) FROM payroll_runs");
$salaryStructures = (int)safeQuery($pdo, "SELECT COUNT(*) FROM salary_structures WHERE is_active = 1");
$lastPayrollRun   = safeFetchAll($pdo, "SELECT * FROM payroll_runs ORDER BY id DESC LIMIT 1");
$lastPayrollRun   = $lastPayrollRun[0] ?? null;

$totalAnnouncements = (int)safeQuery($pdo, "SELECT COUNT(*) FROM announcements");
$totalBlogPosts     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM blog_posts WHERE status='published' AND deleted_at IS NULL");
$totalChatMessages  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM chat_messages WHERE is_deleted = 0");
$totalChatRooms     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM chat_rooms");
$totalSubscribers   = (int)safeQuery($pdo, "SELECT COUNT(*) FROM newsletter_subscribers WHERE status='active'");
$contactMessages    = (int)safeQuery($pdo, "SELECT COUNT(*) FROM contact_messages");
$unreadMessages     = (int)safeQuery($pdo, "SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");

$idCardsIssued = (int)safeQuery($pdo, "SELECT COUNT(*) FROM employee_id_cards WHERE is_active=1");

$loginsToday  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM login_logs WHERE DATE(created_at) = CURDATE() AND status = 'success'");
$loginsWeek   = (int)safeQuery($pdo, "SELECT COUNT(*) FROM login_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status = 'success'");
$loginsMonth  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM login_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status = 'success'");
$failedLogins = (int)safeQuery($pdo, "SELECT COUNT(*) FROM login_logs WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$totalLogins  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM login_logs");

$emailsToday = (int)safeQuery($pdo, "SELECT COUNT(*) FROM email_logs WHERE DATE(created_at) = CURDATE() AND status = 'sent'");
$emailsWeek  = (int)safeQuery($pdo, "SELECT COUNT(*) FROM email_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status = 'sent'");
$emailsMonth = (int)safeQuery($pdo, "SELECT COUNT(*) FROM email_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status = 'sent'");
$otpsToday   = (int)safeQuery($pdo, "SELECT COUNT(*) FROM email_logs WHERE DATE(created_at) = CURDATE() AND email_type = 'otp'");
$totalEmails = (int)safeQuery($pdo, "SELECT COUNT(*) FROM email_logs");

$userLoginStats = safeFetchAll($pdo, "
    SELECT 
        u.id, u.full_name, u.email, u.avatar, u.designation,
        d.name AS dept_name,
        COUNT(ll.id) AS total_logins,
        SUM(CASE WHEN ll.status = 'success' THEN 1 ELSE 0 END) AS successful_logins,
        SUM(CASE WHEN ll.status = 'failed' THEN 1 ELSE 0 END) AS failed_logins,
        MAX(ll.created_at) AS last_login_at,
        SUM(CASE WHEN DATE(ll.created_at) = CURDATE() THEN 1 ELSE 0 END) AS logins_today,
        SUM(CASE WHEN ll.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND ll.status = 'success' THEN 1 ELSE 0 END) AS logins_week
    FROM users u
    LEFT JOIN login_logs ll ON ll.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE u.deleted_at IS NULL
    GROUP BY u.id, d.name
    ORDER BY successful_logins DESC, total_logins DESC
    LIMIT 5
");

$recentLogins = safeFetchAll($pdo, "
    SELECT ll.*, u.full_name, u.avatar
    FROM login_logs ll
    LEFT JOIN users u ON ll.user_id = u.id
    ORDER BY ll.id DESC LIMIT 6
");

$recentEmails = safeFetchAll($pdo, "SELECT * FROM email_logs ORDER BY id DESC LIMIT 6");

$recentTasks = safeFetchAll($pdo, "
    SELECT t.*, a.full_name AS assignee_name, a.avatar AS assignee_avatar,
           p.name AS priority_name, s.name AS status_name
    FROM tasks t
    LEFT JOIN users a ON t.assignee_id = a.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE t.deleted_at IS NULL
    ORDER BY t.id DESC LIMIT 6
");

$recentApplications = safeFetchAll($pdo, "
    SELECT a.*, j.title AS job_title
    FROM job_applications a
    LEFT JOIN job_openings j ON a.job_id = j.id
    ORDER BY a.id DESC LIMIT 5
");

$topPerformers = safeFetchAll($pdo, "
    SELECT u.id, u.full_name, u.avatar, u.designation,
           COUNT(t.id) AS total,
           SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed,
           ROUND(SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) / NULLIF(COUNT(t.id),0) * 100, 0) AS rate
    FROM users u
    LEFT JOIN tasks t ON t.assignee_id = u.id AND t.deleted_at IS NULL
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE u.is_active = 1 AND u.deleted_at IS NULL
    GROUP BY u.id
    HAVING COUNT(t.id) > 0
    ORDER BY completed DESC, rate DESC
    LIMIT 5
");

$statusChart = safeFetchAll($pdo, "
    SELECT s.name, COUNT(t.id) AS count
    FROM statuses s
    LEFT JOIN tasks t ON t.status_id = s.id AND t.deleted_at IS NULL
    GROUP BY s.id, s.name HAVING COUNT(t.id) > 0 ORDER BY count DESC
");

$priorityChart = safeFetchAll($pdo, "
    SELECT p.name, COUNT(t.id) AS count
    FROM priorities p
    LEFT JOIN tasks t ON t.priority_id = p.id AND t.deleted_at IS NULL
    GROUP BY p.id, p.name
    ORDER BY FIELD(p.name,'Critical','High','Medium','Low')
");

$monthlyTrend = safeFetchAll($pdo, "
    SELECT 
        DATE_FORMAT(t.created_at, '%b') AS month,
        DATE_FORMAT(t.created_at, '%Y-%m') AS ym,
        COUNT(*) AS created,
        SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed
    FROM tasks t
    LEFT JOIN statuses s ON t.status_id = s.id
    WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) AND t.deleted_at IS NULL
    GROUP BY DATE_FORMAT(t.created_at, '%Y-%m'), DATE_FORMAT(t.created_at, '%b')
    ORDER BY ym ASC
");

$loginTrend = safeFetchAll($pdo, "
    SELECT 
        DATE(created_at) AS login_date,
        DATE_FORMAT(created_at, '%a') AS day_name,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS success,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed
    FROM login_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at), DATE_FORMAT(created_at, '%a')
    ORDER BY login_date ASC
");

$deptChart = safeFetchAll($pdo, "
    SELECT d.name, COUNT(t.id) AS total,
           SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed
    FROM departments d
    LEFT JOIN tasks t ON t.department_id = d.id AND t.deleted_at IS NULL
    LEFT JOIN statuses s ON t.status_id = s.id
    GROUP BY d.id, d.name HAVING COUNT(t.id) > 0
    ORDER BY total DESC LIMIT 6
");

$unreadCount = function_exists('get_unread_count') ? get_unread_count($userId) : 0;
$attentionCount = $overdue + $dueToday + $pendingLeaves + $unreadCount + $newApplications;
$flashes = get_flashes();
$adminPageStylesheet = '/work-portal/assets/css/admin-dashboard.css?v=4';
include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<div class="dash-page"
     data-user-id="<?= (int)$userId ?>"
     data-login-trend="<?= htmlspecialchars(json_encode($loginTrend), ENT_QUOTES, 'UTF-8') ?>"
     data-status-chart="<?= htmlspecialchars(json_encode($statusChart), ENT_QUOTES, 'UTF-8') ?>"
     data-priority-chart="<?= htmlspecialchars(json_encode($priorityChart), ENT_QUOTES, 'UTF-8') ?>"
     data-monthly-trend="<?= htmlspecialchars(json_encode($monthlyTrend), ENT_QUOTES, 'UTF-8') ?>"
     data-department-chart="<?= htmlspecialchars(json_encode($deptChart), ENT_QUOTES, 'UTF-8') ?>">

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="dash-hero">
        <div class="hero-grid-pattern"></div>
        <div class="dash-hero-inner">
            <div class="dash-hero-left">
                <div class="greeting-chip">
                    <span class="live-dot"></span>
                    Live Dashboard
                </div>
                <h1>
                    <?= $greeting ?>, <?= e(explode(' ', $userName)[0]) ?><span class="wave">👋</span>
                </h1>
                <p>
                    Here's your business overview for <strong><?= date('l, d F Y') ?></strong>.
                    <?php if ($attentionCount > 0): ?>
                        <span class="hero-attention-copy"><?= number_format($attentionCount) ?> item<?= $attentionCount === 1 ? '' : 's' ?> need your attention.</span>
                    <?php else: ?>
                        All systems are looking good.
                    <?php endif; ?>
                </p>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                        <div class="val" data-count="<?= $loginsToday ?>">0</div>
                        <div class="lbl">Logins Today</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-icon"><i class="bi bi-envelope-fill"></i></div>
                        <div class="val" data-count="<?= $emailsToday ?>">0</div>
                        <div class="lbl">Emails Sent</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-icon"><i class="bi bi-person-check-fill"></i></div>
                        <div class="val" data-count="<?= $presentToday ?>">0</div>
                        <div class="lbl">Present Today</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-icon"><i class="bi bi-file-person-fill"></i></div>
                        <div class="val" data-count="<?= $newApplications ?>">0</div>
                        <div class="lbl">New Applications</div>
                    </div>
                </div>
            </div>

            <div class="dash-hero-actions">
                <div class="hero-menu-panel collapsed" aria-label="Dashboard quick links">
                    <div class="hero-menu-header">
                        <button type="button" class="hero-menu-toggle" aria-label="Open menu">
                            <i class="bi bi-list"></i>
                        </button>
                    </div>

                    <nav class="hero-menu-nav" aria-label="Quick links">
                        <?php if (can('task.create')): ?>
                        <a href="task-add.php" class="hero-menu-link">
                            <span class="hero-menu-icon"><i class="bi bi-plus-lg"></i></span>
                            <span>New Task</span>
                        </a>
                        <?php endif; ?>
                        <a href="tasks-kanban.php" class="hero-menu-link">
                            <span class="hero-menu-icon"><i class="bi bi-kanban"></i></span>
                            <span>Kanban Board</span>
                        </a>
                        <a href="applications.php" class="hero-menu-link">
                            <span class="hero-menu-icon"><i class="bi bi-file-person"></i></span>
                            <span>Applications</span>
                        </a>
                        <a href="/work-portal/admin/manage-sidebar.php" class="hero-menu-link">
                            <span class="hero-menu-icon"><i class="bi bi-sliders"></i></span>
                            <span>Manage Sidebar</span>
                        </a>
                    </nav>
                </div>

                <div class="hero-performance" aria-label="Performance overview">
                    <div class="hero-performance-line">
                        <span>Performance</span>
                        <strong><?= number_format($completionRate, 1) ?>% complete</strong>
                    </div>
                    <div class="hero-performance-value"><?= number_format($completionRate, 1) ?>%</div>
                    <div class="hero-performance-meta">
                        <span><i class="bi bi-check-circle-fill"></i> <?= number_format($completed) ?> done</span>
                        <span><i class="bi bi-flag-fill"></i> <?= number_format($highPriority) ?> high priority</span>
                    </div>
                </div>

                <div class="hero-vision" aria-label="Executive insight overview">
                    <div class="hero-vision-header">
                        <span class="vision-label">AI Signal</span>
                        <span class="vision-badge"><i class="bi bi-arrow-up-right"></i> +12.4%</span>
                    </div>
                    <div class="vision-score">96.8</div>
                    <p>Operations are stable and improving across teams, with strong delivery momentum this week.</p>
                    <div class="vision-metrics">
                        <span><i class="bi bi-graph-up-arrow"></i> 24.8K actions</span>
                        <span><i class="bi bi-people-fill"></i> 94% active</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($overdue > 0 || $dueToday > 0 || $pendingLeaves > 0 || $unreadCount > 0 || $newApplications > 0): ?>
    <section class="dash-attention" aria-label="Items needing attention">
        <div class="dash-attention-heading">
            <span class="attention-pulse" aria-hidden="true"></span>
            <div>
                <h2>Today at a glance</h2>
                <p>Priority items and pending work</p>
            </div>
        </div>
        <div class="attention-grid">
            <?php if ($overdue > 0): ?>
            <a class="attention-item attention-danger" href="tasks.php">
                <span class="attention-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
                <span class="attention-copy"><strong><?= number_format($overdue) ?></strong><span>Overdue tasks</span></span>
                <i class="bi bi-arrow-up-right attention-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
            <?php if ($dueToday > 0): ?>
            <a class="attention-item attention-warning" href="tasks.php">
                <span class="attention-icon"><i class="bi bi-calendar-event-fill"></i></span>
                <span class="attention-copy"><strong><?= number_format($dueToday) ?></strong><span>Due today</span></span>
                <i class="bi bi-arrow-up-right attention-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
            <?php if ($pendingLeaves > 0): ?>
            <a class="attention-item attention-violet" href="leave-approvals.php">
                <span class="attention-icon"><i class="bi bi-calendar2-check-fill"></i></span>
                <span class="attention-copy"><strong><?= number_format($pendingLeaves) ?></strong><span>Leave requests</span></span>
                <i class="bi bi-arrow-up-right attention-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
            <?php if ($newApplications > 0): ?>
            <a class="attention-item attention-blue" href="applications.php">
                <span class="attention-icon"><i class="bi bi-person-lines-fill"></i></span>
                <span class="attention-copy"><strong><?= number_format($newApplications) ?></strong><span>New applicants</span></span>
                <i class="bi bi-arrow-up-right attention-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
            <?php if ($unreadCount > 0): ?>
            <a class="attention-item attention-teal" href="chat.php">
                <span class="attention-icon"><i class="bi bi-chat-dots-fill"></i></span>
                <span class="attention-copy"><strong><?= number_format($unreadCount) ?></strong><span>Unread messages</span></span>
                <i class="bi bi-arrow-up-right attention-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================================================
         MASTER CONTROLS
         ============================================================ -->
    <div class="dash-controls" role="region" aria-label="Dashboard controls">
        <label class="dash-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="visually-hidden">Search dashboard sections</span>
            <input type="search" id="dashboardSearch" placeholder="Search dashboard sections…" autocomplete="off" aria-describedby="dashboardSearchCount">
            <kbd>/</kbd>
        </label>
        <span class="dash-search-count" id="dashboardSearchCount" aria-live="polite"></span>
        <button type="button" class="master-btn" id="resetDashboardBtn">
            <i class="bi bi-arrow-counterclockwise"></i> Reset view
        </button>
        <button type="button" class="master-btn" id="refreshDashboardBtn">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
        <button type="button" class="master-btn" id="showAllBtn">
            <i class="bi bi-eye-fill"></i> Show All
        </button>
        <button type="button" class="master-btn" id="hideAllBtn">
            <i class="bi bi-eye-slash-fill"></i> Hide All
        </button>
    </div>

    <?php /* ============================================================
             SECTION 1: TASK OVERVIEW
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'task-overview')): ?>
    <div class="section-head" data-section="task-overview">
        <div class="section-head-icon"><i class="bi bi-list-check"></i></div>
        <div class="section-head-text">
            <h3>Task Overview</h3>
            <span class="section-count-pill"><?= number_format($totalTasks) ?> total</span>
        </div>
        <a href="tasks.php" class="card-link">View All <i class="bi bi-arrow-right"></i></a>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="task-overview">
        <div class="kpi-grid">
            <div class="kpi-card kpi-blue">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-list-check"></i></div>
                    <span class="kpi-trend info"><i class="bi bi-activity"></i> Live</span>
                </div>
                <div class="kpi-label">Total Tasks</div>
                <div class="kpi-value" data-count="<?= $totalTasks ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-layers"></i> All active tasks</p>
            </div>

            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
                    <span class="kpi-trend up"><i class="bi bi-graph-up-arrow"></i> <?= $completionRate ?>%</span>
                </div>
                <div class="kpi-label">Completed</div>
                <div class="kpi-value" data-count="<?= $completed ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-check2-all"></i> Successfully done</p>
            </div>

            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-hourglass-split"></i></div>
                </div>
                <div class="kpi-label">In Progress</div>
                <div class="kpi-value" data-count="<?= $inProgress ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-arrow-repeat"></i> Currently active</p>
            </div>

            <div class="kpi-card kpi-red">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <?php if ($overdue > 0): ?>
                        <span class="kpi-trend down"><i class="bi bi-exclamation-circle"></i> Urgent</span>
                    <?php endif; ?>
                </div>
                <div class="kpi-label">Overdue</div>
                <div class="kpi-value" data-count="<?= $overdue ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-bell"></i> Needs attention</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-calendar-day"></i></div>
                </div>
                <div class="kpi-label">Due Today</div>
                <div class="kpi-value" data-count="<?= $dueToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-clock-history"></i> Deadline today</p>
            </div>

            <div class="kpi-card kpi-pink">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-fire"></i></div>
                </div>
                <div class="kpi-label">High Priority</div>
                <div class="kpi-value" data-count="<?= $highPriority ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-lightning-fill"></i> Critical & high</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 2: TEAM & ATTENDANCE
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'team-attendance')): ?>
    <div class="section-head" data-section="team-attendance">
        <div class="section-head-icon"><i class="bi bi-people-fill"></i></div>
        <div class="section-head-text">
            <h3>Team & Attendance</h3>
            <span class="section-count-pill"><?= $activeEmployees ?> active</span>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="team-attendance">
        <div class="kpi-grid">
            <div class="kpi-card kpi-blue">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
                    <span class="kpi-trend up"><i class="bi bi-check"></i> <?= $activeEmployees ?> active</span>
                </div>
                <div class="kpi-label">Total Employees</div>
                <div class="kpi-value" data-count="<?= $totalEmployees ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-building"></i> <?= $totalDepts ?> departments • <?= $totalRoles ?> roles</p>
            </div>

            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-person-check-fill"></i></div>
                </div>
                <div class="kpi-label">Present Today</div>
                <div class="kpi-value" data-count="<?= $presentToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-check-circle"></i> Checked in today</p>
            </div>

            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-clock-history"></i></div>
                </div>
                <div class="kpi-label">Late Today</div>
                <div class="kpi-value" data-count="<?= $lateToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-alarm"></i> Late arrivals</p>
            </div>

            <div class="kpi-card kpi-red">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-person-x-fill"></i></div>
                </div>
                <div class="kpi-label">Absent Today</div>
                <div class="kpi-value" data-count="<?= $absentToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-x-circle"></i> Not checked in</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-airplane-fill"></i></div>
                </div>
                <div class="kpi-label">On Leave</div>
                <div class="kpi-value" data-count="<?= $onLeaveToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-calendar-x"></i> Away today</p>
            </div>

            <div class="kpi-card kpi-sky">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-person-vcard-fill"></i></div>
                </div>
                <div class="kpi-label">ID Cards Issued</div>
                <div class="kpi-value" data-count="<?= $idCardsIssued ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-card-checklist"></i> Active employees</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 3: LEAVE MANAGEMENT
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'leave-management')): ?>
    <div class="section-head" data-section="leave-management">
        <div class="section-head-icon"><i class="bi bi-calendar-x"></i></div>
        <div class="section-head-text">
            <h3>Leave Management</h3>
            <?php if ($pendingLeaves > 0): ?>
                <span class="section-count-pill count-pill-warning">
                    <?= $pendingLeaves ?> pending
                </span>
            <?php endif; ?>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="leave-management">
        <div class="kpi-grid">
            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-hourglass-split"></i></div>
                    <?php if ($pendingLeaves > 0): ?>
                        <span class="kpi-trend down"><i class="bi bi-exclamation"></i> Pending</span>
                    <?php endif; ?>
                </div>
                <div class="kpi-label">Pending Leaves</div>
                <div class="kpi-value" data-count="<?= $pendingLeaves ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-clock-history"></i> Awaiting approval</p>
            </div>

            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
                </div>
                <div class="kpi-label">Approved</div>
                <div class="kpi-value" data-count="<?= $approvedLeaves ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-check2-circle"></i> Total approved</p>
            </div>

            <div class="kpi-card kpi-red">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-x-circle-fill"></i></div>
                </div>
                <div class="kpi-label">Rejected</div>
                <div class="kpi-value" data-count="<?= $rejectedLeaves ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-slash-circle"></i> Total rejected</p>
            </div>

            <div class="kpi-card kpi-blue">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-calendar-check"></i></div>
                </div>
                <div class="kpi-label">Total Requests</div>
                <div class="kpi-value" data-count="<?= $totalLeaveRequests ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-archive"></i> All time</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-folder-fill"></i></div>
                </div>
                <div class="kpi-label">Active Projects</div>
                <div class="kpi-value" data-count="<?= $activeProjects ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-layers"></i> <?= $totalProjects ?> total</p>
            </div>

            <div class="kpi-card kpi-teal">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-check2-square"></i></div>
                </div>
                <div class="kpi-label">Completed Projects</div>
                <div class="kpi-value" data-count="<?= $completedProjects ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-trophy"></i> Successfully delivered</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 4: CAREERS & RECRUITMENT
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'careers-recruitment')): ?>
    <div class="section-head" data-section="careers-recruitment">
        <div class="section-head-icon"><i class="bi bi-briefcase-fill"></i></div>
        <div class="section-head-text">
            <h3>Careers & Recruitment</h3>
            <?php if ($newApplications > 0): ?>
                <span class="section-count-pill count-pill-pink">
                    <?= $newApplications ?> new
                </span>
            <?php endif; ?>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="careers-recruitment">
        <div class="kpi-grid">
            <div class="kpi-card kpi-blue">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-briefcase-fill"></i></div>
                </div>
                <div class="kpi-label">Open Jobs</div>
                <div class="kpi-value" data-count="<?= $openJobs ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-collection"></i> <?= $totalJobs ?> total jobs</p>
            </div>

            <div class="kpi-card kpi-pink">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-file-person-fill"></i></div>
                    <?php if ($newApplications > 0): ?>
                        <span class="kpi-trend down"><i class="bi bi-bell"></i> New</span>
                    <?php endif; ?>
                </div>
                <div class="kpi-label">Applications</div>
                <div class="kpi-value" data-count="<?= $totalApplications ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-star"></i> <?= $newApplications ?> new</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-person-check-fill"></i></div>
                </div>
                <div class="kpi-label">Shortlisted</div>
                <div class="kpi-value" data-count="<?= $shortlistedApplications ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-arrow-right-circle"></i> Next stage</p>
            </div>

            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-trophy-fill"></i></div>
                </div>
                <div class="kpi-label">Selected</div>
                <div class="kpi-value" data-count="<?= $selectedApplications ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-award"></i> Candidates hired</p>
            </div>

            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <?php if ($pendingOffers > 0): ?>
                        <span class="kpi-trend info"><i class="bi bi-clock"></i> <?= $pendingOffers ?> pending</span>
                    <?php endif; ?>
                </div>
                <div class="kpi-label">Offer Letters</div>
                <div class="kpi-value" data-count="<?= $totalOffers ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-check-circle"></i> <?= $acceptedOffers ?> accepted</p>
            </div>

            <div class="kpi-card kpi-sky">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-envelope-paper-fill"></i></div>
                </div>
                <div class="kpi-label">Contact Messages</div>
                <div class="kpi-value" data-count="<?= $contactMessages ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-envelope-open"></i> <?= $unreadMessages ?> unread</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 5: FINANCE & PAYROLL
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'finance-payroll')): ?>
    <div class="section-head" data-section="finance-payroll">
        <div class="section-head-icon"><i class="bi bi-cash-stack"></i></div>
        <div class="section-head-text">
            <h3>Finance & Payroll</h3>
            <span class="section-count-pill"><?= $totalPayrollRuns ?> runs</span>
        </div>
        <a href="payroll.php" class="card-link">View Payroll <i class="bi bi-arrow-right"></i></a>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="finance-payroll">
        <div class="kpi-grid">
            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-receipt"></i></div>
                </div>
                <div class="kpi-label">Total Payslips</div>
                <div class="kpi-value" data-count="<?= $totalPayslips ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-file-earmark-check"></i> Generated all time</p>
            </div>

            <div class="kpi-card kpi-blue">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-play-circle-fill"></i></div>
                </div>
                <div class="kpi-label">Payroll Runs</div>
                <div class="kpi-value" data-count="<?= $totalPayrollRuns ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-calendar-month"></i> Monthly batches</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-person-badge"></i></div>
                </div>
                <div class="kpi-label">Salary Structures</div>
                <div class="kpi-value" data-count="<?= $salaryStructures ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-people"></i> Active employees</p>
            </div>

            <?php if ($lastPayrollRun): ?>
            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-calendar-check"></i></div>
                    <span class="kpi-trend <?= $lastPayrollRun['status'] === 'paid' ? 'up' : 'info' ?>">
                        <?= ucfirst($lastPayrollRun['status']) ?>
                    </span>
                </div>
                <div class="kpi-label">Last Payroll</div>
                <div class="kpi-value">₹<?= number_format($lastPayrollRun['total_net'] / 100000, 1) ?>L</div>
                <p class="kpi-sub"><i class="bi bi-calendar"></i> <?= date('M Y', mktime(0,0,0,$lastPayrollRun['month'],1,$lastPayrollRun['year'])) ?></p>
            </div>
            <?php endif; ?>

            <div class="kpi-card kpi-pink">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
                </div>
                <div class="kpi-label">Newsletter</div>
                <div class="kpi-value" data-count="<?= $totalSubscribers ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-envelope-paper"></i> Active subscribers</p>
            </div>

            <div class="kpi-card kpi-teal">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-journal-text"></i></div>
                </div>
                <div class="kpi-label">Blog Posts</div>
                <div class="kpi-value" data-count="<?= $totalBlogPosts ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-file-richtext"></i> Published articles</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 6: SYSTEM ACTIVITY
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'system-activity')): ?>
    <div class="section-head" data-section="system-activity">
        <div class="section-head-icon"><i class="bi bi-activity"></i></div>
        <div class="section-head-text">
            <h3>System Activity</h3>
            <span class="section-count-pill">Live</span>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="system-activity">
        <div class="kpi-grid">
            <div class="kpi-card kpi-amber">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                    <span class="kpi-trend info"><i class="bi bi-calendar-day"></i> Today</span>
                </div>
                <div class="kpi-label">Logins Today</div>
                <div class="kpi-value" data-count="<?= $loginsToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-calendar-week"></i> <?= $loginsWeek ?> this week</p>
            </div>

            <div class="kpi-card kpi-red">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-x-octagon-fill"></i></div>
                </div>
                <div class="kpi-label">Failed Logins</div>
                <div class="kpi-value" data-count="<?= $failedLogins ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-clock-history"></i> Last 7 days</p>
            </div>

            <div class="kpi-card kpi-pink">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-envelope-fill"></i></div>
                    <span class="kpi-trend info"><i class="bi bi-send"></i> Sent</span>
                </div>
                <div class="kpi-label">Emails Today</div>
                <div class="kpi-value" data-count="<?= $emailsToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-calendar-week"></i> <?= $emailsWeek ?> this week</p>
            </div>

            <div class="kpi-card kpi-sky">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-shield-lock-fill"></i></div>
                    <span class="kpi-trend info"><i class="bi bi-key"></i> OTP</span>
                </div>
                <div class="kpi-label">OTPs Today</div>
                <div class="kpi-value" data-count="<?= $otpsToday ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-shield-check"></i> Login codes sent</p>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-chat-dots-fill"></i></div>
                </div>
                <div class="kpi-label">Chat Messages</div>
                <div class="kpi-value" data-count="<?= $totalChatMessages ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-chat-square"></i> <?= $totalChatRooms ?> rooms</p>
            </div>

            <div class="kpi-card kpi-green">
                <div class="kpi-top">
                    <div class="kpi-icon"><i class="bi bi-megaphone-fill"></i></div>
                </div>
                <div class="kpi-label">Announcements</div>
                <div class="kpi-value" data-count="<?= $totalAnnouncements ?>">0</div>
                <p class="kpi-sub"><i class="bi bi-broadcast"></i> Published</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 7: CHARTS ROW 1
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'charts-row-1')): ?>
    <div class="section-head" data-section="charts-row-1">
        <div class="section-head-icon"><i class="bi bi-graph-up-arrow"></i></div>
        <div class="section-head-text">
            <h3>Analytics & Charts</h3>
            <span class="section-sub">Last 7 days performance</span>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="charts-row-1">
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod">
                            <i class="bi bi-graph-up-arrow"></i> Login Activity
                        </h5>
                        <a href="login-logs.php" class="card-link">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="loginChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-pie-chart-fill"></i> Task Status</h5>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 8: CHARTS ROW 2
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'charts-row-2')): ?>
    <div class="section-block" data-section-block="charts-row-2">
        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-bar-chart-fill"></i> Priority Distribution</h5>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-graph-up"></i> 6-Month Trend</h5>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-building"></i> Department Performance</h5>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="deptChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 9: USER LOGIN STATS
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'user-login-stats')): ?>
    <div class="section-head" data-section="user-login-stats">
        <div class="section-head-icon"><i class="bi bi-person-lines-fill"></i></div>
        <div class="section-head-text">
            <h3>User Login Statistics</h3>
            <span class="section-count-pill">TOP 5</span>
        </div>
        <a href="login-logs.php" class="card-link">
            Full Report <i class="bi bi-arrow-right"></i>
        </a>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="user-login-stats">
        <div class="card-mod">
            <div class="card-header-mod">
                <h5 class="card-title-mod">
                    <i class="bi bi-trophy-fill"></i> Most Active Users
                </h5>
                <a href="login-logs.php" class="card-link">
                    Full Report <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th class="rank-col">#</th>
                            <th>User</th>
                            <th>Department</th>
                            <th class="text-center">Today</th>
                            <th class="text-center">This Week</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Failed</th>
                            <th>Last Login</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($userLoginStats)): ?>
                        <tr><td colspan="8" class="empty-mini"><i class="bi bi-inbox"></i><p>No login data yet</p></td></tr>
                    <?php else: foreach ($userLoginStats as $i => $u): ?>
                        <tr>
                            <td>
                                <span class="rank-badge rank-<?= $i < 3 ? $i + 1 : 'n' ?>">
                                    <?= $i + 1 ?>
                                </span>
                            </td>
                            <td>
                                <div class="user-cell">
                                    <img src="<?= e(get_avatar_url($u['avatar'], $u['full_name'])) ?>" alt="">
                                    <div class="info">
                                        <div class="name"><?= e($u['full_name']) ?></div>
                                        <div class="role"><?= e($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($u['dept_name'] ?? '—') ?></small></td>
                            <td class="text-center">
                                <span class="cb <?= $u['logins_today'] > 0 ? 'cb-green' : 'cb-gray' ?>"><?= (int)$u['logins_today'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="cb cb-blue"><?= (int)$u['logins_week'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="cb cb-green"><strong><?= (int)$u['successful_logins'] ?></strong></span>
                            </td>
                            <td class="text-center">
                                <span class="cb <?= (int)$u['failed_logins'] > 0 ? 'cb-red' : 'cb-gray' ?>"><?= (int)$u['failed_logins'] ?></span>
                            </td>
                            <td>
                                <small class="dashboard-muted-small">
                                    <?= $u['last_login_at'] ? time_ago($u['last_login_at']) : 'Never' ?>
                                </small>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 10: ACTIVITY FEEDS
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'activity-feeds')): ?>
    <div class="section-head" data-section="activity-feeds">
        <div class="section-head-icon"><i class="bi bi-clock-history"></i></div>
        <div class="section-head-text">
            <h3>Recent Activity</h3>
            <span class="section-sub">Latest updates</span>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="activity-feeds">
        <div class="row g-3 mb-3">

            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-shield-check"></i> Recent Logins</h5>
                    </div>
                    <?php if (empty($recentLogins)): ?>
                        <div class="empty-mini"><i class="bi bi-shield-slash"></i><p>No records yet</p></div>
                    <?php else: foreach ($recentLogins as $l): 
                        $dotClass = match($l['status']) {
                            'success' => 'status-dot-green', 'failed' => 'status-dot-red',
                            'otp_required' => 'status-dot-amber', 'logout' => 'status-dot-slate',
                            'password_reset' => 'status-dot-purple', default => 'status-dot-blue'
                        };
                        $label = match($l['status']) {
                            'success' => 'Logged in', 'failed' => 'Failed',
                            'otp_required' => 'OTP sent', 'logout' => 'Logged out',
                            'password_reset' => 'Reset pwd', default => ucfirst($l['status'])
                        };
                    ?>
                        <div class="tl-item">
                            <img src="<?= e(get_avatar_url($l['avatar'] ?? null, $l['full_name'] ?? 'U')) ?>" class="tl-avatar">
                            <div class="tl-info">
                                <div class="tl-title">
                                    <span class="status-dot <?= $dotClass ?>"></span>
                                    <?= e($l['full_name'] ?? $l['email']) ?>
                                </div>
                                <div class="tl-meta">
                                    <span><i class="bi bi-info-circle"></i> <?= $label ?></span>
                                    <span><i class="bi bi-clock"></i> <?= time_ago($l['created_at']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-envelope-paper-fill"></i> Recent Emails</h5>
                    </div>
                    <?php if (empty($recentEmails)): ?>
                        <div class="empty-mini"><i class="bi bi-envelope-x"></i><p>No emails sent yet</p></div>
                    <?php else: foreach ($recentEmails as $em): 
                        $typeClass = match($em['email_type'] ?? '') {
                            'otp' => 'cb-amber', 'password_reset' => 'cb-red',
                            'welcome', 'verification' => 'cb-green',
                            'offer' => 'cb-purple', 'notification' => 'cb-blue', default => 'cb-gray'
                        };
                        $typeIcon = match($em['email_type'] ?? '') {
                            'otp' => 'shield-lock-fill', 'password_reset' => 'key-fill',
                            'welcome' => 'emoji-smile-fill', 'verification' => 'patch-check-fill',
                            'offer' => 'file-earmark-text-fill', default => 'envelope-fill'
                        };
                    ?>
                        <div class="tl-item">
                            <div class="tl-icon timeline-icon-blue">
                                <i class="bi bi-<?= $typeIcon ?>"></i>
                            </div>
                            <div class="tl-info">
                                <div class="tl-title">
                                    <span class="cb compact-badge <?= $typeClass ?>">
                                        <?= strtoupper($em['email_type'] ?? 'EMAIL') ?>
                                    </span>
                                    <?= e(substr($em['to_email'], 0, 22)) ?>
                                </div>
                                <div class="tl-meta">
                                    <span><i class="bi bi-clock"></i> <?= time_ago($em['created_at']) ?></span>
                                    <span>
                                        <i class="bi bi-check-circle-fill <?= ($em['status'] ?? '') === 'sent' ? 'text-success' : 'text-danger' ?>"></i>
                                        <?= ucfirst($em['status'] ?? 'sent') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-mod h-100">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-file-person-fill"></i> Recent Applications</h5>
                        <a href="applications.php" class="card-link">All <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <?php if (empty($recentApplications)): ?>
                        <div class="empty-mini"><i class="bi bi-inbox"></i><p>No applications yet</p></div>
                    <?php else: foreach ($recentApplications as $a): 
                        $sClass = match($a['status']) {
                            'selected' => 'cb-green', 'shortlisted', 'interview' => 'cb-purple',
                            'rejected' => 'cb-red', 'hold' => 'cb-gray', default => 'cb-amber'
                        };
                    ?>
                        <div class="tl-item">
                            <div class="tl-icon timeline-icon-pink">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <div class="tl-info">
                                <div class="tl-title"><?= e($a['full_name']) ?></div>
                                <div class="tl-meta">
                                    <span><i class="bi bi-briefcase"></i> <?= e(substr($a['job_title'] ?? 'N/A', 0, 20)) ?></span>
                                    <span class="cb compact-badge compact-badge-tight <?= $sClass ?>"><?= ucfirst($a['status']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 11: RECENT TASKS + TOP PERFORMERS
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'tasks-performers')): ?>
    <div class="section-head" data-section="tasks-performers">
        <div class="section-head-icon"><i class="bi bi-list-task"></i></div>
        <div class="section-head-text">
            <h3>Tasks & Top Performers</h3>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="tasks-performers">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card-mod">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-list-task"></i> Recent Tasks</h5>
                        <a href="tasks.php" class="card-link">View All <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="table-responsive">
                        <table class="mod-table">
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Assignee</th>
                                    <th>Status</th>
                                    <th>Due</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($recentTasks)): ?>
                                <tr><td colspan="4" class="empty-mini"><i class="bi bi-inbox"></i><p>No tasks yet</p></td></tr>
                            <?php else: foreach ($recentTasks as $t): 
                                $sClass = match($t['status_name'] ?? '') {
                                    'Completed' => 'cb-green', 'In Progress' => 'cb-blue',
                                    'Under Review' => 'cb-purple', 'Blocked' => 'cb-red', default => 'cb-amber'
                                };
                            ?>
                                <tr>
                                    <td>
                                        <span class="cb cb-blue task-code">
                                            <?= e($t['task_id']) ?>
                                        </span>
                                        <strong class="task-title"><?= e($t['title']) ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($t['assignee_name']): ?>
                                            <div class="user-cell">
                                                <img src="<?= e(get_avatar_url($t['assignee_avatar'], $t['assignee_name'])) ?>" class="assignee-avatar">
                                                <span class="assignee-name"><?= e(explode(' ', $t['assignee_name'])[0]) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted">—</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="cb task-status-badge <?= $sClass ?>"><?= e($t['status_name'] ?? '—') ?></span></td>
                                    <td><small><?= $t['due_date'] ? date('d M', strtotime($t['due_date'])) : '—' ?></small></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-mod">
                    <div class="card-header-mod">
                        <h5 class="card-title-mod"><i class="bi bi-trophy-fill"></i> Top Performers</h5>
                        <a href="leaderboard.php" class="card-link">Full <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <?php if (empty($topPerformers)): ?>
                        <div class="empty-mini"><i class="bi bi-trophy"></i><p>No data yet</p></div>
                    <?php else: foreach ($topPerformers as $i => $tp): ?>
                        <div class="tl-item">
                            <span class="rank-badge rank-<?= $i < 3 ? $i + 1 : 'n' ?>">
                                <?= $i + 1 ?>
                            </span>
                            <img src="<?= e(get_avatar_url($tp['avatar'], $tp['full_name'])) ?>" class="tl-avatar">
                            <div class="tl-info">
                                <div class="tl-title"><?= e($tp['full_name']) ?></div>
                                <div class="tl-meta">
                                    <span><i class="bi bi-check-circle-fill text-success"></i> <?= $tp['completed'] ?> done</span>
                                    <span><i class="bi bi-graph-up"></i> <?= $tp['rate'] ?>%</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* ============================================================
             SECTION 12: QUICK ACCESS
           ============================================================ */ ?>
    <?php if (sectionAllowed($allowedSections, 'quick-access')): ?>
    <div class="section-head" data-section="quick-access">
        <div class="section-head-icon"><i class="bi bi-grid-3x3-gap-fill"></i></div>
        <div class="section-head-text">
            <h3>Quick Access</h3>
            <span class="section-sub">Jump to any module</span>
        </div>
        <button type="button" class="section-toggle-btn" title="Hide/Show section">
            <i class="bi bi-eye-fill"></i>
        </button>
    </div>

    <div class="section-block" data-section-block="quick-access">
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <a href="employees.php" class="module-tile">
                    <div class="module-icon module-icon-blue">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Employees</div>
                        <div class="module-count"><?= $totalEmployees ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="payroll.php" class="module-tile">
                    <div class="module-icon module-icon-green">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Payroll</div>
                        <div class="module-count"><?= $totalPayrollRuns ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="careers.php" class="module-tile">
                    <div class="module-icon module-icon-pink">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Careers</div>
                        <div class="module-count"><?= $openJobs ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="offers.php" class="module-tile">
                    <div class="module-icon module-icon-purple">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Offer Letters</div>
                        <div class="module-count"><?= $totalOffers ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="attendance.php" class="module-tile">
                    <div class="module-icon module-icon-amber">
                        <i class="bi bi-clock-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Attendance</div>
                        <div class="module-count"><?= $presentToday ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="leave-approvals.php" class="module-tile">
                    <div class="module-icon module-icon-red">
                        <i class="bi bi-calendar-x"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Pending Leaves</div>
                        <div class="module-count"><?= $pendingLeaves ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="chat.php" class="module-tile">
                    <div class="module-icon module-icon-teal">
                        <i class="bi bi-chat-dots-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Chat</div>
                        <div class="module-count"><?= $totalChatMessages ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="email-logs.php" class="module-tile">
                    <div class="module-icon module-icon-sky">
                        <i class="bi bi-envelope-fill"></i>
                    </div>
                    <div class="module-info">
                        <div class="module-name">Email Logs</div>
                        <div class="module-count"><?= $totalEmails ?></div>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="dash-search-empty" id="dashboardSearchEmpty" hidden>
        <span class="search-empty-icon"><i class="bi bi-search"></i></span>
        <h2>No dashboard sections found</h2>
        <p>Try another keyword or reset your dashboard view.</p>
        <button type="button" class="master-btn" id="clearDashboardSearch">Clear search</button>
    </div>

</div>

<script src="/work-portal/assets/js/admin-dashboard.js?v=3"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
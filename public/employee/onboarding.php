<?php
/**
 * Employee — My Onboarding Checklist (v4 FINAL)
 * - Fixes: header/footer include structure (no duplicate HTML)
 * - Better UI: animations, celebration, live progress
 * - Complete: checklist, progress, categories, task toggle
 */
require_once __DIR__ . '/../../config/database.php';

// ============================================================
// SESSION CHECK (before anything)
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /work-portal/public/login.php');
    exit;
}

$pdo = $GLOBALS['pdo'] ?? $pdo;
$userId = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Employee';

// ============================================================
// DEBUG MODE (?debug=1)
// ============================================================
if (!empty($_GET['debug'])) {
    echo "<pre style='padding:20px;background:#f8fafc;font-family:monospace;font-size:13px;'>";
    echo "userId: $userId\n";
    echo "userName: $userName\n\n";
    echo "=== ALL employee_onboarding ===\n";
    try {
        print_r($pdo->query("SELECT id, user_id, template_id, status, progress FROM employee_onboarding")->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo "ERR: " . $e->getMessage(); }
    echo "\n=== Your rows ===\n";
    try {
        $stmt = $pdo->prepare("SELECT * FROM employee_onboarding WHERE user_id = ?");
        $stmt->execute([$userId]);
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo "ERR: " . $e->getMessage(); }
    echo "</pre>";
    echo "<p style='margin:20px;font-family:sans-serif;'><a href='onboarding.php'>Back</a></p>";
    exit;
}

// ============================================================
// FETCH ONBOARDING
// ============================================================
$onboarding = null;
$progress = [];

try {
    $stmt = $pdo->prepare("
        SELECT eo.*, t.name AS template_name, t.description AS template_desc,
               t.icon AS template_icon, t.color AS template_color
        FROM employee_onboarding eo
        LEFT JOIN onboarding_templates t ON eo.template_id = t.id
        WHERE eo.user_id = ? AND eo.status IN ('pending','in_progress')
        ORDER BY eo.id DESC LIMIT 1
    ");
    $stmt->execute([$userId]);
    $onboarding = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$onboarding) {
        $stmt = $pdo->prepare("
            SELECT eo.*, t.name AS template_name, t.description AS template_desc,
                   t.icon AS template_icon, t.color AS template_color
            FROM employee_onboarding eo
            LEFT JOIN onboarding_templates t ON eo.template_id = t.id
            WHERE eo.user_id = ? AND eo.status = 'completed'
            ORDER BY eo.id DESC LIMIT 1
        ");
        $stmt->execute([$userId]);
        $onboarding = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($onboarding) {
        $stmt = $pdo->prepare("
            SELECT p.*, t.title, t.description, t.category, t.icon AS task_icon,
                   t.assigned_to_role, t.days_after_join, t.is_required, t.sort_order
            FROM employee_onboarding_progress p
            JOIN onboarding_template_tasks t ON p.task_id = t.id
            WHERE p.onboarding_id = ?
            ORDER BY t.sort_order ASC, t.id ASC
        ");
        $stmt->execute([$onboarding['id']]);
        $progress = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Auto-fix broken assignments
        if (empty($progress) && !empty($onboarding['template_id'])) {
            $tasks = $pdo->prepare("SELECT * FROM onboarding_template_tasks WHERE template_id = ? ORDER BY sort_order, id");
            $tasks->execute([$onboarding['template_id']]);
            $taskRows = $tasks->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($taskRows)) {
                $ins = $pdo->prepare("INSERT INTO employee_onboarding_progress (onboarding_id, task_id, status) VALUES (?, ?, 'pending')");
                foreach ($taskRows as $t) $ins->execute([$onboarding['id'], $t['id']]);

                $stmt = $pdo->prepare("
                    SELECT p.*, t.title, t.description, t.category, t.icon AS task_icon,
                           t.assigned_to_role, t.days_after_join, t.is_required, t.sort_order
                    FROM employee_onboarding_progress p
                    JOIN onboarding_template_tasks t ON p.task_id = t.id
                    WHERE p.onboarding_id = ? ORDER BY t.sort_order ASC, t.id ASC
                ");
                $stmt->execute([$onboarding['id']]);
                $progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
} catch (Exception $e) {
    $onboarding = null;
}

// ============================================================
// HANDLE TASK TOGGLE
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_task') {
    $progressId = (int)($_POST['progress_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $cur = $pdo->prepare("SELECT * FROM employee_onboarding_progress WHERE id = ?");
        $cur->execute([$progressId]);
        $row = $cur->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $chk = $pdo->prepare("SELECT user_id FROM employee_onboarding WHERE id = ?");
            $chk->execute([$row['onboarding_id']]);
            if ((int)$chk->fetchColumn() === $userId) {
                $newStatus = $row['status'] === 'completed' ? 'pending' : 'completed';
                $pdo->prepare("UPDATE employee_onboarding_progress SET status = ?, completed_by = ?, completed_at = ? WHERE id = ?")
                    ->execute([
                        $newStatus,
                        $newStatus === 'completed' ? $userId : null,
                        $newStatus === 'completed' ? date('Y-m-d H:i:s') : null,
                        $progressId
                    ]);

                $stats = $pdo->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS done FROM employee_onboarding_progress WHERE onboarding_id = ?");
                $stats->execute([$row['onboarding_id']]);
                $s = $stats->fetch(PDO::FETCH_ASSOC);
                $pct = $s['total'] > 0 ? round(($s['done'] / $s['total']) * 100) : 0;

                $status = $pct >= 100 ? 'completed' : 'in_progress';
                $completedAt = $pct >= 100 ? date('Y-m-d H:i:s') : null;

                $pdo->prepare("UPDATE employee_onboarding SET progress = ?, status = ?, completed_at = ? WHERE id = ?")
                    ->execute([$pct, $status, $completedAt, $row['onboarding_id']]);
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }

    header('Location: onboarding.php');
    exit;
}

// ============================================================
// GROUP + STATS
// ============================================================
$grouped = [];
foreach ($progress as $p) {
    $grouped[$p['category'] ?: 'general'][] = $p;
}

$categoryMeta = [
    'general'     => ['General',     'bi-list-check',       '#2563EB'],
    'documents'   => ['Documents',   'bi-folder-fill',      '#f59e0b'],
    'it_setup'    => ['IT Setup',    'bi-laptop-fill',      '#8b5cf6'],
    'hr'          => ['HR',          'bi-people-fill',      '#ec4899'],
    'orientation' => ['Orientation', 'bi-compass-fill',     '#10b981'],
    'training'    => ['Training',    'bi-mortarboard-fill', '#0ea5e9'],
];

$total = count($progress);
$done  = count(array_filter($progress, fn($p) => $p['status'] === 'completed'));
$pct   = $total > 0 ? round(($done / $total) * 100) : 0;

// ============================================================
// INCLUDE HEADER
// ============================================================
$pageTitle = 'My Onboarding';
$hasHeader = file_exists(__DIR__ . '/includes/header.php');
$hasFooter = file_exists(__DIR__ . '/includes/footer.php');

if ($hasHeader) {
    include __DIR__ . '/includes/header.php';
} else {
    // Fallback standalone head
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Onboarding</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    </head>
    <body style="margin:0;font-family:Inter,sans-serif;background:#f8fafc;">
    <?php
}
?>

<style>
/* ============================================================
   ONBOARDING PAGE STYLES
   ============================================================ */
.ob-wrap { padding: 24px; max-width: 1000px; margin: 0 auto; }

/* Hero */
.ob-hero {
    background: linear-gradient(135deg, <?= htmlspecialchars($onboarding['template_color'] ?? '#1B365D') ?> 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 24px;
    padding: 40px 36px;
    color: #fff;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(37,99,235,0.28);
}
.ob-hero::before {
    content: '';
    position: absolute;
    top: -60%; right: -5%;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(255,255,255,0.16), transparent 60%);
    border-radius: 50%;
    pointer-events: none;
}
.ob-hero::after {
    content: '';
    position: absolute;
    bottom: -40%; left: -10%;
    width: 350px; height: 350px;
    background: radial-gradient(circle, rgba(255,255,255,0.08), transparent 60%);
    border-radius: 50%;
    pointer-events: none;
}
.ob-hero-inner {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 28px;
}
.ob-hero-text { flex: 1; min-width: 280px; }
.ob-hero h1 {
    font-size: 32px;
    font-weight: 900;
    margin: 0 0 10px;
    color: #fff;
    letter-spacing: -0.8px;
}
.ob-hero p {
    margin: 0;
    opacity: 0.92;
    font-size: 15px;
    max-width: 540px;
    line-height: 1.6;
}
.ob-hero-icon {
    width: 88px; height: 88px;
    border-radius: 24px;
    background: rgba(255,255,255,0.18);
    border: 1.5px solid rgba(255,255,255,0.28);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    backdrop-filter: blur(10px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    animation: iconFloat 3s ease-in-out infinite;
}
@keyframes iconFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}

/* Big progress */
.ob-progress-big {
    position: relative;
    z-index: 1;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    backdrop-filter: blur(12px);
    border-radius: 16px;
    padding: 16px 22px;
    margin-top: 24px;
}
.ob-progress-big-track {
    height: 10px;
    background: rgba(255,255,255,0.18);
    border-radius: 5px;
    overflow: hidden;
    margin-top: 10px;
}
.ob-progress-big-fill {
    height: 100%;
    background: linear-gradient(90deg, #fbbf24, #f59e0b, #ec4899);
    border-radius: 5px;
    transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 0 24px rgba(251,191,36,0.55);
    position: relative;
}
.ob-progress-big-fill::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    animation: shimmer 2s infinite;
}
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
.ob-progress-big-info {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.3px;
}

/* Category */
.ob-category { margin-bottom: 28px; }
.ob-cat-head {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 20px;
    background: #ffffff;
    border-radius: 14px;
    margin-bottom: 14px;
    border-left: 4px solid var(--cat-color, #2563EB);
    box-shadow: 0 4px 14px rgba(15,36,68,0.05);
    transition: all 0.25s;
}
.ob-cat-head:hover {
    transform: translateX(4px);
    box-shadow: 0 8px 24px rgba(15,36,68,0.1);
}
[data-theme="dark"] .ob-cat-head {
    background: #0f1a2e;
    box-shadow: 0 4px 14px rgba(0,0,0,0.3);
}
.ob-cat-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: var(--cat-bg, rgba(37,99,235,0.1));
    color: var(--cat-color, #2563EB);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    transition: transform 0.3s;
}
.ob-cat-head:hover .ob-cat-icon {
    transform: scale(1.1) rotate(-5deg);
}
.ob-cat-info { flex: 1; }
.ob-cat-title {
    font-size: 15.5px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.2px;
}
[data-theme="dark"] .ob-cat-title { color: #f8fafc; }
.ob-cat-count {
    font-size: 12.5px;
    color: #64748b;
    margin-top: 2px;
    font-weight: 600;
}
[data-theme="dark"] .ob-cat-count { color: #94a3b8; }
.ob-cat-badge {
    padding: 6px 14px;
    border-radius: 20px;
    background: var(--cat-bg, rgba(37,99,235,0.1));
    color: var(--cat-color, #2563EB);
    font-size: 12px;
    font-weight: 800;
}

/* Task */
.ob-task {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    padding: 18px 20px;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    margin-bottom: 10px;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    position: relative;
    overflow: hidden;
}
.ob-task::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    background: var(--cat-color, #2563EB);
    transform: scaleY(0);
    transform-origin: top;
    transition: transform 0.3s;
}
.ob-task:hover::before { transform: scaleY(1); }
[data-theme="dark"] .ob-task { background: #0f1a2e; border-color: #1e293b; }
.ob-task:hover {
    border-color: #2563EB;
    box-shadow: 0 12px 28px rgba(37,99,235,0.12);
    transform: translateY(-3px);
}
.ob-task.completed {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    border-color: #86efac;
}
.ob-task.completed::before {
    background: #10b981;
    transform: scaleY(1);
}
[data-theme="dark"] .ob-task.completed {
    background: linear-gradient(135deg, rgba(16,185,129,0.1), rgba(16,185,129,0.04));
    border-color: rgba(16,185,129,0.35);
}

.ob-task-check {
    width: 28px; height: 28px;
    border-radius: 9px;
    border: 2.5px solid #cbd5e1;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    margin-top: 1px;
    background: #fff;
}
[data-theme="dark"] .ob-task-check {
    background: #0a0f1a;
    border-color: #334155;
}
.ob-task.completed .ob-task-check {
    background: linear-gradient(135deg, #10b981, #059669);
    border-color: #10b981;
    transform: scale(1.08);
    box-shadow: 0 6px 16px rgba(16,185,129,0.35);
}
.ob-task-check i {
    font-size: 16px;
    color: #fff;
    opacity: 0;
    transition: opacity 0.2s;
    transform: scale(0.5);
}
.ob-task.completed .ob-task-check i {
    opacity: 1;
    transform: scale(1);
}

.ob-task-body { flex: 1; min-width: 0; }
.ob-task-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    line-height: 1.4;
}
[data-theme="dark"] .ob-task-title { color: #f8fafc; }
.ob-task.completed .ob-task-title {
    text-decoration: line-through;
    color: #64748b;
    text-decoration-thickness: 2px;
    text-decoration-color: #86efac;
}
.ob-task-desc {
    font-size: 13px;
    color: #64748b;
    line-height: 1.55;
    margin-bottom: 6px;
}
[data-theme="dark"] .ob-task-desc { color: #94a3b8; }
.ob-task-meta {
    display: flex;
    gap: 12px;
    margin-top: 8px;
    font-size: 11.5px;
    color: #94a3b8;
    flex-wrap: wrap;
}
.ob-task-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 600;
}

/* Badges */
.ob-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.ob-badge.required { background: #fee2e2; color: #dc2626; }
.ob-badge.role-hr { background: #dbeafe; color: #1e40af; }
.ob-badge.role-it { background: #ede9fe; color: #7c3aed; }
.ob-badge.role-manager { background: #fef3c7; color: #d97706; }
.ob-badge.role-employee { background: #d1fae5; color: #059669; }
.ob-badge.role-admin { background: #fce7f3; color: #db2777; }

/* Celebration */
.ob-done-card {
    text-align: center;
    padding: 70px 30px;
    background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
    border: 2px solid #86efac;
    border-radius: 24px;
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .ob-done-card {
    background: linear-gradient(135deg, rgba(16,185,129,0.08) 0%, #0f1a2e 100%);
    border-color: rgba(16,185,129,0.3);
}
.ob-done-card::before {
    content: '';
    position: absolute;
    top: -50%; right: -20%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(16,185,129,0.15), transparent 65%);
    border-radius: 50%;
    animation: pulse 3s infinite;
}
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.6; }
    50% { transform: scale(1.2); opacity: 0.3; }
}
.ob-done-icon {
    width: 110px; height: 110px;
    margin: 0 auto 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, #10b981, #059669);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 54px;
    box-shadow: 0 24px 48px rgba(16,185,129,0.35);
    animation: celebrationBounce 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
    z-index: 1;
}
@keyframes celebrationBounce {
    0% { transform: scale(0) rotate(-180deg); }
    60% { transform: scale(1.15) rotate(10deg); }
    100% { transform: scale(1) rotate(0); }
}
.ob-done-title {
    font-size: 32px;
    font-weight: 900;
    color: #065f46;
    margin: 0 0 12px;
    letter-spacing: -1px;
    position: relative;
    z-index: 1;
}
[data-theme="dark"] .ob-done-title { color: #6ee7b7; }
.ob-done-sub {
    font-size: 15.5px;
    color: #64748b;
    margin: 0 0 24px;
    position: relative;
    z-index: 1;
    line-height: 1.6;
}
[data-theme="dark"] .ob-done-sub { color: #94a3b8; }

/* Empty state */
.ob-empty {
    text-align: center;
    padding: 80px 30px;
    background: #fff;
    border-radius: 24px;
    border: 1px solid #e2e8f0;
}
[data-theme="dark"] .ob-empty { background: #0f1a2e; border-color: #1e293b; }
.ob-empty-icon {
    width: 96px; height: 96px;
    margin: 0 auto 22px;
    border-radius: 26px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    animation: iconFloat 3s ease-in-out infinite;
}
[data-theme="dark"] .ob-empty-icon {
    background: rgba(37,99,235,0.15);
}
.ob-empty h3 {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 8px;
}
[data-theme="dark"] .ob-empty h3 { color: #f8fafc; }
.ob-empty p {
    color: #64748b;
    font-size: 14.5px;
    margin: 0 0 18px;
    line-height: 1.6;
}
[data-theme="dark"] .ob-empty p { color: #94a3b8; }
.ob-debug-hint {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    background: #fef3c7;
    border: 1.5px solid #fcd34d;
    border-radius: 10px;
    color: #92400e;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.ob-debug-hint:hover {
    background: #fde68a;
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 768px) {
    .ob-wrap { padding: 16px; }
    .ob-hero { padding: 28px 22px; border-radius: 20px; }
    .ob-hero h1 { font-size: 24px; }
    .ob-hero p { font-size: 14px; }
    .ob-hero-icon { width: 68px; height: 68px; font-size: 32px; }
    .ob-task { padding: 14px 16px; }
    .ob-task-title { font-size: 14.5px; }
    .ob-done-title { font-size: 24px; }
    .ob-done-icon { width: 88px; height: 88px; font-size: 42px; }
    .ob-cat-badge { display: none; }
}
</style>

<div class="ob-wrap">

    <?php if (!$onboarding): ?>
        <div class="ob-empty">
            <div class="ob-empty-icon"><i class="bi bi-clipboard-check"></i></div>
            <h3>No Onboarding Assigned</h3>
            <p>Your onboarding checklist will appear here once assigned by HR.</p>
            <a href="?debug=1" class="ob-debug-hint">
                <i class="bi bi-bug-fill"></i> Debug Info
            </a>
        </div>

    <?php elseif ($total === 0): ?>
        <div class="ob-empty">
            <div class="ob-empty-icon" style="background: linear-gradient(135deg, #fef3c7, #fde68a); color: #d97706;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <h3>Onboarding Assigned — No Tasks</h3>
            <p>HR ne onboarding assign kiya hai lekin template me tasks nahi hain.<br>Please HR se contact karo.</p>
            <a href="?debug=1" class="ob-debug-hint"><i class="bi bi-bug-fill"></i> Debug</a>
        </div>

    <?php elseif ($pct >= 100): ?>
        <div class="ob-done-card">
            <div class="ob-done-icon"><i class="bi bi-check2-circle"></i></div>
            <h2 class="ob-done-title">🎉 All Done!</h2>
            <p class="ob-done-sub">
                You've completed all <?= $total ?> onboarding tasks!<br>
                Welcome aboard — we're thrilled to have you on the team.
            </p>
            <?php if (!empty($onboarding['completed_at'])): ?>
                <div style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:#fff;border:1.5px solid #86efac;border-radius:12px;font-size:13px;font-weight:700;color:#065f46;position:relative;z-index:1;">
                    <i class="bi bi-calendar-check-fill"></i>
                    Completed on <?= date('d M Y', strtotime($onboarding['completed_at'])) ?>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>

        <!-- HERO -->
        <div class="ob-hero">
            <div class="ob-hero-inner">
                <div class="ob-hero-text">
                    <h1>👋 Welcome, <?= htmlspecialchars(explode(' ', $userName)[0]) ?>!</h1>
                    <p><?= htmlspecialchars($onboarding['template_desc'] ?: 'Complete your onboarding checklist to get started.') ?></p>
                    <div class="ob-progress-big">
                        <div class="ob-progress-big-info">
                            <span>📊 Overall Progress</span>
                            <span><?= $done ?> / <?= $total ?> tasks • <?= $pct ?>%</span>
                        </div>
                        <div class="ob-progress-big-track">
                            <div class="ob-progress-big-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                </div>
                <div class="ob-hero-icon">
                    <i class="bi <?= htmlspecialchars($onboarding['template_icon'] ?: 'bi-clipboard-check-fill') ?>"></i>
                </div>
            </div>
        </div>

        <!-- CATEGORIES -->
        <?php foreach ($grouped as $cat => $tasks):
            [$catLabel, $catIcon, $catColor] = $categoryMeta[$cat] ?? ['Other', 'bi-circle', '#64748b'];
            $catDone = count(array_filter($tasks, fn($t) => $t['status'] === 'completed'));
            $catTotal = count($tasks);
            $catPct = $catTotal > 0 ? round(($catDone / $catTotal) * 100) : 0;
        ?>
            <div class="ob-category" style="--cat-color: <?= $catColor ?>; --cat-bg: <?= $catColor ?>15;">
                <div class="ob-cat-head">
                    <div class="ob-cat-icon"><i class="bi <?= $catIcon ?>"></i></div>
                    <div class="ob-cat-info">
                        <div class="ob-cat-title"><?= $catLabel ?></div>
                        <div class="ob-cat-count"><?= $catDone ?> of <?= $catTotal ?> completed</div>
                    </div>
                    <?php if ($catPct === 100): ?>
                        <span class="ob-cat-badge">
                            <i class="bi bi-check-circle-fill"></i> Done
                        </span>
                    <?php else: ?>
                        <span class="ob-cat-badge"><?= $catPct ?>%</span>
                    <?php endif; ?>
                </div>

                <?php foreach ($tasks as $t):
                    $isDone = $t['status'] === 'completed';
                ?>
                    <form method="POST" class="ob-task <?= $isDone ? 'completed' : '' ?>" onclick="this.submit()">
                        <input type="hidden" name="action" value="toggle_task">
                        <input type="hidden" name="progress_id" value="<?= (int)$t['id'] ?>">

                        <div class="ob-task-check">
                            <i class="bi bi-check-lg"></i>
                        </div>

                        <div class="ob-task-body">
                            <div class="ob-task-title">
                                <?= htmlspecialchars($t['title']) ?>
                                <?php if ($t['is_required']): ?>
                                    <span class="ob-badge required">Required</span>
                                <?php endif; ?>
                                <span class="ob-badge role-<?= htmlspecialchars($t['assigned_to_role']) ?>">
                                    <?= ucfirst($t['assigned_to_role']) ?>
                                </span>
                            </div>
                            <?php if ($t['description']): ?>
                                <div class="ob-task-desc"><?= htmlspecialchars($t['description']) ?></div>
                            <?php endif; ?>
                            <div class="ob-task-meta">
                                <span><i class="bi bi-calendar-day"></i> Day <?= max(1, (int)$t['days_after_join'] + 1) ?></span>
                                <?php if ($isDone && !empty($t['completed_at'])): ?>
                                    <span style="color:#059669;">
                                        <i class="bi bi-check-circle-fill"></i> Done <?= date('d M Y', strtotime($t['completed_at'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
// Auto-detect dark mode
(function() {
    try {
        const theme = localStorage.getItem('wp_public_theme')
            || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    } catch(e) {}
})();

// Prevent double submit on task toggle
document.querySelectorAll('.ob-task').forEach(form => {
    form.addEventListener('submit', function() {
        this.style.pointerEvents = 'none';
        this.style.opacity = '0.7';
    });
});

// Confetti effect when all done (only if 100%)
<?php if ($onboarding && $pct >= 100): ?>
document.addEventListener('DOMContentLoaded', function() {
    const colors = ['#10b981', '#059669', '#34d399', '#6ee7b7', '#fbbf24', '#ec4899'];
    for (let i = 0; i < 40; i++) {
        const confetti = document.createElement('div');
        confetti.style.cssText = `
            position: fixed;
            top: -10px;
            left: ${Math.random() * 100}%;
            width: ${6 + Math.random() * 6}px;
            height: ${6 + Math.random() * 6}px;
            background: ${colors[Math.floor(Math.random() * colors.length)]};
            border-radius: ${Math.random() > 0.5 ? '50%' : '2px'};
            z-index: 9999;
            pointer-events: none;
            animation: fall ${2 + Math.random() * 3}s linear forwards;
            animation-delay: ${Math.random() * 0.5}s;
            transform: rotate(${Math.random() * 360}deg);
        `;
        document.body.appendChild(confetti);
        setTimeout(() => confetti.remove(), 6000);
    }

    const style = document.createElement('style');
    style.textContent = `@keyframes fall {
        to {
            transform: translateY(100vh) rotate(${Math.random() * 720}deg);
            opacity: 0;
        }
    }`;
    document.head.appendChild(style);
});
<?php endif; ?>
</script>

<?php
if ($hasFooter) {
    include __DIR__ . '/includes/footer.php';
} else {
    ?>
    </body>
    </html>
    <?php
}
?>
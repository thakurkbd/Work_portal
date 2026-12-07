<?php
/**
 * Project View v3.0 — Modern Advanced (Column-Safe)
 * - Detects available columns
 * - Tabs: Overview, Tasks, Team, Activity, Files
 * - Team management, filters, export
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('project.view');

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
    try {
        $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}
$pCols = getTableColumns($pdo, 'projects');
function hasCol($cols, $name) { return isset($cols[$name]); }

$hasProjectMembers = tableExists($pdo, 'project_members');
$hasProjectActivity = tableExists($pdo, 'project_activity');

// ============================================================
// FETCH PROJECT
// ============================================================
$id = (int)($_GET['id'] ?? 0);
if (!$id) { flash_error('Invalid project'); redirect('projects.php'); }

// Build safe SELECT
$sel = ["p.id", "p.name"];
foreach (['description','status','start_date','end_date','budget','progress','color',
          'project_code','priority','manager_id','department_id','created_by','created_at'] as $c) {
    if (hasCol($pCols, $c)) $sel[] = "p.$c";
}

$sql = "SELECT " . implode(', ', $sel)
     . ", m.full_name AS manager_name, m.avatar AS manager_avatar, m.designation AS manager_designation"
     . ", d.name AS dept_name"
     . ", c.full_name AS creator_name"
     . " FROM projects p";

if (hasCol($pCols, 'manager_id'))    $sql .= " LEFT JOIN users m ON m.id = p.manager_id";
if (hasCol($pCols, 'department_id')) $sql .= " LEFT JOIN departments d ON d.id = p.department_id";
if (hasCol($pCols, 'created_by'))    $sql .= " LEFT JOIN users c ON c.id = p.created_by";

$sql .= " WHERE p.id = ? AND p.deleted_at IS NULL";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $project = $stmt->fetch();
} catch (Exception $e) {
    $project = null;
}

if (!$project) { flash_error('Project not found'); redirect('projects.php'); }

// ============================================================
// TASKS
// ============================================================
$tasks = [];
try {
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name AS assignee_name, u.avatar AS assignee_avatar,
               s.name AS status_name, p.name AS priority_name
        FROM tasks t
        LEFT JOIN users u ON t.assignee_id = u.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        WHERE t.project_id = ? AND t.deleted_at IS NULL
        ORDER BY 
            CASE WHEN s.name = 'Completed' THEN 1 ELSE 0 END,
            t.due_date ASC,
            t.id DESC
        LIMIT 100
    ");
    $stmt->execute([$id]);
    $tasks = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// MEMBERS
// ============================================================
$members = [];
if ($hasProjectMembers) {
    try {
        $stmt = $pdo->prepare("
            SELECT pm.*, u.full_name, u.avatar, u.designation, u.email
            FROM project_members pm
            JOIN users u ON pm.user_id = u.id
            WHERE pm.project_id = ?
            ORDER BY u.full_name
        ");
        $stmt->execute([$id]);
        $members = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// Fallback: derive members from task assignees
if (empty($members)) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT u.id AS user_id, u.full_name, u.avatar, u.designation, u.email
            FROM tasks t
            INNER JOIN users u ON t.assignee_id = u.id
            WHERE t.project_id = ? AND t.deleted_at IS NULL
            ORDER BY u.full_name
        ");
        $stmt->execute([$id]);
        $members = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// ACTIVITY
// ============================================================
$activities = [];
if ($hasProjectActivity) {
    try {
        $stmt = $pdo->prepare("
            SELECT pa.*, u.full_name, u.avatar
            FROM project_activity pa
            LEFT JOIN users u ON pa.user_id = u.id
            WHERE pa.project_id = ?
            ORDER BY pa.id DESC LIMIT 30
        ");
        $stmt->execute([$id]);
        $activities = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// ============================================================
// STATS
// ============================================================
$stats = ['total' => 0, 'completed' => 0, 'in_progress' => 0, 'overdue' => 0, 'todo' => 0];
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN s.name='In Progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN s.name='To Do' THEN 1 ELSE 0 END) AS todo,
            SUM(CASE WHEN s.name<>'Completed' AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue
        FROM tasks t
        LEFT JOIN statuses s ON t.status_id = s.id
        WHERE t.project_id = ? AND t.deleted_at IS NULL
    ");
    $stmt->execute([$id]);
    $stats = $stmt->fetch() ?: $stats;
} catch (Exception $e) {}

$progress = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : 0;

// Days remaining
$daysLeft = null;
$isOverdue = false;
if (!empty($project['end_date'])) {
    $daysLeft = (int)round((strtotime($project['end_date']) - strtotime('today')) / 86400);
    $isOverdue = $daysLeft < 0 && ($project['status'] ?? '') !== 'completed';
}

// ============================================================
// FILES (aggregated from attachments)
// ============================================================
$files = [];
try {
    $stmt = $pdo->prepare("
        SELECT ta.*, t.task_id, t.title AS task_title, u.full_name AS uploader_name
        FROM task_attachments ta
        INNER JOIN tasks t ON ta.task_id = t.id
        LEFT JOIN users u ON ta.uploaded_by = u.id
        WHERE t.project_id = ? AND t.deleted_at IS NULL
        ORDER BY ta.id DESC
        LIMIT 50
    ");
    $stmt->execute([$id]);
    $files = $stmt->fetchAll();
} catch (Exception $e) {}

// ============================================================
// ALL USERS (for adding)
// ============================================================
$memberIds = array_column($members, 'user_id');
if (!empty($memberIds)) {
    $ph = implode(',', array_fill(0, count($memberIds), '?'));
    $stmt = $pdo->prepare("SELECT id, full_name, avatar, designation FROM users 
                          WHERE is_active=1 AND deleted_at IS NULL 
                          AND id NOT IN ($ph) ORDER BY full_name LIMIT 100");
    $stmt->execute($memberIds);
    $allUsers = $stmt->fetchAll();
} else {
    $allUsers = $pdo->query("SELECT id, full_name, avatar, designation FROM users 
                            WHERE is_active=1 AND deleted_at IS NULL 
                            ORDER BY full_name LIMIT 100")->fetchAll();
}

// ============================================================
// HELPERS
// ============================================================
function statusColor($status) {
    return [
        'active'    => '#2563EB',
        'planning'  => '#8b5cf6',
        'on_hold'   => '#f59e0b',
        'completed' => '#10b981',
        'cancelled' => '#64748b',
    ][$status] ?? '#2563EB';
}

$projectColor = $project['color'] ?? statusColor($project['status'] ?? 'active');

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/project-view.css">

<div class="pv-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="pv-hero" style="--pv-color:<?= e($projectColor) ?>;">
        <div class="pv-hero-inner">
            <div style="flex:1;min-width:280px;">
                <div class="pv-hero-badges">
                    <?php if (!empty($project['project_code'])): ?>
                        <span class="pv-hero-badge">
                            <i class="bi bi-hash"></i> <?= e($project['project_code']) ?>
                        </span>
                    <?php endif; ?>
                    <span class="pv-hero-badge">
                        <i class="bi bi-circle-fill" style="font-size:7px;"></i>
                        <?= e(ucfirst(str_replace('_', ' ', $project['status'] ?? 'active'))) ?>
                    </span>
                    <?php if (!empty($project['priority'])): ?>
                        <span class="pv-hero-badge">
                            <i class="bi bi-flag-fill"></i>
                            <?= e(ucfirst($project['priority'])) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($isOverdue): ?>
                        <span class="pv-hero-badge" style="background:rgba(239,68,68,0.3);border-color:rgba(239,68,68,0.5);">
                            <i class="bi bi-exclamation-triangle-fill"></i> Overdue
                        </span>
                    <?php endif; ?>
                </div>
                <h1><?= e($project['name']) ?></h1>
                <?php if (!empty($project['description'])): ?>
                    <p><?= e($project['description']) ?></p>
                <?php else: ?>
                    <p style="opacity:0.65;">No description provided</p>
                <?php endif; ?>
            </div>
            <div class="pv-hero-actions">
                <?php if (can('task.create')): ?>
                    <a href="task-add.php?project_id=<?= $id ?>" class="pv-hero-btn">
                        <i class="bi bi-plus-lg"></i> Add Task
                    </a>
                <?php endif; ?>
                <?php if (can('project.edit')): ?>
                    <a href="project-edit.php?id=<?= $id ?>" class="pv-hero-btn">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                <?php endif; ?>
                <a href="projects.php" class="pv-hero-btn primary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================================
         KPI GRID
         ============================================================ -->
    <div class="pv-kpi-grid">
        <div class="pv-kpi" style="--pv-kpi-color:#2563EB;--pv-kpi-bg:#eff6ff;">
            <div class="pv-kpi-icon"><i class="bi bi-list-check"></i></div>
            <div class="pv-kpi-val"><?= (int)$stats['total'] ?></div>
            <div class="pv-kpi-lbl">Total Tasks</div>
        </div>
        <div class="pv-kpi" style="--pv-kpi-color:#10b981;--pv-kpi-bg:#d1fae5;">
            <div class="pv-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="pv-kpi-val"><?= (int)$stats['completed'] ?></div>
            <div class="pv-kpi-lbl">Completed</div>
        </div>
        <div class="pv-kpi" style="--pv-kpi-color:#f59e0b;--pv-kpi-bg:#fef3c7;">
            <div class="pv-kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="pv-kpi-val"><?= (int)$stats['in_progress'] ?></div>
            <div class="pv-kpi-lbl">In Progress</div>
        </div>
        <div class="pv-kpi" style="--pv-kpi-color:#dc2626;--pv-kpi-bg:#fee2e2;">
            <div class="pv-kpi-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="pv-kpi-val"><?= (int)$stats['overdue'] ?></div>
            <div class="pv-kpi-lbl">Overdue</div>
        </div>
        <div class="pv-kpi" style="--pv-kpi-color:#8b5cf6;--pv-kpi-bg:#ede9fe;">
            <div class="pv-kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="pv-kpi-val"><?= count($members) ?></div>
            <div class="pv-kpi-lbl">Team Members</div>
        </div>
        <div class="pv-kpi" style="--pv-kpi-color:#14b8a6;--pv-kpi-bg:#ccfbf1;">
            <div class="pv-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="pv-kpi-val"><?= $progress ?>%</div>
            <div class="pv-kpi-lbl">Progress</div>
        </div>
    </div>

    <!-- ============================================================
         TABS
         ============================================================ -->
    <div class="pv-tabs" id="pvTabs">
        <button type="button" class="pv-tab active" data-tab="overview">
            <i class="bi bi-info-circle"></i> Overview
        </button>
        <button type="button" class="pv-tab" data-tab="tasks">
            <i class="bi bi-list-task"></i> Tasks
            <span class="tab-count"><?= (int)$stats['total'] ?></span>
        </button>
        <button type="button" class="pv-tab" data-tab="team">
            <i class="bi bi-people-fill"></i> Team
            <span class="tab-count"><?= count($members) ?></span>
        </button>
        <button type="button" class="pv-tab" data-tab="activity">
            <i class="bi bi-clock-history"></i> Activity
            <?php if (!empty($activities)): ?>
                <span class="tab-count"><?= count($activities) ?></span>
            <?php endif; ?>
        </button>
        <button type="button" class="pv-tab" data-tab="files">
            <i class="bi bi-paperclip"></i> Files
            <?php if (!empty($files)): ?>
                <span class="tab-count"><?= count($files) ?></span>
            <?php endif; ?>
        </button>
    </div>

    <!-- ============================================================
         TAB: OVERVIEW
         ============================================================ -->
    <div class="pv-tab-content active" data-tab-content="overview">

        <!-- Progress card -->
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-graph-up-arrow"></i> Project Progress
                </h5>
            </div>
            <div class="pv-card-body">
                <div class="pv-progress-wrap">
                    <div class="pv-donut">
                        <canvas id="progressDonut" width="130" height="130"></canvas>
                        <div class="pv-donut-inner">
                            <div class="pv-donut-val"><?= $progress ?>%</div>
                            <div class="pv-donut-lbl">Complete</div>
                        </div>
                    </div>
                    <div class="pv-progress-bar-modern">
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:12.5px;font-weight:700;color:#64748b;">
                            <span><?= (int)$stats['completed'] ?> of <?= (int)$stats['total'] ?> tasks completed</span>
                            <span style="color:#2563EB;font-size:14px;font-weight:900;"><?= $progress ?>%</span>
                        </div>
                        <div class="pv-progress-bar-track">
                            <div class="pv-progress-bar-fill" style="width:<?= $progress ?>%;"></div>
                        </div>

                        <?php if (!empty($project['start_date']) || !empty($project['end_date'])): ?>
                        <div class="pv-timeline">
                            <?php 
                            $sd = !empty($project['start_date']) ? strtotime($project['start_date']) : null;
                            $ed = !empty($project['end_date']) ? strtotime($project['end_date']) : null;
                            $today = strtotime('today');
                            $totalRange = ($sd && $ed) ? max(1, $ed - $sd) : 1;
                            $elapsedPct = $sd ? min(100, max(0, (($today - $sd) / $totalRange) * 100)) : 0;
                            ?>
                            <div class="pv-timeline-track">
                                <div class="pv-timeline-fill" style="width:<?= $elapsedPct ?>%;background:<?= $isOverdue ? '#dc2626' : '#10b981' ?>;"></div>
                                <?php if ($sd): ?>
                                    <div class="pv-timeline-dot" style="left:0%;"></div>
                                <?php endif; ?>
                                <?php if ($ed): ?>
                                    <div class="pv-timeline-dot" style="left:100%;border-color:<?= $isOverdue ? '#dc2626' : '#2563EB' ?>;"></div>
                                <?php endif; ?>
                                <?php if ($sd && $ed && $today >= $sd && $today <= $ed): ?>
                                    <div class="pv-timeline-dot" style="left:<?= $elapsedPct ?>%;background:#2563EB;border-color:#fff;"></div>
                                <?php endif; ?>
                            </div>
                            <div class="pv-timeline-labels">
                                <span><?= $sd ? date('d M Y', $sd) : '—' ?></span>
                                <?php if ($daysLeft !== null): ?>
                                    <span style="color:<?= $isOverdue ? '#dc2626' : '#d97706' ?>;font-weight:800;">
                                        <?php if ($isOverdue): ?>
                                            <?= abs($daysLeft) ?> days overdue
                                        <?php elseif ($daysLeft === 0): ?>
                                            Due today
                                        <?php else: ?>
                                            <?= $daysLeft ?> days left
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                                <span><?= $ed ? date('d M Y', $ed) : '—' ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Meta grid -->
                <div class="pv-meta-grid" style="margin-top:24px;padding-top:20px;border-top:1px solid #f1f5f9;">
                    <?php if (!empty($project['manager_name'])): ?>
                    <div class="pv-meta-item">
                        <span class="pv-meta-lbl"><i class="bi bi-person-badge"></i> Manager</span>
                        <span class="pv-meta-val"><?= e($project['manager_name']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($project['dept_name'])): ?>
                    <div class="pv-meta-item">
                        <span class="pv-meta-lbl"><i class="bi bi-building"></i> Department</span>
                        <span class="pv-meta-val"><?= e($project['dept_name']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($project['budget']) && (float)$project['budget'] > 0): ?>
                    <div class="pv-meta-item">
                        <span class="pv-meta-lbl"><i class="bi bi-cash-stack"></i> Budget</span>
                        <span class="pv-meta-val">₹<?= number_format((float)$project['budget']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($project['creator_name'])): ?>
                    <div class="pv-meta-item">
                        <span class="pv-meta-lbl"><i class="bi bi-person-plus"></i> Created By</span>
                        <span class="pv-meta-val"><?= e($project['creator_name']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($project['created_at'])): ?>
                    <div class="pv-meta-item">
                        <span class="pv-meta-lbl"><i class="bi bi-calendar-plus"></i> Created</span>
                        <span class="pv-meta-val"><?= date('d M Y', strtotime($project['created_at'])) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent tasks preview -->
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-list-task"></i> Recent Tasks
                </h5>
                <button type="button" class="pv-hero-btn" style="background:#f1f5f9;color:#2563EB;border-color:transparent;padding:7px 12px;font-size:12px;" onclick="switchTab('tasks')">
                    View All <i class="bi bi-arrow-right"></i>
                </button>
            </div>
            <div class="pv-card-body no-pad">
                <?php if (empty($tasks)): ?>
                    <div class="pv-empty">
                        <i class="bi bi-inbox"></i>
                        <h5>No tasks yet</h5>
                        <p>Get started by creating your first task</p>
                        <?php if (can('task.create')): ?>
                            <a href="task-add.php?project_id=<?= $id ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg"></i> Add Task
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: foreach (array_slice($tasks, 0, 5) as $t): 
                    $isTOverdue = !empty($t['due_date']) && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed';
                ?>
                    <div class="pv-task-row">
                        <span class="pv-task-id"><?= e($t['task_id']) ?></span>
                        <div class="pv-task-info">
                            <a href="task-detail.php?id=<?= $t['id'] ?>" class="pv-task-title">
                                <?= e($t['title']) ?>
                            </a>
                            <div class="pv-task-meta">
                                <?php if (!empty($t['assignee_name'])): ?>
                                    <span><i class="bi bi-person"></i> <?= e($t['assignee_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($t['due_date'])): ?>
                                    <span class="<?= $isTOverdue ? 'overdue' : '' ?>">
                                        <i class="bi bi-calendar3"></i> <?= date('d M', strtotime($t['due_date'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="pv-badge <?= match(strtolower($t['status_name'] ?? '')) {
                            'completed' => 'green',
                            'in progress' => 'blue',
                            'blocked' => 'red',
                            'under review' => 'purple',
                            default => 'gray'
                        } ?>"><?= e($t['status_name'] ?? '—') ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

    </div>

    <!-- ============================================================
         TAB: TASKS
         ============================================================ -->
    <div class="pv-tab-content" data-tab-content="tasks">
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-list-task"></i> All Tasks (<?= count($tasks) ?>)
                </h5>
                <?php if (can('task.create')): ?>
                    <a href="task-add.php?project_id=<?= $id ?>" class="pv-hero-btn" style="background:#2563EB;color:#fff;border-color:#2563EB;padding:8px 14px;font-size:12.5px;">
                        <i class="bi bi-plus-lg"></i> Add Task
                    </a>
                <?php endif; ?>
            </div>
            <div class="pv-card-body no-pad">
                <?php if (empty($tasks)): ?>
                    <div class="pv-empty">
                        <i class="bi bi-inbox"></i>
                        <h5>No tasks yet</h5>
                        <p>Create tasks to track progress on this project</p>
                    </div>
                <?php else: foreach ($tasks as $t): 
                    $isTOverdue = !empty($t['due_date']) && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed';
                    $prioClass = match(strtolower($t['priority_name'] ?? '')) {
                        'critical' => 'red',
                        'high' => 'amber',
                        'medium' => 'blue',
                        'low' => 'gray',
                        default => 'gray'
                    };
                ?>
                    <div class="pv-task-row">
                        <span class="pv-task-id"><?= e($t['task_id']) ?></span>
                        <div class="pv-task-info">
                            <a href="task-detail.php?id=<?= $t['id'] ?>" class="pv-task-title">
                                <?= e($t['title']) ?>
                            </a>
                            <div class="pv-task-meta">
                                <?php if (!empty($t['assignee_name'])): ?>
                                    <span><i class="bi bi-person"></i> <?= e($t['assignee_name']) ?></span>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">Unassigned</span>
                                <?php endif; ?>
                                <?php if (!empty($t['due_date'])): ?>
                                    <span class="<?= $isTOverdue ? 'overdue' : '' ?>">
                                        <i class="bi bi-calendar3"></i> <?= date('d M', strtotime($t['due_date'])) ?>
                                        <?= $isTOverdue ? ' • overdue' : '' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($t['priority_name'])): ?>
                            <span class="pv-badge <?= $prioClass ?>"><?= e($t['priority_name']) ?></span>
                        <?php endif; ?>
                        <span class="pv-badge <?= match(strtolower($t['status_name'] ?? '')) {
                            'completed' => 'green',
                            'in progress' => 'blue',
                            'blocked' => 'red',
                            'under review' => 'purple',
                            default => 'gray'
                        } ?>"><?= e($t['status_name'] ?? '—') ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         TAB: TEAM
         ============================================================ -->
    <div class="pv-tab-content" data-tab-content="team">
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-people-fill"></i> Team Members (<?= count($members) ?>)
                </h5>
                <?php if (can('project.edit')): ?>
                    <button type="button" class="pv-hero-btn" style="background:#2563EB;color:#fff;border-color:#2563EB;padding:8px 14px;font-size:12.5px;" onclick="showAddMember()">
                        <i class="bi bi-person-plus"></i> Add Member
                    </button>
                <?php endif; ?>
            </div>
            <div class="pv-card-body">
                <?php if (empty($members)): ?>
                    <div class="pv-empty">
                        <i class="bi bi-people"></i>
                        <h5>No team members yet</h5>
                        <p>Add members to collaborate on this project</p>
                        <?php if (can('project.edit')): ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="showAddMember()">
                                <i class="bi bi-person-plus"></i> Add Member
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;">
                        <?php foreach ($members as $m): 
                            $memberKey = $m['user_id'] ?? $m['id'];
                        ?>
                            <div class="pv-member-card" data-member-id="<?= $memberKey ?>">
                                <img src="<?= e(get_avatar_url($m['avatar'] ?? null, $m['full_name'])) ?>" 
                                     class="pv-member-avatar" alt="">
                                <div class="pv-member-info">
                                    <div class="pv-member-name"><?= e($m['full_name']) ?></div>
                                    <div class="pv-member-role">
                                        <?= e($m['designation'] ?? 'Team Member') ?>
                                        <?php if (!empty($m['role_in_project'])): ?>
                                            • <strong><?= e($m['role_in_project']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (can('project.edit') && $hasProjectMembers): ?>
                                    <button type="button" class="pv-member-remove" 
                                            onclick="removeMember(<?= $memberKey ?>)"
                                            title="Remove from project">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         TAB: ACTIVITY
         ============================================================ -->
    <div class="pv-tab-content" data-tab-content="activity">
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-clock-history"></i> Activity Timeline
                </h5>
            </div>
            <div class="pv-card-body">
                <?php if (empty($activities)): ?>
                    <div class="pv-empty">
                        <i class="bi bi-clock-history"></i>
                        <h5>No activity yet</h5>
                        <p>Activity will appear as work progresses on this project</p>
                    </div>
                <?php else: foreach ($activities as $a): ?>
                    <div class="pv-activity-item">
                        <?php if (!empty($a['avatar']) || !empty($a['full_name'])): ?>
                            <img src="<?= e(get_avatar_url($a['avatar'] ?? null, $a['full_name'] ?? 'U')) ?>" 
                                 class="pv-activity-avatar" alt="">
                        <?php else: ?>
                            <div class="pv-activity-icon">
                                <i class="bi bi-gear-fill"></i>
                            </div>
                        <?php endif; ?>
                        <div class="pv-activity-body">
                            <div class="pv-activity-text">
                                <strong><?= e($a['full_name'] ?? 'System') ?></strong>
                                <?= e($a['description'] ?? $a['action'] ?? 'updated the project') ?>
                            </div>
                            <div class="pv-activity-time">
                                <i class="bi bi-clock"></i> <?= time_ago($a['created_at']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         TAB: FILES
         ============================================================ -->
    <div class="pv-tab-content" data-tab-content="files">
        <div class="pv-card">
            <div class="pv-card-head">
                <h5 class="pv-card-title">
                    <i class="bi bi-paperclip"></i> Project Files (<?= count($files) ?>)
                </h5>
            </div>
            <div class="pv-card-body no-pad">
                <?php if (empty($files)): ?>
                    <div class="pv-empty">
                        <i class="bi bi-file-earmark-x"></i>
                        <h5>No files yet</h5>
                        <p>Attachments from tasks will appear here</p>
                    </div>
                <?php else: foreach ($files as $f): 
                    $ext = strtolower(pathinfo($f['file_name'] ?? $f['filename'] ?? '', PATHINFO_EXTENSION));
                    $fileIcon = match($ext) {
                        'pdf' => ['bi-file-pdf-fill', '#dc2626', '#fee2e2'],
                        'doc','docx' => ['bi-file-word-fill', '#2563EB', '#dbeafe'],
                        'xls','xlsx','csv' => ['bi-file-excel-fill', '#059669', '#d1fae5'],
                        'ppt','pptx' => ['bi-file-ppt-fill', '#d97706', '#fef3c7'],
                        'jpg','jpeg','png','gif','webp' => ['bi-file-image-fill', '#7c3aed', '#ede9fe'],
                        'zip','rar','7z' => ['bi-file-zip-fill', '#f59e0b', '#fef3c7'],
                        default => ['bi-file-earmark-fill', '#64748b', '#f1f5f9']
                    };
                    $fileName = $f['file_name'] ?? $f['filename'] ?? 'Untitled';
                    $fileUrl = $f['file_path'] ?? $f['file_url'] ?? '';
                    $fileSize = $f['file_size'] ?? 0;
                ?>
                    <a href="<?= e($fileUrl) ?>" class="pv-file-row" target="_blank">
                        <div class="pv-file-icon" style="background:<?= $fileIcon[2] ?>;color:<?= $fileIcon[1] ?>;">
                            <i class="bi <?= $fileIcon[0] ?>"></i>
                        </div>
                        <div class="pv-file-info">
                            <div class="pv-file-name"><?= e($fileName) ?></div>
                            <div class="pv-file-meta">
                                <?php if ($fileSize > 0): ?>
                                    <i class="bi bi-database"></i> <?= round($fileSize / 1024, 1) ?> KB •
                                <?php endif; ?>
                                <?php if (!empty($f['task_title'])): ?>
                                    <i class="bi bi-list-task"></i> <?= e(substr($f['task_title'], 0, 30)) ?> •
                                <?php endif; ?>
                                <i class="bi bi-clock"></i> <?= time_ago($f['created_at'] ?? 'now') ?>
                            </div>
                        </div>
                        <i class="bi bi-download" style="color:#2563EB;font-size:15px;"></i>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     ADD MEMBER MODAL
     ============================================================ -->
<div class="pv-modal-overlay" id="addMemberModal">
    <div class="pv-modal">
        <div class="pv-modal-head">
            <h5 class="pv-modal-title">
                <i class="bi bi-person-plus-fill"></i> Add Team Member
            </h5>
            <button type="button" class="pv-modal-close" onclick="closeAddMember()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="pv-modal-body">
            <input type="text" 
                   class="pv-modal-search" 
                   id="userSearch" 
                   placeholder="🔍 Search team members..."
                   autofocus>

            <div class="pv-user-list" id="usersList">
                <?php if (empty($allUsers)): ?>
                    <div class="pv-empty" style="padding:40px 20px;">
                        <i class="bi bi-people"></i>
                        <h5>No users available</h5>
                        <p>All active users are already members</p>
                    </div>
                <?php else: foreach ($allUsers as $u): ?>
                    <div class="pv-user-row" 
                         data-user-id="<?= $u['id'] ?>"
                         data-name="<?= e(strtolower($u['full_name'])) ?>">
                        <img src="<?= e(get_avatar_url($u['avatar'], $u['full_name'])) ?>" alt="">
                        <div class="pv-user-info">
                            <div class="pv-user-name"><?= e($u['full_name']) ?></div>
                            <div class="pv-user-role"><?= e($u['designation'] ?? '—') ?></div>
                        </div>
                        <button type="button" 
                                class="pv-user-add" 
                                onclick="addMember(<?= $u['id'] ?>, this)">
                            <i class="bi bi-plus"></i> Add
                        </button>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="pv-toast" id="pvToast"></div>

<script>
/* ============================================================
   PROJECT VIEW SCRIPT
   ============================================================ */
const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
const CSRF_VAL  = '<?= csrf_token() ?>';
const PROJECT_ID = <?= (int)$id ?>;
const HAS_PM_TABLE = <?= $hasProjectMembers ? 'true' : 'false' ?>;

/* Toast */
function showPvToast(msg, type = '') {
    const t = document.getElementById('pvToast');
    t.className = 'pv-toast show ' + type;
    t.textContent = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* Tab switching */
function switchTab(name) {
    document.querySelectorAll('.pv-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.tab === name);
    });
    document.querySelectorAll('.pv-tab-content').forEach(c => {
        c.classList.toggle('active', c.dataset.tabContent === name);
    });
    // Save state
    try { localStorage.setItem('pv_active_tab_' + PROJECT_ID, name); } catch(e) {}
}

document.querySelectorAll('.pv-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        switchTab(this.dataset.tab);
    });
});

// Restore last tab
(function() {
    try {
        const last = localStorage.getItem('pv_active_tab_' + PROJECT_ID);
        if (last && document.querySelector(`.pv-tab[data-tab="${last}"]`)) {
            switchTab(last);
        }
    } catch(e) {}
})();

/* Progress Donut */
(function() {
    const canvas = document.getElementById('progressDonut');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const pct = <?= (int)$progress ?>;
    const size = 130;
    const lineWidth = 12;
    const radius = (size - lineWidth) / 2;
    const center = size / 2;

    // Background circle
    ctx.beginPath();
    ctx.arc(center, center, radius, 0, 2 * Math.PI);
    ctx.strokeStyle = '#f1f5f9';
    ctx.lineWidth = lineWidth;
    ctx.stroke();

    // Progress arc
    const startAngle = -Math.PI / 2;
    const endAngle = startAngle + (2 * Math.PI * pct / 100);

    const gradient = ctx.createLinearGradient(0, 0, size, size);
    gradient.addColorStop(0, '#2563EB');
    gradient.addColorStop(1, '#7c3aed');

    ctx.beginPath();
    ctx.arc(center, center, radius, startAngle, endAngle);
    ctx.strokeStyle = gradient;
    ctx.lineWidth = lineWidth;
    ctx.lineCap = 'round';
    ctx.stroke();
})();

/* Member management */
function showAddMember() {
    document.getElementById('addMemberModal').classList.add('show');
    document.getElementById('userSearch')?.focus();
}
function closeAddMember() {
    document.getElementById('addMemberModal').classList.remove('show');
}

document.getElementById('addMemberModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeAddMember();
});

document.getElementById('userSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.pv-user-row').forEach(row => {
        const name = row.dataset.name || '';
        row.style.display = !q || name.includes(q) ? '' : 'none';
    });
});

async function addMember(userId, btn) {
    if (!HAS_PM_TABLE) {
        showPvToast('Member management not available in this schema', 'error');
        return;
    }

    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i>';

    try {
        const res = await fetch('api/project-member-add.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                [CSRF_NAME]: CSRF_VAL,
                project_id: PROJECT_ID,
                user_id: userId
            })
        });
        const data = await res.json();

        if (data.success) {
            showPvToast('✓ Member added', 'success');
            setTimeout(() => location.reload(), 700);
        } else {
            showPvToast('Failed: ' + (data.message || 'Error'), 'error');
            btn.disabled = false;
            btn.innerHTML = original;
        }
    } catch (err) {
        showPvToast('Network error', 'error');
        btn.disabled = false;
        btn.innerHTML = original;
    }
}

async function removeMember(userId) {
    if (!confirm('Remove this member from the project?')) return;
    if (!HAS_PM_TABLE) return;

    try {
        const res = await fetch('api/project-member-remove.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                [CSRF_NAME]: CSRF_VAL,
                project_id: PROJECT_ID,
                user_id: userId
            })
        });
        const data = await res.json();

        if (data.success) {
            showPvToast('Member removed', 'success');
            document.querySelector(`.pv-member-card[data-member-id="${userId}"]`)?.remove();
        } else {
            showPvToast('Failed: ' + (data.message || 'Error'), 'error');
        }
    } catch (err) {
        showPvToast('Network error', 'error');
    }
}

/* Keyboard shortcuts */
document.addEventListener('keydown', function(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (e.ctrlKey || e.metaKey) return;

    switch(e.key.toLowerCase()) {
        case '1': switchTab('overview'); break;
        case '2': switchTab('tasks'); break;
        case '3': switchTab('team'); break;
        case '4': switchTab('activity'); break;
        case '5': switchTab('files'); break;
    }
    if (e.key === 'Escape') closeAddMember();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
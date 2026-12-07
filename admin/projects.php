<?php
/**
 * Projects v3.0 — Modern Advanced (Column-Safe)
 * Automatically detects available columns in `projects` table
 * Works even if priority_id, department_id, budget, etc. are missing
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('project.view');

// ============================================================
// DETECT AVAILABLE COLUMNS
// ============================================================
function getTableColumns($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $cols[$c['Field']] = true;
        }
        return $cache[$table] = $cols;
    } catch (Exception $e) {
        return $cache[$table] = [];
    }
}
$pCols = getTableColumns($pdo, 'projects');
function hasCol($cols, $name) { return isset($cols[$name]); }

// Safe: guarantee "status" column
if (!hasCol($pCols, 'status')) {
    // Fallback — status column must exist, else show error
    die('Projects table missing required column: status');
}

// ============================================================
// FILTERS
// ============================================================
$search     = trim($_GET['q'] ?? '');
$statusF    = $_GET['status'] ?? '';
$priorityF  = (int)($_GET['priority'] ?? 0);
$deptF      = (int)($_GET['dept'] ?? 0);
$managerF   = (int)($_GET['manager'] ?? 0);
$alertF     = $_GET['alert'] ?? '';
$dateFrom   = $_GET['date_from'] ?? '';
$dateTo     = $_GET['date_to'] ?? '';
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = (int)($_GET['per_page'] ?? 12);
$perPage    = in_array($perPage, [12, 24, 48, 96]) ? $perPage : 12;
$offset     = ($page - 1) * $perPage;
$sortBy     = $_GET['sort'] ?? 'id';
$sortDir    = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$viewMode   = $_GET['view'] ?? 'grid';
if (!in_array($viewMode, ['grid', 'list', 'timeline'])) $viewMode = 'grid';

// ============================================================
// BUILD WHERE
// ============================================================
$where  = ["p.deleted_at IS NULL"];
$params = [];

if ($search) {
    $parts = ["p.name LIKE ?"];
    $s = "%$search%";
    $params[] = $s;
    if (hasCol($pCols, 'description'))  { $parts[] = "p.description LIKE ?";  $params[] = $s; }
    if (hasCol($pCols, 'project_code')) { $parts[] = "p.project_code LIKE ?"; $params[] = $s; }
    $where[] = "(" . implode(" OR ", $parts) . ")";
}

if ($statusF !== '')                            { $where[] = "p.status = ?";        $params[] = $statusF; }
if ($priorityF && hasCol($pCols, 'priority_id')) { $where[] = "p.priority_id = ?";  $params[] = $priorityF; }
if ($deptF && hasCol($pCols, 'department_id'))   { $where[] = "p.department_id = ?"; $params[] = $deptF; }
if ($managerF && hasCol($pCols, 'manager_id'))   { $where[] = "p.manager_id = ?";   $params[] = $managerF; }
if ($dateFrom && hasCol($pCols, 'end_date'))     { $where[] = "p.end_date >= ?";    $params[] = $dateFrom; }
if ($dateTo && hasCol($pCols, 'end_date'))       { $where[] = "p.end_date <= ?";    $params[] = $dateTo; }

if ($alertF === 'overdue' && hasCol($pCols, 'end_date')) {
    $where[] = "p.status <> 'completed' AND p.end_date < CURDATE()";
} elseif ($alertF === 'active') {
    $where[] = "p.status = 'active'";
} elseif ($alertF === 'completed') {
    $where[] = "p.status = 'completed'";
} elseif ($alertF === 'on_hold') {
    $where[] = "p.status = 'on_hold'";
} elseif ($alertF === 'mine') {
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $p = [];
    if (hasCol($pCols, 'created_by')) $p[] = "p.created_by = $uid";
    if (hasCol($pCols, 'manager_id')) $p[] = "p.manager_id = $uid";
    if (!empty($p)) {
        $where[] = "(" . implode(" OR ", $p) . ")";
    } else {
        $where[] = "1=0"; // no way to filter
    }
} elseif ($alertF === 'ending_soon' && hasCol($pCols, 'end_date')) {
    $where[] = "p.status = 'active' AND p.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
}

$whereClause = implode(' AND ', $where);

// ============================================================
// SORT
// ============================================================
$sortMap = ['id' => 'p.id', 'name' => 'p.name', 'status' => 'p.status'];
if (hasCol($pCols, 'created_at')) $sortMap['created_at'] = 'p.created_at';
if (hasCol($pCols, 'start_date')) $sortMap['start_date'] = 'p.start_date';
if (hasCol($pCols, 'end_date'))   $sortMap['end_date']   = 'p.end_date';
if (hasCol($pCols, 'budget'))     $sortMap['budget']     = 'p.budget';
if (hasCol($pCols, 'progress'))   $sortMap['progress']   = 'p.progress';
if (hasCol($pCols, 'priority_id')) $sortMap['priority']  = 'p.priority_id';
if (!isset($sortMap[$sortBy])) $sortBy = 'id';
$sortCol = $sortMap[$sortBy];

// ============================================================
// COUNT
// ============================================================
$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects p WHERE $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// ============================================================
// BUILD SELECT (dynamic, column-safe)
// ============================================================
$sel = ["p.id", "p.name", "p.status"];
foreach (['description','start_date','end_date','budget','progress','project_code',
          'manager_id','department_id','priority_id','created_by','created_at'] as $col) {
    if (hasCol($pCols, $col)) $sel[] = "p.$col";
}

// Conditional JOIN columns — NULL if column missing
$sel[] = hasCol($pCols, 'priority_id')   ? "pr.name AS priority_name"    : "NULL AS priority_name";
$sel[] = hasCol($pCols, 'department_id') ? "d.name AS dept_name"          : "NULL AS dept_name";
$sel[] = hasCol($pCols, 'manager_id')    ? "m.full_name AS manager_name"  : "NULL AS manager_name";
$sel[] = hasCol($pCols, 'manager_id')    ? "m.avatar AS manager_avatar"   : "NULL AS manager_avatar";
$sel[] = hasCol($pCols, 'created_by')    ? "cr.full_name AS creator_name" : "NULL AS creator_name";

$sel[] = "(SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND deleted_at IS NULL) AS task_count";
$sel[] = "(SELECT COUNT(*) FROM tasks t LEFT JOIN statuses s ON t.status_id = s.id 
           WHERE t.project_id = p.id AND s.name = 'Completed' AND t.deleted_at IS NULL) AS task_done";
$sel[] = "(SELECT COUNT(*) FROM tasks t LEFT JOIN statuses s ON t.status_id = s.id 
           WHERE t.project_id = p.id AND s.name <> 'Completed' AND t.deleted_at IS NULL) AS task_pending";
$sel[] = "(SELECT COUNT(*) FROM tasks t LEFT JOIN statuses s ON t.status_id = s.id 
           WHERE t.project_id = p.id AND s.name <> 'Completed' 
             AND t.due_date < CURDATE() AND t.deleted_at IS NULL) AS task_overdue";
$sel[] = "(SELECT COUNT(DISTINCT assignee_id) FROM tasks 
           WHERE project_id = p.id AND assignee_id IS NOT NULL AND deleted_at IS NULL) AS member_count";

$sql = "SELECT " . implode(', ', $sel) . " FROM projects p";

if (hasCol($pCols, 'priority_id'))   $sql .= " LEFT JOIN priorities pr ON pr.id = p.priority_id";
if (hasCol($pCols, 'department_id')) $sql .= " LEFT JOIN departments d ON d.id = p.department_id";
if (hasCol($pCols, 'manager_id'))    $sql .= " LEFT JOIN users m ON m.id = p.manager_id";
if (hasCol($pCols, 'created_by'))    $sql .= " LEFT JOIN users cr ON cr.id = p.created_by";

$sql .= " WHERE $whereClause ORDER BY $sortCol $sortDir LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// ============================================================
// TEAM MEMBERS
// ============================================================
$projectMembers = [];
if (!empty($projects)) {
    $ids = array_column($projects, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    try {
        $ms = $pdo->prepare("
            SELECT DISTINCT t.project_id, u.id, u.full_name, u.avatar
            FROM tasks t
            INNER JOIN users u ON t.assignee_id = u.id
            WHERE t.project_id IN ($ph) AND t.deleted_at IS NULL
            ORDER BY t.project_id, u.full_name
            LIMIT 500
        ");
        $ms->execute($ids);
        foreach ($ms->fetchAll() as $row) {
            $projectMembers[$row['project_id']][] = $row;
        }
    } catch (Exception $e) {}
}

// ============================================================
// LOOKUPS
// ============================================================
$priorities = hasCol($pCols, 'priority_id')
    ? $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll()
    : [];

$departments = hasCol($pCols, 'department_id')
    ? $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll()
    : [];

$managers = hasCol($pCols, 'manager_id')
    ? $pdo->query("SELECT DISTINCT u.id, u.full_name FROM users u 
                   INNER JOIN projects p ON p.manager_id = u.id 
                   WHERE p.deleted_at IS NULL ORDER BY u.full_name")->fetchAll()
    : [];

// ============================================================
// QUICK STATS
// ============================================================
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$quickStats = [
    'all'       => (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE deleted_at IS NULL")->fetchColumn(),
    'active'    => (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status='active' AND deleted_at IS NULL")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status='completed' AND deleted_at IS NULL")->fetchColumn(),
    'on_hold'   => (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status='on_hold' AND deleted_at IS NULL")->fetchColumn(),
    'overdue'   => hasCol($pCols, 'end_date')
        ? (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status<>'completed' AND end_date < CURDATE() AND deleted_at IS NULL")->fetchColumn()
        : 0,
    'mine' => 0,
];

$mineWhere = [];
if (hasCol($pCols, 'manager_id')) $mineWhere[] = "manager_id = $currentUserId";
if (hasCol($pCols, 'created_by')) $mineWhere[] = "created_by = $currentUserId";
if (!empty($mineWhere)) {
    $quickStats['mine'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM projects WHERE (" . implode(' OR ', $mineWhere) . ") AND deleted_at IS NULL"
    )->fetchColumn();
}

// Hero aggregates
$aggBudget = hasCol($pCols, 'budget') ? "COALESCE(SUM(budget), 0)" : "0";
$aggStats = $pdo->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed,
        $aggBudget AS total_budget
    FROM projects WHERE deleted_at IS NULL
")->fetch() ?: ['total'=>0,'active'=>0,'completed'=>0,'total_budget'=>0];

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sqlAll = str_replace("LIMIT $perPage OFFSET $offset", "", $sql);
    $stmt = $pdo->prepare($sqlAll);
    $stmt->execute($params);
    $allRows = $stmt->fetchAll();

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="projects_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');

    fputcsv($out, ['Code','Name','Manager','Department','Priority','Status','Start','End','Progress %','Budget','Tasks','Completed','Overdue','Members']);
    foreach ($allRows as $r) {
        $progress = (int)($r['task_count'] ?? 0) > 0
            ? round((($r['task_done'] ?? 0) / $r['task_count']) * 100) : 0;
        fputcsv($out, [
            $r['project_code'] ?? '',
            $r['name'] ?? '',
            $r['manager_name'] ?? '',
            $r['dept_name'] ?? '',
            $r['priority_name'] ?? '',
            $r['status'] ?? '',
            $r['start_date'] ?? '',
            $r['end_date'] ?? '',
            $progress,
            $r['budget'] ?? '',
            $r['task_count'] ?? 0,
            $r['task_done'] ?? 0,
            $r['task_overdue'] ?? 0,
            $r['member_count'] ?? 0,
        ]);
    }
    fclose($out);
    exit;
}

// ============================================================
// BUILD QUERY STRING
// ============================================================
$currentQuery = $_GET;
unset($currentQuery['export']);
function pq($overrides = []) {
    global $currentQuery;
    return http_build_query(array_merge($currentQuery, $overrides));
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/projects.css">

<div class="pj-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="pj-hero">
        <div class="pj-hero-inner">
            <div>
                <h1>📁 Projects</h1>
                <p>Track, manage, and deliver every project with confidence</p>
                <div class="pj-hero-stats">
                    <div class="pj-hero-stat">
                        <span class="v"><?= number_format((int)($aggStats['total'] ?? 0)) ?></span>
                        <span class="l">Total</span>
                    </div>
                    <div class="pj-hero-stat">
                        <span class="v"><?= number_format((int)($aggStats['active'] ?? 0)) ?></span>
                        <span class="l">Active</span>
                    </div>
                    <div class="pj-hero-stat">
                        <span class="v"><?= number_format((int)($aggStats['completed'] ?? 0)) ?></span>
                        <span class="l">Completed</span>
                    </div>
                    <?php if ($quickStats['overdue'] > 0): ?>
                    <div class="pj-hero-stat">
                        <span class="v" style="color:#fecaca;"><?= $quickStats['overdue'] ?></span>
                        <span class="l">Overdue</span>
                    </div>
                    <?php endif; ?>
                    <?php if (($aggStats['total_budget'] ?? 0) > 0): ?>
                    <div class="pj-hero-stat">
                        <span class="v">₹<?= number_format((float)$aggStats['total_budget'] / 100000, 1) ?>L</span>
                        <span class="l">Budget</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="pj-hero-actions">
                <a href="?<?= pq(['export' => 'csv']) ?>" class="pj-hero-btn">
                    <i class="bi bi-download"></i> Export
                </a>
                <?php if (can('project.create')): ?>
                <a href="project-add.php" class="pj-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> New Project
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- QUICK TABS -->
    <div class="pj-tabs">
        <a href="projects.php" class="pj-tab <?= empty(array_filter([$statusF, $priorityF, $deptF, $managerF, $alertF, $search, $dateFrom, $dateTo]))?'active':'' ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i> All
            <span class="n"><?= $quickStats['all'] ?></span>
        </a>
        <a href="?alert=mine" class="pj-tab <?= $alertF==='mine'?'active':'' ?>">
            <i class="bi bi-person-check"></i> My Projects
            <span class="n"><?= $quickStats['mine'] ?></span>
        </a>
        <a href="?alert=active" class="pj-tab <?= $alertF==='active'?'active':'' ?>">
            <i class="bi bi-play-circle"></i> Active
            <span class="n"><?= $quickStats['active'] ?></span>
        </a>
        <a href="?alert=completed" class="pj-tab <?= $alertF==='completed'?'active':'' ?>">
            <i class="bi bi-check-circle"></i> Completed
            <span class="n"><?= $quickStats['completed'] ?></span>
        </a>
        <a href="?alert=on_hold" class="pj-tab <?= $alertF==='on_hold'?'active':'' ?>">
            <i class="bi bi-pause-circle"></i> On Hold
            <span class="n"><?= $quickStats['on_hold'] ?></span>
        </a>
        <a href="?alert=overdue" class="pj-tab <?= $alertF==='overdue'?'active':'' ?>">
            <i class="bi bi-exclamation-triangle"></i> Overdue
            <span class="n <?= $quickStats['overdue']>0?'danger':'' ?>"><?= $quickStats['overdue'] ?></span>
        </a>
        <a href="?alert=ending_soon" class="pj-tab <?= $alertF==='ending_soon'?'active':'' ?>">
            <i class="bi bi-clock-history"></i> Ending Soon
        </a>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="pj-toolbar" id="pjFilterForm">
        <?php if ($viewMode !== 'grid'): ?>
            <input type="hidden" name="view" value="<?= e($viewMode) ?>">
        <?php endif; ?>
        <input type="hidden" name="per_page" value="<?= $perPage ?>">

        <div class="pj-toolbar-left">
            <div class="pj-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="pjSearch" value="<?= e($search) ?>" 
                       placeholder="Search projects... (press /)" autocomplete="off">
            </div>

            <select name="status" class="pj-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="active"    <?= $statusF==='active'?'selected':'' ?>>Active</option>
                <option value="completed" <?= $statusF==='completed'?'selected':'' ?>>Completed</option>
                <option value="on_hold"   <?= $statusF==='on_hold'?'selected':'' ?>>On Hold</option>
                <option value="cancelled" <?= $statusF==='cancelled'?'selected':'' ?>>Cancelled</option>
            </select>

            <?php if (!empty($priorities)): ?>
            <select name="priority" class="pj-select" onchange="this.form.submit()">
                <option value="">All Priority</option>
                <?php foreach ($priorities as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $priorityF==$p['id']?'selected':'' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if (!empty($departments)): ?>
            <select name="dept" class="pj-select" onchange="this.form.submit()">
                <option value="">All Depts</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptF==$d['id']?'selected':'' ?>>
                        <?= e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <?php if (!empty(array_filter([$search, $statusF, $priorityF, $deptF, $managerF, $dateFrom, $dateTo]))): ?>
                <a href="projects.php" class="pj-tool-btn" style="color:#dc2626;">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
            <?php endif; ?>
        </div>

        <div class="pj-toolbar-right">
            <select name="sort" class="pj-select" onchange="this.form.submit()">
                <option value="id"         <?= $sortBy==='id'?'selected':'' ?>>Newest</option>
                <option value="name"       <?= $sortBy==='name'?'selected':'' ?>>Name A-Z</option>
                <?php if (hasCol($pCols,'end_date')): ?>
                <option value="end_date"   <?= $sortBy==='end_date'?'selected':'' ?>>Due Date</option>
                <?php endif; ?>
                <?php if (hasCol($pCols,'priority_id')): ?>
                <option value="priority"   <?= $sortBy==='priority'?'selected':'' ?>>Priority</option>
                <?php endif; ?>
                <?php if (hasCol($pCols,'progress')): ?>
                <option value="progress"   <?= $sortBy==='progress'?'selected':'' ?>>Progress</option>
                <?php endif; ?>
                <?php if (hasCol($pCols,'budget')): ?>
                <option value="budget"     <?= $sortBy==='budget'?'selected':'' ?>>Budget</option>
                <?php endif; ?>
            </select>

            <div class="pj-view-toggle">
                <a href="?<?= pq(['view'=>'grid', 'page'=>1]) ?>" class="<?= $viewMode==='grid'?'active':'' ?>" title="Grid">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </a>
                <a href="?<?= pq(['view'=>'list', 'page'=>1]) ?>" class="<?= $viewMode==='list'?'active':'' ?>" title="List">
                    <i class="bi bi-list-ul"></i>
                </a>
                <a href="?<?= pq(['view'=>'timeline', 'page'=>1]) ?>" class="<?= $viewMode==='timeline'?'active':'' ?>" title="Timeline">
                    <i class="bi bi-bar-chart-steps"></i>
                </a>
            </div>
        </div>
    </form>

    <!-- CONTENT -->
    <?php if (empty($projects)): ?>

        <div class="pj-empty">
            <i class="bi bi-folder2-open"></i>
            <h4>No projects found</h4>
            <p>Try adjusting filters or create a new project</p>
            <?php if (can('project.create')): ?>
                <a href="project-add.php" class="pj-hero-btn primary" 
                   style="background:#2563EB;color:#fff;margin-top:12px;display:inline-flex;">
                    <i class="bi bi-plus-lg"></i> Create Project
                </a>
            <?php endif; ?>
        </div>

    <?php elseif ($viewMode === 'grid'): ?>

        <div class="pj-grid">
            <?php foreach ($projects as $p): 
                $progress = (int)($p['task_count'] ?? 0) > 0 
                    ? round(($p['task_done'] / $p['task_count']) * 100) : 0;
                $isOverdue = !empty($p['end_date']) && strtotime($p['end_date']) < time() && $p['status'] !== 'completed';
                $daysLeft = !empty($p['end_date']) 
                    ? (int)round((strtotime($p['end_date']) - strtotime('today')) / 86400) : null;
                $isSoon = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7 && $p['status'] !== 'completed';

                $statusColor = [
                    'active'    => '#2563EB',
                    'completed' => '#10b981',
                    'on_hold'   => '#f59e0b',
                    'cancelled' => '#64748b',
                ][$p['status']] ?? '#2563EB';

                $members = $projectMembers[$p['id']] ?? [];
                $visibleMembers = array_slice($members, 0, 4);
                $moreCount = max(0, count($members) - 4);
                $pPriorityClass = 'b-' . strtolower($p['priority_name'] ?? 'medium');
            ?>
                <div class="pj-card <?= $isOverdue ? 'overdue' : '' ?>" 
                     data-project-id="<?= $p['id'] ?>"
                     data-project='<?= e(json_encode([
                        'id' => (int)$p['id'],
                        'code' => $p['project_code'] ?? '',
                        'name' => $p['name'],
                        'description' => $p['description'] ?? '',
                        'status' => $p['status'],
                        'priority' => $p['priority_name'] ?? '',
                        'manager' => $p['manager_name'] ?? '',
                        'manager_avatar' => get_avatar_url($p['manager_avatar'] ?? null, $p['manager_name'] ?? ''),
                        'dept' => $p['dept_name'] ?? '',
                        'start_date' => $p['start_date'] ?? '',
                        'end_date' => $p['end_date'] ?? '',
                        'budget' => $p['budget'] ?? null,
                        'progress' => $progress,
                        'task_count' => (int)($p['task_count'] ?? 0),
                        'task_done' => (int)($p['task_done'] ?? 0),
                        'task_pending' => (int)($p['task_pending'] ?? 0),
                        'task_overdue' => (int)($p['task_overdue'] ?? 0),
                        'member_count' => (int)($p['member_count'] ?? 0),
                     ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>

                    <div class="pj-card-top" style="--pj-color:<?= $statusColor ?>;"></div>

                    <div class="pj-card-head">
                        <div class="pj-card-title-wrap">
                            <?php if (!empty($p['project_code'])): ?>
                                <div class="pj-card-code"><?= e($p['project_code']) ?></div>
                            <?php endif; ?>
                            <a href="project-view.php?id=<?= $p['id'] ?>" class="pj-card-title">
                                <?= e($p['name']) ?>
                            </a>
                            <?php if (!empty($p['description'])): ?>
                                <div class="pj-card-desc"><?= e($p['description']) ?></div>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="pj-card-star" data-star-id="<?= $p['id'] ?>" title="Pin">
                            <i class="bi bi-star"></i>
                        </button>
                    </div>

                    <div class="pj-card-badges">
                        <span class="pj-badge b-<?= e($p['status']) ?>">
                            <?= e(ucfirst(str_replace('_', ' ', $p['status']))) ?>
                        </span>
                        <?php if (!empty($p['priority_name'])): ?>
                            <span class="pj-badge <?= $pPriorityClass ?>">
                                <?= e($p['priority_name']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($isOverdue): ?>
                            <span class="pj-badge b-overdue">
                                <i class="bi bi-exclamation-triangle-fill"></i> Overdue
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($p['dept_name'])): ?>
                            <span class="pj-badge b-low"><?= e($p['dept_name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="pj-card-progress">
                        <div class="pj-progress-row">
                            <span>Progress</span>
                            <span class="pct"><?= $progress ?>%</span>
                        </div>
                        <div class="pj-progress-bar">
                            <div class="pj-progress-fill" 
                                 style="width:<?= $progress ?>%;background:<?= $progress>=90?'#10b981':($progress>=50?'#2563EB':'#f59e0b') ?>;"></div>
                        </div>
                    </div>

                    <div class="pj-card-stats">
                        <div class="pj-stat done">
                            <div class="v"><?= (int)($p['task_done'] ?? 0) ?></div>
                            <div class="l">Done</div>
                        </div>
                        <div class="pj-stat pending">
                            <div class="v"><?= (int)($p['task_pending'] ?? 0) ?></div>
                            <div class="l">Pending</div>
                        </div>
                        <div class="pj-stat <?= (int)($p['task_overdue'] ?? 0) > 0 ? 'overdue' : '' ?>">
                            <div class="v"><?= (int)($p['task_overdue'] ?? 0) ?></div>
                            <div class="l">Overdue</div>
                        </div>
                    </div>

                    <div class="pj-card-foot">
                        <div class="pj-members">
                            <?php foreach ($visibleMembers as $m): ?>
                                <img src="<?= e(get_avatar_url($m['avatar'], $m['full_name'])) ?>" 
                                     class="pj-member-av" 
                                     title="<?= e($m['full_name']) ?>"
                                     alt="">
                            <?php endforeach; ?>
                            <?php if ($moreCount > 0): ?>
                                <span class="pj-member-more" title="<?= $moreCount ?> more">+<?= $moreCount ?></span>
                            <?php endif; ?>
                            <?php if (empty($visibleMembers)): ?>
                                <span style="font-size:11px;color:#94a3b8;">No team yet</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($p['end_date'])): ?>
                            <span class="pj-due <?= $isOverdue ? 'overdue' : ($isSoon ? 'soon' : '') ?>">
                                <i class="bi bi-calendar3"></i>
                                <?php if ($isOverdue): ?>
                                    <?= abs($daysLeft) ?>d late
                                <?php elseif ($daysLeft === 0): ?>
                                    Today
                                <?php elseif ($daysLeft !== null && $daysLeft > 0): ?>
                                    <?= $daysLeft ?>d left
                                <?php else: ?>
                                    <?= date('d M', strtotime($p['end_date'])) ?>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($viewMode === 'list'): ?>

        <div class="pj-table-wrap">
            <div style="overflow-x:auto;">
                <table class="pj-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Manager</th>
                            <th>Department</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Due</th>
                            <th>Team</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $p): 
                            $progress = (int)($p['task_count'] ?? 0) > 0 
                                ? round(($p['task_done'] / $p['task_count']) * 100) : 0;
                            $isOverdue = !empty($p['end_date']) && strtotime($p['end_date']) < time() && $p['status'] !== 'completed';
                            $members = $projectMembers[$p['id']] ?? [];
                            $pPriorityClass = 'b-' . strtolower($p['priority_name'] ?? 'medium');
                        ?>
                            <tr>
                                <td>
                                    <div style="display:flex;flex-direction:column;gap:2px;">
                                        <?php if (!empty($p['project_code'])): ?>
                                            <span style="font-family:monospace;font-size:10.5px;color:#64748b;font-weight:700;">
                                                <?= e($p['project_code']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <a href="project-view.php?id=<?= $p['id'] ?>" class="pj-table-proj-name">
                                            <?= e($p['name']) ?>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($p['manager_name'])): ?>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <img src="<?= e(get_avatar_url($p['manager_avatar'], $p['manager_name'])) ?>" 
                                                 style="width:28px;height:28px;border-radius:50%;object-fit:cover;" alt="">
                                            <span style="font-size:12.5px;"><?= e(explode(' ', $p['manager_name'])[0]) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;font-size:12px;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= e($p['dept_name'] ?? '—') ?></small></td>
                                <td>
                                    <?php if (!empty($p['priority_name'])): ?>
                                        <span class="pj-badge <?= $pPriorityClass ?>"><?= e($p['priority_name']) ?></span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="pj-badge b-<?= e($p['status']) ?>">
                                        <?= e(ucfirst(str_replace('_', ' ', $p['status']))) ?>
                                    </span>
                                </td>
                                <td style="min-width:120px;">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <div class="pj-progress-bar" style="flex:1;height:6px;">
                                            <div class="pj-progress-fill" 
                                                 style="width:<?= $progress ?>%;background:<?= $progress>=90?'#10b981':($progress>=50?'#2563EB':'#f59e0b') ?>;"></div>
                                        </div>
                                        <small style="font-weight:800;"><?= $progress ?>%</small>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($p['end_date'])): ?>
                                        <span style="font-size:12px;<?= $isOverdue ? 'color:#dc2626;font-weight:800;' : '' ?>">
                                            <?= date('d M Y', strtotime($p['end_date'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="pj-members">
                                        <?php foreach (array_slice($members, 0, 3) as $m): ?>
                                            <img src="<?= e(get_avatar_url($m['avatar'], $m['full_name'])) ?>" 
                                                 class="pj-member-av" 
                                                 style="width:24px;height:24px;"
                                                 title="<?= e($m['full_name']) ?>">
                                        <?php endforeach; ?>
                                        <?php if (count($members) > 3): ?>
                                            <span class="pj-member-more" style="width:24px;height:24px;font-size:9px;">
                                                +<?= count($members) - 3 ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="project-view.php?id=<?= $p['id'] ?>" 
                                       style="font-size:14px;color:#64748b;padding:6px;"
                                       title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (can('project.edit')): ?>
                                        <a href="project-edit.php?id=<?= $p['id'] ?>" 
                                           style="font-size:14px;color:#64748b;padding:6px;"
                                           title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: // TIMELINE ?>

        <div class="pj-timeline">
            <div class="tl-chart">
                <?php 
                $year = date('Y');
                $yearStart = strtotime("$year-01-01");
                $yearEnd = strtotime("$year-12-31");
                $yearRange = $yearEnd - $yearStart;
                ?>
                <div class="tl-months">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <div class="tl-month"><?= date('M', mktime(0, 0, 0, $m, 1)) ?></div>
                    <?php endfor; ?>
                </div>

                <?php if (empty($projects)): ?>
                    <div style="text-align:center;padding:40px;color:#94a3b8;">
                        No projects to display
                    </div>
                <?php else: foreach ($projects as $p): 
                    $progress = (int)($p['task_count'] ?? 0) > 0 
                        ? round(($p['task_done'] / $p['task_count']) * 100) : 0;
                    $startTs = !empty($p['start_date']) ? strtotime($p['start_date']) : $yearStart;
                    $endTs = !empty($p['end_date']) ? strtotime($p['end_date']) : $yearEnd;

                    $startTs = max($startTs, $yearStart);
                    $endTs = min($endTs, $yearEnd);
                    if ($endTs < $startTs) continue;

                    $leftPct = (($startTs - $yearStart) / $yearRange) * 100;
                    $widthPct = (($endTs - $startTs) / $yearRange) * 100;
                    $widthPct = max($widthPct, 2);

                    $statusColor = [
                        'active'    => '#2563EB',
                        'completed' => '#10b981',
                        'on_hold'   => '#f59e0b',
                        'cancelled' => '#64748b',
                    ][$p['status']] ?? '#2563EB';
                ?>
                    <div class="tl-row">
                        <a href="project-view.php?id=<?= $p['id'] ?>" class="tl-row-name" title="<?= e($p['name']) ?>">
                            <?= e($p['name']) ?>
                        </a>
                        <div class="tl-bar-track">
                            <div class="tl-bar" 
                                 style="left:<?= $leftPct ?>%;width:<?= $widthPct ?>%;background:<?= $statusColor ?>;"
                                 title="<?= e($p['name']) ?> — <?= $progress ?>%">
                                <?= $progress ?>%
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1 && $viewMode !== 'timeline'): ?>
    <div class="pj-pg">
        <div class="pj-pg-info">
            Showing <?= min($offset + 1, $total) ?>–<?= min($offset + $perPage, $total) ?> 
            of <?= number_format($total) ?> projects
        </div>

        <div class="pj-pg-controls">
            <a href="?<?= pq(['page' => 1]) ?>" class="pj-pg-btn <?= $page==1?'disabled':'' ?>">
                <i class="bi bi-chevron-double-left"></i>
            </a>
            <a href="?<?= pq(['page' => max(1, $page - 1)]) ?>" class="pj-pg-btn <?= $page==1?'disabled':'' ?>">
                <i class="bi bi-chevron-left"></i>
            </a>

            <?php 
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1): ?>
                <a href="?<?= pq(['page' => 1]) ?>" class="pj-pg-btn">1</a>
                <?php if ($start > 2): ?><span class="pj-pg-btn disabled">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a href="?<?= pq(['page' => $i]) ?>" class="pj-pg-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?><span class="pj-pg-btn disabled">…</span><?php endif; ?>
                <a href="?<?= pq(['page' => $totalPages]) ?>" class="pj-pg-btn"><?= $totalPages ?></a>
            <?php endif; ?>

            <a href="?<?= pq(['page' => min($totalPages, $page + 1)]) ?>" class="pj-pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                <i class="bi bi-chevron-right"></i>
            </a>
            <a href="?<?= pq(['page' => $totalPages]) ?>" class="pj-pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                <i class="bi bi-chevron-double-right"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- MODAL -->
<div class="pj-modal-overlay" id="modalOverlay"></div>
<aside class="pj-modal" id="projectModal">
    <div class="pj-modal-head">
        <h5 class="pj-modal-title">
            <i class="bi bi-folder-fill"></i> Project Details
        </h5>
        <button type="button" class="pj-modal-close" id="modalClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="pj-modal-body" id="modalBody"></div>
    <div class="pj-modal-actions">
        <a href="#" class="pj-modal-btn primary" id="modalOpen">
            <i class="bi bi-box-arrow-up-right"></i> Open Project
        </a>
        <button type="button" class="pj-modal-btn ghost" id="modalCloseBtn">
            Close
        </button>
    </div>
</aside>

<!-- TOAST -->
<div class="pj-toast" id="pjToast"></div>

<script>
const PJ_STARRED_KEY = 'pj_starred_projects';

function showPjToast(msg, type = '') {
    const t = document.getElementById('pjToast');
    t.className = 'pj-toast show ' + type;
    t.textContent = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* Star/Pin */
(function() {
    function getStars() {
        try { return JSON.parse(localStorage.getItem(PJ_STARRED_KEY) || '[]'); }
        catch { return []; }
    }
    function saveStars(list) {
        localStorage.setItem(PJ_STARRED_KEY, JSON.stringify(list));
    }
    function refresh() {
        const stars = getStars();
        document.querySelectorAll('.pj-card').forEach(card => {
            const id = String(card.dataset.projectId);
            const btn = card.querySelector('.pj-card-star');
            if (!btn) return;
            const icon = btn.querySelector('i');
            const starred = stars.includes(id);
            btn.classList.toggle('active', starred);
            icon.className = starred ? 'bi bi-star-fill' : 'bi bi-star';
            card.classList.toggle('starred', starred);
        });
    }
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.pj-card-star');
        if (!btn) return;
        e.stopPropagation();
        e.preventDefault();
        const id = String(btn.dataset.starId);
        let stars = getStars();
        if (stars.includes(id)) stars = stars.filter(s => s !== id);
        else stars.push(id);
        saveStars(stars);
        refresh();
        showPjToast(stars.includes(id) ? '⭐ Pinned' : 'Unpinned');
    });
    refresh();
})();

/* Modal */
(function() {
    const overlay = document.getElementById('modalOverlay');
    const modal = document.getElementById('projectModal');
    const body = document.getElementById('modalBody');
    const openBtn = document.getElementById('modalOpen');

    function openProjectModal(p) {
        const statusColor = {
            active: '#2563EB', completed: '#10b981',
            on_hold: '#f59e0b', cancelled: '#64748b'
        }[p.status] || '#2563EB';

        const priorityStyle = {
            'Critical': 'background:#fee2e2;color:#991b1b;',
            'High':     'background:#fef3c7;color:#92400e;',
            'Medium':   'background:#dbeafe;color:#1e40af;',
            'Low':      'background:#f1f5f9;color:#475569;'
        }[p.priority] || '';

        body.innerHTML = `
            <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;align-items:center;">
                ${p.code ? `<span style="font-family:monospace;font-size:11.5px;font-weight:800;padding:3px 9px;background:#eff6ff;color:#1e40af;border-radius:6px;">${esc(p.code)}</span>` : ''}
                <span style="display:inline-flex;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:800;text-transform:uppercase;background:${statusColor}20;color:${statusColor};">${esc((p.status||'').replace('_',' '))}</span>
                ${p.priority ? `<span style="display:inline-flex;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:800;text-transform:uppercase;${priorityStyle}">${esc(p.priority)}</span>` : ''}
            </div>
            <h3 style="font-size:18px;font-weight:800;color:#1e293b;line-height:1.4;margin:0 0 12px;">${esc(p.name)}</h3>
            ${p.description ? `<p style="color:#64748b;font-size:13.5px;line-height:1.6;margin-bottom:16px;">${esc(p.description.substring(0, 400))}${p.description.length > 400 ? '...' : ''}</p>` : ''}
            <div class="pj-field">
                <span class="lbl">Progress</span>
                <span class="val">
                    <div style="flex:1;max-width:220px;height:8px;background:#e2e8f0;border-radius:10px;overflow:hidden;">
                        <div style="width:${p.progress}%;height:100%;background:${p.progress>=90?'#10b981':(p.progress>=50?'#2563EB':'#f59e0b')};border-radius:10px;"></div>
                    </div>
                    <strong>${p.progress}%</strong>
                </span>
            </div>
            ${p.manager ? `
            <div class="pj-field">
                <span class="lbl">Manager</span>
                <span class="val"><img src="${esc(p.manager_avatar)}" alt=""> ${esc(p.manager)}</span>
            </div>` : ''}
            ${p.dept ? `
            <div class="pj-field">
                <span class="lbl">Department</span>
                <span class="val">${esc(p.dept)}</span>
            </div>` : ''}
            ${p.start_date || p.end_date ? `
            <div class="pj-field">
                <span class="lbl">Timeline</span>
                <span class="val">
                    <i class="bi bi-calendar3"></i>
                    ${p.start_date ? formatDate(p.start_date) : '—'} → ${p.end_date ? formatDate(p.end_date) : '—'}
                </span>
            </div>` : ''}
            ${p.budget ? `
            <div class="pj-field">
                <span class="lbl">Budget</span>
                <span class="val">₹${numberFormat(p.budget)}</span>
            </div>` : ''}
            <div class="pj-field">
                <span class="lbl">Tasks</span>
                <span class="val" style="gap:14px;">
                    <span style="color:#059669;"><i class="bi bi-check-circle-fill"></i> ${p.task_done} done</span>
                    <span style="color:#f59e0b;"><i class="bi bi-hourglass-split"></i> ${p.task_pending} pending</span>
                    ${p.task_overdue > 0 ? `<span style="color:#dc2626;"><i class="bi bi-exclamation-triangle-fill"></i> ${p.task_overdue} overdue</span>` : ''}
                </span>
            </div>
            <div class="pj-field">
                <span class="lbl">Team Size</span>
                <span class="val"><i class="bi bi-people-fill"></i> ${p.member_count} member${p.member_count !== 1 ? 's' : ''}</span>
            </div>
        `;
        openBtn.href = 'project-view.php?id=' + p.id;
        overlay.classList.add('show');
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function close() {
        overlay.classList.remove('show');
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function(e) {
        const card = e.target.closest('.pj-card');
        if (!card) return;
        if (e.target.closest('.pj-card-star, a, button')) return;
        try {
            const data = JSON.parse(card.dataset.project);
            openProjectModal(data);
        } catch (err) {}
    });

    document.getElementById('modalClose')?.addEventListener('click', close);
    document.getElementById('modalCloseBtn')?.addEventListener('click', close);
    overlay?.addEventListener('click', close);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') close();
    });
})();

/* Keyboard shortcuts */
document.addEventListener('keydown', function(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (e.ctrlKey || e.metaKey) return;
    if (e.key === '/') {
        e.preventDefault();
        document.getElementById('pjSearch')?.focus();
    }
    if (e.key.toLowerCase() === 'n') {
        <?php if (can('project.create')): ?>
        e.preventDefault();
        location.href = 'project-add.php';
        <?php endif; ?>
    }
});

/* Live search */
(function() {
    const input = document.getElementById('pjSearch');
    const form = document.getElementById('pjFilterForm');
    if (!input || !form) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 700);
    });
})();

/* Helpers */
function esc(s) {
    if (s == null) return '';
    return String(s).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}
function formatDate(d) {
    try {
        return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', { 
            day: '2-digit', month: 'short', year: 'numeric' 
        });
    } catch { return d; }
}
function numberFormat(n) {
    return Number(n).toLocaleString('en-IN');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
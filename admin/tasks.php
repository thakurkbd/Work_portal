<?php
/**
 * Tasks List v3.0 — Advanced
 * - Bulk actions
 * - Multiple view modes (table/compact/grid)
 * - Inline status update
 * - Star/pin tasks
 * - Column visibility
 * - CSV export
 * - Saved views (localStorage)
 * - Keyboard shortcuts
 * - Tags filter
 * - Date range
 * - Better sorting
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.view');

// ============================================================
// FILTERS
// ============================================================
$search          = trim($_GET['q'] ?? '');
$statusFilter    = (int)($_GET['status'] ?? 0);
$priorityFilter  = (int)($_GET['priority'] ?? 0);
$deptFilter      = (int)($_GET['dept'] ?? 0);
$assigneeFilter  = (int)($_GET['assignee'] ?? 0);
$categoryFilter  = (int)($_GET['category'] ?? 0);
$tagFilter       = trim($_GET['tag'] ?? '');
$alertFilter     = $_GET['alert'] ?? '';
$dateFrom        = $_GET['date_from'] ?? '';
$dateTo          = $_GET['date_to'] ?? '';
$page            = max(1, (int)($_GET['page'] ?? 1));
$perPage         = (int)($_GET['per_page'] ?? 20);
$perPage         = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;
$offset          = ($page - 1) * $perPage;
$sortBy          = $_GET['sort'] ?? 'id';
$sortDir         = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$viewMode        = $_GET['view'] ?? 'table';
if (!in_array($viewMode, ['table', 'compact', 'grid'])) $viewMode = 'table';

// ============================================================
// BUILD WHERE CLAUSE
// ============================================================
$where  = ["t.deleted_at IS NULL"];
$params = [];

if ($search) {
    $where[] = "(t.title LIKE ? OR t.task_id LIKE ? OR t.description LIKE ? OR t.tags LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s, $s);
}
if ($statusFilter)   { $where[] = "t.status_id = ?";       $params[] = $statusFilter; }
if ($priorityFilter) { $where[] = "t.priority_id = ?";     $params[] = $priorityFilter; }
if ($deptFilter)     { $where[] = "t.department_id = ?";   $params[] = $deptFilter; }
if ($assigneeFilter) { $where[] = "t.assignee_id = ?";     $params[] = $assigneeFilter; }
if ($categoryFilter) { $where[] = "t.category_id = ?";     $params[] = $categoryFilter; }
if ($tagFilter)      { $where[] = "t.tags LIKE ?";         $params[] = "%$tagFilter%"; }
if ($dateFrom)       { $where[] = "t.due_date >= ?";       $params[] = $dateFrom; }
if ($dateTo)         { $where[] = "t.due_date <= ?";       $params[] = $dateTo; }

// Alert filter
if ($alertFilter === 'overdue') {
    $where[] = "s.name <> 'Completed' AND t.due_date < CURDATE()";
} elseif ($alertFilter === 'today') {
    $where[] = "t.due_date = CURDATE()";
} elseif ($alertFilter === 'week') {
    $where[] = "t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($alertFilter === 'completed') {
    $where[] = "s.name = 'Completed'";
} elseif ($alertFilter === 'unassigned') {
    $where[] = "t.assignee_id IS NULL";
} elseif ($alertFilter === 'high') {
    $where[] = "p.name IN ('Critical','High')";
}

$whereClause = implode(' AND ', $where);

// ============================================================
// SORT WHITELIST
// ============================================================
$sortMap = [
    'id'        => 't.id',
    'task_id'   => 't.task_id',
    'title'     => 't.title',
    'due_date'  => 't.due_date',
    'created_at'=> 't.created_at',
    'updated_at'=> 't.updated_at',
    'priority'  => 'FIELD(p.name,\'Critical\',\'High\',\'Medium\',\'Low\')',
    'status'    => 's.name',
    'assignee'  => 'a.full_name',
];
if (!isset($sortMap[$sortBy])) $sortBy = 'id';
$sortCol = $sortMap[$sortBy];

// ============================================================
// COUNT + FETCH
// ============================================================
$countSql = "SELECT COUNT(*) FROM tasks t 
             LEFT JOIN statuses s ON t.status_id = s.id
             LEFT JOIN priorities p ON t.priority_id = p.id
             WHERE $whereClause";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$sql = "SELECT t.*, 
               c.name AS category_name,
               a.full_name AS assignee_name,
               a.avatar AS assignee_avatar,
               p.name AS priority_name,
               s.name AS status_name,
               d.name AS department_name,
               cr.full_name AS creator_name,
               (SELECT COUNT(*) FROM task_comments WHERE task_id = t.id AND deleted_at IS NULL) AS comment_count,
               (SELECT COUNT(*) FROM task_attachments WHERE task_id = t.id AND deleted_at IS NULL) AS attachment_count,
               (SELECT COUNT(*) FROM task_subtasks WHERE parent_task_id = t.id) AS subtask_count,
               (SELECT COUNT(*) FROM task_subtasks WHERE parent_task_id = t.id AND is_completed = 1) AS subtask_done
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN users a ON t.assignee_id = a.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN users cr ON t.created_by = cr.id
        WHERE $whereClause
        ORDER BY $sortCol $sortDir
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// ============================================================
// LOOKUPS
// ============================================================
$statuses    = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$priorities  = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$categories  = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$assignees   = $pdo->query("SELECT id, full_name FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

// Popular tags
$tagsRaw = $pdo->query("
    SELECT tags FROM tasks 
    WHERE tags IS NOT NULL AND tags <> '' AND deleted_at IS NULL
    LIMIT 500
")->fetchAll(PDO::FETCH_COLUMN);
$allTags = [];
foreach ($tagsRaw as $tagStr) {
    foreach (preg_split('/[,\|]/', $tagStr) as $t) {
        $t = trim($t);
        if ($t !== '') $allTags[$t] = ($allTags[$t] ?? 0) + 1;
    }
}
arsort($allTags);
$allTags = array_slice($allTags, 0, 20, true);

// ============================================================
// QUICK STATS
// ============================================================
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$qs = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ? AND deleted_at IS NULL");
$qs->execute([$currentUserId]);

$quickStats = [
    'all'        => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE deleted_at IS NULL")->fetchColumn(),
    'my'         => (int)$qs->fetchColumn(),
    'overdue'    => (int)$pdo->query("SELECT COUNT(*) FROM tasks t LEFT JOIN statuses s ON t.status_id=s.id WHERE s.name<>'Completed' AND t.due_date < CURDATE() AND t.deleted_at IS NULL")->fetchColumn(),
    'today'      => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE due_date = CURDATE() AND deleted_at IS NULL")->fetchColumn(),
    'unassigned' => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE assignee_id IS NULL AND deleted_at IS NULL")->fetchColumn(),
    'high'       => (int)$pdo->query("SELECT COUNT(*) FROM tasks t LEFT JOIN priorities p ON t.priority_id=p.id WHERE p.name IN ('Critical','High') AND t.deleted_at IS NULL")->fetchColumn(),
];

// ============================================================
// CSV EXPORT (before any HTML output)
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Export ALL matching (no pagination)
    $sqlAll = str_replace("LIMIT $perPage OFFSET $offset", "", $sql);
    $stmt = $pdo->prepare($sqlAll);
    $stmt->execute($params);
    $allRows = $stmt->fetchAll();

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tasks_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');

    fputcsv($out, ['Task ID','Title','Category','Assignee','Priority','Status','Department','Due Date','Progress %','Created','Comments','Attachments','Subtasks']);
    foreach ($allRows as $r) {
        $prog = round((float)$r['completion_percent'] * 100);
        fputcsv($out, [
            $r['task_id'],
            $r['title'],
            $r['category_name'] ?? '',
            $r['assignee_name'] ?? 'Unassigned',
            $r['priority_name'] ?? '',
            $r['status_name'] ?? '',
            $r['department_name'] ?? '',
            $r['due_date'] ?? '',
            $prog,
            $r['created_at'] ?? '',
            $r['comment_count'] ?? 0,
            $r['attachment_count'] ?? 0,
            ($r['subtask_done'] ?? 0) . '/' . ($r['subtask_count'] ?? 0),
        ]);
    }
    fclose($out);
    exit;
}

// ============================================================
// BUILD CURRENT QUERY STRING (for preserving filters)
// ============================================================
$currentQuery = $_GET;
unset($currentQuery['export']);
function buildQs($overrides = []) {
    global $currentQuery;
    return http_build_query(array_merge($currentQuery, $overrides));
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/tasks.css">

<div class="page-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="tasks-hero">
        <div class="tasks-hero-inner">
            <div>
                <h1>📋 All Tasks</h1>
                <p>
                    <?= number_format($total) ?> task<?= $total != 1 ? 's' : '' ?> found
                    <?php if ($page > 1): ?> • Page <?= $page ?> of <?= $totalPages ?><?php endif; ?>
                </p>
            </div>
            <div class="tasks-hero-actions">
                <a href="tasks-kanban.php" class="hero-btn">
                    <i class="bi bi-kanban"></i> Kanban
                </a>
                <a href="calendar.php" class="hero-btn">
                    <i class="bi bi-calendar3"></i> Calendar
                </a>
                <?php if (can('task.create')): ?>
                <a href="task-add.php" class="hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Create Task
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         QUICK TABS
         ============================================================ -->
    <div class="quick-tabs-bar">
        <a href="tasks.php" class="quick-tab <?= empty($_GET) || (count($_GET) === 0) ? 'active' : '' ?>">
            <i class="bi bi-list-check"></i> All
            <span class="count"><?= $quickStats['all'] ?></span>
        </a>
        <a href="tasks.php?assignee=<?= $currentUserId ?>" 
           class="quick-tab <?= $assigneeFilter == $currentUserId ? 'active' : '' ?>">
            <i class="bi bi-person-check"></i> My Tasks
            <span class="count"><?= $quickStats['my'] ?></span>
        </a>
        <a href="tasks.php?alert=overdue" class="quick-tab <?= $alertFilter == 'overdue' ? 'active' : '' ?>">
            <i class="bi bi-exclamation-triangle"></i> Overdue
            <span class="count <?= $quickStats['overdue'] > 0 ? 'danger' : '' ?>"><?= $quickStats['overdue'] ?></span>
        </a>
        <a href="tasks.php?alert=today" class="quick-tab <?= $alertFilter == 'today' ? 'active' : '' ?>">
            <i class="bi bi-calendar-day"></i> Today
            <span class="count"><?= $quickStats['today'] ?></span>
        </a>
        <a href="tasks.php?alert=week" class="quick-tab <?= $alertFilter == 'week' ? 'active' : '' ?>">
            <i class="bi bi-calendar-week"></i> This Week
        </a>
        <a href="tasks.php?alert=high" class="quick-tab <?= $alertFilter == 'high' ? 'active' : '' ?>">
            <i class="bi bi-fire"></i> High Priority
            <span class="count"><?= $quickStats['high'] ?></span>
        </a>
        <a href="tasks.php?alert=unassigned" class="quick-tab <?= $alertFilter == 'unassigned' ? 'active' : '' ?>">
            <i class="bi bi-person-dash"></i> Unassigned
            <span class="count"><?= $quickStats['unassigned'] ?></span>
        </a>
        <a href="tasks.php?alert=completed" class="quick-tab <?= $alertFilter == 'completed' ? 'active' : '' ?>">
            <i class="bi bi-check-circle"></i> Completed
        </a>
    </div>

    <!-- ============================================================
         TOOLBAR
         ============================================================ -->
    <div class="tasks-toolbar">
        <div class="tasks-toolbar-left">
            <button type="button" class="tool-btn" id="filterToggle">
                <i class="bi bi-funnel-fill"></i> Filters
                <?php 
                    $activeCount = 0;
                    if ($statusFilter) $activeCount++;
                    if ($priorityFilter) $activeCount++;
                    if ($deptFilter) $activeCount++;
                    if ($assigneeFilter) $activeCount++;
                    if ($categoryFilter) $activeCount++;
                    if ($tagFilter) $activeCount++;
                    if ($dateFrom || $dateTo) $activeCount++;
                    if ($search) $activeCount++;
                ?>
                <?php if ($activeCount > 0): ?>
                    <span class="filter-active-count"><?= $activeCount ?></span>
                <?php endif; ?>
            </button>

            <a href="?<?= buildQs(['export' => 'csv']) ?>" class="tool-btn" title="Download CSV">
                <i class="bi bi-download"></i> Export
            </a>

            <button type="button" class="tool-btn" id="saveViewBtn" title="Save current filters">
                <i class="bi bi-bookmark-plus"></i> Save View
            </button>
        </div>

        <div class="tasks-toolbar-right">
            <div class="view-toggle">
                <button type="button" data-view="table" class="<?= $viewMode==='table'?'active':'' ?>" title="Table view">
                    <i class="bi bi-table"></i>
                </button>
                <button type="button" data-view="compact" class="<?= $viewMode==='compact'?'active':'' ?>" title="Compact view">
                    <i class="bi bi-list-ul"></i>
                </button>
                <button type="button" data-view="grid" class="<?= $viewMode==='grid'?'active':'' ?>" title="Grid view">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </button>
            </div>

            <div style="position:relative;">
                <button type="button" class="tool-btn" id="colToggleBtn" title="Toggle columns">
                    <i class="bi bi-layout-three-columns"></i>
                </button>
                <div class="col-menu" id="colMenu">
                    <label><input type="checkbox" data-col="assignee" checked> Assignee</label>
                    <label><input type="checkbox" data-col="priority" checked> Priority</label>
                    <label><input type="checkbox" data-col="status" checked> Status</label>
                    <label><input type="checkbox" data-col="progress" checked> Progress</label>
                    <label><input type="checkbox" data-col="due" checked> Due Date</label>
                    <label><input type="checkbox" data-col="meta" checked> Meta</label>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         SAVED VIEWS
         ============================================================ -->
    <div class="saved-views" id="savedViews"></div>

    <!-- ============================================================
         FILTER PANEL
         ============================================================ -->
    <div class="filter-panel <?= $activeCount > 0 ? 'open' : '' ?>" id="filterPanel">
        <div class="filter-head" id="filterHead">
            <h5 class="filter-head-title">
                <i class="bi bi-funnel-fill"></i> Advanced Filters
                <?php if ($activeCount > 0): ?>
                    <span class="filter-active-count"><?= $activeCount ?> active</span>
                <?php endif; ?>
            </h5>
            <i class="bi bi-chevron-down" id="filterChevron"></i>
        </div>
        <div class="filter-body">
            <form method="GET">
                <?php if ($viewMode !== 'table'): ?>
                    <input type="hidden" name="view" value="<?= e($viewMode) ?>">
                <?php endif; ?>
                <input type="hidden" name="per_page" value="<?= $perPage ?>">

                <div class="filter-grid">
                    <div class="filter-field">
                        <label>Search</label>
                        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Title, ID, tags...">
                    </div>
                    <div class="filter-field">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All</option>
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $statusFilter==$s['id']?'selected':'' ?>>
                                    <?= e($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="">All</option>
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $priorityFilter==$p['id']?'selected':'' ?>>
                                    <?= e($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Assignee</label>
                        <select name="assignee">
                            <option value="">All</option>
                            <?php foreach ($assignees as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= $assigneeFilter==$a['id']?'selected':'' ?>>
                                    <?= e($a['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Department</label>
                        <select name="dept">
                            <option value="">All</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>>
                                    <?= e($d['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $categoryFilter==$c['id']?'selected':'' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Due From</label>
                        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
                    </div>
                    <div class="filter-field">
                        <label>Due To</label>
                        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
                    </div>
                </div>

                <?php if (!empty($allTags)): ?>
                <div class="tag-chips">
                    <span style="font-size:11px;font-weight:700;color:#64748b;align-self:center;margin-right:6px;">
                        TAGS:
                    </span>
                    <?php foreach ($allTags as $tag => $cnt): ?>
                        <a href="?<?= buildQs(['tag' => $tag, 'page' => 1]) ?>" 
                           class="tag-chip <?= $tagFilter === $tag ? 'active' : '' ?>">
                            #<?= e($tag) ?> <span class="cnt"><?= $cnt ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search"></i> Apply Filters
                    </button>
                    <a href="tasks.php" class="btn btn-light btn-sm">
                        <i class="bi bi-x-lg"></i> Clear All
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================
         BULK ACTION BAR
         ============================================================ -->
    <div class="bulk-bar" id="bulkBar">
        <div class="bulk-info">
            <i class="bi bi-check2-square" style="font-size:18px;"></i>
            <span class="bulk-count" id="bulkCount">0</span>
            <span>task(s) selected</span>
        </div>
        <div class="bulk-actions">
            <select id="bulkStatus">
                <option value="">Change Status...</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="bulkPriority">
                <option value="">Change Priority...</option>
                <?php foreach ($priorities as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="bulkAssign">
                <option value="">Assign To...</option>
                <?php foreach ($assignees as $a): ?>
                    <option value="<?= $a['id'] ?>"><?= e($a['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="danger" id="bulkDelete">
                <i class="bi bi-trash"></i> Delete
            </button>
            <button type="button" id="bulkClear">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <!-- ============================================================
         TASK LIST
         ============================================================ -->
    <div class="tasks-table-wrap">

        <?php if (empty($tasks)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h4>No tasks found</h4>
                <p>Try adjusting your filters or create a new task</p>
                <?php if (can('task.create')): ?>
                    <a href="task-add.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> Create Task
                    </a>
                <?php endif; ?>
            </div>

        <?php elseif ($viewMode === 'table'): ?>

            <table class="modern-table" id="tasksTable">
                <thead>
                    <tr>
                        <th style="width:36px;">
                            <input type="checkbox" class="row-checkbox" id="selectAll">
                        </th>
                        <th style="width:30px;"></th>
                        <?php
                        function sortLink($key, $label, $currentSort, $currentDir) {
                            $isActive = $currentSort === $key;
                            $nextDir = $isActive && $currentDir === 'ASC' ? 'DESC' : 'ASC';
                            $icon = $isActive ? ($currentDir === 'ASC' ? 'arrow-up' : 'arrow-down') : 'arrow-down-up';
                            $qs = http_build_query(array_merge($_GET, ['sort' => $key, 'dir' => $nextDir, 'page' => 1]));
                            echo '<a href="?' . $qs . '" class="sort-link ' . ($isActive ? 'active' : '') . '">'
                               . e($label) . ' <i class="bi bi-' . $icon . '"></i></a>';
                        }
                        sortLink('task_id', 'Task', $sortBy, $sortDir);
                        ?>
                        <th data-col="assignee"><?php sortLink('assignee', 'Assignee', $sortBy, $sortDir); ?></th>
                        <th data-col="priority"><?php sortLink('priority', 'Priority', $sortBy, $sortDir); ?></th>
                        <th data-col="status"><?php sortLink('status', 'Status', $sortBy, $sortDir); ?></th>
                        <th data-col="progress">Progress</th>
                        <th data-col="due"><?php sortLink('due_date', 'Due', $sortBy, $sortDir); ?></th>
                        <th data-col="meta">Meta</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tasks as $t): 
                    $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed';
                    $progress = round((float)$t['completion_percent'] * 100);
                ?>
                    <tr data-task-id="<?= $t['id'] ?>" class="<?= $isOverdue ? 'row-overdue' : '' ?>">
                        <td>
                            <input type="checkbox" class="row-checkbox task-checkbox" value="<?= $t['id'] ?>">
                        </td>
                        <td>
                            <button type="button" class="star-btn" data-star-id="<?= $t['id'] ?>" title="Pin">
                                <i class="bi bi-star"></i>
                            </button>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <span class="badge-soft badge-blue" style="font-family:monospace;font-size:10.5px;">
                                        <?= e($t['task_id']) ?>
                                    </span>
                                    <?php if ($t['subtask_count'] > 0): ?>
                                        <span class="badge-soft badge-gray" title="Subtasks">
                                            <i class="bi bi-check2-square"></i> <?= $t['subtask_done'] ?>/<?= $t['subtask_count'] ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge-soft badge-red" style="font-size:10px;">
                                            <i class="bi bi-exclamation-triangle"></i> Overdue
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <a href="task-detail.php?id=<?= $t['id'] ?>" class="task-title-link">
                                    <?= e($t['title']) ?>
                                </a>
                                <?php if ($t['category_name']): ?>
                                    <small class="text-muted" style="font-size:11px;">
                                        <?= e($t['category_name']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-col="assignee">
                            <?php if ($t['assignee_name']): ?>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(get_avatar_url($t['assignee_avatar'], $t['assignee_name'])) ?>" 
                                         class="rounded-circle" width="28" height="28" alt="">
                                    <span class="small"><?= e(explode(' ', $t['assignee_name'])[0]) ?></span>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td data-col="priority">
                            <span class="badge-soft <?= priority_badge_class($t['priority_name']) ?>">
                                <?= e($t['priority_name'] ?? '—') ?>
                            </span>
                        </td>
                        <td data-col="status">
                            <select class="inline-status" data-task-id="<?= $t['id'] ?>" data-original="<?= (int)$t['status_id'] ?>">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (int)$t['status_id']===(int)$s['id']?'selected':'' ?>>
                                        <?= e($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td data-col="progress" style="min-width:100px;">
                            <div class="progress-modern" style="height:6px;">
                                <div class="progress-fill" style="width:<?= $progress ?>%"></div>
                            </div>
                            <small class="text-muted"><?= $progress ?>%</small>
                        </td>
                        <td data-col="due">
                            <?php if ($t['due_date']): ?>
                                <span class="<?= $isOverdue ? 'text-danger fw-semibold' : '' ?> small">
                                    <?= date('d M Y', strtotime($t['due_date'])) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td data-col="meta">
                            <div class="d-flex gap-2 small text-muted">
                                <?php if ($t['comment_count'] > 0): ?>
                                    <span title="Comments"><i class="bi bi-chat"></i> <?= $t['comment_count'] ?></span>
                                <?php endif; ?>
                                <?php if ($t['attachment_count'] > 0): ?>
                                    <span title="Attachments"><i class="bi bi-paperclip"></i> <?= $t['attachment_count'] ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end">
                                <a href="task-detail.php?id=<?= $t['id'] ?>" class="btn btn-icon-sm" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if (can('task.edit')): ?>
                                    <a href="task-edit.php?id=<?= $t['id'] ?>" class="btn btn-icon-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        <?php elseif ($viewMode === 'compact'): ?>

            <div style="padding: 6px 0;">
                <?php foreach ($tasks as $t): 
                    $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed';
                ?>
                    <div class="compact-row" data-task-id="<?= $t['id'] ?>">
                        <input type="checkbox" class="row-checkbox task-checkbox" value="<?= $t['id'] ?>">
                        <button type="button" class="star-btn" data-star-id="<?= $t['id'] ?>">
                            <i class="bi bi-star"></i>
                        </button>
                        <span class="badge-soft badge-blue" style="font-family:monospace;font-size:10.5px;">
                            <?= e($t['task_id']) ?>
                        </span>
                        <a href="task-detail.php?id=<?= $t['id'] ?>" 
                           style="flex:1;min-width:0;font-weight:700;color:#1e293b;text-decoration:none;font-size:13.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= e($t['title']) ?>
                        </a>
                        <span class="badge-soft <?= priority_badge_class($t['priority_name']) ?>" style="font-size:10.5px;">
                            <?= e($t['priority_name'] ?? '—') ?>
                        </span>
                        <span class="badge-soft <?= status_badge_class($t['status_name']) ?>" style="font-size:10.5px;">
                            <?= e($t['status_name'] ?? '—') ?>
                        </span>
                        <?php if ($t['assignee_name']): ?>
                            <img src="<?= e(get_avatar_url($t['assignee_avatar'], $t['assignee_name'])) ?>" 
                                 class="rounded-circle" width="24" height="24" title="<?= e($t['assignee_name']) ?>">
                        <?php endif; ?>
                        <?php if ($t['due_date']): ?>
                            <small class="<?= $isOverdue ? 'text-danger fw-bold' : 'text-muted' ?>">
                                <?= date('d M', strtotime($t['due_date'])) ?>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <div class="grid-tasks" style="padding: 16px;">
                <?php foreach ($tasks as $t): 
                    $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed';
                    $progress = round((float)$t['completion_percent'] * 100);
                ?>
                    <div class="grid-card" data-task-id="<?= $t['id'] ?>">
                        <div class="gc-head">
                            <div style="display:flex;gap:6px;align-items:center;">
                                <input type="checkbox" class="row-checkbox task-checkbox" value="<?= $t['id'] ?>">
                                <span class="badge-soft badge-blue" style="font-family:monospace;font-size:10px;">
                                    <?= e($t['task_id']) ?>
                                </span>
                            </div>
                            <button type="button" class="star-btn" data-star-id="<?= $t['id'] ?>">
                                <i class="bi bi-star"></i>
                            </button>
                        </div>
                        <div class="gc-title">
                            <a href="task-detail.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                            <span class="badge-soft <?= priority_badge_class($t['priority_name']) ?>" style="font-size:10.5px;">
                                <?= e($t['priority_name'] ?? '—') ?>
                            </span>
                            <span class="badge-soft <?= status_badge_class($t['status_name']) ?>" style="font-size:10.5px;">
                                <?= e($t['status_name'] ?? '—') ?>
                            </span>
                            <?php if ($isOverdue): ?>
                                <span class="badge-soft badge-red" style="font-size:10.5px;">
                                    <i class="bi bi-exclamation-triangle"></i> Overdue
                                </span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top:12px;">
                            <div class="progress-modern" style="height:6px;">
                                <div class="progress-fill" style="width:<?= $progress ?>%"></div>
                            </div>
                            <small class="text-muted"><?= $progress ?>% complete</small>
                        </div>
                        <div class="gc-meta">
                            <?php if ($t['assignee_name']): ?>
                                <img src="<?= e(get_avatar_url($t['assignee_avatar'], $t['assignee_name'])) ?>" 
                                     class="rounded-circle" width="22" height="22">
                                <span><?= e(explode(' ', $t['assignee_name'])[0]) ?></span>
                            <?php else: ?>
                                <span><i class="bi bi-person-dash"></i> Unassigned</span>
                            <?php endif; ?>
                            <?php if ($t['due_date']): ?>
                                <span class="<?= $isOverdue ? 'text-danger fw-bold' : '' ?>">
                                    <i class="bi bi-calendar3"></i> <?= date('d M', strtotime($t['due_date'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="gc-footer">
                            <div class="d-flex gap-2 small text-muted">
                                <?php if ($t['comment_count'] > 0): ?>
                                    <span><i class="bi bi-chat"></i> <?= $t['comment_count'] ?></span>
                                <?php endif; ?>
                                <?php if ($t['attachment_count'] > 0): ?>
                                    <span><i class="bi bi-paperclip"></i> <?= $t['attachment_count'] ?></span>
                                <?php endif; ?>
                                <?php if ($t['subtask_count'] > 0): ?>
                                    <span><i class="bi bi-check2-square"></i> <?= $t['subtask_done'] ?>/<?= $t['subtask_count'] ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="task-detail.php?id=<?= $t['id'] ?>" class="btn btn-icon-sm">
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1 || $total > 0): ?>
        <div class="pg-bar">
            <div class="pg-info">
                Showing <?= min($offset + 1, $total) ?>–<?= min($offset + $perPage, $total) ?> 
                of <?= number_format($total) ?> tasks
            </div>

            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <select onchange="location.href='?<?= buildQs(['per_page' => '__PP__', 'page' => 1]) ?>'.replace('__PP__', this.value)"
                        style="padding:6px 10px;border-radius:8px;border:1px solid #e2e8f0;font-size:12.5px;">
                    <?php foreach ([10, 20, 50, 100] as $n): ?>
                        <option value="<?= $n ?>" <?= $perPage==$n?'selected':'' ?>><?= $n ?> / page</option>
                    <?php endforeach; ?>
                </select>

                <?php if ($totalPages > 1): ?>
                <div class="pg-controls">
                    <a href="?<?= buildQs(['page' => 1]) ?>" class="pg-btn <?= $page==1?'disabled':'' ?>">
                        <i class="bi bi-chevron-double-left"></i>
                    </a>
                    <a href="?<?= buildQs(['page' => max(1, $page - 1)]) ?>" class="pg-btn <?= $page==1?'disabled':'' ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>

                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    if ($start > 1): ?>
                        <a href="?<?= buildQs(['page' => 1]) ?>" class="pg-btn">1</a>
                        <?php if ($start > 2): ?><span class="pg-btn disabled">…</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <a href="?<?= buildQs(['page' => $i]) ?>" class="pg-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><span class="pg-btn disabled">…</span><?php endif; ?>
                        <a href="?<?= buildQs(['page' => $totalPages]) ?>" class="pg-btn"><?= $totalPages ?></a>
                    <?php endif; ?>

                    <a href="?<?= buildQs(['page' => min($totalPages, $page + 1)]) ?>" class="pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                    <a href="?<?= buildQs(['page' => $totalPages]) ?>" class="pg-btn <?= $page==$totalPages?'disabled':'' ?>">
                        <i class="bi bi-chevron-double-right"></i>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

</div>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/tasks-2.css">

<script>
/* ============================================================
   TASKS v3 SCRIPT
   ============================================================ */

const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
const CSRF_VAL  = '<?= csrf_token() ?>';
const CURRENT_QS = '<?= e(buildQs()) ?>';

/* ---------- Filter Panel Toggle ---------- */
(function() {
    const panel = document.getElementById('filterPanel');
    const head  = document.getElementById('filterHead');
    const btn   = document.getElementById('filterToggle');
    const chev  = document.getElementById('filterChevron');

    function toggle() {
        panel.classList.toggle('open');
        chev.className = panel.classList.contains('open') 
            ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
    }
    head?.addEventListener('click', toggle);
    btn?.addEventListener('click', toggle);
})();

/* ---------- View Mode Toggle ---------- */
(function() {
    document.querySelectorAll('.view-toggle button').forEach(btn => {
        btn.addEventListener('click', function() {
            const v = this.dataset.view;
            const params = new URLSearchParams(location.search);
            params.set('view', v);
            params.delete('page');
            location.href = 'tasks.php?' + params.toString();
        });
    });
})();

/* ---------- Column Visibility ---------- */
(function() {
    const KEY = 'tasks_hidden_cols';
    const menu = document.getElementById('colMenu');
    const btn = document.getElementById('colToggleBtn');

    function loadCols() {
        try { return JSON.parse(localStorage.getItem(KEY) || '[]'); }
        catch { return []; }
    }
    function saveCols(list) {
        localStorage.setItem(KEY, JSON.stringify(list));
    }
    function applyCols() {
        const hidden = loadCols();
        document.querySelectorAll('[data-col]').forEach(el => {
            el.style.display = hidden.includes(el.dataset.col) ? 'none' : '';
        });
        document.querySelectorAll('#colMenu input[type="checkbox"]').forEach(cb => {
            cb.checked = !hidden.includes(cb.dataset.col);
        });
    }

    btn?.addEventListener('click', function(e) {
        e.stopPropagation();
        menu.classList.toggle('show');
    });

    document.addEventListener('click', function(e) {
        if (menu && !menu.contains(e.target) && e.target !== btn) {
            menu.classList.remove('show');
        }
    });

    document.querySelectorAll('#colMenu input[type="checkbox"]').forEach(cb => {
        cb.addEventListener('change', function() {
            let hidden = loadCols();
            const col = this.dataset.col;
            if (this.checked) hidden = hidden.filter(c => c !== col);
            else if (!hidden.includes(col)) hidden.push(col);
            saveCols(hidden);
            applyCols();
        });
    });

    applyCols();
})();

/* ---------- Star / Pin Tasks ---------- */
(function() {
    const KEY = 'tasks_starred';
    function getStars() {
        try { return JSON.parse(localStorage.getItem(KEY) || '[]'); }
        catch { return []; }
    }
    function saveStars(list) {
        localStorage.setItem(KEY, JSON.stringify(list));
    }
    function refreshStars() {
        const stars = getStars();
        document.querySelectorAll('.star-btn').forEach(btn => {
            const id = btn.dataset.starId;
            const icon = btn.querySelector('i');
            const isStarred = stars.includes(id);
            btn.classList.toggle('active', isStarred);
            icon.className = isStarred ? 'bi bi-star-fill' : 'bi bi-star';
        });
    }

    document.querySelectorAll('.star-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const id = this.dataset.starId;
            let stars = getStars();
            if (stars.includes(id)) stars = stars.filter(s => s !== id);
            else stars.push(id);
            saveStars(stars);
            refreshStars();
        });
    });
    refreshStars();
})();

/* ---------- Bulk Selection ---------- */
(function() {
    const selectAll = document.getElementById('selectAll');
    const bulkBar   = document.getElementById('bulkBar');
    const bulkCount = document.getElementById('bulkCount');
    const checkboxes = document.querySelectorAll('.task-checkbox');

    function updateBulkBar() {
        const checked = Array.from(checkboxes).filter(cb => cb.checked);
        const n = checked.length;
        bulkCount.textContent = n;
        bulkBar.classList.toggle('show', n > 0);
    }

    selectAll?.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateBulkBar();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkBar);
    });

    document.getElementById('bulkClear')?.addEventListener('click', function() {
        checkboxes.forEach(cb => cb.checked = false);
        if (selectAll) selectAll.checked = false;
        updateBulkBar();
    });

    function getSelected() {
        return Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
    }

    async function bulkUpdate(action, value = null) {
        const ids = getSelected();
        if (!ids.length) return;
        if (!confirm(`Apply to ${ids.length} task(s)?`)) return;

        try {
            const res = await fetch('task-bulk-action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    [CSRF_NAME]: CSRF_VAL,
                    action,
                    ids,
                    value
                })
            });
            const data = await res.json();
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
            }
        } catch (e) {
            alert('Network error: ' + e.message);
        }
    }

    document.getElementById('bulkStatus')?.addEventListener('change', function() {
        if (this.value) bulkUpdate('status', this.value);
    });
    document.getElementById('bulkPriority')?.addEventListener('change', function() {
        if (this.value) bulkUpdate('priority', this.value);
    });
    document.getElementById('bulkAssign')?.addEventListener('change', function() {
        if (this.value) bulkUpdate('assign', this.value);
    });
    document.getElementById('bulkDelete')?.addEventListener('click', function() {
        if (confirm('Delete selected tasks? This cannot be undone.')) {
            bulkUpdate('delete');
        }
    });
})();

/* ---------- Inline Status Update ---------- */
(function() {
    document.querySelectorAll('.inline-status').forEach(sel => {
        sel.addEventListener('change', async function() {
            const taskId = this.dataset.taskId;
            const newStatus = this.value;
            const original = this.dataset.original;

            this.classList.add('saving');
            try {
                const res = await fetch('task-inline-update.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        [CSRF_NAME]: CSRF_VAL,
                        task_id: taskId,
                        status_id: newStatus
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.dataset.original = newStatus;
                    this.style.transition = 'background 0.3s';
                    this.style.background = '#d1fae5';
                    setTimeout(() => this.style.background = '', 800);
                } else {
                    alert('Failed to update status');
                    this.value = original;
                }
            } catch (e) {
                alert('Network error');
                this.value = original;
            }
            this.classList.remove('saving');
        });
    });
})();

/* ---------- Saved Views (localStorage) ---------- */
(function() {
    const KEY = 'tasks_saved_views';
    const container = document.getElementById('savedViews');

    function getViews() {
        try { return JSON.parse(localStorage.getItem(KEY) || '[]'); }
        catch { return []; }
    }
    function saveViews(list) {
        localStorage.setItem(KEY, JSON.stringify(list));
    }
    function render() {
        const views = getViews();
        if (!views.length) {
            container.innerHTML = '';
            return;
        }
        container.innerHTML = '<span style="font-size:11px;font-weight:700;color:#64748b;align-self:center;margin-right:6px;">SAVED:</span>' + 
            views.map((v, i) => `
                <a href="tasks.php?${v.qs}" class="saved-view-chip">
                    <i class="bi bi-bookmark-fill"></i>
                    ${escapeHtml(v.name)}
                    <button type="button" class="remove" data-idx="${i}" title="Remove">
                        <i class="bi bi-x"></i>
                    </button>
                </a>
            `).join('');

        container.querySelectorAll('.remove').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const idx = parseInt(this.dataset.idx);
                let views = getViews();
                views.splice(idx, 1);
                saveViews(views);
                render();
            });
        });
    }
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    document.getElementById('saveViewBtn')?.addEventListener('click', function() {
        const name = prompt('Name this view:', 'My Filter');
        if (!name) return;
        const views = getViews();
        views.push({ name: name.trim().substring(0, 30), qs: CURRENT_QS });
        saveViews(views);
        render();
    });

    render();
})();

/* ---------- Keyboard Shortcuts ---------- */
document.addEventListener('keydown', function(e) {
    // "/" focuses search (unless typing in an input)
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) {
        e.preventDefault();
        const panel = document.getElementById('filterPanel');
        panel?.classList.add('open');
        const inp = document.querySelector('input[name="q"]');
        inp?.focus();
    }
    // Escape clears selection
    if (e.key === 'Escape') {
        const bulkBar = document.getElementById('bulkBar');
        if (bulkBar?.classList.contains('show')) {
            document.getElementById('bulkClear')?.click();
        }
        document.getElementById('colMenu')?.classList.remove('show');
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
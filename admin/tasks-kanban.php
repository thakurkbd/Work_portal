<?php
/**
 * Tasks Kanban Board v3.0
 * - Drag & drop (SortableJS)
 * - Swimlanes (group by)
 * - Quick add per column
 * - WIP limits, collapse, colors
 * - Search & filters
 * - Task preview modal
 * - Live save via API
 * - Dark mode + mobile
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.view');

// ============================================================
// FILTERS (from query string)
// ============================================================
$search        = trim($_GET['q'] ?? '');
$assigneeId    = (int)($_GET['assignee'] ?? 0);
$priorityId    = (int)($_GET['priority'] ?? 0);
$deptId        = (int)($_GET['dept'] ?? 0);
$categoryId    = (int)($_GET['category'] ?? 0);
$tagFilter     = trim($_GET['tag'] ?? '');
$alertFilter   = $_GET['alert'] ?? '';
$swimlane      = $_GET['swimlane'] ?? 'none';
if (!in_array($swimlane, ['none', 'assignee', 'priority', 'dept'])) $swimlane = 'none';

// ============================================================
// BUILD WHERE
// ============================================================
$where  = ["t.deleted_at IS NULL"];
$params = [];

if ($search) {
    $where[] = "(t.title LIKE ? OR t.task_id LIKE ? OR t.tags LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
if ($assigneeId) { $where[] = "t.assignee_id = ?";       $params[] = $assigneeId; }
if ($priorityId) { $where[] = "t.priority_id = ?";       $params[] = $priorityId; }
if ($deptId)     { $where[] = "t.department_id = ?";     $params[] = $deptId; }
if ($categoryId) { $where[] = "t.category_id = ?";       $params[] = $categoryId; }
if ($tagFilter)  { $where[] = "t.tags LIKE ?";           $params[] = "%$tagFilter%"; }

if ($alertFilter === 'overdue') {
    $where[] = "s.name <> 'Completed' AND t.due_date < CURDATE()";
} elseif ($alertFilter === 'today') {
    $where[] = "t.due_date = CURDATE()";
} elseif ($alertFilter === 'week') {
    $where[] = "t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($alertFilter === 'high') {
    $where[] = "p.name IN ('Critical','High')";
} elseif ($alertFilter === 'unassigned') {
    $where[] = "t.assignee_id IS NULL";
} elseif ($alertFilter === 'mine') {
    $where[] = "t.assignee_id = " . (int)($_SESSION['user_id'] ?? 0);
}

$whereClause = implode(' AND ', $where);

// ============================================================
// FETCH DATA
// ============================================================
$statuses = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$assignees = $pdo->query("SELECT id, full_name, avatar FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

// Fetch all tasks
$sql = "SELECT t.*, 
               a.full_name AS assignee_name, a.avatar AS assignee_avatar,
               p.name AS priority_name, p.id AS priority_id,
               s.name AS status_name, s.id AS status_id,
               d.name AS dept_name, d.id AS dept_id,
               c.name AS category_name,
               (SELECT COUNT(*) FROM task_comments WHERE task_id = t.id AND deleted_at IS NULL) AS comment_count,
               (SELECT COUNT(*) FROM task_attachments WHERE task_id = t.id AND deleted_at IS NULL) AS attachment_count,
               (SELECT COUNT(*) FROM task_subtasks WHERE parent_task_id = t.id) AS subtask_count,
               (SELECT COUNT(*) FROM task_subtasks WHERE parent_task_id = t.id AND is_completed = 1) AS subtask_done
        FROM tasks t
        LEFT JOIN users a ON t.assignee_id = a.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE $whereClause
        ORDER BY 
            p.id ASC,
            t.due_date ASC,
            t.id DESC
        LIMIT 1000";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allTasks = $stmt->fetchAll();
         

// Organize by status
$tasksByStatus = [];
foreach ($statuses as $s) {
    $tasksByStatus[$s['id']] = [];
}
foreach ($allTasks as $t) {
    if (isset($tasksByStatus[$t['status_id']])) {
        $tasksByStatus[$t['status_id']][] = $t;
    }
}

// Stats
$totalTasks = count($allTasks);
$overdueCount = 0;
foreach ($allTasks as $t) {
    if ($t['due_date'] && strtotime($t['due_date']) < time() && $t['status_name'] !== 'Completed') {
        $overdueCount++;
    }
}

// Popular tags
$tagsRaw = $pdo->query("
    SELECT tags FROM tasks 
    WHERE tags IS NOT NULL AND tags <> '' AND deleted_at IS NULL
    LIMIT 300
")->fetchAll(PDO::FETCH_COLUMN);
$allTags = [];
foreach ($tagsRaw as $tagStr) {
    foreach (preg_split('/[,\|]/', $tagStr) as $t) {
        $t = trim($t);
        if ($t !== '') $allTags[$t] = ($allTags[$t] ?? 0) + 1;
    }
}
arsort($allTags);
$allTags = array_slice($allTags, 0, 15, true);

// Build current query string
function kq($overrides = []) {
    return http_build_query(array_merge($_GET, $overrides));
}

include __DIR__ . '/../includes/header.php';
?>

<!-- SortableJS -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/tasks-kanban.css">

<div class="kb-page">

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="kb-hero">
        <div class="kb-hero-inner">
            <div>
                <h1>🎯 Kanban Board</h1>
                <p>Drag & drop tasks between columns to update their status</p>
                <div class="kb-hero-stats">
                    <div class="kb-hero-stat">
                        <span class="v"><?= number_format($totalTasks) ?></span>
                        <span class="l">Tasks</span>
                    </div>
                    <div class="kb-hero-stat">
                        <span class="v"><?= count($statuses) ?></span>
                        <span class="l">Columns</span>
                    </div>
                    <?php if ($overdueCount > 0): ?>
                    <div class="kb-hero-stat">
                        <span class="v" style="color:#fecaca;"><?= $overdueCount ?></span>
                        <span class="l">Overdue</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="kb-hero-actions">
                <a href="tasks.php" class="kb-hero-btn">
                    <i class="bi bi-list-ul"></i> List View
                </a>
                <?php if (can('task.create')): ?>
                <a href="task-add.php" class="kb-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> New Task
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         QUICK TABS
         ============================================================ -->
    <div class="kb-quick-tabs">
        <a href="tasks-kanban.php" class="kb-quick-tab <?= empty(array_filter($_GET))?'active':'' ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i> All
            <span class="n"><?= $totalTasks ?></span>
        </a>
        <a href="?alert=mine" class="kb-quick-tab <?= $alertFilter==='mine'?'active':'' ?>">
            <i class="bi bi-person-check"></i> My Tasks
        </a>
        <a href="?alert=overdue" class="kb-quick-tab <?= $alertFilter==='overdue'?'active':'' ?>">
            <i class="bi bi-exclamation-triangle"></i> Overdue
            <?php if ($overdueCount > 0): ?><span class="n"><?= $overdueCount ?></span><?php endif; ?>
        </a>
        <a href="?alert=today" class="kb-quick-tab <?= $alertFilter==='today'?'active':'' ?>">
            <i class="bi bi-calendar-day"></i> Today
        </a>
        <a href="?alert=week" class="kb-quick-tab <?= $alertFilter==='week'?'active':'' ?>">
            <i class="bi bi-calendar-week"></i> This Week
        </a>
        <a href="?alert=high" class="kb-quick-tab <?= $alertFilter==='high'?'active':'' ?>">
            <i class="bi bi-fire"></i> High Priority
        </a>
        <a href="?alert=unassigned" class="kb-quick-tab <?= $alertFilter==='unassigned'?'active':'' ?>">
            <i class="bi bi-person-dash"></i> Unassigned
        </a>
    </div>

    <!-- ============================================================
         TOOLBAR
         ============================================================ -->
    <form method="GET" class="kb-toolbar" id="filterForm">
        <div class="kb-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" id="kbSearch" placeholder="Search tasks... (press /)" 
                   value="<?= e($search) ?>" autocomplete="off">
        </div>

        <select name="swimlane" class="kb-select" onchange="this.form.submit()">
            <option value="none" <?= $swimlane==='none'?'selected':'' ?>>No Swimlanes</option>
            <option value="assignee" <?= $swimlane==='assignee'?'selected':'' ?>>Group by Assignee</option>
            <option value="priority" <?= $swimlane==='priority'?'selected':'' ?>>Group by Priority</option>
            <option value="dept" <?= $swimlane==='dept'?'selected':'' ?>>Group by Department</option>
        </select>

        <select name="assignee" class="kb-select" onchange="this.form.submit()">
            <option value="">All Assignees</option>
            <?php foreach ($assignees as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $assigneeId==$a['id']?'selected':'' ?>>
                    <?= e($a['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="priority" class="kb-select" onchange="this.form.submit()">
            <option value="">All Priorities</option>
            <?php foreach ($priorities as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $priorityId==$p['id']?'selected':'' ?>>
                    <?= e($p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="dept" class="kb-select" onchange="this.form.submit()">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $deptId==$d['id']?'selected':'' ?>>
                    <?= e($d['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php if (!empty(array_filter($_GET))): ?>
            <a href="tasks-kanban.php" class="kb-select" style="text-decoration:none;color:#dc2626;">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        <?php endif; ?>
    </form>

    <!-- ============================================================
         BOARD
         ============================================================ -->
    <?php if (empty($statuses)): ?>
        <div class="kb-empty-board">
            <i class="bi bi-kanban"></i>
            <h4>No statuses configured</h4>
            <p>Add statuses to start using the Kanban board.</p>
        </div>
    <?php elseif ($totalTasks === 0): ?>
        <div class="kb-empty-board">
            <i class="bi bi-inbox"></i>
            <h4>No tasks found</h4>
            <p>Try adjusting your filters or create a new task.</p>
            <?php if (can('task.create')): ?>
                <a href="task-add.php" class="kb-hero-btn primary" style="background:#2563EB;color:#fff;">
                    <i class="bi bi-plus-lg"></i> Create Task
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>

        <div class="kb-board-wrap">
            <div class="kb-board" id="kanbanBoard">
                <?php foreach ($statuses as $s): 
                    $colTasks = $tasksByStatus[$s['id']] ?? [];
                    $colCount = count($colTasks);
                    
                    // Column color from name
                    $colColors = [
                        'Backlog' => '#94a3b8',
                        'To Do' => '#64748b',
                        'In Progress' => '#2563EB',
                        'Under Review' => '#8b5cf6',
                        'Blocked' => '#dc2626',
                        'Completed' => '#10b981',
                        'Done' => '#10b981',
                        'Cancelled' => '#64748b',
                    ];
                    $colColor = $colColors[$s['name']] ?? '#2563EB';

                    // Column stats
                    $colOverdue = 0;
                    $colHighP = 0;
                    foreach ($colTasks as $ct) {
                        if ($ct['due_date'] && strtotime($ct['due_date']) < time() && $s['name'] !== 'Completed') $colOverdue++;
                        if (in_array($ct['priority_name'], ['Critical', 'High'])) $colHighP++;
                    }
                ?>
                    <div class="kb-column" data-status-id="<?= $s['id'] ?>" data-status-name="<?= e($s['name']) ?>">
                        <div class="kb-col-head" style="border-top:3px solid <?= $colColor ?>;border-radius:16px 16px 0 0;">
                            <div class="kb-col-head-row">
                                <div class="kb-col-title">
                                    <span class="kb-col-dot" style="background:<?= $colColor ?>;"></span>
                                    <?= e($s['name']) ?>
                                </div>
                                <div style="display:flex;gap:4px;align-items:center;">
                                    <span class="kb-col-count <?= $colCount > 20 ? 'warn' : '' ?>" 
                                          title="Task count"><?= $colCount ?></span>
                                    <div class="kb-col-actions">
                                        <button type="button" class="kb-icon-btn kb-collapse-btn" title="Collapse">
                                            <i class="bi bi-chevron-left"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="kb-col-stats">
                                <?php if ($colOverdue > 0): ?>
                                    <span class="stat warn">
                                        <i class="bi bi-exclamation-triangle-fill"></i> <?= $colOverdue ?> overdue
                                    </span>
                                <?php endif; ?>
                                <?php if ($colHighP > 0): ?>
                                    <span class="stat">
                                        <i class="bi bi-fire"></i> <?= $colHighP ?> high
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="kb-col-body" data-status-id="<?= $s['id'] ?>">
                            <?php if (empty($colTasks)): ?>
                                <div class="kb-empty">
                                    <i class="bi bi-inbox"></i>
                                    No tasks
                                </div>
                            <?php else: foreach ($colTasks as $t): 
                                $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && $s['name'] !== 'Completed';
                                $progress = round((float)$t['completion_percent'] * 100);
                                $pClass = 'p-' . strtolower($t['priority_name'] ?? 'medium');

                                // Due soon?
                                $dueSoon = false;
                                if ($t['due_date'] && !$isOverdue) {
                                    $daysLeft = (strtotime($t['due_date']) - time()) / 86400;
                                    if ($daysLeft <= 2) $dueSoon = true;
                                }

                                // Tags
                                $tags = [];
                                if (!empty($t['tags'])) {
                                    foreach (preg_split('/[,\|]/', $t['tags']) as $tag) {
                                        $tag = trim($tag);
                                        if ($tag !== '') $tags[] = $tag;
                                    }
                                }
                            ?>
                                <div class="kb-card <?= $isOverdue ? 'overdue' : '' ?>" 
                                     data-task-id="<?= $t['id'] ?>"
                                     data-task='<?= e(json_encode([
                                        'id' => (int)$t['id'],
                                        'task_id' => $t['task_id'],
                                        'title' => $t['title'],
                                        'description' => $t['description'] ?? '',
                                        'assignee_name' => $t['assignee_name'],
                                        'assignee_avatar' => get_avatar_url($t['assignee_avatar'], $t['assignee_name']),
                                        'priority' => $t['priority_name'],
                                        'status' => $t['status_name'],
                                        'dept' => $t['dept_name'],
                                        'category' => $t['category_name'],
                                        'due_date' => $t['due_date'],
                                        'progress' => $progress,
                                        'comment_count' => (int)$t['comment_count'],
                                        'attachment_count' => (int)$t['attachment_count'],
                                        'subtask_count' => (int)$t['subtask_count'],
                                        'subtask_done' => (int)$t['subtask_done'],
                                     ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>

                                    <div class="kb-card-head">
                                        <span class="kb-card-id"><?= e($t['task_id']) ?></span>
                                        <button type="button" class="kb-card-star" data-star-id="<?= $t['id'] ?>" title="Pin">
                                            <i class="bi bi-star"></i>
                                        </button>
                                    </div>

                                    <div class="kb-card-title"><?= e($t['title']) ?></div>

                                    <div class="kb-card-badges">
                                        <?php if ($t['priority_name']): ?>
                                            <span class="kb-badge <?= $pClass ?>">
                                                <?= e($t['priority_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($isOverdue): ?>
                                            <span class="kb-badge overdue">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Overdue
                                            </span>
                                        <?php endif; ?>
                                        <?php foreach (array_slice($tags, 0, 2) as $tag): ?>
                                            <span class="kb-badge tag">#<?= e($tag) ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($tags) > 2): ?>
                                            <span class="kb-badge tag">+<?= count($tags) - 2 ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($progress > 0): ?>
                                    <div class="kb-card-progress">
                                        <div class="kb-progress-bar">
                                            <div class="kb-progress-fill" 
                                                 style="width:<?= $progress ?>%;background:<?= $progress>=90?'#10b981':($progress>=60?'#f59e0b':'#2563EB') ?>;"></div>
                                        </div>
                                        <span><?= $progress ?>%</span>
                                    </div>
                                    <?php endif; ?>

                                    <div class="kb-card-footer">
                                        <div class="kb-card-assignee">
                                            <?php if ($t['assignee_name']): ?>
                                                <img src="<?= e(get_avatar_url($t['assignee_avatar'], $t['assignee_name'])) ?>" 
                                                     class="kb-card-avatar" alt="">
                                                <span class="kb-card-assignee-name"><?= e(explode(' ', $t['assignee_name'])[0]) ?></span>
                                            <?php else: ?>
                                                <i class="bi bi-person-dash" style="color:#94a3b8;"></i>
                                                <span class="kb-card-assignee-name">Unassigned</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="kb-card-meta">
                                            <?php if ($t['due_date']): ?>
                                                <span class="<?= $isOverdue ? 'due-overdue' : ($dueSoon ? 'due-soon' : '') ?>"
                                                      title="<?= date('d M Y', strtotime($t['due_date'])) ?>">
                                                    <i class="bi bi-calendar3"></i>
                                                    <?= date('d M', strtotime($t['due_date'])) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($t['subtask_count'] > 0): ?>
                                                <span title="Subtasks">
                                                    <i class="bi bi-check2-square"></i>
                                                    <?= $t['subtask_done'] ?>/<?= $t['subtask_count'] ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($t['comment_count'] > 0): ?>
                                                <span title="Comments"><i class="bi bi-chat"></i> <?= $t['comment_count'] ?></span>
                                            <?php endif; ?>
                                            <?php if ($t['attachment_count'] > 0): ?>
                                                <span title="Attachments"><i class="bi bi-paperclip"></i> <?= $t['attachment_count'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>

                        <?php if (can('task.create')): ?>
                        <div class="kb-col-quick-add">
                            <button type="button" class="kb-quick-btn" data-status-id="<?= $s['id'] ?>">
                                <i class="bi bi-plus-lg"></i> Add Task
                            </button>
                            <div class="kb-quick-form" data-status-id="<?= $s['id'] ?>">
                                <input type="text" class="kb-quick-title" placeholder="Task title..." maxlength="200">
                                <div class="kb-quick-form-actions">
                                    <button type="button" class="kb-quick-submit">
                                        <i class="bi bi-check-lg"></i> Create
                                    </button>
                                    <button type="button" class="kb-quick-cancel">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php endif; ?>

</div>

<!-- ============================================================
     TASK PREVIEW MODAL
     ============================================================ -->
<div class="kb-modal-overlay" id="modalOverlay"></div>
<aside class="kb-modal" id="taskModal">
    <div class="kb-modal-head">
        <h5 class="kb-modal-title">
            <i class="bi bi-clipboard-check"></i> Task Details
        </h5>
        <button type="button" class="kb-icon-btn" id="modalClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="kb-modal-body" id="modalBody">
        <!-- filled by JS -->
    </div>
    <div class="kb-modal-actions">
        <a href="#" class="kb-modal-btn primary" id="modalOpen">
            <i class="bi bi-box-arrow-up-right"></i> Open Full
        </a>
        <button type="button" class="kb-modal-btn ghost" id="modalCloseBtn">
            Close
        </button>
    </div>
</aside>

<!-- Toast -->
<div class="kb-toast" id="kbToast"></div>

<script>
/* ============================================================
   KANBAN v3 SCRIPT
   ============================================================ */

const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
const CSRF_VAL = '<?= csrf_token() ?>';
const STARRED_KEY = 'kb_starred_tasks';
const COLLAPSED_KEY = 'kb_collapsed_cols';

/* ---------- Toast ---------- */
function showToast(msg, type = '') {
    const t = document.getElementById('kbToast');
    t.className = 'kb-toast show ' + type;
    t.textContent = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* ---------- Star/Pin ---------- */
(function() {
    function getStars() {
        try { return JSON.parse(localStorage.getItem(STARRED_KEY) || '[]'); }
        catch { return []; }
    }
    function saveStars(list) {
        localStorage.setItem(STARRED_KEY, JSON.stringify(list));
    }
    function refresh() {
        const stars = getStars();
        document.querySelectorAll('.kb-card').forEach(card => {
            const id = String(card.dataset.taskId);
            const starBtn = card.querySelector('.kb-card-star');
            const icon = starBtn.querySelector('i');
            const isStarred = stars.includes(id);
            starBtn.classList.toggle('active', isStarred);
            icon.className = isStarred ? 'bi bi-star-fill' : 'bi bi-star';
            card.classList.toggle('starred', isStarred);
        });
        // Re-sort starred to top within each column
        document.querySelectorAll('.kb-col-body').forEach(body => {
            const cards = Array.from(body.querySelectorAll('.kb-card'));
            cards.sort((a, b) => {
                const aS = a.classList.contains('starred') ? 1 : 0;
                const bS = b.classList.contains('starred') ? 1 : 0;
                return bS - aS;
            });
            // Re-append in sorted order after the empty div
            const empty = body.querySelector('.kb-empty');
            cards.forEach(c => body.appendChild(c));
            if (empty && cards.length) empty.remove();
        });
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.kb-card-star');
        if (!btn) return;
        e.stopPropagation();
        const id = String(btn.dataset.starId);
        let stars = getStars();
        if (stars.includes(id)) stars = stars.filter(s => s !== id);
        else stars.push(id);
        saveStars(stars);
        refresh();
        showToast(stars.includes(id) ? '⭐ Pinned' : 'Unpinned');
    });

    refresh();
})();

/* ---------- Sortable (Drag & Drop) ---------- */
(function() {
    const board = document.getElementById('kanbanBoard');
    if (!board) return;

    const cols = document.querySelectorAll('.kb-col-body');

    cols.forEach(col => {
        new Sortable(col, {
            group: 'kanban',
            animation: 180,
            easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
            ghostClass: 'ghost',
            dragClass: 'dragging',
            forceFallback: false,
            delay: 80,
            delayOnTouchOnly: true,
            touchStartThreshold: 4,
            scroll: true,
            scrollSensitivity: 80,
            scrollSpeed: 15,
            onStart: function(evt) {
                document.querySelectorAll('.kb-col-body').forEach(c => {
                    c.closest('.kb-column')?.classList.add('drag-over');
                });
            },
            onEnd: function(evt) {
                document.querySelectorAll('.kb-column').forEach(c => c.classList.remove('drag-over'));

                const taskId = evt.item.dataset.taskId;
                const newStatusId = evt.to.dataset.statusId;
                const oldStatusId = evt.from.dataset.statusId;

                if (newStatusId === oldStatusId) return;

                // Move empty state if needed
                const fromCol = evt.from;
                const toCol = evt.to;
                if (fromCol.querySelectorAll('.kb-card').length === 0 && !fromCol.querySelector('.kb-empty')) {
                    const empty = document.createElement('div');
                    empty.className = 'kb-empty';
                    empty.innerHTML = '<i class="bi bi-inbox"></i> No tasks';
                    fromCol.appendChild(empty);
                }
                const emptyTo = toCol.querySelector('.kb-empty');
                if (emptyTo) emptyTo.remove();

                saveTaskStatus(taskId, newStatusId);
            }
        });
    });

    async function saveTaskStatus(taskId, statusId) {
        try {
            const res = await fetch('task-kanban-api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    [CSRF_NAME]: CSRF_VAL,
                    action: 'move',
                    task_id: taskId,
                    status_id: statusId
                })
            });
            const data = await res.json();
            if (data.success) {
                showToast('✓ Task moved', 'success');
                updateColumnCounts();
            } else {
                showToast('Failed: ' + (data.message || 'Error'), 'error');
                setTimeout(() => location.reload(), 1200);
            }
        } catch (e) {
            showToast('Network error', 'error');
            setTimeout(() => location.reload(), 1200);
        }
    }

    function updateColumnCounts() {
        document.querySelectorAll('.kb-column').forEach(col => {
            const cnt = col.querySelectorAll('.kb-col-body .kb-card').length;
            const badge = col.querySelector('.kb-col-count');
            if (badge) {
                badge.textContent = cnt;
                badge.classList.toggle('warn', cnt > 20);
            }
        });
    }
})();

/* ---------- Column Collapse ---------- */
(function() {
    function getCollapsed() {
        try { return JSON.parse(localStorage.getItem(COLLAPSED_KEY) || '[]'); }
        catch { return []; }
    }
    function saveCollapsed(list) {
        localStorage.setItem(COLLAPSED_KEY, JSON.stringify(list));
    }
    function applyCollapsed() {
        const list = getCollapsed();
        document.querySelectorAll('.kb-column').forEach(col => {
            const id = col.dataset.statusId;
            const btn = col.querySelector('.kb-collapse-btn i');
            if (list.includes(id)) {
                col.classList.add('collapsed');
                if (btn) btn.className = 'bi bi-chevron-right';
            } else {
                col.classList.remove('collapsed');
                if (btn) btn.className = 'bi bi-chevron-left';
            }
        });
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.kb-collapse-btn');
        if (!btn) return;
        const col = btn.closest('.kb-column');
        const id = col.dataset.statusId;
        let list = getCollapsed();
        if (list.includes(id)) list = list.filter(x => x !== id);
        else list.push(id);
        saveCollapsed(list);
        applyCollapsed();
    });

    applyCollapsed();
})();

/* ---------- Quick Add ---------- */
(function() {
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.kb-quick-btn');
        if (btn) {
            const colQuickAdd = btn.closest('.kb-col-quick-add');
            colQuickAdd.querySelector('.kb-quick-form').classList.add('show');
            btn.style.display = 'none';
            setTimeout(() => colQuickAdd.querySelector('.kb-quick-title')?.focus(), 50);
            return;
        }

        const cancel = e.target.closest('.kb-quick-cancel');
        if (cancel) {
            const form = cancel.closest('.kb-quick-form');
            form.classList.remove('show');
            form.querySelector('.kb-quick-title').value = '';
            const col = form.closest('.kb-col-quick-add');
            col.querySelector('.kb-quick-btn').style.display = '';
            return;
        }

        const submit = e.target.closest('.kb-quick-submit');
        if (submit) {
            const form = submit.closest('.kb-quick-form');
            const statusId = form.dataset.statusId;
            const titleInput = form.querySelector('.kb-quick-title');
            const title = titleInput.value.trim();
            if (!title) { titleInput.focus(); return; }

            submit.disabled = true;
            submit.innerHTML = '<i class="bi bi-hourglass-split"></i> Creating...';

            fetch('task-kanban-api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    [CSRF_NAME]: CSRF_VAL,
                    action: 'quick_add',
                    status_id: statusId,
                    title: title
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('✓ Task created', 'success');
                    setTimeout(() => location.reload(), 600);
                } else {
                    showToast('Failed: ' + (data.message || 'Error'), 'error');
                    submit.disabled = false;
                    submit.innerHTML = '<i class="bi bi-check-lg"></i> Create';
                }
            })
            .catch(() => {
                showToast('Network error', 'error');
                submit.disabled = false;
                submit.innerHTML = '<i class="bi bi-check-lg"></i> Create';
            });
        }
    });

    // Enter submits, Esc cancels
    document.addEventListener('keydown', function(e) {
        const form = document.querySelector('.kb-quick-form.show');
        if (!form) return;
        if (e.key === 'Enter' && e.target.classList.contains('kb-quick-title')) {
            e.preventDefault();
            form.querySelector('.kb-quick-submit').click();
        }
        if (e.key === 'Escape') {
            form.querySelector('.kb-quick-cancel').click();
        }
    });
})();

/* ---------- Task Modal ---------- */
(function() {
    const overlay = document.getElementById('modalOverlay');
    const modal = document.getElementById('taskModal');
    const body = document.getElementById('modalBody');
    const openBtn = document.getElementById('modalOpen');

    function openModal(taskData) {
        const pClass = 'kb-badge p-' + (taskData.priority || 'medium').toLowerCase();
        body.innerHTML = `
            <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;align-items:center;">
                <span class="kb-card-id" style="font-size:11.5px;">${escapeHtml(taskData.task_id)}</span>
                <span class="${pClass}">${escapeHtml(taskData.priority || '—')}</span>
                <span class="kb-badge tag">${escapeHtml(taskData.status || '')}</span>
            </div>

            <h3>${escapeHtml(taskData.title)}</h3>

            ${taskData.description ? `<p>${escapeHtml(taskData.description.substring(0, 300))}${taskData.description.length > 300 ? '...' : ''}</p>` : ''}

            <div class="kb-modal-field">
                <span class="lbl">Assignee</span>
                <span class="val">
                    ${taskData.assignee_name 
                        ? `<img src="${escapeHtml(taskData.assignee_avatar)}" alt=""> ${escapeHtml(taskData.assignee_name)}`
                        : '<em style="color:#94a3b8;">Unassigned</em>'}
                </span>
            </div>

            ${taskData.dept ? `
            <div class="kb-modal-field">
                <span class="lbl">Department</span>
                <span class="val">${escapeHtml(taskData.dept)}</span>
            </div>` : ''}

            ${taskData.category ? `
            <div class="kb-modal-field">
                <span class="lbl">Category</span>
                <span class="val">${escapeHtml(taskData.category)}</span>
            </div>` : ''}

            ${taskData.due_date ? `
            <div class="kb-modal-field">
                <span class="lbl">Due Date</span>
                <span class="val">${formatDate(taskData.due_date)}</span>
            </div>` : ''}

            <div class="kb-modal-field">
                <span class="lbl">Progress</span>
                <span class="val">
                    <div style="flex:1;max-width:200px;">
                        <div class="kb-progress-bar" style="height:8px;">
                            <div class="kb-progress-fill" style="width:${taskData.progress}%;background:#2563EB;"></div>
                        </div>
                    </div>
                    <strong>${taskData.progress}%</strong>
                </span>
            </div>

            <div class="kb-modal-field">
                <span class="lbl">Activity</span>
                <span class="val" style="gap:14px;">
                    <span><i class="bi bi-chat"></i> ${taskData.comment_count} comments</span>
                    <span><i class="bi bi-paperclip"></i> ${taskData.attachment_count} files</span>
                    <span><i class="bi bi-check2-square"></i> ${taskData.subtask_done}/${taskData.subtask_count}</span>
                </span>
            </div>
        `;
        openBtn.href = 'task-detail.php?id=' + taskData.id;
        overlay.classList.add('show');
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        overlay.classList.remove('show');
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function(e) {
        const card = e.target.closest('.kb-card');
        if (!card) return;
        if (e.target.closest('.kb-card-star')) return;
        if (e.target.closest('a, button')) return;
        try {
            const data = JSON.parse(card.dataset.task);
            openModal(data);
        } catch (err) {}
    });

    document.getElementById('modalClose')?.addEventListener('click', closeModal);
    document.getElementById('modalCloseBtn')?.addEventListener('click', closeModal);
    overlay?.addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });

    function escapeHtml(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }
    function formatDate(d) {
        try {
            const dt = new Date(d);
            return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        } catch { return d; }
    }
})();

/* ---------- Keyboard Shortcuts ---------- */
document.addEventListener('keydown', function(e) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;

    if (e.key === '/') {
        e.preventDefault();
        document.getElementById('kbSearch')?.focus();
    }
    if (e.key.toLowerCase() === 'n' && !e.ctrlKey && !e.metaKey) {
        <?php if (can('task.create')): ?>
        e.preventDefault();
        location.href = 'task-add.php';
        <?php endif; ?>
    }
});

/* ---------- Live search (debounced) ---------- */
(function() {
    const input = document.getElementById('kbSearch');
    const form = document.getElementById('filterForm');
    if (!input || !form) return;

    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 600);
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
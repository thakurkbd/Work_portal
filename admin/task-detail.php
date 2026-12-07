<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.view');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { flash_error('Invalid task ID'); redirect('tasks.php'); }

// Fetch task
$stmt = $pdo->prepare("
    SELECT t.*, 
           c.name AS category_name,
           a.full_name AS assignee_name, a.email AS assignee_email, a.avatar AS assignee_avatar,
           rv.full_name AS reviewer_name,
           p.name AS priority_name,
           s.name AS status_name,
           d.name AS department_name,
           cr.full_name AS creator_name, cr.avatar AS creator_avatar
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN users a ON t.assignee_id = a.id
    LEFT JOIN users rv ON t.reviewer_id = rv.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN departments d ON t.department_id = d.id
    LEFT JOIN users cr ON t.created_by = cr.id
    WHERE t.id = ? AND t.deleted_at IS NULL
");
$stmt->execute([$id]);
$task = $stmt->fetch();
if (!$task) { flash_error('Task not found'); redirect('tasks.php'); }

// Auto-watch
$pdo->prepare("INSERT IGNORE INTO task_watchers (task_id, user_id) VALUES (?, ?)")
    ->execute([$id, $_SESSION['user_id']]);

// Subtasks
$stmt = $pdo->prepare("
    SELECT ts.*, u.full_name AS assigned_name
    FROM task_subtasks ts
    LEFT JOIN users u ON ts.assigned_to = u.id
    WHERE ts.parent_task_id = ?
    ORDER BY ts.sort_order, ts.id
");
$stmt->execute([$id]);
$subtasks = $stmt->fetchAll();

$subtaskStats = ['total' => count($subtasks), 'done' => 0];
foreach ($subtasks as $st) if ($st['is_completed']) $subtaskStats['done']++;
$subtaskPct = $subtaskStats['total'] > 0 ? round(($subtaskStats['done'] / $subtaskStats['total']) * 100) : 0;

// Comments
$stmt = $pdo->prepare("
    SELECT tc.*, u.full_name AS author_name, u.avatar AS author_avatar, u.email AS author_email
    FROM task_comments tc
    LEFT JOIN users u ON tc.user_id = u.id
    WHERE tc.task_id = ? AND tc.deleted_at IS NULL
    ORDER BY tc.id DESC
");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

// Attachments
$stmt = $pdo->prepare("
    SELECT ta.*, u.full_name AS uploader_name
    FROM task_attachments ta
    LEFT JOIN users u ON ta.user_id = u.id
    WHERE ta.task_id = ? AND ta.deleted_at IS NULL
    ORDER BY ta.id DESC
");
$stmt->execute([$id]);
$attachments = $stmt->fetchAll();

// Time entries
$stmt = $pdo->prepare("
    SELECT te.*, u.full_name AS user_name
    FROM time_entries te
    LEFT JOIN users u ON te.user_id = u.id
    WHERE te.task_id = ?
    ORDER BY te.id DESC
");
$stmt->execute([$id]);
$timeEntries = $stmt->fetchAll();

// Active timer for current user
$stmt = $pdo->prepare("
    SELECT * FROM time_entries 
    WHERE task_id = ? AND user_id = ? AND ended_at IS NULL 
    ORDER BY id DESC LIMIT 1
");
$stmt->execute([$id, $_SESSION['user_id']]);
$activeTimer = $stmt->fetch();

// Total logged time
$stmt = $pdo->prepare("SELECT COALESCE(SUM(duration_seconds), 0) FROM time_entries WHERE task_id = ?");
$stmt->execute([$id]);
$totalSeconds = (int)$stmt->fetchColumn();

// Status history
$stmt = $pdo->prepare("
    SELECT tsh.*, u.full_name AS changed_by_name
    FROM task_status_history tsh
    LEFT JOIN users u ON tsh.changed_by = u.id
    WHERE tsh.task_id = ?
    ORDER BY tsh.id DESC LIMIT 20
");
$stmt->execute([$id]);
$history = $stmt->fetchAll();

// Watchers
$stmt = $pdo->prepare("
    SELECT tw.*, u.full_name, u.avatar
    FROM task_watchers tw
    LEFT JOIN users u ON tw.user_id = u.id
    WHERE tw.task_id = ?
");
$stmt->execute([$id]);
$watchers = $stmt->fetchAll();

// For editing
$statuses = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$users = $pdo->query("SELECT id, full_name FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/task-detail.css">

<div class="page-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Task Header -->
    <div class="task-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-2">
            <div>
                <div class="d-flex gap-2 mb-2">
                    <span class="badge-soft badge-blue"><?= e($task['task_id']) ?></span>
                    <span class="badge-soft <?= priority_badge_class($task['priority_name']) ?>">
                        <?= e($task['priority_name']) ?>
                    </span>
                    <span class="badge-soft badge-gray">
                        <?= e($task['status_name']) ?>
                    </span>
                </div>
                <h1><?= e($task['title']) ?></h1>
                <?php if ($task['description']): ?>
                    <p style="opacity:0.9;max-width:700px;margin:0;"><?= nl2br(e($task['description'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <?php if (can('task.edit')): ?>
                    <a href="task-edit.php?id=<?= $id ?>" class="btn btn-light btn-sm">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                <?php endif; ?>
                <?php if (can('task.delete') && $task['created_by'] == $_SESSION['user_id']): ?>
                    <button class="btn btn-light btn-sm text-danger" onclick="deleteTask(<?= $id ?>)">
                        <i class="bi bi-trash"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="task-meta mt-3">
            <span><i class="bi bi-person-circle"></i> 
                Assignee: <?= e($task['assignee_name'] ?? 'Unassigned') ?>
            </span>
            <?php if ($task['reviewer_name']): ?>
                <span><i class="bi bi-shield-check"></i> 
                    Reviewer: <?= e($task['reviewer_name']) ?>
                </span>
            <?php endif; ?>
            <span><i class="bi bi-tag"></i> 
                Category: <?= e($task['category_name'] ?? 'None') ?>
            </span>
            <span><i class="bi bi-building"></i> 
                Department: <?= e($task['department_name'] ?? 'None') ?>
            </span>
            <span><i class="bi bi-calendar-event"></i> 
                Due: <?= $task['due_date'] ? date('d M Y', strtotime($task['due_date'])) : 'No deadline' ?>
            </span>
            <?php if ($task['estimated_hours'] > 0): ?>
                <span><i class="bi bi-clock"></i> 
                    Estimated: <?= $task['estimated_hours'] ?>h
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <!-- LEFT COLUMN: Main Content -->
        <div class="col-lg-8">

            <!-- Progress Overview -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Overall Progress</span>
                                <strong><?= round($task['completion_percent'] * 100) ?>%</strong>
                            </div>
                            <div class="progress-modern" style="height:10px;">
                                <div class="progress-fill" style="width:<?= $task['completion_percent']*100 ?>%"></div>
                            </div>
                        </div>
                        <?php if ($subtaskStats['total'] > 0): ?>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Subtasks</span>
                                <strong><?= $subtaskStats['done'] ?>/<?= $subtaskStats['total'] ?> (<?= $subtaskPct ?>%)</strong>
                            </div>
                            <div class="progress-modern green" style="height:10px;">
                                <div class="progress-fill" style="width:<?= $subtaskPct ?>%"></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Subtasks -->
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-check2-square"></i> 
                        Subtasks (<?= $subtaskStats['done'] ?>/<?= $subtaskStats['total'] ?>)
                    </h5>
                    <button class="btn btn-sm btn-light" onclick="showAddSubtask()">
                        <i class="bi bi-plus"></i> Add
                    </button>
                </div>
                <div class="card-body">
                    <div id="addSubtaskForm" style="display:none;" class="mb-3">
                        <div class="input-group">
                            <input type="text" id="newSubtaskTitle" class="form-control" 
                                   placeholder="Enter subtask title..." onkeypress="if(event.key==='Enter') addSubtask()">
                            <button class="btn btn-primary" onclick="addSubtask()">
                                <i class="bi bi-check"></i> Add
                            </button>
                            <button class="btn btn-light" onclick="hideAddSubtask()">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>

                    <div id="subtaskList">
                        <?php if (empty($subtasks)): ?>
                            <p class="text-muted text-center py-3 mb-0">
                                <i class="bi bi-inbox"></i> No subtasks yet
                            </p>
                        <?php else: foreach ($subtasks as $st): ?>
                            <div class="subtask-item <?= $st['is_completed'] ? 'completed' : '' ?>" data-id="<?= $st['id'] ?>">
                                <input type="checkbox" class="form-check-input" 
                                       <?= $st['is_completed'] ? 'checked' : '' ?>
                                       onchange="toggleSubtask(<?= $st['id'] ?>, this.checked)">
                                <div class="flex-fill">
                                    <div class="subtask-title"><?= e($st['title']) ?></div>
                                    <?php if ($st['assigned_name']): ?>
                                        <small class="text-muted">Assigned to <?= e($st['assigned_name']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <button class="btn btn-sm btn-light text-danger" onclick="deleteSubtask(<?= $st['id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <!-- Comments -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-chat-dots"></i> Discussion (<?= count($comments) ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <div class="d-flex gap-2">
                            <img src="<?= e(get_avatar_url(current_user()['avatar'], current_user()['full_name'])) ?>" 
                                 class="comment-avatar">
                            <div class="flex-fill">
                                <textarea id="newComment" class="form-control" rows="2" 
                                          placeholder="Add a comment... Use @ to mention someone"></textarea>
                                <div class="d-flex justify-content-between mt-2">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i> Tip: Type @username to mention
                                    </small>
                                    <button class="btn btn-primary btn-sm" onclick="postComment()">
                                        <i class="bi bi-send"></i> Post
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="commentsList">
                        <?php if (empty($comments)): ?>
                            <p class="text-muted text-center py-3 mb-0">
                                <i class="bi bi-chat"></i> No comments yet. Start the discussion!
                            </p>
                        <?php else: foreach ($comments as $c): ?>
                            <div class="comment-item" data-id="<?= $c['id'] ?>">
                                <img src="<?= e(get_avatar_url($c['author_avatar'], $c['author_name'])) ?>" 
                                     class="comment-avatar">
                                <div class="flex-fill">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><?= e($c['author_name']) ?></strong>
                                            <small class="text-muted ms-2"><?= time_ago($c['created_at']) ?></small>
                                            <?php if ($c['edited_at']): ?>
                                                <small class="text-muted ms-1">(edited)</small>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($c['user_id'] == $_SESSION['user_id'] || can('task.delete')): ?>
                                            <button class="btn btn-sm btn-link text-danger p-0" 
                                                    onclick="deleteComment(<?= $c['id'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-1"><?= nl2br(e($c['comment'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <!-- Attachments -->
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-paperclip"></i> Attachments (<?= count($attachments) ?>)
                    </h5>
                    <label class="btn btn-sm btn-light mb-0" style="cursor:pointer;">
                        <i class="bi bi-upload"></i> Upload
                        <input type="file" id="fileInput" style="display:none;" 
                               onchange="uploadFile(this)" multiple>
                    </label>
                </div>
                <div class="card-body">
                    <div id="uploadProgress" style="display:none;" class="mb-3">
                        <div class="progress-modern">
                            <div class="progress-fill" id="uploadBar" style="width:0%"></div>
                        </div>
                        <small class="text-muted" id="uploadStatus">Uploading...</small>
                    </div>

                    <div id="attachmentsList">
                        <?php if (empty($attachments)): ?>
                            <p class="text-muted text-center py-3 mb-0">
                                <i class="bi bi-inbox"></i> No attachments yet
                            </p>
                        <?php else: foreach ($attachments as $att): 
                            $ext = strtolower($att['file_extension'] ?? pathinfo($att['original_name'], PATHINFO_EXTENSION));
                            $icon = match(true) {
                                in_array($ext, ['pdf']) => 'file-pdf text-danger',
                                in_array($ext, ['doc','docx']) => 'file-word text-primary',
                                in_array($ext, ['xls','xlsx','csv']) => 'file-excel text-success',
                                in_array($ext, ['jpg','jpeg','png','gif','webp']) => 'file-image text-warning',
                                in_array($ext, ['zip','rar']) => 'file-zip text-secondary',
                                default => 'file-earmark text-muted'
                            };
                        ?>
                            <div class="attachment-item">
                                <i class="bi bi-<?= $icon ?>" style="font-size:24px;"></i>
                                <div class="flex-fill">
                                    <div style="font-weight:500;">
                                        <a href="<?= BASE_URL ?>/uploads/tasks/<?= e($att['stored_name']) ?>" 
                                           download="<?= e($att['original_name']) ?>" 
                                           class="text-decoration-none text-dark">
                                            <?= e($att['original_name']) ?>
                                        </a>
                                    </div>
                                    <small class="text-muted">
                                        <?= round($att['file_size']/1024, 1) ?> KB • 
                                        <?= e($att['uploader_name']) ?> • 
                                        <?= time_ago($att['created_at']) ?>
                                    </small>
                                </div>
                                <a href="<?= BASE_URL ?>/uploads/tasks/<?= e($att['stored_name']) ?>" 
                                   download class="btn btn-sm btn-light" title="Download">
                                    <i class="bi bi-download"></i>
                                </a>
                                <?php if ($att['user_id'] == $_SESSION['user_id'] || can('task.delete')): ?>
                                    <button class="btn btn-sm btn-light text-danger" 
                                            onclick="deleteFile(<?= $att['id'] ?>)" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Sidebar -->
        <div class="col-lg-4">

            <!-- Quick Actions -->
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small">Change Status</label>
                        <select class="form-select form-select-sm" onchange="updateStatus(this.value)">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $task['status_id']==$s['id']?'selected':'' ?>>
                                    <?= e($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Priority</label>
                        <select class="form-select form-select-sm" onchange="updatePriority(this.value)">
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $task['priority_id']==$p['id']?'selected':'' ?>>
                                    <?= e($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Reassign To</label>
                        <select class="form-select form-select-sm" onchange="reassign(this.value)">
                            <option value="">— Keep current —</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= $task['assignee_id']==$u['id']?'disabled':'' ?>>
                                    <?= e($u['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Time Tracking -->
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-stopwatch"></i> Time Tracking</h5></div>
                <div class="card-body text-center">
                    <div class="timer-display" id="timerDisplay">
                        <?= $activeTimer ? '' : '00:00:00' ?>
                    </div>
                    <small class="text-muted d-block mb-3">
                        Total logged: <strong><?= gmdate('H:i:s', $totalSeconds) ?></strong>
                        <?php if ($task['estimated_hours'] > 0): ?>
                            / <?= $task['estimated_hours'] ?>h estimated
                        <?php endif; ?>
                    </small>

                    <?php if ($activeTimer): ?>
                        <button class="btn btn-danger w-100" onclick="stopTimer()">
                            <i class="bi bi-stop-circle"></i> Stop Timer
                        </button>
                        <script>
                            window.startTimestamp = <?= strtotime($activeTimer['started_at']) * 1000 ?>;
                        </script>
                    <?php else: ?>
                        <button class="btn btn-primary w-100" onclick="startTimer()">
                            <i class="bi bi-play-circle"></i> Start Timer
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Watchers -->
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-eye"></i> Watchers (<?= count($watchers) ?>)</h5></div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($watchers as $w): ?>
                            <img src="<?= e(get_avatar_url($w['avatar'], $w['full_name'])) ?>" 
                                 class="rounded-circle" width="32" height="32" 
                                 title="<?= e($w['full_name']) ?>" style="border:2px solid #fff;">
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Activity Timeline -->
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Activity</h5></div>
                <div class="card-body">
                    <div class="timeline-item task-created">
                        <div style="font-weight:600;">Task Created</div>
                        <small class="text-muted">
                            by <?= e($task['creator_name']) ?> • <?= time_ago($task['created_at']) ?>
                        </small>
                    </div>
                    <?php foreach (array_slice($history, 0, 8) as $h): ?>
                        <div class="timeline-item status-change">
                            <div style="font-weight:600;">
                                <?= e($h['from_status'] ?: 'Created') ?> → <?= e($h['to_status']) ?>
                            </div>
                            <small class="text-muted">
                                by <?= e($h['changed_by_name'] ?? 'System') ?> • <?= time_ago($h['created_at']) ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const TASK_ID = <?= $id ?>;
const CSRF_TOKEN = '<?= csrf_token() ?>';

// ============ SUBTASKS ============
function showAddSubtask() {
    document.getElementById('addSubtaskForm').style.display = 'block';
    document.getElementById('newSubtaskTitle').focus();
}
function hideAddSubtask() {
    document.getElementById('addSubtaskForm').style.display = 'none';
    document.getElementById('newSubtaskTitle').value = '';
}
function addSubtask() {
    const title = document.getElementById('newSubtaskTitle').value.trim();
    if (!title) return;

    fetch('api/subtask-add.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&title=' + encodeURIComponent(title) + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.showToast('✅ Subtask added', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            window.showToast('❌ ' + d.message, 'danger');
        }
    });
}
function toggleSubtask(id, done) {
    fetch('api/subtask-toggle.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&done=' + (done ? 1 : 0) + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.showToast('✅ Updated', 'success');
            if (d.task_progress !== undefined) {
                setTimeout(() => location.reload(), 600);
            }
        }
    });
}
function deleteSubtask(id) {
    if (!confirm('Delete this subtask?')) return;
    fetch('api/subtask-delete.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { window.showToast('✅ Deleted', 'success'); setTimeout(()=>location.reload(), 500); }
    });
}

// ============ COMMENTS ============
function postComment() {
    const text = document.getElementById('newComment').value.trim();
    if (!text) return;

    fetch('api/task-comment-add.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&comment=' + encodeURIComponent(text) + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            document.getElementById('newComment').value = '';
            window.showToast('✅ Comment posted', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            window.showToast('❌ ' + d.message, 'danger');
        }
    });
}
function deleteComment(id) {
    if (!confirm('Delete this comment?')) return;
    fetch('api/task-comment-delete.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { window.showToast('✅ Deleted', 'success'); setTimeout(()=>location.reload(), 500); }
    });
}

// ============ STATUS / PRIORITY ============
function updateStatus(statusId) {
    fetch('api/task-status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&status_id=' + statusId + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.showToast('✅ Status updated', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            window.showToast('❌ ' + d.message, 'danger');
        }
    });
}
function updatePriority(priorityId) {
    fetch('api/task-status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&priority_id=' + priorityId + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) window.showToast('✅ Priority updated', 'success');
    });
}
function reassign(userId) {
    if (!userId) return;
    if (!confirm('Reassign this task?')) return;
    fetch('api/task-status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&assignee_id=' + userId + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { window.showToast('✅ Reassigned', 'success'); setTimeout(()=>location.reload(),500); }
    });
}

// ============ FILES ============
function uploadFile(input) {
    const files = input.files;
    if (!files.length) return;

    const formData = new FormData();
    for (let f of files) formData.append('files[]', f);
    formData.append('task_id', TASK_ID);
    formData.append('csrf', CSRF_TOKEN);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'api/task-upload.php');

    document.getElementById('uploadProgress').style.display = 'block';

    xhr.upload.onprogress = e => {
        if (e.lengthComputable) {
            const pct = Math.round((e.loaded / e.total) * 100);
            document.getElementById('uploadBar').style.width = pct + '%';
            document.getElementById('uploadStatus').textContent = 'Uploading... ' + pct + '%';
        }
    };

    xhr.onload = () => {
        try {
            const d = JSON.parse(xhr.responseText);
            if (d.success) {
                window.showToast('✅ Uploaded', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                window.showToast('❌ ' + d.message, 'danger');
                document.getElementById('uploadProgress').style.display = 'none';
            }
        } catch (e) {
            window.showToast('❌ Upload error', 'danger');
        }
    };

    xhr.send(formData);
    input.value = '';
}
function deleteFile(id) {
    if (!confirm('Delete this file?')) return;
    fetch('api/task-file-delete.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { window.showToast('✅ Deleted', 'success'); setTimeout(()=>location.reload(), 500); }
    });
}

// ============ TIMER ============
function startTimer() {
    fetch('api/task-time-start.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.showToast('⏱️ Timer started', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            window.showToast('❌ ' + d.message, 'danger');
        }
    });
}
function stopTimer() {
    fetch('api/task-time-stop.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'task_id=' + TASK_ID + '&csrf=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.showToast('✅ Timer stopped', 'success');
            setTimeout(() => location.reload(), 500);
        }
    });
}

// Live timer
if (window.startTimestamp) {
    setInterval(() => {
        const elapsed = Math.floor((Date.now() - window.startTimestamp) / 1000);
        const h = String(Math.floor(elapsed / 3600)).padStart(2, '0');
        const m = String(Math.floor((elapsed % 3600) / 60)).padStart(2, '0');
        const s = String(elapsed % 60).padStart(2, '0');
        document.getElementById('timerDisplay').textContent = `${h}:${m}:${s}`;
    }, 1000);
}

// Delete task
function deleteTask(id) {
    if (!confirm('Delete this task permanently?')) return;
    window.location.href = 'task-delete.php?id=' + id + '&csrf=' + CSRF_TOKEN;
}

// Auto-resize textarea
document.getElementById('newComment')?.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 200) + 'px';
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
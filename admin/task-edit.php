<?php
/**
 * Admin — Edit Task
 * Complete working version with all fields + audit logging
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.edit');

// ============================================================
// LOAD TASK
// ============================================================
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    set_flash('danger', 'Invalid task ID');
    redirect(BASE_URL . '/admin/tasks.php');
}

$stmt = $pdo->prepare("
    SELECT t.*, 
           c.name AS category_name,
           u.full_name AS assignee_name,
           rv.full_name AS reviewer_name,
           p.name AS priority_name,
           s.name AS status_name,
           d.name AS department_name,
           cr.full_name AS creator_name
    FROM tasks t
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN users u ON t.assignee_id = u.id
    LEFT JOIN users rv ON t.reviewer_id = rv.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN departments d ON t.department_id = d.id
    LEFT JOIN users cr ON t.created_by = cr.id
    WHERE t.id = ? AND t.deleted_at IS NULL
");
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('danger', 'Task not found');
    redirect(BASE_URL . '/admin/tasks.php');
}

// ============================================================
// HANDLE UPDATE
// ============================================================
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    // Collect data
    $data = [
        'task_date'      => $_POST['task_date'] ?? date('Y-m-d'),
        'start_date'     => $_POST['start_date'] ?? null,
        'due_date'       => $_POST['due_date'] ?? null,
        'title'          => trim($_POST['title'] ?? ''),
        'description'    => trim($_POST['description'] ?? ''),
        'category_id'    => (int)($_POST['category_id'] ?? 0) ?: null,
        'department_id'  => (int)($_POST['department_id'] ?? 0) ?: null,
        'assignee_id'    => (int)($_POST['assignee_id'] ?? 0) ?: null,
        'reviewer_id'    => (int)($_POST['reviewer_id'] ?? 0) ?: null,
        'priority_id'    => (int)($_POST['priority_id'] ?? 0) ?: null,
        'status_id'      => (int)($_POST['status_id'] ?? 0) ?: null,
        'estimated_hours'=> (float)($_POST['estimated_hours'] ?? 0),
        'tags'           => trim($_POST['tags'] ?? ''),
        'notes'          => trim($_POST['notes'] ?? ''),
        'complexity'     => $_POST['complexity'] ?? 'Medium',
    ];

    // Validation
    if (empty($data['title'])) $errors[] = 'Task title is required';
    if (empty($data['task_date'])) $errors[] = 'Task date is required';
    if (!$data['priority_id']) $errors[] = 'Priority is required';
    if (!$data['status_id']) $errors[] = 'Status is required';

    if (!empty($data['due_date']) && $data['due_date'] < $data['task_date']) {
        $errors[] = 'Due date must be after task date';
    }

    // Handle subtasks
    $subtasks = $_POST['subtasks'] ?? [];
    $existingSubtasks = [];
    if (!empty($_POST['existing_subtasks'])) {
        foreach ($_POST['existing_subtasks'] as $subId => $subData) {
            $existingSubtasks[$subId] = [
                'title' => trim($subData['title'] ?? ''),
                'is_completed' => isset($subData['is_completed']) ? 1 : 0,
            ];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Get status name for progress calculation
            $stmt = $pdo->prepare("SELECT name FROM statuses WHERE id = ?");
            $stmt->execute([$data['status_id']]);
            $statusName = $stmt->fetchColumn() ?: 'Not Started';
            $progress = getProgressValue($statusName);

            $quarter = 'Q' . ceil(date('n', strtotime($data['task_date'])) / 3);
            $month = date('F', strtotime($data['task_date']));

            // Handle completion date
            $completedAt = null;
            if ($statusName === 'Completed' && $task['status_name'] !== 'Completed') {
                $completedAt = date('Y-m-d H:i:s');
            } elseif ($statusName !== 'Completed') {
                $completedAt = null;
            } else {
                $completedAt = $task['completed_at'];
            }

            // Update task
            $stmt = $pdo->prepare("
                UPDATE tasks SET
                    task_date = ?, start_date = ?, due_date = ?,
                    title = ?, description = ?,
                    category_id = ?, department_id = ?,
                    assignee_id = ?, reviewer_id = ?,
                    priority_id = ?, status_id = ?,
                    completion_percent = ?, progress = ?,
                    estimated_hours = ?,
                    tags = ?, notes = ?, complexity = ?,
                    quarter = ?, month = ?,
                    completed_at = ?,
                    last_updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $data['task_date'],
                $data['start_date'] ?: null,
                $data['due_date'] ?: null,
                $data['title'],
                $data['description'] ?: null,
                $data['category_id'],
                $data['department_id'],
                $data['assignee_id'],
                $data['reviewer_id'],
                $data['priority_id'],
                $data['status_id'],
                $progress,
                $progress * 100,
                $data['estimated_hours'] ?: 0,
                $data['tags'] ?: null,
                $data['notes'] ?: null,
                $data['complexity'],
                $quarter,
                $month,
                $completedAt,
                $_SESSION['user_id'],
                $id
            ]);

            // Log status change
            if ($task['status_id'] != $data['status_id']) {
                try {
                    $pdo->prepare("
                        INSERT INTO task_status_history (task_id, from_status, to_status, changed_by)
                        VALUES (?, ?, ?, ?)
                    ")->execute([
                        $id,
                        $task['status_name'],
                        $statusName,
                        $_SESSION['user_id']
                    ]);
                } catch (Exception $e) {}
            }

            // Handle new subtasks
            if (!empty($_POST['new_subtasks'])) {
                $insertSub = $pdo->prepare("
                    INSERT INTO task_subtasks (parent_task_id, title, sort_order, created_by)
                    VALUES (?, ?, ?, ?)
                ");
                foreach ($_POST['new_subtasks'] as $idx => $title) {
                    $title = trim($title);
                    if (!empty($title)) {
                        $insertSub->execute([$id, $title, $idx + 100, $_SESSION['user_id']]);
                    }
                }
            }

            // Update existing subtasks
            if (!empty($existingSubtasks)) {
                $updateSub = $pdo->prepare("
                    UPDATE task_subtasks SET title = ?, is_completed = ?, completed_at = ?
                    WHERE id = ? AND parent_task_id = ?
                ");
                foreach ($existingSubtasks as $subId => $subData) {
                    if (empty($subData['title'])) continue;
                    $completedAt = $subData['is_completed'] ? date('Y-m-d H:i:s') : null;
                    $updateSub->execute([
                        $subData['title'],
                        $subData['is_completed'],
                        $completedAt,
                        $subId,
                        $id
                    ]);
                }
            }

            // Recalculate progress from subtasks if any exist
            $stmt = $pdo->prepare("
                SELECT COUNT(*) AS total, SUM(is_completed) AS done 
                FROM task_subtasks WHERE parent_task_id = ?
            ");
            $stmt->execute([$id]);
            $subStats = $stmt->fetch();

            if ($subStats['total'] > 0) {
                $subPct = round(($subStats['done'] / $subStats['total']) * 100, 2);
                $pdo->prepare("UPDATE tasks SET progress = ?, completion_percent = ? WHERE id = ?")
                    ->execute([$subPct, $subPct / 100, $id]);
            }

            // Notify assignee if changed
            if ($task['assignee_id'] != $data['assignee_id'] && $data['assignee_id']) {
                if (function_exists('create_notification')) {
                    create_notification(
                        $data['assignee_id'],
                        'Task Assigned to You',
                        "You've been assigned: {$data['title']}",
                        'task',
                        '/work-portal/admin/task-detail.php?id=' . $id,
                        $id
                    );
                }
            }

            // Audit log
            if (function_exists('log_audit')) {
                log_audit('update', 'task', 'task', $id, 
                    ['title' => $task['title'], 'status' => $task['status_name']], 
                    ['title' => $data['title'], 'status' => $statusName], 
                    "Updated task: {$task['task_id']}"
                );
            }

            $pdo->commit();

            set_flash('success', 'Task updated successfully!');
            redirect(BASE_URL . '/admin/task-detail.php?id=' . $id);

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Task update error: " . $e->getMessage());
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Reload task after POST errors
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
    foreach ($_POST as $k => $v) {
        if (isset($task[$k])) $task[$k] = $v;
    }
}

// ============================================================
// LOAD LOOKUP DATA
// ============================================================
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$statuses = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, full_name, avatar FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

// Get existing subtasks
$stmt = $pdo->prepare("SELECT * FROM task_subtasks WHERE parent_task_id = ? ORDER BY sort_order, id");
$stmt->execute([$id]);
$subtasks = $stmt->fetchAll();

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/task-edit.css">

<div class="edit-wrap">

    <!-- Page Header -->
    <div class="edit-header">
        <div class="edit-title-block">
            <h1><i class="bi bi-pencil-square" style="color: var(--emp-accent);"></i> Edit Task</h1>
            <p>Editing <code><?= e($task['task_id']) ?></code> — Created by <?= e($task['creator_name'] ?? 'System') ?></p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="task-detail.php?id=<?= $id ?>" class="btn btn-light">
                <i class="bi bi-eye"></i> View
            </a>
            <a href="tasks.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <?php foreach ($flashes as $f): ?>
        <div class="edit-alert" style="background: <?= $f['type'] === 'success' ? '#d1fae5' : '#fee2e2' ?>; color: <?= $f['type'] === 'success' ? '#065f46' : '#991b1b' ?>;">
            <i class="bi bi-<?= $f['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
            <span><?= e($f['message']) ?></span>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($errors)): ?>
        <div class="edit-alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Please fix the following:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="edit-grid">

            <!-- LEFT COLUMN -->
            <div>

                <!-- Task Information -->
                <div class="edit-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-info-circle"></i> Task Information
                        </h3>
                    </div>
                    <div class="edit-card-body">

                        <div style="margin-bottom: 16px;">
                            <label class="form-label">Task Title <span class="req">*</span></label>
                            <input type="text" name="title" class="form-control" 
                                   value="<?= e($task['title']) ?>" 
                                   placeholder="e.g. Prepare monthly report" required maxlength="255">
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="5" 
                                      placeholder="Task details, requirements, notes..."><?= e($task['description']) ?></textarea>
                        </div>

                        <div class="form-row three">
                            <div>
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">— Select Category —</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= $task['category_id'] == $c['id'] ? 'selected' : '' ?>>
                                            <?= e($c['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">— Select Department —</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $task['department_id'] == $d['id'] ? 'selected' : '' ?>>
                                            <?= e($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Complexity</label>
                                <select name="complexity" class="form-select">
                                    <?php foreach (['Low','Medium','High','Critical'] as $cx): ?>
                                        <option value="<?= $cx ?>" <?= $task['complexity'] === $cx ? 'selected' : '' ?>>
                                            <?= $cx ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Tags <small style="text-transform: none; font-weight: 500; color: var(--emp-text-muted);">(comma separated)</small></label>
                            <input type="text" name="tags" class="form-control" 
                                   value="<?= e($task['tags']) ?>"
                                   placeholder="urgent, client, monthly">
                        </div>

                    </div>
                </div>

                <!-- Schedule -->
                <div class="edit-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-calendar-event"></i> Schedule
                        </h3>
                    </div>
                    <div class="edit-card-body">

                        <div class="form-row three">
                            <div>
                                <label class="form-label">Task Date <span class="req">*</span></label>
                                <input type="date" name="task_date" class="form-control" 
                                       value="<?= e($task['task_date']) ?>" required>
                            </div>
                            <div>
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" 
                                       value="<?= e($task['start_date']) ?>">
                            </div>
                            <div>
                                <label class="form-label">Due Date</label>
                                <input type="date" name="due_date" class="form-control" 
                                       value="<?= e($task['due_date']) ?>">
                            </div>
                        </div>

                        <div style="margin-top: 4px;">
                            <label class="form-label">Estimated Hours</label>
                            <input type="number" name="estimated_hours" class="form-control" 
                                   step="0.5" min="0" 
                                   value="<?= e($task['estimated_hours']) ?>" 
                                   placeholder="e.g. 4.5" style="max-width: 200px;">
                        </div>

                    </div>
                </div>

                <!-- Subtasks -->
                <div class="edit-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-check2-square"></i> 
                            Subtasks / Checklist
                            <?php if (count($subtasks) > 0): 
                                $doneCount = count(array_filter($subtasks, fn($s) => $s['is_completed']));
                            ?>
                                <span style="font-size: 12px; color: var(--emp-text-muted); font-weight: 600; text-transform: none; letter-spacing: 0;">
                                    (<?= $doneCount ?>/<?= count($subtasks) ?>)
                                </span>
                            <?php endif; ?>
                        </h3>
                        <button type="button" class="add-subtask-btn" onclick="addNewSubtask()">
                            <i class="bi bi-plus"></i> Add
                        </button>
                    </div>
                    <div class="edit-card-body">

                        <?php if (!empty($subtasks)): ?>
                            <div style="margin-bottom: 16px;">
                                <?php foreach ($subtasks as $sub): ?>
                                    <div class="subtask-item">
                                        <input type="checkbox" 
                                               name="existing_subtasks[<?= $sub['id'] ?>][is_completed]" 
                                               value="1"
                                               <?= $sub['is_completed'] ? 'checked' : '' ?>
                                               onchange="toggleDoneStyle(this)">
                                        <input type="text" 
                                               name="existing_subtasks[<?= $sub['id'] ?>][title]" 
                                               value="<?= e($sub['title']) ?>"
                                               class="<?= $sub['is_completed'] ? 'done' : '' ?>">
                                        <button type="button" class="remove-btn" 
                                                onclick="if(confirm('Delete this subtask?')) { this.parentElement.remove(); markDelete(<?= $sub['id'] ?>); }">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--emp-text-muted); font-size: 13px; margin: 0 0 12px;">
                                No subtasks yet. Add checklist items to track detailed progress.
                            </p>
                        <?php endif; ?>

                        <div id="newSubtasksWrap"></div>

                    </div>
                </div>

                <!-- Notes -->
                <div class="edit-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-journal-text"></i> Additional Notes
                        </h3>
                    </div>
                    <div class="edit-card-body">
                        <textarea name="notes" class="form-control" rows="3" 
                                  placeholder="Any special instructions or notes..."><?= e($task['notes']) ?></textarea>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN -->
            <div>

                <!-- Publish -->
                <div class="edit-card action-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-gear-fill"></i> Settings
                        </h3>
                    </div>
                    <div class="edit-card-body">

                        <div style="margin-bottom: 16px;">
                            <label class="form-label">Status <span class="req">*</span></label>
                            <select name="status_id" class="form-select" required>
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= $task['status_id'] == $s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label class="form-label">Priority <span class="req">*</span></label>
                            <select name="priority_id" class="form-select" required>
                                <?php foreach ($priorities as $p): 
                                    $dotClass = match($p['name']) {
                                        'Critical' => 'p-critical',
                                        'High' => 'p-high',
                                        'Medium' => 'p-medium',
                                        default => 'p-low'
                                    };
                                ?>
                                    <option value="<?= $p['id'] ?>" <?= $task['priority_id'] == $p['id'] ? 'selected' : '' ?>>
                                        <?= e($p['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label class="form-label">Assignee</label>
                            <select name="assignee_id" class="form-select">
                                <option value="">— Unassigned —</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $task['assignee_id'] == $u['id'] ? 'selected' : '' ?>>
                                        <?= e($u['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Reviewer</label>
                            <select name="reviewer_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $task['reviewer_id'] == $u['id'] ? 'selected' : '' ?>>
                                        <?= e($u['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>
                    <div class="card-footer bg-white" style="padding: 16px 22px; border-top: 1px solid var(--emp-border);">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="bi bi-check-circle-fill"></i> Save Changes
                        </button>
                        <a href="tasks.php" class="btn btn-light btn-block" style="margin-top: 10px;">
                            Cancel
                        </a>
                    </div>
                </div>

                <!-- Meta Info -->
                <div class="edit-card">
                    <div class="edit-card-header">
                        <h3 class="edit-card-title">
                            <i class="bi bi-info-lg"></i> Info
                        </h3>
                    </div>
                    <div class="edit-card-body">
                        <div class="meta-info">
                            <div class="meta-row">
                                <span class="label">Task ID</span>
                                <span class="value" style="font-family: monospace; color: var(--emp-accent);"><?= e($task['task_id']) ?></span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Created By</span>
                                <span class="value"><?= e($task['creator_name'] ?? '—') ?></span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Created</span>
                                <span class="value"><?= date('d M Y', strtotime($task['created_at'])) ?></span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Updated</span>
                                <span class="value"><?= time_ago($task['updated_at']) ?></span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Progress</span>
                                <span class="value"><?= round($task['completion_percent'] * 100) ?>%</span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Quarter</span>
                                <span class="value"><?= e($task['quarter'] ?? '—') ?></span>
                            </div>
                            <div class="meta-row">
                                <span class="label">Month</span>
                                <span class="value"><?= e($task['month'] ?? '—') ?></span>
                            </div>
                        </div>

                        <?php if ($task['completed_at']): ?>
                            <div style="background: #d1fae5; border-radius: 10px; padding: 12px 14px; font-size: 13px; color: #065f46; font-weight: 600;">
                                <i class="bi bi-check-circle-fill"></i> 
                                Completed on <?= date('d M Y', strtotime($task['completed_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/task-edit.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
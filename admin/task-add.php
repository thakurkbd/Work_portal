<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.create');

$errors = [];
$data = [
    'title'=>'', 'description'=>'', 'task_date'=>date('Y-m-d'), 'due_date'=>date('Y-m-d', strtotime('+3 days')),
    'start_date'=>date('Y-m-d'), 'category_id'=>'', 'department_id'=>'', 'assignee_id'=>'', 
    'reviewer_id'=>'', 'priority_id'=>'', 'status_id'=>'', 'estimated_hours'=>'', 'tags'=>'',
    'notes'=>'', 'complexity'=>'Medium'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);
    $subtasks = array_filter($_POST['subtasks'] ?? [], fn($s) => trim($s) !== '');

    $errors = validation_errors($data, [
        'title' => ['required','min:3','max:255'],
        'task_date' => ['required','date'],
        'due_date' => ['date'],
        'priority_id' => ['required','numeric'],
        'status_id' => ['required','numeric'],
    ]);

    // Due date must be >= task_date
    if (empty($errors['due_date']) && $data['due_date'] && $data['due_date'] < $data['task_date']) {
        $errors['due_date'][] = 'Due date must be after task date';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Get status name
            $stmt = $pdo->prepare("SELECT name FROM statuses WHERE id = ?");
            $stmt->execute([$data['status_id']]);
            $statusName = $stmt->fetchColumn();
            $progress = getProgressValue($statusName ?? 'Not Started');

            $quarter = 'Q' . ceil(date('n', strtotime($data['task_date'])) / 3);
            $month = date('F', strtotime($data['task_date']));

            $stmt = $pdo->prepare("
                INSERT INTO tasks 
                (task_date, due_date, start_date, title, description, category_id, department_id,
                 assignee_id, reviewer_id, priority_id, status_id, completion_percent, progress,
                 estimated_hours, tags, notes, complexity, quarter, month, created_by, last_updated_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $data['task_date'], $data['due_date'] ?: null, $data['start_date'] ?: null,
                $data['title'], $data['description'] ?: null,
                $data['category_id'] ? (int)$data['category_id'] : null,
                $data['department_id'] ? (int)$data['department_id'] : null,
                $data['assignee_id'] ? (int)$data['assignee_id'] : null,
                $data['reviewer_id'] ? (int)$data['reviewer_id'] : null,
                (int)$data['priority_id'], (int)$data['status_id'],
                $progress, $progress * 100,
                (float)($data['estimated_hours'] ?: 0),
                $data['tags'] ?: null,
                $data['notes'] ?: null,
                $data['complexity'],
                $quarter, $month,
                $_SESSION['user_id'], $_SESSION['user_id']
            ]);

            $taskId = (int)$pdo->lastInsertId();
            $taskCode = 'TSK-' . str_pad($taskId, 3, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE tasks SET task_id = ? WHERE id = ?")->execute([$taskCode, $taskId]);

            // Insert subtasks
            if (!empty($subtasks)) {
                $insertSub = $pdo->prepare("INSERT INTO task_subtasks (parent_task_id, title, sort_order, created_by) VALUES (?, ?, ?, ?)");
                foreach (array_values($subtasks) as $i => $sub) {
                    $insertSub->execute([$taskId, trim($sub), $i, $_SESSION['user_id']]);
                }
            }

            // Auto-watch
            $pdo->prepare("INSERT IGNORE INTO task_watchers (task_id, user_id) VALUES (?, ?)")
                ->execute([$taskId, $_SESSION['user_id']]);

            // Notify assignee
            if ($data['assignee_id'] && $data['assignee_id'] != $_SESSION['user_id']) {
                create_notification(
                    (int)$data['assignee_id'],
                    'New Task Assigned',
                    "You've been assigned: {$data['title']}",
                    'task',
                    'task-detail.php?id=' . $taskId,
                    $taskId
                );
            }

            log_audit('create', 'task', 'task', $taskId, null, $data, "Created task: $taskCode");

            $pdo->commit();

            flash_success("Task $taskCode created successfully!");
            redirect("task-detail.php?id=$taskId");

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['general'][] = 'Database error: ' . $e->getMessage();
        }
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$statuses = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, full_name, avatar FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Create New Task</h1>
            <p>Add a task with details, assignees, and subtasks</p>
        </div>
        <a href="tasks.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors['general'] as $err): ?>
                <div><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="taskForm">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-lg-8">
                <!-- Main Info -->
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-info-circle"></i> Task Information</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Task Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>"
                                       value="<?= e($data['title']) ?>" placeholder="e.g. Prepare monthly report" required>
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['title'][0]) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3" 
                                          placeholder="Task details, requirements, notes..."><?= e($data['description']) ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= $data['category_id']==$c['id']?'selected':'' ?>>
                                            <?= e($c['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>>
                                            <?= e($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Complexity</label>
                                <select name="complexity" class="form-select">
                                    <?php foreach (['Low','Medium','High','Critical'] as $cx): ?>
                                        <option <?= $data['complexity']==$cx?'selected':'' ?>><?= $cx ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Tags (comma separated)</label>
                                <input type="text" name="tags" class="form-control" 
                                       value="<?= e($data['tags']) ?>" placeholder="urgent, client, monthly">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Subtasks -->
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between">
                        <h5 class="card-title mb-0"><i class="bi bi-check2-square"></i> Subtasks / Checklist</h5>
                        <button type="button" class="btn btn-sm btn-light" onclick="addSubtask()">
                            <i class="bi bi-plus"></i> Add
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="subtaskList">
                            <div class="subtask-row mb-2">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-check2"></i></span>
                                    <input type="text" name="subtasks[]" class="form-control" placeholder="Enter subtask...">
                                    <button type="button" class="btn btn-outline-danger" onclick="removeSubtask(this)">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted">Add checklist items to track detailed progress</small>
                    </div>
                </div>

                <!-- Notes -->
                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-journal-text"></i> Additional Notes</h5></div>
                    <div class="card-body">
                        <textarea name="notes" class="form-control" rows="2" 
                                  placeholder="Any special instructions..."><?= e($data['notes']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Schedule -->
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-calendar-event"></i> Schedule</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Task Date <span class="text-danger">*</span></label>
                            <input type="date" name="task_date" class="form-control" 
                                   value="<?= e($data['task_date']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?= e($data['start_date']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" name="due_date" class="form-control <?= isset($errors['due_date'])?'is-invalid':'' ?>" 
                                   value="<?= e($data['due_date']) ?>">
                            <?php if (isset($errors['due_date'])): ?>
                                <div class="invalid-feedback"><?= e($errors['due_date'][0]) ?></div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="form-label">Estimated Hours</label>
                            <input type="number" name="estimated_hours" class="form-control" step="0.5" min="0"
                                   value="<?= e($data['estimated_hours']) ?>" placeholder="e.g. 4.5">
                        </div>
                    </div>
                </div>

                <!-- Assignment -->
                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-people"></i> Assignment</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Assignee</label>
                            <select name="assignee_id" class="form-select">
                                <option value="">Unassigned</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $data['assignee_id']==$u['id']?'selected':'' ?>>
                                        <?= e($u['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Reviewer / Approver</label>
                            <select name="reviewer_id" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $data['reviewer_id']==$u['id']?'selected':'' ?>>
                                        <?= e($u['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Status & Priority -->
                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-flag"></i> Status & Priority</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Priority <span class="text-danger">*</span></label>
                            <select name="priority_id" class="form-select" required>
                                <?php foreach ($priorities as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $data['priority_id']==$p['id']?'selected':'' ?>>
                                        <?= e($p['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status_id" class="form-select" required>
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($data['status_id']==$s['id'] || (!$data['status_id'] && $s['name']=='Not Started'))?'selected':'' ?>>
                                        <?= e($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card mt-3">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Create Task
                        </button>
                        <a href="tasks.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/task-add.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_date   = $_POST['task_date'] ?? date('Y-m-d');
    $due_date    = $_POST['due_date'] ?? '';
    $title       = sanitize($_POST['title'] ?? '');
    $description = $_POST['description'] ?? '';
    $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
    $assignee_id = (int)($_POST['assignee_id'] ?? 0) ?: null;
    $priority_id = (int)($_POST['priority_id'] ?? 0) ?: null;
    $status_id   = (int)($_POST['status_id'] ?? 0) ?: null;
    $department_id = (int)($_POST['department_id'] ?? 0) ?: null;
    $notes       = $_POST['notes'] ?? '';
    $complexity  = $_POST['complexity'] ?? 'Medium';

    if (empty($title)) $error = 'Task title is required.';

    if (!$error) {
        // Get status name for progress calc
        $stmt = $pdo->prepare("SELECT name FROM statuses WHERE id = ?");
        $stmt->execute([$status_id]);
        $statusName = $stmt->fetchColumn() ?: 'Not Started';
        $progress = getProgressValue($statusName);

        $quarter = getQuarter($task_date);
        $month   = getMonthName($task_date);

        $stmt = $pdo->prepare("
            INSERT INTO tasks 
            (task_date, due_date, title, description, category_id, assignee_id, priority_id, status_id,
             completion_percent, department_id, quarter, month, notes, complexity, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $task_date, $due_date ?: null, $title, $description,
            $category_id, $assignee_id, $priority_id, $status_id,
            $progress, $department_id, $quarter, $month, $notes, $complexity,
            $_SESSION['admin_id']
        ]);

        $newId = $pdo->lastInsertId();
        $taskId = 'TSK-' . str_pad($newId, 3, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE tasks SET task_id = ? WHERE id = ?")->execute([$taskId, $newId]);

        setFlash('success', "Task created successfully! Task ID: $taskId");
        redirect('tasks.php');
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$statuses   = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();
$departments= $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$assignees  = $pdo->query("SELECT * FROM assignees WHERE is_active=1 ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-plus-circle text-primary"></i> Add New Task</h2>
        <a href="tasks.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Task Date *</label>
                        <input type="date" name="task_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Complexity</label>
                        <select name="complexity" class="form-select">
                            <option>Low</option><option selected>Medium</option><option>High</option><option>Critical</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Task Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. OPA account Creation" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description / Remarks</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Task details..."></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assignee</label>
                        <select name="assignee_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($assignees as $a): ?>
                                <option value="<?= $a['id'] ?>"><?= sanitize($a['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Priority</label>
                        <select name="priority_id" class="form-select">
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $p['name']=='Medium'?'selected':'' ?>>
                                    <?= sanitize($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status_id" class="form-select">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $s['name']=='Not Started'?'selected':'' ?>>
                                    <?= sanitize($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Additional notes">
                    </div>
                </div>
                <hr>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle"></i> Save Task</button>
                <a href="tasks.php" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
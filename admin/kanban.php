<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

// Fetch all tasks grouped by status
$statuses = $pdo->query("SELECT * FROM statuses ORDER BY sort_order, id")->fetchAll();

$tasksByStatus = [];
foreach ($statuses as $s) {
    $stmt = $pdo->prepare("
        SELECT t.*, c.name AS category, a.name AS assignee, p.name AS priority, d.name AS department
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN assignees a ON t.assignee_id = a.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN departments d ON t.department_id = d.id
        WHERE t.status_id = ?
        ORDER BY t.due_date ASC
    ");
    $stmt->execute([$s['id']]);
    $tasksByStatus[$s['id']] = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/kanban.css">

<div class="page-container">

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Kanban Board</h1>
            <p>Drag & drop tasks between columns to update status</p>
        </div>
        <a href="/work-portal/admin/add-task.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Task
        </a>
    </div>

    <div class="kanban-wrap" id="kanbanBoard">
        <?php foreach ($statuses as $s): ?>
            <div class="kanban-col" data-status-id="<?= $s['id'] ?>" data-status-name="<?= sanitize($s['name']) ?>">
                <div class="kanban-col-header">
                    <h6><?= sanitize($s['name']) ?></h6>
                    <span class="kanban-count"><?= count($tasksByStatus[$s['id']]) ?></span>
                </div>
                <div class="kanban-cards" data-status-id="<?= $s['id'] ?>">
                    <?php foreach ($tasksByStatus[$s['id']] as $t): 
                        $pc = match($t['priority']) {
                            'Critical','High' => 'badge-red',
                            'Medium' => 'badge-amber',
                            default => 'badge-gray'
                        };
                    ?>
                        <div class="kanban-card" draggable="true" data-task-id="<?= $t['id'] ?>">
                            <div class="kanban-card-id"><?= sanitize($t['task_id']) ?></div>
                            <div class="kanban-card-title"><?= sanitize($t['title']) ?></div>
                            <div class="kanban-card-meta">
                                <span class="badge-soft <?= $pc ?>"><?= sanitize($t['priority']) ?></span>
                                <?php if ($t['due_date']): ?>
                                    <span class="badge-soft badge-gray">
                                        <i class="bi bi-calendar"></i> <?= date('d M', strtotime($t['due_date'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<script src="/work-portal/assets/js/admin-pages/kanban.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
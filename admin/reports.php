<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

// Monthly summary
$monthly = $pdo->query("
    SELECT t.month, t.quarter,
           COUNT(*) AS total,
           SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed,
           SUM(CASE WHEN s.name='In Progress' THEN 1 ELSE 0 END) AS in_progress,
           SUM(CASE WHEN s.name='Not Started' THEN 1 ELSE 0 END) AS not_started,
           SUM(CASE WHEN s.name<>'Completed' AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue
    FROM tasks t
    JOIN statuses s ON t.status_id = s.id
    GROUP BY t.month, t.quarter
    ORDER BY FIELD(t.month,'January','February','March','April','May','June','July','August','September','October','November','December')
")->fetchAll();

// Category summary
$category = $pdo->query("
    SELECT c.name AS category,
           COUNT(t.id) AS total,
           SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END) AS completed,
           SUM(CASE WHEN s.name='In Progress' THEN 1 ELSE 0 END) AS in_progress
    FROM categories c
    LEFT JOIN tasks t ON t.category_id = c.id
    LEFT JOIN statuses s ON t.status_id = s.id
    GROUP BY c.id, c.name
    HAVING COUNT(t.id) > 0
    ORDER BY total DESC
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-4 py-4">
    <h2 class="mb-4"><i class="bi bi-bar-chart text-primary"></i> Reports & Analytics</h2>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">📅 Monthly Performance Report</div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Month</th><th>Quarter</th><th>Total</th><th>Completed</th>
                        <th>In Progress</th><th>Not Started</th><th>Overdue</th>
                        <th>Completion %</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($monthly as $m): 
                    $pct = $m['total'] > 0 ? round(($m['completed']/$m['total'])*100,1) : 0;
                ?>
                    <tr>
                        <td><strong><?= sanitize($m['month']) ?></strong></td>
                        <td><?= sanitize($m['quarter']) ?></td>
                        <td><?= $m['total'] ?></td>
                        <td class="text-success"><?= $m['completed'] ?></td>
                        <td class="text-warning"><?= $m['in_progress'] ?></td>
                        <td><?= $m['not_started'] ?></td>
                        <td class="text-danger"><?= $m['overdue'] ?></td>
                        <td>
                            <div class="progress" style="height:8px;width:80px;">
                                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                            </div>
                            <small><?= $pct ?>%</small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($monthly)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No task data yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">📂 Category Report</div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Category</th><th>Total</th><th>Completed</th><th>In Progress</th><th>Completion %</th></tr>
                </thead>
                <tbody>
                <?php foreach ($category as $c): 
                    $pct = $c['total'] > 0 ? round(($c['completed']/$c['total'])*100,1) : 0;
                ?>
                    <tr>
                        <td><strong><?= sanitize($c['category']) ?></strong></td>
                        <td><?= $c['total'] ?></td>
                        <td class="text-success"><?= $c['completed'] ?></td>
                        <td class="text-warning"><?= $c['in_progress'] ?></td>
                        <td>
                            <div class="progress" style="height:8px;width:100px;">
                                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                            </div>
                            <small><?= $pct ?>%</small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
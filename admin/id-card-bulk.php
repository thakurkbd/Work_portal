<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

// Get all employees with cards
$stmt = $pdo->query("
    SELECT u.id, u.full_name
    FROM users u
    INNER JOIN employee_id_cards ic ON ic.user_id = u.id
    WHERE u.deleted_at IS NULL AND u.is_active = 1 AND ic.is_active = 1
    ORDER BY u.full_name
");
$employees = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bulk Print ID Cards</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/work-portal/assets/css/admin-pages/id-card-bulk.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Bulk Print ID Cards</h1>
        <p>Select employees to generate their ID cards for printing</p>

        <?php if (empty($employees)): ?>
            <div style="text-align: center; padding: 40px; color: #94a3b8;">
                No ID cards generated yet. <a href="id-cards.php">Generate now</a>
            </div>
        <?php else: ?>
            <form method="POST" action="id-card-print-multiple.php" target="_blank">
                <div style="margin-bottom: 16px;">
                    <button type="button" class="btn btn-light" onclick="selectAll()">Select All</button>
                    <button type="button" class="btn btn-light" onclick="deselectAll()">Deselect All</button>
                </div>
                <div class="employee-grid">
                    <?php foreach ($employees as $emp): ?>
                        <label class="emp-check">
                            <input type="checkbox" name="user_ids[]" value="<?= $emp['id'] ?>" checked>
                            <span><?= e($emp['full_name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-primary">🖨️ Generate Selected Cards</button>
                    <a href="id-cards.php" class="btn btn-light">← Back</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/id-card-bulk.js"></script>
</body>
</html>
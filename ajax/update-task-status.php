<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

$taskId = (int)($_POST['task_id'] ?? 0);
$statusId = (int)($_POST['status_id'] ?? 0);

if (!$taskId || !$statusId) {
    echo json_encode(['success' => false, 'error' => 'Missing params']);
    exit;
}

// Get status name for progress
$stmt = $pdo->prepare("SELECT name FROM statuses WHERE id = ?");
$stmt->execute([$statusId]);
$statusName = $stmt->fetchColumn() ?: 'Not Started';
$progress = getProgressValue($statusName);

// Update task
$stmt = $pdo->prepare("UPDATE tasks SET status_id = ?, completion_percent = ? WHERE id = ?");
$stmt->execute([$statusId, $progress, $taskId]);

// Log activity
$pdo->prepare("INSERT INTO activity_log (admin_id, admin_name, action_type, entity_type, entity_id, description) VALUES (?,?,?,?,?,?)")
    ->execute([
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        'status_change',
        'task',
        $taskId,
        "Changed status to $statusName"
    ]);

echo json_encode(['success' => true]);
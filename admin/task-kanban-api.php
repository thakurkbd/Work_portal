<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = $input[CSRF_TOKEN_NAME] ?? '';
if (!hash_equals(csrf_token(), $token)) {
    echo json_encode(['success' => false, 'message' => 'CSRF invalid']);
    exit;
}

$action = $input['action'] ?? '';

try {
    if ($action === 'move') {
        require_permission('task.edit');
        $taskId   = (int)($input['task_id'] ?? 0);
        $statusId = (int)($input['status_id'] ?? 0);
        if (!$taskId || !$statusId) throw new Exception('Invalid params');

        // Get status name
        $stmt = $pdo->prepare("SELECT name FROM statuses WHERE id = ?");
        $stmt->execute([$statusId]);
        $statusName = $stmt->fetchColumn();
        if (!$statusName) throw new Exception('Invalid status');

        // Update task
        if ($statusName === 'Completed') {
            $pdo->prepare("UPDATE tasks SET status_id = ?, completed_at = NOW(), completion_percent = 1, updated_at = NOW() WHERE id = ?")
                ->execute([$statusId, $taskId]);
        } else {
            $pdo->prepare("UPDATE tasks SET status_id = ?, completed_at = NULL, updated_at = NOW() WHERE id = ?")
                ->execute([$statusId, $taskId]);
        }

        // Audit
        if (function_exists('log_audit')) {
            log_audit('move', 'task', $taskId, null, null, null, "Kanban: moved to $statusName");
        }

        echo json_encode(['success' => true]);

    } elseif ($action === 'quick_add') {
        require_permission('task.create');
        $statusId = (int)($input['status_id'] ?? 0);
        $title    = trim($input['title'] ?? '');
        if (!$statusId || $title === '') throw new Exception('Title required');

        $userId = (int)($_SESSION['user_id'] ?? 0);

        // Generate task_id
        $maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM tasks")->fetchColumn();
        $newId = $maxId + 1;
        $taskCode = 'TASK-' . str_pad($newId, 4, '0', STR_PAD_LEFT);

        // Default priority = Medium
        $defaultPriority = (int)$pdo->query("SELECT id FROM priorities WHERE name = 'Medium' LIMIT 1")->fetchColumn();
        if (!$defaultPriority) {
            $defaultPriority = (int)$pdo->query("SELECT id FROM priorities ORDER BY id LIMIT 1")->fetchColumn();
        }

        $stmt = $pdo->prepare("
            INSERT INTO tasks 
            (task_id, title, status_id, priority_id, created_by, assignee_id, created_at, updated_at, completion_percent)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), 0)
        ");
        $stmt->execute([$taskCode, $title, $statusId, $defaultPriority, $userId, $userId]);

        $newTaskId = $pdo->lastInsertId();

        if (function_exists('log_audit')) {
            log_audit('create', 'task', $newTaskId, null, null, null, "Kanban quick-add: $title");
        }

        echo json_encode(['success' => true, 'task_id' => $newTaskId]);

    } else {
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
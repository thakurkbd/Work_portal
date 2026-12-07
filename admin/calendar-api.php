<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.edit');

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = $input[CSRF_TOKEN_NAME] ?? '';
if (!hash_equals(csrf_token(), $token)) {
    echo json_encode(['success' => false, 'message' => 'CSRF invalid']);
    exit;
}

$action = $input['action'] ?? '';
$taskId = (int)($input['task_id'] ?? 0);
$dueDate = trim($input['due_date'] ?? '');

if (!$taskId || !$dueDate) {
    echo json_encode(['success' => false, 'message' => 'Missing params']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $dueDate)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date']);
    exit;
}

$dueDate = substr($dueDate, 0, 10); // ensure YYYY-MM-DD only

try {
    $stmt = $pdo->prepare("UPDATE tasks SET due_date = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$dueDate, $taskId]);

    if (function_exists('log_audit')) {
        log_audit('reschedule', 'task', $taskId, null, null, null, "Calendar: $action → $dueDate");
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
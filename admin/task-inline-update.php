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

$taskId   = (int)($input['task_id'] ?? 0);
$statusId = (int)($input['status_id'] ?? 0);

if (!$taskId || !$statusId) {
    echo json_encode(['success' => false, 'message' => 'Invalid params']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE tasks SET status_id = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$statusId, $taskId]);

    // Optional: Set completed_at when status becomes "Completed"
    $status = $pdo->query("SELECT name FROM statuses WHERE id = " . $statusId)->fetchColumn();
    if ($status === 'Completed') {
        $pdo->prepare("UPDATE tasks SET completed_at = NOW(), completion_percent = 1 WHERE id = ?")
            ->execute([$taskId]);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
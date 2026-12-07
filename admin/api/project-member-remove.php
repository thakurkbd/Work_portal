<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_login();
require_permission('project.edit');

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = $input[CSRF_TOKEN_NAME] ?? '';
if (!hash_equals(csrf_token(), $token)) {
    echo json_encode(['success' => false, 'message' => 'CSRF invalid']);
    exit;
}

$projectId = (int)($input['project_id'] ?? 0);
$userId    = (int)($input['user_id'] ?? 0);

if (!$projectId || !$userId) {
    echo json_encode(['success' => false, 'message' => 'Invalid params']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$projectId, $userId]);

    if (function_exists('log_audit')) {
        log_audit('remove_member', 'project', $projectId, null, null, null, "Removed user $userId");
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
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
    // Check if table exists
    $pdo->query("SELECT 1 FROM project_members LIMIT 1");

    // Check exists already
    $check = $pdo->prepare("SELECT id FROM project_members WHERE project_id = ? AND user_id = ?");
    $check->execute([$projectId, $userId]);
    if ($check->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Already a member']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role_in_project, added_at) VALUES (?, ?, 'member', NOW())");
    $stmt->execute([$projectId, $userId]);

    if (function_exists('log_audit')) {
        log_audit('add_member', 'project', $projectId, null, null, null, "Added user $userId");
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Feature unavailable: ' . $e->getMessage()]);
}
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
$ids    = array_map('intval', (array)($input['ids'] ?? []));
$value  = $input['value'] ?? null;

if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'No IDs']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));

try {
    switch ($action) {
        case 'status':
            $stmt = $pdo->prepare("UPDATE tasks SET status_id = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([(int)$value], $ids));
            break;

        case 'priority':
            $stmt = $pdo->prepare("UPDATE tasks SET priority_id = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([(int)$value], $ids));
            break;

        case 'assign':
            $stmt = $pdo->prepare("UPDATE tasks SET assignee_id = ? WHERE id IN ($placeholders)");
            $stmt->execute(array_merge([(int)$value], $ids));
            break;

        case 'delete':
            if (!can('task.delete')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE tasks SET deleted_at = NOW() WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }

    log_audit('bulk_' . $action, 'task', null, null, null, null, count($ids) . ' tasks');
    echo json_encode(['success' => true, 'affected' => count($ids)]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
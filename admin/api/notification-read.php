<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_login();

header('Content-Type: application/json');

$userId = current_user_id();
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!empty($_POST['all'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    echo json_encode(['success' => true, 'count' => 0]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing notification id']);
    exit;
}

$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $userId]);

echo json_encode(['success' => true, 'updated' => ($stmt->rowCount() > 0)]);

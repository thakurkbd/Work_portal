<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_login();

header('Content-Type: application/json');

$userId = current_user_id();
if (!$userId) {
    echo json_encode(['count' => 0, 'message' => 'Unauthorized']);
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$countStmt->execute([$userId]);
$count = (int)$countStmt->fetchColumn();

$stmt = $pdo->prepare("SELECT title, message FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$latest = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$result = [
    'count' => $count,
    'latest_title' => $latest['title'] ?? '',
    'latest_message' => $latest['message'] ?? '',
    'message' => $latest['message'] ?? 'नया नोटिफिकेशन आया है'
];

echo json_encode($result, JSON_UNESCAPED_UNICODE);

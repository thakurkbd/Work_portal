<?php
// contact-submit.php
header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['email']) || empty($data['message'])) {
    echo json_encode(['ok' => false]); exit;
}

// Save to DB
require_once __DIR__ . '/config/database.php';
try {
    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, is_read, created_at)
                           VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->execute([
        $data['name'] ?? 'Anonymous',
        $data['email'],
        $data['subject'] ?? 'Chat Widget',
        $data['message'],
    ]);
    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
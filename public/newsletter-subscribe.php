<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$name = trim($_POST['name'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Valid email required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', unsubscribed_at = NULL WHERE email = ?")
            ->execute([$email]);
        echo json_encode(['success' => true, 'message' => 'Welcome back! Subscription reactivated.']);
    } else {
        $pdo->prepare("INSERT INTO newsletter_subscribers (email, name, ip_address) VALUES (?, ?, ?)")
            ->execute([$email, $name ?: null, $_SERVER['REMOTE_ADDR'] ?? null]);
        echo json_encode(['success' => true, 'message' => 'Thank you for subscribing!']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Something went wrong']);
}
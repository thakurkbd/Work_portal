<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_login();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = $input[CSRF_TOKEN_NAME] ?? '';
if (!hash_equals(csrf_token(), $token)) {
    echo json_encode(['success' => false, 'message' => 'CSRF invalid']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$date   = trim($input['date'] ?? '');
$ci     = trim($input['check_in'] ?? '');
$co     = trim($input['check_out'] ?? '');
$reason = trim($input['reason'] ?? '');

if (!$date || !$reason) {
    echo json_encode(['success' => false, 'message' => 'Date and reason required']);
    exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit;
}

try {
    // Save regularization request (assumes table exists, else create simple record in attendance with pending)
    // Option 1: If attendance_regularization table exists
    try {
        $pdo->query("SELECT 1 FROM attendance_regularization LIMIT 1");
        $stmt = $pdo->prepare("
            INSERT INTO attendance_regularization 
            (user_id, attendance_date, check_in, check_out, reason, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$userId, $date, $ci ?: null, $co ?: null, $reason]);
        $id = $pdo->lastInsertId();
    } catch (Exception $e) {
        // Option 2: Fallback — insert into attendance as pending
        $stmt = $pdo->prepare("
            INSERT INTO attendance 
            (user_id, attendance_date, check_in, check_out, status, notes, created_at)
            VALUES (?, ?, ?, ?, 'pending', ?, NOW())
            ON DUPLICATE KEY UPDATE 
                check_in = VALUES(check_in),
                check_out = VALUES(check_out),
                notes = VALUES(notes),
                status = 'pending'
        ");
        $stmt->execute([$userId, $date, $ci ?: null, $co ?: null, 'Regularization: ' . $reason]);
    }

    if (function_exists('log_audit')) {
        log_audit('regularize_request', 'attendance', null, null, null, null, "Date: $date");
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
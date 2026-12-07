<?php
/**
 * One-time password setter — DELETE after use!
 */
require_once __DIR__ . '/../config/database.php';

$email = 'kbdsahil9@gmail.com';
$newPassword = 'Sahil@123';

echo "<pre style='padding:20px;background:#f8f9fa;font-family:monospace;font-size:14px;'>";
echo "===== SET USER PASSWORD =====\n\n";

// Check if user exists
$stmt = $pdo->prepare("SELECT id, full_name, email, is_active FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo "User not found — creating new...\n\n";
    // Get employee role
    $roleId = $pdo->query("SELECT id FROM roles WHERE name = 'employee' LIMIT 1")->fetchColumn() ?: 4;

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (employee_code, full_name, email, password_hash, role_id, is_active, is_email_verified, email_verified_at, joining_date, created_at)
        VALUES (?, ?, ?, ?, ?, 1, 1, NOW(), CURDATE(), NOW())
    ");
    $stmt->execute(['EMP0001', 'KBD Sahil', $email, $hash, $roleId]);

    echo "✅ User CREATED\n";
} else {
    echo "User found (ID: {$user['id']})\n";
    echo "Active: {$user['is_active']}\n\n";
    echo "Setting new password...\n";

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        UPDATE users 
        SET password_hash = ?, 
            is_active = 1, 
            is_email_verified = 1,
            email_verified_at = NOW(),
            deleted_at = NULL,
            failed_login_attempts = 0,
            locked_until = NULL
        WHERE id = ?
    ");
    $stmt->execute([$hash, $user['id']]);

    echo "✅ Password UPDATED\n";
}

echo "\n";
echo "===== LOGIN CREDENTIALS =====\n";
echo "Email:    $email\n";
echo "Password: $newPassword\n";
echo "\n";
echo "⚠️  DELETE this file after using!\n";
echo "</pre>";
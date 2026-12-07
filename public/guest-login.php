<?php
require_once __DIR__ . '/../config/database.php';

// Auto-login as admin (for testing)
$stmt = $pdo->query("SELECT * FROM users WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
$user = $stmt->fetch();

if (!$user) {
    die("No active users found. Create one first.");
}

// Set session
$_SESSION['user_id']       = $user['id'];
$_SESSION['admin_id']      = $user['id'];
$_SESSION['user_name']     = $user['full_name'];
$_SESSION['admin_name']    = $user['full_name'];
$_SESSION['user_email']    = $user['email'];
$_SESSION['admin_email']   = $user['email'];
$_SESSION['user_role']     = 'admin';
$_SESSION['role_level']    = 100;
$_SESSION['login_time']    = time();
$_SESSION['last_activity'] = time();

header('Location: dashboard.php');
exit;
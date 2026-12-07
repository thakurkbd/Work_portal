<?php
require_once __DIR__ . '/../config/bootstrap.php';

// Log the logout
if (is_logged_in()) {
    $user = current_user();
    if ($user) {
        try {
            $pdo->prepare("INSERT INTO login_logs (user_id, email, status, ip_address, user_agent) VALUES (?,?,?,?,?)")
                ->execute([$user['id'], $user['email'], 'logout', get_ip(), get_user_agent()]);
        } catch (Exception $e) {}
    }
}

// Clear session completely
$_SESSION = [];

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}

// Delete remember token cookie
setcookie('remember_token', '', time() - 3600, '/');

// Destroy session
session_destroy();

// Redirect to login
header('Location: ' . BASE_URL . '/admin/login.php?logged_out=1');
exit;
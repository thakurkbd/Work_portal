<?php
/**
 * Application Bootstrap
 * Load this file at the top of every page
 */

// Load core config
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

// ============================================================
// SECURE SESSION START
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name(defined('SESSION_NAME') ? SESSION_NAME : 'WORKPORTAL_SESSID');
    session_set_cookie_params([
        'lifetime' => defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ============================================================
// SECURITY HEADERS
// ============================================================
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ============================================================
// LOAD HELPERS
// ============================================================
require_once BASE_PATH . '/helpers/security.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/helpers/functions.php';
require_once BASE_PATH . '/helpers/validation.php';
require_once BASE_PATH . '/helpers/flash.php';
require_once BASE_PATH . '/helpers/permissions.php';
require_once BASE_PATH . '/helpers/notification.php';
// Load permission system (AFTER $pdo is ready)
require_once __DIR__ . '/permissions.php';
// ============================================================
// LEGACY HELPERS (OTP, task calculations, etc.)
// Safe to load — has function_exists() guards
// ============================================================
require_once BASE_PATH . '/includes/functions.php';

// ============================================================
// GLOBAL HELPER FALLBACKS
// ============================================================
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('time_ago')) {
    function time_ago($datetime) {
        $diff = time() - strtotime($datetime);
        if ($diff < 60) return 'just now';
        if ($diff < 3600) return floor($diff / 60) . 'm ago';
        if ($diff < 86400) return floor($diff / 3600) . 'h ago';
        if ($diff < 604800) return floor($diff / 86400) . 'd ago';
        return date('d M Y', strtotime($datetime));
    }
}
if (!function_exists('get_avatar_url')) {
    function get_avatar_url($avatar, $name = 'U') {
        if ($avatar && file_exists(__DIR__ . '/../' . ltrim($avatar, '/'))) {
            return '/work-portal/' . ltrim($avatar, '/');
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=2563EB&color=fff&bold=true';
    }
}
if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

// ============================================================
// Global helper: current_user_id()
// ============================================================
if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)(
            $_SESSION['user_id']
            ?? $_SESSION['uid']
            ?? $_SESSION['user']['id']
            ?? $_SESSION['admin_id']
            ?? $_SESSION['auth_user_id']
            ?? 0
        );
    }
}

function send_mail($to, $subject, $htmlBody, $opts = []) {
    // Use PHPMailer, SMTP, or mail()
    // Return true on success
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . (defined('SITE_NAME') ? SITE_NAME : 'Work Portal') . " <" . (defined('SITE_EMAIL') ? SITE_EMAIL : 'noreply@dic.local') . ">\r\n";
    return @mail($to, $subject, $htmlBody, $headers);
}
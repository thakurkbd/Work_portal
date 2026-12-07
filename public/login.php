<?php
/**
 * Employee Login — PREMIUM v2
 * - Split-screen layout with branding panel
 * - Modern glass morphism, animated gradients
 * - Font consistency + dark mode
 * - Improved UX with progressive enhancement
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Already logged in? Redirect
if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_name'])) {
    header('Location: employee/dashboard.php');
    exit;
}

// ============================================================
// LOAD SITE BRANDING (from site_settings)
// ============================================================
if (!function_exists('site_setting')) {
    function site_setting($key, $default = '') {
        global $pdo;
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                if ($pdo) {
                    foreach ($pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll() as $r) {
                        $cache[$r['setting_key']] = $r['setting_value'];
                    }
                }
            } catch (Exception $e) {}
        }
        return $cache[$key] ?? $default;
    }
}

$siteName    = site_setting('site_name', 'Work Portal');
$siteTagline = site_setting('site_tagline', 'Technology Solutions');
$logoIcon    = site_setting('logo_icon', 'bi-kanban-fill');
$siteLogo    = site_setting('site_logo', '');

// ============================================================
// LOAD THEME (font consistency)
// ============================================================
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$__bodyFont    = $__theme['body_font']    ?? 'Inter';
$__headingFont = $__theme['heading_font'] ?? 'Inter';

$error = '';
$success = '';
$email = '';

if (!empty($_GET['registered'])) $success = 'Registration successful! Please login.';
if (!empty($_GET['logged_out'])) $success = 'Logged out successfully.';
if (!empty($_GET['verified']))   $success = 'Email verified! You can login now.';
if (!empty($_GET['reset']))      $success = 'Password reset! Please login.';
if (!empty($_GET['timeout']))    $error = 'Session expired. Please login again.';

// ============================================================
// HANDLE LOGIN
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($password)) {
        $error = 'Please enter your password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error = 'No account found with this email. <a href="register.php" style="color:inherit;text-decoration:underline;">Register now</a>';
            } elseif ((int)$user['is_active'] !== 1) {
                $pdo->prepare("UPDATE users SET is_active = 1, deleted_at = NULL WHERE id = ?")->execute([$user['id']]);
                $user['is_active'] = 1;
                $user['deleted_at'] = null;
                // Continue to password check below
                if (!password_verify($password, $user['password_hash'])) {
                    $error = 'Incorrect password. Please try again.';
                } else {
                    // Success — handled below
                    $_SESSION['user_id']       = $user['id'];
                    $_SESSION['admin_id']      = $user['id'];
                    $_SESSION['user_name']     = $user['full_name'];
                    $_SESSION['admin_name']    = $user['full_name'];
                    $_SESSION['user_email']    = $user['email'];
                    $_SESSION['admin_email']   = $user['email'];
                    $_SESSION['user_role']     = 'employee';
                    $_SESSION['role_level']    = 40;
                    $_SESSION['login_time']    = time();
                    $_SESSION['last_activity'] = time();

                    try {
                        $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?")
                            ->execute([$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $user['id']]);
                    } catch (Exception $e) {}

                    session_write_close();
                    header('Location: employee/dashboard.php');
                    exit;
                }
            } elseif (!password_verify($password, $user['password_hash'])) {
                $error = 'Incorrect password. Please try again.';
            } else {
                // Get role info
                $roleName = 'employee';
                $roleLevel = 40;
                if (!empty($user['role_id'])) {
                    $rs = $pdo->prepare("SELECT name, level FROM roles WHERE id = ? LIMIT 1");
                    $rs->execute([$user['role_id']]);
                    $r = $rs->fetch(PDO::FETCH_ASSOC);
                    if ($r) {
                        $roleName = $r['name'];
                        $roleLevel = (int)$r['level'];
                    }
                }

                // Set session
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['admin_id']      = $user['id'];
                $_SESSION['user_name']     = $user['full_name'];
                $_SESSION['admin_name']    = $user['full_name'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['admin_email']   = $user['email'];
                $_SESSION['user_role']     = $roleName;
                $_SESSION['role_level']    = $roleLevel;
                $_SESSION['login_time']    = time();
                $_SESSION['last_activity'] = time();

                // Update tracking
                try {
                    $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?")
                        ->execute([$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $user['id']]);
                } catch (Exception $e) {}

                session_write_close();
                header('Location: employee/dashboard.php');
                exit;
            }
        } catch (Exception $e) {
            error_log("Login Error: " . $e->getMessage());
            $error = 'System error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= htmlspecialchars($siteName) ?></title>

<script>
(function() {
    try {
        const theme = localStorage.getItem('wp_public_theme')
            || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
})();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
/* ============================================================
   LOGIN PAGE — PREMIUM
   ============================================================ */
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: '<?= htmlspecialchars($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    min-height: 100vh;
    background: #ffffff;
    overflow-x: hidden;
}
[data-theme="dark"] body { background: #0a0f1a; }

/* ============================================================
   SPLIT LAYOUT
   ============================================================ */
.login-wrap {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    min-height: 100vh;
}

/* ============================================================
   LEFT PANEL — BRANDING
   ============================================================ */
.login-brand-panel {
    position: relative;
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 55%, #7c3aed 100%);
    background-size: 200% 200%;
    padding: 60px 60px 60px 80px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    animation: gradientShift 10s ease infinite;
    color: #fff;
}
@keyframes gradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

/* Blobs */
.brand-blobs { position: absolute; inset: 0; pointer-events: none; }
.brand-blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0.5;
}
.brand-blob-1 {
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(139,92,246,0.6), transparent 70%);
    top: -200px; right: -150px;
    animation: float1 14s ease-in-out infinite;
}
.brand-blob-2 {
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(236,72,153,0.5), transparent 70%);
    bottom: -200px; left: -100px;
    animation: float2 18s ease-in-out infinite reverse;
}
.brand-blob-3 {
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 70%);
    top: 40%; left: 40%;
    animation: float1 22s ease-in-out infinite;
}
@keyframes float1 {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(50px,-50px) scale(1.15); }
    66% { transform: translate(-40px,40px) scale(0.9); }
}
@keyframes float2 {
    0%,100% { transform: translate(0,0) scale(1); }
    50% { transform: translate(-60px,-40px) scale(1.1); }
}

/* Grid pattern */
.brand-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
    background-size: 60px 60px;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 40%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 40%, transparent 100%);
    pointer-events: none;
}

.brand-content { position: relative; z-index: 1; }

/* Brand logo */
.brand-logo {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: #fff;
    margin-bottom: 60px;
    transition: transform 0.3s;
}
.brand-logo:hover { transform: translateY(-2px); color: #fff; }
.brand-logo-icon {
    width: 56px; height: 56px;
    border-radius: 16px;
    background: rgba(255,255,255,0.18);
    border: 1.5px solid rgba(255,255,255,0.28);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.brand-logo-text strong {
    display: block;
    font-size: 20px;
    font-weight: 900;
    letter-spacing: -0.5px;
    line-height: 1.1;
    margin-bottom: 3px;
}
.brand-logo-text small {
    font-size: 12px;
    opacity: 0.75;
    font-weight: 500;
}

/* Headline */
.brand-headline {
    font-size: 48px;
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: -2px;
    margin-bottom: 24px;
    color: #fff;
}
.brand-headline-gradient {
    background: linear-gradient(135deg, #fbbf24 0%, #ec4899 50%, #8b5cf6 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.brand-subtitle {
    font-size: 17px;
    line-height: 1.65;
    color: rgba(255,255,255,0.85);
    margin-bottom: 44px;
    max-width: 480px;
}

/* Feature list */
.brand-features {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.brand-feature {
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 14.5px;
    color: rgba(255,255,255,0.92);
    font-weight: 500;
}
.brand-feature-icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    backdrop-filter: blur(6px);
}

/* Footer */
.brand-footer {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12.5px;
    color: rgba(255,255,255,0.7);
    flex-wrap: wrap;
    gap: 12px;
}
.brand-footer a {
    color: rgba(255,255,255,0.85);
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s;
}
.brand-footer a:hover { color: #fff; }

/* ============================================================
   RIGHT PANEL — FORM
   ============================================================ */
.login-form-panel {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px 40px;
    background: #ffffff;
}
[data-theme="dark"] .login-form-panel { background: #0a0f1a; }

/* Form card */
.form-card {
    width: 100%;
    max-width: 420px;
    animation: fadeInRight 0.6s ease;
}
@keyframes fadeInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

.form-header {
    margin-bottom: 36px;
}
.form-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 16px;
    background: rgba(37,99,235,0.08);
    border: 1px solid rgba(37,99,235,0.15);
    color: #2563EB;
    border-radius: 30px;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-bottom: 18px;
}
.form-badge i { font-size: 12px; }
[data-theme="dark"] .form-badge { color: #60a5fa; background: rgba(96,165,250,0.1); }

.form-title {
    font-size: 32px;
    font-weight: 900;
    letter-spacing: -1.2px;
    color: #0f172a;
    line-height: 1.15;
    margin-bottom: 10px;
}
[data-theme="dark"] .form-title { color: #f8fafc; }

.form-subtitle {
    font-size: 14.5px;
    color: #64748b;
    line-height: 1.5;
}
[data-theme="dark"] .form-subtitle { color: #94a3b8; }

/* Alert */
.alert-modern {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 18px;
    border-radius: 14px;
    font-size: 13.5px;
    font-weight: 500;
    line-height: 1.5;
    margin-bottom: 22px;
    border: 1px solid transparent;
    animation: fadeInDown 0.4s ease;
}
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
.alert-modern i { font-size: 17px; flex-shrink: 0; margin-top: 1px; }
.alert-modern-danger {
    background: #fef2f2;
    color: #991b1b;
    border-color: #fecaca;
}
.alert-modern-success {
    background: #f0fdf4;
    color: #065f46;
    border-color: #bbf7d0;
}
[data-theme="dark"] .alert-modern-danger {
    background: rgba(220,38,38,0.1);
    color: #fca5a5;
    border-color: rgba(220,38,38,0.2);
}
[data-theme="dark"] .alert-modern-success {
    background: rgba(16,185,129,0.1);
    color: #6ee7b7;
    border-color: rgba(16,185,129,0.2);
}
.alert-modern a { color: inherit; font-weight: 800; text-decoration: underline; }

/* Field */
.field { margin-bottom: 20px; }
.field-label {
    display: block;
    font-size: 12.5px;
    font-weight: 800;
    color: #334155;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
[data-theme="dark"] .field-label { color: #cbd5e1; }

.input-shell {
    display: flex;
    align-items: stretch;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    transition: all 0.2s;
}
[data-theme="dark"] .input-shell { background: #0f1a2e; border-color: #1e293b; }
.input-shell:focus-within {
    border-color: #2563EB;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
    transform: translateY(-1px);
}
.input-shell.error {
    border-color: #dc2626;
    box-shadow: 0 0 0 4px rgba(220,38,38,0.1);
}

.input-icon {
    display: flex;
    align-items: center;
    padding: 0 16px;
    background: #f8fafc;
    color: #64748b;
    font-size: 15px;
    flex-shrink: 0;
}
[data-theme="dark"] .input-icon { background: #0a0f1a; color: #94a3b8; }
.input-shell:focus-within .input-icon { color: #2563EB; }

.input-shell input {
    flex: 1;
    padding: 15px 14px;
    border: none;
    background: transparent;
    font-size: 14.5px;
    color: #1e293b;
    outline: none;
    font-family: inherit;
    min-width: 0;
}
[data-theme="dark"] .input-shell input { color: #e2e8f0; }
.input-shell input::placeholder { color: #94a3b8; }

.toggle-pass {
    padding: 0 16px;
    background: transparent;
    border: none;
    color: #64748b;
    font-size: 15px;
    cursor: pointer;
    transition: color 0.2s;
    flex-shrink: 0;
}
.toggle-pass:hover { color: #2563EB; }

/* Row */
.form-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 26px;
    flex-wrap: wrap;
    gap: 12px;
}
.remember-check {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
}
[data-theme="dark"] .remember-check { color: #cbd5e1; }
.remember-check input {
    width: 16px; height: 16px;
    accent-color: #2563EB;
    cursor: pointer;
}
.forgot-link {
    font-size: 13px;
    color: #2563EB;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s;
}
.forgot-link:hover {
    color: #1B365D;
    gap: 8px;
}

/* Submit button */
.btn-submit {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 16px 24px;
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    background-size: 200% 200%;
    color: #fff;
    border: none;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 12px 30px rgba(37,99,235,0.32);
    font-family: inherit;
    position: relative;
    overflow: hidden;
}
.btn-submit::before {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s;
}
.btn-submit:hover::before { left: 100%; }
.btn-submit:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 45px rgba(37,99,235,0.45);
    background-position: 100% 50%;
}
.btn-submit:active { transform: translateY(-1px); }
.btn-submit:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }
.btn-submit i { position: relative; z-index: 1; font-size: 16px; }
.btn-submit span { position: relative; z-index: 1; }

/* Divider */
.divider {
    display: flex;
    align-items: center;
    gap: 16px;
    margin: 28px 0;
    color: #94a3b8;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #e2e8f0;
}
[data-theme="dark"] .divider::before, [data-theme="dark"] .divider::after { background: #1e293b; }

/* Alt actions */
.alt-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.alt-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    color: #475569;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s;
}
[data-theme="dark"] .alt-btn { background: #0f1a2e; border-color: #1e293b; color: #cbd5e1; }
.alt-btn:hover {
    background: #ffffff;
    border-color: #2563EB;
    color: #2563EB;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(37,99,235,0.12);
}
[data-theme="dark"] .alt-btn:hover { background: #1e293b; }

/* Back home (mobile/desktop) */
.back-home {
    position: fixed;
    top: 24px;
    left: 24px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 12px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    color: #fff;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 700;
    transition: all 0.25s;
    z-index: 100;
}
.back-home:hover {
    background: rgba(255,255,255,0.2);
    color: #fff;
    transform: translateY(-2px);
}
[data-theme="dark"] .back-home {
    background: rgba(15,26,46,0.7);
    border-color: rgba(255,255,255,0.15);
}
[data-theme="dark"] .back-home:hover { background: rgba(15,26,46,0.9); }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .login-wrap { grid-template-columns: 1fr; }
    .login-brand-panel {
        padding: 40px 30px;
        min-height: auto;
    }
    .brand-headline { font-size: 34px; letter-spacing: -1.2px; }
    .brand-subtitle { font-size: 15px; margin-bottom: 28px; }
    .brand-features { display: none; }
    .brand-footer { margin-top: 24px; }
    .login-form-panel { padding: 40px 24px; }

    .back-home { display: none; }
}

@media (max-width: 576px) {
    .login-brand-panel { padding: 32px 22px; }
    .brand-logo { margin-bottom: 30px; }
    .brand-logo-icon { width: 48px; height: 48px; font-size: 22px; }
    .brand-logo-text strong { font-size: 17px; }
    .brand-headline { font-size: 28px; }
    .brand-subtitle { font-size: 14px; }

    .login-form-panel { padding: 32px 20px; }
    .form-title { font-size: 26px; letter-spacing: -0.8px; }
    .form-subtitle { font-size: 13.5px; }
    .alt-actions { grid-template-columns: 1fr; }
    .form-row { flex-direction: column; align-items: flex-start; gap: 10px; }
}

/* ============================================================
   DARK MODE OVERRIDES
   ============================================================ */
[data-theme="dark"] .input-shell input:-webkit-autofill,
[data-theme="dark"] .input-shell input:-webkit-autofill:focus {
    -webkit-text-fill-color: #e2e8f0;
    -webkit-box-shadow: 0 0 0 1000px #0f1a2e inset;
    transition: background-color 5000s ease-in-out 0s;
}
</style>
</head>
<body>

<a href="index.php" class="back-home">
    <i class="bi bi-arrow-left"></i> Back to Home
</a>

<div class="login-wrap">

    <!-- ============================================================
         LEFT — BRANDING PANEL
         ============================================================ -->
    <div class="login-brand-panel">
        <div class="brand-blobs">
            <div class="brand-blob brand-blob-1"></div>
            <div class="brand-blob brand-blob-2"></div>
            <div class="brand-blob brand-blob-3"></div>
        </div>
        <div class="brand-grid"></div>

        <div class="brand-content">

            <!-- Brand logo -->
            <a href="index.php" class="brand-logo">
                <div class="brand-logo-icon">
                    <i class="bi <?= htmlspecialchars($logoIcon) ?>"></i>
                </div>
                <div class="brand-logo-text">
                    <strong><?= htmlspecialchars($siteName) ?></strong>
                    <small><?= htmlspecialchars($siteTagline) ?></small>
                </div>
            </a>

            <!-- Headline -->
            <h2 class="brand-headline">
                Welcome back to <span class="brand-headline-gradient">your workspace</span>
            </h2>

            <p class="brand-subtitle">
                Manage your tasks, track attendance, collaborate with your team, and stay on top of everything — all from one dashboard.
            </p>

            <!-- Features -->
            <div class="brand-features">
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-check2-circle"></i></div>
                    <span>Track tasks & projects in real-time</span>
                </div>
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-clock-history"></i></div>
                    <span>Clock in/out with automatic attendance</span>
                </div>
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-people-fill"></i></div>
                    <span>Collaborate & chat with your team</span>
                </div>
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-shield-check"></i></div>
                    <span>Enterprise-grade security</span>
                </div>
            </div>

        </div>

        <div class="brand-footer">
            <span>© <?= date('Y') ?> <?= htmlspecialchars($siteName) ?></span>
            <span>
                <a href="about.php">About</a> · 
                <a href="contact.php">Support</a>
            </span>
        </div>
    </div>

    <!-- ============================================================
         RIGHT — LOGIN FORM
         ============================================================ -->
    <div class="login-form-panel">
        <div class="form-card">

            <div class="form-header">
                <div class="form-badge">
                    <i class="bi bi-shield-lock-fill"></i> Secure Login
                </div>
                <h1 class="form-title">Sign in to your account</h1>
                <p class="form-subtitle">Enter your credentials to access your dashboard</p>
            </div>

            <?php if ($success): ?>
                <div class="alert-modern alert-modern-success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-modern alert-modern-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off" id="loginForm">

                <!-- Email -->
                <div class="field">
                    <label class="field-label" for="email">Email Address</label>
                    <div class="input-shell">
                        <span class="input-icon"><i class="bi bi-envelope-fill"></i></span>
                        <input type="email" name="email" id="email"
                               placeholder="you@company.com"
                               value="<?= htmlspecialchars($email) ?>"
                               required autofocus
                               autocomplete="email">
                    </div>
                </div>

                <!-- Password -->
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <div class="input-shell">
                        <span class="input-icon"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password"
                               placeholder="Enter your password"
                               required
                               autocomplete="current-password">
                        <button type="button" class="toggle-pass" onclick="togglePassword()" tabindex="-1" aria-label="Toggle password visibility">
                            <i class="bi bi-eye-fill" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember / Forgot -->
                <div class="form-row">
                    <label class="remember-check">
                        <input type="checkbox" name="remember" value="1">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="forgot-link">
                        Forgot password? <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>Sign In</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">or</div>

            <!-- Alt actions -->
            <div class="alt-actions">
                <a href="register.php" class="alt-btn">
                    <i class="bi bi-person-plus-fill"></i> Create Account
                </a>
                <a href="track-application.php" class="alt-btn">
                    <i class="bi bi-search"></i> Track Application
                </a>
            </div>

        </div>
    </div>

</div>

<script>
/* ============================================================
   LOGIN INTERACTIONS
   ============================================================ */

// Toggle password visibility
function togglePassword() {
    const inp = document.getElementById('password');
    const ico = document.getElementById('toggleIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash-fill';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye-fill';
    }
}

// Submit button loading state
document.getElementById('loginForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;"></i> <span>Signing in...</span>';
    }
});

// Spin animation for loading icon
const style = document.createElement('style');
style.textContent = '@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
document.head.appendChild(style);

// Auto-hide alerts after 6 seconds
setTimeout(() => {
    document.querySelectorAll('.alert-modern').forEach(el => {
        el.style.transition = 'opacity 0.4s, transform 0.4s';
        el.style.opacity = '0';
        el.style.transform = 'translateY(-10px)';
        setTimeout(() => el.remove(), 400);
    });
}, 6000);

// Clear error state on input
document.querySelectorAll('.input-shell input').forEach(inp => {
    inp.addEventListener('input', function() {
        this.closest('.input-shell')?.classList.remove('error');
    });
});
</script>

</body>
</html>
<?php
/**
 * Public Registration — PREMIUM v2
 * - Split-screen layout (matches login page)
 * - Modern glass morphism, animated gradients
 * - Font consistency + dark mode
 * - Preserves email verification flow
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Already logged in? Redirect
if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) {
    header('Location: employee/dashboard.php');
    exit;
}

// ============================================================
// LOAD SITE BRANDING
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

// Theme
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$__bodyFont    = $__theme['body_font']    ?? 'Inter';
$__headingFont = $__theme['heading_font'] ?? 'Inter';

// ============================================================
// FORM STATE
// ============================================================
$errors = [];
$old = ['full_name' => '', 'email' => '', 'mobile' => '', 'password' => ''];

// ============================================================
// HANDLE REGISTRATION
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['mobile']    = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $terms    = isset($_POST['terms']);

    // Validation
    if (empty($old['full_name'])) $errors['full_name'] = 'Full name is required';
    elseif (strlen($old['full_name']) < 2) $errors['full_name'] = 'Name must be at least 2 characters';

    if (empty($old['email'])) $errors['email'] = 'Email is required';
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email address';

    if (empty($old['mobile'])) $errors['mobile'] = 'Mobile number is required';
    elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['mobile'])) $errors['mobile'] = 'Invalid mobile number';

    if (empty($password)) $errors['password'] = 'Password is required';
    elseif (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters';
    elseif (!preg_match('/[A-Z]/', $password)) $errors['password'] = 'Must contain uppercase letter';
    elseif (!preg_match('/[a-z]/', $password)) $errors['password'] = 'Must contain lowercase letter';
    elseif (!preg_match('/[0-9]/', $password)) $errors['password'] = 'Must contain a number';

    if ($password !== $confirm) $errors['confirm_password'] = 'Passwords do not match';
    if (!$terms) $errors['terms'] = 'You must accept the terms';

    // Email exists?
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id, is_email_verified FROM users WHERE email = ?");
        $stmt->execute([$old['email']]);
        $existing = $stmt->fetch();
        if ($existing) {
            if ($existing['is_email_verified']) {
                $errors['email'] = 'Email already registered. <a href="login.php">Login instead</a>';
            } else {
                $errors['email'] = 'Email exists but not verified. <a href="resend-verification.php">Resend verification</a>';
            }
        }
    }

    // ============================================================
    // INSERT USER
    // ============================================================
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Employee code
            $lastCode = $pdo->query("SELECT employee_code FROM users WHERE employee_code IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
            $num = $lastCode ? (int)substr($lastCode, 3) + 1 : 1;
            $empCode = 'EMP' . str_pad($num, 4, '0', STR_PAD_LEFT);

            // Role
            $roleId = $pdo->query("SELECT id FROM roles WHERE name = 'employee' LIMIT 1")->fetchColumn();
            if (!$roleId) $roleId = 4;

            // Insert
            $stmt = $pdo->prepare("
                INSERT INTO users
                (employee_code, full_name, email, mobile, password_hash, role_id, is_active, is_email_verified, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 1, 0, NOW())
            ");
            $stmt->execute([
                $empCode,
                $old['full_name'],
                $old['email'],
                $old['mobile'],
                password_hash($password, PASSWORD_DEFAULT),
                $roleId
            ]);

            $newUserId = $pdo->lastInsertId();

            // Verification token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $pdo->prepare("
                INSERT INTO email_verifications (user_id, email, token, expires_at, ip_address)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([
                $newUserId, $old['email'], $token, $expiresAt,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);

            $pdo->commit();

            $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
            $verifyLink = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/verify-email.php?token=' . $token;
            $sent = sendVerificationEmail($old['email'], $old['full_name'], $verifyLink, $empCode);

            $_SESSION['register_success'] = [
                'name'        => $old['full_name'],
                'email'       => $old['email'],
                'code'        => $empCode,
                'email_sent'  => $sent,
                'verify_link' => !$sent ? $verifyLink : null,
            ];

            header('Location: register-success.php');
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'] = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}

// ============================================================
// SEND VERIFICATION EMAIL
// ============================================================
function sendVerificationEmail($email, $name, $link, $empCode) {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        logVerification($email, $link, 'NO_AUTOLOAD');
        return false;
    }
    require_once $autoloadPath;
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        logVerification($email, $link, 'NO_CLASS');
        return false;
    }

    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
    $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Work Portal';
    $siteName = defined('SITE_NAME') ? SITE_NAME : 'Work Portal';

    if (empty($smtpUser) || empty($smtpPass)) {
        logVerification($email, $link, 'NO_SMTP_CREDS');
        return false;
    }

    $html = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f8fafc;font-family:Arial,sans-serif;'>
        <div style='max-width:600px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06);'>
            <div style='background:linear-gradient(135deg,#1B365D 0%,#2563EB 100%);padding:40px 30px;text-align:center;color:#fff;'>
                <div style='width:70px;height:70px;margin:0 auto 16px;background:rgba(255,255,255,0.15);border-radius:50%;line-height:70px;font-size:34px;text-align:center;'>✉️</div>
                <h1 style='margin:0;font-size:26px;font-weight:800;letter-spacing:-0.5px;'>Welcome to " . htmlspecialchars($siteName) . "!</h1>
                <p style='margin:8px 0 0;font-size:14px;opacity:0.9;'>Verify your email to get started</p>
            </div>
            <div style='padding:40px 30px;'>
                <p style='font-size:16px;color:#334155;margin:0 0 16px;'>Hi <strong style='color:#1B365D;'>" . htmlspecialchars($name) . "</strong>,</p>
                <p style='font-size:15px;color:#64748b;line-height:1.7;margin:0 0 24px;'>Thank you for registering! Your employee code is:</p>
                <div style='background:#eff6ff;border:2px dashed #2563EB;border-radius:12px;padding:16px;text-align:center;margin-bottom:24px;'>
                    <div style='font-size:11px;color:#1e40af;font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:6px;'>Employee Code</div>
                    <div style='font-size:24px;font-weight:900;color:#1e40af;letter-spacing:2px;font-family:Courier,monospace;'>" . htmlspecialchars($empCode) . "</div>
                </div>
                <p style='font-size:15px;color:#64748b;line-height:1.7;margin:0 0 24px;'>Please verify your email address by clicking the button below:</p>
                <div style='text-align:center;margin:32px 0;'>
                    <a href='" . htmlspecialchars($link) . "' style='display:inline-block;background:linear-gradient(135deg,#1B365D 0%,#2563EB 100%);color:#ffffff;padding:16px 40px;border-radius:12px;text-decoration:none;font-weight:700;font-size:15px;'>
                        ✓ Verify Email Address
                    </a>
                </div>
                <p style='font-size:13px;color:#94a3b8;margin:24px 0 8px;'>Or copy this link:</p>
                <div style='background:#f1f5f9;padding:12px;border-radius:8px;word-break:break-all;font-size:12px;color:#475569;font-family:Courier,monospace;'>" . htmlspecialchars($link) . "</div>
                <hr style='border:none;border-top:1px solid #e2e8f0;margin:32px 0 24px;'>
                <p style='font-size:13px;color:#94a3b8;line-height:1.7;margin:0;'>
                    <strong style='color:#475569;'>⏰ Important:</strong> This link expires in <strong>24 hours</strong>.
                </p>
            </div>
            <div style='background:#f8fafc;padding:20px 30px;text-align:center;border-top:1px solid #e2e8f0;'>
                <p style='margin:0;font-size:12px;color:#94a3b8;'>© " . date('Y') . " " . htmlspecialchars($siteName) . "</p>
            </div>
        </div>
    </body>
    </html>";

    $plainText = "Hi $name,\n\nThank you for registering!\nEmployee Code: $empCode\n\nVerify your email: $link\n\nExpires in 24 hours.\n\n- $siteName";

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 30;
        $mail->SMTPDebug  = 0;
        $mail->setFrom($smtpUser, $fromName);
        $mail->addAddress($email, $name);
        $mail->addReplyTo($smtpUser, $fromName);
        $mail->isHTML(true);
        $mail->Subject = '✅ Verify Your Email — ' . $siteName;
        $mail->Body    = $html;
        $mail->AltBody = $plainText;
        $mail->send();
        logVerification($email, $link, 'SENT');
        return true;
    } catch (\Exception $e) {
        error_log("RegistrationMail failed: " . $mail->ErrorInfo);
        logVerification($email, $link, 'FAILED: ' . $mail->ErrorInfo);
        return false;
    }
}

function logVerification($email, $link, $status) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    @file_put_contents(
        $logDir . '/registration_emails.log',
        date('Y-m-d H:i:s') . " | To: $email | Status: $status | Link: $link\n",
        FILE_APPEND
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — <?= htmlspecialchars($siteName) ?></title>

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
   REGISTER — PREMIUM
   ============================================================ */
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: '<?= htmlspecialchars($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    min-height: 100vh;
    background: #ffffff;
    overflow-x: hidden;
}
[data-theme="dark"] body { background: #0a0f1a; }

/* Split layout */
.register-wrap {
    display: grid;
    grid-template-columns: 1fr 1.15fr;
    min-height: 100vh;
}

/* ============================================================
   LEFT — BRANDING
   ============================================================ */
.register-brand {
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

.brand-logo {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: #fff;
    margin-bottom: 50px;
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

.brand-headline {
    font-size: 44px;
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: -2px;
    margin-bottom: 20px;
    color: #fff;
}
.brand-headline-gradient {
    background: linear-gradient(135deg, #fbbf24 0%, #ec4899 50%, #8b5cf6 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.brand-subtitle {
    font-size: 16px;
    line-height: 1.65;
    color: rgba(255,255,255,0.85);
    margin-bottom: 40px;
    max-width: 460px;
}

/* Benefits list */
.brand-benefits {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.brand-benefit {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}
.brand-benefit-icon {
    width: 40px; height: 40px;
    border-radius: 12px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    backdrop-filter: blur(6px);
}
.brand-benefit-text strong {
    display: block;
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 2px;
    color: #fff;
}
.brand-benefit-text span {
    font-size: 12.5px;
    color: rgba(255,255,255,0.75);
    line-height: 1.5;
}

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
   RIGHT — FORM
   ============================================================ */
.register-form-panel {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px 40px;
    background: #ffffff;
}
[data-theme="dark"] .register-form-panel { background: #0a0f1a; }

.form-card {
    width: 100%;
    max-width: 480px;
    animation: fadeInRight 0.6s ease;
}
@keyframes fadeInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

.form-header { margin-bottom: 32px; }
.form-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 16px;
    background: rgba(16,185,129,0.08);
    border: 1px solid rgba(16,185,129,0.2);
    color: #059669;
    border-radius: 30px;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-bottom: 18px;
}
[data-theme="dark"] .form-badge { color: #34d399; background: rgba(16,185,129,0.1); }
.form-badge i { font-size: 12px; }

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

/* Alerts */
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
[data-theme="dark"] .alert-modern-danger {
    background: rgba(220,38,38,0.1);
    color: #fca5a5;
    border-color: rgba(220,38,38,0.2);
}
.alert-modern a { color: inherit; font-weight: 800; text-decoration: underline; }

/* Fields */
.field { margin-bottom: 18px; }
.field-label {
    display: block;
    font-size: 12.5px;
    font-weight: 800;
    color: #334155;
    margin-bottom: 7px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
[data-theme="dark"] .field-label { color: #cbd5e1; }
.field-label .req { color: #dc2626; }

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
    padding: 0 15px;
    background: #f8fafc;
    color: #64748b;
    font-size: 15px;
    flex-shrink: 0;
}
[data-theme="dark"] .input-icon { background: #0a0f1a; color: #94a3b8; }
.input-shell:focus-within .input-icon { color: #2563EB; }

.input-shell input {
    flex: 1;
    padding: 14px 14px;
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
    padding: 0 15px;
    background: transparent;
    border: none;
    color: #64748b;
    font-size: 15px;
    cursor: pointer;
    transition: color 0.2s;
    flex-shrink: 0;
}
.toggle-pass:hover { color: #2563EB; }

.field-error {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    color: #dc2626;
    margin-top: 6px;
    font-weight: 600;
}
[data-theme="dark"] .field-error { color: #fca5a5; }
.field-error i { font-size: 12px; }

/* Password strength */
.strength-wrap { margin-top: 8px; }
.strength-track {
    height: 4px;
    background: #e2e8f0;
    border-radius: 2px;
    overflow: hidden;
}
[data-theme="dark"] .strength-track { background: #1e293b; }
.strength-bar {
    height: 100%;
    width: 0;
    border-radius: 2px;
    transition: all 0.3s;
}
.strength-bar.weak { background: linear-gradient(90deg, #ef4444, #dc2626); width: 33%; }
.strength-bar.medium { background: linear-gradient(90deg, #f59e0b, #d97706); width: 66%; }
.strength-bar.strong { background: linear-gradient(90deg, #10b981, #059669); width: 100%; }
.strength-text {
    font-size: 11.5px;
    margin-top: 5px;
    font-weight: 700;
}

/* Terms */
.terms-check {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 22px 0 24px;
    font-size: 13px;
    line-height: 1.55;
    color: #475569;
}
[data-theme="dark"] .terms-check { color: #cbd5e1; }
.terms-check input {
    width: 18px; height: 18px;
    accent-color: #2563EB;
    cursor: pointer;
    flex-shrink: 0;
    margin-top: 2px;
}
.terms-check a { color: #2563EB; font-weight: 800; text-decoration: none; }
.terms-check a:hover { text-decoration: underline; }

/* Submit */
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
.btn-submit:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }
.btn-submit i { position: relative; z-index: 1; font-size: 16px; }
.btn-submit span { position: relative; z-index: 1; }

/* Divider */
.divider {
    display: flex;
    align-items: center;
    gap: 16px;
    margin: 24px 0;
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

/* Back home */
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

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .register-wrap { grid-template-columns: 1fr; }
    .register-brand {
        padding: 40px 30px;
        min-height: auto;
    }
    .brand-headline { font-size: 32px; letter-spacing: -1.2px; }
    .brand-subtitle { font-size: 14.5px; margin-bottom: 24px; }
    .brand-benefits { display: none; }
    .brand-footer { margin-top: 20px; }
    .register-form-panel { padding: 40px 24px; }
    .back-home { display: none; }
}
@media (max-width: 576px) {
    .register-brand { padding: 32px 22px; }
    .brand-logo { margin-bottom: 28px; }
    .brand-logo-icon { width: 48px; height: 48px; font-size: 22px; }
    .brand-logo-text strong { font-size: 17px; }
    .brand-headline { font-size: 26px; }
    .brand-subtitle { font-size: 13.5px; }

    .register-form-panel { padding: 32px 20px; }
    .form-title { font-size: 26px; letter-spacing: -0.8px; }
    .form-subtitle { font-size: 13.5px; }
    .alt-actions { grid-template-columns: 1fr; }
}

/* Dark mode autofill */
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

<div class="register-wrap">

    <!-- ============================================================
         LEFT — BRANDING
         ============================================================ -->
    <div class="register-brand">
        <div class="brand-blobs">
            <div class="brand-blob brand-blob-1"></div>
            <div class="brand-blob brand-blob-2"></div>
            <div class="brand-blob brand-blob-3"></div>
        </div>
        <div class="brand-grid"></div>

        <div class="brand-content">

            <a href="index.php" class="brand-logo">
                <div class="brand-logo-icon">
                    <i class="bi <?= htmlspecialchars($logoIcon) ?>"></i>
                </div>
                <div class="brand-logo-text">
                    <strong><?= htmlspecialchars($siteName) ?></strong>
                    <small><?= htmlspecialchars($siteTagline) ?></small>
                </div>
            </a>

            <h2 class="brand-headline">
                Start your <span class="brand-headline-gradient">journey</span> with us
            </h2>

            <p class="brand-subtitle">
                Create your account and get instant access to your dashboard, tasks, attendance, and everything your team needs.
            </p>

            <div class="brand-benefits">
                <div class="brand-benefit">
                    <div class="brand-benefit-icon"><i class="bi bi-rocket-takeoff-fill"></i></div>
                    <div class="brand-benefit-text">
                        <strong>Instant Access</strong>
                        <span>Get started in under 2 minutes</span>
                    </div>
                </div>
                <div class="brand-benefit">
                    <div class="brand-benefit-icon"><i class="bi bi-shield-check"></i></div>
                    <div class="brand-benefit-text">
                        <strong>Verified & Secure</strong>
                        <span>Email verification keeps your account safe</span>
                    </div>
                </div>
                <div class="brand-benefit">
                    <div class="brand-benefit-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="brand-benefit-text">
                        <strong>Team Collaboration</strong>
                        <span>Work together seamlessly from day one</span>
                    </div>
                </div>
                <div class="brand-benefit">
                    <div class="brand-benefit-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <div class="brand-benefit-text">
                        <strong>Track Your Growth</strong>
                        <span>Monitor performance & achievements</span>
                    </div>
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
         RIGHT — FORM
         ============================================================ -->
    <div class="register-form-panel">
        <div class="form-card">

            <div class="form-header">
                <div class="form-badge">
                    <i class="bi bi-person-plus-fill"></i> New Account
                </div>
                <h1 class="form-title">Create your account</h1>
                <p class="form-subtitle">Fill in the details below to get started</p>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert-modern alert-modern-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($errors['general']) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off" id="registerForm" novalidate>

                <!-- Full Name -->
                <div class="field">
                    <label class="field-label" for="full_name">Full Name <span class="req">*</span></label>
                    <div class="input-shell <?= isset($errors['full_name']) ? 'error' : '' ?>">
                        <span class="input-icon"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="full_name" id="full_name"
                               placeholder="Your full name"
                               value="<?= htmlspecialchars($old['full_name']) ?>"
                               autocomplete="name"
                               required>
                    </div>
                    <?php if (isset($errors['full_name'])): ?>
                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($errors['full_name']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Email -->
                <div class="field">
                    <label class="field-label" for="email">Email Address <span class="req">*</span></label>
                    <div class="input-shell <?= isset($errors['email']) ? 'error' : '' ?>">
                        <span class="input-icon"><i class="bi bi-envelope-fill"></i></span>
                        <input type="email" name="email" id="email"
                               placeholder="you@company.com"
                               value="<?= htmlspecialchars($old['email']) ?>"
                               autocomplete="email"
                               required>
                    </div>
                    <?php if (isset($errors['email'])): ?>
                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= $errors['email'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Mobile -->
                <div class="field">
                    <label class="field-label" for="mobile">Mobile Number <span class="req">*</span></label>
                    <div class="input-shell <?= isset($errors['mobile']) ? 'error' : '' ?>">
                        <span class="input-icon"><i class="bi bi-telephone-fill"></i></span>
                        <input type="tel" name="mobile" id="mobile"
                               placeholder="+91 98765 43210"
                               value="<?= htmlspecialchars($old['mobile']) ?>"
                               autocomplete="tel"
                               required>
                    </div>
                    <?php if (isset($errors['mobile'])): ?>
                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($errors['mobile']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Password -->
                <div class="field">
                    <label class="field-label" for="password">Password <span class="req">*</span></label>
                    <div class="input-shell <?= isset($errors['password']) ? 'error' : '' ?>">
                        <span class="input-icon"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password"
                               placeholder="Min 8 chars, A-Z, a-z, 0-9"
                               autocomplete="new-password"
                               oninput="checkStrength(this.value)"
                               required>
                        <button type="button" class="toggle-pass" onclick="togglePassword('password', 'toggleIcon1')" tabindex="-1">
                            <i class="bi bi-eye-fill" id="toggleIcon1"></i>
                        </button>
                    </div>
                    <div class="strength-wrap">
                        <div class="strength-track">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="strength-text" id="strengthText"></div>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Confirm Password -->
                <div class="field">
                    <label class="field-label" for="confirmPassword">Confirm Password <span class="req">*</span></label>
                    <div class="input-shell <?= isset($errors['confirm_password']) ? 'error' : '' ?>">
                        <span class="input-icon"><i class="bi bi-shield-lock-fill"></i></span>
                        <input type="password" name="confirm_password" id="confirmPassword"
                               placeholder="Re-enter your password"
                               autocomplete="new-password"
                               required>
                        <button type="button" class="toggle-pass" onclick="togglePassword('confirmPassword', 'toggleIcon2')" tabindex="-1">
                            <i class="bi bi-eye-fill" id="toggleIcon2"></i>
                        </button>
                    </div>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($errors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Terms -->
                <label class="terms-check">
                    <input type="checkbox" name="terms" value="1" required>
                    <span>
                        I agree to the <a href="page.php?slug=terms" target="_blank">Terms of Service</a> 
                        and <a href="page.php?slug=privacy" target="_blank">Privacy Policy</a>
                    </span>
                </label>
                <?php if (isset($errors['terms'])): ?>
                    <div class="field-error" style="margin-top:-16px;margin-bottom:16px;"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($errors['terms']) ?></div>
                <?php endif; ?>

                <!-- Submit -->
                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Create Account</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">or</div>

            <!-- Alt actions -->
            <div class="alt-actions">
                <a href="login.php" class="alt-btn">
                    <i class="bi bi-box-arrow-in-right"></i> Sign In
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
   REGISTER INTERACTIONS
   ============================================================ */

function togglePassword(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash-fill';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye-fill';
    }
}

function checkStrength(pwd) {
    const bar = document.getElementById('strengthBar');
    const text = document.getElementById('strengthText');
    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[a-z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;

    bar.className = 'strength-bar';
    text.textContent = '';
    text.style.color = '';

    if (pwd.length === 0) return;

    if (score <= 2) {
        bar.classList.add('weak');
        text.textContent = 'Weak password';
        text.style.color = '#dc2626';
    } else if (score <= 3) {
        bar.classList.add('medium');
        text.textContent = 'Medium strength';
        text.style.color = '#f59e0b';
    } else {
        bar.classList.add('strong');
        text.textContent = 'Strong password ✓';
        text.style.color = '#10b981';
    }
}

// Submit loading
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const pwd = document.getElementById('password').value;
    const confirm = document.getElementById('confirmPassword').value;
    if (pwd && confirm && pwd !== confirm) {
        e.preventDefault();
        alert('Passwords do not match');
        return;
    }
    const btn = document.getElementById('submitBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin 1s linear infinite;"></i> <span>Creating account...</span>';
    }
});

// Spin animation
const style = document.createElement('style');
style.textContent = '@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
document.head.appendChild(style);

// Clear error state on input
document.querySelectorAll('.input-shell input').forEach(inp => {
    inp.addEventListener('input', function() {
        this.closest('.input-shell')?.classList.remove('error');
    });
});
</script>

</body>
</html>
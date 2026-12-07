<?php
/**
 * Forgot Password — Send reset link via email
 */

require_once __DIR__ . '/../config/database.php';

// Already logged in? Redirect
if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Find user
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE email = ? 
              AND is_active = 1 
              AND (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00')
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // For security, don't reveal if email exists
        if (!$user) {
            // Still show success message (prevent email enumeration)
            $success = 'If an account exists with this email, a password reset link has been sent.';
        } else {
            try {
                // Delete old tokens for this user
                $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);

                // Generate new token
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $pdo->prepare("
                    INSERT INTO password_resets (user_id, email, token, expires_at, ip_address, user_agent)
                    VALUES (?, ?, ?, ?, ?, ?)
                ")->execute([
                    $user['id'],
                    $email,
                    $token,
                    $expiresAt,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
                ]);

                // Build reset link
                $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
                $resetLink = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/reset-password.php?token=' . $token;

                // Send email
                $sent = sendPasswordResetEmail($email, $user['full_name'], $resetLink);

                // Log
                logPasswordReset($email, $resetLink, $sent ? 'SENT' : 'FAILED');

                if ($sent) {
                    $success = 'Password reset link sent! Check your email inbox.';
                } else {
                    // If email fails, still show success (security) but log it
                    $success = 'If an account exists with this email, a password reset link has been sent.';
                    error_log("Password reset email failed for: $email | Link: $resetLink");
                }

                $email = ''; // Clear field

            } catch (Exception $e) {
                error_log("Password reset error: " . $e->getMessage());
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}

// ============================================================
// SEND PASSWORD RESET EMAIL
// ============================================================
function sendPasswordResetEmail($email, $name, $link) {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';

    if (!file_exists($autoloadPath)) {
        error_log("PHPMailer autoload not found");
        return false;
    }
    require_once $autoloadPath;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log("PHPMailer class not found");
        return false;
    }

    // SMTP Config
    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
    $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Work Portal';
    $siteName = defined('SITE_NAME') ? SITE_NAME : 'Work Portal';

    if (empty($smtpUser) || empty($smtpPass)) {
        error_log("SMTP credentials missing");
        return false;
    }

    // Build HTML Email
    $html = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f8fafc;font-family:Arial,sans-serif;'>
        <div style='max-width:600px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06);'>

            <div style='background:linear-gradient(135deg,#dc2626 0%,#ef4444 100%);padding:40px 30px;text-align:center;color:#fff;'>
                <div style='width:70px;height:70px;margin:0 auto 16px;background:rgba(255,255,255,0.15);border-radius:50%;line-height:70px;font-size:34px;text-align:center;'>🔐</div>
                <h1 style='margin:0;font-size:26px;font-weight:800;letter-spacing:-0.5px;'>Password Reset</h1>
                <p style='margin:8px 0 0;font-size:14px;opacity:0.9;'>Reset your " . htmlspecialchars($siteName) . " password</p>
            </div>

            <div style='padding:40px 30px;'>
                <p style='font-size:16px;color:#334155;margin:0 0 16px;'>Hi <strong style='color:#1B365D;'>" . htmlspecialchars($name) . "</strong>,</p>

                <p style='font-size:15px;color:#64748b;line-height:1.7;margin:0 0 24px;'>
                    We received a request to reset your password. Click the button below to create a new password:
                </p>

                <div style='text-align:center;margin:32px 0;'>
                    <a href='" . htmlspecialchars($link) . "' style='display:inline-block;background:linear-gradient(135deg,#dc2626 0%,#ef4444 100%);color:#ffffff;padding:16px 40px;border-radius:12px;text-decoration:none;font-weight:700;font-size:15px;box-shadow:0 8px 20px rgba(220,38,38,0.3);'>
                        🔐 Reset My Password
                    </a>
                </div>

                <div style='background:#fef3c7;border-left:4px solid #f59e0b;border-radius:8px;padding:14px 16px;margin:24px 0;'>
                    <p style='margin:0;font-size:13.5px;color:#78350f;line-height:1.6;'>
                        <strong>⏰ Important:</strong> This link is valid for <strong>1 hour</strong> only. After that, you'll need to request a new one.
                    </p>
                </div>

                <p style='font-size:13px;color:#94a3b8;margin:24px 0 8px;'>Or copy this link:</p>
                <div style='background:#f1f5f9;padding:12px;border-radius:8px;word-break:break-all;font-size:12px;color:#475569;font-family:Courier,monospace;'>
                    " . htmlspecialchars($link) . "
                </div>

                <hr style='border:none;border-top:1px solid #e2e8f0;margin:32px 0 24px;'>

                <div style='background:#fee2e2;border-radius:10px;padding:16px;'>
                    <p style='margin:0;font-size:13px;color:#991b1b;line-height:1.6;'>
                        <strong>🛡️ Didn't request this?</strong><br>
                        If you didn't request a password reset, please ignore this email. Your password will remain unchanged.
                    </p>
                </div>
            </div>

            <div style='background:#f8fafc;padding:20px 30px;text-align:center;border-top:1px solid #e2e8f0;'>
                <p style='margin:0;font-size:12px;color:#94a3b8;'>© " . date('Y') . " " . htmlspecialchars($siteName) . "</p>
            </div>
        </div>
    </body>
    </html>";

    $plainText = "Hi $name,\n\nReset your password:\n$link\n\nThis link expires in 1 hour.\n\nIf you didn't request this, ignore this email.\n\n- $siteName";

    // Send via PHPMailer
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

        $mail->SMTPDebug = 0;
        $mail->Debugoutput = function($str, $level) {
            error_log("PasswordResetMail [$level]: $str");
        };

        $mail->setFrom($smtpUser, $fromName);
        $mail->addAddress($email, $name);
        $mail->addReplyTo($smtpUser, $fromName);

        $mail->isHTML(true);
        $mail->Subject = '🔐 Reset Your Password — ' . $siteName;
        $mail->Body    = $html;
        $mail->AltBody = $plainText;

        $mail->send();
        return true;

    } catch (\Exception $e) {
        error_log("Password reset mail error: " . $mail->ErrorInfo);
        return false;
    }
}

// Log helper
function logPasswordReset($email, $link, $status) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    @file_put_contents(
        $logDir . '/password_resets.log',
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
<title>Forgot Password — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    font-family: 'Inter', sans-serif;
    padding: 20px;
    position: relative;
}
body::before, body::after {
    content: '';
    position: fixed;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,0.08), transparent);
    pointer-events: none;
}
body::before { width: 500px; height: 500px; top: -200px; right: -150px; }
body::after { width: 400px; height: 400px; bottom: -150px; left: -100px; }

.forgot-card {
    max-width: 440px;
    margin: auto;
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
    overflow: hidden;
    animation: fadeInUp 0.5s ease;
    position: relative;
    z-index: 1;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

.forgot-header {
    background: linear-gradient(135deg, #dc2626, #ef4444);
    color: #fff;
    padding: 40px 30px 32px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.forgot-header::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent);
    border-radius: 50%;
}
.forgot-header .icon-box {
    width: 72px;
    height: 72px;
    margin: 0 auto 16px;
    border-radius: 20px;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
    position: relative;
    z-index: 1;
}
.forgot-header h3 {
    color: #fff;
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 6px;
    position: relative;
    z-index: 1;
    letter-spacing: -0.5px;
}
.forgot-header p {
    opacity: 0.9;
    font-size: 13.5px;
    margin: 0;
    position: relative;
    z-index: 1;
}

.forgot-body { padding: 36px 30px; }

.form-label {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
    display: block;
}

.input-group {
    display: flex;
    align-items: stretch;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.2s;
    background: #fff;
}
.input-group:focus-within {
    border-color: #2563EB;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
}
.input-group-text {
    background: #f8fafc;
    border: none;
    padding: 0 14px;
    display: flex;
    align-items: center;
    color: #64748b;
    font-size: 15px;
}
.input-group .form-control {
    border: none;
    padding: 14px 12px;
    font-size: 14px;
    box-shadow: none !important;
    background: #fff;
    flex: 1;
    outline: none;
    color: #1e293b;
}
.input-group .form-control:focus { border: none; box-shadow: none; outline: none; }
.input-group .form-control::placeholder { color: #94a3b8; }

.btn-submit {
    background: linear-gradient(135deg, #dc2626, #ef4444);
    color: #fff;
    padding: 14px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 15px;
    border: none;
    width: 100%;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
}
.btn-submit:hover {
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(220,38,38,0.4);
}

.alert {
    border-radius: 12px;
    padding: 14px 16px;
    font-size: 13.5px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 20px;
    border: none;
}
.alert-danger { background: #fee2e2; color: #991b1b; }
.alert-success { background: #d1fae5; color: #065f46; }

.info-box {
    background: #f0f4ff;
    border-left: 4px solid #2563EB;
    border-radius: 8px;
    padding: 14px 16px;
    margin-bottom: 20px;
    font-size: 13px;
    color: #1e40af;
    line-height: 1.6;
}

.back-link {
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #f1f5f9;
}
.back-link a {
    font-size: 13.5px;
    color: #64748b;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.2s;
}
.back-link a:hover { color: #2563EB; }

.forgot-footer {
    padding: 20px 30px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    text-align: center;
    font-size: 12.5px;
    color: #64748b;
}
.forgot-footer a {
    color: #2563EB;
    text-decoration: none;
    font-weight: 700;
}

.back-home {
    position: fixed;
    top: 24px;
    left: 24px;
    color: #fff;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 10px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s;
    z-index: 100;
}
.back-home:hover { background: rgba(255,255,255,0.2); color: #fff; }

@media (max-width: 576px) {
    .forgot-header { padding: 32px 22px 24px; }
    .forgot-body { padding: 28px 22px; }
    .forgot-footer { padding: 16px 22px; }
    .back-home { top: 16px; left: 16px; padding: 8px 14px; font-size: 13px; }
    .forgot-header h3 { font-size: 22px; }
}
</style>
</head>
<body>

<a href="index.php" class="back-home">
    <i class="bi bi-arrow-left"></i> Back to Home
</a>

<div class="container">
    <div class="forgot-card">

        <!-- HEADER -->
        <div class="forgot-header">
            <div class="icon-box">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h3>Forgot Password?</h3>
            <p>We'll help you reset it</p>
        </div>

        <!-- BODY -->
        <div class="forgot-body">

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <div class="info-box">
                    <i class="bi bi-info-circle-fill"></i>
                    Enter your registered email address. We'll send you a link to reset your password.
                </div>

                <form method="POST" autocomplete="off">
                    <div class="mb-4">
                        <label class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="you@company.com"
                                   value="<?= htmlspecialchars($email) ?>" 
                                   required autofocus>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="bi bi-send-fill"></i> Send Reset Link
                    </button>
                </form>
            <?php endif; ?>

            <div class="back-link">
                <a href="login.php">
                    <i class="bi bi-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="forgot-footer">
            Don't have an account? 
            <a href="register.php">Create one</a>
        </div>
    </div>
</div>

</body>
</html>
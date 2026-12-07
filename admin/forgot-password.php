<?php
/**
 * Admin Forgot Password — Send OTP via Email
 * Only for super admin (sahilthakur4114@gmail.com)
 */

require_once __DIR__ . '/../config/bootstrap.php';

// Already logged in? Redirect
if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $email = strtolower(trim($_POST['email'] ?? ''));

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strtolower($email) !== strtolower(ADMIN_EMAIL)) {
        $error = 'Unauthorized email. Only super admin can reset password.';
    } else {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("
                SELECT * FROM users 
                WHERE email = ? 
                  AND is_active = 1 
                  AND (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00')
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Admin account not found.';
            } else {
                // Rate limiting — max 3 requests in last 10 minutes
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM admin_password_resets 
                    WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                ");
                $stmt->execute([$email]);
                $recentCount = (int)$stmt->fetchColumn();

                if ($recentCount >= 3) {
                    $error = 'Too many OTP requests. Please wait 10 minutes before trying again.';
                } else {
                    // Delete old OTPs for this email
                    $pdo->prepare("DELETE FROM admin_password_resets WHERE email = ?")->execute([$email]);

                    // Generate 6-digit OTP
                    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                    // Store OTP in database
                    $pdo->prepare("
                        INSERT INTO admin_password_resets 
                        (email, otp_code, expires_at, ip_address, user_agent)
                        VALUES (?, ?, ?, ?, ?)
                    ")->execute([
                        $email,
                        $otp,
                        $expiresAt,
                        $_SERVER['REMOTE_ADDR'] ?? null,
                        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
                    ]);

                    // Send OTP via email
                    $sent = sendAdminResetOTP($email, $user['full_name'], $otp);

                    if ($sent) {
                        // Set session for verify page
                        $_SESSION['admin_reset_email'] = $email;
                        $_SESSION['admin_reset_sent_at'] = time();
                        unset($_SESSION['admin_reset_dev_otp']);

                        set_flash('success', 'OTP sent to your email. Valid for 10 minutes.');
                        redirect(BASE_URL . '/admin/verify-reset-otp.php');
                    } else {
                        // DEV MODE fallback — show OTP on next page
                        if (defined('DEV_MODE') && DEV_MODE) {
                            $_SESSION['admin_reset_email'] = $email;
                            $_SESSION['admin_reset_sent_at'] = time();
                            $_SESSION['admin_reset_dev_otp'] = $otp;

                            set_flash('warning', 'Email sending failed — DEV MODE OTP shown on next page.');
                            redirect(BASE_URL . '/admin/verify-reset-otp.php');
                        } else {
                            $error = 'Failed to send OTP email. Please check SMTP settings.';
                        }
                    }
                }
            }
       } catch (Exception $e) {
    error_log("Forgot password error: " . $e->getMessage());
    if (defined('DEV_MODE') && DEV_MODE) {
        $error = 'Debug: ' . $e->getMessage();
    } else {
        $error = 'System error. Please try again.';
    }
}
    }
}

/**
 * Send OTP email via PHPMailer
 */
function sendAdminResetOTP($email, $name, $otp) {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        error_log("PHPMailer autoload not found");
        logAdminResetOTP($email, $otp, 'NO_AUTOLOAD');
        return false;
    }
    require_once $autoloadPath;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log("PHPMailer class not found");
        logAdminResetOTP($email, $otp, 'NO_CLASS');
        return false;
    }

    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
    $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Work Portal';
    $siteName = defined('SITE_NAME') ? SITE_NAME : 'Work Portal';

    if (empty($smtpUser) || empty($smtpPass)) {
        error_log("SMTP credentials not configured");
        logAdminResetOTP($email, $otp, 'NO_CREDS');
        return false;
    }

    // HTML Email Template
    $html = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f8fafc;font-family:Arial,sans-serif;'>
        <div style='max-width:560px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);'>

            <div style='background:linear-gradient(135deg,#dc2626 0%,#ef4444 100%);padding:36px 30px;text-align:center;color:#fff;'>
                <div style='width:64px;height:64px;margin:0 auto 16px;background:rgba(255,255,255,0.15);border-radius:50%;line-height:64px;font-size:30px;text-align:center;'>🔐</div>
                <h1 style='margin:0;font-size:24px;font-weight:800;letter-spacing:-0.5px;'>Password Reset OTP</h1>
                <p style='margin:6px 0 0;font-size:13.5px;opacity:0.9;'>" . htmlspecialchars($siteName) . " Admin Panel</p>
            </div>

            <div style='padding:36px 30px;'>
                <p style='font-size:15px;color:#334155;margin:0 0 20px;'>Hi <strong style='color:#1B365D;'>" . htmlspecialchars($name) . "</strong>,</p>

                <p style='font-size:14.5px;color:#64748b;line-height:1.7;margin:0 0 20px;'>
                    We received a request to reset your admin password. Use the OTP below to continue:
                </p>

                <div style='background:#fef2f2;border:2px dashed #dc2626;border-radius:12px;padding:24px;text-align:center;margin:24px 0;'>
                    <div style='font-size:11px;color:#991b1b;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:8px;'>Your OTP Code</div>
                    <div style='font-size:40px;font-weight:900;color:#dc2626;letter-spacing:12px;font-family:Courier,monospace;'>" . htmlspecialchars($otp) . "</div>
                </div>

                <div style='background:#fef3c7;border-left:4px solid #f59e0b;border-radius:8px;padding:14px 16px;margin:20px 0;'>
                    <p style='margin:0;font-size:13px;color:#78350f;line-height:1.6;'>
                        <strong>⏰ Expires in 10 minutes</strong><br>
                        OTP can be used only once.
                    </p>
                </div>

                <hr style='border:none;border-top:1px solid #e2e8f0;margin:24px 0;'>

                <div style='background:#fee2e2;border-radius:10px;padding:14px 16px;'>
                    <p style='margin:0;font-size:13px;color:#991b1b;line-height:1.6;'>
                        <strong>🛡️ Didn't request this?</strong><br>
                        Someone might be trying to access your account. Ignore this email and change your password immediately if concerned.
                    </p>
                </div>

                <p style='margin:24px 0 0;font-size:12px;color:#94a3b8;text-align:center;'>
                    " . date('d M Y, h:i A') . " • IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "
                </p>
            </div>

            <div style='background:#f8fafc;padding:18px 30px;text-align:center;border-top:1px solid #e2e8f0;'>
                <p style='margin:0;font-size:11.5px;color:#94a3b8;'>
                    © " . date('Y') . " " . htmlspecialchars($siteName) . " — This is an automated email, do not reply.
                </p>
            </div>
        </div>
    </body>
    </html>";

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

        $mail->setFrom($smtpUser, $fromName);
        $mail->addAddress($email, $name);
        $mail->addReplyTo($smtpUser, $fromName);

        $mail->isHTML(true);
        $mail->Subject = '🔐 Admin Password Reset OTP — ' . $siteName;
        $mail->Body    = $html;
        $mail->AltBody = "Your admin password reset OTP is: $otp (valid for 10 minutes)";

        $mail->send();
        logAdminResetOTP($email, $otp, 'SENT');
        return true;
    } catch (\Exception $e) {
        error_log("Admin reset OTP mail error: " . $mail->ErrorInfo);
        logAdminResetOTP($email, $otp, 'FAILED: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Log OTP for debugging/fallback
 */
function logAdminResetOTP($email, $otp, $status) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    @file_put_contents(
        $logDir . '/admin_reset_otp.log',
        date('Y-m-d H:i:s') . " | To: $email | OTP: $otp | Status: $status\n",
        FILE_APPEND
    );
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/forgot-password.css">
</head>
<body>

<div class="card">
    <div class="card-header">
        <div class="icon-box">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h3>Forgot Password?</h3>
        <p>We'll send an OTP to your email</p>
    </div>

    <div class="card-body">

        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= $f['type'] ?>">
                <i class="bi bi-info-circle-fill"></i>
                <span><?= htmlspecialchars($f['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <strong>🔐 Admin Password Reset</strong>
            Only the super admin email <code><?= htmlspecialchars(ADMIN_EMAIL) ?></code> can reset the password. A 6-digit OTP will be sent to this email for verification.
        </div>

        <form method="POST" autocomplete="off" id="forgotForm">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

            <div style="margin-bottom: 20px;">
                <label class="form-label">Admin Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                    <input type="email" 
                           name="email" 
                           placeholder="<?= htmlspecialchars(ADMIN_EMAIL) ?>"
                           value="<?= htmlspecialchars($email) ?>"
                           required 
                           autofocus>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="bi bi-send-fill"></i> Send Reset OTP
            </button>
        </form>

        <div class="back-link">
            <a href="login.php">
                <i class="bi bi-arrow-left"></i> Back to Login
            </a>
        </div>
    </div>

    <div class="card-footer">
        <i class="bi bi-shield-check"></i> 
        Authorized personnel only • OTP valid for 10 minutes
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/forgot-password.js"></script>

</body>
</html>
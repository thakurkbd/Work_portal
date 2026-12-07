<?php
/**
 * Admin — Verify Reset OTP
 * Step 2 of password reset flow
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$email = $_SESSION['admin_reset_email'] ?? '';
if (empty($email)) {
    set_flash('warning', 'Please enter your email first.');
    redirect(BASE_URL . '/admin/forgot-password.php');
}

// Session timeout (15 minutes)
$sentAt = $_SESSION['admin_reset_sent_at'] ?? 0;
if (time() - $sentAt > 900) {
    unset(
        $_SESSION['admin_reset_email'],
        $_SESSION['admin_reset_sent_at'],
        $_SESSION['admin_reset_dev_otp']
    );
    set_flash('warning', 'Session expired. Please request a new OTP.');
    redirect(BASE_URL . '/admin/forgot-password.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    // ============================================================
    // RESEND OTP
    // ============================================================
    if (isset($_POST['resend'])) {
        try {
            $pdo->prepare("DELETE FROM admin_password_resets WHERE email = ?")->execute([$email]);

            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            $pdo->prepare("
                INSERT INTO admin_password_resets (email, otp_code, expires_at, ip_address)
                VALUES (?, ?, ?, ?)
            ")->execute([$email, $otp, $expiresAt, $_SERVER['REMOTE_ADDR'] ?? null]);

            $stmt = $pdo->prepare("SELECT full_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $name = $stmt->fetchColumn() ?: 'Admin';

            $sent = sendResendOTP($email, $name, $otp);

            if ($sent) {
                $_SESSION['admin_reset_sent_at'] = time();
                unset($_SESSION['admin_reset_dev_otp']);
                set_flash('success', 'New OTP sent to your email.');
            } else {
                if (defined('DEV_MODE') && DEV_MODE) {
                    $_SESSION['admin_reset_dev_otp'] = $otp;
                    $_SESSION['admin_reset_sent_at'] = time();
                    set_flash('warning', 'Email failed — DEV MODE OTP shown below.');
                } else {
                    set_flash('danger', 'Failed to send OTP. Please try again.');
                }
            }
            redirect(BASE_URL . '/admin/verify-reset-otp.php');
        } catch (Exception $e) {
            error_log("Resend OTP error: " . $e->getMessage());
            $error = 'System error. Please try again.';
        }
    }
    // ============================================================
    // VERIFY OTP
    // ============================================================
    else {
        $otp = trim($_POST['otp'] ?? '');

        if (strlen($otp) !== 6 || !ctype_digit($otp)) {
            $error = 'Please enter a valid 6-digit OTP.';
        } else {
            try {
                // PHP time to avoid timezone mismatch
                $phpNow = date('Y-m-d H:i:s');

                $stmt = $pdo->prepare("
                    SELECT * FROM admin_password_resets 
                    WHERE email = ? 
                      AND otp_code = ? 
                      AND is_used = 0 
                      AND expires_at > ?
                    ORDER BY id DESC 
                    LIMIT 1
                ");
                $stmt->execute([$email, $otp, $phpNow]);
                $record = $stmt->fetch();

                if (!$record) {
                    // Increment failed attempts
                    $pdo->prepare("UPDATE admin_password_resets SET attempts = attempts + 1 WHERE email = ?")
                        ->execute([$email]);
                    $error = 'Invalid or expired OTP. Please try again.';
                } else {
                    // Generate reset token
                    $token = bin2hex(random_bytes(32));
                    $pdo->prepare("
                        UPDATE admin_password_resets 
                        SET is_verified = 1, 
                            verified_at = NOW(), 
                            reset_token = ? 
                        WHERE id = ?
                    ")->execute([$token, $record['id']]);

                    $_SESSION['admin_reset_token'] = $token;
                    unset($_SESSION['admin_reset_dev_otp']);

                    set_flash('success', 'OTP verified! Now set your new password.');
                    redirect(BASE_URL . '/admin/reset-password.php');
                }
            } catch (Exception $e) {
                error_log("OTP verify error: " . $e->getMessage());
                if (defined('DEV_MODE') && DEV_MODE) {
                    $error = 'Debug: ' . $e->getMessage();
                } else {
                    $error = 'System error. Please try again.';
                }
            }
        }
    }
}

/**
 * Resend OTP via PHPMailer
 */
function sendResendOTP($email, $name, $otp) {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoloadPath)) return false;
    require_once $autoloadPath;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) return false;

    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
    $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Work Portal';
    $siteName = defined('SITE_NAME') ? SITE_NAME : 'Work Portal';

    if (empty($smtpUser) || empty($smtpPass)) return false;

    $html = "
    <!DOCTYPE html>
    <html><head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f8fafc;font-family:Arial,sans-serif;'>
        <div style='max-width:560px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);'>
            <div style='background:linear-gradient(135deg,#dc2626 0%,#ef4444 100%);padding:36px 30px;text-align:center;color:#fff;'>
                <h1 style='margin:0;font-size:24px;font-weight:800;'>🔐 New OTP</h1>
                <p style='margin:6px 0 0;font-size:13.5px;opacity:0.9;'>" . htmlspecialchars($siteName) . " Admin Panel</p>
            </div>
            <div style='padding:36px 30px;'>
                <p style='font-size:15px;color:#334155;margin:0 0 20px;'>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
                <p style='font-size:14.5px;color:#64748b;line-height:1.7;margin:0 0 20px;'>
                    Here's your new OTP:
                </p>
                <div style='background:#fef2f2;border:2px dashed #dc2626;border-radius:12px;padding:24px;text-align:center;margin:24px 0;'>
                    <div style='font-size:11px;color:#991b1b;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:8px;'>New OTP Code</div>
                    <div style='font-size:40px;font-weight:900;color:#dc2626;letter-spacing:12px;font-family:Courier,monospace;'>" . htmlspecialchars($otp) . "</div>
                </div>
                <div style='background:#fef3c7;border-left:4px solid #f59e0b;border-radius:8px;padding:14px 16px;margin:20px 0;'>
                    <p style='margin:0;font-size:13px;color:#78350f;line-height:1.6;'>
                        <strong>⏰ Expires in 10 minutes</strong><br>
                        OTP can be used only once.
                    </p>
                </div>
            </div>
            <div style='background:#f8fafc;padding:18px 30px;text-align:center;border-top:1px solid #e2e8f0;'>
                <p style='margin:0;font-size:11.5px;color:#94a3b8;'>© " . date('Y') . " " . htmlspecialchars($siteName) . "</p>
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
        $mail->isHTML(true);
        $mail->Subject = '🔐 Your New Admin Reset OTP — ' . $siteName;
        $mail->Body    = $html;
        $mail->AltBody = "Your new OTP: $otp (valid for 10 minutes)";

        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log("Resend OTP mail error: " . $e->getMessage());
        return false;
    }
}

// Fetch latest OTP for DEV MODE display
$latestOtp = null;
if (defined('DEV_MODE') && DEV_MODE) {
    try {
        $stmt = $pdo->prepare("
            SELECT otp_code FROM admin_password_resets 
            WHERE email = ? AND is_used = 0 AND expires_at > NOW()
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$email]);
        $latestOtp = $stmt->fetchColumn();
    } catch (Exception $e) {}
}

$devOtp = $_SESSION['admin_reset_dev_otp'] ?? $latestOtp;
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify OTP — Admin Reset</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/verify-reset-otp.css">
</head>
<body>

<div class="card">
    <div class="card-header">
        <div class="icon-box">
            <i class="bi bi-shield-check"></i>
        </div>
        <h3>Verify OTP</h3>
        <p>Sent to <?= htmlspecialchars($email) ?></p>
    </div>

    <div class="card-body">

        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= $f['type'] ?>">
                <i class="bi bi-<?= $f['type'] === 'success' ? 'check-circle-fill' : 'info-circle-fill' ?>"></i>
                <span><?= htmlspecialchars($f['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($devOtp && defined('DEV_MODE') && DEV_MODE): ?>
            <div class="dev-otp-box">
                <div class="label">🔧 DEV MODE — OTP</div>
                <div class="otp"><?= htmlspecialchars($devOtp) ?></div>
                <div class="hint">Use this OTP to continue</div>
            </div>
        <?php endif; ?>

        <div class="info-row">
            A 6-digit OTP has been sent to<br>
            <strong><?= htmlspecialchars($email) ?></strong><br>
            <small style="font-size: 12px;">Check your inbox (and spam folder)</small>
        </div>

        <form method="POST" autocomplete="off" id="otpForm">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

            <input type="text" 
                   name="otp" 
                   class="otp-input" 
                   maxlength="6" 
                   pattern="\d{6}"
                   inputmode="numeric"
                   placeholder="000000" 
                   required 
                   autofocus
                   value="<?= htmlspecialchars($_POST['otp'] ?? '') ?>">

            <button type="submit" class="btn-submit" id="verifyBtn">
                <i class="bi bi-check-circle-fill"></i> Verify OTP
            </button>
        </form>

        <div class="action-row">
            <form method="POST" style="display:inline; margin: 0;">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <button type="submit" name="resend" value="1" onclick="return confirm('Resend new OTP?');">
                    <i class="bi bi-arrow-clockwise"></i> Resend OTP
                </button>
            </form>
            <a href="forgot-password.php">
                <i class="bi bi-arrow-left"></i> Change Email
            </a>
        </div>
    </div>

    <div class="card-footer">
        <i class="bi bi-clock-history"></i> OTP valid for 10 minutes
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/verify-reset-otp.js"></script>

</body>
</html>
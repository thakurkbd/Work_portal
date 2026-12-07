<?php
/**
 * Resend Email Verification
 */

require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $success = 'If this email exists in our system, a verification link has been sent.';
        } elseif ($user['is_email_verified']) {
            $error = 'This email is already verified. You can <a href="login.php" style="color:#7f1d1d;font-weight:700;">login now</a>.';
        } else {
            // Generate new token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $pdo->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$user['id']]);
            $pdo->prepare("INSERT INTO email_verifications (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)")
                ->execute([$user['id'], $email, $token, $expiresAt]);

            $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
            $verifyLink = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/verify-email.php?token=' . $token;

            // Send email
            require_once __DIR__ . '/register.php'; // can't — already includes
            // Simplified inline email send
            $autoloadPath = __DIR__ . '/../vendor/autoload.php';
            $sent = false;
            if (file_exists($autoloadPath)) {
                require_once $autoloadPath;
                if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                    try {
                        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host = SMTP_HOST;
                        $mail->SMTPAuth = true;
                        $mail->Username = SMTP_USER;
                        $mail->Password = SMTP_PASS;
                        $mail->SMTPSecure = 'tls';
                        $mail->Port = SMTP_PORT;
                        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
                        $mail->addAddress($email, $user['full_name']);
                        $mail->isHTML(true);
                        $mail->Subject = 'Verify Your Email — Work Portal';
                        $mail->Body = "
                            <div style='font-family:Arial;max-width:600px;margin:auto;padding:20px;background:#f8fafc;border-radius:12px;'>
                                <div style='background:linear-gradient(135deg,#1B365D,#2563EB);padding:30px;border-radius:12px 12px 0 0;text-align:center;color:#fff;'>
                                    <h1 style='margin:0;'>Verify Your Email</h1>
                                </div>
                                <div style='background:#fff;padding:32px;border-radius:0 0 12px 12px;'>
                                    <p>Hi <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
                                    <p>Click below to verify:</p>
                                    <div style='text-align:center;margin:32px 0;'>
                                        <a href='$verifyLink' style='background:linear-gradient(135deg,#1B365D,#2563EB);color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block;'>✓ Verify Email</a>
                                    </div>
                                    <p style='font-size:12px;color:#64748b;word-break:break-all;'>Or copy: $verifyLink</p>
                                </div>
                            </div>";
                        $mail->send();
                        $sent = true;
                    } catch (Exception $e) { error_log($e->getMessage()); }
                }
            }
            $success = $sent 
                ? 'Verification email sent! Check your inbox.' 
                : 'Verification link generated. Please contact support.';
            $email = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resend Verification — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #0f2444, #2563EB); min-height: 100vh; display: flex; align-items: center; padding: 20px; font-family: 'Inter', sans-serif; }
.card { max-width: 440px; margin: auto; background: #fff; border-radius: 24px; box-shadow: 0 30px 60px rgba(0,0,0,0.35); overflow: hidden; }
.card-header { background: linear-gradient(135deg, #f59e0b, #f97316); color: #fff; padding: 40px 30px 32px; text-align: center; }
.card-header .icon { width: 72px; height: 72px; margin: 0 auto 16px; border-radius: 20px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 34px; }
.card-header h3 { color: #fff; font-size: 24px; font-weight: 800; margin-bottom: 6px; }
.card-header p { opacity: 0.9; font-size: 13.5px; margin: 0; }
.card-body { padding: 36px 30px; }
.form-label { font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
.input-wrap { display: flex; align-items: stretch; border: 1.5px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
.input-wrap:focus-within { border-color: #2563EB; box-shadow: 0 0 0 4px rgba(37,99,235,0.12); }
.input-wrap .ic { background: #f8fafc; padding: 0 14px; display: flex; align-items: center; color: #64748b; }
.input-wrap input { flex: 1; border: none; padding: 14px 12px; font-size: 14px; outline: none; }
.btn { background: linear-gradient(135deg, #f59e0b, #f97316); color: #fff; padding: 14px; border-radius: 12px; font-weight: 700; font-size: 15px; border: none; width: 100%; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(245,158,11,0.4); }
.alert { border-radius: 12px; padding: 14px 16px; font-size: 13.5px; display: flex; align-items: flex-start; gap: 10px; margin-bottom: 20px; }
.alert-danger { background: #fee2e2; color: #991b1b; }
.alert-success { background: #d1fae5; color: #065f46; }
.back { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #f1f5f9; }
.back a { font-size: 13.5px; color: #64748b; text-decoration: none; font-weight: 600; }
.back a:hover { color: #2563EB; }
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header">
            <div class="icon"><i class="bi bi-envelope-paper-fill"></i></div>
            <h3>Resend Verification</h3>
            <p>Enter your email to get a new link</p>
        </div>
        <div class="card-body">
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <span><?= htmlspecialchars($success) ?></span></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <span><?= $error ?></span></div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <form method="POST">
                    <div style="margin-bottom: 24px;">
                        <label class="form-label">Email Address</label>
                        <div class="input-wrap">
                            <span class="ic"><i class="bi bi-envelope-fill"></i></span>
                            <input type="email" name="email" placeholder="you@company.com" value="<?= htmlspecialchars($email) ?>" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn">
                        <i class="bi bi-send-fill"></i> Send Verification Email
                    </button>
                </form>
            <?php endif; ?>

            <div class="back">
                <a href="login.php"><i class="bi bi-arrow-left"></i> Back to Login</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
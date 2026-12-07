<?php
require_once __DIR__ . '/../config/database.php';

$data = $_SESSION['register_success'] ?? null;
if (!$data) {
    header('Location: register.php');
    exit;
}
unset($_SESSION['register_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registration Successful — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    padding: 40px 20px;
    font-family: 'Inter', sans-serif;
}
.success-card {
    max-width: 560px;
    margin: auto;
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
    padding: 48px 40px;
    text-align: center;
    animation: pop 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes pop {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}
.success-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 50px;
    color: #059669;
    animation: bounce 1s ease infinite alternate;
}
@keyframes bounce { to { transform: translateY(-8px); } }

.success-card h1 { font-size: 28px; font-weight: 800; color: #1B365D; margin-bottom: 12px; }
.success-card > p { font-size: 15px; color: #64748b; line-height: 1.7; margin-bottom: 28px; }

.info-box {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 28px;
    text-align: left;
}
.info-box .row-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    font-size: 14px;
    border-bottom: 1px solid #dbeafe;
}
.info-box .row-item:last-child { border-bottom: none; }
.info-box .label { color: #1e40af; }
.info-box .value { font-weight: 700; color: #1B365D; }

.next-steps {
    text-align: left;
    background: #f8fafc;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 28px;
}
.next-steps h4 {
    font-size: 13px;
    font-weight: 700;
    color: #1B365D;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 14px;
}
.step-item {
    display: flex;
    gap: 12px;
    padding: 8px 0;
    font-size: 13.5px;
    color: #334155;
    align-items: flex-start;
}
.step-num {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #dbeafe;
    color: #1e40af;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    flex-shrink: 0;
}

.btn-primary-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 28px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-primary-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(37,99,235,0.4);
    color: #fff;
}
.btn-secondary-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 28px;
    background: #f1f5f9;
    color: #334155;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-secondary-action:hover { background: #e2e8f0; color: #1e293b; }

.dev-link-box {
    background: #fef3c7;
    border: 2px dashed #f59e0b;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 24px;
    text-align: left;
}
.dev-link-box strong { color: #92400e; display: block; margin-bottom: 8px; font-size: 13px; }
.dev-link-box code {
    background: #fff;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 11px;
    word-break: break-all;
    display: block;
    color: #78350f;
    font-family: Courier, monospace;
}
</style>
</head>
<body>
<div class="container">
    <div class="success-card">
        <div class="success-icon">
            <i class="bi bi-envelope-check-fill"></i>
        </div>

        <h1>Registration Successful! 🎉</h1>
        <p>
            Thank you, <strong><?= htmlspecialchars($data['name']) ?></strong>!<br>
            <?php if (!empty($data['email_sent'])): ?>
                We've sent a verification link to your email.
            <?php else: ?>
                We couldn't send the email. Please use the link below.
            <?php endif; ?>
        </p>

        <div class="info-box">
            <div class="row-item">
                <span class="label">Employee Code</span>
                <span class="value"><?= htmlspecialchars($data['code']) ?></span>
            </div>
            <div class="row-item">
                <span class="label">Email</span>
                <span class="value"><?= htmlspecialchars($data['email']) ?></span>
            </div>
        </div>

        <?php if (empty($data['email_sent']) && !empty($data['verify_link'])): ?>
            <div class="dev-link-box">
                <strong>⚠️ Email delivery failed</strong>
                <p style="font-size: 12px; color: #78350f; margin-bottom: 8px;">Use this link to verify manually:</p>
                <code><?= htmlspecialchars($data['verify_link']) ?></code>
                <a href="<?= htmlspecialchars($data['verify_link']) ?>" 
                   style="display: block; margin-top: 10px; background: #f59e0b; color: #fff; padding: 10px; text-align: center; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13px;">
                    <i class="bi bi-check-circle"></i> Click to Verify Email
                </a>
            </div>
        <?php endif; ?>

        <div class="next-steps">
            <h4>Next Steps</h4>
            <div class="step-item">
                <div class="step-num">1</div>
                <div>Check your email inbox (and spam folder)</div>
            </div>
            <div class="step-item">
                <div class="step-num">2</div>
                <div>Click the verification link in the email</div>
            </div>
            <div class="step-item">
                <div class="step-num">3</div>
                <div>Login with your email and password</div>
            </div>
        </div>

        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="login.php" class="btn-primary-action">
                <i class="bi bi-box-arrow-in-right"></i> Go to Login
            </a>
            <a href="resend-verification.php" class="btn-secondary-action">
                <i class="bi bi-arrow-clockwise"></i> Resend Email
            </a>
        </div>
    </div>
</div>
</body>
</html>
<?php
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? '');
$email = trim($_GET['email'] ?? '');
$success = false;
$message = '';

if ($token) {
    // Unsubscribe by token
    $stmt = $pdo->prepare("SELECT * FROM job_alerts WHERE verify_token = ?");
    $stmt->execute([$token]);
    $alert = $stmt->fetch();

    if ($alert) {
        $pdo->prepare("UPDATE job_alerts SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?")
            ->execute([$alert['id']]);
        $success = true;
        $message = 'You have been successfully unsubscribed from job alerts.';
        $email = $alert['email'];
    } else {
        $message = 'Invalid or expired unsubscribe link.';
    }
} elseif ($email) {
    // Direct unsubscribe by email
    $stmt = $pdo->prepare("SELECT id FROM job_alerts WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $pdo->prepare("UPDATE job_alerts SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE email = ?")
            ->execute([$email]);
        $success = true;
        $message = 'You have been successfully unsubscribed.';
    } else {
        $message = 'Email not found in our subscription list.';
    }
} else {
    $message = 'Invalid unsubscribe request.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Unsubscribe — Job Alerts</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    font-family: 'Inter', sans-serif;
}
.unsub-card {
    background: #fff;
    border-radius: 24px;
    padding: 48px 40px;
    max-width: 500px;
    text-align: center;
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
    animation: fadeInUp 0.5s ease;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
.unsub-icon {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    margin: 0 auto 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 50px;
    <?= $success ? 'background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #059669;' : 'background: linear-gradient(135deg, #fee2e2, #fecaca); color: #dc2626;' ?>
}
h1 { font-size: 26px; font-weight: 800; color: #1B365D; margin-bottom: 12px; }
p { font-size: 15px; color: #64748b; line-height: 1.7; margin-bottom: 28px; }
.btn-home {
    display: inline-flex;
    align-items: center;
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
.btn-home:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(37,99,235,0.4); color: #fff; }
.email-info { background: #f8fafc; padding: 12px; border-radius: 10px; font-size: 13.5px; color: #64748b; margin-bottom: 20px; }
</style>
</head>
<body>
<div class="unsub-card">
    <div class="unsub-icon">
        <i class="bi bi-<?= $success ? 'check-lg' : 'x-lg' ?>"></i>
    </div>
    <h1><?= $success ? 'Unsubscribed' : 'Unable to Unsubscribe' ?></h1>
    <p><?= htmlspecialchars($message) ?></p>
    <?php if ($email): ?>
        <div class="email-info"><?= htmlspecialchars($email) ?></div>
    <?php endif; ?>
    <a href="index.php" class="btn-home">
        <i class="bi bi-house"></i> Back to Homepage
    </a>
</div>
</body>
</html>
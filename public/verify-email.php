<?php
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? '');
$success = false;
$message = '';
$user = null;

if (empty($token)) {
    $message = 'Invalid verification link.';
} else {
    try {
        // Find token
        $stmt = $pdo->prepare("
            SELECT ev.*, u.full_name, u.email 
            FROM email_verifications ev
            JOIN users u ON ev.user_id = u.id
            WHERE ev.token = ? AND ev.is_used = 0 AND ev.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $verification = $stmt->fetch();

        if (!$verification) {
            $message = 'Invalid or expired verification link. Please register again or contact support.';
        } else {
            // Mark as verified
            $pdo->beginTransaction();

            $pdo->prepare("UPDATE users SET is_email_verified = 1, email_verified_at = NOW() WHERE id = ?")
                ->execute([$verification['user_id']]);

            $pdo->prepare("UPDATE email_verifications SET is_used = 1 WHERE id = ?")
                ->execute([$verification['id']]);

            $pdo->commit();

            $success = true;
            $user = [
                'name' => $verification['full_name'],
                'email' => $verification['email']
            ];
        }
    } catch (Exception $e) {
        $message = 'Verification failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $success ? 'Email Verified' : 'Verification Failed' ?> — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, <?= $success ? '#065f46 0%, #10b981' : '#7f1d1d 0%, #dc2626' ?> 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    padding: 40px 20px;
    font-family: 'Inter', sans-serif;
}
.verify-card {
    max-width: 500px;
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
.verify-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 50px;
    <?php if ($success): ?>
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #059669;
    <?php else: ?>
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #dc2626;
    <?php endif; ?>
}
.verify-card h1 {
    font-size: 26px;
    font-weight: 800;
    color: #1B365D;
    margin-bottom: 12px;
}
.verify-card p {
    font-size: 15px;
    color: #64748b;
    line-height: 1.7;
    margin-bottom: 28px;
}
.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 32px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(37,99,235,0.4);
    color: #fff;
}
</style>
</head>
<body>
<div class="container">
    <div class="verify-card">
        <div class="verify-icon">
            <i class="bi bi-<?= $success ? 'check-lg' : 'x-lg' ?>"></i>
        </div>

        <?php if ($success): ?>
            <h1>Email Verified! ✅</h1>
            <p>
                Great news, <strong><?= htmlspecialchars($user['name']) ?></strong>!<br>
                Your email <strong><?= htmlspecialchars($user['email']) ?></strong> has been verified.
                You can now login to your account.
            </p>
            <a href="login.php" class="btn-action">
                <i class="bi bi-box-arrow-in-right"></i> Login Now
            </a>
        <?php else: ?>
            <h1>Verification Failed</h1>
            <p><?= htmlspecialchars($message) ?></p>
            <a href="register.php" class="btn-action">
                <i class="bi bi-arrow-clockwise"></i> Register Again
            </a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
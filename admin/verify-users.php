<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');

$success = '';
$error = '';

// Verify single user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify') {
    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId) {
        $pdo->prepare("UPDATE users SET is_email_verified = 1, email_verified_at = NOW() WHERE id = ?")
            ->execute([$userId]);
        $success = 'User verified successfully!';
    }
}

// Resend verification email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend') {
    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate new token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $pdo->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$userId]);
            $pdo->prepare("INSERT INTO email_verifications (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)")
                ->execute([$userId, $user['email'], $token, $expiresAt]);

            $verifyLink = 'http://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/verify-email.php?token=' . $token;

            // Send email
            $sent = sendVerificationEmailTo($user['email'], $user['full_name'], $verifyLink);

            if ($sent) {
                $success = "Verification email resent to {$user['email']}";
            } else {
                $error = "Failed to send email. Link: $verifyLink";
            }
        }
    }
}

// Bulk verify all unverified
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_verify') {
    $pdo->query("UPDATE users SET is_email_verified = 1, email_verified_at = NOW() WHERE is_email_verified = 0");
    $success = 'All unverified users have been verified!';
}

// Get unverified users
$unverified = $pdo->query("
    SELECT u.*, r.display_name AS role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.is_email_verified = 0 AND u.deleted_at IS NULL
    ORDER BY u.created_at DESC
")->fetchAll();

// Get all users count
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn();
$verifiedCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_email_verified = 1 AND deleted_at IS NULL")->fetchColumn();

include __DIR__ . '/../includes/header.php';

function sendVerificationEmailTo($email, $name, $link) {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoloadPath)) return false;
    require_once $autoloadPath;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) return false;

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = defined('SMTP_USER') ? SMTP_USER : '';
        $mail->Password = defined('SMTP_PASS') ? SMTP_PASS : '';
        $mail->SMTPSecure = 'tls';
        $mail->Port = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(defined('SMTP_USER') ? SMTP_USER : 'noreply@workportal.local', 'Work Portal');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Email — Work Portal';
        $mail->Body = "
            <div style='font-family:Arial;max-width:600px;margin:auto;padding:20px;background:#f8fafc;border-radius:12px;'>
                <div style='background:linear-gradient(135deg,#1B365D,#2563EB);padding:30px;border-radius:12px 12px 0 0;text-align:center;color:#fff;'>
                    <h1 style='margin:0;'>Verify Your Email</h1>
                </div>
                <div style='background:#fff;padding:32px;border-radius:0 0 12px 12px;'>
                    <p>Hi <strong>" . htmlspecialchars($name) . "</strong>,</p>
                    <p>Please verify your email by clicking the button below:</p>
                    <div style='text-align:center;margin:32px 0;'>
                        <a href='" . $link . "' style='background:linear-gradient(135deg,#1B365D,#2563EB);color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block;'>
                            ✓ Verify Email
                        </a>
                    </div>
                    <p style='font-size:12px;color:#64748b;word-break:break-all;'>Or copy: $link</p>
                    <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0;'>
                    <p style='font-size:12px;color:#94a3b8;'>This link expires in 24 hours.</p>
                </div>
            </div>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Verification email: " . $e->getMessage());
        return false;
    }
}
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Email Verification</h1>
            <p>Verify users whose emails are pending verification</p>
        </div>
        <?php if (!empty($unverified)): ?>
            <form method="POST" onsubmit="return confirm('Verify ALL unverified users? This bypasses email verification.');">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="bulk_verify">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check2-all"></i> Verify All (<?= count($unverified) ?>)
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Total Users</div>
            <div class="stat-value"><?= $totalUsers ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Verified</div>
            <div class="stat-value"><?= $verifiedCount ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= count($unverified) ?></div>
        </div>
    </div>

    <!-- Unverified Users -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-hourglass-split"></i> Pending Verification (<?= count($unverified) ?>)
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($unverified)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-check-circle" style="font-size: 48px; color: #10b981; display: block; margin-bottom: 12px;"></i>
                    <h5 style="color: #1e293b;">All Users Verified!</h5>
                    <p>No pending verifications.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registered</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($unverified as $u): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #2563EB, #8b5cf6); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600;"><?= e($u['full_name']) ?></div>
                                            <?php if ($u['employee_code']): ?>
                                                <small class="text-muted"><?= e($u['employee_code']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($u['email']) ?></td>
                                <td>
                                    <span class="badge-soft badge-blue"><?= e($u['role_name'] ?? 'Employee') ?></span>
                                </td>
                                <td><small><?= date('d M Y', strtotime($u['created_at'])) ?></small></td>
                                <td class="text-end">
                                    <form method="POST" style="display: inline;">
                                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="resend">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light" title="Resend Email">
                                            <i class="bi bi-envelope"></i> Resend
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="verify">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success" 
                                                onclick="return confirm('Verify this user manually?');">
                                            <i class="bi bi-check"></i> Verify
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Instructions -->
    <div class="card mt-3">
        <div class="card-body">
            <h5 class="card-title mb-3"><i class="bi bi-info-circle"></i> How it works</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 24px; margin-bottom: 8px;">📧</div>
                        <div style="font-weight: 700; color: #1B365D; margin-bottom: 4px;">Resend Email</div>
                        <div style="font-size: 13px; color: #64748b;">Sends a fresh verification link to the user's email (24 hours valid)</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 24px; margin-bottom: 8px;">✅</div>
                        <div style="font-weight: 700; color: #1B365D; margin-bottom: 4px;">Manual Verify</div>
                        <div style="font-size: 13px; color: #64748b;">Instantly verifies the user without email (useful for testing)</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 24px; margin-bottom: 8px;">⚡</div>
                        <div style="font-weight: 700; color: #1B365D; margin-bottom: 4px;">Verify All</div>
                        <div style="font-size: 13px; color: #64748b;">Verifies ALL pending users at once (skip verification for all)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
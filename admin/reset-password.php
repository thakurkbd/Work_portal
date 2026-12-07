<?php
/**
 * Admin — Reset Password (after OTP verification)
 * Requires: valid session token from verify-reset-otp.php
 */

require_once __DIR__ . '/../config/bootstrap.php';

// Already logged in? Redirect
if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$email = $_SESSION['admin_reset_email'] ?? '';
$token = $_SESSION['admin_reset_token'] ?? '';

// Session must have both email and token
if (empty($email) || empty($token)) {
    set_flash('warning', 'Please start over with the forgot password flow.');
    redirect(BASE_URL . '/admin/forgot-password.php');
}

// ============================================================
// VALIDATE TOKEN
// ============================================================
$record = null;
try {
    $stmt = $pdo->prepare("
        SELECT * FROM admin_password_resets 
        WHERE email = ? 
          AND reset_token = ? 
          AND is_verified = 1 
          AND is_used = 0 
          AND verified_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $stmt->execute([$email, $token]);
    $record = $stmt->fetch();

    if (!$record) {
        // Session expired
        unset(
            $_SESSION['admin_reset_email'],
            $_SESSION['admin_reset_token'],
            $_SESSION['admin_reset_sent_at'],
            $_SESSION['admin_reset_dev_otp']
        );
        set_flash('danger', 'Your reset session has expired. Please request a new OTP.');
        redirect(BASE_URL . '/admin/forgot-password.php');
    }
} catch (Exception $e) {
    error_log("Reset password validation error: " . $e->getMessage());
    set_flash('danger', 'System error. Please try again.');
    redirect(BASE_URL . '/admin/forgot-password.php');
}

// ============================================================
// HANDLE PASSWORD UPDATE
// ============================================================
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain an uppercase letter (A-Z)';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain a lowercase letter (a-z)';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain a number (0-9)';
    }

    if (empty($confirm)) {
        $errors[] = 'Please confirm your password';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match';
    }

    // Update password
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Update user password
            $stmt = $pdo->prepare("
                UPDATE users 
                SET password_hash = ?, 
                    password_changed_at = NOW(),
                    failed_login_attempts = 0,
                    locked_until = NULL
                WHERE email = ?
            ");
            $stmt->execute([$hash, $email]);

            // Mark token as used
            $pdo->prepare("
                UPDATE admin_password_resets 
                SET is_used = 1, used_at = NOW() 
                WHERE id = ?
            ")->execute([$record['id']]);

            // Log the reset
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $uid = $stmt->fetchColumn();

                if ($uid) {
                    $pdo->prepare("
                        INSERT INTO login_logs (user_id, email, status, ip_address, user_agent) 
                        VALUES (?,?,?,?,?)
                    ")->execute([
                        $uid,
                        $email,
                        'password_reset',
                        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
                    ]);
                }

                if (function_exists('log_audit')) {
                    log_audit('update', 'auth', 'user', $uid, null, null, 'Admin password reset via OTP');
                }
            } catch (Exception $e) {
                error_log("Password reset log error: " . $e->getMessage());
            }

            $pdo->commit();

            // Clear reset session
            unset(
                $_SESSION['admin_reset_email'],
                $_SESSION['admin_reset_token'],
                $_SESSION['admin_reset_sent_at'],
                $_SESSION['admin_reset_dev_otp']
            );

            $success = true;

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Password reset error: " . $e->getMessage());
            $errors[] = 'Failed to update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $success ? 'Password Reset Successful' : 'Reset Password' ?> — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/reset-password.css">
</head>
<body>

<div class="card">
    <div class="card-header">
        <div class="icon-box">
            <i class="bi bi-<?= $success ? 'shield-check' : 'key-fill' ?>"></i>
        </div>
        <h3><?= $success ? 'Success!' : 'Set New Password' ?></h3>
        <p>
            <?= $success 
                ? 'Your password has been updated' 
                : 'For ' . htmlspecialchars($email) ?>
        </p>
    </div>

    <div class="card-body">

        <?php if ($success): ?>
            <!-- SUCCESS STATE -->
            <div class="success-wrap">
                <div class="success-icon">
                    <i class="bi bi-check-lg"></i>
                </div>
                <div class="success-title">Password Reset! 🎉</div>
                <div class="success-text">
                    Your admin password has been changed successfully.<br>
                    You can now login with your new password.
                </div>
                <a href="login.php" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i> Go to Login
                </a>
            </div>

        <?php else: ?>
            <!-- RESET FORM -->

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        <strong>Please fix the following:</strong>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <strong>🔐 Password Requirements</strong>
                <ul>
                    <li>Minimum 8 characters</li>
                    <li>At least one uppercase letter (A-Z)</li>
                    <li>At least one lowercase letter (a-z)</li>
                    <li>At least one number (0-9)</li>
                </ul>
            </div>

            <form method="POST" autocomplete="off" id="resetForm">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                <!-- New Password -->
                <div style="margin-bottom: 20px;">
                    <label class="form-label">New Password</label>
                    <div class="input-wrap">
                        <span class="icon"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" 
                               name="password" 
                               id="password" 
                               placeholder="Enter new password" 
                               required 
                               autofocus
                               oninput="checkStrength(this.value)">
                        <button type="button" class="toggle" onclick="togglePwd('password', 'eye1')" tabindex="-1">
                            <i class="bi bi-eye-fill" id="eye1"></i>
                        </button>
                    </div>
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <span class="strength-text" id="strengthText"></span>
                </div>

                <!-- Confirm Password -->
                <div style="margin-bottom: 26px;">
                    <label class="form-label">Confirm New Password</label>
                    <div class="input-wrap">
                        <span class="icon"><i class="bi bi-shield-lock-fill"></i></span>
                        <input type="password" 
                               name="confirm_password" 
                               id="confirmPwd" 
                               placeholder="Re-enter password" 
                               required
                               oninput="checkMatch()">
                        <button type="button" class="toggle" onclick="togglePwd('confirmPwd', 'eye2')" tabindex="-1">
                            <i class="bi bi-eye-fill" id="eye2"></i>
                        </button>
                    </div>
                    <span class="strength-text" id="matchText"></span>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="bi bi-check-circle-fill"></i> Reset Password
                </button>

            </form>

        <?php endif; ?>
    </div>

    <div class="card-footer">
        <i class="bi bi-shield-check"></i> 
        Password will be hashed securely using bcrypt
    </div>
</div>

<?php if (!$success): ?>
<script src="/work-portal/assets/js/admin-pages/reset-password.js"></script>
<?php endif; ?>

</body>
</html>
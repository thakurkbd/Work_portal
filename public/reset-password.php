<?php
/**
 * Reset Password — Set new password with valid token
 */

require_once __DIR__ . '/../config/database.php';

// Already logged in? Redirect
if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$success = false;
$validToken = false;
$user = null;

// ============================================================
// VALIDATE TOKEN
// ============================================================
if (empty($token)) {
    $errors['general'] = 'Invalid or missing reset token.';
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT pr.*, u.full_name, u.email 
            FROM password_resets pr
            JOIN users u ON pr.user_id = u.id
            WHERE pr.token = ? 
              AND pr.is_used = 0 
              AND pr.expires_at > NOW()
              AND u.is_active = 1
              AND (u.deleted_at IS NULL OR u.deleted_at = '0000-00-00 00:00:00')
        ");
        $stmt->execute([$token]);
        $record = $stmt->fetch();

        if (!$record) {
            $errors['general'] = 'This reset link is invalid or has expired. Please request a new one.';
        } else {
            $validToken = true;
            $user = [
                'id' => $record['user_id'],
                'name' => $record['full_name'],
                'email' => $record['email'],
            ];
        }
    } catch (Exception $e) {
        error_log("Token validation error: " . $e->getMessage());
        $errors['general'] = 'Something went wrong. Please try again.';
    }
}

// ============================================================
// HANDLE PASSWORD RESET
// ============================================================
if ($validToken && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($errors['general'])) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = 'Must contain uppercase letter';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors['password'] = 'Must contain lowercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Must contain a number';
    }

    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    // Update password
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update user password
            $pdo->prepare("
                UPDATE users 
                SET password_hash = ?, 
                    password_changed_at = NOW(),
                    failed_login_attempts = 0,
                    locked_until = NULL
                WHERE id = ?
            ")->execute([
                password_hash($password, PASSWORD_DEFAULT),
                $user['id']
            ]);

            // Mark token as used
            $pdo->prepare("UPDATE password_resets SET is_used = 1, used_at = NOW() WHERE token = ?")
                ->execute([$token]);

            // Log
            try {
                $pdo->prepare("INSERT INTO login_logs (user_id, email, status, ip_address, user_agent) VALUES (?,?,?,?,?)")
                    ->execute([$user['id'], $user['email'], 'password_reset', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
            } catch (Exception $e) {}

            $pdo->commit();
            $success = true;

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Password reset error: " . $e->getMessage());
            $errors['general'] = 'Failed to reset password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $success ? 'Password Reset' : 'Reset Password' ?> — Work Portal</title>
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

.reset-card {
    max-width: 460px;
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

.reset-header {
    background: linear-gradient(135deg, #2563EB, #10b981);
    color: #fff;
    padding: 40px 30px 32px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.reset-header::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent);
    border-radius: 50%;
}
.reset-header .icon-box {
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
.reset-header h3 {
    color: #fff;
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 6px;
    position: relative;
    z-index: 1;
    letter-spacing: -0.5px;
}
.reset-header p {
    opacity: 0.9;
    font-size: 13.5px;
    margin: 0;
    position: relative;
    z-index: 1;
    word-break: break-word;
}

.reset-body { padding: 36px 30px; }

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

.toggle-pass {
    background: #f8fafc;
    border: none;
    padding: 0 14px;
    color: #64748b;
    cursor: pointer;
    transition: color 0.2s;
}
.toggle-pass:hover { color: #2563EB; }

.btn-submit {
    background: linear-gradient(135deg, #2563EB, #10b981);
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
    box-shadow: 0 12px 24px rgba(37,99,235,0.4);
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

/* Password strength */
.password-strength {
    height: 4px;
    background: #e2e8f0;
    border-radius: 2px;
    margin-top: 6px;
    overflow: hidden;
}
.password-strength-bar {
    height: 100%;
    width: 0;
    border-radius: 2px;
    transition: all 0.3s;
}
.strength-weak { background: #dc2626; width: 33%; }
.strength-medium { background: #f59e0b; width: 66%; }
.strength-strong { background: #10b981; width: 100%; }
.strength-text { font-size: 11px; margin-top: 4px; font-weight: 600; }

/* Success state */
.success-icon-wrap {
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

.success-title {
    font-size: 24px;
    font-weight: 800;
    color: #1B365D;
    text-align: center;
    margin-bottom: 12px;
}
.success-text {
    font-size: 14.5px;
    color: #64748b;
    text-align: center;
    line-height: 1.7;
    margin-bottom: 28px;
}
.btn-login-action {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 32px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    border-radius: 12px;
    font-size: 14.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-login-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(37,99,235,0.4);
    color: #fff;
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
    .reset-header { padding: 32px 22px 24px; }
    .reset-body { padding: 28px 22px; }
    .back-home { top: 16px; left: 16px; padding: 8px 14px; font-size: 13px; }
    .reset-header h3 { font-size: 22px; }
}
</style>
</head>
<body>

<a href="index.php" class="back-home">
    <i class="bi bi-arrow-left"></i> Back to Home
</a>

<div class="container">
    <div class="reset-card">

        <!-- HEADER -->
        <div class="reset-header">
            <div class="icon-box">
                <i class="bi bi-key-fill"></i>
            </div>
            <h3><?= $success ? 'Password Reset!' : 'Set New Password' ?></h3>
            <p>
                <?php if ($success): ?>
                    Your password has been changed
                <?php elseif ($validToken && $user): ?>
                    For <?= htmlspecialchars($user['email']) ?>
                <?php else: ?>
                    Verify your identity to continue
                <?php endif; ?>
            </p>
        </div>

        <!-- BODY -->
        <div class="reset-body">

            <?php if ($success): ?>
                <!-- SUCCESS STATE -->
                <div class="success-icon-wrap">
                    <i class="bi bi-check-lg"></i>
                </div>
                <div class="success-title">All Set! 🎉</div>
                <div class="success-text">
                    Your password has been reset successfully.<br>
                    You can now login with your new password.
                </div>
                <a href="login.php" class="btn-login-action">
                    <i class="bi bi-box-arrow-in-right"></i> Go to Login
                </a>

            <?php elseif (!$validToken): ?>
                <!-- INVALID TOKEN -->
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($errors['general'] ?? 'Invalid or expired reset link.') ?></span>
                </div>
                <a href="forgot-password.php" class="btn-submit" style="text-decoration: none;">
                    <i class="bi bi-arrow-clockwise"></i> Request New Link
                </a>

            <?php else: ?>
                <!-- RESET FORM -->
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($errors['general']) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <!-- New Password -->
                    <div class="mb-3">
                        <label class="form-label">New Password *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" name="password" id="password"
                                   class="form-control"
                                   placeholder="Min 8 chars, A-Z, a-z, 0-9"
                                   oninput="checkStrength(this.value)" required autofocus>
                            <button type="button" class="toggle-pass" onclick="togglePass('password', 'ic1')" tabindex="-1">
                                <i class="bi bi-eye-fill" id="ic1"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="strength-text" id="strengthText"></div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span>
                            <input type="password" name="confirm_password" id="confirmPassword"
                                   class="form-control"
                                   placeholder="Re-enter password" required>
                            <button type="button" class="toggle-pass" onclick="togglePass('confirmPassword', 'ic2')" tabindex="-1">
                                <i class="bi bi-eye-fill" id="ic2"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="bi bi-check-circle-fill"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function togglePass(inputId, iconId) {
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
    if (!bar) return;

    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[a-z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;

    bar.className = 'password-strength-bar';
    text.textContent = '';
    text.className = 'strength-text';

    if (pwd.length === 0) return;

    if (score <= 2) {
        bar.classList.add('strength-weak');
        text.textContent = 'Weak password';
        text.style.color = '#dc2626';
    } else if (score <= 3) {
        bar.classList.add('strength-medium');
        text.textContent = 'Medium password';
        text.style.color = '#f59e0b';
    } else {
        bar.classList.add('strength-strong');
        text.textContent = 'Strong password ✓';
        text.style.color = '#10b981';
    }
}
</script>
</body>
</html>
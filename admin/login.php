<?php
/**
 * Admin Login — Step 1 (PREMIUM v5.0)
 * Editorial design · Cinematic brand panel · Cursor glow · Refined UX
 * All content managed from System Settings → Login Page
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

// ============================================================
// LOGIN PAGE DEFAULTS
// ============================================================
$DEFAULTS = [
    'login_hero_badge'          => 'Secure Sign-In',
    'login_hero_title'          => 'Welcome back to your workspace',
    'login_hero_subtitle'       => 'Manage tasks, teams, attendance, payroll and everything in between — all from one secure dashboard.',
    'login_features_enabled'    => '1',
    'login_feature_1_icon'      => 'bi-shield-lock-fill',
    'login_feature_1_title'     => 'Bank-grade security',
    'login_feature_1_desc'      => 'Two-factor authentication with email OTP',
    'login_feature_2_icon'      => 'bi-lightning-charge-fill',
    'login_feature_2_title'     => 'Built for speed',
    'login_feature_2_desc'      => 'Snappy, responsive, keyboard-first',
    'login_feature_3_icon'      => 'bi-people-fill',
    'login_feature_3_title'     => 'Made for teams',
    'login_feature_3_desc'      => 'Roles, permissions, full audit trail',
    'login_trust_enabled'       => '1',
    'login_trust_1'             => 'Encrypted',
    'login_trust_2'             => 'SOC 2 Ready',
    'login_trust_3'             => 'GDPR',
    'login_form_title'          => 'Sign in to continue',
    'login_form_subtitle'       => "Enter your credentials. We'll email you a one-time code to verify it's really you.",
    'login_email_placeholder'   => 'you@company.com',
    'login_password_placeholder'=> 'Enter your password',
    'login_button_text'         => 'Continue securely',
    'login_remember_text'       => 'Remember this device',
    'login_info_text'           => "Your password is verified first. Then we send a 6-digit OTP to your email — valid for 10 minutes.",
    'login_footer_text'         => 'Contact your system administrator',
    'login_footer_email'        => 'support@company.com',
];

// ============================================================
// LOAD FROM system_settings
// ============================================================
$loginSettings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_group = 'login'");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $loginSettings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}

if (empty($loginSettings)) {
    try {
        $seed = $pdo->prepare("
            INSERT IGNORE INTO system_settings
            (setting_key, setting_value, setting_group, setting_type, description, updated_by)
            VALUES (?, ?, 'login', ?, ?, 0)
        ");
        foreach ($DEFAULTS as $k => $v) {
            $type = (strpos($k, 'enabled') !== false) ? 'boolean' : 'text';
            $seed->execute([$k, $v, $type, 'Login page customization']);
        }
        $loginSettings = $DEFAULTS;
    } catch (Exception $e) {
        $loginSettings = $DEFAULTS;
    }
}
$loginSettings = array_merge($DEFAULTS, $loginSettings);
$cfg = fn($key, $default = '') => $loginSettings[$key] ?? $default;

// ============================================================
// BRAND FROM sidebar_settings
// ============================================================
$brandSettings = [];
try {
    $stmt = $pdo->query("
        SELECT setting_key, setting_value FROM sidebar_settings
        WHERE setting_key IN
        ('brand_name','brand_subtitle','brand_logo','favicon','brand_icon',
         'sidebar_accent','sidebar_bg_from','sidebar_bg_to')
    ");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $brandSettings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}

$brandName     = $brandSettings['brand_name']     ?? 'Work Portal';
$brandSubtitle = $brandSettings['brand_subtitle'] ?? 'Admin Panel';
$brandIcon     = $brandSettings['brand_icon']     ?? 'bi-kanban-fill';
$brandLogo     = $brandSettings['brand_logo']     ?? '';
$favicon       = $brandSettings['favicon']        ?? $brandLogo;
$accent        = $brandSettings['sidebar_accent'] ?? '#60a5fa';

function _login_url($path) {
    if (!$path) return '';
    return preg_match('#^https?://#i', $path) ? $path : '/' . ltrim($path, '/');
}
$logoUrl    = _login_url($brandLogo);
$faviconUrl = _login_url($favicon);

// ============================================================
// LOGIN LOGIC
// ============================================================
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) {
        try { verify_csrf(); } catch (Exception $e) {}
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($password)) {
        $error = 'Please enter your password.';
    } elseif (function_exists('rate_limit') && !rate_limit('login_' . get_ip(), 10, 300)) {
        $error = 'Too many attempts. Please wait 5 minutes.';
    } else {
        $stmt = $pdo->prepare("
            SELECT u.*, r.name AS role_name, r.level AS role_level
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.email = ?
              AND u.is_active = 1
              AND (u.deleted_at IS NULL OR u.deleted_at = '0000-00-00 00:00:00')
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && !empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $error = 'Account temporarily locked. Please try again later.';
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = (int)$user['failed_login_attempts'] + 1;
                $lockUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 1800) : null;
                try {
                    $pdo->prepare("UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?")
                        ->execute([$attempts, $lockUntil, $user['id']]);
                    $pdo->prepare("INSERT INTO login_logs (user_id, email, status, ip_address, user_agent) VALUES (?,?,?,?,?)")
                        ->execute([$user['id'], $email, 'failed', get_ip(), get_user_agent()]);
                } catch (Exception $e) {}
            }
            $error = 'Invalid email or password.';
        } else {
            try {
                $pdo->prepare("UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?")
                    ->execute([$user['id']]);
            } catch (Exception $e) {}

            if (function_exists('clear_rate_limit')) clear_rate_limit('login_' . get_ip());

            $otp = generateOTP();
            $expiresAt = date('Y-m-d H:i:s', strtotime('+' . (defined('OTP_EXPIRY_MINUTES') ? OTP_EXPIRY_MINUTES : 10) . ' minutes'));

            try { $pdo->prepare("DELETE FROM otp_tokens WHERE email = ?")->execute([$email]); } catch (Exception $e) {}
            try {
                $pdo->prepare("INSERT INTO otp_tokens (email, otp_code, expires_at) VALUES (?, ?, ?)")
                    ->execute([$email, $otp, $expiresAt]);
            } catch (Exception $e) {}

            unset($_SESSION['dev_otp']);
            $mailSent = sendOTPEmail($email, $otp);

            $_SESSION['otp_email']      = $email;
            $_SESSION['otp_user_id']    = $user['id'];
            $_SESSION['otp_user_name']  = $user['full_name'];
            $_SESSION['otp_user_role']  = $user['role_name'] ?? 'admin';
            $_SESSION['otp_user_level'] = $user['role_level'] ?? 100;
            $_SESSION['otp_created_at'] = time();

            try {
                $pdo->prepare("INSERT INTO login_logs (user_id, email, status, ip_address, user_agent) VALUES (?,?,?,?,?)")
                    ->execute([$user['id'], $email, 'otp_required', get_ip(), get_user_agent()]);
            } catch (Exception $e) {}

            set_flash($mailSent ? 'success' : 'warning', $mailSent
                ? 'Password verified! OTP sent to your email.'
                : 'Could not send email. Check DEV MODE for OTP.');
            redirect(BASE_URL . '/admin/verify-otp.php');
        }
    }
}
$flashes = get_flashes();

// Detect if hero title contains a markdown-like italic marker: *word* → em
function _hero_render($text) {
    $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    // *word* → <em>word</em>
    return preg_replace('/\*(.+?)\*/', '<em>$1</em>', $safe);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-accent="<?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0a0f1a">
<title>Sign In · <?= htmlspecialchars($brandName) ?></title>

<?php if ($faviconUrl): ?>
<link rel="icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<?php endif; ?>

<script src="/work-portal/assets/js/admin-login.js"></script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<link href="/work-portal/assets/css/admin-login.css" rel="stylesheet">
</head>
<body>

<!-- THEME TOGGLE -->
<button type="button" class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
    <i class="bi bi-moon-stars-fill icon-moon"></i>
    <i class="bi bi-sun-fill icon-sun"></i>
</button>

<div class="auth-shell">

    <!-- LEFT: CINEMATIC BRAND PANEL -->
    <aside class="brand-panel" id="brandPanel">
        <div class="brand-grid"></div>
        <div class="cursor-glow" id="cursorGlow"></div>

        <div class="brand-inner">

            <!-- Top row -->
            <div class="brand-top">
                <div class="brand-logo">
                    <div class="brand-logo-icon">
                        <?php if ($logoUrl): ?>
                            <img src="<?= htmlspecialchars($logoUrl) ?>" alt="<?= htmlspecialchars($brandName) ?>">
                        <?php else: ?>
                            <i class="bi <?= htmlspecialchars($brandIcon) ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="brand-logo-text">
                        <strong><?= htmlspecialchars($brandName) ?></strong>
                        <small><?= htmlspecialchars($brandSubtitle) ?></small>
                    </div>
                </div>

                <div class="status-pill">
                    <span class="status-dot"></span>
                    All Systems Operational
                </div>
            </div>

            <!-- Hero -->
            <div class="brand-hero">
                <?php if ($cfg('login_hero_badge')): ?>
                    <span class="brand-eyebrow">
                        <i class="bi bi-shield-fill-check"></i>
                        <?= htmlspecialchars($cfg('login_hero_badge')) ?>
                    </span>
                <?php endif; ?>

                <h1 class="brand-h1"><?= _hero_render($cfg('login_hero_title')) ?></h1>
                <p class="brand-desc"><?= htmlspecialchars($cfg('login_hero_subtitle')) ?></p>

                <?php if ($cfg('login_features_enabled', '1') === '1'): ?>
                <div class="brand-features">
                    <?php for ($i = 1; $i <= 3; $i++):
                        $icon = $cfg("login_feature_{$i}_icon");
                        $title = $cfg("login_feature_{$i}_title");
                        $desc = $cfg("login_feature_{$i}_desc");
                        if (!$title) continue;
                    ?>
                        <div class="feature-card">
                            <div class="feature-icon"><i class="bi <?= htmlspecialchars($icon) ?>"></i></div>
                            <div class="feature-body">
                                <strong><?= htmlspecialchars($title) ?></strong>
                                <small><?= htmlspecialchars($desc) ?></small>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Bottom row -->
            <div class="brand-bottom">
                <?php if ($cfg('login_trust_enabled', '1') === '1'): ?>
                <div class="trust-row">
                    <?php for ($i = 1; $i <= 3; $i++):
                        $t = $cfg("login_trust_{$i}");
                        if (!$t) continue;
                    ?>
                        <div class="trust-item">
                            <i class="bi bi-patch-check-fill"></i>
                            <?= htmlspecialchars($t) ?>
                        </div>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                <div class="brand-mono">v<?= date('Y.m') ?></div>
            </div>

        </div>
    </aside>

    <!-- RIGHT: FORM PANEL -->
    <main class="form-panel">
        <div class="form-box">

            <!-- Mobile brand header -->
            <div class="mobile-brand">
                <div class="mobile-brand-icon">
                    <?php if ($logoUrl): ?>
                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($brandIcon) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="mobile-brand-text">
                    <strong><?= htmlspecialchars($brandName) ?></strong>
                    <small><?= htmlspecialchars($brandSubtitle) ?></small>
                </div>
            </div>

            <!-- Steps -->
            <div class="steps">
                <div class="step active"><span class="step-num">1</span> Password</div>
                <div class="step-line"></div>
                <div class="step"><span class="step-num">2</span> OTP</div>
            </div>

            <!-- Heading -->
            <div class="form-head">
                <h2><?= _hero_render($cfg('login_form_title')) ?></h2>
                <p><?= htmlspecialchars($cfg('login_form_subtitle')) ?></p>
            </div>

            <!-- Alerts -->
            <?php foreach ($flashes as $f):
                $iconMap = [
                    'success' => 'check-circle-fill',
                    'danger'  => 'exclamation-triangle-fill',
                    'error'   => 'exclamation-triangle-fill',
                    'warning' => 'exclamation-triangle-fill',
                    'info'    => 'info-circle-fill'
                ];
                $icon = $iconMap[$f['type']] ?? 'info-circle-fill';
            ?>
                <div class="alert alert-<?= htmlspecialchars($f['type']) ?>">
                    <i class="bi bi-<?= $icon ?>"></i>
                    <span><?= htmlspecialchars($f['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" autocomplete="off" id="loginForm" novalidate>
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                <!-- Email -->
                <div class="field">
                    <div class="field-label"><span>Email Address</span></div>
                    <div class="field-wrap <?= $error ? 'error' : '' ?>">
                        <i class="bi bi-envelope-fill field-icon"></i>
                        <input type="email" id="email" name="email"
                               placeholder="<?= htmlspecialchars($cfg('login_email_placeholder')) ?>"
                               value="<?= htmlspecialchars($email) ?>"
                               required autofocus autocomplete="email" inputmode="email">
                    </div>
                </div>

                <!-- Password -->
                <div class="field">
                    <div class="field-label"><span>Password</span></div>
                    <div class="field-wrap <?= $error ? 'error' : '' ?>">
                        <i class="bi bi-lock-fill field-icon"></i>
                        <input type="password" id="password" name="password"
                               placeholder="<?= htmlspecialchars($cfg('login_password_placeholder')) ?>"
                               required autocomplete="current-password">
                        <button type="button" class="toggle-vis" id="togglePwd" title="Show password" tabindex="-1">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                    <div class="capslock-hint" id="capsHint">
                        <i class="bi bi-exclamation-triangle-fill"></i> Caps Lock is ON
                    </div>
                </div>

                <!-- Remember + Forgot -->
                <div class="row-between">
                    <label class="checkbox-wrap">
                        <input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>>
                        <span class="checkbox-box"><i class="bi bi-check-lg"></i></span>
                        <?= htmlspecialchars($cfg('login_remember_text')) ?>
                    </label>
                    <a href="forgot-password.php" class="forgot-link">
                        Forgot password? <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary" id="submitBtn">
                    <span class="btn-text">
                        <i class="bi bi-shield-lock-fill"></i> <?= htmlspecialchars($cfg('login_button_text')) ?>
                    </span>
                    <span class="btn-loader"><span class="spinner"></span></span>
                </button>

                <!-- Info -->
                <div class="info-card">
                    <i class="bi bi-shield-check"></i>
                    <span><?= $cfg('login_info_text') ?></span>
                </div>
            </form>

            <!-- Footer -->
            <div class="help-footer">
                <?= htmlspecialchars($cfg('login_footer_text')) ?>
                <br>
                <a href="mailto:<?= htmlspecialchars($cfg('login_footer_email')) ?>">
                    <?= htmlspecialchars($cfg('login_footer_email')) ?>
                </a>
            </div>
        </div>
    </main>
</div>



</body>
</html>
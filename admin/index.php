<?php
/**
 * Admin Login — Step 1: Email + Password (PREMIUM v2.0)
 * Split-screen layout · Logo support · Modern UX · Caps-lock detection
 */

require_once __DIR__ . '/../config/bootstrap.php';

// If already logged in, redirect
if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

// ============================================================
// LOAD BRANDING FROM SIDEBAR SETTINGS
// ============================================================
$brand = [
    'name'     => defined('SITE_NAME') ? SITE_NAME : 'Work Portal',
    'subtitle' => 'Admin Panel',
    'logo'     => '',
    'favicon'  => '',
    'icon'     => 'bi-kanban-fill',
    'accent'   => '#60a5fa',
    'bg_from'  => '#1B365D',
    'bg_to'    => '#0f172a',
];

try {
    if (isset($pdo)) {
        $rows = $pdo->query("SELECT setting_key, setting_value FROM sidebar_settings WHERE setting_key IN
            ('brand_name','brand_subtitle','brand_logo','favicon','brand_icon','sidebar_accent','sidebar_bg_from','sidebar_bg_to')")
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            switch ($r['setting_key']) {
                case 'brand_name':      $brand['name']     = $r['setting_value'] ?: $brand['name']; break;
                case 'brand_subtitle':  $brand['subtitle'] = $r['setting_value'] ?: $brand['subtitle']; break;
                case 'brand_logo':      $brand['logo']     = $r['setting_value']; break;
                case 'favicon':         $brand['favicon']  = $r['setting_value']; break;
                case 'brand_icon':      $brand['icon']     = $r['setting_value'] ?: $brand['icon']; break;
                case 'sidebar_accent':  $brand['accent']   = $r['setting_value'] ?: $brand['accent']; break;
                case 'sidebar_bg_from': $brand['bg_from']  = $r['setting_value'] ?: $brand['bg_from']; break;
                case 'sidebar_bg_to':   $brand['bg_to']    = $r['setting_value'] ?: $brand['bg_to']; break;
            }
        }
    }
} catch (Exception $e) { /* keep defaults */ }

// Resolve absolute URLs
function _brand_url($path) {
    if (!$path) return '';
    return preg_match('#^https?://#i', $path) ? $path : '/' . ltrim($path, '/');
}
$logoUrl    = _brand_url($brand['logo']);
$faviconUrl = _brand_url($brand['favicon'] ?: $brand['logo']);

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
            // ✅ Password OK → generate OTP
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
            } catch (Exception $e) { error_log("OTP insert error: " . $e->getMessage()); }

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

            if ($mailSent) {
                set_flash('success', 'Password verified! OTP sent to your email.');
            } else {
                set_flash('warning', 'Could not send email. Check DEV MODE for OTP.');
            }
            redirect(BASE_URL . '/admin/verify-otp.php');
        }
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="<?= htmlspecialchars($brand['bg_from']) ?>">
<title>Sign In — <?= htmlspecialchars($brand['name']) ?></title>

<?php if ($faviconUrl): ?>
<link rel="icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<?php endif; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
    --accent: <?= htmlspecialchars($brand['accent']) ?>;
    --bg-from: <?= htmlspecialchars($brand['bg_from']) ?>;
    --bg-to: <?= htmlspecialchars($brand['bg_to']) ?>;
    --primary: #2563eb;
    --primary-2: #7c3aed;
    --text: #0f172a;
    --muted: #64748b;
    --border: #e2e8f0;
    --danger: #dc2626;
    --success: #10b981;
}

*, *::before, *::after { box-sizing: border-box; }

body {
    margin: 0;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: #f1f5f9;
    min-height: 100vh;
    display: flex;
    align-items: stretch;
    color: var(--text);
    -webkit-font-smoothing: antialiased;
}

/* ============================================================
   SPLIT LAYOUT
   ============================================================ */
.auth-wrap {
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-height: 100vh;
    width: 100%;
    max-width: 1440px;
    margin: 0 auto;
}

/* LEFT: BRAND SIDE */
.auth-brand {
    background: linear-gradient(135deg, var(--bg-from) 0%, var(--primary) 55%, var(--primary-2) 100%);
    color: #fff;
    padding: 48px 56px;
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.auth-brand::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 700px; height: 700px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent 65%);
    border-radius: 50%;
    animation: floatBlob 12s ease-in-out infinite;
}
.auth-brand::after {
    content: '';
    position: absolute;
    bottom: -30%; left: -20%;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(255,255,255,0.08), transparent 65%);
    border-radius: 50%;
    animation: floatBlob 15s ease-in-out infinite reverse;
}
@keyframes floatBlob {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(30px, -20px) scale(1.08); }
}

/* Grid pattern overlay */
.auth-brand .grid-pattern {
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
    background-size: 40px 40px;
    mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, #000 40%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, #000 40%, transparent 100%);
    pointer-events: none;
}

.auth-brand-content {
    position: relative;
    z-index: 2;
}

/* Logo */
.brand-logo-wrap {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    padding: 10px 18px 10px 10px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 16px;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    margin-bottom: 48px;
}
.brand-logo-icon {
    width: 48px; height: 48px;
    border-radius: 12px;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
.brand-logo-icon img {
    width: 100%; height: 100%;
    object-fit: contain;
    padding: 6px;
    display: block;
}
.brand-logo-icon i {
    font-size: 24px;
    color: #fff;
}
.brand-logo-text strong {
    display: block;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    letter-spacing: -0.3px;
    line-height: 1.2;
}
.brand-logo-text small {
    font-size: 11px;
    opacity: 0.75;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

/* Hero text */
.brand-hero h1 {
    font-size: 42px;
    font-weight: 900;
    line-height: 1.15;
    margin: 0 0 16px;
    letter-spacing: -1px;
    color: #fff;
}
.brand-hero h1 .gradient-text {
    background: linear-gradient(135deg, #fff, #a5b4fc);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.brand-hero p {
    font-size: 15px;
    line-height: 1.6;
    opacity: 0.85;
    margin: 0 0 40px;
    max-width: 440px;
    color: #e2e8f0;
}

/* Feature list */
.brand-features {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 40px;
}
.brand-feature {
    display: flex;
    align-items: center;
    gap: 14px;
}
.brand-feature-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 16px;
    color: #fff;
}
.brand-feature-text {
    font-size: 13.5px;
    font-weight: 600;
    color: #e2e8f0;
    line-height: 1.4;
}
.brand-feature-text small {
    display: block;
    font-weight: 400;
    opacity: 0.65;
    font-size: 12px;
    margin-top: 2px;
}

/* Trust row */
.brand-trust {
    display: flex;
    align-items: center;
    gap: 20px;
    padding-top: 24px;
    border-top: 1px solid rgba(255,255,255,0.12);
    flex-wrap: wrap;
}
.trust-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: rgba(255,255,255,0.75);
    font-weight: 600;
}
.trust-item i { color: #86efac; font-size: 14px; }

/* ============================================================
   RIGHT: FORM SIDE
   ============================================================ */
.auth-form-side {
    background: #fff;
    padding: 48px 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.auth-form-box {
    width: 100%;
    max-width: 400px;
    animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(24px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Mobile logo (only shows on small screens) */
.auth-form-logo {
    display: none;
    align-items: center;
    gap: 12px;
    margin-bottom: 32px;
    padding: 12px 16px;
    background: linear-gradient(135deg, var(--bg-from), var(--primary));
    border-radius: 14px;
    color: #fff;
}
.auth-form-logo-icon {
    width: 40px; height: 40px;
    border-radius: 10px;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}
.auth-form-logo-icon img { width: 100%; height: 100%; object-fit: contain; padding: 5px; }
.auth-form-logo-icon i { font-size: 18px; }
.auth-form-logo-text strong { font-size: 15px; font-weight: 800; display: block; line-height: 1.2; }
.auth-form-logo-text small { font-size: 10.5px; opacity: 0.8; letter-spacing: 0.5px; text-transform: uppercase; }

/* Step indicator */
.step-track {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 28px;
}
.step-track .step {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.step-track .step-num {
    width: 24px; height: 24px;
    border-radius: 50%;
    background: #e2e8f0;
    color: var(--muted);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
    flex-shrink: 0;
    transition: all 0.3s;
}
.step-track .step.active { color: var(--primary); }
.step-track .step.active .step-num {
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    color: #fff;
    box-shadow: 0 4px 12px rgba(37,99,235,0.35);
}
.step-track .step-line {
    flex: 0 0 40px;
    height: 2px;
    background: #e2e8f0;
    border-radius: 1px;
}

/* Heading */
.auth-heading h2 {
    font-size: 26px;
    font-weight: 900;
    color: var(--text);
    margin: 0 0 6px;
    letter-spacing: -0.5px;
}
.auth-heading p {
    font-size: 14px;
    color: var(--muted);
    margin: 0 0 28px;
    line-height: 1.5;
}

/* Field */
.field {
    margin-bottom: 18px;
}
.field label {
    display: block;
    font-size: 12px;
    font-weight: 800;
    color: var(--text);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}
.field-wrap {
    position: relative;
    display: flex;
    align-items: center;
    background: #f8fafc;
    border: 1.5px solid var(--border);
    border-radius: 12px;
    transition: all 0.2s;
}
.field-wrap:focus-within {
    background: #fff;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
}
.field-wrap.error {
    border-color: var(--danger);
    background: #fef2f2;
}
.field-wrap.error:focus-within {
    box-shadow: 0 0 0 4px rgba(220,38,38,0.1);
}
.field-wrap > i {
    position: absolute;
    left: 16px;
    font-size: 16px;
    color: var(--muted);
    pointer-events: none;
    transition: color 0.2s;
}
.field-wrap:focus-within > i { color: var(--primary); }
.field-wrap input {
    width: 100%;
    background: transparent;
    border: none;
    outline: none;
    padding: 14px 16px 14px 46px;
    font-size: 14.5px;
    color: var(--text);
    font-family: inherit;
    font-weight: 500;
    border-radius: 12px;
}
.field-wrap input::placeholder { color: #94a3b8; font-weight: 400; }
.field-wrap .field-action {
    position: absolute;
    right: 8px;
    background: transparent;
    border: none;
    color: var(--muted);
    padding: 8px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: all 0.15s;
}
.field-wrap .field-action:hover { background: #f1f5f9; color: var(--primary); }

/* Caps lock warning */
.capslock-hint {
    display: none;
    align-items: center;
    gap: 6px;
    margin-top: 8px;
    font-size: 12px;
    color: #b45309;
    font-weight: 600;
}
.capslock-hint.show { display: flex; }
.capslock-hint i { font-size: 14px; }

/* Row: remember + forgot */
.field-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 12px;
}
.checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 13px;
    color: var(--muted);
    font-weight: 500;
    user-select: none;
}
.checkbox-wrap input { display: none; }
.checkbox-box {
    width: 18px; height: 18px;
    border: 1.5px solid var(--border);
    border-radius: 5px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
    flex-shrink: 0;
}
.checkbox-box i { font-size: 11px; color: #fff; opacity: 0; transition: opacity 0.15s; }
.checkbox-wrap input:checked + .checkbox-box {
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    border-color: var(--primary);
}
.checkbox-wrap input:checked + .checkbox-box i { opacity: 1; }

.forgot-link {
    font-size: 13px;
    font-weight: 700;
    color: var(--primary);
    text-decoration: none;
    transition: opacity 0.15s;
}
.forgot-link:hover { opacity: 0.75; color: var(--primary); }

/* Submit button */
.btn-submit {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 14.5px;
    font-weight: 800;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    box-shadow: 0 10px 24px rgba(37,99,235,0.28);
    position: relative;
    overflow: hidden;
    font-family: inherit;
    letter-spacing: 0.2px;
}
.btn-submit::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
    transform: translateX(-100%);
    transition: transform 0.6s;
}
.btn-submit:hover::after { transform: translateX(100%); }
.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 30px rgba(37,99,235,0.4);
}
.btn-submit:active { transform: translateY(0); }
.btn-submit:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}
.btn-submit.loading .btn-label { opacity: 0; }
.btn-submit.loading .btn-spinner { opacity: 1; }
.btn-spinner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
}
.btn-spinner .spinner {
    width: 20px; height: 20px;
    border: 2.5px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Info banner */
.info-banner {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    border: 1px solid #bfdbfe;
    border-radius: 11px;
    margin-top: 22px;
    font-size: 12.5px;
    color: #1e40af;
    line-height: 1.5;
    font-weight: 500;
}
.info-banner i { font-size: 16px; flex-shrink: 0; margin-top: 1px; }

/* Alerts */
.alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px 16px;
    border-radius: 11px;
    font-size: 13.5px;
    margin-bottom: 20px;
    font-weight: 500;
    line-height: 1.5;
    animation: alertIn 0.3s ease;
}
@keyframes alertIn {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}
.alert i { font-size: 16px; flex-shrink: 0; margin-top: 1px; }
.alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.alert-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

/* Bottom help */
.auth-help {
    text-align: center;
    font-size: 12px;
    color: var(--muted);
    margin-top: 24px;
    line-height: 1.6;
}
.auth-help a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 700;
}
.auth-help a:hover { text-decoration: underline; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 992px) {
    .auth-wrap { grid-template-columns: 1fr; }
    .auth-brand { display: none; }
    .auth-form-side { padding: 32px 24px; background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%); }
    .auth-form-logo { display: flex; }
    .auth-form-box {
        background: #fff;
        padding: 32px 28px;
        border-radius: 22px;
        box-shadow: 0 20px 50px rgba(15,23,42,0.12);
    }
}
@media (max-width: 480px) {
    .auth-form-side { padding: 16px; }
    .auth-form-box { padding: 26px 20px; border-radius: 18px; }
    .auth-heading h2 { font-size: 22px; }
    .field-wrap input { font-size: 16px; } /* prevents iOS zoom */
}
</style>
</head>
<body>

<div class="auth-wrap">

    <!-- LEFT: BRAND PANEL (hidden on mobile) -->
    <div class="auth-brand">
        <div class="grid-pattern"></div>

        <div class="auth-brand-content">
            <!-- LOGO -->
            <div class="brand-logo-wrap">
                <div class="brand-logo-icon">
                    <?php if ($logoUrl): ?>
                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="<?= htmlspecialchars($brand['name']) ?>">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($brand['icon']) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="brand-logo-text">
                    <strong><?= htmlspecialchars($brand['name']) ?></strong>
                    <small><?= htmlspecialchars($brand['subtitle']) ?></small>
                </div>
            </div>

            <!-- HERO TEXT -->
            <div class="brand-hero">
                <h1>
                    Welcome back to <span class="gradient-text">your workspace</span>
                </h1>
                <p>Manage tasks, teams, attendance, payroll and everything in between — all from one secure dashboard.</p>
            </div>

            <!-- FEATURES -->
            <div class="brand-features">
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-shield-check"></i></div>
                    <div class="brand-feature-text">
                        Bank-grade security
                        <small>Two-factor authentication with email OTP</small>
                    </div>
                </div>
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                    <div class="brand-feature-text">
                        Lightning fast
                        <small>Optimized for speed and productivity</small>
                    </div>
                </div>
                <div class="brand-feature">
                    <div class="brand-feature-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="brand-feature-text">
                        Built for teams
                        <small>Roles, permissions and audit logs</small>
                    </div>
                </div>
            </div>

            <!-- TRUST -->
            <div class="brand-trust">
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> Encrypted</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> 2FA Enabled</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> SOC 2 Ready</div>
            </div>
        </div>
    </div>

    <!-- RIGHT: FORM PANEL -->
    <div class="auth-form-side">
        <div class="auth-form-box">

            <!-- MOBILE LOGO -->
            <div class="auth-form-logo">
                <div class="auth-form-logo-icon">
                    <?php if ($logoUrl): ?>
                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($brand['icon']) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="auth-form-logo-text">
                    <strong><?= htmlspecialchars($brand['name']) ?></strong>
                    <small><?= htmlspecialchars($brand['subtitle']) ?></small>
                </div>
            </div>

            <!-- STEP TRACKER -->
            <div class="step-track">
                <div class="step active"><span class="step-num">1</span> Password</div>
                <div class="step-line"></div>
                <div class="step"><span class="step-num">2</span> OTP</div>
            </div>

            <!-- HEADING -->
            <div class="auth-heading">
                <h2>Sign in to your account</h2>
                <p>Enter your credentials to continue. We'll email you a one-time code.</p>
            </div>

            <!-- FLASH MESSAGES -->
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= htmlspecialchars($f['type']) ?>">
                    <i class="bi bi-<?= $f['type'] === 'success' ? 'check-circle-fill' : ($f['type'] === 'danger' ? 'exclamation-triangle-fill' : 'info-circle-fill') ?>"></i>
                    <span><?= htmlspecialchars($f['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- FORM -->
            <form method="POST" autocomplete="off" id="loginForm" novalidate>
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                <!-- EMAIL -->
                <div class="field">
                    <label for="email">Email Address</label>
                    <div class="field-wrap <?= $error ? 'error' : '' ?>">
                        <i class="bi bi-envelope-fill"></i>
                        <input type="email" id="email" name="email"
                               placeholder="you@company.com"
                               value="<?= htmlspecialchars($email) ?>"
                               required autofocus autocomplete="email" inputmode="email">
                    </div>
                </div>

                <!-- PASSWORD -->
                <div class="field">
                    <label for="password">Password</label>
                    <div class="field-wrap <?= $error ? 'error' : '' ?>">
                        <i class="bi bi-lock-fill"></i>
                        <input type="password" id="password" name="password"
                               placeholder="Enter your password"
                               required autocomplete="current-password">
                        <button type="button" class="field-action" id="togglePwd" title="Show password" tabindex="-1">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                    <div class="capslock-hint" id="capsHint">
                        <i class="bi bi-exclamation-triangle-fill"></i> Caps Lock is ON
                    </div>
                </div>

                <!-- REMEMBER + FORGOT -->
                <div class="field-row">
                    <label class="checkbox-wrap">
                        <input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>>
                        <span class="checkbox-box"><i class="bi bi-check-lg"></i></span>
                        Remember this device
                    </label>
                    <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                </div>

                <!-- SUBMIT -->
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-label">
                        <i class="bi bi-arrow-right-circle-fill"></i> Continue to OTP
                    </span>
                    <span class="btn-spinner"><span class="spinner"></span></span>
                </button>

                <!-- INFO -->
                <div class="info-banner">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>After your password is verified, we'll send a <strong>6-digit OTP</strong> to your email. The code expires in 10 minutes.</span>
                </div>
            </form>

            <!-- HELP -->
            <div class="auth-help">
                Trouble signing in? Contact your
                <a href="mailto:support@<?= htmlspecialchars(parse_url('https://' . ($_SERVER['HTTP_HOST'] ?? 'company.com'), PHP_URL_HOST)) ?>">system administrator</a>
            </div>

        </div>
    </div>

</div>

<script src="/work-portal/assets/js/admin-pages/index.js"></script>

</body>
</html>
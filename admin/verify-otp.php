<?php
/**
 * Verify OTP — Step 2 of login (ULTRA PREMIUM v3.0)
 * Split layout · 6-box OTP input · Auto-advance · Countdown timer
 * Theme toggle · Branding support · Matches login design
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$email = $_SESSION['otp_email'] ?? '';
if (empty($email)) {
    set_flash('warning', 'Please enter your email and password first.');
    redirect(BASE_URL . '/admin/login.php');
}

$otpAge = time() - ($_SESSION['otp_created_at'] ?? 0);
if ($otpAge > 900) {
    unset($_SESSION['otp_email'], $_SESSION['otp_user_id'], $_SESSION['otp_user_name'],
          $_SESSION['otp_user_role'], $_SESSION['otp_user_level'], $_SESSION['otp_created_at'], $_SESSION['dev_otp']);
    set_flash('warning', 'Session expired. Please login again.');
    redirect(BASE_URL . '/admin/login.php');
}

// ============================================================
// BRANDING FROM SIDEBAR SETTINGS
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
} catch (Exception $e) {}

function _brand_url($path) {
    if (!$path) return '';
    return preg_match('#^https?://#i', $path) ? $path : '/' . ltrim($path, '/');
}
$logoUrl    = _brand_url($brand['logo']);
$faviconUrl = _brand_url($brand['favicon'] ?: $brand['logo']);

// ============================================================
// HANDLE POST
// ============================================================
$error = '';
$success = '';
$resendCooldown = (int)($_SESSION['otp_resend_at'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) {
        try { verify_csrf(); } catch (Exception $e) {}
    }

    // ---- RESEND ----
    if (isset($_POST['resend'])) {
        $elapsed = time() - ($_SESSION['otp_created_at'] ?? 0);
        if ($elapsed < 30) {
            set_flash('warning', 'Please wait ' . (30 - $elapsed) . 's before requesting a new code.');
            redirect(BASE_URL . '/admin/verify-otp.php');
        }

        $otp = generateOTP();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . (defined('OTP_EXPIRY_MINUTES') ? OTP_EXPIRY_MINUTES : 10) . ' minutes'));

        try {
            $pdo->prepare("DELETE FROM otp_tokens WHERE email = ?")->execute([$email]);
            $pdo->prepare("INSERT INTO otp_tokens (email, otp_code, expires_at) VALUES (?, ?, ?)")
                ->execute([$email, $otp, $expiresAt]);
        } catch (Exception $e) {}

        unset($_SESSION['dev_otp']);
        sendOTPEmail($email, $otp);

        $_SESSION['otp_created_at'] = time();
        set_flash('success', 'New OTP sent to your email.');
        redirect(BASE_URL . '/admin/verify-otp.php');
    }

    // ---- VERIFY ----
    // Support both single input `otp` and 6-box `otp[]` array
    if (isset($_POST['otp']) && is_array($_POST['otp'])) {
        $otp = implode('', array_map(fn($v) => preg_replace('/\D/', '', (string)$v), $_POST['otp']));
    } else {
        $otp = trim($_POST['otp'] ?? '');
    }

    if (strlen($otp) !== 6 || !ctype_digit($otp)) {
        $error = 'Please enter a valid 6-digit OTP.';
    } else {
        $phpNow = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("
            SELECT * FROM otp_tokens
            WHERE email = ?
              AND otp_code = ?
              AND is_used = 0
              AND expires_at > ?
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$email, $otp, $phpNow]);
        $token = $stmt->fetch();

        if (!$token) {
            $error = 'Invalid or expired OTP. Please try again.';
        } else {
            $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = ?")->execute([$token['id']]);

            $stmt = $pdo->prepare("
                SELECT u.*, r.name AS role_name, r.level AS role_level
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.email = ?
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                login_user($user, false);
                unset(
                    $_SESSION['otp_email'], $_SESSION['otp_user_id'], $_SESSION['otp_user_name'],
                    $_SESSION['otp_user_role'], $_SESSION['otp_user_level'], $_SESSION['otp_created_at'],
                    $_SESSION['dev_otp'], $_SESSION['otp_resend_at']
                );
                if (function_exists('log_audit')) {
                    log_audit('login', 'auth', 'user', $user['id'], null, null, 'User logged in via OTP');
                }
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                $error = 'User account not found.';
            }
        }
    }
}

$flashes = get_flashes();
$devOtp = $_SESSION['dev_otp'] ?? null;
$userName = $_SESSION['otp_user_name'] ?? 'User';

// Mask email — show first 2 chars, then ***
$maskedEmail = $email;
if (strpos($email, '@') !== false) {
    [$local, $domain] = explode('@', $email, 2);
    $localLen = strlen($local);
    if ($localLen > 2) {
        $maskedEmail = substr($local, 0, 2) . str_repeat('•', min($localLen - 2, 5)) . '@' . $domain;
    }
}

// Countdown (seconds remaining until OTP expires)
$secondsLeft = max(0, 900 - (time() - ($_SESSION['otp_created_at'] ?? time())));
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="<?= htmlspecialchars($brand['bg_from']) ?>">
<title>Verify OTP · <?= htmlspecialchars($brand['name']) ?></title>

<?php if ($faviconUrl): ?>
<link rel="icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconUrl) ?>">
<?php endif; ?>

<script src="/work-portal/assets/js/admin-pages/verify-otp.js"></script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
/* ============================================================
   THEME TOKENS (matches login page)
   ============================================================ */
:root {
    --accent: <?= htmlspecialchars($brand['accent']) ?>;
    --brand-from: <?= htmlspecialchars($brand['bg_from']) ?>;
    --brand-to: <?= htmlspecialchars($brand['bg_to']) ?>;
    --primary: #2563eb;
    --primary-2: #7c3aed;
    --danger: #dc2626;
    --success: #10b981;
    --amber: #f59e0b;

    --bg-0: #ffffff;
    --bg-1: #fafbff;
    --bg-2: #f1f5f9;
    --card: #ffffff;
    --card-elev: #ffffff;
    --text: #0a0f1a;
    --text-2: #1e293b;
    --muted: #64748b;
    --muted-2: #94a3b8;
    --border: #e2e8f0;
    --border-2: #f1f5f9;
    --input-bg: #f8fafc;
    --shadow-sm: 0 1px 2px rgba(15,23,42,0.04);
    --shadow-md: 0 4px 16px rgba(15,23,42,0.08);
    --shadow-lg: 0 20px 50px rgba(15,23,42,0.12);
    --shadow-xl: 0 32px 80px rgba(15,23,42,0.16);
}
[data-theme="dark"] {
    --bg-0: #06080d;
    --bg-1: #0a0f1a;
    --bg-2: #0f172a;
    --card: #0f1a2e;
    --card-elev: #141f38;
    --text: #f8fafc;
    --text-2: #e2e8f0;
    --muted: #94a3b8;
    --muted-2: #64748b;
    --border: #1e293b;
    --border-2: #16223d;
    --input-bg: #0a0f1a;
    --shadow-sm: 0 1px 2px rgba(0,0,0,0.3);
    --shadow-md: 0 4px 16px rgba(0,0,0,0.4);
    --shadow-lg: 0 20px 50px rgba(0,0,0,0.5);
    --shadow-xl: 0 32px 80px rgba(0,0,0,0.6);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { min-height: 100vh; }

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
    background: var(--bg-1);
    color: var(--text);
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    overflow-x: hidden;
    transition: background 0.4s ease, color 0.4s ease;
}

/* ============================================================
   AMBIENT BACKGROUND
   ============================================================ */
.bg-canvas {
    position: fixed; inset: 0; z-index: 0;
    overflow: hidden; pointer-events: none;
}
.orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(90px);
    opacity: 0.5;
    will-change: transform;
}
.orb-1 {
    width: 620px; height: 620px;
    background: radial-gradient(circle, var(--primary), transparent 70%);
    top: -18%; left: -8%;
    animation: orbFloat1 22s ease-in-out infinite;
}
.orb-2 {
    width: 520px; height: 520px;
    background: radial-gradient(circle, var(--primary-2), transparent 70%);
    top: 30%; right: -12%;
    animation: orbFloat2 26s ease-in-out infinite;
}
.orb-3 {
    width: 460px; height: 460px;
    background: radial-gradient(circle, var(--accent), transparent 70%);
    bottom: -20%; left: 25%;
    animation: orbFloat3 20s ease-in-out infinite;
    opacity: 0.35;
}
[data-theme="dark"] .orb { opacity: 0.3; }
[data-theme="dark"] .orb-3 { opacity: 0.22; }

@keyframes orbFloat1 {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(80px,60px) scale(1.15); }
    66% { transform: translate(-40px,100px) scale(0.95); }
}
@keyframes orbFloat2 {
    0%,100% { transform: translate(0,0) scale(1); }
    50% { transform: translate(-100px,80px) scale(1.1); }
}
@keyframes orbFloat3 {
    0%,100% { transform: translate(0,0) scale(1); }
    50% { transform: translate(60px,-80px) scale(1.2); }
}

.noise {
    position: absolute; inset: 0; opacity: 0.035;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' /%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' /%3E%3C/svg%3E");
    pointer-events: none;
    mix-blend-mode: overlay;
}
[data-theme="dark"] .noise { opacity: 0.06; }

.grid-dots {
    position: absolute; inset: 0;
    background-image: radial-gradient(circle, var(--muted-2) 1px, transparent 1px);
    background-size: 32px 32px;
    opacity: 0.15;
    mask-image: radial-gradient(ellipse 70% 60% at 50% 50%, #000, transparent);
    -webkit-mask-image: radial-gradient(ellipse 70% 60% at 50% 50%, #000, transparent);
}
[data-theme="dark"] .grid-dots { opacity: 0.1; }

/* ============================================================
   TOP CONTROLS
   ============================================================ */
.top-controls {
    position: fixed; top: 20px; right: 24px;
    z-index: 100; display: flex; gap: 8px;
}
.ctrl-btn {
    width: 42px; height: 42px;
    border-radius: 12px;
    background: rgba(255,255,255,0.7);
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    border: 1px solid rgba(15,23,42,0.06);
    color: var(--text-2);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 16px;
    transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
    box-shadow: var(--shadow-sm);
}
.ctrl-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    color: var(--primary);
    border-color: rgba(37,99,235,0.25);
}
[data-theme="dark"] .ctrl-btn {
    background: rgba(15,26,46,0.7);
    border-color: rgba(255,255,255,0.08);
    color: var(--text-2);
}
[data-theme="dark"] .ctrl-btn:hover { color: var(--accent); }
.ctrl-btn .bi-sun-fill { display: none; }
[data-theme="dark"] .ctrl-btn .bi-sun-fill { display: block; }
[data-theme="dark"] .ctrl-btn .bi-moon-stars-fill { display: none; }

/* ============================================================
   LAYOUT
   ============================================================ */
.auth-shell {
    position: relative; z-index: 1;
    min-height: 100vh;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    padding: 24px; gap: 24px;
    max-width: 1560px; margin: 0 auto;
    align-items: stretch;
}

/* ============================================================
   LEFT: BRAND PANEL
   ============================================================ */
.brand-panel {
    position: relative;
    border-radius: 28px;
    background: linear-gradient(155deg, var(--brand-from) 0%, var(--primary) 55%, var(--primary-2) 100%);
    color: #fff;
    padding: 56px 52px;
    overflow: hidden;
    display: flex; flex-direction: column; justify-content: space-between;
    box-shadow: 0 24px 60px rgba(37,99,235,0.28);
    isolation: isolate;
}
.brand-panel::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(circle at 20% 15%, rgba(255,255,255,0.18), transparent 40%),
        radial-gradient(circle at 85% 80%, rgba(124,58,237,0.35), transparent 50%);
    z-index: -1;
}
.brand-panel::after {
    content: '';
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
    background-size: 48px 48px;
    mask-image: radial-gradient(ellipse 100% 80% at 50% 50%, #000, transparent);
    -webkit-mask-image: radial-gradient(ellipse 100% 80% at 50% 50%, #000, transparent);
    z-index: -1;
}
.brand-panel-inner { position: relative; z-index: 2; }

.brand-logo-card {
    display: inline-flex; align-items: center; gap: 14px;
    padding: 12px 20px 12px 12px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 16px;
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    margin-bottom: 56px;
    transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
}
.brand-logo-card:hover { transform: translateY(-2px); }
.brand-logo-card-icon {
    width: 48px; height: 48px;
    border-radius: 12px;
    background: rgba(255,255,255,0.15);
    display: flex; align-items: center; justify-content: center;
    overflow: hidden; flex-shrink: 0;
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.2), 0 6px 18px rgba(0,0,0,0.2);
}
.brand-logo-card-icon img {
    width: 100%; height: 100%;
    object-fit: contain; padding: 6px;
}
.brand-logo-card-icon i { font-size: 24px; color: #fff; }
.brand-logo-card-text strong {
    display: block; font-size: 15px; font-weight: 800;
    letter-spacing: -0.3px; line-height: 1.2;
}
.brand-logo-card-text small {
    font-size: 10.5px; opacity: 0.7;
    letter-spacing: 0.8px; text-transform: uppercase; font-weight: 600;
}

/* HERO */
.brand-heading h1 {
    font-size: clamp(34px, 3.4vw, 46px);
    font-weight: 900; line-height: 1.08;
    letter-spacing: -1.5px; margin-bottom: 20px; color: #fff;
}
.brand-heading h1 em {
    font-family: 'Instrument Serif', serif;
    font-style: italic; font-weight: 400;
    background: linear-gradient(120deg, #fff 30%, #a5b4fc 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    padding-right: 4px;
}
.brand-heading p {
    font-size: 15px; line-height: 1.65;
    opacity: 0.8; max-width: 460px;
    color: #e0e7ff; margin-bottom: 44px;
}

/* Steps visual */
.verify-steps {
    display: flex; flex-direction: column;
    gap: 20px; margin-bottom: 40px;
    max-width: 460px;
}
.v-step {
    display: flex; align-items: flex-start; gap: 16px;
    padding: 16px 18px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
}
.v-step.done {
    background: rgba(16,185,129,0.1);
    border-color: rgba(16,185,129,0.3);
}
.v-step.active {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.25);
    box-shadow: 0 8px 24px rgba(255,255,255,0.08);
}
.v-step-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: 15px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.15);
    color: #fff;
    transition: all 0.3s;
}
.v-step.done .v-step-icon {
    background: rgba(16,185,129,0.25);
    border-color: rgba(16,185,129,0.4);
    color: #86efac;
}
.v-step.active .v-step-icon {
    background: linear-gradient(135deg, #fff, #e0e7ff);
    color: var(--primary);
    box-shadow: 0 6px 16px rgba(255,255,255,0.3);
}
.v-step-text strong {
    display: block; font-size: 14px;
    font-weight: 700; color: #fff;
    margin-bottom: 3px;
    letter-spacing: -0.1px;
}
.v-step-text small {
    font-size: 12.5px; opacity: 0.7;
    color: #e0e7ff; line-height: 1.4;
}

/* SECURITY BADGE */
.security-badge {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 18px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 14px;
    max-width: 460px;
    margin-bottom: 40px;
}
.security-badge-icon {
    width: 40px; height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, rgba(16,185,129,0.25), rgba(16,185,129,0.1));
    border: 1px solid rgba(16,185,129,0.35);
    display: flex; align-items: center; justify-content: center;
    color: #6ee7b7; font-size: 17px;
    flex-shrink: 0;
}
.security-badge-text strong {
    display: block; font-size: 13px;
    font-weight: 700; color: #fff;
    margin-bottom: 2px;
}
.security-badge-text small {
    font-size: 11.5px; opacity: 0.65;
    color: #e0e7ff;
}

/* FOOTER */
.brand-footer {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; padding-top: 24px;
    border-top: 1px solid rgba(255,255,255,0.12);
    flex-wrap: wrap;
}
.trust-badges {
    display: flex; align-items: center;
    gap: 18px; flex-wrap: wrap;
}
.trust-item {
    display: flex; align-items: center; gap: 6px;
    font-size: 11.5px;
    color: rgba(255,255,255,0.7);
    font-weight: 600; letter-spacing: 0.2px;
}
.trust-item i { color: #86efac; font-size: 13px; }

/* ============================================================
   RIGHT: FORM PANEL
   ============================================================ */
.form-panel {
    display: flex; align-items: center; justify-content: center;
    padding: 24px; position: relative;
}
.form-card {
    width: 100%; max-width: 460px;
    animation: cardIn 0.7s cubic-bezier(0.4, 0, 0.2, 1) both;
}
@keyframes cardIn {
    from { opacity: 0; transform: translateY(24px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* Mobile logo */
.mobile-logo {
    display: none;
    align-items: center; gap: 12px;
    padding: 12px 16px;
    background: linear-gradient(135deg, var(--brand-from), var(--primary));
    border-radius: 14px; color: #fff;
    margin-bottom: 24px;
    box-shadow: 0 12px 32px rgba(37,99,235,0.25);
}
.mobile-logo-icon {
    width: 40px; height: 40px;
    border-radius: 10px;
    background: rgba(255,255,255,0.15);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; overflow: hidden;
}
.mobile-logo-icon img { width: 100%; height: 100%; object-fit: contain; padding: 5px; }
.mobile-logo-icon i { font-size: 18px; }
.mobile-logo-text strong { font-size: 15px; font-weight: 800; display: block; line-height: 1.2; }
.mobile-logo-text small { font-size: 10.5px; opacity: 0.8; letter-spacing: 0.5px; text-transform: uppercase; }

/* Steps tracker */
.steps {
    display: flex; align-items: center; gap: 12px;
    margin-bottom: 32px;
}
.step-item {
    display: flex; align-items: center; gap: 8px;
    font-size: 11.5px; font-weight: 700;
    color: var(--muted-2);
    text-transform: uppercase; letter-spacing: 0.6px;
}
.step-num {
    width: 24px; height: 24px;
    border-radius: 50%;
    background: var(--border);
    color: var(--muted);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 800;
    flex-shrink: 0;
    transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
}
.step-item.done { color: var(--success); }
.step-item.done .step-num {
    background: linear-gradient(135deg, var(--success), #059669);
    color: #fff;
    box-shadow: 0 4px 12px rgba(16,185,129,0.3);
}
.step-item.active { color: var(--primary); }
.step-item.active .step-num {
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    color: #fff;
    box-shadow: 0 6px 16px rgba(37,99,235,0.35);
    transform: scale(1.05);
}
.step-divider {
    flex: 1; height: 2px;
    background: var(--border);
    border-radius: 2px;
    position: relative; overflow: hidden;
}
.step-divider.done::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(90deg, var(--success), var(--success));
    border-radius: 2px;
}
.step-divider.active::after {
    content: '';
    position: absolute; inset: 0;
    width: 40%;
    background: linear-gradient(90deg, var(--primary), var(--primary-2));
    border-radius: 2px;
    animation: stepFlow 2s ease-in-out infinite;
}
@keyframes stepFlow {
    0%, 100% { transform: translateX(0); opacity: 0.6; }
    50% { transform: translateX(150%); opacity: 1; }
}

/* Heading */
.form-heading { margin-bottom: 32px; }
.form-heading h2 {
    font-size: 28px; font-weight: 900;
    color: var(--text);
    letter-spacing: -0.8px;
    margin-bottom: 8px;
    line-height: 1.2;
}
.form-heading h2 .accent {
    background: linear-gradient(120deg, var(--primary), var(--primary-2));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.form-heading p {
    font-size: 14px; color: var(--muted);
    line-height: 1.55;
}
.form-heading .email-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px;
    background: var(--input-bg);
    border: 1px solid var(--border);
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--text-2);
    margin-top: 10px;
    font-family: 'JetBrains Mono', 'SF Mono', monospace;
    letter-spacing: -0.2px;
}
.form-heading .email-chip i { color: var(--primary); font-size: 12px; }

/* Alerts */
.alert {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 13px 16px;
    border-radius: 12px;
    font-size: 13.5px;
    margin-bottom: 20px;
    font-weight: 500;
    line-height: 1.5;
    animation: alertSlide 0.4s cubic-bezier(0.4,0,0.2,1);
    border: 1px solid;
}
@keyframes alertSlide {
    from { opacity: 0; transform: translateY(-10px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.alert i { font-size: 15px; flex-shrink: 0; margin-top: 2px; }
.alert-danger  { background: rgba(220,38,38,0.08);  color: #b91c1c; border-color: rgba(220,38,38,0.2); }
.alert-success { background: rgba(16,185,129,0.08); color: #047857; border-color: rgba(16,185,129,0.2); }
.alert-warning { background: rgba(245,158,11,0.08); color: #b45309; border-color: rgba(245,158,11,0.2); }
.alert-info    { background: rgba(37,99,235,0.08);  color: #1d4ed8; border-color: rgba(37,99,235,0.2); }
[data-theme="dark"] .alert-danger  { color: #fca5a5; }
[data-theme="dark"] .alert-success { color: #6ee7b7; }
[data-theme="dark"] .alert-warning { color: #fcd34d; }
[data-theme="dark"] .alert-info    { color: #93c5fd; }

/* ============================================================
   OTP BOXES
   ============================================================ */
.otp-field { margin-bottom: 20px; }
.otp-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}
.otp-label > span:first-child {
    font-size: 12px;
    font-weight: 800;
    color: var(--text-2);
    text-transform: uppercase;
    letter-spacing: 0.6px;
}
.otp-timer {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--muted);
    font-family: 'JetBrains Mono', monospace;
    padding: 3px 9px;
    background: var(--input-bg);
    border-radius: 20px;
    border: 1px solid var(--border);
}
.otp-timer i { font-size: 11px; }
.otp-timer.warn { color: var(--amber); border-color: rgba(245,158,11,0.3); background: rgba(245,158,11,0.08); }
.otp-timer.danger { color: var(--danger); border-color: rgba(220,38,38,0.3); background: rgba(220,38,38,0.08); animation: pulse 1.5s infinite; }
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

.otp-boxes {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 10px;
    margin-bottom: 8px;
}
.otp-box {
    width: 100%;
    aspect-ratio: 1;
    max-height: 68px;
    text-align: center;
    font-size: 26px;
    font-weight: 800;
    font-family: 'JetBrains Mono', 'SF Mono', monospace;
    color: var(--text);
    background: var(--input-bg);
    border: 2px solid var(--border);
    border-radius: 14px;
    outline: none;
    transition: all 0.22s cubic-bezier(0.4,0,0.2,1);
    caret-color: var(--primary);
    padding: 0;
}
.otp-box:hover:not(:disabled) { border-color: var(--muted-2); }
.otp-box:focus {
    background: var(--card);
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(37,99,235,0.12), 0 4px 12px rgba(37,99,235,0.1);
    transform: translateY(-1px);
}
.otp-box.filled {
    background: linear-gradient(135deg, rgba(37,99,235,0.06), rgba(124,58,237,0.06));
    border-color: rgba(37,99,235,0.4);
    color: var(--primary);
}
[data-theme="dark"] .otp-box.filled {
    background: linear-gradient(135deg, rgba(96,165,250,0.12), rgba(139,92,246,0.12));
    border-color: rgba(96,165,250,0.4);
    color: var(--accent);
}
.otp-box.error {
    border-color: var(--danger);
    background: rgba(220,38,38,0.05);
    animation: shake 0.4s;
}
.otp-boxes.error .otp-box { border-color: var(--danger); }
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-6px); }
    40%, 80% { transform: translateX(6px); }
}

.otp-hint {
    font-size: 12px;
    color: var(--muted);
    margin-top: 6px;
    text-align: center;
    font-weight: 500;
}

/* DEV OTP */
.dev-otp-card {
    padding: 16px 18px;
    background: linear-gradient(135deg, rgba(245,158,11,0.1), rgba(245,158,11,0.05));
    border: 1.5px dashed var(--amber);
    border-radius: 14px;
    margin-bottom: 20px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.dev-otp-card::before {
    content: 'DEV';
    position: absolute;
    top: 8px; right: 12px;
    font-size: 9.5px;
    font-weight: 900;
    letter-spacing: 1.5px;
    color: var(--amber);
    opacity: 0.6;
}
.dev-otp-title {
    font-size: 11.5px;
    font-weight: 800;
    color: var(--amber);
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 6px;
}
.dev-otp-code {
    font-size: 30px;
    font-weight: 900;
    letter-spacing: 8px;
    color: var(--text);
    font-family: 'JetBrains Mono', monospace;
    margin: 8px 0;
    padding-left: 8px;
}
.dev-otp-hint {
    font-size: 11.5px;
    color: var(--muted);
    font-weight: 500;
}

/* Submit button */
.btn-primary {
    width: 100%;
    padding: 15px 24px;
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    color: #fff;
    border: none;
    border-radius: 13px;
    font-size: 14.5px;
    font-weight: 800;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.25s cubic-bezier(0.4,0,0.2,1);
    box-shadow:
        0 10px 24px rgba(37,99,235,0.3),
        inset 0 1px 0 rgba(255,255,255,0.2);
    position: relative;
    overflow: hidden;
    font-family: inherit;
    letter-spacing: 0.2px;
}
.btn-primary::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, var(--primary-2), var(--primary));
    opacity: 0;
    transition: opacity 0.3s;
}
.btn-primary::after {
    content: '';
    position: absolute; top: 0; left: -100%;
    width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
    transition: left 0.6s;
}
.btn-primary:hover::before { opacity: 1; }
.btn-primary:hover::after { left: 100%; }
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow:
        0 16px 32px rgba(37,99,235,0.4),
        inset 0 1px 0 rgba(255,255,255,0.2);
}
.btn-primary:active { transform: translateY(0); }
.btn-primary > * { position: relative; z-index: 1; }
.btn-primary:disabled { cursor: not-allowed; opacity: 0.85; transform: none; }
.btn-primary.loading .btn-text { opacity: 0; }
.btn-primary.loading .btn-loader { opacity: 1; }
.btn-loader {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    opacity: 0; transition: opacity 0.2s;
    z-index: 2;
}
.spinner {
    width: 20px; height: 20px;
    border: 2.5px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Action row */
.action-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
    gap: 12px;
    flex-wrap: wrap;
}
.action-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: var(--muted);
    text-decoration: none;
    background: transparent;
    border: none;
    cursor: pointer;
    padding: 6px 10px;
    border-radius: 8px;
    transition: all 0.18s;
    font-family: inherit;
}
.action-link:hover {
    color: var(--primary);
    background: rgba(37,99,235,0.06);
}
.action-link:disabled,
.action-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}
.action-link i { font-size: 13px; }
.action-link.primary { color: var(--primary); }
.action-link.primary:hover { background: rgba(37,99,235,0.1); }

/* Info card */
.info-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    background: linear-gradient(135deg, rgba(37,99,235,0.06), rgba(124,58,237,0.06));
    border: 1px solid rgba(37,99,235,0.15);
    border-radius: 13px;
    margin-top: 22px;
    font-size: 12.5px;
    color: var(--text-2);
    line-height: 1.55;
}
.info-card i {
    font-size: 17px;
    color: var(--primary);
    flex-shrink: 0;
    margin-top: 1px;
}
.info-card strong { color: var(--primary); font-weight: 800; }
[data-theme="dark"] .info-card {
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(124,58,237,0.1));
    border-color: rgba(96,165,250,0.2);
}
[data-theme="dark"] .info-card strong { color: #93c5fd; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 1100px) {
    .brand-panel { padding: 44px 40px; }
    .brand-heading h1 { font-size: 34px; }
}
@media (max-width: 900px) {
    .auth-shell {
        grid-template-columns: 1fr;
        padding: 16px; gap: 16px;
    }
    .brand-panel { display: none; }
    .form-panel { padding: 16px 0; }
    .mobile-logo { display: flex; }
    .form-card {
        background: var(--card);
        padding: 32px 28px;
        border-radius: 24px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--border-2);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
    }
    .top-controls { top: 14px; right: 14px; }
    .ctrl-btn { width: 38px; height: 38px; font-size: 15px; }
}
@media (max-width: 480px) {
    .auth-shell { padding: 12px; }
    .form-card { padding: 26px 20px; border-radius: 20px; }
    .form-heading h2 { font-size: 24px; }
    .otp-boxes { gap: 6px; }
    .otp-box { font-size: 20px; border-radius: 11px; max-height: 56px; }
    .step-item { font-size: 10.5px; }
    .dev-otp-code { font-size: 24px; letter-spacing: 6px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>
</head>
<body>

<!-- AMBIENT BACKGROUND -->
<div class="bg-canvas" aria-hidden="true">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grid-dots"></div>
    <div class="noise"></div>
</div>

<!-- TOP CONTROLS -->
<div class="top-controls">
    <button type="button" class="ctrl-btn" id="themeToggle" title="Toggle theme" aria-label="Toggle theme">
        <i class="bi bi-moon-stars-fill"></i>
        <i class="bi bi-sun-fill"></i>
    </button>
</div>

<!-- MAIN SHELL -->
<div class="auth-shell">

    <!-- LEFT: BRAND PANEL -->
    <aside class="brand-panel">
        <div class="brand-panel-inner">

            <div class="brand-logo-card">
                <div class="brand-logo-card-icon">
                    <?php if ($logoUrl): ?>
                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="<?= htmlspecialchars($brand['name']) ?>">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($brand['icon']) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="brand-logo-card-text">
                    <strong><?= htmlspecialchars($brand['name']) ?></strong>
                    <small><?= htmlspecialchars($brand['subtitle']) ?></small>
                </div>
            </div>

            <div class="brand-heading">
                <h1>One step away from <em>your workspace</em></h1>
                <p>We've sent a 6-digit verification code to your email. Enter it below to complete sign-in securely.</p>
            </div>

            <!-- VERIFY STEPS -->
            <div class="verify-steps">
                <div class="v-step done">
                    <div class="v-step-icon"><i class="bi bi-check-lg"></i></div>
                    <div class="v-step-text">
                        <strong>Password verified</strong>
                        <small>Your credentials have been confirmed</small>
                    </div>
                </div>
                <div class="v-step active">
                    <div class="v-step-icon"><i class="bi bi-envelope-check-fill"></i></div>
                    <div class="v-step-text">
                        <strong>Verify your email</strong>
                        <small>Enter the 6-digit code we just sent you</small>
                    </div>
                </div>
                <div class="v-step">
                    <div class="v-step-icon"><i class="bi bi-shield-lock-fill"></i></div>
                    <div class="v-step-text">
                        <strong>Access granted</strong>
                        <small>You'll be redirected to your dashboard</small>
                    </div>
                </div>
            </div>

            <!-- SECURITY BADGE -->
            <div class="security-badge">
                <div class="security-badge-icon"><i class="bi bi-shield-fill-check"></i></div>
                <div class="security-badge-text">
                    <strong>Two-factor authentication</strong>
                    <small>An extra layer of security for your account</small>
                </div>
            </div>
        </div>

        <div class="brand-footer">
            <div class="trust-badges">
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> Encrypted</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> 2FA Active</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i> Secure Session</div>
            </div>
        </div>
    </aside>

    <!-- RIGHT: FORM -->
    <main class="form-panel">
        <div class="form-card">

            <!-- MOBILE LOGO -->
            <div class="mobile-logo">
                <div class="mobile-logo-icon">
                    <?php if ($logoUrl): ?>
                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="">
                    <?php else: ?>
                        <i class="bi <?= htmlspecialchars($brand['icon']) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="mobile-logo-text">
                    <strong><?= htmlspecialchars($brand['name']) ?></strong>
                    <small><?= htmlspecialchars($brand['subtitle']) ?></small>
                </div>
            </div>

            <!-- STEPS -->
            <div class="steps">
                <div class="step-item done">
                    <span class="step-num"><i class="bi bi-check-lg"></i></span> Password
                </div>
                <div class="step-divider done"></div>
                <div class="step-item active">
                    <span class="step-num">2</span> OTP
                </div>
            </div>

            <!-- HEADING -->
            <div class="form-heading">
                <h2>Enter your <span class="accent">verification code</span></h2>
                <p>We sent a 6-digit code to:</p>
                <span class="email-chip"><i class="bi bi-envelope-fill"></i> <?= htmlspecialchars($maskedEmail) ?></span>
            </div>

            <!-- FLASHES -->
            <?php foreach ($flashes as $f): ?>
                <?php
                    $iconMap = [
                        'success' => 'check-circle-fill',
                        'danger'  => 'exclamation-triangle-fill',
                        'error'   => 'exclamation-triangle-fill',
                        'warning' => 'exclamation-triangle-fill',
                        'info'    => 'info-circle-fill',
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

            <!-- DEV OTP -->
            <?php if ($devOtp): ?>
                <div class="dev-otp-card">
                    <div class="dev-otp-title">⚙ Dev mode · SMTP failed</div>
                    <div class="dev-otp-code"><?= htmlspecialchars($devOtp) ?></div>
                    <div class="dev-otp-hint">Use this code to continue</div>
                </div>
            <?php endif; ?>

            <!-- FORM -->
            <form method="POST" autocomplete="off" id="otpForm" novalidate>
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                <div class="otp-field">
                    <div class="otp-label">
                        <span>Verification Code</span>
                        <span class="otp-timer" id="timer" data-seconds="<?= (int)$secondsLeft ?>">
                            <i class="bi bi-clock"></i>
                            <span id="timerText">--:--</span>
                        </span>
                    </div>

                    <div class="otp-boxes" id="otpBoxes">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="0" aria-label="Digit 1" autocomplete="one-time-code">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="1" aria-label="Digit 2">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="2" aria-label="Digit 3">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="3" aria-label="Digit 4">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="4" aria-label="Digit 5">
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="5" aria-label="Digit 6">
                    </div>
                    <!-- Hidden combined value posted to PHP -->
                    <input type="hidden" name="otp" id="otpHidden" value="">

                    <div class="otp-hint">
                        <i class="bi bi-info-circle"></i> Paste anywhere to auto-fill
                    </div>
                </div>

                <button type="submit" class="btn-primary" id="submitBtn">
                    <span class="btn-text" style="display:inline-flex;align-items:center;gap:8px;">
                        <i class="bi bi-shield-lock-fill"></i> Verify & sign in
                    </span>
                    <span class="btn-loader"><span class="spinner"></span></span>
                </button>

                <!-- ACTION ROW -->
                <div class="action-row">
                    <form method="POST" style="display:contents;">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <button type="submit" name="resend" value="1"
                                class="action-link primary" id="resendBtn"
                                <?= $otpAge < 30 ? 'disabled' : '' ?>>
                            <i class="bi bi-arrow-clockwise"></i>
                            <span id="resendText">Resend code</span>
                        </button>
                    </form>
                    <a href="login.php" class="action-link">
                        <i class="bi bi-arrow-left"></i> Change email
                    </a>
                </div>
            </form>

            <!-- INFO -->
            <div class="info-card">
                <i class="bi bi-shield-check"></i>
                <span>The code expires in <strong>15 minutes</strong>. Never share it with anyone — our team will never ask for it.</span>
            </div>

        </div>
    </main>
</div>

<script>
(function() {
    'use strict';

    /* ============================================================
       THEME TOGGLE
       ============================================================ */
    document.getElementById('themeToggle')?.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme');
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('login_theme', next); } catch(e) {}
    });

    /* ============================================================
       OTP INPUT BEHAVIOR
       ============================================================ */
    const boxes     = Array.from(document.querySelectorAll('.otp-box'));
    const hidden    = document.getElementById('otpHidden');
    const form      = document.getElementById('otpForm');
    const submitBtn = document.getElementById('submitBtn');
    const otpBoxes  = document.getElementById('otpBoxes');

    function syncHidden() {
        hidden.value = boxes.map(b => b.value.replace(/\D/g, '')).join('');
    }

    function updateFilled() {
        boxes.forEach(b => b.classList.toggle('filled', b.value !== ''));
        otpBoxes.classList.remove('error');
    }

    function focusIndex(i) {
        if (i >= 0 && i < boxes.length) {
            boxes[i].focus();
            boxes[i].select?.();
        }
    }

    boxes.forEach((box, i) => {
        // Handle input
        box.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length > 1) v = v.slice(-1); // take last digit
            e.target.value = v;
            updateFilled();
            syncHidden();
            if (v && i < boxes.length - 1) focusIndex(i + 1);
            if (boxes.every(b => b.value)) {
                // All filled — focus submit for keyboard users
                setTimeout(() => submitBtn.focus(), 50);
            }
        });

        // Handle backspace
        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace') {
                if (!box.value && i > 0) {
                    e.preventDefault();
                    boxes[i - 1].value = '';
                    updateFilled();
                    syncHidden();
                    focusIndex(i - 1);
                } else if (box.value) {
                    box.value = '';
                    updateFilled();
                    syncHidden();
                }
            }
            if (e.key === 'ArrowLeft' && i > 0) focusIndex(i - 1);
            if (e.key === 'ArrowRight' && i < boxes.length - 1) focusIndex(i + 1);
            if (e.key === 'Delete') {
                box.value = '';
                updateFilled();
                syncHidden();
            }
            // Enter submits
            if (e.key === 'Enter' && boxes.every(b => b.value)) {
                e.preventDefault();
                form.requestSubmit?.() || form.submit();
            }
        });

        // Select on focus
        box.addEventListener('focus', () => box.select?.());

        // Paste handler — works on any box
        box.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text')
                .replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            for (let k = 0; k < 6; k++) {
                boxes[k].value = pasted[k] || '';
            }
            updateFilled();
            syncHidden();
            const next = Math.min(pasted.length, 5);
            focusIndex(next);
        });
    });

    // Global paste (in case focus is elsewhere on page)
    document.addEventListener('paste', (e) => {
        if (document.activeElement?.classList.contains('otp-box')) return;
        const pasted = (e.clipboardData || window.clipboardData).getData('text')
            .replace(/\D/g, '');
        if (pasted.length === 6) {
            for (let k = 0; k < 6; k++) boxes[k].value = pasted[k];
            updateFilled();
            syncHidden();
            focusIndex(5);
        }
    });

    /* ============================================================
       FORM SUBMIT
       ============================================================ */
    form.addEventListener('submit', (e) => {
        syncHidden();
        if (hidden.value.length !== 6) {
            e.preventDefault();
            otpBoxes.classList.add('error');
            const firstEmpty = boxes.find(b => !b.value);
            firstEmpty?.focus();
            return;
        }
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        setTimeout(() => {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }, 10000);
    });

    /* ============================================================
       AUTOFOCUS FIRST BOX
       ============================================================ */
    if (!boxes.some(b => b.value)) {
        setTimeout(() => boxes[0].focus(), 200);
    } else {
        focusIndex(boxes.length - 1);
    }

    /* ============================================================
       COUNTDOWN TIMER
       ============================================================ */
    const timerEl   = document.getElementById('timer');
    const timerText = document.getElementById('timerText');
    let secondsLeft = parseInt(timerEl?.dataset.seconds || '0', 10);

    function renderTimer() {
        if (!timerEl || !timerText) return;
        if (secondsLeft <= 0) {
            timerText.textContent = 'Expired';
            timerEl.classList.remove('warn');
            timerEl.classList.add('danger');
            return;
        }
        const m = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
        const s = String(secondsLeft % 60).padStart(2, '0');
        timerText.textContent = `${m}:${s}`;
        timerEl.classList.toggle('warn', secondsLeft <= 300 && secondsLeft > 60);
        timerEl.classList.toggle('danger', secondsLeft <= 60);
    }

    if (secondsLeft > 0) {
        renderTimer();
        const interval = setInterval(() => {
            secondsLeft--;
            renderTimer();
            if (secondsLeft <= 0) clearInterval(interval);
        }, 1000);
    }

    /* ============================================================
       RESEND COOLDOWN
       ============================================================ */
    const resendBtn  = document.getElementById('resendBtn');
    const resendText = document.getElementById('resendText');
    let cooldown = Math.max(0, 30 - Math.floor((Date.now() / 1000) - <?= (int)($_SESSION['otp_created_at'] ?? time()) ?>));

    function renderResend() {
        if (!resendBtn) return;
        if (cooldown > 0) {
            resendBtn.disabled = true;
            resendText.textContent = `Resend in ${cooldown}s`;
        } else {
            resendBtn.disabled = false;
            resendText.textContent = 'Resend code';
        }
    }

    if (cooldown > 0) {
        renderResend();
        const ri = setInterval(() => {
            cooldown--;
            renderResend();
            if (cooldown <= 0) clearInterval(ri);
        }, 1000);
    } else {
        renderResend();
    }

    /* ============================================================
       MOUSE PARALLAX ON ORBS
       ============================================================ */
    if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        const orbs = document.querySelectorAll('.orb');
        let ticking = false;
        document.addEventListener('mousemove', (e) => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                const x = (e.clientX / window.innerWidth - 0.5);
                const y = (e.clientY / window.innerHeight - 0.5);
                orbs.forEach((o, i) => {
                    const depth = (i + 1) * 12;
                    o.style.marginLeft = (x * depth) + 'px';
                    o.style.marginTop  = (y * depth) + 'px';
                });
                ticking = false;
            });
        });
    }

})();
</script>

</body>
</html>
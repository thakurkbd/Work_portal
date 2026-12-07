<?php
/**
 * Public Contact Page — FINAL
 * - Admin-managed content
 * - Modern hero + form + info cards
 * - Font consistency + dark mode
 */

require_once __DIR__ . '/../config/database.php';

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// ============================================================
// FONT CONSISTENCY
// ============================================================
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

// ============================================================
// LOAD PAGE SETTINGS
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM contact_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$heroBadge     = $s('hero_badge', 'Get in Touch');
$heroTitle     = $s('hero_title', 'Contact Us');
$heroSubtitle  = $s('hero_subtitle', "Have a question, feedback, or just want to say hello?");

$formTitle     = $s('form_title', 'Send us a Message');
$formBtnText   = $s('form_btn_text', 'Send Message');
$formSuccess   = $s('form_success', "Thank you! Your message has been sent.");
$showMobile    = $s('form_show_mobile', '1') === '1';
$showSubject   = $s('form_show_subject', '1') === '1';

$infoTitle     = $s('info_title', 'Contact Information');
$showHours     = $s('info_show_hours', '1') === '1';

$ctaEnabled    = $s('cta_enabled', '1') === '1';

// ============================================================
// HANDLE FORM SUBMIT
// ============================================================
$success = '';
$error   = '';
$old     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']    = trim($_POST['name'] ?? '');
    $old['email']   = trim($_POST['email'] ?? '');
    $old['mobile']  = trim($_POST['mobile'] ?? '');
    $old['subject'] = trim($_POST['subject'] ?? '');
    $old['message'] = trim($_POST['message'] ?? '');

    if (empty($old['name'])) $error = 'Name is required';
    elseif (empty($old['email']) || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $error = 'Valid email required';
    elseif (empty($old['message'])) $error = 'Message is required';
    elseif (strlen($old['message']) < 10) $error = 'Message must be at least 10 characters';
    else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, mobile, subject, message, ip_address) VALUES (?,?,?,?,?,?)");
            $stmt->execute([
                $old['name'],
                $old['email'],
                $old['mobile'] ?: null,
                $old['subject'] ?: 'General Inquiry',
                $old['message'],
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);

            // Admin notifications (safe)
            try {
                $admins = $pdo->query("
                    SELECT id FROM users
                    WHERE role_id IN (SELECT id FROM roles WHERE name IN ('admin','super_admin'))
                    AND is_active = 1
                    LIMIT 5
                ")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($admins as $a) {
                    $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?,?,?,?,?,?)")
                        ->execute([
                            $a['id'],
                            'New Contact Message',
                            $old['name'] . ': ' . substr($old['message'], 0, 60),
                            'contact',
                            '/work-portal/admin/contact-messages.php',
                            'info'
                        ]);
                }
            } catch (Exception $e) {}

            $success = $formSuccess;
            $old = [];
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$pageTitle  = 'Contact Us';
$activePage = 'contact';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="ct-hero">
    <div class="ct-hero-blobs">
        <div class="ct-blob ct-blob-1"></div>
        <div class="ct-blob ct-blob-2"></div>
        <div class="ct-blob ct-blob-3"></div>
    </div>
    <div class="ct-hero-grid"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div class="ct-hero-inner">
            <?php if ($heroBadge): ?>
                <div class="ct-hero-badge">
                    <span class="ct-live-dot"></span>
                    <?= e($heroBadge) ?>
                </div>
            <?php endif; ?>

            <h1 class="ct-hero-title">
                <span class="ct-gradient-text"><?= e($heroTitle) ?></span>
            </h1>

            <p class="ct-hero-subtitle"><?= e($heroSubtitle) ?></p>

            <div class="ct-hero-quick">
                <a href="#contact-form" class="ct-btn-primary">
                    <i class="bi bi-envelope-fill"></i> Send a Message
                </a>
                <a href="<?= e($s('cta_btn_link', 'careers.php')) ?>" class="ct-btn-ghost">
                    <i class="bi bi-briefcase-fill"></i> View Careers
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     MAIN
     ============================================================ -->
<section class="ct-section" id="contact-form">
    <div class="container">
        <div class="ct-layout">

            <!-- ========== FORM ========== -->
            <div class="ct-form-card">
                <div class="ct-form-head">
                    <div class="ct-form-icon"><i class="bi bi-chat-dots-fill"></i></div>
                    <div>
                        <h2 class="ct-form-title"><?= e($formTitle) ?></h2>
                        <p class="ct-form-sub">Fill the form — we'll reply within 24 hours</p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="ct-alert ct-alert-success">
                        <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="ct-alert ct-alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="ct-form-grid">
                        <div class="ct-fg">
                            <label>Full Name <span>*</span></label>
                            <div class="ct-input-wrap">
                                <i class="bi bi-person-fill"></i>
                                <input type="text" name="name" required
                                       value="<?= e($old['name'] ?? '') ?>"
                                       placeholder="Your name">
                            </div>
                        </div>

                        <div class="ct-fg">
                            <label>Email <span>*</span></label>
                            <div class="ct-input-wrap">
                                <i class="bi bi-envelope-fill"></i>
                                <input type="email" name="email" required
                                       value="<?= e($old['email'] ?? '') ?>"
                                       placeholder="you@example.com">
                            </div>
                        </div>

                        <?php if ($showMobile): ?>
                        <div class="ct-fg">
                            <label>Mobile</label>
                            <div class="ct-input-wrap">
                                <i class="bi bi-telephone-fill"></i>
                                <input type="tel" name="mobile"
                                       value="<?= e($old['mobile'] ?? '') ?>"
                                       placeholder="+91 98765 43210">
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($showSubject): ?>
                        <div class="ct-fg">
                            <label>Subject</label>
                            <div class="ct-input-wrap">
                                <i class="bi bi-tag-fill"></i>
                                <input type="text" name="subject"
                                       value="<?= e($old['subject'] ?? '') ?>"
                                       placeholder="General Inquiry">
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="ct-fg ct-fg-full">
                            <label>Message <span>*</span></label>
                            <div class="ct-input-wrap">
                                <i class="bi bi-chat-left-text-fill"></i>
                                <textarea name="message" rows="6" required
                                          placeholder="Tell us how we can help..."><?= e($old['message'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="ct-fg-full">
                            <button type="submit" class="ct-submit">
                                <i class="bi bi-send-fill"></i> <?= e($formBtnText) ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ========== INFO ========== -->
            <div class="ct-sidebar">
                <div class="ct-info-card">
                    <h3 class="ct-info-title"><?= e($infoTitle) ?></h3>

                    <div class="ct-info-list">
                        <?php
                        $infoItems = ['address', 'email', 'phone'];
                        if ($showHours) $infoItems[] = 'hours';
                        foreach ($infoItems as $key):
                            $icon  = $s("info_{$key}_icon");
                            $label = $s("info_{$key}_label");
                            $value = $s("info_{$key}_value");
                            $color = $s("info_{$key}_color", '#2563EB');
                            if (!$label || !$value) continue;
                        ?>
                            <div class="ct-info-item">
                                <div class="ct-info-icon" style="background: <?= e($color) ?>15; color: <?= e($color) ?>;">
                                    <i class="bi <?= e($icon ?: 'bi-info-circle-fill') ?>"></i>
                                </div>
                                <div class="ct-info-body">
                                    <div class="ct-info-label"><?= e($label) ?></div>
                                    <div class="ct-info-value"><?= e($value) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($ctaEnabled): ?>
                <div class="ct-cta-card">
                    <div class="ct-cta-icon"><i class="bi bi-briefcase-fill"></i></div>
                    <h4 class="ct-cta-title"><?= e($s('cta_title', 'Looking for a job?')) ?></h4>
                    <p class="ct-cta-sub"><?= e($s('cta_subtitle', 'Explore our open positions.')) ?></p>
                    <a href="<?= e($s('cta_btn_link', 'careers.php')) ?>" class="ct-cta-btn">
                        <i class="bi bi-arrow-right"></i> <?= e($s('cta_btn_text', 'View Openings')) ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     STYLES
     ============================================================ -->
<style>
/* ---------- HERO ---------- */
.ct-hero {
    position: relative; padding: 80px 0 70px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .ct-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}
.ct-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.ct-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; }
[data-theme="dark"] .ct-blob { opacity: 0.2; }
.ct-blob-1 { width: 500px; height: 500px; background: #2563EB; top: -200px; right: -100px; animation: ctFloat 12s ease-in-out infinite; }
.ct-blob-2 { width: 400px; height: 400px; background: #8b5cf6; bottom: -200px; left: -100px; animation: ctFloat 15s ease-in-out infinite reverse; }
.ct-blob-3 { width: 300px; height: 300px; background: #10b981; top: 30%; left: 40%; opacity: 0.15; animation: ctFloat 18s ease-in-out infinite; }
@keyframes ctFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(40px,-40px) scale(1.1); }
    66% { transform: translate(-30px,30px) scale(0.95); }
}
.ct-hero-grid {
    position: absolute; inset: 0;
    background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
    background-size: 60px 60px; pointer-events: none;
}
[data-theme="dark"] .ct-hero-grid {
    background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px);
}
.ct-hero-inner { max-width: 720px; text-align: center; margin: 0 auto; }
.ct-hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 9px 20px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 30px;
    font-size: 13px; font-weight: 600; color: #2563EB;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
[data-theme="dark"] .ct-hero-badge { background: #0f1a2e; border-color: #1e293b; color: #60a5fa; }
.ct-live-dot {
    width: 8px; height: 8px; background: #10b981; border-radius: 50%;
    animation: ctDot 2s infinite;
}
@keyframes ctDot {
    0% { box-shadow: 0 0 0 0 rgba(16,185,129,0.7); }
    70% { box-shadow: 0 0 0 10px rgba(16,185,129,0); }
    100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
}
.ct-hero-title {
    font-size: 56px; font-weight: 900;
    line-height: 1.1; letter-spacing: -2px;
    color: #0f172a; margin-bottom: 20px;
}
[data-theme="dark"] .ct-hero-title { color: #f8fafc; }
.ct-gradient-text {
    background: linear-gradient(135deg, #2563EB 0%, #8b5cf6 50%, #ec4899 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
}
.ct-hero-subtitle {
    font-size: 17px; color: #64748b;
    line-height: 1.7; margin-bottom: 32px;
}
[data-theme="dark"] .ct-hero-subtitle { color: #94a3b8; }
.ct-hero-quick { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
.ct-btn-primary {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 15px 28px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff; border-radius: 14px;
    font-size: 14px; font-weight: 700;
    text-decoration: none;
    box-shadow: 0 12px 28px rgba(37,99,235,0.35);
    transition: all 0.3s;
}
.ct-btn-primary:hover { transform: translateY(-3px); color: #fff; box-shadow: 0 18px 40px rgba(37,99,235,0.5); }
.ct-btn-ghost {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 15px 28px;
    background: #fff; color: #1B365D;
    border: 2px solid #e2e8f0; border-radius: 14px;
    font-size: 14px; font-weight: 700;
    text-decoration: none;
    transition: all 0.3s;
}
[data-theme="dark"] .ct-btn-ghost { background: #0f1a2e; color: #f8fafc; border-color: #1e293b; }
.ct-btn-ghost:hover { border-color: #2563EB; color: #2563EB; transform: translateY(-3px); }

/* ---------- SECTION ---------- */
.ct-section { padding: 50px 0 80px; background: #fff; }
[data-theme="dark"] .ct-section { background: #0a0f1a; }

.ct-layout {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 32px;
    align-items: start;
}

/* ---------- FORM CARD ---------- */
.ct-form-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 24px;
    padding: 36px;
    box-shadow: 0 12px 40px rgba(15,36,68,0.06);
}
[data-theme="dark"] .ct-form-card { background: #0f1a2e; border-color: #1e293b; box-shadow: 0 12px 40px rgba(0,0,0,0.4); }

.ct-form-head {
    display: flex; align-items: center; gap: 16px;
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 1px solid #f1f5f9;
}
[data-theme="dark"] .ct-form-head { border-color: #1e293b; }
.ct-form-icon {
    width: 54px; height: 54px;
    border-radius: 16px;
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px; flex-shrink: 0;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
}
.ct-form-title {
    font-size: 22px; font-weight: 900;
    color: #0f172a; margin: 0 0 4px;
    letter-spacing: -0.5px;
}
[data-theme="dark"] .ct-form-title { color: #f8fafc; }
.ct-form-sub {
    font-size: 13.5px; color: #64748b;
    margin: 0;
}
[data-theme="dark"] .ct-form-sub { color: #94a3b8; }

.ct-alert {
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 14px;
    margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
    font-weight: 600;
}
.ct-alert-success { background: #d1fae5; color: #065f46; }
.ct-alert-error   { background: #fee2e2; color: #991b1b; }
[data-theme="dark"] .ct-alert-success { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .ct-alert-error   { background: rgba(220,38,38,0.15); color: #fca5a5; }

.ct-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}
.ct-fg-full { grid-column: 1 / -1; }

.ct-fg label {
    display: block;
    font-size: 11.5px; font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}
[data-theme="dark"] .ct-fg label { color: #94a3b8; }
.ct-fg label span { color: #dc2626; }

.ct-input-wrap { position: relative; }
.ct-input-wrap i {
    position: absolute;
    left: 16px; top: 16px;
    color: #94a3b8; font-size: 15px;
    pointer-events: none;
}
.ct-fg textarea ~ i,
.ct-input-wrap:has(textarea) i { top: 16px; }

.ct-fg input[type=text],
.ct-fg input[type=email],
.ct-fg input[type=tel],
.ct-fg textarea {
    width: 100%;
    padding: 14px 16px 14px 44px;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    font-size: 14px;
    background: #fff;
    color: #1e293b;
    outline: none;
    font-family: inherit;
    transition: all 0.2s;
    box-sizing: border-box;
}
[data-theme="dark"] .ct-fg input,
[data-theme="dark"] .ct-fg textarea {
    background: #0a0f1a;
    border-color: #1e293b;
    color: #e2e8f0;
}
.ct-fg input:focus,
.ct-fg textarea:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}
.ct-fg textarea { resize: vertical; min-height: 130px; }

.ct-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 15px 32px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.25s;
    font-family: inherit;
    box-shadow: 0 10px 24px rgba(37,99,235,0.3);
    width: 100%;
}
.ct-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(37,99,235,0.4);
}

/* ---------- SIDEBAR ---------- */
.ct-sidebar { display: flex; flex-direction: column; gap: 20px; }

.ct-info-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 24px;
    padding: 28px;
}
[data-theme="dark"] .ct-info-card { background: #0f1a2e; border-color: #1e293b; }
.ct-info-title {
    font-size: 17px; font-weight: 900;
    color: #0f172a; margin: 0 0 22px;
    letter-spacing: -0.3px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
}
[data-theme="dark"] .ct-info-title { color: #f8fafc; border-color: #1e293b; }
.ct-info-list { display: flex; flex-direction: column; gap: 20px; }
.ct-info-item {
    display: flex; gap: 14px; align-items: flex-start;
}
.ct-info-icon {
    width: 46px; height: 46px;
    border-radius: 13px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
}
.ct-info-body { min-width: 0; flex: 1; padding-top: 3px; }
.ct-info-label {
    font-size: 11px; font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}
[data-theme="dark"] .ct-info-label { color: #94a3b8; }
.ct-info-value {
    font-size: 14.5px; color: #0f172a;
    font-weight: 600; line-height: 1.4;
    word-break: break-word;
}
[data-theme="dark"] .ct-info-value { color: #f8fafc; }

/* ---------- CTA CARD ---------- */
.ct-cta-card {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 24px;
    padding: 32px;
    color: #fff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(37,99,235,0.3);
}
.ct-cta-card::before {
    content: '';
    position: absolute;
    top: -50%; right: -20%;
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 65%);
    border-radius: 50%;
}
.ct-cta-icon {
    width: 54px; height: 54px;
    border-radius: 16px;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.25);
    backdrop-filter: blur(10px);
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    margin-bottom: 18px;
    position: relative; z-index: 1;
}
.ct-cta-title {
    font-size: 20px; font-weight: 900;
    color: #fff; margin: 0 0 8px;
    letter-spacing: -0.5px;
    position: relative; z-index: 1;
}
.ct-cta-sub {
    font-size: 13.5px;
    color: rgba(255,255,255,0.85);
    margin: 0 0 20px;
    position: relative; z-index: 1;
}
.ct-cta-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px;
    background: #fff;
    color: #1B365D;
    border-radius: 11px;
    font-size: 13.5px; font-weight: 800;
    text-decoration: none;
    transition: all 0.2s;
    position: relative; z-index: 1;
}
.ct-cta-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(0,0,0,0.2);
    color: #1B365D;
}

/* ---------- RESPONSIVE ---------- */
@media (max-width: 991px) {
    .ct-layout { grid-template-columns: 1fr; }
    .ct-hero-title { font-size: 40px; letter-spacing: -1.5px; }
    .ct-form-card { padding: 28px; }
}
@media (max-width: 576px) {
    .ct-hero { padding: 50px 0 40px; }
    .ct-hero-title { font-size: 32px; letter-spacing: -1px; }
    .ct-hero-quick > * { width: 100%; justify-content: center; }
    .ct-form-grid { grid-template-columns: 1fr; }
    .ct-form-card { padding: 22px; border-radius: 18px; }
    .ct-info-card { padding: 22px; border-radius: 18px; }
    .ct-cta-card { padding: 24px; border-radius: 18px; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
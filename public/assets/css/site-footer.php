<?php
header('Content-Type: text/css; charset=UTF-8');
require_once dirname(__DIR__, 3) . '/config/database.php';

$footerSettings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM footer_settings")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $footerSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Throwable $e) {
    error_log('Public footer stylesheet settings load failed: ' . $e->getMessage());
}

$footerSetting = static function ($key, $fallback) use ($footerSettings) {
    $value = trim((string)($footerSettings[$key] ?? $fallback));
    return $value !== '' && preg_match('/^[a-zA-Z0-9#(),.% _-]+$/', $value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $fallback;
};
$footerBgFrom = $footerSetting('footer_gradient_from', '#0f1a2e');
$footerBgTo = $footerSetting('footer_gradient_to', '#1B365D');
$footerBgPlain = $footerSetting('footer_bg', '#0f1a2e');
$footerBgGradient = ($footerSettings['footer_bg_gradient'] ?? '1') === '1';
$footerBg = $footerBgGradient
    ? "linear-gradient(135deg, {$footerBgFrom} 0%, {$footerBgTo} 100%)"
    : $footerBgPlain;
$footerText = $footerSetting('footer_text', '#94a3b8');
$footerHeading = $footerSetting('footer_heading', '#ffffff');
$footerAccent = $footerSetting('footer_accent', '#60a5fa');
$footerDivider = ($footerSettings['footer_divider'] ?? '1') === '1';
$footerBottomBg = $footerSetting('footer_bottom_bg', '#0a1325');
?>
/* ============================================================
   PUBLIC FOOTER STYLES
   ============================================================ */
.public-footer {
    background: <?= $footerBg ?>;
    color: <?= htmlspecialchars($footerText) ?>;
    position: relative;
    overflow: hidden;
    margin-top: 60px;
}
.public-footer::before {
    content: '';
    position: absolute;
    top: -200px; right: -200px;
    width: 500px; height: 500px;
    background: radial-gradient(circle, <?= htmlspecialchars($footerAccent) ?>15, transparent 65%);
    border-radius: 50%;
    pointer-events: none;
}
.public-footer::after {
    content: '';
    position: absolute;
    bottom: -300px; left: -100px;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(139,92,246,0.08), transparent 65%);
    border-radius: 50%;
    pointer-events: none;
}

/* ---------- NEWSLETTER ---------- */
.footer-newsletter {
    position: relative;
    z-index: 1;
    padding: 48px 0 40px;
    <?php if ($footerDivider): ?>border-bottom: 1px solid rgba(255,255,255,0.06);<?php endif; ?>
}
.footer-newsletter-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 32px;
    flex-wrap: wrap;
    padding: 32px 40px;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 20px;
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}
.footer-newsletter-inner::before {
    content: '';
    position: absolute;
    top: -50%; right: 10%;
    width: 220px; height: 220px;
    background: radial-gradient(circle, <?= htmlspecialchars($footerAccent) ?>20, transparent 65%);
    border-radius: 50%;
    pointer-events: none;
}
.footer-newsletter-text { position: relative; z-index: 1; max-width: 480px; }
.footer-newsletter-title {
    font-size: 24px; font-weight: 900;
    color: <?= htmlspecialchars($footerHeading) ?>;
    margin: 0 0 6px; letter-spacing: -0.6px;
}
.footer-newsletter-sub {
    font-size: 14px;
    color: <?= htmlspecialchars($footerText) ?>;
    margin: 0; line-height: 1.5;
}
.footer-newsletter-form {
    position: relative; z-index: 1;
    display: flex; gap: 8px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 14px; padding: 6px;
    min-width: 380px; max-width: 480px; flex: 1;
}
.footer-newsletter-form input {
    flex: 1; padding: 12px 16px;
    background: transparent; border: none;
    color: #fff; font-size: 14px;
    outline: none; font-family: inherit; min-width: 0;
}
.footer-newsletter-form input::placeholder { color: rgba(255,255,255,0.4); }
.footer-newsletter-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 22px;
    background: linear-gradient(135deg, <?= htmlspecialchars($footerAccent) ?>, #7c3aed);
    color: #fff; border: none; border-radius: 10px;
    font-size: 13.5px; font-weight: 800;
    cursor: pointer; transition: all 0.2s;
    font-family: inherit; white-space: nowrap;
}
.footer-newsletter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px <?= htmlspecialchars($footerAccent) ?>40;
}

/* ---------- MAIN GRID ---------- */
.footer-main {
    position: relative; z-index: 1;
    padding: 56px 0 40px;
    <?php if ($footerDivider): ?>border-bottom: 1px solid rgba(255,255,255,0.06);<?php endif; ?>
}
.footer-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr 1.2fr;
    gap: 40px;
}
.footer-col h5 {
    font-size: 14px; font-weight: 800;
    color: <?= htmlspecialchars($footerHeading) ?>;
    margin: 0 0 20px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    position: relative;
    display: inline-block;
}
.footer-col h5::after {
    content: '';
    position: absolute;
    left: 0; bottom: -8px;
    width: 32px; height: 3px;
    background: <?= htmlspecialchars($footerAccent) ?>;
    border-radius: 3px;
}

/* ============================================================
   ANIMATED FOOTER LOGO
   ============================================================ */
.footer-brand-logo {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.3s;
}
.footer-brand-logo:hover { transform: translateY(-2px); }

.footer-brand-icon {
    position: relative;
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 24px;
    flex-shrink: 0;
    background: linear-gradient(135deg, <?= htmlspecialchars($footerAccent) ?>, #7c3aed, #ec4899);
    background-size: 200% 200%;
    box-shadow:
        0 8px 24px <?= htmlspecialchars($footerAccent) ?>40,
        0 0 0 0 <?= htmlspecialchars($footerAccent) ?>40;
    overflow: hidden;
    animation:
        footerLogoGradient 4s ease infinite,
        footerLogoFloat 3s ease-in-out infinite,
        footerLogoGlow 2.5s ease-in-out infinite;
    transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.footer-brand-icon i {
    position: relative;
    z-index: 2;
    animation: footerLogoPulse 2.5s ease-in-out infinite;
}
/* Shine sweep effect */
.footer-brand-icon::before {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 100%; height: 100%;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255,255,255,0.35) 50%,
        transparent 100%
    );
    animation: footerLogoShine 3s ease-in-out infinite;
    z-index: 1;
}
/* Rotating conic border glow */
.footer-brand-icon::after {
    content: '';
    position: absolute;
    inset: -2px;
    border-radius: 16px;
    padding: 2px;
    background: conic-gradient(
        from 0deg,
        <?= htmlspecialchars($footerAccent) ?>,
        #7c3aed,
        #ec4899,
        <?= htmlspecialchars($footerAccent) ?>
    );
    -webkit-mask:
        linear-gradient(#fff 0 0) content-box,
        linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    opacity: 0.8;
    animation: footerLogoSpin 4s linear infinite;
    z-index: 0;
}

.footer-brand-logo:hover .footer-brand-icon {
    transform: scale(1.12) rotate(360deg);
    box-shadow:
        0 12px 32px <?= htmlspecialchars($footerAccent) ?>60,
        0 0 0 6px <?= htmlspecialchars($footerAccent) ?>20;
}
.footer-brand-logo:hover .footer-brand-icon i {
    animation: footerLogoBounce 0.6s ease;
}

@keyframes footerLogoGradient {
    0%, 100% { background-position: 0% 50%; }
    50%      { background-position: 100% 50%; }
}
@keyframes footerLogoFloat {
    0%, 100% { transform: translateY(0); }
    50%      { transform: translateY(-5px); }
}
@keyframes footerLogoGlow {
    0%, 100% { box-shadow: 0 8px 24px <?= htmlspecialchars($footerAccent) ?>40, 0 0 0 0 <?= htmlspecialchars($footerAccent) ?>40; }
    50%      { box-shadow: 0 8px 24px <?= htmlspecialchars($footerAccent) ?>60, 0 0 0 8px <?= htmlspecialchars($footerAccent) ?>00; }
}
@keyframes footerLogoPulse {
    0%, 100% { transform: scale(1); }
    50%      { transform: scale(1.12); }
}
@keyframes footerLogoShine {
    0%   { left: -100%; }
    50%  { left: 100%; }
    100% { left: 100%; }
}
@keyframes footerLogoSpin {
    to { transform: rotate(360deg); }
}
@keyframes footerLogoBounce {
    0%, 100% { transform: scale(1) rotate(0); }
    25%      { transform: scale(1.2) rotate(-10deg); }
    75%      { transform: scale(1.2) rotate(10deg); }
}

/* Logo image variant (if custom logo uploaded) */
.footer-brand-image {
    height: 52px;
    max-width: 180px;
    object-fit: contain;
    animation: footerLogoFloat 3s ease-in-out infinite;
    transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
    filter: drop-shadow(0 8px 16px rgba(0,0,0,0.2));
}
.footer-brand-logo:hover .footer-brand-image {
    transform: scale(1.08);
    filter: drop-shadow(0 12px 24px <?= htmlspecialchars($footerAccent) ?>60);
}

.footer-brand-name {
    font-size: 22px;
    font-weight: 900;
    color: <?= htmlspecialchars($footerHeading) ?>;
    letter-spacing: -0.4px;
    line-height: 1.1;
    margin-bottom: 2px;
}
.footer-brand-tagline {
    font-size: 12px;
    color: <?= htmlspecialchars($footerText) ?>;
    font-weight: 500;
    letter-spacing: 0.3px;
}

.footer-desc {
    font-size: 13.5px;
    line-height: 1.7;
    margin: 0 0 20px;
    color: <?= htmlspecialchars($footerText) ?>;
}

/* ---------- SOCIAL ---------- */
.footer-social { display: flex; gap: 10px; flex-wrap: wrap; }
.footer-social a {
    width: 40px; height: 40px;
    border-radius: 11px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.08);
    color: <?= htmlspecialchars($footerText) ?>;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; text-decoration: none;
    transition: all 0.22s;
}
.footer-social a:hover {
    background: <?= htmlspecialchars($footerAccent) ?>;
    color: #fff;
    border-color: <?= htmlspecialchars($footerAccent) ?>;
    transform: translateY(-3px);
    box-shadow: 0 10px 24px <?= htmlspecialchars($footerAccent) ?>40;
}

/* ---------- LINKS ---------- */
.footer-col a.footer-link {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 0;
    color: <?= htmlspecialchars($footerText) ?>;
    text-decoration: none;
    font-size: 13.5px; font-weight: 500;
    transition: all 0.2s;
    position: relative;
}
.footer-col a.footer-link:hover {
    color: <?= htmlspecialchars($footerAccent) ?>;
    transform: translateX(4px);
}
.footer-col a.footer-link i {
    font-size: 14px;
    color: <?= htmlspecialchars($footerAccent) ?>;
    width: 18px; text-align: center;
    flex-shrink: 0;
}

/* ---------- CONTACT ---------- */
.footer-contact-item {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 10px 0;
    font-size: 13.5px;
    line-height: 1.5;
    color: <?= htmlspecialchars($footerText) ?>;
}
.footer-contact-icon {
    width: 34px; height: 34px;
    border-radius: 10px;
    background: rgba(255,255,255,0.06);
    color: <?= htmlspecialchars($footerAccent) ?>;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; flex-shrink: 0;
    transition: all 0.2s;
}
.footer-contact-item:hover .footer-contact-icon {
    background: <?= htmlspecialchars($footerAccent) ?>;
    color: #fff;
    transform: scale(1.08);
}
.footer-contact-item a { color: inherit; text-decoration: none; transition: color 0.2s; }
.footer-contact-item a:hover { color: <?= htmlspecialchars($footerAccent) ?>; }

/* ---------- BOTTOM ---------- */
.footer-bottom {
    position: relative; z-index: 1;
    padding: 22px 0;
    background: <?= htmlspecialchars($footerBottomBg) ?>;
    font-size: 13px;
    color: <?= htmlspecialchars($footerText) ?>;
    <?php if ($footerDivider): ?>border-top: 1px solid rgba(255,255,255,0.06);<?php endif; ?>
}
.footer-bottom-inner {
    display: flex; justify-content: space-between;
    align-items: center; gap: 16px; flex-wrap: wrap;
}
.footer-bottom-copy {
    display: flex; align-items: center;
    gap: 8px; margin: 0;
}
.footer-bottom-copy strong {
    color: <?= htmlspecialchars($footerHeading) ?>;
    font-weight: 700;
}
.footer-bottom-links { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
.footer-bottom-links a {
    color: <?= htmlspecialchars($footerText) ?>;
    text-decoration: none;
    padding: 4px 10px;
    border-radius: 8px;
    transition: all 0.2s;
    font-weight: 500;
}
.footer-bottom-links a:hover {
    background: rgba(255,255,255,0.06);
    color: <?= htmlspecialchars($footerAccent) ?>;
}
.footer-attribution {
    text-align: center;
    padding-top: 14px;
    margin-top: 14px;
    border-top: 1px dashed rgba(255,255,255,0.06);
    font-size: 12px;
    color: <?= htmlspecialchars($footerText) ?>;
    opacity: 0.7;
}
.footer-link-chevron { font-size: 10px; }
.footer-no-links { font-size: 13px; opacity: 0.6; margin: 0; }

/* ---------- RESPONSIVE ---------- */
@media (max-width: 991px) {
    .footer-grid { grid-template-columns: 1fr 1fr; gap: 32px; }
    .footer-newsletter-inner { padding: 26px; }
    .footer-newsletter-form { min-width: auto; width: 100%; }
}
@media (max-width: 576px) {
    .footer-main { padding: 40px 0 30px; }
    .footer-grid { grid-template-columns: 1fr; gap: 28px; }
    .footer-newsletter-inner { padding: 22px; }
    .footer-newsletter-title { font-size: 20px; }
    .footer-newsletter-form { flex-direction: column; padding: 10px; }
    .footer-newsletter-form input { padding: 10px 12px; }
    .footer-newsletter-btn { width: 100%; justify-content: center; }
    .footer-bottom-inner { flex-direction: column; text-align: center; }
    .footer-brand-icon { width: 48px; height: 48px; font-size: 22px; }
    .footer-brand-name { font-size: 19px; }
}
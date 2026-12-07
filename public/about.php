<?php
/**
 * Public About Page — PREMIUM DESIGN v2
 * - Dynamic content from admin
 * - Modern glass morphism, gradient meshes, smooth animations
 * - Team section fully managed from admin (about_team table)
 */

require_once __DIR__ . '/../config/database.php';

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// ============================================================
// THEME
// ============================================================
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}

$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

$primaryColor   = $__theme['primary_color']   ?? '#2563EB';
$secondaryColor = $__theme['secondary_color'] ?? '#1B365D';
$accentColor    = $__theme['accent_color']    ?? '#8b5cf6';
$successColor   = $__theme['success_color']   ?? '#10b981';
$gradientEnd    = $__theme['gradient_end']    ?? '#ec4899';

// ============================================================
// ABOUT PAGE SETTINGS
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM about_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

// ============================================================
// LIVE STATS
// ============================================================
$totalEmployees = 0; $totalDepts = 0; $totalJobs = 0; $totalClients = 0;
try { $totalEmployees = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
try { $totalDepts     = (int)$pdo->query("SELECT COUNT(*) FROM departments WHERE is_active = 1")->fetchColumn(); } catch (Exception $e) {}
try { $totalJobs      = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status = 'open' AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
try { $totalClients   = (int)$pdo->query("SELECT COUNT(*) FROM clients WHERE is_active = 1")->fetchColumn(); } catch (Exception $e) {}

// ============================================================
// DYNAMIC CONTENT (from admin)
// ============================================================
$values = []; $milestones = []; $team = [];
try { $values     = $pdo->query("SELECT * FROM about_values WHERE is_active=1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
try { $milestones = $pdo->query("SELECT * FROM about_milestones WHERE is_active=1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
try { $team       = $pdo->query("SELECT * FROM about_team WHERE is_active=1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}

$pageTitle  = 'About Us';
$activePage = 'about';
include __DIR__ . '/includes/header.php';
?>

<style>
/* ============================================================
   ABOUT PAGE — PREMIUM
   ============================================================ */
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Header lock */
.public-header .header-inner { padding: 14px 0 !important; }
.public-header .logo-text strong { font-size: 16.5px !important; }
.public-header .main-nav .nav-link { font-size: 14px !important; padding: 10px 16px !important; }

:root {
    --ab-primary: <?= e($primaryColor) ?>;
    --ab-secondary: <?= e($secondaryColor) ?>;
    --ab-accent: <?= e($accentColor) ?>;
    --ab-success: <?= e($successColor) ?>;
    --ab-grad-end: <?= e($gradientEnd) ?>;

    --ab-bg-primary: #ffffff;
    --ab-bg-secondary: #f8fafc;
    --ab-card-bg: #ffffff;
    --ab-text-primary: #0f172a;
    --ab-text-secondary: #334155;
    --ab-text-muted: #64748b;
    --ab-border: #e2e8f0;
}
[data-theme="dark"] {
    --ab-bg-primary: #0a0f1a;
    --ab-bg-secondary: #0f1a2e;
    --ab-card-bg: #0f1a2e;
    --ab-text-primary: #f8fafc;
    --ab-text-secondary: #cbd5e1;
    --ab-text-muted: #94a3b8;
    --ab-border: #1e293b;
}

/* ============================================================
   HERO — PREMIUM
   ============================================================ */
.ab-hero {
    position: relative;
    padding: 110px 0 100px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .ab-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}

.ab-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.ab-blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.4; }
[data-theme="dark"] .ab-blob { opacity: 0.22; }
.ab-blob-1 { width: 550px; height: 550px; background: var(--ab-primary); top: -220px; right: -120px; animation: abFloat 14s ease-in-out infinite; }
.ab-blob-2 { width: 450px; height: 450px; background: var(--ab-accent); bottom: -220px; left: -120px; animation: abFloat 18s ease-in-out infinite reverse; }
.ab-blob-3 { width: 350px; height: 350px; background: var(--ab-success); top: 30%; left: 40%; opacity: 0.18; animation: abFloat 22s ease-in-out infinite; }
.ab-blob-4 { width: 300px; height: 300px; background: var(--ab-grad-end); top: 15%; left: 5%; opacity: 0.15; animation: abFloat 16s ease-in-out infinite reverse; }
@keyframes abFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(50px,-50px) scale(1.15); }
    66% { transform: translate(-40px,40px) scale(0.9); }
}

.ab-hero-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(37,99,235,0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgba(37,99,235,0.035) 1px, transparent 1px);
    background-size: 64px 64px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
}
[data-theme="dark"] .ab-hero-grid {
    background-image:
        linear-gradient(rgba(96,165,250,0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(96,165,250,0.07) 1px, transparent 1px);
}
.ab-hero-mesh {
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse 50% 40% at 80% 20%, rgba(37,99,235,0.06), transparent),
        radial-gradient(ellipse 60% 50% at 20% 80%, rgba(139,92,246,0.05), transparent);
    pointer-events: none;
}

.ab-hero-inner { max-width: 900px; position: relative; z-index: 1; }

.ab-hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 8px 20px 8px 10px;
    background: var(--ab-card-bg);
    border: 1px solid var(--ab-border);
    border-radius: 30px;
    font-size: 12.5px; font-weight: 700;
    color: var(--ab-primary);
    margin-bottom: 28px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
}
[data-theme="dark"] .ab-hero-badge { color: #60a5fa; }
.ab-hero-badge-dot {
    width: 8px; height: 8px;
    background: var(--ab-success);
    border-radius: 50%;
    position: relative;
    display: inline-block;
}
.ab-hero-badge-dot::after {
    content: '';
    position: absolute; inset: 0;
    border-radius: 50%;
    background: var(--ab-success);
    animation: abDot 2s infinite;
}
@keyframes abDot {
    0% { transform: scale(1); opacity: 1; }
    100% { transform: scale(2.8); opacity: 0; }
}

.ab-hero-title {
    font-size: 68px; font-weight: 900;
    line-height: 1.02; letter-spacing: -3px;
    color: var(--ab-text-primary);
    margin-bottom: 26px;
}
.ab-hero-gradient {
    background: linear-gradient(135deg, var(--ab-primary) 0%, var(--ab-accent) 45%, var(--ab-grad-end) 100%);
    background-size: 200% 200%;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    animation: abGradientShift 6s ease infinite;
}
@keyframes abGradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

.ab-hero-subtitle {
    font-size: 18px; color: var(--ab-text-muted);
    line-height: 1.65; margin-bottom: 38px; max-width: 720px;
}

.ab-hero-cta { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 44px; }

.ab-btn-primary {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 32px;
    background: linear-gradient(135deg, var(--ab-secondary), var(--ab-primary));
    background-size: 200% 200%;
    color: #fff;
    border-radius: 14px;
    font-size: 15px; font-weight: 700;
    text-decoration: none;
    box-shadow: 0 14px 30px rgba(37,99,235,0.32);
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.ab-btn-primary::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, var(--ab-primary), var(--ab-accent));
    opacity: 0;
    transition: opacity 0.35s;
}
.ab-btn-primary > * { position: relative; z-index: 1; }
.ab-btn-primary:hover {
    transform: translateY(-4px);
    box-shadow: 0 22px 44px rgba(37,99,235,0.45);
    color: #fff;
}
.ab-btn-primary:hover::before { opacity: 1; }

.ab-btn-ghost {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 32px;
    background: var(--ab-card-bg);
    color: var(--ab-text-primary);
    border: 2px solid var(--ab-border);
    border-radius: 14px;
    font-size: 15px; font-weight: 700;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}
.ab-btn-ghost:hover {
    border-color: var(--ab-primary);
    color: var(--ab-primary);
    background: rgba(37,99,235,0.05);
    transform: translateY(-4px);
}

/* ============================================================
   SECTIONS
   ============================================================ */
.ab-section { padding: 90px 0; background: var(--ab-bg-primary); }
.ab-section-alt { background: var(--ab-bg-secondary); }
.ab-section-head-center { text-align: center; margin-bottom: 64px; }
.ab-section-badge {
    display: inline-flex; align-items: center; gap: 8px;
    color: var(--ab-primary);
    font-size: 11.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.8px;
    margin-bottom: 16px; padding: 8px 18px;
    background: rgba(37,99,235,0.08);
    border-radius: 30px;
    border: 1px solid rgba(37,99,235,0.15);
}
.ab-section-title {
    font-size: 44px; font-weight: 900;
    color: var(--ab-text-primary);
    letter-spacing: -2px; line-height: 1.1;
    margin-bottom: 12px;
}
.ab-section-subtitle {
    font-size: 16px; color: var(--ab-text-muted);
    margin: 0; line-height: 1.6;
}

/* ============================================================
   STORY + STATS
   ============================================================ */
.ab-story-grid {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 70px;
    align-items: center;
}
.ab-story-heading { margin-bottom: 24px; }
.ab-story-title {
    font-size: 40px; font-weight: 900;
    color: var(--ab-text-primary);
    letter-spacing: -1.8px; line-height: 1.1; margin: 0;
}
.ab-story-body {
    font-size: 15.5px; line-height: 1.9;
    color: var(--ab-text-secondary);
}
.ab-story-body h2, .ab-story-body h3 {
    font-size: 22px; font-weight: 800;
    color: var(--ab-text-primary);
    margin: 0 0 12px; letter-spacing: -0.5px;
}
.ab-story-body p { margin: 0 0 16px; }
.ab-story-body strong { color: var(--ab-secondary); font-weight: 700; }
[data-theme="dark"] .ab-story-body strong { color: #60a5fa; }
.ab-story-body a { color: var(--ab-primary); text-decoration: none; font-weight: 700; }
.ab-story-body a:hover { text-decoration: underline; }

.ab-stats-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.ab-stat-card {
    background: var(--ab-card-bg);
    border: 1.5px solid var(--ab-border);
    border-radius: 22px;
    padding: 30px 24px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.ab-stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--stat-color);
}
.ab-stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.12);
    border-color: transparent;
}
.ab-stat-icon {
    width: 58px; height: 58px;
    border-radius: 16px;
    background: var(--stat-bg);
    color: var(--stat-color);
    display: flex; align-items: center; justify-content: center;
    font-size: 26px;
    margin: 0 auto 18px;
    transition: transform 0.4s;
}
.ab-stat-card:hover .ab-stat-icon {
    transform: scale(1.12) rotate(-6deg);
}
.ab-stat-value {
    font-size: 40px; font-weight: 900;
    color: var(--ab-text-primary);
    line-height: 1; letter-spacing: -2px;
    margin-bottom: 8px;
}
.ab-stat-label {
    font-size: 12px; color: var(--ab-text-muted);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ============================================================
   VALUES
   ============================================================ */
.ab-values-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
}
.ab-value-card {
    background: var(--ab-card-bg);
    border-radius: 22px;
    padding: 38px 32px;
    border: 1.5px solid var(--ab-border);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.ab-value-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ab-primary), var(--ab-accent));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s;
}
.ab-value-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.12);
    border-color: transparent;
}
.ab-value-card:hover::before { transform: scaleX(1); }

.ab-value-number {
    position: absolute;
    top: 24px; right: 28px;
    font-size: 60px;
    font-weight: 900;
    color: var(--ab-text-primary);
    opacity: 0.05;
    line-height: 1;
    letter-spacing: -3px;
    font-family: 'SF Mono', Monaco, monospace;
}
[data-theme="dark"] .ab-value-number { opacity: 0.08; }

.ab-value-icon {
    width: 72px; height: 72px;
    border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    font-size: 32px;
    margin-bottom: 26px;
    transition: transform 0.5s;
}
.ab-value-card:hover .ab-value-icon {
    transform: scale(1.12) rotate(-8deg);
}
.ab-value-title {
    font-size: 19px; font-weight: 800;
    color: var(--ab-text-primary);
    margin-bottom: 12px; letter-spacing: -0.3px;
}
.ab-value-desc {
    font-size: 14.5px; color: var(--ab-text-muted);
    line-height: 1.7; margin: 0;
}

/* ============================================================
   TIMELINE — PREMIUM
   ============================================================ */
.ab-timeline {
    position: relative;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px 0;
}
.ab-timeline::before {
    content: '';
    position: absolute;
    top: 0; bottom: 0;
    left: 50%; transform: translateX(-50%);
    width: 3px;
    background: linear-gradient(180deg, transparent, var(--ab-primary) 10%, var(--ab-accent) 90%, transparent);
    border-radius: 2px;
}
.ab-tl-item {
    position: relative;
    display: flex;
    width: 50%;
    margin-bottom: 44px;
}
.ab-tl-item.left { padding-right: 46px; justify-content: flex-end; }
.ab-tl-item.right { margin-left: 50%; padding-left: 46px; }

.ab-tl-dot {
    position: absolute;
    top: 34px;
    width: 18px; height: 18px;
    border-radius: 50%;
    border: 4px solid var(--ab-bg-primary);
    box-shadow: 0 0 0 3px currentColor, 0 4px 16px rgba(0,0,0,0.15);
    z-index: 2;
}
[data-theme="dark"] .ab-tl-dot { border-color: #0a0f1a; }
.ab-tl-item.left  .ab-tl-dot { right: -9px; }
.ab-tl-item.right .ab-tl-dot { left: -9px; }

.ab-tl-content {
    background: var(--ab-card-bg);
    border: 1.5px solid var(--ab-border);
    border-radius: 22px;
    padding: 26px;
    width: 100%;
    max-width: 420px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.ab-tl-content::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ab-primary), var(--ab-accent));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s;
}
.ab-tl-content:hover {
    transform: translateY(-6px);
    box-shadow: 0 24px 48px rgba(15,36,68,0.12);
    border-color: transparent;
}
.ab-tl-content:hover::before { transform: scaleX(1); }

.ab-tl-year {
    display: inline-block;
    color: #fff;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 800;
    font-family: 'SF Mono', Monaco, monospace;
    letter-spacing: 1px;
    margin-bottom: 16px;
}
.ab-tl-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    margin-bottom: 16px;
    transition: transform 0.4s;
}
.ab-tl-content:hover .ab-tl-icon { transform: scale(1.1) rotate(-6deg); }
.ab-tl-title {
    font-size: 18px; font-weight: 800;
    color: var(--ab-text-primary);
    margin-bottom: 8px; letter-spacing: -0.3px;
}
.ab-tl-desc {
    font-size: 14px; color: var(--ab-text-muted);
    line-height: 1.7; margin: 0;
}

/* ============================================================
   TEAM — PREMIUM CARDS (admin managed)
   ============================================================ */
.ab-team-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 26px;
}
.ab-team-card {
    background: var(--ab-card-bg);
    border-radius: 22px;
    overflow: hidden;
    border: 1.5px solid var(--ab-border);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    text-align: center;
}
.ab-team-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.18);
    border-color: transparent;
}

.ab-team-photo {
    width: 100%;
    aspect-ratio: 1;
    background: linear-gradient(135deg, var(--ab-primary), var(--ab-accent));
    display: flex; align-items: center; justify-content: center;
    color: #fff;
    font-size: 72px;
    font-weight: 900;
    overflow: hidden;
    position: relative;
    letter-spacing: -3px;
}
.ab-team-photo img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}
.ab-team-card:hover .ab-team-photo img {
    transform: scale(1.08);
}
.ab-team-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 50%, rgba(0,0,0,0.3));
    opacity: 0;
    transition: opacity 0.4s;
    pointer-events: none;
}
.ab-team-card:hover .ab-team-overlay { opacity: 1; }

/* Social icons overlay */
.ab-team-social-overlay {
    position: absolute;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%) translateY(20px);
    display: flex;
    gap: 8px;
    opacity: 0;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 2;
}
.ab-team-card:hover .ab-team-social-overlay {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}
.ab-team-social-overlay a {
    width: 38px; height: 38px;
    border-radius: 50%;
    background: rgba(255,255,255,0.95);
    color: #1e293b;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px;
    text-decoration: none;
    transition: all 0.25s;
    box-shadow: 0 6px 16px rgba(0,0,0,0.2);
}
.ab-team-social-overlay a:hover {
    background: var(--ab-primary);
    color: #fff;
    transform: scale(1.12);
}

.ab-team-info { padding: 24px 22px 26px; }
.ab-team-name {
    font-size: 17px; font-weight: 800;
    color: var(--ab-text-primary);
    margin-bottom: 6px; letter-spacing: -0.3px;
}
.ab-team-role {
    display: inline-block;
    font-size: 12px; color: var(--ab-primary);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 14px;
    padding: 4px 12px;
    background: rgba(37,99,235,0.08);
    border-radius: 20px;
}
.ab-team-bio {
    font-size: 13.5px; color: var(--ab-text-muted);
    line-height: 1.7; margin: 0;
}

/* Empty team */
.ab-team-empty {
    text-align: center;
    padding: 60px 20px;
    color: var(--ab-text-muted);
    grid-column: 1 / -1;
}
.ab-team-empty i {
    font-size: 56px; opacity: 0.3; display: block; margin-bottom: 16px;
}

/* ============================================================
   CTA — MASSIVE PREMIUM
   ============================================================ */
.ab-cta-section { padding: 90px 0 100px; background: var(--ab-bg-primary); }
.ab-cta-card {
    background: linear-gradient(135deg, var(--ab-secondary) 0%, var(--ab-primary) 50%, var(--ab-accent) 100%);
    background-size: 200% 200%;
    border-radius: 36px;
    padding: 90px 60px;
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 40px 90px rgba(37,99,235,0.35);
    animation: abGradientShift 10s ease infinite;
}
.ab-cta-blob-1, .ab-cta-blob-2, .ab-cta-blob-3 {
    position: absolute; border-radius: 50%; pointer-events: none;
}
.ab-cta-blob-1 {
    width: 600px; height: 600px;
    background: radial-gradient(circle, rgba(255,255,255,0.2), transparent 70%);
    top: -300px; right: -200px;
}
.ab-cta-blob-2 {
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(236,72,153,0.4), transparent 70%);
    bottom: -250px; left: -150px;
}
.ab-cta-blob-3 {
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1), transparent 70%);
    top: 30%; left: 30%;
}
.ab-cta-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 30%, transparent 100%);
}
.ab-cta-content { position: relative; z-index: 1; }
.ab-cta-badge {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 22px;
    background: rgba(255,255,255,0.15);
    color: #fff; border-radius: 30px;
    font-size: 13px; font-weight: 700;
    margin-bottom: 26px;
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
}
.ab-cta-title {
    font-size: 52px; font-weight: 900;
    color: #fff; letter-spacing: -2.5px;
    margin-bottom: 20px; line-height: 1.1;
}
.ab-cta-subtitle {
    font-size: 18px; color: rgba(255,255,255,0.92);
    margin-bottom: 44px; max-width: 640px;
    margin-left: auto; margin-right: auto; line-height: 1.6;
}
.ab-cta-buttons {
    display: flex; gap: 14px;
    justify-content: center; flex-wrap: wrap;
}
.ab-btn-cta-white {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 36px;
    background: #fff; color: var(--ab-secondary);
    border-radius: 14px;
    font-size: 15px; font-weight: 800;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 14px 34px rgba(0,0,0,0.18);
}
.ab-btn-cta-white:hover {
    transform: translateY(-5px);
    box-shadow: 0 24px 50px rgba(0,0,0,0.28);
    color: var(--ab-secondary);
}
.ab-btn-cta-outline {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 36px;
    background: rgba(255,255,255,0.12);
    color: #fff;
    border: 2px solid rgba(255,255,255,0.35);
    border-radius: 14px;
    font-size: 15px; font-weight: 800;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(10px);
}
.ab-btn-cta-outline:hover {
    background: rgba(255,255,255,0.22);
    border-color: #fff; color: #fff;
    transform: translateY(-5px);
}

/* ============================================================
   REVEAL ANIMATIONS
   ============================================================ */
.ab-reveal { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
.ab-reveal.revealed { opacity: 1; transform: translateY(0); }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .ab-hero { padding: 70px 0 80px; }
    .ab-hero-title { font-size: 48px; letter-spacing: -2px; }
    .ab-hero-subtitle { font-size: 16px; }
    .ab-story-grid { grid-template-columns: 1fr; gap: 50px; }
    .ab-story-title { font-size: 32px; }
    .ab-section { padding: 70px 0; }
    .ab-section-title { font-size: 34px; letter-spacing: -1.2px; }
    .ab-cta-card { padding: 70px 40px; }
    .ab-cta-title { font-size: 40px; letter-spacing: -1.5px; }

    .ab-timeline::before { left: 20px; }
    .ab-tl-item { width: 100%; padding-left: 60px !important; padding-right: 0 !important; margin-left: 0 !important; }
    .ab-tl-item.left .ab-tl-dot,
    .ab-tl-item.right .ab-tl-dot { left: 11px; right: auto; }
    .ab-tl-content { max-width: 100%; }
}
@media (max-width: 576px) {
    .ab-hero { padding: 50px 0 70px; }
    .ab-hero-title { font-size: 36px; letter-spacing: -1.5px; line-height: 1.1; }
    .ab-hero-badge { font-size: 11.5px; padding: 7px 14px 7px 8px; }
    .ab-hero-cta > * { width: 100%; justify-content: center; padding: 16px 24px; font-size: 14px; }
    .ab-stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
    .ab-stat-value { font-size: 30px; }
    .ab-stat-icon { width: 48px; height: 48px; font-size: 22px; }
    .ab-section-title { font-size: 26px; letter-spacing: -0.8px; }
    .ab-section-subtitle { font-size: 14.5px; }
    .ab-section { padding: 55px 0; }
    .ab-value-card { padding: 30px 24px; }
    .ab-value-number { font-size: 48px; }
    .ab-tl-content { padding: 22px; }
    .ab-team-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
    .ab-team-photo { font-size: 56px; }
    .ab-cta-card { padding: 50px 24px; border-radius: 24px; }
    .ab-cta-title { font-size: 28px; letter-spacing: -1px; }
    .ab-cta-subtitle { font-size: 15px; margin-bottom: 32px; }
    .ab-cta-buttons > * { width: 100%; justify-content: center; padding: 15px 24px; }
}
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="ab-hero">
    <div class="ab-hero-blobs">
        <div class="ab-blob ab-blob-1"></div>
        <div class="ab-blob ab-blob-2"></div>
        <div class="ab-blob ab-blob-3"></div>
        <div class="ab-blob ab-blob-4"></div>
    </div>
    <div class="ab-hero-grid"></div>
    <div class="ab-hero-mesh"></div>

    <div class="container">
        <div class="ab-hero-inner">
            <?php if ($s('hero_badge')): ?>
                <div class="ab-hero-badge">
                    <span class="ab-hero-badge-dot"></span>
                    <?= e($s('hero_badge')) ?>
                </div>
            <?php endif; ?>

            <h1 class="ab-hero-title">
                <?= e($s('hero_title_line1', 'We Build. We Innovate.')) ?><br>
                <span class="ab-hero-gradient"><?= e($s('hero_title_line2', 'We Grow Together.')) ?></span>
            </h1>

            <p class="ab-hero-subtitle"><?= e($s('hero_subtitle')) ?></p>

            <div class="ab-hero-cta">
                <?php if ($s('hero_btn1_text')): ?>
                    <a href="<?= e($s('hero_btn1_link', '#')) ?>" class="ab-btn-primary">
                        <i class="bi bi-briefcase-fill"></i>
                        <?= e($s('hero_btn1_text')) ?>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                <?php endif; ?>
                <?php if ($s('hero_btn2_text')): ?>
                    <a href="<?= e($s('hero_btn2_link', '#')) ?>" class="ab-btn-ghost">
                        <i class="bi bi-chat-dots-fill"></i>
                        <?= e($s('hero_btn2_text')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     STORY + STATS
     ============================================================ -->
<section class="ab-section ab-reveal">
    <div class="container">
        <div class="ab-story-grid">
            <div class="ab-story-content">
                <div class="ab-story-heading">
                    <span class="ab-section-badge">Our Journey</span>
                    <h2 class="ab-story-title"><?= e($s('story_title', 'Our Story')) ?></h2>
                </div>
                <div class="ab-story-body">
                    <?= $s('story_content', '<p>We are a team of passionate innovators...</p>') ?>
                </div>
            </div>

            <div class="ab-stats-wrap">
                <div class="ab-stats-grid">
                    <div class="ab-stat-card" style="--stat-color: <?= e($primaryColor) ?>; --stat-bg: rgba(37,99,235,0.1);">
                        <div class="ab-stat-icon"><i class="bi bi-people-fill"></i></div>
                        <div class="ab-stat-value" data-count="<?= $totalEmployees ?>">0</div>
                        <div class="ab-stat-label">Team Members</div>
                    </div>
                    <div class="ab-stat-card" style="--stat-color: <?= e($successColor) ?>; --stat-bg: rgba(16,185,129,0.1);">
                        <div class="ab-stat-icon"><i class="bi bi-building"></i></div>
                        <div class="ab-stat-value" data-count="<?= $totalDepts ?>">0</div>
                        <div class="ab-stat-label">Departments</div>
                    </div>
                    <div class="ab-stat-card" style="--stat-color: #f59e0b; --stat-bg: rgba(245,158,11,0.1);">
                        <div class="ab-stat-icon"><i class="bi bi-emoji-smile-fill"></i></div>
                        <div class="ab-stat-value" data-count="<?= $totalClients > 0 ? $totalClients : 50 ?>">0</div>
                        <div class="ab-stat-label">Happy Clients</div>
                    </div>
                    <div class="ab-stat-card" style="--stat-color: <?= e($accentColor) ?>; --stat-bg: rgba(139,92,246,0.1);">
                        <div class="ab-stat-icon"><i class="bi bi-briefcase-fill"></i></div>
                        <div class="ab-stat-value" data-count="<?= $totalJobs ?>">0</div>
                        <div class="ab-stat-label">Open Roles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($values)): ?>
<!-- ============================================================
     VALUES
     ============================================================ -->
<section class="ab-section ab-section-alt ab-reveal">
    <div class="container">
        <div class="ab-section-head-center">
            <span class="ab-section-badge">Our Values</span>
            <h2 class="ab-section-title"><?= e($s('values_title', 'What Drives Us Forward')) ?></h2>
            <p class="ab-section-subtitle"><?= e($s('values_subtitle')) ?></p>
        </div>

        <div class="ab-values-grid">
            <?php foreach ($values as $idx => $v): ?>
                <div class="ab-value-card">
                    <div class="ab-value-number"><?= str_pad($idx + 1, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="ab-value-icon" style="background: <?= e($v['color']) ?>15; color: <?= e($v['color']) ?>;">
                        <i class="bi <?= e($v['icon']) ?>"></i>
                    </div>
                    <h3 class="ab-value-title"><?= e($v['title']) ?></h3>
                    <p class="ab-value-desc"><?= e($v['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($milestones)): ?>
<!-- ============================================================
     TIMELINE
     ============================================================ -->
<section class="ab-section ab-reveal">
    <div class="container">
        <div class="ab-section-head-center">
            <span class="ab-section-badge">Milestones</span>
            <h2 class="ab-section-title"><?= e($s('timeline_title', 'Our Journey')) ?></h2>
            <p class="ab-section-subtitle"><?= e($s('timeline_subtitle')) ?></p>
        </div>

        <div class="ab-timeline">
            <?php foreach ($milestones as $i => $m): ?>
                <div class="ab-tl-item <?= $i % 2 === 0 ? 'left' : 'right' ?>">
                    <div class="ab-tl-content">
                        <div class="ab-tl-year" style="background: <?= e($m['color']) ?>; box-shadow: 0 8px 24px <?= e($m['color']) ?>40;">
                            <?= e($m['year']) ?>
                        </div>
                        <div class="ab-tl-icon" style="background: <?= e($m['color']) ?>15; color: <?= e($m['color']) ?>;">
                            <i class="bi <?= e($m['icon']) ?>"></i>
                        </div>
                        <h4 class="ab-tl-title"><?= e($m['title']) ?></h4>
                        <p class="ab-tl-desc"><?= e($m['description']) ?></p>
                    </div>
                    <div class="ab-tl-dot" style="background: <?= e($m['color']) ?>;"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     TEAM — Admin managed
     ============================================================ -->
<section class="ab-section ab-section-alt ab-reveal">
    <div class="container">
        <div class="ab-section-head-center">
            <span class="ab-section-badge">Our People</span>
            <h2 class="ab-section-title"><?= e($s('team_title', 'Meet The Team')) ?></h2>
            <p class="ab-section-subtitle"><?= e($s('team_subtitle', 'The people behind everything we build')) ?></p>
        </div>

        <div class="ab-team-grid">
            <?php if (empty($team)): ?>
                <div class="ab-team-empty">
                    <i class="bi bi-people"></i>
                    <h3>No team members yet</h3>
                    <p>Team members will appear here once added from admin.</p>
                </div>
            <?php else: foreach ($team as $t): ?>
                <div class="ab-team-card">
                    <div class="ab-team-photo">
                        <?php if (!empty($t['photo_url'])): ?>
                            <img src="<?= e($t['photo_url']) ?>" alt="<?= e($t['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <?= strtoupper(substr($t['name'], 0, 1)) ?>
                        <?php endif; ?>
                        <div class="ab-team-overlay"></div>

                        <?php if (!empty($t['linkedin']) || !empty($t['twitter'])): ?>
                            <div class="ab-team-social-overlay">
                                <?php if (!empty($t['linkedin'])): ?>
                                    <a href="<?= e($t['linkedin']) ?>" target="_blank" rel="noopener" title="LinkedIn">
                                        <i class="bi bi-linkedin"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($t['twitter'])): ?>
                                    <a href="<?= e($t['twitter']) ?>" target="_blank" rel="noopener" title="Twitter / X">
                                        <i class="bi bi-twitter-x"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="ab-team-info">
                        <h4 class="ab-team-name"><?= e($t['name']) ?></h4>
                        <?php if (!empty($t['designation'])): ?>
                            <div class="ab-team-role"><?= e($t['designation']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($t['bio'])): ?>
                            <p class="ab-team-bio"><?= e($t['bio']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     CTA
     ============================================================ -->
<section class="ab-cta-section ab-reveal">
    <div class="container">
        <div class="ab-cta-card">
            <div class="ab-cta-blob-1"></div>
            <div class="ab-cta-blob-2"></div>
            <div class="ab-cta-blob-3"></div>
            <div class="ab-cta-grid"></div>

            <div class="ab-cta-content">
                <span class="ab-cta-badge">
                    <i class="bi bi-rocket-takeoff-fill"></i> Join Our Team
                </span>
                <h2 class="ab-cta-title"><?= e($s('cta_title', 'Want to Join Our Team?')) ?></h2>
                <p class="ab-cta-subtitle"><?= e($s('cta_subtitle', "We're always looking for talented people to grow with us.")) ?></p>
                <div class="ab-cta-buttons">
                    <a href="<?= e($s('cta_btn_link', 'careers.php')) ?>" class="ab-btn-cta-white">
                        <i class="bi bi-briefcase-fill"></i> <?= e($s('cta_btn_text', 'View Open Positions')) ?>
                    </a>
                    <a href="contact.php" class="ab-btn-cta-outline">
                        <i class="bi bi-chat-dots-fill"></i> Contact Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
/* ============================================================
   ABOUT PAGE INTERACTIONS
   ============================================================ */
(function() {
    'use strict';

    // Reveal on scroll
    const reveals = document.querySelectorAll('.ab-reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
        reveals.forEach(el => io.observe(el));
    } else {
        reveals.forEach(el => el.classList.add('revealed'));
    }

    // Animated counters
    const counters = document.querySelectorAll('.ab-stat-value[data-count]');
    if (counters.length && 'IntersectionObserver' in window) {
        const counterIO = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.count, 10) || 0;
                const duration = 1400;
                const startTime = performance.now();

                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const val = Math.round(target * eased);
                    const suffix = el.closest('.ab-stat-card')?.querySelector('.ab-stat-label')?.textContent.includes('Clients') ? '+' : (target > 0 ? '+' : '');
                    el.textContent = val.toLocaleString() + (suffix && val > 0 ? suffix : '');
                    if (progress < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                counterIO.unobserve(el);
            });
        }, { threshold: 0.5 });
        counters.forEach(c => counterIO.observe(c));
    }
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
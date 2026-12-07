<?php
header('Content-Type: text/css; charset=UTF-8');
require_once dirname(__DIR__, 3) . '/config/database.php';

$headerSettings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $headerSettings[$row['setting_key']] = $row['setting_value'];
    }
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $headerSettings['_theme_' . $row['setting_key']] = $row['setting_value'];
    }
} catch (Throwable $e) {
    error_log('Public header stylesheet settings load failed: ' . $e->getMessage());
}

$cssValue = static function ($value, $fallback) {
    $value = trim((string)$value);
    return $value !== '' && preg_match('/^[a-zA-Z0-9#(),.% _-]+$/', $value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $fallback;
};
$__bodyFont = $cssValue($headerSettings['_theme_body_font'] ?? 'Inter', 'Inter');
$__headingFont = $cssValue($headerSettings['_theme_heading_font'] ?? 'Inter', 'Inter');
$__baseFontSize = max(12, min(24, (int)($headerSettings['_theme_base_font_size'] ?? 16)));
$headerBg = $cssValue($headerSettings['header_bg'] ?? '#ffffff', '#ffffff');
$headerText = $cssValue($headerSettings['header_text'] ?? '#1B365D', '#1B365D');
$headerAccent = $cssValue($headerSettings['header_accent'] ?? '#2563EB', '#2563EB');
$gradFrom = $cssValue($headerSettings['header_gradient_from'] ?? '#1B365D', '#1B365D');
$gradTo = $cssValue($headerSettings['header_gradient_to'] ?? '#2563EB', '#2563EB');
$topbarBg = $cssValue($headerSettings['topbar_bg'] ?? '#1B365D', '#1B365D');
$topbarColor = $cssValue($headerSettings['topbar_text_color'] ?? '#ffffff', '#ffffff');
$headerSticky = ($headerSettings['header_sticky'] ?? '1') === '1';
$headerStyle = ($headerSettings['header_style'] ?? 'solid') === 'glass' ? 'glass' : 'solid';
$topbarEnabled = ($headerSettings['topbar_enabled'] ?? '0') === '1';
?>
/* ============================================================
   GLOBAL FONT CONSISTENCY
   ============================================================ */
body {
    font-family: '<?= htmlspecialchars($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= htmlspecialchars($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* ============================================================
   DYNAMIC HEADER STYLES
   ============================================================ */
:root {
    --header-bg:      <?= htmlspecialchars($headerBg) ?>;
    --header-text:    <?= htmlspecialchars($headerText) ?>;
    --header-accent:  <?= htmlspecialchars($headerAccent) ?>;
    --grad-from:      <?= htmlspecialchars($gradFrom) ?>;
    --grad-to:        <?= htmlspecialchars($gradTo) ?>;
}

/* Header lock — prevent any page's CSS from changing header sizes */
.public-header .header-inner { padding: 14px 0 !important; }
.public-header .logo-text strong { font-size: 16.5px !important; line-height: 1.1 !important; }
.public-header .logo-text small { font-size: 11px !important; }
.public-header .main-nav .nav-link { font-size: 14px !important; padding: 10px 16px !important; }
.public-header .logo-icon { width: 44px !important; height: 44px !important; font-size: 22px !important; }
.public-header .btn-login-header,
.public-header .btn-track-header,
.public-header .btn-register-header { font-size: 13.5px !important; }

/* ---------- Top Bar ---------- */
.top-notification-bar {
    background: <?= htmlspecialchars($topbarBg) ?>;
    color: <?= htmlspecialchars($topbarColor) ?>;
    padding: 8px 0;
    font-size: 13px;
    text-align: center;
    font-weight: 500;
    position: relative;
    z-index: 1001;
}
.top-notification-bar a {
    color: <?= htmlspecialchars($topbarColor) ?>;
    font-weight: 700;
    text-decoration: underline;
    margin-left: 6px;
}

/* ---------- Header Shell ---------- */
.public-header {
    position: <?= $headerSticky ? 'sticky' : 'relative' ?>;
    top: 0;
    z-index: 1000;
    background: <?= $headerStyle === 'glass' ? 'rgba(255,255,255,0.92)' : htmlspecialchars($headerBg) ?>;
    <?php if ($headerStyle === 'glass'): ?>
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    <?php endif; ?>
    border-bottom: 1px solid rgba(0,0,0,0.06);
    transition: all 0.3s ease;
}
.public-header.scrolled { box-shadow: 0 4px 20px rgba(0,0,0,0.08); }

.header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 0;
    gap: 20px;
}

/* ---------- Logo ---------- */
.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    flex-shrink: 0;
}
.logo-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--grad-from), var(--grad-to));
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 22px;
    box-shadow: 0 6px 16px rgba(37,99,235,0.25);
    transition: transform 0.3s;
}
.logo:hover .logo-icon { transform: scale(1.05) rotate(-3deg); }
.logo-image { height: 44px; max-width: 180px; object-fit: contain; }
.logo-text strong {
    display: block;
    font-size: 16.5px;
    font-weight: 800;
    color: var(--header-text);
    line-height: 1.1;
    letter-spacing: -0.3px;
}
.logo-text small {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
    letter-spacing: 0.3px;
}

/* ---------- Navigation ---------- */
.main-nav {
    display: flex;
    gap: 2px;
    align-items: center;
    flex: 1;
    justify-content: center;
}
.main-nav .nav-link {
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 500;
    color: #475569;
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}
.main-nav .nav-link:hover {
    color: var(--header-accent);
    background: rgba(37,99,235,0.06);
}
.main-nav .nav-link.active {
    color: var(--header-accent);
    background: rgba(37,99,235,0.1);
    font-weight: 700;
}

/* ---------- Right Actions ---------- */
.header-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-shrink: 0;
}

.dm-toggle-slot { display: inline-flex; align-items: center; }

/* ============================================================
   USER MENU DROPDOWN (Login + Register + Track)
   ============================================================ */
.user-menu-wrap { position: relative; }

.user-menu-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 6px 14px 6px 6px;
    border-radius: 30px;
    background: rgba(37,99,235,0.08);
    border: 1.5px solid rgba(37,99,235,0.2);
    cursor: pointer;
    transition: all 0.2s;
    font-family: inherit;
    color: inherit;
}
.user-menu-btn:hover {
    background: rgba(37,99,235,0.15);
    border-color: rgba(37,99,235,0.35);
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(37,99,235,0.15);
}
.user-avatar-circle {
    width: 34px; height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--grad-from), var(--grad-to));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(37,99,235,0.3);
    position: relative;
}
.user-avatar-circle::after {
    content: '';
    position: absolute;
    bottom: -1px; right: -1px;
    width: 10px; height: 10px;
    background: #10b981;
    border-radius: 50%;
    border: 2px solid #fff;
}
[data-theme="dark"] .user-avatar-circle::after { border-color: #0f1a2e; }

.user-menu-text {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--header-text);
    white-space: nowrap;
}
[data-theme="dark"] .user-menu-text { color: #f8fafc; }

.user-menu-chevron {
    font-size: 11px;
    color: #94a3b8;
    transition: transform 0.25s;
}
.user-menu-wrap:hover .user-menu-chevron,
.user-menu-wrap.open .user-menu-chevron { transform: rotate(180deg); }

.user-menu-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    min-width: 270px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(15,23,42,0.15), 0 4px 12px rgba(15,23,42,0.08);
    padding: 8px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(8px);
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 100;
}
.user-menu-wrap:hover .user-menu-dropdown,
.user-menu-wrap.open .user-menu-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
[data-theme="dark"] .user-menu-dropdown { background: #0f1a2e; border-color: #1e293b; }

.user-menu-header {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 6px;
}
[data-theme="dark"] .user-menu-header { border-color: #1e293b; }
.user-menu-header-title {
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-bottom: 3px;
}
.user-menu-header-sub {
    font-size: 12.5px;
    color: #94a3b8;
    line-height: 1.4;
}

.user-menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    text-decoration: none;
    color: #334155;
    font-size: 13.5px;
    font-weight: 600;
    transition: all 0.15s;
    cursor: pointer;
}
[data-theme="dark"] .user-menu-item { color: #cbd5e1; }
.user-menu-item:hover {
    background: #eff6ff;
    color: #2563EB;
    transform: translateX(2px);
}
[data-theme="dark"] .user-menu-item:hover {
    background: rgba(37,99,235,0.15);
    color: #93c5fd;
}
.user-menu-item > i:first-child {
    width: 32px; height: 32px;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; flex-shrink: 0;
}
.umi-blue  { background: rgba(37,99,235,0.12);  color: #2563EB; }
.umi-green { background: rgba(16,185,129,0.12); color: #059669; }
.umi-amber { background: rgba(245,158,11,0.12); color: #d97706; }
[data-theme="dark"] .umi-blue  { background: rgba(37,99,235,0.2);  color: #93c5fd; }
[data-theme="dark"] .umi-green { background: rgba(16,185,129,0.2); color: #6ee7b7; }
[data-theme="dark"] .umi-amber { background: rgba(245,158,11,0.2); color: #fcd34d; }

.user-menu-item-body { flex: 1; min-width: 0; }
.user-menu-item-label { font-size: 13.5px; font-weight: 700; margin-bottom: 2px; }
.user-menu-item-desc  { font-size: 11.5px; color: #94a3b8; font-weight: 500; }

.user-menu-item .umi-arrow {
    color: #cbd5e1;
    font-size: 13px;
    transition: transform 0.2s;
}
.user-menu-item:hover .umi-arrow { color: #2563EB; transform: translateX(3px); }

.user-menu-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 6px 8px;
}
[data-theme="dark"] .user-menu-divider { background: #1e293b; }

/* ============================================================
   LOGGED IN USER CHIP
   ============================================================ */
.user-chip-wrap { position: relative; }
.user-chip-header {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 5px 14px 5px 5px;
    border-radius: 30px;
    background: #f1f5f9;
    text-decoration: none;
    color: #1e293b;
    font-size: 13.5px;
    font-weight: 600;
    transition: all 0.2s;
    border: 1px solid #e2e8f0;
    cursor: pointer;
}
.user-chip-header:hover {
    background: #e2e8f0;
    color: #1e293b;
    border-color: #cbd5e1;
}
.user-chip-header .avatar {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--grad-from), var(--grad-to));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 800; flex-shrink: 0;
}
.user-chip-header .chip-info {
    display: flex; flex-direction: column;
    align-items: flex-start; line-height: 1.2;
}
.user-chip-header .chip-name { font-size: 13px; font-weight: 700; color: #1e293b; }
.user-chip-header .chip-role {
    font-size: 10.5px; color: #64748b;
    font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px;
}
.user-chip-header .chevron { font-size: 11px; color: #94a3b8; transition: transform 0.2s; }
.user-chip-wrap:hover .chevron { transform: rotate(180deg); }

.user-dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.12);
    padding: 8px;
    min-width: 240px;
    opacity: 0; visibility: hidden;
    transform: translateY(8px);
    transition: all 0.2s;
    z-index: 100;
}
.user-chip-wrap:hover .user-dropdown-menu {
    opacity: 1; visibility: visible; transform: translateY(0);
}
.user-dropdown-menu .dropdown-header-user {
    padding: 12px 14px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 6px;
}
.user-dropdown-menu .dropdown-header-user strong {
    display: block; font-size: 14px;
    color: #1e293b; font-weight: 700; margin-bottom: 2px;
}
.user-dropdown-menu .dropdown-header-user small { font-size: 12px; color: #64748b; }
.user-dropdown-menu a {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13.5px;
    color: #334155;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.15s;
}
.user-dropdown-menu a:hover { background: #f0f4ff; color: var(--header-accent); }
.user-dropdown-menu a i { color: var(--header-accent); font-size: 15px; width: 18px; text-align: center; }
.user-dropdown-menu a.danger:hover { background: #fee2e2; color: #dc2626; }
.user-dropdown-menu a.danger i { color: #dc2626; }
.user-dropdown-menu hr { margin: 6px 0; border-color: #f1f5f9; }
.mobile-user-card-info { flex: 1; min-width: 0; }
.user-dropdown-menu a.danger { color: #dc2626; }

/* ---------- Mobile button ---------- */
.mobile-menu-btn {
    display: none;
    width: 42px; height: 42px;
    border-radius: 10px;
    background: #f1f5f9;
    border: none;
    font-size: 20px;
    color: #475569;
    cursor: pointer;
    align-items: center;
    justify-content: center;
}

/* ---------- Mobile menu ---------- */
.mobile-menu {
    display: none;
    position: fixed;
    top: <?= $topbarEnabled ? '105px' : '73px' ?>;
    left: 0; right: 0;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 20px;
    flex-direction: column;
    gap: 4px;
    z-index: 999;
    box-shadow: 0 12px 24px rgba(0,0,0,0.1);
    max-height: calc(100vh - 100px);
    overflow-y: auto;
}
.mobile-menu.show { display: flex; }
.mobile-menu.is-hidden { display: none; }
.mobile-menu a {
    font-size: 14.5px;
    font-weight: 500;
    padding: 12px 16px;
    color: #334155;
    text-decoration: none;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.15s;
}
.mobile-menu a:hover { background: #f0f4ff; color: var(--header-accent); }
.mobile-menu a i { color: var(--header-accent); font-size: 16px; width: 20px; text-align: center; }
.mobile-menu .menu-divider { height: 1px; background: #f1f5f9; margin: 8px 0; }
.mobile-menu .btn-login-mobile {
    background: linear-gradient(135deg, var(--grad-from), var(--grad-to));
    color: #fff !important;
    justify-content: center;
    font-weight: 700;
    margin-top: 4px;
}
.mobile-menu .btn-login-mobile:hover { color: #fff; opacity: 0.95; }

.mobile-user-card {
    display: flex; align-items: center; gap: 12px;
    padding: 14px;
    background: linear-gradient(135deg, #f0f4ff, #e0e7ff);
    border-radius: 12px;
    margin-bottom: 8px;
}
.mobile-user-card .avatar {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--grad-from), var(--grad-to));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; font-weight: 800; flex-shrink: 0;
}
.mobile-user-card strong {
    display: block; font-size: 14px;
    color: #1e293b; font-weight: 700; margin-bottom: 2px;
}
.mobile-user-card small { font-size: 12px; color: #64748b; }

/* ---------- Responsive ---------- */
@media (max-width: 991px) {
    .main-nav { display: none; }
    .mobile-menu-btn { display: flex; }
    .user-menu-text { display: none; }
    .user-menu-btn { padding: 6px; border-radius: 50%; }
    .user-menu-chevron { display: none; }
    .user-chip-header .chip-info { display: none; }
    .user-chip-header { padding: 5px; border-radius: 50%; }
}
@media (max-width: 576px) {
    .header-inner { padding: 12px 0; }
    .logo-text small { display: none; }
    .logo-icon { width: 40px; height: 40px; font-size: 20px; }
}

/* ---------- Dark mode overrides ---------- */
[data-theme="dark"] .public-header {
    background: <?= $headerStyle === 'glass' ? 'rgba(15,26,46,0.92)' : '#0f1a2e' ?>;
    border-bottom-color: rgba(255,255,255,0.06);
}
[data-theme="dark"] .logo-text strong { color: #f8fafc; }
[data-theme="dark"] .logo-text small { color: #94a3b8; }
[data-theme="dark"] .main-nav .nav-link { color: #cbd5e1; }
[data-theme="dark"] .main-nav .nav-link:hover { background: rgba(37,99,235,0.15); }
[data-theme="dark"] .main-nav .nav-link.active { background: rgba(37,99,235,0.2); }
[data-theme="dark"] .user-chip-header { background: #1e293b; border-color: #334155; color: #cbd5e1; }
[data-theme="dark"] .user-chip-header:hover { background: #334155; }
[data-theme="dark"] .user-chip-header .chip-name { color: #f8fafc; }
[data-theme="dark"] .user-chip-header .chip-role { color: #94a3b8; }
[data-theme="dark"] .user-dropdown-menu { background: #0f1a2e; border-color: #1e293b; }
[data-theme="dark"] .user-dropdown-menu a { color: #cbd5e1; }
[data-theme="dark"] .user-dropdown-menu a:hover { background: rgba(37,99,235,0.15); }
[data-theme="dark"] .user-dropdown-menu .dropdown-header-user strong { color: #f8fafc; }
[data-theme="dark"] .mobile-menu-btn { background: #1e293b; color: #cbd5e1; }
[data-theme="dark"] .mobile-menu { background: #0f1a2e; border-color: #1e293b; }
[data-theme="dark"] .mobile-menu a { color: #cbd5e1; }
[data-theme="dark"] .mobile-menu a:hover { background: rgba(37,99,235,0.15); }
[data-theme="dark"] .mobile-user-card { background: linear-gradient(135deg, rgba(37,99,235,0.15), rgba(124,58,237,0.15)); }
[data-theme="dark"] .mobile-user-card strong { color: #f8fafc; }
[data-theme="dark"] .user-menu-btn { background: rgba(37,99,235,0.15); border-color: rgba(37,99,235,0.3); }
[data-theme="dark"] .user-menu-btn:hover { background: rgba(37,99,235,0.25); }
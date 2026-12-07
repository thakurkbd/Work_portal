<?php
/**
 * Public Page Display — PREMIUM v2
 * Advanced system page viewer with TOC, sidebar, related pages, share
 */

require_once __DIR__ . '/../config/database.php';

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
} catch (Exception $e) {}
$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

$primaryColor   = $__theme['primary_color']   ?? '#2563EB';
$secondaryColor = $__theme['secondary_color'] ?? '#1B365D';
$accentColor    = $__theme['accent_color']    ?? '#8b5cf6';

// ============================================================
// LOAD PAGE
// ============================================================
$slug = trim($_GET['slug'] ?? 'about');

$pageData = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM system_pages WHERE slug = ? AND is_published = 1 LIMIT 1");
    $stmt->execute([$slug]);
    $pageData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

if (!$pageData) {
    // Try legacy fallback or redirect
    header('Location: index.php');
    exit;
}

// Increment view count
try {
    $pdo->prepare("UPDATE system_pages SET views_count = COALESCE(views_count, 0) + 1 WHERE id = ?")->execute([$pageData['id']]);
    $pageData['views_count'] = (int)($pageData['views_count'] ?? 0) + 1;
} catch (Exception $e) {}

// Read time
$contentText = strip_tags($pageData['content'] ?? '');
$wordCount = str_word_count($contentText);
$readTime = max(1, ceil($wordCount / 200));

// Last updated
$updatedDate = !empty($pageData['updated_at']) ? date('F j, Y', strtotime($pageData['updated_at'])) : date('F j, Y');
$createdDate = !empty($pageData['created_at']) ? date('F j, Y', strtotime($pageData['created_at'])) : $updatedDate;

// Sidebar pages
$sidebarPages = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, slug, title, hero_icon, category
        FROM system_pages
        WHERE is_published = 1
          AND (show_in_sidebar = 1 OR show_in_sidebar IS NULL)
          AND id != ?
        ORDER BY sort_order ASC, title ASC
        LIMIT 10
    ");
    $stmt->execute([$pageData['id']]);
    $sidebarPages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Related (same category)
$relatedPages = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, slug, title, subtitle, hero_icon
        FROM system_pages
        WHERE is_published = 1 AND category = ? AND id != ?
        ORDER BY sort_order, id
        LIMIT 3
    ");
    $stmt->execute([$pageData['category'] ?? 'General', $pageData['id']]);
    $relatedPages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle  = $pageData['meta_title'] ?: $pageData['title'];
$activePage = '';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}

:root {
    --pg-primary: <?= e($primaryColor) ?>;
    --pg-secondary: <?= e($secondaryColor) ?>;
    --pg-accent: <?= e($accentColor) ?>;
    --pg-bg-primary: #ffffff;
    --pg-bg-secondary: #f8fafc;
    --pg-card-bg: #ffffff;
    --pg-text-primary: #0f172a;
    --pg-text-secondary: #334155;
    --pg-text-muted: #64748b;
    --pg-border: #e2e8f0;
}
[data-theme="dark"] {
    --pg-bg-primary: #0a0f1a;
    --pg-bg-secondary: #0f1a2e;
    --pg-card-bg: #0f1a2e;
    --pg-text-primary: #f8fafc;
    --pg-text-secondary: #cbd5e1;
    --pg-text-muted: #94a3b8;
    --pg-border: #1e293b;
}

/* Reading progress */
.pg-progress {
    position: fixed;
    top: 0; left: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--pg-primary), var(--pg-accent));
    width: 0%;
    z-index: 9999;
    transition: width 0.1s;
    box-shadow: 0 0 12px rgba(37,99,235,0.5);
}

/* HERO */
.pg-hero {
    position: relative;
    padding: 70px 0 60px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .pg-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}
.pg-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.pg-blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.4; }
[data-theme="dark"] .pg-blob { opacity: 0.2; }
.pg-blob-1 { width: 500px; height: 500px; background: var(--pg-primary); top: -220px; right: -120px; animation: pgFloat 14s ease-in-out infinite; }
.pg-blob-2 { width: 400px; height: 400px; background: var(--pg-accent); bottom: -200px; left: -100px; animation: pgFloat 18s ease-in-out infinite reverse; }
@keyframes pgFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(50px,-50px) scale(1.15); }
    66% { transform: translate(-40px,40px) scale(0.9); }
}
.pg-hero-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(37,99,235,0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgba(37,99,235,0.035) 1px, transparent 1px);
    background-size: 64px 64px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
}
[data-theme="dark"] .pg-hero-grid {
    background-image:
        linear-gradient(rgba(96,165,250,0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(96,165,250,0.07) 1px, transparent 1px);
}

.pg-hero-inner { max-width: 900px; margin: 0 auto; text-align: center; position: relative; z-index: 1; }

.pg-breadcrumb {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 8px 18px;
    background: var(--pg-card-bg);
    border: 1px solid var(--pg-border);
    border-radius: 30px;
    margin-bottom: 22px;
    font-size: 12.5px; font-weight: 600;
    box-shadow: 0 4px 16px rgba(0,0,0,0.04);
}
.pg-breadcrumb a { color: var(--pg-text-muted); text-decoration: none; }
.pg-breadcrumb a:hover { color: var(--pg-primary); }
.pg-breadcrumb i { font-size: 10px; opacity: 0.6; color: var(--pg-text-muted); }
.pg-breadcrumb .current { color: var(--pg-primary); font-weight: 700; }

.pg-hero-icon-wrap {
    width: 84px; height: 84px;
    margin: 0 auto 20px;
    border-radius: 22px;
    background: linear-gradient(135deg, var(--pg-primary), var(--pg-accent));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 38px;
    box-shadow: 0 16px 40px rgba(37,99,235,0.32);
    animation: iconFloat 3s ease-in-out infinite;
}
@keyframes iconFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}

.pg-hero-title {
    font-size: 48px; font-weight: 900;
    letter-spacing: -2px; line-height: 1.1;
    color: var(--pg-text-primary);
    margin-bottom: 16px;
}

.pg-hero-subtitle {
    font-size: 17px;
    color: var(--pg-text-muted);
    line-height: 1.6;
    max-width: 720px;
    margin: 0 auto 26px;
}

.pg-hero-meta {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
    font-size: 13px;
    color: var(--pg-text-muted);
}
.pg-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.pg-meta-item i { color: var(--pg-primary); font-size: 14px; }

/* ============================================================
   CONTENT LAYOUT
   ============================================================ */
.pg-section { padding: 60px 0 90px; background: var(--pg-bg-primary); }
.pg-layout {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 60px;
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}
.pg-content-main { min-width: 0; }

/* Content typography */
.pg-content {
    font-size: 16.5px;
    line-height: 1.85;
    color: var(--pg-text-secondary);
}
.pg-content p { margin: 0 0 22px; }
.pg-content h2 {
    font-size: 28px;
    font-weight: 900;
    color: var(--pg-text-primary);
    letter-spacing: -0.8px;
    line-height: 1.25;
    margin: 48px 0 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--pg-border);
    position: relative;
}
.pg-content h2::after {
    content: '';
    position: absolute;
    bottom: -2px; left: 0;
    width: 60px;
    height: 2px;
    background: linear-gradient(90deg, var(--pg-primary), var(--pg-accent));
    border-radius: 2px;
}
.pg-content h2:first-child { margin-top: 0; }
.pg-content h3 {
    font-size: 22px;
    font-weight: 800;
    color: var(--pg-text-primary);
    letter-spacing: -0.4px;
    margin: 36px 0 14px;
}
.pg-content h4 {
    font-size: 18px;
    font-weight: 800;
    color: var(--pg-text-primary);
    margin: 28px 0 12px;
}
.pg-content a {
    color: var(--pg-primary);
    text-decoration: none;
    font-weight: 600;
    border-bottom: 1px solid rgba(37,99,235,0.3);
    transition: all 0.2s;
}
.pg-content a:hover {
    border-bottom-color: var(--pg-primary);
    background: rgba(37,99,235,0.05);
}
.pg-content ul, .pg-content ol { padding-left: 26px; margin: 0 0 22px; }
.pg-content li { margin-bottom: 10px; padding-left: 4px; }
.pg-content li::marker { color: var(--pg-primary); font-weight: 800; }
.pg-content blockquote {
    margin: 30px 0;
    padding: 24px 28px;
    background: var(--pg-bg-secondary);
    border-left: 4px solid var(--pg-accent);
    border-radius: 4px 14px 14px 4px;
    font-style: italic;
    font-size: 17px;
    color: var(--pg-text-primary);
    font-weight: 500;
}
.pg-content img {
    max-width: 100%;
    height: auto;
    border-radius: 16px;
    margin: 24px 0;
    box-shadow: 0 16px 40px rgba(15,36,68,0.1);
}
.pg-content code {
    background: var(--pg-bg-secondary);
    color: var(--pg-primary);
    padding: 3px 8px;
    border-radius: 6px;
    font-family: 'SF Mono', Monaco, monospace;
    font-size: 0.9em;
    font-weight: 600;
}
.pg-content pre {
    background: #0f172a;
    color: #e2e8f0;
    padding: 20px 24px;
    border-radius: 14px;
    overflow-x: auto;
    margin: 24px 0;
}
.pg-content pre code { background: transparent; color: inherit; padding: 0; }
.pg-content strong { color: var(--pg-text-primary); font-weight: 800; }
.pg-content hr { border: none; height: 1px; background: var(--pg-border); margin: 40px 0; }
.pg-content table {
    width: 100%; border-collapse: collapse; margin: 24px 0;
    background: var(--pg-card-bg);
    border-radius: 12px; overflow: hidden;
    border: 1px solid var(--pg-border);
}
.pg-content th {
    background: var(--pg-bg-secondary);
    padding: 12px 16px; text-align: left;
    font-weight: 800; font-size: 13px; color: var(--pg-text-primary);
    text-transform: uppercase; letter-spacing: 0.5px;
    border-bottom: 1px solid var(--pg-border);
}
.pg-content td {
    padding: 12px 16px;
    border-bottom: 1px solid var(--pg-border);
}
.pg-content tr:last-child td { border-bottom: none; }

/* Share */
.pg-share {
    display: flex; align-items: center; gap: 12px;
    margin: 40px 0 0;
    padding: 22px 24px;
    background: var(--pg-bg-secondary);
    border-radius: 16px;
    flex-wrap: wrap;
}
.pg-share-label {
    font-size: 12.5px; font-weight: 800;
    color: var(--pg-text-primary);
    text-transform: uppercase; letter-spacing: 0.8px;
}
.pg-share-buttons { display: flex; gap: 8px; flex-wrap: wrap; flex: 1; }
.pg-share-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 18px;
    border-radius: 11px;
    font-size: 13px; font-weight: 700;
    text-decoration: none;
    transition: all 0.25s;
    cursor: pointer;
    font-family: inherit;
    border: none;
    color: #fff;
}
.pg-share-btn:hover { transform: translateY(-2px); color: #fff; }
.pg-share-wa { background: #25D366; }
.pg-share-wa:hover { box-shadow: 0 8px 20px rgba(37,211,102,0.35); }
.pg-share-tw { background: #000; }
.pg-share-tw:hover { box-shadow: 0 8px 20px rgba(0,0,0,0.3); }
.pg-share-li { background: #0A66C2; }
.pg-share-li:hover { box-shadow: 0 8px 20px rgba(10,102,194,0.35); }
.pg-share-copy { background: linear-gradient(135deg, var(--pg-primary), var(--pg-accent)); }
.pg-share-copy:hover { box-shadow: 0 8px 20px rgba(37,99,235,0.35); }

/* ============================================================
   SIDEBAR
   ============================================================ */
.pg-sidebar {
    position: sticky;
    top: 90px;
    align-self: start;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.pg-side-card {
    background: var(--pg-card-bg);
    border: 1.5px solid var(--pg-border);
    border-radius: 18px;
    padding: 22px;
}
.pg-side-title {
    font-size: 12.5px; font-weight: 900;
    color: var(--pg-text-primary);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin: 0 0 16px;
    padding-bottom: 12px;
    border-bottom: 1.5px solid var(--pg-border);
    display: flex;
    align-items: center;
    gap: 8px;
}
.pg-side-title i { color: var(--pg-primary); font-size: 14px; }

.pg-side-meta { display: flex; flex-direction: column; gap: 14px; }
.pg-side-meta-item { display: flex; align-items: center; gap: 12px; }
.pg-side-meta-icon {
    width: 40px; height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
    color: var(--pg-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; flex-shrink: 0;
}
.pg-side-meta-info { min-width: 0; flex: 1; }
.pg-side-meta-label {
    font-size: 10.5px; color: var(--pg-text-muted);
    font-weight: 800; text-transform: uppercase;
    letter-spacing: 0.5px; margin-bottom: 2px;
}
.pg-side-meta-value {
    font-size: 13.5px; color: var(--pg-text-primary);
    font-weight: 700;
}

/* TOC */
.pg-toc { list-style: none; padding: 0; margin: 0; }
.pg-toc li { margin-bottom: 2px; }
.pg-toc a {
    display: block;
    padding: 8px 12px 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    color: var(--pg-text-muted);
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
    border-left: 3px solid transparent;
    line-height: 1.4;
}
.pg-toc a:hover {
    background: var(--pg-bg-secondary);
    color: var(--pg-primary);
    border-left-color: var(--pg-primary);
}
.pg-toc a.active {
    background: rgba(37,99,235,0.08);
    color: var(--pg-primary);
    font-weight: 800;
    border-left-color: var(--pg-primary);
}
.pg-toc-h3 { padding-left: 28px !important; font-size: 12.5px !important; }

/* Sidebar pages */
.pg-side-pages { display: flex; flex-direction: column; gap: 4px; }
.pg-side-page {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: var(--pg-text-secondary);
    transition: all 0.2s;
    font-size: 13.5px;
    font-weight: 600;
}
.pg-side-page:hover {
    background: rgba(37,99,235,0.06);
    color: var(--pg-primary);
    transform: translateX(3px);
}
.pg-side-page.active {
    background: rgba(37,99,235,0.1);
    color: var(--pg-primary);
    font-weight: 800;
}
.pg-side-page-icon {
    width: 32px; height: 32px;
    border-radius: 9px;
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
    color: var(--pg-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; flex-shrink: 0;
}

/* Back to top */
.pg-back-top {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px;
    background: var(--pg-bg-secondary);
    color: var(--pg-text-primary);
    border: 1.5px solid var(--pg-border);
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s;
    font-family: inherit;
}
.pg-back-top:hover {
    background: var(--pg-primary);
    color: #fff;
    border-color: var(--pg-primary);
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37,99,235,0.25);
}

/* ============================================================
   RELATED PAGES
   ============================================================ */
.pg-related-section {
    padding: 70px 0 90px;
    background: var(--pg-bg-secondary);
}
.pg-related-head {
    text-align: center;
    margin-bottom: 40px;
}
.pg-related-badge {
    display: inline-flex; align-items: center; gap: 8px;
    color: var(--pg-primary);
    font-size: 11.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.8px;
    margin-bottom: 14px; padding: 8px 18px;
    background: rgba(37,99,235,0.08);
    border-radius: 30px;
    border: 1px solid rgba(37,99,235,0.15);
}
.pg-related-title {
    font-size: 32px; font-weight: 900;
    color: var(--pg-text-primary);
    letter-spacing: -1.2px;
    margin: 0;
}
.pg-related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    max-width: 1000px;
    margin: 0 auto;
}
.pg-related-card {
    display: block;
    padding: 26px;
    background: var(--pg-card-bg);
    border: 1.5px solid var(--pg-border);
    border-radius: 18px;
    text-decoration: none;
    color: inherit;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}
.pg-related-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 24px 48px rgba(15,36,68,0.12);
    border-color: transparent;
}
.pg-related-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--pg-primary), var(--pg-accent));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
    margin-bottom: 16px;
    transition: transform 0.3s;
}
.pg-related-card:hover .pg-related-icon {
    transform: scale(1.1) rotate(-5deg);
}
.pg-related-card-title {
    font-size: 17px; font-weight: 800;
    color: var(--pg-text-primary);
    margin-bottom: 8px;
    letter-spacing: -0.3px;
}
.pg-related-card-desc {
    font-size: 13.5px;
    color: var(--pg-text-muted);
    line-height: 1.6;
    margin: 0 0 14px;
}
.pg-related-card-link {
    color: var(--pg-primary);
    font-weight: 800;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: gap 0.25s;
}
.pg-related-card:hover .pg-related-card-link { gap: 10px; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .pg-layout { grid-template-columns: 1fr; gap: 40px; }
    .pg-sidebar { position: static; }
    .pg-hero-title { font-size: 36px; letter-spacing: -1.5px; }
    .pg-content { font-size: 16px; }
    .pg-content h2 { font-size: 24px; }
    .pg-content h3 { font-size: 20px; }
    .pg-related-title { font-size: 26px; letter-spacing: -1px; }
}
@media (max-width: 576px) {
    .pg-hero { padding: 50px 0 40px; }
    .pg-hero-title { font-size: 28px; letter-spacing: -1px; }
    .pg-hero-subtitle { font-size: 15px; }
    .pg-hero-icon-wrap { width: 68px; height: 68px; font-size: 30px; }
    .pg-hero-meta { gap: 14px; font-size: 12.5px; }
    .pg-content { font-size: 15.5px; line-height: 1.75; }
    .pg-content h2 { font-size: 22px; margin: 32px 0 14px; }
    .pg-content h3 { font-size: 18px; margin: 24px 0 12px; }
    .pg-share-btn { flex: 1; justify-content: center; }
    .pg-related-grid { grid-template-columns: 1fr; }
    .pg-related-card { padding: 22px; }
}
</style>

<!-- Reading progress -->
<div class="pg-progress" id="pgProgress"></div>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="pg-hero">
    <div class="pg-hero-blobs">
        <div class="pg-blob pg-blob-1"></div>
        <div class="pg-blob pg-blob-2"></div>
    </div>
    <div class="pg-hero-grid"></div>

    <div class="container">
        <div class="pg-hero-inner">

            <nav class="pg-breadcrumb">
                <a href="index.php">Home</a>
                <i class="bi bi-chevron-right"></i>
                <span class="current"><?= e($pageData['title']) ?></span>
            </nav>

            <div class="pg-hero-icon-wrap">
                <i class="bi <?= e($pageData['hero_icon'] ?: 'bi-file-text-fill') ?>"></i>
            </div>

            <h1 class="pg-hero-title"><?= e($pageData['title']) ?></h1>

            <?php if (!empty($pageData['subtitle'])): ?>
                <p class="pg-hero-subtitle"><?= e($pageData['subtitle']) ?></p>
            <?php endif; ?>

            <div class="pg-hero-meta">
                <?php if (!empty($pageData['category'])): ?>
                <div class="pg-meta-item">
                    <i class="bi bi-tag-fill"></i>
                    <?= e($pageData['category']) ?>
                </div>
                <?php endif; ?>
                <div class="pg-meta-item">
                    <i class="bi bi-clock-history"></i>
                    Updated <?= $updatedDate ?>
                </div>
                <div class="pg-meta-item">
                    <i class="bi bi-book"></i>
                    <?= $readTime ?> min read
                </div>
                <div class="pg-meta-item">
                    <i class="bi bi-eye-fill"></i>
                    <?= number_format((int)$pageData['views_count']) ?> views
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     CONTENT
     ============================================================ -->
<section class="pg-section">
    <div class="container">
        <div class="pg-layout">

            <!-- Main content -->
            <div class="pg-content-main">
                <div class="pg-content" id="pgContent">
                    <?= $pageData['content'] ?>
                </div>

                <!-- Share -->
                <?php
                $shareUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                $shareTitle = urlencode($pageData['title']);
                $shareUrlEnc = urlencode($shareUrl);
                ?>
                <div class="pg-share">
                    <span class="pg-share-label"><i class="bi bi-share-fill"></i> Share</span>
                    <div class="pg-share-buttons">
                        <a href="https://wa.me/?text=<?= $shareTitle ?>%20-%20<?= $shareUrlEnc ?>" target="_blank" rel="noopener" class="pg-share-btn pg-share-wa">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?= $shareTitle ?>&url=<?= $shareUrlEnc ?>" target="_blank" rel="noopener" class="pg-share-btn pg-share-tw">
                            <i class="bi bi-twitter-x"></i> Twitter
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrlEnc ?>" target="_blank" rel="noopener" class="pg-share-btn pg-share-li">
                            <i class="bi bi-linkedin"></i> LinkedIn
                        </a>
                        <button type="button" class="pg-share-btn pg-share-copy" onclick="copyLink(this)">
                            <i class="bi bi-link-45deg"></i> Copy Link
                        </button>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <aside class="pg-sidebar">

                <!-- Meta -->
                <div class="pg-side-card">
                    <h3 class="pg-side-title"><i class="bi bi-info-circle-fill"></i> Page Info</h3>
                    <div class="pg-side-meta">
                        <?php if (!empty($pageData['category'])): ?>
                        <div class="pg-side-meta-item">
                            <div class="pg-side-meta-icon"><i class="bi bi-tag-fill"></i></div>
                            <div class="pg-side-meta-info">
                                <div class="pg-side-meta-label">Category</div>
                                <div class="pg-side-meta-value"><?= e($pageData['category']) ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="pg-side-meta-item">
                            <div class="pg-side-meta-icon"><i class="bi bi-calendar-check"></i></div>
                            <div class="pg-side-meta-info">
                                <div class="pg-side-meta-label">Last Updated</div>
                                <div class="pg-side-meta-value"><?= $updatedDate ?></div>
                            </div>
                        </div>
                        <div class="pg-side-meta-item">
                            <div class="pg-side-meta-icon"><i class="bi bi-book"></i></div>
                            <div class="pg-side-meta-info">
                                <div class="pg-side-meta-label">Read Time</div>
                                <div class="pg-side-meta-value"><?= $readTime ?> minutes</div>
                            </div>
                        </div>
                        <div class="pg-side-meta-item">
                            <div class="pg-side-meta-icon"><i class="bi bi-eye-fill"></i></div>
                            <div class="pg-side-meta-info">
                                <div class="pg-side-meta-label">Views</div>
                                <div class="pg-side-meta-value"><?= number_format((int)$pageData['views_count']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TOC -->
                <?php if (!empty($pageData['show_toc'])): ?>
                <div class="pg-side-card" id="pgTocCard" style="display:none;">
                    <h3 class="pg-side-title"><i class="bi bi-list-ul"></i> On This Page</h3>
                    <ul class="pg-toc" id="pgToc"></ul>
                </div>
                <?php endif; ?>

                <!-- Sidebar pages -->
                <?php if (!empty($sidebarPages)): ?>
                <div class="pg-side-card">
                    <h3 class="pg-side-title"><i class="bi bi-files"></i> Other Pages</h3>
                    <div class="pg-side-pages">
                        <?php foreach ($sidebarPages as $sp): ?>
                            <a href="page.php?slug=<?= urlencode($sp['slug']) ?>" class="pg-side-page <?= $sp['slug'] === $slug ? 'active' : '' ?>">
                                <div class="pg-side-page-icon"><i class="bi <?= e($sp['hero_icon'] ?: 'bi-file-text-fill') ?>"></i></div>
                                <?= e($sp['title']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Back to top -->
                <button type="button" class="pg-back-top" onclick="window.scrollTo({top:0,behavior:'smooth'})">
                    <i class="bi bi-arrow-up"></i> Back to Top
                </button>

                <a href="contact.php" class="pg-back-top" style="text-decoration:none;">
                    <i class="bi bi-chat-dots-fill"></i> Need Help?
                </a>
            </aside>
        </div>
    </div>
</section>

<?php if (!empty($relatedPages)): ?>
<!-- ============================================================
     RELATED PAGES
     ============================================================ -->
<section class="pg-related-section">
    <div class="container">
        <div class="pg-related-head">
            <span class="pg-related-badge">
                <i class="bi bi-files"></i> Related Pages
            </span>
            <h2 class="pg-related-title">You Might Also Like</h2>
        </div>

        <div class="pg-related-grid">
            <?php foreach ($relatedPages as $rp): ?>
                <a href="page.php?slug=<?= urlencode($rp['slug']) ?>" class="pg-related-card">
                    <div class="pg-related-icon">
                        <i class="bi <?= e($rp['hero_icon'] ?: 'bi-file-text-fill') ?>"></i>
                    </div>
                    <h3 class="pg-related-card-title"><?= e($rp['title']) ?></h3>
                    <?php if (!empty($rp['subtitle'])): ?>
                        <p class="pg-related-card-desc"><?= e($rp['subtitle']) ?></p>
                    <?php endif; ?>
                    <span class="pg-related-card-link">Read More <i class="bi bi-arrow-right"></i></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
/* ============================================================
   PAGE INTERACTIONS
   ============================================================ */
(function() {
    'use strict';

    // Reading progress
    const progress = document.getElementById('pgProgress');
    function updateProgress() {
        const winScroll = document.documentElement.scrollTop || document.body.scrollTop;
        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrolled = height > 0 ? (winScroll / height) * 100 : 0;
        if (progress) progress.style.width = scrolled + '%';
    }
    window.addEventListener('scroll', updateProgress, { passive: true });
    updateProgress();

    // Auto TOC
    const content = document.getElementById('pgContent');
    const toc = document.getElementById('pgToc');
    const tocCard = document.getElementById('pgTocCard');

    if (content && toc && tocCard) {
        const headings = content.querySelectorAll('h2, h3');
        if (headings.length >= 3) {
            headings.forEach((h, i) => {
                if (!h.id) {
                    h.id = 'heading-' + i + '-' + h.textContent.toLowerCase().replace(/[^a-z0-9]+/g, '-').substring(0, 40);
                }
                const li = document.createElement('li');
                const a = document.createElement('a');
                a.href = '#' + h.id;
                a.textContent = h.textContent;
                if (h.tagName === 'H3') a.classList.add('pg-toc-h3');
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    const target = document.getElementById(h.id);
                    if (target) {
                        const top = target.getBoundingClientRect().top + window.pageYOffset - 90;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                });
                li.appendChild(a);
                toc.appendChild(li);
            });
            tocCard.style.display = '';

            // Active TOC highlighting
            const tocLinks = toc.querySelectorAll('a');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            tocLinks.forEach(l => l.classList.remove('active'));
                            const active = toc.querySelector('a[href="#' + entry.target.id + '"]');
                            if (active) active.classList.add('active');
                        }
                    });
                }, { rootMargin: '-100px 0px -70% 0px' });
                headings.forEach(h => observer.observe(h));
            }
        }
    }

    // Copy link
    window.copyLink = function(btn) {
        const url = window.location.href;
        const done = () => {
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg"></i> Copied!';
            btn.style.background = '#10b981';
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.style.background = '';
            }, 2000);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(done).catch(() => fallbackCopy(url, done));
        } else {
            fallbackCopy(url, done);
        }
    };
    function fallbackCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        cb();
    }

    // Lazy load images
    content?.querySelectorAll('img').forEach(img => {
        if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
    });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
/**
 * Public Blog Detail Page — PREMIUM v2
 * - Full article view with reading progress
 * - Related posts, share buttons, author info
 * - Font consistency + dark mode
 * - Auto-increments view count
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
$gradientEnd    = $__theme['gradient_end']    ?? '#ec4899';

// ============================================================
// LOAD POST
// ============================================================
$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: blog.php');
    exit;
}

$post = null;
try {
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS author_name, u.avatar AS author_avatar
        FROM blog_posts b
        LEFT JOIN users u ON b.author_id = u.id
        WHERE b.slug = ? AND b.status = 'published' AND b.deleted_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 404 — Not found
if (!$post) {
    http_response_code(404);
    $pageTitle = 'Post Not Found';
    $activePage = 'blog';
    include __DIR__ . '/includes/header.php';
    ?>
    <style>
    body { font-family: '<?= e($__bodyFont) ?>', sans-serif; font-size: <?= $__baseFontSize ?>px; }
    </style>
    <section style="padding: 100px 0; text-align: center;">
        <div class="container">
            <div style="font-size: 90px; color: #cbd5e1; margin-bottom: 20px;"><i class="bi bi-journal-x"></i></div>
            <h1 style="font-size: 32px; font-weight: 900; margin-bottom: 12px; color: #0f172a;">Post Not Found</h1>
            <p style="color: #64748b; margin-bottom: 24px;">This article may have been removed or unpublished.</p>
            <a href="blog.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; border-radius: 12px; font-weight: 700; text-decoration: none;">
                <i class="bi bi-arrow-left"></i> Back to Blog
            </a>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Increment view count (safe)
try {
    $pdo->prepare("UPDATE blog_posts SET views_count = COALESCE(views_count, 0) + 1 WHERE id = ?")->execute([$post['id']]);
    $post['views_count'] = (int)($post['views_count'] ?? 0) + 1;
} catch (Exception $e) {}

// Calculate read time
$contentText = strip_tags($post['content'] ?? '');
$wordCount = str_word_count($contentText);
$readTime = max(1, ceil($wordCount / 200));

// Posted date
$postedDate = !empty($post['published_at']) ? date('F j, Y', strtotime($post['published_at'])) : date('F j, Y');

// Tags (comma-separated)
$tags = !empty($post['tags']) ? array_filter(array_map('trim', explode(',', $post['tags']))) : [];

// Related posts (same category, exclude current)
$related = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, title, slug, excerpt, featured_image, category, published_at
        FROM blog_posts
        WHERE status = 'published' AND deleted_at IS NULL
          AND id != ?
          AND (category = ? OR category IS NULL OR ? IS NULL)
        ORDER BY is_featured DESC, published_at DESC
        LIMIT 3
    ");
    $stmt->execute([$post['id'], $post['category'] ?? null, $post['category'] ?? null]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If not enough, fetch any recent
    if (count($related) < 3) {
        $stmt = $pdo->prepare("
            SELECT id, title, slug, excerpt, featured_image, category, published_at
            FROM blog_posts
            WHERE status = 'published' AND deleted_at IS NULL AND id != ?
            ORDER BY published_at DESC
            LIMIT 3
        ");
        $stmt->execute([$post['id']]);
        $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}

// Prev / Next posts
$prevPost = null; $nextPost = null;
try {
    $stmt = $pdo->prepare("
        SELECT id, title, slug FROM blog_posts
        WHERE status='published' AND deleted_at IS NULL
          AND published_at < ?
        ORDER BY published_at DESC LIMIT 1
    ");
    $stmt->execute([$post['published_at'] ?? date('Y-m-d H:i:s')]);
    $prevPost = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT id, title, slug FROM blog_posts
        WHERE status='published' AND deleted_at IS NULL
          AND published_at > ?
        ORDER BY published_at ASC LIMIT 1
    ");
    $stmt->execute([$post['published_at'] ?? date('Y-m-d H:i:s')]);
    $nextPost = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle  = $post['title'];
$activePage = 'blog';
include __DIR__ . '/includes/header.php';
?>

<style>
/* ============================================================
   BLOG DETAIL — PREMIUM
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
    --bd-primary: <?= e($primaryColor) ?>;
    --bd-secondary: <?= e($secondaryColor) ?>;
    --bd-accent: <?= e($accentColor) ?>;
    --bd-grad-end: <?= e($gradientEnd) ?>;

    --bd-bg-primary: #ffffff;
    --bd-bg-secondary: #f8fafc;
    --bd-card-bg: #ffffff;
    --bd-text-primary: #0f172a;
    --bd-text-secondary: #334155;
    --bd-text-muted: #64748b;
    --bd-border: #e2e8f0;
}
[data-theme="dark"] {
    --bd-bg-primary: #0a0f1a;
    --bd-bg-secondary: #0f1a2e;
    --bd-card-bg: #0f1a2e;
    --bd-text-primary: #f8fafc;
    --bd-text-secondary: #cbd5e1;
    --bd-text-muted: #94a3b8;
    --bd-border: #1e293b;
}

/* Reading progress bar */
.bd-progress {
    position: fixed;
    top: 0;
    left: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--bd-primary), var(--bd-accent), var(--bd-grad-end));
    width: 0%;
    z-index: 9999;
    transition: width 0.1s;
    box-shadow: 0 0 12px rgba(37,99,235,0.5);
}

/* ============================================================
   HERO
   ============================================================ */
.bd-hero {
    position: relative;
    padding: 60px 0 80px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .bd-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}
.bd-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.bd-blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.4; }
[data-theme="dark"] .bd-blob { opacity: 0.2; }
.bd-blob-1 { width: 500px; height: 500px; background: var(--bd-primary); top: -220px; right: -120px; animation: bdFloat 14s ease-in-out infinite; }
.bd-blob-2 { width: 400px; height: 400px; background: var(--bd-accent); bottom: -200px; left: -100px; animation: bdFloat 18s ease-in-out infinite reverse; }
@keyframes bdFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(50px,-50px) scale(1.15); }
    66% { transform: translate(-40px,40px) scale(0.9); }
}
.bd-hero-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(37,99,235,0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgba(37,99,235,0.035) 1px, transparent 1px);
    background-size: 64px 64px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
}
[data-theme="dark"] .bd-hero-grid {
    background-image:
        linear-gradient(rgba(96,165,250,0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(96,165,250,0.07) 1px, transparent 1px);
}

.bd-hero-inner {
    max-width: 860px;
    margin: 0 auto;
    text-align: center;
    position: relative;
    z-index: 1;
}

/* Breadcrumb */
.bd-breadcrumb {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 18px;
    background: var(--bd-card-bg);
    border: 1px solid var(--bd-border);
    border-radius: 30px;
    margin-bottom: 24px;
    font-size: 12.5px;
    font-weight: 600;
    box-shadow: 0 4px 16px rgba(0,0,0,0.04);
}
.bd-breadcrumb a {
    color: var(--bd-text-muted);
    text-decoration: none;
    transition: color 0.2s;
}
.bd-breadcrumb a:hover { color: var(--bd-primary); }
.bd-breadcrumb i {
    color: var(--bd-text-muted);
    font-size: 10px;
    opacity: 0.6;
}
.bd-breadcrumb .current { color: var(--bd-primary); font-weight: 700; }

/* Category badge */
.bd-cat-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 18px;
    background: rgba(37,99,235,0.1);
    color: var(--bd-primary);
    border: 1px solid rgba(37,99,235,0.2);
    border-radius: 30px;
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 22px;
}

.bd-title {
    font-size: 52px;
    font-weight: 900;
    line-height: 1.15;
    letter-spacing: -2px;
    color: var(--bd-text-primary);
    margin-bottom: 24px;
}

.bd-meta {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
    font-size: 13.5px;
    color: var(--bd-text-muted);
    margin-bottom: 32px;
}
.bd-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}
.bd-meta-item i { color: var(--bd-primary); font-size: 14px; }
.bd-meta-author {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: var(--bd-text-primary);
}
.bd-meta-avatar {
    width: 30px; height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--bd-primary), var(--bd-accent));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 800;
    overflow: hidden;
}
.bd-meta-avatar img { width: 100%; height: 100%; object-fit: cover; }

/* ============================================================
   FEATURED IMAGE
   ============================================================ */
.bd-featured-image {
    max-width: 1000px;
    margin: -50px auto 50px;
    padding: 0 20px;
    position: relative;
    z-index: 2;
}
.bd-featured-image-inner {
    width: 100%;
    aspect-ratio: 16/8;
    background: linear-gradient(135deg, var(--bd-primary), var(--bd-accent));
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 40px 80px rgba(15,36,68,0.18);
    position: relative;
    border: 6px solid var(--bd-bg-primary);
}
[data-theme="dark"] .bd-featured-image-inner { border-color: #0a0f1a; }
.bd-featured-image-inner img {
    width: 100%; height: 100%;
    object-fit: cover;
}
.bd-featured-image-placeholder {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 100px;
    position: relative;
    overflow: hidden;
}
.bd-featured-image-placeholder::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at 30% 30%, rgba(255,255,255,0.2), transparent 50%),
        radial-gradient(circle at 70% 70%, rgba(236,72,153,0.3), transparent 50%);
}

/* ============================================================
   ARTICLE
   ============================================================ */
.bd-article-section {
    padding: 40px 0 80px;
    background: var(--bd-bg-primary);
}
.bd-layout {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 60px;
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}

.bd-article { min-width: 0; }

/* Excerpt */
.bd-excerpt {
    font-size: 19px;
    line-height: 1.7;
    color: var(--bd-text-secondary);
    font-weight: 500;
    margin-bottom: 36px;
    padding: 24px 28px;
    background: var(--bd-bg-secondary);
    border-left: 4px solid var(--bd-primary);
    border-radius: 4px 14px 14px 4px;
    position: relative;
}
.bd-excerpt::before {
    content: '"';
    position: absolute;
    top: 6px; left: 12px;
    font-size: 60px;
    color: var(--bd-primary);
    opacity: 0.15;
    line-height: 1;
    font-family: Georgia, serif;
}

/* Rich content */
.bd-content {
    font-size: 17px;
    line-height: 1.85;
    color: var(--bd-text-secondary);
}
.bd-content p { margin: 0 0 24px; }
.bd-content h2 {
    font-size: 30px;
    font-weight: 900;
    color: var(--bd-text-primary);
    letter-spacing: -1px;
    line-height: 1.25;
    margin: 48px 0 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--bd-border);
    position: relative;
}
.bd-content h2::after {
    content: '';
    position: absolute;
    bottom: -2px; left: 0;
    width: 60px;
    height: 2px;
    background: linear-gradient(90deg, var(--bd-primary), var(--bd-accent));
    border-radius: 2px;
}
.bd-content h3 {
    font-size: 24px;
    font-weight: 800;
    color: var(--bd-text-primary);
    letter-spacing: -0.5px;
    line-height: 1.3;
    margin: 36px 0 16px;
}
.bd-content h4 {
    font-size: 19px;
    font-weight: 800;
    color: var(--bd-text-primary);
    margin: 28px 0 12px;
}
.bd-content a {
    color: var(--bd-primary);
    text-decoration: none;
    font-weight: 600;
    border-bottom: 1px solid rgba(37,99,235,0.3);
    transition: all 0.2s;
}
.bd-content a:hover {
    border-bottom-color: var(--bd-primary);
    background: rgba(37,99,235,0.05);
}
.bd-content ul, .bd-content ol {
    padding-left: 26px;
    margin: 0 0 24px;
}
.bd-content li {
    margin-bottom: 10px;
    padding-left: 4px;
}
.bd-content li::marker {
    color: var(--bd-primary);
    font-weight: 800;
}
.bd-content blockquote {
    margin: 32px 0;
    padding: 24px 28px;
    background: var(--bd-bg-secondary);
    border-left: 4px solid var(--bd-accent);
    border-radius: 4px 14px 14px 4px;
    font-style: italic;
    font-size: 18px;
    color: var(--bd-text-primary);
    font-weight: 500;
    position: relative;
}
.bd-content blockquote::before {
    content: '"';
    position: absolute;
    top: 4px; left: 10px;
    font-size: 60px;
    color: var(--bd-accent);
    opacity: 0.2;
    line-height: 1;
    font-family: Georgia, serif;
}
.bd-content img {
    max-width: 100%;
    height: auto;
    border-radius: 16px;
    margin: 24px 0;
    box-shadow: 0 16px 40px rgba(15,36,68,0.1);
}
.bd-content code {
    background: var(--bd-bg-secondary);
    color: var(--bd-primary);
    padding: 3px 8px;
    border-radius: 6px;
    font-family: 'SF Mono', Monaco, monospace;
    font-size: 0.9em;
    font-weight: 600;
}
.bd-content pre {
    background: #0f172a;
    color: #e2e8f0;
    padding: 20px 24px;
    border-radius: 14px;
    overflow-x: auto;
    margin: 24px 0;
    font-family: 'SF Mono', Monaco, monospace;
    font-size: 14px;
    line-height: 1.6;
}
.bd-content pre code {
    background: transparent;
    color: inherit;
    padding: 0;
}
.bd-content strong {
    color: var(--bd-text-primary);
    font-weight: 800;
}
.bd-content hr {
    border: none;
    height: 1px;
    background: var(--bd-border);
    margin: 40px 0;
}

/* Tags */
.bd-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 40px 0 32px;
    padding-top: 32px;
    border-top: 1px solid var(--bd-border);
}
.bd-tag {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 16px;
    background: var(--bd-bg-secondary);
    color: var(--bd-text-secondary);
    border: 1.5px solid var(--bd-border);
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
}
.bd-tag:hover {
    background: var(--bd-primary);
    color: #fff;
    border-color: var(--bd-primary);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(37,99,235,0.25);
}
.bd-tag i { font-size: 11px; }

/* Share */
.bd-share {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 32px 0;
    padding: 20px 24px;
    background: var(--bd-bg-secondary);
    border-radius: 16px;
    flex-wrap: wrap;
}
.bd-share-label {
    font-size: 13px;
    font-weight: 800;
    color: var(--bd-text-primary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.bd-share-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    flex: 1;
}
.bd-share-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s;
    border: 1.5px solid transparent;
    cursor: pointer;
    font-family: inherit;
    background: transparent;
}
.bd-share-btn:hover { transform: translateY(-2px); }
.bd-share-wa { background: #25D366; color: #fff; }
.bd-share-wa:hover { color: #fff; box-shadow: 0 8px 20px rgba(37,211,102,0.35); }
.bd-share-tw { background: #000; color: #fff; }
.bd-share-tw:hover { color: #fff; box-shadow: 0 8px 20px rgba(0,0,0,0.3); }
.bd-share-li { background: #0A66C2; color: #fff; }
.bd-share-li:hover { color: #fff; box-shadow: 0 8px 20px rgba(10,102,194,0.35); }
.bd-share-em { background: #f1f5f9; color: #475569; border-color: var(--bd-border); }
.bd-share-em:hover { background: #e2e8f0; color: #1e293b; }
[data-theme="dark"] .bd-share-em { background: #1e293b; color: #cbd5e1; border-color: #334155; }
[data-theme="dark"] .bd-share-em:hover { background: #334155; color: #f8fafc; }
.bd-share-copy { background: #8b5cf6; color: #fff; }
.bd-share-copy:hover { color: #fff; box-shadow: 0 8px 20px rgba(139,92,246,0.35); }

/* Author box */
.bd-author-box {
    display: flex;
    gap: 20px;
    align-items: center;
    padding: 28px;
    background: var(--bd-bg-secondary);
    border: 1.5px solid var(--bd-border);
    border-radius: 20px;
    margin: 40px 0;
}
.bd-author-avatar {
    width: 80px; height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--bd-primary), var(--bd-accent));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 32px; font-weight: 800;
    flex-shrink: 0;
    box-shadow: 0 12px 30px rgba(37,99,235,0.3);
    overflow: hidden;
}
.bd-author-avatar img { width: 100%; height: 100%; object-fit: cover; }
.bd-author-info { flex: 1; min-width: 0; }
.bd-author-label {
    font-size: 11px;
    font-weight: 800;
    color: var(--bd-text-muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 4px;
}
.bd-author-name {
    font-size: 18px;
    font-weight: 800;
    color: var(--bd-text-primary);
    margin-bottom: 6px;
    letter-spacing: -0.3px;
}
.bd-author-bio {
    font-size: 13.5px;
    color: var(--bd-text-muted);
    line-height: 1.6;
    margin: 0;
}

/* Prev/Next */
.bd-nav {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin: 40px 0;
}
.bd-nav-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px;
    background: var(--bd-card-bg);
    border: 1.5px solid var(--bd-border);
    border-radius: 16px;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s;
}
.bd-nav-item:hover {
    transform: translateY(-4px);
    border-color: var(--bd-primary);
    box-shadow: 0 16px 40px rgba(37,99,235,0.12);
}
.bd-nav-item.next { flex-direction: row-reverse; text-align: right; }
.bd-nav-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
    color: var(--bd-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    transition: all 0.3s;
}
.bd-nav-item:hover .bd-nav-icon {
    background: var(--bd-primary);
    color: #fff;
    transform: scale(1.08);
}
.bd-nav-info { flex: 1; min-width: 0; }
.bd-nav-label {
    font-size: 11px;
    font-weight: 800;
    color: var(--bd-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-bottom: 4px;
}
.bd-nav-title {
    font-size: 14.5px;
    font-weight: 800;
    color: var(--bd-text-primary);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    letter-spacing: -0.2px;
}

/* ============================================================
   SIDEBAR
   ============================================================ */
.bd-sidebar {
    position: sticky;
    top: 90px;
    align-self: start;
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.bd-side-card {
    background: var(--bd-card-bg);
    border: 1.5px solid var(--bd-border);
    border-radius: 18px;
    padding: 22px;
}
.bd-side-title {
    font-size: 13px;
    font-weight: 900;
    color: var(--bd-text-primary);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin: 0 0 16px;
    padding-bottom: 12px;
    border-bottom: 1.5px solid var(--bd-border);
    display: flex;
    align-items: center;
    gap: 8px;
}
.bd-side-title i { color: var(--bd-primary); font-size: 14px; }

.bd-side-meta {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.bd-side-meta-item {
    display: flex;
    align-items: center;
    gap: 12px;
}
.bd-side-meta-icon {
    width: 40px; height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
    color: var(--bd-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.bd-side-meta-info { min-width: 0; flex: 1; }
.bd-side-meta-label {
    font-size: 10.5px;
    color: var(--bd-text-muted);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}
.bd-side-meta-value {
    font-size: 13.5px;
    color: var(--bd-text-primary);
    font-weight: 700;
}

/* TOC */
.bd-toc {
    list-style: none;
    padding: 0;
    margin: 0;
}
.bd-toc li {
    margin-bottom: 2px;
}
.bd-toc a {
    display: block;
    padding: 8px 12px 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    color: var(--bd-text-muted);
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
    border-left: 3px solid transparent;
    position: relative;
    line-height: 1.4;
}
.bd-toc a:hover {
    background: var(--bd-bg-secondary);
    color: var(--bd-primary);
    border-left-color: var(--bd-primary);
}
.bd-toc a.active {
    background: rgba(37,99,235,0.08);
    color: var(--bd-primary);
    font-weight: 800;
    border-left-color: var(--bd-primary);
}
.bd-toc-h3 { padding-left: 28px !important; font-size: 12.5px !important; }

/* Related in sidebar */
.bd-side-related {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.bd-side-related-item {
    display: flex;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s;
}
.bd-side-related-item:hover { transform: translateX(4px); }
.bd-side-related-thumb {
    width: 64px; height: 64px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--bd-primary), var(--bd-accent));
    overflow: hidden;
    flex-shrink: 0;
}
.bd-side-related-thumb img { width: 100%; height: 100%; object-fit: cover; }
.bd-side-related-thumb i {
    color: #fff;
    font-size: 22px;
    display: flex; align-items: center; justify-content: center;
    width: 100%; height: 100%;
}
.bd-side-related-info { flex: 1; min-width: 0; }
.bd-side-related-title {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--bd-text-primary);
    line-height: 1.4;
    margin-bottom: 4px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.bd-side-related-date {
    font-size: 11.5px;
    color: var(--bd-text-muted);
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Back to top */
.bd-back-top {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px;
    background: var(--bd-bg-secondary);
    color: var(--bd-text-primary);
    border: 1.5px solid var(--bd-border);
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s;
    font-family: inherit;
}
.bd-back-top:hover {
    background: var(--bd-primary);
    color: #fff;
    border-color: var(--bd-primary);
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37,99,235,0.25);
}

/* ============================================================
   RELATED POSTS (bottom)
   ============================================================ */
.bd-related-section {
    padding: 80px 0 100px;
    background: var(--bd-bg-secondary);
}
.bd-related-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 40px;
    flex-wrap: wrap;
    gap: 20px;
    max-width: 1100px;
    margin-left: auto;
    margin-right: auto;
    padding: 0 20px;
}
.bd-related-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--bd-primary);
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.8px;
    margin-bottom: 14px;
    padding: 8px 18px;
    background: rgba(37,99,235,0.08);
    border-radius: 30px;
    border: 1px solid rgba(37,99,235,0.15);
}
.bd-related-title {
    font-size: 34px;
    font-weight: 900;
    color: var(--bd-text-primary);
    letter-spacing: -1.5px;
    line-height: 1.15;
    margin: 0;
}
.bd-related-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--bd-primary);
    font-weight: 800;
    font-size: 14px;
    text-decoration: none;
    transition: gap 0.2s;
}
.bd-related-link:hover { gap: 12px; color: var(--bd-secondary); }

.bd-related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}
.bd-related-card {
    background: var(--bd-card-bg);
    border-radius: 20px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    border: 1.5px solid var(--bd-border);
    transition: all 0.4s;
    display: flex;
    flex-direction: column;
}
.bd-related-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.18);
    border-color: transparent;
}
.bd-related-img {
    height: 180px;
    background: linear-gradient(135deg, var(--bd-primary), var(--bd-accent));
    overflow: hidden;
    position: relative;
}
.bd-related-img img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.6s;
}
.bd-related-card:hover .bd-related-img img { transform: scale(1.1); }
.bd-related-img i {
    color: #fff;
    font-size: 56px;
    display: flex; align-items: center; justify-content: center;
    width: 100%; height: 100%;
}
.bd-related-body {
    padding: 22px;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.bd-related-cat {
    display: inline-block;
    padding: 5px 12px;
    background: rgba(37,99,235,0.1);
    color: var(--bd-primary);
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
    align-self: flex-start;
}
.bd-related-card-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--bd-text-primary);
    margin-bottom: 10px;
    line-height: 1.4;
    letter-spacing: -0.3px;
}
.bd-related-card-excerpt {
    font-size: 13px;
    color: var(--bd-text-muted);
    line-height: 1.6;
    margin-bottom: 14px;
    flex: 1;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.bd-related-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: var(--bd-text-muted);
}
.bd-related-read {
    color: var(--bd-primary);
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: gap 0.25s;
}
.bd-related-card:hover .bd-related-read { gap: 10px; }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991px) {
    .bd-layout { grid-template-columns: 1fr; gap: 40px; }
    .bd-sidebar { position: static; }
    .bd-title { font-size: 38px; letter-spacing: -1.5px; }
    .bd-hero { padding: 40px 0 60px; }
    .bd-hero-inner { padding: 0 20px; }
    .bd-featured-image { margin-top: -40px; }
    .bd-content { font-size: 16px; }
    .bd-content h2 { font-size: 26px; }
    .bd-content h3 { font-size: 21px; }
    .bd-related-title { font-size: 26px; letter-spacing: -1px; }
    .bd-related-head { flex-direction: column; align-items: flex-start; }
}
@media (max-width: 576px) {
    .bd-hero { padding: 30px 0 50px; }
    .bd-title { font-size: 28px; letter-spacing: -1px; }
    .bd-hero-subtitle { font-size: 14px; }
    .bd-meta { gap: 14px; font-size: 12.5px; }
    .bd-featured-image-inner { border-radius: 20px; border-width: 4px; aspect-ratio: 4/3; }
    .bd-featured-image-placeholder { font-size: 60px; }
    .bd-excerpt { font-size: 15px; padding: 20px 22px; }
    .bd-excerpt::before { font-size: 44px; }
    .bd-content { font-size: 15.5px; line-height: 1.8; }
    .bd-content h2 { font-size: 22px; margin: 36px 0 16px; }
    .bd-content h3 { font-size: 18px; margin: 28px 0 12px; }
    .bd-content img { border-radius: 12px; }
    .bd-author-box { flex-direction: column; text-align: center; padding: 22px; }
    .bd-author-avatar { width: 68px; height: 68px; font-size: 26px; }
    .bd-nav { grid-template-columns: 1fr; }
    .bd-nav-item.next { flex-direction: row; text-align: left; }
    .bd-share { padding: 16px; }
    .bd-share-btn { flex: 1; justify-content: center; }
    .bd-related-grid { grid-template-columns: 1fr; gap: 16px; }
    .bd-related-card { border-radius: 16px; }
}
</style>

<!-- Reading progress -->
<div class="bd-progress" id="bdProgress"></div>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="bd-hero">
    <div class="bd-hero-blobs">
        <div class="bd-blob bd-blob-1"></div>
        <div class="bd-blob bd-blob-2"></div>
    </div>
    <div class="bd-hero-grid"></div>

    <div class="container">
        <div class="bd-hero-inner">

            <!-- Breadcrumb -->
            <nav class="bd-breadcrumb">
                <a href="index.php">Home</a>
                <i class="bi bi-chevron-right"></i>
                <a href="blog.php">Blog</a>
                <i class="bi bi-chevron-right"></i>
                <span class="current"><?= e(substr($post['title'], 0, 40)) ?><?= strlen($post['title']) > 40 ? '...' : '' ?></span>
            </nav>

            <?php if (!empty($post['category'])): ?>
                <div class="bd-cat-badge">
                    <i class="bi bi-tag-fill"></i>
                    <?= e($post['category']) ?>
                </div>
            <?php endif; ?>

            <h1 class="bd-title"><?= e($post['title']) ?></h1>

            <div class="bd-meta">
                <?php if (!empty($post['author_name'])): ?>
                <div class="bd-meta-item bd-meta-author">
                    <div class="bd-meta-avatar">
                        <?php if (!empty($post['author_avatar'])): ?>
                            <img src="<?= e($post['author_avatar']) ?>" alt="">
                        <?php else: ?>
                            <?= strtoupper(substr($post['author_name'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <?= e($post['author_name']) ?>
                </div>
                <?php endif; ?>

                <div class="bd-meta-item">
                    <i class="bi bi-calendar3"></i>
                    <?= $postedDate ?>
                </div>

                <div class="bd-meta-item">
                    <i class="bi bi-clock"></i>
                    <?= $readTime ?> min read
                </div>

                <div class="bd-meta-item">
                    <i class="bi bi-eye"></i>
                    <?= number_format((int)$post['views_count']) ?> views
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     FEATURED IMAGE
     ============================================================ -->
<div class="bd-featured-image">
    <div class="bd-featured-image-inner">
        <?php if (!empty($post['featured_image'])): ?>
            <img src="<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>">
        <?php else: ?>
            <div class="bd-featured-image-placeholder">
                <i class="bi bi-journal-richtext" style="position:relative;z-index:1;"></i>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     ARTICLE + SIDEBAR
     ============================================================ -->
<section class="bd-article-section">
    <div class="container">
        <div class="bd-layout">

            <!-- ============ ARTICLE ============ -->
            <article class="bd-article">

                <?php if (!empty($post['excerpt'])): ?>
                    <div class="bd-excerpt">
                        <?= e($post['excerpt']) ?>
                    </div>
                <?php endif; ?>

                <div class="bd-content" id="bdContent">
                    <?= $post['content'] ?>
                </div>

                <?php if (!empty($tags)): ?>
                    <div class="bd-tags">
                        <?php foreach ($tags as $tag): ?>
                            <a href="blog.php?q=<?= urlencode($tag) ?>" class="bd-tag">
                                <i class="bi bi-hash"></i><?= e($tag) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Share -->
                <?php
                $shareUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
                $shareTitle = urlencode($post['title']);
                $shareUrlEnc = urlencode($shareUrl);
                ?>
                <div class="bd-share">
                    <span class="bd-share-label">
                        <i class="bi bi-share-fill"></i> Share
                    </span>
                    <div class="bd-share-buttons">
                        <a href="https://wa.me/?text=<?= $shareTitle ?>%20-%20<?= $shareUrlEnc ?>"
                           target="_blank" rel="noopener" class="bd-share-btn bd-share-wa">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?= $shareTitle ?>&url=<?= $shareUrlEnc ?>"
                           target="_blank" rel="noopener" class="bd-share-btn bd-share-tw">
                            <i class="bi bi-twitter-x"></i> Twitter
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrlEnc ?>"
                           target="_blank" rel="noopener" class="bd-share-btn bd-share-li">
                            <i class="bi bi-linkedin"></i> LinkedIn
                        </a>
                        <a href="mailto:?subject=<?= $shareTitle ?>&body=<?= $shareUrlEnc ?>"
                           class="bd-share-btn bd-share-em">
                            <i class="bi bi-envelope-fill"></i> Email
                        </a>
                        <button type="button" class="bd-share-btn bd-share-copy" onclick="copyLink(this)">
                            <i class="bi bi-link-45deg"></i> Copy Link
                        </button>
                    </div>
                </div>

                <!-- Author box -->
                <?php if (!empty($post['author_name'])): ?>
                <div class="bd-author-box">
                    <div class="bd-author-avatar">
                        <?php if (!empty($post['author_avatar'])): ?>
                            <img src="<?= e($post['author_avatar']) ?>" alt="">
                        <?php else: ?>
                            <?= strtoupper(substr($post['author_name'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div class="bd-author-info">
                        <div class="bd-author-label">Written by</div>
                        <div class="bd-author-name"><?= e($post['author_name']) ?></div>
                        <p class="bd-author-bio">Passionate writer sharing insights on technology, careers, and innovation.</p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Prev/Next navigation -->
                <?php if ($prevPost || $nextPost): ?>
                <div class="bd-nav">
                    <?php if ($prevPost): ?>
                        <a href="blog-detail.php?slug=<?= urlencode($prevPost['slug']) ?>" class="bd-nav-item">
                            <div class="bd-nav-icon"><i class="bi bi-arrow-left"></i></div>
                            <div class="bd-nav-info">
                                <div class="bd-nav-label">Previous</div>
                                <div class="bd-nav-title"><?= e($prevPost['title']) ?></div>
                            </div>
                        </a>
                    <?php else: ?><div></div><?php endif; ?>

                    <?php if ($nextPost): ?>
                        <a href="blog-detail.php?slug=<?= urlencode($nextPost['slug']) ?>" class="bd-nav-item next">
                            <div class="bd-nav-icon"><i class="bi bi-arrow-right"></i></div>
                            <div class="bd-nav-info">
                                <div class="bd-nav-label">Next</div>
                                <div class="bd-nav-title"><?= e($nextPost['title']) ?></div>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </article>

            <!-- ============ SIDEBAR ============ -->
            <aside class="bd-sidebar">

                <!-- Meta -->
                <div class="bd-side-card">
                    <h3 class="bd-side-title"><i class="bi bi-info-circle-fill"></i> Article Info</h3>
                    <div class="bd-side-meta">
                        <?php if (!empty($post['category'])): ?>
                        <div class="bd-side-meta-item">
                            <div class="bd-side-meta-icon"><i class="bi bi-tag-fill"></i></div>
                            <div class="bd-side-meta-info">
                                <div class="bd-side-meta-label">Category</div>
                                <div class="bd-side-meta-value"><?= e($post['category']) ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="bd-side-meta-item">
                            <div class="bd-side-meta-icon"><i class="bi bi-calendar3"></i></div>
                            <div class="bd-side-meta-info">
                                <div class="bd-side-meta-label">Published</div>
                                <div class="bd-side-meta-value"><?= $postedDate ?></div>
                            </div>
                        </div>
                        <div class="bd-side-meta-item">
                            <div class="bd-side-meta-icon"><i class="bi bi-clock"></i></div>
                            <div class="bd-side-meta-info">
                                <div class="bd-side-meta-label">Read Time</div>
                                <div class="bd-side-meta-value"><?= $readTime ?> minutes</div>
                            </div>
                        </div>
                        <div class="bd-side-meta-item">
                            <div class="bd-side-meta-icon"><i class="bi bi-eye-fill"></i></div>
                            <div class="bd-side-meta-info">
                                <div class="bd-side-meta-label">Views</div>
                                <div class="bd-side-meta-value"><?= number_format((int)$post['views_count']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TOC -->
                <div class="bd-side-card" id="bdTocCard" style="display:none;">
                    <h3 class="bd-side-title"><i class="bi bi-list-ul"></i> Table of Contents</h3>
                    <ul class="bd-toc" id="bdToc"></ul>
                </div>

                <!-- Related in sidebar -->
                <?php if (!empty($related)): ?>
                <div class="bd-side-card">
                    <h3 class="bd-side-title"><i class="bi bi-journal-text"></i> Related Posts</h3>
                    <div class="bd-side-related">
                        <?php foreach (array_slice($related, 0, 3) as $r): ?>
                            <a href="blog-detail.php?slug=<?= urlencode($r['slug']) ?>" class="bd-side-related-item">
                                <div class="bd-side-related-thumb">
                                    <?php if (!empty($r['featured_image'])): ?>
                                        <img src="<?= e($r['featured_image']) ?>" alt="">
                                    <?php else: ?>
                                        <i class="bi bi-journal-richtext"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="bd-side-related-info">
                                    <div class="bd-side-related-title"><?= e($r['title']) ?></div>
                                    <div class="bd-side-related-date">
                                        <i class="bi bi-calendar3"></i>
                                        <?= !empty($r['published_at']) ? date('d M Y', strtotime($r['published_at'])) : '' ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Back to top -->
                <button type="button" class="bd-back-top" onclick="window.scrollTo({top:0,behavior:'smooth'})">
                    <i class="bi bi-arrow-up"></i> Back to Top
                </button>

                <a href="blog.php" class="bd-back-top" style="text-decoration:none;">
                    <i class="bi bi-arrow-left"></i> All Articles
                </a>

            </aside>
        </div>
    </div>
</section>

<?php if (!empty($related)): ?>
<!-- ============================================================
     RELATED POSTS
     ============================================================ -->
<section class="bd-related-section">
    <div class="container">
        <div class="bd-related-head">
            <div>
                <span class="bd-related-badge">
                    <i class="bi bi-lightning-fill"></i> Keep Reading
                </span>
                <h2 class="bd-related-title">You Might Also Like</h2>
            </div>
            <a href="blog.php" class="bd-related-link">
                View All Posts <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="bd-related-grid">
            <?php foreach (array_slice($related, 0, 3) as $r): 
                $rExcerpt = !empty($r['excerpt']) ? substr($r['excerpt'], 0, 100) : '';
            ?>
                <a href="blog-detail.php?slug=<?= urlencode($r['slug']) ?>" class="bd-related-card">
                    <div class="bd-related-img">
                        <?php if (!empty($r['featured_image'])): ?>
                            <img src="<?= e($r['featured_image']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <i class="bi bi-journal-richtext"></i>
                        <?php endif; ?>
                    </div>
                    <div class="bd-related-body">
                        <?php if (!empty($r['category'])): ?>
                            <span class="bd-related-cat"><?= e($r['category']) ?></span>
                        <?php endif; ?>
                        <h3 class="bd-related-card-title"><?= e($r['title']) ?></h3>
                        <?php if ($rExcerpt): ?>
                            <p class="bd-related-card-excerpt"><?= e($rExcerpt) ?>...</p>
                        <?php endif; ?>
                        <div class="bd-related-footer">
                            <span><i class="bi bi-calendar3"></i> <?= !empty($r['published_at']) ? date('d M Y', strtotime($r['published_at'])) : '' ?></span>
                            <span class="bd-related-read">Read <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
/* ============================================================
   BLOG DETAIL — INTERACTIONS
   ============================================================ */
(function() {
    'use strict';

    // ---------- Reading progress ----------
    const progress = document.getElementById('bdProgress');
    function updateProgress() {
        const winScroll = document.documentElement.scrollTop || document.body.scrollTop;
        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrolled = height > 0 ? (winScroll / height) * 100 : 0;
        if (progress) progress.style.width = scrolled + '%';
    }
    window.addEventListener('scroll', updateProgress, { passive: true });
    updateProgress();

    // ---------- Auto-generate Table of Contents ----------
    const content = document.getElementById('bdContent');
    const toc = document.getElementById('bdToc');
    const tocCard = document.getElementById('bdTocCard');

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
                if (h.tagName === 'H3') a.classList.add('bd-toc-h3');
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    const target = document.getElementById(h.id);
                    if (target) {
                        const offset = 90;
                        const top = target.getBoundingClientRect().top + window.pageYOffset - offset;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                });
                li.appendChild(a);
                toc.appendChild(li);
            });
            tocCard.style.display = '';

            // Highlight active TOC item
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

    // ---------- Copy link ----------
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

    // ---------- Lazy load images ----------
    content?.querySelectorAll('img').forEach(img => {
        if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
    });

    // ---------- Smooth internal anchors ----------
    content?.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', (e) => {
            const target = document.querySelector(a.getAttribute('href'));
            if (target) {
                e.preventDefault();
                const offset = 90;
                const top = target.getBoundingClientRect().top + window.pageYOffset - offset;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        });
    });

    // ---------- Dark-mode code blocks ----------
    content?.querySelectorAll('pre').forEach(pre => {
        pre.style.overflow = 'auto';
    });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
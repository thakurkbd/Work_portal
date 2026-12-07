<?php
/**
 * Public Blog Page — FINAL Dynamic
 * - Reads settings from blog_page_settings
 * - Modern hero + filters + cards + pagination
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
    foreach ($pdo->query("SELECT setting_key, setting_value FROM blog_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$heroBadge        = $s('hero_badge', 'Blog & News');
$heroTitle        = $s('hero_title', 'Insights & Updates');
$heroSubtitle     = $s('hero_subtitle', 'Latest news, career tips, and industry insights from our team.');
$heroShowStats    = $s('hero_show_stats', '1') === '1';
$stat1Label       = $s('hero_stat1_label', 'Articles');
$stat2Label       = $s('hero_stat2_label', 'Categories');
$stat3Label       = $s('hero_stat3_label', 'Authors');
$stat3Value       = $s('hero_stat3_value', 'Team');

$showFilters      = $s('show_filters', '1') === '1';
$searchPh         = $s('filter_search_ph', 'Search articles...');
$catLabel         = $s('filter_cat_label', 'All Categories');
$filterBtnText    = $s('filter_btn_text', 'Search');

$perPage          = max(3, min(24, (int)$s('per_page', 6)));
$readText         = $s('card_read_text', 'Read');
$paginationStyle  = $s('pagination_style', 'numbers');
$featuredFirst    = $s('show_featured_first', '1') === '1';

$emptyTitle       = $s('empty_title', 'No articles found');
$emptyDesc        = $s('empty_desc', 'Try adjusting your search or category filter.');
$emptyBtnText     = $s('empty_btn_text', 'View All Posts');

$newsletterEnabled  = $s('newsletter_enabled', '1') === '1';
$newsletterTitle    = $s('newsletter_title', 'Stay in the Loop');
$newsletterSubtitle = $s('newsletter_subtitle', 'Get the latest articles delivered to your inbox.');

// ============================================================
// QUERY
// ============================================================
$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['cat'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;

$where = ["b.status = 'published'", "b.deleted_at IS NULL"];
$params = [];
if ($search !== '') {
    $where[] = "(b.title LIKE ? OR b.excerpt LIKE ? OR b.content LIKE ?)";
    $s1 = "%$search%";
    array_push($params, $s1, $s1, $s1);
}
if ($category !== '') { $where[] = "b.category = ?"; $params[] = $category; }
$whereClause = implode(' AND ', $where);

$total = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts b WHERE $whereClause");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
} catch (Exception $ex) {}
$totalPages = max(1, (int)ceil($total / $perPage));

$orderBy = $featuredFirst
    ? 'b.is_featured DESC, b.published_at DESC'
    : 'b.published_at DESC';

$posts = [];
try {
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS author_name
        FROM blog_posts b
        LEFT JOIN users u ON b.author_id = u.id
        WHERE $whereClause
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {}

$categories = [];
try {
    $categories = $pdo->query("
        SELECT DISTINCT category FROM blog_posts
        WHERE category IS NOT NULL AND category != '' AND status='published' AND deleted_at IS NULL
        ORDER BY category
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $ex) {}

$totalAuthors = 0;
try {
    $totalAuthors = (int)$pdo->query("SELECT COUNT(DISTINCT author_id) FROM blog_posts WHERE status='published' AND deleted_at IS NULL")->fetchColumn();
} catch (Exception $ex) {}

$pageTitle  = 'Blog & News';
$activePage = 'blog';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 { font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif; }

/* Header lock */
.public-header .header-inner { padding: 14px 0 !important; }
.public-header .logo-text strong { font-size: 16.5px !important; }
.public-header .main-nav .nav-link { font-size: 14px !important; padding: 10px 16px !important; }
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="bg-hero">
    <div class="bg-hero-blobs">
        <div class="bg-blob bg-blob-1"></div>
        <div class="bg-blob bg-blob-2"></div>
        <div class="bg-blob bg-blob-3"></div>
    </div>
    <div class="bg-hero-grid"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div class="bg-hero-inner">
            <?php if ($heroBadge): ?>
                <div class="bg-hero-badge">
                    <span class="bg-live-dot"></span>
                    <?= e($heroBadge) ?>
                </div>
            <?php endif; ?>

            <h1 class="bg-hero-title"><?= e($heroTitle) ?></h1>
            <p class="bg-hero-subtitle"><?= e($heroSubtitle) ?></p>

            <?php if ($heroShowStats): ?>
            <div class="bg-hero-stats">
                <div class="bg-hero-stat">
                    <div class="bg-hero-stat-value"><?= $total ?></div>
                    <div class="bg-hero-stat-label"><?= e($stat1Label) ?></div>
                </div>
                <div class="bg-hero-stat">
                    <div class="bg-hero-stat-value"><?= count($categories) ?></div>
                    <div class="bg-hero-stat-label"><?= e($stat2Label) ?></div>
                </div>
                <div class="bg-hero-stat">
                    <div class="bg-hero-stat-value"><?= $totalAuthors ?: $stat3Value ?></div>
                    <div class="bg-hero-stat-label"><?= e($stat3Label) ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     MAIN
     ============================================================ -->
<section class="bg-section">
    <div class="container">

        <?php if ($showFilters): ?>
        <form method="GET" class="bg-filter-bar">
            <div class="bg-filter-grid">
                <div class="bg-filter-field">
                    <div class="bg-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" placeholder="<?= e($searchPh) ?>" value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="bg-filter-field">
                    <select name="cat">
                        <option value=""><?= e($catLabel) ?></option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bg-filter-field bg-filter-actions">
                    <button type="submit" class="bg-btn-primary">
                        <i class="bi bi-search"></i> <?= e($filterBtnText) ?>
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>

        <div class="bg-result-bar">
            <div>
                <strong><?= $total ?></strong> article<?= $total !== 1 ? 's' : '' ?> found
                <?php if ($search || $category): ?>
                    <a href="blog.php" class="bg-clear-link">
                        <i class="bi bi-x-circle"></i> Clear filters
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($posts)): ?>
            <div class="bg-empty">
                <div class="bg-empty-icon"><i class="bi bi-journal-text"></i></div>
                <h3 class="bg-empty-title"><?= e($emptyTitle) ?></h3>
                <p class="bg-empty-desc"><?= e($emptyDesc) ?></p>
                <a href="blog.php" class="bg-btn-primary">
                    <i class="bi bi-arrow-clockwise"></i> <?= e($emptyBtnText) ?>
                </a>
            </div>
        <?php else: ?>
            <div class="bg-grid">
                <?php foreach ($posts as $p):
                    $excerpt = $p['excerpt'] ?: strip_tags($p['content'] ?? '');
                    $excerpt = mb_substr(trim($excerpt), 0, 140);
                ?>
                    <a href="blog-detail.php?slug=<?= urlencode($p['slug']) ?>" class="bg-card">
                        <div class="bg-card-image">
                            <?php if (!empty($p['featured_image'])): ?>
                                <img src="<?= e($p['featured_image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="bg-card-placeholder"><i class="bi bi-journal-richtext"></i></div>
                            <?php endif; ?>
                            <?php if (!empty($p['is_featured'])): ?>
                                <span class="bg-featured-badge"><i class="bi bi-star-fill"></i> Featured</span>
                            <?php endif; ?>
                        </div>
                        <div class="bg-card-body">
                            <?php if (!empty($p['category'])): ?>
                                <span class="bg-cat-tag"><?= e($p['category']) ?></span>
                            <?php endif; ?>
                            <h3 class="bg-card-title"><?= e($p['title']) ?></h3>
                            <p class="bg-card-excerpt"><?= e($excerpt) ?><?= strlen($excerpt) >= 140 ? '...' : '' ?></p>
                            <div class="bg-card-footer">
                                <div class="bg-card-meta">
                                    <span><i class="bi bi-calendar3"></i> <?= $p['published_at'] ? date('d M Y', strtotime($p['published_at'])) : '' ?></span>
                                    <?php if (!empty($p['author_name'])): ?>
                                        <span><i class="bi bi-person-circle"></i> <?= e($p['author_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="bg-card-read"><?= e($readText) ?> <i class="bi bi-arrow-right"></i></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1 && $paginationStyle === 'numbers'): ?>
                <div class="bg-pagination">
                    <?php if ($page > 1): 
                        $qp = $_GET; $qp['page'] = $page - 1;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="bg-page-btn bg-page-arrow">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    if ($start > 1) {
                        echo '<a href="?page=1" class="bg-page-btn">1</a>';
                        if ($start > 2) echo '<span class="bg-page-dots">…</span>';
                    }
                    for ($i = $start; $i <= $end; $i++):
                        $qp = $_GET; $qp['page'] = $i;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="bg-page-btn <?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor;
                    if ($end < $totalPages) {
                        if ($end < $totalPages - 1) echo '<span class="bg-page-dots">…</span>';
                        echo '<a href="?page=' . $totalPages . '" class="bg-page-btn">' . $totalPages . '</a>';
                    }
                    ?>

                    <?php if ($page < $totalPages):
                        $qp = $_GET; $qp['page'] = $page + 1;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="bg-page-btn bg-page-arrow">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($newsletterEnabled): ?>
<!-- ============================================================
     NEWSLETTER
     ============================================================ -->
<section class="bg-newsletter-section">
    <div class="container">
        <div class="bg-newsletter-card">
            <div class="bg-newsletter-icon"><i class="bi bi-envelope-paper-fill"></i></div>
            <h2 class="bg-newsletter-title"><?= e($newsletterTitle) ?></h2>
            <p class="bg-newsletter-subtitle"><?= e($newsletterSubtitle) ?></p>
            <form class="bg-newsletter-form" onsubmit="event.preventDefault(); this.querySelector('input').value=''; this.querySelector('.bg-newsletter-btn').innerHTML='<i class=\'bi bi-check-lg\'></i> Subscribed';">
                <input type="email" placeholder="you@example.com" required>
                <button type="submit" class="bg-newsletter-btn">
                    <i class="bi bi-send-fill"></i> Subscribe
                </button>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     STYLES
     ============================================================ -->
<style>
/* ---------- HERO ---------- */
.bg-hero {
    position: relative; padding: 80px 0 70px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .bg-hero { background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%); }
.bg-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.bg-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; }
[data-theme="dark"] .bg-blob { opacity: 0.2; }
.bg-blob-1 { width: 500px; height: 500px; background: #2563EB; top: -200px; right: -100px; animation: bgFloat 12s ease-in-out infinite; }
.bg-blob-2 { width: 400px; height: 400px; background: #8b5cf6; bottom: -200px; left: -100px; animation: bgFloat 15s ease-in-out infinite reverse; }
.bg-blob-3 { width: 300px; height: 300px; background: #10b981; top: 30%; left: 40%; opacity: 0.2; animation: bgFloat 18s ease-in-out infinite; }
@keyframes bgFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(40px,-40px) scale(1.1); }
    66% { transform: translate(-30px,30px) scale(0.95); }
}
.bg-hero-grid {
    position: absolute; inset: 0;
    background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
    background-size: 60px 60px; pointer-events: none;
}
[data-theme="dark"] .bg-hero-grid {
    background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px);
}
.bg-hero-inner { max-width: 800px; }
.bg-hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 9px 20px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 30px;
    font-size: 13px; font-weight: 600; color: #2563EB;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
[data-theme="dark"] .bg-hero-badge { background: #0f1a2e; border-color: #1e293b; color: #60a5fa; }
.bg-live-dot { width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: bgDot 2s infinite; }
@keyframes bgDot {
    0% { box-shadow: 0 0 0 0 rgba(16,185,129,0.7); }
    70% { box-shadow: 0 0 0 10px rgba(16,185,129,0); }
    100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
}
.bg-hero-title {
    font-size: 56px; font-weight: 900;
    line-height: 1.1; letter-spacing: -2px;
    color: #0f172a; margin-bottom: 20px;
}
[data-theme="dark"] .bg-hero-title { color: #f8fafc; }
.bg-hero-subtitle {
    font-size: 17px; color: #64748b;
    line-height: 1.7; margin-bottom: 32px; max-width: 620px;
}
[data-theme="dark"] .bg-hero-subtitle { color: #94a3b8; }
.bg-hero-stats { display: flex; gap: 16px; flex-wrap: wrap; }
.bg-hero-stat {
    padding: 14px 22px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04); min-width: 110px;
}
[data-theme="dark"] .bg-hero-stat { background: #0f1a2e; border-color: #1e293b; }
.bg-hero-stat-value {
    font-size: 26px; font-weight: 900;
    color: #2563EB; line-height: 1;
    letter-spacing: -1px; margin-bottom: 4px;
}
.bg-hero-stat-label {
    font-size: 11px; color: #64748b; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px;
}
[data-theme="dark"] .bg-hero-stat-label { color: #94a3b8; }

/* ---------- SECTIONS ---------- */
.bg-section { padding: 40px 0 60px; background: #fff; }
[data-theme="dark"] .bg-section { background: #0a0f1a; }

/* ---------- FILTERS ---------- */
.bg-filter-bar {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 20px; padding: 20px 22px;
    margin-bottom: 24px;
    box-shadow: 0 8px 24px rgba(15,36,68,0.06);
}
[data-theme="dark"] .bg-filter-bar { background: #0f1a2e; border-color: #1e293b; }
.bg-filter-grid {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 14px;
    align-items: end;
}
.bg-filter-field { display: flex; flex-direction: column; }
.bg-input-wrap { position: relative; }
.bg-input-wrap i {
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%);
    color: #94a3b8; font-size: 15px;
    pointer-events: none;
}
.bg-input-wrap input, .bg-filter-field select {
    width: 100%; padding: 12px 14px;
    border: 1.5px solid #e2e8f0; border-radius: 11px;
    font-size: 14px; background: #fff; color: #1e293b;
    outline: none; font-family: inherit;
    transition: all 0.18s;
}
.bg-input-wrap input { padding-left: 42px; }
.bg-filter-field select {
    appearance: none; padding-right: 38px;
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='3'><polyline points='6 9 12 15 18 9'/></svg>");
    background-repeat: no-repeat;
    background-position: right 14px center;
    cursor: pointer;
}
[data-theme="dark"] .bg-input-wrap input,
[data-theme="dark"] .bg-filter-field select { background-color: #0a0f1a; border-color: #1e293b; color: #e2e8f0; }
.bg-input-wrap input:focus, .bg-filter-field select:focus {
    border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

.bg-btn-primary {
    display: inline-flex; align-items: center; justify-content: center;
    gap: 8px; padding: 12px 26px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff; border: none; border-radius: 11px;
    font-size: 14px; font-weight: 700; cursor: pointer;
    text-decoration: none; transition: all 0.25s;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
    white-space: nowrap; font-family: inherit;
}
.bg-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 30px rgba(37,99,235,0.4);
    color: #fff;
}

/* ---------- RESULT BAR ---------- */
.bg-result-bar {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 22px; padding: 0 4px;
    font-size: 14px; color: #64748b;
}
[data-theme="dark"] .bg-result-bar { color: #94a3b8; }
.bg-result-bar strong { color: #0f172a; font-weight: 800; }
[data-theme="dark"] .bg-result-bar strong { color: #f8fafc; }
.bg-clear-link {
    color: #2563EB; text-decoration: none; font-weight: 700;
    margin-left: 12px; display: inline-flex; align-items: center; gap: 4px;
    transition: gap 0.2s;
}
.bg-clear-link:hover { gap: 8px; color: #1B365D; }

/* ---------- GRID ---------- */
.bg-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 24px;
}
.bg-card {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 20px; overflow: hidden;
    text-decoration: none; color: inherit;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex; flex-direction: column;
    position: relative;
}
[data-theme="dark"] .bg-card { background: #0f1a2e; border-color: #1e293b; }
.bg-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 50px rgba(15,36,68,0.15);
    border-color: transparent;
}
.bg-card-image {
    height: 200px;
    background: linear-gradient(135deg, #2563EB, #8b5cf6);
    overflow: hidden; position: relative;
}
.bg-card-image img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform 0.5s;
}
.bg-card:hover .bg-card-image img { transform: scale(1.08); }
.bg-card-placeholder {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 60px;
}
.bg-featured-badge {
    position: absolute; top: 14px; right: 14px;
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e; padding: 5px 12px;
    border-radius: 20px; font-size: 10.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.5px;
    display: inline-flex; align-items: center; gap: 4px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.bg-card-body {
    padding: 24px;
    flex: 1;
    display: flex; flex-direction: column;
}
.bg-cat-tag {
    display: inline-block; padding: 5px 12px;
    background: rgba(37,99,235,0.1);
    color: #2563EB;
    border-radius: 20px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.5px;
    margin-bottom: 14px; align-self: flex-start;
}
[data-theme="dark"] .bg-cat-tag { background: rgba(37,99,235,0.2); color: #93c5fd; }
.bg-card-title {
    font-size: 18px; font-weight: 800;
    color: #0f172a; margin-bottom: 10px;
    line-height: 1.35; letter-spacing: -0.3px;
}
[data-theme="dark"] .bg-card-title { color: #f8fafc; }
.bg-card-excerpt {
    font-size: 14px; color: #64748b;
    line-height: 1.7; margin-bottom: 20px; flex: 1;
}
[data-theme="dark"] .bg-card-excerpt { color: #94a3b8; }
.bg-card-footer {
    display: flex; justify-content: space-between;
    align-items: center; gap: 12px;
    padding-top: 18px; border-top: 1px solid #f1f5f9;
}
[data-theme="dark"] .bg-card-footer { border-color: #1e293b; }
.bg-card-meta {
    display: flex; flex-direction: column;
    gap: 4px; font-size: 12px; color: #94a3b8;
}
.bg-card-meta span { display: inline-flex; align-items: center; gap: 5px; }
.bg-card-meta i { color: #2563EB; font-size: 12px; }
.bg-card-read {
    color: #2563EB; font-weight: 800;
    font-size: 13.5px; display: inline-flex;
    align-items: center; gap: 6px;
    transition: gap 0.25s;
    white-space: nowrap;
}
.bg-card:hover .bg-card-read { gap: 12px; }

/* ---------- EMPTY ---------- */
.bg-empty {
    text-align: center; padding: 80px 20px;
    background: #fff; border-radius: 20px;
    border: 1px solid #e2e8f0;
}
[data-theme="dark"] .bg-empty { background: #0f1a2e; border-color: #1e293b; }
.bg-empty-icon {
    width: 96px; height: 96px;
    border-radius: 24px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex; align-items: center; justify-content: center;
    font-size: 42px; margin: 0 auto 20px;
}
[data-theme="dark"] .bg-empty-icon { background: rgba(37,99,235,0.15); }
.bg-empty-title {
    font-size: 22px; font-weight: 800;
    color: #0f172a; margin-bottom: 8px;
}
[data-theme="dark"] .bg-empty-title { color: #f8fafc; }
.bg-empty-desc {
    color: #64748b; font-size: 14.5px;
    margin-bottom: 24px;
}
[data-theme="dark"] .bg-empty-desc { color: #94a3b8; }

/* ---------- PAGINATION ---------- */
.bg-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 48px;
    flex-wrap: wrap;
}
.bg-page-btn {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 42px; height: 42px; padding: 0 14px;
    border-radius: 11px;
    background: #f1f5f9; color: #334155;
    font-weight: 700; font-size: 14px;
    text-decoration: none;
    transition: all 0.2s;
    border: 1.5px solid transparent;
}
[data-theme="dark"] .bg-page-btn { background: #1e293b; color: #cbd5e1; }
.bg-page-btn:hover {
    background: #e2e8f0;
    color: #2563EB;
    transform: translateY(-2px);
}
[data-theme="dark"] .bg-page-btn:hover { background: #334155; }
.bg-page-btn.active {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    box-shadow: 0 8px 20px rgba(37,99,235,0.35);
}
.bg-page-btn.active:hover { color: #fff; transform: none; }
.bg-page-arrow { font-size: 14px; }
.bg-page-dots {
    padding: 0 4px;
    color: #94a3b8;
    font-weight: 800;
}

/* ---------- NEWSLETTER ---------- */
.bg-newsletter-section { padding: 60px 0 80px; background: #f8fafc; }
[data-theme="dark"] .bg-newsletter-section { background: #0f1a2e; }
.bg-newsletter-card {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 26px;
    padding: 60px 40px;
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 30px 60px rgba(37,99,235,0.3);
    color: #fff;
}
.bg-newsletter-card::before {
    content: '';
    position: absolute;
    top: -50%; right: -20%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 65%);
    border-radius: 50%;
}
.bg-newsletter-icon {
    width: 76px; height: 76px;
    border-radius: 22px;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.25);
    backdrop-filter: blur(10px);
    display: flex; align-items: center; justify-content: center;
    font-size: 34px; margin: 0 auto 20px;
    position: relative; z-index: 1;
}
.bg-newsletter-title {
    font-size: 32px; font-weight: 900;
    color: #fff; margin: 0 0 10px;
    letter-spacing: -1px;
    position: relative; z-index: 1;
}
.bg-newsletter-subtitle {
    font-size: 15px;
    color: rgba(255,255,255,0.85);
    margin: 0 0 28px;
    position: relative; z-index: 1;
}
.bg-newsletter-form {
    display: flex;
    gap: 8px;
    max-width: 520px;
    margin: 0 auto;
    position: relative; z-index: 1;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 14px;
    padding: 6px;
    backdrop-filter: blur(10px);
}
.bg-newsletter-form input {
    flex: 1;
    padding: 12px 16px;
    border: none;
    background: transparent;
    color: #fff;
    font-size: 14px;
    outline: none;
    font-family: inherit;
    min-width: 0;
}
.bg-newsletter-form input::placeholder { color: rgba(255,255,255,0.6); }
.bg-newsletter-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px;
    background: #fff; color: #1B365D;
    border: none; border-radius: 10px;
    font-size: 14px; font-weight: 800;
    cursor: pointer; transition: all 0.2s;
    font-family: inherit;
    white-space: nowrap;
}
.bg-newsletter-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(0,0,0,0.2); }

/* ---------- RESPONSIVE ---------- */
@media (max-width: 991px) {
    .bg-hero-title { font-size: 40px; letter-spacing: -1.5px; }
    .bg-filter-grid { grid-template-columns: 1fr 1fr; }
    .bg-filter-actions { grid-column: 1 / -1; }
    .bg-btn-primary { width: 100%; }
}
@media (max-width: 576px) {
    .bg-hero { padding: 50px 0 40px; }
    .bg-hero-title { font-size: 32px; letter-spacing: -1px; }
    .bg-hero-subtitle { font-size: 15px; }
    .bg-hero-stats { gap: 10px; }
    .bg-hero-stat { padding: 12px 16px; min-width: 90px; }
    .bg-hero-stat-value { font-size: 22px; }
    .bg-filter-grid { grid-template-columns: 1fr; }
    .bg-grid { grid-template-columns: 1fr; }
    .bg-newsletter-card { padding: 40px 22px; border-radius: 22px; }
    .bg-newsletter-title { font-size: 24px; letter-spacing: -0.5px; }
    .bg-newsletter-form { flex-direction: column; }
    .bg-newsletter-form input { padding: 12px 14px; }
    .bg-newsletter-btn { width: 100%; justify-content: center; }
    .bg-result-bar { flex-direction: column; align-items: flex-start; gap: 8px; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
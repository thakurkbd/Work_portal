<?php
/**
 * Public Testimonials Page — FINAL
 * Dynamic from DB + font consistency + dark mode
 */

require_once __DIR__ . '/../config/database.php';

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// Font consistency
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

// Filters
$category = trim($_GET['cat'] ?? '');
$search   = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;

$where  = ["is_published = 1"];
$params = [];
if ($category !== '') { $where[] = "category = ?"; $params[] = $category; }
if ($search !== '') {
    $where[] = "(name LIKE ? OR company LIKE ? OR message LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
$whereClause = implode(' AND ', $where);

$total = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM testimonials WHERE $whereClause");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
} catch (Exception $ex) {}
$totalPages = max(1, (int)ceil($total / $perPage));

$testimonials = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM testimonials
        WHERE $whereClause
        ORDER BY is_featured DESC, sort_order ASC, id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {}

$categories = [];
try {
    $categories = $pdo->query("
        SELECT DISTINCT category FROM testimonials
        WHERE category IS NOT NULL AND category != '' AND is_published = 1
        ORDER BY category
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $ex) {}

$stats = ['total'=>0, 'avg'=>0];
try {
    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_published=1")->fetchColumn();
    $stats['avg']   = round((float)$pdo->query("SELECT COALESCE(AVG(rating),0) FROM testimonials WHERE is_published=1")->fetchColumn(), 1);
} catch (Exception $ex) {}

$pageTitle  = 'Testimonials';
$activePage = 'testimonials';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 { font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif; }

.tst-hero {
    position: relative; padding: 80px 0 70px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .tst-hero { background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%); }
.tst-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.tst-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; }
[data-theme="dark"] .tst-blob { opacity: 0.2; }
.tst-blob-1 { width: 500px; height: 500px; background: #2563EB; top: -200px; right: -100px; animation: tstFloat 12s ease-in-out infinite; }
.tst-blob-2 { width: 400px; height: 400px; background: #8b5cf6; bottom: -200px; left: -100px; animation: tstFloat 15s ease-in-out infinite reverse; }
.tst-blob-3 { width: 300px; height: 300px; background: #ec4899; top: 30%; left: 40%; opacity: 0.15; animation: tstFloat 18s ease-in-out infinite; }
@keyframes tstFloat { 0%,100%{transform:translate(0,0) scale(1);} 33%{transform:translate(40px,-40px) scale(1.1);} 66%{transform:translate(-30px,30px) scale(0.95);} }
.tst-hero-grid {
    position: absolute; inset: 0;
    background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
    background-size: 60px 60px; pointer-events: none;
}
[data-theme="dark"] .tst-hero-grid {
    background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px);
}
.tst-hero-inner { max-width: 800px; text-align: center; margin: 0 auto; }
.tst-hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 9px 20px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 30px;
    font-size: 13px; font-weight: 600; color: #2563EB;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
[data-theme="dark"] .tst-hero-badge { background: #0f1a2e; border-color: #1e293b; color: #60a5fa; }
.tst-hero-badge i { color: #f59e0b; }
.tst-hero-title {
    font-size: 56px; font-weight: 900;
    line-height: 1.1; letter-spacing: -2px;
    color: #0f172a; margin-bottom: 20px;
}
[data-theme="dark"] .tst-hero-title { color: #f8fafc; }
.tst-gradient-text {
    background: linear-gradient(135deg, #2563EB 0%, #8b5cf6 50%, #ec4899 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
}
.tst-hero-subtitle {
    font-size: 17px; color: #64748b;
    line-height: 1.7; margin-bottom: 32px;
}
[data-theme="dark"] .tst-hero-subtitle { color: #94a3b8; }
.tst-hero-stats { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
.tst-hero-stat {
    padding: 14px 22px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04); min-width: 110px;
    text-align: center;
}
[data-theme="dark"] .tst-hero-stat { background: #0f1a2e; border-color: #1e293b; }
.tst-hero-stat-value {
    font-size: 26px; font-weight: 900;
    color: #2563EB; line-height: 1;
    letter-spacing: -1px; margin-bottom: 4px;
}
.tst-hero-stat-label {
    font-size: 11px; color: #64748b; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px;
}
[data-theme="dark"] .tst-hero-stat-label { color: #94a3b8; }

.tst-section { padding: 50px 0 80px; background: #fff; }
[data-theme="dark"] .tst-section { background: #0a0f1a; }

.tst-filter-bar {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 20px; padding: 18px 22px;
    margin-bottom: 30px;
    box-shadow: 0 8px 24px rgba(15,36,68,0.06);
    display: flex; justify-content: space-between; align-items: center;
    gap: 14px; flex-wrap: wrap;
}
[data-theme="dark"] .tst-filter-bar { background: #0f1a2e; border-color: #1e293b; }
.tst-filter-left { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; flex: 1; }
.tst-search { position: relative; min-width: 220px; flex: 1; max-width: 320px; }
.tst-search i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 14px; }
.tst-search input {
    width: 100%; padding: 11px 14px 11px 40px;
    border: 1.5px solid #e2e8f0; border-radius: 11px;
    font-size: 13.5px; background: #fff; outline: none;
    font-family: inherit;
}
[data-theme="dark"] .tst-search input { background: #0a0f1a; border-color: #1e293b; color: #e2e8f0; }

.tst-cat-chips { display: flex; gap: 6px; flex-wrap: wrap; }
.tst-cat-chip {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 7px 14px; border-radius: 20px;
    background: #f1f5f9; border: 1.5px solid #e2e8f0;
    font-size: 12.5px; font-weight: 700;
    color: #475569; text-decoration: none;
    transition: all 0.18s;
}
[data-theme="dark"] .tst-cat-chip { background: #1e293b; border-color: #334155; color: #cbd5e1; }
.tst-cat-chip:hover { border-color: #2563EB; color: #2563EB; transform: translateY(-1px); }
.tst-cat-chip.active {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff; border-color: transparent;
    box-shadow: 0 6px 16px rgba(37,99,235,0.3);
}

.tst-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 24px;
}
.tst-card {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 20px; padding: 32px;
    position: relative; overflow: hidden;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex; flex-direction: column;
}
[data-theme="dark"] .tst-card { background: #0f1a2e; border-color: #1e293b; }
.tst-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, #2563EB, #8b5cf6, #ec4899);
    transform: scaleX(0); transform-origin: left;
    transition: transform 0.4s;
}
.tst-card:hover { transform: translateY(-8px); box-shadow: 0 25px 50px rgba(15,36,68,0.15); border-color: transparent; }
.tst-card:hover::before { transform: scaleX(1); }
.tst-card.featured {
    background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
    border-color: #fcd34d;
}
[data-theme="dark"] .tst-card.featured {
    background: linear-gradient(135deg, rgba(245,158,11,0.08) 0%, rgba(245,158,11,0.15) 100%);
    border-color: rgba(245,158,11,0.3);
}

.tst-quote-icon {
    position: absolute; top: 22px; right: 26px;
    font-size: 60px; color: rgba(37,99,235,0.08);
    line-height: 1; pointer-events: none;
    font-family: Georgia, serif; font-weight: 700;
}
.tst-card.featured .tst-quote-icon { color: rgba(245,158,11,0.15); }

.tst-featured-badge {
    position: absolute; top: 18px; left: 18px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #fff; padding: 4px 12px;
    border-radius: 20px; font-size: 10.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.5px;
    display: inline-flex; align-items: center; gap: 4px;
    box-shadow: 0 4px 12px rgba(245,158,11,0.35);
}

.tst-stars {
    color: #f59e0b; font-size: 16px;
    margin-bottom: 18px; display: flex; gap: 3px;
    padding-top: 14px;
}
.tst-card.featured .tst-stars { padding-top: 0; }

.tst-message {
    font-size: 15px; line-height: 1.8;
    color: #334155; font-style: italic;
    margin-bottom: 24px; position: relative; z-index: 1;
    flex: 1;
}
[data-theme="dark"] .tst-message { color: #cbd5e1; }

.tst-author {
    display: flex; align-items: center; gap: 14px;
    padding-top: 20px; border-top: 1px solid #f1f5f9;
}
[data-theme="dark"] .tst-author { border-color: #1e293b; }
.tst-card.featured .tst-author { border-color: rgba(245,158,11,0.2); }

.tst-avatar {
    width: 52px; height: 52px; border-radius: 50%;
    background: linear-gradient(135deg, #2563EB, #8b5cf6);
    color: #fff; display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 20px; flex-shrink: 0;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(37,99,235,0.25);
}
.tst-avatar img { width: 100%; height: 100%; object-fit: cover; }

.tst-author-info { min-width: 0; flex: 1; }
.tst-author-name {
    font-size: 15px; font-weight: 800;
    color: #0f172a; margin-bottom: 3px;
    letter-spacing: -0.2px;
}
[data-theme="dark"] .tst-author-name { color: #f8fafc; }
.tst-author-role {
    font-size: 12.5px; color: #64748b;
    display: flex; align-items: center; gap: 5px;
    flex-wrap: wrap;
}
[data-theme="dark"] .tst-author-role { color: #94a3b8; }
.tst-author-role .sep { color: #cbd5e1; }

.tst-empty {
    text-align: center; padding: 80px 20px;
    background: #fff; border-radius: 20px;
    border: 1px solid #e2e8f0;
}
[data-theme="dark"] .tst-empty { background: #0f1a2e; border-color: #1e293b; }
.tst-empty-icon {
    width: 96px; height: 96px; border-radius: 24px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex; align-items: center; justify-content: center;
    font-size: 42px; margin: 0 auto 20px;
}
.tst-empty h3 {
    font-size: 22px; font-weight: 800;
    color: #0f172a; margin-bottom: 8px;
}
[data-theme="dark"] .tst-empty h3 { color: #f8fafc; }
.tst-empty p { color: #64748b; font-size: 14.5px; margin: 0; }

.tst-pagination {
    display: flex; justify-content: center;
    gap: 6px; margin-top: 48px; flex-wrap: wrap;
}
.tst-page-btn {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 42px; height: 42px; padding: 0 14px;
    border-radius: 11px;
    background: #f1f5f9; color: #334155;
    font-weight: 700; font-size: 14px;
    text-decoration: none;
    transition: all 0.2s;
    border: 1.5px solid transparent;
}
[data-theme="dark"] .tst-page-btn { background: #1e293b; color: #cbd5e1; }
.tst-page-btn:hover { background: #e2e8f0; color: #2563EB; transform: translateY(-2px); }
[data-theme="dark"] .tst-page-btn:hover { background: #334155; }
.tst-page-btn.active {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    box-shadow: 0 8px 20px rgba(37,99,235,0.35);
}

.tst-cta-section { padding: 60px 0 80px; background: #f8fafc; }
[data-theme="dark"] .tst-cta-section { background: #0f1a2e; }
.tst-cta-card {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 26px; padding: 60px 40px;
    text-align: center; position: relative; overflow: hidden;
    box-shadow: 0 30px 60px rgba(37,99,235,0.3); color: #fff;
}
.tst-cta-card::before {
    content: ''; position: absolute;
    top: -50%; right: -20%; width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 65%);
    border-radius: 50%;
}
.tst-cta-title {
    font-size: 34px; font-weight: 900;
    color: #fff; margin: 0 0 14px;
    letter-spacing: -1.2px;
    position: relative; z-index: 1;
}
.tst-cta-subtitle {
    font-size: 16px; color: rgba(255,255,255,0.9);
    margin: 0 0 28px; position: relative; z-index: 1;
}
.tst-cta-btn {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 15px 32px;
    background: #fff; color: #1B365D;
    border-radius: 14px;
    font-size: 15px; font-weight: 800;
    text-decoration: none;
    transition: all 0.3s;
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    position: relative; z-index: 1;
}
.tst-cta-btn:hover { transform: translateY(-4px); box-shadow: 0 20px 45px rgba(0,0,0,0.25); color: #1B365D; }

@media (max-width: 991px) {
    .tst-hero-title { font-size: 40px; letter-spacing: -1.5px; }
}
@media (max-width: 576px) {
    .tst-hero { padding: 50px 0 40px; }
    .tst-hero-title { font-size: 32px; letter-spacing: -1px; }
    .tst-grid { grid-template-columns: 1fr; }
    .tst-card { padding: 26px; }
    .tst-cta-card { padding: 40px 22px; border-radius: 22px; }
    .tst-cta-title { font-size: 24px; letter-spacing: -0.5px; }
    .tst-cta-btn { width: 100%; justify-content: center; }
    .tst-filter-bar { flex-direction: column; align-items: stretch; }
    .tst-filter-left { width: 100%; }
    .tst-search { max-width: 100%; }
}
</style>

<!-- HERO -->
<section class="tst-hero">
    <div class="tst-hero-blobs">
        <div class="tst-blob tst-blob-1"></div>
        <div class="tst-blob tst-blob-2"></div>
        <div class="tst-blob tst-blob-3"></div>
    </div>
    <div class="tst-hero-grid"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div class="tst-hero-inner">
            <div class="tst-hero-badge">
                <i class="bi bi-star-fill"></i>
                <?= $stats['total'] ?> Testimonials
            </div>

            <h1 class="tst-hero-title">
                Loved by <span class="tst-gradient-text">Thousands</span>
            </h1>

            <p class="tst-hero-subtitle">
                Real stories from clients, partners and team members who trust us every day.
            </p>

            <div class="tst-hero-stats">
                <div class="tst-hero-stat">
                    <div class="tst-hero-stat-value"><?= $stats['total'] ?></div>
                    <div class="tst-hero-stat-label">Testimonials</div>
                </div>
                <div class="tst-hero-stat">
                    <div class="tst-hero-stat-value"><?= $stats['avg'] ?: '5.0' ?></div>
                    <div class="tst-hero-stat-label">Avg Rating</div>
                </div>
                <div class="tst-hero-stat">
                    <div class="tst-hero-stat-value"><?= count($categories) ?></div>
                    <div class="tst-hero-stat-label">Categories</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MAIN -->
<section class="tst-section">
    <div class="container">

        <!-- Filters -->
        <form method="GET" class="tst-filter-bar">
            <div class="tst-filter-left">
                <div class="tst-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" placeholder="Search testimonials..." value="<?= e($search) ?>">
                </div>
                <?php if (!empty($categories)): ?>
                <div class="tst-cat-chips">
                    <a href="testimonials.php<?= $search ? '?q=' . urlencode($search) : '' ?>" class="tst-cat-chip <?= !$category ? 'active' : '' ?>">
                        <i class="bi bi-grid-fill"></i> All
                    </a>
                    <?php foreach ($categories as $c): ?>
                        <a href="?<?= http_build_query(array_filter(['q' => $search, 'cat' => $c])) ?>" class="tst-cat-chip <?= $category === $c ? 'active' : '' ?>">
                            <?= e($c) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($testimonials)): ?>
            <div class="tst-empty">
                <div class="tst-empty-icon"><i class="bi bi-chat-quote"></i></div>
                <h3>No testimonials found</h3>
                <p><?= ($search || $category) ? 'Try adjusting your filters' : 'Testimonials will appear here once added' ?></p>
            </div>
        <?php else: ?>
            <div class="tst-grid">
                <?php foreach ($testimonials as $t): ?>
                    <div class="tst-card <?= !empty($t['is_featured']) ? 'featured' : '' ?>">
                        <?php if (!empty($t['is_featured'])): ?>
                            <div class="tst-featured-badge"><i class="bi bi-star-fill"></i> Featured</div>
                        <?php endif; ?>

                        <div class="tst-quote-icon">"</div>

                        <div class="tst-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= $i <= $t['rating'] ? '-fill' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>

                        <p class="tst-message">"<?= e($t['message']) ?>"</p>

                        <div class="tst-author">
                            <div class="tst-avatar">
                                <?php if (!empty($t['avatar_url'])): ?>
                                    <img src="<?= e($t['avatar_url']) ?>" alt="<?= e($t['name']) ?>">
                                <?php else: ?>
                                    <?= strtoupper(substr($t['name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div class="tst-author-info">
                                <div class="tst-author-name"><?= e($t['name']) ?></div>
                                <div class="tst-author-role">
                                    <?php if (!empty($t['designation'])): ?>
                                        <span><?= e($t['designation']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($t['company'])): ?>
                                        <span class="sep">•</span>
                                        <span><?= e($t['company']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="tst-pagination">
                    <?php if ($page > 1):
                        $qp = $_GET; $qp['page'] = $page - 1;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="tst-page-btn"><i class="bi bi-chevron-left"></i></a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end   = min($totalPages, $page + 2);
                    if ($start > 1) {
                        echo '<a href="?page=1" class="tst-page-btn">1</a>';
                        if ($start > 2) echo '<span style="padding: 12px 4px; color: #94a3b8;">…</span>';
                    }
                    for ($i = $start; $i <= $end; $i++):
                        $qp = $_GET; $qp['page'] = $i;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="tst-page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor;
                    if ($end < $totalPages) {
                        if ($end < $totalPages - 1) echo '<span style="padding: 12px 4px; color: #94a3b8;">…</span>';
                        echo '<a href="?page=' . $totalPages . '" class="tst-page-btn">' . $totalPages . '</a>';
                    }
                    ?>

                    <?php if ($page < $totalPages):
                        $qp = $_GET; $qp['page'] = $page + 1;
                    ?>
                        <a href="?<?= http_build_query($qp) ?>" class="tst-page-btn"><i class="bi bi-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- CTA -->
<section class="tst-cta-section">
    <div class="container">
        <div class="tst-cta-card">
            <h2 class="tst-cta-title">Ready to Work With Us?</h2>
            <p class="tst-cta-subtitle">Join hundreds of happy clients and team members.</p>
            <a href="contact.php" class="tst-cta-btn">
                <i class="bi bi-chat-dots-fill"></i> Get in Touch
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
/**
 * Public FAQ Page — FINAL
 * Dynamic + modern accordion + search + helpful feedback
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

// Load FAQ page settings
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM faq_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$heroBadge      = $s('hero_badge', 'FAQ');
$heroTitle      = $s('hero_title', 'Frequently Asked Questions');
$heroSubtitle   = $s('hero_subtitle', 'Find answers to common questions.');

$searchEnabled  = $s('search_enabled', '1') === '1';
$searchPh       = $s('search_ph', 'Search questions...');
$showCategories = $s('show_categories', '1') === '1';
$expandFirst    = $s('expand_first', '0') === '1';
$allowMultiple  = $s('allow_multiple', '1') === '1';

$emptyTitle     = $s('empty_title', 'No FAQs yet');
$emptyDesc      = $s('empty_desc', 'Frequently asked questions will appear here once added.');

$ctaEnabled     = $s('cta_enabled', '1') === '1';
$helpfulEnabled = $s('helpful_enabled', '1') === '1';
$helpfulQ       = $s('helpful_question', 'Was this helpful?');
$helpfulYes     = $s('helpful_yes_text', 'Yes, thanks!');
$helpfulNo      = $s('helpful_no_text', 'Not really');

// AJAX: Helpful feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['helpful_id'], $_POST['helpful_vote'])) {
    $id = (int)$_POST['helpful_id'];
    $vote = $_POST['helpful_vote'] === 'yes' ? 'helpful_yes' : 'helpful_no';
    try {
        $pdo->prepare("UPDATE faqs SET $vote = $vote + 1 WHERE id = ?")->execute([$id]);
    } catch (Exception $e) {}
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}

// Load FAQs
$faqs = [];
try {
    $faqs = $pdo->query("
        SELECT * FROM faqs
        WHERE is_published = 1
        ORDER BY is_featured DESC, category, sort_order, id
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {}

// Group by category
$grouped = [];
foreach ($faqs as $f) {
    $cat = $f['category'] ?: 'General';
    $grouped[$cat][] = $f;
}

$totalFaqs = count($faqs);
$totalCategories = count($grouped);

$pageTitle  = 'FAQ';
$activePage = 'faq';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 { font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif; }

/* ============================================================
   FAQ PAGE
   ============================================================ */
.fq-hero {
    position: relative; padding: 80px 0 70px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .fq-hero { background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%); }
.fq-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.fq-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; }
[data-theme="dark"] .fq-blob { opacity: 0.2; }
.fq-blob-1 { width: 500px; height: 500px; background: #2563EB; top: -200px; right: -100px; animation: fqFloat 12s ease-in-out infinite; }
.fq-blob-2 { width: 400px; height: 400px; background: #8b5cf6; bottom: -200px; left: -100px; animation: fqFloat 15s ease-in-out infinite reverse; }
.fq-blob-3 { width: 300px; height: 300px; background: #10b981; top: 30%; left: 40%; opacity: 0.15; animation: fqFloat 18s ease-in-out infinite; }
@keyframes fqFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(40px,-40px) scale(1.1); }
    66% { transform: translate(-30px,30px) scale(0.95); }
}
.fq-hero-grid {
    position: absolute; inset: 0;
    background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
    background-size: 60px 60px; pointer-events: none;
}
[data-theme="dark"] .fq-hero-grid {
    background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px);
}
.fq-hero-inner { max-width: 800px; text-align: center; margin: 0 auto; position: relative; z-index: 1; }
.fq-hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 9px 20px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 30px;
    font-size: 13px; font-weight: 600; color: #2563EB;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
[data-theme="dark"] .fq-hero-badge { background: #0f1a2e; border-color: #1e293b; color: #60a5fa; }
.fq-live-dot {
    width: 8px; height: 8px; background: #10b981; border-radius: 50%;
    animation: fqDot 2s infinite;
}
@keyframes fqDot {
    0% { box-shadow: 0 0 0 0 rgba(16,185,129,0.7); }
    70% { box-shadow: 0 0 0 10px rgba(16,185,129,0); }
    100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
}
.fq-hero-title {
    font-size: 56px; font-weight: 900;
    line-height: 1.1; letter-spacing: -2px;
    color: #0f172a; margin-bottom: 20px;
}
[data-theme="dark"] .fq-hero-title { color: #f8fafc; }
.fq-gradient-text {
    background: linear-gradient(135deg, #2563EB 0%, #8b5cf6 50%, #ec4899 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
}
.fq-hero-subtitle {
    font-size: 17px; color: #64748b;
    line-height: 1.7; margin-bottom: 32px;
}
[data-theme="dark"] .fq-hero-subtitle { color: #94a3b8; }
.fq-hero-stats { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
.fq-hero-stat {
    padding: 14px 22px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: 14px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04); min-width: 110px;
    text-align: center;
}
[data-theme="dark"] .fq-hero-stat { background: #0f1a2e; border-color: #1e293b; }
.fq-hero-stat-value {
    font-size: 26px; font-weight: 900;
    color: #2563EB; line-height: 1;
    letter-spacing: -1px; margin-bottom: 4px;
}
.fq-hero-stat-label {
    font-size: 11px; color: #64748b; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px;
}
[data-theme="dark"] .fq-hero-stat-label { color: #94a3b8; }

.fq-section { padding: 50px 0 80px; background: #fff; }
[data-theme="dark"] .fq-section { background: #0a0f1a; }

.fq-filter-bar {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 20px; padding: 18px 22px;
    margin-bottom: 32px;
    box-shadow: 0 8px 24px rgba(15,36,68,0.06);
    display: flex; justify-content: space-between;
    gap: 14px; flex-wrap: wrap; align-items: center;
}
[data-theme="dark"] .fq-filter-bar { background: #0f1a2e; border-color: #1e293b; }
.fq-search { position: relative; min-width: 260px; flex: 1; max-width: 400px; }
.fq-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; }
.fq-search input {
    width: 100%; padding: 12px 14px 12px 42px;
    border: 1.5px solid #e2e8f0; border-radius: 12px;
    font-size: 14px; background: #fff; color: #1e293b;
    outline: none; font-family: inherit;
    transition: all 0.18s;
}
[data-theme="dark"] .fq-search input { background: #0a0f1a; border-color: #1e293b; color: #e2e8f0; }
.fq-search input:focus { border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.12); }

.fq-cat-chips { display: flex; gap: 6px; flex-wrap: wrap; }
.fq-cat-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 16px; border-radius: 20px;
    background: #f1f5f9; border: 1.5px solid #e2e8f0;
    font-size: 12.5px; font-weight: 700;
    color: #475569; cursor: pointer;
    transition: all 0.18s; font-family: inherit;
    white-space: nowrap;
}
[data-theme="dark"] .fq-cat-chip { background: #1e293b; border-color: #334155; color: #cbd5e1; }
.fq-cat-chip:hover { border-color: #2563EB; color: #2563EB; transform: translateY(-1px); }
.fq-cat-chip.active {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff; border-color: transparent;
    box-shadow: 0 6px 16px rgba(37,99,235,0.3);
}
.fq-cat-chip .count {
    background: rgba(255,255,255,0.25);
    padding: 1px 7px; border-radius: 20px;
    font-size: 10.5px;
}
.fq-cat-chip:not(.active) .count {
    background: #e2e8f0; color: #64748b;
}
[data-theme="dark"] .fq-cat-chip:not(.active) .count {
    background: #334155; color: #cbd5e1;
}

.fq-content { max-width: 900px; margin: 0 auto; }
.fq-group { margin-bottom: 40px; }
.fq-group-head {
    display: flex; align-items: center; gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 2px solid #f1f5f9;
}
[data-theme="dark"] .fq-group-head { border-color: #1e293b; }
.fq-group-icon {
    width: 40px; height: 40px; border-radius: 12px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
[data-theme="dark"] .fq-group-icon { background: rgba(37,99,235,0.15); }
.fq-group-title {
    font-size: 20px; font-weight: 800;
    color: #0f172a; margin: 0;
    letter-spacing: -0.3px;
    flex: 1;
}
[data-theme="dark"] .fq-group-title { color: #f8fafc; }
.fq-group-count {
    padding: 3px 10px; border-radius: 20px;
    background: #eff6ff; color: #1e40af;
    font-size: 11.5px; font-weight: 800;
}
[data-theme="dark"] .fq-group-count { background: rgba(37,99,235,0.2); color: #93c5fd; }

/* FAQ Accordion */
.fq-item {
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    margin-bottom: 12px;
    overflow: hidden;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}
[data-theme="dark"] .fq-item { background: #0f1a2e; border-color: #1e293b; }
.fq-item::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #2563EB, #7c3aed);
    transform: scaleY(0);
    transform-origin: top;
    transition: transform 0.3s;
}
.fq-item:hover {
    border-color: #2563EB;
    box-shadow: 0 8px 24px rgba(37,99,235,0.08);
}
.fq-item.open::before { transform: scaleY(1); }
.fq-item.open {
    border-color: #2563EB;
    box-shadow: 0 12px 32px rgba(37,99,235,0.12);
}
.fq-item.featured {
    background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
    border-color: #fcd34d;
}
[data-theme="dark"] .fq-item.featured {
    background: linear-gradient(135deg, rgba(245,158,11,0.08), #0f1a2e 100%);
    border-color: rgba(245,158,11,0.3);
}

.fq-item-header {
    padding: 20px 24px;
    cursor: pointer;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    user-select: none;
    transition: background 0.15s;
}
.fq-item-header:hover { background: rgba(37,99,235,0.02); }

.fq-item-icon {
    width: 42px; height: 42px; border-radius: 12px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex; align-items: center; justify-content: center;
    font-size: 19px; flex-shrink: 0;
    transition: all 0.25s;
}
[data-theme="dark"] .fq-item-icon { background: rgba(37,99,235,0.15); }
.fq-item.open .fq-item-icon {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    transform: rotate(-8deg) scale(1.05);
    box-shadow: 0 8px 20px rgba(37,99,235,0.35);
}
.fq-item.featured .fq-item-icon {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
}
.fq-item.featured.open .fq-item-icon {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #fff;
    box-shadow: 0 8px 20px rgba(245,158,11,0.35);
}

.fq-item-question {
    flex: 1;
    font-size: 15.5px; font-weight: 700;
    color: #0f172a;
    line-height: 1.4;
    padding-top: 8px;
    letter-spacing: -0.2px;
}
[data-theme="dark"] .fq-item-question { color: #f8fafc; }

.fq-item-arrow {
    width: 32px; height: 32px;
    border-radius: 10px;
    background: #f1f5f9;
    color: #64748b;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    margin-top: 5px;
}
[data-theme="dark"] .fq-item-arrow { background: #1e293b; color: #94a3b8; }
.fq-item.open .fq-item-arrow {
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    transform: rotate(180deg);
    box-shadow: 0 6px 16px rgba(37,99,235,0.3);
}

.fq-item-body {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.fq-item-body-inner {
    padding: 0 24px 22px 82px;
    color: #475569;
    font-size: 14.5px;
    line-height: 1.8;
    border-top: 1px solid #f1f5f9;
    padding-top: 20px;
    margin-left: 0;
}
[data-theme="dark"] .fq-item-body-inner { color: #cbd5e1; border-color: #1e293b; }
.fq-item-body-inner p { margin: 0 0 12px; }
.fq-item-body-inner p:last-child { margin-bottom: 0; }
.fq-item-body-inner a {
    color: #2563EB; text-decoration: none; font-weight: 600;
    border-bottom: 1px dashed rgba(37,99,235,0.4);
}
.fq-item-body-inner a:hover { color: #1B365D; border-bottom-style: solid; }
.fq-item-body-inner ul, .fq-item-body-inner ol { padding-left: 20px; margin: 0 0 12px; }

/* Helpful */
.fq-helpful {
    display: flex; align-items: center; gap: 12px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px dashed #e2e8f0;
    flex-wrap: wrap;
}
[data-theme="dark"] .fq-helpful { border-color: #1e293b; }
.fq-helpful-label {
    font-size: 13px; color: #64748b;
    font-weight: 600;
}
[data-theme="dark"] .fq-helpful-label { color: #94a3b8; }
.fq-helpful-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px;
    border-radius: 10px;
    background: #f1f5f9;
    border: 1.5px solid #e2e8f0;
    font-size: 12.5px; font-weight: 700;
    color: #475569; cursor: pointer;
    transition: all 0.2s;
    font-family: inherit;
}
[data-theme="dark"] .fq-helpful-btn { background: #1e293b; border-color: #334155; color: #cbd5e1; }
.fq-helpful-btn:hover { transform: translateY(-1px); }
.fq-helpful-btn.yes:hover {
    background: #d1fae5; border-color: #10b981; color: #059669;
}
.fq-helpful-btn.no:hover {
    background: #fee2e2; border-color: #ef4444; color: #dc2626;
}
.fq-helpful-btn.voted {
    pointer-events: none;
    background: linear-gradient(135deg, #10b981, #059669);
    color: #fff; border-color: transparent;
}
.fq-helpful-btn.voted.no {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}
.fq-helpful-thanks {
    font-size: 13px; font-weight: 700;
    color: #059669;
    display: inline-flex; align-items: center; gap: 5px;
}

/* Empty */
.fq-empty {
    text-align: center; padding: 80px 20px;
    background: #fff; border-radius: 20px;
    border: 1px solid #e2e8f0;
}
[data-theme="dark"] .fq-empty { background: #0f1a2e; border-color: #1e293b; }
.fq-empty-icon {
    width: 96px; height: 96px; border-radius: 24px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex; align-items: center; justify-content: center;
    font-size: 42px; margin: 0 auto 20px;
}
[data-theme="dark"] .fq-empty-icon { background: rgba(37,99,235,0.15); }
.fq-empty h3 {
    font-size: 22px; font-weight: 800;
    color: #0f172a; margin-bottom: 8px;
}
[data-theme="dark"] .fq-empty h3 { color: #f8fafc; }
.fq-empty p { color: #64748b; font-size: 14.5px; margin: 0; }
[data-theme="dark"] .fq-empty p { color: #94a3b8; }

/* No results */
.fq-no-results {
    text-align: center; padding: 60px 20px;
    background: #fff; border-radius: 20px;
    border: 1px dashed #cbd5e1;
}
[data-theme="dark"] .fq-no-results { background: #0f1a2e; border-color: #334155; }

/* CTA */
.fq-cta-section { padding: 60px 0 80px; background: #f8fafc; }
[data-theme="dark"] .fq-cta-section { background: #0f1a2e; }
.fq-cta-card {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 26px; padding: 60px 40px;
    text-align: center; position: relative; overflow: hidden;
    box-shadow: 0 30px 60px rgba(37,99,235,0.3); color: #fff;
    max-width: 800px; margin: 0 auto;
}
.fq-cta-card::before {
    content: ''; position: absolute;
    top: -50%; right: -20%; width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 65%);
    border-radius: 50%;
}
.fq-cta-icon {
    width: 76px; height: 76px;
    border-radius: 22px;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.25);
    backdrop-filter: blur(10px);
    display: flex; align-items: center; justify-content: center;
    font-size: 34px; margin: 0 auto 20px;
    position: relative; z-index: 1;
}
.fq-cta-title {
    font-size: 32px; font-weight: 900;
    color: #fff; margin: 0 0 10px;
    letter-spacing: -1px;
    position: relative; z-index: 1;
}
.fq-cta-subtitle {
    font-size: 15px;
    color: rgba(255,255,255,0.85);
    margin: 0 0 28px;
    position: relative; z-index: 1;
}
.fq-cta-btn {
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
.fq-cta-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 45px rgba(0,0,0,0.25);
    color: #1B365D;
}

@media (max-width: 768px) {
    .fq-hero { padding: 50px 0 40px; }
    .fq-hero-title { font-size: 34px; letter-spacing: -1px; }
    .fq-item-header { padding: 16px 18px; gap: 12px; }
    .fq-item-icon { width: 36px; height: 36px; font-size: 16px; }
    .fq-item-question { font-size: 14.5px; padding-top: 6px; }
    .fq-item-arrow { width: 28px; height: 28px; }
    .fq-item-body-inner { padding: 16px 18px 18px; }
    .fq-cta-card { padding: 40px 22px; border-radius: 22px; }
    .fq-cta-title { font-size: 24px; letter-spacing: -0.5px; }
    .fq-cta-btn { width: 100%; justify-content: center; }
}
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="fq-hero">
    <div class="fq-hero-blobs">
        <div class="fq-blob fq-blob-1"></div>
        <div class="fq-blob fq-blob-2"></div>
        <div class="fq-blob fq-blob-3"></div>
    </div>
    <div class="fq-hero-grid"></div>

    <div class="container">
        <div class="fq-hero-inner">
            <div class="fq-hero-badge">
                <span class="fq-live-dot"></span>
                <?= e($heroBadge) ?>
            </div>

            <h1 class="fq-hero-title">
                <span class="fq-gradient-text"><?= e($heroTitle) ?></span>
            </h1>

            <p class="fq-hero-subtitle"><?= e($heroSubtitle) ?></p>

            <div class="fq-hero-stats">
                <div class="fq-hero-stat">
                    <div class="fq-hero-stat-value"><?= $totalFaqs ?></div>
                    <div class="fq-hero-stat-label">Questions</div>
                </div>
                <div class="fq-hero-stat">
                    <div class="fq-hero-stat-value"><?= $totalCategories ?></div>
                    <div class="fq-hero-stat-label">Categories</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     MAIN
     ============================================================ -->
<section class="fq-section">
    <div class="container">

        <?php if ($searchEnabled || ($showCategories && count($grouped) > 1)): ?>
        <div class="fq-filter-bar">
            <?php if ($searchEnabled): ?>
            <div class="fq-search">
                <i class="bi bi-search"></i>
                <input type="text" id="fqSearch" placeholder="<?= e($searchPh) ?>">
            </div>
            <?php endif; ?>

            <?php if ($showCategories && count($grouped) > 1): ?>
            <div class="fq-cat-chips">
                <button type="button" class="fq-cat-chip active" data-cat="">
                    <i class="bi bi-grid-fill"></i> All
                    <span class="count"><?= $totalFaqs ?></span>
                </button>
                <?php foreach ($grouped as $cat => $items): ?>
                    <button type="button" class="fq-cat-chip" data-cat="<?= e($cat) ?>">
                        <?= e($cat) ?>
                        <span class="count"><?= count($items) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="fq-content" id="fqContent">
            <?php if (empty($grouped)): ?>
                <div class="fq-empty">
                    <div class="fq-empty-icon"><i class="bi bi-question-circle"></i></div>
                    <h3><?= e($emptyTitle) ?></h3>
                    <p><?= e($emptyDesc) ?></p>
                </div>
            <?php else: foreach ($grouped as $category => $items):
                $firstOpen = ($expandFirst && $category === array_key_first($grouped));
            ?>
                <div class="fq-group" data-group-cat="<?= e($category) ?>">
                    <div class="fq-group-head">
                        <div class="fq-group-icon"><i class="bi bi-folder-fill"></i></div>
                        <h3 class="fq-group-title"><?= e($category) ?></h3>
                        <span class="fq-group-count"><?= count($items) ?></span>
                    </div>

                    <?php foreach ($items as $idx => $f):
                        $isOpen = $firstOpen && $idx === 0;
                    ?>
                        <div class="fq-item <?= !empty($f['is_featured']) ? 'featured' : '' ?> <?= $isOpen ? 'open' : '' ?>"
                             data-faq-id="<?= (int)$f['id'] ?>"
                             data-question="<?= e(strtolower($f['question'])) ?>">
                            <div class="fq-item-header" onclick="toggleFaq(this)">
                                <div class="fq-item-icon">
                                    <i class="bi <?= e($f['icon'] ?: 'bi-question-circle-fill') ?>"></i>
                                </div>
                                <div class="fq-item-question"><?= e($f['question']) ?></div>
                                <div class="fq-item-arrow">
                                    <i class="bi bi-chevron-down"></i>
                                </div>
                            </div>
                            <div class="fq-item-body">
                                <div class="fq-item-body-inner">
                                    <?= $f['answer'] ?>

                                    <?php if ($helpfulEnabled): ?>
                                    <div class="fq-helpful" data-helpful-id="<?= (int)$f['id'] ?>">
                                        <span class="fq-helpful-label"><?= e($helpfulQ) ?></span>
                                        <button type="button" class="fq-helpful-btn yes" onclick="voteHelpful(this, <?= (int)$f['id'] ?>, 'yes')">
                                            <i class="bi bi-hand-thumbs-up-fill"></i> <?= e($helpfulYes) ?>
                                        </button>
                                        <button type="button" class="fq-helpful-btn no" onclick="voteHelpful(this, <?= (int)$f['id'] ?>, 'no')">
                                            <i class="bi bi-hand-thumbs-down-fill"></i> <?= e($helpfulNo) ?>
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; endif; ?>

            <div class="fq-no-results" id="fqNoResults" style="display:none;">
                <div class="fq-empty-icon"><i class="bi bi-search"></i></div>
                <h3>No matches found</h3>
                <p>Try a different search term or category.</p>
            </div>
        </div>

    </div>
</section>

<?php if ($ctaEnabled): ?>
<!-- ============================================================
     CTA
     ============================================================ -->
<section class="fq-cta-section">
    <div class="container">
        <div class="fq-cta-card">
            <div class="fq-cta-icon"><i class="bi <?= e($s('cta_icon', 'bi-chat-dots-fill')) ?>"></i></div>
            <h2 class="fq-cta-title"><?= e($s('cta_title', 'Still have questions?')) ?></h2>
            <p class="fq-cta-subtitle"><?= e($s('cta_subtitle', 'Our team is here to help you.')) ?></p>
            <a href="<?= e($s('cta_btn_link', 'contact.php')) ?>" class="fq-cta-btn">
                <i class="bi bi-envelope-fill"></i> <?= e($s('cta_btn_text', 'Contact Us')) ?>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
/* ============================================================
   FAQ LOGIC
   ============================================================ */
const ALLOW_MULTIPLE = <?= $allowMultiple ? 'true' : 'false' ?>;

function toggleFaq(header) {
    const item = header.closest('.fq-item');
    const body = item.querySelector('.fq-item-body');
    const isOpen = item.classList.contains('open');

    if (isOpen) {
        body.style.maxHeight = '0';
        item.classList.remove('open');
    } else {
        if (!ALLOW_MULTIPLE) {
            document.querySelectorAll('.fq-item.open').forEach(other => {
                other.classList.remove('open');
                other.querySelector('.fq-item-body').style.maxHeight = '0';
            });
        }
        item.classList.add('open');
        body.style.maxHeight = body.scrollHeight + 'px';
    }
}

// Search filter
(function() {
    const inp = document.getElementById('fqSearch');
    if (!inp) return;
    inp.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        let visible = 0;

        document.querySelectorAll('.fq-group').forEach(group => {
            let groupVisible = 0;
            group.querySelectorAll('.fq-item').forEach(item => {
                const match = !q || (item.dataset.question || '').includes(q);
                item.style.display = match ? '' : 'none';
                if (match) { groupVisible++; visible++; }
            });
            group.style.display = groupVisible > 0 ? '' : 'none';
        });

        document.getElementById('fqNoResults').style.display = (q && visible === 0) ? 'block' : 'none';
    });
})();

// Category chips
(function() {
    const chips = document.querySelectorAll('.fq-cat-chip');
    if (!chips.length) return;

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            chips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');

            const cat = chip.dataset.cat || '';
            document.querySelectorAll('.fq-group').forEach(group => {
                const show = !cat || group.dataset.groupCat === cat;
                group.style.display = show ? '' : 'none';
            });

            // Reset search
            const search = document.getElementById('fqSearch');
            if (search) search.value = '';
            document.getElementById('fqNoResults').style.display = 'none';
        });
    });
})();

// Helpful vote
function voteHelpful(btn, id, vote) {
    const wrap = btn.closest('.fq-helpful');
    const btns = wrap.querySelectorAll('.fq-helpful-btn');

    btn.classList.add('voted');
    btns.forEach(b => b.style.pointerEvents = 'none');

    // AJAX
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'helpful_id=' + id + '&helpful_vote=' + vote
    }).catch(() => {});

    // Show thanks
    setTimeout(() => {
        wrap.innerHTML = '<span class="fq-helpful-thanks"><i class="bi bi-check-circle-fill"></i> Thanks for your feedback!</span>';
    }, 500);
}

// Init: set max-height for open items
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.fq-item.open').forEach(item => {
        const body = item.querySelector('.fq-item-body');
        body.style.maxHeight = body.scrollHeight + 'px';
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
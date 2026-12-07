<?php
/**
 * Admin — Blog Page Settings
 * Manage hero, filters, empty state, pagination etc.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-SETUP TABLE
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `blog_page_settings` (
            `setting_key`   VARCHAR(80) PRIMARY KEY,
            `setting_value` TEXT,
            `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $defaults = [
        'hero_badge'          => 'Blog & News',
        'hero_title'          => 'Insights & Updates',
        'hero_subtitle'       => 'Latest news, career tips, and industry insights from our team.',
        'hero_show_stats'     => '1',
        'hero_stat1_label'    => 'Articles',
        'hero_stat2_label'    => 'Categories',
        'hero_stat3_label'    => 'Authors',
        'hero_stat3_value'    => 'Team',

        'show_filters'        => '1',
        'filter_search_ph'    => 'Search articles...',
        'filter_cat_label'    => 'All Categories',
        'filter_btn_text'     => 'Search',

        'per_page'            => '6',
        'show_featured_first' => '1',

        'empty_title'         => 'No articles found',
        'empty_desc'          => 'Try adjusting your search or category filter.',
        'empty_btn_text'      => 'View All Posts',

        'card_read_text'      => 'Read',
        'pagination_style'    => 'numbers', // numbers | loadmore

        'newsletter_enabled'  => '1',
        'newsletter_title'    => 'Stay in the Loop',
        'newsletter_subtitle' => 'Get the latest articles delivered to your inbox.',
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO blog_page_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);
} catch (Exception $e) {}

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO blog_page_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        // Unchecked toggles
        foreach (['hero_show_stats','show_filters','show_featured_first','newsletter_enabled'] as $t) {
            if (!isset($_POST['settings'][$t])) $stmt->execute([$t, '0']);
        }
        $pdo->commit();
        $success = 'Blog settings saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Save failed: ' . $e->getMessage();
    }
}

$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM blog_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/blog.css">

<div class="bs-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="bs-hero">
        <div class="bs-hero-inner">
            <div>
                <h1>📝 Blog Page Settings</h1>
                <p>Customize your public blog — hero, filters, layout, everything</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/work-portal/public/blog.php" target="_blank" class="bs-hero-btn">
                    <i class="bi bi-eye"></i> Preview
                </a>
                <a href="manage-blog.php" class="bs-hero-btn primary">
                    <i class="bi bi-journal-richtext"></i> Manage Posts
                </a>
            </div>
        </div>
    </div>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">

        <!-- HERO -->
        <div class="bs-card">
            <div class="bs-card-head">
                <h5 class="bs-card-title"><i class="bi bi-stars"></i> Hero Section</h5>
            </div>

            <div class="bs-fg">
                <label>Badge Text</label>
                <input type="text" name="settings[hero_badge]" value="<?= htmlspecialchars($s('hero_badge', 'Blog & News')) ?>">
            </div>

            <div class="bs-fg">
                <label>Heading</label>
                <input type="text" name="settings[hero_title]" value="<?= htmlspecialchars($s('hero_title', 'Insights & Updates')) ?>">
            </div>

            <div class="bs-fg">
                <label>Subtitle</label>
                <textarea name="settings[hero_subtitle]"><?= htmlspecialchars($s('hero_subtitle')) ?></textarea>
            </div>

            <label class="bs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[hero_show_stats]" value="1" <?= $s('hero_show_stats', '1') === '1' ? 'checked' : '' ?>>
                <span class="bs-toggle-track"></span>
                <span class="bs-toggle-label">Show Stats Row</span>
            </label>

            <div class="bs-grid-3">
                <div class="bs-fg">
                    <label>Stat 1 Label</label>
                    <input type="text" name="settings[hero_stat1_label]" value="<?= htmlspecialchars($s('hero_stat1_label', 'Articles')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Stat 2 Label</label>
                    <input type="text" name="settings[hero_stat2_label]" value="<?= htmlspecialchars($s('hero_stat2_label', 'Categories')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Stat 3 Label + Value</label>
                    <div style="display:flex; gap:6px;">
                        <input type="text" name="settings[hero_stat3_label]" value="<?= htmlspecialchars($s('hero_stat3_label', 'Authors')) ?>" style="flex:1;">
                        <input type="text" name="settings[hero_stat3_value]" value="<?= htmlspecialchars($s('hero_stat3_value', 'Team')) ?>" style="width:90px;">
                    </div>
                </div>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="bs-card">
            <div class="bs-card-head">
                <h5 class="bs-card-title"><i class="bi bi-funnel-fill"></i> Filters</h5>
            </div>

            <label class="bs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[show_filters]" value="1" <?= $s('show_filters', '1') === '1' ? 'checked' : '' ?>>
                <span class="bs-toggle-track"></span>
                <span class="bs-toggle-label">Show Filter Bar</span>
            </label>

            <div class="bs-grid-3">
                <div class="bs-fg">
                    <label>Search Placeholder</label>
                    <input type="text" name="settings[filter_search_ph]" value="<?= htmlspecialchars($s('filter_search_ph', 'Search articles...')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Category Dropdown Default</label>
                    <input type="text" name="settings[filter_cat_label]" value="<?= htmlspecialchars($s('filter_cat_label', 'All Categories')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Search Button Text</label>
                    <input type="text" name="settings[filter_btn_text]" value="<?= htmlspecialchars($s('filter_btn_text', 'Search')) ?>">
                </div>
            </div>
        </div>

        <!-- LISTING -->
        <div class="bs-card">
            <div class="bs-card-head">
                <h5 class="bs-card-title"><i class="bi bi-layout-text-window"></i> Listing & Pagination</h5>
            </div>

            <div class="bs-grid-3">
                <div class="bs-fg">
                    <label>Posts Per Page</label>
                    <input type="number" name="settings[per_page]" value="<?= (int)$s('per_page', 6) ?>" min="3" max="24">
                </div>
                <div class="bs-fg">
                    <label>Card Button Text</label>
                    <input type="text" name="settings[card_read_text]" value="<?= htmlspecialchars($s('card_read_text', 'Read')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Pagination Style</label>
                    <select name="settings[pagination_style]">
                        <option value="numbers" <?= $s('pagination_style') === 'numbers' ? 'selected' : '' ?>>Numbered Pages</option>
                        <option value="loadmore" <?= $s('pagination_style') === 'loadmore' ? 'selected' : '' ?>>Load More Button</option>
                    </select>
                </div>
            </div>

            <label class="bs-toggle">
                <input type="checkbox" name="settings[show_featured_first]" value="1" <?= $s('show_featured_first', '1') === '1' ? 'checked' : '' ?>>
                <span class="bs-toggle-track"></span>
                <span class="bs-toggle-label">Show Featured Posts First</span>
            </label>
        </div>

        <!-- EMPTY -->
        <div class="bs-card">
            <div class="bs-card-head">
                <h5 class="bs-card-title"><i class="bi bi-inbox-fill"></i> Empty State</h5>
            </div>
            <div class="bs-grid-2">
                <div class="bs-fg">
                    <label>Empty Title</label>
                    <input type="text" name="settings[empty_title]" value="<?= htmlspecialchars($s('empty_title', 'No articles found')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Empty Button Text</label>
                    <input type="text" name="settings[empty_btn_text]" value="<?= htmlspecialchars($s('empty_btn_text', 'View All Posts')) ?>">
                </div>
            </div>
            <div class="bs-fg">
                <label>Empty Description</label>
                <textarea name="settings[empty_desc]"><?= htmlspecialchars($s('empty_desc')) ?></textarea>
            </div>
        </div>

        <!-- NEWSLETTER -->
        <div class="bs-card">
            <div class="bs-card-head">
                <h5 class="bs-card-title"><i class="bi bi-envelope-paper-fill"></i> Newsletter Section</h5>
            </div>

            <label class="bs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[newsletter_enabled]" value="1" <?= $s('newsletter_enabled', '1') === '1' ? 'checked' : '' ?>>
                <span class="bs-toggle-track"></span>
                <span class="bs-toggle-label">Show Newsletter Section</span>
            </label>

            <div class="bs-grid-2">
                <div class="bs-fg">
                    <label>Newsletter Title</label>
                    <input type="text" name="settings[newsletter_title]" value="<?= htmlspecialchars($s('newsletter_title', 'Stay in the Loop')) ?>">
                </div>
                <div class="bs-fg">
                    <label>Newsletter Subtitle</label>
                    <input type="text" name="settings[newsletter_subtitle]" value="<?= htmlspecialchars($s('newsletter_subtitle', 'Get the latest articles delivered to your inbox.')) ?>">
                </div>
            </div>
        </div>

        <div class="bs-save-bar">
            <button type="submit" class="bs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Settings
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
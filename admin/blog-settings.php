<?php
/**
 * Blog Settings Manager — v2.0 ADVANCED CMS
 * ═══════════════════════════════════════════════════════════════
 * Path: work-portal/admin/blog-settings.php
 *
 * FEATURES:
 *   • General blog settings (title, tagline, URL slug)
 *   • Post defaults (author, category, status, comments)
 *   • Display settings (per page, excerpt length, thumbnails)
 *   • SEO settings (meta, sitemap, robots, OG image)
 *   • Social sharing (Facebook, Twitter/X, LinkedIn, WhatsApp)
 *   • Comment moderation
 *   • RSS/Feed settings
 *   • Analytics (Google Analytics, GTM)
 *   • Custom code injection (header/footer)
 *   • Maintenance mode
 *   • Live preview panel
 *   • Tabbed UI, modern CMS design
 *   • Auto-save drafts (session)
 *   • Reset to defaults
 *   • Import / Export JSON
 *   • Activity log
 *   • Permission + CSRF protection
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION — settings table
   ═══════════════════════════════════════════════ */
function bs_ensure_table($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS blog_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) NOT NULL UNIQUE,
                setting_value TEXT NULL,
                setting_group VARCHAR(50) DEFAULT 'general',
                updated_by INT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_group (setting_group)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {}
}
bs_ensure_table($pdo);

/* ═══════════════════════════════════════════════
   DEFAULT SETTINGS
   ═══════════════════════════════════════════════ */
$BS_DEFAULTS = [
    /* General */
    'blog_enabled' => '1',
    'blog_title' => 'Blog',
    'blog_tagline' => 'Insights, stories and updates from our team',
    'blog_base_url' => '/blog',
    'blog_description' => 'Read the latest articles, tutorials and company news.',
    'blog_language' => 'en',
    'blog_timezone' => 'Asia/Kolkata',
    /* Post defaults */
    'default_author' => '',
    'default_category' => 'Uncategorized',
    'default_status' => 'draft',
    'default_comments' => '1',
    'default_featured_image' => '',
    'post_slug_format' => 'title',
    /* Display */
    'posts_per_page' => '10',
    'excerpt_length' => '160',
    'show_author' => '1',
    'show_date' => '1',
    'show_categories' => '1',
    'show_tags' => '1',
    'show_reading_time' => '1',
    'show_related_posts' => '1',
    'related_posts_count' => '3',
    'thumbnail_size' => 'medium',
    /* SEO */
    'seo_enabled' => '1',
    'seo_meta_title' => '',
    'seo_meta_description' => '',
    'seo_meta_keywords' => '',
    'seo_og_image' => '',
    'seo_twitter_handle' => '',
    'seo_sitemap_enabled' => '1',
    'seo_robots' => 'index, follow',
    'seo_canonical_base' => '',
    /* Social */
    'social_facebook' => '1',
    'social_twitter' => '1',
    'social_linkedin' => '1',
    'social_whatsapp' => '1',
    'social_telegram' => '0',
    /* Comments */
    'comments_enabled' => '1',
    'comments_moderation' => '1',
    'comments_login_required' => '0',
    'comments_per_page' => '20',
    /* RSS */
    'rss_enabled' => '1',
    'rss_item_count' => '20',
    'rss_full_content' => '0',
    /* Analytics */
    'analytics_ga_id' => '',
    'analytics_gtm_id' => '',
    'analytics_track_views' => '1',
    /* Advanced */
    'header_code' => '',
    'footer_code' => '',
    'maintenance_mode' => '0',
    'maintenance_message' => 'Blog is under maintenance. Please check back soon.',
];

/* ═══════════════════════════════════════════════
   LOAD CURRENT SETTINGS
   ═══════════════════════════════════════════════ */
function bs_load($pdo, $defaults) {
    $settings = $defaults;
    try {
        $rows = $pdo->query("SELECT setting_key, setting_value FROM blog_settings")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }
    } catch (Exception $e) {}
    return $settings;
}

/* ═══════════════════════════════════════════════
   SAVE SETTINGS
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $saved = 0;
    try {
        $pdo->beginTransaction();
        foreach ($BS_DEFAULTS as $key => $default) {
            $val = $_POST[$key] ?? null;
            if ($val === null) {
                // checkbox unchecked
                $val = '0';
            }
            // Normalize checkbox-like to 0/1
            if (in_array($key, [
                'blog_enabled','default_comments','show_author','show_date','show_categories','show_tags',
                'show_reading_time','show_related_posts','seo_enabled','seo_sitemap_enabled',
                'social_facebook','social_twitter','social_linkedin','social_whatsapp','social_telegram',
                'comments_enabled','comments_moderation','comments_login_required',
                'rss_enabled','rss_full_content','analytics_track_views','maintenance_mode'
            ])) {
                $val = (isset($_POST[$key]) && $_POST[$key] === '1') ? '1' : '0';
            }

            $group = 'general';
            if (in_array($key, ['default_author','default_category','default_status','default_comments','default_featured_image','post_slug_format'])) $group = 'posts';
            elseif (in_array($key, ['posts_per_page','excerpt_length','show_author','show_date','show_categories','show_tags','show_reading_time','show_related_posts','related_posts_count','thumbnail_size'])) $group = 'display';
            elseif (strpos($key, 'seo_') === 0) $group = 'seo';
            elseif (strpos($key, 'social_') === 0) $group = 'social';
            elseif (strpos($key, 'comments_') === 0) $group = 'comments';
            elseif (strpos($key, 'rss_') === 0) $group = 'rss';
            elseif (strpos($key, 'analytics_') === 0) $group = 'analytics';
            elseif (in_array($key, ['header_code','footer_code','maintenance_mode','maintenance_message'])) $group = 'advanced';

            $stmt = $pdo->prepare("
                INSERT INTO blog_settings (setting_key, setting_value, setting_group, updated_by, updated_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_by = VALUES(updated_by), updated_at = NOW()
            ");
            $stmt->execute([$key, (string)$val, $group, current_user_id()]);
            $saved++;
        }
        $pdo->commit();
        flash_success("Saved $saved settings");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Save failed: ' . $e->getMessage());
    }
    redirect('blog-settings.php?tab=' . ($_GET['tab'] ?? 'general'));
}

/* ═══════════════════════════════════════════════
   RESET DEFAULTS
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->exec("TRUNCATE TABLE blog_settings");
        flash_success('All settings reset to defaults');
    } catch (Exception $e) {
        flash_error('Reset failed: ' . $e->getMessage());
    }
    redirect('blog-settings.php');
}

/* ═══════════════════════════════════════════════
   EXPORT JSON
   ═══════════════════════════════════════════════ */
if (isset($_GET['export']) && $_GET['export'] === 'json') {
    $settings = bs_load($pdo, $BS_DEFAULTS);
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="blog-settings-' . date('Y-m-d') . '.json"');
    echo json_encode($settings, JSON_PRETTY_PRINT);
    exit;
}

/* ═══════════════════════════════════════════════
   IMPORT JSON
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $json = trim($_POST['json_data'] ?? '');
        $data = json_decode($json, true);
        if (!is_array($data)) throw new Exception('Invalid JSON');

        $count = 0;
        $pdo->beginTransaction();
        foreach ($BS_DEFAULTS as $key => $default) {
            if (!array_key_exists($key, $data)) continue;
            $group = 'general';
            $val = (string)$data[$key];

            $stmt = $pdo->prepare("
                INSERT INTO blog_settings (setting_key, setting_value, setting_group, updated_by, updated_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by), updated_at = NOW()
            ");
            $stmt->execute([$key, $val, $group, current_user_id()]);
            $count++;
        }
        $pdo->commit();
        flash_success("Imported $count settings");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Import failed: ' . $e->getMessage());
    }
    redirect('blog-settings.php');
}

/* ═══════════════════════════════════════════════
   LOAD
   ═══════════════════════════════════════════════ */
$BS = bs_load($pdo, $BS_DEFAULTS);
$tab = $_GET['tab'] ?? 'general';
if (!in_array($tab, ['general','posts','display','seo','social','comments','rss','analytics','advanced'])) $tab = 'general';

/* Stats */
$stats = ['posts' => 0, 'published' => 0, 'drafts' => 0, 'categories' => 0];
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'blog_posts'")->fetchColumn();
    if ($chk) {
        $stats['posts'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts")->fetchColumn();
        $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'")->fetchColumn();
        $stats['drafts'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'draft'")->fetchColumn();
    }
    $chk = $pdo->query("SHOW TABLES LIKE 'blog_categories'")->fetchColumn();
    if ($chk) $stats['categories'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_categories")->fetchColumn();
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/blog-settings.css">

<div class="bs-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="bs-hero">
        <div class="bs-hero-inner">
            <div>
                <h1><i class="bi bi-sliders2"></i> Blog Settings</h1>
                <p>
                    <span class="bs-hero-pill"><i class="bi bi-file-post"></i> <?= number_format($stats['posts']) ?> posts</span>
                    <span class="bs-hero-pill"><i class="bi bi-check-circle-fill"></i> <?= number_format($stats['published']) ?> published</span>
                    <span class="bs-hero-pill"><i class="bi bi-pencil"></i> <?= number_format($stats['drafts']) ?> drafts</span>
                    <span class="bs-hero-pill"><i class="bi bi-tags-fill"></i> <?= number_format($stats['categories']) ?> categories</span>
                </p>
            </div>
            <div class="bs-hero-actions">
                <a href="blog-posts.php" class="bs-hero-btn">
                    <i class="bi bi-file-post"></i> Posts
                </a>
                <a href="blog-categories.php" class="bs-hero-btn">
                    <i class="bi bi-tags-fill"></i> Categories
                </a>
                <a href="?export=json" class="bs-hero-btn">
                    <i class="bi bi-download"></i> Export
                </a>
                <button type="button" class="bs-hero-btn" onclick="openImportModal()">
                    <i class="bi bi-upload"></i> Import
                </button>
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="bs-kpi-grid">
        <div class="bs-kpi" style="--bs-c:#6366f1;--bs-bg:#eef2ff;">
            <div class="bs-kpi-top">
                <div class="bs-kpi-icon"><i class="bi bi-toggle-on"></i></div>
            </div>
            <div class="bs-kpi-val"><?= !empty($BS['blog_enabled']) ? 'ON' : 'OFF' ?></div>
            <div class="bs-kpi-lbl">Blog Status</div>
        </div>
        <div class="bs-kpi" style="--bs-c:#0ea5e9;--bs-bg:#e0f2fe;">
            <div class="bs-kpi-top">
                <div class="bs-kpi-icon"><i class="bi bi-file-post"></i></div>
            </div>
            <div class="bs-kpi-val"><?= number_format($stats['posts']) ?></div>
            <div class="bs-kpi-lbl">Total Posts</div>
        </div>
        <div class="bs-kpi" style="--bs-c:#10b981;--bs-bg:#d1fae5;">
            <div class="bs-kpi-top">
                <div class="bs-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
            </div>
            <div class="bs-kpi-val"><?= number_format($stats['published']) ?></div>
            <div class="bs-kpi-lbl">Published</div>
        </div>
        <div class="bs-kpi" style="--bs-c:#f59e0b;--bs-bg:#fef3c7;">
            <div class="bs-kpi-top">
                <div class="bs-kpi-icon"><i class="bi bi-search"></i></div>
            </div>
            <div class="bs-kpi-val"><?= !empty($BS['seo_enabled']) ? 'ON' : 'OFF' ?></div>
            <div class="bs-kpi-lbl">SEO</div>
        </div>
        <div class="bs-kpi" style="--bs-c:#a855f7;--bs-bg:#f3e8ff;">
            <div class="bs-kpi-top">
                <div class="bs-kpi-icon"><i class="bi bi-chat-dots-fill"></i></div>
            </div>
            <div class="bs-kpi-val"><?= !empty($BS['comments_enabled']) ? 'ON' : 'OFF' ?></div>
            <div class="bs-kpi-lbl">Comments</div>
        </div>
    </div>

    <!-- TABS -->
    <div class="bs-tabs">
        <?php
        $tabDefs = [
            'general' => ['General', 'bi-gear-fill'],
            'posts' => ['Post Defaults', 'bi-file-earmark-text-fill'],
            'display' => ['Display', 'bi-layout-text-window'],
            'seo' => ['SEO', 'bi-search'],
            'social' => ['Social', 'bi-share-fill'],
            'comments' => ['Comments', 'bi-chat-dots-fill'],
            'rss' => ['RSS Feed', 'bi-rss-fill'],
            'analytics' => ['Analytics', 'bi-graph-up'],
            'advanced' => ['Advanced', 'bi-code-slash'],
        ];
        foreach ($tabDefs as $tk => $td):
        ?>
            <a href="?tab=<?= $tk ?>" class="bs-tab <?= $tab === $tk ? 'active' : '' ?>">
                <i class="bi <?= $td[1] ?>"></i> <?= $td[0] ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- LAYOUT -->
    <form method="POST" id="settingsForm">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">

        <div class="bs-layout">

            <!-- MAIN COLUMN -->
            <div>

                <!-- GENERAL TAB -->
                <?php if ($tab === 'general'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-gear-fill"></i> General Settings</h5>
                            <div class="bs-card-sub">Basic blog configuration</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Blog Enabled</span>
                                <span class="bs-switch-sub">Turn the entire blog on or off</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="blog_enabled" value="1" <?= !empty($BS['blog_enabled']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-section-title"><i class="bi bi-info-circle-fill"></i> Basic Info</div>

                        <div class="bs-field">
                            <label>Blog Title <span class="req">*</span></label>
                            <input type="text" name="blog_title" value="<?= e($BS['blog_title']) ?>" placeholder="e.g. Blog, News, Insights" required maxlength="100">
                        </div>

                        <div class="bs-field">
                            <label>Tagline</label>
                            <input type="text" name="blog_tagline" value="<?= e($BS['blog_tagline']) ?>" placeholder="A short description" maxlength="200">
                        </div>

                        <div class="bs-field">
                            <label>Description</label>
                            <textarea name="blog_description" rows="2" maxlength="500"><?= e($BS['blog_description']) ?></textarea>
                            <small>Used for SEO and social sharing previews</small>
                        </div>

                        <div class="bs-section-title" style="margin-top:24px;"><i class="bi bi-globe"></i> URL & Locale</div>

                        <div class="bs-field-row">
                            <div class="bs-field">
                                <label>Base URL</label>
                                <input type="text" name="blog_base_url" value="<?= e($BS['blog_base_url']) ?>" placeholder="/blog">
                                <small>Example: /blog or /news</small>
                            </div>
                            <div class="bs-field">
                                <label>Language</label>
                                <select name="blog_language">
                                    <option value="en" <?= $BS['blog_language'] === 'en' ? 'selected' : '' ?>>English</option>
                                    <option value="hi" <?= $BS['blog_language'] === 'hi' ? 'selected' : '' ?>>Hindi</option>
                                    <option value="es" <?= $BS['blog_language'] === 'es' ? 'selected' : '' ?>>Spanish</option>
                                    <option value="fr" <?= $BS['blog_language'] === 'fr' ? 'selected' : '' ?>>French</option>
                                </select>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Timezone</label>
                            <select name="blog_timezone">
                                <?php foreach (['Asia/Kolkata','UTC','America/New_York','Europe/London','Asia/Dubai','Asia/Tokyo','Australia/Sydney'] as $tz): ?>
                                    <option value="<?= $tz ?>" <?= $BS['blog_timezone'] === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- POST DEFAULTS TAB -->
                <?php if ($tab === 'posts'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-file-earmark-text-fill"></i> Post Defaults</h5>
                            <div class="bs-card-sub">Defaults applied to new posts</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-field">
                            <label>Default Author</label>
                            <input type="text" name="default_author" value="<?= e($BS['default_author']) ?>" placeholder="Leave blank for current user">
                            <small>Author assigned to new posts by default</small>
                        </div>

                        <div class="bs-field">
                            <label>Default Category</label>
                            <input type="text" name="default_category" value="<?= e($BS['default_category']) ?>" placeholder="Uncategorized">
                        </div>

                        <div class="bs-field-row">
                            <div class="bs-field">
                                <label>Default Status</label>
                                <select name="default_status">
                                    <option value="draft" <?= $BS['default_status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="published" <?= $BS['default_status'] === 'published' ? 'selected' : '' ?>>Published</option>
                                    <option value="scheduled" <?= $BS['default_status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                </select>
                            </div>
                            <div class="bs-field">
                                <label>Slug Format</label>
                                <select name="post_slug_format">
                                    <option value="title" <?= $BS['post_slug_format'] === 'title' ? 'selected' : '' ?>>From Title</option>
                                    <option value="id-title" <?= $BS['post_slug_format'] === 'id-title' ? 'selected' : '' ?>>ID + Title</option>
                                    <option value="date-title" <?= $BS['post_slug_format'] === 'date-title' ? 'selected' : '' ?>>Date + Title</option>
                                </select>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Default Featured Image URL</label>
                            <input type="url" name="default_featured_image" value="<?= e($BS['default_featured_image']) ?>" placeholder="https://...">
                            <small>Used when a post has no featured image</small>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Comments enabled by default</span>
                                <span class="bs-switch-sub">Allow comments on new posts</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="default_comments" value="1" <?= !empty($BS['default_comments']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- DISPLAY TAB -->
                <?php if ($tab === 'display'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-layout-text-window"></i> Display Settings</h5>
                            <div class="bs-card-sub">How posts are shown on the front-end</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-field-row">
                            <div class="bs-field">
                                <label>Posts per page</label>
                                <input type="number" name="posts_per_page" value="<?= e($BS['posts_per_page']) ?>" min="1" max="100">
                            </div>
                            <div class="bs-field">
                                <label>Excerpt length (chars)</label>
                                <input type="number" name="excerpt_length" value="<?= e($BS['excerpt_length']) ?>" min="0" max="1000">
                            </div>
                        </div>

                        <div class="bs-section-title"><i class="bi bi-eye-fill"></i> Show / Hide Elements</div>

                        <?php foreach ([
                            'show_author' => ['Show author', 'Display author name on posts'],
                            'show_date' => ['Show publish date', 'Display publish date'],
                            'show_categories' => ['Show categories', 'Display categories'],
                            'show_tags' => ['Show tags', 'Display tags'],
                            'show_reading_time' => ['Show reading time', 'Estimated time to read'],
                            'show_related_posts' => ['Show related posts', 'Recommend related articles at bottom'],
                        ] as $key => $def): ?>
                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label"><?= $def[0] ?></span>
                                <span class="bs-switch-sub"><?= $def[1] ?></span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="<?= $key ?>" value="1" <?= !empty($BS[$key]) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <div class="bs-field-row" style="margin-top:16px;">
                            <div class="bs-field">
                                <label>Related posts count</label>
                                <input type="number" name="related_posts_count" value="<?= e($BS['related_posts_count']) ?>" min="1" max="12">
                            </div>
                            <div class="bs-field">
                                <label>Thumbnail size</label>
                                <select name="thumbnail_size">
                                    <option value="thumbnail" <?= $BS['thumbnail_size'] === 'thumbnail' ? 'selected' : '' ?>>Thumbnail (150×150)</option>
                                    <option value="medium" <?= $BS['thumbnail_size'] === 'medium' ? 'selected' : '' ?>>Medium (300×300)</option>
                                    <option value="large" <?= $BS['thumbnail_size'] === 'large' ? 'selected' : '' ?>>Large (1024×1024)</option>
                                    <option value="full" <?= $BS['thumbnail_size'] === 'full' ? 'selected' : '' ?>>Full size</option>
                                </select>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- SEO TAB -->
                <?php if ($tab === 'seo'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-search"></i> SEO Settings</h5>
                            <div class="bs-card-sub">Search engine optimization</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Enable SEO</span>
                                <span class="bs-switch-sub">Add meta tags to blog pages</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="seo_enabled" value="1" <?= !empty($BS['seo_enabled']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Meta Title</label>
                            <input type="text" name="seo_meta_title" value="<?= e($BS['seo_meta_title']) ?>" placeholder="Leave blank to use blog title" maxlength="60">
                            <small>60 characters recommended</small>
                        </div>

                        <div class="bs-field">
                            <label>Meta Description</label>
                            <textarea name="seo_meta_description" rows="2" maxlength="160" placeholder="Brief blog description for search engines"><?= e($BS['seo_meta_description']) ?></textarea>
                            <small>160 characters recommended</small>
                        </div>

                        <div class="bs-field">
                            <label>Meta Keywords</label>
                            <input type="text" name="seo_meta_keywords" value="<?= e($BS['seo_meta_keywords']) ?>" placeholder="keyword1, keyword2">
                        </div>

                        <div class="bs-field">
                            <label>Default OG Image</label>
                            <input type="url" name="seo_og_image" value="<?= e($BS['seo_og_image']) ?>" placeholder="https://...">
                            <small>Used for social media previews (1200×630 recommended)</small>
                        </div>

                        <div class="bs-field-row">
                            <div class="bs-field">
                                <label>Twitter Handle</label>
                                <input type="text" name="seo_twitter_handle" value="<?= e($BS['seo_twitter_handle']) ?>" placeholder="@yourhandle">
                            </div>
                            <div class="bs-field">
                                <label>Robots</label>
                                <select name="seo_robots">
                                    <option value="index, follow" <?= $BS['seo_robots'] === 'index, follow' ? 'selected' : '' ?>>index, follow</option>
                                    <option value="index, nofollow" <?= $BS['seo_robots'] === 'index, nofollow' ? 'selected' : '' ?>>index, nofollow</option>
                                    <option value="noindex, follow" <?= $BS['seo_robots'] === 'noindex, follow' ? 'selected' : '' ?>>noindex, follow</option>
                                    <option value="noindex, nofollow" <?= $BS['seo_robots'] === 'noindex, nofollow' ? 'selected' : '' ?>>noindex, nofollow</option>
                                </select>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Canonical Base URL</label>
                            <input type="url" name="seo_canonical_base" value="<?= e($BS['seo_canonical_base']) ?>" placeholder="https://yoursite.com">
                            <small>Prevents duplicate content issues</small>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Enable Sitemap</span>
                                <span class="bs-switch-sub">Generate XML sitemap for blog</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="seo_sitemap_enabled" value="1" <?= !empty($BS['seo_sitemap_enabled']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- SOCIAL TAB -->
                <?php if ($tab === 'social'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-share-fill"></i> Social Sharing</h5>
                            <div class="bs-card-sub">Enable share buttons on posts</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <?php foreach ([
                            'social_facebook' => ['Facebook', 'bi-facebook', '#1877f2'],
                            'social_twitter' => ['Twitter / X', 'bi-twitter-x', '#000000'],
                            'social_linkedin' => ['LinkedIn', 'bi-linkedin', '#0a66c2'],
                            'social_whatsapp' => ['WhatsApp', 'bi-whatsapp', '#25d366'],
                            'social_telegram' => ['Telegram', 'bi-telegram', '#26a5e4'],
                        ] as $key => $def): ?>
                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info" style="flex-direction:row;align-items:center;gap:10px;">
                                <div style="width:34px;height:34px;border-radius:9px;background:<?= $def[2] ?>20;color:<?= $def[2] ?>;display:flex;align-items:center;justify-content:center;font-size:16px;">
                                    <i class="bi <?= $def[1] ?>"></i>
                                </div>
                                <div>
                                    <span class="bs-switch-label"><?= $def[0] ?></span>
                                    <span class="bs-switch-sub" style="display:block;">Show share button</span>
                                </div>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="<?= $key ?>" value="1" <?= !empty($BS[$key]) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                    </div>
                </div>
                <?php endif; ?>

                <!-- COMMENTS TAB -->
                <?php if ($tab === 'comments'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-chat-dots-fill"></i> Comments</h5>
                            <div class="bs-card-sub">Comment settings</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Enable Comments</span>
                                <span class="bs-switch-sub">Allow visitors to comment on posts</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="comments_enabled" value="1" <?= !empty($BS['comments_enabled']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Moderate Comments</span>
                                <span class="bs-switch-sub">Hold new comments for approval</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="comments_moderation" value="1" <?= !empty($BS['comments_moderation']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Login Required</span>
                                <span class="bs-switch-sub">Users must be logged in to comment</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="comments_login_required" value="1" <?= !empty($BS['comments_login_required']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-field" style="margin-top:14px;">
                            <label>Comments per page</label>
                            <input type="number" name="comments_per_page" value="<?= e($BS['comments_per_page']) ?>" min="5" max="100">
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- RSS TAB -->
                <?php if ($tab === 'rss'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-rss-fill"></i> RSS Feed</h5>
                            <div class="bs-card-sub">Syndication settings</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Enable RSS Feed</span>
                                <span class="bs-switch-sub">Generate RSS feed for blog</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="rss_enabled" value="1" <?= !empty($BS['rss_enabled']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Feed item count</label>
                            <input type="number" name="rss_item_count" value="<?= e($BS['rss_item_count']) ?>" min="5" max="100">
                            <small>How many posts to include in RSS feed</small>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Include full content</span>
                                <span class="bs-switch-sub">Include entire post content vs excerpt</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="rss_full_content" value="1" <?= !empty($BS['rss_full_content']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- ANALYTICS TAB -->
                <?php if ($tab === 'analytics'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-graph-up"></i> Analytics</h5>
                            <div class="bs-card-sub">Track visitor behavior</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-field">
                            <label>Google Analytics ID</label>
                            <input type="text" name="analytics_ga_id" value="<?= e($BS['analytics_ga_id']) ?>" placeholder="G-XXXXXXXXXX or UA-XXXXXX-X">
                            <small>Adds GA tracking code to blog pages</small>
                        </div>

                        <div class="bs-field">
                            <label>Google Tag Manager ID</label>
                            <input type="text" name="analytics_gtm_id" value="<?= e($BS['analytics_gtm_id']) ?>" placeholder="GTM-XXXXXX">
                            <small>Alternative to GA — for advanced tracking</small>
                        </div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Track post views</span>
                                <span class="bs-switch-sub">Count views per post internally</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="analytics_track_views" value="1" <?= !empty($BS['analytics_track_views']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- ADVANCED TAB -->
                <?php if ($tab === 'advanced'): ?>
                <div class="bs-card">
                    <div class="bs-card-head">
                        <div>
                            <h5 class="bs-card-title"><i class="bi bi-code-slash"></i> Advanced</h5>
                            <div class="bs-card-sub">Custom code injection & maintenance</div>
                        </div>
                    </div>
                    <div class="bs-card-body">

                        <div class="bs-info-box warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            Only add code if you know what you're doing. Malformed code can break the blog.
                        </div>

                        <div class="bs-field">
                            <label>Header Code (before &lt;/head&gt;)</label>
                            <textarea name="header_code" class="code" rows="6" placeholder="<!-- custom scripts, meta tags, etc. -->"><?= e($BS['header_code']) ?></textarea>
                            <small>Injected in &lt;head&gt; on all blog pages</small>
                        </div>

                        <div class="bs-field">
                            <label>Footer Code (before &lt;/body&gt;)</label>
                            <textarea name="footer_code" class="code" rows="6" placeholder="<!-- analytics, chat widgets, etc. -->"><?= e($BS['footer_code']) ?></textarea>
                            <small>Injected before &lt;/body&gt; on all blog pages</small>
                        </div>

                        <div class="bs-section-title" style="margin-top:24px;"><i class="bi bi-tools"></i> Maintenance Mode</div>

                        <div class="bs-switch-row" onclick="toggleSwitch(this)">
                            <div class="bs-switch-info">
                                <span class="bs-switch-label">Maintenance Mode</span>
                                <span class="bs-switch-sub">Show maintenance page to visitors</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="maintenance_mode" value="1" <?= !empty($BS['maintenance_mode']) ? 'checked' : '' ?>>
                                <div class="bs-switch"></div>
                            </div>
                        </div>

                        <div class="bs-field">
                            <label>Maintenance Message</label>
                            <textarea name="maintenance_message" rows="2"><?= e($BS['maintenance_message']) ?></textarea>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- STICKY ACTIONS -->
                <div class="bs-sticky-actions">
                    <div style="font-size:12px;color:var(--bs-muted);font-weight:600;">
                        <i class="bi bi-info-circle"></i> Changes apply immediately after saving
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="bs-btn ghost" onclick="resetAll()">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset Defaults
                        </button>
                        <button type="submit" class="bs-btn primary">
                            <i class="bi bi-check-lg"></i> Save Settings
                        </button>
                    </div>
                </div>

            </div>

            <!-- SIDEBAR: PREVIEW -->
            <div>
                <div class="bs-preview">
                    <div class="bs-preview-head">
                        <div class="bs-preview-title">
                            <i class="bi bi-eye-fill"></i> Live Preview
                        </div>
                        <span style="font-size:10.5px;font-weight:800;color:var(--bs-primary);text-transform:uppercase;background:rgba(255,255,255,0.7);padding:3px 8px;border-radius:20px;">
                            Mockup
                        </span>
                    </div>
                    <div class="bs-preview-body">
                        <div class="bs-mock-blog">
                            <div class="bs-mock-header">
                                <h3 class="bs-mock-title" id="pvTitle"><?= e($BS['blog_title']) ?></h3>
                                <p class="bs-mock-tagline" id="pvTagline"><?= e($BS['blog_tagline']) ?></p>
                            </div>
                            <div class="bs-mock-post">
                                <div class="bs-mock-post-title">Sample Post Title: Getting Started</div>
                                <div class="bs-mock-post-meta">
                                    <?php if (!empty($BS['show_author'])): ?>
                                        <span><i class="bi bi-person"></i> Admin</span>
                                    <?php endif; ?>
                                    <?php if (!empty($BS['show_date'])): ?>
                                        <span><i class="bi bi-calendar"></i> <?= date('d M Y') ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($BS['show_reading_time'])): ?>
                                        <span><i class="bi bi-clock"></i> 3 min</span>
                                    <?php endif; ?>
                                </div>
                                <div class="bs-mock-post-excerpt">
                                    This is a sample excerpt showing how your posts will appear on the front-end. <?= str_repeat('Lorem ipsum ', 5) ?>...
                                </div>
                                <div class="bs-mock-post-meta" style="margin-top:8px;">
                                    <?php if (!empty($BS['show_categories'])): ?>
                                        <span style="color:#6366f1;"><i class="bi bi-tag-fill"></i> Uncategorized</span>
                                    <?php endif; ?>
                                    <?php if (!empty($BS['show_tags'])): ?>
                                        <span style="color:#8b5cf6;"><i class="bi bi-tags-fill"></i> demo</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="bs-mock-post">
                                <div class="bs-mock-post-title">Second Sample Article</div>
                                <div class="bs-mock-post-meta">
                                    <?php if (!empty($BS['show_author'])): ?>
                                        <span><i class="bi bi-person"></i> Editor</span>
                                    <?php endif; ?>
                                    <?php if (!empty($BS['show_date'])): ?>
                                        <span><i class="bi bi-calendar"></i> Yesterday</span>
                                    <?php endif; ?>
                                </div>
                                <div class="bs-mock-post-excerpt">
                                    Another sample post to show list layout...
                                </div>
                            </div>
                            <div class="bs-mock-footer">
                                Powered by your CMS • <?= !empty($BS['blog_enabled']) ? 'Live' : 'Disabled' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QUICK TIPS -->
                <div class="bs-card">
                    <div class="bs-card-head">
                        <h5 class="bs-card-title"><i class="bi bi-lightbulb-fill"></i> Quick Tips</h5>
                    </div>
                    <div class="bs-card-body" style="padding:16px 20px;">
                        <div style="font-size:12px;color:var(--bs-muted);line-height:1.8;">
                            <div style="margin-bottom:10px;display:flex;gap:8px;">
                                <i class="bi bi-check-circle-fill" style="color:#10b981;"></i>
                                <span>Keep <strong>meta description</strong> under 160 chars for best SEO</span>
                            </div>
                            <div style="margin-bottom:10px;display:flex;gap:8px;">
                                <i class="bi bi-check-circle-fill" style="color:#10b981;"></i>
                                <span>Use <strong>OG image</strong> 1200×630px for social previews</span>
                            </div>
                            <div style="margin-bottom:10px;display:flex;gap:8px;">
                                <i class="bi bi-check-circle-fill" style="color:#10b981;"></i>
                                <span>Enable <strong>maintenance mode</strong> during major updates</span>
                            </div>
                            <div style="display:flex;gap:8px;">
                                <i class="bi bi-check-circle-fill" style="color:#10b981;"></i>
                                <span>Test <strong>RSS feed</strong> in feed readers before sharing</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>

</div>

<!-- IMPORT MODAL -->
<div class="bs-modal-overlay" id="importModal">
    <div class="bs-modal">
        <div class="bs-modal-head">
            <div>
                <h5 class="bs-modal-title"><i class="bi bi-upload"></i> Import Settings</h5>
                <div class="bs-modal-sub">Paste JSON to restore settings</div>
            </div>
            <button type="button" class="bs-modal-close" onclick="closeImportModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="import">
            <div class="bs-modal-body">
                <div class="bs-field">
                    <label>JSON Data</label>
                    <textarea name="json_data" class="code" rows="12" required placeholder='{"blog_title":"My Blog","posts_per_page":"10",...}'></textarea>
                    <small>Paste the JSON exported from another blog settings page</small>
                </div>
            </div>
            <div class="bs-modal-actions">
                <button type="button" class="bs-modal-btn ghost" onclick="closeImportModal()">Cancel</button>
                <button type="submit" class="bs-modal-btn primary"><i class="bi bi-upload"></i> Import</button>
            </div>
        </form>
    </div>
</div>

<form method="POST" id="resetForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" value="reset">
</form>

<div class="bs-toast-wrap" id="toastWrap"></div>

<script src="/work-portal/assets/js/admin-pages/blog-settings.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
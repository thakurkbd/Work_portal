<?php
/**
 * Admin — Footer Settings
 * Manage footer content, links, social, colors, etc.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-SETUP
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `footer_settings` (
            `setting_key`   VARCHAR(80) PRIMARY KEY,
            `setting_value` TEXT,
            `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $defaults = [
        // Brand
        'brand_icon'        => 'bi-kanban-fill',
        'brand_name'        => 'Work Portal',
        'brand_tagline'     => "Building tomorrow's technology today. Join us in creating innovative solutions that matter.",
        'brand_show_logo'   => '1',

        // Colors
        'footer_bg'         => '#0f1a2e',
        'footer_bg_gradient' => '1',
        'footer_gradient_from' => '#0f1a2e',
        'footer_gradient_to'   => '#1B365D',
        'footer_text'       => '#94a3b8',
        'footer_heading'    => '#ffffff',
        'footer_accent'     => '#60a5fa',
        'footer_divider'    => '1',
        'footer_bottom_bg'  => '#0a1325',

        // Social
        'social_show'       => '1',
        'social_linkedin'   => '#',
        'social_twitter'    => '#',
        'social_facebook'   => '#',
        'social_instagram'  => '#',
        'social_youtube'    => '',
        'social_github'     => '',

        // Newsletter
        'newsletter_show'   => '1',
        'newsletter_title'  => 'Stay Updated',
        'newsletter_sub'    => 'Get job alerts & news delivered to your inbox',
        'newsletter_placeholder' => 'Enter your email',
        'newsletter_btn'    => 'Subscribe',

        // Contact
        'contact_title'     => 'Contact',
        'contact_email'     => 'careers@workportal.local',
        'contact_phone'     => '+91 98765 43210',
        'contact_address'   => 'Mumbai, India',

        // Bottom
        'copyright_text'    => 'All rights reserved.',
        'show_attribution'  => '0',
        'attribution_text'  => 'Crafted with ❤️ by Work Portal Team',
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO footer_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);

    // Ensure columns table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `footer_links` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `column_key` VARCHAR(40) NOT NULL,
            `label` VARCHAR(120) NOT NULL,
            `url` VARCHAR(255) NOT NULL,
            `icon` VARCHAR(60) NULL,
            `open_new_tab` TINYINT(1) DEFAULT 0,
            `sort_order` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Ensure footer_columns table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `footer_columns` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `column_key` VARCHAR(40) NOT NULL UNIQUE,
            `column_title` VARCHAR(120) NOT NULL,
            `column_type` VARCHAR(30) DEFAULT 'links',
            `sort_order` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Seed columns
    $cols = [
        ['quick-links', 'Quick Links', 'links', 1],
        ['candidates',  'For Candidates', 'links', 2],
        ['contact',     'Contact', 'contact', 3],
    ];
    $stmt = $pdo->prepare("INSERT IGNORE INTO footer_columns (column_key, column_title, column_type, sort_order) VALUES (?, ?, ?, ?)");
    foreach ($cols as $c) $stmt->execute($c);

    // Seed links (only if empty)
    $count = (int)$pdo->query("SELECT COUNT(*) FROM footer_links")->fetchColumn();
    if ($count === 0) {
        $links = [
            ['quick-links', 'Home',           'index.php',              null, 1],
            ['quick-links', 'About Us',       'about.php',              null, 2],
            ['quick-links', 'Careers',        'careers.php',            null, 3],
            ['quick-links', 'Blog',           'blog.php',               null, 4],
            ['quick-links', 'Testimonials',   'testimonials.php',       null, 5],
            ['quick-links', 'Contact',        'contact.php',            null, 6],
            ['candidates',  'Browse Jobs',    'careers.php',            null, 1],
            ['candidates',  'Track Application', 'track-application.php', null, 2],
            ['candidates',  'Employee Login', '/work-portal/admin/login.php', null, 3],
            ['candidates',  'FAQ',            'faq.php',                null, 4],
        ];
        $ins = $pdo->prepare("INSERT INTO footer_links (column_key, label, url, icon, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($links as $l) $ins->execute($l);
    }
} catch (Exception $e) {}

$success = '';
$error   = '';
$tab     = $_GET['tab'] ?? 'brand';

// ============================================================
// HANDLERS
// ============================================================
// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO footer_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        // Unchecked toggles
        foreach (['footer_bg_gradient','footer_divider','brand_show_logo','social_show','newsletter_show','show_attribution'] as $t) {
            if (!isset($_POST['settings'][$t])) $stmt->execute([$t, '0']);
        }
        $pdo->commit();
        $success = 'Footer settings saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Save failed: ' . $e->getMessage();
    }
    $tab = $_POST['__tab'] ?? $tab;
}

// Save link
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_link') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'column_key'   => trim($_POST['column_key'] ?? ''),
        'label'        => trim($_POST['label'] ?? ''),
        'url'          => trim($_POST['url'] ?? ''),
        'icon'         => trim($_POST['icon'] ?? '') ?: null,
        'open_new_tab' => isset($_POST['open_new_tab']) ? 1 : 0,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($d['label'] === '' || $d['url'] === '' || $d['column_key'] === '') {
        $error = 'Label, URL and Column are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE footer_links SET column_key=?, label=?, url=?, icon=?, open_new_tab=?, sort_order=?, is_active=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Link updated';
            } else {
                $pdo->prepare("INSERT INTO footer_links (column_key, label, url, icon, open_new_tab, sort_order, is_active) VALUES (?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $success = 'Link added';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
    $tab = 'links';
}

// Delete link
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_link') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM footer_links WHERE id = ?")->execute([(int)$_POST['id']]);
    $success = 'Link deleted';
    $tab = 'links';
}

// Save column
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_column') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'column_title' => trim($_POST['column_title'] ?? ''),
        'column_type'  => trim($_POST['column_type'] ?? 'links'),
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];
    try {
        if ($id) {
            $pdo->prepare("UPDATE footer_columns SET column_title=?, column_type=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([...array_values($d), $id]);
            $success = 'Column updated';
        } else {
            $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['column_key'] ?? '')));
            $pdo->prepare("INSERT INTO footer_columns (column_key, column_title, column_type, sort_order, is_active) VALUES (?,?,?,?,?)")
                ->execute([$key, $d['column_title'], $d['column_type'], $d['sort_order'], $d['is_active']]);
            $success = 'Column added';
        }
    } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    $tab = 'columns';
}

// Delete column
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_column') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT column_key FROM footer_columns WHERE id = ?");
    $stmt->execute([$id]);
    $key = $stmt->fetchColumn();
    if ($key) {
        $pdo->prepare("DELETE FROM footer_columns WHERE id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM footer_links WHERE column_key = ?")->execute([$key]);
        $success = 'Column deleted';
    }
    $tab = 'columns';
}

// ============================================================
// FETCH
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM footer_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$columns = [];
try {
    $columns = $pdo->query("SELECT * FROM footer_columns ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$links = [];
try {
    $links = $pdo->query("SELECT * FROM footer_links ORDER BY column_key, sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$editLink = null;
if (!empty($_GET['edit_link'])) {
    $stmt = $pdo->prepare("SELECT * FROM footer_links WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_link']]);
    $editLink = $stmt->fetch(PDO::FETCH_ASSOC);
    $tab = 'links';
}

$editColumn = null;
if (!empty($_GET['edit_column'])) {
    $stmt = $pdo->prepare("SELECT * FROM footer_columns WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_column']]);
    $editColumn = $stmt->fetch(PDO::FETCH_ASSOC);
    $tab = 'columns';
}

$iconOptions = [
    'bi-house','bi-info-circle','bi-briefcase','bi-journal-richtext','bi-chat-quote',
    'bi-question-circle','bi-envelope','bi-telephone','bi-people','bi-gear',
    'bi-linkedin','bi-twitter-x','bi-facebook','bi-instagram','bi-youtube','bi-github',
    'bi-geo-alt','bi-person-badge','bi-shield-check','bi-file-text',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/footer-settings.css">

<div class="fs-page">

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

    <!-- HERO -->
    <div class="fs-hero">
        <div class="fs-hero-inner">
            <div>
                <h1>🦶 Footer Settings</h1>
                <p>Manage footer content, links, columns, colors — everything</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/work-portal/public/index.php" target="_blank" class="fs-hero-btn primary">
                    <i class="bi bi-eye"></i> Preview Site
                </a>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="fs-tabs">
        <a href="?tab=brand" class="fs-tab <?= $tab==='brand'?'active':'' ?>">
            <i class="bi bi-palette-fill"></i> Brand
        </a>
        <a href="?tab=columns" class="fs-tab <?= $tab==='columns'?'active':'' ?>">
            <i class="bi bi-layout-three-columns"></i> Columns
            <span class="count"><?= count($columns) ?></span>
        </a>
        <a href="?tab=links" class="fs-tab <?= $tab==='links'?'active':'' ?>">
            <i class="bi bi-link-45deg"></i> Links
            <span class="count"><?= count($links) ?></span>
        </a>
        <a href="?tab=social" class="fs-tab <?= $tab==='social'?'active':'' ?>">
            <i class="bi bi-share-fill"></i> Social
        </a>
        <a href="?tab=newsletter" class="fs-tab <?= $tab==='newsletter'?'active':'' ?>">
            <i class="bi bi-envelope-paper-fill"></i> Newsletter
        </a>
        <a href="?tab=bottom" class="fs-tab <?= $tab==='bottom'?'active':'' ?>">
            <i class="bi bi-layout-text-window-reverse"></i> Bottom Bar
        </a>
    </div>

    <?php if ($tab === 'brand'): ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="__tab" value="brand">

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-briefcase-fill"></i> Brand</h5></div>

            <div class="fs-grid-2">
                <div class="fs-fg">
                    <label>Brand Name</label>
                    <input type="text" name="settings[brand_name]" value="<?= htmlspecialchars($s('brand_name', 'Work Portal')) ?>">
                </div>
                <div class="fs-fg">
                    <label>Brand Icon (Bootstrap Icons)</label>
                    <input type="text" name="settings[brand_icon]" value="<?= htmlspecialchars($s('brand_icon', 'bi-kanban-fill')) ?>">
                </div>
            </div>

            <div class="fs-fg">
                <label>Tagline / Description</label>
                <textarea name="settings[brand_tagline]"><?= htmlspecialchars($s('brand_tagline')) ?></textarea>
            </div>

            <label class="fs-toggle">
                <input type="checkbox" name="settings[brand_show_logo]" value="1" <?= $s('brand_show_logo', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Show Brand Icon</span>
            </label>
        </div>

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-palette2"></i> Colors</h5></div>

            <label class="fs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[footer_bg_gradient]" value="1" <?= $s('footer_bg_gradient', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Use Gradient Background</span>
            </label>

            <div class="fs-grid-3">
                <div class="fs-fg">
                    <label>Background From</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_gradient_from', '#0f1a2e')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_gradient_from]" value="<?= htmlspecialchars($s('footer_gradient_from', '#0f1a2e')) ?>">
                    </div>
                </div>
                <div class="fs-fg">
                    <label>Background To</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_gradient_to', '#1B365D')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_gradient_to]" value="<?= htmlspecialchars($s('footer_gradient_to', '#1B365D')) ?>">
                    </div>
                </div>
                <div class="fs-fg">
                    <label>Plain Background</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_bg', '#0f1a2e')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_bg]" value="<?= htmlspecialchars($s('footer_bg', '#0f1a2e')) ?>">
                    </div>
                </div>
                <div class="fs-fg">
                    <label>Text Color</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_text', '#94a3b8')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_text]" value="<?= htmlspecialchars($s('footer_text', '#94a3b8')) ?>">
                    </div>
                </div>
                <div class="fs-fg">
                    <label>Heading Color</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_heading', '#ffffff')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_heading]" value="<?= htmlspecialchars($s('footer_heading', '#ffffff')) ?>">
                    </div>
                </div>
                <div class="fs-fg">
                    <label>Accent Color</label>
                    <div class="fs-color-input">
                        <input type="color" value="<?= htmlspecialchars($s('footer_accent', '#60a5fa')) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="settings[footer_accent]" value="<?= htmlspecialchars($s('footer_accent', '#60a5fa')) ?>">
                    </div>
                </div>
            </div>

            <label class="fs-toggle">
                <input type="checkbox" name="settings[footer_divider]" value="1" <?= $s('footer_divider', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Show Divider Lines</span>
            </label>
        </div>

        <div class="fs-save-bar">
            <button type="submit" class="fs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Brand & Colors
            </button>
        </div>
    </form>

    <?php elseif ($tab === 'social'): ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="__tab" value="social">

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-share-fill"></i> Social Links</h5></div>

            <label class="fs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[social_show]" value="1" <?= $s('social_show', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Show Social Icons</span>
            </label>

            <div class="fs-grid-2">
                <div class="fs-fg">
                    <label><i class="bi bi-linkedin"></i> LinkedIn URL</label>
                    <input type="text" name="settings[social_linkedin]" value="<?= htmlspecialchars($s('social_linkedin')) ?>" placeholder="https://linkedin.com/company/...">
                </div>
                <div class="fs-fg">
                    <label><i class="bi bi-twitter-x"></i> Twitter / X URL</label>
                    <input type="text" name="settings[social_twitter]" value="<?= htmlspecialchars($s('social_twitter')) ?>" placeholder="https://x.com/...">
                </div>
                <div class="fs-fg">
                    <label><i class="bi bi-facebook"></i> Facebook URL</label>
                    <input type="text" name="settings[social_facebook]" value="<?= htmlspecialchars($s('social_facebook')) ?>" placeholder="https://facebook.com/...">
                </div>
                <div class="fs-fg">
                    <label><i class="bi bi-instagram"></i> Instagram URL</label>
                    <input type="text" name="settings[social_instagram]" value="<?= htmlspecialchars($s('social_instagram')) ?>" placeholder="https://instagram.com/...">
                </div>
                <div class="fs-fg">
                    <label><i class="bi bi-youtube"></i> YouTube URL (optional)</label>
                    <input type="text" name="settings[social_youtube]" value="<?= htmlspecialchars($s('social_youtube')) ?>" placeholder="https://youtube.com/...">
                </div>
                <div class="fs-fg">
                    <label><i class="bi bi-github"></i> GitHub URL (optional)</label>
                    <input type="text" name="settings[social_github]" value="<?= htmlspecialchars($s('social_github')) ?>" placeholder="https://github.com/...">
                </div>
            </div>
            <small style="color:#94a3b8;font-size:12px;display:block;margin-top:8px;">
                <i class="bi bi-info-circle"></i> Leave blank to hide that social icon
            </small>
        </div>

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-telephone-fill"></i> Contact Info (Column)</h5></div>
            <div class="fs-fg">
                <label>Contact Column Title</label>
                <input type="text" name="settings[contact_title]" value="<?= htmlspecialchars($s('contact_title', 'Contact')) ?>">
            </div>
            <div class="fs-grid-2">
                <div class="fs-fg">
                    <label>Email</label>
                    <input type="text" name="settings[contact_email]" value="<?= htmlspecialchars($s('contact_email')) ?>">
                </div>
                <div class="fs-fg">
                    <label>Phone</label>
                    <input type="text" name="settings[contact_phone]" value="<?= htmlspecialchars($s('contact_phone')) ?>">
                </div>
            </div>
            <div class="fs-fg">
                <label>Address</label>
                <input type="text" name="settings[contact_address]" value="<?= htmlspecialchars($s('contact_address')) ?>">
            </div>
        </div>

        <div class="fs-save-bar">
            <button type="submit" class="fs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Social & Contact
            </button>
        </div>
    </form>

    <?php elseif ($tab === 'newsletter'): ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="__tab" value="newsletter">

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-envelope-paper-fill"></i> Newsletter Block</h5></div>

            <label class="fs-toggle" style="margin-bottom: 16px;">
                <input type="checkbox" name="settings[newsletter_show]" value="1" <?= $s('newsletter_show', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Show Newsletter Section</span>
            </label>

            <div class="fs-fg">
                <label>Title</label>
                <input type="text" name="settings[newsletter_title]" value="<?= htmlspecialchars($s('newsletter_title', 'Stay Updated')) ?>">
            </div>
            <div class="fs-fg">
                <label>Subtitle</label>
                <input type="text" name="settings[newsletter_sub]" value="<?= htmlspecialchars($s('newsletter_sub')) ?>">
            </div>
            <div class="fs-grid-2">
                <div class="fs-fg">
                    <label>Input Placeholder</label>
                    <input type="text" name="settings[newsletter_placeholder]" value="<?= htmlspecialchars($s('newsletter_placeholder', 'Enter your email')) ?>">
                </div>
                <div class="fs-fg">
                    <label>Button Text</label>
                    <input type="text" name="settings[newsletter_btn]" value="<?= htmlspecialchars($s('newsletter_btn', 'Subscribe')) ?>">
                </div>
            </div>
        </div>

        <div class="fs-save-bar">
            <button type="submit" class="fs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Newsletter
            </button>
        </div>
    </form>

    <?php elseif ($tab === 'bottom'): ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="__tab" value="bottom">

        <div class="fs-card">
            <div class="fs-card-head"><h5 class="fs-card-title"><i class="bi bi-layout-text-window-reverse"></i> Bottom Bar</h5></div>

            <div class="fs-fg">
                <label>Copyright Text (year auto-added)</label>
                <input type="text" name="settings[copyright_text]" value="<?= htmlspecialchars($s('copyright_text', 'All rights reserved.')) ?>">
                <small>Output: © <?= date('Y') ?> Work Portal. All rights reserved.</small>
            </div>

            <div class="fs-fg">
                <label>Bottom Bar Background</label>
                <div class="fs-color-input">
                    <input type="color" value="<?= htmlspecialchars($s('footer_bottom_bg', '#0a1325')) ?>" oninput="this.nextElementSibling.value=this.value">
                    <input type="text" name="settings[footer_bottom_bg]" value="<?= htmlspecialchars($s('footer_bottom_bg', '#0a1325')) ?>">
                </div>
            </div>

            <label class="fs-toggle">
                <input type="checkbox" name="settings[show_attribution]" value="1" <?= $s('show_attribution', '0') === '1' ? 'checked' : '' ?>>
                <span class="fs-toggle-track"></span>
                <span class="fs-toggle-label">Show Attribution Line</span>
            </label>

            <div class="fs-fg">
                <label>Attribution Text</label>
                <input type="text" name="settings[attribution_text]" value="<?= htmlspecialchars($s('attribution_text', 'Crafted with ❤️ by Work Portal Team')) ?>">
            </div>
        </div>

        <div class="fs-save-bar">
            <button type="submit" class="fs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Bottom Bar
            </button>
        </div>
    </form>

    <?php elseif ($tab === 'columns'): ?>

    <div class="fs-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

        <!-- Add/Edit Column -->
        <div class="fs-card" style="position: sticky; top: 80px;">
            <div class="fs-card-head">
                <h5 class="fs-card-title">
                    <i class="bi <?= $editColumn ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editColumn ? 'Edit Column' : 'Add Column' ?>
                </h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_column">
                <input type="hidden" name="id" value="<?= (int)($editColumn['id'] ?? 0) ?>">

                <?php if (!$editColumn): ?>
                    <div class="fs-fg">
                        <label>Column Key *</label>
                        <input type="text" name="column_key" required placeholder="e.g. resources"
                               value=""
                               oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '_')">
                        <small>Lowercase, no spaces (used internally)</small>
                    </div>
                <?php else: ?>
                    <div class="fs-fg">
                        <label>Column Key</label>
                        <input type="text" value="<?= htmlspecialchars($editColumn['column_key']) ?>" disabled>
                    </div>
                <?php endif; ?>

                <div class="fs-fg">
                    <label>Column Title *</label>
                    <input type="text" name="column_title" required value="<?= htmlspecialchars($editColumn['column_title'] ?? '') ?>" placeholder="e.g. Resources">
                </div>

                <div class="fs-fg">
                    <label>Type</label>
                    <select name="column_type">
                        <option value="links"   <?= ($editColumn['column_type'] ?? '') === 'links' ? 'selected' : '' ?>>Links</option>
                        <option value="contact" <?= ($editColumn['column_type'] ?? '') === 'contact' ? 'selected' : '' ?>>Contact Info</option>
                        <option value="text"    <?= ($editColumn['column_type'] ?? '') === 'text' ? 'selected' : '' ?>>Text Only</option>
                    </select>
                </div>

                <div class="fs-fg">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?= (int)($editColumn['sort_order'] ?? 0) ?>">
                </div>

                <label class="fs-toggle">
                    <input type="checkbox" name="is_active" value="1" <?= ($editColumn['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span class="fs-toggle-track"></span>
                    <span class="fs-toggle-label">Active</span>
                </label>

                <button type="submit" class="fs-btn primary" style="width: 100%; justify-content: center; margin-top: 8px;">
                    <i class="bi bi-check-lg"></i> <?= $editColumn ? 'Update' : 'Add Column' ?>
                </button>
                <?php if ($editColumn): ?>
                    <a href="?tab=columns" class="fs-btn" style="width: 100%; justify-content: center; margin-top: 8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Column List -->
        <div class="fs-card">
            <div class="fs-card-head">
                <h5 class="fs-card-title"><i class="bi bi-layout-three-columns"></i> Footer Columns</h5>
            </div>

            <?php if (empty($columns)): ?>
                <div class="fs-empty"><i class="bi bi-layout-three-columns"></i><p>No columns yet</p></div>
            <?php else: ?>
                <table class="fs-table">
                    <thead>
                        <tr><th>Title</th><th>Key</th><th>Type</th><th>Order</th><th>Status</th><th style="text-align:right;">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($columns as $c): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($c['column_title']) ?></strong></td>
                            <td><code style="font-size:11px;background:#f1f5f9;padding:2px 8px;border-radius:5px;"><?= htmlspecialchars($c['column_key']) ?></code></td>
                            <td><?= ucfirst($c['column_type']) ?></td>
                            <td><?= (int)$c['sort_order'] ?></td>
                            <td>
                                <span class="fs-badge <?= $c['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <a href="?edit_column=<?= (int)$c['id'] ?>" class="fs-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this column and all its links?');">
                                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_column">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button class="fs-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($tab === 'links'): ?>

    <div class="fs-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

        <!-- Add/Edit Link -->
        <div class="fs-card" style="position: sticky; top: 80px;">
            <div class="fs-card-head">
                <h5 class="fs-card-title">
                    <i class="bi <?= $editLink ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editLink ? 'Edit Link' : 'Add Link' ?>
                </h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_link">
                <input type="hidden" name="id" value="<?= (int)($editLink['id'] ?? 0) ?>">

                <div class="fs-fg">
                    <label>Column *</label>
                    <select name="column_key" required>
                        <option value="">Select column...</option>
                        <?php foreach ($columns as $c): ?>
                            <option value="<?= htmlspecialchars($c['column_key']) ?>" <?= ($editLink['column_key'] ?? '') === $c['column_key'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['column_title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fs-fg">
                    <label>Label *</label>
                    <input type="text" name="label" required value="<?= htmlspecialchars($editLink['label'] ?? '') ?>" placeholder="e.g. About Us">
                </div>

                <div class="fs-fg">
                    <label>URL *</label>
                    <input type="text" name="url" required value="<?= htmlspecialchars($editLink['url'] ?? '') ?>" placeholder="e.g. about.php">
                </div>

                <div class="fs-fg">
                    <label>Icon (optional)</label>
                    <div class="fs-icon-picker">
                        <label class="fs-icon-pick" title="No icon">
                            <input type="radio" name="icon" value="" <?= empty($editLink['icon']) ? 'checked' : '' ?>>
                            <span style="color:#94a3b8;">—</span>
                        </label>
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="fs-icon-pick" title="<?= $ic ?>">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editLink['icon'] ?? '') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="fs-fg">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?= (int)($editLink['sort_order'] ?? 0) ?>">
                </div>

                <label class="fs-toggle">
                    <input type="checkbox" name="open_new_tab" value="1" <?= ($editLink['open_new_tab'] ?? 0) ? 'checked' : '' ?>>
                    <span class="fs-toggle-track"></span>
                    <span class="fs-toggle-label">Open in new tab</span>
                </label>

                <label class="fs-toggle">
                    <input type="checkbox" name="is_active" value="1" <?= ($editLink['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span class="fs-toggle-track"></span>
                    <span class="fs-toggle-label">Active</span>
                </label>

                <button type="submit" class="fs-btn primary" style="width: 100%; justify-content: center; margin-top: 8px;">
                    <i class="bi bi-check-lg"></i> <?= $editLink ? 'Update Link' : 'Add Link' ?>
                </button>
                <?php if ($editLink): ?>
                    <a href="?tab=links" class="fs-btn" style="width: 100%; justify-content: center; margin-top: 8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Link List -->
        <div class="fs-card">
            <div class="fs-card-head">
                <h5 class="fs-card-title"><i class="bi bi-link-45deg"></i> Footer Links (<?= count($links) ?>)</h5>
            </div>

            <?php if (empty($links)): ?>
                <div class="fs-empty"><i class="bi bi-link-45deg"></i><p>No links yet</p></div>
            <?php else: ?>
                <table class="fs-table">
                    <thead>
                        <tr><th>Label</th><th>URL</th><th>Column</th><th>Order</th><th>Status</th><th style="text-align:right;">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($links as $l): ?>
                        <tr>
                            <td>
                                <?php if ($l['icon']): ?><i class="bi <?= htmlspecialchars($l['icon']) ?>" style="color:#2563EB;margin-right:6px;"></i><?php endif; ?>
                                <strong><?= htmlspecialchars($l['label']) ?></strong>
                            </td>
                            <td><code style="font-size:11px;background:#f1f5f9;padding:2px 8px;border-radius:5px;"><?= htmlspecialchars($l['url']) ?></code></td>
                            <td><?= htmlspecialchars($l['column_key']) ?></td>
                            <td><?= (int)$l['sort_order'] ?></td>
                            <td>
                                <span class="fs-badge <?= $l['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $l['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <a href="?edit_link=<?= (int)$l['id'] ?>" class="fs-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_link">
                                    <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                                    <button class="fs-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
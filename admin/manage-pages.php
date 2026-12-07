<?php
/**
 * Admin — Manage System Pages (FINAL)
 * Advanced CMS for About, Privacy, Terms etc.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE: system_pages columns
// ============================================================
function sp_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM system_pages")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);

        $required = [
            'subtitle'       => "ALTER TABLE system_pages ADD COLUMN `subtitle` VARCHAR(255) NULL",
            'hero_icon'      => "ALTER TABLE system_pages ADD COLUMN `hero_icon` VARCHAR(60) DEFAULT 'bi-file-text-fill'",
            'hero_badge'     => "ALTER TABLE system_pages ADD COLUMN `hero_badge` VARCHAR(120) NULL",
            'meta_title'     => "ALTER TABLE system_pages ADD COLUMN `meta_title` VARCHAR(255) NULL",
            'meta_description' => "ALTER TABLE system_pages ADD COLUMN `meta_description` TEXT NULL",
            'meta_keywords'  => "ALTER TABLE system_pages ADD COLUMN `meta_keywords` VARCHAR(255) NULL",
            'is_featured'    => "ALTER TABLE system_pages ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0",
            'show_in_footer' => "ALTER TABLE system_pages ADD COLUMN `show_in_footer` TINYINT(1) DEFAULT 0",
            'show_in_sidebar' => "ALTER TABLE system_pages ADD COLUMN `show_in_sidebar` TINYINT(1) DEFAULT 1",
            'show_toc'       => "ALTER TABLE system_pages ADD COLUMN `show_toc` TINYINT(1) DEFAULT 1",
            'views_count'    => "ALTER TABLE system_pages ADD COLUMN `views_count` INT DEFAULT 0",
            'sort_order'     => "ALTER TABLE system_pages ADD COLUMN `sort_order` INT DEFAULT 0",
            'updated_at'     => "ALTER TABLE system_pages ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
sp_ensure_columns($pdo);

// Seed default pages if empty
try {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM system_pages")->fetchColumn();
    if ($count === 0) {
        $defaults = [
            ['privacy', 'Privacy Policy', 'How we protect your data', 'Your privacy matters to us. This policy outlines how we collect, use, and protect your information.', '<h2>1. Information We Collect</h2><p>We collect information you provide directly to us, such as when you create an account, update your profile, or contact us for support.</p><h2>2. How We Use Your Information</h2><p>We use the information we collect to provide, maintain, and improve our services, communicate with you, and ensure the security of our platform.</p><h2>3. Data Security</h2><p>We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, or destruction.</p><h2>4. Your Rights</h2><p>You have the right to access, update, or delete your personal information at any time. Contact us to exercise these rights.</p>', 'bi-shield-check', 'Privacy', 1],
            ['terms', 'Terms & Conditions', 'Rules for using our platform', 'Please read these terms carefully before using our services.', '<h2>1. Acceptance of Terms</h2><p>By accessing and using our services, you agree to be bound by these Terms and Conditions.</p><h2>2. User Responsibilities</h2><p>You are responsible for maintaining the confidentiality of your account and for all activities that occur under your account.</p><h2>3. Prohibited Activities</h2><p>You may not use our services for any illegal or unauthorized purpose, or in any way that could damage or impair the service.</p><h2>4. Termination</h2><p>We reserve the right to terminate or suspend your account at any time for violation of these terms.</p>', 'bi-file-earmark-text-fill', 'Legal', 2],
            ['refund', 'Refund Policy', 'Our refund guidelines', 'We want you to be completely satisfied with our services.', '<h2>Refund Eligibility</h2><p>Refunds are available within 30 days of purchase under certain conditions.</p><h2>How to Request a Refund</h2><p>Contact our support team with your order details and reason for the request.</p>', 'bi-arrow-counterclockwise', 'Legal', 3],
        ];
        $ins = $pdo->prepare("INSERT INTO system_pages (slug, title, subtitle, meta_description, content, hero_icon, category, sort_order, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        foreach ($defaults as $d) $ins->execute($d);
    }
} catch (Exception $e) {}

$success = ''; $error = '';
$editPage = null;

// ============================================================
// HANDLERS
// ============================================================
// Save page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'slug'             => preg_replace('/[^a-z0-9-]/', '-', strtolower(trim($_POST['slug'] ?? ''))),
        'title'            => trim($_POST['title'] ?? ''),
        'subtitle'         => trim($_POST['subtitle'] ?? ''),
        'hero_badge'       => trim($_POST['hero_badge'] ?? ''),
        'hero_icon'        => trim($_POST['hero_icon'] ?? 'bi-file-text-fill'),
        'content'          => $_POST['content'] ?? '',
        'meta_title'       => trim($_POST['meta_title'] ?? ''),
        'meta_description' => trim($_POST['meta_description'] ?? ''),
        'meta_keywords'    => trim($_POST['meta_keywords'] ?? ''),
        'category'         => trim($_POST['category'] ?? 'General'),
        'is_published'     => isset($_POST['is_published']) ? 1 : 0,
        'is_featured'      => isset($_POST['is_featured']) ? 1 : 0,
        'show_in_footer'   => isset($_POST['show_in_footer']) ? 1 : 0,
        'show_in_sidebar'  => isset($_POST['show_in_sidebar']) ? 1 : 0,
        'show_toc'         => isset($_POST['show_toc']) ? 1 : 0,
        'sort_order'       => (int)($_POST['sort_order'] ?? 0),
    ];
    if ($d['title'] === '' || $d['slug'] === '') {
        $error = 'Title and slug are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE system_pages SET slug=?, title=?, subtitle=?, hero_badge=?, hero_icon=?, content=?, meta_title=?, meta_description=?, meta_keywords=?, category=?, is_published=?, is_featured=?, show_in_footer=?, show_in_sidebar=?, show_toc=?, sort_order=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Page updated';
            } else {
                $pdo->prepare("INSERT INTO system_pages (slug, title, subtitle, hero_badge, hero_icon, content, meta_title, meta_description, meta_keywords, category, is_published, is_featured, show_in_footer, show_in_sidebar, show_toc, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $success = 'Page created';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->prepare("DELETE FROM system_pages WHERE id = ?")->execute([(int)$_POST['id']]);
        $success = 'Page deleted';
    } catch (Exception $e) { $error = 'Delete failed'; }
}

// Toggle published
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_published') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $cur = $pdo->prepare("SELECT is_published FROM system_pages WHERE id = ?");
        $cur->execute([(int)$_POST['id']]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE system_pages SET is_published = ? WHERE id = ?")->execute([$c ? 0 : 1, (int)$_POST['id']]);
        $success = $c ? 'Unpublished' : 'Published';
    } catch (Exception $e) { $error = 'Failed'; }
}

// ============================================================
// FETCH
// ============================================================
$pages = [];
try {
    $pages = $pdo->query("SELECT * FROM system_pages ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM system_pages WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editPage = $stmt->fetch(PDO::FETCH_ASSOC);
}

$stats = ['total' => count($pages), 'published' => 0, 'draft' => 0, 'footer' => 0];
foreach ($pages as $p) {
    if ($p['is_published']) $stats['published']++; else $stats['draft']++;
    if (!empty($p['show_in_footer'])) $stats['footer']++;
}

$iconOptions = [
    'bi-file-text-fill','bi-shield-check','bi-file-earmark-text-fill','bi-info-circle-fill',
    'bi-question-circle-fill','bi-lock-fill','bi-briefcase-fill','bi-people-fill',
    'bi-gear-fill','bi-star-fill','bi-heart-fill','bi-flag-fill','bi-award-fill',
    'bi-patch-check-fill','bi-journal-text','bi-book-fill','bi-arrow-counterclockwise',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-pages.css">

<div class="mp-page">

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

    <div class="mp-hero">
        <div class="mp-hero-inner">
            <div>
                <h1>📄 Manage Pages</h1>
                <p>Create and manage static pages (About, Privacy, Terms etc.)</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="?edit=new#editor" class="mp-hero-btn">
                    <i class="bi bi-plus-lg"></i> New Page
                </a>
            </div>
        </div>
    </div>

    <div class="mp-stats">
        <div class="mp-stat">
            <div class="mp-stat-icon" style="background: #eff6ff; color: #2563EB;"><i class="bi bi-file-text-fill"></i></div>
            <div><div class="mp-stat-value"><?= $stats['total'] ?></div><div class="mp-stat-label">Total</div></div>
        </div>
        <div class="mp-stat">
            <div class="mp-stat-icon" style="background: #d1fae5; color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="mp-stat-value"><?= $stats['published'] ?></div><div class="mp-stat-label">Published</div></div>
        </div>
        <div class="mp-stat">
            <div class="mp-stat-icon" style="background: #f1f5f9; color: #64748b;"><i class="bi bi-file-earmark"></i></div>
            <div><div class="mp-stat-value"><?= $stats['draft'] ?></div><div class="mp-stat-label">Draft</div></div>
        </div>
        <div class="mp-stat">
            <div class="mp-stat-icon" style="background: #dbeafe; color: #1e40af;"><i class="bi bi-link-45deg"></i></div>
            <div><div class="mp-stat-value"><?= $stats['footer'] ?></div><div class="mp-stat-label">In Footer</div></div>
        </div>
    </div>

    <div class="mp-layout" id="editor">

        <!-- ============ EDITOR ============ -->
        <div class="mp-card" style="position: sticky; top: 80px; max-height: calc(100vh - 100px); overflow-y: auto;">
            <div class="mp-card-head">
                <h5 class="mp-card-title">
                    <i class="bi <?= $editPage ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editPage ? 'Edit Page' : 'Create New Page' ?>
                </h5>
                <?php if ($editPage): ?>
                    <a href="manage-pages.php" class="mp-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editPage['id'] ?? 0) ?>">

                <div class="mp-grid-2">
                    <div class="mp-fg">
                        <label>Title *</label>
                        <input type="text" name="title" required value="<?= htmlspecialchars($editPage['title'] ?? '') ?>" placeholder="Privacy Policy">
                    </div>
                    <div class="mp-fg">
                        <label>Slug *</label>
                        <input type="text" name="slug" required value="<?= htmlspecialchars($editPage['slug'] ?? '') ?>" placeholder="privacy" oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9-]/g,'-')">
                    </div>
                </div>

                <div class="mp-fg">
                    <label>Subtitle / Short Description</label>
                    <input type="text" name="subtitle" value="<?= htmlspecialchars($editPage['subtitle'] ?? '') ?>" placeholder="Brief description for hero section">
                </div>

                <div class="mp-grid-2">
                    <div class="mp-fg">
                        <label>Category</label>
                        <input type="text" name="category" value="<?= htmlspecialchars($editPage['category'] ?? 'General') ?>">
                    </div>
                    <div class="mp-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editPage['sort_order'] ?? 0) ?>">
                    </div>
                </div>

                <div class="mp-fg">
                    <label>Hero Badge (optional)</label>
                    <input type="text" name="hero_badge" value="<?= htmlspecialchars($editPage['hero_badge'] ?? '') ?>" placeholder="e.g. Legal">
                </div>

                <div class="mp-fg">
                    <label>Hero Icon</label>
                    <div class="mp-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="mp-icon-pick">
                                <input type="radio" name="hero_icon" value="<?= $ic ?>" <?= ($editPage['hero_icon'] ?? 'bi-file-text-fill') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mp-fg">
                    <label>Content (HTML allowed) *</label>
                    <textarea name="content" class="code" required><?= htmlspecialchars($editPage['content'] ?? '') ?></textarea>
                    <small>Use &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;a&gt; etc.</small>
                </div>

                <div class="mp-fg">
                    <label>Meta Title (SEO)</label>
                    <input type="text" name="meta_title" value="<?= htmlspecialchars($editPage['meta_title'] ?? '') ?>">
                </div>

                <div class="mp-fg">
                    <label>Meta Description (SEO)</label>
                    <textarea name="meta_description" style="min-height:60px;"><?= htmlspecialchars($editPage['meta_description'] ?? '') ?></textarea>
                </div>

                <div class="mp-fg">
                    <label>Meta Keywords (SEO)</label>
                    <input type="text" name="meta_keywords" value="<?= htmlspecialchars($editPage['meta_keywords'] ?? '') ?>" placeholder="keyword1, keyword2">
                </div>

                <label class="mp-toggle">
                    <input type="checkbox" name="is_published" value="1" <?= ($editPage['is_published'] ?? 1) ? 'checked' : '' ?>>
                    <span class="mp-toggle-track"></span>
                    <span class="mp-toggle-label">Published</span>
                </label>

                <label class="mp-toggle">
                    <input type="checkbox" name="show_in_footer" value="1" <?= ($editPage['show_in_footer'] ?? 0) ? 'checked' : '' ?>>
                    <span class="mp-toggle-track"></span>
                    <span class="mp-toggle-label">Show in Footer</span>
                </label>

                <label class="mp-toggle">
                    <input type="checkbox" name="show_in_sidebar" value="1" <?= ($editPage['show_in_sidebar'] ?? 1) ? 'checked' : '' ?>>
                    <span class="mp-toggle-track"></span>
                    <span class="mp-toggle-label">Show in Sidebar</span>
                </label>

                <label class="mp-toggle">
                    <input type="checkbox" name="show_toc" value="1" <?= ($editPage['show_toc'] ?? 1) ? 'checked' : '' ?>>
                    <span class="mp-toggle-track"></span>
                    <span class="mp-toggle-label">Show Table of Contents</span>
                </label>

                <label class="mp-toggle">
                    <input type="checkbox" name="is_featured" value="1" <?= ($editPage['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    <span class="mp-toggle-track"></span>
                    <span class="mp-toggle-label">Featured</span>
                </label>

                <button type="submit" class="mp-btn primary" style="width: 100%; justify-content: center; margin-top: 12px; padding: 13px;">
                    <i class="bi bi-check-lg"></i> <?= $editPage ? 'Update Page' : 'Create Page' ?>
                </button>
            </form>
        </div>

        <!-- ============ LIST ============ -->
        <div>
            <?php if (empty($pages)): ?>
                <div class="mp-card mp-empty">
                    <i class="bi bi-file-text"></i>
                    <h3 style="color:#475569;font-size:18px;font-weight:800;">No pages yet</h3>
                    <p>Create your first page from the editor on the left</p>
                </div>
            <?php else: ?>
                <?php foreach ($pages as $p): ?>
                    <div class="mp-page-item <?= !$p['is_published'] ? 'disabled' : '' ?>">
                        <div class="mp-page-icon"><i class="bi <?= htmlspecialchars($p['hero_icon'] ?: 'bi-file-text-fill') ?>"></i></div>
                        <div class="mp-page-info">
                            <div class="mp-page-title">
                                <?= htmlspecialchars($p['title']) ?>
                                <?php if ($p['is_published']): ?>
                                    <span class="mp-badge published">Published</span>
                                <?php else: ?>
                                    <span class="mp-badge draft">Draft</span>
                                <?php endif; ?>
                                <?php if (!empty($p['show_in_footer'])): ?>
                                    <span class="mp-badge footer">Footer</span>
                                <?php endif; ?>
                                <?php if (!empty($p['is_featured'])): ?>
                                    <span class="mp-badge featured"><i class="bi bi-star-fill"></i></span>
                                <?php endif; ?>
                            </div>
                            <div class="mp-page-slug">/page.php?slug=<?= htmlspecialchars($p['slug']) ?></div>
                            <div class="mp-page-meta">
                                <span><i class="bi bi-tag"></i> <?= htmlspecialchars($p['category'] ?? 'General') ?></span>
                                <span><i class="bi bi-eye"></i> <?= number_format((int)($p['views_count'] ?? 0)) ?> views</span>
                                <span><i class="bi bi-clock"></i> <?= !empty($p['updated_at']) ? date('d M Y', strtotime($p['updated_at'])) : '' ?></span>
                            </div>
                        </div>
                        <div class="mp-page-actions">
                            <a href="/work-portal/public/page.php?slug=<?= urlencode($p['slug']) ?>" target="_blank" class="mp-btn sm icon-only" title="Preview"><i class="bi bi-eye"></i></a>
                            <a href="?edit=<?= (int)$p['id'] ?>#editor" class="mp-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                            <button type="button" class="mp-btn sm icon-only" onclick="togglePage(<?= (int)$p['id'] ?>)" title="Toggle Publish"><i class="bi bi-toggle-<?= $p['is_published'] ? 'on' : 'off' ?>"></i></button>
                            <button type="button" class="mp-btn sm icon-only danger" onclick="deletePage(<?= (int)$p['id'] ?>, '<?= htmlspecialchars(addslashes($p['title'])) ?>')" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Hidden Forms -->
<form method="POST" id="toggleForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" value="toggle_published">
    <input type="hidden" name="id" id="toggleId">
</form>

<form method="POST" id="deleteForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="/work-portal/assets/js/admin-pages/manage-pages.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
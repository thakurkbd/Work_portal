<?php
/**
 * Admin — FAQ Page Settings
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `faq_page_settings` (
            `setting_key`   VARCHAR(80) PRIMARY KEY,
            `setting_value` TEXT,
            `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $defaults = [
        'hero_badge'        => 'FAQ',
        'hero_title'        => 'Frequently Asked Questions',
        'hero_subtitle'     => 'Find answers to common questions about jobs, culture, and our hiring process.',

        'search_enabled'    => '1',
        'search_ph'         => 'Search questions...',
        'show_categories'   => '1',
        'expand_first'      => '0',
        'allow_multiple'    => '1',

        'empty_title'       => 'No FAQs yet',
        'empty_desc'        => 'Frequently asked questions will appear here once added.',

        'cta_enabled'       => '1',
        'cta_icon'          => 'bi-chat-dots-fill',
        'cta_title'         => 'Still have questions?',
        'cta_subtitle'      => 'Our team is here to help you.',
        'cta_btn_text'      => 'Contact Us',
        'cta_btn_link'      => 'contact.php',

        'helpful_enabled'   => '1',
        'helpful_yes_text'  => 'Yes, thanks!',
        'helpful_no_text'   => 'Not really',
        'helpful_question'  => 'Was this helpful?',
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO faq_page_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);
} catch (Exception $e) {}

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO faq_page_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        foreach (['search_enabled','show_categories','expand_first','allow_multiple','cta_enabled','helpful_enabled'] as $t) {
            if (!isset($_POST['settings'][$t])) $stmt->execute([$t, '0']);
        }
        $pdo->commit();
        $success = 'FAQ settings saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Save failed: ' . $e->getMessage();
    }
}

$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM faq_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/faq-settings.css">

<div class="fs2-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show"><i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="fs2-hero">
        <div class="fs2-hero-inner">
            <div>
                <h1>⚙️ FAQ Page Settings</h1>
                <p>Customize the public FAQ page — hero, search, CTA, everything</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/work-portal/public/faq.php" target="_blank" class="fs2-hero-btn">
                    <i class="bi bi-eye"></i> Preview
                </a>
                <a href="manage-faqs.php" class="fs2-hero-btn">
                    <i class="bi bi-question-circle"></i> Manage FAQs
                </a>
            </div>
        </div>
    </div>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">

        <div class="fs2-card">
            <div class="fs2-card-head"><h5 class="fs2-card-title"><i class="bi bi-stars"></i> Hero Section</h5></div>
            <div class="fs2-fg">
                <label>Badge Text</label>
                <input type="text" name="settings[hero_badge]" value="<?= htmlspecialchars($s('hero_badge', 'FAQ')) ?>">
            </div>
            <div class="fs2-fg">
                <label>Heading</label>
                <input type="text" name="settings[hero_title]" value="<?= htmlspecialchars($s('hero_title', 'Frequently Asked Questions')) ?>">
            </div>
            <div class="fs2-fg">
                <label>Subtitle</label>
                <textarea name="settings[hero_subtitle]"><?= htmlspecialchars($s('hero_subtitle')) ?></textarea>
            </div>
        </div>

        <div class="fs2-card">
            <div class="fs2-card-head"><h5 class="fs2-card-title"><i class="bi bi-sliders"></i> Behavior</h5></div>
            <div class="fs2-grid-2">
                <div>
                    <label class="fs2-toggle">
                        <input type="checkbox" name="settings[search_enabled]" value="1" <?= $s('search_enabled', '1') === '1' ? 'checked' : '' ?>>
                        <span class="fs2-toggle-track"></span>
                        <span class="fs2-toggle-label">Show Search Bar</span>
                    </label>
                    <label class="fs2-toggle">
                        <input type="checkbox" name="settings[show_categories]" value="1" <?= $s('show_categories', '1') === '1' ? 'checked' : '' ?>>
                        <span class="fs2-toggle-track"></span>
                        <span class="fs2-toggle-label">Show Category Filter</span>
                    </label>
                </div>
                <div>
                    <label class="fs2-toggle">
                        <input type="checkbox" name="settings[expand_first]" value="1" <?= $s('expand_first', '0') === '1' ? 'checked' : '' ?>>
                        <span class="fs2-toggle-track"></span>
                        <span class="fs2-toggle-label">Auto-expand First FAQ</span>
                    </label>
                    <label class="fs2-toggle">
                        <input type="checkbox" name="settings[allow_multiple]" value="1" <?= $s('allow_multiple', '1') === '1' ? 'checked' : '' ?>>
                        <span class="fs2-toggle-track"></span>
                        <span class="fs2-toggle-label">Allow Multiple Open</span>
                    </label>
                </div>
            </div>
            <div class="fs2-fg">
                <label>Search Placeholder</label>
                <input type="text" name="settings[search_ph]" value="<?= htmlspecialchars($s('search_ph', 'Search questions...')) ?>">
            </div>
        </div>

        <div class="fs2-card">
            <div class="fs2-card-head"><h5 class="fs2-card-title"><i class="bi bi-hand-thumbs-up-fill"></i> Helpful Feedback</h5></div>
            <label class="fs2-toggle">
                <input type="checkbox" name="settings[helpful_enabled]" value="1" <?= $s('helpful_enabled', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs2-toggle-track"></span>
                <span class="fs2-toggle-label">Show "Was this helpful?" Buttons</span>
            </label>
            <div class="fs2-grid-2" style="margin-top:12px;">
                <div class="fs2-fg">
                    <label>Question Text</label>
                    <input type="text" name="settings[helpful_question]" value="<?= htmlspecialchars($s('helpful_question', 'Was this helpful?')) ?>">
                </div>
                <div></div>
                <div class="fs2-fg">
                    <label>Yes Button Text</label>
                    <input type="text" name="settings[helpful_yes_text]" value="<?= htmlspecialchars($s('helpful_yes_text', 'Yes, thanks!')) ?>">
                </div>
                <div class="fs2-fg">
                    <label>No Button Text</label>
                    <input type="text" name="settings[helpful_no_text]" value="<?= htmlspecialchars($s('helpful_no_text', 'Not really')) ?>">
                </div>
            </div>
        </div>

        <div class="fs2-card">
            <div class="fs2-card-head"><h5 class="fs2-card-title"><i class="bi bi-inbox-fill"></i> Empty State</h5></div>
            <div class="fs2-fg">
                <label>Empty Title</label>
                <input type="text" name="settings[empty_title]" value="<?= htmlspecialchars($s('empty_title', 'No FAQs yet')) ?>">
            </div>
            <div class="fs2-fg">
                <label>Empty Description</label>
                <textarea name="settings[empty_desc]"><?= htmlspecialchars($s('empty_desc')) ?></textarea>
            </div>
        </div>

        <div class="fs2-card">
            <div class="fs2-card-head"><h5 class="fs2-card-title"><i class="bi bi-megaphone-fill"></i> CTA Section</h5></div>
            <label class="fs2-toggle">
                <input type="checkbox" name="settings[cta_enabled]" value="1" <?= $s('cta_enabled', '1') === '1' ? 'checked' : '' ?>>
                <span class="fs2-toggle-track"></span>
                <span class="fs2-toggle-label">Show CTA Card</span>
            </label>
            <div class="fs2-fg" style="margin-top:12px;">
                <label>CTA Title</label>
                <input type="text" name="settings[cta_title]" value="<?= htmlspecialchars($s('cta_title', 'Still have questions?')) ?>">
            </div>
            <div class="fs2-fg">
                <label>CTA Subtitle</label>
                <input type="text" name="settings[cta_subtitle]" value="<?= htmlspecialchars($s('cta_subtitle', 'Our team is here to help you.')) ?>">
            </div>
            <div class="fs2-grid-2">
                <div class="fs2-fg">
                    <label>Button Text</label>
                    <input type="text" name="settings[cta_btn_text]" value="<?= htmlspecialchars($s('cta_btn_text', 'Contact Us')) ?>">
                </div>
                <div class="fs2-fg">
                    <label>Button Link</label>
                    <input type="text" name="settings[cta_btn_link]" value="<?= htmlspecialchars($s('cta_btn_link', 'contact.php')) ?>">
                </div>
            </div>
        </div>

        <div class="fs2-save-bar">
            <button type="submit" class="fs2-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Settings
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
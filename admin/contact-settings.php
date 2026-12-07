<?php
/**
 * Admin — Contact Page Settings
 * Manages hero, info cards, CTA, form labels etc.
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
        CREATE TABLE IF NOT EXISTS `contact_page_settings` (
            `setting_key`   VARCHAR(80) PRIMARY KEY,
            `setting_value` TEXT,
            `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $defaults = [
        'hero_badge'      => 'Get in Touch',
        'hero_title'      => 'Contact Us',
        'hero_subtitle'   => "Have a question, feedback, or just want to say hello? We'd love to hear from you.",

        'form_title'      => 'Send us a Message',
        'form_btn_text'   => 'Send Message',
        'form_success'    => "Thank you! Your message has been sent. We'll get back soon.",
        'form_show_mobile' => '1',
        'form_show_subject' => '1',

        'info_title'      => 'Contact Information',
        'info_address_icon'  => 'bi-geo-alt-fill',
        'info_address_label' => 'Address',
        'info_address_value' => '123 Business Park, Mumbai, India',
        'info_address_color' => '#1e40af',
        'info_email_icon'    => 'bi-envelope-fill',
        'info_email_label'   => 'Email',
        'info_email_value'   => 'careers@workportal.local',
        'info_email_color'   => '#065f46',
        'info_phone_icon'    => 'bi-telephone-fill',
        'info_phone_label'   => 'Phone',
        'info_phone_value'   => '+91 98765 43210',
        'info_phone_color'   => '#92400e',
        'info_show_hours'    => '1',
        'info_hours_icon'    => 'bi-clock-fill',
        'info_hours_label'   => 'Working Hours',
        'info_hours_value'   => 'Mon-Fri, 9 AM - 6 PM',
        'info_hours_color'   => '#7c3aed',

        'cta_title'       => 'Looking for a job?',
        'cta_subtitle'    => 'Explore our open positions.',
        'cta_btn_text'    => 'View Openings',
        'cta_btn_link'    => 'careers.php',
        'cta_enabled'     => '1',

        'show_map'        => '0',
        'map_embed_url'   => '',
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO contact_page_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);
} catch (Exception $e) {}

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO contact_page_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        // Toggles
        foreach (['form_show_mobile','form_show_subject','info_show_hours','cta_enabled','show_map'] as $t) {
            if (!isset($_POST['settings'][$t])) $stmt->execute([$t, '0']);
        }
        $pdo->commit();
        $success = 'Contact settings saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Save failed: ' . $e->getMessage();
    }
}

$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM contact_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$iconOptions = [
    'bi-geo-alt-fill','bi-envelope-fill','bi-telephone-fill','bi-clock-fill',
    'bi-whatsapp','bi-chat-dots-fill','bi-building','bi-globe','bi-headset',
    'bi-person-lines-fill','bi-send-fill','bi-info-circle-fill',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/contact-settings.css">

<div class="cs-page">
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

    <div class="cs-hero">
        <div class="cs-hero-inner">
            <div>
                <h1>📞 Contact Page Settings</h1>
                <p>Manage hero, info cards, CTA — everything</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/work-portal/public/contact.php" target="_blank" class="cs-hero-btn">
                    <i class="bi bi-eye"></i> Preview Page
                </a>
                <a href="contact-messages.php" class="cs-hero-btn primary">
                    <i class="bi bi-inbox-fill"></i> View Messages
                </a>
            </div>
        </div>
    </div>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">

        <!-- HERO -->
        <div class="cs-card">
            <div class="cs-card-head"><h5 class="cs-card-title"><i class="bi bi-stars"></i> Hero Section</h5></div>
            <div class="cs-fg">
                <label>Badge Text</label>
                <input type="text" name="settings[hero_badge]" value="<?= htmlspecialchars($s('hero_badge', 'Get in Touch')) ?>">
            </div>
            <div class="cs-fg">
                <label>Heading</label>
                <input type="text" name="settings[hero_title]" value="<?= htmlspecialchars($s('hero_title', 'Contact Us')) ?>">
            </div>
            <div class="cs-fg">
                <label>Subtitle</label>
                <textarea name="settings[hero_subtitle]"><?= htmlspecialchars($s('hero_subtitle')) ?></textarea>
            </div>
        </div>

        <!-- FORM -->
        <div class="cs-card">
            <div class="cs-card-head"><h5 class="cs-card-title"><i class="bi bi-envelope-fill"></i> Form</h5></div>
            <div class="cs-grid-2">
                <div class="cs-fg">
                    <label>Form Title</label>
                    <input type="text" name="settings[form_title]" value="<?= htmlspecialchars($s('form_title', 'Send us a Message')) ?>">
                </div>
                <div class="cs-fg">
                    <label>Submit Button Text</label>
                    <input type="text" name="settings[form_btn_text]" value="<?= htmlspecialchars($s('form_btn_text', 'Send Message')) ?>">
                </div>
            </div>
            <div class="cs-fg">
                <label>Success Message</label>
                <textarea name="settings[form_success]"><?= htmlspecialchars($s('form_success')) ?></textarea>
            </div>
            <label class="cs-toggle">
                <input type="checkbox" name="settings[form_show_mobile]" value="1" <?= $s('form_show_mobile', '1') === '1' ? 'checked' : '' ?>>
                <span class="cs-toggle-track"></span>
                <span class="cs-toggle-label">Show Mobile field</span>
            </label>
            <label class="cs-toggle">
                <input type="checkbox" name="settings[form_show_subject]" value="1" <?= $s('form_show_subject', '1') === '1' ? 'checked' : '' ?>>
                <span class="cs-toggle-track"></span>
                <span class="cs-toggle-label">Show Subject field</span>
            </label>
        </div>

        <!-- INFO CARDS -->
        <div class="cs-card">
            <div class="cs-card-head"><h5 class="cs-card-title"><i class="bi bi-info-circle-fill"></i> Contact Information Cards</h5></div>

            <div class="cs-fg">
                <label>Section Title</label>
                <input type="text" name="settings[info_title]" value="<?= htmlspecialchars($s('info_title', 'Contact Information')) ?>">
            </div>

            <?php
            $cards = [
                'address' => ['Address',   '#1e40af'],
                'email'   => ['Email',     '#065f46'],
                'phone'   => ['Phone',     '#92400e'],
            ];
            foreach ($cards as $key => [$lbl, $defaultColor]):
            ?>
            <div style="padding: 16px; background: #f8fafc; border-radius: 12px; margin-bottom: 12px;">
                <div style="font-size: 12px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px;"><?= $lbl ?> Card</div>
                <div class="cs-grid-2">
                    <div class="cs-fg">
                        <label>Label</label>
                        <input type="text" name="settings[info_<?= $key ?>_label]" value="<?= htmlspecialchars($s("info_{$key}_label", $lbl)) ?>">
                    </div>
                    <div class="cs-fg">
                        <label>Value</label>
                        <input type="text" name="settings[info_<?= $key ?>_value]" value="<?= htmlspecialchars($s("info_{$key}_value")) ?>">
                    </div>
                </div>
                <div class="cs-grid-2">
                    <div class="cs-fg">
                        <label>Icon</label>
                        <select name="settings[info_<?= $key ?>_icon]">
                            <?php foreach ($iconOptions as $ic): ?>
                                <option value="<?= $ic ?>" <?= $s("info_{$key}_icon") === $ic ? 'selected' : '' ?>><?= $ic ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-fg">
                        <label>Color</label>
                        <div class="cs-color-input">
                            <input type="color" value="<?= htmlspecialchars($s("info_{$key}_color", $defaultColor)) ?>" oninput="this.nextElementSibling.value=this.value">
                            <input type="text" name="settings[info_<?= $key ?>_color]" value="<?= htmlspecialchars($s("info_{$key}_color", $defaultColor)) ?>">
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <label class="cs-toggle">
                <input type="checkbox" name="settings[info_show_hours]" value="1" <?= $s('info_show_hours', '1') === '1' ? 'checked' : '' ?>>
                <span class="cs-toggle-track"></span>
                <span class="cs-toggle-label">Show Working Hours Card</span>
            </label>

            <div class="cs-grid-2" style="margin-top: 12px;">
                <div class="cs-fg">
                    <label>Hours Label</label>
                    <input type="text" name="settings[info_hours_label]" value="<?= htmlspecialchars($s('info_hours_label', 'Working Hours')) ?>">
                </div>
                <div class="cs-fg">
                    <label>Hours Value</label>
                    <input type="text" name="settings[info_hours_value]" value="<?= htmlspecialchars($s('info_hours_value', 'Mon-Fri, 9 AM - 6 PM')) ?>">
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="cs-card">
            <div class="cs-card-head"><h5 class="cs-card-title"><i class="bi bi-rocket-takeoff-fill"></i> CTA Card</h5></div>
            <label class="cs-toggle">
                <input type="checkbox" name="settings[cta_enabled]" value="1" <?= $s('cta_enabled', '1') === '1' ? 'checked' : '' ?>>
                <span class="cs-toggle-track"></span>
                <span class="cs-toggle-label">Show CTA Card</span>
            </label>
            <div class="cs-fg">
                <label>Title</label>
                <input type="text" name="settings[cta_title]" value="<?= htmlspecialchars($s('cta_title', 'Looking for a job?')) ?>">
            </div>
            <div class="cs-grid-2">
                <div class="cs-fg">
                    <label>Subtitle</label>
                    <input type="text" name="settings[cta_subtitle]" value="<?= htmlspecialchars($s('cta_subtitle', 'Explore our open positions.')) ?>">
                </div>
                <div class="cs-fg">
                    <label>Button Text</label>
                    <input type="text" name="settings[cta_btn_text]" value="<?= htmlspecialchars($s('cta_btn_text', 'View Openings')) ?>">
                </div>
            </div>
            <div class="cs-fg">
                <label>Button Link</label>
                <input type="text" name="settings[cta_btn_link]" value="<?= htmlspecialchars($s('cta_btn_link', 'careers.php')) ?>">
            </div>
        </div>

        <div class="cs-save-bar">
            <button type="submit" class="cs-btn primary" style="padding: 12px 24px; font-size: 14px;">
                <i class="bi bi-check-lg"></i> Save Settings
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
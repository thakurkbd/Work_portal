<?php
/**
 * Admin — System Settings (FINAL v3.0)
 * ✦ Now includes "Login Page" customization group
 * ✦ Auto-seeds defaults on first visit
 * ✦ Auto-detects field types with rich icons + hints
 * ✦ Live search · Sticky save bar · Password toggle · Color picker
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$userId = $_SESSION['user_id'] ?? 0;

// ============================================================
// GROUP DEFINITIONS
// ============================================================
$GROUPS = [
    'general' => [
        'label' => 'General',
        'icon'  => 'bi-gear-fill',
        'desc'  => 'Site name, tagline, timezone and basic configuration',
        'color' => '#2563eb',
    ],
    'theme' => [
        'label' => 'Appearance',
        'icon'  => 'bi-palette-fill',
        'desc'  => 'Colors, logo, favicon and visual branding',
        'color' => '#7c3aed',
    ],
    'login' => [
        'label' => 'Login Page',
        'icon'  => 'bi-box-arrow-in-right',
        'desc'  => 'Customize the admin login page hero, features and messaging',
        'color' => '#06b6d4',
    ],
    'email' => [
        'label' => 'Email / SMTP',
        'icon'  => 'bi-envelope-fill',
        'desc'  => 'Outgoing mail server configuration',
        'color' => '#0ea5e9',
    ],
    'notification' => [
        'label' => 'Notifications',
        'icon'  => 'bi-bell-fill',
        'desc'  => 'Alert preferences and delivery channels',
        'color' => '#f59e0b',
    ],
    'upload' => [
        'label' => 'File Uploads',
        'icon'  => 'bi-cloud-upload-fill',
        'desc'  => 'File size limits, allowed types and storage',
        'color' => '#10b981',
    ],
    'security' => [
        'label' => 'Security',
        'icon'  => 'bi-shield-lock-fill',
        'desc'  => 'Password policies, OTP and session control',
        'color' => '#dc2626',
    ],
    'system' => [
        'label' => 'System',
        'icon'  => 'bi-server',
        'desc'  => 'Maintenance mode, debug and advanced options',
        'color' => '#64748b',
    ],
];

// ============================================================
// LOGIN PAGE DEFAULTS (auto-seed on first visit)
// ============================================================
$LOGIN_DEFAULTS = [
    // Hero
    'login_hero_badge'           => 'Secure Sign-In',
    'login_hero_title'           => 'Welcome back to your workspace',
    'login_hero_subtitle'        => 'Manage tasks, teams, attendance, payroll and everything in between — all from one secure dashboard.',

    // Features
    'login_features_enabled'     => '1',
    'login_feature_1_icon'       => 'bi-shield-lock-fill',
    'login_feature_1_title'      => 'Bank-grade security',
    'login_feature_1_desc'       => 'Two-factor authentication with email OTP',
    'login_feature_2_icon'       => 'bi-lightning-charge-fill',
    'login_feature_2_title'      => 'Built for speed',
    'login_feature_2_desc'       => 'Snappy, responsive, keyboard-first',
    'login_feature_3_icon'       => 'bi-people-fill',
    'login_feature_3_title'      => 'Made for teams',
    'login_feature_3_desc'       => 'Roles, permissions, full audit trail',

    // Trust
    'login_trust_enabled'        => '1',
    'login_trust_1'              => 'Encrypted',
    'login_trust_2'              => 'SOC 2 Ready',
    'login_trust_3'              => 'GDPR',

    // Form
    'login_form_title'           => 'Sign in to continue',
    'login_form_subtitle'        => "Enter your credentials. We'll email you a one-time code to verify it's really you.",
    'login_email_placeholder'    => 'you@company.com',
    'login_password_placeholder' => 'Enter your password',
    'login_button_text'          => 'Continue securely',
    'login_remember_text'        => 'Remember this device',
    'login_info_text'            => 'Your password is verified first. Then we send a 6-digit OTP to your email — valid for 10 minutes.',
    'login_footer_text'          => 'Contact your system administrator',
    'login_footer_email'         => 'support@company.com',
];

$LOGIN_DESCRIPTIONS = [
    'login_hero_badge'           => 'Small badge shown at the top of the brand panel',
    'login_hero_title'           => 'Main hero heading — supports plain text',
    'login_hero_subtitle'        => 'Hero description shown under the heading',
    'login_features_enabled'     => 'Show or hide the 3-feature list on the left side',
    'login_feature_1_icon'       => 'Bootstrap icon class (e.g. bi-shield-lock-fill)',
    'login_feature_1_title'      => 'Feature 1 title',
    'login_feature_1_desc'       => 'Feature 1 short description',
    'login_feature_2_icon'       => 'Bootstrap icon class',
    'login_feature_2_title'      => 'Feature 2 title',
    'login_feature_2_desc'       => 'Feature 2 short description',
    'login_feature_3_icon'       => 'Bootstrap icon class',
    'login_feature_3_title'      => 'Feature 3 title',
    'login_feature_3_desc'       => 'Feature 3 short description',
    'login_trust_enabled'        => 'Show or hide the trust badges row at the bottom',
    'login_trust_1'              => 'Trust badge 1 text',
    'login_trust_2'              => 'Trust badge 2 text',
    'login_trust_3'              => 'Trust badge 3 text',
    'login_form_title'           => 'Right-side form heading',
    'login_form_subtitle'        => 'Right-side form description',
    'login_email_placeholder'    => 'Placeholder text inside email input',
    'login_password_placeholder' => 'Placeholder text inside password input',
    'login_button_text'          => 'Submit button label',
    'login_remember_text'        => 'Remember-me checkbox label',
    'login_info_text'            => 'Info card text below the button (supports basic HTML)',
    'login_footer_text'          => 'Small text at the bottom',
    'login_footer_email'         => 'Support email address (also becomes the mailto link)',
];

// Seed login settings if this is the first time visiting this page
try {
    $hasLoginSettings = (int)$pdo->query("SELECT COUNT(*) FROM system_settings WHERE setting_group = 'login'")->fetchColumn();
    if ($hasLoginSettings === 0) {
        $seed = $pdo->prepare("
            INSERT IGNORE INTO system_settings
            (setting_key, setting_value, setting_group, setting_type, description, updated_by)
            VALUES (?, ?, 'login', ?, ?, 0)
        ");
        foreach ($LOGIN_DEFAULTS as $k => $v) {
            $type = (strpos($k, 'enabled') !== false) ? 'boolean' : 'text';
            $desc = $LOGIN_DESCRIPTIONS[$k] ?? 'Login page customization';
            $seed->execute([$k, $v, $type, $desc]);
        }
    }
} catch (Exception $e) {
    error_log('Login settings seed failed: ' . $e->getMessage());
}

// ============================================================
// SAVE HANDLER
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $group = $_POST['group'] ?? 'general';
    $settings = $_POST['settings'] ?? [];

    try {
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_by)
            VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_by = VALUES(updated_by)
        ");
        $saved = 0;
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, trim((string)$value), $userId]);
            $saved++;
        }
        if (function_exists('log_audit')) {
            log_audit('update', 'settings', null, null, null, $settings, "Updated $group settings");
        }
        flash_success("Settings saved successfully — {$saved} value" . ($saved !== 1 ? 's' : '') . ' updated.');
        redirect('settings.php?group=' . urlencode($group));
    } catch (Exception $e) {
        flash_error('Error saving settings: ' . $e->getMessage());
    }
}

// ============================================================
// LOAD SETTINGS
// ============================================================
$allSettings = [];
try {
    $stmt = $pdo->query("SELECT * FROM system_settings ORDER BY setting_group, id");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $g = $s['setting_group'] ?: 'general';
        $allSettings[$g][] = $s;
    }
} catch (Exception $e) {
    error_log('Settings load failed: ' . $e->getMessage());
}

$activeGroup = $_GET['group'] ?? 'general';
if (!isset($GROUPS[$activeGroup])) $activeGroup = 'general';
$current = $allSettings[$activeGroup] ?? [];
$groupMeta = $GROUPS[$activeGroup];

// Stats
$totalSettings = 0;
$totalGroupsWithData = 0;
foreach ($allSettings as $g => $list) {
    if (!empty($list)) { $totalGroupsWithData++; $totalSettings += count($list); }
}

// ============================================================
// FIELD TYPE DETECTION
// ============================================================
function detectFieldType(array $s): string {
    $type = strtolower($s['setting_type'] ?? '');
    $key = strtolower($s['setting_key'] ?? '');

    if ($type === 'boolean' || $type === 'bool') return 'boolean';
    if ($type === 'text') return 'textarea';
    if ($type === 'integer' || $type === 'int' || $type === 'number') return 'integer';
    if ($type === 'color') return 'color';
    if ($type === 'email') return 'email';
    if ($type === 'password') return 'password';
    if ($type === 'url') return 'url';

    if (strpos($key, 'password') !== false || strpos($key, 'secret') !== false || strpos($key, 'api_key') !== false) return 'password';
    if (strpos($key, 'color') !== false || strpos($key, 'colour') !== false) return 'color';
    if (strpos($key, 'from_email') !== false || strpos($key, 'footer_email') !== false) return 'email';
    if (strpos($key, 'email') !== false && strpos($key, 'placeholder') === false && strpos($key, 'text') === false) return 'email';
    if (strpos($key, 'url') !== false || strpos($key, 'endpoint') !== false) return 'url';
    if (strpos($key, 'port') !== false || strpos($key, 'limit') !== false || strpos($key, 'size') !== false || strpos($key, 'max_') !== false || strpos($key, 'timeout') !== false) return 'integer';
    if (strpos($key, 'description') !== false || strpos($key, 'message') !== false || strpos($key, 'footer_text') !== false || strpos($key, 'about') !== false) return 'textarea';
    if (strpos($key, 'subtitle') !== false || strpos($key, 'info_text') !== false) return 'textarea';

    return 'text';
}

function fieldIcon(string $key): string {
    $k = strtolower($key);

    // Login page specific icons
    $loginIcons = [
        'login_hero_badge'           => 'bi-award',
        'login_hero_title'           => 'bi-type-h1',
        'login_hero_subtitle'        => 'bi-text-paragraph',
        'login_features_enabled'     => 'bi-toggle-on',
        'login_feature_1_icon'       => 'bi-1-circle-fill',
        'login_feature_1_title'      => 'bi-type-bold',
        'login_feature_1_desc'       => 'bi-text-paragraph',
        'login_feature_2_icon'       => 'bi-2-circle-fill',
        'login_feature_2_title'      => 'bi-type-bold',
        'login_feature_2_desc'       => 'bi-text-paragraph',
        'login_feature_3_icon'       => 'bi-3-circle-fill',
        'login_feature_3_title'      => 'bi-type-bold',
        'login_feature_3_desc'       => 'bi-text-paragraph',
        'login_trust_enabled'        => 'bi-toggle-on',
        'login_trust_1'              => 'bi-patch-check',
        'login_trust_2'              => 'bi-patch-check',
        'login_trust_3'              => 'bi-patch-check',
        'login_form_title'           => 'bi-card-heading',
        'login_form_subtitle'        => 'bi-card-text',
        'login_email_placeholder'    => 'bi-envelope',
        'login_password_placeholder' => 'bi-lock',
        'login_button_text'          => 'bi-mouse',
        'login_remember_text'        => 'bi-bookmark',
        'login_info_text'            => 'bi-info-circle',
        'login_footer_text'          => 'bi-telephone',
        'login_footer_email'         => 'bi-envelope-at',
    ];
    if (isset($loginIcons[$k])) return $loginIcons[$k];

    $map = [
        'site_name' => 'bi-globe', 'tagline' => 'bi-chat-quote', 'timezone' => 'bi-clock',
        'language' => 'bi-translate', 'currency' => 'bi-currency-dollar',
        'logo' => 'bi-image', 'favicon' => 'bi-star', 'theme' => 'bi-palette',
        'color' => 'bi-palette2', 'primary_color' => 'bi-palette2',
        'smtp_host' => 'bi-hdd-network', 'smtp_port' => 'bi-ethernet',
        'smtp_user' => 'bi-person', 'smtp_pass' => 'bi-key',
        'from_email' => 'bi-envelope-at', 'from_name' => 'bi-person-badge',
        'mail_driver' => 'bi-truck', 'encryption' => 'bi-lock',
        'notify' => 'bi-bell', 'alert' => 'bi-megaphone',
        'upload' => 'bi-cloud-upload', 'max_size' => 'bi-hdd',
        'allowed' => 'bi-file-earmark-check', 'storage' => 'bi-hdd-stack',
        'password' => 'bi-shield-lock', 'otp' => 'bi-shield-check',
        'session' => 'bi-hourglass', 'lockout' => 'bi-lock',
        'maintenance' => 'bi-tools', 'debug' => 'bi-bug',
        'cache' => 'bi-lightning', 'version' => 'bi-info-circle',
    ];
    foreach ($map as $needle => $icon) {
        if (strpos($k, $needle) !== false) return $icon;
    }
    return 'bi-sliders';
}

function fieldHint(string $key, string $type): string {
    $k = strtolower($key);

    // Login page hints
    if (strpos($k, 'login_feature') !== false && strpos($k, '_icon') !== false) {
        return 'Use any Bootstrap Icons class, e.g. bi-shield-lock-fill';
    }
    if ($k === 'login_hero_title' || $k === 'login_form_title') {
        return 'Keep it short — 4 to 8 words works best';
    }
    if ($k === 'login_hero_subtitle' || $k === 'login_form_subtitle') {
        return 'One short sentence describing your portal';
    }
    if (strpos($k, 'login_') === 0 && strpos($k, '_placeholder') !== false) {
        return 'Placeholder text shown in the empty input field';
    }

    if (strpos($k, 'smtp_host') !== false) return 'e.g. smtp.gmail.com';
    if (strpos($k, 'smtp_port') !== false) return 'Common: 587 (TLS), 465 (SSL), 25 (plain)';
    if (strpos($k, 'smtp_pass') !== false) return 'Use an app-specific password for Gmail/Outlook';
    if (strpos($k, 'from_email') !== false) return 'Must be verified with your SMTP provider';
    if (strpos($k, 'timezone') !== false) return 'e.g. Asia/Kolkata, America/New_York';
    if (strpos($k, 'max_') !== false && $type === 'integer') return 'Value in MB';
    if (strpos($k, 'timeout') !== false) return 'Value in seconds';
    if (strpos($k, 'maintenance') !== false) return 'When ON, only admins can access the portal';
    if (strpos($k, 'debug') !== false) return 'Disable in production!';
    if (strpos($k, 'session') !== false) return 'Value in minutes';
    if (strpos($k, 'otp') !== false && strpos($k, 'expir') !== false) return 'Value in minutes';
    if ($type === 'color') return 'Click swatch to pick a color';
    if ($type === 'password') return 'Stored securely · Click eye to reveal';
    if ($type === 'boolean') return 'Toggle to turn on or off';
    return '';
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/settings.css">

<div class="st-page">

    <div class="st-toasts" id="toasts"></div>

    <!-- HERO -->
    <div class="st-hero">
        <div class="st-hero-inner">
            <div>
                <h1>⚙️ System Settings</h1>
                <p>Configure your portal preferences, integrations, and security policies. Changes apply instantly across the platform.</p>
            </div>
            <div class="st-hero-stats">
                <div class="st-hero-stat">
                    <div class="val"><?= $totalSettings ?></div>
                    <div class="lbl">Settings</div>
                </div>
                <div class="st-hero-stat">
                    <div class="val"><?= $totalGroupsWithData ?></div>
                    <div class="lbl">Active Groups</div>
                </div>
                <div class="st-hero-stat">
                    <div class="val"><?= count($GROUPS) ?></div>
                    <div class="lbl">Total Groups</div>
                </div>
            </div>
        </div>
    </div>

    <!-- LAYOUT -->
    <div class="st-layout">

        <aside class="st-nav" id="stNav">
            <div class="st-nav-search">
                <i class="bi bi-search"></i>
                <input type="text" id="navSearch" placeholder="Search settings..." autocomplete="off">
            </div>

            <?php foreach ($GROUPS as $key => $g):
                $isActive = $activeGroup === $key;
                $count = count($allSettings[$key] ?? []);
            ?>
                <a href="?group=<?= urlencode($key) ?>"
                   class="st-nav-item <?= $isActive ? 'active' : '' ?>"
                   data-group-label="<?= htmlspecialchars(strtolower($g['label'])) ?>">
                    <span class="st-nav-icon"
                          style="background: <?= $isActive ? $g['color'] : 'rgba(148,163,184,0.1)' ?>; color: <?= $isActive ? '#fff' : $g['color'] ?>;">
                        <i class="bi <?= $g['icon'] ?>"></i>
                    </span>
                    <span class="st-nav-label"><?= htmlspecialchars($g['label']) ?></span>
                    <span class="st-nav-count <?= $count === 0 ? 'empty' : '' ?>">
                        <?= $count > 0 ? $count : '·' ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </aside>

        <main class="st-main">
            <form method="POST" id="settingsForm">
                <?= csrf_field() ?>
                <input type="hidden" name="group" value="<?= htmlspecialchars($activeGroup) ?>">

                <div class="st-group-header">
                    <div class="st-group-header-icon" style="background: linear-gradient(135deg, <?= $groupMeta['color'] ?>, <?= $groupMeta['color'] ?>dd);">
                        <i class="bi <?= $groupMeta['icon'] ?>"></i>
                    </div>
                    <div class="st-group-header-text">
                        <h2><?= htmlspecialchars($groupMeta['label']) ?></h2>
                        <p><?= htmlspecialchars($groupMeta['desc']) ?></p>
                    </div>
                </div>

                <div class="st-card">
                    <div class="st-card-head">
                        <h3 class="st-card-title">
                            <i class="bi bi-sliders"></i>
                            <?= count($current) ?> <?= count($current) === 1 ? 'Setting' : 'Settings' ?>
                        </h3>
                        <?php if ($activeGroup === 'login'): ?>
                            <a href="login.php" target="_blank" class="st-btn sm ghost">
                                <i class="bi bi-eye"></i> Preview Login Page
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="st-card-body" id="settingsList">
                        <?php if (empty($current)): ?>
                            <div class="st-empty">
                                <i class="bi bi-inbox"></i>
                                <h3>No settings in this group</h3>
                                <p>This section doesn't have any settings configured yet.</p>
                                <a href="?group=general">
                                    <i class="bi bi-arrow-left"></i> Go to General
                                </a>
                            </div>
                        <?php else: foreach ($current as $s):
                            $key = $s['setting_key'];
                            $value = $s['setting_value'];
                            $type = detectFieldType($s);
                            $icon = fieldIcon($key);
                            $hint = fieldHint($key, $type);
                            $name = ucwords(str_replace('_', ' ', $key));
                            $fieldId = 'f_' . preg_replace('/[^a-z0-9_]/i', '_', $key);
                        ?>
                            <div class="st-field"
                                 data-key="<?= htmlspecialchars(strtolower($key)) ?>"
                                 data-label="<?= htmlspecialchars(strtolower($name)) ?>"
                                 data-desc="<?= htmlspecialchars(strtolower($s['description'] ?? '')) ?>">

                                <div>
                                    <div class="st-field-label">
                                        <span class="st-field-icon"><i class="bi <?= $icon ?>"></i></span>
                                        <span class="st-field-name"><?= htmlspecialchars($name) ?></span>
                                        <code class="st-field-key"><?= htmlspecialchars($key) ?></code>
                                    </div>
                                    <?php if (!empty($s['description'])): ?>
                                        <div class="st-field-desc"><?= htmlspecialchars($s['description']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <?php if ($type === 'boolean'): ?>
                                        <label class="st-toggle" for="<?= $fieldId ?>">
                                            <input type="hidden" name="settings[<?= htmlspecialchars($key) ?>]" value="0">
                                            <input type="checkbox"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   value="1"
                                                   id="<?= $fieldId ?>"
                                                   class="st-toggle-input"
                                                   <?= $value == '1' ? 'checked' : '' ?>>
                                            <span class="st-toggle-track"></span>
                                            <span class="st-toggle-text">
                                                <strong>Enable this feature</strong>
                                                <small>Toggle to turn on or off</small>
                                            </span>
                                            <span class="st-toggle-state"><?= $value == '1' ? 'ON' : 'OFF' ?></span>
                                        </label>

                                    <?php elseif ($type === 'textarea'): ?>
                                        <div class="st-input-wrap">
                                            <textarea name="settings[<?= htmlspecialchars($key) ?>]"
                                                      class="st-input"
                                                      rows="3"
                                                      id="<?= $fieldId ?>"
                                                      placeholder="Enter text..."><?= e($value) ?></textarea>
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>

                                    <?php elseif ($type === 'integer'): ?>
                                        <div class="st-input-wrap has-icon">
                                            <input type="number"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-input"
                                                   value="<?= e($value) ?>"
                                                   id="<?= $fieldId ?>"
                                                   inputmode="numeric"
                                                   placeholder="0">
                                            <i class="bi bi-hash input-icon"></i>
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>

                                    <?php elseif ($type === 'color'): ?>
                                        <div class="st-color-wrap">
                                            <input type="color"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-color-input"
                                                   value="<?= e($value ?: '#2563EB') ?>"
                                                   id="<?= $fieldId ?>">
                                            <input type="text"
                                                   class="st-input st-color-text"
                                                   value="<?= e($value ?: '#2563EB') ?>"
                                                   oninput="document.getElementById('<?= $fieldId ?>').value = this.value"
                                                   maxlength="7"
                                                   pattern="#[0-9A-Fa-f]{6}">
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>

                                    <?php elseif ($type === 'password'): ?>
                                        <div class="st-input-wrap has-icon has-toggle">
                                            <input type="password"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-input"
                                                   value="<?= e($value) ?>"
                                                   id="<?= $fieldId ?>"
                                                   autocomplete="new-password">
                                            <i class="bi bi-shield-lock input-icon"></i>
                                            <button type="button" class="input-toggle" onclick="togglePwd('<?= $fieldId ?>', this)" title="Show/hide">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-shield-check"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>

                                    <?php elseif ($type === 'email'): ?>
                                        <div class="st-input-wrap has-icon">
                                            <input type="email"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-input"
                                                   value="<?= e($value) ?>"
                                                   id="<?= $fieldId ?>"
                                                   inputmode="email"
                                                   placeholder="name@company.com">
                                            <i class="bi bi-envelope input-icon"></i>
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>

                                    <?php elseif ($type === 'url'): ?>
                                        <div class="st-input-wrap has-icon">
                                            <input type="url"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-input"
                                                   value="<?= e($value) ?>"
                                                   id="<?= $fieldId ?>"
                                                   inputmode="url"
                                                   placeholder="https://...">
                                            <i class="bi bi-link-45deg input-icon"></i>
                                        </div>

                                    <?php else: ?>
                                        <div class="st-input-wrap">
                                            <input type="text"
                                                   name="settings[<?= htmlspecialchars($key) ?>]"
                                                   class="st-input"
                                                   value="<?= e($value) ?>"
                                                   id="<?= $fieldId ?>">
                                        </div>
                                        <?php if ($hint): ?>
                                            <div class="st-field-hint"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($hint) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<!-- SAVE BAR -->
<?php if (!empty($current)): ?>
<div class="st-save-bar hidden" id="saveBar">
    <div class="st-save-info">
        <span class="dot"></span>
        <span>Unsaved changes</span>
    </div>
    <button type="button" class="st-btn" onclick="resetForm()">
        <i class="bi bi-arrow-counterclockwise"></i> Reset
    </button>
    <button type="button" class="st-btn primary" onclick="submitForm()">
        <i class="bi bi-check-lg"></i> Save Changes
    </button>
</div>
<?php endif; ?>

<script>
(function() {
    'use strict';

    window.showToast = function(msg, type = 'success') {
        const icons = {
            success: 'bi-check-circle-fill',
            error: 'bi-exclamation-triangle-fill',
            warning: 'bi-exclamation-circle-fill',
            info: 'bi-info-circle-fill'
        };
        const el = document.createElement('div');
        el.className = 'st-toast ' + type;
        el.innerHTML = `<i class="bi ${icons[type] || icons.success}"></i><div>${msg}</div>`;
        document.getElementById('toasts').appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.3s, transform 0.3s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(100%)';
            setTimeout(() => el.remove(), 300);
        }, 3400);
    };

    <?php foreach ($flash as $f): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($f['message']) ?>, <?= json_encode($f['type']) ?>);
        });
    <?php endforeach; ?>

    window.togglePwd = function(id, btn) {
        const input = document.getElementById(id);
        const icon = btn.querySelector('i');
        if (!input) return;
        const isPwd = input.type === 'password';
        input.type = isPwd ? 'text' : 'password';
        icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
    };

    const form = document.getElementById('settingsForm');
    const saveBar = document.getElementById('saveBar');
    if (!form || !saveBar) return;

    const initial = new FormData(form);
    const initialState = {};
    for (const [k, v] of initial.entries()) initialState[k] = v;

    function hasChanges() {
        const current = new FormData(form);
        for (const [k, v] of current.entries()) {
            if (initialState[k] !== v) return true;
        }
        for (const k in initialState) {
            if (!current.has(k)) return true;
        }
        return false;
    }

    function updateBar() {
        if (hasChanges()) saveBar.classList.remove('hidden');
        else saveBar.classList.add('hidden');
    }

    form.addEventListener('input', updateBar);
    form.addEventListener('change', updateBar);

    form.querySelectorAll('.st-toggle-input').forEach(cb => {
        cb.addEventListener('change', function() {
            const stateEl = this.closest('.st-toggle').querySelector('.st-toggle-state');
            if (stateEl) stateEl.textContent = this.checked ? 'ON' : 'OFF';
        });
    });

    window.submitForm = function() {
        const btn = saveBar.querySelector('.st-btn.primary');
        btn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation: spin 0.8s linear infinite;"></i> Saving...';
        btn.disabled = true;
        form.submit();
    };

    window.resetForm = function() {
        if (!confirm('Reset all changes to their original values?')) return;
        form.reset();
        for (const [k, v] of Object.entries(initialState)) {
            const el = form.elements[k];
            if (!el) continue;
            if (el.type === 'checkbox') {
                el.checked = v === '1';
                const stateEl = el.closest('.st-toggle')?.querySelector('.st-toggle-state');
                if (stateEl) stateEl.textContent = el.checked ? 'ON' : 'OFF';
            } else if (el.value !== undefined) {
                el.value = v;
                const wrap = el.closest('.st-color-wrap');
                if (wrap) {
                    const textField = wrap.querySelector('.st-color-text');
                    if (textField) textField.value = v;
                }
            }
        }
        updateBar();
        showToast('Form reset to original values', 'info');
    };

    const navSearch = document.getElementById('navSearch');
    const fields = document.querySelectorAll('.st-field');

    if (navSearch) {
        navSearch.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            if (!q) {
                fields.forEach(f => f.classList.remove('hidden-search'));
                return;
            }
            fields.forEach(f => {
                const haystack = (f.dataset.key + ' ' + f.dataset.label + ' ' + f.dataset.desc).toLowerCase();
                f.classList.toggle('hidden-search', !haystack.includes(q));
            });
        });
    }

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            if (hasChanges()) window.submitForm();
            else showToast('No changes to save', 'info');
        }
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            navSearch?.focus();
        }
        if (e.key === 'Escape' && document.activeElement === navSearch) {
            navSearch.value = '';
            navSearch.dispatchEvent(new Event('input'));
            navSearch.blur();
        }
    });

    window.addEventListener('beforeunload', function(e) {
        if (hasChanges()) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);

})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
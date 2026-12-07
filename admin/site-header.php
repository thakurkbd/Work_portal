<?php
/**
 * Site Header Admin — Modern UI v2
 * - Hero + live preview
 * - Color presets
 * - Drag-drop nav reorder
 * - Icon picker with search
 * - Dark mode compatible
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

$success = '';
$error = '';
$activeTab = $_GET['tab'] ?? 'brand';

// ============================================================
// SAVE SETTINGS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        foreach ($_POST['settings'] ?? [] as $key => $value) {
            $pdo->prepare("
                INSERT INTO site_settings (setting_key, setting_value, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ")->execute([$key, is_array($value) ? json_encode($value) : trim($value)]);
        }
        $pdo->commit();
        $success = 'Settings saved successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}

// ============================================================
// SAVE NAV LINK
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_link') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'label'        => trim($_POST['label'] ?? ''),
        'url'          => trim($_POST['url'] ?? ''),
        'icon'         => trim($_POST['icon'] ?? '') ?: null,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
        'open_new_tab' => isset($_POST['open_new_tab']) ? 1 : 0,
    ];

    if (empty($data['label']) || empty($data['url'])) {
        $error = 'Label and URL are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE site_nav_links SET label=?, url=?, icon=?, sort_order=?, is_active=?, open_new_tab=?
                    WHERE id=?
                ")->execute([...array_values($data), $id]);
                $success = 'Link updated!';
            } else {
                $pdo->prepare("
                    INSERT INTO site_nav_links (label, url, icon, sort_order, is_active, open_new_tab)
                    VALUES (?,?,?,?,?,?)
                ")->execute(array_values($data));
                $success = 'Link added!';
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
    $activeTab = 'navigation';
}

// ============================================================
// DELETE NAV LINK
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_link') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM site_nav_links WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    $success = 'Link deleted!';
    $activeTab = 'navigation';
}

// ============================================================
// REORDER NAV LINKS (AJAX)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reorder_links') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $order = $_POST['order'] ?? [];
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE site_nav_links SET sort_order = ? WHERE id = ?");
        foreach ($order as $i => $id) $stmt->execute([$i + 1, (int)$id]);
        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['ok' => false]);
    }
    exit;
}

// ============================================================
// LOAD DATA
// ============================================================
$stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
foreach ($stmt->fetchAll() as $row) $settings[$row['setting_key']] = $row['setting_value'];
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$navLinks = $pdo->query("SELECT * FROM site_nav_links ORDER BY sort_order, id")->fetchAll();

$editLink = null;
if (!empty($_GET['edit_link'])) {
    $stmt = $pdo->prepare("SELECT * FROM site_nav_links WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_link']]);
    $editLink = $stmt->fetch();
    $activeTab = 'navigation';
}

$icons = [
    'bi-house','bi-info-circle','bi-briefcase','bi-journal-richtext','bi-chat-quote',
    'bi-question-circle','bi-envelope','bi-telephone','bi-people','bi-gear',
    'bi-star','bi-heart','bi-award','bi-trophy','bi-rocket','bi-lightning',
    'bi-shield-check','bi-patch-check','bi-globe','bi-link-45deg',
    'bi-grid','bi-list','bi-calendar','bi-megaphone','bi-newspaper',
    'bi-graph-up','bi-speedometer2','bi-compass','bi-map','bi-bookmark',
];

$logoIcons = [
    'bi-kanban-fill','bi-grid-1x2-fill','bi-box-seam-fill','bi-hexagon-fill',
    'bi-heart-fill','bi-star-fill','bi-lightning-charge-fill','bi-rocket-takeoff-fill',
    'bi-building-fill','bi-briefcase-fill','bi-shield-fill','bi-award-fill',
    'bi-hexagon-half','bi-diamond-fill','bi-circle-fill','bi-square-fill',
];

// Color presets
$presets = [
    'classic'  => ['label' => 'Classic Blue',   'bg' => '#ffffff', 'text' => '#1B365D', 'accent' => '#2563EB', 'from' => '#1B365D', 'to' => '#2563EB'],
    'sunset'   => ['label' => 'Sunset',         'bg' => '#ffffff', 'text' => '#7c2d12', 'accent' => '#ea580c', 'from' => '#ea580c', 'to' => '#f59e0b'],
    'emerald'  => ['label' => 'Emerald',        'bg' => '#ffffff', 'text' => '#064e3b', 'accent' => '#059669', 'from' => '#064e3b', 'to' => '#10b981'],
    'violet'   => ['label' => 'Violet',         'bg' => '#ffffff', 'text' => '#4c1d95', 'accent' => '#7c3aed', 'from' => '#4c1d95', 'to' => '#8b5cf6'],
    'rose'     => ['label' => 'Rose',           'bg' => '#ffffff', 'text' => '#831843', 'accent' => '#e11d48', 'from' => '#831843', 'to' => '#ec4899'],
    'dark'     => ['label' => 'Dark Mode',      'bg' => '#0f172a', 'text' => '#f8fafc', 'accent' => '#60a5fa', 'from' => '#1e293b', 'to' => '#3b82f6'],
];

$flash = [];
if (function_exists('get_flashes')) $flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/site-header.css">

<div class="sh-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="sh-hero">
        <div class="sh-hero-inner">
            <div>
                <h1>🎨 Header Settings</h1>
                <p>Brand, colors, navigation, behavior — sab kuch yahin se control karo</p>
            </div>
            <div class="sh-hero-actions">
                <a href="/work-portal/public/index.php" target="_blank" class="sh-hero-btn primary">
                    <i class="bi bi-eye"></i> Preview Site
                </a>
            </div>
        </div>
    </div>

    <!-- LIVE HEADER PREVIEW -->
    <div class="sh-live-preview">
        <div class="sh-preview-head">
            <h5><i class="bi bi-broadcast"></i> Live Header Preview</h5>
            <span style="font-size: 11px; color: #94a3b8;">(updates as you save)</span>
        </div>
        <div class="sh-preview-frame">
            <?php if ($s('topbar_enabled') === '1' && $s('topbar_text')): ?>
                <div class="sh-mock-topbar"
                     style="background: <?= e($s('topbar_bg', '#1B365D')) ?>; color: <?= e($s('topbar_text_color', '#ffffff')) ?>;">
                    <i class="bi bi-megaphone-fill"></i> <?= e($s('topbar_text')) ?>
                </div>
            <?php endif; ?>

            <div class="sh-mock-header"
                 style="background: <?= $s('header_style') === 'glass' ? 'rgba(255,255,255,0.92)' : e($s('header_bg', '#ffffff')) ?>;
                        backdrop-filter: <?= $s('header_style') === 'glass' ? 'blur(20px)' : 'none' ?>;
                        border-bottom: 1px solid rgba(0,0,0,0.06);">

                <div class="sh-mock-logo">
                    <?php if ($s('site_logo')): ?>
                        <img src="<?= e($s('site_logo')) ?>" style="height: 38px;">
                    <?php else: ?>
                        <div class="sh-mock-logo-icon"
                             style="background: linear-gradient(135deg, <?= e($s('header_gradient_from', '#1B365D')) ?>, <?= e($s('header_gradient_to', '#2563EB')) ?>);">
                            <i class="bi <?= e($s('logo_icon', 'bi-kanban-fill')) ?>"></i>
                        </div>
                    <?php endif; ?>
                    <div class="sh-mock-logo-text" style="color: <?= e($s('header_text', '#1B365D')) ?>;">
                        <strong><?= e($s('site_name', 'Work Portal')) ?></strong>
                        <small><?= e($s('site_tagline', '')) ?></small>
                    </div>
                </div>

                <nav class="sh-mock-nav">
                    <?php $i = 0; foreach ($navLinks as $link): if (!$link['is_active']) continue; $i++; if ($i > 5) break; ?>
                        <a href="#"
                           style="color: <?= $i === 1 ? e($s('header_accent', '#2563EB')) : '#475569' ?>;
                                  background: <?= $i === 1 ? 'rgba(37,99,235,0.1)' : 'transparent' ?>;
                                  font-weight: <?= $i === 1 ? '700' : '600' ?>;">
                            <?php if ($link['icon']): ?><i class="bi <?= e($link['icon']) ?>"></i> <?php endif; ?>
                            <?= e($link['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="sh-mock-actions">
                    <?php if ($s('header_show_track', '1') === '1'): ?>
                        <span class="sh-mock-btn ghost" style="color: #475569;">
                            <i class="bi bi-search"></i> Track
                        </span>
                    <?php endif; ?>
                    <?php if ($s('header_show_register', '1') === '1'): ?>
                        <span class="sh-mock-btn ghost"
                              style="color: <?= e($s('header_accent', '#2563EB')) ?>; background: rgba(37,99,235,0.1);">
                            <i class="bi bi-person-plus"></i> Register
                        </span>
                    <?php endif; ?>
                    <span class="sh-mock-btn primary"
                          style="background: linear-gradient(135deg, <?= e($s('header_gradient_from', '#1B365D')) ?>, <?= e($s('header_gradient_to', '#2563EB')) ?>);">
                        <i class="bi bi-box-arrow-in-right"></i> <?= e($s('header_login_text', 'Login')) ?>
                    </span>
                    <div class="sh-mock-avatar"
                         style="background: linear-gradient(135deg, <?= e($s('header_gradient_from', '#1B365D')) ?>, <?= e($s('header_gradient_to', '#2563EB')) ?>);">
                        U
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="sh-tabs">
        <?php
        $tabs = [
            'brand'      => ['Brand & Logo',  'bi-palette-fill'],
            'colors'     => ['Colors',        'bi-droplet-fill'],
            'navigation' => ['Navigation',    'bi-list-ul'],
            'behavior'   => ['Behavior',      'bi-gear-fill'],
            'topbar'     => ['Top Bar',       'bi-megaphone-fill'],
        ];
        foreach ($tabs as $key => [$label, $icon]):
        ?>
            <a href="?tab=<?= $key ?>" class="sh-tab <?= $activeTab === $key ? 'active' : '' ?>">
                <i class="bi <?= $icon ?>"></i> <?= $label ?>
                <?php if ($key === 'navigation'): ?>
                    <span style="background: rgba(255,255,255,0.25); padding: 1px 7px; border-radius: 20px; font-size: 10.5px; margin-left: 2px;">
                        <?= count($navLinks) ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ============================================================
         TAB: BRAND
         ============================================================ -->
    <?php if ($activeTab === 'brand'): ?>
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="sh-grid-2" style="grid-template-columns: 1.5fr 1fr;">
                <div>
                    <div class="sh-card">
                        <div class="sh-card-head">
                            <h5 class="sh-card-title"><i class="bi bi-briefcase-fill"></i> Brand Information</h5>
                        </div>

                        <div class="sh-grid-2">
                            <div class="sh-fg">
                                <label>Site / Company Name *</label>
                                <input type="text" name="settings[site_name]" required
                                       value="<?= e($s('site_name', 'Work Portal')) ?>">
                            </div>
                            <div class="sh-fg">
                                <label>Tagline</label>
                                <input type="text" name="settings[site_tagline]"
                                       value="<?= e($s('site_tagline')) ?>"
                                       placeholder="e.g. Technology Solutions">
                            </div>
                        </div>

                        <div class="sh-fg">
                            <label>Logo Image URL</label>
                            <input type="text" name="settings[site_logo]"
                                   value="<?= e($s('site_logo')) ?>"
                                   placeholder="https://example.com/logo.png or /uploads/logo.png">
                            <small>Leave blank to use icon below</small>
                        </div>

                        <div class="sh-fg">
                            <label>Favicon URL</label>
                            <input type="text" name="settings[site_favicon]"
                                   value="<?= e($s('site_favicon')) ?>"
                                   placeholder="https://example.com/favicon.ico">
                        </div>
                    </div>

                    <div class="sh-card">
                        <div class="sh-card-head">
                            <h5 class="sh-card-title"><i class="bi bi-grid-1x2-fill"></i> Logo Icon</h5>
                            <span style="font-size: 11.5px; color: #94a3b8;">Used when no image above</span>
                        </div>
                        <div class="sh-icon-picker">
                            <?php foreach ($logoIcons as $ic): ?>
                                <label class="sh-icon-pick" title="<?= $ic ?>">
                                    <input type="radio" name="settings[logo_icon]" value="<?= $ic ?>"
                                           <?= $s('logo_icon', 'bi-kanban-fill') === $ic ? 'checked' : '' ?>>
                                    <span><i class="bi <?= $ic ?>"></i></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="sh-save-bar">
                        <button type="submit" class="sh-btn primary" style="padding: 12px 24px; font-size: 14px;">
                            <i class="bi bi-check-lg"></i> Save Brand
                        </button>
                    </div>
                </div>

                <div>
                    <div class="sh-card" style="position: sticky; top: 80px;">
                        <div class="sh-card-head">
                            <h5 class="sh-card-title"><i class="bi bi-eye"></i> Logo Preview</h5>
                        </div>
                        <div style="background: <?= e($s('header_bg', '#ffffff')) ?>; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <?php if ($s('site_logo')): ?>
                                    <img src="<?= e($s('site_logo')) ?>" style="height: 44px; max-width: 180px;">
                                <?php else: ?>
                                    <div style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, <?= e($s('header_gradient_from', '#1B365D')) ?>, <?= e($s('header_gradient_to', '#2563EB')) ?>); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 22px;">
                                        <i class="bi <?= e($s('logo_icon', 'bi-kanban-fill')) ?>"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight: 800; color: <?= e($s('header_text', '#1B365D')) ?>; font-size: 16px; letter-spacing: -0.3px;">
                                        <?= e($s('site_name', 'Work Portal')) ?>
                                    </div>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                        <?= e($s('site_tagline')) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>

    <!-- ============================================================
         TAB: COLORS
         ============================================================ -->
    <?php if ($activeTab === 'colors'): ?>
        <form method="POST" id="colorsForm">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="sh-card">
                <div class="sh-card-head">
                    <h5 class="sh-card-title"><i class="bi bi-lightning-charge-fill"></i> Quick Presets</h5>
                </div>
                <div class="sh-presets">
                    <?php foreach ($presets as $key => $p): ?>
                        <button type="button" class="sh-preset" onclick="applyPreset(<?= htmlspecialchars(json_encode($p)) ?>)">
                            <div class="sh-preset-swatches">
                                <span style="background: <?= $p['from'] ?>;"></span>
                                <span style="background: <?= $p['to'] ?>;"></span>
                                <span style="background: <?= $p['accent'] ?>;"></span>
                                <span style="background: <?= $p['bg'] ?>; border: 1px solid #e2e8f0;"></span>
                            </div>
                            <div class="sh-preset-label"><?= $p['label'] ?></div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sh-card">
                <div class="sh-card-head">
                    <h5 class="sh-card-title"><i class="bi bi-palette2"></i> Custom Colors</h5>
                </div>

                <div class="sh-grid-3">
                    <div class="sh-fg">
                        <label>Header Background</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('header_bg', '#ffffff')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[header_bg]" value="<?= e($s('header_bg', '#ffffff')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                    </div>
                    <div class="sh-fg">
                        <label>Header Text Color</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('header_text', '#1B365D')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[header_text]" value="<?= e($s('header_text', '#1B365D')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                    </div>
                    <div class="sh-fg">
                        <label>Accent Color</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('header_accent', '#2563EB')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[header_accent]" value="<?= e($s('header_accent', '#2563EB')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                        <small>Active links & highlights</small>
                    </div>
                    <div class="sh-fg">
                        <label>Gradient Start</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('header_gradient_from', '#1B365D')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[header_gradient_from]" value="<?= e($s('header_gradient_from', '#1B365D')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                    </div>
                    <div class="sh-fg">
                        <label>Gradient End</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('header_gradient_to', '#2563EB')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[header_gradient_to]" value="<?= e($s('header_gradient_to', '#2563EB')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                    </div>
                    <div class="sh-fg">
                        <label>Header Style</label>
                        <select name="settings[header_style]">
                            <option value="solid" <?= $s('header_style', 'solid') === 'solid' ? 'selected' : '' ?>>Solid</option>
                            <option value="glass" <?= $s('header_style') === 'glass' ? 'selected' : '' ?>>Glass (Blur)</option>
                        </select>
                        <small>Glass = frosted, translucent</small>
                    </div>
                </div>
            </div>

            <div class="sh-save-bar">
                <button type="submit" class="sh-btn primary" style="padding: 12px 24px; font-size: 14px;">
                    <i class="bi bi-check-lg"></i> Save Colors
                </button>
            </div>
        </form>

        <script src="/work-portal/assets/js/admin-pages/site-header.js"></script>
    <?php endif; ?>

    <!-- ============================================================
         TAB: NAVIGATION
         ============================================================ -->
    <?php if ($activeTab === 'navigation'): ?>
        <div class="sh-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

            <!-- Add / Edit form -->
            <div class="sh-card" style="position: sticky; top: 80px;">
                <div class="sh-card-head">
                    <h5 class="sh-card-title">
                        <i class="bi <?= $editLink ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                        <?= $editLink ? 'Edit Link' : 'Add New Link' ?>
                    </h5>
                </div>

                <form method="POST">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save_link">
                    <input type="hidden" name="id" value="<?= (int)($editLink['id'] ?? 0) ?>">

                    <div class="sh-fg">
                        <label>Label *</label>
                        <input type="text" name="label" required
                               value="<?= e($editLink['label'] ?? '') ?>"
                               placeholder="e.g. About Us">
                    </div>

                    <div class="sh-fg">
                        <label>URL *</label>
                        <input type="text" name="url" required
                               value="<?= e($editLink['url'] ?? '') ?>"
                               placeholder="e.g. about.php">
                    </div>

                    <div class="sh-fg">
                        <label>Icon (optional)</label>
                        <div class="sh-icon-picker">
                            <label class="sh-icon-pick" title="No icon">
                                <input type="radio" name="icon" value=""
                                       <?= empty($editLink['icon']) ? 'checked' : '' ?>>
                                <span style="color:#94a3b8;">—</span>
                            </label>
                            <?php foreach ($icons as $ic): ?>
                                <label class="sh-icon-pick" title="<?= $ic ?>">
                                    <input type="radio" name="icon" value="<?= $ic ?>"
                                           <?= ($editLink['icon'] ?? '') === $ic ? 'checked' : '' ?>>
                                    <span><i class="bi <?= $ic ?>"></i></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="sh-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order"
                               value="<?= (int)($editLink['sort_order'] ?? 0) ?>">
                        <small>Lower number = appears first</small>
                    </div>

                    <label class="sh-toggle" style="margin-bottom: 10px;">
                        <input type="checkbox" name="is_active" value="1"
                               <?= ($editLink['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="sh-toggle-track"></span>
                        <span class="sh-toggle-label">Active (visible on site)</span>
                    </label>

                    <label class="sh-toggle" style="margin-bottom: 18px;">
                        <input type="checkbox" name="open_new_tab" value="1"
                               <?= ($editLink['open_new_tab'] ?? 0) ? 'checked' : '' ?>>
                        <span class="sh-toggle-track"></span>
                        <span class="sh-toggle-label">Open in new tab</span>
                    </label>

                    <button type="submit" class="sh-btn primary" style="width: 100%; justify-content: center;">
                        <i class="bi bi-check-lg"></i>
                        <?= $editLink ? 'Update Link' : 'Add Link' ?>
                    </button>

                    <?php if ($editLink): ?>
                        <a href="?tab=navigation" class="sh-btn" style="width: 100%; justify-content: center; margin-top: 8px;">
                            Cancel
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- List -->
            <div>
                <div class="sh-card">
                    <div class="sh-card-head">
                        <h5 class="sh-card-title">
                            <i class="bi bi-list-ul"></i> Navigation Links
                            <span style="font-size: 11px; background: #eff6ff; color: #1e40af; padding: 3px 10px; border-radius: 20px; margin-left: 6px;">
                                <?= count($navLinks) ?>
                            </span>
                        </h5>
                        <div class="sh-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="navSearch" placeholder="Search links...">
                        </div>
                    </div>

                    <?php if (empty($navLinks)): ?>
                        <div class="sh-empty">
                            <i class="bi bi-list-ul"></i>
                            <h4>No navigation links yet</h4>
                            <p>Add your first link from the form on the left</p>
                        </div>
                    <?php else: ?>
                        <div id="navList">
                            <?php foreach ($navLinks as $link): ?>
                                <div class="sh-nav-item <?= !$link['is_active'] ? 'inactive' : '' ?>"
                                     draggable="true"
                                     data-id="<?= (int)$link['id'] ?>"
                                     data-search="<?= e(strtolower($link['label'] . ' ' . $link['url'])) ?>">

                                    <i class="bi bi-grip-vertical sh-nav-handle"></i>

                                    <div class="sh-nav-icon">
                                        <i class="bi <?= e($link['icon'] ?: 'bi-link-45deg') ?>"></i>
                                    </div>

                                    <div class="sh-nav-info">
                                        <div class="sh-nav-label">
                                            <?= e($link['label']) ?>
                                            <?php if (!$link['is_active']): ?>
                                                <span class="sh-nav-badge inactive">Inactive</span>
                                            <?php endif; ?>
                                            <?php if ($link['open_new_tab']): ?>
                                                <span class="sh-nav-badge newtab">New tab</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="sh-nav-url"><?= e($link['url']) ?></div>
                                    </div>

                                    <div class="sh-nav-actions">
                                        <a href="?edit_link=<?= (int)$link['id'] ?>" class="sh-btn sm icon-only" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('Delete this link?');">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_link">
                                            <input type="hidden" name="id" value="<?= (int)$link['id'] ?>">
                                            <button type="submit" class="sh-btn sm icon-only danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- CSRF for AJAX reorder -->
        <form id="reorderForm" style="display:none;">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="reorder_links">
        </form>

        <script src="/work-portal/assets/js/admin-pages/site-header-2.js"></script>
    <?php endif; ?>

    <!-- ============================================================
         TAB: BEHAVIOR
         ============================================================ -->
    <?php if ($activeTab === 'behavior'): ?>
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="sh-card">
                <div class="sh-card-head">
                    <h5 class="sh-card-title"><i class="bi bi-sliders"></i> Header Behavior</h5>
                </div>

                <div class="sh-grid-2">
                    <label class="sh-toggle">
                        <input type="hidden" name="settings[header_sticky]" value="0">
                        <input type="checkbox" name="settings[header_sticky]" value="1"
                               <?= $s('header_sticky', '1') === '1' ? 'checked' : '' ?>>
                        <span class="sh-toggle-track"></span>
                        <span class="sh-toggle-label">Sticky Header (stays on scroll)</span>
                    </label>

                    <label class="sh-toggle">
                        <input type="hidden" name="settings[header_show_track]" value="0">
                        <input type="checkbox" name="settings[header_show_track]" value="1"
                               <?= $s('header_show_track', '1') === '1' ? 'checked' : '' ?>>
                        <span class="sh-toggle-track"></span>
                        <span class="sh-toggle-label">Show "Track Application" button</span>
                    </label>

                    <label class="sh-toggle">
                        <input type="hidden" name="settings[header_show_register]" value="0">
                        <input type="checkbox" name="settings[header_show_register]" value="1"
                               <?= $s('header_show_register', '1') === '1' ? 'checked' : '' ?>>
                        <span class="sh-toggle-track"></span>
                        <span class="sh-toggle-label">Show "Register" button</span>
                    </label>
                </div>

                <div style="height: 20px;"></div>

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Login Button Text</label>
                        <input type="text" name="settings[header_login_text]"
                               value="<?= e($s('header_login_text', 'Login')) ?>">
                    </div>
                    <div class="sh-fg">
                        <label>Login Button URL</label>
                        <input type="text" name="settings[header_login_link]"
                               value="<?= e($s('header_login_link', 'login.php')) ?>">
                    </div>
                </div>
            </div>

            <div class="sh-save-bar">
                <button type="submit" class="sh-btn primary" style="padding: 12px 24px; font-size: 14px;">
                    <i class="bi bi-check-lg"></i> Save Behavior
                </button>
            </div>
        </form>
    <?php endif; ?>

    <!-- ============================================================
         TAB: TOP BAR
         ============================================================ -->
    <?php if ($activeTab === 'topbar'): ?>
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="sh-card">
                <div class="sh-card-head">
                    <h5 class="sh-card-title"><i class="bi bi-megaphone-fill"></i> Top Notification Bar</h5>
                </div>

                <label class="sh-toggle" style="margin-bottom: 20px;">
                    <input type="hidden" name="settings[topbar_enabled]" value="0">
                    <input type="checkbox" name="settings[topbar_enabled]" value="1"
                           <?= $s('topbar_enabled', '0') === '1' ? 'checked' : '' ?>>
                    <span class="sh-toggle-track"></span>
                    <span class="sh-toggle-label">Enable Top Notification Bar</span>
                </label>

                <div class="sh-fg">
                    <label>Top Bar Message</label>
                    <input type="text" name="settings[topbar_text]"
                           value="<?= e($s('topbar_text')) ?>"
                           placeholder="e.g. 🎉 We're hiring! Join our team">
                </div>

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Link URL</label>
                        <input type="text" name="settings[topbar_link]"
                               value="<?= e($s('topbar_link')) ?>"
                               placeholder="e.g. careers.php">
                    </div>
                    <div class="sh-fg">
                        <label>Background Color</label>
                        <div class="sh-color-input">
                            <input type="color" value="<?= e($s('topbar_bg', '#1B365D')) ?>"
                                   oninput="this.nextElementSibling.value = this.value;">
                            <input type="text" name="settings[topbar_bg]" value="<?= e($s('topbar_bg', '#1B365D')) ?>"
                                   oninput="this.previousElementSibling.value = this.value;">
                        </div>
                    </div>
                </div>

                <div class="sh-fg">
                    <label>Text Color</label>
                    <div class="sh-color-input">
                        <input type="color" value="<?= e($s('topbar_text_color', '#ffffff')) ?>"
                               oninput="this.nextElementSibling.value = this.value;">
                        <input type="text" name="settings[topbar_text_color]" value="<?= e($s('topbar_text_color', '#ffffff')) ?>"
                               oninput="this.previousElementSibling.value = this.value;">
                    </div>
                </div>
            </div>

            <div class="sh-save-bar">
                <button type="submit" class="sh-btn primary" style="padding: 12px 24px; font-size: 14px;">
                    <i class="bi bi-check-lg"></i> Save Top Bar
                </button>
            </div>
        </form>
    <?php endif; ?>

</div>

<div class="sh-toast" id="shToast"></div>

<script src="/work-portal/assets/js/admin-pages/site-header-3.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
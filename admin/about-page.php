<?php
/**
 * About Page Manager — Modern Admin
 * Manage hero, story, stats, values, timeline, team, CTA
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

$success = ''; $error = '';
$activeTab = $_GET['tab'] ?? 'hero';

// ============================================================
// AUTO-SETUP (ensures tables exist)
// ============================================================
function sh_ensure_table($pdo, $table, $sql) {
    try { $pdo->query("SELECT 1 FROM `$table` LIMIT 1"); return true; }
    catch (Exception $e) {
        try { $pdo->exec($sql); return true; } catch (Exception $e2) { return false; }
    }
}
sh_ensure_table($pdo, 'about_page_settings', "CREATE TABLE IF NOT EXISTS about_page_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
sh_ensure_table($pdo, 'about_values', "CREATE TABLE IF NOT EXISTS about_values (
    id INT AUTO_INCREMENT PRIMARY KEY, icon VARCHAR(60) DEFAULT 'bi-star-fill',
    color VARCHAR(20) DEFAULT '#2563EB', title VARCHAR(120) NOT NULL,
    description TEXT, sort_order INT DEFAULT 0, is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
sh_ensure_table($pdo, 'about_milestones', "CREATE TABLE IF NOT EXISTS about_milestones (
    id INT AUTO_INCREMENT PRIMARY KEY, year VARCHAR(10) NOT NULL,
    title VARCHAR(150) NOT NULL, description TEXT,
    icon VARCHAR(60) DEFAULT 'bi-flag-fill', color VARCHAR(20) DEFAULT '#2563EB',
    sort_order INT DEFAULT 0, is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
sh_ensure_table($pdo, 'about_team', "CREATE TABLE IF NOT EXISTS about_team (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
    designation VARCHAR(120), bio VARCHAR(255), photo_url VARCHAR(255),
    linkedin VARCHAR(255), twitter VARCHAR(255),
    sort_order INT DEFAULT 0, is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ============================================================
// HANDLERS
// ============================================================
// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO about_page_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        $pdo->commit();
        $success = 'Saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
    $activeTab = $_POST['__tab'] ?? $activeTab;
}

// Save value
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_value') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'icon'        => trim($_POST['icon'] ?? 'bi-star-fill'),
        'color'       => trim($_POST['color'] ?? '#2563EB'),
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    try {
        if ($id) {
            $pdo->prepare("UPDATE about_values SET icon=?,color=?,title=?,description=?,sort_order=?,is_active=? WHERE id=?")
                ->execute([...array_values($d), $id]);
        } else {
            $pdo->prepare("INSERT INTO about_values (icon,color,title,description,sort_order,is_active) VALUES (?,?,?,?,?,?)")
                ->execute(array_values($d));
        }
        $success = 'Value saved';
    } catch (Exception $e) { $error = $e->getMessage(); }
    $activeTab = 'values';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_value') {
    $pdo->prepare("DELETE FROM about_values WHERE id=?")->execute([(int)$_POST['id']]);
    $success = 'Deleted'; $activeTab = 'values';
}

// Save milestone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_milestone') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'year'        => trim($_POST['year'] ?? ''),
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'icon'        => trim($_POST['icon'] ?? 'bi-flag-fill'),
        'color'       => trim($_POST['color'] ?? '#2563EB'),
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    try {
        if ($id) {
            $pdo->prepare("UPDATE about_milestones SET year=?,title=?,description=?,icon=?,color=?,sort_order=?,is_active=? WHERE id=?")
                ->execute([...array_values($d), $id]);
        } else {
            $pdo->prepare("INSERT INTO about_milestones (year,title,description,icon,color,sort_order,is_active) VALUES (?,?,?,?,?,?,?)")
                ->execute(array_values($d));
        }
        $success = 'Milestone saved';
    } catch (Exception $e) { $error = $e->getMessage(); }
    $activeTab = 'timeline';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_milestone') {
    $pdo->prepare("DELETE FROM about_milestones WHERE id=?")->execute([(int)$_POST['id']]);
    $success = 'Deleted'; $activeTab = 'timeline';
}

// Save team member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_team') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'name'        => trim($_POST['name'] ?? ''),
        'designation' => trim($_POST['designation'] ?? ''),
        'bio'         => trim($_POST['bio'] ?? ''),
        'photo_url'   => trim($_POST['photo_url'] ?? ''),
        'linkedin'    => trim($_POST['linkedin'] ?? ''),
        'twitter'     => trim($_POST['twitter'] ?? ''),
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    try {
        if ($id) {
            $pdo->prepare("UPDATE about_team SET name=?,designation=?,bio=?,photo_url=?,linkedin=?,twitter=?,sort_order=?,is_active=? WHERE id=?")
                ->execute([...array_values($d), $id]);
        } else {
            $pdo->prepare("INSERT INTO about_team (name,designation,bio,photo_url,linkedin,twitter,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?)")
                ->execute(array_values($d));
        }
        $success = 'Team member saved';
    } catch (Exception $e) { $error = $e->getMessage(); }
    $activeTab = 'team';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_team') {
    $pdo->prepare("DELETE FROM about_team WHERE id=?")->execute([(int)$_POST['id']]);
    $success = 'Deleted'; $activeTab = 'team';
}

// ============================================================
// LOAD
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM about_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$values = $pdo->query("SELECT * FROM about_values ORDER BY sort_order, id")->fetchAll();
$milestones = $pdo->query("SELECT * FROM about_milestones ORDER BY sort_order, id")->fetchAll();
$team = $pdo->query("SELECT * FROM about_team ORDER BY sort_order, id")->fetchAll();

$editValue = null; $editMilestone = null; $editTeam = null;
if (!empty($_GET['value_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM about_values WHERE id=?");
    $stmt->execute([(int)$_GET['value_id']]);
    $editValue = $stmt->fetch(); $activeTab = 'values';
}
if (!empty($_GET['milestone_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM about_milestones WHERE id=?");
    $stmt->execute([(int)$_GET['milestone_id']]);
    $editMilestone = $stmt->fetch(); $activeTab = 'timeline';
}
if (!empty($_GET['team_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM about_team WHERE id=?");
    $stmt->execute([(int)$_GET['team_id']]);
    $editTeam = $stmt->fetch(); $activeTab = 'team';
}

$iconOptions = [
    'bi-lightbulb-fill','bi-people-fill','bi-shield-check','bi-rocket-takeoff-fill',
    'bi-trophy-fill','bi-star-fill','bi-heart-fill','bi-fire','bi-lightning-charge-fill',
    'bi-globe','bi-flag-fill','bi-cash-stack','bi-robot','bi-cpu-fill','bi-graph-up-arrow',
    'bi-award-fill','bi-patch-check-fill','bi-briefcase-fill','bi-building-fill','bi-gear-fill',
];

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/about-page.css">

<div class="ab-page">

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

    <div class="ab-hero">
        <div class="ab-hero-inner">
            <div>
                <h1>ℹ️ About Page</h1>
                <p>Hero, story, stats, values, timeline, team — sab yahin se manage karo</p>
            </div>
            <div style="display:flex;gap:10px;">
                <a href="/work-portal/public/about.php" target="_blank" class="ab-hero-btn primary">
                    <i class="bi bi-eye"></i> Preview Page
                </a>
            </div>
        </div>
    </div>

    <div class="ab-tabs">
        <?php
        $tabs = [
            'hero'     => ['Hero',      'bi-stars'],
            'story'    => ['Story',     'bi-book'],
            'stats'    => ['Stats',     'bi-graph-up-arrow'],
            'values'   => ['Values',    'bi-heart-fill', count($values)],
            'timeline' => ['Timeline',  'bi-clock-history', count($milestones)],
            'team'     => ['Team',      'bi-people-fill', count($team)],
            'cta'      => ['CTA',       'bi-megaphone-fill'],
        ];
        foreach ($tabs as $k => $t):
        ?>
            <a href="?tab=<?= $k ?>" class="ab-tab <?= $activeTab === $k ? 'active' : '' ?>">
                <i class="bi <?= $t[1] ?>"></i> <?= $t[0] ?>
                <?php if (isset($t[2])): ?><span class="count"><?= $t[2] ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ============================================================
         HERO TAB
         ============================================================ -->
    <?php if ($activeTab === 'hero'): ?>
    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="__tab" value="hero">

        <div class="ab-card">
            <div class="ab-card-head"><h5 class="ab-card-title"><i class="bi bi-stars"></i> Hero Section</h5></div>

            <div class="ab-fg">
                <label>Badge Text</label>
                <input type="text" name="settings[hero_badge]" value="<?= e($s('hero_badge', 'About Work Portal')) ?>">
            </div>

            <div class="ab-grid-2">
                <div class="ab-fg">
                    <label>Heading Line 1</label>
                    <input type="text" name="settings[hero_title_line1]" value="<?= e($s('hero_title_line1', 'We Build. We Innovate.')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Heading Line 2 (gradient)</label>
                    <input type="text" name="settings[hero_title_line2]" value="<?= e($s('hero_title_line2', 'We Grow Together.')) ?>">
                </div>
            </div>

            <div class="ab-fg">
                <label>Subtitle</label>
                <textarea name="settings[hero_subtitle]"><?= e($s('hero_subtitle')) ?></textarea>
            </div>

            <div class="ab-grid-2">
                <div class="ab-fg">
                    <label>Button 1 Text</label>
                    <input type="text" name="settings[hero_btn1_text]" value="<?= e($s('hero_btn1_text')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Button 1 Link</label>
                    <input type="text" name="settings[hero_btn1_link]" value="<?= e($s('hero_btn1_link')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Button 2 Text</label>
                    <input type="text" name="settings[hero_btn2_text]" value="<?= e($s('hero_btn2_text')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Button 2 Link</label>
                    <input type="text" name="settings[hero_btn2_link]" value="<?= e($s('hero_btn2_link')) ?>">
                </div>
            </div>
        </div>

        <div class="ab-save-bar">
            <button type="submit" class="ab-btn primary" style="padding:12px 24px;font-size:14px;">
                <i class="bi bi-check-lg"></i> Save Hero
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- ============================================================
         STORY TAB
         ============================================================ -->
    <?php if ($activeTab === 'story'): ?>
    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="__tab" value="story">

        <div class="ab-card">
            <div class="ab-card-head"><h5 class="ab-card-title"><i class="bi bi-book"></i> Our Story</h5></div>

            <div class="ab-fg">
                <label>Story Title</label>
                <input type="text" name="settings[story_title]" value="<?= e($s('story_title', 'Our Story')) ?>">
            </div>

            <div class="ab-fg">
                <label>Story Content (HTML allowed)</label>
                <textarea name="settings[story_content]" style="min-height: 280px; font-family: 'SF Mono', Monaco, monospace; font-size: 12.5px;"><?= e($s('story_content')) ?></textarea>
                <small>Use &lt;p&gt;, &lt;h3&gt;, &lt;ul&gt;, &lt;strong&gt; etc.</small>
            </div>
        </div>

        <div class="ab-save-bar">
            <button type="submit" class="ab-btn primary" style="padding:12px 24px;font-size:14px;">
                <i class="bi bi-check-lg"></i> Save Story
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- ============================================================
         STATS TAB
         ============================================================ -->
    <?php if ($activeTab === 'stats'): ?>
    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="__tab" value="stats">

        <div class="ab-card">
            <div class="ab-card-head"><h5 class="ab-card-title"><i class="bi bi-graph-up-arrow"></i> Stats Section</h5></div>

            <div class="ab-grid-2">
                <div class="ab-fg">
                    <label>Section Title</label>
                    <input type="text" name="settings[stats_title]" value="<?= e($s('stats_title', 'By The Numbers')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Section Subtitle</label>
                    <input type="text" name="settings[stats_subtitle]" value="<?= e($s('stats_subtitle')) ?>">
                </div>
            </div>

            <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; padding: 16px; margin-top: 12px;">
                <div style="font-size: 12.5px; color: #0369a1; font-weight: 700; margin-bottom: 8px;">
                    <i class="bi bi-info-circle-fill"></i> Live Stats (auto-calculated)
                </div>
                <div style="font-size: 12px; color: #475569; line-height: 1.7;">
                    Team Members, Departments, Open Roles — ye sab database se auto aayenge. Happy Clients static hai, agar aap chahte ho to isko bhi dynamic bana sakte hain.
                </div>
            </div>
        </div>

        <div class="ab-save-bar">
            <button type="submit" class="ab-btn primary" style="padding:12px 24px;font-size:14px;">
                <i class="bi bi-check-lg"></i> Save Stats
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- ============================================================
         VALUES TAB
         ============================================================ -->
    <?php if ($activeTab === 'values'): ?>
    <div class="ab-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

        <!-- Add/Edit form -->
        <div class="ab-card" style="position: sticky; top: 80px;">
            <div class="ab-card-head">
                <h5 class="ab-card-title">
                    <i class="bi <?= $editValue ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editValue ? 'Edit Value' : 'Add Value' ?>
                </h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_value">
                <input type="hidden" name="id" value="<?= (int)($editValue['id'] ?? 0) ?>">

                <div class="ab-fg">
                    <label>Title *</label>
                    <input type="text" name="title" required value="<?= e($editValue['title'] ?? '') ?>" placeholder="e.g. Innovation First">
                </div>

                <div class="ab-fg">
                    <label>Description</label>
                    <textarea name="description" placeholder="Short description..."><?= e($editValue['description'] ?? '') ?></textarea>
                </div>

                <div class="ab-fg">
                    <label>Icon</label>
                    <div class="ab-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="ab-icon-pick" title="<?= $ic ?>">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editValue['icon'] ?? 'bi-star-fill') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ab-fg">
                    <label>Color</label>
                    <div class="ab-color-input">
                        <input type="color" value="<?= e($editValue['color'] ?? '#2563EB') ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="color" value="<?= e($editValue['color'] ?? '#2563EB') ?>" oninput="this.previousElementSibling.value=this.value">
                    </div>
                </div>

                <div class="ab-grid-2">
                    <div class="ab-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editValue['sort_order'] ?? 0) ?>">
                    </div>
                    <div class="ab-fg">
                        <label>Active</label>
                        <label class="ab-toggle">
                            <input type="checkbox" name="is_active" value="1" <?= ($editValue['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span class="ab-toggle-track"></span>
                            <span class="ab-toggle-label">Show</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="ab-btn primary" style="width:100%; justify-content:center;">
                    <i class="bi bi-check-lg"></i> <?= $editValue ? 'Update' : 'Add' ?>
                </button>
                <?php if ($editValue): ?>
                    <a href="?tab=values" class="ab-btn" style="width:100%; justify-content:center; margin-top:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- List -->
        <div>
            <div class="ab-card">
                <div class="ab-card-head">
                    <h5 class="ab-card-title"><i class="bi bi-heart-fill"></i> Values / Principles</h5>
                </div>

                <?php if (empty($values)): ?>
                    <div class="ab-empty"><i class="bi bi-heart"></i><p>No values yet</p></div>
                <?php else: foreach ($values as $v): ?>
                    <div class="ab-item <?= !$v['is_active'] ? 'inactive' : '' ?>">
                        <div class="ab-item-icon" style="background: <?= e($v['color']) ?>20; color: <?= e($v['color']) ?>;">
                            <i class="bi <?= e($v['icon']) ?>"></i>
                        </div>
                        <div class="ab-item-info">
                            <div class="ab-item-title">
                                <?= e($v['title']) ?>
                                <?php if (!$v['is_active']): ?><span class="ab-badge inactive">Hidden</span><?php endif; ?>
                            </div>
                            <div class="ab-item-sub"><?= e($v['description']) ?></div>
                        </div>
                        <div class="ab-item-actions">
                            <a href="?value_id=<?= (int)$v['id'] ?>" class="ab-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_value">
                                <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                <button class="ab-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================
         TIMELINE TAB
         ============================================================ -->
    <?php if ($activeTab === 'timeline'): ?>
    <div class="ab-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

        <div class="ab-card" style="position: sticky; top: 80px;">
            <div class="ab-card-head">
                <h5 class="ab-card-title">
                    <i class="bi <?= $editMilestone ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editMilestone ? 'Edit Milestone' : 'Add Milestone' ?>
                </h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_milestone">
                <input type="hidden" name="id" value="<?= (int)($editMilestone['id'] ?? 0) ?>">

                <div class="ab-grid-2">
                    <div class="ab-fg">
                        <label>Year *</label>
                        <input type="text" name="year" required value="<?= e($editMilestone['year'] ?? date('Y')) ?>" placeholder="2025">
                    </div>
                    <div class="ab-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editMilestone['sort_order'] ?? 0) ?>">
                    </div>
                </div>

                <div class="ab-fg">
                    <label>Title *</label>
                    <input type="text" name="title" required value="<?= e($editMilestone['title'] ?? '') ?>" placeholder="e.g. Founded">
                </div>

                <div class="ab-fg">
                    <label>Description</label>
                    <textarea name="description"><?= e($editMilestone['description'] ?? '') ?></textarea>
                </div>

                <div class="ab-fg">
                    <label>Icon</label>
                    <div class="ab-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="ab-icon-pick" title="<?= $ic ?>">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editMilestone['icon'] ?? 'bi-flag-fill') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ab-fg">
                    <label>Color</label>
                    <div class="ab-color-input">
                        <input type="color" value="<?= e($editMilestone['color'] ?? '#2563EB') ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="color" value="<?= e($editMilestone['color'] ?? '#2563EB') ?>" oninput="this.previousElementSibling.value=this.value">
                    </div>
                </div>

                <label class="ab-toggle" style="margin-bottom:16px;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editMilestone['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span class="ab-toggle-track"></span>
                    <span class="ab-toggle-label">Active</span>
                </label>

                <button type="submit" class="ab-btn primary" style="width:100%; justify-content:center;">
                    <i class="bi bi-check-lg"></i> <?= $editMilestone ? 'Update' : 'Add' ?>
                </button>
                <?php if ($editMilestone): ?>
                    <a href="?tab=timeline" class="ab-btn" style="width:100%; justify-content:center; margin-top:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div>
            <div class="ab-card">
                <div class="ab-card-head">
                    <h5 class="ab-card-title"><i class="bi bi-clock-history"></i> Timeline / Milestones</h5>
                </div>

                <?php if (empty($milestones)): ?>
                    <div class="ab-empty"><i class="bi bi-clock-history"></i><p>No milestones yet</p></div>
                <?php else: foreach ($milestones as $m): ?>
                    <div class="ab-item <?= !$m['is_active'] ? 'inactive' : '' ?>">
                        <div class="ab-item-icon" style="background: <?= e($m['color']) ?>20; color: <?= e($m['color']) ?>;">
                            <i class="bi <?= e($m['icon']) ?>"></i>
                        </div>
                        <div class="ab-item-info">
                            <div class="ab-item-title">
                                <span style="background:<?= e($m['color']) ?>20; color:<?= e($m['color']) ?>; padding:2px 8px; border-radius:6px; font-family:monospace; font-size:12px;"><?= e($m['year']) ?></span>
                                <?= e($m['title']) ?>
                                <?php if (!$m['is_active']): ?><span class="ab-badge inactive">Hidden</span><?php endif; ?>
                            </div>
                            <div class="ab-item-sub"><?= e($m['description']) ?></div>
                        </div>
                        <div class="ab-item-actions">
                            <a href="?milestone_id=<?= (int)$m['id'] ?>" class="ab-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_milestone">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button class="ab-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================
         TEAM TAB
         ============================================================ -->
    <?php if ($activeTab === 'team'): ?>
    <div class="ab-grid-2" style="grid-template-columns: 400px 1fr; align-items: start;">

        <div class="ab-card" style="position: sticky; top: 80px;">
            <div class="ab-card-head">
                <h5 class="ab-card-title">
                    <i class="bi <?= $editTeam ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editTeam ? 'Edit Member' : 'Add Member' ?>
                </h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_team">
                <input type="hidden" name="id" value="<?= (int)($editTeam['id'] ?? 0) ?>">

                <div class="ab-fg">
                    <label>Full Name *</label>
                    <input type="text" name="name" required value="<?= e($editTeam['name'] ?? '') ?>" placeholder="e.g. Rahul Sharma">
                </div>

                <div class="ab-fg">
                    <label>Designation</label>
                    <input type="text" name="designation" value="<?= e($editTeam['designation'] ?? '') ?>" placeholder="e.g. CEO">
                </div>

                <div class="ab-fg">
                    <label>Short Bio</label>
                    <input type="text" name="bio" value="<?= e($editTeam['bio'] ?? '') ?>" placeholder="One line about them">
                </div>

                <div class="ab-fg">
                    <label>Photo URL</label>
                    <input type="text" name="photo_url" value="<?= e($editTeam['photo_url'] ?? '') ?>" placeholder="https://example.com/photo.jpg">
                    <small>Leave blank for letter avatar</small>
                </div>

                <div class="ab-grid-2">
                    <div class="ab-fg">
                        <label>LinkedIn URL</label>
                        <input type="text" name="linkedin" value="<?= e($editTeam['linkedin'] ?? '') ?>" placeholder="https://linkedin.com/in/...">
                    </div>
                    <div class="ab-fg">
                        <label>Twitter / X URL</label>
                        <input type="text" name="twitter" value="<?= e($editTeam['twitter'] ?? '') ?>" placeholder="https://x.com/...">
                    </div>
                </div>

                <div class="ab-grid-2">
                    <div class="ab-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editTeam['sort_order'] ?? 0) ?>">
                    </div>
                    <div class="ab-fg">
                        <label>Active</label>
                        <label class="ab-toggle">
                            <input type="checkbox" name="is_active" value="1" <?= ($editTeam['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span class="ab-toggle-track"></span>
                            <span class="ab-toggle-label">Show</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="ab-btn primary" style="width:100%; justify-content:center;">
                    <i class="bi bi-check-lg"></i> <?= $editTeam ? 'Update' : 'Add' ?>
                </button>
                <?php if ($editTeam): ?>
                    <a href="?tab=team" class="ab-btn" style="width:100%; justify-content:center; margin-top:8px;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div>
            <div class="ab-card">
                <div class="ab-card-head">
                    <h5 class="ab-card-title"><i class="bi bi-people-fill"></i> Team Members</h5>
                </div>

                <?php if (empty($team)): ?>
                    <div class="ab-empty"><i class="bi bi-people"></i><p>No team members yet</p></div>
                <?php else: foreach ($team as $t): ?>
                    <div class="ab-item <?= !$t['is_active'] ? 'inactive' : '' ?>">
                        <div class="ab-team-photo">
                            <?php if ($t['photo_url']): ?>
                                <img src="<?= e($t['photo_url']) ?>" alt="">
                            <?php else: ?>
                                <?= strtoupper(substr($t['name'], 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div class="ab-item-info">
                            <div class="ab-item-title">
                                <?= e($t['name']) ?>
                                <?php if (!$t['is_active']): ?><span class="ab-badge inactive">Hidden</span><?php endif; ?>
                            </div>
                            <div class="ab-item-sub">
                                <strong><?= e($t['designation']) ?></strong>
                                <?php if ($t['bio']): ?> — <?= e($t['bio']) ?><?php endif; ?>
                            </div>
                        </div>
                        <div class="ab-item-actions">
                            <a href="?team_id=<?= (int)$t['id'] ?>" class="ab-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_team">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="ab-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================
         CTA TAB
         ============================================================ -->
    <?php if ($activeTab === 'cta'): ?>
    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="__tab" value="cta">

        <div class="ab-card">
            <div class="ab-card-head"><h5 class="ab-card-title"><i class="bi bi-megaphone-fill"></i> Call To Action</h5></div>

            <div class="ab-fg">
                <label>CTA Title</label>
                <input type="text" name="settings[cta_title]" value="<?= e($s('cta_title', 'Want to Join Our Team?')) ?>">
            </div>

            <div class="ab-fg">
                <label>CTA Subtitle</label>
                <textarea name="settings[cta_subtitle]"><?= e($s('cta_subtitle')) ?></textarea>
            </div>

            <div class="ab-grid-2">
                <div class="ab-fg">
                    <label>Button Text</label>
                    <input type="text" name="settings[cta_btn_text]" value="<?= e($s('cta_btn_text', 'View Open Positions')) ?>">
                </div>
                <div class="ab-fg">
                    <label>Button Link</label>
                    <input type="text" name="settings[cta_btn_link]" value="<?= e($s('cta_btn_link', 'careers.php')) ?>">
                </div>
            </div>
        </div>

        <div class="ab-save-bar">
            <button type="submit" class="ab-btn primary" style="padding:12px 24px;font-size:14px;">
                <i class="bi bi-check-lg"></i> Save CTA
            </button>
        </div>
    </form>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
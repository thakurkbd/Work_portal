<?php
/**
 * Admin — Manage Careers (v2 FINAL)
 * Tabs: Jobs CRUD + Page Settings
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE: job_openings columns
// ============================================================
function mj_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM job_openings")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        $required = [
            'responsibilities'     => "ALTER TABLE job_openings ADD COLUMN `responsibilities` TEXT NULL",
            'requirements'         => "ALTER TABLE job_openings ADD COLUMN `requirements` TEXT NULL",
            'benefits'             => "ALTER TABLE job_openings ADD COLUMN `benefits` TEXT NULL",
            'education'            => "ALTER TABLE job_openings ADD COLUMN `education` VARCHAR(255) NULL",
            'openings'             => "ALTER TABLE job_openings ADD COLUMN `openings` INT DEFAULT 1",
            'application_deadline' => "ALTER TABLE job_openings ADD COLUMN `application_deadline` DATE NULL",
            'is_featured'          => "ALTER TABLE job_openings ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0",
            'views_count'          => "ALTER TABLE job_openings ADD COLUMN `views_count` INT DEFAULT 0",
            'applications_count'   => "ALTER TABLE job_openings ADD COLUMN `applications_count` INT DEFAULT 0",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
mj_ensure_columns($pdo);

// ============================================================
// AUTO-SETUP: careers_page_settings
// ============================================================
function careers_ensure_settings($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `careers_page_settings` (
                `setting_key`   VARCHAR(80) PRIMARY KEY,
                `setting_value` TEXT,
                `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $defaults = [
            'hero_badge'          => 'Careers',
            'hero_title_line1'    => 'Find Your',
            'hero_title_line2'    => 'Dream Job',
            'hero_subtitle'       => 'Explore exciting opportunities across our departments. Your next big career move starts here.',
            'hero_show_stats'     => '1',
            'hero_stat1_label'    => 'Open Roles',
            'hero_stat2_label'    => 'Departments',
            'hero_stat3_label'    => 'Team Members',
            'hero_stat3_value'    => '100+',

            'filter_search_label' => 'Search',
            'filter_search_ph'    => 'Job title, skills...',
            'filter_dept_label'   => 'Department',
            'filter_type_label'   => 'Type',
            'filter_btn_text'     => 'Search',
            'show_filters'        => '1',

            'results_text'        => 'jobs found',
            'clear_filter_text'   => 'Clear filters',

            'empty_title'         => 'No jobs found',
            'empty_desc'          => 'Try adjusting your filters or search terms.',
            'empty_btn_text'      => 'Reset Filters',

            'widget_enabled'      => '1',
            'card_btn_text'       => 'View Details',
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO careers_page_settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);
    } catch (Exception $e) {}
}
careers_ensure_settings($pdo);

$success = '';
$error   = '';
$tab     = $_GET['tab'] ?? 'jobs';

// ============================================================
// HANDLERS
// ============================================================
// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO careers_page_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        foreach ($_POST['settings'] ?? [] as $k => $v) {
            $stmt->execute([$k, is_array($v) ? json_encode($v) : trim($v)]);
        }
        // Toggles that may not be in POST when unchecked
        foreach (['hero_show_stats','show_filters','widget_enabled'] as $t) {
            if (!isset($_POST['settings'][$t])) {
                $stmt->execute([$t, '0']);
            }
        }
        $pdo->commit();
        $success = 'Page settings saved!';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Save failed: ' . $e->getMessage();
    }
    $tab = 'settings';
}

// Delete job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_job') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        try { $pdo->prepare("UPDATE job_openings SET deleted_at = NOW() WHERE id = ?")->execute([$id]); }
        catch (Exception $e) { $pdo->prepare("DELETE FROM job_openings WHERE id = ?")->execute([$id]); }
        $success = 'Job deleted';
    } catch (Exception $e) { $error = 'Delete failed: ' . $e->getMessage(); }
    $tab = 'jobs';
}

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT status FROM job_openings WHERE id = ?");
        $cur->execute([$id]); $s = $cur->fetchColumn();
        $pdo->prepare("UPDATE job_openings SET status = ? WHERE id = ?")->execute([$s === 'open' ? 'closed' : 'open', $id]);
        $success = 'Status updated';
    } catch (Exception $e) { $error = 'Failed'; }
    $tab = 'jobs';
}

// Toggle featured
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_featured') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_featured FROM job_openings WHERE id = ?");
        $cur->execute([$id]); $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE job_openings SET is_featured = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Unfeatured' : 'Featured';
    } catch (Exception $e) { $error = 'Failed'; }
    $tab = 'jobs';
}

// Duplicate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate_job') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT * FROM job_openings WHERE id = ?");
        $stmt->execute([$id]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($job) {
            unset($job['id']);
            $job['title'] = $job['title'] . ' (Copy)';
            $job['slug']  = $job['slug'] . '-copy-' . time();
            $job['status'] = 'draft';
            $job['posted_at'] = date('Y-m-d H:i:s');
            $cols = array_keys($job);
            $ph = implode(',', array_fill(0, count($cols), '?'));
            $pdo->prepare("INSERT INTO job_openings (" . implode(',', $cols) . ") VALUES ($ph)")->execute(array_values($job));
            $success = 'Job duplicated';
        }
    } catch (Exception $e) { $error = 'Duplicate failed'; }
    $tab = 'jobs';
}

// Bulk action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
    $bulkAction = $_POST['bulk_action'] ?? '';
    if (!empty($ids) && $bulkAction) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            if ($bulkAction === 'open')   { $pdo->prepare("UPDATE job_openings SET status='open' WHERE id IN ($ph)")->execute($ids); $success = count($ids) . ' job(s) opened'; }
            if ($bulkAction === 'close')  { $pdo->prepare("UPDATE job_openings SET status='closed' WHERE id IN ($ph)")->execute($ids); $success = count($ids) . ' job(s) closed'; }
            if ($bulkAction === 'delete') {
                try { $pdo->prepare("UPDATE job_openings SET deleted_at=NOW() WHERE id IN ($ph)")->execute($ids); }
                catch (Exception $e) { $pdo->prepare("DELETE FROM job_openings WHERE id IN ($ph)")->execute($ids); }
                $success = count($ids) . ' job(s) deleted';
            }
        } catch (Exception $e) { $error = 'Bulk failed'; }
    }
    $tab = 'jobs';
}

// ============================================================
// FETCH — JOBS
// ============================================================
$search   = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? '';
$deptFilter = (int)($_GET['dept'] ?? 0);
$typeFilter = $_GET['type'] ?? '';
$featuredFilter = $_GET['featured'] ?? '';
$sortBy   = $_GET['sort'] ?? 'newest';

$where = ["j.deleted_at IS NULL"];
$params = [];
if ($search !== '') {
    $where[] = "(j.title LIKE ? OR j.slug LIKE ? OR j.location LIKE ?)";
    $s = "%$search%"; array_push($params, $s, $s, $s);
}
if ($status !== '')   { $where[] = "j.status = ?"; $params[] = $status; }
if ($deptFilter)      { $where[] = "j.department_id = ?"; $params[] = $deptFilter; }
if ($typeFilter !== '') { $where[] = "j.job_type = ?"; $params[] = $typeFilter; }
if ($featuredFilter === '1') { $where[] = "j.is_featured = 1"; }

$orderBy = 'j.posted_at DESC';
switch ($sortBy) {
    case 'oldest': $orderBy = 'j.posted_at ASC'; break;
    case 'title':  $orderBy = 'j.title ASC'; break;
    case 'applications': $orderBy = 'j.applications_count DESC'; break;
    case 'views':  $orderBy = 'j.views_count DESC'; break;
}

$jobs = [];
try {
    $stmt = $pdo->prepare("
        SELECT j.*, d.name AS dept_name
        FROM job_openings j
        LEFT JOIN departments d ON j.department_id = d.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy
    ");
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $error = 'Fetch failed: ' . $e->getMessage(); }

$departments = [];
try { $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}

$stats = ['total'=>0,'open'=>0,'closed'=>0,'draft'=>0,'featured'=>0,'apps'=>0,'views'=>0];
try {
    $stats['total']  = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE deleted_at IS NULL")->fetchColumn();
    $stats['open']   = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status='open' AND deleted_at IS NULL")->fetchColumn();
    $stats['closed'] = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status='closed' AND deleted_at IS NULL")->fetchColumn();
    $stats['draft']  = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status='draft' AND deleted_at IS NULL")->fetchColumn();
    $stats['featured'] = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE is_featured=1 AND deleted_at IS NULL")->fetchColumn();
    $stats['apps']   = (int)$pdo->query("SELECT COALESCE(SUM(applications_count),0) FROM job_openings WHERE deleted_at IS NULL")->fetchColumn();
    $stats['views']  = (int)$pdo->query("SELECT COALESCE(SUM(views_count),0) FROM job_openings WHERE deleted_at IS NULL")->fetchColumn();
} catch (Exception $e) {}

// ============================================================
// FETCH — SETTINGS
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM careers_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage_career.css">

<div class="mc-page">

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
    <div class="mc-hero">
        <div class="mc-hero-inner">
            <div>
                <h1>💼 Manage Careers</h1>
                <p>Create jobs + customize the public careers page</p>
            </div>
            <div class="mc-hero-actions">
                <a href="/work-portal/public/careers.php" target="_blank" class="mc-hero-btn">
                    <i class="bi bi-eye"></i> View Public
                </a>
                <a href="career-add.php" class="mc-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Add New Job
                </a>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="mc-tabs">
        <a href="?tab=jobs" class="mc-tab <?= $tab === 'jobs' ? 'active' : '' ?>">
            <i class="bi bi-briefcase-fill"></i> Jobs
            <span class="badge"><?= $stats['total'] ?></span>
        </a>
        <a href="?tab=settings" class="mc-tab <?= $tab === 'settings' ? 'active' : '' ?>">
            <i class="bi bi-sliders"></i> Page Settings
        </a>
    </div>

    <?php if ($tab === 'settings'): ?>

        <!-- ============================================
             PAGE SETTINGS
             ============================================ -->
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_settings">

            <!-- HERO -->
            <div class="mc-card">
                <div class="mc-card-head">
                    <h5 class="mc-card-title"><i class="bi bi-stars"></i> Hero Section</h5>
                </div>

                <div class="mc-fg">
                    <label>Badge Text</label>
                    <input type="text" name="settings[hero_badge]" value="<?= htmlspecialchars($s('hero_badge', 'Careers')) ?>">
                    <small>Top small pill text</small>
                </div>

                <div class="mc-grid-2">
                    <div class="mc-fg">
                        <label>Heading Line 1</label>
                        <input type="text" name="settings[hero_title_line1]" value="<?= htmlspecialchars($s('hero_title_line1')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Heading Line 2 (gradient)</label>
                        <input type="text" name="settings[hero_title_line2]" value="<?= htmlspecialchars($s('hero_title_line2')) ?>">
                    </div>
                </div>

                <div class="mc-fg">
                    <label>Subtitle</label>
                    <textarea name="settings[hero_subtitle]"><?= htmlspecialchars($s('hero_subtitle')) ?></textarea>
                </div>

                <label class="mc-toggle" style="margin-bottom: 16px;">
                    <input type="checkbox" name="settings[hero_show_stats]" value="1" <?= $s('hero_show_stats', '1') === '1' ? 'checked' : '' ?>>
                    <span class="mc-toggle-track"></span>
                    <span class="mc-toggle-label">Show Stats Row (Open Roles, Departments, Team)</span>
                </label>

                <div class="mc-grid-3">
                    <div class="mc-fg">
                        <label>Stat 1 Label</label>
                        <input type="text" name="settings[hero_stat1_label]" value="<?= htmlspecialchars($s('hero_stat1_label', 'Open Roles')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Stat 2 Label</label>
                        <input type="text" name="settings[hero_stat2_label]" value="<?= htmlspecialchars($s('hero_stat2_label', 'Departments')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Stat 3 Label + Value</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" name="settings[hero_stat3_label]" value="<?= htmlspecialchars($s('hero_stat3_label', 'Team Members')) ?>" style="flex:1;">
                            <input type="text" name="settings[hero_stat3_value]" value="<?= htmlspecialchars($s('hero_stat3_value', '100+')) ?>" style="width:80px;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTERS -->
            <div class="mc-card">
                <div class="mc-card-head">
                    <h5 class="mc-card-title"><i class="bi bi-funnel-fill"></i> Filter Bar</h5>
                </div>

                <label class="mc-toggle" style="margin-bottom: 16px;">
                    <input type="checkbox" name="settings[show_filters]" value="1" <?= $s('show_filters', '1') === '1' ? 'checked' : '' ?>>
                    <span class="mc-toggle-track"></span>
                    <span class="mc-toggle-label">Show Filter Bar on Public Page</span>
                </label>

                <div class="mc-grid-2">
                    <div class="mc-fg">
                        <label>Search Field Label</label>
                        <input type="text" name="settings[filter_search_label]" value="<?= htmlspecialchars($s('filter_search_label', 'Search')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Search Placeholder</label>
                        <input type="text" name="settings[filter_search_ph]" value="<?= htmlspecialchars($s('filter_search_ph', 'Job title, skills...')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Department Filter Label</label>
                        <input type="text" name="settings[filter_dept_label]" value="<?= htmlspecialchars($s('filter_dept_label', 'Department')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Type Filter Label</label>
                        <input type="text" name="settings[filter_type_label]" value="<?= htmlspecialchars($s('filter_type_label', 'Type')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Search Button Text</label>
                        <input type="text" name="settings[filter_btn_text]" value="<?= htmlspecialchars($s('filter_btn_text', 'Search')) ?>">
                    </div>
                </div>
            </div>

            <!-- RESULTS + EMPTY -->
            <div class="mc-card">
                <div class="mc-card-head">
                    <h5 class="mc-card-title"><i class="bi bi-list-check"></i> Results & Empty State</h5>
                </div>
                <div class="mc-grid-2">
                    <div class="mc-fg">
                        <label>Results Text (suffix)</label>
                        <input type="text" name="settings[results_text]" value="<?= htmlspecialchars($s('results_text', 'jobs found')) ?>">
                        <small>e.g. "12 jobs found"</small>
                    </div>
                    <div class="mc-fg">
                        <label>Clear Filters Text</label>
                        <input type="text" name="settings[clear_filter_text]" value="<?= htmlspecialchars($s('clear_filter_text', 'Clear filters')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Empty State Title</label>
                        <input type="text" name="settings[empty_title]" value="<?= htmlspecialchars($s('empty_title', 'No jobs found')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Empty State Button</label>
                        <input type="text" name="settings[empty_btn_text]" value="<?= htmlspecialchars($s('empty_btn_text', 'Reset Filters')) ?>">
                    </div>
                </div>
                <div class="mc-fg">
                    <label>Empty State Description</label>
                    <textarea name="settings[empty_desc]"><?= htmlspecialchars($s('empty_desc')) ?></textarea>
                </div>
            </div>

            <!-- OTHER -->
            <div class="mc-card">
                <div class="mc-card-head">
                    <h5 class="mc-card-title"><i class="bi bi-gear-fill"></i> Other</h5>
                </div>
                <div class="mc-grid-2">
                    <div class="mc-fg">
                        <label>Card Button Text</label>
                        <input type="text" name="settings[card_btn_text]" value="<?= htmlspecialchars($s('card_btn_text', 'View Details')) ?>">
                    </div>
                    <div class="mc-fg">
                        <label>Job Alert Widget</label>
                        <label class="mc-toggle">
                            <input type="checkbox" name="settings[widget_enabled]" value="1" <?= $s('widget_enabled', '1') === '1' ? 'checked' : '' ?>>
                            <span class="mc-toggle-track"></span>
                            <span class="mc-toggle-label">Show job alert widget</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="mc-save-bar">
                <button type="submit" class="mc-btn primary" style="padding:12px 24px;font-size:14px;">
                    <i class="bi bi-check-lg"></i> Save Settings
                </button>
            </div>
        </form>

    <?php else: ?>

        <!-- ============================================
             JOBS TAB
             ============================================ -->
        <div class="mc-stats">
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #eff6ff; --mc-color: #2563EB;"><i class="bi bi-briefcase-fill"></i></div>
                <div><div class="mc-stat-value"><?= $stats['total'] ?></div><div class="mc-stat-label">Total</div></div>
            </div>
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #d1fae5; --mc-color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
                <div><div class="mc-stat-value"><?= $stats['open'] ?></div><div class="mc-stat-label">Open</div></div>
            </div>
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #fee2e2; --mc-color: #dc2626;"><i class="bi bi-x-circle-fill"></i></div>
                <div><div class="mc-stat-value"><?= $stats['closed'] ?></div><div class="mc-stat-label">Closed</div></div>
            </div>
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #fef3c7; --mc-color: #d97706;"><i class="bi bi-star-fill"></i></div>
                <div><div class="mc-stat-value"><?= $stats['featured'] ?></div><div class="mc-stat-label">Featured</div></div>
            </div>
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #ede9fe; --mc-color: #7c3aed;"><i class="bi bi-file-person-fill"></i></div>
                <div><div class="mc-stat-value"><?= number_format($stats['apps']) ?></div><div class="mc-stat-label">Apps</div></div>
            </div>
            <div class="mc-stat">
                <div class="mc-stat-icon" style="--mc-bg: #e0f2fe; --mc-color: #0284c7;"><i class="bi bi-eye-fill"></i></div>
                <div><div class="mc-stat-value"><?= number_format($stats['views']) ?></div><div class="mc-stat-label">Views</div></div>
            </div>
        </div>

        <form method="GET" class="mc-toolbar">
            <input type="hidden" name="tab" value="jobs">
            <div class="mc-toolbar-left">
                <div class="mc-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" placeholder="Search jobs..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <select name="status" class="mc-filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="open"   <?= $status==='open'?'selected':'' ?>>Open</option>
                    <option value="closed" <?= $status==='closed'?'selected':'' ?>>Closed</option>
                    <option value="draft"  <?= $status==='draft'?'selected':'' ?>>Draft</option>
                </select>
                <select name="dept" class="mc-filter-select" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="type" class="mc-filter-select" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="full_time"  <?= $typeFilter==='full_time'?'selected':'' ?>>Full Time</option>
                    <option value="part_time"  <?= $typeFilter==='part_time'?'selected':'' ?>>Part Time</option>
                    <option value="contract"   <?= $typeFilter==='contract'?'selected':'' ?>>Contract</option>
                    <option value="internship" <?= $typeFilter==='internship'?'selected':'' ?>>Internship</option>
                    <option value="remote"     <?= $typeFilter==='remote'?'selected':'' ?>>Remote</option>
                </select>
                <select name="sort" class="mc-filter-select" onchange="this.form.submit()">
                    <option value="newest" <?= $sortBy==='newest'?'selected':'' ?>>Newest First</option>
                    <option value="oldest" <?= $sortBy==='oldest'?'selected':'' ?>>Oldest First</option>
                    <option value="title"  <?= $sortBy==='title'?'selected':'' ?>>Title A-Z</option>
                    <option value="applications" <?= $sortBy==='applications'?'selected':'' ?>>Most Applications</option>
                    <option value="views"  <?= $sortBy==='views'?'selected':'' ?>>Most Views</option>
                </select>
            </div>
            <div class="mc-toolbar-right" style="flex: 0 0 auto;">
                <button type="submit" class="mc-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
                <?php if ($search || $status || $deptFilter || $typeFilter || $sortBy !== 'newest'): ?>
                    <a href="?tab=jobs" class="mc-btn"><i class="bi bi-x-circle"></i> Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="mc-bulk-bar" id="bulkBar">
            <span class="mc-bulk-count" id="bulkCount">0 selected</span>
            <button type="button" class="mc-btn sm success" onclick="bulkAction('open')"><i class="bi bi-check-circle"></i> Open</button>
            <button type="button" class="mc-btn sm" onclick="bulkAction('close')"><i class="bi bi-x-circle"></i> Close</button>
            <button type="button" class="mc-btn sm danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
            <button type="button" class="mc-btn sm" onclick="clearSelection()" style="margin-left: auto;">Cancel</button>
        </div>

        <div class="mc-table-card">
            <?php if (empty($jobs)): ?>
                <div class="mc-empty">
                    <i class="bi bi-briefcase"></i>
                    <h3>No jobs found</h3>
                    <p><?= ($search || $status || $deptFilter || $typeFilter) ? 'Try adjusting filters' : 'Add your first job opening' ?></p>
                    <a href="career-add.php" class="mc-btn primary" style="margin-top: 16px;"><i class="bi bi-plus-lg"></i> Add New Job</a>
                </div>
            <?php else: ?>
                <form method="POST" id="bulkForm">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="bulk_action">
                    <input type="hidden" name="bulk_action" id="bulkActionInput">
                    <input type="hidden" name="ids" id="bulkIds">

                    <table class="mc-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" class="mc-checkbox" id="selectAll" onchange="toggleAll(this)"></th>
                                <th>Job</th>
                                <th class="mc-meta-col">Details</th>
                                <th class="mc-stats-col">Stats</th>
                                <th>Status</th>
                                <th style="width: 200px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($jobs as $job):
                            $postedDays = floor((time() - strtotime($job['posted_at'])) / 86400);
                            $ago = $postedDays == 0 ? 'Today' : ($postedDays == 1 ? 'Yesterday' : $postedDays . ' days ago');
                        ?>
                            <tr data-id="<?= (int)$job['id'] ?>">
                                <td><input type="checkbox" class="mc-checkbox row-check" value="<?= (int)$job['id'] ?>" onchange="updateSelection()"></td>
                                <td>
                                    <div class="mc-job-cell">
                                        <div class="mc-job-icon"><i class="bi bi-briefcase-fill"></i></div>
                                        <div class="mc-job-info">
                                            <div class="mc-job-title">
                                                <a href="career-edit.php?id=<?= (int)$job['id'] ?>"><?= htmlspecialchars($job['title']) ?></a>
                                                <?php if (!empty($job['is_featured'])): ?>
                                                    <span class="mc-badge featured"><i class="bi bi-star-fill"></i> Featured</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mc-job-dept"><?= htmlspecialchars($job['dept_name'] ?? '—') ?> • <?= htmlspecialchars($job['location'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="mc-meta-col">
                                    <div class="mc-meta-list">
                                        <span><i class="bi bi-tag-fill"></i> <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?></span>
                                        <span><i class="bi bi-briefcase"></i> <?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> yrs</span>
                                        <span><i class="bi bi-clock-history"></i> <?= $ago ?></span>
                                    </div>
                                </td>
                                <td class="mc-stats-col">
                                    <div class="mc-mini-stats">
                                        <div class="mc-mini-stat"><div class="mc-mini-stat-value"><?= (int)($job['applications_count'] ?? 0) ?></div><div class="mc-mini-stat-label">Apps</div></div>
                                        <div class="mc-mini-stat"><div class="mc-mini-stat-value"><?= (int)($job['views_count'] ?? 0) ?></div><div class="mc-mini-stat-label">Views</div></div>
                                    </div>
                                </td>
                                <td>
                                    <?php $statusClass = $job['status'] === 'open' ? 'open' : ($job['status'] === 'closed' ? 'closed' : 'draft'); ?>
                                    <span class="mc-badge <?= $statusClass ?>"><?= ucfirst($job['status']) ?></span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="mc-actions" style="justify-content: flex-end;">
                                        <a href="/work-portal/public/career-detail.php?slug=<?= urlencode($job['slug']) ?>" target="_blank" class="mc-btn sm icon-only" title="Preview"><i class="bi bi-eye"></i></a>
                                        <a href="career-edit.php?id=<?= (int)$job['id'] ?>" class="mc-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <button type="button" class="mc-btn sm icon-only" title="Feature" onclick="doAction('toggle_featured', <?= (int)$job['id'] ?>)"><i class="bi bi-star<?= !empty($job['is_featured']) ? '-fill' : '' ?>"></i></button>
                                        <button type="button" class="mc-btn sm icon-only" title="Toggle Status" onclick="doAction('toggle_status', <?= (int)$job['id'] ?>)"><i class="bi bi-toggle-<?= $job['status'] === 'open' ? 'on' : 'off' ?>"></i></button>
                                        <button type="button" class="mc-btn sm icon-only" title="Duplicate" onclick="doAction('duplicate_job', <?= (int)$job['id'] ?>)"><i class="bi bi-files"></i></button>
                                        <button type="button" class="mc-btn sm icon-only danger" title="Delete" onclick="confirmDelete(<?= (int)$job['id'] ?>, '<?= htmlspecialchars(addslashes($job['title'])) ?>')"><i class="bi bi-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<!-- DELETE MODAL -->
<div class="mc-modal-bg" id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); backdrop-filter: blur(4px); z-index:9500; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:20px; max-width:440px; width:100%; padding:28px; box-shadow:0 30px 60px rgba(15,23,42,0.3);">
        <div style="width:62px; height:62px; border-radius:18px; background:linear-gradient(135deg,#fee2e2,#fecaca); color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:28px; margin:0 auto 16px;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <h3 style="font-size:20px; font-weight:900; text-align:center; color:#0f172a; margin:0 0 8px;">Delete Job?</h3>
        <p id="deleteMsg" style="text-align:center; font-size:14px; color:#64748b; margin:0 0 24px; line-height:1.5;">This action cannot be undone.</p>
        <div style="display:flex; gap:10px;">
            <button type="button" class="mc-btn" onclick="closeDeleteModal()" style="flex:1; justify-content:center; padding:12px;">Cancel</button>
            <button type="button" class="mc-btn danger" onclick="executeDelete()" style="flex:1; justify-content:center; padding:12px;"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<script src="/work-portal/assets/js/admin-pages/manage_career.js"></script>


<?php include __DIR__ . '/../includes/footer.php'; ?>
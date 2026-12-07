<?php
require_once __DIR__ . '/../config/database.php';

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// ============================================================
// FONT CONSISTENCY
// ============================================================
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

// ============================================================
// LOAD PAGE SETTINGS
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM careers_page_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $ex) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$heroBadge       = $s('hero_badge', 'Careers');
$heroTitle1      = $s('hero_title_line1', 'Find Your');
$heroTitle2      = $s('hero_title_line2', 'Dream Job');
$heroSubtitle    = $s('hero_subtitle', 'Explore exciting opportunities across our departments.');
$heroShowStats   = $s('hero_show_stats', '1') === '1';
$stat1Label      = $s('hero_stat1_label', 'Open Roles');
$stat2Label      = $s('hero_stat2_label', 'Departments');
$stat3Label      = $s('hero_stat3_label', 'Team Members');
$stat3Value      = $s('hero_stat3_value', '100+');

$searchLabel     = $s('filter_search_label', 'Search');
$searchPh        = $s('filter_search_ph', 'Job title, skills...');
$deptLabel       = $s('filter_dept_label', 'Department');
$typeLabel       = $s('filter_type_label', 'Type');
$filterBtnText   = $s('filter_btn_text', 'Search');
$showFilters     = $s('show_filters', '1') === '1';

$resultsText     = $s('results_text', 'jobs found');
$clearFilterText = $s('clear_filter_text', 'Clear filters');

$emptyTitle      = $s('empty_title', 'No jobs found');
$emptyDesc       = $s('empty_desc', 'Try adjusting your filters or search terms.');
$emptyBtnText    = $s('empty_btn_text', 'Reset Filters');

$widgetEnabled   = $s('widget_enabled', '1') === '1';
$cardBtnText     = $s('card_btn_text', 'View Details');

// ============================================================
// FILTERS
// ============================================================
$search     = trim($_GET['q']    ?? '');
$deptFilter = (int)($_GET['dept'] ?? 0);
$typeFilter = trim($_GET['type'] ?? '');

$where  = ["j.status = 'open'", "j.deleted_at IS NULL"];
$params = [];
if ($search !== '') {
    $where[] = "(j.title LIKE ? OR j.skills LIKE ? OR j.description LIKE ?)";
    $s1 = "%$search%"; array_push($params, $s1, $s1, $s1);
}
if ($deptFilter)      { $where[] = "j.department_id = ?"; $params[] = $deptFilter; }
if ($typeFilter !== '') { $where[] = "j.job_type = ?"; $params[] = $typeFilter; }

$jobs = [];
try {
    $stmt = $pdo->prepare("
        SELECT j.*, d.name AS dept_name
        FROM job_openings j
        LEFT JOIN departments d ON j.department_id = d.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY j.is_featured DESC, j.posted_at DESC
    ");
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {}

$departments = [];
try { $departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $ex) {}

$totalOpen = 0; $totalDepts = count($departments);
try { $totalOpen = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status='open' AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $ex) {}

$pageTitle  = 'Careers';
$activePage = 'careers';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 { font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif; }
</style>

<!-- HERO -->
<section class="cr-hero">
    <div class="cr-hero-blobs">
        <div class="cr-blob cr-blob-1"></div>
        <div class="cr-blob cr-blob-2"></div>
        <div class="cr-blob cr-blob-3"></div>
    </div>
    <div class="cr-hero-grid"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div class="cr-hero-inner">
            <?php if ($heroBadge): ?>
                <div class="cr-hero-badge">
                    <span class="cr-live-dot"></span>
                    <?= e($heroBadge) ?>
                </div>
            <?php endif; ?>

            <h1 class="cr-hero-title">
                <?= e($heroTitle1) ?> <span class="cr-gradient-text"><?= e($heroTitle2) ?></span>
            </h1>

            <p class="cr-hero-subtitle"><?= e($heroSubtitle) ?></p>

            <?php if ($heroShowStats): ?>
            <div class="cr-hero-stats">
                <div class="cr-hero-stat">
                    <div class="cr-hero-stat-value"><?= $totalOpen ?></div>
                    <div class="cr-hero-stat-label"><?= e($stat1Label) ?></div>
                </div>
                <div class="cr-hero-stat">
                    <div class="cr-hero-stat-value"><?= $totalDepts ?></div>
                    <div class="cr-hero-stat-label"><?= e($stat2Label) ?></div>
                </div>
                <div class="cr-hero-stat">
                    <div class="cr-hero-stat-value"><?= e($stat3Value) ?></div>
                    <div class="cr-hero-stat-label"><?= e($stat3Label) ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FILTERS + JOBS -->
<section class="cr-section">
    <div class="container">

        <?php if ($showFilters): ?>
        <form method="GET" class="cr-filter-bar">
            <div class="cr-filter-grid">
                <div class="cr-filter-field">
                    <label><?= e($searchLabel) ?></label>
                    <div class="cr-input-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" placeholder="<?= e($searchPh) ?>" value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="cr-filter-field">
                    <label><?= e($deptLabel) ?></label>
                    <select name="dept">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cr-filter-field">
                    <label><?= e($typeLabel) ?></label>
                    <select name="type">
                        <option value="">All Types</option>
                        <option value="full_time"  <?= $typeFilter=='full_time'?'selected':'' ?>>Full Time</option>
                        <option value="part_time"  <?= $typeFilter=='part_time'?'selected':'' ?>>Part Time</option>
                        <option value="contract"   <?= $typeFilter=='contract'?'selected':'' ?>>Contract</option>
                        <option value="internship" <?= $typeFilter=='internship'?'selected':'' ?>>Internship</option>
                        <option value="remote"     <?= $typeFilter=='remote'?'selected':'' ?>>Remote</option>
                    </select>
                </div>
                <div class="cr-filter-field cr-filter-actions">
                    <button type="submit" class="cr-btn-primary">
                        <i class="bi bi-search"></i> <?= e($filterBtnText) ?>
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>

        <div class="cr-result-bar">
            <div>
                <strong><?= count($jobs) ?></strong> <?= e($resultsText) ?>
                <?php if ($search || $deptFilter || $typeFilter): ?>
                    <a href="careers.php" class="cr-clear-link">
                        <i class="bi bi-x-circle"></i> <?= e($clearFilterText) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($jobs)): ?>
            <div class="cr-empty">
                <div class="cr-empty-icon"><i class="bi bi-search"></i></div>
                <h3 class="cr-empty-title"><?= e($emptyTitle) ?></h3>
                <p class="cr-empty-desc"><?= e($emptyDesc) ?></p>
                <a href="careers.php" class="cr-btn-primary">
                    <i class="bi bi-arrow-clockwise"></i> <?= e($emptyBtnText) ?>
                </a>
            </div>
        <?php else: ?>
            <div class="cr-jobs-grid">
                <?php foreach ($jobs as $job):
                    $days = floor((time() - strtotime($job['posted_at'])) / 86400);
                    $ago  = $days == 0 ? 'Today' : ($days == 1 ? 'Yesterday' : $days . ' days ago');
                ?>
                    <a href="career-detail.php?slug=<?= urlencode($job['slug']) ?>" class="cr-job-card">
                        <div class="cr-job-glow"></div>
                        <?php if (!empty($job['is_featured'])): ?>
                            <div class="cr-job-badge"><i class="bi bi-star-fill"></i> Featured</div>
                        <?php endif; ?>
                        <div class="cr-job-top">
                            <div class="cr-job-icon"><i class="bi bi-briefcase-fill"></i></div>
                            <span class="cr-job-type"><?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?></span>
                        </div>
                        <h3 class="cr-job-title"><?= e($job['title']) ?></h3>
                        <div class="cr-job-dept"><?= e($job['dept_name'] ?? 'Work Portal') ?></div>
                        <div class="cr-job-meta">
                            <span><i class="bi bi-geo-alt-fill"></i> <?= e($job['location']) ?></span>
                            <span><i class="bi bi-briefcase"></i> <?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> yrs</span>
                            <?php if ($job['salary_min'] > 0): ?>
                                <span><i class="bi bi-cash-stack"></i> ₹<?= number_format($job['salary_min']/100000, 1) ?>-<?= number_format($job['salary_max']/100000, 1) ?> LPA</span>
                            <?php endif; ?>
                        </div>
                        <div class="cr-job-footer">
                            <span class="cr-job-posted"><i class="bi bi-clock-history"></i> <?= $ago ?></span>
                            <span class="cr-job-apply"><?= e($cardBtnText) ?> <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($widgetEnabled): ?>
<section class="cr-section cr-section-alt">
    <div class="container">
        <?php
        $__widgetPath = __DIR__ . '/includes/job-alert-widget.php';
        if (file_exists($__widgetPath)) include $__widgetPath;
        ?>
    </div>
</section>
<?php endif; ?>

<style>
/* (same CSS as previous careers.php — keeping it identical) */
.cr-hero { position: relative; padding: 80px 0 70px; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%); overflow: hidden; }
[data-theme="dark"] .cr-hero { background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%); }
.cr-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.cr-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.4; }
[data-theme="dark"] .cr-blob { opacity: 0.2; }
.cr-blob-1 { width: 500px; height: 500px; background: #2563EB; top: -200px; right: -100px; animation: crFloat 12s ease-in-out infinite; }
.cr-blob-2 { width: 400px; height: 400px; background: #8b5cf6; bottom: -200px; left: -100px; animation: crFloat 15s ease-in-out infinite reverse; }
.cr-blob-3 { width: 300px; height: 300px; background: #10b981; top: 30%; left: 40%; opacity: 0.2; animation: crFloat 18s ease-in-out infinite; }
@keyframes crFloat { 0%,100% { transform: translate(0,0) scale(1); } 33% { transform: translate(40px,-40px) scale(1.1); } 66% { transform: translate(-30px,30px) scale(0.95); } }
.cr-hero-grid { position: absolute; inset: 0; background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; }
[data-theme="dark"] .cr-hero-grid { background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px), linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px); }
.cr-hero-inner { max-width: 800px; }
.cr-hero-badge { display: inline-flex; align-items: center; gap: 10px; padding: 9px 20px; background: #fff; border: 1px solid #e2e8f0; border-radius: 30px; font-size: 13px; font-weight: 600; color: #2563EB; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
[data-theme="dark"] .cr-hero-badge { background: #0f1a2e; border-color: #1e293b; color: #60a5fa; }
.cr-live-dot { width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: crDot 2s infinite; }
@keyframes crDot { 0% { box-shadow: 0 0 0 0 rgba(16,185,129,0.7); } 70% { box-shadow: 0 0 0 10px rgba(16,185,129,0); } 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); } }
.cr-hero-title { font-size: 56px; font-weight: 900; line-height: 1.1; letter-spacing: -2px; color: #0f172a; margin-bottom: 20px; }
[data-theme="dark"] .cr-hero-title { color: #f8fafc; }
.cr-gradient-text { background: linear-gradient(135deg, #2563EB 0%, #8b5cf6 50%, #ec4899 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.cr-hero-subtitle { font-size: 17px; color: #64748b; line-height: 1.7; margin-bottom: 32px; max-width: 620px; }
[data-theme="dark"] .cr-hero-subtitle { color: #94a3b8; }
.cr-hero-stats { display: flex; gap: 16px; flex-wrap: wrap; }
.cr-hero-stat { padding: 14px 22px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); min-width: 110px; }
[data-theme="dark"] .cr-hero-stat { background: #0f1a2e; border-color: #1e293b; }
.cr-hero-stat-value { font-size: 26px; font-weight: 900; color: #2563EB; line-height: 1; letter-spacing: -1px; margin-bottom: 4px; }
.cr-hero-stat-label { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
[data-theme="dark"] .cr-hero-stat-label { color: #94a3b8; }

.cr-section { padding: 40px 0 80px; background: #fff; }
[data-theme="dark"] .cr-section { background: #0a0f1a; }
.cr-section-alt { background: #f8fafc; padding-top: 60px; }
[data-theme="dark"] .cr-section-alt { background: #0f1a2e; }

.cr-filter-bar { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 20px 22px; margin-bottom: 24px; box-shadow: 0 8px 24px rgba(15,36,68,0.06); }
[data-theme="dark"] .cr-filter-bar { background: #0f1a2e; border-color: #1e293b; }
.cr-filter-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr auto; gap: 14px; align-items: end; }
.cr-filter-field { display: flex; flex-direction: column; }
.cr-filter-field label { font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
[data-theme="dark"] .cr-filter-field label { color: #94a3b8; }
.cr-input-wrap { position: relative; }
.cr-input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; pointer-events: none; }
.cr-input-wrap input { width: 100%; padding: 12px 14px 12px 42px; border: 1.5px solid #e2e8f0; border-radius: 11px; font-size: 14px; background: #fff; color: #1e293b; outline: none; font-family: inherit; transition: all 0.18s; }
.cr-filter-field select { width: 100%; padding: 12px 38px 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 11px; font-size: 14px; background: #fff; color: #1e293b; outline: none; font-family: inherit; cursor: pointer; appearance: none; background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='3'><polyline points='6 9 12 15 18 9'/></svg>"); background-repeat: no-repeat; background-position: right 14px center; }
[data-theme="dark"] .cr-input-wrap input, [data-theme="dark"] .cr-filter-field select { background-color: #0a0f1a; border-color: #1e293b; color: #e2e8f0; }
.cr-input-wrap input:focus, .cr-filter-field select:focus { border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.12); }
.cr-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 26px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; border: none; border-radius: 11px; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none; transition: all 0.25s; box-shadow: 0 8px 20px rgba(37,99,235,0.3); white-space: nowrap; font-family: inherit; }
.cr-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(37,99,235,0.4); color: #fff; }

.cr-result-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; padding: 0 4px; font-size: 14px; color: #64748b; }
[data-theme="dark"] .cr-result-bar { color: #94a3b8; }
.cr-result-bar strong { color: #0f172a; font-weight: 800; }
[data-theme="dark"] .cr-result-bar strong { color: #f8fafc; }
.cr-clear-link { color: #2563EB; text-decoration: none; font-weight: 700; margin-left: 12px; display: inline-flex; align-items: center; gap: 4px; transition: gap 0.2s; }
.cr-clear-link:hover { gap: 8px; color: #1B365D; }

.cr-jobs-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 22px; }
.cr-job-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 26px; text-decoration: none; color: inherit; position: relative; overflow: hidden; transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; }
[data-theme="dark"] .cr-job-card { background: #0f1a2e; border-color: #1e293b; }
.cr-job-card:hover { transform: translateY(-6px); box-shadow: 0 25px 50px rgba(15,36,68,0.15); border-color: transparent; }
.cr-job-glow { position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #2563EB, #8b5cf6, #ec4899); transform: scaleX(0); transform-origin: left; transition: transform 0.4s; }
.cr-job-card:hover .cr-job-glow { transform: scaleX(1); }
.cr-job-badge { position: absolute; top: 18px; right: 18px; background: linear-gradient(135deg, #fef3c7, #fde68a); color: #92400e; padding: 4px 10px; border-radius: 20px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 4px; }
.cr-job-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
.cr-job-icon { width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 8px 20px rgba(37,99,235,0.3); transition: transform 0.3s; }
.cr-job-card:hover .cr-job-icon { transform: scale(1.1) rotate(-5deg); }
.cr-job-type { padding: 6px 14px; background: rgba(37,99,235,0.1); color: #2563EB; border-radius: 20px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; }
[data-theme="dark"] .cr-job-type { background: rgba(37,99,235,0.2); color: #93c5fd; }
.cr-job-title { font-size: 19px; font-weight: 800; color: #0f172a; margin-bottom: 6px; line-height: 1.3; letter-spacing: -0.3px; }
[data-theme="dark"] .cr-job-title { color: #f8fafc; }
.cr-job-dept { font-size: 13.5px; color: #64748b; margin-bottom: 18px; font-weight: 500; }
[data-theme="dark"] .cr-job-dept { color: #94a3b8; }
.cr-job-meta { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px dashed #e2e8f0; }
[data-theme="dark"] .cr-job-meta { border-color: #1e293b; }
.cr-job-meta span { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; color: #64748b; font-weight: 500; }
[data-theme="dark"] .cr-job-meta span { color: #94a3b8; }
.cr-job-meta i { color: #2563EB; }
.cr-job-footer { display: flex; justify-content: space-between; align-items: center; margin-top: auto; }
.cr-job-posted { font-size: 12px; color: #94a3b8; display: inline-flex; align-items: center; gap: 5px; }
.cr-job-apply { color: #2563EB; font-weight: 800; font-size: 13.5px; display: inline-flex; align-items: center; gap: 6px; transition: gap 0.25s; }
.cr-job-card:hover .cr-job-apply { gap: 12px; }

.cr-empty { text-align: center; padding: 80px 20px; background: #fff; border-radius: 20px; border: 1px solid #e2e8f0; }
[data-theme="dark"] .cr-empty { background: #0f1a2e; border-color: #1e293b; }
.cr-empty-icon { width: 96px; height: 96px; border-radius: 24px; background: linear-gradient(135deg, #eff6ff, #dbeafe); color: #2563EB; display: flex; align-items: center; justify-content: center; font-size: 42px; margin: 0 auto 20px; }
[data-theme="dark"] .cr-empty-icon { background: rgba(37,99,235,0.15); }
.cr-empty-title { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
[data-theme="dark"] .cr-empty-title { color: #f8fafc; }
.cr-empty-desc { color: #64748b; font-size: 14.5px; margin-bottom: 24px; }
[data-theme="dark"] .cr-empty-desc { color: #94a3b8; }

@media (max-width: 991px) {
    .cr-hero-title { font-size: 40px; letter-spacing: -1.5px; }
    .cr-filter-grid { grid-template-columns: 1fr 1fr; }
    .cr-filter-actions { grid-column: 1 / -1; }
    .cr-btn-primary { width: 100%; }
}
@media (max-width: 576px) {
    .cr-hero { padding: 50px 0 40px; }
    .cr-hero-title { font-size: 32px; letter-spacing: -1px; }
    .cr-filter-grid { grid-template-columns: 1fr; }
    .cr-jobs-grid { grid-template-columns: 1fr; }
    .cr-result-bar { flex-direction: column; align-items: flex-start; gap: 8px; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
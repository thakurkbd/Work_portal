<?php
/**
 * Public Career Detail Page — Final
 * - Modern hero + job info + apply CTA
 * - Related jobs
 * - Share buttons
 * - Dark mode + responsive
 * - Font consistency with index.php
 */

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
// LOAD JOB
// ============================================================
$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: careers.php');
    exit;
}

$job = null;
try {
    $stmt = $pdo->prepare("
        SELECT j.*, d.name AS dept_name
        FROM job_openings j
        LEFT JOIN departments d ON j.department_id = d.id
        WHERE j.slug = ? AND j.deleted_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $ex) {}

if (!$job) {
    http_response_code(404);
    $pageTitle = 'Job Not Found';
    $activePage = 'careers';
    include __DIR__ . '/includes/header.php';
    ?>
    <style>
    body { font-family: '<?= e($__bodyFont) ?>', sans-serif; font-size: <?= $__baseFontSize ?>px; }
    </style>
    <section style="padding: 100px 0; text-align: center;">
        <div class="container">
            <div style="font-size: 80px; color: #cbd5e1; margin-bottom: 20px;"><i class="bi bi-briefcase"></i></div>
            <h1 style="font-size: 32px; font-weight: 900; margin-bottom: 12px; color: #0f172a;">Job Not Found</h1>
            <p style="color: #64748b; margin-bottom: 24px;">This position may have been closed or removed.</p>
            <a href="careers.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 13px 26px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; border-radius: 12px; font-weight: 700; text-decoration: none;">
                <i class="bi bi-arrow-left"></i> Browse All Jobs
            </a>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// ============================================================
// RELATED JOBS (same department)
// ============================================================
$related = [];
try {
    $stmt = $pdo->prepare("
        SELECT j.*, d.name AS dept_name
        FROM job_openings j
        LEFT JOIN departments d ON j.department_id = d.id
        WHERE j.status = 'open' AND j.deleted_at IS NULL
          AND j.id != ?
          AND (j.department_id = ? OR j.department_id IS NULL)
        ORDER BY j.is_featured DESC, j.posted_at DESC
        LIMIT 3
    ");
    $stmt->execute([$job['id'], $job['department_id'] ?? 0]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no related, fetch any 3 latest
    if (empty($related)) {
        $stmt = $pdo->prepare("
            SELECT j.*, d.name AS dept_name
            FROM job_openings j
            LEFT JOIN departments d ON j.department_id = d.id
            WHERE j.status = 'open' AND j.deleted_at IS NULL AND j.id != ?
            ORDER BY j.is_featured DESC, j.posted_at DESC
            LIMIT 3
        ");
        $stmt->execute([$job['id']]);
        $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $ex) {}

// Posted ago
$days = floor((time() - strtotime($job['posted_at'])) / 86400);
$postedAgo = $days == 0 ? 'Today' : ($days == 1 ? 'Yesterday' : $days . ' days ago');

// Deadline
$deadline = !empty($job['application_deadline']) ? date('d M Y', strtotime($job['application_deadline'])) : null;
$deadlineSoon = $deadline && strtotime($job['application_deadline']) - time() < 7 * 86400;

// Skills
$skills = !empty($job['skills']) ? array_filter(array_map('trim', explode(',', $job['skills']))) : [];

// Responsibilities / requirements — may be newline separated or HTML
$responsibilities = !empty($job['responsibilities']) ? $job['responsibilities'] : '';
$requirements     = !empty($job['requirements'])     ? $job['requirements']     : '';
$benefits         = !empty($job['benefits'])         ? $job['benefits']         : '';

// Format helpers
function format_section($content) {
    if (empty($content)) return '';
    // If already contains HTML tags, return as-is
    if (strip_tags($content) !== $content) return $content;
    // Otherwise, treat as newline-separated list
    $lines = array_filter(array_map('trim', explode("\n", $content)));
    if (empty($lines)) return '';
    $html = '<ul class="cr-detail-list">';
    foreach ($lines as $line) {
        $line = ltrim($line, "-•* \t");
        if ($line) $html .= '<li>' . htmlspecialchars($line) . '</li>';
    }
    $html .= '</ul>';
    return $html;
}

$pageTitle  = $job['title'] . ' — Careers';
$activePage = 'careers';
include __DIR__ . '/includes/header.php';
?>

<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="cd-hero">
    <div class="cd-hero-blobs">
        <div class="cd-blob cd-blob-1"></div>
        <div class="cd-blob cd-blob-2"></div>
    </div>
    <div class="cd-hero-grid"></div>

    <div class="container" style="position:relative;z-index:1;">

        <!-- Breadcrumb -->
        <nav class="cd-breadcrumb">
            <a href="index.php">Home</a>
            <i class="bi bi-chevron-right"></i>
            <a href="careers.php">Careers</a>
            <i class="bi bi-chevron-right"></i>
            <span><?= e($job['title']) ?></span>
        </nav>

        <div class="cd-hero-content">
            <div class="cd-hero-icon">
                <i class="bi bi-briefcase-fill"></i>
            </div>

            <div class="cd-hero-text">
                <?php if (!empty($job['is_featured'])): ?>
                    <span class="cd-featured-badge"><i class="bi bi-star-fill"></i> Featured</span>
                <?php endif; ?>

                <h1 class="cd-job-title"><?= e($job['title']) ?></h1>

                <div class="cd-job-meta-top">
                    <span><i class="bi bi-building"></i> <?= e($job['dept_name'] ?? 'Work Portal') ?></span>
                    <span><i class="bi bi-geo-alt-fill"></i> <?= e($job['location']) ?></span>
                    <span><i class="bi bi-clock-history"></i> Posted <?= $postedAgo ?></span>
                </div>

                <div class="cd-hero-chips">
                    <span class="cd-chip cd-chip-blue">
                        <i class="bi bi-briefcase"></i>
                        <?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?>
                    </span>
                    <span class="cd-chip cd-chip-purple">
                        <i class="bi bi-bar-chart"></i>
                        <?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> yrs
                    </span>
                    <?php if (!empty($job['salary_min']) && $job['salary_min'] > 0): ?>
                        <span class="cd-chip cd-chip-green">
                            <i class="bi bi-cash-stack"></i>
                            ₹<?= number_format($job['salary_min']/100000, 1) ?>-<?= number_format($job['salary_max']/100000, 1) ?> LPA
                        </span>
                    <?php endif; ?>
                    <?php if ($deadline): ?>
                        <span class="cd-chip <?= $deadlineSoon ? 'cd-chip-red' : 'cd-chip-amber' ?>">
                            <i class="bi bi-calendar-event"></i>
                            Apply by <?= $deadline ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     MAIN CONTENT
     ============================================================ -->
<section class="cd-section">
    <div class="container">
        <div class="cd-layout">

            <!-- ========== MAIN COLUMN ========== -->
            <div class="cd-main">

                <?php if (!empty($job['description'])): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-info-circle-fill"></i></div>
                        <h2 class="cd-card-title">About This Role</h2>
                    </div>
                    <div class="cd-card-body cd-rich-text">
                        <?php
                        $desc = $job['description'];
                        if (strip_tags($desc) === $desc) {
                            echo '<p>' . nl2br(htmlspecialchars($desc)) . '</p>';
                        } else {
                            echo $desc;
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($responsibilities)): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-check2-square"></i></div>
                        <h2 class="cd-card-title">Key Responsibilities</h2>
                    </div>
                    <div class="cd-card-body">
                        <?= format_section($responsibilities) ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($requirements)): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-person-check-fill"></i></div>
                        <h2 class="cd-card-title">Requirements</h2>
                    </div>
                    <div class="cd-card-body">
                        <?= format_section($requirements) ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($benefits)): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-gift-fill"></i></div>
                        <h2 class="cd-card-title">What We Offer</h2>
                    </div>
                    <div class="cd-card-body">
                        <?= format_section($benefits) ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($skills)): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-tags-fill"></i></div>
                        <h2 class="cd-card-title">Skills & Technologies</h2>
                    </div>
                    <div class="cd-card-body">
                        <div class="cd-skills-wrap">
                            <?php foreach ($skills as $sk): ?>
                                <span class="cd-skill-tag"><i class="bi bi-check-circle-fill"></i> <?= e($sk) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['education']) || !empty($job['experience_min'])): ?>
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        <h2 class="cd-card-title">Qualification</h2>
                    </div>
                    <div class="cd-card-body">
                        <div class="cd-qual-grid">
                            <?php if (!empty($job['education'])): ?>
                            <div class="cd-qual-item">
                                <div class="cd-qual-icon"><i class="bi bi-book"></i></div>
                                <div>
                                    <div class="cd-qual-label">Education</div>
                                    <div class="cd-qual-value"><?= e($job['education']) ?></div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="cd-qual-item">
                                <div class="cd-qual-icon"><i class="bi bi-briefcase"></i></div>
                                <div>
                                    <div class="cd-qual-label">Experience</div>
                                    <div class="cd-qual-value"><?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> years</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Share -->
                <div class="cd-card">
                    <div class="cd-card-head">
                        <div class="cd-card-icon"><i class="bi bi-share-fill"></i></div>
                        <h2 class="cd-card-title">Share This Job</h2>
                    </div>
                    <div class="cd-card-body">
                        <div class="cd-share">
                            <?php $shareUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>
                            <a href="https://wa.me/?text=<?= urlencode($job['title'] . ' — ' . $shareUrl) ?>" target="_blank" rel="noopener" class="cd-share-btn cd-share-wa">
                                <i class="bi bi-whatsapp"></i> WhatsApp
                            </a>
                            <a href="https://twitter.com/intent/tweet?text=<?= urlencode($job['title']) ?>&url=<?= urlencode($shareUrl) ?>" target="_blank" rel="noopener" class="cd-share-btn cd-share-tw">
                                <i class="bi bi-twitter-x"></i> Twitter
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($shareUrl) ?>" target="_blank" rel="noopener" class="cd-share-btn cd-share-li">
                                <i class="bi bi-linkedin"></i> LinkedIn
                            </a>
                            <a href="mailto:?subject=<?= urlencode($job['title']) ?>&body=<?= urlencode('Check out this job: ' . $shareUrl) ?>" class="cd-share-btn cd-share-em">
                                <i class="bi bi-envelope-fill"></i> Email
                            </a>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ========== SIDEBAR ========== -->
            <div class="cd-sidebar">

                <!-- Apply Box -->
                <div class="cd-apply-card">
                    <div class="cd-apply-header">
                        <div class="cd-apply-badge">
                            <i class="bi bi-lightning-charge-fill"></i> Act Fast
                        </div>
                        <h3 class="cd-apply-title">Ready to Apply?</h3>
                        <p class="cd-apply-sub">Submit your application in under 2 minutes</p>
                    </div>

                    <div class="cd-apply-body">
                        <?php if ($deadline): ?>
                        <div class="cd-apply-row <?= $deadlineSoon ? 'cd-apply-urgent' : '' ?>">
                            <i class="bi bi-calendar-event-fill"></i>
                            <div>
                                <div class="cd-apply-row-label">Deadline</div>
                                <div class="cd-apply-row-value"><?= $deadline ?><?= $deadlineSoon ? ' (Soon!)' : '' ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="cd-apply-row">
                            <i class="bi bi-people-fill"></i>
                            <div>
                                <div class="cd-apply-row-label">Openings</div>
                                <div class="cd-apply-row-value"><?= (int)($job['openings'] ?? 1) ?> position<?= (int)($job['openings'] ?? 1) !== 1 ? 's' : '' ?></div>
                            </div>
                        </div>

                        <div class="cd-apply-row">
                            <i class="bi bi-geo-alt-fill"></i>
                            <div>
                                <div class="cd-apply-row-label">Location</div>
                                <div class="cd-apply-row-value"><?= e($job['location']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="cd-apply-footer">
                        <a href="apply.php?slug=<?= urlencode($job['slug']) ?>" class="cd-apply-btn">
                            <i class="bi bi-send-fill"></i> Apply Now
                        </a>
                        <div class="cd-apply-note">
                            <i class="bi bi-shield-check"></i> Your data is safe with us
                        </div>
                    </div>
                </div>

                <!-- Quick Info -->
                <div class="cd-info-card">
                    <h4 class="cd-info-title">Quick Info</h4>
                    <div class="cd-info-list">
                        <div class="cd-info-row">
                            <span class="cd-info-label">Department</span>
                            <span class="cd-info-value"><?= e($job['dept_name'] ?? '—') ?></span>
                        </div>
                        <div class="cd-info-row">
                            <span class="cd-info-label">Job Type</span>
                            <span class="cd-info-value"><?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?></span>
                        </div>
                        <div class="cd-info-row">
                            <span class="cd-info-label">Experience</span>
                            <span class="cd-info-value"><?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> yrs</span>
                        </div>
                        <?php if (!empty($job['salary_min']) && $job['salary_min'] > 0): ?>
                        <div class="cd-info-row">
                            <span class="cd-info-label">Salary</span>
                            <span class="cd-info-value">₹<?= number_format($job['salary_min']/100000, 1) ?>-<?= number_format($job['salary_max']/100000, 1) ?> LPA</span>
                        </div>
                        <?php endif; ?>
                        <div class="cd-info-row">
                            <span class="cd-info-label">Posted</span>
                            <span class="cd-info-value"><?= $postedAgo ?></span>
                        </div>
                    </div>
                </div>

                <!-- Help Card -->
                <div class="cd-help-card">
                    <div class="cd-help-icon"><i class="bi bi-chat-dots-fill"></i></div>
                    <h4 class="cd-help-title">Need Help?</h4>
                    <p class="cd-help-text">Have questions about this role? Reach out to our HR team.</p>
                    <a href="contact.php" class="cd-help-btn">
                        Contact HR <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($related)): ?>
<!-- ============================================================
     RELATED JOBS
     ============================================================ -->
<section class="cd-related-section">
    <div class="container">
        <div class="cd-related-head">
            <div>
                <span class="cd-related-label"><i class="bi bi-lightning-fill"></i> Similar Roles</span>
                <h2 class="cd-related-title">You Might Also Like</h2>
            </div>
            <a href="careers.php" class="cd-related-link">
                View All Jobs <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="cd-related-grid">
            <?php foreach ($related as $rJob): 
                $rDays = floor((time() - strtotime($rJob['posted_at'])) / 86400);
                $rAgo  = $rDays == 0 ? 'Today' : ($rDays == 1 ? 'Yesterday' : $rDays . ' days ago');
            ?>
                <a href="career-detail.php?slug=<?= urlencode($rJob['slug']) ?>" class="cd-related-card">
                    <div class="cd-related-icon"><i class="bi bi-briefcase-fill"></i></div>
                    <div class="cd-related-info">
                        <h3 class="cd-related-job-title"><?= e($rJob['title']) ?></h3>
                        <div class="cd-related-job-dept"><?= e($rJob['dept_name'] ?? 'Work Portal') ?></div>
                        <div class="cd-related-job-meta">
                            <span><i class="bi bi-geo-alt-fill"></i> <?= e($rJob['location']) ?></span>
                            <span><i class="bi bi-clock-history"></i> <?= $rAgo ?></span>
                        </div>
                    </div>
                    <i class="bi bi-arrow-right cd-related-arrow"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     STYLES
     ============================================================ -->
<style>
/* ============================================================
   CAREER DETAIL PAGE
   ============================================================ */

/* ---------- HERO ---------- */
.cd-hero {
    position: relative;
    padding: 50px 0 60px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .cd-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}
.cd-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.cd-blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.35; }
[data-theme="dark"] .cd-blob { opacity: 0.18; }
.cd-blob-1 { width: 450px; height: 450px; background: #2563EB; top: -180px; right: -80px; animation: cdFloat 12s ease-in-out infinite; }
.cd-blob-2 { width: 350px; height: 350px; background: #8b5cf6; bottom: -150px; left: -80px; animation: cdFloat 15s ease-in-out infinite reverse; }
@keyframes cdFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    50% { transform: translate(30px,-30px) scale(1.1); }
}
.cd-hero-grid {
    position: absolute; inset: 0;
    background-image: linear-gradient(rgba(37,99,235,0.03) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(37,99,235,0.03) 1px, transparent 1px);
    background-size: 60px 60px; pointer-events: none;
}
[data-theme="dark"] .cd-hero-grid {
    background-image: linear-gradient(rgba(96,165,250,0.06) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(96,165,250,0.06) 1px, transparent 1px);
}

/* Breadcrumb */
.cd-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 24px;
    font-size: 13px;
    flex-wrap: wrap;
}
.cd-breadcrumb a {
    color: #64748b;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s;
}
.cd-breadcrumb a:hover { color: #2563EB; }
.cd-breadcrumb i { color: #cbd5e1; font-size: 10px; }
.cd-breadcrumb span {
    color: #2563EB;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 300px;
}
[data-theme="dark"] .cd-breadcrumb a { color: #94a3b8; }
[data-theme="dark"] .cd-breadcrumb span { color: #60a5fa; }

/* Hero content */
.cd-hero-content {
    display: flex;
    gap: 24px;
    align-items: flex-start;
}
.cd-hero-icon {
    width: 80px; height: 80px;
    border-radius: 20px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
    box-shadow: 0 12px 30px rgba(37,99,235,0.35);
    flex-shrink: 0;
}
.cd-hero-text { flex: 1; min-width: 0; }

.cd-featured-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
}

.cd-job-title {
    font-size: 40px;
    font-weight: 900;
    line-height: 1.15;
    letter-spacing: -1.5px;
    color: #0f172a;
    margin-bottom: 12px;
}
[data-theme="dark"] .cd-job-title { color: #f8fafc; }

.cd-job-meta-top {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
    font-size: 14px;
    color: #64748b;
    font-weight: 500;
}
[data-theme="dark"] .cd-job-meta-top { color: #94a3b8; }
.cd-job-meta-top span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.cd-job-meta-top i { color: #2563EB; font-size: 15px; }

.cd-hero-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.cd-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
}
.cd-chip-blue   { background: rgba(37,99,235,0.1);  color: #2563EB; }
.cd-chip-purple { background: rgba(139,92,246,0.1); color: #7c3aed; }
.cd-chip-green  { background: rgba(16,185,129,0.1); color: #059669; }
.cd-chip-amber  { background: rgba(245,158,11,0.12); color: #d97706; }
.cd-chip-red    { background: rgba(220,38,38,0.1);   color: #dc2626; }
[data-theme="dark"] .cd-chip-blue   { background: rgba(37,99,235,0.2);  color: #93c5fd; }
[data-theme="dark"] .cd-chip-purple { background: rgba(139,92,246,0.2); color: #c4b5fd; }
[data-theme="dark"] .cd-chip-green  { background: rgba(16,185,129,0.2); color: #6ee7b7; }
[data-theme="dark"] .cd-chip-amber  { background: rgba(245,158,11,0.2); color: #fcd34d; }
[data-theme="dark"] .cd-chip-red    { background: rgba(220,38,38,0.2);  color: #fca5a5; }

/* ---------- SECTIONS ---------- */
.cd-section { padding: 60px 0 80px; background: #fff; }
[data-theme="dark"] .cd-section { background: #0a0f1a; }

.cd-layout {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 32px;
    align-items: start;
}

/* ---------- MAIN COLUMN CARDS ---------- */
.cd-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 28px 30px;
    margin-bottom: 20px;
    transition: box-shadow 0.2s;
}
[data-theme="dark"] .cd-card { background: #0f1a2e; border-color: #1e293b; }
.cd-card:hover { box-shadow: 0 12px 32px rgba(15,36,68,0.06); }

.cd-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
}
[data-theme="dark"] .cd-card-head { border-color: #1e293b; }
.cd-card-icon {
    width: 42px; height: 42px;
    border-radius: 12px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    color: #2563EB;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}
[data-theme="dark"] .cd-card-icon { background: rgba(37,99,235,0.15); }
.cd-card-title {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
    letter-spacing: -0.3px;
}
[data-theme="dark"] .cd-card-title { color: #f8fafc; }

.cd-card-body { color: #334155; font-size: 15px; line-height: 1.75; }
[data-theme="dark"] .cd-card-body { color: #cbd5e1; }
.cd-card-body p { margin: 0 0 14px; }
.cd-card-body p:last-child { margin-bottom: 0; }

/* Rich text (from HTML) */
.cd-rich-text h2, .cd-rich-text h3 {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    margin: 20px 0 10px;
}
[data-theme="dark"] .cd-rich-text h2,
[data-theme="dark"] .cd-rich-text h3 { color: #f8fafc; }
.cd-rich-text ul, .cd-rich-text ol {
    padding-left: 22px;
    margin: 0 0 14px;
}
.cd-rich-text li { margin-bottom: 8px; }

/* List (from plain text) */
.cd-detail-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.cd-detail-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px dashed #f1f5f9;
    font-size: 14.5px;
    color: #334155;
    line-height: 1.6;
}
[data-theme="dark"] .cd-detail-list li {
    border-color: #1e293b;
    color: #cbd5e1;
}
.cd-detail-list li:last-child { border-bottom: none; }
.cd-detail-list li::before {
    content: '\F26E';
    font-family: 'bootstrap-icons';
    color: #10b981;
    font-size: 15px;
    flex-shrink: 0;
    margin-top: 3px;
}

/* Skills */
.cd-skills-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.cd-skill-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    color: #0369a1;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.2s;
}
.cd-skill-tag:hover {
    background: #0369a1;
    color: #fff;
    border-color: #0369a1;
    transform: translateY(-2px);
}
.cd-skill-tag i { font-size: 12px; }
[data-theme="dark"] .cd-skill-tag {
    background: rgba(14,165,233,0.1);
    border-color: #0c4a6e;
    color: #7dd3fc;
}

/* Qualification */
.cd-qual-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
}
.cd-qual-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    background: #f8fafc;
    border-radius: 14px;
    border: 1px solid #f1f5f9;
}
[data-theme="dark"] .cd-qual-item { background: #0a0f1a; border-color: #1e293b; }
.cd-qual-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1e40af;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.cd-qual-label {
    font-size: 11px;
    color: #64748b;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}
.cd-qual-value {
    font-size: 14px;
    color: #0f172a;
    font-weight: 700;
}
[data-theme="dark"] .cd-qual-value { color: #f8fafc; }

/* Share */
.cd-share {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.cd-share-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 11px;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s;
    border: 1.5px solid transparent;
}
.cd-share-btn:hover { transform: translateY(-2px); }
.cd-share-wa { background: #25D366; color: #fff; }
.cd-share-wa:hover { background: #1eb956; color: #fff; box-shadow: 0 8px 20px rgba(37,211,102,0.35); }
.cd-share-tw { background: #000; color: #fff; }
.cd-share-tw:hover { background: #1a1a1a; color: #fff; box-shadow: 0 8px 20px rgba(0,0,0,0.3); }
.cd-share-li { background: #0A66C2; color: #fff; }
.cd-share-li:hover { background: #0952a0; color: #fff; box-shadow: 0 8px 20px rgba(10,102,194,0.35); }
.cd-share-em { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
.cd-share-em:hover { background: #e2e8f0; color: #1e293b; }
[data-theme="dark"] .cd-share-em { background: #1e293b; color: #cbd5e1; border-color: #334155; }
[data-theme="dark"] .cd-share-em:hover { background: #334155; color: #f8fafc; }

/* ---------- SIDEBAR ---------- */
.cd-sidebar { display: flex; flex-direction: column; gap: 20px; position: sticky; top: 90px; }

/* Apply card */
.cd-apply-card {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 60%, #7c3aed 100%);
    border-radius: 22px;
    padding: 26px;
    color: #fff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(37,99,235,0.3);
}
.cd-apply-card::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 65%);
    border-radius: 50%;
}
.cd-apply-header { position: relative; z-index: 1; margin-bottom: 20px; }
.cd-apply-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
    backdrop-filter: blur(10px);
}
.cd-apply-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0 0 6px;
    letter-spacing: -0.5px;
}
.cd-apply-sub {
    font-size: 13px;
    color: rgba(255,255,255,0.85);
    margin: 0;
}
.cd-apply-body {
    position: relative;
    z-index: 1;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 20px;
    backdrop-filter: blur(10px);
}
.cd-apply-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid rgba(255,255,255,0.12);
}
.cd-apply-row:last-child { border-bottom: none; padding-bottom: 0; }
.cd-apply-row:first-child { padding-top: 0; }
.cd-apply-row > i {
    width: 34px; height: 34px;
    border-radius: 10px;
    background: rgba(255,255,255,0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}
.cd-apply-row-label {
    font-size: 11px;
    color: rgba(255,255,255,0.7);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.cd-apply-row-value {
    font-size: 13.5px;
    color: #fff;
    font-weight: 700;
}
.cd-apply-urgent > i { background: rgba(245,158,11,0.3) !important; color: #fcd34d; }

.cd-apply-footer { position: relative; z-index: 1; }
.cd-apply-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 15px 24px;
    background: #fff;
    color: #1B365D;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.25s;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}
.cd-apply-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.25);
    color: #1B365D;
}
.cd-apply-note {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 12px;
    font-size: 11.5px;
    color: rgba(255,255,255,0.75);
    font-weight: 600;
}

/* Info card */
.cd-info-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 22px 24px;
}
[data-theme="dark"] .cd-info-card { background: #0f1a2e; border-color: #1e293b; }
.cd-info-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f1f5f9;
    letter-spacing: -0.2px;
}
[data-theme="dark"] .cd-info-title { color: #f8fafc; border-color: #1e293b; }
.cd-info-list { display: flex; flex-direction: column; }
.cd-info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 11px 0;
    border-bottom: 1px dashed #f1f5f9;
    font-size: 13.5px;
}
[data-theme="dark"] .cd-info-row { border-color: #1e293b; }
.cd-info-row:last-child { border-bottom: none; }
.cd-info-label {
    color: #64748b;
    font-weight: 600;
}
[data-theme="dark"] .cd-info-label { color: #94a3b8; }
.cd-info-value {
    color: #0f172a;
    font-weight: 800;
    text-align: right;
}
[data-theme="dark"] .cd-info-value { color: #f8fafc; }

/* Help card */
.cd-help-card {
    background: linear-gradient(135deg, #f0f9ff 0%, #eef2ff 100%);
    border: 1px solid #c7d2fe;
    border-radius: 20px;
    padding: 24px;
    text-align: center;
}
[data-theme="dark"] .cd-help-card {
    background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
    border-color: #1e293b;
}
.cd-help-icon {
    width: 54px; height: 54px;
    border-radius: 16px;
    background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin: 0 auto 14px;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
}
.cd-help-title {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 6px;
}
[data-theme="dark"] .cd-help-title { color: #f8fafc; }
.cd-help-text {
    font-size: 13px;
    color: #64748b;
    line-height: 1.6;
    margin: 0 0 16px;
}
[data-theme="dark"] .cd-help-text { color: #94a3b8; }
.cd-help-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 20px;
    background: #fff;
    color: #2563EB;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.2s;
    box-shadow: 0 4px 12px rgba(37,99,235,0.15);
}
.cd-help-btn:hover {
    transform: translateY(-2px);
    color: #2563EB;
    box-shadow: 0 8px 20px rgba(37,99,235,0.25);
}
[data-theme="dark"] .cd-help-btn { background: #1e293b; color: #93c5fd; }

/* ---------- RELATED JOBS ---------- */
.cd-related-section {
    padding: 70px 0;
    background: #f8fafc;
}
[data-theme="dark"] .cd-related-section { background: #0f1a2e; }
.cd-related-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 16px;
}
.cd-related-label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #2563EB;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-bottom: 10px;
    padding: 6px 14px;
    background: rgba(37,99,235,0.1);
    border-radius: 20px;
}
.cd-related-title {
    font-size: 32px;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: -1px;
    margin: 0;
    line-height: 1.15;
}
[data-theme="dark"] .cd-related-title { color: #f8fafc; }
.cd-related-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #2563EB;
    font-weight: 800;
    font-size: 14px;
    text-decoration: none;
    transition: gap 0.2s;
}
.cd-related-link:hover { gap: 12px; color: #1B365D; }

.cd-related-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 18px;
}
.cd-related-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}
[data-theme="dark"] .cd-related-card { background: #0a0f1a; border-color: #1e293b; }
.cd-related-card::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #2563EB, #7c3aed);
    transform: scaleY(0);
    transform-origin: top;
    transition: transform 0.3s;
}
.cd-related-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(15,36,68,0.12);
    border-color: transparent;
}
.cd-related-card:hover::before { transform: scaleY(1); }

.cd-related-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
    box-shadow: 0 8px 20px rgba(37,99,235,0.25);
    transition: transform 0.3s;
}
.cd-related-card:hover .cd-related-icon { transform: scale(1.08) rotate(-4deg); }

.cd-related-info { flex: 1; min-width: 0; }
.cd-related-job-title {
    font-size: 15.5px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 4px;
    line-height: 1.3;
    letter-spacing: -0.2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
[data-theme="dark"] .cd-related-job-title { color: #f8fafc; }
.cd-related-job-dept {
    font-size: 12.5px;
    color: #64748b;
    margin-bottom: 6px;
    font-weight: 500;
}
[data-theme="dark"] .cd-related-job-dept { color: #94a3b8; }
.cd-related-job-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 11.5px;
    color: #94a3b8;
}
.cd-related-job-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.cd-related-job-meta i { color: #2563EB; font-size: 11px; }

.cd-related-arrow {
    color: #cbd5e1;
    font-size: 18px;
    transition: all 0.3s;
    flex-shrink: 0;
}
.cd-related-card:hover .cd-related-arrow {
    color: #2563EB;
    transform: translateX(4px);
}

/* ---------- RESPONSIVE ---------- */
@media (max-width: 991px) {
    .cd-layout { grid-template-columns: 1fr; }
    .cd-sidebar { position: static; }
    .cd-hero-content { gap: 18px; }
    .cd-hero-icon { width: 68px; height: 68px; font-size: 28px; }
    .cd-job-title { font-size: 32px; letter-spacing: -1px; }
    .cd-related-title { font-size: 26px; }
}
@media (max-width: 576px) {
    .cd-hero { padding: 40px 0 50px; }
    .cd-hero-content { flex-direction: column; gap: 16px; }
    .cd-hero-icon { width: 60px; height: 60px; font-size: 26px; }
    .cd-job-title { font-size: 26px; letter-spacing: -0.5px; }
    .cd-job-meta-top { gap: 12px; font-size: 13px; }
    .cd-card { padding: 22px 20px; }
    .cd-card-title { font-size: 16px; }
    .cd-apply-card { padding: 22px; }
    .cd-apply-title { font-size: 19px; }
    .cd-related-grid { grid-template-columns: 1fr; }
    .cd-related-head { flex-direction: column; align-items: flex-start; }
    .cd-share-btn { flex: 1; justify-content: center; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
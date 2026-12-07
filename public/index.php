<?php
/**
 * Public Homepage — PREMIUM DESIGN v2
 * - Dynamic from homepage_theme + homepage_blocks + homepage_settings
 * - Modern glass morphism, gradient meshes, smooth animations
 * - Enhanced visual hierarchy & microinteractions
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
// LOAD THEME
// ============================================================
$__theme = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
        $__theme[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}

$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

$primaryColor   = $__theme['primary_color']   ?? '#2563EB';
$secondaryColor = $__theme['secondary_color'] ?? '#1B365D';
$accentColor    = $__theme['accent_color']    ?? '#8b5cf6';
$successColor   = $__theme['success_color']   ?? '#10b981';
$gradientEnd    = $__theme['gradient_end']    ?? '#ec4899';
$borderRadius   = (int)($__theme['border_radius'] ?? 24);
$btnRadius      = (int)($__theme['btn_radius'] ?? 14);
$containerWidth = (int)($__theme['container_width'] ?? 1200);
$sectionPadding = (int)($__theme['section_padding'] ?? 90);

$enableBlobs      = ($__theme['enable_blobs']      ?? '1') === '1';
$enableGrid       = ($__theme['enable_grid']       ?? '1') === '1';
$enableAnimations = ($__theme['enable_animations'] ?? '1') === '1';

// ============================================================
// LOAD BLOCKS
// ============================================================
$blocks = [];
try {
    foreach ($pdo->query("SELECT * FROM homepage_blocks ORDER BY sort_order ASC, id ASC")->fetchAll() as $r) {
        $blocks[$r['block_key']] = $r;
    }
} catch (Exception $e) {}
$showBlock = fn($key) => !empty($blocks[$key]['is_enabled']);

// ============================================================
// CONTENT SETTINGS
// ============================================================
$settings = [];
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM homepage_settings")->fetchAll() as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;
// ============================================================
// LOAD HOMEPAGE VIDEOS
// ============================================================
$homepageVideos = [];
try {
    $homepageVideos = $pdo->query("
        SELECT * FROM homepage_videos
        WHERE is_active = 1
        ORDER BY sort_order ASC, id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Video URL parser (put near other helper functions)
if (!function_exists('hp_video_info')) {
    function hp_video_info($type, $url, $customThumb = '') {
        $type = strtolower($type);
        $embed = '';
        $thumb = $customThumb;

        if ($type === 'youtube') {
            preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
            $id = $m[1] ?? '';
            if ($id) {
                $embed = "https://www.youtube.com/embed/{$id}?autoplay=1&rel=0";
                if (!$thumb) $thumb = "https://img.youtube.com/vi/{$id}/maxresdefault.jpg";
            }
        } elseif ($type === 'vimeo') {
            preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m);
            $id = $m[1] ?? '';
            if ($id) $embed = "https://player.vimeo.com/video/{$id}?autoplay=1";
        } else {
            $embed = $url;
        }
        return ['embed' => $embed, 'thumb' => $thumb];
    }
}
// ============================================================
// DATA
// ============================================================
$totalEmployees = 0; $totalDepts = 0; $totalJobs = 0; $totalProjects = 0; $totalClients = 0;
try { $totalEmployees = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
try { $totalDepts     = (int)$pdo->query("SELECT COUNT(*) FROM departments WHERE is_active = 1")->fetchColumn(); } catch (Exception $e) {}
try { $totalJobs      = (int)$pdo->query("SELECT COUNT(*) FROM job_openings WHERE status = 'open' AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
try { $totalProjects  = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'active' AND deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
try { $totalClients   = (int)$pdo->query("SELECT COUNT(*) FROM clients WHERE is_active = 1")->fetchColumn(); } catch (Exception $e) {}

$featuredJobs = [];
try {
    $featuredJobs = $pdo->query("
        SELECT j.*, d.name AS dept_name
        FROM job_openings j
        LEFT JOIN departments d ON j.department_id = d.id
        WHERE j.status = 'open' AND j.deleted_at IS NULL
        ORDER BY j.is_featured DESC, j.posted_at DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$benefits = [];
try {
    $benefits = $pdo->query("SELECT * FROM homepage_sections WHERE section_type='benefit' AND is_active=1 ORDER BY sort_order, id LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$testimonials = [];
try {
    $testimonials = $pdo->query("SELECT * FROM testimonials WHERE is_published=1 ORDER BY is_featured DESC, sort_order, id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$blogPosts = [];
try {
    $blogPosts = $pdo->query("SELECT id, title, slug, excerpt, featured_image, category, published_at FROM blog_posts WHERE status='published' AND deleted_at IS NULL ORDER BY published_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle  = 'Welcome';
$activePage = 'home';
include __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     THEME VARIABLES + HEADER LOCK
     ============================================================ -->
<style>
body {
    font-family: '<?= e($__bodyFont) ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    font-size: <?= $__baseFontSize ?>px;
    line-height: 1.6;
}
h1, h2, h3, h4, h5, h6 {
    font-family: '<?= e($__headingFont) ?>', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Header lock */
.public-header .header-inner { padding: 14px 0 !important; }
.public-header .logo-text strong { font-size: 16.5px !important; }
.public-header .main-nav .nav-link { font-size: 14px !important; padding: 10px 16px !important; }

/* ============================================================
   PREMIUM HP VARIABLES
   ============================================================ */
:root {
    --hp-primary: <?= e($primaryColor) ?>;
    --hp-secondary: <?= e($secondaryColor) ?>;
    --hp-accent: <?= e($accentColor) ?>;
    --hp-success: <?= e($successColor) ?>;
    --hp-grad-end: <?= e($gradientEnd) ?>;
    --hp-radius: <?= $borderRadius ?>px;
    --hp-btn-radius: <?= $btnRadius ?>px;
    --hp-container: <?= $containerWidth ?>px;
    --hp-section-pad: <?= $sectionPadding ?>px;

    --hp-bg-primary: #ffffff;
    --hp-bg-secondary: #f8fafc;
    --hp-card-bg: #ffffff;
    --hp-text-primary: #0f172a;
    --hp-text-secondary: #334155;
    --hp-text-muted: #64748b;
    --hp-border: #e2e8f0;
    --hp-shadow-sm: 0 4px 12px rgba(0,0,0,0.04);
    --hp-shadow-md: 0 12px 32px rgba(15,36,68,0.1);
    --hp-shadow-lg: 0 25px 50px rgba(15,36,68,0.15);
    --hp-shadow-xl: 0 35px 70px rgba(37,99,235,0.18);
}
[data-theme="dark"] {
    --hp-bg-primary: #0a0f1a;
    --hp-bg-secondary: #0f1a2e;
    --hp-card-bg: #0f1a2e;
    --hp-text-primary: #f8fafc;
    --hp-text-secondary: #cbd5e1;
    --hp-text-muted: #94a3b8;
    --hp-border: #1e293b;
    --hp-shadow-sm: 0 4px 12px rgba(0,0,0,0.3);
    --hp-shadow-md: 0 12px 32px rgba(0,0,0,0.5);
    --hp-shadow-lg: 0 25px 50px rgba(0,0,0,0.6);
    --hp-shadow-xl: 0 35px 70px rgba(37,99,235,0.25);
}

.hp-container {
    max-width: var(--hp-container);
    margin: 0 auto;
    padding: 0 24px;
}


/* ============================================================
   VIDEO SLIDER — PREMIUM
   ============================================================ */
.hp-video-section {
    position: relative;
    background: var(--hp-bg-primary);
    overflow: hidden;
}
.hp-video-section::before {
    content: '';
    position: absolute;
    top: -200px; left: -200px;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(37,99,235,0.08), transparent 70%);
    border-radius: 50%; pointer-events: none;
}
.hp-video-section::after {
    content: '';
    position: absolute;
    bottom: -150px; right: -150px;
    width: 450px; height: 450px;
    background: radial-gradient(circle, rgba(236,72,153,0.06), transparent 70%);
    border-radius: 50%; pointer-events: none;
}
.hp-video-section > * { position: relative; z-index: 1; }

.hp-video-nav { display: flex; gap: 8px; }
.hp-video-nav-btn {
    width: 48px; height: 48px;
    border-radius: 14px;
    border: 1.5px solid var(--hp-border);
    background: var(--hp-card-bg);
    color: var(--hp-text-primary);
    font-size: 18px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
}
.hp-video-nav-btn:hover {
    background: linear-gradient(135deg, var(--hp-primary), var(--hp-accent));
    color: #fff;
    border-color: transparent;
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37,99,235,0.3);
}
.hp-video-nav-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.hp-video-nav-btn:disabled:hover { background: var(--hp-card-bg); color: var(--hp-text-primary); border-color: var(--hp-border); transform: none; box-shadow: none; }

.hp-video-slider-wrap { position: relative; }
.hp-video-slider {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    scroll-behavior: smooth;
    scroll-snap-type: x mandatory;
    padding: 8px 4px 20px;
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.hp-video-slider::-webkit-scrollbar { display: none; }

.hp-video-card {
    flex: 0 0 calc((100% - 40px) / 3);
    min-width: 320px;
    scroll-snap-align: start;
    background: var(--hp-card-bg);
    border: 1.5px solid var(--hp-border);
    border-radius: 22px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    isolation: isolate;
}
.hp-video-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.18);
    border-color: transparent;
}
.hp-video-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--hp-primary), var(--hp-accent), var(--hp-grad-end));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s;
    z-index: 2;
}
.hp-video-card:hover::before { transform: scaleX(1); }

.hp-video-thumb {
    position: relative;
    width: 100%;
    aspect-ratio: 16/9;
    background: linear-gradient(135deg, #1e3a8a, #7c3aed);
    overflow: hidden;
}
.hp-video-thumb img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.4,0,0.2,1);
}
.hp-video-card:hover .hp-video-thumb img { transform: scale(1.08); }
.hp-video-thumb-fallback {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    color: rgba(255,255,255,0.6); font-size: 64px;
    background: linear-gradient(135deg, #1e3a8a, #7c3aed);
}
.hp-video-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.5) 100%);
    pointer-events: none;
}
.hp-video-play {
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: 72px; height: 72px;
    border-radius: 50%;
    background: rgba(255,255,255,0.95);
    color: var(--hp-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 32px;
    padding-left: 5px;
    box-shadow: 0 12px 32px rgba(0,0,0,0.3);
    transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
    z-index: 3;
}
.hp-video-card:hover .hp-video-play {
    transform: translate(-50%, -50%) scale(1.15);
    background: #fff;
    box-shadow: 0 16px 40px rgba(0,0,0,0.4);
}
.hp-video-play-ripple {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.7);
    animation: hpVideoRipple 2s infinite;
}
@keyframes hpVideoRipple {
    0% { transform: scale(1); opacity: 0.8; }
    100% { transform: scale(1.8); opacity: 0; }
}

.hp-video-badge-tag {
    position: absolute;
    top: 12px; left: 12px;
    padding: 5px 12px;
    background: linear-gradient(135deg, var(--hp-primary), var(--hp-accent));
    color: #fff;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    box-shadow: 0 6px 16px rgba(37,99,235,0.35);
    z-index: 3;
}
.hp-video-duration {
    position: absolute;
    bottom: 12px; right: 12px;
    padding: 4px 10px;
    background: rgba(0,0,0,0.75);
    color: #fff;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    font-family: 'SF Mono', Monaco, monospace;
    backdrop-filter: blur(8px);
    z-index: 3;
}

.hp-video-body { padding: 20px 22px 22px; }
.hp-video-type-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.hp-video-type {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    background: rgba(37,99,235,0.1);
    color: var(--hp-primary);
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.4px;
}
.hp-video-title {
    font-size: 16.5px;
    font-weight: 800;
    color: var(--hp-text-primary);
    line-height: 1.35;
    margin-bottom: 8px;
    letter-spacing: -0.3px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.hp-video-desc {
    font-size: 13px;
    color: var(--hp-text-muted);
    line-height: 1.6;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.hp-video-dots {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 20px;
}
.hp-video-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    border: none;
    background: var(--hp-border);
    cursor: pointer;
    transition: all 0.35s cubic-bezier(0.4,0,0.2,1);
    padding: 0;
}
.hp-video-dot.active {
    width: 28px;
    border-radius: 6px;
    background: linear-gradient(90deg, var(--hp-primary), var(--hp-accent));
    box-shadow: 0 4px 12px rgba(37,99,235,0.35);
}
.hp-video-dot:hover:not(.active) { background: var(--hp-text-muted); }

/* MODAL */
.hp-video-modal {
    position: fixed; inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.3s;
}
.hp-video-modal.open { display: flex; opacity: 1; }
.hp-video-modal-backdrop {
    position: absolute; inset: 0;
    background: rgba(5,8,16,0.85);
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    cursor: pointer;
}
.hp-video-modal-content {
    position: relative;
    width: 100%;
    max-width: 1100px;
    background: #0a0f1a;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 40px 100px rgba(0,0,0,0.6);
    animation: hpVideoModalIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid rgba(255,255,255,0.08);
}
@keyframes hpVideoModalIn {
    from { opacity: 0; transform: scale(0.94) translateY(20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.hp-video-modal-head {
    padding: 18px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.hp-video-modal-title-wrap { flex: 1; min-width: 0; }
.hp-video-modal-live {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 10px;
    font-weight: 800;
    color: #86efac;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    margin-bottom: 5px;
}
.hp-video-modal-live-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: #10b981;
    animation: hpVideoLivePulse 1.6s infinite;
}
@keyframes hpVideoLivePulse {
    0%,100% { opacity: 1; }
    50% { opacity: 0.4; }
}
.hp-video-modal-title {
    font-size: 17px;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: -0.3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hp-video-modal-close {
    width: 42px; height: 42px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}
.hp-video-modal-close:hover {
    background: rgba(220,38,38,0.9);
    border-color: transparent;
    transform: rotate(90deg);
}
.hp-video-modal-player {
    position: relative;
    width: 100%;
    aspect-ratio: 16/9;
    background: #000;
}
.hp-video-modal-player iframe,
.hp-video-modal-player video {
    position: absolute;
    inset: 0;
    width: 100%; height: 100%;
    border: none;
}

@media (max-width: 991px) {
    .hp-video-card { flex: 0 0 calc((100% - 20px) / 2); min-width: 280px; }
}
@media (max-width: 640px) {
    .hp-video-card { flex: 0 0 88%; min-width: 280px; }
    .hp-video-nav { display: none; }
    .hp-video-play { width: 60px; height: 60px; font-size: 26px; }
    .hp-video-modal { padding: 12px; }
    .hp-video-modal-content { border-radius: 18px; }
    .hp-video-modal-head { padding: 14px 16px; }
    .hp-video-modal-title { font-size: 14.5px; }
    .hp-video-modal-close { width: 38px; height: 38px; font-size: 14px; }
}
</style>

<?php if ($showBlock('hero')): ?>
<!-- ============================================================
     HERO — PREMIUM
 
     ============================================================ -->

<section class="hp-hero">
    <?php if ($enableBlobs): ?>
    <div class="hp-hero-blobs">
        <div class="hp-blob hp-blob-1"></div>
        <div class="hp-blob hp-blob-2"></div>
        <div class="hp-blob hp-blob-3"></div>
        <div class="hp-blob hp-blob-4"></div>
    </div>
    <?php endif; ?>
    <?php if ($enableGrid): ?>
    <div class="hp-hero-grid"></div>
    <div class="hp-hero-mesh"></div>
    <?php endif; ?>

    <div class="hp-container" style="position:relative;z-index:1;">
        <div class="hp-hero-inner">
            <div class="hp-hero-left">
                <div class="hp-hero-badge">
                    <span class="hp-live-dot"></span>
                    <span><?= e($s('hero_badge', 'Now Hiring — Explore Opportunities')) ?></span>
                    <span class="hp-badge-arrow">→</span>
                </div>

                <h1 class="hp-hero-title">
                    <?= e($s('hero_title_line1', 'Build Your Career')) ?><br>
                    <span class="hp-hero-gradient"><?= e($s('hero_title_line2', 'With Us')) ?></span>
                </h1>

                <p class="hp-hero-subtitle">
                    <?= e($s('hero_subtitle', "Join a team of passionate innovators shaping the future of technology.")) ?>
                </p>

                <div class="hp-hero-cta">
                    <a href="<?= e($s('hero_btn1_link', 'careers.php')) ?>" class="hp-btn-primary">
                        <i class="bi bi-briefcase-fill"></i>
                        <?= e($s('hero_btn1_text', 'View Open Positions')) ?>
                        <i class="bi bi-arrow-right hp-btn-arrow"></i>
                    </a>
                    <a href="<?= e($s('hero_btn2_link', 'about.php')) ?>" class="hp-btn-ghost">
                        <i class="bi bi-play-circle-fill"></i>
                        <?= e($s('hero_btn2_text', 'Learn More')) ?>
                    </a>
                </div>

                <div class="hp-hero-trust">
                    <div class="hp-trust-avatars">
                        <?php
                        $colors  = [$primaryColor, $successColor, '#f59e0b', $accentColor];
                        $letters = ['S', 'R', 'A', 'M'];
                        for ($i = 0; $i < 4; $i++):
                        ?>
                            <div class="hp-trust-avatar" style="background: <?= e($colors[$i]) ?>;"><?= $letters[$i] ?></div>
                        <?php endfor; ?>
                        <div class="hp-trust-avatar hp-trust-avatar-more">+<?= max(0, $totalEmployees - 4) ?></div>
                    </div>
                    <div class="hp-trust-text">
                        <div class="hp-trust-stars">
                            <?php for ($i = 0; $i < 5; $i++): ?><i class="bi bi-star-fill"></i><?php endfor; ?>
                        </div>
                        <span>Trusted by <strong><?= $totalEmployees ?>+</strong> team members</span>
                    </div>
                </div>
            </div>

            <div class="hp-hero-right">
                <div class="hp-hero-mockup">
                    <div class="hp-mockup-glass"></div>
                    <div class="hp-mockup-header">
                        <div class="hp-mockup-dots">
                            <span style="background:#ef4444;"></span>
                            <span style="background:#f59e0b;"></span>
                            <span style="background:#10b981;"></span>
                        </div>
                        <span class="hp-mockup-title">
                            <i class="bi bi-shield-lock-fill" style="color:#10b981;font-size:11px;"></i>
                            Careers Dashboard
                        </span>
                    </div>

                    <div class="hp-mockup-body">
                        <div class="hp-mockup-stats">
                            <div class="hp-mockup-stat">
                                <div class="hp-ms-icon" style="background:#dbeafe;color:#1e40af;">
                                    <i class="bi bi-briefcase-fill"></i>
                                </div>
                                <div>
                                    <div class="hp-ms-value"><?= $totalJobs ?></div>
                                    <div class="hp-ms-label">Open Jobs</div>
                                </div>
                                <div class="hp-ms-trend up">+12%</div>
                            </div>
                            <div class="hp-mockup-stat">
                                <div class="hp-ms-icon" style="background:#d1fae5;color:#059669;">
                                    <i class="bi bi-people-fill"></i>
                                </div>
                                <div>
                                    <div class="hp-ms-value"><?= $totalEmployees ?></div>
                                    <div class="hp-ms-label">Team</div>
                                </div>
                                <div class="hp-ms-trend up">+8%</div>
                            </div>
                        </div>

                        <div class="hp-mockup-chart">
                            <div class="hp-chart-bars">
                                <?php foreach ([35, 55, 45, 70, 60, 85, 90] as $i => $h): ?>
                                    <div class="hp-chart-bar" style="height: <?= $h ?>%; animation-delay: <?= $i * 0.08 ?>s;"></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="hp-chart-meta">
                                <span class="hp-trend-up"><i class="bi bi-arrow-up-right"></i> 24%</span>
                                <span class="hp-text-muted">Growth this quarter</span>
                            </div>
                        </div>

                        <div class="hp-mockup-footer">
                            <div class="hp-avatars-stack">
                                <?php for ($i = 0; $i < 3; $i++): ?>
                                    <span style="background: <?= e($colors[$i]) ?>;"></span>
                                <?php endfor; ?>
                            </div>
                            <span>Join <strong><?= $totalEmployees ?>+</strong> people</span>
                        </div>
                    </div>
                </div>

                <div class="hp-float-badge hp-float-badge-1">
                    <i class="bi bi-patch-check-fill"></i>
                    <div>
                        <div style="font-size:11px;font-weight:800;">Verified</div>
                        <div style="font-size:9.5px;opacity:0.7;">ISO Certified</div>
                    </div>
                </div>
                <div class="hp-float-badge hp-float-badge-2">
                    <i class="bi bi-lightning-charge-fill"></i>
                    <div>
                        <div style="font-size:11px;font-weight:800;">Fast Hiring</div>
                        <div style="font-size:9.5px;opacity:0.7;">48h response</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($showBlock('stats')): ?>
<!-- ============================================================
     STATS STRIP — GLASS
     ============================================================ -->
<section class="hp-stats-strip">
    <div class="hp-container">
        <div class="hp-stats-grid">
            <div class="hp-stat-item">
                <div class="hp-stat-icon" style="background: linear-gradient(135deg, <?= e($primaryColor) ?>, <?= e($accentColor) ?>);">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="hp-stat-content">
                    <div class="hp-stat-number" data-count="<?= $totalEmployees ?>">0</div>
                    <div class="hp-stat-label">Team Members</div>
                </div>
            </div>
            <div class="hp-stat-item">
                <div class="hp-stat-icon" style="background: linear-gradient(135deg, <?= e($successColor) ?>, #34d399);">
                    <i class="bi bi-building"></i>
                </div>
                <div class="hp-stat-content">
                    <div class="hp-stat-number" data-count="<?= $totalDepts ?>">0</div>
                    <div class="hp-stat-label">Departments</div>
                </div>
            </div>
            <div class="hp-stat-item">
                <div class="hp-stat-icon" style="background: linear-gradient(135deg, #f59e0b, #fbbf24);">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
                <div class="hp-stat-content">
                    <div class="hp-stat-number" data-count="<?= $totalJobs ?>">0</div>
                    <div class="hp-stat-label">Open Roles</div>
                </div>
            </div>
            <div class="hp-stat-item">
                <div class="hp-stat-icon" style="background: linear-gradient(135deg, <?= e($accentColor) ?>, #a78bfa);">
                    <i class="bi bi-trophy-fill"></i>
                </div>
                <div class="hp-stat-content">
                    <div class="hp-stat-number" data-count="<?= $totalProjects ?>">0</div>
                    <div class="hp-stat-label">Active Projects</div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($showBlock('jobs') && !empty($featuredJobs)): ?>
<!-- ============================================================
     FEATURED JOBS — PREMIUM CARDS
     ============================================================ -->
<section class="hp-section hp-reveal">
    <div class="hp-container">
        <div class="hp-section-head">
            <div>
                <span class="hp-section-badge">
                    <i class="bi bi-fire"></i> Hot Openings
                </span>
                <h2 class="hp-section-heading">Latest Career Opportunities</h2>
                <p class="hp-section-subtitle">Discover your next big opportunity with us</p>
            </div>
            <a href="careers.php" class="hp-view-all">
                View All Jobs <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="hp-jobs-grid">
            <?php foreach ($featuredJobs as $idx => $job):
                $days = floor((time() - strtotime($job['posted_at'])) / 86400);
                $ago  = $days == 0 ? 'Today' : ($days == 1 ? 'Yesterday' : $days . 'd ago');
            ?>
                <a href="career-detail.php?slug=<?= urlencode($job['slug']) ?>" class="hp-job-card" style="--card-idx: <?= $idx ?>;">
                    <div class="hp-job-glow"></div>
                    <div class="hp-job-hover-bg"></div>

                    <?php if (!empty($job['is_featured'])): ?>
                        <div class="hp-job-feat"><i class="bi bi-star-fill"></i> Featured</div>
                    <?php endif; ?>

                    <div class="hp-job-top">
                        <div class="hp-job-icon"><i class="bi bi-briefcase-fill"></i></div>
                        <span class="hp-job-type"><?= ucfirst(str_replace('_', ' ', $job['job_type'])) ?></span>
                    </div>

                    <h3 class="hp-job-title"><?= e($job['title']) ?></h3>
                    <div class="hp-job-dept">
                        <i class="bi bi-building"></i>
                        <?= e($job['dept_name'] ?? 'Work Portal') ?>
                    </div>

                    <div class="hp-job-meta">
                        <span><i class="bi bi-geo-alt-fill"></i> <?= e($job['location']) ?></span>
                        <span><i class="bi bi-briefcase"></i> <?= (int)$job['experience_min'] ?>-<?= (int)$job['experience_max'] ?> yrs</span>
                        <?php if ($job['salary_min'] > 0): ?>
                            <span><i class="bi bi-cash-stack"></i> ₹<?= number_format($job['salary_min']/100000, 1) ?>-<?= number_format($job['salary_max']/100000, 1) ?>L</span>
                        <?php endif; ?>
                    </div>

                    <div class="hp-job-footer">
                        <span class="hp-job-posted"><i class="bi bi-clock"></i> <?= $ago ?></span>
                        <span class="hp-job-apply">Apply <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($showBlock('benefits') && !empty($benefits)): ?>
<!-- ============================================================
     BENEFITS — WITH NUMBERED CARDS
     ============================================================ -->
<section class="hp-section hp-section-alt hp-reveal">
    <div class="hp-container">
        <div class="hp-section-head-center">
            <span class="hp-section-badge"><i class="bi bi-heart-fill"></i> Our Culture</span>
            <h2 class="hp-section-heading"><?= e($s('why_title', 'Why Choose Work Portal')) ?></h2>
            <p class="hp-section-subtitle"><?= e($s('why_subtitle', 'We provide the best environment for your career growth')) ?></p>
        </div>

        <div class="hp-benefits-grid">
            <?php foreach ($benefits as $idx => $b): ?>
                <div class="hp-benefit-card">
                    <div class="hp-benefit-number"><?= str_pad($idx + 1, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="hp-benefit-icon" style="background: <?= e($b['color']) ?>15; color: <?= e($b['color']) ?>;">
                        <i class="bi <?= e($b['icon']) ?>"></i>
                    </div>
                    <h4 class="hp-benefit-title"><?= e($b['title']) ?></h4>
                    <p class="hp-benefit-desc"><?= e($b['description']) ?></p>
                    <div class="hp-benefit-arrow"><i class="bi bi-arrow-right"></i></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($showBlock('testimonials') && !empty($testimonials)): ?>
<!-- ============================================================
     TESTIMONIALS — MODERN
     ============================================================ -->
<section class="hp-section hp-reveal">
    <div class="hp-container">
        <div class="hp-section-head-center">
            <span class="hp-section-badge"><i class="bi bi-chat-quote-fill"></i> Testimonials</span>
            <h2 class="hp-section-heading">What Our Team Says</h2>
            <p class="hp-section-subtitle">Real stories from people who love working here</p>
        </div>

        <div class="hp-testi-grid">
            <?php foreach ($testimonials as $idx => $t): ?>
                <div class="hp-testi-card">
                    <div class="hp-testi-quote">
                        <i class="bi bi-quote"></i>
                    </div>
                    <div class="hp-testi-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?= $i <= $t['rating'] ? '-fill' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="hp-testi-msg">"<?= e($t['message']) ?>"</p>
                    <div class="hp-testi-author">
                        <div class="hp-testi-avatar"><?= strtoupper(substr($t['name'], 0, 1)) ?></div>
                        <div>
                            <div class="hp-testi-name"><?= e($t['name']) ?></div>
                            <div class="hp-testi-role"><?= e($t['designation'] ?? '') ?><?= $t['company'] ? ' • ' . e($t['company']) : '' ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($showBlock('blog') && !empty($blogPosts)): ?>
<!-- ============================================================
     BLOG — MAGAZINE STYLE
     ============================================================ -->
<section class="hp-section hp-section-alt hp-reveal">
    <div class="hp-container">
        <div class="hp-section-head">
            <div>
                <span class="hp-section-badge"><i class="bi bi-journal-richtext"></i> Latest Insights</span>
                <h2 class="hp-section-heading">From Our Blog</h2>
            </div>
            <a href="blog.php" class="hp-view-all">View All Posts <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="hp-blog-grid">
            <?php foreach ($blogPosts as $p): ?>
                <a href="blog-detail.php?slug=<?= urlencode($p['slug']) ?>" class="hp-blog-card">
                    <div class="hp-blog-image">
                        <?php if ($p['featured_image']): ?>
                            <img src="<?= e($p['featured_image']) ?>" alt="">
                        <?php else: ?>
                            <div class="hp-blog-placeholder">
                                <i class="bi bi-journal-richtext"></i>
                            </div>
                        <?php endif; ?>
                        <div class="hp-blog-overlay"></div>
                    </div>
                    <div class="hp-blog-body">
                        <div class="hp-blog-meta-top">
                            <?php if ($p['category']): ?>
                                <span class="hp-blog-cat"><?= e($p['category']) ?></span>
                            <?php endif; ?>
                            <span class="hp-blog-time"><i class="bi bi-clock"></i> 5 min read</span>
                        </div>
                        <h3 class="hp-blog-title"><?= e($p['title']) ?></h3>
                        <p class="hp-blog-excerpt"><?= e(substr($p['excerpt'] ?? '', 0, 100)) ?>...</p>
                        <div class="hp-blog-footer">
                            <span><i class="bi bi-calendar3"></i> <?= date('d M Y', strtotime($p['published_at'])) ?></span>
                            <span class="hp-blog-read">Read More <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($showBlock('videos') && !empty($homepageVideos)): ?>
<!-- ============================================================
     VIDEO SHOWCASE — PREMIUM SLIDER
     ============================================================ -->
<section class="hp-section hp-video-section hp-reveal" id="video-section">
    <div class="hp-container">
        <div class="hp-section-head">
            <div>
                <span class="hp-section-badge">
                    <i class="bi bi-play-circle-fill"></i> Watch Our Story
                </span>
                <h2 class="hp-section-heading">Life at Work Portal</h2>
                <p class="hp-section-subtitle">See what it's like to be part of our team</p>
            </div>

            <div class="hp-video-nav">
                <button type="button" class="hp-video-nav-btn" id="videoScrollPrev" aria-label="Previous">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="hp-video-nav-btn" id="videoScrollNext" aria-label="Next">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>

        <div class="hp-video-slider-wrap">
            <div class="hp-video-slider" id="videoSlider">
                <?php foreach ($homepageVideos as $idx => $v):
                    $info = hp_video_info($v['video_type'], $v['video_url'], $v['thumbnail_url'] ?? '');
                ?>
                    <div class="hp-video-card"
                         data-video-embed="<?= htmlspecialchars($info['embed']) ?>"
                         data-video-type="<?= htmlspecialchars($v['video_type']) ?>"
                         data-video-title="<?= htmlspecialchars($v['title']) ?>"
                         data-index="<?= $idx ?>">

                        <div class="hp-video-thumb">
                            <?php if ($info['thumb']): ?>
                                <img src="<?= htmlspecialchars($info['thumb']) ?>"
                                     alt="<?= htmlspecialchars($v['title']) ?>"
                                     loading="lazy"
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="hp-video-thumb-fallback" style="display:none;">
                                    <i class="bi bi-play-circle-fill"></i>
                                </div>
                            <?php else: ?>
                                <div class="hp-video-thumb-fallback">
                                    <i class="bi bi-play-circle-fill"></i>
                                </div>
                            <?php endif; ?>

                            <div class="hp-video-overlay"></div>
                            <div class="hp-video-play">
                                <i class="bi bi-play-fill"></i>
                                <span class="hp-video-play-ripple"></span>
                            </div>

                            <?php if ($v['badge']): ?>
                                <span class="hp-video-badge-tag"><?= e($v['badge']) ?></span>
                            <?php endif; ?>

                            <?php if ($v['duration']): ?>
                                <span class="hp-video-duration"><?= e($v['duration']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="hp-video-body">
                            <div class="hp-video-type-row">
                                <span class="hp-video-type">
                                    <i class="bi bi-<?= $v['video_type'] === 'youtube' ? 'youtube' : ($v['video_type'] === 'vimeo' ? 'play-circle' : 'file-play') ?>"></i>
                                    <?= strtoupper($v['video_type']) ?>
                                </span>
                            </div>
                            <h3 class="hp-video-title"><?= e($v['title']) ?></h3>
                            <?php if ($v['description']): ?>
                                <p class="hp-video-desc"><?= e($v['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Dot indicators -->
            <div class="hp-video-dots" id="videoDots">
                <?php foreach ($homepageVideos as $i => $v): ?>
                    <button type="button" class="hp-video-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="Go to video <?= $i + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     VIDEO MODAL
     ============================================================ -->
<div class="hp-video-modal" id="videoModal" aria-hidden="true">
    <div class="hp-video-modal-backdrop" data-close></div>
    <div class="hp-video-modal-content">
        <div class="hp-video-modal-head">
            <div class="hp-video-modal-title-wrap">
                <span class="hp-video-modal-live">
                    <span class="hp-video-modal-live-dot"></span>
                    Now Playing
                </span>
                <h3 class="hp-video-modal-title" id="videoModalTitle">Loading…</h3>
            </div>
            <button type="button" class="hp-video-modal-close" data-close aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="hp-video-modal-player" id="videoModalPlayer">
            <!-- Player injected via JS -->
        </div>
    </div>
</div>
<?php endif; ?>
<?php if ($showBlock('cta')): ?>
<!-- ============================================================
     CTA — MASSIVE PREMIUM
     ============================================================ -->
<section class="hp-cta-section hp-reveal">
    <div class="hp-container">
        <div class="hp-cta-card">
            <div class="hp-cta-blob-1"></div>
            <div class="hp-cta-blob-2"></div>
            <div class="hp-cta-blob-3"></div>
            <div class="hp-cta-grid"></div>

            <div class="hp-cta-content">
                <span class="hp-cta-badge">
                    <i class="bi bi-rocket-takeoff-fill"></i> Join Our Team
                </span>
                <h2 class="hp-cta-title"><?= e($s('cta_title', 'Ready to Make a Difference?')) ?></h2>
                <p class="hp-cta-subtitle"><?= e($s('cta_subtitle', 'Explore our open positions and find your perfect role.')) ?></p>
                <div class="hp-cta-buttons">
                    <a href="<?= e($s('cta_btn_link', 'careers.php')) ?>" class="hp-btn-cta-white">
                        <i class="bi bi-briefcase-fill"></i>
                        <?= e($s('cta_btn_text', 'Browse All Jobs')) ?>
                    </a>
                    <a href="contact.php" class="hp-btn-cta-outline">
                        <i class="bi bi-chat-dots-fill"></i> Talk to HR
                    </a>
                </div>
                <div class="hp-cta-trust">
                    <i class="bi bi-shield-check"></i> Trusted by <strong><?= $totalEmployees ?>+</strong> team members
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     PREMIUM STYLES
     ============================================================ -->
<style>
/* ============================================================
   HERO — PREMIUM
   ============================================================ */
.hp-hero {
    position: relative;
    padding: 100px 0 110px;
    background: linear-gradient(135deg, #f8fafc 0%, #ffffff 40%, #f5f3ff 100%);
    overflow: hidden;
}
[data-theme="dark"] .hp-hero {
    background: linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%);
}

/* Blobs */
.hp-hero-blobs { position: absolute; inset: 0; pointer-events: none; }
.hp-blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.45; }
[data-theme="dark"] .hp-blob { opacity: 0.25; }
.hp-blob-1 { width: 550px; height: 550px; background: var(--hp-primary); top: -220px; right: -120px; animation: hpFloat 14s ease-in-out infinite; }
.hp-blob-2 { width: 450px; height: 450px; background: var(--hp-accent); bottom: -220px; left: -120px; animation: hpFloat 18s ease-in-out infinite reverse; }
.hp-blob-3 { width: 350px; height: 350px; background: var(--hp-success); top: 30%; left: 40%; opacity: 0.2; animation: hpFloat 22s ease-in-out infinite; }
.hp-blob-4 { width: 300px; height: 300px; background: var(--hp-grad-end); top: 10%; left: 5%; opacity: 0.15; animation: hpFloat 16s ease-in-out infinite reverse; }
@keyframes hpFloat {
    0%,100% { transform: translate(0,0) scale(1); }
    33% { transform: translate(50px,-50px) scale(1.15); }
    66% { transform: translate(-40px,40px) scale(0.9); }
}

/* Grid */
.hp-hero-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(37,99,235,0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgba(37,99,235,0.035) 1px, transparent 1px);
    background-size: 64px 64px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000 30%, transparent 100%);
}
[data-theme="dark"] .hp-hero-grid {
    background-image:
        linear-gradient(rgba(96,165,250,0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(96,165,250,0.07) 1px, transparent 1px);
}

/* Mesh overlay */
.hp-hero-mesh {
    position: absolute;
    inset: 0;
    background:
        radial-gradient(ellipse 50% 40% at 80% 20%, rgba(37,99,235,0.06), transparent),
        radial-gradient(ellipse 60% 50% at 20% 80%, rgba(139,92,246,0.05), transparent);
    pointer-events: none;
}

.hp-hero-inner {
    position: relative; z-index: 1;
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 70px;
    align-items: center;
}

/* Badge */
.hp-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 18px 8px 10px;
    background: var(--hp-card-bg);
    border: 1px solid var(--hp-border);
    border-radius: 30px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--hp-primary);
    margin-bottom: 28px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
    cursor: pointer;
    transition: all 0.3s;
}
[data-theme="dark"] .hp-hero-badge { color: #60a5fa; }
.hp-hero-badge:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(37,99,235,0.15);
    border-color: var(--hp-primary);
}
.hp-live-dot {
    width: 8px; height: 8px;
    background: var(--hp-success);
    border-radius: 50%; position: relative;
    display: inline-block;
}
.hp-live-dot::after {
    content: '';
    position: absolute; inset: 0;
    border-radius: 50%;
    background: var(--hp-success);
    animation: hpPulse 2s infinite;
}
@keyframes hpPulse {
    0% { transform: scale(1); opacity: 1; }
    100% { transform: scale(2.8); opacity: 0; }
}
.hp-badge-arrow {
    opacity: 0.5;
    transition: transform 0.3s;
}
.hp-hero-badge:hover .hp-badge-arrow { transform: translateX(3px); opacity: 1; }

/* Title */
.hp-hero-title {
    font-size: 68px;
    font-weight: 900;
    line-height: 1.02;
    letter-spacing: -3px;
    color: var(--hp-text-primary);
    margin-bottom: 26px;
}
.hp-hero-gradient {
    background: linear-gradient(135deg, var(--hp-primary) 0%, var(--hp-accent) 45%, var(--hp-grad-end) 100%);
    background-size: 200% 200%;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    animation: hpGradientShift 6s ease infinite;
}
@keyframes hpGradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

.hp-hero-subtitle {
    font-size: 18px;
    color: var(--hp-text-muted);
    line-height: 1.65;
    margin-bottom: 38px;
    max-width: 540px;
}

/* CTA */
.hp-hero-cta { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 44px; }

.hp-btn-primary {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 32px;
    background: linear-gradient(135deg, var(--hp-secondary), var(--hp-primary));
    background-size: 200% 200%;
    color: #fff;
    border-radius: var(--hp-btn-radius);
    font-size: 15px; font-weight: 700;
    text-decoration: none;
    box-shadow: 0 14px 30px rgba(37,99,235,0.32);
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.hp-btn-primary::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, var(--hp-primary), var(--hp-accent));
    opacity: 0;
    transition: opacity 0.35s;
}
.hp-btn-primary > * { position: relative; z-index: 1; }
.hp-btn-primary:hover {
    transform: translateY(-4px);
    box-shadow: 0 22px 44px rgba(37,99,235,0.45);
    color: #fff;
}
.hp-btn-primary:hover::before { opacity: 1; }
.hp-btn-arrow { transition: transform 0.35s; }
.hp-btn-primary:hover .hp-btn-arrow { transform: translateX(5px); }

.hp-btn-ghost {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 18px 32px;
    background: var(--hp-card-bg);
    color: var(--hp-text-primary);
    border: 2px solid var(--hp-border);
    border-radius: var(--hp-btn-radius);
    font-size: 15px; font-weight: 700;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}
.hp-btn-ghost:hover {
    border-color: var(--hp-primary);
    color: var(--hp-primary);
    background: rgba(37,99,235,0.05);
    transform: translateY(-4px);
}

/* Trust */
.hp-hero-trust { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.hp-trust-avatars { display: flex; flex-direction: row-reverse; }
.hp-trust-avatar {
    width: 46px; height: 46px;
    border-radius: 50%;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 15px;
    border: 3px solid var(--hp-bg-primary);
    margin-left: -16px;
    box-shadow: 0 6px 16px rgba(0,0,0,0.15);
    transition: transform 0.3s;
}
[data-theme="dark"] .hp-trust-avatar { border-color: #0a0f1a; }
.hp-trust-avatar:hover { transform: translateY(-4px) scale(1.1); z-index: 10; }
.hp-trust-avatar-more {
    background: #f1f5f9 !important;
    color: #475569 !important;
    font-size: 12px !important;
}
[data-theme="dark"] .hp-trust-avatar-more { background: #1e293b !important; color: #cbd5e1 !important; }
.hp-trust-stars { color: #f59e0b; font-size: 14px; margin-bottom: 3px; }
.hp-trust-text span { font-size: 13.5px; color: var(--hp-text-muted); font-weight: 500; }
.hp-trust-text strong { color: var(--hp-text-primary); font-weight: 800; }

/* ============================================================
   HERO MOCKUP — PREMIUM GLASS
   ============================================================ */
.hp-hero-right {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 520px;
    perspective: 1400px;
}
.hp-hero-mockup {
    position: relative;
    background: var(--hp-card-bg);
    border-radius: var(--hp-radius);
    box-shadow:
        0 30px 60px rgba(15,36,68,0.15),
        0 8px 20px rgba(15,36,68,0.08);
    overflow: hidden;
    width: 100%;
    max-width: 500px;
    transform: rotateY(-6deg) rotateX(3deg);
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid var(--hp-border);
}
.hp-hero-mockup:hover {
    transform: rotateY(-2deg) rotateX(1deg) scale(1.02);
}
.hp-mockup-glass {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, transparent 40%);
    pointer-events: none;
    z-index: 2;
}
[data-theme="dark"] .hp-mockup-glass {
    background: linear-gradient(135deg, rgba(255,255,255,0.05) 0%, transparent 40%);
}
.hp-mockup-header {
    background: var(--hp-bg-secondary);
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid var(--hp-border);
    position: relative;
    z-index: 1;
}
.hp-mockup-dots { display: flex; gap: 6px; }
.hp-mockup-dots span { width: 12px; height: 12px; border-radius: 50%; }
.hp-mockup-title {
    font-size: 12.5px;
    color: var(--hp-text-muted);
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 5px;
    margin-left: 6px;
}
.hp-mockup-body { padding: 26px; position: relative; z-index: 1; }

.hp-mockup-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 22px;
}
.hp-mockup-stat {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    background: var(--hp-bg-secondary);
    border-radius: 14px;
    position: relative;
}
.hp-ms-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
}
.hp-ms-value { font-size: 20px; font-weight: 800; color: var(--hp-text-primary); line-height: 1; }
.hp-ms-label {
    font-size: 11px;
    color: var(--hp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-top: 3px;
}
.hp-ms-trend {
    position: absolute;
    top: 8px; right: 8px;
    font-size: 10px;
    font-weight: 800;
    padding: 2px 6px;
    border-radius: 6px;
}
.hp-ms-trend.up { background: #d1fae5; color: #059669; }
[data-theme="dark"] .hp-ms-trend.up { background: rgba(16,185,129,0.2); color: #6ee7b7; }

.hp-mockup-chart {
    padding: 16px;
    background: var(--hp-bg-secondary);
    border-radius: 14px;
    margin-bottom: 18px;
}
.hp-chart-bars {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    height: 100px;
    margin-bottom: 10px;
}
.hp-chart-bar {
    flex: 1;
    background: linear-gradient(180deg, var(--hp-primary), var(--hp-accent));
    border-radius: 6px 6px 0 0;
    animation: hpBarGrow 1.4s cubic-bezier(0.4, 0, 0.2, 1) backwards;
}
@keyframes hpBarGrow {
    from { height: 0 !important; opacity: 0; }
    to { opacity: 1; }
}
.hp-chart-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
}
.hp-trend-up { color: var(--hp-success); font-weight: 800; display: inline-flex; align-items: center; gap: 3px; }
.hp-text-muted { color: var(--hp-text-muted); }

.hp-mockup-footer {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12.5px;
    color: var(--hp-text-muted);
    font-weight: 500;
}
.hp-mockup-footer strong { color: var(--hp-text-primary); font-weight: 800; }
.hp-avatars-stack { display: flex; }
.hp-avatars-stack span {
    width: 26px; height: 26px;
    border-radius: 50%;
    border: 2px solid var(--hp-card-bg);
    margin-left: -8px;
}
.hp-avatars-stack span:first-child { margin-left: 0; }

/* Float badges */
.hp-float-badge {
    position: absolute;
    background: var(--hp-card-bg);
    padding: 11px 16px;
    border-radius: 14px;
    box-shadow: 0 12px 32px rgba(15,36,68,0.15);
    font-size: 12.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: hpBadgeFloat 4s ease-in-out infinite;
    border: 1px solid var(--hp-border);
    backdrop-filter: blur(10px);
    color: var(--hp-text-primary);
}
.hp-float-badge-1 { top: 30px; left: -30px; animation-delay: 0s; }
.hp-float-badge-1 i { color: var(--hp-success); font-size: 20px; }
.hp-float-badge-2 { bottom: 50px; right: -30px; animation-delay: 2s; }
.hp-float-badge-2 i { color: #f59e0b; font-size: 20px; }
@keyframes hpBadgeFloat {
    0%,100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-14px) rotate(1deg); }
}

/* ============================================================
   STATS STRIP
   ============================================================ */
.hp-stats-strip {
    margin-top: -70px;
    position: relative;
    z-index: 3;
    padding-bottom: 40px;
}
.hp-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    background: var(--hp-card-bg);
    border-radius: var(--hp-radius);
    padding: 32px;
    box-shadow: 0 24px 60px rgba(15,36,68,0.12);
    border: 1px solid var(--hp-border);
    position: relative;
    overflow: hidden;
}
.hp-stats-grid::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--hp-primary), var(--hp-accent), var(--hp-grad-end));
}
.hp-stat-item {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 8px;
    position: relative;
    transition: transform 0.3s;
}
.hp-stat-item:hover { transform: translateY(-4px); }
.hp-stat-item:not(:last-child)::after {
    content: '';
    position: absolute;
    right: -10px; top: 20%; bottom: 20%;
    width: 1px;
    background: var(--hp-border);
}
.hp-stat-icon {
    width: 56px; height: 56px;
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 24px;
    box-shadow: 0 10px 24px rgba(0,0,0,0.15);
    flex-shrink: 0;
}
.hp-stat-number {
    font-size: 32px;
    font-weight: 900;
    color: var(--hp-text-primary);
    letter-spacing: -1.5px;
    line-height: 1;
    margin-bottom: 4px;
}
.hp-stat-label {
    font-size: 12px;
    color: var(--hp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ============================================================
   SECTIONS
   ============================================================ */
.hp-section { padding: var(--hp-section-pad) 0; background: var(--hp-bg-primary); }
.hp-section-alt { background: var(--hp-bg-secondary); }
.hp-section-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 56px;
    flex-wrap: wrap;
    gap: 20px;
}
.hp-section-head-center { text-align: center; margin-bottom: 64px; }
.hp-section-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--hp-primary);
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.8px;
    margin-bottom: 16px;
    padding: 8px 18px;
    background: rgba(37,99,235,0.08);
    border-radius: 30px;
    border: 1px solid rgba(37,99,235,0.15);
}
.hp-section-heading {
    font-size: 44px;
    font-weight: 900;
    color: var(--hp-text-primary);
    letter-spacing: -2px;
    line-height: 1.1;
    margin-bottom: 12px;
}
.hp-section-subtitle {
    font-size: 16px;
    color: var(--hp-text-muted);
    margin: 0;
    line-height: 1.6;
}
.hp-view-all {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 26px;
    background: var(--hp-card-bg);
    color: var(--hp-primary);
    border: 2px solid var(--hp-border);
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.3s;
}
.hp-view-all:hover {
    border-color: var(--hp-primary);
    background: var(--hp-primary);
    color: #fff;
    gap: 12px;
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(37,99,235,0.25);
}

/* ============================================================
   JOBS GRID
   ============================================================ */
.hp-jobs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 24px;
}
.hp-job-card {
    background: var(--hp-card-bg);
    border: 1.5px solid var(--hp-border);
    border-radius: 22px;
    padding: 28px;
    text-decoration: none;
    color: inherit;
    position: relative;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    isolation: isolate;
}
.hp-job-card:hover {
    transform: translateY(-8px);
    border-color: transparent;
    box-shadow: 0 30px 60px rgba(15,36,68,0.18);
}
.hp-job-glow {
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--hp-primary), var(--hp-accent), var(--hp-grad-end));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s;
    z-index: 2;
}
.hp-job-card:hover .hp-job-glow { transform: scaleX(1); }
.hp-job-hover-bg {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(37,99,235,0.03) 0%, transparent 60%);
    opacity: 0;
    transition: opacity 0.4s;
    z-index: 0;
}
.hp-job-card:hover .hp-job-hover-bg { opacity: 1; }
.hp-job-card > * { position: relative; z-index: 1; }

.hp-job-feat {
    position: absolute;
    top: 20px; right: 20px;
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    box-shadow: 0 6px 16px rgba(245,158,11,0.3);
    z-index: 2;
}
.hp-job-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 22px;
}
.hp-job-icon {
    width: 56px; height: 56px;
    border-radius: 16px;
    background: linear-gradient(135deg, var(--hp-secondary), var(--hp-primary));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    box-shadow: 0 10px 24px rgba(37,99,235,0.28);
    transition: transform 0.4s;
}
.hp-job-card:hover .hp-job-icon {
    transform: scale(1.1) rotate(-6deg);
}
.hp-job-type {
    padding: 7px 14px;
    background: rgba(37,99,235,0.1);
    color: var(--hp-primary);
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.hp-job-title {
    font-size: 19px;
    font-weight: 800;
    color: var(--hp-text-primary);
    margin-bottom: 8px;
    line-height: 1.3;
    letter-spacing: -0.3px;
}
.hp-job-dept {
    font-size: 13px;
    color: var(--hp-text-muted);
    margin-bottom: 20px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}
.hp-job-dept i { color: var(--hp-primary); font-size: 13px; }
.hp-job-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px dashed var(--hp-border);
}
.hp-job-meta span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    color: var(--hp-text-muted);
    font-weight: 500;
}
.hp-job-meta i { color: var(--hp-primary); }
.hp-job-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
}
.hp-job-posted {
    font-size: 12px;
    color: var(--hp-text-muted);
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.hp-job-apply {
    color: var(--hp-primary);
    font-weight: 800;
    font-size: 13.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: gap 0.3s;
}
.hp-job-card:hover .hp-job-apply { gap: 12px; }

/* ============================================================
   BENEFITS — NUMBERED
   ============================================================ */
.hp-benefits-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
}
.hp-benefit-card {
    background: var(--hp-card-bg);
    border-radius: 22px;
    padding: 36px 32px;
    border: 1.5px solid var(--hp-border);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.hp-benefit-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--hp-primary), var(--hp-accent));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s;
}
.hp-benefit-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.12);
    border-color: transparent;
}
.hp-benefit-card:hover::before { transform: scaleX(1); }
.hp-benefit-number {
    position: absolute;
    top: 22px; right: 26px;
    font-size: 56px;
    font-weight: 900;
    color: var(--hp-text-primary);
    opacity: 0.05;
    line-height: 1;
    letter-spacing: -3px;
    font-family: 'SF Mono', Monaco, monospace;
}
[data-theme="dark"] .hp-benefit-number { opacity: 0.08; }
.hp-benefit-icon {
    width: 72px; height: 72px;
    border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    font-size: 32px;
    margin-bottom: 24px;
    transition: transform 0.5s;
}
.hp-benefit-card:hover .hp-benefit-icon {
    transform: scale(1.12) rotate(-8deg);
}
.hp-benefit-title {
    font-size: 19px;
    font-weight: 800;
    color: var(--hp-text-primary);
    margin-bottom: 12px;
    letter-spacing: -0.3px;
}
.hp-benefit-desc {
    font-size: 14.5px;
    color: var(--hp-text-muted);
    line-height: 1.7;
    margin: 0 0 16px;
}
.hp-benefit-arrow {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: rgba(37,99,235,0.08);
    color: var(--hp-primary);
    display: flex; align-items: center; justify-content: center;
    font-size: 15px;
    transition: all 0.3s;
    opacity: 0.6;
}
.hp-benefit-card:hover .hp-benefit-arrow {
    opacity: 1;
    background: var(--hp-primary);
    color: #fff;
    transform: translateX(4px);
}

/* ============================================================
   TESTIMONIALS
   ============================================================ */
.hp-testi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 24px;
}
.hp-testi-card {
    background: var(--hp-card-bg);
    border-radius: 22px;
    padding: 36px 32px;
    border: 1.5px solid var(--hp-border);
    position: relative;
    transition: all 0.4s;
}
.hp-testi-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.12);
    border-color: transparent;
}
.hp-testi-quote {
    position: absolute;
    top: 24px; right: 28px;
    font-size: 48px;
    line-height: 1;
    color: rgba(37,99,235,0.1);
}
[data-theme="dark"] .hp-testi-quote { color: rgba(96,165,250,0.15); }
.hp-testi-stars {
    color: #f59e0b;
    font-size: 15px;
    margin-bottom: 18px;
    display: flex;
    gap: 3px;
}
.hp-testi-msg {
    font-size: 15px;
    line-height: 1.75;
    color: var(--hp-text-secondary);
    font-style: italic;
    margin-bottom: 26px;
    position: relative;
    z-index: 1;
}
.hp-testi-author {
    display: flex;
    align-items: center;
    gap: 14px;
    padding-top: 22px;
    border-top: 1px solid var(--hp-border);
}
.hp-testi-avatar {
    width: 54px; height: 54px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--hp-primary), var(--hp-accent));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 20px;
    flex-shrink: 0;
    box-shadow: 0 10px 24px rgba(37,99,235,0.28);
}
.hp-testi-name {
    font-weight: 800;
    color: var(--hp-text-primary);
    font-size: 15px;
    margin-bottom: 3px;
}
.hp-testi-role {
    font-size: 12.5px;
    color: var(--hp-text-muted);
}

/* ============================================================
   BLOG
   ============================================================ */
.hp-blog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 24px;
}
.hp-blog-card {
    background: var(--hp-card-bg);
    border-radius: 22px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    border: 1.5px solid var(--hp-border);
    transition: all 0.4s;
    display: flex;
    flex-direction: column;
}
.hp-blog-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 30px 60px rgba(15,36,68,0.18);
    border-color: transparent;
}
.hp-blog-image {
    height: 220px;
    background: linear-gradient(135deg, var(--hp-primary), var(--hp-accent));
    overflow: hidden;
    position: relative;
}
.hp-blog-image img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.6s;
}
.hp-blog-card:hover .hp-blog-image img { transform: scale(1.1); }
.hp-blog-placeholder {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 64px;
}
.hp-blog-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 60%, rgba(0,0,0,0.2));
    pointer-events: none;
}
.hp-blog-body {
    padding: 26px;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.hp-blog-meta-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}
.hp-blog-cat {
    display: inline-block;
    padding: 5px 12px;
    background: rgba(37,99,235,0.1);
    color: var(--hp-primary);
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.hp-blog-time {
    font-size: 11.5px;
    color: var(--hp-text-muted);
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.hp-blog-title {
    font-size: 18px;
    font-weight: 800;
    color: var(--hp-text-primary);
    margin-bottom: 10px;
    line-height: 1.35;
    letter-spacing: -0.3px;
}
.hp-blog-excerpt {
    font-size: 14px;
    color: var(--hp-text-muted);
    line-height: 1.7;
    margin-bottom: 20px;
    flex: 1;
}
.hp-blog-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 18px;
    border-top: 1px solid var(--hp-border);
    font-size: 12.5px;
    color: var(--hp-text-muted);
}
.hp-blog-read {
    color: var(--hp-primary);
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: gap 0.25s;
}
.hp-blog-card:hover .hp-blog-read { gap: 10px; }

/* ============================================================
   CTA — MASSIVE
   ============================================================ */
.hp-cta-section { padding: var(--hp-section-pad) 0 100px; background: var(--hp-bg-primary); }
.hp-cta-card {
    background: linear-gradient(135deg, var(--hp-secondary) 0%, var(--hp-primary) 50%, var(--hp-accent) 100%);
    background-size: 200% 200%;
    border-radius: 36px;
    padding: 90px 60px;
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 40px 90px rgba(37,99,235,0.35);
    animation: hpGradientShift 10s ease infinite;
}
.hp-cta-blob-1, .hp-cta-blob-2, .hp-cta-blob-3 {
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
}
.hp-cta-blob-1 {
    width: 600px; height: 600px;
    background: radial-gradient(circle, rgba(255,255,255,0.2), transparent 70%);
    top: -300px; right: -200px;
}
.hp-cta-blob-2 {
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(236,72,153,0.4), transparent 70%);
    bottom: -250px; left: -150px;
}
.hp-cta-blob-3 {
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.1), transparent 70%);
    top: 30%; left: 30%;
}
.hp-cta-grid {
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
    pointer-events: none;
    mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 30%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, #000 30%, transparent 100%);
}
.hp-cta-content { position: relative; z-index: 1; }
.hp-cta-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    background: rgba(255,255,255,0.15);
    color: #fff;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 26px;
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
}
.hp-cta-title {
    font-size: 52px;
    font-weight: 900;
    color: #fff;
    letter-spacing: -2.5px;
    margin-bottom: 20px;
    line-height: 1.1;
}
.hp-cta-subtitle {
    font-size: 18px;
    color: rgba(255,255,255,0.92);
    margin-bottom: 44px;
    max-width: 640px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
}
.hp-cta-buttons {
    display: flex;
    gap: 14px;
    justify-content: center;
    flex-wrap: wrap;
    margin-bottom: 32px;
}
.hp-btn-cta-white {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 18px 36px;
    background: #fff;
    color: var(--hp-secondary);
    border-radius: var(--hp-btn-radius);
    font-size: 15px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 14px 34px rgba(0,0,0,0.18);
}
.hp-btn-cta-white:hover {
    transform: translateY(-5px);
    box-shadow: 0 24px 50px rgba(0,0,0,0.28);
    color: var(--hp-secondary);
}
.hp-btn-cta-outline {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 18px 36px;
    background: rgba(255,255,255,0.12);
    color: #fff;
    border: 2px solid rgba(255,255,255,0.35);
    border-radius: var(--hp-btn-radius);
    font-size: 15px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(10px);
}
.hp-btn-cta-outline:hover {
    background: rgba(255,255,255,0.22);
    border-color: #fff;
    color: #fff;
    transform: translateY(-5px);
}
.hp-cta-trust {
    font-size: 13px;
    color: rgba(255,255,255,0.8);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
}
.hp-cta-trust strong { color: #fff; font-weight: 800; }
.hp-cta-trust i { color: #6ee7b7; }

/* ============================================================
   REVEAL ANIMATIONS
   ============================================================ */
.hp-reveal { opacity: 0; transform: translateY(30px); transition: opacity 0.8s, transform 0.8s; }
.hp-reveal.revealed { opacity: 1; transform: translateY(0); }

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 1200px) {
    .hp-hero-title { font-size: 58px; letter-spacing: -2.5px; }
}
@media (max-width: 991px) {
    .hp-hero { padding: 70px 0 90px; }
    .hp-hero-inner { grid-template-columns: 1fr; gap: 60px; }
    .hp-hero-title { font-size: 48px; letter-spacing: -2px; }
    .hp-hero-subtitle { font-size: 16px; }
    .hp-hero-right { min-height: 440px; }
    .hp-hero-mockup { transform: none; max-width: 100%; }
    .hp-hero-mockup:hover { transform: scale(1.02); }
    .hp-float-badge { display: none; }
    .hp-stats-strip { margin-top: -50px; }
    .hp-stats-grid { grid-template-columns: repeat(2, 1fr); padding: 26px 20px; gap: 16px; }
    .hp-stat-item:nth-child(2)::after { display: none; }
    .hp-stat-item { gap: 12px; }
    .hp-stat-icon { width: 48px; height: 48px; font-size: 20px; }
    .hp-stat-number { font-size: 26px; }
    .hp-section-heading { font-size: 34px; letter-spacing: -1.2px; }
    .hp-cta-card { padding: 70px 40px; }
    .hp-cta-title { font-size: 40px; letter-spacing: -1.5px; }
    .hp-section { padding: 70px 0; }
    .hp-cta-section { padding: 70px 0 80px; }
    .hp-section-head { margin-bottom: 40px; }
    .hp-section-head-center { margin-bottom: 44px; }
}
@media (max-width: 576px) {
    .hp-hero { padding: 50px 0 70px; }
    .hp-hero-title { font-size: 36px; letter-spacing: -1.5px; line-height: 1.1; }
    .hp-hero-badge { font-size: 11.5px; padding: 7px 14px 7px 8px; }
    .hp-hero-subtitle { font-size: 15px; }
    .hp-hero-cta { gap: 10px; }
    .hp-hero-cta > * { width: 100%; justify-content: center; padding: 16px 24px; font-size: 14px; }
    .hp-hero-trust { gap: 12px; }
    .hp-trust-avatar { width: 40px; height: 40px; font-size: 13px; margin-left: -12px; }
    .hp-stats-grid { grid-template-columns: 1fr; padding: 22px; gap: 12px; }
    .hp-stat-item::after { display: none !important; }
    .hp-stat-item { padding: 10px; }
    .hp-stat-number { font-size: 24px; }
    .hp-section-heading { font-size: 26px; letter-spacing: -0.8px; }
    .hp-section-subtitle { font-size: 14.5px; }
    .hp-section { padding: 55px 0; }
    .hp-jobs-grid, .hp-benefits-grid, .hp-testi-grid, .hp-blog-grid { grid-template-columns: 1fr; gap: 16px; }
    .hp-job-card, .hp-benefit-card, .hp-testi-card, .hp-blog-card { border-radius: 18px; }
    .hp-benefit-card { padding: 28px 24px; }
    .hp-cta-card { padding: 50px 24px; border-radius: 24px; }
    .hp-cta-title { font-size: 28px; letter-spacing: -1px; }
    .hp-cta-subtitle { font-size: 15px; margin-bottom: 32px; }
    .hp-cta-buttons > * { width: 100%; justify-content: center; padding: 15px 24px; }
    .hp-section-head { flex-direction: column; align-items: flex-start; }
    .hp-view-all { width: 100%; justify-content: center; }
    .hp-benefit-number { font-size: 44px; }
}
</style>

<script>
/* ============================================================
   PREMIUM HOMEPAGE INTERACTIONS
   ============================================================ */
(function() {
    'use strict';

    // ---------- Reveal on scroll ----------
    const reveals = document.querySelectorAll('.hp-reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
        reveals.forEach(el => io.observe(el));
    } else {
        reveals.forEach(el => el.classList.add('revealed'));
    }

    // ---------- Animated counter ----------
    const counters = document.querySelectorAll('.hp-stat-number[data-count]');
    if (counters.length && 'IntersectionObserver' in window) {
        const counterIO = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.count, 10) || 0;
                const duration = 1400;
                const startTime = performance.now();

                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(target * eased).toLocaleString();
                    if (progress < 1) requestAnimationFrame(tick);
                    else el.textContent = target.toLocaleString() + (target > 0 ? '' : '');
                }
                requestAnimationFrame(tick);
                counterIO.unobserve(el);
            });
        }, { threshold: 0.5 });
        counters.forEach(c => counterIO.observe(c));
    } else {
        counters.forEach(c => c.textContent = (c.dataset.count || 0).toLocaleString());
    }

    // ---------- Parallax mockup ----------
    const mockup = document.querySelector('.hp-hero-mockup');
    const hero = document.querySelector('.hp-hero');
    if (mockup && hero && window.innerWidth > 991) {
        hero.addEventListener('mousemove', (e) => {
            const rect = hero.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            mockup.style.transform = `rotateY(${-6 + x * 6}deg) rotateX(${3 - y * 6}deg) translateZ(0)`;
        });
        hero.addEventListener('mouseleave', () => {
            mockup.style.transform = 'rotateY(-6deg) rotateX(3deg)';
        });
    }
})();

/* ============================================================
   VIDEO SLIDER
   ============================================================ */
(function initVideoSlider() {
    const slider = document.getElementById('videoSlider');
    const prevBtn = document.getElementById('videoScrollPrev');
    const nextBtn = document.getElementById('videoScrollNext');
    const dots = document.querySelectorAll('.hp-video-dot');
    const cards = document.querySelectorAll('.hp-video-card');
    const modal = document.getElementById('videoModal');
    const modalPlayer = document.getElementById('videoModalPlayer');
    const modalTitle = document.getElementById('videoModalTitle');

    if (!slider || !cards.length) return;

    // ---------- SCROLL NAVIGATION ----------
    function scrollByCard(dir) {
        const firstCard = cards[0];
        const cardWidth = firstCard.offsetWidth + 20; // gap
        slider.scrollBy({ left: dir * cardWidth, behavior: 'smooth' });
    }

    prevBtn?.addEventListener('click', () => scrollByCard(-1));
    nextBtn?.addEventListener('click', () => scrollByCard(1));

    // ---------- UPDATE BUTTONS ----------
    function updateButtons() {
        if (!prevBtn || !nextBtn) return;
        const max = slider.scrollWidth - slider.clientWidth - 5;
        prevBtn.disabled = slider.scrollLeft <= 5;
        nextBtn.disabled = slider.scrollLeft >= max;
    }
    slider.addEventListener('scroll', updateButtons);
    window.addEventListener('resize', updateButtons);
    setTimeout(updateButtons, 100);

    // ---------- UPDATE DOTS ----------
    function updateDots() {
        const scrollLeft = slider.scrollLeft;
        const cardWidth = cards[0].offsetWidth + 20;
        const activeIdx = Math.round(scrollLeft / cardWidth);
        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === activeIdx);
        });
    }
    slider.addEventListener('scroll', updateDots);

    dots.forEach(dot => {
        dot.addEventListener('click', () => {
            const idx = parseInt(dot.dataset.index, 10);
            const cardWidth = cards[0].offsetWidth + 20;
            slider.scrollTo({ left: idx * cardWidth, behavior: 'smooth' });
        });
    });

    // ---------- MODAL ----------
    function openVideo(card) {
        const embed = card.dataset.videoEmbed;
        const type = card.dataset.videoType;
        const title = card.dataset.videoTitle;

        if (!embed) return;

        modalTitle.textContent = title || 'Video';
        modalPlayer.innerHTML = '';

        let el;
        if (type === 'mp4' || type === 'upload') {
            el = document.createElement('video');
            el.src = embed;
            el.controls = true;
            el.autoplay = true;
            el.playsInline = true;
        } else {
            el = document.createElement('iframe');
            el.src = embed;
            el.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            el.allowFullscreen = true;
        }
        modalPlayer.appendChild(el);

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeVideo() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        // Stop playback by clearing the player
        setTimeout(() => { modalPlayer.innerHTML = ''; }, 300);
    }

    cards.forEach(card => {
        card.addEventListener('click', () => openVideo(card));
    });

    modal?.addEventListener('click', (e) => {
        if (e.target.hasAttribute('data-close')) closeVideo();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeVideo();
    });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
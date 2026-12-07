<?php
/**
 * Public Footer — Dynamic + Animated Logo
 * - Brand name & logo from HEADER settings (site_setting)
 * - Animated footer logo
 * - Newsletter, columns, links, social from footer_settings
 */

if (!isset($pdo) || !$pdo) {
    require_once __DIR__ . '/../config/database.php';
    $pdo = $GLOBALS['pdo'] ?? null;
}

// ============================================================
// BRAND — From HEADER settings (site_settings)
// ============================================================
if (!function_exists('site_setting')) {
    function site_setting($key, $default = '') {
        global $pdo;
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                if ($pdo) {
                    foreach ($pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll() as $r) {
                        $cache[$r['setting_key']] = $r['setting_value'];
                    }
                }
            } catch (Exception $e) {}
        }
        return $cache[$key] ?? $default;
    }
}
if (!function_exists('site_logo_url')) {
    function site_logo_url() {
        return site_setting('site_logo', '') ?: '';
    }
}

$siteName    = site_setting('site_name', 'Work Portal');
$siteTagline = site_setting('site_tagline', 'Technology Solutions');
$logoIcon    = site_setting('logo_icon', 'bi-kanban-fill');
$siteLogo    = site_logo_url();

// ============================================================
// FOOTER SETTINGS
// ============================================================
$fs = [];
try {
    if ($pdo) {
        foreach ($pdo->query("SELECT setting_key, setting_value FROM footer_settings")->fetchAll() as $r) {
            $fs[$r['setting_key']] = $r['setting_value'];
        }
    }
} catch (Exception $e) {}
$fsGet = fn($k, $d = '') => $fs[$k] ?? $d;

// Columns
$footerColumns = [];
try {
    if ($pdo) {
        $footerColumns = $pdo->query("
            SELECT * FROM footer_columns
            WHERE is_active = 1
            ORDER BY sort_order, id
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}

// Links
$footerLinks = [];
try {
    if ($pdo) {
        $rows = $pdo->query("
            SELECT * FROM footer_links
            WHERE is_active = 1
            ORDER BY sort_order, id
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $footerLinks[$r['column_key']][] = $r;
        }
    }
} catch (Exception $e) {}

// Fallback
if (empty($footerColumns)) {
    $footerColumns = [
        ['column_key' => 'quick-links', 'column_title' => 'Quick Links',     'column_type' => 'links'],
        ['column_key' => 'candidates',  'column_title' => 'For Candidates',  'column_type' => 'links'],
        ['column_key' => 'contact',     'column_title' => 'Contact',         'column_type' => 'contact'],
    ];
    $footerLinks = [
        'quick-links' => [
            ['label' => 'Home',     'url' => 'index.php',   'icon' => null, 'open_new_tab' => 0],
            ['label' => 'About Us', 'url' => 'about.php',   'icon' => null, 'open_new_tab' => 0],
            ['label' => 'Careers',  'url' => 'careers.php', 'icon' => null, 'open_new_tab' => 0],
            ['label' => 'Contact',  'url' => 'contact.php', 'icon' => null, 'open_new_tab' => 0],
        ],
        'candidates' => [
            ['label' => 'Browse Jobs',       'url' => 'careers.php',            'icon' => null, 'open_new_tab' => 0],
            ['label' => 'Track Application', 'url' => 'track-application.php', 'icon' => null, 'open_new_tab' => 0],
        ],
    ];
}

// Colors
$footerBgFrom     = $fsGet('footer_gradient_from', '#0f1a2e');
$footerBgTo       = $fsGet('footer_gradient_to', '#1B365D');
$footerBgPlain    = $fsGet('footer_bg', '#0f1a2e');
$footerBgGradient = $fsGet('footer_bg_gradient', '1') === '1';
$footerText       = $fsGet('footer_text', '#94a3b8');
$footerHeading    = $fsGet('footer_heading', '#ffffff');
$footerAccent     = $fsGet('footer_accent', '#60a5fa');
$footerDivider    = $fsGet('footer_divider', '1') === '1';
$footerBottomBg   = $fsGet('footer_bottom_bg', '#0a1325');

$footerBg = $footerBgGradient
    ? "linear-gradient(135deg, {$footerBgFrom} 0%, {$footerBgTo} 100%)"
    : $footerBgPlain;
?>

<link rel="stylesheet" href="/work-portal/public/assets/css/site-footer?v=2">
<script src="/work-portal/public/assets/js/footer-newsletter.js?v=1" defer></script>

<footer class="public-footer">

    <?php if ($fsGet('newsletter_show', '1') === '1'): ?>
    <!-- NEWSLETTER -->
    <div class="footer-newsletter">
        <div class="container">
            <div class="footer-newsletter-inner">
                <div class="footer-newsletter-text">
                    <h3 class="footer-newsletter-title"><?= htmlspecialchars($fsGet('newsletter_title', 'Stay Updated')) ?></h3>
                    <p class="footer-newsletter-sub"><?= htmlspecialchars($fsGet('newsletter_sub', 'Get job alerts & news delivered to your inbox')) ?></p>
                </div>
                <form class="footer-newsletter-form" data-newsletter-demo>
                    <input type="email" placeholder="<?= htmlspecialchars($fsGet('newsletter_placeholder', 'Enter your email')) ?>" required>
                    <button type="submit" class="footer-newsletter-btn">
                        <i class="bi bi-send-fill"></i> <?= htmlspecialchars($fsGet('newsletter_btn', 'Subscribe')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- MAIN GRID -->
    <div class="footer-main">
        <div class="container">
            <div class="footer-grid">

                <!-- ============ BRAND (Header's site_name + logo) ============ -->
                <div class="footer-col">
                    <a href="index.php" class="footer-brand-logo">

                        <?php if ($siteLogo): ?>
                            <!-- Custom uploaded logo with animation -->
                            <img src="<?= htmlspecialchars($siteLogo) ?>"
                                 class="footer-brand-image"
                                 alt="<?= htmlspecialchars($siteName) ?>">

                        <?php elseif ($fsGet('brand_show_logo', '1') === '1'): ?>
                            <!-- Animated icon logo -->
                            <div class="footer-brand-icon">
                                <i class="bi <?= htmlspecialchars($logoIcon) ?>"></i>
                            </div>
                        <?php endif; ?>

                        <div>
                            <div class="footer-brand-name"><?= htmlspecialchars($siteName) ?></div>
                            <?php if ($siteTagline): ?>
                                <div class="footer-brand-tagline"><?= htmlspecialchars($siteTagline) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>

                    <p class="footer-desc"><?= htmlspecialchars($fsGet('brand_tagline', "Building tomorrow's technology today. Join us in creating innovative solutions that matter.")) ?></p>

                    <?php if ($fsGet('social_show', '1') === '1'): ?>
                    <div class="footer-social">
                        <?php
                        $socials = [
                            'social_linkedin'  => ['bi-linkedin',    'LinkedIn'],
                            'social_twitter'   => ['bi-twitter-x',   'Twitter'],
                            'social_facebook'  => ['bi-facebook',    'Facebook'],
                            'social_instagram' => ['bi-instagram',   'Instagram'],
                            'social_youtube'   => ['bi-youtube',     'YouTube'],
                            'social_github'    => ['bi-github',      'GitHub'],
                        ];
                        foreach ($socials as $key => [$icon, $label]):
                            $url = $fsGet($key, '');
                            if ($url === '') continue;
                        ?>
                            <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener" title="<?= $label ?>">
                                <i class="bi <?= $icon ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ============ DYNAMIC COLUMNS ============ -->
                <?php foreach ($footerColumns as $col):
                    $key = $col['column_key'];
                    $type = $col['column_type'] ?? 'links';
                    if ($key === 'brand') continue;
                ?>
                    <div class="footer-col">
                        <h5><?= htmlspecialchars($col['column_title']) ?></h5>

                        <?php if ($type === 'contact'): ?>
                            <div class="footer-contact-item">
                                <div class="footer-contact-icon"><i class="bi bi-envelope-fill"></i></div>
                                <div>
                                    <a href="mailto:<?= htmlspecialchars($fsGet('contact_email', '')) ?>">
                                        <?= htmlspecialchars($fsGet('contact_email', 'careers@workportal.local')) ?>
                                    </a>
                                </div>
                            </div>
                            <div class="footer-contact-item">
                                <div class="footer-contact-icon"><i class="bi bi-telephone-fill"></i></div>
                                <div>
                                    <a href="tel:<?= preg_replace('/[^0-9+]/', '', $fsGet('contact_phone', '')) ?>">
                                        <?= htmlspecialchars($fsGet('contact_phone', '+91 98765 43210')) ?>
                                    </a>
                                </div>
                            </div>
                            <div class="footer-contact-item">
                                <div class="footer-contact-icon"><i class="bi bi-geo-alt-fill"></i></div>
                                <div><?= htmlspecialchars($fsGet('contact_address', 'Mumbai, India')) ?></div>
                            </div>

                        <?php elseif ($type === 'text'): ?>
                            <p class="footer-desc"><?= htmlspecialchars($col['column_title']) ?></p>

                        <?php else: ?>
                            <?php if (!empty($footerLinks[$key])): foreach ($footerLinks[$key] as $link): ?>
                                <a href="<?= htmlspecialchars($link['url']) ?>"
                                   class="footer-link"
                                   <?= !empty($link['open_new_tab']) ? 'target="_blank" rel="noopener"' : '' ?>>
                                    <?php if (!empty($link['icon'])): ?>
                                        <i class="bi <?= htmlspecialchars($link['icon']) ?>"></i>
                                    <?php else: ?>
                                        <i class="bi bi-chevron-right footer-link-chevron"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($link['label']) ?>
                                </a>
                            <?php endforeach; else: ?>
                                <p class="footer-no-links">No links</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>
    </div>

    <!-- BOTTOM BAR -->
    <div class="footer-bottom">
        <div class="container">
            <div class="footer-bottom-inner">
                <p class="footer-bottom-copy">
                    <i class="bi bi-c-circle"></i>
                    <?= date('Y') ?>
                    <strong><?= htmlspecialchars($siteName) ?></strong>.
                    <?= htmlspecialchars($fsGet('copyright_text', 'All rights reserved.')) ?>
                </p>
                <div class="footer-bottom-links">
                    <a href="page.php?slug=privacy">Privacy Policy</a>
                    <a href="page.php?slug=terms">Terms &amp; Conditions</a>
                </div>
            </div>

            <?php if ($fsGet('show_attribution', '0') === '1' && $fsGet('attribution_text')): ?>
                <div class="footer-attribution">
                    <?= htmlspecialchars($fsGet('attribution_text')) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<!-- PWA INSTALL BANNER -->
<?php $__pwa = __DIR__ . '/pwa-install.php'; if (file_exists($__pwa)) include $__pwa; ?>

<!-- LIVE CHAT WIDGET -->
<?php $__chat = __DIR__ . '/live-chat.php'; if (file_exists($__chat)) include $__chat; ?>

<!-- SERVICE WORKER REGISTRATION -->
<?php $__sw = __DIR__ . '/sw-register.php'; if (file_exists($__sw)) include $__sw; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
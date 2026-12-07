<?php
/**
 * Public Portal — Dynamic Header (FINAL)
 * - Safe loads site-settings.php with fallback helpers
 * - Font consistency with homepage_theme
 * - Login + Register + Track in single user dropdown
 * - Logged-in user chip with dropdown
 * - Mobile responsive + dark mode
 */

// ============================================================
// SAFE INCLUDE: site-settings.php (with fallback)
// ============================================================
$__ssPaths = [
    __DIR__ . '/../../includes/site-settings.php',
    __DIR__ . '/../includes/site-settings.php',
    __DIR__ . '/site-settings.php',
];
foreach ($__ssPaths as $__p) {
    if (file_exists($__p)) { require_once $__p; break; }
}

// ---------- Fallback: site_setting() ----------
if (!function_exists('site_setting')) {
    function site_setting($key, $default = '') {
        global $pdo;
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                if (!isset($pdo) || !$pdo) {
                    require_once __DIR__ . '/../config/database.php';
                    $pdo = $GLOBALS['pdo'] ?? null;
                }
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

// ---------- Fallback: site_logo_url() ----------
if (!function_exists('site_logo_url')) {
    function site_logo_url() {
        return site_setting('site_logo', '') ?: '';
    }
}

// ---------- Fallback: site_nav_links() ----------
if (!function_exists('site_nav_links')) {
    function site_nav_links() {
        global $pdo;
        static $links = null;
        if ($links !== null) return $links;
        $links = [];
        try {
            if (!isset($pdo) || !$pdo) {
                require_once __DIR__ . '/../config/database.php';
                $pdo = $GLOBALS['pdo'] ?? null;
            }
            if ($pdo) {
                $links = $pdo->query("
                    SELECT * FROM site_nav_links
                    WHERE is_active = 1
                    ORDER BY sort_order, id
                ")->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {}
        return $links;
    }
}

// ============================================================
// GLOBAL FONT CONSISTENCY
// ============================================================
$__theme = [];
try {
    $__pdo = $GLOBALS['pdo'] ?? null;
    if (!$__pdo) {
        try {
            require_once __DIR__ . '/../config/database.php';
            $__pdo = $GLOBALS['pdo'] ?? null;
        } catch (Exception $e) {}
    }
    if ($__pdo) {
        foreach ($__pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll() as $r) {
            $__theme[$r['setting_key']] = $r['setting_value'];
        }
    }
} catch (Exception $e) {}

$__baseFontSize = (int)($__theme['base_font_size'] ?? 16);
$__bodyFont     = $__theme['body_font']     ?? 'Inter';
$__headingFont  = $__theme['heading_font']  ?? 'Inter';

if (!isset($pageTitle))  $pageTitle  = 'Welcome';
if (!isset($activePage)) $activePage = '';

// ============================================================
// LOAD DYNAMIC SETTINGS
// ============================================================
$siteName       = site_setting('site_name', 'Work Portal');
$siteTagline    = site_setting('site_tagline', 'Technology Solutions');
$siteLogo       = site_logo_url();
$logoIcon       = site_setting('logo_icon', 'bi-kanban-fill');
$headerStyle    = site_setting('header_style', 'solid');
$headerSticky   = site_setting('header_sticky', '1') === '1';
$headerBg       = site_setting('header_bg', '#ffffff');
$headerText     = site_setting('header_text', '#1B365D');
$headerAccent   = site_setting('header_accent', '#2563EB');
$gradFrom       = site_setting('header_gradient_from', '#1B365D');
$gradTo         = site_setting('header_gradient_to', '#2563EB');
$showTrack      = site_setting('header_show_track', '1') === '1';
$showRegister   = site_setting('header_show_register', '1') === '1';
$loginText      = site_setting('header_login_text', 'Login');
$loginLink      = site_setting('header_login_link', 'login.php');
$topbarEnabled  = site_setting('topbar_enabled', '0') === '1';
$topbarText     = site_setting('topbar_text', '');
$topbarLink     = site_setting('topbar_link', '#');
$topbarBg       = site_setting('topbar_bg', '#1B365D');
$topbarColor    = site_setting('topbar_text_color', '#ffffff');
$navLinks       = site_nav_links();

// ============================================================
// LOGIN STATUS
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

$isLoggedIn  = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
$loggedInUser = null;

if ($isLoggedIn) {
    $loggedInUser = [
        'id'    => $_SESSION['user_id'] ?? $_SESSION['admin_id'],
        'name'  => $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'User',
        'email' => $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'Employee',
    ];
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars($siteName) ?></title>

<script src="/work-portal/public/assets/js/theme-init.js?v=1"></script>

<meta name="description" content="<?= htmlspecialchars($siteTagline) ?>">
<?php if (site_setting('site_favicon')): ?>
<link rel="icon" href="<?= htmlspecialchars(site_setting('site_favicon')) ?>">
<?php endif; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="/work-portal/assets/css/public.css" rel="stylesheet">
<link href="/work-portal/public/assets/css/dark-mode-public.css" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/public/assets/css/site-header?v=2">
</head>
<body>

<!-- ============================================================
     TOP NOTIFICATION BAR
     ============================================================ -->
<?php if ($topbarEnabled && $topbarText): ?>
<div class="top-notification-bar">
    <i class="bi bi-megaphone-fill"></i>
    <?= htmlspecialchars($topbarText) ?>
    <?php if ($topbarLink && $topbarLink !== '#'): ?>
        <a href="<?= htmlspecialchars($topbarLink) ?>">Learn more <i class="bi bi-arrow-right"></i></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============================================================
     MAIN HEADER
     ============================================================ -->
<header class="public-header" id="publicHeader">
    <div class="container">
        <div class="header-inner">

            <!-- ========== LOGO ========== -->
            <a href="index.php" class="logo">
                <?php if ($siteLogo): ?>
                    <img src="<?= htmlspecialchars($siteLogo) ?>" class="logo-image" alt="<?= htmlspecialchars($siteName) ?>">
                <?php else: ?>
                    <div class="logo-icon">
                        <i class="bi <?= htmlspecialchars($logoIcon) ?>"></i>
                    </div>
                <?php endif; ?>
                <div class="logo-text">
                    <strong><?= htmlspecialchars($siteName) ?></strong>
                    <small><?= htmlspecialchars($siteTagline) ?></small>
                </div>
            </a>

            <!-- ========== DESKTOP NAV ========== -->
            <nav class="main-nav">
                <?php foreach ($navLinks as $link):
                    $isActive = ($currentPage === $link['url'])
                        || (!empty($activePage) && strpos($link['url'], $activePage) !== false);
                ?>
                    <a href="<?= htmlspecialchars($link['url']) ?>"
                       class="nav-link <?= $isActive ? 'active' : '' ?>"
                       <?= !empty($link['open_new_tab']) ? 'target="_blank"' : '' ?>>
                        <?php if (!empty($link['icon'])): ?>
                            <i class="bi <?= htmlspecialchars($link['icon']) ?>"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($link['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- ========== RIGHT ACTIONS ========== -->
            <div class="header-actions">

                <!-- Dark mode toggle -->
                <div class="dm-toggle-slot">
                    <?php
                    $__dmPath = __DIR__ . '/dark-mode-toggle.php';
                    if (file_exists($__dmPath)) include $__dmPath;
                    ?>
                </div>

                <?php if ($isLoggedIn && $loggedInUser): ?>

                    <!-- ============================================ -->
                    <!-- LOGGED IN — User chip with dropdown -->
                    <!-- ============================================ -->
                    <div class="user-chip-wrap">
                        <div class="user-chip-header">
                            <div class="avatar"><?= strtoupper(substr($loggedInUser['name'], 0, 1)) ?></div>
                            <div class="chip-info d-none d-md-flex">
                                <span class="chip-name"><?= htmlspecialchars(explode(' ', $loggedInUser['name'])[0]) ?></span>
                                <span class="chip-role"><?= htmlspecialchars($loggedInUser['role']) ?></span>
                            </div>
                            <i class="bi bi-chevron-down chevron d-none d-md-block"></i>
                        </div>

                        <div class="user-dropdown-menu">
                            <div class="dropdown-header-user">
                                <strong><?= htmlspecialchars($loggedInUser['name']) ?></strong>
                                <small><?= htmlspecialchars($loggedInUser['email']) ?></small>
                            </div>
                            <a href="/work-portal/public/employee/dashboard.php"><i class="bi bi-speedometer2"></i> My Dashboard</a>
                            <a href="/work-portal/public/employee/tasks.php"><i class="bi bi-list-check"></i> My Tasks</a>
                            <a href="/work-portal/public/employee/attendance.php"><i class="bi bi-clock-history"></i> My Attendance</a>
                            <a href="/work-portal/public/employee/leaves.php"><i class="bi bi-calendar-x"></i> My Leaves</a>
                            <a href="/work-portal/public/employee/profile.php"><i class="bi bi-person-circle"></i> My Profile</a>
                            <hr>
                            <a href="/work-portal/public/logout.php" class="danger" data-confirm-logout>
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </div>
                    </div>

                <?php else: ?>

                    <!-- ============================================ -->
                    <!-- NOT LOGGED IN — Single user icon dropdown -->
                    <!-- ============================================ -->
                    <div class="user-menu-wrap" id="userMenuWrap">
                        <button type="button" class="user-menu-btn" id="userMenuBtn" aria-label="Account menu">
                            <span class="user-avatar-circle">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <span class="user-menu-text">Account</span>
                            <i class="bi bi-chevron-down user-menu-chevron"></i>
                        </button>

                        <div class="user-menu-dropdown" id="userMenuDropdown">
                            <div class="user-menu-header">
                                <div class="user-menu-header-title">Welcome 👋</div>
                                <div class="user-menu-header-sub">Sign in or create an account to get started</div>
                            </div>

                            <a href="<?= htmlspecialchars($loginLink) ?>" class="user-menu-item">
                                <i class="bi bi-box-arrow-in-right umi-blue"></i>
                                <div class="user-menu-item-body">
                                    <div class="user-menu-item-label"><?= htmlspecialchars($loginText ?: 'Login') ?></div>
                                    <div class="user-menu-item-desc">Access your account</div>
                                </div>
                                <i class="bi bi-chevron-right umi-arrow"></i>
                            </a>

                            <?php if ($showRegister): ?>
                            <a href="register.php" class="user-menu-item">
                                <i class="bi bi-person-plus-fill umi-green"></i>
                                <div class="user-menu-item-body">
                                    <div class="user-menu-item-label">Register</div>
                                    <div class="user-menu-item-desc">Create a new account</div>
                                </div>
                                <i class="bi bi-chevron-right umi-arrow"></i>
                            </a>
                            <?php endif; ?>

                            <?php if ($showTrack): ?>
                            <div class="user-menu-divider"></div>
                            <a href="track-application.php" class="user-menu-item">
                                <i class="bi bi-search umi-amber"></i>
                                <div class="user-menu-item-body">
                                    <div class="user-menu-item-label">Track Application</div>
                                    <div class="user-menu-item-desc">Check your status</div>
                                </div>
                                <i class="bi bi-chevron-right umi-arrow"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php endif; ?>

                <button class="mobile-menu-btn" aria-label="Menu">
                    <i class="bi bi-list" id="mobileMenuIcon"></i>
                </button>
            </div>

        </div>
    </div>
</header>

<!-- ============================================================
     MOBILE MENU
     ============================================================ -->
<div class="mobile-menu" id="mobileMenu">

    <?php if ($isLoggedIn && $loggedInUser): ?>
        <div class="mobile-user-card">
            <div class="avatar"><?= strtoupper(substr($loggedInUser['name'], 0, 1)) ?></div>
            <div class="mobile-user-card-info">
                <strong><?= htmlspecialchars($loggedInUser['name']) ?></strong>
                <small><?= htmlspecialchars($loggedInUser['email']) ?></small>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($navLinks as $link): ?>
        <a href="<?= htmlspecialchars($link['url']) ?>"
           <?= !empty($link['open_new_tab']) ? 'target="_blank"' : '' ?>>
            <?php if (!empty($link['icon'])): ?>
                <i class="bi <?= htmlspecialchars($link['icon']) ?>"></i>
            <?php endif; ?>
            <?= htmlspecialchars($link['label']) ?>
        </a>
    <?php endforeach; ?>

    <div class="menu-divider"></div>

    <?php if ($isLoggedIn && $loggedInUser): ?>
        <a href="/work-portal/public/employee/dashboard.php" class="btn-login-mobile">
            <i class="bi bi-speedometer2"></i> My Dashboard
        </a>
        <a href="/work-portal/public/employee/profile.php">
            <i class="bi bi-person-circle"></i> My Profile
        </a>
        <a href="/work-portal/public/employee/tasks.php">
            <i class="bi bi-list-check"></i> My Tasks
        </a>
        <a href="/work-portal/public/logout.php" class="danger" data-confirm-logout>
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    <?php else: ?>
        <a href="<?= htmlspecialchars($loginLink) ?>" class="btn-login-mobile">
            <i class="bi bi-box-arrow-in-right"></i> <?= htmlspecialchars($loginText ?: 'Login') ?>
        </a>
        <?php if ($showRegister): ?>
            <a href="register.php">
                <i class="bi bi-person-plus"></i> Create Account
            </a>
        <?php endif; ?>
        <?php if ($showTrack): ?>
            <a href="track-application.php">
                <i class="bi bi-search"></i> Track Application
            </a>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
$__dmsPath = __DIR__ . '/dark-mode-script.php';
if (file_exists($__dmsPath)) include $__dmsPath;
?>

<script src="/work-portal/public/assets/js/header.js?v=1"></script>
</body>
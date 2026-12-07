<?php
/**
 * Work Portal — Dynamic Header + Sidebar (v5.0 ROLE-AWARE)
 * ✦ Uses can() for every nav item — respects role_permissions
 * ✦ Super admin bypasses all checks
 * ✦ Dynamic sidebar from DB with fallback to hardcoded
 * ✦ Logo, favicon, user avatar support
 * ✦ Mini mode, mobile swipe, search, expand/collapse
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

// ============================================================
// AUTHENTICATED USER CONTEXT
// ============================================================
$user         = current_user();
$userId       = $user['id'] ?? 0;
$userName     = $user['full_name'] ?? 'User';
$userInitial  = strtoupper(mb_substr($userName, 0, 1));
$userRole     = $user['role_name'] ?? 'employee';
$roleDisplay  = $user['role_display'] ?? ucwords(str_replace('_', ' ', $userRole));
$isSuperAdmin = function_exists('is_super_admin') && is_super_admin($user);

$unreadCount = 0;
if ($userId && function_exists('get_unread_count')) {
    try {
        $unreadCount = (int)get_unread_count($userId);
    } catch (Throwable $e) {
        error_log('Admin sidebar unread count failed: ' . $e->getMessage());
    }
}

// ============================================================
// PERMISSION HELPER (safe fallback)
// ============================================================
if (!function_exists('_can')) {
    function _can($slug) {
        return $slug !== '' && function_exists('can') && can($slug);
    }
}

function _item_is_active($item) {
    $current = basename($_SERVER['PHP_SELF']);
    if (!empty($item['active_pages'])) {
        $pages = array_map('trim', explode(',', $item['active_pages']));
        if (in_array($current, $pages)) return true;
    }
    $urlPage = basename(parse_url($item['item_url'] ?? '', PHP_URL_PATH));
    return $urlPage === $current;
}

function _sidebar_url($url) {
    $url = trim((string)$url);
    if ($url === '' || ($parts = parse_url($url)) === false) return '#';
    if (isset($parts['scheme'])) {
        return strtolower($parts['scheme']) === 'https'
            && !empty($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass'])
            ? $url
            : '#';
    }

    if (str_starts_with($url, '//') || str_contains($url, '\\')) return '#';
    if (!str_starts_with($url, '/')) $url = '/work-portal/admin/' . $url;
    $parts = parse_url($url);
    if ($parts === false) return '#';
    $path = $parts['path'] ?? '';
    if (!preg_match('#^(?:/work-portal)?/admin/[a-zA-Z0-9_./-]*$#', $path)) return '#';
    if (in_array('..', explode('/', $path), true)) return '#';
    return $url;
}

function _sidebar_asset_url($path) {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https://#i', $path)) return $path;
    if (str_starts_with($path, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)) return '';
    return '/' . ltrim($path, '/');
}

// ============================================================
// QUICK STATS (for badges)
// ============================================================
$quickCounts = [
    'unverified' => ['user.manage', 'user.verify', "SELECT COUNT(*) FROM users WHERE is_email_verified = 0 AND deleted_at IS NULL"],
    'pending_offers' => ['offer.view', 'offer.manage', "SELECT COUNT(*) FROM offer_letters WHERE status IN ('draft','sent')"],
    'pending_leaves' => ['leave.approve', 'leave.manage', "SELECT COUNT(*) FROM leave_requests WHERE status='pending'"],
];
$counts = [];
foreach ($quickCounts as $key => [$permission, $alternatePermission, $sql]) {
    $counts[$key] = 0;
    if (!_can($permission) && !_can($alternatePermission)) continue;
    try {
        $counts[$key] = (int)$pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        error_log("Admin sidebar count failed ({$key}): " . $e->getMessage());
    }
}
$unverifiedCount = $counts['unverified'];
$pendingOffers = $counts['pending_offers'];
$pendingLeaves = $counts['pending_leaves'];

$badgeMap = [
    'unverified'     => $unverifiedCount,
    'pending_offers' => $pendingOffers,
    'pending_leaves' => $pendingLeaves,
    'unread'         => $unreadCount,
];

// ============================================================
// LOAD DYNAMIC SIDEBAR
// ============================================================
$dynamicSidebar = ['groups' => [], 'items' => []];
$sidebarSettings = [];
$useDynamic = false;

try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM sidebar_settings")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $sidebarSettings[$row['setting_key']] = $row['setting_value'];
    }

    $groupRows = $pdo->query("
        SELECT id, group_title, group_icon, permission_slug, badge_source
        FROM sidebar_groups
        WHERE is_active = 1
        ORDER BY sort_order, id
    ")->fetchAll(PDO::FETCH_ASSOC);
    $itemRows = $pdo->query("
        SELECT id, group_id, item_label, item_url, item_icon, permission_slug, active_pages, badge_source, open_new_tab
        FROM sidebar_items
        WHERE is_active = 1
        ORDER BY sort_order, id
    ")->fetchAll(PDO::FETCH_ASSOC);

    if ($groupRows) {
        $useDynamic = true;
        $dynamicSidebar['groups'] = $groupRows;
        foreach ($itemRows as $item) {
            $dynamicSidebar['items'][$item['group_id'] ?? 0][] = $item;
        }
    }
} catch (Throwable $e) {
    error_log('Dynamic sidebar load failed: ' . $e->getMessage());
}

// ============================================================
// BRANDING
// ============================================================
$sbBrandName     = $sidebarSettings['brand_name']     ?? 'Work Portal';
$sbBrandIcon     = $sidebarSettings['brand_icon']     ?? 'bi-kanban-fill';
$sbBrandSub      = $sidebarSettings['brand_subtitle'] ?? ($roleDisplay . ' Panel');
$sbSearchEnabled = ($sidebarSettings['search_enabled']    ?? '1') === '1';
$sbExpandBtns    = ($sidebarSettings['expand_all_btn']    ?? '1') === '1';
$sbMiniEnabled   = ($sidebarSettings['mini_mode_enabled'] ?? '1') === '1';
$sbLogo          = trim($sidebarSettings['brand_logo']    ?? '');
$sbFavicon       = trim($sidebarSettings['favicon']       ?? '');

$sbLogoUrl    = _sidebar_asset_url($sbLogo);
$sbFaviconUrl = _sidebar_asset_url($sbFavicon ?: $sbLogo);

// User avatar
$userAvatar = '';
$avatarName = trim((string)($user['avatar'] ?? ''));
if ($avatarName !== '' && basename($avatarName) === $avatarName
    && is_file(UPLOAD_PATH . '/avatars/' . $avatarName)) {
    $userAvatar = rtrim(BASE_URL, '/') . '/uploads/avatars/' . rawurlencode($avatarName);
} elseif (!empty($user['profile_image'])) {
    $userAvatar = _sidebar_asset_url($user['profile_image']);
}

// Notification count (via helper or fallback)
$notificationCount = $unreadCount;
$pageStylesheet = $adminPageStylesheet ?? '';
$pageStylesheetAllowed = is_string($pageStylesheet)
    && preg_match('#^/work-portal/assets/css/[a-zA-Z0-9_./-]+(?:\?[a-zA-Z0-9_.=&-]*)?$#', $pageStylesheet)
    && !str_contains($pageStylesheet, '..');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="<?= htmlspecialchars($sidebarSettings['sidebar_bg_from'] ?? '#1B365D') ?>">
<title><?= e(defined('SITE_NAME') ? SITE_NAME : $sbBrandName) ?></title>

<?php if ($sbFaviconUrl): ?>
<link rel="icon" href="<?= htmlspecialchars($sbFaviconUrl) ?>">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($sbFaviconUrl) ?>">
<?php endif; ?>

<script src="/work-portal/assets/js/admin-shell-preload.js"></script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="/work-portal/assets/css/style.css" rel="stylesheet">
<link href="/work-portal/assets/css/dark-mode.css" rel="stylesheet">
<link href="/work-portal/assets/css/admin-shell.css" rel="stylesheet">
<link href="/work-portal/assets/css/admin-sidebar.css?v=1" rel="stylesheet">
<?php if ($pageStylesheetAllowed): ?>
<link href="<?= e($pageStylesheet) ?>" rel="stylesheet">
<?php endif; ?>


</head>
<body class="admin-layout">

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="sidebar" id="sidebar">

    <!-- BRAND -->
    <div class="sidebar-brand">
        <div class="brand-logo">
            <?php if ($sbLogoUrl): ?>
                <img src="<?= htmlspecialchars($sbLogoUrl) ?>" alt="<?= htmlspecialchars($sbBrandName) ?>">
            <?php else: ?>
                <i class="bi <?= htmlspecialchars($sbBrandIcon) ?>"></i>
            <?php endif; ?>
        </div>
        <div class="brand-text">
            <h6><?= htmlspecialchars($sbBrandName) ?></h6>
            <small><?= htmlspecialchars($sbBrandSub) ?></small>
            <?php if ($isSuperAdmin): ?>
                <span class="brand-role-chip super"><i class="bi bi-shield-fill-check"></i> Super Admin</span>
            <?php else: ?>
                <span class="brand-role-chip"><i class="bi bi-person-badge-fill"></i> <?= htmlspecialchars($roleDisplay) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- SEARCH -->
    <?php if ($sbSearchEnabled): ?>
    <div class="sidebar-search" id="sidebarSearchWrap">
        <i class="bi bi-search search-icon"></i>
        <input type="text" id="sidebarSearch" placeholder="Search menu..." autocomplete="off">
        <span class="search-kbd">Ctrl /</span>
        <button type="button" class="search-clear" id="searchClear" title="Clear"><i class="bi bi-x"></i></button>
    </div>
    <?php endif; ?>

    <!-- TOOLBAR -->
    <?php if ($sbExpandBtns): ?>
    <div class="sidebar-toolbar">
        <button type="button" id="expandAllBtn"><i class="bi bi-arrows-expand"></i> Expand</button>
        <button type="button" id="collapseAllBtn"><i class="bi bi-arrows-collapse"></i> Collapse</button>
    </div>
    <?php endif; ?>

    <!-- NAV -->
    <nav class="sidebar-nav" id="sidebarNav">

        <?php if ($useDynamic): ?>
            <?php
            // First: build the list of VISIBLE groups (permission-filtered)
            $visibleGroups = [];
            foreach ($dynamicSidebar['groups'] as $group) {
                // Skip group if user lacks permission
                if (!empty($group['permission_slug']) && !_can($group['permission_slug'])) continue;

                $groupItems = $dynamicSidebar['items'][$group['id']] ?? [];

                // Filter items by permission
                $groupItems = array_filter($groupItems, function($it) {
                    return empty($it['permission_slug']) || _can($it['permission_slug']);
                });

                // Skip group if no items left after filtering
                if (empty($groupItems)) continue;

                $visibleGroups[] = ['group' => $group, 'items' => array_values($groupItems)];
            }
            ?>

            <?php if (empty($visibleGroups)): ?>
                <!-- No visible groups — user has restricted access -->
                <div class="sidebar-no-access">
                    <i class="bi bi-shield-lock-fill"></i>
                    <strong>Limited Access</strong>
                    <small>You don't have permission to access any menu sections yet. Contact your administrator.</small>
                </div>
            <?php else: ?>

                <!-- PINNED SECTION (populated by JS) -->
                <div id="pinnedSection">
                    <div class="sidebar-section">
                        <span><i class="bi bi-star-fill pinned-star"></i> Pinned</span>
                        <button type="button" class="section-action" id="clearPinsBtn" title="Clear all pins">Clear</button>
                    </div>
                    <div class="pinned-list" id="pinnedList"></div>
                </div>

                <!-- DYNAMIC GROUPS -->
                <?php foreach ($visibleGroups as $entry):
                    $group = $entry['group'];
                    $groupItems = $entry['items'];

                    // Determine if group should be open
                    $groupOpen = false;
                    foreach ($groupItems as $it) {
                        if (_item_is_active($it)) { $groupOpen = true; break; }
                    }

                    $badge = 0;
                    if (!empty($group['badge_source'])) {
                        $badge = $badgeMap[$group['badge_source']] ?? 0;
                    }
                ?>
                    <div class="sidebar-group <?= $groupOpen ? 'open' : '' ?>" data-group-id="<?= (int)$group['id'] ?>">
                        <button class="sidebar-group-toggle" data-tooltip="<?= htmlspecialchars($group['group_title']) ?>">
                            <div class="group-left">
                                <i class="bi <?= htmlspecialchars($group['group_icon']) ?> group-icon"></i>
                                <span><?= htmlspecialchars($group['group_title']) ?></span>
                                <?php if ($badge > 0): ?>
                                    <span class="group-count"><?= $badge > 9 ? '9+' : $badge ?></span>
                                <?php endif; ?>
                            </div>
                            <i class="bi bi-chevron-right group-arrow"></i>
                        </button>
                        <div class="sidebar-group-items">
                            <?php foreach ($groupItems as $item):
                                $isActive = _item_is_active($item);
                                $itemBadge = 0;
                                if (!empty($item['badge_source'])) {
                                    $itemBadge = $badgeMap[$item['badge_source']] ?? 0;
                                }
                            ?>
                                <a href="<?= e(_sidebar_url($item['item_url'])) ?>"
                                   class="nav-link <?= $isActive ? 'active' : '' ?>"
                                   <?= !empty($item['open_new_tab']) ? 'target="_blank" rel="noopener"' : '' ?>
                                   data-item-id="<?= (int)$item['id'] ?>"
                                   data-search="<?= htmlspecialchars(strtolower($item['item_label'])) ?>"
                                   data-tooltip="<?= htmlspecialchars($item['item_label']) ?>">
                                    <i class="bi <?= htmlspecialchars($item['item_icon']) ?>"></i>
                                    <span class="item-label"><?= htmlspecialchars($item['item_label']) ?></span>
                                    <?php if ($itemBadge > 0): ?>
                                        <span class="item-badge"><?= $itemBadge > 9 ? '9+' : $itemBadge ?></span>
                                    <?php endif; ?>
                                    <button type="button" class="pin-btn"
                                            title="Pin this item"
                                            >
                                        <i class="bi bi-star"></i>
                                    </button>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- DASHBOARD (always shown if user has permission) -->
                <?php if (_can('dashboard.view') || $isSuperAdmin): ?>
                    <a href="/work-portal/admin/dashboard.php"
                       class="nav-link <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>"
                       data-tooltip="Dashboard"
                       data-search="dashboard home overview">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>
                <?php endif; ?>

            <?php endif; ?>

            <!-- Search empty state -->
            <div class="sidebar-empty" id="sidebarEmpty">
                <i class="bi bi-search"></i>
                <div>No menu items found</div>
            </div>

        <?php else: ?>

            <!-- ============================================================
                 FALLBACK: Hardcoded sidebar with permission checks
                 ============================================================ -->

            <?php if (_can('dashboard.view') || $isSuperAdmin): ?>
                <a href="/work-portal/admin/dashboard.php"
                   class="nav-link <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>"
                   data-tooltip="Dashboard">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            <?php endif; ?>

            <?php if (_can('task.view') || _can('task.create') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['tasks.php','task-add.php','tasks-kanban.php','calendar.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Tasks">
                        <div class="group-left">
                            <i class="bi bi-list-check group-icon"></i>
                            <span>Tasks</span>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('task.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/tasks.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='tasks.php'?'active':'' ?>">
                                <i class="bi bi-list-ul"></i> <span>All Tasks</span>
                            </a>
                            <a href="/work-portal/admin/tasks-kanban.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='tasks-kanban.php'?'active':'' ?>">
                                <i class="bi bi-kanban"></i> <span>Kanban</span>
                            </a>
                            <a href="/work-portal/admin/calendar.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='calendar.php'?'active':'' ?>">
                                <i class="bi bi-calendar3"></i> <span>Calendar</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('task.create') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/task-add.php" class="nav-link">
                                <i class="bi bi-plus-square"></i> <span>Create Task</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('attendance.view') || _can('attendance.manage') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= strpos(basename($_SERVER['PHP_SELF']),'attendance')!==false ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Attendance">
                        <div class="group-left">
                            <i class="bi bi-clock-fill group-icon"></i>
                            <span>Attendance</span>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <a href="/work-portal/admin/attendance.php" class="nav-link">
                            <i class="bi bi-box-arrow-in-right"></i> <span>Check In/Out</span>
                        </a>
                        <a href="/work-portal/admin/my-attendance.php" class="nav-link">
                            <i class="bi bi-calendar-check"></i> <span>My Attendance</span>
                        </a>
                        <?php if (_can('attendance.manage') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/all-attendance.php" class="nav-link">
                                <i class="bi bi-people-fill"></i> <span>All Attendance</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('leave.request') || _can('leave.approve') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= strpos(basename($_SERVER['PHP_SELF']),'leave')!==false ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Leave">
                        <div class="group-left">
                            <i class="bi bi-calendar-x group-icon"></i>
                            <span>Leave</span>
                            <?php if ($pendingLeaves > 0 && (_can('leave.approve') || $isSuperAdmin)): ?>
                                <span class="group-count"><?= $pendingLeaves ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('leave.request') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/leave.php" class="nav-link">
                                <i class="bi bi-list-ul"></i> <span>My Leaves</span>
                            </a>
                            <a href="/work-portal/admin/leave-request.php" class="nav-link">
                                <i class="bi bi-plus-square"></i> <span>Request Leave</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('leave.approve') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/leave-approvals.php" class="nav-link">
                                <i class="bi bi-check2-square"></i> <span>Approve Leaves</span>
                                <?php if ($pendingLeaves > 0): ?><span class="item-badge"><?= $pendingLeaves ?></span><?php endif; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('user.view') || _can('employee.view') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['employees.php','users.php','departments.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="People">
                        <div class="group-left">
                            <i class="bi bi-people-fill group-icon"></i>
                            <span>People / HR</span>
                            <?php if ($unverifiedCount > 0 && (_can('user.verify') || $isSuperAdmin)): ?>
                                <span class="group-count"><?= $unverifiedCount ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('employee.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/employees.php" class="nav-link">
                                <i class="bi bi-people"></i> <span>Employees</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('user.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/users.php" class="nav-link">
                                <i class="bi bi-person-badge"></i> <span>Users</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('user.verify') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/verify-users.php" class="nav-link">
                                <i class="bi bi-shield-check"></i> <span>Verify Users</span>
                                <?php if ($unverifiedCount > 0): ?><span class="item-badge"><?= $unverifiedCount ?></span><?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('department.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/departments.php" class="nav-link">
                                <i class="bi bi-building"></i> <span>Departments</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('payroll.view') || _can('salary.view') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['payroll.php','payroll-runs.php','salary-structure.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Finance">
                        <div class="group-left">
                            <i class="bi bi-cash-stack group-icon"></i>
                            <span>Finance</span>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('payroll.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/payroll.php" class="nav-link">
                                <i class="bi bi-speedometer2"></i> <span>Payroll Dashboard</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('salary.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/salary-structure.php" class="nav-link">
                                <i class="bi bi-person-badge"></i> <span>Salary Structures</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('payroll.manage') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/payroll-run.php" class="nav-link">
                                <i class="bi bi-play-circle-fill"></i> <span>Run Payroll</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('offer.view') || _can('job.view') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['careers.php','applications.php','offers.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Careers">
                        <div class="group-left">
                            <i class="bi bi-briefcase-fill group-icon"></i>
                            <span>Careers</span>
                            <?php if ($pendingOffers > 0 && (_can('offer.view') || $isSuperAdmin)): ?>
                                <span class="group-count"><?= $pendingOffers ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <a href="/work-portal/admin/careers.php" class="nav-link">
                            <i class="bi bi-briefcase"></i> <span>Job Openings</span>
                        </a>
                        <a href="/work-portal/admin/applications.php" class="nav-link">
                            <i class="bi bi-file-person-fill"></i> <span>Applications</span>
                        </a>
                        <?php if (_can('offer.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/offers.php" class="nav-link">
                                <i class="bi bi-file-earmark-text-fill"></i> <span>Offer Letters</span>
                                <?php if ($pendingOffers > 0): ?><span class="item-badge"><?= $pendingOffers ?></span><?php endif; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('chat.use') || _can('announcement.view') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['chat.php','announcements.php','notifications.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Communication">
                        <div class="group-left">
                            <i class="bi bi-chat-dots-fill group-icon"></i>
                            <span>Communication</span>
                            <?php if ($unreadCount > 0): ?>
                                <span class="group-count"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('chat.use') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/chat.php" class="nav-link">
                                <i class="bi bi-chat-dots"></i> <span>Chat</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('announcement.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/announcements.php" class="nav-link">
                                <i class="bi bi-megaphone"></i> <span>Announcements</span>
                            </a>
                        <?php endif; ?>
                        <a href="/work-portal/admin/notifications.php" class="nav-link">
                            <i class="bi bi-bell"></i> <span>Notifications</span>
                            <?php if ($unreadCount > 0): ?><span class="item-badge"><?= $unreadCount ?></span><?php endif; ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (_can('report.view') || $isSuperAdmin): ?>
                <a href="/work-portal/admin/reports.php"
                   class="nav-link <?= basename($_SERVER['PHP_SELF'])=='reports.php'?'active':'' ?>"
                   data-tooltip="Reports">
                    <i class="bi bi-file-bar-graph"></i>
                    <span>Reports</span>
                </a>
            <?php endif; ?>

            <?php if (_can('settings.manage') || _can('role.manage') || _can('audit.view') || $isSuperAdmin): ?>
                <div class="sidebar-group <?= in_array(basename($_SERVER['PHP_SELF']), ['settings.php','roles.php','role-permissions.php','audit-logs.php','manage-sidebar.php','system-status.php']) ? 'open' : '' ?>">
                    <button class="sidebar-group-toggle" data-tooltip="Administration">
                        <div class="group-left">
                            <i class="bi bi-shield-lock group-icon"></i>
                            <span>Administration</span>
                        </div>
                        <i class="bi bi-chevron-right group-arrow"></i>
                    </button>
                    <div class="sidebar-group-items">
                        <?php if (_can('role.manage') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/roles.php" class="nav-link">
                                <i class="bi bi-shield-check"></i> <span>Roles & Permissions</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('settings.manage') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/settings.php" class="nav-link">
                                <i class="bi bi-gear"></i> <span>System Settings</span>
                            </a>
                            <a href="/work-portal/admin/manage-sidebar.php" class="nav-link">
                                <i class="bi bi-sliders"></i> <span>Manage Sidebar</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('audit.view') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/audit-logs.php" class="nav-link">
                                <i class="bi bi-journal-text"></i> <span>Audit Logs</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('backup.manage') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/backup.php" class="nav-link">
                                <i class="bi bi-download"></i> <span>Backup</span>
                            </a>
                        <?php endif; ?>
                        <?php if (_can('system.status') || $isSuperAdmin): ?>
                            <a href="/work-portal/admin/system-status.php" class="nav-link">
                                <i class="bi bi-heart-pulse"></i> <span>System Status</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ACCOUNT -->
            <div class="sidebar-group">
                <button class="sidebar-group-toggle" data-tooltip="Account">
                    <div class="group-left">
                        <i class="bi bi-person-circle group-icon"></i>
                        <span>Account</span>
                    </div>
                    <i class="bi bi-chevron-right group-arrow"></i>
                </button>
                <div class="sidebar-group-items">
                    <a href="/work-portal/admin/profile.php" class="nav-link">
                        <i class="bi bi-person"></i> <span>My Profile</span>
                    </a>
                    <a href="/work-portal/admin/logout.php" class="nav-link">
                        <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
                    </a>
                </div>
            </div>

        <?php endif; ?>

    </nav>

    <!-- FOOTER USER -->
    <div class="sidebar-footer">
        <a href="/work-portal/admin/profile.php" class="user-mini">
            <div class="user-avatar-mini">
                <?php if ($userAvatar): ?>
                    <img src="<?= htmlspecialchars($userAvatar) ?>" alt="<?= htmlspecialchars($userName) ?>">
                <?php else: ?>
                    <?= $userInitial ?>
                <?php endif; ?>
            </div>
            <div class="user-info-mini">
                <div class="user-name"><?= e($userName) ?></div>
                <div class="user-role"><?= e($roleDisplay) ?></div>
            </div>
        </a>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============================================================
     MAIN CONTENT
     ============================================================ -->
<div class="main-content">

    <header class="topbar">
        <div class="topbar-left d-flex align-items-center gap-3">
            <button class="btn-icon d-lg-none" id="sidebarToggle" title="Menu" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <button class="btn-icon d-none d-lg-flex" id="miniModeToggle" title="Toggle compact sidebar (Ctrl+B)">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <div class="global-search position-relative d-none d-md-block">
                <input type="text" id="globalSearch" class="form-control global-search-input"
                       placeholder="Search tasks, employees..." autocomplete="off">
                <i class="bi bi-search global-search-icon"></i>
                <div id="searchResults" class="dropdown-menu global-search-results"></div>
            </div>
        </div>

        <div class="topbar-right d-flex align-items-center gap-2">
            <div class="live-badge d-none d-md-flex">
                <span class="live-dot"></span>
                <span>Live</span>
            </div>
            <button class="btn-icon" id="darkModeToggle" title="Toggle theme (Ctrl+D)">
                <i class="bi bi-moon-fill"></i>
            </button>

            <button class="btn-icon ai-assist-btn" id="aiVoiceAssistantToggle" type="button" aria-label="AI voice assistant" aria-pressed="false" title="AI voice assistant">
                <i class="bi bi-mic"></i>
            </button>

            <div class="dropdown">
                <button class="btn-icon position-relative" id="bellBtn" data-bs-toggle="dropdown" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($notificationCount > 0): ?>
                        <span class="notification-badge"><?= $notificationCount > 9 ? '9+' : $notificationCount ?></span>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end notification-menu">
                    <li class="notification-menu-header">
                        <strong class="notification-title">Notifications</strong>
                        <?php if ($notificationCount > 0): ?>
                            <span class="notification-count"><?= $notificationCount ?> new</span>
                        <?php endif; ?>
                    </li>
                    <li class="notification-menu-body">
                        <?php if ($notificationCount > 0): ?>
                            <i class="bi bi-bell-fill notification-icon"></i>
                            You have <strong><?= $notificationCount ?></strong> unread notification<?= $notificationCount > 1 ? 's' : '' ?>
                        <?php else: ?>
                            <i class="bi bi-bell-slash notification-icon is-muted"></i>
                            No new notifications
                        <?php endif; ?>
                    </li>
                    <li><a href="/work-portal/admin/notifications.php" class="dropdown-item text-center notification-link">View all notifications →</a></li>
                </ul>
            </div>

            <div class="date-chip d-none d-md-flex">
                <i class="bi bi-calendar3"></i>
                <span><?= date('d M Y') ?></span>
            </div>

            <div class="dropdown">
                <button class="btn-icon p-0 user-menu-toggle" data-bs-toggle="dropdown" aria-label="User menu">
                    <span class="topbar-avatar">
                        <?php if ($userAvatar): ?>
                            <img src="<?= htmlspecialchars($userAvatar) ?>" alt="">
                        <?php else: ?>
                            <?= $userInitial ?>
                        <?php endif; ?>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header">
                        <div class="user-menu-summary">
                            <span class="topbar-avatar user-menu-avatar">
                                <?php if ($userAvatar): ?>
                                    <img src="<?= htmlspecialchars($userAvatar) ?>" alt="">
                                <?php else: ?>
                                    <?= $userInitial ?>
                                <?php endif; ?>
                            </span>
                            <div class="user-menu-info">
                                <strong class="user-menu-name"><?= e($userName) ?></strong>
                                <small class="text-muted user-menu-email"><?= e($user['email'] ?? '') ?></small>
                                <br>
                                <span class="badge-soft <?= $isSuperAdmin ? 'badge-gold' : 'badge-blue' ?> mt-1">
                                    <i class="bi bi-<?= $isSuperAdmin ? 'shield-fill-check' : 'person-badge-fill' ?>"></i>
                                    <?= e($roleDisplay) ?>
                                </span>
                            </div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/work-portal/admin/profile.php"><i class="bi bi-person me-2"></i> My Profile</a></li>
                    <li><a class="dropdown-item" href="/work-portal/admin/attendance.php"><i class="bi bi-clock-history me-2"></i> My Attendance</a></li>
                    <li><a class="dropdown-item" href="/work-portal/admin/leave.php"><i class="bi bi-calendar-x me-2"></i> My Leaves</a></li>
                    <?php if (_can('role.manage') || _can('settings.manage') || $isSuperAdmin): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/work-portal/admin/roles.php"><i class="bi bi-shield-lock me-2"></i> Roles & Permissions</a></li>
                        <li><a class="dropdown-item" href="/work-portal/admin/settings.php"><i class="bi bi-gear me-2"></i> System Settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="/work-portal/admin/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </header>



<script src="/work-portal/assets/js/admin-shell.js"></script>
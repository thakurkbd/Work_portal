<?php
/**
 * Permission System — Fixed v2.0
 * Loads role permissions + user overrides with session caching
 */

// ============================================================
// SUPER ADMIN CHECK
// ============================================================
if (!function_exists('is_super_admin')) {
    function is_super_admin($user = null) {
        $user = $user ?: ($_SESSION ?? []);

        // Level check (>= 100 = super)
        $level = (int)($user['role_level'] ?? ($_SESSION['role_level'] ?? 0));
        if ($level >= 100) return true;

        // Role name check
        $roleName = strtolower($user['role_name'] ?? ($_SESSION['role_name'] ?? ''));
        if (in_array($roleName, ['super_admin', 'super admin', 'superadmin', 'admin'], true)) {
            return true;
        }

        return false;
    }
}

// ============================================================
// CAN — permission check with caching
// ============================================================
if (!function_exists('can')) {
    function can($slug, $userId = null) {
        static $cache = [];

        // Empty slug → allow
        if (empty($slug)) return true;

        // Super admin → allow everything
        if (is_super_admin()) return true;

        $userId = $userId ?: ($_SESSION['user_id'] ?? 0);
        if (!$userId) return false;

        // Per-request cache
        $cacheKey = $userId . ':' . $slug;
        if (isset($cache[$cacheKey])) return $cache[$cacheKey];

        // Session cache
        $sessionKey = 'perm_' . $userId;
        if (!isset($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = loadUserPermissions($userId);
        }

        $result = !empty($_SESSION[$sessionKey][$slug]);
        $cache[$cacheKey] = $result;
        return $result;
    }
}

// ============================================================
// LOAD USER PERMISSIONS (role + user overrides)
// ============================================================
if (!function_exists('loadUserPermissions')) {
    function loadUserPermissions($userId) {
        global $pdo;
        if (!$pdo) return [];

        $permissions = [];

        try {
            // Step 1: get role_id
            $stmt = $pdo->prepare("SELECT role_id FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $roleId = $stmt->fetchColumn();

            if ($roleId) {
                // Step 2: role_permissions → permissions.slug
                $stmt = $pdo->prepare("
                    SELECT p.slug
                    FROM role_permissions rp
                    JOIN permissions p ON p.id = rp.permission_id
                    WHERE rp.role_id = ?
                ");
                $stmt->execute([$roleId]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $slug) {
                    $permissions[$slug] = true;
                }
            }

            // Step 3: user-level overrides (optional table)
            try {
                $stmt = $pdo->prepare("
                    SELECT p.slug, up.is_granted
                    FROM user_permissions up
                    JOIN permissions p ON p.id = up.permission_id
                    WHERE up.user_id = ?
                ");
                $stmt->execute([$userId]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if ($row['is_granted']) $permissions[$row['slug']] = true;
                    else unset($permissions[$row['slug']]);
                }
            } catch (Exception $e) {
                // user_permissions table optional — skip
            }
        } catch (Exception $e) {
            error_log('loadUserPermissions error: ' . $e->getMessage());
        }

        return $permissions;
    }
}

// ============================================================
// CLEAR PERMISSION CACHE
// ============================================================
if (!function_exists('clearPermissionCache')) {
    function clearPermissionCache($userId = null) {
        $uid = $userId ?: ($_SESSION['user_id'] ?? 0);
        if ($uid) unset($_SESSION['perm_' . $uid]);
    }
}

// ============================================================
// REQUIRE PERMISSION (redirect if missing)
// ============================================================
if (!function_exists('require_permission')) {
    function require_permission($slug) {
        if (!can($slug)) {
            if (function_exists('flash_error')) {
                flash_error('You do not have permission to access that page.');
            }
            $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
            header('Location: ' . $base . '/admin/dashboard.php');
            exit;
        }
    }
}
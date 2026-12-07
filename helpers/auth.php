<?php
/**
 * Work Portal - Authentication Helpers
 * Final Working Version — Compatible with BOTH old and new session systems
 * 
 * NOTE: has_role() and require_role() are in helpers/permissions.php
 * Do NOT redeclare them here.
 */

require_once __DIR__ . '/../config/database.php';

// ============================================================
// GET CURRENT USER
// ============================================================

/**
 * Get currently logged-in user
 * Supports BOTH session keys: user_id (new) + admin_id (old)
 */
function current_user() {
    static $cachedUser = false;

    // Return cached result if already checked
    if ($cachedUser !== false) return $cachedUser;

    // Check both session keys
    $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
    if (!$userId) {
        $cachedUser = null;
        return null;
    }

    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT u.*,
                   r.name AS role_name,
                   r.display_name AS role_display,
                   r.level AS role_level,
                   d.name AS department_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.id = ? 
              AND u.is_active = 1 
              AND (u.deleted_at IS NULL OR u.deleted_at = '0000-00-00 00:00:00')
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        // Fallback if no role_name
        if ($user && empty($user['role_name'])) {
            $user['role_name'] = 'admin';
            $user['role_display'] = 'Admin';
            $user['role_level'] = 100;
        }

        $cachedUser = $user ?: null;
    } catch (Exception $e) {
        error_log("current_user error: " . $e->getMessage());
        $cachedUser = null;
    }

    return $cachedUser;
}

// ============================================================
// LOGIN STATUS CHECKS
// ============================================================

/**
 * Check if user is logged in
 * Supports both session key variants
 */
function is_logged_in() {
    $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
    if (!$userId) return false;
    return current_user() !== null;
}

/**
 * Require login — redirect if not authenticated
 * Uses absolute URL to prevent redirect loops
 */
function require_login() {
    $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
    $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

    // If session exists but user not found in DB → clear it (break loop)
    if ($userId && current_user() === null) {
        clear_session();
        header('Location: ' . $base . '/admin/login.php?invalid=1');
        exit;
    }

    // If not logged in → redirect to login
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . $base . '/admin/login.php');
        exit;
    }

    // Session timeout check
    $timeout = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        clear_session();
        header('Location: ' . $base . '/admin/login.php?timeout=1');
        exit;
    }

    // Update last activity
    $_SESSION['last_activity'] = time();
}

// ============================================================
// SESSION MANAGEMENT
// ============================================================

/**
 * Clear all session data safely
 */
function clear_session() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Login user — sets ALL session keys (old + new)
 */
function login_user($user, $remember = false) {
    // Prevent session fixation
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    // ============================================================
    // CRITICAL: Set BOTH old and new session keys
    // This prevents redirect loops between different auth systems
    // ============================================================
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['admin_id']    = $user['id'];          // ← OLD system compat

    $_SESSION['user_name']   = $user['full_name'];
    $_SESSION['admin_name']  = $user['full_name'];   // ← OLD system compat

    $_SESSION['user_email']  = $user['email'];
    $_SESSION['admin_email'] = $user['email'];       // ← OLD system compat

    $_SESSION['user_role']   = $user['role_name'] ?? 'admin';
    $_SESSION['role_level']  = $user['role_level'] ?? 100;

    $_SESSION['login_time']    = time();
    $_SESSION['last_activity'] = time();

    // Update login tracking in DB
    global $pdo;
    try {
        $pdo->prepare("
            UPDATE users 
            SET last_login_at = NOW(), 
                last_login_ip = ?,
                failed_login_attempts = 0,
                locked_until = NULL
            WHERE id = ?
        ")->execute([get_ip(), $user['id']]);

        $pdo->prepare("
            INSERT INTO login_logs 
            (user_id, email, status, ip_address, user_agent) 
            VALUES (?,?,?,?,?)
        ")->execute([
            $user['id'],
            $user['email'],
            'success',
            get_ip(),
            get_user_agent()
        ]);
    } catch (Exception $e) {
        error_log("login_user tracking error: " . $e->getMessage());
    }

    // Handle remember me
    if ($remember) {
        try {
            $token = random_token(32);
            $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")
                ->execute([$token, $user['id']]);
            setcookie(
                'remember_token',
                $token,
                time() + (86400 * 30),
                '/',
                '',
                false,
                true
            );
        } catch (Exception $e) {
            error_log("remember_token error: " . $e->getMessage());
        }
    }
}

/**
 * Logout user — clears all session data
 */
function logout_user() {
    if (is_logged_in()) {
        global $pdo;
        $user = current_user();

        if ($user) {
            try {
                $pdo->prepare("
                    INSERT INTO login_logs 
                    (user_id, email, status, ip_address, user_agent) 
                    VALUES (?,?,?,?,?)
                ")->execute([
                    $user['id'],
                    $user['email'],
                    'logout',
                    get_ip(),
                    get_user_agent()
                ]);

                $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?")
                    ->execute([$user['id']]);
            } catch (Exception $e) {
                error_log("logout_user error: " . $e->getMessage());
            }
        }

        // Clear remember token cookie
        setcookie('remember_token', '', time() - 3600, '/');
    }

    clear_session();
}

// ============================================================
// REDIRECT BY ROLE
// ============================================================

/**
 * Get dashboard URL based on user role
 */
function redirect_by_role($user = null) {
    $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
    $user = $user ?? current_user();

    if (!$user) return $base . '/admin/login.php';

    // All roles use single dashboard
    return $base . '/admin/dashboard.php';
}

// ============================================================
// AUDIT LOGGING
// ============================================================

/**
 * Log an action to audit_logs table
 */
function log_audit($action, $module, $entity_type = null, $entity_id = null, $old = null, $new = null, $description = null) {
    if (!is_logged_in()) return;

    $user = current_user();
    if (!$user) return;

    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs 
            (user_id, user_name, action, module, entity_type, entity_id, 
             old_values, new_values, description, ip_address, user_agent, 
             request_method, request_url)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $user['id'],
            $user['full_name'],
            $action,
            $module,
            $entity_type,
            $entity_id,
            $old ? json_encode($old) : null,
            $new ? json_encode($new) : null,
            $description,
            get_ip(),
            get_user_agent(),
            $_SERVER['REQUEST_METHOD'] ?? '',
            $_SERVER['REQUEST_URI'] ?? ''
        ]);
    } catch (Exception $e) {
        error_log("log_audit error: " . $e->getMessage());
    }
}

// ============================================================
// ROLE & PERMISSION CHECKS
// → has_role() and require_role() are defined in helpers/permissions.php
// → can() and cannot() are also in permissions.php
// ============================================================

?>
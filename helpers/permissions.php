<?php
/**
 * Permission Checking
 */

function user_permissions($userId = null) {
    static $cache = [];
    $userId = $userId ?? ($_SESSION['user_id'] ?? 0);
    if (!$userId) return [];
    if (isset($cache[$userId])) return $cache[$userId];

    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.slug
        FROM permissions p
        JOIN role_permissions rp ON rp.permission_id = p.id
        JOIN users u ON u.role_id = rp.role_id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $cache[$userId] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return $cache[$userId];
}

function can($permission) {
    $perms = user_permissions();
    // Super admin bypasses everything
    if (in_array('role.manage', $perms)) return true;
    return in_array($permission, $perms);
}

function cannot($permission) {
    return !can($permission);
}

function require_permission($permission) {
    if (!can($permission)) {
        http_response_code(403);
        include BASE_PATH . '/views/errors/403.php';
        exit;
    }
}

function has_role($role) {
    $roles = is_array($role) ? $role : [$role];
    return in_array($_SESSION['user_role'] ?? '', $roles);
}

function require_role($role) {
    if (!has_role($role)) {
        http_response_code(403);
        include BASE_PATH . '/views/errors/403.php';
        exit;
    }
}
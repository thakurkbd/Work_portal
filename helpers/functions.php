<?php
function sanitize($data) { return e(clean($data)); }

function redirect($url) {
    header("Location: $url");
    exit;
}

function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function format_date($date, $format = null) {
    if (!$date) return '—';
    $format = $format ?? 'd M Y';
    return date($format, strtotime($date));
}

function time_ago($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('d M Y', strtotime($datetime));
}

function get_setting($key, $default = null) {
    global $pdo;
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];

    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    $cache[$key] = $val !== false ? $val : $default;
    return $cache[$key];
}

function set_setting($key, $value) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?,?) 
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$key, $value]);
}

function generate_employee_code() {
    global $pdo;
    $last = $pdo->query("SELECT employee_code FROM users WHERE employee_code IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
    $num = $last ? (int)substr($last, 3) + 1 : 1;
    return 'EMP' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

function generate_project_code() {
    global $pdo;
    $last = $pdo->query("SELECT project_code FROM projects ORDER BY id DESC LIMIT 1")->fetchColumn();
    $num = $last ? (int)substr($last, 3) + 1 : 1;
    return 'PRJ' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

function get_avatar_url($avatar, $name = '') {
    if ($avatar && file_exists(BASE_PATH . '/uploads/avatars/' . $avatar)) {
        return BASE_URL . '/uploads/avatars/' . $avatar;
    }
    // Default avatar with initial
    $initial = strtoupper(substr($name ?: 'U', 0, 1));
    return "data:image/svg+xml;charset=UTF-8," . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#2563EB"/><text x="50" y="65" font-size="50" fill="white" text-anchor="middle" font-family="Arial">' . $initial . '</text></svg>'
    );
}

function status_badge_class($status) {
    return match(strtolower($status)) {
        'completed','approved','active','success' => 'badge-green',
        'in progress','in_progress','processing' => 'badge-blue',
        'pending','on hold','on_hold','upcoming','warning' => 'badge-amber',
        'overdue','cancelled','failed','rejected','blocked' => 'badge-red',
        default => 'badge-gray'
    };
}

function priority_badge_class($priority) {
    return match(strtolower($priority)) {
        'critical' => 'badge-red',
        'high' => 'badge-amber',
        'medium' => 'badge-blue',
        'low' => 'badge-gray',
        default => 'badge-gray'
    };
}
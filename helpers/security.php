<?php
/**
 * Security Helpers
 */

// CSRF Token generation
function csrf_token() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field() {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $token)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'CSRF token invalid']));
    }
    return true;
}

// XSS Protection
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function esc_attr($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

// Input sanitization
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return trim(strip_tags((string)$data));
}

// Password
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Random tokens
function random_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function generate_otp($length = 6) {
    return str_pad((string)random_int(0, (int)str_repeat('9', $length)), $length, '0', STR_PAD_LEFT);
}

// IP Address
function get_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// User agent
function get_user_agent() {
    return substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 500);
}

// Rate limiting
function rate_limit($key, $maxAttempts = 5, $windowSeconds = 300) {
    $file = LOG_PATH . '/ratelimit_' . md5($key) . '.json';
    $now = time();
    $data = ['attempts' => [], 'first' => $now];

    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true) ?: $data;
    }

    // Filter old attempts
    $data['attempts'] = array_filter($data['attempts'], fn($t) => $t > ($now - $windowSeconds));

    if (count($data['attempts']) >= $maxAttempts) {
        return false; // Rate limited
    }

    $data['attempts'][] = $now;
    @file_put_contents($file, json_encode($data));
    return true;
}

function clear_rate_limit($key) {
    $file = LOG_PATH . '/ratelimit_' . md5($key) . '.json';
    if (file_exists($file)) @unlink($file);
}

// File upload security
function validate_upload($file, $allowedExt = null, $maxSize = null) {
    $allowedExt = $allowedExt ?? ALLOWED_EXTENSIONS;
    $maxSize = $maxSize ?? MAX_UPLOAD_SIZE;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error code: ' . $file['error']];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File too large. Max: ' . round($maxSize/1024/1024, 1) . ' MB'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) {
        return ['success' => false, 'message' => 'File type not allowed: ' . $ext];
    }

    // MIME check
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, ALLOWED_MIME_TYPES)) {
            return ['success' => false, 'message' => 'Invalid file type: ' . $mime];
        }
    }

    return ['success' => true, 'extension' => $ext];
}

function save_upload($file, $destination, $prefix = '') {
    if (!is_dir($destination)) mkdir($destination, 0755, true);

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $safeName = $prefix . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $fullPath = rtrim($destination, '/') . '/' . $safeName;

    if (move_uploaded_file($file['tmp_name'], $fullPath)) {
        return [
            'success' => true,
            'stored_name' => $safeName,
            'file_path' => $fullPath,
            'file_size' => $file['size'],
            'original_name' => $file['name'],
            'extension' => $ext
        ];
    }
    return ['success' => false, 'message' => 'Failed to save file'];
}
<?php
/**
 * Application Configuration
 */

// Environment
$appEnv = getenv('APP_ENV') ?: (getenv('VERCEL') ? 'production' : 'development');
define('APP_ENV', $appEnv); // development | production
$appDebug = getenv('APP_DEBUG');
define('APP_DEBUG', $appDebug !== false ? filter_var($appDebug, FILTER_VALIDATE_BOOLEAN) : (APP_ENV === 'development'));
define('APP_VERSION', '2.0.0');

// Paths
define('BASE_PATH', dirname(__DIR__));
$envBaseUrl = getenv('BASE_URL');
if ($envBaseUrl !== false && $envBaseUrl !== '') {
    $resolvedBaseUrl = rtrim($envBaseUrl, '/');
} elseif (!empty($_SERVER['HTTP_HOST'])) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $resolvedBaseUrl = ($isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/work-portal';
} else {
    $resolvedBaseUrl = 'http://localhost/work-portal';
}
define('BASE_URL', $resolvedBaseUrl);
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');
define('LOG_PATH', BASE_PATH . '/logs');

// Session
define('SESSION_LIFETIME', 7200); // 2 hours
define('SESSION_NAME', 'WORKPORTAL_SESSID');

// Security
define('CSRF_TOKEN_NAME', '_csrf_token');
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 1800); // 30 minutes

// File uploads
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_EXTENSIONS', ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','zip','txt','csv']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'image/jpeg','image/png','application/zip','application/x-zip-compressed',
    'text/plain','text/csv','application/octet-stream'
]);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    $logTarget = (is_dir(LOG_PATH) && is_writable(LOG_PATH))
        ? LOG_PATH . '/php-errors.log'
        : 'php://stderr';
    ini_set('error_log', $logTarget);
}
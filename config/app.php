<?php
/**
 * Application Configuration
 */

// Environment
define('APP_ENV', 'development'); // development | production
define('APP_DEBUG', true);
define('APP_VERSION', '2.0.0');

// Paths
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/work-portal');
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
    ini_set('error_log', LOG_PATH . '/php-errors.log');
}
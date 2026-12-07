
<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    // Session started by bootstrap.php in new system
}

if (file_exists(__DIR__ . '/database.local.php')) {
    require_once __DIR__ . '/database.local.php';
}

$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL');
$parsedUrl = ($dbUrl && str_starts_with($dbUrl, 'mysql://')) ? parse_url($dbUrl) : false;

defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: ($parsedUrl['host'] ?? 'localhost'));
defined('DB_PORT') || define('DB_PORT', getenv('DB_PORT') ?: (isset($parsedUrl['port']) ? (string)$parsedUrl['port'] : '3306'));
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: (isset($parsedUrl['user']) ? urldecode($parsedUrl['user']) : 'root'));
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (isset($parsedUrl['pass']) ? urldecode($parsedUrl['pass']) : ''));
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: (isset($parsedUrl['path']) ? ltrim($parsedUrl['path'], '/') : 'work_portal'));

defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'admin@example.com');
defined('SITE_NAME') || define('SITE_NAME', getenv('SITE_NAME') ?: 'Work Management Portal');
defined('OTP_EXPIRY_MINUTES') || define('OTP_EXPIRY_MINUTES', (int)(getenv('OTP_EXPIRY_MINUTES') ?: 10));

defined('SMTP_HOST') || define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
defined('SMTP_PORT') || define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
defined('SMTP_USER') || define('SMTP_USER', getenv('SMTP_USER') ?: '');
defined('SMTP_PASS') || define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
defined('SMTP_FROM_NAME') || define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Work Portal');

defined('DEV_MODE') || define('DEV_MODE', filter_var(getenv('DEV_MODE') ?: 'false', FILTER_VALIDATE_BOOLEAN));

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

$sslCa = getenv('DB_SSL_CA');
if ($sslCa !== false && $sslCa !== '') {
    if (str_starts_with(trim($sslCa), '-----BEGIN')) {
        $caFile = sys_get_temp_dir() . '/mysql-ca.pem';
        if (!file_exists($caFile) || md5_file($caFile) !== md5($sslCa)) {
            @file_put_contents($caFile, $sslCa);
        }
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $caFile;
    } else {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }
} elseif (filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN)) {
    if (file_exists('/etc/ssl/certs/ca-certificates.crt')) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
    }
    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        $pdoOptions
    );
    $pdo->exec("SET time_zone = '+05:30'");
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    $isProd = (defined('APP_ENV') && APP_ENV === 'production')
        || (getenv('APP_ENV') === 'production')
        || (bool)getenv('VERCEL');
    $isDebug = (defined('APP_DEBUG') && APP_DEBUG)
        || filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    if ($isProd && !$isDebug) {
        http_response_code(503);
        $hasDbConfig = (getenv('DB_HOST') !== false && getenv('DB_HOST') !== '')
            || (getenv('MYSQL_URL') !== false && getenv('MYSQL_URL') !== '')
            || (getenv('DATABASE_URL') !== false && getenv('DATABASE_URL') !== '');
        if (!$hasDbConfig) {
            die("Database not configured yet: please set DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME (or MYSQL_URL) in Vercel Environment Variables and redeploy.");
        }
        die("Service temporarily unavailable. Database connection could not be established.");
    }
    die("Database connection failed: " . $e->getMessage());
}
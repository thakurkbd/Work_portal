<?php
/**
 * Admin — System Status (ENTERPRISE v3.0)
 * + Live server metrics (CPU/RAM/Load/Uptime)
 * + PHP extensions audit
 * + Top database tables
 * + Recent error log viewer
 * + Active sessions monitor
 * + Auto-refresh with configurable interval
 * + Export report (JSON / TXT)
 * + Copy to clipboard
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$userId = $_SESSION['user_id'] ?? 0;

// ============================================================
// UTILITY HELPERS
// ============================================================
function folderSize($dir) {
    $size = 0;
    if (!is_dir($dir)) return 0;
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) if ($file->isFile()) $size += $file->getSize();
    } catch (Exception $e) {}
    return $size;
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function formatUptime($seconds) {
    if ($seconds <= 0) return 'Unknown';
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $mins = floor(($seconds % 3600) / 60);
    $parts = [];
    if ($days > 0) $parts[] = $days . 'd';
    if ($hours > 0) $parts[] = $hours . 'h';
    if ($mins > 0 || empty($parts)) $parts[] = $mins . 'm';
    return implode(' ', $parts);
}

// ============================================================
// SERVER METRICS (Linux/Mac/Windows)
// ============================================================
function getServerMetrics(): array {
    $m = [
        'load_avg' => [0, 0, 0],
        'cpu_cores' => 1,
        'cpu_percent' => 0,
        'mem_total' => 0, 'mem_used' => 0, 'mem_free' => 0, 'mem_percent' => 0,
        'swap_total' => 0, 'swap_used' => 0, 'swap_percent' => 0,
        'uptime' => 0,
        'processes' => 0,
    ];

    // Load average
    if (function_exists('sys_getloadavg')) {
        $load = @sys_getloadavg();
        if (is_array($load)) $m['load_avg'] = $load;
    }

    // CPU cores
    if (is_readable('/proc/cpuinfo')) {
        $cpu = @file_get_contents('/proc/cpuinfo');
        if ($cpu) $m['cpu_cores'] = max(1, substr_count($cpu, 'processor'));
    }

    // CPU percent from load average
    if ($m['load_avg'][0] > 0 && $m['cpu_cores'] > 0) {
        $m['cpu_percent'] = min(100, round(($m['load_avg'][0] / $m['cpu_cores']) * 100, 1));
    }

    // Memory (Linux)
    if (is_readable('/proc/meminfo')) {
        $mem = @file_get_contents('/proc/meminfo');
        if ($mem) {
            preg_match('/MemTotal:\s+(\d+)\s+kB/', $mem, $t);
            preg_match('/MemAvailable:\s+(\d+)\s+kB/', $mem, $a);
            preg_match('/SwapTotal:\s+(\d+)\s+kB/', $mem, $st);
            preg_match('/SwapFree:\s+(\d+)\s+kB/', $mem, $sf);

            if ($t) $m['mem_total'] = (int)$t[1] * 1024;
            if ($a) {
                $avail = (int)$a[1] * 1024;
                $m['mem_free'] = $avail;
                $m['mem_used'] = $m['mem_total'] - $avail;
                if ($m['mem_total'] > 0) {
                    $m['mem_percent'] = round($m['mem_used'] / $m['mem_total'] * 100, 1);
                }
            }
            if ($st) $m['swap_total'] = (int)$st[1] * 1024;
            if ($sf) {
                $m['swap_used'] = $m['swap_total'] - ((int)$sf[1] * 1024);
                if ($m['swap_total'] > 0) {
                    $m['swap_percent'] = round($m['swap_used'] / $m['swap_total'] * 100, 1);
                }
            }
        }
    }

    // Uptime
    if (is_readable('/proc/uptime')) {
        $up = @file_get_contents('/proc/uptime');
        if ($up) $m['uptime'] = (int)explode(' ', $up)[0];
    }

    // Process count (Linux)
    if (is_dir('/proc')) {
        $procs = @scandir('/proc');
        if ($procs) {
            $m['processes'] = count(array_filter($procs, fn($d) => ctype_digit($d)));
        }
    }

    return $m;
}

$metrics = getServerMetrics();

// ============================================================
// PHP EXTENSIONS
// ============================================================
$requiredExtensions = [
    'pdo'         => ['required' => true,  'desc' => 'Database access layer'],
    'pdo_mysql'   => ['required' => true,  'desc' => 'MySQL database driver'],
    'mbstring'    => ['required' => true,  'desc' => 'Multibyte string handling'],
    'json'        => ['required' => true,  'desc' => 'JSON encode/decode'],
    'openssl'     => ['required' => true,  'desc' => 'Encryption & HTTPS'],
    'curl'        => ['required' => true,  'desc' => 'HTTP requests to APIs'],
    'fileinfo'    => ['required' => true,  'desc' => 'File type detection'],
    'gd'          => ['required' => false, 'desc' => 'Image processing (thumbs)'],
    'zip'         => ['required' => false, 'desc' => 'ZIP archive handling'],
    'xml'         => ['required' => false, 'desc' => 'XML parsing'],
    'dom'         => ['required' => false, 'desc' => 'DOM manipulation'],
    'intl'        => ['required' => false, 'desc' => 'Internationalization'],
    'imagick'     => ['required' => false, 'desc' => 'ImageMagick (better images)'],
    'redis'       => ['required' => false, 'desc' => 'Redis cache backend'],
    'memcached'   => ['required' => false, 'desc' => 'Memcached cache backend'],
    'bcmath'      => ['required' => false, 'desc' => 'Precise math (payroll)'],
    'exif'        => ['required' => false, 'desc' => 'Image EXIF metadata'],
    'opcache'     => ['required' => false, 'desc' => 'PHP bytecode cache'],
];

$loadedExts = array_map('strtolower', get_loaded_extensions());
$extResults = [];
$extRequiredMissing = 0;
$extOptionalMissing = 0;

foreach ($requiredExtensions as $ext => $meta) {
    $loaded = in_array(strtolower($ext), $loadedExts, true);
    $extResults[] = [
        'name' => $ext,
        'loaded' => $loaded,
        'required' => $meta['required'],
        'desc' => $meta['desc'],
    ];
    if (!$loaded) {
        if ($meta['required']) $extRequiredMissing++;
        else $extOptionalMissing++;
    }
}

// ============================================================
// TOP DATABASE TABLES
// ============================================================
$topTables = [];
try {
    $stmt = $pdo->query("
        SELECT TABLE_NAME AS name,
               TABLE_ROWS AS rows_count,
               ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb,
               ENGINE AS engine
        FROM information_schema.TABLES
        WHERE table_schema = '" . DB_NAME . "'
        ORDER BY (data_length + index_length) DESC
        LIMIT 8
    ");
    $topTables = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ============================================================
// RECENT ERRORS
// ============================================================
$errorLogPath = ini_get('error_log');
$errorLogCandidates = array_filter([
    $errorLogPath ?: null,
    BASE_PATH . '/logs/error.log',
    BASE_PATH . '/error.log',
    BASE_PATH . '/storage/logs/error.log',
]);

$recentErrors = [];
$errorLogUsed = null;
foreach ($errorLogCandidates as $path) {
    if ($path && is_readable($path) && filesize($path) > 0) {
        try {
            $handle = fopen($path, 'r');
            if ($handle) {
                fseek($handle, max(0, filesize($path) - 20000));
                $content = fread($handle, 20000);
                fclose($handle);
                $lines = array_filter(explode("\n", $content), fn($l) => trim($l) !== '');
                $recentErrors = array_slice(array_reverse($lines), 0, 10);
                $errorLogUsed = $path;
                break;
            }
        } catch (Exception $e) {}
    }
}

// ============================================================
// ACTIVE SESSIONS (last 15 min)
// ============================================================
$activeSessions = 0;
$activeUsers = [];
try {
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) AS cnt
        FROM login_logs
        WHERE status = 'success'
          AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");
    $activeSessions = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("
        SELECT ll.user_id, u.full_name, u.email, MAX(ll.created_at) AS last_seen
        FROM login_logs ll
        LEFT JOIN users u ON u.id = ll.user_id
        WHERE ll.status = 'success'
          AND ll.created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        GROUP BY ll.user_id, u.full_name, u.email
        ORDER BY last_seen DESC
        LIMIT 5
    ");
    $activeUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ============================================================
// CORE CHECKS (categorized)
// ============================================================
$categories = [
    'environment' => ['label' => 'Environment',   'icon' => 'bi-cpu-fill',            'color' => '#2563eb', 'desc' => 'Server, PHP & database runtime'],
    'storage'     => ['label' => 'Storage & Files','icon' => 'bi-hdd-stack-fill',     'color' => '#7c3aed', 'desc' => 'Disk usage and file permissions'],
    'services'    => ['label' => 'Services',       'icon' => 'bi-plug-fill',           'color' => '#0ea5e9', 'desc' => 'Email, sessions and integrations'],
    'security'    => ['label' => 'Security & Config', 'icon' => 'bi-shield-lock-fill','color' => '#dc2626', 'desc' => 'Production readiness and safety'],
    'data'        => ['label' => 'Data & Backups', 'icon' => 'bi-database-fill',       'color' => '#10b981', 'desc' => 'Database and backup health'],
];

$checks = [];

// Environment
$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$checks['environment'][] = [
    'key' => 'php_version', 'name' => 'PHP Version', 'value' => PHP_VERSION,
    'status' => $phpOk ? 'ok' : 'warning', 'hint' => 'PHP 8.0+ recommended',
    'detail' => 'PHP ' . PHP_VERSION . ' · Memory: ' . ini_get('memory_limit') . ' · Max exec: ' . ini_get('max_execution_time') . 's',
    'icon' => 'bi-filetype-php',
];

$mysqlVer = 'Unknown';
try { $mysqlVer = $pdo->query("SELECT VERSION()")->fetchColumn(); } catch (Exception $e) {}
$checks['environment'][] = [
    'key' => 'mysql_version', 'name' => 'MySQL Version', 'value' => $mysqlVer,
    'status' => 'ok', 'hint' => 'Database server version',
    'detail' => 'Running MySQL/MariaDB ' . $mysqlVer, 'icon' => 'bi-database',
];

$checks['environment'][] = [
    'key' => 'server_os', 'name' => 'Server OS', 'value' => PHP_OS_FAMILY,
    'status' => 'ok', 'hint' => 'Operating system family',
    'detail' => ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . ' · ' . PHP_OS,
    'icon' => 'bi-terminal',
];

$checks['environment'][] = [
    'key' => 'timezone', 'name' => 'Timezone', 'value' => date_default_timezone_get(),
    'status' => 'ok', 'hint' => 'Server timezone setting',
    'detail' => 'Current: ' . date('Y-m-d H:i:s'), 'icon' => 'bi-clock',
];

// Storage
$uploadPath = BASE_PATH . '/uploads';
$uploadsWritable = is_writable($uploadPath);
$checks['storage'][] = [
    'key' => 'uploads_folder', 'name' => 'Uploads Folder',
    'value' => $uploadsWritable ? 'Writable' : 'Not writable',
    'status' => $uploadsWritable ? 'ok' : 'error',
    'hint' => $uploadsWritable ? 'Files can be uploaded' : 'Set write permission',
    'detail' => 'Path: ' . $uploadPath . ' · Size: ' . formatBytes(folderSize($uploadPath)),
    'icon' => 'bi-cloud-upload',
];

$backupDir = BASE_PATH . '/backups';
if (!is_dir($backupDir)) @mkdir($backupDir, 0755, true);
$backupWritable = is_writable($backupDir);
$checks['storage'][] = [
    'key' => 'backups_folder', 'name' => 'Backups Folder',
    'value' => $backupWritable ? 'Writable' : 'Not writable',
    'status' => $backupWritable ? 'ok' : 'error',
    'hint' => $backupWritable ? 'Backups can be written' : 'Set write permission',
    'detail' => 'Path: ' . $backupDir . ' · Size: ' . formatBytes(folderSize($backupDir)),
    'icon' => 'bi-archive',
];

$diskFree = @disk_free_space(BASE_PATH);
$diskTotal = @disk_total_space(BASE_PATH);
$diskUsedPercent = ($diskFree && $diskTotal) ? round((1 - $diskFree / $diskTotal) * 100, 1) : 0;
$diskStatus = $diskUsedPercent > 90 ? 'error' : ($diskUsedPercent > 75 ? 'warning' : 'ok');
$checks['storage'][] = [
    'key' => 'disk_space', 'name' => 'Disk Space',
    'value' => $diskFree ? formatBytes($diskFree) . ' free' : 'Unknown',
    'status' => $diskStatus,
    'hint' => 'Used ' . $diskUsedPercent . '% of ' . ($diskTotal ? formatBytes($diskTotal) : '?'),
    'detail' => 'Total: ' . ($diskTotal ? formatBytes($diskTotal) : '?') . ' · Free: ' . ($diskFree ? formatBytes($diskFree) : '?'),
    'icon' => 'bi-hdd',
];

$checks['storage'][] = [
    'key' => 'base_writable', 'name' => 'Base Directory',
    'value' => is_writable(BASE_PATH) ? 'Writable' : 'Read-only',
    'status' => is_writable(BASE_PATH) ? 'ok' : 'warning',
    'hint' => 'Root application directory',
    'detail' => 'Path: ' . BASE_PATH, 'icon' => 'bi-folder',
];

// Services
$emailConfigured = !empty(get_setting('smtp_username'));
$checks['services'][] = [
    'key' => 'email_smtp', 'name' => 'Email (SMTP)',
    'value' => $emailConfigured ? 'Configured' : 'Not configured',
    'status' => $emailConfigured ? 'ok' : 'warning',
    'hint' => $emailConfigured ? 'Outgoing mail is active' : 'Configure SMTP',
    'detail' => $emailConfigured
        ? 'Host: ' . get_setting('smtp_host', '—') . ' · User: ' . get_setting('smtp_username', '—')
        : 'No SMTP credentials configured',
    'icon' => 'bi-envelope-paper',
];

$sessionTimeout = get_setting('session_timeout', '120');
$checks['services'][] = [
    'key' => 'session_timeout', 'name' => 'Session Timeout',
    'value' => $sessionTimeout . ' minutes', 'status' => 'ok',
    'hint' => 'Auto-logout after inactivity',
    'detail' => 'Users logged out after ' . $sessionTimeout . ' min', 'icon' => 'bi-hourglass',
];

$sessionHandler = session_module_name() ?: 'files';
$checks['services'][] = [
    'key' => 'session_driver', 'name' => 'Session Driver',
    'value' => ucfirst($sessionHandler), 'status' => 'ok',
    'hint' => 'Where sessions are stored',
    'detail' => 'Driver: ' . $sessionHandler . ' · Path: ' . (session_save_path() ?: 'default'),
    'icon' => 'bi-braces',
];

$cacheEnabled = function_exists('opcache_get_status') && (@opcache_get_status()['opcache_enabled'] ?? false);
$checks['services'][] = [
    'key' => 'opcache', 'name' => 'OPcache',
    'value' => $cacheEnabled ? 'Enabled' : 'Disabled',
    'status' => $cacheEnabled ? 'ok' : 'warning',
    'hint' => 'PHP bytecode cache',
    'detail' => $cacheEnabled ? 'Boosting performance' : 'Enable OPcache for 2-3x speed',
    'icon' => 'bi-lightning-charge',
];

// Security
$devMode = defined('DEV_MODE') && DEV_MODE;
$checks['security'][] = [
    'key' => 'dev_mode', 'name' => 'Debug Mode',
    'value' => $devMode ? 'ENABLED' : 'Disabled',
    'status' => $devMode ? 'warning' : 'ok',
    'hint' => $devMode ? 'Disable before going live!' : 'Production-safe',
    'detail' => $devMode ? 'DEV_MODE ON — disable in production' : 'DEV_MODE off',
    'icon' => 'bi-bug',
];

$httpsEnabled = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
$checks['security'][] = [
    'key' => 'https', 'name' => 'HTTPS',
    'value' => $httpsEnabled ? 'Enabled' : 'Disabled',
    'status' => $httpsEnabled ? 'ok' : 'warning',
    'hint' => $httpsEnabled ? 'Secure connection active' : 'Enable SSL',
    'detail' => $httpsEnabled ? 'Traffic is encrypted end-to-end' : 'Not encrypted — install SSL',
    'icon' => 'bi-shield-check',
];

$debugFilesExist = file_exists(BASE_PATH . '/setup-password.php') || file_exists(BASE_PATH . '/debug.php');
$checks['security'][] = [
    'key' => 'debug_files', 'name' => 'Debug Files',
    'value' => $debugFilesExist ? 'Found' : 'Clean',
    'status' => $debugFilesExist ? 'warning' : 'ok',
    'hint' => $debugFilesExist ? 'Delete setup/debug files' : 'No sensitive files',
    'detail' => $debugFilesExist ? 'setup-password.php / debug.php exists' : 'Clean',
    'icon' => 'bi-file-earmark-x',
];

$registerGlobals = (bool)ini_get('register_globals');
$checks['security'][] = [
    'key' => 'register_globals', 'name' => 'Register Globals',
    'value' => $registerGlobals ? 'ON' : 'OFF',
    'status' => $registerGlobals ? 'error' : 'ok',
    'hint' => 'Must be OFF in production',
    'detail' => $registerGlobals ? 'Security risk!' : 'Safe setting',
    'icon' => 'bi-shield-exclamation',
];

// Data
$size = '0';
try {
    $size = $pdo->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) FROM information_schema.TABLES WHERE table_schema = '" . DB_NAME . "'")->fetchColumn() ?: '0';
} catch (Exception $e) {}
$checks['data'][] = [
    'key' => 'db_size', 'name' => 'Database Size',
    'value' => $size . ' MB', 'status' => 'ok',
    'hint' => 'Total database footprint',
    'detail' => 'Database: ' . DB_NAME . ' · ' . $size . ' MB',
    'icon' => 'bi-database',
];

$tables = 0;
try { $tables = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema = '" . DB_NAME . "'")->fetchColumn(); } catch (Exception $e) {}
$checks['data'][] = [
    'key' => 'db_tables', 'name' => 'Database Tables',
    'value' => $tables, 'status' => 'ok',
    'hint' => 'Number of tables',
    'detail' => $tables . ' tables', 'icon' => 'bi-table',
];

$users = 0;
try { $users = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
$checks['data'][] = [
    'key' => 'users_count', 'name' => 'Total Users',
    'value' => $users, 'status' => 'ok',
    'hint' => 'Active user accounts',
    'detail' => $users . ' users', 'icon' => 'bi-people',
];

$tasks = 0;
try { $tasks = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE deleted_at IS NULL")->fetchColumn(); } catch (Exception $e) {}
$checks['data'][] = [
    'key' => 'tasks_count', 'name' => 'Total Tasks',
    'value' => $tasks, 'status' => 'ok',
    'hint' => 'Active task records',
    'detail' => $tasks . ' tasks', 'icon' => 'bi-list-task',
];

$backups = glob($backupDir . '/auto_backup_*.sql') ?: [];
usort($backups, fn($a, $b) => filemtime($b) - filemtime($a));
$latestBackup = $backups[0] ?? null;
$backupAge = $latestBackup ? time() - filemtime($latestBackup) : null;
$backupStatus = 'ok';
if (!$latestBackup) $backupStatus = 'warning';
elseif ($backupAge > 7 * 86400) $backupStatus = 'warning';
$checks['data'][] = [
    'key' => 'latest_backup', 'name' => 'Latest Backup',
    'value' => $latestBackup ? date('d M Y H:i', filemtime($latestBackup)) : 'No backups',
    'status' => $backupStatus,
    'hint' => $latestBackup ? ($backupAge > 86400 ? round($backupAge / 86400) . ' days ago' : 'Recent') : 'Configure cron',
    'detail' => $latestBackup
        ? basename($latestBackup) . ' · ' . formatBytes(filesize($latestBackup))
        : 'No backup files found',
    'icon' => 'bi-clock-history',
];

// ============================================================
// HEALTH SCORE
// ============================================================
$total = 0; $okCount = 0; $warnCount = 0; $errCount = 0;
foreach ($checks as $list) {
    foreach ($list as $c) {
        $total++;
        if ($c['status'] === 'ok') $okCount++;
        elseif ($c['status'] === 'warning') $warnCount++;
        elseif ($c['status'] === 'error') $errCount++;
    }
}
// Add extension issues to counts
if ($extRequiredMissing > 0) $errCount += $extRequiredMissing;
if ($extOptionalMissing > 0) $warnCount += $extOptionalMissing;
$total += count($extResults);

$score = $total > 0 ? round((($okCount * 100) + ($warnCount * 60)) / $total) : 100;
$scoreStatus = $score >= 90 ? 'excellent' : ($score >= 75 ? 'good' : ($score >= 50 ? 'warning' : 'critical'));
$scoreLabel = match($scoreStatus) {
    'excellent' => 'Excellent', 'good' => 'Good',
    'warning' => 'Needs Attention', 'critical' => 'Critical', default => 'Unknown',
};

// ============================================================
// JSON EXPORT
// ============================================================
if (isset($_GET['export'])) {
    $export = [
        'generated_at' => date('c'),
        'score' => $score,
        'score_label' => $scoreLabel,
        'summary' => ['ok' => $okCount, 'warnings' => $warnCount, 'errors' => $errCount, 'total' => $total],
        'server_metrics' => $metrics,
        'php_extensions' => $extResults,
        'top_tables' => $topTables,
        'categories' => $checks,
        'recent_errors' => $recentErrors,
    ];

    if (($_GET['export'] ?? '') === 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="system-status-' . date('Y-m-d-His') . '.json"');
        echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (($_GET['export'] ?? '') === 'txt') {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="system-status-' . date('Y-m-d-His') . '.txt"');
        echo "═══════════════════════════════════════════════════\n";
        echo "  SYSTEM STATUS REPORT\n";
        echo "  Generated: " . date('Y-m-d H:i:s') . "\n";
        echo "  Health Score: {$score}/100 ({$scoreLabel})\n";
        echo "═══════════════════════════════════════════════════\n\n";

        foreach ($checks as $cat => $list) {
            echo "▶ " . strtoupper($categories[$cat]['label'] ?? $cat) . "\n";
            echo "───────────────────────────────────────────────────\n";
            foreach ($list as $c) {
                $icon = $c['status'] === 'ok' ? '✓' : ($c['status'] === 'warning' ? '⚠' : '✗');
                echo "  {$icon} {$c['name']}: {$c['value']}\n";
            }
            echo "\n";
        }

        echo "▶ PHP EXTENSIONS\n";
        echo "───────────────────────────────────────────────────\n";
        foreach ($extResults as $e) {
            $icon = $e['loaded'] ? '✓' : ($e['required'] ? '✗' : '○');
            echo "  {$icon} {$e['name']}" . ($e['required'] ? ' (required)' : '') . "\n";
        }
        echo "\n";

        echo "▶ TOP DATABASE TABLES\n";
        echo "───────────────────────────────────────────────────\n";
        foreach ($topTables as $t) {
            echo sprintf("  %-30s %8s rows  %8s MB\n", $t['name'], number_format((int)$t['rows_count']), $t['size_mb']);
        }
        echo "\n";

        if (!empty($recentErrors)) {
            echo "▶ RECENT ERRORS\n";
            echo "───────────────────────────────────────────────────\n";
            foreach ($recentErrors as $line) echo "  " . trim($line) . "\n";
        }

        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/system-status.css">

<div class="sy-page">

    <div class="sy-toasts" id="toasts"></div>

    <!-- HERO -->
    <div class="sy-hero">
        <div class="sy-hero-inner">
            <div class="sy-hero-left">
                <div class="sy-hero-live">
                    <span class="dot"></span>
                    Live System Check
                    <span id="lastRefresh" style="opacity:0.7;font-weight:600;margin-left:4px;">· now</span>
                </div>
                <h1>🩺 System Status</h1>
                <p>Real-time monitoring across 5 categories, {<?= count($extResults) ?>} PHP extensions, and live server metrics. Click any card for details.</p>
            </div>

            <div class="sy-score">
                <div class="sy-score-ring">
                    <svg viewBox="0 0 100 100">
                        <circle class="ring-bg" cx="50" cy="50" r="45"></circle>
                        <circle class="ring-fg" cx="50" cy="50" r="45"
                                id="scoreRing" data-score="<?= (int)$score ?>"></circle>
                    </svg>
                    <div class="ring-inner">
                        <div class="ring-num" id="scoreNum">0</div>
                        <div class="ring-lbl">Health</div>
                    </div>
                </div>
                <div class="sy-score-info">
                    <div class="status-label">
                        <i class="bi bi-<?= $scoreStatus === 'excellent' ? 'shield-fill-check' : ($scoreStatus === 'good' ? 'check-circle-fill' : ($scoreStatus === 'warning' ? 'exclamation-triangle-fill' : 'x-octagon-fill')) ?>"></i>
                        <?= htmlspecialchars($scoreLabel) ?>
                    </div>
                    <div class="status-summary">
                        <strong><?= $okCount ?></strong> passed ·
                        <strong><?= $warnCount ?></strong> warnings ·
                        <strong><?= $errCount ?></strong> errors
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="sy-toolbar">
        <div class="sy-toolbar-left">
            <a href="?export=txt" class="sy-btn">
                <i class="bi bi-file-earmark-text"></i> Export TXT
            </a>
            <a href="?export=json" class="sy-btn">
                <i class="bi bi-filetype-json"></i> Export JSON
            </a>
            <button type="button" class="sy-btn" onclick="copyReport()">
                <i class="bi bi-clipboard-check"></i> Copy Report
            </button>
        </div>

        <div class="sy-toolbar-right">
            <div class="sy-refresh-group">
                <select id="refreshInterval" title="Refresh interval">
                    <option value="0">Manual</option>
                    <option value="10">Every 10s</option>
                    <option value="30" selected>Every 30s</option>
                    <option value="60">Every 1m</option>
                    <option value="300">Every 5m</option>
                </select>
                <button type="button" class="sy-btn toggle-btn" id="liveToggle" onclick="toggleLive()">
                    <span class="dot" style="background:currentColor;"></span>
                    <span id="liveLabel">Start Live</span>
                </button>
            </div>
            <button type="button" class="sy-btn" onclick="location.reload()">
                <i class="bi bi-arrow-clockwise"></i> Refresh
            </button>
        </div>
    </div>

    <!-- STATS -->
    <div class="sy-stats">
        <div class="sy-stat">
            <div class="sy-stat-icon" style="background: rgba(16,185,129,0.12); color: #10b981;"><i class="bi bi-check-circle-fill"></i></div>
            <div class="sy-stat-info"><div class="sy-stat-val"><?= $okCount ?></div><div class="sy-stat-lbl">Passed</div></div>
        </div>
        <div class="sy-stat">
            <div class="sy-stat-icon" style="background: rgba(245,158,11,0.15); color: #f59e0b;"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="sy-stat-info"><div class="sy-stat-val"><?= $warnCount ?></div><div class="sy-stat-lbl">Warnings</div></div>
        </div>
        <div class="sy-stat">
            <div class="sy-stat-icon" style="background: rgba(220,38,38,0.12); color: #dc2626;"><i class="bi bi-x-circle-fill"></i></div>
            <div class="sy-stat-info"><div class="sy-stat-val"><?= $errCount ?></div><div class="sy-stat-lbl">Errors</div></div>
        </div>
        <div class="sy-stat">
            <div class="sy-stat-icon" style="background: rgba(37,99,235,0.12); color: #2563eb;"><i class="bi bi-list-check"></i></div>
            <div class="sy-stat-info"><div class="sy-stat-val"><?= $total ?></div><div class="sy-stat-lbl">Total Checks</div></div>
        </div>
        <div class="sy-stat">
            <div class="sy-stat-icon" style="background: rgba(20,184,166,0.12); color: #14b8a6;"><i class="bi bi-person-check-fill"></i></div>
            <div class="sy-stat-info"><div class="sy-stat-val"><?= $activeSessions ?></div><div class="sy-stat-lbl">Active Users</div></div>
        </div>
    </div>

    <!-- LIVE SERVER METRICS -->
    <div class="sy-card-head" style="margin-bottom:14px;">
        <div class="sy-card-icon" style="background: linear-gradient(135deg, #14b8a6, #0ea5e9);">
            <i class="bi bi-speedometer2"></i>
        </div>
        <div class="sy-card-title">
            <h3>Live Server Metrics</h3>
            <p>Real-time CPU, memory and uptime from the host</p>
        </div>
    </div>

    <div class="sy-metrics">
        <!-- CPU -->
        <div class="sy-metric">
            <div class="sy-metric-head">
                <div class="sy-metric-title">
                    <i class="bi bi-cpu" style="background: rgba(37,99,235,0.12); color: #2563eb;"></i>
                    CPU Load
                </div>
            </div>
            <div class="sy-metric-value"><?= $metrics['cpu_percent'] ?>%</div>
            <div class="sy-metric-sub"><?= $metrics['cpu_cores'] ?> cores · Load <?= number_format($metrics['load_avg'][0], 2) ?>, <?= number_format($metrics['load_avg'][1], 2) ?>, <?= number_format($metrics['load_avg'][2], 2) ?></div>
            <div class="sy-metric-bar">
                <div class="sy-metric-bar-fill <?= $metrics['cpu_percent'] > 85 ? 'danger' : ($metrics['cpu_percent'] > 65 ? 'warning' : 'ok') ?>"
                     style="width: <?= min(100, $metrics['cpu_percent']) ?>%;"></div>
            </div>
        </div>

        <!-- MEMORY -->
        <div class="sy-metric">
            <div class="sy-metric-head">
                <div class="sy-metric-title">
                    <i class="bi bi-memory" style="background: rgba(139,92,246,0.12); color: #8b5cf6;"></i>
                    RAM Usage
                </div>
            </div>
            <div class="sy-metric-value"><?= $metrics['mem_percent'] ?>%</div>
            <div class="sy-metric-sub">
                <?= $metrics['mem_total'] ? formatBytes($metrics['mem_used']) . ' / ' . formatBytes($metrics['mem_total']) : 'Unavailable' ?>
            </div>
            <div class="sy-metric-bar">
                <div class="sy-metric-bar-fill <?= $metrics['mem_percent'] > 85 ? 'danger' : ($metrics['mem_percent'] > 70 ? 'warning' : 'ok') ?>"
                     style="width: <?= min(100, $metrics['mem_percent']) ?>%;"></div>
            </div>
        </div>

        <!-- SWAP -->
        <div class="sy-metric">
            <div class="sy-metric-head">
                <div class="sy-metric-title">
                    <i class="bi bi-hdd" style="background: rgba(245,158,11,0.12); color: #f59e0b;"></i>
                    Swap
                </div>
            </div>
            <div class="sy-metric-value"><?= $metrics['swap_total'] > 0 ? $metrics['swap_percent'] . '%' : 'N/A' ?></div>
            <div class="sy-metric-sub">
                <?= $metrics['swap_total'] > 0 ? formatBytes($metrics['swap_used']) . ' / ' . formatBytes($metrics['swap_total']) : 'No swap configured' ?>
            </div>
            <div class="sy-metric-bar">
                <div class="sy-metric-bar-fill <?= $metrics['swap_percent'] > 50 ? 'warning' : 'ok' ?>"
                     style="width: <?= $metrics['swap_total'] > 0 ? min(100, $metrics['swap_percent']) : 0 ?>%;"></div>
            </div>
        </div>

        <!-- UPTIME -->
        <div class="sy-metric">
            <div class="sy-metric-head">
                <div class="sy-metric-title">
                    <i class="bi bi-clock-history" style="background: rgba(16,185,129,0.12); color: #10b981;"></i>
                    Uptime
                </div>
            </div>
            <div class="sy-metric-value" style="font-size:22px;">
                <?= $metrics['uptime'] > 0 ? formatUptime($metrics['uptime']) : 'N/A' ?>
            </div>
            <div class="sy-metric-sub">
                <?= $metrics['processes'] ?> processes running
            </div>
        </div>
    </div>

    <!-- PHP EXTENSIONS -->
    <div class="sy-card">
        <div class="sy-card-head">
            <div class="sy-card-icon" style="background: linear-gradient(135deg, #7c3aed, #a855f7);">
                <i class="bi bi-puzzle-fill"></i>
            </div>
            <div class="sy-card-title">
                <h3>PHP Extensions</h3>
                <p><?= count($extResults) ?> extensions checked · <?= $extRequiredMissing ?> required missing · <?= $extOptionalMissing ?> optional missing</p>
            </div>
        </div>

        <div class="sy-ext-grid">
            <?php foreach ($extResults as $e):
                $class = $e['loaded'] ? 'loaded' : ($e['required'] ? 'missing-req' : 'missing-opt');
                $icon = $e['loaded'] ? 'bi-check-circle-fill' : ($e['required'] ? 'bi-x-circle-fill' : 'bi-dash-circle');
            ?>
                <div class="sy-ext <?= $class ?>" title="<?= htmlspecialchars($e['desc']) ?>">
                    <div class="sy-ext-icon"><i class="bi <?= $icon ?>"></i></div>
                    <div class="sy-ext-info">
                        <div class="sy-ext-name">
                            <?= htmlspecialchars($e['name']) ?>
                            <?php if ($e['required']): ?><span class="req">REQ</span><?php endif; ?>
                        </div>
                        <div class="sy-ext-desc"><?= htmlspecialchars($e['desc']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ACTIVE SESSIONS -->
    <div class="sy-card">
        <div class="sy-card-head">
            <div class="sy-card-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="bi bi-person-workspace"></i>
            </div>
            <div class="sy-card-title">
                <h3>Active Sessions</h3>
                <p><?= $activeSessions ?> user<?= $activeSessions !== 1 ? 's' : '' ?> active in the last 15 minutes</p>
            </div>
        </div>

        <?php if (empty($activeUsers)): ?>
            <div class="sy-errors-empty" style="padding:28px 20px;color:var(--sy-muted);font-family:'Inter',sans-serif;">
                <i class="bi bi-person-slash" style="font-size:32px;opacity:0.4;color:var(--sy-muted);"></i>
                <div style="margin-top:8px;font-size:13px;">No active sessions right now</div>
            </div>
        <?php else: ?>
            <div class="sy-session-list">
                <?php foreach ($activeUsers as $u):
                    $initial = strtoupper(mb_substr($u['full_name'] ?? 'U', 0, 1));
                    $avatarUrl = function_exists('get_avatar_url') ? get_avatar_url(null, $u['full_name'] ?? 'U') : '';
                ?>
                    <div class="sy-session">
                        <div class="sy-session-avatar">
                            <?php if ($avatarUrl && strpos($avatarUrl, 'default') === false): ?>
                                <img src="<?= e($avatarUrl) ?>" alt="">
                            <?php else: ?>
                                <?= $initial ?>
                            <?php endif; ?>
                        </div>
                        <div class="sy-session-info">
                            <div class="sy-session-name"><?= e($u['full_name'] ?? 'Unknown') ?></div>
                            <div class="sy-session-email"><?= e($u['email'] ?? '') ?></div>
                        </div>
                        <span class="sy-session-live"><span class="dot"></span> Live</span>
                        <div class="sy-session-time">
                            <i class="bi bi-clock"></i>
                            <?= function_exists('time_ago') ? time_ago($u['last_seen']) : date('H:i', strtotime($u['last_seen'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- TOP DATABASE TABLES -->
    <?php if (!empty($topTables)):
        $maxSize = max(array_map(fn($t) => (float)$t['size_mb'], $topTables)) ?: 1;
    ?>
    <div class="sy-card">
        <div class="sy-card-head">
            <div class="sy-card-icon" style="background: linear-gradient(135deg, #0ea5e9, #2563eb);">
                <i class="bi bi-table"></i>
            </div>
            <div class="sy-card-title">
                <h3>Top Database Tables</h3>
                <p>Largest tables by size — top <?= count($topTables) ?> of <?= $tables ?></p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="sy-table">
                <thead>
                    <tr>
                        <th>Table</th>
                        <th>Engine</th>
                        <th style="text-align:right;">Rows</th>
                        <th style="text-align:right;">Size</th>
                        <th style="width:120px;">Distribution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topTables as $t): ?>
                        <tr>
                            <td><span class="mono"><?= e($t['name']) ?></span></td>
                            <td><small style="color: var(--sy-muted); font-weight: 600;"><?= e($t['engine'] ?? '—') ?></small></td>
                            <td style="text-align:right;" class="num"><?= number_format((int)$t['rows_count']) ?></td>
                            <td style="text-align:right;" class="num"><?= $t['size_mb'] ?> MB</td>
                            <td>
                                <span class="sy-bar-mini" style="width: <?= max(4, ($t['size_mb'] / $maxSize) * 90) ?>px;"></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- CATEGORIES -->
    <?php foreach ($categories as $catKey => $cat):
        $list = $checks[$catKey] ?? [];
        if (empty($list)) continue;
        $catOk = count(array_filter($list, fn($c) => $c['status'] === 'ok'));
    ?>
        <div class="sy-category">
            <div class="sy-category-head">
                <div class="sy-category-icon" style="background: linear-gradient(135deg, <?= $cat['color'] ?>, <?= $cat['color'] ?>cc);">
                    <i class="bi <?= $cat['icon'] ?>"></i>
                </div>
                <div class="sy-category-info">
                    <h3><?= htmlspecialchars($cat['label']) ?></h3>
                    <p><?= htmlspecialchars($cat['desc']) ?></p>
                </div>
                <span class="sy-category-count"><?= $catOk ?>/<?= count($list) ?> OK</span>
            </div>

            <div class="sy-grid">
                <?php foreach ($list as $c):
                    $statusIcon = match($c['status']) {
                        'ok' => 'check-circle-fill',
                        'warning' => 'exclamation-triangle-fill',
                        'error' => 'x-circle-fill',
                        default => 'info-circle-fill'
                    };
                    $statusLabel = match($c['status']) {
                        'ok' => 'OK', 'warning' => 'Warning',
                        'error' => 'Error', default => 'Info'
                    };
                ?>
                    <div class="sy-check status-<?= $c['status'] ?>"
                         data-key="<?= htmlspecialchars($c['key']) ?>"
                         data-name="<?= htmlspecialchars($c['name']) ?>"
                         data-value="<?= htmlspecialchars($c['value']) ?>"
                         data-status="<?= htmlspecialchars($statusLabel) ?>"
                         data-detail="<?= htmlspecialchars($c['detail'] ?? '') ?>"
                         data-icon="<?= htmlspecialchars($c['icon'] ?? 'bi-info-circle') ?>"
                         onclick="openDetail(this)">
                        <div class="sy-check-icon"><i class="bi <?= $c['icon'] ?? 'bi-info-circle' ?>"></i></div>
                        <div class="sy-check-body">
                            <div class="sy-check-name">
                                <?= htmlspecialchars($c['name']) ?>
                                <span class="sy-check-badge"><i class="bi <?= $statusIcon ?>"></i> <?= $statusLabel ?></span>
                            </div>
                            <div class="sy-check-value"><?= e($c['value']) ?></div>
                            <?php if (!empty($c['hint'])): ?>
                                <div class="sy-check-hint">
                                    <i class="bi bi-info-circle"></i>
                                    <span><?= htmlspecialchars($c['hint']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- RECENT ERRORS -->
    <div class="sy-card" style="padding:0; overflow:hidden;">
        <div class="sy-card-head" style="padding:22px 24px 18px; margin:0;">
            <div class="sy-card-icon" style="background: linear-gradient(135deg, #dc2626, #b91c1c);">
                <i class="bi bi-bug-fill"></i>
            </div>
            <div class="sy-card-title">
                <h3>Recent Error Log</h3>
                <p><?= empty($recentErrors) ? 'No recent errors' : count($recentErrors) . ' recent entries' ?></p>
            </div>
        </div>

        <div class="sy-errors">
            <div class="sy-errors-head">
                <div class="sy-errors-head-left">
                    <i class="bi bi-file-earmark-code"></i>
                    <span>PHP Error Log</span>
                </div>
                <span class="path"><?= $errorLogUsed ? htmlspecialchars(basename($errorLogUsed)) : 'not found' ?></span>
            </div>
            <div class="sy-errors-body">
                <?php if (empty($recentErrors)): ?>
                    <div class="sy-errors-empty">
                        <i class="bi bi-shield-check"></i>
                        <div>No recent errors — system is clean!</div>
                    </div>
                <?php else: foreach ($recentErrors as $line):
                    $lineLower = strtolower($line);
                    $level = 'notice';
                    if (strpos($lineLower, 'error') !== false || strpos($lineLower, 'fatal') !== false) $level = 'error';
                    elseif (strpos($lineLower, 'warning') !== false) $level = 'warning';
                    $badge = strtoupper($level);
                ?>
                    <div class="sy-error-line <?= $level ?>">
                        <span class="badge"><?= $badge ?></span><?= htmlspecialchars($line) ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- PRODUCTION CHECKLIST -->
    <div class="sy-checklist">
        <div class="sy-checklist-head">
            <div class="sy-checklist-icon"><i class="bi bi-rocket-takeoff-fill"></i></div>
            <div>
                <h3 class="sy-checklist-title">Production Readiness Checklist</h3>
                <p class="sy-checklist-sub">Complete these steps before going live</p>
            </div>
        </div>

        <div class="sy-checklist-items">
            <div class="sy-checklist-item"><span class="num">1</span><div>Set <code>DEV_MODE = false</code> in your config file to disable debug output.</div></div>
            <div class="sy-checklist-item"><span class="num">2</span><div>Delete sensitive files: <code>setup-password.php</code>, <code>debug.php</code>, and any test scripts.</div></div>
            <div class="sy-checklist-item"><span class="num">3</span><div>Enable <strong>HTTPS</strong> with a valid SSL certificate (Let's Encrypt is free).</div></div>
            <div class="sy-checklist-item"><span class="num">4</span><div>Configure <strong>auto-backup cron</strong> to run daily: <code>0 2 * * * php /path/cron/backup.php</code></div></div>
            <div class="sy-checklist-item"><span class="num">5</span><div>Verify <strong>SMTP email</strong> is configured and test delivery from Settings → Email.</div></div>
            <div class="sy-checklist-item"><span class="num">6</span><div>Set <strong>file permissions</strong> — <code>755</code> for folders, <code>644</code> for files.</div></div>
            <div class="sy-checklist-item"><span class="num">7</span><div>Install <strong>OPcache</strong> and configure <code>opcache.enable=1</code> for 2-3x PHP speed.</div></div>
        </div>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="sy-modal" id="detailModal" onclick="closeDetail(event)">
    <div class="sy-modal-inner" onclick="event.stopPropagation()">
        <div class="sy-modal-head">
            <div class="sy-modal-icon" id="mIconWrap"><i class="bi bi-info-circle" id="mIcon"></i></div>
            <div class="sy-modal-title">
                <h3 id="mName">Check</h3>
                <span class="status" id="mStatus">OK</span>
            </div>
            <button type="button" class="sy-modal-close" onclick="closeDetail()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="sy-modal-body">
            <div class="sy-modal-value" id="mValue">—</div>
            <div class="sy-modal-detail" id="mDetail">—</div>
        </div>
        <div class="sy-modal-actions">
            <button type="button" class="sy-btn" onclick="closeDetail()">Close</button>
            <button type="button" class="sy-btn" onclick="copyDetail()"><i class="bi bi-clipboard"></i> Copy</button>
        </div>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/system-status.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
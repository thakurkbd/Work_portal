<?php
// ============================================================
// Simple PHPMailer Autoloader — FIXED
// ============================================================
spl_autoload_register(function ($class) {
    $prefix = 'PHPMailer\\PHPMailer\\';
    $baseDir = __DIR__ . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Fallback: if the above didn't work, try direct includes
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    $srcDir = __DIR__ . '/src/';
    
    // Try different possible paths
    $possibleFiles = [
        $srcDir . 'PHPMailer.php',
        $srcDir . 'PHPMailer/PHPMailer.php',
        $srcDir . 'class.phpmailer.php',
    ];
    
    foreach ($possibleFiles as $f) {
        if (file_exists($f)) {
            require_once $f;
            break;
        }
    }
    
    // Also load SMTP and Exception
    foreach (['SMTP.php', 'Exception.php', 'POP3.php'] as $extra) {
        $f = $srcDir . $extra;
        if (file_exists($f)) require_once $f;
        $f = $srcDir . 'PHPMailer/' . $extra;
        if (file_exists($f)) require_once $f;
    }
}
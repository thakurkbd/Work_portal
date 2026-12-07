<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<pre style='padding:20px;background:#f8f9fa;font-family:monospace;font-size:14px;'>";
echo "===== ERROR CHECK =====\n\n";

// 1. Session
session_start();
echo "Session ID: " . session_id() . "\n";
echo "Session Name: " . session_name() . "\n";
echo "user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "admin_id: " . ($_SESSION['admin_id'] ?? 'NOT SET') . "\n\n";

// 2. Database
echo "Testing DB...\n";
require_once __DIR__ . '/../config/database.php';
echo "✅ DB Connected\n\n";

// 3. Test employee header file exists
$headerPath = __DIR__ . '/employee/includes/header.php';
echo "Employee header exists: " . (file_exists($headerPath) ? "✅ YES" : "❌ NO") . "\n";
echo "Path: $headerPath\n\n";

// 4. Test employee dashboard
$dashPath = __DIR__ . '/employee/dashboard.php';
echo "Employee dashboard exists: " . (file_exists($dashPath) ? "✅ YES" : "❌ NO") . "\n";
echo "Path: $dashPath\n\n";

// 5. Try to include header
if (file_exists($headerPath)) {
    echo "Attempting to include header...\n";
    try {
        ob_start();
        include $headerPath;
        $output = ob_get_clean();
        echo "✅ Header loaded OK (output: " . strlen($output) . " bytes)\n";
    } catch (Throwable $e) {
        echo "❌ Header error: " . $e->getMessage() . "\n";
        echo "   File: " . $e->getFile() . "\n";
        echo "   Line: " . $e->getLine() . "\n";
    }
}

echo "\n</pre>";
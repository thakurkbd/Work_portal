<?php
/**
 * Maintenance Mode Check
 * Include this at the very top of config/bootstrap.php
 * Admins bypass maintenance mode
 */

function check_maintenance_mode($pdo) {
    // Skip if not a real request
    if (php_sapi_name() === 'cli') return;

    // Get maintenance setting
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        $isMaintenance = $stmt->fetchColumn() === '1';
    } catch (Exception $e) {
        return;
    }

    if (!$isMaintenance) return;

    // Allow super admin to bypass
    if (!empty($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['super_admin', 'admin'])) {
        return;
    }

    // Allow login page
    $allowedPages = ['login.php', 'verify-otp.php', 'forgot-password.php'];
    if (in_array(basename($_SERVER['PHP_SELF']), $allowedPages)) return;

    // Get maintenance message
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_message'");
    $stmt->execute();
    $maintenanceMessage = $stmt->fetchColumn() ?: 'We are performing scheduled maintenance.';

    // Show maintenance page
    http_response_code(503);
    header('Retry-After: 3600');
    include __DIR__ . '/../views/errors/maintenance.php';
    exit;
}

// Uncomment to enable:
// check_maintenance_mode($pdo);
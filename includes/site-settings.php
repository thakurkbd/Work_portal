<?php
/**
 * Site Settings Loader
 * Loads dynamic site settings from database
 */

if (!function_exists('load_site_settings')) {
    function load_site_settings($pdo) {
        static $cache = null;
        if ($cache !== null) return $cache;

        $cache = [];

        try {
            // Load settings
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }

            // Load nav links
            $stmt = $pdo->query("
                SELECT * FROM site_nav_links 
                WHERE is_active = 1 
                ORDER BY sort_order, id
            ");
            $cache['_nav_links'] = $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("site-settings load error: " . $e->getMessage());
        }

        return $cache;
    }
}

if (!function_exists('site_setting')) {
    function site_setting($key, $default = '') {
        global $pdo;
        static $settings = null;
        if ($settings === null) {
            $settings = load_site_settings($pdo);
        }
        return $settings[$key] ?? $default;
    }
}

if (!function_exists('site_nav_links')) {
    function site_nav_links() {
        global $pdo;
        static $links = null;
        if ($links === null) {
            $settings = load_site_settings($pdo);
            $links = $settings['_nav_links'] ?? [];
        }
        return $links;
    }
}

if (!function_exists('site_logo_url')) {
    function site_logo_url() {
        $logo = site_setting('site_logo', '');
        if ($logo) {
            if (preg_match('#^https?://#', $logo)) return $logo;
            return '/work-portal/' . ltrim($logo, '/');
        }
        return '';
    }
}
?>
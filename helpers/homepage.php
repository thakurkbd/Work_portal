<?php
/**
 * Homepage data loader
 */

if (!function_exists('get_homepage_theme')) {
    function get_homepage_theme($pdo) {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = [];
        try {
            $rows = $pdo->query("SELECT setting_key, setting_value FROM homepage_theme")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) $cache[$r['setting_key']] = $r['setting_value'];
        } catch (Exception $e) {}
        // defaults
        $cache += [
            'primary_color' => '#2563EB', 'secondary_color' => '#1B365D',
            'accent_color' => '#8b5cf6', 'gradient_end' => '#ec4899',
            'success_color' => '#10b981', 'heading_font' => 'Inter', 'body_font' => 'Inter',
            'base_font_size' => '16', 'border_radius' => '24', 'btn_radius' => '14',
            'container_width' => '1200', 'section_padding' => '90',
            'hero_bg_style' => 'gradient', 'hero_bg_from' => '#f8fafc',
            'hero_bg_via' => '#ffffff', 'hero_bg_to' => '#f5f3ff', 'hero_bg_solid' => '#f8fafc',
            'enable_blobs' => '1', 'enable_grid' => '1', 'enable_animations' => '1',
        ];
        return $cache;
    }
}

if (!function_exists('get_homepage_blocks')) {
    function get_homepage_blocks($pdo) {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = [];
        try {
            $rows = $pdo->query("SELECT * FROM homepage_blocks ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) $cache[$r['block_key']] = $r;
        } catch (Exception $e) {}
        return $cache;
    }
}

if (!function_exists('is_block_enabled')) {
    function is_block_enabled($blocks, $key) {
        return !empty($blocks[$key]['is_enabled']);
    }
}

if (!function_exists('theme_css_vars')) {
    function theme_css_vars($theme) {
        $r = (int)$theme['border_radius'];
        $br = (int)$theme['btn_radius'];
        $cw = (int)$theme['container_width'];
        $sp = (int)$theme['section_padding'];
        $fs = (int)$theme['base_font_size'];

        $heroBg = $theme['hero_bg_style'] === 'solid'
            ? $theme['hero_bg_solid']
            : "linear-gradient(135deg, {$theme['hero_bg_from']} 0%, {$theme['hero_bg_via']} 40%, {$theme['hero_bg_to']} 100%)";

        $darkHeroBg = "linear-gradient(135deg, #0a0f1a 0%, #0f1a2e 40%, #1a1040 100%)";

        return "
:root {
    --hp-primary: {$theme['primary_color']};
    --hp-secondary: {$theme['secondary_color']};
    --hp-accent: {$theme['accent_color']};
    --hp-gradient-end: {$theme['gradient_end']};
    --hp-success: {$theme['success_color']};
    --hp-radius: {$r}px;
    --hp-btn-radius: {$br}px;
    --hp-container: {$cw}px;
    --hp-section-pad: {$sp}px;
    --hp-font-size: {$fs}px;
    --hp-heading-font: '{$theme['heading_font']}', -apple-system, BlinkMacSystemFont, sans-serif;
    --hp-body-font: '{$theme['body_font']}', -apple-system, BlinkMacSystemFont, sans-serif;
    --hp-hero-bg: {$heroBg};

    --hp-bg-primary: #ffffff;
    --hp-bg-secondary: #f8fafc;
    --hp-bg-tertiary: #f1f5f9;
    --hp-card-bg: #ffffff;
    --hp-text-primary: #0f172a;
    --hp-text-secondary: {$theme['secondary_color']};
    --hp-text-muted: #64748b;
    --hp-border: #e2e8f0;
    --hp-shadow-sm: 0 4px 12px rgba(0,0,0,0.04);
    --hp-shadow-md: 0 12px 32px rgba(15,36,68,0.1);
    --hp-shadow-lg: 0 25px 50px rgba(15,36,68,0.15);
}
[data-theme=\"dark\"] {
    --hp-bg-primary: #0a0f1a;
    --hp-bg-secondary: #0f1a2e;
    --hp-bg-tertiary: #1e293b;
    --hp-card-bg: #0f1a2e;
    --hp-text-primary: #f8fafc;
    --hp-text-secondary: #f8fafc;
    --hp-text-muted: #94a3b8;
    --hp-border: #1e293b;
    --hp-shadow-sm: 0 4px 12px rgba(0,0,0,0.3);
    --hp-shadow-md: 0 12px 32px rgba(0,0,0,0.5);
    --hp-shadow-lg: 0 25px 50px rgba(0,0,0,0.6);
    --hp-hero-bg: {$darkHeroBg};
}
body { font-family: var(--hp-body-font); font-size: var(--hp-font-size); }
h1, h2, h3, h4, h5, h6 { font-family: var(--hp-heading-font); }
";
    }
}

if (!function_exists('google_fonts_link')) {
    function google_fonts_link($theme) {
        $fonts = array_unique([$theme['heading_font'], $theme['body_font']]);
        $families = [];
        foreach ($fonts as $f) {
            $f = trim($f);
            if ($f && $f !== 'Inter') $families[] = str_replace(' ', '+', $f) . ':wght@400;500;600;700;800;900';
        }
        $families[] = 'Inter:wght@400;500;600;700;800;900';
        return 'https://fonts.googleapis.com/css2?' . implode('&', array_map(fn($f) => "family=$f", $families)) . '&display=swap';
    }
}
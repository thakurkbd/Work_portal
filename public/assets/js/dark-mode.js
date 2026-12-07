/**
 * Dark Mode Toggle — Complete Working Script
 */
(function() {
    'use strict';

    const THEME_KEY = 'wp_public_theme';

    // Get theme preference
    function getStoredTheme() {
        try {
            return localStorage.getItem(THEME_KEY);
        } catch (e) {
            return null;
        }
    }

    function getSystemTheme() {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }

    function getCurrentTheme() {
        return getStoredTheme() || getSystemTheme();
    }

    function applyTheme(theme) {
        // Set on <html> element
        document.documentElement.setAttribute('data-theme', theme);

        // Save to localStorage
        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (e) {}

        // Update meta theme-color (browser address bar)
        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.content = theme === 'dark' ? '#0a0f1a' : '#2563EB';
        }
    }

    // Toggle theme
    function toggleTheme() {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        applyTheme(next);

        // Add ripple effect
        const btn = document.getElementById('darkModeToggle');
        if (btn) {
            btn.style.transform = 'scale(0.9)';
            setTimeout(() => { btn.style.transform = ''; }, 150);
        }
    }

    // Apply theme immediately on page load (before DOM)
    applyTheme(getCurrentTheme());

    // Attach event listener when DOM is ready
    function attachListener() {
        const btn = document.getElementById('darkModeToggle');
        if (btn && !btn.dataset.bound) {
            btn.dataset.bound = 'true';
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleTheme();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachListener);
    } else {
        attachListener();
    }

    // Also try after a short delay (in case header loads after)
    setTimeout(attachListener, 100);
    setTimeout(attachListener, 500);

    // Listen to system theme changes
    if (window.matchMedia) {
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', function(e) {
            // Only auto-switch if user hasn't manually set a preference
            if (!getStoredTheme()) {
                applyTheme(e.matches ? 'dark' : 'light');
            }
        });
    }

    // Expose globally for other scripts
    window.toggleDarkMode = toggleTheme;
    window.applyTheme = applyTheme;
    window.getCurrentTheme = getCurrentTheme;
})();
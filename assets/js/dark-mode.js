(function() {
    const THEME_KEY = 'wp_theme';

    function getTheme() {
        return localStorage.getItem(THEME_KEY) || 'light';
    }

    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(THEME_KEY, theme);
        updateIcon(theme);
    }

    function updateIcon(theme) {
        const btn = document.getElementById('darkModeToggle');
        if (btn) btn.innerHTML = theme === 'dark' ? '<i class="bi bi-sun-fill"></i>' : '<i class="bi bi-moon-fill"></i>';
    }

    // Init
    setTheme(getTheme());

    // Toggle button
    window.toggleDarkMode = function() {
        const current = getTheme();
        setTheme(current === 'dark' ? 'light' : 'dark');
    };

    // Watch for DOM changes
    document.addEventListener('DOMContentLoaded', () => updateIcon(getTheme()));
})();
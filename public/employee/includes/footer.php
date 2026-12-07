        </div>
    </div>
</div>

<script>
// ============================================================
// SIDEBAR TOGGLE (MOBILE)
// ============================================================
(function() {
    const btn = document.getElementById('empMenuBtn');
    const sidebar = document.getElementById('empSidebar');
    const overlay = document.getElementById('empOverlay');

    if (btn && sidebar && overlay) {
        btn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
})();

// ============================================================
// COLLAPSIBLE NAV GROUPS
// ============================================================
function toggleEmpGroup(btn) {
    const group = btn.closest('.emp-nav-group');
    group.classList.toggle('open');

    const span = btn.querySelector('span');
    if (span) {
        const groupName = span.textContent.trim();
        try {
            const openGroups = JSON.parse(localStorage.getItem('emp_open_groups') || '{}');
            openGroups[groupName] = group.classList.contains('open');
            localStorage.setItem('emp_open_groups', JSON.stringify(openGroups));
        } catch (e) {}
    }
}

document.addEventListener('DOMContentLoaded', function() {
    try {
        const openGroups = JSON.parse(localStorage.getItem('emp_open_groups') || '{}');
        document.querySelectorAll('.emp-nav-group').forEach(group => {
            const btn = group.querySelector('.emp-nav-toggle');
            if (!btn) return;
            const span = btn.querySelector('span');
            if (!span) return;
            const name = span.textContent.trim();
            if (openGroups[name] === true) group.classList.add('open');
        });
    } catch (e) {}
});

// ============================================================
// DARK MODE
// ============================================================
(function() {
    const THEME_KEY = 'wp_emp_theme';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(THEME_KEY, theme); } catch (e) {}

        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.content = theme === 'dark' ? '#0a0f1a' : '#2563EB';
    }

    // Init
    const saved = (() => { try { return localStorage.getItem(THEME_KEY); } catch (e) { return null; } })();
    const system = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    applyTheme(saved || system);

    // Button
    document.addEventListener('DOMContentLoaded', function() {
        const btn = document.getElementById('empThemeBtn');
        if (!btn) return;
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
            btn.style.transform = 'scale(0.9)';
            setTimeout(() => btn.style.transform = '', 150);
        });
    });

    // System changes
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!localStorage.getItem(THEME_KEY)) {
                applyTheme(e.matches ? 'dark' : 'light');
            }
        });
    }
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
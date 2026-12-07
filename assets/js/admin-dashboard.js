
/* ============================================================
   CHART CONFIG
   ============================================================ */
const chartColors = {
    blue: '#2563EB', green: '#10b981', amber: '#f59e0b', red: '#ef4444',
    purple: '#8b5cf6', pink: '#ec4899', teal: '#14b8a6', navy: '#1B365D', slate: '#64748b'
};

if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';
    Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(15,23,42,0.95)';
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
    Chart.defaults.plugins.tooltip.titleFont = { weight: '800', size: 12 };
    Chart.defaults.plugins.tooltip.bodyFont = { size: 12 };
    Chart.defaults.plugins.tooltip.displayColors = true;
    Chart.defaults.plugins.tooltip.boxPadding = 4;
}

const charts = {};

// Login Chart
const dashboardData = document.querySelector('.dash-page')?.dataset || {};
const loginData = JSON.parse(dashboardData.loginTrend || '[]');
if (loginData.length > 0 && document.getElementById('loginChart')) {
    const ctx = document.getElementById('loginChart').getContext('2d');
    const gradGreen = ctx.createLinearGradient(0, 0, 0, 200);
    gradGreen.addColorStop(0, 'rgba(16,185,129,0.25)');
    gradGreen.addColorStop(1, 'rgba(16,185,129,0)');
    const gradRed = ctx.createLinearGradient(0, 0, 0, 200);
    gradRed.addColorStop(0, 'rgba(239,68,68,0.15)');
    gradRed.addColorStop(1, 'rgba(239,68,68,0)');

    charts.loginChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: loginData.map(d => d.day_name),
            datasets: [
                {
                    label: 'Successful', data: loginData.map(d => d.success),
                    borderColor: chartColors.green, backgroundColor: gradGreen,
                    fill: true, tension: 0.4, borderWidth: 2.5,
                    pointRadius: 5, pointBackgroundColor: '#fff',
                    pointBorderColor: chartColors.green, pointBorderWidth: 2.5,
                    pointHoverRadius: 7
                },
                {
                    label: 'Failed', data: loginData.map(d => d.failed),
                    borderColor: chartColors.red, backgroundColor: gradRed,
                    fill: true, tension: 0.4, borderWidth: 2.5,
                    pointRadius: 5, pointBackgroundColor: '#fff',
                    pointBorderColor: chartColors.red, pointBorderWidth: 2.5,
                    pointHoverRadius: 7
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 16, boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 11.5, weight: '700' } }
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, padding: 8 }, grid: { color: 'rgba(148,163,184,0.1)' }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
}

// Status Chart
const statusData = JSON.parse(dashboardData.statusChart || '[]');
if (statusData.length > 0 && document.getElementById('statusChart')) {
    charts.statusChart = new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: statusData.map(d => d.name),
            datasets: [{
                data: statusData.map(d => d.count),
                backgroundColor: [chartColors.blue, chartColors.green, chartColors.amber, chartColors.red, chartColors.purple, chartColors.teal, chartColors.pink],
                borderWidth: 3, borderColor: getComputedStyle(document.documentElement).getPropertyValue('--d-card').trim() || '#fff',
                hoverOffset: 10, spacing: 3
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 12, boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 10.5, weight: '700' } }
                }
            }
        }
    });
}

// Priority Chart
const priorityData = JSON.parse(dashboardData.priorityChart || '[]');
if (priorityData.length > 0 && document.getElementById('priorityChart')) {
    charts.priorityChart = new Chart(document.getElementById('priorityChart'), {
        type: 'bar',
        data: {
            labels: priorityData.map(d => d.name),
            datasets: [{
                data: priorityData.map(d => d.count),
                backgroundColor: priorityData.map(d => ({
                    'Critical': chartColors.red, 'High': chartColors.amber,
                    'Medium': chartColors.blue, 'Low': chartColors.slate
                }[d.name] || chartColors.blue)),
                borderRadius: 10, barThickness: 36,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,0.1)' }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
}

// Trend Chart
const trendData = JSON.parse(dashboardData.monthlyTrend || '[]');
if (trendData.length > 0 && document.getElementById('trendChart')) {
    const ctx = document.getElementById('trendChart').getContext('2d');
    const gBlue = ctx.createLinearGradient(0, 0, 0, 200);
    gBlue.addColorStop(0, 'rgba(37,99,235,0.2)');
    gBlue.addColorStop(1, 'rgba(37,99,235,0)');
    const gGreen = ctx.createLinearGradient(0, 0, 0, 200);
    gGreen.addColorStop(0, 'rgba(16,185,129,0.2)');
    gGreen.addColorStop(1, 'rgba(16,185,129,0)');

    charts.trendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trendData.map(d => d.month),
            datasets: [
                {
                    label: 'Created', data: trendData.map(d => d.created),
                    borderColor: chartColors.blue, backgroundColor: gBlue,
                    fill: true, tension: 0.4, borderWidth: 2, pointRadius: 3, pointHoverRadius: 6
                },
                {
                    label: 'Completed', data: trendData.map(d => d.completed),
                    borderColor: chartColors.green, backgroundColor: gGreen,
                    fill: true, tension: 0.4, borderWidth: 2, pointRadius: 3, pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 12, boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 10.5, weight: '700' } }
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,0.1)' }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
}

// Department Chart
const deptData = JSON.parse(dashboardData.departmentChart || '[]');
if (deptData.length > 0 && document.getElementById('deptChart')) {
    charts.deptChart = new Chart(document.getElementById('deptChart'), {
        type: 'bar',
        data: {
            labels: deptData.map(d => d.name),
            datasets: [
                {
                    label: 'Completed', data: deptData.map(d => d.completed),
                    backgroundColor: chartColors.green, borderRadius: 6, barThickness: 20
                },
                {
                    label: 'Pending', data: deptData.map(d => d.total - d.completed),
                    backgroundColor: chartColors.amber, borderRadius: 6, barThickness: 20
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 12, boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 10.5, weight: '700' } }
                }
            },
            scales: {
                y: { beginAtZero: true, stacked: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,0.1)' }, border: { display: false } },
                x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
}

/* ============================================================
   ANIMATED COUNTERS
   ============================================================ */
(function() {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function animate(el) {
        const target = parseInt(el.dataset.count, 10) || 0;
        if (reducedMotion || target === 0) {
            el.textContent = target.toLocaleString();
            return;
        }
        const duration = 1200;
        const start = performance.now();
        const startVal = 0;

        function tick(now) {
            const elapsed = now - start;
            const progress = Math.min(elapsed / duration, 1);
            // easeOutExpo
            const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
            const current = Math.round(startVal + (target - startVal) * eased);
            el.textContent = current.toLocaleString();
            if (progress < 1) requestAnimationFrame(tick);
            else el.textContent = target.toLocaleString();
        }
        requestAnimationFrame(tick);
    }

    // IntersectionObserver for performance
    const io = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.animated) {
                entry.target.dataset.animated = '1';
                animate(entry.target);
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.3 });

    els.forEach(el => io.observe(el));
})();

/* ============================================================
   DASHBOARD SEARCH AND COMMANDS
   ============================================================ */
(function() {
    const page = document.querySelector('.dash-page');
    const search = document.getElementById('dashboardSearch');
    const searchCount = document.getElementById('dashboardSearchCount');
    const emptyState = document.getElementById('dashboardSearchEmpty');
    const sections = Array.from(document.querySelectorAll('.section-head[data-section]'))
        .map(head => ({
            head,
            block: document.querySelector(`[data-section-block="${head.dataset.section}"]`)
        }))
        .filter(section => section.block);

    if (!page || !search) return;

    function filterSections() {
        const query = search.value.trim().toLocaleLowerCase();
        let matches = 0;

        sections.forEach(({head, block}) => {
            const isMatch = !query || `${head.textContent} ${block.textContent}`.toLocaleLowerCase().includes(query);
            head.classList.toggle('dash-search-hidden', !isMatch);
            block.classList.toggle('dash-search-hidden', !isMatch);

            if (isMatch) {
                matches++;
                if (query) {
                    head.classList.remove('collapsed');
                    block.classList.remove('collapsed');
                    const icon = head.querySelector('.section-toggle-btn i');
                    if (icon) icon.className = 'bi bi-eye-fill';
                }
            } else {
                head.classList.remove('collapsed');
                block.classList.remove('collapsed');
            }
        });

        if (!query) {
            let hidden = [];
            try {
                hidden = JSON.parse(localStorage.getItem('wp_dashboard_hidden_sections_' + (page.dataset.userId || '0')) || '[]');
            } catch (error) {
                hidden = [];
            }
            hidden.forEach(key => {
                const section = sections.find(item => item.head.dataset.section === key);
                if (!section) return;
                section.head.classList.add('collapsed');
                section.block.classList.add('collapsed');
                const icon = section.head.querySelector('.section-toggle-btn i');
                if (icon) icon.className = 'bi bi-eye-slash-fill';
            });
            if (typeof charts !== 'undefined') {
                window.setTimeout(() => Object.values(charts).forEach(chart => chart.resize()), 100);
            }
        }

        if (searchCount) searchCount.textContent = query ? `${matches} section${matches === 1 ? '' : 's'}` : '';
        if (emptyState) emptyState.hidden = !query || matches > 0;
    }

    search.addEventListener('input', filterSections);
    search.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            search.value = '';
            filterSections();
            search.blur();
        }
    });

    document.addEventListener('keydown', event => {
        const target = event.target;
        const isTyping = target instanceof HTMLElement &&
            (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));
        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && !isTyping) {
            event.preventDefault();
            search.focus();
        }
    });

    const clearButton = document.getElementById('clearDashboardSearch');
    if (clearButton) clearButton.addEventListener('click', () => {
        search.value = '';
        filterSections();
        search.focus();
    });

    const resetButton = document.getElementById('resetDashboardBtn');
    if (resetButton) resetButton.addEventListener('click', () => {
        search.value = '';
        filterSections();
        document.getElementById('showAllBtn')?.click();
    });

    const refreshButton = document.getElementById('refreshDashboardBtn');
    if (refreshButton) refreshButton.addEventListener('click', () => {
        refreshButton.disabled = true;
        refreshButton.classList.add('is-refreshing');
        window.location.reload();
    });

    filterSections();
})();

/* ============================================================
   SECTION HIDE / UNHIDE
   ============================================================ */
(function() {
    const STORAGE_KEY = 'wp_dashboard_hidden_sections_' + (dashboardData.userId || '0');

    function getHidden() {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'); }
        catch (e) { return []; }
    }
    function saveHidden(list) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(list)); } catch (e) {}
    }

    function updateBtnIcon(btn, isCollapsed) {
        const icon = btn.querySelector('i');
        if (!icon) return;
        icon.className = isCollapsed ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
        btn.title = isCollapsed ? 'Show section' : 'Hide section';
    }

    function resizeAllCharts() {
        Object.values(charts).forEach(c => { try { c.resize(); } catch (e) {} });
    }

    function applyState(sectionKey, collapsed) {
        const block = document.querySelector(`[data-section-block="${sectionKey}"]`);
        const head = document.querySelector(`[data-section="${sectionKey}"]`);
        const btn = head ? head.querySelector('.section-toggle-btn') : null;

        if (block) block.classList.toggle('collapsed', collapsed);
        if (head) head.classList.toggle('collapsed', collapsed);
        if (btn) updateBtnIcon(btn, collapsed);
    }

    function toggleSection(sectionKey) {
        const block = document.querySelector(`[data-section-block="${sectionKey}"]`);
        if (!block) return;

        const isNowCollapsed = !block.classList.contains('collapsed');
        applyState(sectionKey, isNowCollapsed);

        let hidden = getHidden();
        if (isNowCollapsed) {
            if (!hidden.includes(sectionKey)) hidden.push(sectionKey);
        } else {
            hidden = hidden.filter(k => k !== sectionKey);
        }
        saveHidden(hidden);

        if (!isNowCollapsed) setTimeout(resizeAllCharts, 400);
    }

    document.querySelectorAll('.section-toggle-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const head = this.closest('.section-head');
            const key = head ? head.dataset.section : null;
            if (key) toggleSection(key);
        });
    });

    document.querySelectorAll('.section-head[data-section]').forEach(head => {
        head.addEventListener('click', function(e) {
            if (e.target.closest('a, button')) return;
            toggleSection(this.dataset.section);
        });
    });

    getHidden().forEach(key => applyState(key, true));

    const showAllBtn = document.getElementById('showAllBtn');
    const hideAllBtn = document.getElementById('hideAllBtn');

    const allKeys = Array.from(document.querySelectorAll('[data-section-block]'))
        .map(el => el.dataset.sectionBlock);

    if (showAllBtn) {
        showAllBtn.addEventListener('click', function() {
            allKeys.forEach(k => applyState(k, false));
            saveHidden([]);
            setTimeout(resizeAllCharts, 400);
        });
    }

    if (hideAllBtn) {
        hideAllBtn.addEventListener('click', function() {
            allKeys.forEach(k => applyState(k, true));
            saveHidden(allKeys);
        });
    }
})();

/* ============================================================
   QUICK MENU TOGGLE
   ============================================================ */
(function() {
    const panel = document.querySelector('.hero-menu-panel');
    const toggle = panel ? panel.querySelector('.hero-menu-toggle') : null;
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!panel || !toggle) return;

    const applyPanelState = (open) => {
        panel.classList.toggle('collapsed', !open);
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        toggle.innerHTML = open ? '<i class="bi bi-x-lg"></i>' : '<i class="bi bi-list"></i>';
    };

    const setSidebarState = (open) => {
        if (sidebar) {
            sidebar.classList.toggle('show', open);
            sidebar.classList.toggle('mobile-open', open);
        }
        if (overlay) {
            overlay.classList.toggle('show', open);
        }
        if (document.body) {
            document.body.classList.toggle('sidebar-locked', open);
        }
        applyPanelState(open);
    };

    toggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const isOpen = !panel.classList.contains('collapsed');
        setSidebarState(!isOpen);
    });

    if (overlay) {
        overlay.addEventListener('click', function() {
            setSidebarState(false);
        });
    }

    const initialSidebarOpen = !!(sidebar && (sidebar.classList.contains('show') || sidebar.classList.contains('mobile-open')));
    applyPanelState(initialSidebarOpen);
})();

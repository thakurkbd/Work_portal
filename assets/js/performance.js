/**
 * Performance Optimization — Lazy loading, debounce, etc.
 */

(function() {
    'use strict';

    // ============================================================
    // LAZY LOAD IMAGES
    // ============================================================
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    imageObserver.unobserve(img);
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => imageObserver.observe(img));
    }

    // ============================================================
    // DEBOUNCE HELPER
    // ============================================================
    window.debounce = function(fn, delay = 300) {
        let timer;
        return function(...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    };

    // ============================================================
    // THROTTLE HELPER
    // ============================================================
    window.throttle = function(fn, limit = 200) {
        let waiting = false;
        return function(...args) {
            if (!waiting) {
                fn.apply(this, args);
                waiting = true;
                setTimeout(() => waiting = false, limit);
            }
        };
    };

    // ============================================================
    // AUTO-SAVE FORM DRAFTS
    // ============================================================
    document.querySelectorAll('form[data-autosave]').forEach(form => {
        const formId = form.dataset.autosave;
        const key = 'draft_' + formId;

        // Load draft
        try {
            const draft = JSON.parse(localStorage.getItem(key) || '{}');
            Object.keys(draft).forEach(name => {
                const field = form.querySelector(`[name="${name}"]`);
                if (field && !field.value) field.value = draft[name];
            });
        } catch (e) {}

        // Save draft on input
        const save = window.debounce(() => {
            const data = {};
            new FormData(form).forEach((v, k) => data[k] = v);
            localStorage.setItem(key, JSON.stringify(data));
        }, 1000);

        form.addEventListener('input', save);

        // Clear on submit
        form.addEventListener('submit', () => localStorage.removeItem(key));
    });

    // ============================================================
    // KEYBOARD SHORTCUTS
    // ============================================================
    document.addEventListener('keydown', (e) => {
        // Alt+D → Dashboard
        if (e.altKey && e.key === 'd') {
            e.preventDefault();
            window.location.href = '/work-portal/admin/dashboard.php';
        }
        // Alt+T → Tasks
        if (e.altKey && e.key === 't') {
            e.preventDefault();
            window.location.href = '/work-portal/admin/tasks.php';
        }
        // Alt+N → New Task
        if (e.altKey && e.key === 'n') {
            e.preventDefault();
            window.location.href = '/work-portal/admin/task-add.php';
        }
        // Alt+C → Chat
        if (e.altKey && e.key === 'c') {
            e.preventDefault();
            window.location.href = '/work-portal/admin/chat.php';
        }
        // Alt+A → Attendance
        if (e.altKey && e.key === 'a') {
            e.preventDefault();
            window.location.href = '/work-portal/admin/attendance.php';
        }
        // Escape → close modals
        if (e.key === 'Escape') {
            const modal = document.querySelector('.modal.show');
            if (modal && bootstrap.Modal.getInstance(modal)) {
                bootstrap.Modal.getInstance(modal).hide();
            }
        }
    });

    // ============================================================
    // SHOW KEYBOARD SHORTCUTS HINT (First visit only)
    // ============================================================
    if (!localStorage.getItem('wp_shortcuts_shown')) {
        setTimeout(() => {
            window.showToast(
                '💡 <strong>Tip:</strong> Press <kbd>Alt</kbd>+<kbd>D</kbd> for Dashboard, <kbd>Alt</kbd>+<kbd>T</kbd> for Tasks',
                'info'
            );
            localStorage.setItem('wp_shortcuts_shown', '1');
        }, 3000);
    }

    // ============================================================
    // PAGE LOAD PROGRESS BAR
    // ============================================================
    window.addEventListener('beforeunload', () => {
        const bar = document.createElement('div');
        bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;background:linear-gradient(90deg,#2563EB,#3b82f6);z-index:99999;transition:width 0.3s;';
        document.body.appendChild(bar);
        setTimeout(() => bar.style.width = '70%', 50);
    });

    // ============================================================
    // ONLINE/OFFLINE DETECTION
    // ============================================================
    window.addEventListener('offline', () => {
        window.showToast('⚠️ You are offline', 'warning');
    });
    window.addEventListener('online', () => {
        window.showToast('✅ Back online', 'success');
    });

})();
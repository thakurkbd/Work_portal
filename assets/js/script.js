/* ============================================================
   Work Portal — Modern JS
   ============================================================ */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initSidebarToggle();
        initAutoDismiss();
        initProgressAnimation();
        initConfirmActions();
        initOtpInput();
        initTooltips();
    });

    // -------- Sidebar Toggle --------
    function initSidebarToggle() {
        const toggle = document.getElementById('sidebarToggle') || document.querySelector('.hero-menu-toggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (!toggle || !sidebar) return;
        if (toggle.dataset.sidebarBound === '1') return;
        toggle.dataset.sidebarBound = '1';

        toggle.addEventListener('click', function () {
            const panel = toggle.closest('.hero-menu-panel');
            if (panel) {
                panel.classList.remove('collapsed');
                const icon = toggle.querySelector('i');
                if (icon) icon.className = 'bi bi-x-lg';
            }

            sidebar.classList.toggle('show');
            sidebar.classList.toggle('mobile-open');
            if (overlay) overlay.classList.toggle('show');
            document.body.classList.toggle('sidebar-locked', sidebar.classList.contains('show') || sidebar.classList.contains('mobile-open'));
        });

        if (overlay) {
            overlay.addEventListener('click', function () {
                sidebar.classList.remove('show');
                sidebar.classList.remove('mobile-open');
                overlay.classList.remove('show');
                document.body.classList.remove('sidebar-locked');
                const panel = toggle.closest('.hero-menu-panel');
                if (panel) {
                    panel.classList.add('collapsed');
                    const icon = toggle.querySelector('i');
                    if (icon) icon.className = 'bi bi-list';
                }
            });
        }
    }

    // -------- Auto Dismiss Alerts --------
    function initAutoDismiss() {
        document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
            setTimeout(function () {
                alert.style.transition = 'opacity 0.4s, transform 0.4s';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 400);
            }, 5000);
        });
    }

    // -------- Progress Bar Animation --------
    function initProgressAnimation() {
        const bars = document.querySelectorAll('.progress-fill');
        bars.forEach(bar => {
            const target = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => { bar.style.width = target; }, 150);
        });
    }

    // -------- Confirm Actions --------
    function initConfirmActions() {
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                if (!confirm(this.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        });
    }

    // -------- OTP Input Formatting --------
    function initOtpInput() {
        document.querySelectorAll('input[name="otp"]').forEach(function (input) {
            input.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
            });
        });
    }

    // -------- Bootstrap Tooltips --------
    function initTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
                new bootstrap.Tooltip(el);
            });
        }
    }

    // Global flash helper
    window.showToast = function (message, type) {
        type = type || 'info';
        const el = document.createElement('div');
        el.className = `alert alert-${type} alert-dismissible fade show`;
        el.style.position = 'fixed';
        el.style.top = '80px';
        el.style.right = '20px';
        el.style.zIndex = '9999';
        el.style.maxWidth = '360px';
        el.innerHTML = message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        document.body.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 4000);
    };
})();


/* ============================================================
   Work Portal — Global JS
   ============================================================ */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initSidebarToggle();
        initAutoDismiss();
        initProgressAnimation();
        initConfirmActions();
        initOtpInput();
        initTooltips();
        initGlobalSearch();
        initNotificationsPoll();
        initAiVoiceAssistant();
        initFormValidation();
    });

    function initSidebarToggle() {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!toggle || !sidebar) return;
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (overlay) overlay.classList.toggle('show');
        });
        if (overlay) overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    function initAutoDismiss() {
        document.querySelectorAll('.alert-dismissible').forEach(function (a) {
            setTimeout(function () {
                a.style.transition = 'opacity 0.4s, transform 0.4s';
                a.style.opacity = '0';
                a.style.transform = 'translateY(-10px)';
                setTimeout(() => a.remove(), 400);
            }, 5000);
        });
    }

    function initProgressAnimation() {
        document.querySelectorAll('.progress-fill').forEach(bar => {
            const target = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => { bar.style.width = target; }, 150);
        });
    }

    function initConfirmActions() {
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                if (!confirm(this.getAttribute('data-confirm'))) e.preventDefault();
            });
        });
    }

    function initOtpInput() {
        document.querySelectorAll('input[name="otp"]').forEach(function (input) {
            input.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 6);
            });
        });
    }

    function initTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
        }
    }

    function initFormValidation() {
        document.querySelectorAll('form[data-validate]').forEach(form => {
            form.addEventListener('submit', function (e) {
                let valid = true;
                form.querySelectorAll('[required]').forEach(f => {
                    if (!f.value.trim()) { f.classList.add('is-invalid'); valid = false; }
                    else f.classList.remove('is-invalid');
                });
                if (!valid) e.preventDefault();
            });
        });
    }

    // ============================================================
    // GLOBAL SEARCH
    // ============================================================
    function initGlobalSearch() {
        const input = document.getElementById('globalSearch');
        const results = document.getElementById('searchResults');
        if (!input || !results) return;

        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            const q = this.value.trim();
            if (q.length < 2) { results.style.display = 'none'; return; }

            timeout = setTimeout(() => {
                fetch('/work-portal/admin/api/global-search.php?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    if (!data.results || data.results.length === 0) {
                        results.innerHTML = '<div class="p-3 text-muted text-center small">No results found</div>';
                    } else {
                        results.innerHTML = data.results.map(r => `
                            <a href="${r.url}" class="dropdown-item d-flex align-items-center gap-2 py-2">
                                <i class="bi bi-${r.icon} text-primary"></i>
                                <div>
                                    <div style="font-weight:600;font-size:13px;">${r.title}</div>
                                    <small class="text-muted">${r.subtitle}</small>
                                </div>
                            </a>
                        `).join('');
                    }
                    results.style.display = 'block';
                });
            }, 300);
        });

        document.addEventListener('click', e => {
            if (!input.contains(e.target) && !results.contains(e.target)) {
                results.style.display = 'none';
            }
        });
    }

    // ============================================================
    // AI VOICE ASSISTANT
    // ============================================================
    function initAiVoiceAssistant() {
        const toggle = document.getElementById('aiVoiceAssistantToggle');
        if (!toggle) return;

        const key = 'workportal_ai_voice_on';
        const state = {
            enabled: localStorage.getItem(key) === '1',
            lastCount: getNotificationCountFromDom()
        };

        const setState = (enabled) => {
            state.enabled = enabled;
            toggle.classList.toggle('active', enabled);
            toggle.setAttribute('aria-pressed', String(enabled));
            localStorage.setItem(key, enabled ? '1' : '0');
            const icon = toggle.querySelector('i');
            if (icon) icon.className = enabled ? 'bi bi-mic-fill' : 'bi bi-mic';
            if (!enabled && 'speechSynthesis' in window) speechSynthesis.cancel();
        };

        const speakHindi = (text) => {
            if (!state.enabled || !('speechSynthesis' in window)) return;
            const msg = new SpeechSynthesisUtterance(text);
            msg.lang = 'hi-IN';
            msg.rate = 1;
            msg.pitch = 1.1;
            speechSynthesis.cancel();
            speechSynthesis.speak(msg);
        };

        const notifyDesktop = (title, body) => {
            if (!('Notification' in window)) return;
            if (Notification.permission === 'granted') {
                new Notification(title, { body: body, icon: '/work-portal/favicon.ico' });
            } else if (Notification.permission === 'default') {
                Notification.requestPermission().catch(() => {});
            }
        };

        const maybeSpeakOnNewNotification = (count, latestText) => {
            if (!state.enabled) return;
            if (count > state.lastCount && count > 0) {
                const text = latestText ? latestText : 'नया नोटिफिकेशन आया है';
                speakHindi('नया नोटिफिकेशन आया है। ' + text);
                notifyDesktop('नया नोटिफिकेशन', text);
            }
            state.lastCount = count;
        };

        toggle.addEventListener('click', () => {
            const next = !state.enabled;
            setState(next);
            if (next) {
                speakHindi('एआई सहायक चालू है। नया नोटिफिकेशन आने पर मैं हिंदी में सूचित करूंगा।');
            }
        });

        setState(state.enabled);
        window.aiVoiceAssistant = {
            enabled: () => state.enabled,
            speak: speakHindi,
            check: maybeSpeakOnNewNotification
        };
    }

    function getNotificationCountFromDom() {
        const badge = document.querySelector('.notification-badge');
        if (!badge) return 0;
        const value = Number((badge.textContent || '').replace(/[^\d]/g, ''));
        return Number.isFinite(value) ? value : 0;
    }

    // ============================================================
    // NOTIFICATIONS POLLING (every 30s)
    // ============================================================
    function initNotificationsPoll() {
        const bellBtn = document.getElementById('bellBtn');
        if (!bellBtn) return;

        const syncBadge = (count) => {
            let badge = document.getElementById('notifBadge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.id = 'notifBadge';
                    badge.className = 'notification-badge';
                    bellBtn.appendChild(badge);
                }
                badge.textContent = count > 9 ? '9+' : count;
            } else if (badge) {
                badge.remove();
            }
        };

        const lastState = { count: getNotificationCountFromDom() };

        const poll = () => {
            fetch('/work-portal/admin/api/notifications.php?count_only=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(response => response.json())
                .then(data => {
                    const count = Number(data.count || 0);
                    const latestText = data.latest_message || data.latest_title || data.message || 'नया नोटिफिकेशन आया है';
                    syncBadge(count);

                    if (typeof window.aiVoiceAssistant?.check === 'function') {
                        window.aiVoiceAssistant.check(count, latestText);
                    } else if (count > lastState.count && count > 0) {
                        const msg = new SpeechSynthesisUtterance('नया नोटिफिकेशन आया है। ' + latestText);
                        msg.lang = 'hi-IN';
                        speechSynthesis?.cancel();
                        speechSynthesis?.speak(msg);
                    }

                    lastState.count = count;
                })
                .catch(() => {
                    // fail silently; UI still works without live polling
                });
        };

        poll();
        setInterval(poll, 30000);
    }

    // ============================================================
    // GLOBAL HELPERS
    // ============================================================
    window.showToast = function (message, type) {
        type = type || 'info';
        const el = document.createElement('div');
        el.className = `alert alert-${type} alert-dismissible fade show`;
        el.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;max-width:360px;box-shadow:0 10px 30px rgba(0,0,0,0.15);';
        el.innerHTML = message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        document.body.appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.4s, transform 0.4s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(30px)';
            setTimeout(() => el.remove(), 400);
        }, 4000);
    };

    window.markRead = function(id, e) {
        fetch('/work-portal/admin/api/notification-read.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id
        });
    };

    window.markAllRead = function(e) {
        e.preventDefault();
        fetch('/work-portal/admin/api/notification-read.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'all=1'
        }).then(() => location.reload());
    };

})();
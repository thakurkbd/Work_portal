
(function() {
    'use strict';

    /* TOASTS */
    function showToast(msg, type = 'info') {
        const icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill', warning: 'bi-exclamation-circle-fill' };
        const el = document.createElement('div');
        el.className = 'sy-toast ' + type;
        el.innerHTML = `<i class="bi ${icons[type]}"></i><div>${msg}</div>`;
        document.getElementById('toasts').appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.3s, transform 0.3s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(100%)';
            setTimeout(() => el.remove(), 300);
        }, 3200);
    }

    /* SCORE RING */
    const ring = document.getElementById('scoreRing');
    const num = document.getElementById('scoreNum');
    if (ring && num) {
        const target = parseInt(ring.dataset.score, 10) || 0;
        const circumference = 2 * Math.PI * 45;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            ring.style.strokeDashoffset = circumference * (1 - target / 100);
            num.textContent = target;
        } else {
            setTimeout(() => { ring.style.strokeDashoffset = circumference * (1 - target / 100); }, 300);
            const start = performance.now();
            (function tick(now) {
                const p = Math.min((now - start) / 1500, 1);
                const eased = 1 - Math.pow(1 - p, 3);
                num.textContent = Math.round(target * eased);
                if (p < 1) requestAnimationFrame(tick);
                else num.textContent = target;
            })(performance.now());
        }
    }

    /* DETAIL MODAL */
    let currentDetail = {};
    window.openDetail = function(el) {
        const data = el.dataset;
        currentDetail = { name: data.name, value: data.value, status: data.status, detail: data.detail };
        document.getElementById('mName').textContent = data.name;
        document.getElementById('mValue').textContent = data.value;
        document.getElementById('mDetail').textContent = data.detail || 'No additional details.';
        document.getElementById('mIcon').className = 'bi ' + (data.icon || 'bi-info-circle');

        const styles = {
            'OK':      { color: '#10b981', bg: 'rgba(16,185,129,0.12)' },
            'Warning': { color: '#f59e0b', bg: 'rgba(245,158,11,0.15)' },
            'Error':   { color: '#dc2626', bg: 'rgba(220,38,38,0.12)' },
            'Info':    { color: '#2563eb', bg: 'rgba(37,99,235,0.12)' }
        };
        const s = styles[data.status] || styles['Info'];
        const statusEl = document.getElementById('mStatus');
        const iconWrap = document.getElementById('mIconWrap');
        statusEl.textContent = data.status;
        statusEl.style.color = s.color;
        iconWrap.style.background = s.bg;
        iconWrap.style.color = s.color;

        document.getElementById('detailModal').classList.add('open');
        document.body.style.overflow = 'hidden';
    };
    window.closeDetail = function(e) {
        if (e && e.target !== document.getElementById('detailModal')) return;
        document.getElementById('detailModal').classList.remove('open');
        document.body.style.overflow = '';
    };
    window.copyDetail = function() {
        const text = `${currentDetail.name}: ${currentDetail.value}\nStatus: ${currentDetail.status}\nDetails: ${currentDetail.detail}`;
        copyText(text).then(() => showToast('Details copied', 'success'));
    };

    /* COPY REPORT */
    window.copyReport = function() {
        const lines = [];
        lines.push('═══════════════════════════════════════');
        lines.push('  SYSTEM STATUS REPORT');
        lines.push('  Generated: ' + new Date().toLocaleString());
        lines.push('═══════════════════════════════════════\n');
        document.querySelectorAll('.sy-category').forEach(cat => {
            const name = cat.querySelector('.sy-category-info h3')?.textContent || '';
            lines.push('▶ ' + name.toUpperCase());
            lines.push('─────────────────────────────────────');
            cat.querySelectorAll('.sy-check').forEach(c => {
                const icon = c.dataset.status === 'OK' ? '✓' : (c.dataset.status === 'Warning' ? '⚠' : '✗');
                lines.push(`  ${icon} ${c.dataset.name}: ${c.dataset.value}`);
            });
            lines.push('');
        });
        copyText(lines.join('\n')).then(() => showToast('Report copied!', 'success'))
            .catch(() => showToast('Copy failed', 'error'));
    };

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
        return new Promise((resolve, reject) => {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); resolve(); } catch (e) { reject(e); }
            document.body.removeChild(ta);
        });
    }

    /* LIVE REFRESH */
    let liveTimer = null;
    const liveToggle = document.getElementById('liveToggle');
    const liveLabel = document.getElementById('liveLabel');
    const intervalSelect = document.getElementById('refreshInterval');

    window.toggleLive = function() {
        if (liveTimer) {
            clearInterval(liveTimer);
            liveTimer = null;
            liveToggle.classList.remove('live');
            liveLabel.textContent = 'Start Live';
            showToast('Live monitoring stopped', 'info');
        } else {
            const seconds = parseInt(intervalSelect.value, 10) || 30;
            if (seconds === 0) {
                showToast('Select an interval first', 'warning');
                return;
            }
            liveTimer = setInterval(() => location.reload(), seconds * 1000);
            liveToggle.classList.add('live');
            liveLabel.textContent = 'Stop Live';
            showToast(`Live monitoring started (every ${seconds}s)`, 'success');
        }
    };

    intervalSelect?.addEventListener('change', function() {
        if (liveTimer) {
            clearInterval(liveTimer);
            const seconds = parseInt(this.value, 10);
            if (seconds > 0) {
                liveTimer = setInterval(() => location.reload(), seconds * 1000);
                showToast(`Interval updated to ${seconds}s`, 'info');
            } else {
                liveTimer = null;
                liveToggle.classList.remove('live');
                liveLabel.textContent = 'Start Live';
            }
        }
    });

    // Save preference
    try {
        const saved = localStorage.getItem('sysstatus_interval');
        if (saved && intervalSelect) intervalSelect.value = saved;
        intervalSelect?.addEventListener('change', () => {
            try { localStorage.setItem('sysstatus_interval', intervalSelect.value); } catch(e) {}
        });
    } catch(e) {}

    /* KEYBOARD */
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDetail();
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); copyReport(); }
    });

})();

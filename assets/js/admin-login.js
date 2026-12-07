(function () {
    'use strict';

    const root = document.documentElement;
    try {
        root.setAttribute('data-theme', localStorage.getItem('login_theme') || 'light');
    } catch (error) {
        root.setAttribute('data-theme', 'light');
    }
    if (root.dataset.accent) root.style.setProperty('--login-accent', root.dataset.accent);

    document.addEventListener('DOMContentLoaded', function () {
(function() {
    'use strict';

    /* ============================================================
       THEME
       ============================================================ */
    document.getElementById('themeToggle')?.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme');
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('login_theme', next); } catch(e) {}
    });

    /* ============================================================
       CURSOR GLOW (brand panel)
       ============================================================ */
    const brandPanel = document.getElementById('brandPanel');
    const cursorGlow = document.getElementById('cursorGlow');
    if (brandPanel && cursorGlow && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        let raf = null;
        brandPanel.addEventListener('mouseenter', () => cursorGlow.style.opacity = '1');
        brandPanel.addEventListener('mouseleave', () => cursorGlow.style.opacity = '0');
        brandPanel.addEventListener('mousemove', (e) => {
            if (raf) return;
            raf = requestAnimationFrame(() => {
                const rect = brandPanel.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                cursorGlow.style.left = x + 'px';
                cursorGlow.style.top  = y + 'px';
                raf = null;
            });
        });
    }

    /* ============================================================
       FORM LOGIC
       ============================================================ */
    const form       = document.getElementById('loginForm');
    const submitBtn  = document.getElementById('submitBtn');
    const pwdInput   = document.getElementById('password');
    const emailInput = document.getElementById('email');
    const toggleBtn  = document.getElementById('togglePwd');
    const toggleIcon = document.getElementById('toggleIcon');
    const capsHint   = document.getElementById('capsHint');

    // Show/hide password
    toggleBtn?.addEventListener('click', () => {
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        toggleIcon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
        pwdInput.focus();
    });

    // Caps lock warning
    function handleCaps(e) {
        if (typeof e.getModifierState === 'function') {
            const on = e.getModifierState('CapsLock');
            capsHint.classList.toggle('show', on && document.activeElement === pwdInput);
        }
    }
    pwdInput?.addEventListener('keydown', handleCaps);
    pwdInput?.addEventListener('keyup', handleCaps);
    pwdInput?.addEventListener('blur', () => capsHint.classList.remove('show'));

    // Clear error state on input
    document.querySelectorAll('.field-wrap').forEach(w => {
        w.querySelector('input')?.addEventListener('input', () => w.classList.remove('error'));
    });

    // Submit validation + loading
    form?.addEventListener('submit', (e) => {
        let valid = true;
        const validateEmail = v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);

        if (!emailInput.value.trim() || !validateEmail(emailInput.value.trim())) {
            e.preventDefault();
            emailInput.closest('.field-wrap').classList.add('error');
            emailInput.focus();
            valid = false;
        }
        if (!pwdInput.value) {
            e.preventDefault();
            pwdInput.closest('.field-wrap').classList.add('error');
            pwdInput.focus();
            valid = false;
        }
        if (!valid) return;

        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        setTimeout(() => {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }, 10000);
    });

    // Enter on email → focus password
    emailInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            pwdInput.focus();
        }
    });

    // Autofocus
    window.addEventListener('load', () => {
        if (!emailInput.value) emailInput.focus();
    });

})();
    });
})();
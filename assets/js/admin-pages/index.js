
(function() {
    const form     = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    const pwdInput = document.getElementById('password');
    const emailInput = document.getElementById('email');
    const toggleBtn = document.getElementById('togglePwd');
    const toggleIcon = document.getElementById('toggleIcon');
    const capsHint = document.getElementById('capsHint');

    // Show/hide password
    toggleBtn.addEventListener('click', () => {
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        toggleIcon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
        toggleBtn.title = isPwd ? 'Hide password' : 'Show password';
        pwdInput.focus();
    });

    // Caps Lock detection
    function checkCaps(e) {
        if (typeof e.getModifierState === 'function') {
            const on = e.getModifierState('CapsLock');
            capsHint.classList.toggle('show', on && document.activeElement === pwdInput);
        }
    }
    pwdInput.addEventListener('keydown', checkCaps);
    pwdInput.addEventListener('keyup', checkCaps);
    pwdInput.addEventListener('blur', () => capsHint.classList.remove('show'));

    // Clear error highlight on input
    document.querySelectorAll('.field-wrap').forEach(w => {
        w.querySelector('input')?.addEventListener('input', () => w.classList.remove('error'));
    });

    // Submit loading state
    form.addEventListener('submit', (e) => {
        // Basic client validation
        if (!emailInput.value.trim() || !emailInput.checkValidity()) {
            e.preventDefault();
            emailInput.closest('.field-wrap').classList.add('error');
            emailInput.focus();
            return;
        }
        if (!pwdInput.value) {
            e.preventDefault();
            pwdInput.closest('.field-wrap').classList.add('error');
            pwdInput.focus();
            return;
        }
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        // Re-enable after 8s as safety net
        setTimeout(() => {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }, 8000);
    });

    // Enter key on email → focus password
    emailInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            pwdInput.focus();
        }
    });
})();

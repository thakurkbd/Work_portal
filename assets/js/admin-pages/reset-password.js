
function togglePwd(inputId, iconId) {
    const p = document.getElementById(inputId);
    const i = document.getElementById(iconId);
    if (p.type === 'password') {
        p.type = 'text';
        i.className = 'bi bi-eye-slash-fill';
    } else {
        p.type = 'password';
        i.className = 'bi bi-eye-fill';
    }
}

function checkStrength(pwd) {
    const bar = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');
    
    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[a-z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;

    bar.style.width = '0';
    text.textContent = '';
    text.style.color = '';

    if (pwd.length === 0) return;

    if (score <= 2) {
        bar.style.width = '33%';
        bar.style.background = 'linear-gradient(90deg, #dc2626, #ef4444)';
        text.textContent = 'Weak password';
        text.style.color = '#dc2626';
    } else if (score === 3) {
        bar.style.width = '66%';
        bar.style.background = 'linear-gradient(90deg, #f59e0b, #fbbf24)';
        text.textContent = 'Medium password';
        text.style.color = '#f59e0b';
    } else if (score === 4) {
        bar.style.width = '85%';
        bar.style.background = 'linear-gradient(90deg, #10b981, #34d399)';
        text.textContent = 'Good password';
        text.style.color = '#059669';
    } else {
        bar.style.width = '100%';
        bar.style.background = 'linear-gradient(90deg, #059669, #10b981)';
        text.textContent = 'Strong password ✓';
        text.style.color = '#059669';
    }
    
    checkMatch();
}

function checkMatch() {
    const pwd = document.getElementById('password').value;
    const confirm = document.getElementById('confirmPwd').value;
    const text = document.getElementById('matchText');
    
    if (confirm.length === 0) {
        text.textContent = '';
        return;
    }
    
    if (pwd === confirm) {
        text.textContent = '✓ Passwords match';
        text.style.color = '#059669';
    } else {
        text.textContent = '✗ Passwords do not match';
        text.style.color = '#dc2626';
    }
}

// Loading state on submit
document.getElementById('resetForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Resetting password...';
});

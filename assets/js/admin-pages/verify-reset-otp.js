
// Auto-format OTP input — only digits, max 6
const otpInput = document.querySelector('.otp-input');
otpInput.addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 6);
});

// Paste support
otpInput.addEventListener('paste', function(e) {
    e.preventDefault();
    const pasted = (e.clipboardData || window.clipboardData).getData('text');
    this.value = pasted.replace(/\D/g, '').slice(0, 6);
});

// Auto-submit when 6 digits entered (optional — uncomment to enable)
// otpInput.addEventListener('input', function() {
//     if (this.value.length === 6) {
//         document.getElementById('otpForm').submit();
//     }
// });

// Loading state
document.getElementById('otpForm').addEventListener('submit', function() {
    const btn = document.getElementById('verifyBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Verifying...';
});

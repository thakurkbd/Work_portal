<?php
// Job Alert Subscription Widget
// Usage: include 'includes/job-alert-widget.php';
// Optional: $widgetStyle = 'card' | 'inline'
if (!isset($widgetStyle)) $widgetStyle = 'card';

// Get departments for filter
try {
    $deptList = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $deptList = [];
}
?>

<div class="job-alert-widget" id="jobAlertWidget">
    <div class="jaw-inner">
        <div class="jaw-icon-wrap">
            <i class="bi bi-bell-fill"></i>
        </div>

        <div class="jaw-content">
            <h3 class="jaw-title">Never Miss a Job Opportunity</h3>
            <p class="jaw-subtitle">
                Subscribe to receive instant email alerts when new jobs match your interests.
            </p>

            <form id="jobAlertForm" class="jaw-form">
                <div class="jaw-fields">
                    <div class="jaw-field">
                        <i class="bi bi-envelope-fill"></i>
                        <input type="email" name="email" placeholder="Your email address" required>
                    </div>
                    <div class="jaw-field">
                        <i class="bi bi-person-fill"></i>
                        <input type="text" name="name" placeholder="Your name (optional)">
                    </div>
                    <div class="jaw-field">
                        <i class="bi bi-building"></i>
                        <select name="department_id">
                            <option value="">Any Department</option>
                            <?php foreach ($deptList as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="jaw-field">
                        <i class="bi bi-geo-alt-fill"></i>
                        <input type="text" name="location" placeholder="Preferred location">
                    </div>
                    <div class="jaw-field">
                        <i class="bi bi-search"></i>
                        <input type="text" name="keywords" placeholder="Keywords (e.g. PHP, Designer)">
                    </div>
                    <div class="jaw-field">
                        <i class="bi bi-clock-fill"></i>
                        <select name="frequency">
                            <option value="instant">Instant</option>
                            <option value="daily" selected>Daily Digest</option>
                            <option value="weekly">Weekly Digest</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="jaw-submit" id="jawSubmitBtn">
                    <i class="bi bi-send-fill"></i>
                    <span class="jaw-btn-text">Subscribe to Job Alerts</span>
                </button>
            </form>

            <div class="jaw-message" id="jawMessage"></div>
        </div>
    </div>
</div>

<style>
.job-alert-widget {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 50%, #8b5cf6 100%);
    border-radius: 24px;
    padding: 40px;
    color: #fff;
    position: relative;
    overflow: hidden;
    margin: 40px 0;
}
.job-alert-widget::before {
    content: '';
    position: absolute;
    top: -50%; right: -20%;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(255,255,255,0.1), transparent 60%);
    border-radius: 50%;
    pointer-events: none;
}
.job-alert-widget::after {
    content: '';
    position: absolute;
    bottom: -60%; left: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(139,92,246,0.3), transparent 60%);
    border-radius: 50%;
    pointer-events: none;
}
.jaw-inner {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 30px;
    align-items: center;
}
.jaw-icon-wrap {
    width: 80px;
    height: 80px;
    border-radius: 20px;
    background: rgba(255,255,255,0.15);
    border: 2px solid rgba(255,255,255,0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    backdrop-filter: blur(10px);
    animation: bellPulse 2s infinite;
}
@keyframes bellPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.08); }
}
.jaw-title {
    font-size: 24px;
    font-weight: 800;
    color: #fff;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
}
.jaw-subtitle {
    font-size: 14.5px;
    opacity: 0.9;
    margin-bottom: 20px;
}

.jaw-form { }
.jaw-fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.jaw-field {
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 12px;
    padding: 0 14px;
    height: 48px;
    backdrop-filter: blur(10px);
    transition: all 0.2s;
}
.jaw-field:focus-within {
    background: rgba(255,255,255,0.2);
    border-color: rgba(255,255,255,0.5);
}
.jaw-field i {
    color: rgba(255,255,255,0.7);
    font-size: 15px;
    flex-shrink: 0;
}
.jaw-field input,
.jaw-field select {
    flex: 1;
    background: transparent;
    border: none;
    outline: none;
    color: #fff;
    font-size: 13.5px;
    font-weight: 500;
    width: 100%;
}
.jaw-field input::placeholder { color: rgba(255,255,255,0.6); }
.jaw-field select option { color: #1e293b; background: #fff; }

.jaw-submit {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 32px;
    background: #fff;
    color: #1B365D;
    border: none;
    border-radius: 12px;
    font-size: 14.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
.jaw-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.25);
}
.jaw-submit:disabled {
    opacity: 0.7;
    cursor: wait;
    transform: none;
}

.jaw-message {
    margin-top: 16px;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 600;
    display: none;
}
.jaw-message.success {
    background: rgba(16,185,129,0.2);
    border: 1px solid rgba(16,185,129,0.4);
    color: #d1fae5;
    display: block;
}
.jaw-message.error {
    background: rgba(239,68,68,0.2);
    border: 1px solid rgba(239,68,68,0.4);
    color: #fecaca;
    display: block;
}

@media (max-width: 768px) {
    .job-alert-widget { padding: 28px 22px; }
    .jaw-inner { grid-template-columns: 1fr; gap: 20px; text-align: center; }
    .jaw-icon-wrap { margin: 0 auto; }
    .jaw-title { font-size: 20px; }
    .jaw-submit { width: 100%; justify-content: center; }
}
</style>

<script>
document.getElementById('jobAlertForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('jawSubmitBtn');
    const btnText = btn.querySelector('.jaw-btn-text');
    const msg = document.getElementById('jawMessage');
    const originalText = btnText.textContent;

    btn.disabled = true;
    btnText.textContent = 'Subscribing...';
    msg.className = 'jaw-message';
    msg.style.display = 'none';

    try {
        const formData = new FormData(this);
        const res = await fetch('/work-portal/public/api/job-alert-subscribe.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        msg.className = 'jaw-message ' + (data.success ? 'success' : 'error');
        msg.innerHTML = '<i class="bi bi-' + (data.success ? 'check-circle-fill' : 'exclamation-triangle-fill') + '"></i> ' + data.message;

        if (data.success) {
            this.reset();
        }
    } catch (e) {
        msg.className = 'jaw-message error';
        msg.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Network error. Please try again.';
    } finally {
        btn.disabled = false;
        btnText.textContent = originalText;
    }
});
</script>
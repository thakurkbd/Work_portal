<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Under Maintenance — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    padding: 20px;
}
.container {
    max-width: 600px;
    text-align: center;
    animation: fadeIn 0.6s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.icon-wrap {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}
.icon-wrap i { font-size: 60px; color: #fff; }
h1 { font-size: 36px; font-weight: 800; margin-bottom: 16px; }
p { font-size: 16px; opacity: 0.9; line-height: 1.6; margin-bottom: 24px; }
.message-box {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 24px;
    font-size: 14px;
}
.progress-bar {
    height: 6px;
    background: rgba(255,255,255,0.15);
    border-radius: 20px;
    overflow: hidden;
    margin: 30px 0;
}
.progress-fill {
    height: 100%;
    width: 65%;
    background: linear-gradient(90deg, #fff, #60a5fa);
    border-radius: 20px;
    animation: loading 3s infinite;
}
@keyframes loading {
    0% { width: 15%; }
    50% { width: 85%; }
    100% { width: 15%; }
}
.contact {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.15);
    padding: 10px 20px;
    border-radius: 30px;
    font-size: 13px;
    margin-top: 20px;
}
.time-hint {
    font-size: 12px;
    opacity: 0.7;
    margin-top: 30px;
    letter-spacing: 0.5px;
}
</style>
</head>
<body>
<div class="container">
    <div class="icon-wrap">
        <i class="bi bi-gear-wide-connected"></i>
    </div>

    <h1>We'll Be Right Back</h1>
    <p>Our team is performing scheduled maintenance to make your experience even better.</p>

    <div class="message-box">
        <i class="bi bi-info-circle"></i>
        <?php echo htmlspecialchars($maintenanceMessage ?? 'We are upgrading our systems. Please check back soon.'); ?>
    </div>

    <div class="progress-bar">
        <div class="progress-fill"></div>
    </div>

    <div class="contact">
        <i class="bi bi-envelope-fill"></i>
        Need urgent help? Contact: <strong>admin@workportal.local</strong>
    </div>

    <div class="time-hint">
        <i class="bi bi-clock"></i> <?= date('l, d F Y • h:i A') ?>
    </div>
</div>
</body>
</html>
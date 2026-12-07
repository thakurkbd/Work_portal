<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>You're Offline — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    padding: 20px;
}
.container { max-width: 500px; text-align: center; }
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
.icon-wrap i { font-size: 60px; }
h1 { font-size: 32px; font-weight: 800; margin-bottom: 12px; }
p { font-size: 15px; opacity: 0.9; line-height: 1.7; margin-bottom: 30px; }
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(239,68,68,0.2);
    border: 1px solid rgba(239,68,68,0.4);
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 30px;
}
.status-dot {
    width: 8px;
    height: 8px;
    background: #ef4444;
    border-radius: 50%;
    animation: blink 1s infinite;
}
@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}
.btn-retry {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 28px;
    background: #fff;
    color: #1B365D;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.btn-retry:hover { transform: translateY(-2px); box-shadow: 0 15px 40px rgba(0,0,0,0.3); color: #1B365D; }
.tips {
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid rgba(255,255,255,0.1);
    font-size: 13px;
    opacity: 0.8;
}
.tips ul { list-style: none; }
.tips li { padding: 6px 0; }
.tips li i { margin-right: 8px; }
</style>
</head>
<body>
<div class="container">
    <div class="icon-wrap">
        <i class="bi bi-wifi-off"></i>
    </div>
    <div class="status-badge">
        <span class="status-dot"></span> No Internet Connection
    </div>
    <h1>You're Offline</h1>
    <p>It looks like you've lost your internet connection. Some content may still be available from cache.</p>

    <button onclick="location.reload()" class="btn-retry">
        <i class="bi bi-arrow-clockwise"></i> Try Again
    </button>

    <div class="tips">
        <p style="margin-bottom: 12px; font-weight: 600;">Troubleshooting:</p>
        <ul>
            <li><i class="bi bi-check2"></i> Check your Wi-Fi or mobile data</li>
            <li><i class="bi bi-check2"></i> Move to an area with better signal</li>
            <li><i class="bi bi-check2"></i> Try disabling VPN or proxy</li>
        </ul>
    </div>
</div>
</body>
</html>
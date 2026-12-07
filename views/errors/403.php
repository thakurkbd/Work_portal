<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>403 — Access Denied</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    padding: 20px;
}
.container { max-width: 550px; text-align: center; animation: fadeIn 0.5s ease; }
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.icon-wrap {
    width: 120px; height: 120px; border-radius: 50%;
    background: rgba(255,255,255,0.12);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 30px;
}
.icon-wrap i { font-size: 60px; color: #fff; }
h1 { font-size: 72px; font-weight: 800; line-height: 1; opacity: 0.4; margin-bottom: 10px; }
h2 { font-size: 28px; font-weight: 700; margin-bottom: 14px; }
p { font-size: 15px; opacity: 0.9; line-height: 1.6; margin-bottom: 30px; }
.actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
.btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px; border-radius: 10px;
    font-weight: 600; font-size: 14px;
    text-decoration: none; transition: all 0.2s;
    border: none; cursor: pointer;
}
.btn-white { background: #fff; color: #7f1d1d; }
.btn-white:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); color: #7f1d1d; }
.btn-outline { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.3); }
.btn-outline:hover { background: rgba(255,255,255,0.2); color: #fff; }
.contact { margin-top: 40px; font-size: 13px; opacity: 0.75; }
</style>
</head>
<body>
<div class="container">
    <div class="icon-wrap">
        <i class="bi bi-shield-lock-fill"></i>
    </div>
    <h1>403</h1>
    <h2>Access Denied</h2>
    <p>
        You don't have permission to access this page.<br>
        This area is restricted to authorized personnel only.
    </p>

    <div class="actions">
        <a href="/work-portal/admin/dashboard.php" class="btn btn-white">
            <i class="bi bi-house-door-fill"></i> Back to Dashboard
        </a>
        <button onclick="history.back()" class="btn btn-outline">
            <i class="bi bi-arrow-left"></i> Go Back
        </button>
    </div>

    <div class="contact">
        <i class="bi bi-info-circle"></i> If you believe this is an error, contact your administrator.
    </div>
</div>
</body>
</html>
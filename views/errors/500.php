<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>500 — Server Error</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; color: #fff; }
.error-container { text-align: center; padding: 40px; }
.error-code { font-size: 120px; font-weight: 800; line-height: 1; opacity: 0.3; }
.error-icon { font-size: 80px; opacity: 0.9; }
</style>
</head>
<body>
<div class="error-container">
    <i class="bi bi-exclamation-triangle error-icon"></i>
    <div class="error-code">500</div>
    <h1 class="mb-3">Something Went Wrong</h1>
    <p class="mb-4" style="opacity:0.85;">We're experiencing technical difficulties. Please try again.</p>
    <a href="/work-portal/admin/dashboard.php" class="btn btn-lg" style="background:#fff;color:#991b1b;font-weight:600;">
        <i class="bi bi-house-door"></i> Go to Dashboard
    </a>
</div>
</body>
</html>
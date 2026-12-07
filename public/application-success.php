<?php
require_once __DIR__ . '/../config/database.php';

$data = $_SESSION['app_success'] ?? null;
if (!$data) { header('Location: careers.php'); exit; }
unset($_SESSION['app_success']);

$pageTitle = 'Application Submitted';
$activePage = '';
include __DIR__ . '/includes/header.php';
?>

<section style="padding: 60px 20px; background: linear-gradient(135deg, #f0f4ff 0%, #ffffff 100%); min-height: 70vh; display: flex; align-items: center;">
    <div class="container">
        <div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 24px; padding: 60px 40px; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.1);">
            <div style="width: 100px; height: 100px; margin: 0 auto 24px; border-radius: 50%; background: linear-gradient(135deg, #d1fae5, #a7f3d0); display: flex; align-items: center; justify-content: center; font-size: 50px; color: #059669;">
                <i class="bi bi-check-lg"></i>
            </div>

            <h1 style="font-size: 32px; font-weight: 800; color: var(--navy); margin-bottom: 12px;">Application Submitted! 🎉</h1>
            <p style="font-size: 15px; color: #64748b; line-height: 1.7; margin-bottom: 32px;">
                Thank you <strong><?= htmlspecialchars($data['name']) ?></strong> for applying for
                <strong><?= htmlspecialchars($data['job']) ?></strong>.
            </p>

            <div style="background: linear-gradient(135deg, #f0f4ff, #e0e7ff); border: 2px dashed #2563EB; border-radius: 14px; padding: 20px; margin-bottom: 32px;">
                <div style="font-size: 12px; font-weight: 600; color: #1e40af; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">Your Application Code</div>
                <div style="font-size: 32px; font-weight: 900; color: #1e40af; letter-spacing: 3px; font-family: 'Courier New', monospace;"><?= htmlspecialchars($data['code']) ?></div>
            </div>

            <div style="text-align: left; background: #f8fafc; border-radius: 14px; padding: 20px; margin-bottom: 32px;">
                <div style="padding: 10px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; display: flex; justify-content: space-between;">
                    <span style="color: #64748b;">Name</span>
                    <span style="font-weight: 600;"><?= htmlspecialchars($data['name']) ?></span>
                </div>
                <div style="padding: 10px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; display: flex; justify-content: space-between;">
                    <span style="color: #64748b;">Email</span>
                    <span style="font-weight: 600;"><?= htmlspecialchars($data['email']) ?></span>
                </div>
                <div style="padding: 10px 0; font-size: 14px; display: flex; justify-content: space-between;">
                    <span style="color: #64748b;">Position</span>
                    <span style="font-weight: 600;"><?= htmlspecialchars($data['job']) ?></span>
                </div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <a href="track-application.php?code=<?= urlencode($data['code']) ?>" class="btn-hero-primary">
                    <i class="bi bi-search"></i> Track Application
                </a>
                <a href="careers.php" class="btn-hero-secondary">
                    <i class="bi bi-briefcase"></i> Browse More Jobs
                </a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
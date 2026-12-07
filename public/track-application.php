<?php
require_once __DIR__ . '/../config/database.php';

$code = trim($_GET['code'] ?? $_POST['code'] ?? '');
$application = null;
$error = '';
$history = [];
$interviews = [];

if ($code) {
    $stmt = $pdo->prepare("
        SELECT a.*, j.title AS job_title, j.location AS job_location, j.job_code
        FROM job_applications a
        LEFT JOIN job_openings j ON a.job_id = j.id
        WHERE a.application_code = ?
    ");
    $stmt->execute([$code]);
    $application = $stmt->fetch();

    if (!$application) {
        $error = 'No application found with this code.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM application_history WHERE application_id = ? ORDER BY id ASC");
        $stmt->execute([$application['id']]);
        $history = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT * FROM interviews WHERE application_id = ? ORDER BY scheduled_at DESC");
        $stmt->execute([$application['id']]);
        $interviews = $stmt->fetchAll();
    }
}

$statusLabels = [
    'new' => 'Application Received',
    'screening' => 'Under Screening',
    'shortlisted' => 'Shortlisted',
    'interview' => 'Interview Stage',
    'selected' => 'Selected',
    'rejected' => 'Not Selected',
    'hold' => 'On Hold',
    'withdrawn' => 'Withdrawn'
];

$pageTitle = 'Track Application';
$activePage = '';
include __DIR__ . '/includes/header.php';
?>

<section style="background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%); color: #fff; padding: 80px 0 100px; text-align: center;">
    <div class="container">
        <h1 style="color: #fff; font-size: 40px; font-weight: 800; margin-bottom: 12px;">Track Your Application</h1>
        <p style="color: rgba(255,255,255,0.85); font-size: 16px; margin-bottom: 32px;">Enter your application code to check the status</p>

        <form method="GET" style="max-width: 500px; margin: 0 auto; display: flex; gap: 8px; background: #fff; padding: 8px; border-radius: 14px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
            <input type="text" name="code" placeholder="e.g. APP-000001" 
                   value="<?= htmlspecialchars($code) ?>" 
                   style="flex: 1; border: none; padding: 14px 18px; font-size: 15px; border-radius: 10px; outline: none;"
                   autofocus autocomplete="off" required>
            <button type="submit" style="padding: 0 24px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">
                <i class="bi bi-search"></i>
            </button>
        </form>
    </div>
</section>

<section style="background: #f8fafc; padding: 0 0 80px; margin-top: -40px;">
    <div class="container">
        <div style="background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); max-width: 900px; margin: 0 auto;">

            <?php if ($error): ?>
                <div style="text-align: center; padding: 40px 0;">
                    <i class="bi bi-search" style="font-size: 64px; color: #cbd5e1; display: block; margin-bottom: 20px;"></i>
                    <h2 style="color: #dc2626; font-size: 22px; margin-bottom: 8px;">Not Found</h2>
                    <p style="color: #64748b;"><?= htmlspecialchars($error) ?></p>
                </div>

            <?php elseif ($application): 
                $statusLabel = $statusLabels[$application['status']] ?? ucfirst($application['status']);
            ?>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; padding-bottom: 24px; border-bottom: 1px solid #f1f5f9; margin-bottom: 32px;">
                    <div>
                        <h2 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;"><?= htmlspecialchars($application['job_title'] ?? 'Position') ?></h2>
                        <div style="color: #64748b; font-size: 14px;">
                            <i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($application['job_location'] ?? '—') ?>
                            • <i class="bi bi-hash"></i> <?= htmlspecialchars($application['application_code']) ?>
                        </div>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 20px; border-radius: 30px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: #dbeafe; color: #1e40af;">
                        <i class="bi bi-circle-fill" style="font-size: 8px;"></i> <?= htmlspecialchars($statusLabel) ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px;">
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 6px;">Name</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--navy);"><?= htmlspecialchars($application['full_name']) ?></div>
                    </div>
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 6px;">Email</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--navy); word-break: break-word;"><?= htmlspecialchars($application['email']) ?></div>
                    </div>
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 6px;">Mobile</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--navy);"><?= htmlspecialchars($application['mobile']) ?></div>
                    </div>
                    <div style="padding: 16px; background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 6px;">Applied On</div>
                        <div style="font-size: 14px; font-weight: 600; color: var(--navy);"><?= date('d M Y', strtotime($application['created_at'])) ?></div>
                    </div>
                </div>

                <h3 style="font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 20px;">
                    <i class="bi bi-clock-history"></i> Application Timeline
                </h3>
                <div style="position: relative; padding-left: 32px;">
                    <div style="position: absolute; left: 11px; top: 8px; bottom: 8px; width: 2px; background: #e2e8f0;"></div>
                    <?php foreach ($history as $h): ?>
                        <div style="position: relative; padding-bottom: 28px;">
                            <div style="position: absolute; left: -32px; top: 4px; width: 24px; height: 24px; border-radius: 50%; background: #2563EB; display: flex; align-items: center; justify-content: center; color: #fff;">
                                <i class="bi bi-check" style="font-size: 11px;"></i>
                            </div>
                            <div style="font-size: 15px; font-weight: 700; color: var(--navy); margin-bottom: 4px; text-transform: capitalize;">
                                <?= htmlspecialchars($statusLabels[$h['to_status']] ?? ucfirst($h['to_status'])) ?>
                            </div>
                            <div style="font-size: 12.5px; color: #64748b;"><?= date('d M Y, h:i A', strtotime($h['created_at'])) ?></div>
                            <?php if ($h['notes']): ?>
                                <div style="font-size: 13.5px; color: #334155; margin-top: 6px;"><?= htmlspecialchars($h['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: 40px; padding-top: 32px; border-top: 1px solid #f1f5f9;">
                    <p style="color: #64748b; font-size: 13px; margin-bottom: 16px;">Have questions? Contact our HR team</p>
                    <a href="contact.php" class="btn-hero-secondary">
                        <i class="bi bi-envelope"></i> Contact HR
                    </a>
                </div>

            <?php else: ?>
                <div style="text-align: center; padding: 40px 0;">
                    <i class="bi bi-clipboard-check" style="font-size: 64px; color: #cbd5e1; display: block; margin-bottom: 20px;"></i>
                    <h2 style="font-size: 22px; margin-bottom: 8px; color: var(--navy);">Track Your Progress</h2>
                    <p style="color: #64748b;">Enter the application code you received when you applied to view your status.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
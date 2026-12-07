<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('audit.view');

$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = ["1=1"];
$params = [];
if ($typeFilter) { $where[] = "email_type = ?"; $params[] = $typeFilter; }
if ($statusFilter) { $where[] = "status = ?"; $params[] = $statusFilter; }

$logs = [];
$stats = ['total' => 0, 'sent' => 0, 'failed' => 0, 'otps' => 0];

try {
    $stmt = $pdo->prepare("
        SELECT * FROM email_logs 
        WHERE " . implode(' AND ', $where) . "
        ORDER BY id DESC LIMIT 200
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status='sent' THEN 1 ELSE 0 END) AS sent,
            SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed,
            SUM(CASE WHEN email_type='otp' THEN 1 ELSE 0 END) AS otps
        FROM email_logs
    ");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    // Table might not exist yet — show empty state
    error_log("Email logs error: " . $e->getMessage());
}

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Email / OTP Logs</h1>
            <p>Track all emails and OTPs sent from the system</p>
        </div>
        <a href="dashboard.php" class="btn btn-light">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-envelope-fill"></i></div>
            <div class="stat-label">Total Emails</div>
            <div class="stat-value"><?= number_format((int)$stats['total']) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Sent</div>
            <div class="stat-value"><?= number_format((int)$stats['sent']) ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-label">Failed</div>
            <div class="stat-value"><?= number_format((int)$stats['failed']) ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-shield-lock-fill"></i></div>
            <div class="stat-label">OTPs Sent</div>
            <div class="stat-value"><?= number_format((int)$stats['otps']) ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <?php foreach (['otp','password_reset','welcome','verification','notification','offer','other'] as $t): ?>
                            <option value="<?= $t ?>" <?= $typeFilter == $t ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $t)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="sent" <?= $statusFilter == 'sent' ? 'selected' : '' ?>>Sent</option>
                        <option value="failed" <?= $statusFilter == 'failed' ? 'selected' : '' ?>>Failed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="email-logs.php" class="btn btn-light btn-sm w-100">
                        <i class="bi bi-x-lg"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>To Email</th>
                            <th>Type</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-envelope-x" style="font-size:40px; opacity:0.3; display:block; margin-bottom:10px;"></i>
                                <h5 style="color:#475569;">No Email Logs Yet</h5>
                                <p style="font-size:13px;">Logs will appear here when OTPs and emails are sent.</p>
                                <small style="font-size:11.5px; opacity: 0.7;">
                                    Tip: Add the email log insert code to <code>sendOTPEmail()</code> function.
                                </small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): 
                            $typeColor = match($l['email_type'] ?? 'other') {
                                'otp' => 'badge-amber',
                                'password_reset' => 'badge-red',
                                'welcome', 'verification' => 'badge-green',
                                'offer' => 'badge-purple',
                                'notification' => 'badge-blue',
                                default => 'badge-gray'
                            };
                        ?>
                            <tr>
                                <td>
                                    <strong><?= e($l['to_email']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge-soft <?= $typeColor ?>">
                                        <?= strtoupper($l['email_type'] ?? 'OTHER') ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= e(substr($l['subject'] ?? '', 0, 60)) ?></small>
                                </td>
                                <td>
                                    <span class="badge-soft <?= ($l['status'] ?? 'sent') === 'sent' ? 'badge-green' : 'badge-red' ?>">
                                        <?= ucfirst($l['status'] ?? 'sent') ?>
                                    </span>
                                </td>
                                <td>
                                    <small style="color: #64748b;">
                                        <?= isset($l['created_at']) ? date('d M Y, h:i A', strtotime($l['created_at'])) : '—' ?>
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
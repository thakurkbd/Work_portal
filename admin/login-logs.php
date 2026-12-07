<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('audit.view');

$statusFilter = $_GET['status'] ?? '';
$userFilter = (int)($_GET['user_id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$where = ["DATE(ll.created_at) >= ?", "DATE(ll.created_at) <= ?"];
$params = [$dateFrom, $dateTo];

if ($statusFilter) { $where[] = "ll.status = ?"; $params[] = $statusFilter; }
if ($userFilter) { $where[] = "ll.user_id = ?"; $params[] = $userFilter; }

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT ll.*, u.full_name, u.avatar
    FROM login_logs ll
    LEFT JOIN users u ON ll.user_id = u.id
    WHERE $whereClause
    ORDER BY ll.id DESC
    LIMIT 200
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) AS success,
        SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed,
        COUNT(DISTINCT user_id) AS unique_users
    FROM login_logs
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$dateFrom, $dateTo]);
$stats = $stmt->fetch();

$users = $pdo->query("SELECT id, full_name FROM users WHERE deleted_at IS NULL ORDER BY full_name")->fetchAll();

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Login Logs</h1>
            <p>Complete history of user login activity</p>
        </div>
        <a href="dashboard.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-shield-lock"></i></div>
            <div class="stat-label">Total Logins</div>
            <div class="stat-value"><?= number_format((int)$stats['total']) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Successful</div>
            <div class="stat-value"><?= number_format((int)$stats['success']) ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-label">Failed</div>
            <div class="stat-value"><?= number_format((int)$stats['failed']) ?></div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Unique Users</div>
            <div class="stat-value"><?= number_format((int)$stats['unique_users']) ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <?php foreach (['success','failed','otp_required','logout','password_reset'] as $s): ?>
                            <option value="<?= $s ?>" <?= $statusFilter == $s ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $s)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">User</label>
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="">All Users</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $userFilter == $u['id'] ? 'selected' : '' ?>>
                                <?= e($u['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>IP Address</th>
                            <th>Device / Browser</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">No login records found</td></tr>
                    <?php else: foreach ($logs as $l): 
                        $statusColor = match($l['status']) {
                            'success' => 'badge-green',
                            'failed' => 'badge-red',
                            'otp_required' => 'badge-amber',
                            'logout' => 'badge-gray',
                            'password_reset' => 'badge-purple',
                            default => 'badge-gray'
                        };
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(get_avatar_url($l['avatar'] ?? null, $l['full_name'] ?? 'U')) ?>" 
                                         class="rounded-circle" width="32" height="32">
                                    <div>
                                        <div style="font-weight:600; font-size:13px;"><?= e($l['full_name'] ?? 'Unknown') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><small><?= e($l['email'] ?? '—') ?></small></td>
                            <td>
                                <span class="badge-soft <?= $statusColor ?>">
                                    <?= ucfirst(str_replace('_', ' ', $l['status'])) ?>
                                </span>
                            </td>
                            <td><code style="font-size:11.5px;"><?= e($l['ip_address'] ?? '—') ?></code></td>
                            <td>
                                <small class="text-muted">
                                    <?= e(substr($l['user_agent'] ?? '—', 0, 50)) ?>...
                                </small>
                            </td>
                            <td><small><?= date('d M Y, h:i A', strtotime($l['created_at'])) ?></small></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
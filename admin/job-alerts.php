<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

// Delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM job_alerts WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Subscriber removed');
    redirect(BASE_URL . '/admin/job-alerts.php');
}

// Export CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="job_alerts_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Email', 'Name', 'Department', 'Location', 'Keywords', 'Frequency', 'Status', 'Subscribed']);
    $rows = $pdo->query("
        SELECT ja.*, d.name AS dept_name
        FROM job_alerts ja
        LEFT JOIN departments d ON ja.department_id = d.id
        ORDER BY ja.id DESC
    ")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['email'], $r['name'], $r['dept_name'], $r['location'],
            $r['keywords'], $r['frequency'], $r['status'], $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

// Filters
$statusFilter = $_GET['status'] ?? 'active';
$where = ["1=1"];
$params = [];
if ($statusFilter !== 'all') {
    $where[] = "ja.status = ?";
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("
    SELECT ja.*, d.name AS dept_name
    FROM job_alerts ja
    LEFT JOIN departments d ON ja.department_id = d.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY ja.id DESC
");
$stmt->execute($params);
$alerts = $stmt->fetchAll();

// Stats
$stats = [];
$stats['all'] = $pdo->query("SELECT COUNT(*) FROM job_alerts")->fetchColumn();
$stats['active'] = $pdo->query("SELECT COUNT(*) FROM job_alerts WHERE status='active'")->fetchColumn();
$stats['unsubscribed'] = $pdo->query("SELECT COUNT(*) FROM job_alerts WHERE status='unsubscribed'")->fetchColumn();
$stats['instant'] = $pdo->query("SELECT COUNT(*) FROM job_alerts WHERE frequency='instant' AND status='active'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Job Alerts Subscribers</h1>
            <p>Manage email subscriptions for job notifications</p>
        </div>
        <a href="?export=1" class="btn btn-primary">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-bell-fill"></i></div>
            <div class="stat-label">Total Subscribers</div>
            <div class="stat-value"><?= $stats['all'] ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Active</div>
            <div class="stat-value"><?= $stats['active'] ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-lightning-charge-fill"></i></div>
            <div class="stat-label">Instant Alerts</div>
            <div class="stat-value"><?= $stats['instant'] ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-label">Unsubscribed</div>
            <div class="stat-value"><?= $stats['unsubscribed'] ?></div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="d-flex gap-2 mb-3">
        <a href="?status=active" class="quick-tab <?= $statusFilter=='active'?'active':'' ?>">
            Active <span class="count"><?= $stats['active'] ?></span>
        </a>
        <a href="?status=unsubscribed" class="quick-tab <?= $statusFilter=='unsubscribed'?'active':'' ?>">
            Unsubscribed <span class="count"><?= $stats['unsubscribed'] ?></span>
        </a>
        <a href="?status=all" class="quick-tab <?= $statusFilter=='all'?'active':'' ?>">
            All <span class="count"><?= $stats['all'] ?></span>
        </a>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Name</th>
                            <th>Preferences</th>
                            <th>Frequency</th>
                            <th>Status</th>
                            <th>Subscribed</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($alerts)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-bell-slash" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                            No subscribers yet
                        </td></tr>
                    <?php else: foreach ($alerts as $a): ?>
                        <tr>
                            <td>
                                <strong><?= e($a['email']) ?></strong>
                            </td>
                            <td><?= e($a['name'] ?? '—') ?></td>
                            <td>
                                <small>
                                    <?php if ($a['dept_name']): ?><span class="badge-soft badge-blue"><?= e($a['dept_name']) ?></span><?php endif; ?>
                                    <?php if ($a['location']): ?><span class="badge-soft badge-gray"><?= e($a['location']) ?></span><?php endif; ?>
                                    <?php if ($a['keywords']): ?><span class="badge-soft badge-amber"><?= e($a['keywords']) ?></span><?php endif; ?>
                                    <?php if (!$a['dept_name'] && !$a['location'] && !$a['keywords']): ?>
                                        <span class="text-muted">All jobs</span>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge-soft <?= $a['frequency']=='instant'?'badge-red':($a['frequency']=='daily'?'badge-blue':'badge-gray') ?>">
                                    <?= ucfirst($a['frequency']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-soft <?= $a['status']=='active'?'badge-green':'badge-gray' ?>">
                                    <?= ucfirst($a['status']) ?>
                                </span>
                            </td>
                            <td><small><?= date('d M Y', strtotime($a['created_at'])) ?></small></td>
                            <td class="text-end">
                                <a href="?delete=<?= $a['id'] ?>" class="btn btn-icon-sm danger" 
                                   onclick="return confirm('Delete this subscriber?');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/job-alerts.css">

<?php include __DIR__ . '/../includes/footer.php'; ?>
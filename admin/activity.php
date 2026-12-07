<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$limit = 100;
$logs = $pdo->query("SELECT * FROM activity_log ORDER BY id DESC LIMIT $limit")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header">
        <h1>Activity Log</h1>
        <p>Recent system activity (last <?= $limit ?> entries)</p>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">No activity yet.</td></tr>
                    <?php else: foreach ($logs as $l):
                        $icon = match($l['action_type']) {
                            'login' => 'box-arrow-in-right',
                            'logout' => 'box-arrow-right',
                            'create' => 'plus-circle',
                            'update' => 'pencil',
                            'delete' => 'trash',
                            'status_change' => 'arrow-repeat',
                            default => 'activity'
                        };
                    ?>
                        <tr>
                            <td><small><?= date('d M Y, H:i', strtotime($l['created_at'])) ?></small></td>
                            <td><strong><?= sanitize($l['admin_name'] ?? 'System') ?></strong></td>
                            <td>
                                <span class="badge-soft badge-blue">
                                    <i class="bi bi-<?= $icon ?>"></i> <?= sanitize($l['action_type']) ?>
                                </span>
                            </td>
                            <td><?= sanitize($l['description']) ?></td>
                            <td><small class="text-muted"><?= sanitize($l['ip_address'] ?? '-') ?></small></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
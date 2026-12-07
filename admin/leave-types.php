<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$types = $pdo->query("
    SELECT lt.*, 
           (SELECT COUNT(*) FROM leave_requests WHERE leave_type_id = lt.id) AS request_count
    FROM leave_types lt
    ORDER BY lt.id
")->fetchAll();

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header">
        <h1>Leave Types</h1>
        <p>Configure leave types available in the organization</p>
    </div>

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Code</th>
                            <th>Days/Year</th>
                            <th>Max Consecutive</th>
                            <th>Paid</th>
                            <th>Requires Approval</th>
                            <th>Requests</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($types as $t): ?>
                        <tr>
                            <td>
                                <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= e($t['color']) ?>;margin-right:8px;"></span>
                                <strong><?= e($t['name']) ?></strong>
                            </td>
                            <td><code><?= e($t['code']) ?></code></td>
                            <td><?= (int)$t['days_per_year'] ?></td>
                            <td><?= (int)$t['max_consecutive'] ?></td>
                            <td>
                                <?php if ($t['is_paid']): ?>
                                    <span class="badge-soft badge-green">Paid</span>
                                <?php else: ?>
                                    <span class="badge-soft badge-red">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t['requires_approval']): ?>
                                    <span class="badge-soft badge-amber">Yes</span>
                                <?php else: ?>
                                    <span class="badge-soft badge-green">Auto</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $t['request_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
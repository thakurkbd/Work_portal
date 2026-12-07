<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$runs = $pdo->query("
    SELECT pr.*, u.full_name AS processed_by_name
    FROM payroll_runs pr
    LEFT JOIN users u ON pr.processed_by = u.id
    ORDER BY pr.year DESC, pr.month DESC
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Payroll History</h1>
            <p>All monthly payroll runs</p>
        </div>
        <a href="payroll-run.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> New Payroll Run
        </a>
    </div>

    <?php foreach (get_flashes() as $f): ?>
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
                            <th>Period</th>
                            <th>Run Code</th>
                            <th class="text-center">Employees</th>
                            <th class="text-end">Gross</th>
                            <th class="text-end">Deductions</th>
                            <th class="text-end">Net Payout</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($runs)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">No payroll runs yet</td></tr>
                    <?php else: foreach ($runs as $run): 
                        $sc = match($run['status']) {
                            'paid' => 'badge-green', 'processed' => 'badge-blue',
                            'processing' => 'badge-amber', 'draft' => 'badge-gray',
                            'cancelled' => 'badge-red', default => 'badge-gray'
                        };
                    ?>
                        <tr>
                            <td><strong><?= date('F Y', mktime(0,0,0,$run['month'],1,$run['year'])) ?></strong></td>
                            <td><code style="font-size: 11.5px;"><?= e($run['run_code']) ?></code></td>
                            <td class="text-center"><?= $run['total_employees'] ?></td>
                            <td class="text-end">₹<?= number_format($run['total_gross']) ?></td>
                            <td class="text-end" style="color: #dc2626;">-₹<?= number_format($run['total_deductions']) ?></td>
                            <td class="text-end"><strong style="color: #059669;">₹<?= number_format($run['total_net']) ?></strong></td>
                            <td><span class="badge-soft <?= $sc ?>"><?= ucfirst($run['status']) ?></span></td>
                            <td class="text-end">
                                <a href="payroll-run-view.php?id=<?= $run['id'] ?>" class="btn btn-icon-sm" title="View">
                                    <i class="bi bi-eye"></i>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
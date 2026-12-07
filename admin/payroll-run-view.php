<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$runId = (int)($_GET['id'] ?? 0);
if (!$runId) { redirect('payroll.php'); }

// Get run
$stmt = $pdo->prepare("SELECT * FROM payroll_runs WHERE id = ?");
$stmt->execute([$runId]);
$run = $stmt->fetch();
if (!$run) { flash_error('Payroll run not found'); redirect('payroll.php'); }

// Mark as paid
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_paid') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("UPDATE payroll_runs SET status = 'paid' WHERE id = ?")->execute([$runId]);
    $pdo->prepare("UPDATE payslips SET status = 'paid', paid_at = NOW() WHERE payroll_run_id = ?")->execute([$runId]);
    flash_success('Payroll marked as paid!');
    redirect("payroll-run-view.php?id=$runId");
}

// Get payslips
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name, u.employee_code, u.avatar, d.name AS dept_name
    FROM payslips p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE p.payroll_run_id = ?
    ORDER BY u.full_name
");
$stmt->execute([$runId]);
$payslips = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Payroll — <?= date('F Y', mktime(0,0,0,$run['month'],1,$run['year'])) ?></h1>
            <p>Run Code: <code><?= e($run['run_code']) ?></code></p>
        </div>
        <div class="d-flex gap-2">
            <a href="payslip-bulk.php?run_id=<?= $runId ?>" target="_blank" class="btn btn-light">
                <i class="bi bi-printer"></i> Bulk Print
            </a>
            <?php if ($run['status'] === 'processed'): ?>
                <form method="POST" style="display:inline;">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="mark_paid">
                    <button class="btn btn-success" onclick="return confirm('Mark as paid?');">
                        <i class="bi bi-check-circle-fill"></i> Mark as Paid
                    </button>
                </form>
            <?php endif; ?>
            <a href="payroll.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Summary -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Employees</div>
            <div class="stat-value"><?= $run['total_employees'] ?></div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-label">Total Gross</div>
            <div class="stat-value">₹<?= number_format($run['total_gross']) ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-dash-circle-fill"></i></div>
            <div class="stat-label">Deductions</div>
            <div class="stat-value">₹<?= number_format($run['total_deductions']) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Net Payout</div>
            <div class="stat-value">₹<?= number_format($run['total_net']) ?></div>
        </div>
    </div>

    <!-- Payslips Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h5 class="card-title mb-0"><i class="bi bi-file-earmark-text"></i> Payslips (<?= count($payslips) ?>)</h5>
            <span class="badge-soft <?= $run['status'] === 'paid' ? 'badge-green' : ($run['status'] === 'processed' ? 'badge-blue' : 'badge-gray') ?>">
                <?= ucfirst($run['status']) ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Payslip #</th>
                            <th class="text-end">Gross</th>
                            <th class="text-end">Deductions</th>
                            <th class="text-end">Net Pay</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payslips as $p): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(get_avatar_url($p['avatar'], $p['full_name'])) ?>" 
                                         class="rounded-circle" width="32" height="32">
                                    <div>
                                        <div style="font-weight: 600; font-size: 13.5px;"><?= e($p['full_name']) ?></div>
                                        <small class="text-muted"><?= e($p['employee_code'] ?? '—') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><code style="font-size: 11.5px;"><?= e($p['payslip_number']) ?></code></td>
                            <td class="text-end">₹<?= number_format($p['gross_earnings']) ?></td>
                            <td class="text-end" style="color: #dc2626;">-₹<?= number_format($p['total_deductions']) ?></td>
                            <td class="text-end"><strong style="color: #059669; font-size: 14px;">₹<?= number_format($p['net_pay']) ?></strong></td>
                            <td class="text-end">
                                <a href="payslip-view.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-icon-sm" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
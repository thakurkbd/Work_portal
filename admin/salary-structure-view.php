<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) { flash_error('Invalid employee'); redirect('salary-structure.php'); }

// Get employee
$stmt = $pdo->prepare("
    SELECT u.*, d.name AS dept_name 
    FROM users u 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.id = ? AND u.deleted_at IS NULL
");
$stmt->execute([$userId]);
$emp = $stmt->fetch();
if (!$emp) { flash_error('Employee not found'); redirect('salary-structure.php'); }

// Get active structure
$stmt = $pdo->prepare("
    SELECT ss.*, u2.full_name AS created_by_name
    FROM salary_structures ss
    LEFT JOIN users u2 ON ss.created_by = u2.id
    WHERE ss.user_id = ? AND ss.is_active = 1 
    ORDER BY ss.id DESC LIMIT 1
");
$stmt->execute([$userId]);
$structure = $stmt->fetch();

if (!$structure) {
    flash_error('No active salary structure found');
    redirect("salary-structure-edit.php?user_id=$userId");
}

// Get items
$stmt = $pdo->prepare("
    SELECT ssi.*, sc.name, sc.code, sc.type, sc.calculation_type, sc.is_statutory
    FROM salary_structure_items ssi
    JOIN salary_components sc ON ssi.component_id = sc.id
    WHERE ssi.structure_id = ?
    ORDER BY sc.type DESC, sc.sort_order, sc.id
");
$stmt->execute([$structure['id']]);
$items = $stmt->fetchAll();

$earnings = array_filter($items, fn($i) => $i['type'] === 'earning');
$deductions = array_filter($items, fn($i) => $i['type'] === 'deduction');

// Get salary history
$stmt = $pdo->prepare("
    SELECT * FROM salary_structures 
    WHERE user_id = ? 
    ORDER BY id DESC
");
$stmt->execute([$userId]);
$history = $stmt->fetchAll();

// Get recent payslips
$stmt = $pdo->prepare("
    SELECT * FROM payslips 
    WHERE user_id = ? 
    ORDER BY year DESC, month DESC 
    LIMIT 5
");
$stmt->execute([$userId]);
$payslips = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Salary Structure</h1>
            <p><?= e($emp['full_name']) ?> — <?= e($emp['employee_code'] ?? '') ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="salary-structure-edit.php?user_id=<?= $userId ?>" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="salary-structure.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <!-- Employee Header -->
    <div class="card mb-3" style="background: linear-gradient(135deg, #1B365D 0%, #2563EB 100%); color: white; border: none;">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" 
                     class="rounded-circle" width="80" height="80" style="border: 4px solid rgba(255,255,255,0.3);">
                <div style="flex: 1; min-width: 200px;">
                    <h2 style="color: #fff; font-size: 24px; font-weight: 800; margin-bottom: 4px;">
                        <?= e($emp['full_name']) ?>
                    </h2>
                    <p style="opacity: 0.9; margin-bottom: 8px; font-size: 14px;">
                        <?= e($emp['designation'] ?? '—') ?> 
                        <?php if ($emp['dept_name']): ?>
                            • <?= e($emp['dept_name']) ?>
                        <?php endif; ?>
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <span style="padding: 4px 12px; background: rgba(255,255,255,0.15); border-radius: 20px; font-size: 12px; font-weight: 600;">
                            <i class="bi bi-hash"></i> <?= e($emp['employee_code'] ?? '—') ?>
                        </span>
                        <span style="padding: 4px 12px; background: rgba(255,255,255,0.15); border-radius: 20px; font-size: 12px; font-weight: 600;">
                            <i class="bi bi-envelope"></i> <?= e($emp['email']) ?>
                        </span>
                        <?php if ($emp['mobile']): ?>
                            <span style="padding: 4px 12px; background: rgba(255,255,255,0.15); border-radius: 20px; font-size: 12px; font-weight: 600;">
                                <i class="bi bi-phone"></i> <?= e($emp['mobile']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end">
                    <div style="opacity: 0.85; font-size: 12px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 4px;">
                        Effective From
                    </div>
                    <div style="font-size: 16px; font-weight: 700;">
                        <?= date('d M Y', strtotime($structure['effective_from'])) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-label">Monthly Gross</div>
            <div class="stat-value">₹<?= number_format($structure['gross_salary'] / 1000, 1) ?>K</div>
            <div class="stat-sub">₹<?= number_format($structure['gross_salary']) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Monthly Net</div>
            <div class="stat-value">₹<?= number_format($structure['net_salary'] / 1000, 1) ?>K</div>
            <div class="stat-sub">₹<?= number_format($structure['net_salary']) ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-label">Annual CTC</div>
            <div class="stat-value">₹<?= number_format($structure['ctc'] / 100000, 2) ?>L</div>
            <div class="stat-sub">₹<?= number_format($structure['ctc']) ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-dash-circle-fill"></i></div>
            <div class="stat-label">Monthly Deductions</div>
            <div class="stat-value">₹<?= number_format(($structure['gross_salary'] - $structure['net_salary']) / 1000, 1) ?>K</div>
            <div class="stat-sub">₹<?= number_format($structure['gross_salary'] - $structure['net_salary']) ?></div>
        </div>
    </div>

    <!-- Breakdown -->
    <div class="row g-3 mb-3">

        <!-- Earnings -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header" style="background: #d1fae5;">
                    <h5 class="card-title mb-0" style="color: #065f46;">
                        <i class="bi bi-plus-circle-fill"></i> Earnings Breakdown
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Component</th>
                                    <th>Type</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($earnings as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($item['name']) ?></strong>
                                        <code style="font-size: 10px; margin-left: 6px; color: #64748b;"><?= e($item['code']) ?></code>
                                    </td>
                                    <td>
                                        <?php if ($item['calculation_type'] === 'percentage'): ?>
                                            <span class="badge-soft badge-blue" style="font-size: 10px;">
                                                <?= $item['percentage'] ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray" style="font-size: 10px;">Fixed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end"><strong>₹<?= number_format($item['amount'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot style="background: #f0fdf4;">
                                <tr>
                                    <td colspan="2" style="font-weight: 700; padding: 14px 20px;">Total Gross</td>
                                    <td class="text-end" style="font-weight: 800; font-size: 16px; color: #059669; padding: 14px 20px;">
                                        ₹<?= number_format($structure['gross_salary'], 2) ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Deductions -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header" style="background: #fee2e2;">
                    <h5 class="card-title mb-0" style="color: #991b1b;">
                        <i class="bi bi-dash-circle-fill"></i> Deductions Breakdown
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Component</th>
                                    <th>Type</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($deductions)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">No deductions</td></tr>
                            <?php else: foreach ($deductions as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($item['name']) ?></strong>
                                        <code style="font-size: 10px; margin-left: 6px; color: #64748b;"><?= e($item['code']) ?></code>
                                    </td>
                                    <td>
                                        <?php if ($item['calculation_type'] === 'percentage'): ?>
                                            <span class="badge-soft badge-blue" style="font-size: 10px;">
                                                <?= $item['percentage'] ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray" style="font-size: 10px;">Fixed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end" style="color: #dc2626;"><strong>-₹<?= number_format($item['amount'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                            <tfoot style="background: #fef2f2;">
                                <tr>
                                    <td colspan="2" style="font-weight: 700; padding: 14px 20px;">Total Deductions</td>
                                    <td class="text-end" style="font-weight: 800; font-size: 16px; color: #dc2626; padding: 14px 20px;">
                                        ₹<?= number_format($structure['gross_salary'] - $structure['net_salary'], 2) ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Net Pay Highlight -->
    <div class="card mb-3" style="background: linear-gradient(135deg, #065f46, #10b981); border: none; color: white;">
        <div class="card-body py-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <div style="opacity: 0.9; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; font-weight: 700;">
                        NET MONTHLY SALARY
                    </div>
                    <div style="font-size: 13px; opacity: 0.8; margin-top: 4px;">
                        Gross (₹<?= number_format($structure['gross_salary']) ?>) - Deductions (₹<?= number_format($structure['gross_salary'] - $structure['net_salary']) ?>)
                    </div>
                </div>
                <div style="font-size: 42px; font-weight: 900; letter-spacing: -1px;">
                    ₹<?= number_format($structure['net_salary'], 2) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Two Column: Bank Details + History -->
    <div class="row g-3">

        <!-- Bank Details -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-bank"></i> Bank & Tax Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Payment Mode</div>
                            <div style="font-weight: 600;"><?= ucwords(str_replace('_', ' ', $structure['payment_mode'] ?? '—')) ?></div>
                        </div>
                        <div class="col-12">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Bank Name</div>
                            <div style="font-weight: 600;"><?= e($structure['bank_name'] ?? '—') ?></div>
                        </div>
                        <div class="col-12">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Account Number</div>
                            <div style="font-weight: 600; font-family: monospace;">
                                <?= $structure['account_number'] ? 'XXXX XXXX ' . substr($structure['account_number'], -4) : '—' ?>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">IFSC Code</div>
                            <div style="font-weight: 600; font-family: monospace;"><?= e($structure['ifsc_code'] ?? '—') ?></div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">PAN Number</div>
                            <div style="font-weight: 600; font-family: monospace;"><?= e($structure['pan_number'] ?? '—') ?></div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">PF Number</div>
                            <div style="font-weight: 600; font-family: monospace;"><?= e($structure['pf_number'] ?? '—') ?></div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 11.5px; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">ESI Number</div>
                            <div style="font-weight: 600; font-family: monospace;"><?= e($structure['esi_number'] ?? '—') ?></div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div style="font-size: 12px; color: #64748b;">
                        <i class="bi bi-info-circle"></i>
                        Created by <strong><?= e($structure['created_by_name'] ?? 'System') ?></strong> 
                        on <?= date('d M Y', strtotime($structure['created_at'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- History -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Salary History</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($history)): ?>
                        <div class="text-center py-5 text-muted">No history</div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Effective From</th>
                                        <th class="text-end">Gross</th>
                                        <th class="text-end">Net</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td>
                                            <strong><?= date('d M Y', strtotime($h['effective_from'])) ?></strong>
                                            <?php if ($h['effective_to']): ?>
                                                <br><small class="text-muted">to <?= date('d M Y', strtotime($h['effective_to'])) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">₹<?= number_format($h['gross_salary']) ?></td>
                                        <td class="text-end"><strong style="color: #059669;">₹<?= number_format($h['net_salary']) ?></strong></td>
                                        <td>
                                            <?php if ($h['is_active']): ?>
                                                <span class="badge-soft badge-green" style="font-size: 10px;">Current</span>
                                            <?php else: ?>
                                                <span class="badge-soft badge-gray" style="font-size: 10px;">Old</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Payslips -->
    <?php if (!empty($payslips)): ?>
    <div class="card mt-3">
        <div class="card-header d-flex justify-content-between">
            <h5 class="card-title mb-0"><i class="bi bi-receipt"></i> Recent Payslips</h5>
            <span class="text-muted small">Last <?= count($payslips) ?> months</span>
        </div>
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Payslip #</th>
                            <th class="text-end">Gross</th>
                            <th class="text-end">Deductions</th>
                            <th class="text-end">Net Pay</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payslips as $p): ?>
                        <tr>
                            <td><strong><?= date('F Y', mktime(0,0,0,$p['month'],1,$p['year'])) ?></strong></td>
                            <td><code style="font-size: 11px;"><?= e($p['payslip_number']) ?></code></td>
                            <td class="text-end">₹<?= number_format($p['gross_earnings']) ?></td>
                            <td class="text-end" style="color: #dc2626;">-₹<?= number_format($p['total_deductions']) ?></td>
                            <td class="text-end"><strong style="color: #059669;">₹<?= number_format($p['net_pay']) ?></strong></td>
                            <td>
                                <span class="badge-soft <?= $p['status'] === 'paid' ? 'badge-green' : 'badge-amber' ?>" style="font-size: 10px;">
                                    <?= ucfirst($p['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="payslip-view.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-icon-sm" title="View Payslip">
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
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
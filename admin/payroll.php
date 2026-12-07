<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

// Stats
$stats = [];

// Employees with salary structure
$stats['with_structure'] = (int)$pdo->query("SELECT COUNT(*) FROM salary_structures WHERE is_active = 1")->fetchColumn();
$stats['total_employees'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
$stats['without_structure'] = $stats['total_employees'] - $stats['with_structure'];

// This month payroll
$currentMonth = (int)date('n');
$currentYear = (int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM payroll_runs WHERE month = ? AND year = ?");
$stmt->execute([$currentMonth, $currentYear]);
$thisMonth = $stmt->fetch();

// Total payroll processed this year
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_net), 0) FROM payroll_runs WHERE year = ? AND status IN ('processed','paid')");
$stmt->execute([$currentYear]);
$ytdPayroll = (float)$stmt->fetchColumn();

// Recent runs
$recentRuns = $pdo->query("
    SELECT * FROM payroll_runs 
    ORDER BY year DESC, month DESC 
    LIMIT 6
")->fetchAll();

// Top earners (from salary structures)
$topEarners = $pdo->query("
    SELECT ss.gross_salary, u.full_name, u.avatar, d.name AS dept_name
    FROM salary_structures ss
    JOIN users u ON ss.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE ss.is_active = 1
    ORDER BY ss.gross_salary DESC
    LIMIT 5
")->fetchAll();

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Payroll Management</h1>
            <p>Manage salaries, run monthly payroll, and generate payslips</p>
        </div>
        <div class="d-flex gap-2">
            <a href="salary-components.php" class="btn btn-light">
                <i class="bi bi-gear"></i> Components
            </a>
            <a href="payroll-run.php" class="btn btn-primary">
                <i class="bi bi-play-circle-fill"></i> Run Payroll
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stat-grid mb-4">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Total Employees</div>
            <div class="stat-value"><?= $stats['total_employees'] ?></div>
            <div class="stat-sub">Active</div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">With Salary</div>
            <div class="stat-value"><?= $stats['with_structure'] ?></div>
            <div class="stat-sub">Structure set</div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-label">Pending Setup</div>
            <div class="stat-value"><?= $stats['without_structure'] ?></div>
            <div class="stat-sub">No structure</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-label">YTD Payroll</div>
            <div class="stat-value">₹<?= number_format($ytdPayroll / 100000, 1) ?>L</div>
            <div class="stat-sub"><?= $currentYear ?></div>
        </div>
    </div>

    <!-- Current Month Status -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-calendar-event"></i> 
                <?= date('F Y') ?> Payroll Status
            </h5>
        </div>
        <div class="card-body">
            <?php if ($thisMonth): 
                $statusColor = match($thisMonth['status']) {
                    'draft' => ['badge-gray', 'bi-pencil', 'Draft - Not Processed'],
                    'processing' => ['badge-amber', 'bi-hourglass-split', 'Processing...'],
                    'processed' => ['badge-blue', 'bi-check-circle', 'Processed - Awaiting Payment'],
                    'paid' => ['badge-green', 'bi-check-circle-fill', 'Paid'],
                    'cancelled' => ['badge-red', 'bi-x-circle', 'Cancelled'],
                    default => ['badge-gray', 'bi-info-circle', 'Unknown']
                };
            ?>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge-soft <?= $statusColor[0] ?>" style="font-size: 13px; padding: 6px 14px;">
                                <i class="bi <?= $statusColor[1] ?>"></i> <?= $statusColor[2] ?>
                            </span>
                            <code><?= e($thisMonth['run_code']) ?></code>
                        </div>
                        <div class="row g-3 mt-2">
                            <div class="col-auto">
                                <small class="text-muted d-block">Employees</small>
                                <strong style="font-size: 18px;"><?= $thisMonth['total_employees'] ?></strong>
                            </div>
                            <div class="col-auto">
                                <small class="text-muted d-block">Total Gross</small>
                                <strong style="font-size: 18px; color: #2563EB;">₹<?= number_format($thisMonth['total_gross']) ?></strong>
                            </div>
                            <div class="col-auto">
                                <small class="text-muted d-block">Deductions</small>
                                <strong style="font-size: 18px; color: #dc2626;">₹<?= number_format($thisMonth['total_deductions']) ?></strong>
                            </div>
                            <div class="col-auto">
                                <small class="text-muted d-block">Net Payout</small>
                                <strong style="font-size: 18px; color: #059669;">₹<?= number_format($thisMonth['total_net']) ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="payroll-run-view.php?id=<?= $thisMonth['id'] ?>" class="btn btn-primary">
                            <i class="bi bi-eye"></i> View Details
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="bi bi-calendar-x" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 12px;"></i>
                    <h5 style="color: #475569;">No payroll run for <?= date('F Y') ?></h5>
                    <p class="text-muted">Start the monthly payroll processing</p>
                    <a href="payroll-run.php" class="btn btn-primary mt-2">
                        <i class="bi bi-play-circle-fill"></i> Start Payroll Run
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Two Columns -->
    <div class="row g-3">

        <!-- Recent Runs -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Recent Payroll Runs</h5>
                    <a href="payroll-runs.php" style="font-size: 13px; color: #2563EB; text-decoration: none; font-weight: 700;">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentRuns)): ?>
                        <div class="text-center py-5 text-muted">No payroll runs yet</div>
                    <?php else: foreach ($recentRuns as $run): 
                        $statusColor = match($run['status']) {
                            'paid' => 'badge-green', 'processed' => 'badge-blue',
                            'processing' => 'badge-amber', 'draft' => 'badge-gray',
                            'cancelled' => 'badge-red', default => 'badge-gray'
                        };
                    ?>
                        <a href="payroll-run-view.php?id=<?= $run['id'] ?>" 
                           class="d-flex align-items-center justify-content-between p-3 border-bottom text-decoration-none text-dark"
                           style="transition: background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                            <div>
                                <div style="font-weight: 700;"><?= date('F Y', mktime(0,0,0,$run['month'],1,$run['year'])) ?></div>
                                <small class="text-muted">
                                    <code><?= e($run['run_code']) ?></code> • 
                                    <?= $run['total_employees'] ?> employees
                                </small>
                            </div>
                            <div class="text-end">
                                <div style="font-weight: 800; color: #059669;">₹<?= number_format($run['total_net']) ?></div>
                                <span class="badge-soft <?= $statusColor ?>" style="font-size: 10px;"><?= ucfirst($run['status']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Earners -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-trophy-fill"></i> Top Earners</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topEarners)): ?>
                        <div class="text-center py-5 text-muted">No salary structures yet</div>
                    <?php else: foreach ($topEarners as $i => $emp): ?>
                        <div class="d-flex align-items-center gap-3 p-3 border-bottom">
                            <div style="width: 32px; height: 32px; border-radius: 50%; background: <?= ['#f59e0b','#94a3b8','#b45309','#cbd5e1','#cbd5e1'][$i] ?>; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px;">
                                <?= $i + 1 ?>
                            </div>
                            <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" class="rounded-circle" width="36" height="36">
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-weight: 600; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($emp['full_name']) ?></div>
                                <small class="text-muted"><?= e($emp['dept_name'] ?? '—') ?></small>
                            </div>
                            <div style="font-weight: 800; color: #059669; font-size: 13.5px;">
                                ₹<?= number_format($emp['gross_salary'] / 1000, 1) ?>K
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
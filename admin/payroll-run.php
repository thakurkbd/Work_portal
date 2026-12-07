<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.edit');

// Get employees with structures
$employees = $pdo->query("
    SELECT u.id, u.full_name, u.employee_code, u.avatar,
           d.name AS dept_name,
           ss.id AS structure_id, ss.gross_salary, ss.net_salary
    FROM users u
    INNER JOIN salary_structures ss ON ss.user_id = u.id AND ss.is_active = 1
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE u.deleted_at IS NULL AND u.is_active = 1
    ORDER BY u.full_name
")->fetchAll();

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_run') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $month = (int)$_POST['month'];
    $year = (int)$_POST['year'];
    $paymentDate = $_POST['payment_date'] ?? date('Y-m-t');
    $workingDays = (int)($_POST['working_days'] ?? 22);

    try {
        // Check if run exists
        $check = $pdo->prepare("SELECT id FROM payroll_runs WHERE month = ? AND year = ?");
        $check->execute([$month, $year]);
        if ($check->fetch()) {
            throw new Exception("Payroll run for " . date('F Y', mktime(0,0,0,$month,1,$year)) . " already exists");
        }

        $pdo->beginTransaction();

        // Create run
        $runCode = 'PR-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . time();
        $periodStart = date('Y-m-01', mktime(0,0,0,$month,1,$year));
        $periodEnd = date('Y-m-t', mktime(0,0,0,$month,1,$year));

        $pdo->prepare("
            INSERT INTO payroll_runs 
            (run_code, month, year, period_start, period_end, payment_date, total_employees, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'processing', ?)
        ")->execute([
            $runCode, $month, $year, $periodStart, $periodEnd, $paymentDate,
            count($employees), $_SESSION['user_id']
        ]);
        $runId = $pdo->lastInsertId();

        $totalGross = 0;
        $totalDeductions = 0;
        $totalNet = 0;

        // Generate payslips
        foreach ($employees as $emp) {
            // Get structure items
            $stmt = $pdo->prepare("
                SELECT ssi.*, sc.name, sc.code, sc.type
                FROM salary_structure_items ssi
                JOIN salary_components sc ON ssi.component_id = sc.id
                WHERE ssi.structure_id = ?
            ");
            $stmt->execute([$emp['structure_id']]);
            $items = $stmt->fetchAll();

            $gross = 0;
            $deductions = 0;
            $basic = 0;

            foreach ($items as $item) {
                if ($item['type'] === 'earning') $gross += $item['amount'];
                else $deductions += $item['amount'];
                if ($item['code'] === 'BASIC') $basic = $item['amount'];
            }

            $net = $gross - $deductions;
            $totalGross += $gross;
            $totalDeductions += $deductions;
            $totalNet += $net;

            // Payslip number
            $payslipNum = 'PS-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($emp['id'], 4, '0', STR_PAD_LEFT);

            // Insert payslip
            $pdo->prepare("
                INSERT INTO payslips 
                (payslip_number, payroll_run_id, user_id, month, year, period_start, period_end, payment_date,
                 working_days, present_days, basic, gross_earnings, total_deductions, net_pay, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'generated')
            ")->execute([
                $payslipNum, $runId, $emp['id'], $month, $year,
                $periodStart, $periodEnd, $paymentDate,
                $workingDays, $workingDays, $basic, $gross, $deductions, $net
            ]);
            $payslipId = $pdo->lastInsertId();

            // Insert items
            $stmtItem = $pdo->prepare("
                INSERT INTO payslip_items 
                (payslip_id, component_id, component_name, component_code, type, amount)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            foreach ($items as $item) {
                $stmtItem->execute([
                    $payslipId, $item['component_id'], $item['name'],
                    $item['code'], $item['type'], $item['amount']
                ]);
            }
        }

        // Update run totals
        $pdo->prepare("
            UPDATE payroll_runs 
            SET total_employees = ?, total_gross = ?, total_deductions = ?, total_net = ?,
                status = 'processed', processed_by = ?, processed_at = NOW()
            WHERE id = ?
        ")->execute([count($employees), $totalGross, $totalDeductions, $totalNet, $_SESSION['user_id'], $runId]);

        $pdo->commit();

        flash_success("Payroll processed! " . count($employees) . " payslips generated. Net payout: ₹" . number_format($totalNet));
        redirect("payroll-run-view.php?id=$runId");

    } catch (Exception $e) {
        $pdo->rollBack();
        flash_error('Error: ' . $e->getMessage());
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Run Monthly Payroll</h1>
            <p>Generate payslips for all employees with active salary structures</p>
        </div>
        <a href="payroll.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-calendar-check"></i> Payroll Period</h5></div>
                <div class="card-body">
                    <form method="POST" id="payrollForm">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="create_run">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Month *</label>
                                <select name="month" class="form-select" required>
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <option value="<?= $m ?>" <?= $m == (int)date('n') ? 'selected' : '' ?>>
                                            <?= date('F', mktime(0,0,0,$m,1)) ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Year *</label>
                                <select name="year" class="form-select" required>
                                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 1; $y++): ?>
                                        <option value="<?= $y ?>" <?= $y == (int)date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Date</label>
                                <input type="date" name="payment_date" class="form-control" 
                                       value="<?= date('Y-m-t') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Working Days</label>
                                <input type="number" name="working_days" class="form-control" 
                                       value="22" min="1" max="31">
                            </div>
                        </div>

                        <hr class="my-4">

                        <h6 class="mb-3">Employees to be included (<?= count($employees) ?>):</h6>

                        <?php if (empty($employees)): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle-fill"></i> 
                                No employees with active salary structures. 
                                <a href="salary-structure.php">Set up salary structures first</a>.
                            </div>
                        <?php else: ?>
                            <div style="max-height: 400px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <?php foreach ($employees as $emp): ?>
                                    <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" 
                                                 class="rounded-circle" width="36" height="36">
                                            <div>
                                                <div style="font-weight: 600; font-size: 13.5px;"><?= e($emp['full_name']) ?></div>
                                                <small class="text-muted"><?= e($emp['employee_code'] ?? '—') ?></small>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div style="font-weight: 700; color: #059669;">₹<?= number_format($emp['net_salary']) ?></div>
                                            <small class="text-muted">Net</small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mt-3 p-3" style="background: linear-gradient(135deg, #eff6ff, #e0e7ff); border-radius: 10px;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span style="font-weight: 700; color: #1e40af;">Total Net Payout:</span>
                                    <span style="font-size: 22px; font-weight: 800; color: #1e40af;">
                                        ₹<?= number_format(array_sum(array_column($employees, 'net_salary'))) ?>
                                    </span>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mt-3"
                                    onclick="return confirm('Generate payslips for <?= count($employees) ?> employees? This cannot be undone.');">
                                <i class="bi bi-play-circle-fill"></i> Generate Payslips
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card" style="background: linear-gradient(135deg, #1B365D, #2563EB); color: white;">
                <div class="card-body">
                    <i class="bi bi-info-circle-fill" style="font-size: 32px; opacity: 0.8;"></i>
                    <h5 style="color: white; margin-top: 12px;">How it works</h5>
                    <ol style="opacity: 0.9; padding-left: 20px; margin: 0; font-size: 13.5px; line-height: 1.8;">
                        <li>All employees with active salary structures will be included</li>
                        <li>Payslips will be auto-generated based on structure</li>
                        <li>Net salary = Gross earnings - Total deductions</li>
                        <li>You can review before marking as paid</li>
                        <li>Bulk print or email payslips anytime</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
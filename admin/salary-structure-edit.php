<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.edit');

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

// Get existing structure
$stmt = $pdo->prepare("SELECT * FROM salary_structures WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$structure = $stmt->fetch();

// Existing items
$existingItems = [];
if ($structure) {
    $stmt = $pdo->prepare("
        SELECT ssi.*, sc.code 
        FROM salary_structure_items ssi
        JOIN salary_components sc ON ssi.component_id = sc.id
        WHERE ssi.structure_id = ?
    ");
    $stmt->execute([$structure['id']]);
    foreach ($stmt->fetchAll() as $item) {
        $existingItems[$item['code']] = $item;
    }
}

// Get all active components
$components = $pdo->query("
    SELECT * FROM salary_components 
    WHERE is_active = 1 
    ORDER BY type DESC, sort_order, id
")->fetchAll();

$earnings = array_filter($components, fn($c) => $c['type'] === 'earning');
$deductions = array_filter($components, fn($c) => $c['type'] === 'deduction');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $basicSalary = (float)($_POST['basic'] ?? 0);
    $effectiveFrom = $_POST['effective_from'] ?? date('Y-m-d');
    $paymentMode = $_POST['payment_mode'] ?? 'bank_transfer';
    $bankName = trim($_POST['bank_name'] ?? '');
    $accountNumber = trim($_POST['account_number'] ?? '');
    $ifscCode = trim($_POST['ifsc_code'] ?? '');
    $panNumber = trim($_POST['pan_number'] ?? '');
    $pfNumber = trim($_POST['pf_number'] ?? '');

    try {
        $pdo->beginTransaction();

        // Deactivate old structures
        if ($structure) {
            $pdo->prepare("UPDATE salary_structures SET is_active = 0 WHERE user_id = ?")->execute([$userId]);
        }

        // Insert new structure (temporary, will update totals after)
        $pdo->prepare("
            INSERT INTO salary_structures 
            (user_id, ctc, gross_salary, net_salary, effective_from, payment_mode,
             bank_name, account_number, ifsc_code, pan_number, pf_number, is_active, created_by)
            VALUES (?, 0, 0, 0, ?, ?, ?, ?, ?, ?, ?, 1, ?)
        ")->execute([
            $userId, $effectiveFrom, $paymentMode,
            $bankName ?: null, $accountNumber ?: null, $ifscCode ?: null,
            $panNumber ?: null, $pfNumber ?: null, $_SESSION['user_id']
        ]);

        $structureId = $pdo->lastInsertId();

        // Calculate component values
        $componentValues = [];
        $grossTotal = 0;
        $deductionTotal = 0;

        foreach ($earnings as $c) {
            $value = 0;
            if ($c['calculation_type'] === 'percentage') {
                $base = ($c['percentage_of'] === 'BASIC') ? $basicSalary : 0;
                $value = ($c['default_value'] / 100) * $base;
            } else {
                $value = (float)($_POST['components'][$c['id']] ?? $c['default_value']);
            }
            if ($c['code'] === 'BASIC') $value = $basicSalary;
            $componentValues[$c['id']] = $value;
            $grossTotal += $value;
        }

        // Now calculate deductions
        foreach ($deductions as $c) {
            $value = 0;
            if ($c['calculation_type'] === 'percentage') {
                if ($c['percentage_of'] === 'BASIC') $base = $basicSalary;
                elseif ($c['percentage_of'] === 'GROSS') $base = $grossTotal;
                else $base = $grossTotal;
                $value = ($c['default_value'] / 100) * $base;
            } else {
                $value = (float)($_POST['components'][$c['id']] ?? $c['default_value']);
            }
            $componentValues[$c['id']] = $value;
            $deductionTotal += $value;
        }

        $netSalary = $grossTotal - $deductionTotal;
        $ctc = $grossTotal * 12;

        // Insert structure items
        $stmt = $pdo->prepare("
            INSERT INTO salary_structure_items (structure_id, component_id, amount, percentage)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($componentValues as $compId => $amount) {
            $comp = current(array_filter($components, fn($c) => $c['id'] == $compId));
            $pct = $comp['calculation_type'] === 'percentage' ? $comp['default_value'] : null;
            $stmt->execute([$structureId, $compId, $amount, $pct]);
        }

        // Update structure totals
        $pdo->prepare("
            UPDATE salary_structures 
            SET gross_salary = ?, net_salary = ?, ctc = ?
            WHERE id = ?
        ")->execute([$grossTotal, $netSalary, $ctc, $structureId]);

        if (function_exists('log_audit')) {
            log_audit('create', 'salary', 'salary_structure', $structureId, null, [
                'user_id' => $userId,
                'basic' => $basicSalary,
                'gross' => $grossTotal,
                'net' => $netSalary
            ], "Salary structure set for {$emp['full_name']}");
        }

        $pdo->commit();
        flash_success("Salary structure saved! Gross: ₹" . number_format($grossTotal) . " | Net: ₹" . number_format($netSalary));
        redirect("salary-structure-edit.php?user_id=$userId");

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
            <h1>Salary Structure Setup</h1>
            <p><?= e($emp['full_name']) ?> — <?= e($emp['employee_code'] ?? '') ?></p>
        </div>
        <a href="salary-structure.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <form method="POST" id="salaryForm">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="row g-3">

            <!-- Left: Employee + Bank -->
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" 
                             class="rounded-circle mb-3" width="80" height="80">
                        <h4 class="mb-1"><?= e($emp['full_name']) ?></h4>
                        <p class="text-muted small mb-2"><?= e($emp['designation'] ?? '—') ?></p>
                        <span class="badge-soft badge-blue"><?= e($emp['dept_name'] ?? '—') ?></span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Bank & Tax Info</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Effective From</label>
                            <input type="date" name="effective_from" class="form-control"
                                   value="<?= e($structure['effective_from'] ?? date('Y-m-d')) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Mode</label>
                            <select name="payment_mode" class="form-select">
                                <?php foreach (['bank_transfer','cash','cheque','upi'] as $pm): ?>
                                    <option value="<?= $pm ?>" <?= ($structure['payment_mode'] ?? 'bank_transfer') === $pm ? 'selected' : '' ?>>
                                        <?= ucwords(str_replace('_', ' ', $pm)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control"
                                   value="<?= e($structure['bank_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-control"
                                   value="<?= e($structure['account_number'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="ifsc_code" class="form-control"
                                   value="<?= e($structure['ifsc_code'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">PAN Number</label>
                            <input type="text" name="pan_number" class="form-control" style="text-transform: uppercase;"
                                   value="<?= e($structure['pan_number'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">PF Number</label>
                            <input type="text" name="pf_number" class="form-control"
                                   value="<?= e($structure['pf_number'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Salary Components -->
            <div class="col-lg-8">

                <!-- Basic Salary -->
                <div class="card mb-3" style="background: linear-gradient(135deg, #eff6ff, #e0e7ff); border-color: #bfdbfe;">
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label" style="font-weight: 700; color: #1e40af;">Basic Salary (Monthly)</label>
                                <div class="input-group">
                                    <span class="input-group-text" style="background: #fff;">₹</span>
                                    <input type="number" name="basic" id="basicSalary" class="form-control" 
                                           step="100" min="0" style="font-size: 20px; font-weight: 700;"
                                           value="<?= e($existingItems['BASIC']['amount'] ?? 0) ?>" 
                                           oninput="recalcAll()" required>
                                </div>
                                <small class="text-muted">Base for all percentage-based components</small>
                            </div>
                            <div class="col-md-6">
                                <div style="padding: 12px; background: rgba(255,255,255,0.6); border-radius: 10px;">
                                    <div style="font-size: 12px; color: #1e40af; font-weight: 600;">CTC (Annual)</div>
                                    <div style="font-size: 24px; font-weight: 800; color: #1e40af;" id="ctcPreview">₹0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Earnings -->
                <div class="card mb-3">
                    <div class="card-header" style="background: #d1fae5;">
                        <h5 class="card-title mb-0" style="color: #065f46;">
                            <i class="bi bi-plus-circle-fill"></i> Earnings
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-wrapper">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Component</th>
                                        <th>Type</th>
                                        <th style="width: 180px;" class="text-end">Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($earnings as $c): 
                                    $existingAmount = $existingItems[$c['code']]['amount'] ?? null;
                                ?>
                                    <tr>
                                        <td><strong><?= e($c['name']) ?></strong> <code style="font-size: 10px;"><?= e($c['code']) ?></code></td>
                                        <td>
                                            <?php if ($c['calculation_type'] === 'percentage'): ?>
                                                <span class="badge-soft badge-blue"><?= e($c['default_value']) ?>% of <?= e($c['percentage_of']) ?></span>
                                            <?php else: ?>
                                                <span class="badge-soft badge-gray">Fixed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($c['calculation_type'] === 'fixed'): ?>
                                                <input type="number" name="components[<?= $c['id'] ?>]" 
                                                       class="form-control form-control-sm text-end earning-input"
                                                       step="0.01" min="0"
                                                       data-default="<?= $c['default_value'] ?>"
                                                       value="<?= e($existingAmount ?? $c['default_value']) ?>"
                                                       oninput="recalcAll()">
                                            <?php else: ?>
                                                <input type="text" name="components[<?= $c['id'] ?>]"
                                                       class="form-control form-control-sm text-end" readonly
                                                       data-percent="<?= $c['default_value'] ?>"
                                                       data-of="<?= $c['percentage_of'] ?>"
                                                       value="0">
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot style="background: #f0fdf4;">
                                    <tr>
                                        <td colspan="2" style="text-align: right; font-weight: 700; padding: 14px 20px;">Total Gross:</td>
                                        <td class="text-end" style="font-weight: 800; font-size: 16px; color: #059669; padding: 14px 20px;" id="grossTotal">
                                            ₹0
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Deductions -->
                <div class="card mb-3">
                    <div class="card-header" style="background: #fee2e2;">
                        <h5 class="card-title mb-0" style="color: #991b1b;">
                            <i class="bi bi-dash-circle-fill"></i> Deductions
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-wrapper">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Component</th>
                                        <th>Type</th>
                                        <th style="width: 180px;" class="text-end">Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($deductions as $c): 
                                    $existingAmount = $existingItems[$c['code']]['amount'] ?? null;
                                ?>
                                    <tr>
                                        <td><strong><?= e($c['name']) ?></strong> <code style="font-size: 10px;"><?= e($c['code']) ?></code></td>
                                        <td>
                                            <?php if ($c['calculation_type'] === 'percentage'): ?>
                                                <span class="badge-soft badge-blue"><?= e($c['default_value']) ?>% of <?= e($c['percentage_of']) ?></span>
                                            <?php else: ?>
                                                <span class="badge-soft badge-gray">Fixed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($c['calculation_type'] === 'fixed'): ?>
                                                <input type="number" name="components[<?= $c['id'] ?>]" 
                                                       class="form-control form-control-sm text-end deduction-input"
                                                       step="0.01" min="0"
                                                       data-default="<?= $c['default_value'] ?>"
                                                       value="<?= e($existingAmount ?? $c['default_value']) ?>"
                                                       oninput="recalcAll()">
                                            <?php else: ?>
                                                <input type="text" name="components[<?= $c['id'] ?>]"
                                                       class="form-control form-control-sm text-end" readonly
                                                       data-percent="<?= $c['default_value'] ?>"
                                                       data-of="<?= $c['percentage_of'] ?>"
                                                       value="0">
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot style="background: #fef2f2;">
                                    <tr>
                                        <td colspan="2" style="text-align: right; font-weight: 700; padding: 14px 20px;">Total Deductions:</td>
                                        <td class="text-end" style="font-weight: 800; font-size: 16px; color: #dc2626; padding: 14px 20px;" id="deductionTotal">
                                            ₹0
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Net Salary -->
                <div class="card mb-3" style="background: linear-gradient(135deg, #065f46, #10b981); border: none;">
                    <div class="card-body text-white">
                        <div class="row align-items-center">
                            <div class="col">
                                <div style="font-size: 13px; opacity: 0.9; font-weight: 600;">NET SALARY (Monthly)</div>
                                <div style="font-size: 14px; opacity: 0.8; margin-top: 4px;">Gross - Deductions</div>
                            </div>
                            <div class="col-auto text-end">
                                <div style="font-size: 36px; font-weight: 900; letter-spacing: -1px;" id="netTotal">₹0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Save Salary Structure
                        </button>
                        <a href="salary-structure.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/salary-structure-edit.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
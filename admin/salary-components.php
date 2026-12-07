<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'code' => strtoupper(trim($_POST['code'] ?? '')),
        'type' => $_POST['type'] ?? 'earning',
        'calculation_type' => $_POST['calculation_type'] ?? 'fixed',
        'percentage_of' => $_POST['percentage_of'] ?? null,
        'default_value' => (float)($_POST['default_value'] ?? 0),
        'is_taxable' => isset($_POST['is_taxable']) ? 1 : 0,
        'is_statutory' => isset($_POST['is_statutory']) ? 1 : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'description' => trim($_POST['description'] ?? ''),
    ];

    if (empty($data['name']) || empty($data['code'])) {
        flash_error('Name and code are required');
    } else {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE salary_components SET 
                        name=?, code=?, type=?, calculation_type=?, percentage_of=?, default_value=?,
                        is_taxable=?, is_statutory=?, is_active=?, sort_order=?, description=?
                    WHERE id=?
                ")->execute([...array_values($data), $id]);
                flash_success('Component updated!');
            } else {
                $pdo->prepare("
                    INSERT INTO salary_components 
                    (name, code, type, calculation_type, percentage_of, default_value,
                     is_taxable, is_statutory, is_active, sort_order, description)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)
                ")->execute(array_values($data));
                flash_success('Component added!');
            }
            redirect('salary-components.php');
        } catch (Exception $e) {
            flash_error('Error: ' . $e->getMessage());
        }
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    // Check if used
    $used = $pdo->prepare("SELECT COUNT(*) FROM salary_structure_items WHERE component_id = ?");
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) {
        flash_error('Cannot delete - used in salary structures');
    } else {
        $pdo->prepare("DELETE FROM salary_components WHERE id = ?")->execute([$id]);
        flash_success('Component deleted!');
    }
    redirect('salary-components.php');
}

$components = $pdo->query("
    SELECT sc.*, (SELECT COUNT(*) FROM salary_structure_items WHERE component_id = sc.id) AS usage_count
    FROM salary_components sc
    ORDER BY type DESC, sort_order, id
")->fetchAll();

$editId = (int)($_GET['edit'] ?? 0);
$editComp = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM salary_components WHERE id = ?");
    $stmt->execute([$editId]);
    $editComp = $stmt->fetch();
}

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Salary Components</h1>
            <p>Manage earnings and deduction components</p>
        </div>
        <a href="payroll.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back to Payroll</a>
    </div>

    <div class="row g-3">
        <!-- Add/Edit Form -->
        <div class="col-lg-4">
            <div class="card" style="position: sticky; top: 80px;">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?= $editComp ? 'Edit Component' : 'Add Component' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= $editComp['id'] ?? 0 ?>">

                        <div class="mb-3">
                            <label class="form-label">Component Name *</label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?= e($editComp['name'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Code *</label>
                            <input type="text" name="code" class="form-control" required style="text-transform: uppercase;"
                                   value="<?= e($editComp['code'] ?? '') ?>" placeholder="e.g. HRA">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select">
                                    <option value="earning" <?= ($editComp['type'] ?? '') === 'earning' ? 'selected' : '' ?>>Earning</option>
                                    <option value="deduction" <?= ($editComp['type'] ?? '') === 'deduction' ? 'selected' : '' ?>>Deduction</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Calculation</label>
                                <select name="calculation_type" class="form-select" onchange="toggleCalc(this.value)">
                                    <option value="fixed" <?= ($editComp['calculation_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed Amount</option>
                                    <option value="percentage" <?= ($editComp['calculation_type'] ?? '') === 'percentage' ? 'selected' : '' ?>>% of Basic/Gross</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3" id="percentageOfWrap" style="display: <?= ($editComp['calculation_type'] ?? '') === 'percentage' ? 'block' : 'none' ?>;">
                            <label class="form-label">Percentage Of</label>
                            <select name="percentage_of" class="form-select">
                                <option value="BASIC" <?= ($editComp['percentage_of'] ?? '') === 'BASIC' ? 'selected' : '' ?>>Basic Salary</option>
                                <option value="GROSS" <?= ($editComp['percentage_of'] ?? '') === 'GROSS' ? 'selected' : '' ?>>Gross Salary</option>
                                <option value="CTC" <?= ($editComp['percentage_of'] ?? '') === 'CTC' ? 'selected' : '' ?>>CTC</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" id="defaultValueLabel">
                                <?= ($editComp['calculation_type'] ?? '') === 'percentage' ? 'Percentage (%)' : 'Default Amount (₹)' ?>
                            </label>
                            <input type="number" name="default_value" class="form-control" step="0.01" min="0"
                                   value="<?= e($editComp['default_value'] ?? 0) ?>">
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_taxable" class="form-check-input" id="taxable"
                                       <?= ($editComp['is_taxable'] ?? 1) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="taxable">Taxable</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_statutory" class="form-check-input" id="statutory"
                                       <?= ($editComp['is_statutory'] ?? 0) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="statutory">Statutory (PF/ESI/PT)</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_active" class="form-check-input" id="active"
                                       <?= ($editComp['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="active">Active</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= e($editComp['sort_order'] ?? 0) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?= e($editComp['description'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> <?= $editComp ? 'Update' : 'Add' ?> Component
                        </button>
                        <?php if ($editComp): ?>
                            <a href="salary-components.php" class="btn btn-light w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-lg-8">
            <?php 
            $earnings = array_filter($components, fn($c) => $c['type'] === 'earning');
            $deductions = array_filter($components, fn($c) => $c['type'] === 'deduction');
            ?>

            <!-- Earnings -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle-fill text-success"></i> 
                        Earnings (<?= count($earnings) ?>)
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Calculation</th>
                                    <th>Default</th>
                                    <th>Used</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($earnings as $c): ?>
                                <tr>
                                    <td><strong><?= e($c['name']) ?></strong></td>
                                    <td><code><?= e($c['code']) ?></code></td>
                                    <td>
                                        <?php if ($c['calculation_type'] === 'percentage'): ?>
                                            <span class="badge-soft badge-blue"><?= e($c['default_value']) ?>% of <?= e($c['percentage_of']) ?></span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray">Fixed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($c['calculation_type'] === 'fixed'): ?>
                                            ₹<?= number_format($c['default_value']) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-soft badge-blue"><?= $c['usage_count'] ?></span></td>
                                    <td>
                                        <?php if ($c['is_active']): ?>
                                            <span class="badge-soft badge-green">Active</span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="?edit=<?= $c['id'] ?>" class="btn btn-icon-sm"><i class="bi bi-pencil"></i></a>
                                        <?php if ($c['usage_count'] == 0): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this component?');">
                                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                <button class="btn btn-icon-sm danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Deductions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-dash-circle-fill text-danger"></i> 
                        Deductions (<?= count($deductions) ?>)
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Calculation</th>
                                    <th>Default</th>
                                    <th>Used</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($deductions as $c): ?>
                                <tr>
                                    <td><strong><?= e($c['name']) ?></strong></td>
                                    <td><code><?= e($c['code']) ?></code></td>
                                    <td>
                                        <?php if ($c['calculation_type'] === 'percentage'): ?>
                                            <span class="badge-soft badge-blue"><?= e($c['default_value']) ?>% of <?= e($c['percentage_of']) ?></span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray">Fixed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($c['calculation_type'] === 'fixed'): ?>
                                            ₹<?= number_format($c['default_value']) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-soft badge-blue"><?= $c['usage_count'] ?></span></td>
                                    <td>
                                        <?php if ($c['is_active']): ?>
                                            <span class="badge-soft badge-green">Active</span>
                                        <?php else: ?>
                                            <span class="badge-soft badge-gray">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="?edit=<?= $c['id'] ?>" class="btn btn-icon-sm"><i class="bi bi-pencil"></i></a>
                                        <?php if ($c['usage_count'] == 0): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                <button class="btn btn-icon-sm danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/salary-components.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$employees = $pdo->query("
    SELECT u.id, u.full_name, u.employee_code, u.email, u.avatar, u.designation,
           d.name AS dept_name,
           ss.id AS structure_id, ss.gross_salary, ss.net_salary, ss.ctc, ss.effective_from, ss.is_active
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN salary_structures ss ON ss.user_id = u.id AND ss.is_active = 1
    WHERE u.deleted_at IS NULL AND u.is_active = 1
    ORDER BY 
        CASE WHEN ss.id IS NULL THEN 0 ELSE 1 END,
        u.full_name
")->fetchAll();

$withStructure = count(array_filter($employees, fn($e) => !empty($e['structure_id'])));
$withoutStructure = count($employees) - $withStructure;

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
            <h1>Salary Structures</h1>
            <p>Set up employee salaries and components</p>
        </div>
        <a href="payroll.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Total Employees</div>
            <div class="stat-value"><?= count($employees) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">With Structure</div>
            <div class="stat-value"><?= $withStructure ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-label">Pending Setup</div>
            <div class="stat-value"><?= $withoutStructure ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Gross Salary</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" 
                                         class="rounded-circle" width="36" height="36">
                                    <div>
                                        <div style="font-weight: 600;"><?= e($emp['full_name']) ?></div>
                                        <small class="text-muted"><?= e($emp['designation'] ?? '—') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><code><?= e($emp['employee_code'] ?? '—') ?></code></td>
                            <td><small><?= e($emp['dept_name'] ?? '—') ?></small></td>
                            <td>
                                <?php if ($emp['gross_salary']): ?>
                                    <strong style="color: #059669;">₹<?= number_format($emp['gross_salary']) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($emp['net_salary']): ?>
                                    <strong style="color: #2563EB;">₹<?= number_format($emp['net_salary']) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($emp['structure_id'] && $emp['is_active']): ?>
                                    <span class="badge-soft badge-green"><i class="bi bi-check-circle-fill"></i> Active</span>
                                <?php elseif ($emp['structure_id']): ?>
                                    <span class="badge-soft badge-gray">Inactive</span>
                                <?php else: ?>
                                    <span class="badge-soft badge-amber"><i class="bi bi-exclamation-triangle"></i> Setup Required</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="salary-structure-edit.php?user_id=<?= $emp['id'] ?>" 
                                   class="btn btn-icon-sm" title="<?= $emp['structure_id'] ? 'Edit' : 'Setup' ?>">
                                    <i class="bi bi-<?= $emp['structure_id'] ? 'pencil' : 'plus-lg' ?>"></i>
                                </a>
                                <?php if ($emp['structure_id']): ?>
                                    <a href="salary-structure-view.php?user_id=<?= $emp['id'] ?>" 
                                       class="btn btn-icon-sm" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
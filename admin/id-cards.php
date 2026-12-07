<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

// Auto-generate card number if missing
function genCardNumber($userId) {
    return 'WP-' . date('Y') . '-' . str_pad($userId, 4, '0', STR_PAD_LEFT);
}

// Get all employees with card status
$stmt = $pdo->query("
    SELECT u.id, u.employee_code, u.full_name, u.email, u.designation, u.mobile, u.avatar, u.joining_date,
           d.name AS dept_name,
           ic.id AS card_id, ic.card_number, ic.issue_date, ic.expiry_date, ic.is_active AS card_active,
           ic.blood_group, ic.emergency_contact_name, ic.emergency_contact_phone
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN employee_id_cards ic ON ic.user_id = u.id
    WHERE u.deleted_at IS NULL AND u.is_active = 1
    ORDER BY u.full_name ASC
");
$employees = $stmt->fetchAll();

// Stats
$totalEmp = count($employees);
$withCard = count(array_filter($employees, fn($e) => !empty($e['card_id'])));
$withoutCard = $totalEmp - $withCard;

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

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Employee ID Cards</h1>
            <p>Generate and manage employee identity cards</p>
        </div>
        <a href="id-card-bulk.php" class="btn btn-primary">
            <i class="bi bi-printer"></i> Bulk Generate
        </a>
    </div>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Total Employees</div>
            <div class="stat-value"><?= $totalEmp ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-person-vcard-fill"></i></div>
            <div class="stat-label">Cards Issued</div>
            <div class="stat-value"><?= $withCard ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= $withoutCard ?></div>
        </div>
    </div>

    <!-- Employees Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-people-fill"></i> All Employees
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Card Status</th>
                            <th>Card #</th>
                            <th>Expiry</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>" 
                                         class="rounded-circle" width="36" height="36" alt="">
                                    <div>
                                        <div style="font-weight:600;"><?= e($emp['full_name']) ?></div>
                                        <small class="text-muted"><?= e($emp['designation'] ?? '—') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><code><?= e($emp['employee_code'] ?? '—') ?></code></td>
                            <td><small><?= e($emp['dept_name'] ?? '—') ?></small></td>
                            <td>
                                <?php if (!empty($emp['card_id']) && $emp['card_active']): ?>
                                    <span class="badge-soft badge-green"><i class="bi bi-check-circle-fill"></i> Issued</span>
                                <?php else: ?>
                                    <span class="badge-soft badge-gray"><i class="bi bi-clock"></i> Not Issued</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($emp['card_number'])): ?>
                                    <code><?= e($emp['card_number']) ?></code>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($emp['expiry_date'])): ?>
                                    <small><?= date('d M Y', strtotime($emp['expiry_date'])) ?></small>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="id-card-generate.php?user_id=<?= $emp['id'] ?>" 
                                   class="btn btn-icon-sm" title="Generate/Edit">
                                    <i class="bi bi-<?= !empty($emp['card_id']) ? 'pencil' : 'plus-lg' ?>"></i>
                                </a>
                                <?php if (!empty($emp['card_id'])): ?>
                                    <a href="id-card-print.php?user_id=<?= $emp['id'] ?>" target="_blank" 
                                       class="btn btn-icon-sm" title="Print">
                                        <i class="bi bi-printer"></i>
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
<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('department.view');

$departments = $pdo->query("
    SELECT d.*, 
           u.full_name AS head_name,
           (SELECT COUNT(*) FROM users WHERE department_id = d.id AND deleted_at IS NULL) AS employee_count,
           (SELECT COUNT(*) FROM tasks WHERE department_id = d.id) AS task_count,
           (SELECT COUNT(*) FROM tasks t 
            LEFT JOIN statuses s ON t.status_id = s.id
            WHERE t.department_id = d.id AND s.name = 'Completed') AS completed_count
    FROM departments d
    LEFT JOIN users u ON d.head_employee_id = u.id
    ORDER BY d.sort_order, d.name
")->fetchAll();

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Departments</h1>
            <p>Manage organization departments and their heads</p>
        </div>
        <?php if (can('department.manage')): ?>
            <a href="department-add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Department
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-3">
        <?php if (empty($departments)): ?>
            <div class="col-12">
                <div class="card"><div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-building" style="font-size:48px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                    No departments yet
                </div></div>
            </div>
        <?php else: foreach ($departments as $d):
            $pct = $d['task_count'] > 0 ? round(($d['completed_count']/$d['task_count'])*100, 1) : 0;
        ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1"><?= e($d['name']) ?></h5>
                                <small class="text-muted"><?= e($d['code'] ?? '—') ?></small>
                            </div>
                            <?php if ($d['is_active']): ?>
                                <span class="badge-soft badge-green">Active</span>
                            <?php else: ?>
                                <span class="badge-soft badge-gray">Inactive</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($d['head_name']): ?>
                            <div class="mb-3 small">
                                <i class="bi bi-person-badge me-1 text-muted"></i>
                                Head: <strong><?= e($d['head_name']) ?></strong>
                            </div>
                        <?php endif; ?>

                        <div class="row text-center g-2 mb-3">
                            <div class="col-4">
                                <div style="font-weight:700;font-size:20px;"><?= $d['employee_count'] ?></div>
                                <small class="text-muted">Employees</small>
                            </div>
                            <div class="col-4">
                                <div style="font-weight:700;font-size:20px;"><?= $d['task_count'] ?></div>
                                <small class="text-muted">Tasks</small>
                            </div>
                            <div class="col-4">
                                <div style="font-weight:700;font-size:20px;color:#059669;"><?= $d['completed_count'] ?></div>
                                <small class="text-muted">Done</small>
                            </div>
                        </div>

                        <div class="progress-modern mb-2">
                            <div class="progress-fill" style="width:<?= $pct ?>%"></div>
                        </div>
                        <small class="text-muted"><?= $pct ?>% completion rate</small>
                    </div>

                    <?php if (can('department.manage')): ?>
                    <div class="card-footer bg-white d-flex gap-2">
                        <a href="department-edit.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-light flex-fill">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <button class="btn btn-sm btn-light text-danger" 
                                onclick="deleteDept(<?= $d['id'] ?>, '<?= e($d['name']) ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<script>
function deleteDept(id, name) {
    if (!confirm(`Delete department "${name}"? Employees will be unassigned.`)) return;
    fetch('api/department-delete.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&csrf=<?= csrf_token() ?>'
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) { window.showToast('✅ ' + d.message, 'success'); setTimeout(()=>location.reload(),800); }
        else window.showToast('❌ ' + d.message, 'danger');
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
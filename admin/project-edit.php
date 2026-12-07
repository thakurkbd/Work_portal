<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('project.edit');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { flash_error('Project not found'); redirect('projects.php'); }

$errors = [];
$data = $project;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['name','description','client_name','department_id','manager_id','start_date','end_date','budget','status','priority','color','tags'] as $f) {
        $data[$f] = trim($_POST[$f] ?? '');
    }
    $errors = validation_errors($data, ['name' => ['required','min:3','max:200']]);

    if (empty($errors)) {
        $pdo->prepare("
            UPDATE projects SET name=?, description=?, client_name=?, department_id=?, manager_id=?,
                start_date=?, end_date=?, budget=?, status=?, priority=?, color=?, tags=?
            WHERE id=?
        ")->execute([
            $data['name'], $data['description'] ?: null, $data['client_name'] ?: null,
            $data['department_id'] ? (int)$data['department_id'] : null,
            $data['manager_id'] ? (int)$data['manager_id'] : null,
            $data['start_date'], $data['end_date'] ?: null,
            (float)($data['budget'] ?: 0), $data['status'], $data['priority'],
            $data['color'], $data['tags'] ?: null, $id
        ]);

        log_audit('update', 'project', 'project', $id, $project, $data, "Updated: {$data['name']}");
        flash_success('Project updated!');
        redirect("project-view.php?id=$id");
    }
}

$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, full_name FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between">
        <div><h1>Edit Project</h1><p><?= e($project['project_code']) ?></p></div>
        <a href="project-view.php?id=<?= $id ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Project Name *</label>
                            <input type="text" name="name" class="form-control" value="<?= e($data['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= e($data['description']) ?></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Client</label>
                                <input type="text" name="client_name" class="form-control" value="<?= e($data['client_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Manager</label>
                                <select name="manager_id" class="form-select">
                                    <option value="">Select</option>
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= $data['manager_id']==$u['id']?'selected':'' ?>><?= e($u['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Budget</label>
                                <input type="number" name="budget" class="form-control" step="0.01" value="<?= e($data['budget']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?= e($data['start_date']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?= e($data['end_date']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Tags</label>
                                <input type="text" name="tags" class="form-control" value="<?= e($data['tags']) ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['planning','active','on_hold','completed','cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $data['status']==$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <?php foreach (['low','medium','high','critical'] as $p): ?>
                                    <option value="<?= $p ?>" <?= $data['priority']==$p?'selected':'' ?>><?= ucfirst($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Color</label>
                            <input type="color" name="color" class="form-control form-control-color w-100" value="<?= e($data['color']) ?>">
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
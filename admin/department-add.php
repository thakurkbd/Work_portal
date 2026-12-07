<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('department.manage');

$errors = [];
$data = ['name'=>'','code'=>'','email'=>'','phone'=>'','description'=>'','head_employee_id'=>'','is_active'=>1,'sort_order'=>0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);
    $data['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $errors = validation_errors($data, [
        'name' => ['required', 'min:2', 'max:100'],
        'code' => ['max:20']
    ]);

    if (empty($errors['name'])) {
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $stmt->execute([$data['name']]);
        if ($stmt->fetch()) $errors['name'][] = 'Department name already exists';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO departments (name, code, email, phone, description, head_employee_id, is_active, sort_order, created_by)
                VALUES (?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $data['name'], $data['code'] ?: null, $data['email'] ?: null,
                $data['phone'] ?: null, $data['description'] ?: null,
                $data['head_employee_id'] ? (int)$data['head_employee_id'] : null,
                $data['is_active'], (int)$data['sort_order'], $_SESSION['user_id']
            ]);

            log_audit('create', 'department', 'department', $pdo->lastInsertId(), null, $data, "Created department: {$data['name']}");
            flash_success('Department added successfully!');
            redirect('departments.php');
        } catch (Exception $e) {
            $errors['general'][] = $e->getMessage();
        }
    }
}

$employees = $pdo->query("SELECT id, full_name, designation FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div><h1>Add Department</h1><p>Create a new department</p></div>
        <a href="departments.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general'][0]) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Department Name *</label>
                                <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>"
                                       value="<?= e($data['name']) ?>" required>
                                <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name'][0]) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Code</label>
                                <input type="text" name="code" class="form-control" value="<?= e($data['code']) ?>" placeholder="OPS">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= e($data['email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= e($data['phone']) ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Department Head</label>
                                <select name="head_employee_id" class="form-select">
                                    <option value="">None</option>
                                    <?php foreach ($employees as $e): ?>
                                        <option value="<?= $e['id'] ?>" <?= $data['head_employee_id']==$e['id']?'selected':'' ?>>
                                            <?= e($e['full_name']) ?> (<?= e($e['designation'] ?? '—') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="<?= e($data['sort_order']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?= e($data['description']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_active" class="form-check-input" id="isActive" <?= $data['is_active']?'checked':'' ?>>
                                    <label class="form-check-label" for="isActive">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Save Department
                        </button>
                        <a href="departments.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
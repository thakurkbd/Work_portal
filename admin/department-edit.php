<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('department.manage');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$id]);
$dept = $stmt->fetch();
if (!$dept) { flash_error('Department not found'); redirect('departments.php'); }

$errors = [];
$data = $dept;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $v) {
        if (in_array($k, ['name','code','email','phone','description','head_employee_id','sort_order'])) {
            $data[$k] = trim($_POST[$k] ?? '');
        }
    }
    $data['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $errors = validation_errors($data, ['name' => ['required','min:2','max:100']]);

    if (empty($errors['name'])) {
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ? AND id != ?");
        $stmt->execute([$data['name'], $id]);
        if ($stmt->fetch()) $errors['name'][] = 'Department name already exists';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE departments SET name=?, code=?, email=?, phone=?, description=?, 
                       head_employee_id=?, is_active=?, sort_order=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['name'], $data['code'] ?: null, $data['email'] ?: null,
                $data['phone'] ?: null, $data['description'] ?: null,
                $data['head_employee_id'] ? (int)$data['head_employee_id'] : null,
                $data['is_active'], (int)$data['sort_order'], $id
            ]);

            log_audit('update', 'department', 'department', $id, $dept, $data, "Updated department: {$data['name']}");
            flash_success('Department updated successfully!');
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
        <div><h1>Edit Department</h1><p>Update <?= e($dept['name']) ?></p></div>
        <a href="departments.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Department Name *</label>
                                <input type="text" name="name" class="form-control" value="<?= e($data['name']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Code</label>
                                <input type="text" name="code" class="form-control" value="<?= e($data['code']) ?>">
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
                                            <?= e($e['full_name']) ?>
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
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                        <a href="departments.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
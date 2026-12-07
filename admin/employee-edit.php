<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.edit');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { flash_error('Invalid employee ID'); redirect('employees.php'); }

// Fetch
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$employee = $stmt->fetch();
if (!$employee) { flash_error('Employee not found'); redirect('employees.php'); }

$errors = [];
$data = $employee;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fields = ['full_name','email','mobile','designation','role_id','department_id',
               'manager_id','joining_date','date_of_birth','address','emergency_contact'];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');

    $data['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $newPassword = $_POST['password'] ?? '';

    // Validate
    $rules = [
        'full_name' => ['required', 'min:2', 'max:100'],
        'email' => ['required', 'email'],
        'role_id' => ['required', 'numeric'],
        'department_id' => ['required', 'numeric'],
        'joining_date' => ['required', 'date']
    ];
    $errors = validation_errors($data, $rules);

    if ($newPassword) {
        $pwErrors = validate_password_strength($newPassword);
        if (!empty($pwErrors)) $errors['password'] = $pwErrors;
        if ($newPassword !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'][] = 'Passwords do not match';
        }
    }

    // Unique email (excluding self)
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? AND deleted_at IS NULL");
        $stmt->execute([$data['email'], $id]);
        if ($stmt->fetch()) $errors['email'][] = 'Email already in use';
    }

    // Avatar
    $avatarName = $employee['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $check = validate_upload($_FILES['avatar'], ['jpg','jpeg','png','webp'], 2*1024*1024);
        if (!$check['success']) $errors['avatar'][] = $check['message'];
        else {
            $saved = save_upload($_FILES['avatar'], UPLOAD_PATH . '/avatars', 'avatar_');
            if ($saved['success']) {
                if ($avatarName && file_exists(UPLOAD_PATH . '/avatars/' . $avatarName)) {
                    @unlink(UPLOAD_PATH . '/avatars/' . $avatarName);
                }
                $avatarName = $saved['stored_name'];
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $sql = "UPDATE users SET 
                        full_name=?, email=?, mobile=?, role_id=?, department_id=?, 
                        manager_id=?, designation=?, joining_date=?, date_of_birth=?, 
                        address=?, emergency_contact=?, avatar=?, is_active=?
                    WHERE id=?";
            $params = [
                $data['full_name'], $data['email'], $data['mobile'] ?: null,
                (int)$data['role_id'], (int)$data['department_id'],
                $data['manager_id'] ? (int)$data['manager_id'] : null,
                $data['designation'] ?: null, $data['joining_date'],
                $data['date_of_birth'] ?: null, $data['address'] ?: null,
                $data['emergency_contact'] ?: null, $avatarName,
                $data['is_active'], $id
            ];

            if ($newPassword) {
                $sql = str_replace('is_active=?', 'is_active=?, password_hash=?, password_changed_at=NOW()', $sql);
                array_splice($params, -1, 0, [hash_password($newPassword)]);
            }

            $pdo->prepare($sql)->execute($params);

            log_audit('update', 'employee', 'user', $id, $employee, $data, 
                     "Updated employee: {$data['full_name']}");

            $pdo->commit();
            flash_success('Employee updated successfully!');
            redirect("employee-profile.php?id=$id");

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['general'][] = 'Error: ' . $e->getMessage();
        }
    }
}

$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$roles = $pdo->query("SELECT * FROM roles ORDER BY level DESC")->fetchAll();
$managers = $pdo->query("
    SELECT u.id, u.full_name, u.designation FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.is_active = 1 AND u.deleted_at IS NULL AND r.level >= 60 AND u.id != $id
    ORDER BY u.full_name
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Edit Employee</h1>
            <p>Update <?= e($employee['full_name']) ?>'s information</p>
        </div>
        <div class="d-flex gap-2">
            <a href="employee-profile.php?id=<?= $id ?>" class="btn btn-light">
                <i class="bi bi-eye"></i> View
            </a>
            <a href="employees.php" class="btn btn-light">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors['general'] as $err): ?>
                <div><i class="bi bi-exclamation-triangle"></i> <?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-person"></i> Personal Information</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control"
                                       value="<?= e($data['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                                       value="<?= e($data['email']) ?>" required>
                                <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['email'][0]) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control" value="<?= e($data['mobile']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= e($data['date_of_birth']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency Contact</label>
                                <input type="text" name="emergency_contact" class="form-control"
                                       value="<?= e($data['emergency_contact']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= e($data['address']) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-briefcase"></i> Work Information</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select" required>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>>
                                            <?= e($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Designation</label>
                                <input type="text" name="designation" class="form-control"
                                       value="<?= e($data['designation']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <select name="role_id" class="form-select" required>
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?= $r['id'] ?>" <?= $data['role_id']==$r['id']?'selected':'' ?>>
                                            <?= e($r['display_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Manager</label>
                                <select name="manager_id" class="form-select">
                                    <option value="">None</option>
                                    <?php foreach ($managers as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= $data['manager_id']==$m['id']?'selected':'' ?>>
                                            <?= e($m['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Joining Date</label>
                                <input type="date" name="joining_date" class="form-control"
                                       value="<?= e($data['joining_date']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <div class="form-check form-switch mt-2">
                                    <input type="checkbox" name="is_active" class="form-check-input" id="isActive"
                                           <?= $data['is_active']?'checked':'' ?>>
                                    <label class="form-check-label" for="isActive">Active Employee</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-shield-lock"></i> Change Password (Optional)</h5></div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Leave blank to keep current password
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>">
                                <?php if (isset($errors['password'])): ?>
                                    <div class="invalid-feedback">
                                        <?php foreach ($errors['password'] as $pErr): ?><div><?= e($pErr) ?></div><?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-image"></i> Profile Photo</h5></div>
                    <div class="card-body text-center">
                        <div id="avatarPreview" style="width:120px;height:120px;margin:0 auto 12px;border-radius:50%;overflow:hidden;background:#e2e8f0;">
                            <img src="<?= e(get_avatar_url($employee['avatar'], $employee['full_name'])) ?>" 
                                 style="width:100%;height:100%;object-fit:cover;">
                        </div>
                        <input type="file" name="avatar" id="avatarInput" class="form-control" accept="image/*">
                        <small class="text-muted d-block mt-2">JPG, PNG, WebP • Max 2 MB</small>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body">
                        <div class="text-muted small mb-2">
                            <strong>Employee Code:</strong> <?= e($employee['employee_code'] ?? '—') ?><br>
                            <strong>Created:</strong> <?= format_date($employee['created_at']) ?><br>
                            <strong>Last Login:</strong> <?= $employee['last_login_at'] ? time_ago($employee['last_login_at']) : 'Never' ?>
                        </div>
                        <hr>
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                        <a href="employees.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/employee-edit.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
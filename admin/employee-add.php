<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.create');

$errors = [];
$data = [
    'full_name' => '', 'email' => '', 'mobile' => '', 'designation' => '',
    'role_id' => '', 'department_id' => '', 'manager_id' => '',
    'joining_date' => date('Y-m-d'), 'date_of_birth' => '',
    'address' => '', 'emergency_contact' => '', 'is_active' => 1
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Collect
    foreach ($data as $k => $v) {
        $data[$k] = trim($_POST[$k] ?? $v);
    }
    $data['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validate
    $rules = [
        'full_name' => ['required', 'min:2', 'max:100'],
        'email' => ['required', 'email'],
        'mobile' => ['max:20'],
        'role_id' => ['required', 'numeric'],
        'department_id' => ['required', 'numeric'],
        'joining_date' => ['required', 'date']
    ];
    $errors = validation_errors($data, $rules);

    // Password validation
    if (empty($password)) {
        $errors['password'][] = 'Password is required';
    } else {
        $pwErrors = validate_password_strength($password);
        if (!empty($pwErrors)) $errors['password'] = $pwErrors;
        if ($password !== $confirm) $errors['confirm_password'][] = 'Passwords do not match';
    }

    // Email uniqueness
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) $errors['email'][] = 'Email already registered';
    }

    // File upload
    $avatarName = null;
    if (!empty($_FILES['avatar']['name'])) {
        $check = validate_upload($_FILES['avatar'], ['jpg','jpeg','png','webp'], 2*1024*1024);
        if (!$check['success']) {
            $errors['avatar'][] = $check['message'];
        } else {
            $saved = save_upload($_FILES['avatar'], UPLOAD_PATH . '/avatars', 'avatar_');
            if ($saved['success']) $avatarName = $saved['stored_name'];
            else $errors['avatar'][] = $saved['message'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $employeeCode = generate_employee_code();
            $hash = hash_password($password);

            $stmt = $pdo->prepare("
                INSERT INTO users 
                (employee_code, full_name, email, mobile, password_hash, role_id, department_id, 
                 manager_id, designation, joining_date, date_of_birth, address, emergency_contact, 
                 avatar, is_active, is_email_verified, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)
            ");
            $stmt->execute([
                $employeeCode,
                $data['full_name'],
                $data['email'],
                $data['mobile'] ?: null,
                $hash,
                (int)$data['role_id'],
                (int)$data['department_id'],
                $data['manager_id'] ? (int)$data['manager_id'] : null,
                $data['designation'] ?: null,
                $data['joining_date'],
                $data['date_of_birth'] ?: null,
                $data['address'] ?: null,
                $data['emergency_contact'] ?: null,
                $avatarName,
                $data['is_active'],
                $_SESSION['user_id']
            ]);

            $newId = (int)$pdo->lastInsertId();

            log_audit('create', 'employee', 'user', $newId, null, $data, 
                     "Created employee: {$data['full_name']}");

            $pdo->commit();

            flash_success("Employee {$data['full_name']} added successfully! Code: $employeeCode");
            redirect('employees.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['general'][] = 'Database error: ' . $e->getMessage();
        }
    }
}

$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$roles = $pdo->query("SELECT * FROM roles ORDER BY level DESC")->fetchAll();
$managers = $pdo->query("
    SELECT u.id, u.full_name, u.designation, r.level 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.is_active = 1 AND u.deleted_at IS NULL AND r.level >= 60
    ORDER BY u.full_name
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Add New Employee</h1>
            <p>Create a new team member account</p>
        </div>
        <a href="employees.php" class="btn btn-light">
            <i class="bi bi-arrow-left"></i> Back
        </a>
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
                                <input type="text" name="full_name" class="form-control <?= isset($errors['full_name'])?'is-invalid':'' ?>"
                                       value="<?= e($data['full_name']) ?>" required>
                                <?php if (isset($errors['full_name'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['full_name'][0]) ?></div>
                                <?php endif; ?>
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
                                <input type="text" name="mobile" class="form-control"
                                       value="<?= e($data['mobile']) ?>" placeholder="+91 9876543210">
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
                                <label class="form-label">Department <span class="text-danger">*</span></label>
                                <select name="department_id" class="form-select" required>
                                    <option value="">Select Department</option>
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
                                       value="<?= e($data['designation']) ?>" placeholder="e.g. Operations Executive">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role <span class="text-danger">*</span></label>
                                <select name="role_id" class="form-select" required>
                                    <option value="">Select Role</option>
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
                                            <?= e($m['full_name']) ?> (<?= e($m['designation'] ?? 'Manager') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Joining Date <span class="text-danger">*</span></label>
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
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-shield-lock"></i> Login Credentials</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>"
                                       minlength="8" required>
                                <?php if (isset($errors['password'])): ?>
                                    <div class="invalid-feedback">
                                        <?php foreach ($errors['password'] as $pErr): ?>
                                            <div><?= e($pErr) ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <small class="text-muted">Min 8 chars, 1 uppercase, 1 lowercase, 1 number</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password'])?'is-invalid':'' ?>"
                                       required>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['confirm_password'][0]) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-image"></i> Profile Photo</h5></div>
                    <div class="card-body text-center">
                        <div id="avatarPreview" style="width:120px;height:120px;margin:0 auto 12px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                            <i class="bi bi-person" style="font-size:60px;color:#94a3b8;"></i>
                        </div>
                        <input type="file" name="avatar" id="avatarInput" class="form-control" accept="image/*">
                        <small class="text-muted d-block mt-2">JPG, PNG, WebP • Max 2 MB</small>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Create Employee
                        </button>
                        <a href="employees.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/employee-add.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
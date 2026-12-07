<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$errors = [];
$success = '';

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();

    if ($_POST['action'] === 'update_profile') {
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'mobile' => trim($_POST['mobile'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'emergency_contact' => trim($_POST['emergency_contact'] ?? '')
        ];

        $errors = validation_errors($data, ['full_name' => ['required','min:2','max:100']]);

        // Avatar
        $avatarName = $user['avatar'];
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
            $pdo->prepare("UPDATE users SET full_name=?, mobile=?, address=?, emergency_contact=?, avatar=? WHERE id=?")
                ->execute([$data['full_name'], $data['mobile'] ?: null, $data['address'] ?: null, 
                          $data['emergency_contact'] ?: null, $avatarName, $user['id']]);
            flash_success('Profile updated successfully!');
            redirect('profile.php');
        }
    }

    if ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!verify_password($current, $user['password_hash'])) {
            $errors['current_password'][] = 'Current password is incorrect';
        }
        $pwErrors = validate_password_strength($new);
        if (!empty($pwErrors)) $errors['new_password'] = $pwErrors;
        if ($new !== $confirm) $errors['confirm_password'][] = 'Passwords do not match';

        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET password_hash=?, password_changed_at=NOW() WHERE id=?")
                ->execute([hash_password($new), $user['id']]);
            log_audit('update', 'profile', 'user', $user['id'], null, null, 'Password changed');
            flash_success('Password changed successfully!');
            redirect('profile.php');
        }
    }
}

$user = current_user();
$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="page-header">
        <h1>My Profile</h1>
        <p>Manage your account settings and preferences</p>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?= e(get_avatar_url($user['avatar'], $user['full_name'])) ?>" 
                         class="rounded-circle mb-3" width="100" height="100" style="object-fit:cover;border:4px solid #e2e8f0;">
                    <h4 class="mb-1"><?= e($user['full_name']) ?></h4>
                    <p class="text-muted mb-2"><?= e($user['designation'] ?? '—') ?></p>
                    <span class="badge-soft badge-blue"><?= e($user['role_display'] ?? '') ?></span>

                    <hr>
                    <div class="text-start small">
                        <div class="mb-2"><i class="bi bi-envelope me-2 text-muted"></i><?= e($user['email']) ?></div>
                        <div class="mb-2"><i class="bi bi-building me-2 text-muted"></i><?= e($user['department_name'] ?? '—') ?></div>
                        <div class="mb-2"><i class="bi bi-clock-history me-2 text-muted"></i>Last login: <?= $user['last_login_at'] ? time_ago($user['last_login_at']) : 'Now' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Update Profile -->
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-person"></i> Profile Information</h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?= e($user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email (read-only)</label>
                                <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control" value="<?= e($user['mobile']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency Contact</label>
                                <input type="text" name="emergency_contact" class="form-control" value="<?= e($user['emergency_contact']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= e($user['address']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Profile Photo</label>
                                <input type="file" name="avatar" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="bi bi-check-circle"></i> Save Profile
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-shield-lock"></i> Change Password</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control <?= isset($errors['current_password'])?'is-invalid':'' ?>" required>
                                <?php if (isset($errors['current_password'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['current_password'][0]) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required>
                                <small class="text-muted">Min 8 chars, uppercase, lowercase, number</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="bi bi-key"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
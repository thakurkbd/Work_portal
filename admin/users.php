<?php
/**
 * User Management — Admin Panel
 * Uses new bootstrap system
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.view');

$currentUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0;

// ============================================================
// HANDLE ACTIONS
// ============================================================
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (function_exists('verify_csrf')) {
        try { verify_csrf(); } catch (Exception $e) {}
    }

    $action = $_POST['action'] ?? '';

    // ---------- ADD USER ----------
    if ($action === 'add' && can('user.manage')) {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $mobile   = trim($_POST['mobile'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId   = (int)($_POST['role_id'] ?? 0);
        $deptId   = (int)($_POST['department_id'] ?? 0) ?: null;
        $designation = trim($_POST['designation'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        // Validation
        if (empty($fullName) || empty($email) || empty($password) || !$roleId) {
            $error = 'Name, email, password, and role are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            // Check duplicate email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered.';
            } else {
                try {
                    // Generate employee code
                    $lastCode = $pdo->query("SELECT employee_code FROM users WHERE employee_code IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
                    $num = $lastCode ? (int)substr($lastCode, 3) + 1 : 1;
                    $empCode = 'EMP' . str_pad($num, 4, '0', STR_PAD_LEFT);

                    $stmt = $pdo->prepare("
                        INSERT INTO users 
                        (employee_code, full_name, email, mobile, password_hash, role_id, department_id, designation, is_active, is_email_verified, created_by)
                        VALUES (?,?,?,?,?,?,?,?,?,1,?)
                    ");
                    $stmt->execute([
                        $empCode, $fullName, $email, $mobile ?: null,
                        password_hash($password, PASSWORD_DEFAULT),
                        $roleId, $deptId, $designation ?: null, $isActive, $currentUserId
                    ]);

                    $newId = $pdo->lastInsertId();

                    if (function_exists('log_audit')) {
                        log_audit('create', 'user', 'user', $newId, null, ['name' => $fullName, 'email' => $email], "Created user: $fullName");
                    }

                    $success = "User added successfully! Employee Code: $empCode";
                } catch (Exception $e) {
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        }
    }

    // ---------- TOGGLE ACTIVE ----------
    if ($action === 'toggle' && can('user.manage')) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $id != $currentUserId) {
            try {
                $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
                $success = 'User status updated.';
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        } else {
            $error = "You can't change your own status.";
        }
    }

    // ---------- DELETE ----------
    if ($action === 'delete' && can('user.manage')) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $id != $currentUserId) {
            try {
                // Check if user has tasks
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ? AND deleted_at IS NULL");
                $stmt->execute([$id]);
                $taskCount = (int)$stmt->fetchColumn();

                if ($taskCount > 0) {
                    $error = "Cannot delete — user has $taskCount assigned task(s).";
                } else {
                    $pdo->prepare("UPDATE users SET deleted_at = NOW(), is_active = 0 WHERE id = ?")->execute([$id]);
                    if (function_exists('log_audit')) {
                        log_audit('delete', 'user', 'user', $id, null, null, "Deleted user ID: $id");
                    }
                    $success = 'User deleted successfully.';
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        } else {
            $error = "You can't delete yourself.";
        }
    }
}

// ============================================================
// FETCH USERS
// ============================================================
$search = trim($_GET['q'] ?? '');
$roleFilter = (int)($_GET['role'] ?? 0);
$deptFilter = (int)($_GET['dept'] ?? 0);
$statusFilter = $_GET['status'] ?? 'active';

$where = ["u.deleted_at IS NULL"];
$params = [];

if ($search) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ? OR u.designation LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s, $s);
}
if ($roleFilter) { $where[] = "u.role_id = ?"; $params[] = $roleFilter; }
if ($deptFilter) { $where[] = "u.department_id = ?"; $params[] = $deptFilter; }
if ($statusFilter === 'active')   $where[] = "u.is_active = 1";
if ($statusFilter === 'inactive') $where[] = "u.is_active = 0";
if ($statusFilter === 'all')      { /* no filter */ }

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT u.*, 
           r.display_name AS role_display, r.name AS role_name,
           d.name AS dept_name,
           m.full_name AS manager_name,
           (SELECT COUNT(*) FROM tasks WHERE assignee_id = u.id AND deleted_at IS NULL) AS task_count
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN users m ON u.manager_id = m.id
    WHERE $whereClause
    ORDER BY u.id DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Lookups
$roles = $pdo->query("SELECT * FROM roles ORDER BY level DESC")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();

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

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>User Management</h1>
            <p>Manage all system users, roles, and permissions</p>
        </div>
        <?php if (can('user.manage')): ?>
            <button class="btn btn-primary" onclick="showAddModal()">
                <i class="bi bi-person-plus-fill"></i> Add New User
            </button>
        <?php endif; ?>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Search</label>
                    <input type="text" name="q" class="form-control" 
                           placeholder="Name, email, code..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Role</label>
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= $roleFilter==$r['id']?'selected':'' ?>>
                                <?= e($r['display_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Department</label>
                    <select name="dept" class="form-select">
                        <option value="">All Depts</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>>
                                <?= e($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $statusFilter=='active'?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter=='inactive'?'selected':'' ?>>Inactive</option>
                        <option value="all" <?= $statusFilter=='all'?'selected':'' ?>>All</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                    <a href="users.php" class="btn btn-light"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h5 class="card-title mb-0">
                <i class="bi bi-people-fill"></i> 
                <?= count($users) ?> User<?= count($users) != 1 ? 's' : '' ?>
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Tasks</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                            No users found
                        </td></tr>
                    <?php else: foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(function_exists('get_avatar_url') ? get_avatar_url($u['avatar'] ?? null, $u['full_name']) : '') ?>" 
                                         class="rounded-circle" width="36" height="36" alt="">
                                    <div>
                                        <div style="font-weight:600;"><?= e($u['full_name']) ?></div>
                                        <div class="text-muted small"><?= e($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><code><?= e($u['employee_code'] ?? '—') ?></code></td>
                            <td><?= e($u['dept_name'] ?? '—') ?></td>
                            <td>
                                <span class="badge-soft badge-blue">
                                    <?= e($u['role_display'] ?? '—') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($u['task_count'] > 0): ?>
                                    <span class="badge-soft badge-gray"><?= $u['task_count'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['is_active']): ?>
                                    <span class="badge-soft badge-green">
                                        <i class="bi bi-check-circle-fill"></i> Active
                                    </span>
                                <?php else: ?>
                                    <span class="badge-soft badge-gray">
                                        <i class="bi bi-x-circle-fill"></i> Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= !empty($u['last_login_at']) && function_exists('time_ago') 
                                        ? time_ago($u['last_login_at']) 
                                        : 'Never' ?>
                                </small>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <?php if (function_exists('can') && can('employee.view')): ?>
                                        <a href="employee-profile.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-icon-sm" title="View Profile">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (can('employee.edit')): ?>
                                        <a href="employee-edit.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-icon-sm" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (can('user.manage') && $u['id'] != $currentUserId): ?>
                                        <form method="POST" style="display:inline;">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button class="btn btn-icon-sm" 
                                                    title="<?= $u['is_active']?'Deactivate':'Activate' ?>"
                                                    onclick="return confirm('Change user status?');">
                                                <i class="bi bi-toggle-<?= $u['is_active']?'on':'off' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button class="btn btn-icon-sm danger" 
                                                    title="Delete"
                                                    onclick="return confirm('Delete <?= e($u['full_name']) ?>? This cannot be undone.');">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     ADD USER MODAL
     ============================================================ -->
<?php if (can('user.manage')): ?>
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="add">

                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill"></i> Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mobile</label>
                            <input type="text" name="mobile" class="form-control" placeholder="+91 98765 43210">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation</label>
                            <input type="text" name="designation" class="form-control" placeholder="e.g. Manager">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" 
                                   minlength="8" required placeholder="Min 8 characters">
                            <small class="text-muted">At least 8 characters</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role *</label>
                            <select name="role_id" class="form-select" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id'] ?>"><?= e($r['display_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="is_active" class="form-check-input" id="addActive" checked>
                                <label class="form-check-label" for="addActive">Active</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="/work-portal/assets/js/admin-pages/users.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
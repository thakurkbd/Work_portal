<?php
/**
 * Admin — Manage Onboarding (FINAL)
 * Templates CRUD + Assign to employees + Track progress
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE + SEED
// ============================================================
function ob_ensure_tables($pdo) {
    try {
        // Templates
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `onboarding_templates` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(150) NOT NULL,
                `description` TEXT,
                `department_id` INT NULL,
                `role_type` VARCHAR(50) NULL,
                `icon` VARCHAR(60) DEFAULT 'bi-clipboard-check',
                `color` VARCHAR(20) DEFAULT '#2563EB',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Template tasks
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `onboarding_template_tasks` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `template_id` INT NOT NULL,
                `title` VARCHAR(200) NOT NULL,
                `description` TEXT,
                `category` VARCHAR(80) DEFAULT 'general',
                `icon` VARCHAR(60) DEFAULT 'bi-check2-circle',
                `assigned_to_role` VARCHAR(50) DEFAULT 'employee',
                `days_after_join` INT DEFAULT 0,
                `is_required` TINYINT(1) DEFAULT 1,
                `sort_order` INT DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_template` (`template_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Employee onboarding (assignment)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `employee_onboarding` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `template_id` INT NOT NULL,
                `start_date` DATE NULL,
                `status` ENUM('pending','in_progress','completed','cancelled') DEFAULT 'in_progress',
                `progress` INT DEFAULT 0,
                `assigned_by` INT NULL,
                `assigned_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `completed_at` DATETIME NULL,
                INDEX `idx_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Progress per task
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `employee_onboarding_progress` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `onboarding_id` INT NOT NULL,
                `task_id` INT NOT NULL,
                `status` ENUM('pending','in_progress','completed','skipped') DEFAULT 'pending',
                `completed_by` INT NULL,
                `completed_at` DATETIME NULL,
                `notes` TEXT,
                INDEX `idx_onboarding` (`onboarding_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed default template if none
        $count = (int)$pdo->query("SELECT COUNT(*) FROM onboarding_templates")->fetchColumn();
        if ($count === 0) {
            ob_seed_default_template($pdo);
        }
    } catch (Exception $e) {
        error_log('Onboarding setup failed: ' . $e->getMessage());
    }
}

function ob_seed_default_template($pdo) {
    $pdo->prepare("
        INSERT INTO onboarding_templates (name, description, icon, color)
        VALUES (?, ?, ?, ?)
    ")->execute([
        'Standard Employee Onboarding',
        'Default checklist for all new hires — documents, IT setup, orientation, training',
        'bi-clipboard-check-fill',
        '#2563EB'
    ]);
    $templateId = (int)$pdo->lastInsertId();

    $tasks = [
        // [title, description, category, icon, role, days, required, sort]
        ['Welcome Email Sent', 'Send welcome email with employee handbook', 'hr', 'bi-envelope-fill', 'hr', 0, 1, 1],
        ['Submit ID Proof', 'Upload Aadhaar/PAN/Passport copy', 'documents', 'bi-person-vcard-fill', 'employee', 0, 1, 2],
        ['Submit Education Docs', 'Upload degree certificates', 'documents', 'bi-mortarboard-fill', 'employee', 0, 1, 3],
        ['Submit Bank Details', 'Provide bank account + IFSC for salary', 'documents', 'bi-bank', 'employee', 1, 1, 4],
        ['Sign Offer Letter', 'Digitally sign the offer letter', 'hr', 'bi-file-earmark-text-fill', 'employee', 0, 1, 5],
        ['Laptop Allocation', 'Assign laptop with required software', 'it_setup', 'bi-laptop-fill', 'it', 1, 1, 6],
        ['Email Account Setup', 'Create official email + add to groups', 'it_setup', 'bi-envelope-at-fill', 'it', 1, 1, 7],
        ['System Access', 'Provide access to internal tools (Slack, Jira, etc.)', 'it_setup', 'bi-key-fill', 'it', 2, 1, 8],
        ['ID Card Issuance', 'Generate and issue employee ID card', 'hr', 'bi-person-badge-fill', 'hr', 2, 1, 9],
        ['Seat Allocation', 'Assign workstation/desk', 'orientation', 'bi-grid-3x3-gap-fill', 'admin', 1, 1, 10],
        ['Team Introduction', 'Introduce to team members', 'orientation', 'bi-people-fill', 'manager', 1, 1, 11],
        ['Office Tour', 'Tour of office & facilities', 'orientation', 'bi-building', 'manager', 2, 0, 12],
        ['HR Policy Briefing', 'Session on company policies', 'training', 'bi-book-fill', 'hr', 3, 1, 13],
        ['Attend Orientation', 'Company culture & values session', 'training', 'bi-mortarboard-fill', 'hr', 3, 1, 14],
        ['Complete Security Training', 'Data & privacy awareness', 'training', 'bi-shield-check', 'employee', 5, 1, 15],
        ['30-Day Check-in', 'First month feedback discussion', 'training', 'bi-chat-dots-fill', 'hr', 30, 1, 16],
    ];

    $ins = $pdo->prepare("
        INSERT INTO onboarding_template_tasks
        (template_id, title, description, category, icon, assigned_to_role, days_after_join, is_required, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($tasks as $t) {
        $ins->execute([$templateId, ...$t]);
    }
}
ob_ensure_tables($pdo);

$success = ''; $error = '';
$tab = $_GET['tab'] ?? 'templates';

// ============================================================
// HELPERS
// ============================================================
function ob_getUsers($pdo) {
    try {
        return $pdo->query("
            SELECT id, full_name, email, department_id, designation
            FROM users
            WHERE deleted_at IS NULL AND is_active = 1
            ORDER BY full_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { return []; }
}

function ob_getDepartments($pdo) {
    try {
        return $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { return []; }
}

// ============================================================
// HANDLERS
// ============================================================

// Save template
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_template') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'name'          => trim($_POST['name'] ?? ''),
        'description'   => trim($_POST['description'] ?? ''),
        'department_id' => (int)($_POST['department_id'] ?? 0) ?: null,
        'role_type'     => trim($_POST['role_type'] ?? '') ?: null,
        'icon'          => trim($_POST['icon'] ?? 'bi-clipboard-check'),
        'color'         => trim($_POST['color'] ?? '#2563EB'),
        'is_active'     => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($d['name'] === '') {
        $error = 'Template name is required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE onboarding_templates SET name=?, description=?, department_id=?, role_type=?, icon=?, color=?, is_active=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Template updated';
                $tab = 'tasks';
            } else {
                $pdo->prepare("INSERT INTO onboarding_templates (name, description, department_id, role_type, icon, color, is_active) VALUES (?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $newId = (int)$pdo->lastInsertId();
                $success = 'Template created';
                header("Location: ?tab=tasks&template_id=$newId");
                exit;
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
    if (!isset($_POST['id']) || !$_POST['id']) $tab = 'templates';
}

// Delete template
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_template') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM onboarding_template_tasks WHERE template_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM onboarding_templates WHERE id = ?")->execute([$id]);
    $success = 'Template deleted';
    $tab = 'templates';
}

// Save task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_task') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'template_id'       => (int)($_POST['template_id'] ?? 0),
        'title'             => trim($_POST['title'] ?? ''),
        'description'       => trim($_POST['description'] ?? ''),
        'category'          => trim($_POST['category'] ?? 'general'),
        'icon'              => trim($_POST['icon'] ?? 'bi-check2-circle'),
        'assigned_to_role'  => trim($_POST['assigned_to_role'] ?? 'employee'),
        'days_after_join'   => (int)($_POST['days_after_join'] ?? 0),
        'is_required'       => isset($_POST['is_required']) ? 1 : 0,
        'sort_order'        => (int)($_POST['sort_order'] ?? 0),
    ];
    if ($d['title'] === '' || !$d['template_id']) {
        $error = 'Title and template are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE onboarding_template_tasks SET template_id=?, title=?, description=?, category=?, icon=?, assigned_to_role=?, days_after_join=?, is_required=?, sort_order=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'Task updated';
            } else {
                $pdo->prepare("INSERT INTO onboarding_template_tasks (template_id, title, description, category, icon, assigned_to_role, days_after_join, is_required, sort_order) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $success = 'Task added';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
    $tab = 'tasks';
}

// Delete task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_task') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM onboarding_template_tasks WHERE id = ?")->execute([(int)$_POST['id']]);
    $success = 'Task deleted';
    $tab = 'tasks';
}

// Assign to employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $userId     = (int)($_POST['user_id'] ?? 0);
    $templateId = (int)($_POST['template_id'] ?? 0);
    $startDate  = trim($_POST['start_date'] ?? date('Y-m-d'));
    $adminId    = (int)($_SESSION['user_id'] ?? 0);

    if (!$userId || !$templateId) {
        $error = 'Please select both user and template';
    } else {
        try {
            $pdo->beginTransaction();

            // Check existing
            $exists = $pdo->prepare("SELECT id FROM employee_onboarding WHERE user_id = ? AND status IN ('pending','in_progress') LIMIT 1");
            $exists->execute([$userId]);
            if ($exists->fetchColumn()) {
                throw new Exception('User already has an active onboarding. Cancel it first.');
            }

            // Insert assignment
            $pdo->prepare("
                INSERT INTO employee_onboarding (user_id, template_id, start_date, status, assigned_by)
                VALUES (?, ?, ?, 'in_progress', ?)
            ")->execute([$userId, $templateId, $startDate, $adminId]);
            $onboardingId = (int)$pdo->lastInsertId();

            // Copy template tasks to progress
            $tasks = $pdo->prepare("SELECT * FROM onboarding_template_tasks WHERE template_id = ? ORDER BY sort_order, id");
            $tasks->execute([$templateId]);
            $taskRows = $tasks->fetchAll(PDO::FETCH_ASSOC);

            $ins = $pdo->prepare("
                INSERT INTO employee_onboarding_progress (onboarding_id, task_id, status)
                VALUES (?, ?, 'pending')
            ");
            foreach ($taskRows as $t) {
                $ins->execute([$onboardingId, $t['id']]);
            }

            // Notify user
            try {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $userId,
                        'Onboarding Started',
                        'Your onboarding checklist is ready. Complete it to get started!',
                        'onboarding',
                        '/work-portal/public/employee/onboarding.php',
                        'info'
                    ]);
            } catch (Exception $e) {}

            $pdo->commit();
            $success = 'Onboarding assigned successfully';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Assign failed: ' . $e->getMessage();
        }
    }
    $tab = 'assignments';
}

// Cancel / Delete assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_onboarding') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)$_POST['id'];
    try {
        $pdo->prepare("UPDATE employee_onboarding SET status='cancelled' WHERE id = ?")->execute([$id]);
        $success = 'Onboarding cancelled';
    } catch (Exception $e) { $error = 'Failed'; }
    $tab = 'assignments';
}

// ============================================================
// FETCH DATA
// ============================================================
$templates = [];
try {
    $templates = $pdo->query("
        SELECT t.*,
            (SELECT COUNT(*) FROM onboarding_template_tasks WHERE template_id = t.id) AS task_count,
            d.name AS dept_name
        FROM onboarding_templates t
        LEFT JOIN departments d ON t.department_id = d.id
        ORDER BY t.is_active DESC, t.name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$users = ob_getUsers($pdo);
$departments = ob_getDepartments($pdo);

$selectedTemplateId = (int)($_GET['template_id'] ?? 0);
if (!$selectedTemplateId && !empty($templates)) {
    $selectedTemplateId = (int)$templates[0]['id'];
}

$templateTasks = [];
if ($selectedTemplateId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM onboarding_template_tasks WHERE template_id = ? ORDER BY sort_order, id");
        $stmt->execute([$selectedTemplateId]);
        $templateTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

$assignments = [];
try {
    $assignments = $pdo->query("
        SELECT eo.*, u.full_name, u.email, u.avatar,
               t.name AS template_name, t.icon AS template_icon, t.color AS template_color,
               (SELECT COUNT(*) FROM employee_onboarding_progress WHERE onboarding_id = eo.id) AS total_tasks,
               (SELECT COUNT(*) FROM employee_onboarding_progress WHERE onboarding_id = eo.id AND status='completed') AS completed_tasks
        FROM employee_onboarding eo
        LEFT JOIN users u ON eo.user_id = u.id
        LEFT JOIN onboarding_templates t ON eo.template_id = t.id
        ORDER BY eo.assigned_at DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$stats = ['templates'=>count($templates), 'active'=>0, 'completed'=>0, 'users_in_progress'=>0];
foreach ($assignments as $a) {
    if ($a['status'] === 'in_progress') { $stats['active']++; $stats['users_in_progress']++; }
    if ($a['status'] === 'completed') $stats['completed']++;
}

$editTemplate = null; $editTask = null;
if (!empty($_GET['edit_template'])) {
    $stmt = $pdo->prepare("SELECT * FROM onboarding_templates WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_template']]);
    $editTemplate = $stmt->fetch(PDO::FETCH_ASSOC);
    $tab = 'templates';
}
if (!empty($_GET['edit_task'])) {
    $stmt = $pdo->prepare("SELECT * FROM onboarding_template_tasks WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_task']]);
    $editTask = $stmt->fetch(PDO::FETCH_ASSOC);
    $tab = 'tasks';
    $selectedTemplateId = (int)($editTask['template_id'] ?? $selectedTemplateId);
}

$iconOptions = [
    'bi-clipboard-check-fill','bi-file-text-fill','bi-person-vcard-fill','bi-mortarboard-fill','bi-bank',
    'bi-laptop-fill','bi-envelope-at-fill','bi-key-fill','bi-person-badge-fill','bi-grid-3x3-gap-fill',
    'bi-people-fill','bi-building','bi-book-fill','bi-shield-check','bi-chat-dots-fill','bi-check2-circle',
    'bi-box-seam-fill','bi-telephone-fill','bi-geo-alt-fill','bi-star-fill','bi-heart-fill','bi-info-circle-fill',
];

$roleOptions = [
    'employee' => 'Employee',
    'hr'       => 'HR',
    'it'       => 'IT Team',
    'manager'  => 'Manager',
    'admin'    => 'Admin',
];

$categoryOptions = [
    'general'    => 'General',
    'documents'  => 'Documents',
    'it_setup'   => 'IT Setup',
    'hr'         => 'HR',
    'orientation'=> 'Orientation',
    'training'   => 'Training',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-onboarding.css">

<div class="ob-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="ob-hero">
        <div class="ob-hero-inner">
            <div>
                <h1>🎯 Onboarding Manager</h1>
                <p>Create templates, assign to employees, and track their progress</p>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="ob-stats">
        <div class="ob-stat">
            <div class="ob-stat-icon" style="background: #eff6ff; color: #2563EB;"><i class="bi bi-clipboard-check-fill"></i></div>
            <div><div class="ob-stat-value"><?= $stats['templates'] ?></div><div class="ob-stat-label">Templates</div></div>
        </div>
        <div class="ob-stat">
            <div class="ob-stat-icon" style="background: #fef3c7; color: #d97706;"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="ob-stat-value"><?= $stats['active'] ?></div><div class="ob-stat-label">In Progress</div></div>
        </div>
        <div class="ob-stat">
            <div class="ob-stat-icon" style="background: #d1fae5; color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="ob-stat-value"><?= $stats['completed'] ?></div><div class="ob-stat-label">Completed</div></div>
        </div>
        <div class="ob-stat">
            <div class="ob-stat-icon" style="background: #ede9fe; color: #7c3aed;"><i class="bi bi-people-fill"></i></div>
            <div><div class="ob-stat-value"><?= count($users) ?></div><div class="ob-stat-label">Total Users</div></div>
        </div>
    </div>

    <!-- TABS -->
    <div class="ob-tabs">
        <a href="?tab=templates" class="ob-tab <?= $tab==='templates'?'active':'' ?>">
            <i class="bi bi-collection-fill"></i> Templates <span class="count"><?= count($templates) ?></span>
        </a>
        <a href="?tab=tasks&template_id=<?= $selectedTemplateId ?>" class="ob-tab <?= $tab==='tasks'?'active':'' ?>">
            <i class="bi bi-list-check"></i> Tasks <span class="count"><?= count($templateTasks) ?></span>
        </a>
        <a href="?tab=assignments" class="ob-tab <?= $tab==='assignments'?'active':'' ?>">
            <i class="bi bi-person-check-fill"></i> Assignments <span class="count"><?= count($assignments) ?></span>
        </a>
        <a href="?tab=assign" class="ob-tab <?= $tab==='assign'?'active':'' ?>">
            <i class="bi bi-plus-circle-fill"></i> Assign to Employee
        </a>
    </div>

    <!-- ============================================ -->
    <!-- TAB: TEMPLATES -->
    <!-- ============================================ -->
    <?php if ($tab === 'templates'): ?>

    <div class="ob-layout">
        <!-- Editor -->
        <div class="ob-card" style="position: sticky; top: 80px;">
            <div class="ob-card-head">
                <h5 class="ob-card-title">
                    <i class="bi <?= $editTemplate ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editTemplate ? 'Edit Template' : 'New Template' ?>
                </h5>
                <?php if ($editTemplate): ?>
                    <a href="?tab=templates" class="ob-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_template">
                <input type="hidden" name="id" value="<?= (int)($editTemplate['id'] ?? 0) ?>">

                <div class="ob-fg">
                    <label>Template Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($editTemplate['name'] ?? '') ?>" placeholder="e.g. Standard Onboarding">
                </div>

                <div class="ob-fg">
                    <label>Description</label>
                    <textarea name="description" placeholder="What is this template for?"><?= htmlspecialchars($editTemplate['description'] ?? '') ?></textarea>
                </div>

                <div class="ob-grid-2">
                    <div class="ob-fg">
                        <label>Department (optional)</label>
                        <select name="department_id">
                            <option value="">All</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['id'] ?>" <?= ($editTemplate['department_id'] ?? 0) == $d['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ob-fg">
                        <label>Role Type</label>
                        <input type="text" name="role_type" value="<?= htmlspecialchars($editTemplate['role_type'] ?? '') ?>" placeholder="e.g. full_time">
                    </div>
                </div>

                <div class="ob-fg">
                    <label>Icon</label>
                    <div class="ob-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="ob-icon-pick">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editTemplate['icon'] ?? 'bi-clipboard-check') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ob-fg">
                    <label>Color</label>
                    <input type="color" name="color" value="<?= htmlspecialchars($editTemplate['color'] ?? '#2563EB') ?>" style="height:44px;">
                </div>

                <label class="ob-toggle">
                    <input type="checkbox" name="is_active" value="1" <?= ($editTemplate['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span class="ob-toggle-track"></span>
                    <span class="ob-toggle-label">Active</span>
                </label>

                <button type="submit" class="ob-btn primary" style="width:100%; justify-content:center; margin-top:8px;">
                    <i class="bi bi-check-lg"></i> <?= $editTemplate ? 'Update' : 'Create Template' ?>
                </button>
            </form>
        </div>

        <!-- List -->
        <div>
            <div class="ob-card">
                <div class="ob-card-head">
                    <h5 class="ob-card-title"><i class="bi bi-collection-fill"></i> All Templates</h5>
                </div>

                <?php if (empty($templates)): ?>
                    <div class="ob-empty"><i class="bi bi-clipboard"></i><p>No templates yet</p></div>
                <?php else: foreach ($templates as $t): ?>
                    <div class="ob-template-item <?= !$t['is_active'] ? 'disabled' : '' ?> <?= $selectedTemplateId == $t['id'] ? 'active' : '' ?>">
                        <div class="ob-item-icon" style="background: <?= htmlspecialchars($t['color']) ?>;">
                            <i class="bi <?= htmlspecialchars($t['icon']) ?>"></i>
                        </div>
                        <div class="ob-item-info">
                            <div class="ob-item-title">
                                <?= htmlspecialchars($t['name']) ?>
                                <?php if (!$t['is_active']): ?><span class="ob-badge optional">Inactive</span><?php endif; ?>
                            </div>
                            <?php if ($t['description']): ?>
                                <div class="ob-item-desc"><?= htmlspecialchars(substr($t['description'], 0, 100)) ?></div>
                            <?php endif; ?>
                            <div class="ob-item-meta">
                                <span><i class="bi bi-list-check"></i> <?= (int)$t['task_count'] ?> tasks</span>
                                <?php if ($t['dept_name']): ?>
                                    <span><i class="bi bi-building"></i> <?= htmlspecialchars($t['dept_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="ob-item-actions">
                            <a href="?tab=tasks&template_id=<?= (int)$t['id'] ?>" class="ob-btn sm" title="Manage Tasks">
                                <i class="bi bi-list-check"></i> Tasks
                            </a>
                            <a href="?edit_template=<?= (int)$t['id'] ?>" class="ob-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this template and all its tasks?');">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_template">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="ob-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- TAB: TASKS -->
    <!-- ============================================ -->
    <?php elseif ($tab === 'tasks'): ?>

    <div class="ob-layout">
        <!-- Editor -->
        <div class="ob-card" style="position: sticky; top: 80px;">
            <div class="ob-card-head">
                <h5 class="ob-card-title">
                    <i class="bi <?= $editTask ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editTask ? 'Edit Task' : 'Add Task' ?>
                </h5>
                <?php if ($editTask): ?>
                    <a href="?tab=tasks&template_id=<?= $selectedTemplateId ?>" class="ob-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_task">
                <input type="hidden" name="id" value="<?= (int)($editTask['id'] ?? 0) ?>">

                <div class="ob-fg">
                    <label>Template *</label>
                    <select name="template_id" required>
                        <?php foreach ($templates as $t): ?>
                            <option value="<?= (int)$t['id'] ?>" <?= $selectedTemplateId == $t['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ob-fg">
                    <label>Task Title *</label>
                    <input type="text" name="title" required value="<?= htmlspecialchars($editTask['title'] ?? '') ?>" placeholder="e.g. Sign Offer Letter">
                </div>

                <div class="ob-fg">
                    <label>Description</label>
                    <textarea name="description" placeholder="Task details..."><?= htmlspecialchars($editTask['description'] ?? '') ?></textarea>
                </div>

                <div class="ob-grid-2">
                    <div class="ob-fg">
                        <label>Category</label>
                        <select name="category">
                            <?php foreach ($categoryOptions as $k => $v): ?>
                                <option value="<?= $k ?>" <?= ($editTask['category'] ?? 'general') === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ob-fg">
                        <label>Assigned To</label>
                        <select name="assigned_to_role">
                            <?php foreach ($roleOptions as $k => $v): ?>
                                <option value="<?= $k ?>" <?= ($editTask['assigned_to_role'] ?? 'employee') === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="ob-grid-2">
                    <div class="ob-fg">
                        <label>Days After Join</label>
                        <input type="number" name="days_after_join" value="<?= (int)($editTask['days_after_join'] ?? 0) ?>" min="0">
                    </div>
                    <div class="ob-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editTask['sort_order'] ?? 0) ?>">
                    </div>
                </div>

                <div class="ob-fg">
                    <label>Icon</label>
                    <div class="ob-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="ob-icon-pick">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editTask['icon'] ?? 'bi-check2-circle') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <label class="ob-toggle">
                    <input type="checkbox" name="is_required" value="1" <?= ($editTask['is_required'] ?? 1) ? 'checked' : '' ?>>
                    <span class="ob-toggle-track"></span>
                    <span class="ob-toggle-label">Required</span>
                </label>

                <button type="submit" class="ob-btn primary" style="width:100%; justify-content:center; margin-top:8px;">
                    <i class="bi bi-check-lg"></i> <?= $editTask ? 'Update' : 'Add Task' ?>
                </button>
            </form>
        </div>

        <!-- List -->
        <div>
            <div class="ob-card">
                <div class="ob-card-head">
                    <h5 class="ob-card-title"><i class="bi bi-list-check"></i> Template Tasks</h5>
                    <?php foreach ($templates as $t): if ($t['id'] == $selectedTemplateId): ?>
                        <span style="font-size:12px;color:#64748b;"><?= htmlspecialchars($t['name']) ?></span>
                    <?php endif; endforeach; ?>
                </div>

                <?php if (empty($templateTasks)): ?>
                    <div class="ob-empty"><i class="bi bi-list-check"></i><p>No tasks yet. Add from left panel.</p></div>
                <?php else: foreach ($templateTasks as $t): ?>
                    <div class="ob-task-item">
                        <div class="ob-item-icon" style="background: linear-gradient(135deg, #2563EB, #7c3aed);">
                            <i class="bi <?= htmlspecialchars($t['icon']) ?>"></i>
                        </div>
                        <div class="ob-item-info">
                            <div class="ob-item-title">
                                <?= htmlspecialchars($t['title']) ?>
                                <?php if ($t['is_required']): ?>
                                    <span class="ob-badge required">Required</span>
                                <?php else: ?>
                                    <span class="ob-badge optional">Optional</span>
                                <?php endif; ?>
                                <span class="ob-badge <?= htmlspecialchars($t['assigned_to_role']) ?>">
                                    <?= htmlspecialchars($roleOptions[$t['assigned_to_role']] ?? $t['assigned_to_role']) ?>
                                </span>
                            </div>
                            <?php if ($t['description']): ?>
                                <div class="ob-item-desc"><?= htmlspecialchars($t['description']) ?></div>
                            <?php endif; ?>
                            <div class="ob-item-meta">
                                <span><i class="bi bi-tag"></i> <?= htmlspecialchars($categoryOptions[$t['category']] ?? $t['category']) ?></span>
                                <?php if ($t['days_after_join'] > 0): ?>
                                    <span><i class="bi bi-calendar-day"></i> Day <?= (int)$t['days_after_join'] ?></span>
                                <?php else: ?>
                                    <span><i class="bi bi-calendar-day"></i> Day 0</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="ob-item-actions">
                            <a href="?edit_task=<?= (int)$t['id'] ?>" class="ob-btn sm icon-only"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this task?');">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_task">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="ob-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- TAB: ASSIGN TO EMPLOYEE -->
    <!-- ============================================ -->
    <?php elseif ($tab === 'assign'): ?>

    <div class="ob-layout">
        <div class="ob-card" style="position: sticky; top: 80px;">
            <div class="ob-card-head">
                <h5 class="ob-card-title"><i class="bi bi-person-plus-fill"></i> Assign Onboarding</h5>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="assign">

                <div class="ob-fg">
                    <label>Select Employee *</label>
                    <select name="user_id" required>
                        <option value="">— Choose employee —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>">
                                <?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ob-fg">
                    <label>Onboarding Template *</label>
                    <select name="template_id" required>
                        <option value="">— Choose template —</option>
                        <?php foreach ($templates as $t): if (!$t['is_active']) continue; ?>
                            <option value="<?= (int)$t['id'] ?>">
                                <?= htmlspecialchars($t['name']) ?> (<?= (int)$t['task_count'] ?> tasks)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ob-fg">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>">
                </div>

                <button type="submit" class="ob-btn primary" style="width:100%; justify-content:center;">
                    <i class="bi bi-check-lg"></i> Assign Onboarding
                </button>
            </form>
        </div>

        <div class="ob-card">
            <div class="ob-card-head">
                <h5 class="ob-card-title"><i class="bi bi-info-circle-fill"></i> How It Works</h5>
            </div>
            <ol style="font-size:14px;line-height:1.9;color:#475569;padding-left:20px;margin:0;">
                <li>Employee ko assign karo upar wale form se.</li>
                <li>Uss employee ko <strong>notification</strong> milega.</li>
                <li>Employee apne dashboard pe <code>employee/onboarding.php</code> pe checklist dekhega.</li>
                <li>Employee task mark karega → progress % update hoga.</li>
                <li>Saare tasks complete → HR/Admin ko notification.</li>
                <li>Progress isi page pe <strong>Assignments tab</strong> me live dikhega.</li>
            </ol>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- TAB: ASSIGNMENTS -->
    <!-- ============================================ -->
    <?php else: ?>

    <div class="ob-card">
        <div class="ob-card-head">
            <h5 class="ob-card-title"><i class="bi bi-person-check-fill"></i> Onboarding Assignments</h5>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="ob-empty">
                <i class="bi bi-person-check"></i>
                <h3 style="color:#475569;font-size:18px;font-weight:800;">No assignments yet</h3>
                <p><a href="?tab=assign" style="color:#2563EB;">Assign onboarding</a> to a new employee to get started</p>
            </div>
        <?php else: foreach ($assignments as $a):
            $pct = $a['total_tasks'] > 0 ? round(($a['completed_tasks'] / $a['total_tasks']) * 100) : 0;
        ?>
            <div class="ob-assignment-item">
                <div class="ob-item-icon" style="background: <?= htmlspecialchars($a['template_color'] ?: '#2563EB') ?>;">
                    <i class="bi <?= htmlspecialchars($a['template_icon'] ?: 'bi-clipboard-check') ?>"></i>
                </div>
                <div class="ob-item-info">
                    <div class="ob-item-title">
                        <?= htmlspecialchars($a['full_name'] ?? 'Unknown') ?>
                        <span class="ob-badge <?= htmlspecialchars($a['status']) ?>">
                            <?= ucfirst(str_replace('_', ' ', $a['status'])) ?>
                        </span>
                    </div>
                    <div class="ob-item-desc">
                        <?= htmlspecialchars($a['template_name'] ?? '') ?> • 
                        Started: <?= !empty($a['start_date']) ? date('d M Y', strtotime($a['start_date'])) : '—' ?>
                    </div>
                    <div class="ob-progress-mini">
                        <div class="ob-progress-track">
                            <div class="ob-progress-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span class="ob-progress-text"><?= $a['completed_tasks'] ?>/<?= $a['total_tasks'] ?> (<?= $pct ?>%)</span>
                    </div>
                </div>
                <div class="ob-item-actions">
                    <?php if ($a['status'] === 'in_progress'): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel this onboarding?');">
                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                            <input type="hidden" name="action" value="cancel_onboarding">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="ob-btn sm danger"><i class="bi bi-x-circle"></i> Cancel</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
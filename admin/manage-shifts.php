<?php
/**
 * Admin — Shift Management (FINAL)
 * - Create shifts (Morning/Evening/Night)
 * - Assign shifts to employees
 * - Weekly roster view
 * - Shift-wise stats
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// HELPERS
// ============================================================
if (!function_exists('e')) {
    function e($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('get_avatar_url')) {
    function get_avatar_url($avatar, $name = 'U') {
        if (!empty($avatar)) {
            $path = __DIR__ . '/../' . ltrim($avatar, '/');
            if (file_exists($path)) return '/work-portal/' . ltrim($avatar, '/');
            if (preg_match('#^https?://#', $avatar)) return $avatar;
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($name ?: 'U') . '&background=2563EB&color=fff&bold=true';
    }
}

// ============================================================
// AUTO-MIGRATE
// ============================================================
function sh_ensure_tables($pdo) {
    try {
        // Shifts table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `shifts` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `shift_name` VARCHAR(80) NOT NULL,
                `shift_code` VARCHAR(20) NOT NULL UNIQUE,
                `start_time` TIME NOT NULL,
                `end_time` TIME NOT NULL,
                `break_minutes` INT DEFAULT 60,
                `grace_minutes` INT DEFAULT 15,
                `late_threshold` TIME NULL,
                `early_threshold` TIME NULL,
                `overtime_starts` TIME NULL,
                `color` VARCHAR(20) DEFAULT '#2563EB',
                `icon` VARCHAR(60) DEFAULT 'bi-sun-fill',
                `description` VARCHAR(255) DEFAULT '',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // User shift assignments (current assignment per user)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `user_shifts` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `shift_id` INT NOT NULL,
                `effective_from` DATE NOT NULL,
                `effective_to` DATE NULL,
                `assigned_by` INT NULL,
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_user` (`user_id`),
                INDEX `idx_shift` (`shift_id`),
                INDEX `idx_dates` (`effective_from`, `effective_to`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed default shifts if empty
        $count = (int)$pdo->query("SELECT COUNT(*) FROM shifts")->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['Morning Shift',  'MORN',  '09:00:00', '18:00:00', 60, 15, '09:45:00', '17:30:00', '18:30:00', '#f59e0b', 'bi-sun-fill',      'Standard 9 AM - 6 PM'],
                ['Evening Shift',  'EVE',   '14:00:00', '23:00:00', 60, 15, '14:45:00', '22:30:00', '23:30:00', '#8b5cf6', 'bi-sunset-fill',   '2 PM - 11 PM'],
                ['Night Shift',    'NIGHT', '22:00:00', '07:00:00', 60, 15, '22:45:00', '06:30:00', '07:30:00', '#1e293b', 'bi-moon-stars-fill','10 PM - 7 AM'],
                ['General Shift',  'GEN',   '09:30:00', '18:30:00', 60, 15, '10:15:00', '18:00:00', '19:00:00', '#2563EB', 'bi-briefcase-fill','Standard 9:30 AM - 6:30 PM'],
                ['Flexible',       'FLEX',  '10:00:00', '19:00:00', 60, 30, '10:30:00', '18:30:00', '19:30:00', '#10b981', 'bi-clock-fill',    'Flexible hours'],
            ];
            $stmt = $pdo->prepare("
                INSERT INTO shifts (shift_name, shift_code, start_time, end_time, break_minutes, grace_minutes, late_threshold, early_threshold, overtime_starts, color, icon, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($defaults as $d) $stmt->execute($d);
        }
    } catch (Exception $e) {
        error_log('Shift setup failed: ' . $e->getMessage());
    }
}
sh_ensure_tables($pdo);

$success = ''; $error = '';
$tab = $_GET['tab'] ?? 'list';

// ============================================================
// HANDLERS
// ============================================================

// Save shift (create / update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_shift') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'shift_name'      => trim($_POST['shift_name'] ?? ''),
        'shift_code'      => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['shift_code'] ?? '')),
        'start_time'      => trim($_POST['start_time'] ?? ''),
        'end_time'        => trim($_POST['end_time'] ?? ''),
        'break_minutes'   => (int)($_POST['break_minutes'] ?? 60),
        'grace_minutes'   => (int)($_POST['grace_minutes'] ?? 15),
        'late_threshold'  => trim($_POST['late_threshold'] ?? '') ?: null,
        'early_threshold' => trim($_POST['early_threshold'] ?? '') ?: null,
        'overtime_starts' => trim($_POST['overtime_starts'] ?? '') ?: null,
        'color'           => trim($_POST['color'] ?? '#2563EB'),
        'icon'            => trim($_POST['icon'] ?? 'bi-clock-fill'),
        'description'     => trim($_POST['description'] ?? ''),
        'is_active'       => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($d['shift_name'] === '' || $d['shift_code'] === '' || $d['start_time'] === '' || $d['end_time'] === '') {
        $error = 'Name, code, and times are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE shifts SET shift_name=?, shift_code=?, start_time=?, end_time=?,
                        break_minutes=?, grace_minutes=?, late_threshold=?, early_threshold=?,
                        overtime_starts=?, color=?, icon=?, description=?, is_active=?
                    WHERE id=?
                ")->execute([...array_values($d), $id]);
                $success = 'Shift updated';
            } else {
                $pdo->prepare("
                    INSERT INTO shifts (shift_name, shift_code, start_time, end_time,
                        break_minutes, grace_minutes, late_threshold, early_threshold,
                        overtime_starts, color, icon, description, is_active)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
                ")->execute(array_values($d));
                $success = 'Shift created';
            }
        } catch (Exception $e) {
            $error = 'Save failed: ' . $e->getMessage();
        }
    }
    $tab = 'list';
    redirect('manage-shifts.php?' . http_build_query(array_merge($_GET, ['tab' => $tab])));
}

// Delete shift
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_shift') {
    verify_csrf();
    $id = (int)$_POST['id'];
    try {
        $used = $pdo->prepare("SELECT COUNT(*) FROM user_shifts WHERE shift_id = ?");
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            $error = 'Cannot delete — shift is assigned to employees';
        } else {
            $pdo->prepare("DELETE FROM shifts WHERE id = ?")->execute([$id]);
            $success = 'Shift deleted';
        }
    } catch (Exception $e) { $error = 'Delete failed'; }
    $tab = 'list';
    redirect('manage-shifts.php?tab=list');
}

// Toggle shift active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_shift') {
    verify_csrf();
    $id = (int)$_POST['id'];
    try {
        $cur = $pdo->prepare("SELECT is_active FROM shifts WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE shifts SET is_active = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Shift disabled' : 'Shift enabled';
    } catch (Exception $e) { $error = 'Failed'; }
    $tab = 'list';
    redirect('manage-shifts.php?tab=list');
}

// Assign shift to users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_shift') {
    verify_csrf();
    $userIds      = array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])));
    $shiftId      = (int)($_POST['shift_id'] ?? 0);
    $effectiveFrom= trim($_POST['effective_from'] ?? date('Y-m-d'));
    $effectiveTo  = trim($_POST['effective_to'] ?? '') ?: null;
    $notes        = trim($_POST['notes'] ?? '');
    $adminId      = (int)($_SESSION['user_id'] ?? 0);

    if (!$shiftId || empty($userIds)) {
        $error = 'Select shift and at least one employee';
    } else {
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare("
                INSERT INTO user_shifts (user_id, shift_id, effective_from, effective_to, assigned_by, notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            foreach ($userIds as $uid) {
                // Close existing active assignment for this user
                $pdo->prepare("
                    UPDATE user_shifts
                    SET effective_to = DATE_SUB(?, INTERVAL 1 DAY)
                    WHERE user_id = ? AND (effective_to IS NULL OR effective_to >= ?)
                ")->execute([$effectiveFrom, $uid, $effectiveFrom]);

                $ins->execute([$uid, $shiftId, $effectiveFrom, $effectiveTo, $adminId, $notes ?: null]);
            }
            $pdo->commit();
            $success = count($userIds) . ' employee(s) assigned to shift';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Assign failed: ' . $e->getMessage();
        }
    }
    $tab = 'assign';
    redirect('manage-shifts.php?tab=assign');
}

// Remove assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_assignment') {
    verify_csrf();
    try {
        $pdo->prepare("DELETE FROM user_shifts WHERE id = ?")->execute([(int)$_POST['id']]);
        $success = 'Assignment removed';
    } catch (Exception $e) { $error = 'Failed'; }
    $tab = 'roster';
    redirect('manage-shifts.php?tab=roster');
}

// ============================================================
// FETCH DATA
// ============================================================
$shifts = [];
try {
    $shifts = $pdo->query("
        SELECT s.*,
            (SELECT COUNT(DISTINCT user_id) FROM user_shifts WHERE shift_id = s.id AND (effective_to IS NULL OR effective_to >= CURDATE())) AS user_count
        FROM shifts s
        ORDER BY s.is_active DESC, s.start_time ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Current assignments (active)
$assignments = [];
try {
    $assignments = $pdo->query("
        SELECT us.*, u.full_name, u.email, u.avatar, u.employee_code, u.designation,
               s.shift_name, s.shift_code, s.start_time, s.end_time, s.color, s.icon,
               a.full_name AS assigned_by_name
        FROM user_shifts us
        JOIN users u ON us.user_id = u.id
        JOIN shifts s ON us.shift_id = s.id
        LEFT JOIN users a ON us.assigned_by = a.id
        WHERE (us.effective_to IS NULL OR us.effective_to >= CURDATE())
        ORDER BY u.full_name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Users without shift
$usersWithoutShift = [];
try {
    $usersWithoutShift = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.avatar, u.employee_code, u.designation
        FROM users u
        WHERE u.is_active = 1 AND u.deleted_at IS NULL
          AND NOT EXISTS (
              SELECT 1 FROM user_shifts us
              WHERE us.user_id = u.id AND (us.effective_to IS NULL OR us.effective_to >= CURDATE())
          )
        ORDER BY u.full_name ASC
        LIMIT 200
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// All active users (for assign tab)
$allUsers = [];
try {
    $allUsers = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.avatar, u.employee_code, u.designation,
               (SELECT s.shift_code FROM user_shifts us
                JOIN shifts s ON us.shift_id = s.id
                WHERE us.user_id = u.id AND (us.effective_to IS NULL OR us.effective_to >= CURDATE())
                ORDER BY us.id DESC LIMIT 1) AS current_shift
        FROM users u
        WHERE u.is_active = 1 AND u.deleted_at IS NULL
        ORDER BY u.full_name ASC
        LIMIT 500
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Stats
$stats = ['total' => count($shifts), 'active' => 0, 'assigned' => count($assignments), 'unassigned' => count($usersWithoutShift)];
foreach ($shifts as $s) if ($s['is_active']) $stats['active']++;

$editShift = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM shifts WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editShift = $stmt->fetch(PDO::FETCH_ASSOC);
    $tab = 'list';
}

$iconOptions = [
    'bi-sun-fill','bi-sunset-fill','bi-moon-stars-fill','bi-clock-fill','bi-briefcase-fill',
    'bi-lightning-charge-fill','bi-snow','bi-cloud-sun-fill','bi-alarm-fill','bi-stopwatch-fill',
];

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-shifts.css">

<div class="sh-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="sh-hero">
        <div class="sh-hero-inner">
            <div>
                <h1>⏰ Shift Management</h1>
                <p>Create shifts, assign employees, manage rosters</p>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="sh-stats">
        <div class="sh-stat" style="--c:#2563EB;--c-bg:#eff6ff;">
            <div class="sh-stat-icon"><i class="bi bi-clock-fill"></i></div>
            <div><div class="sh-stat-val"><?= $stats['total'] ?></div><div class="sh-stat-lbl">Total Shifts</div></div>
        </div>
        <div class="sh-stat" style="--c:#059669;--c-bg:#d1fae5;">
            <div class="sh-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="sh-stat-val"><?= $stats['active'] ?></div><div class="sh-stat-lbl">Active</div></div>
        </div>
        <div class="sh-stat" style="--c:#7c3aed;--c-bg:#ede9fe;">
            <div class="sh-stat-icon"><i class="bi bi-person-check-fill"></i></div>
            <div><div class="sh-stat-val"><?= $stats['assigned'] ?></div><div class="sh-stat-lbl">Assigned</div></div>
        </div>
        <div class="sh-stat" style="--c:#f59e0b;--c-bg:#fef3c7;">
            <div class="sh-stat-icon"><i class="bi bi-person-x-fill"></i></div>
            <div><div class="sh-stat-val"><?= $stats['unassigned'] ?></div><div class="sh-stat-lbl">Unassigned</div></div>
        </div>
    </div>

    <!-- TABS -->
    <div class="sh-tabs">
        <a href="?tab=list" class="sh-tab <?= $tab === 'list' ? 'active' : '' ?>">
            <i class="bi bi-collection-fill"></i> Shifts <span class="count"><?= count($shifts) ?></span>
        </a>
        <a href="?tab=assign" class="sh-tab <?= $tab === 'assign' ? 'active' : '' ?>">
            <i class="bi bi-person-plus-fill"></i> Assign
        </a>
        <a href="?tab=roster" class="sh-tab <?= $tab === 'roster' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Roster <span class="count"><?= count($assignments) ?></span>
        </a>
    </div>

    <!-- ============================================================
         TAB: SHIFTS LIST
         ============================================================ -->
    <?php if ($tab === 'list'): ?>

    <div class="sh-layout">

        <!-- Editor -->
        <div class="sh-card" style="position: sticky; top: 80px; max-height: calc(100vh - 100px); overflow-y: auto;">
            <div class="sh-card-head">
                <h5 class="sh-card-title">
                    <i class="bi <?= $editShift ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editShift ? 'Edit Shift' : 'Create Shift' ?>
                </h5>
                <?php if ($editShift): ?>
                    <a href="?tab=list" class="sh-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="save_shift">
                <input type="hidden" name="id" value="<?= (int)($editShift['id'] ?? 0) ?>">

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Shift Name *</label>
                        <input type="text" name="shift_name" required
                               value="<?= e($editShift['shift_name'] ?? '') ?>"
                               placeholder="e.g. Morning Shift">
                    </div>
                    <div class="sh-fg">
                        <label>Shift Code *</label>
                        <input type="text" name="shift_code" required
                               value="<?= e($editShift['shift_code'] ?? '') ?>"
                               placeholder="e.g. MORN"
                               style="text-transform:uppercase;"
                               maxlength="20">
                    </div>
                </div>

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Start Time *</label>
                        <input type="time" name="start_time" required
                               value="<?= e($editShift['start_time'] ?? '09:00') ?>">
                    </div>
                    <div class="sh-fg">
                        <label>End Time *</label>
                        <input type="time" name="end_time" required
                               value="<?= e($editShift['end_time'] ?? '18:00') ?>">
                    </div>
                </div>

                <div class="sh-grid-3">
                    <div class="sh-fg">
                        <label>Break (min)</label>
                        <input type="number" name="break_minutes" min="0" max="180"
                               value="<?= (int)($editShift['break_minutes'] ?? 60) ?>">
                    </div>
                    <div class="sh-fg">
                        <label>Grace (min)</label>
                        <input type="number" name="grace_minutes" min="0" max="60"
                               value="<?= (int)($editShift['grace_minutes'] ?? 15) ?>">
                    </div>
                </div>

                <div class="sh-fg">
                    <label>Late Threshold</label>
                    <input type="time" name="late_threshold"
                           value="<?= e($editShift['late_threshold'] ?? '') ?>"
                           placeholder="After this = late">
                    <small>Employee late count hoga agar check-in is time ke baad hai</small>
                </div>

                <div class="sh-fg">
                    <label>Early Exit Threshold</label>
                    <input type="time" name="early_threshold"
                           value="<?= e($editShift['early_threshold'] ?? '') ?>">
                    <small>Check-out is time se pehle = early exit</small>
                </div>

                <div class="sh-fg">
                    <label>Overtime Starts</label>
                    <input type="time" name="overtime_starts"
                           value="<?= e($editShift['overtime_starts'] ?? '') ?>">
                    <small>After this time, overtime count hoga</small>
                </div>

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Color</label>
                        <input type="color" name="color"
                               value="<?= e($editShift['color'] ?? '#2563EB') ?>"
                               style="height:44px; padding:2px;">
                    </div>
                    <div class="sh-fg">
                        <label>Icon</label>
                        <select name="icon">
                            <?php foreach ($iconOptions as $ic): ?>
                                <option value="<?= $ic ?>" <?= ($editShift['icon'] ?? 'bi-clock-fill') === $ic ? 'selected' : '' ?>><?= $ic ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="sh-fg">
                    <label>Description</label>
                    <input type="text" name="description"
                           value="<?= e($editShift['description'] ?? '') ?>"
                           placeholder="Optional description">
                </div>

                <label style="display:flex; align-items:center; gap:10px; padding:12px 14px;
                              background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:11px;
                              cursor:pointer; margin-bottom:14px;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editShift['is_active'] ?? 1) ? 'checked' : '' ?>
                           style="width:18px; height:18px; accent-color:#2563EB;">
                    <span style="font-size:13px; font-weight:700;">Active</span>
                </label>

                <button type="submit" class="sh-btn primary" style="width:100%; justify-content:center; padding:13px;">
                    <i class="bi bi-check-lg"></i> <?= $editShift ? 'Update Shift' : 'Create Shift' ?>
                </button>
            </form>
        </div>

        <!-- Shifts List -->
        <div>
            <div class="sh-card">
                <div class="sh-card-head">
                    <h5 class="sh-card-title"><i class="bi bi-collection-fill"></i> All Shifts (<?= count($shifts) ?>)</h5>
                </div>

                <?php if (empty($shifts)): ?>
                    <div class="sh-empty">
                        <i class="bi bi-clock"></i>
                        <p>No shifts yet</p>
                    </div>
                <?php else: foreach ($shifts as $s):
                    $color = $s['color'] ?: '#2563EB';
                ?>
                    <div class="shift-card <?= !$s['is_active'] ? 'inactive' : '' ?>" style="--shift-color: <?= e($color) ?>;">
                        <div class="shift-icon" style="background: <?= e($color) ?>;">
                            <i class="bi <?= e($s['icon'] ?: 'bi-clock-fill') ?>"></i>
                        </div>
                        <div class="shift-info">
                            <div class="shift-name">
                                <?= e($s['shift_name']) ?>
                                <span class="shift-code"><?= e($s['shift_code']) ?></span>
                                <?php if (!$s['is_active']): ?>
                                    <span style="font-size:10.5px; background:#f1f5f9; color:#64748b; padding:2px 8px; border-radius:20px; font-weight:800;">INACTIVE</span>
                                <?php endif; ?>
                            </div>
                            <div class="shift-times">
                                <i class="bi bi-clock"></i>
                                <?= date('h:i A', strtotime($s['start_time'])) ?>
                                <i class="bi bi-arrow-right" style="font-size:11px; opacity:0.5;"></i>
                                <?= date('h:i A', strtotime($s['end_time'])) ?>
                            </div>
                            <div class="shift-meta">
                                <span><i class="bi bi-people-fill"></i> <?= (int)$s['user_count'] ?> assigned</span>
                                <span><i class="bi bi-cup-hot"></i> <?= (int)$s['break_minutes'] ?>m break</span>
                                <span><i class="bi bi-hourglass"></i> <?= (int)$s['grace_minutes'] ?>m grace</span>
                                <?php if ($s['late_threshold']): ?>
                                    <span><i class="bi bi-clock-history"></i> Late after <?= date('h:i A', strtotime($s['late_threshold'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="shift-actions">
                            <a href="?edit=<?= (int)$s['id'] ?>" class="sh-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="toggle_shift">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button class="sh-btn sm icon-only" title="Toggle"><i class="bi bi-toggle-<?= $s['is_active'] ? 'on' : 'off' ?>"></i></button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this shift?');">
                                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="delete_shift">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button class="sh-btn sm icon-only danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         TAB: ASSIGN
         ============================================================ -->
    <?php elseif ($tab === 'assign'): ?>

    <div class="sh-layout">
        <div class="sh-card" style="position: sticky; top: 80px;">
            <div class="sh-card-head">
                <h5 class="sh-card-title"><i class="bi bi-person-plus-fill"></i> Assign Shift</h5>
            </div>

            <form method="POST" id="assignForm">
                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="assign_shift">

                <div class="sh-fg">
                    <label>Select Shift *</label>
                    <select name="shift_id" required>
                        <option value="">— Choose shift —</option>
                        <?php foreach ($shifts as $s): if (!$s['is_active']) continue; ?>
                            <option value="<?= (int)$s['id'] ?>">
                                <?= e($s['shift_name']) ?> (<?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="sh-grid-2">
                    <div class="sh-fg">
                        <label>Effective From</label>
                        <input type="date" name="effective_from" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="sh-fg">
                        <label>Effective To</label>
                        <input type="date" name="effective_to">
                        <small>Leave blank for ongoing</small>
                    </div>
                </div>

                <div class="sh-fg">
                    <label>Notes</label>
                    <input type="text" name="notes" placeholder="Optional notes...">
                </div>

                <div class="sh-fg">
                    <label>Select Employees *</label>
                    <div style="display:flex; gap:8px; margin-bottom:8px;">
                        <button type="button" class="sh-btn sm" onclick="selectAllUsers(true)">Select All</button>
                        <button type="button" class="sh-btn sm" onclick="selectAllUsers(false)">Clear</button>
                        <span id="selectedCount" style="margin-left:auto; font-size:11.5px; color:#94a3b8; font-weight:700; align-self:center;">0 selected</span>
                    </div>

                    <div style="position:relative; margin-bottom:10px;">
                        <input type="text" id="userSearch" placeholder="Search employee..."
                               style="width:100%; padding:10px 14px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:13px; outline:none;">
                    </div>

                    <div class="user-pick-list" id="userPickList">
                        <?php if (empty($allUsers)): ?>
                            <div style="text-align:center; padding:30px; color:#94a3b8; font-size:13px;">No users found</div>
                        <?php else: foreach ($allUsers as $u): ?>
                            <label class="user-pick-item" data-search="<?= e(strtolower(($u['full_name'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['employee_code'] ?? ''))) ?>">
                                <input type="checkbox" name="user_ids[]" value="<?= (int)$u['id'] ?>" onchange="updateUserCount()">
                                <img src="<?= e(get_avatar_url($u['avatar'] ?? null, $u['full_name'] ?? 'U')) ?>" class="user-pick-avatar" alt="">
                                <div class="user-pick-info">
                                    <div class="user-pick-name"><?= e($u['full_name'] ?? 'Unknown') ?></div>
                                    <div class="user-pick-meta"><?= e($u['employee_code'] ?? '') ?></div>
                                </div>
                                <?php if (!empty($u['current_shift'])): ?>
                                    <span class="user-pick-current"><?= e($u['current_shift']) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <button type="submit" class="sh-btn primary" style="width:100%; justify-content:center; padding:13px;">
                    <i class="bi bi-check-lg"></i> Assign Shift
                </button>
            </form>
        </div>

        <div class="sh-card">
            <div class="sh-card-head">
                <h5 class="sh-card-title"><i class="bi bi-info-circle-fill"></i> How It Works</h5>
            </div>
            <ol style="font-size:13.5px; line-height:1.9; color:#475569; padding-left:20px; margin:0;">
                <li>Upar se <strong>shift select</strong> karo</li>
                <li><strong>Effective date</strong> set karo (from - to)</li>
                <li>Employees <strong>select</strong> karo (multiple)</li>
                <li><strong>Assign</strong> click karo</li>
                <li>Employee ko notification milega</li>
                <li>Attendance analytics ab <strong>shift-based thresholds</strong> use karega</li>
                <li>Roster tab me current assignment dikhega</li>
            </ol>

            <div style="margin-top:24px; padding:16px; background:#fef3c7; border:1.5px solid #fcd34d; border-radius:12px;">
                <div style="font-size:12.5px; font-weight:800; color:#92400e; margin-bottom:6px;">
                    <i class="bi bi-lightbulb-fill"></i> Pro Tip
                </div>
                <div style="font-size:12.5px; color:#78350f; line-height:1.6;">
                    Shift change karne se pehle, purane assignment ka <strong>effective_to</strong> date set karo. Warna system purana assignment auto-close kar dega.
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         TAB: ROSTER
         ============================================================ -->
    <?php else: ?>

    <div class="sh-card">
        <div class="sh-card-head">
            <h5 class="sh-card-title"><i class="bi bi-people-fill"></i> Active Roster (<?= count($assignments) ?>)</h5>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="sh-empty">
                <i class="bi bi-people"></i>
                <p>No active shift assignments</p>
                <a href="?tab=assign" class="sh-btn primary" style="margin-top:12px;">
                    <i class="bi bi-person-plus-fill"></i> Assign Shift
                </a>
            </div>
        <?php else: foreach ($assignments as $a):
            $color = $a['color'] ?: '#2563EB';
        ?>
            <div class="roster-row">
                <img src="<?= e(get_avatar_url($a['avatar'] ?? null, $a['full_name'] ?? 'U')) ?>"
                     style="width:44px; height:44px; border-radius:50%; object-fit:cover; border:2px solid #e2e8f0;" alt="">
                <div style="flex:1; min-width:0;">
                    <div style="font-size:14px; font-weight:800; color:#0f172a; margin-bottom:2px;">
                        <?= e($a['full_name']) ?>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8;">
                        <?= e($a['employee_code'] ?? '') ?>
                        <?= !empty($a['designation']) ? ' • ' . e(mb_substr($a['designation'], 0, 40)) : '' ?>
                    </div>
                </div>
                <span class="roster-shift-badge" style="background: <?= e($color) ?>;">
                    <i class="bi <?= e($a['icon'] ?: 'bi-clock-fill') ?>"></i>
                    <?= e($a['shift_code']) ?>
                </span>
                <div style="font-size:11.5px; color:#64748b; text-align:right; min-width:130px;">
                    <div><strong><?= date('h:i A', strtotime($a['start_time'])) ?></strong> - <strong><?= date('h:i A', strtotime($a['end_time'])) ?></strong></div>
                    <div style="font-size:10.5px; color:#94a3b8;">
                        From <?= date('d M Y', strtotime($a['effective_from'])) ?>
                        <?= !empty($a['effective_to']) ? ' to ' . date('d M Y', strtotime($a['effective_to'])) : '' ?>
                    </div>
                </div>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this assignment?');">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="remove_assignment">
                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                    <button class="sh-btn sm icon-only danger" title="Remove"><i class="bi bi-x-lg"></i></button>
                </form>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <?php endif; ?>

</div>

<script src="/work-portal/assets/js/admin-pages/manage-shifts.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
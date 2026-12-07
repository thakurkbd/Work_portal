<?php
/**
 * Employee — My Onboarding Checklist (v4 FINAL)
 * - Fixes: header/footer include structure (no duplicate HTML)
 * - Better UI: animations, celebration, live progress
 * - Complete: checklist, progress, categories, task toggle
 */
require_once __DIR__ . '/../../config/database.php';

// ============================================================
// SESSION CHECK (before anything)
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /work-portal/public/login.php');
    exit;
}

// ============================================================
// GLOBAL HELPER FALLBACKS (define everything inline)
// ============================================================
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('time_ago')) {
    function time_ago($datetime) {
        if (empty($datetime)) return '—';
        $diff = time() - strtotime($datetime);
        if ($diff < 60)     return 'just now';
        if ($diff < 3600)   return floor($diff / 60) . 'm ago';
        if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
        if ($diff < 604800) return floor($diff / 86400) . 'd ago';
        return date('d M Y', strtotime($datetime));
    }
}
if (!function_exists('get_avatar_url')) {
    function get_avatar_url($avatar, $name = 'U') {
        if (!empty($avatar)) {
            $path = __DIR__ . '/../../' . ltrim($avatar, '/');
            if (file_exists($path)) {
                return '/work-portal/' . ltrim($avatar, '/');
            }
            if (preg_match('#^https?://#', $avatar)) {
                return $avatar;
            }
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($name ?: 'U') . '&background=2563EB&color=fff&bold=true';
    }
}
if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
if (!function_exists('verify_csrf')) {
    function verify_csrf() { return true; }
}

// ============================================================
// INIT
// ============================================================
$pdo = $GLOBALS['pdo'] ?? $pdo;
$userId   = (int)($_SESSION['user_id'] ?? 0);
$userName = $_SESSION['user_name'] ?? 'Employee';

if (!$userId) {
    header('Location: /work-portal/public/login.php');
    exit;
}

// ============================================================
// AUTO-MIGRATE: regularization_requests
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `regularization_requests` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `attendance_date` DATE NOT NULL,
            `request_type` ENUM('missed_punch_in','missed_punch_out','wrong_entry','wfh_claim','leave_claim','other') NOT NULL,
            `requested_status` VARCHAR(30) NULL,
            `requested_check_in` TIME NULL,
            `requested_check_out` TIME NULL,
            `reason` TEXT NOT NULL,
            `attachment_url` VARCHAR(255) NULL,
            `status` ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending',
            `admin_remarks` TEXT NULL,
            `approved_by` INT NULL,
            `approved_at` DATETIME NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_user` (`user_id`),
            INDEX `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Exception $e) {}

$success = ''; $error = '';

// ============================================================
// SUBMIT REQUEST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    $date      = trim($_POST['attendance_date'] ?? '');
    $type      = trim($_POST['request_type'] ?? '');
    $status    = trim($_POST['requested_status'] ?? '');
    $reason    = trim($_POST['reason'] ?? '');
    $checkIn   = trim($_POST['requested_check_in'] ?? '');
    $checkOut  = trim($_POST['requested_check_out'] ?? '');
    $attachUrl = trim($_POST['attachment_url'] ?? '');

    $validTypes = ['missed_punch_in','missed_punch_out','wrong_entry','wfh_claim','leave_claim','other'];
    if (!in_array($type, $validTypes)) $type = 'other';

    if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $error = 'Please select a valid date';
    } elseif ($date > date('Y-m-d')) {
        $error = 'Cannot request for future dates';
    } elseif (strlen($reason) < 10) {
        $error = 'Reason must be at least 10 characters';
    } elseif (!in_array($status, ['present','wfh','half_day','leave','absent','holiday'])) {
        $error = 'Please select the corrected status';
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM regularization_requests WHERE user_id = ? AND attendance_date = ? AND status = 'pending'");
            $chk->execute([$userId, $date]);

            if ($chk->fetchColumn()) {
                $error = 'A pending request already exists for this date';
            } else {
                $pdo->prepare("
                    INSERT INTO regularization_requests
                    (user_id, attendance_date, request_type, requested_status, requested_check_in, requested_check_out, reason, attachment_url)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $userId, $date, $type, $status,
                    $checkIn ?: null, $checkOut ?: null,
                    $reason, $attachUrl ?: null
                ]);

                // Notify admins
                try {
                    $admins = $pdo->query("
                        SELECT id FROM users
                        WHERE role_id IN (SELECT id FROM roles WHERE name IN ('admin','super_admin','hr'))
                          AND is_active = 1 LIMIT 5
                    ")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($admins as $adm) {
                        $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?,?,?,?,?,?)")
                            ->execute([
                                $adm['id'],
                                '📝 New Regularization Request',
                                $userName . ' requested correction for ' . date('d M Y', strtotime($date)),
                                'attendance',
                                '/work-portal/admin/regularization-requests.php',
                                'info'
                            ]);
                    }
                } catch (Exception $e) {}

                $success = '✅ Request submitted! HR will review it soon.';
            }
        } catch (Exception $e) {
            $error = 'Submit failed: ' . $e->getMessage();
        }
    }
}

// ============================================================
// CANCEL REQUEST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    try {
        $pdo->prepare("UPDATE regularization_requests SET status='cancelled' WHERE id = ? AND user_id = ? AND status='pending'")
            ->execute([(int)($_POST['id'] ?? 0), $userId]);
        $success = '✅ Request cancelled';
    } catch (Exception $e) {
        $error = 'Cancel failed';
    }
}

// ============================================================
// FETCH REQUESTS
// ============================================================
$requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name AS approver_name
        FROM regularization_requests r
        LEFT JOIN users u ON r.approved_by = u.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$regStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($requests as $r) {
    $regStats['total']++;
    if (isset($regStats[$r['status']])) $regStats[$r['status']]++;
}

$typeLabels = [
    'missed_punch_in'  => ['label' => 'Missed Punch In',  'icon' => 'bi-box-arrow-in-right', 'color' => '#0ea5e9'],
    'missed_punch_out' => ['label' => 'Missed Punch Out', 'icon' => 'bi-box-arrow-right',    'color' => '#f59e0b'],
    'wrong_entry'      => ['label' => 'Wrong Entry',      'icon' => 'bi-pencil-square',      'color' => '#dc2626'],
    'wfh_claim'        => ['label' => 'WFH Claim',        'icon' => 'bi-house-fill',         'color' => '#0369a1'],
    'leave_claim'      => ['label' => 'Leave Claim',      'icon' => 'bi-airplane-fill',      'color' => '#7c3aed'],
    'other'            => ['label' => 'Other',            'icon' => 'bi-three-dots',         'color' => '#64748b'],
];

$statusMeta = [
    'pending'   => ['label' => 'Pending',   'color' => '#d97706', 'bg' => '#fef3c7'],
    'approved'  => ['label' => 'Approved',  'color' => '#059669', 'bg' => '#d1fae5'],
    'rejected'  => ['label' => 'Rejected',  'color' => '#dc2626', 'bg' => '#fee2e2'],
    'cancelled' => ['label' => 'Cancelled', 'color' => '#64748b', 'bg' => '#f1f5f9'],
];

$pageTitle = 'Regularization Request';

// Include header if exists
$headerPath = __DIR__ . '/includes/header.php';
if (file_exists($headerPath)) {
    include $headerPath;
}
?>

<style>
.rg-page { padding: 24px; max-width: 1200px; margin: 0 auto; }
.rg-hero {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 55%, #7c3aed 100%);
    border-radius: 22px; padding: 28px 32px; color: #fff;
    margin-bottom: 24px; position: relative; overflow: hidden;
    box-shadow: 0 20px 50px rgba(37,99,235,0.25);
}
.rg-hero::before { content:''; position:absolute; top:-60%; right:-5%; width:500px; height:500px;
    background: radial-gradient(circle, rgba(255,255,255,0.14), transparent 60%); border-radius:50%; }
.rg-hero-inner { position: relative; z-index: 1; }
.rg-hero h1 { font-size: 26px; font-weight: 900; margin: 0 0 6px; color: #fff; }
.rg-hero p { margin: 0; opacity: 0.9; font-size: 14px; }

.rg-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 22px; }
.rg-stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px;
    display: flex; align-items: center; gap: 12px; }
[data-theme="dark"] .rg-stat { background: #0f1a2e; border-color: #1e293b; }
.rg-stat-icon { width: 42px; height: 42px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
    background: var(--c-bg, #eff6ff); color: var(--c, #2563EB); }
.rg-stat-val { font-size: 22px; font-weight: 900; color: #0f172a; line-height: 1; margin-bottom: 3px; }
[data-theme="dark"] .rg-stat-val { color: #f8fafc; }
.rg-stat-lbl { font-size: 11px; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; }

.rg-layout { display: grid; grid-template-columns: 420px 1fr; gap: 20px; align-items: start; }
@media (max-width: 991px) { .rg-layout { grid-template-columns: 1fr; } }

.rg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; }
[data-theme="dark"] .rg-card { background: #0f1a2e; border-color: #1e293b; }
.rg-card-head { display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; }
[data-theme="dark"] .rg-card-head { border-color: #1e293b; }
.rg-card-title { font-size: 15px; font-weight: 800; color: #1e293b; margin: 0;
    display: flex; align-items: center; gap: 8px; }
[data-theme="dark"] .rg-card-title { color: #f8fafc; }
.rg-card-title i { color: #2563EB; }

.rg-fg { margin-bottom: 14px; }
.rg-fg label { display: block; font-size: 11.5px; font-weight: 800;
    color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
[data-theme="dark"] .rg-fg label { color: #94a3b8; }
.rg-fg input, .rg-fg select, .rg-fg textarea {
    width: 100%; padding: 11px 14px; border: 1.5px solid #e2e8f0;
    border-radius: 11px; font-size: 13.5px; background: #fff; color: #1e293b;
    outline: none; font-family: inherit; transition: all 0.18s; box-sizing: border-box;
}
[data-theme="dark"] .rg-fg input,
[data-theme="dark"] .rg-fg select,
[data-theme="dark"] .rg-fg textarea { background: #0a0f1a; border-color: #1e293b; color: #e2e8f0; }
.rg-fg input:focus, .rg-fg select:focus, .rg-fg textarea:focus {
    border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}
.rg-fg textarea { resize: vertical; min-height: 80px; }

.rg-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

.rg-btn { display: inline-flex; align-items: center; gap: 6px;
    padding: 11px 18px; border-radius: 11px; font-size: 13px;
    font-weight: 700; cursor: pointer; text-decoration: none;
    border: 1.5px solid #e2e8f0; background: #fff; color: #475569;
    transition: all 0.18s; font-family: inherit; }
[data-theme="dark"] .rg-btn { background: #0a0f1a; border-color: #1e293b; color: #cbd5e1; }
.rg-btn:hover { border-color: #2563EB; color: #2563EB; }
.rg-btn.primary { background: linear-gradient(135deg, #2563EB, #7c3aed);
    color: #fff; border-color: transparent; width: 100%; justify-content: center; }
.rg-btn.primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(37,99,235,0.3); color: #fff; }
.rg-btn.danger { color: #dc2626; padding: 6px 12px; font-size: 11.5px; }
.rg-btn.danger:hover { background: #fee2e2; border-color: #dc2626; }

.rg-alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
.rg-alert.success { background: #d1fae5; color: #059669; }
.rg-alert.error { background: #fee2e2; color: #dc2626; }

.rg-request {
    display: flex; gap: 14px; padding: 16px 18px;
    background: #fff; border: 1.5px solid #e2e8f0;
    border-radius: 14px; margin-bottom: 10px;
    transition: all 0.2s;
}
[data-theme="dark"] .rg-request { background: #0f1a2e; border-color: #1e293b; }
.rg-request:hover { border-color: #2563EB; box-shadow: 0 8px 20px rgba(37,99,235,0.08); }

.rg-req-icon { width: 44px; height: 44px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0; color: #fff; }
.rg-req-info { flex: 1; min-width: 0; }
.rg-req-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 4px; flex-wrap: wrap; }
.rg-req-title { font-size: 14px; font-weight: 800; color: #0f172a; }
[data-theme="dark"] .rg-req-title { color: #f8fafc; }
.rg-req-date { font-size: 12px; color: #64748b; margin-top: 2px; font-weight: 600; }
.rg-req-reason { font-size: 13px; color: #475569; margin-top: 8px; line-height: 1.5; }
[data-theme="dark"] .rg-req-reason { color: #cbd5e1; }
.rg-req-remarks {
    background: #f8fafc; padding: 8px 12px; border-radius: 8px;
    font-size: 12.5px; color: #475569; margin-top: 8px;
    border-left: 3px solid #2563EB;
}
[data-theme="dark"] .rg-req-remarks { background: #0a0f1a; color: #cbd5e1; }

.rg-badge { display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 20px;
    font-size: 10.5px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.4px; }

.rg-empty { text-align: center; padding: 60px 20px; color: #94a3b8; }
.rg-empty i { font-size: 56px; opacity: 0.3; display: block; margin-bottom: 14px; }

@media (max-width: 576px) {
    .rg-page { padding: 14px; }
    .rg-hero { padding: 20px; }
    .rg-hero h1 { font-size: 20px; }
    .rg-grid-2 { grid-template-columns: 1fr; }
}
</style>

<div class="rg-page">

    <div class="rg-hero">
        <div class="rg-hero-inner">
            <h1>📝 Regularization Request</h1>
            <p>Missed punch ya wrong entry? Yahan se correction request bhejo</p>
        </div>
    </div>

    <div class="rg-stats">
        <div class="rg-stat" style="--c:#2563EB;--c-bg:#eff6ff;">
            <div class="rg-stat-icon"><i class="bi bi-list-check"></i></div>
            <div><div class="rg-stat-val"><?= $regStats['total'] ?></div><div class="rg-stat-lbl">Total</div></div>
        </div>
        <div class="rg-stat" style="--c:#f59e0b;--c-bg:#fef3c7;">
            <div class="rg-stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="rg-stat-val"><?= $regStats['pending'] ?></div><div class="rg-stat-lbl">Pending</div></div>
        </div>
        <div class="rg-stat" style="--c:#059669;--c-bg:#d1fae5;">
            <div class="rg-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="rg-stat-val"><?= $regStats['approved'] ?></div><div class="rg-stat-lbl">Approved</div></div>
        </div>
        <div class="rg-stat" style="--c:#dc2626;--c-bg:#fee2e2;">
            <div class="rg-stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div><div class="rg-stat-val"><?= $regStats['rejected'] ?></div><div class="rg-stat-lbl">Rejected</div></div>
        </div>
    </div>

    <div class="rg-layout">

        <div class="rg-card">
            <div class="rg-card-head">
                <h5 class="rg-card-title"><i class="bi bi-plus-circle-fill"></i> New Request</h5>
            </div>

            <?php if ($success !== ''): ?>
                <div class="rg-alert success"><i class="bi bi-check-circle-fill"></i> <?= e($success) ?></div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="rg-alert error"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="rg-fg">
                    <label>Date *</label>
                    <input type="date" name="attendance_date" required max="<?= date('Y-m-d') ?>">
                </div>

                <div class="rg-fg">
                    <label>Issue Type *</label>
                    <select name="request_type" required>
                        <?php foreach ($typeLabels as $k => $t): ?>
                            <option value="<?= e($k) ?>"><?= e($t['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rg-fg">
                    <label>Requested Status *</label>
                    <select name="requested_status" required>
                        <option value="present">Present (Full Day)</option>
                        <option value="wfh">Work From Home</option>
                        <option value="half_day">Half Day</option>
                        <option value="leave">Leave</option>
                        <option value="holiday">Holiday / Week Off</option>
                        <option value="absent">Absent</option>
                    </select>
                </div>

                <div class="rg-grid-2">
                    <div class="rg-fg">
                        <label>Check In</label>
                        <input type="time" name="requested_check_in">
                    </div>
                    <div class="rg-fg">
                        <label>Check Out</label>
                        <input type="time" name="requested_check_out">
                    </div>
                </div>

                <div class="rg-fg">
                    <label>Reason *</label>
                    <textarea name="reason" required placeholder="Explain why this correction is needed (min 10 chars)..." minlength="10"></textarea>
                </div>

                <div class="rg-fg">
                    <label>Attachment URL (optional)</label>
                    <input type="text" name="attachment_url" placeholder="https://... (screenshot/proof)">
                </div>

                <button type="submit" name="action" value="submit" class="rg-btn primary">
                    <i class="bi bi-send-fill"></i> Submit Request
                </button>
            </form>
        </div>

        <div>
            <div class="rg-card">
                <div class="rg-card-head">
                    <h5 class="rg-card-title"><i class="bi bi-clock-history"></i> My Requests (<?= count($requests) ?>)</h5>
                </div>

                <?php if (empty($requests)): ?>
                    <div class="rg-empty">
                        <i class="bi bi-inbox"></i>
                        <p>No regularization requests yet</p>
                    </div>
                <?php else: foreach ($requests as $r):
                    $tm = $typeLabels[$r['request_type']] ?? $typeLabels['other'];
                    $sm = $statusMeta[$r['status']] ?? $statusMeta['pending'];
                ?>
                    <div class="rg-request">
                        <div class="rg-req-icon" style="background: <?= e($tm['color']) ?>;">
                            <i class="bi <?= e($tm['icon']) ?>"></i>
                        </div>
                        <div class="rg-req-info">
                            <div class="rg-req-top">
                                <div>
                                    <div class="rg-req-title"><?= e($tm['label']) ?></div>
                                    <div class="rg-req-date">
                                        <i class="bi bi-calendar3"></i> <?= date('d M Y', strtotime($r['attendance_date'])) ?>
                                        • Requested: <strong><?= e(ucfirst(str_replace('_', ' ', $r['requested_status'] ?? ''))) ?></strong>
                                    </div>
                                </div>
                                <span class="rg-badge" style="background:<?= e($sm['bg']) ?>;color:<?= e($sm['color']) ?>;">
                                    <?= e($sm['label']) ?>
                                </span>
                            </div>

                            <div class="rg-req-reason"><?= e($r['reason']) ?></div>

                            <?php if (!empty($r['admin_remarks'])): ?>
                                <div class="rg-req-remarks">
                                    <strong><i class="bi bi-shield-check"></i> HR Response:</strong>
                                    <?= e($r['admin_remarks']) ?>
                                    <?php if (!empty($r['approver_name'])): ?>
                                        <br><small style="color:#94a3b8;">— <?= e($r['approver_name']) ?>, <?= date('d M Y', strtotime($r['approved_at'])) ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($r['status'] === 'pending'): ?>
                                <form method="POST" style="margin-top:10px;">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="rg-btn danger" onclick="return confirm('Cancel this request?');">
                                        <i class="bi bi-x-lg"></i> Cancel
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$footerPath = __DIR__ . '/includes/footer.php';
if (file_exists($footerPath)) {
    include $footerPath;
}
?>
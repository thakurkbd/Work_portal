<?php
/**
 * Attendance Regularization Requests
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

// Ensure table
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance_regularizations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `attendance_date` DATE NOT NULL,
        `requested_status` VARCHAR(30) NOT NULL,
        `reason` TEXT,
        `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
        `reviewed_by` INT NULL,
        `reviewed_at` DATETIME NULL,
        `review_note` TEXT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_user_date (user_id, attendance_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'approve' || $action === 'reject') {
        $id = (int)($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        try {
            $pdo->beginTransaction();
            $r = $pdo->prepare("SELECT * FROM attendance_regularizations WHERE id = ?");
            $r->execute([$id]);
            $req = $r->fetch(PDO::FETCH_ASSOC);
            if (!$req) throw new Exception('Request not found');

            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            $pdo->prepare("UPDATE attendance_regularizations SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?")
                ->execute([$newStatus, current_user_id(), $note, $id]);

            if ($action === 'approve') {
                $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $chk->execute([$req['user_id'], $req['attendance_date']]);
                $attId = $chk->fetchColumn();
                if ($attId) {
                    $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$req['requested_status'], $attId]);
                } else {
                    $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, created_at) VALUES (?,?,?,NOW())")
                        ->execute([$req['user_id'], $req['attendance_date'], $req['requested_status']]);
                }
            }
            $pdo->commit();
            flash_success("Request " . $newStatus);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash_error('Failed: ' . $e->getMessage());
        }
        redirect('attendance_regularization.php');
    }

    if ($action === 'new_request') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $date = trim($_POST['date'] ?? '');
        $st = trim($_POST['status'] ?? 'present');
        $reason = trim($_POST['reason'] ?? '');
        if (!$uid || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            flash_error('Invalid input');
        } else {
            try {
                $pdo->prepare("INSERT INTO attendance_regularizations (user_id, attendance_date, requested_status, reason, created_at) VALUES (?,?,?,?,NOW())")
                    ->execute([$uid, $date, $st, $reason]);
                flash_success('Regularization request submitted');
            } catch (Exception $e) { flash_error($e->getMessage()); }
        }
        redirect('attendance_regularization.php');
    }
}

$statusFilter = $_GET['status'] ?? 'pending';
$requests = [];
try {
    $sql = "SELECT ar.*, u.full_name, u.employee_code, u.avatar,
            rv.full_name AS reviewer_name
        FROM attendance_regularizations ar
        LEFT JOIN users u ON ar.user_id = u.id
        LEFT JOIN users rv ON ar.reviewed_by = rv.id";
    if (in_array($statusFilter, ['pending','approved','rejected'])) {
        $sql .= " WHERE ar.status = ?";
        $stmt = $pdo->prepare($sql . " ORDER BY ar.created_at DESC LIMIT 200");
        $stmt->execute([$statusFilter]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY ar.created_at DESC LIMIT 200");
    }
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
try {
    foreach ($pdo->query("SELECT status, COUNT(*) c FROM attendance_regularizations GROUP BY status")->fetchAll() as $r) {
        $counts[$r['status']] = (int)$r['c'];
    }
} catch (Exception $e) {}

$employees = [];
try {
    $employees = $pdo->query("SELECT id, full_name, employee_code FROM users WHERE is_active = 1 AND deleted_at IS NULL ORDER BY full_name LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance_regularization.css">

<div class="reg-page">
    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <a href="monthly_attendance-report_manage.php" class="reg-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>

    <div class="reg-hero">
        <a href="#new" class="reg-new-btn" onclick="document.getElementById('newForm').scrollIntoView({behavior:'smooth'});return false;">
            <i class="bi bi-plus-circle"></i> New Request
        </a>
        <h1>⏰ Attendance Regularization</h1>
        <p>Review and approve attendance corrections</p>
    </div>

    <div class="reg-tabs">
        <a href="?status=pending" class="reg-tab <?= $statusFilter==='pending'?'active':'' ?>">
            <i class="bi bi-hourglass-split"></i> Pending <span class="cnt"><?= $counts['pending'] ?></span>
        </a>
        <a href="?status=approved" class="reg-tab <?= $statusFilter==='approved'?'active':'' ?>">
            <i class="bi bi-check-circle"></i> Approved <span class="cnt"><?= $counts['approved'] ?></span>
        </a>
        <a href="?status=rejected" class="reg-tab <?= $statusFilter==='rejected'?'active':'' ?>">
            <i class="bi bi-x-circle"></i> Rejected <span class="cnt"><?= $counts['rejected'] ?></span>
        </a>
        <a href="?status=all" class="reg-tab <?= $statusFilter==='all'?'active':'' ?>">
            <i class="bi bi-list"></i> All
        </a>
    </div>

    <div class="reg-card" id="newForm" style="padding:20px;margin-bottom:18px;">
        <h3 style="font-size:14px;font-weight:900;margin:0 0 14px;color:#0a0f1a;">
            <i class="bi bi-plus-circle-fill" style="color:#f59e0b;"></i> New Regularization Request
        </h3>
        <form method="POST">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="new_request">
            <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:10px;margin-bottom:10px;">
                <select name="user_id" required style="padding:10px;border:1.5px solid #e8edf5;border-radius:10px;font-size:13px;">
                    <option value="">— Select Employee —</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= e($emp['full_name']) ?> (<?= e($emp['employee_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date" required style="padding:10px;border:1.5px solid #e8edf5;border-radius:10px;font-size:13px;">
                <select name="status" required style="padding:10px;border:1.5px solid #e8edf5;border-radius:10px;font-size:13px;">
                    <option value="present">Present</option>
                    <option value="wfh">WFH</option>
                    <option value="half_day">Half Day</option>
                    <option value="leave">Leave</option>
                </select>
            </div>
            <textarea name="reason" placeholder="Reason for regularization..." required
                style="width:100%;padding:10px;border:1.5px solid #e8edf5;border-radius:10px;font-size:13px;min-height:60px;font-family:inherit;margin-bottom:10px;"></textarea>
            <button type="submit" class="reg-btn approve" style="padding:10px 22px;">
                <i class="bi bi-send-fill"></i> Submit Request
            </button>
        </form>
    </div>

    <div class="reg-card">
        <?php if (empty($requests)): ?>
            <div class="reg-empty">
                <i class="bi bi-inbox"></i>
                <h5 style="font-weight:800;font-size:15px;color:#475569;">No <?= e($statusFilter) ?> requests</h5>
            </div>
        <?php else: foreach ($requests as $r): ?>
            <div class="reg-row">
                <img src="<?= e(get_avatar_url($r['avatar'] ?? null, $r['full_name'])) ?>" class="reg-avatar">
                <div class="reg-info">
                    <div class="reg-name"><?= e($r['full_name'] ?? 'Unknown') ?></div>
                    <div class="reg-meta">
                        <span class="reg-date"><?= date('d M Y', strtotime($r['attendance_date'])) ?></span>
                        → Requested: <strong><?= e(ucfirst(str_replace('_',' ',$r['requested_status']))) ?></strong>
                    </div>
                    <?php if ($r['reason']): ?>
                        <div class="reg-reason">"<?= e($r['reason']) ?>"</div>
                    <?php endif; ?>
                </div>
                <span class="reg-badge <?= $r['status'] ?>"><?= $r['status'] ?></span>
                <?php if ($r['status'] === 'pending'): ?>
                    <div class="reg-actions">
                        <form method="POST" style="display:inline;" onsubmit="return promptNote(this, 'approve')">
                            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="note" class="noteInput">
                            <button type="submit" class="reg-btn approve"><i class="bi bi-check-lg"></i> Approve</button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return promptNote(this, 'reject')">
                            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="note" class="noteInput">
                            <button type="submit" class="reg-btn reject"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div style="font-size:11.5px;color:#94a3b8;text-align:right;">
                        <?= e($r['reviewer_name'] ?? 'System') ?><br>
                        <?= $r['reviewed_at'] ? date('d M Y H:i', strtotime($r['reviewed_at'])) : '' ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/attendance_regularization.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
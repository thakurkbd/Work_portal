<?php
/**
 * Leave Request Approval System
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance_leave_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `leave_type` ENUM('casual','paid','earned','sick','maternity','unpaid','comp_off') DEFAULT 'casual',
        `from_date` DATE NOT NULL,
        `to_date` DATE NOT NULL,
        `days` DECIMAL(4,1) DEFAULT 1,
        `reason` TEXT,
        `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
        `reviewed_by` INT NULL,
        `reviewed_at` DATETIME NULL,
        `review_note` TEXT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'approve' || $action === 'reject') {
        $id = (int)($_POST['id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        try {
            $pdo->beginTransaction();
            $r = $pdo->prepare("SELECT * FROM attendance_leave_requests WHERE id = ?");
            $r->execute([$id]);
            $req = $r->fetch(PDO::FETCH_ASSOC);
            if (!$req) throw new Exception('Not found');

            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            $pdo->prepare("UPDATE attendance_leave_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?")
                ->execute([$newStatus, current_user_id(), $note, $id]);

            if ($action === 'approve') {
                // Mark attendance as leave for the range
                $cur = strtotime($req['from_date']);
                $end = strtotime($req['to_date']);
                while ($cur <= $end) {
                    $d = date('Y-m-d', $cur);
                    $dow = date('N', $cur);
                    if ($dow < 6) { // skip weekends
                        $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                        $chk->execute([$req['user_id'], $d]);
                        $attId = $chk->fetchColumn();
                        if ($attId) {
                            $pdo->prepare("UPDATE attendance SET status = 'leave' WHERE id = ?")->execute([$attId]);
                        } else {
                            $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, created_at) VALUES (?,?,'leave',NOW())")
                                ->execute([$req['user_id'], $d]);
                        }
                    }
                    $cur = strtotime('+1 day', $cur);
                }
            }
            $pdo->commit();
            flash_success("Leave $newStatus");
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash_error($e->getMessage());
        }
        redirect('attendance_leave_requests.php');
    }
    if ($action === 'new_request') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $type = $_POST['leave_type'] ?? 'casual';
        $from = $_POST['from_date'] ?? '';
        $to = $_POST['to_date'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        if (!$uid || !$from || !$to) { flash_error('Invalid input'); }
        else {
            $days = (strtotime($to) - strtotime($from)) / 86400 + 1;
            try {
                $pdo->prepare("INSERT INTO attendance_leave_requests (user_id, leave_type, from_date, to_date, days, reason, created_at) VALUES (?,?,?,?,?,?,NOW())")
                    ->execute([$uid, $type, $from, $to, $days, $reason]);
                flash_success('Leave request submitted');
            } catch (Exception $e) { flash_error($e->getMessage()); }
        }
        redirect('attendance_leave_requests.php');
    }
}

$statusFilter = $_GET['status'] ?? 'pending';
$requests = [];
try {
    $sql = "SELECT lr.*, u.full_name, u.employee_code, u.avatar, rv.full_name AS reviewer_name
        FROM attendance_leave_requests lr
        LEFT JOIN users u ON lr.user_id = u.id
        LEFT JOIN users rv ON lr.reviewed_by = rv.id";
    if (in_array($statusFilter, ['pending','approved','rejected'])) {
        $stmt = $pdo->prepare($sql . " WHERE lr.status = ? ORDER BY lr.created_at DESC LIMIT 200");
        $stmt->execute([$statusFilter]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY lr.created_at DESC LIMIT 200");
    }
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$counts = ['pending'=>0,'approved'=>0,'rejected'=>0];
try {
    foreach ($pdo->query("SELECT status, COUNT(*) c FROM attendance_leave_requests GROUP BY status")->fetchAll() as $r) {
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

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance_leave_requests.css">

<div class="lv-page">
    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <a href="monthly_attendance-report_manage.php" class="lv-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>

    <div class="lv-hero">
        <h1>📅 Leave Requests</h1>
        <p>Approve or reject employee leave applications</p>
    </div>

    <div class="lv-tabs">
        <a href="?status=pending" class="lv-tab <?= $statusFilter==='pending'?'active':'' ?>">
            <i class="bi bi-hourglass"></i> Pending <span class="cnt"><?= $counts['pending'] ?></span>
        </a>
        <a href="?status=approved" class="lv-tab <?= $statusFilter==='approved'?'active':'' ?>">
            <i class="bi bi-check-circle"></i> Approved <span class="cnt"><?= $counts['approved'] ?></span>
        </a>
        <a href="?status=rejected" class="lv-tab <?= $statusFilter==='rejected'?'active':'' ?>">
            <i class="bi bi-x-circle"></i> Rejected <span class="cnt"><?= $counts['rejected'] ?></span>
        </a>
        <a href="?status=all" class="lv-tab <?= $statusFilter==='all'?'active':'' ?>">
            <i class="bi bi-list"></i> All
        </a>
    </div>

    <div class="lv-card" style="padding:20px;">
        <h3 style="font-size:14px;font-weight:900;margin:0 0 14px;">
            <i class="bi bi-plus-circle-fill" style="color:#0ea5e9;"></i> New Leave Request
        </h3>
        <form method="POST">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="new_request">
            <div class="lv-form-grid">
                <div class="lv-field">
                    <label>Employee</label>
                    <select name="user_id" required>
                        <option value="">— Select —</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= e($emp['full_name']) ?> (<?= e($emp['employee_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lv-field">
                    <label>Type</label>
                    <select name="leave_type">
                        <option value="casual">Casual</option>
                        <option value="paid">Paid</option>
                        <option value="earned">Earned</option>
                        <option value="sick">Sick</option>
                        <option value="maternity">Maternity</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="comp_off">Comp Off</option>
                    </select>
                </div>
                <div class="lv-field">
                    <label>From</label>
                    <input type="date" name="from_date" required>
                </div>
                <div class="lv-field">
                    <label>To</label>
                    <input type="date" name="to_date" required>
                </div>
            </div>
            <textarea name="reason" placeholder="Reason for leave..." required
                style="width:100%;padding:10px;border:1.5px solid #e8edf5;border-radius:10px;font-size:13px;min-height:60px;font-family:inherit;margin-bottom:10px;"></textarea>
            <button type="submit" class="lv-btn approve" style="padding:10px 22px;">
                <i class="bi bi-send-fill"></i> Submit
            </button>
        </form>
    </div>

    <div class="lv-card">
        <?php if (empty($requests)): ?>
            <div class="lv-empty">
                <i class="bi bi-inbox"></i>
                <h5 style="font-weight:800;font-size:15px;color:#475569;">No <?= e($statusFilter) ?> leave requests</h5>
            </div>
        <?php else: foreach ($requests as $r): ?>
            <div class="lv-row">
                <img src="<?= e(get_avatar_url($r['avatar'] ?? null, $r['full_name'])) ?>" class="lv-avatar">
                <div class="lv-info">
                    <div class="lv-name"><?= e($r['full_name'] ?? '—') ?></div>
                    <div class="lv-range">
                        <span class="lv-days"><?= e(ucfirst(str_replace('_',' ',$r['leave_type']))) ?></span>
                        <strong><?= date('d M', strtotime($r['from_date'])) ?></strong> →
                        <strong><?= date('d M Y', strtotime($r['to_date'])) ?></strong>
                        • <?= (float)$r['days'] ?> day(s)
                    </div>
                    <?php if ($r['reason']): ?>
                        <div class="lv-reason">"<?= e($r['reason']) ?>"</div>
                    <?php endif; ?>
                </div>
                <span class="lv-badge <?= $r['status'] ?>"><?= $r['status'] ?></span>
                <?php if ($r['status'] === 'pending'): ?>
                    <div class="lv-actions">
                        <form method="POST" style="display:inline;" onsubmit="return askNote(this,'approve')">
                            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="note" class="noteInput">
                            <button type="submit" class="lv-btn approve"><i class="bi bi-check-lg"></i> Approve</button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return askNote(this,'reject')">
                            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input type="hidden" name="note" class="noteInput">
                            <button type="submit" class="lv-btn reject"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/attendance_leave_requests.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
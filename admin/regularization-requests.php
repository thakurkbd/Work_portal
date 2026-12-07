<?php
/**
 * Admin — Regularization Requests Manager
 * Approve / Reject with auto-apply attendance
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE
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
// APPROVE / REJECT
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['approve','reject'])) {
    verify_csrf();
    $id      = (int)($_POST['id'] ?? 0);
    $remarks = trim($_POST['remarks'] ?? '');
    $action  = $_POST['action'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM regularization_requests WHERE id = ?");
        $stmt->execute([$id]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$req) throw new Exception('Request not found');
        if ($req['status'] !== 'pending') throw new Exception('Request already processed');

        $pdo->beginTransaction();

        $newStatus = $action === 'approve' ? 'approved' : 'rejected';

        $pdo->prepare("
            UPDATE regularization_requests
            SET status = ?, admin_remarks = ?, approved_by = ?, approved_at = NOW()
            WHERE id = ?
        ")->execute([$newStatus, $remarks, (int)$_SESSION['user_id'], $id]);

        if ($action === 'approve') {
            $uid          = (int)$req['user_id'];
            $date         = $req['attendance_date'];
            $newStatusAtt = $req['requested_status'] ?: 'present';
            $checkIn      = $req['requested_check_in'];
            $checkOut     = $req['requested_check_out'];

            $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
            $chk->execute([$uid, $date]);
            $attId = $chk->fetchColumn();

            $hours = 0;
            if (in_array($newStatusAtt, ['present', 'wfh'])) {
                $hours = 8.5;
                if (!$checkIn)  $checkIn  = '09:30:00';
                if (!$checkOut) $checkOut = '18:00:00';
            } elseif ($newStatusAtt === 'half_day') {
                $hours = 4;
                if (!$checkIn)  $checkIn  = '09:30:00';
                if (!$checkOut) $checkOut = '13:30:00';
            }

            if ($attId) {
                $pdo->prepare("
                    UPDATE attendance
                    SET status = ?, check_in = ?, check_out = ?, working_hours = ?,
                        notes = CONCAT(COALESCE(notes, ''), ' | Regularized on ', NOW())
                    WHERE id = ?
                ")->execute([$newStatusAtt, $checkIn, $checkOut, $hours, $attId]);
            } else {
                $pdo->prepare("
                    INSERT INTO attendance (user_id, attendance_date, status, check_in, check_out, working_hours, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ")->execute([$uid, $date, $newStatusAtt, $checkIn, $checkOut, $hours]);
            }

            try {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?,?,?,?,?,?)")
                    ->execute([
                        $uid,
                        '✅ Regularization Approved',
                        'Your request for ' . date('d M Y', strtotime($date)) . ' has been approved.',
                        'attendance',
                        '/work-portal/public/employee/regularization-request.php',
                        'success'
                    ]);
            } catch (Exception $e) {}

            $success = "✅ Request approved & attendance updated for " . date('d M Y', strtotime($date));
        } else {
            try {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?,?,?,?,?,?)")
                    ->execute([
                        (int)$req['user_id'],
                        '❌ Regularization Rejected',
                        'Your request for ' . date('d M Y', strtotime($req['attendance_date'])) . ' was rejected. ' . ($remarks ? 'Reason: ' . $remarks : ''),
                        'attendance',
                        '/work-portal/public/employee/regularization-request.php',
                        'error'
                    ]);
            } catch (Exception $e) {}

            $success = "Request rejected";
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Action failed: ' . $e->getMessage();
    }
    redirect('regularization-requests.php?' . http_build_query($_GET));
}

// ============================================================
// FILTERS
// ============================================================
$statusFilter = $_GET['status'] ?? 'pending';
$search       = trim($_GET['q'] ?? '');

$where  = ["1=1"];
$params = [];

if ($statusFilter !== '') {
    $where[]  = "r.status = ?";
    $params[] = $statusFilter;
}
if ($search) {
    $where[]  = "(u.full_name LIKE ? OR r.reason LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name, u.email, u.avatar, u.employee_code, u.designation,
               a.full_name AS approver_name
        FROM regularization_requests r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN users a ON r.approved_by = a.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY
            CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END,
            r.created_at DESC
        LIMIT 200
    ");
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
try {
    $stats['total']    = (int)$pdo->query("SELECT COUNT(*) FROM regularization_requests")->fetchColumn();
    $stats['pending']  = (int)$pdo->query("SELECT COUNT(*) FROM regularization_requests WHERE status='pending'")->fetchColumn();
    $stats['approved'] = (int)$pdo->query("SELECT COUNT(*) FROM regularization_requests WHERE status='approved'")->fetchColumn();
    $stats['rejected'] = (int)$pdo->query("SELECT COUNT(*) FROM regularization_requests WHERE status='rejected'")->fetchColumn();
} catch (Exception $e) {}

$typeLabels = [
    'missed_punch_in'  => ['label' => 'Missed Punch In',  'icon' => 'bi-box-arrow-in-right', 'color' => '#0ea5e9'],
    'missed_punch_out' => ['label' => 'Missed Punch Out', 'icon' => 'bi-box-arrow-right',    'color' => '#f59e0b'],
    'wrong_entry'      => ['label' => 'Wrong Entry',      'icon' => 'bi-pencil-square',      'color' => '#dc2626'],
    'wfh_claim'        => ['label' => 'WFH Claim',        'icon' => 'bi-house-fill',         'color' => '#0369a1'],
    'leave_claim'      => ['label' => 'Leave Claim',      'icon' => 'bi-airplane-fill',      'color' => '#7c3aed'],
    'other'            => ['label' => 'Other',            'icon' => 'bi-three-dots',         'color' => '#64748b'],
];

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/regularization-requests.css">

<div class="ar-page">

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

    <div class="ar-hero">
        <div class="ar-hero-inner">
            <div>
                <h1>📝 Regularization Requests</h1>
                <p>Review and approve employee attendance corrections</p>
            </div>
        </div>
    </div>

    <div class="ar-stats">
        <a href="?status=" class="ar-stat <?= $statusFilter === '' ? 'active' : '' ?>" style="--c:#2563EB;--c-bg:#eff6ff;">
            <div class="ar-stat-icon"><i class="bi bi-collection-fill"></i></div>
            <div><div class="ar-stat-val"><?= $stats['total'] ?></div><div class="ar-stat-lbl">All</div></div>
        </a>
        <a href="?status=pending" class="ar-stat <?= $statusFilter === 'pending' ? 'active' : '' ?>" style="--c:#f59e0b;--c-bg:#fef3c7;">
            <div class="ar-stat-icon"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="ar-stat-val"><?= $stats['pending'] ?></div><div class="ar-stat-lbl">Pending</div></div>
        </a>
        <a href="?status=approved" class="ar-stat <?= $statusFilter === 'approved' ? 'active' : '' ?>" style="--c:#059669;--c-bg:#d1fae5;">
            <div class="ar-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="ar-stat-val"><?= $stats['approved'] ?></div><div class="ar-stat-lbl">Approved</div></div>
        </a>
        <a href="?status=rejected" class="ar-stat <?= $statusFilter === 'rejected' ? 'active' : '' ?>" style="--c:#dc2626;--c-bg:#fee2e2;">
            <div class="ar-stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div><div class="ar-stat-val"><?= $stats['rejected'] ?></div><div class="ar-stat-lbl">Rejected</div></div>
        </a>
    </div>

    <form method="GET" class="ar-toolbar">
        <div class="ar-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search by name or reason...">
        </div>
        <select name="status" class="ar-select" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="pending"   <?= $statusFilter==='pending'?'selected':'' ?>>Pending</option>
            <option value="approved"  <?= $statusFilter==='approved'?'selected':'' ?>>Approved</option>
            <option value="rejected"  <?= $statusFilter==='rejected'?'selected':'' ?>>Rejected</option>
            <option value="cancelled" <?= $statusFilter==='cancelled'?'selected':'' ?>>Cancelled</option>
        </select>
        <button type="submit" class="ar-btn ghost"><i class="bi bi-funnel-fill"></i> Apply</button>
        <?php if ($search || $statusFilter !== 'pending'): ?>
            <a href="regularization-requests.php" class="ar-btn ghost"><i class="bi bi-x-lg"></i> Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($requests)): ?>
        <div class="ar-empty">
            <i class="bi bi-inbox"></i>
            <h4>No requests found</h4>
            <p><?= $statusFilter === 'pending' ? 'All caught up!' : 'Try adjusting filters' ?></p>
        </div>
    <?php else: foreach ($requests as $r):
        $tm = $typeLabels[$r['request_type']] ?? $typeLabels['other'];
        $sm = [
            'pending'   => ['bg' => '#fef3c7', 'color' => '#d97706', 'label' => 'Pending'],
            'approved'  => ['bg' => '#d1fae5', 'color' => '#059669', 'label' => 'Approved'],
            'rejected'  => ['bg' => '#fee2e2', 'color' => '#dc2626', 'label' => 'Rejected'],
            'cancelled' => ['bg' => '#f1f5f9', 'color' => '#64748b', 'label' => 'Cancelled'],
        ][$r['status']] ?? ['bg' => '#f1f5f9', 'color' => '#64748b', 'label' => ucfirst($r['status'])];
    ?>
        <div class="ar-request <?= $r['status'] ?>">
            <div class="ar-req-icon" style="background: <?= $tm['color'] ?>;">
                <i class="bi <?= $tm['icon'] ?>"></i>
            </div>
            <div class="ar-req-body">
                <div class="ar-req-head">
                    <div class="ar-user-info">
                        <img src="<?= e(get_avatar_url($r['avatar'] ?? null, $r['full_name'] ?? 'U')) ?>" class="ar-avatar" alt="">
                        <div>
                            <div class="ar-user-name"><?= e($r['full_name'] ?? 'Unknown') ?></div>
                            <div class="ar-user-meta">
                                <?= e($r['employee_code'] ?? '') ?>
                                <?= !empty($r['designation']) ? ' • ' . e(mb_substr($r['designation'], 0, 40)) : '' ?>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <span class="ar-type-badge" style="background:<?= $tm['color'] ?>18;color:<?= $tm['color'] ?>;">
                            <i class="bi <?= $tm['icon'] ?>"></i> <?= $tm['label'] ?>
                        </span>
                        <span class="ar-status-badge" style="background:<?= $sm['bg'] ?>;color:<?= $sm['color'] ?>;">
                            <?= $sm['label'] ?>
                        </span>
                    </div>
                </div>

                <div class="ar-detail-row">
                    <span><i class="bi bi-calendar3"></i> <strong><?= date('d M Y', strtotime($r['attendance_date'])) ?></strong></span>
                    <span><i class="bi bi-flag"></i> Requested: <strong><?= ucfirst(str_replace('_', ' ', $r['requested_status'] ?? '—')) ?></strong></span>
                    <?php if ($r['requested_check_in']): ?>
                        <span><i class="bi bi-box-arrow-in-right"></i> <?= date('h:i A', strtotime($r['requested_check_in'])) ?></span>
                    <?php endif; ?>
                    <?php if ($r['requested_check_out']): ?>
                        <span><i class="bi bi-box-arrow-right"></i> <?= date('h:i A', strtotime($r['requested_check_out'])) ?></span>
                    <?php endif; ?>
                    <span><i class="bi bi-clock"></i> Submitted <?= function_exists('time_ago') ? time_ago($r['created_at']) : date('d M', strtotime($r['created_at'])) ?></span>
                </div>

                <div class="ar-reason">
                    <strong><i class="bi bi-chat-left-text-fill"></i> Reason:</strong><br>
                    <?= nl2br(e($r['reason'])) ?>
                </div>

                <?php if (!empty($r['attachment_url'])): ?>
                    <div style="margin-top:8px;">
                        <a href="<?= e($r['attachment_url']) ?>" target="_blank" style="color:#2563EB;font-size:12.5px;font-weight:700;text-decoration:none;">
                            <i class="bi bi-paperclip"></i> View Attachment
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($r['admin_remarks'])): ?>
                    <div class="ar-reason" style="background:<?= $r['status']==='approved'?'#d1fae5':($r['status']==='rejected'?'#fee2e2':'#f8fafc') ?>;color:<?= $r['status']==='approved'?'#065f46':($r['status']==='rejected'?'#991b1b':'#334155') ?>;">
                        <strong><i class="bi bi-shield-check"></i> HR Remarks:</strong><br>
                        <?= nl2br(e($r['admin_remarks'])) ?>
                        <?php if (!empty($r['approver_name'])): ?>
                            <br><small>— <?= e($r['approver_name']) ?>, <?= date('d M Y h:i A', strtotime($r['approved_at'])) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($r['status'] === 'pending'): ?>
                    <div class="ar-actions">
                        <button type="button" class="ar-btn approve" onclick="openAction(<?= (int)$r['id'] ?>, 'approve', '<?= e(addslashes($r['full_name'])) ?>')">
                            <i class="bi bi-check-circle-fill"></i> Approve
                        </button>
                        <button type="button" class="ar-btn reject" onclick="openAction(<?= (int)$r['id'] ?>, 'reject', '<?= e(addslashes($r['full_name'])) ?>')">
                            <i class="bi bi-x-circle-fill"></i> Reject
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; endif; ?>

</div>

<div class="ar-modal-overlay" id="actionModal">
    <form class="ar-modal" method="POST">
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" id="actionType">
        <input type="hidden" name="id" id="actionId">

        <div class="ar-modal-head">
            <h5 class="ar-modal-title" id="actionTitle">Approve Request</h5>
        </div>

        <div class="ar-modal-body">
            <p style="font-size:13px;color:#64748b;margin-bottom:12px;" id="actionSub"></p>
            <label style="display:block;font-size:11.5px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">
                Remarks (optional)
            </label>
            <textarea name="remarks" id="actionRemarks" placeholder="Add any remarks for the employee..."></textarea>
        </div>

        <div class="ar-modal-actions">
            <button type="button" class="ar-btn ghost" onclick="closeAction()">Cancel</button>
            <button type="submit" class="ar-btn approve" id="actionSubmitBtn">
                <i class="bi bi-check-lg"></i> Confirm
            </button>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/regularization-requests.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
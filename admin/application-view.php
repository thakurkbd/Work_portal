<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.job_code, j.slug AS job_slug, j.location AS job_location
    FROM job_applications a
    LEFT JOIN job_openings j ON a.job_id = j.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) { set_flash('danger', 'Application not found'); redirect(BASE_URL . '/admin/applications.php'); }

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $newStatus = $_POST['status'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if ($newStatus) {
        $pdo->prepare("UPDATE job_applications SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")
            ->execute([$newStatus, $_SESSION['user_id'], $id]);
        $pdo->prepare("INSERT INTO application_history (application_id, from_status, to_status, notes, changed_by) VALUES (?,?,?,?,?)")
            ->execute([$id, $app['status'], $newStatus, $notes ?: null, $_SESSION['user_id']]);
        if (function_exists('log_audit')) log_audit('status_change', 'application', 'job_application', $id, ['status'=>$app['status']], ['status'=>$newStatus], "Application status changed");

        set_flash('success', 'Status updated to ' . ucfirst($newStatus));
        redirect(BASE_URL . '/admin/application-view.php?id=' . $id);
    }
}

// Fetch history
$stmt = $pdo->prepare("SELECT ah.*, u.full_name AS user_name FROM application_history ah LEFT JOIN users u ON ah.changed_by = u.id WHERE ah.application_id = ? ORDER BY ah.id DESC");
$stmt->execute([$id]);
$history = $stmt->fetchAll();

// Interviews
$stmt = $pdo->prepare("SELECT i.*, u.full_name AS interviewer_name FROM interviews i LEFT JOIN users u ON i.interviewer_id = u.id WHERE i.application_id = ? ORDER BY i.scheduled_at DESC");
$stmt->execute([$id]);
$interviews = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1><?= e($app['full_name']) ?></h1>
            <p>Application <code><?= e($app['application_code']) ?></code> for <strong><?= e($app['job_title'] ?? '—') ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($app['resume_file']): ?>
                <a href="/work-portal/uploads/resumes/<?= e($app['resume_file']) ?>" download class="btn btn-primary">
                    <i class="bi bi-download"></i> Download Resume
                </a>
            <?php endif; ?>
            <a href="applications.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="row g-3">
        <!-- Main Info -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-person-fill"></i> Personal Information</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><strong>Name:</strong><br><?= e($app['full_name']) ?></div>
                        <div class="col-md-6"><strong>Email:</strong><br><?= e($app['email']) ?></div>
                        <div class="col-md-6"><strong>Mobile:</strong><br><?= e($app['mobile']) ?></div>
                        <?php if ($app['alt_mobile']): ?>
                        <div class="col-md-6"><strong>Alt Mobile:</strong><br><?= e($app['alt_mobile']) ?></div>
                        <?php endif; ?>
                        <?php if ($app['date_of_birth']): ?>
                        <div class="col-md-6"><strong>DOB:</strong><br><?= date('d M Y', strtotime($app['date_of_birth'])) ?></div>
                        <?php endif; ?>
                        <?php if ($app['gender']): ?>
                        <div class="col-md-6"><strong>Gender:</strong><br><?= ucfirst($app['gender']) ?></div>
                        <?php endif; ?>
                        <?php if ($app['current_location']): ?>
                        <div class="col-md-6"><strong>Location:</strong><br><?= e($app['current_location']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-briefcase-fill"></i> Professional</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><strong>Current Company:</strong><br><?= e($app['current_company'] ?? '—') ?></div>
                        <div class="col-md-6"><strong>Designation:</strong><br><?= e($app['current_designation'] ?? '—') ?></div>
                        <div class="col-md-4"><strong>Experience:</strong><br><?= $app['total_experience'] ?> years</div>
                        <div class="col-md-4"><strong>Current CTC:</strong><br>₹<?= number_format($app['current_ctc']) ?></div>
                        <div class="col-md-4"><strong>Expected CTC:</strong><br>₹<?= number_format($app['expected_ctc']) ?></div>
                        <div class="col-md-6"><strong>Notice Period:</strong><br><?= e($app['notice_period'] ?? '—') ?></div>
                        <div class="col-md-6"><strong>Qualification:</strong><br><?= e($app['highest_qualification'] ?? '—') ?></div>
                        <?php if ($app['skills']): ?>
                        <div class="col-12">
                            <strong>Skills:</strong><br>
                            <?php foreach (explode(',', $app['skills']) as $skill): ?>
                                <span class="badge-soft badge-blue"><?= e(trim($skill)) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($app['cover_letter']): ?>
            <div class="card mt-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-file-text"></i> Cover Letter</h5></div>
                <div class="card-body">
                    <?= nl2br(e($app['cover_letter'])) ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Timeline -->
            <div class="card mt-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Status History</h5></div>
                <div class="card-body">
                    <?php foreach ($history as $h): ?>
                        <div style="padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                            <div style="display: flex; justify-content: space-between;">
                                <strong><?= e($h['from_status'] ? ucfirst($h['from_status']) . ' → ' . ucfirst($h['to_status']) : ucfirst($h['to_status'])) ?></strong>
                                <small class="text-muted"><?= time_ago($h['created_at']) ?></small>
                            </div>
                            <?php if ($h['notes']): ?>
                                <small class="text-muted"><?= e($h['notes']) ?></small>
                            <?php endif; ?>
                            <?php if ($h['user_name']): ?>
                                <small class="text-muted d-block">by <?= e($h['user_name']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-gear-fill"></i> Actions</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_status">
                        <div class="mb-3">
                            <label class="form-label">Change Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['new'=>'New','screening'=>'Screening','shortlisted'=>'Shortlisted','interview'=>'Interview','selected'=>'Selected','rejected'=>'Rejected','hold'=>'On Hold'] as $k=>$v): ?>
                                    <option value="<?= $k ?>" <?= $app['status']==$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes (optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Reason or comment..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-info-circle"></i> Application Info</h5></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Status:</span>
                        <span class="badge-soft badge-blue"><?= ucfirst($app['status']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Applied:</span>
                        <strong><?= date('d M Y', strtotime($app['created_at'])) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Source:</span>
                        <span><?= e($app['source']) ?></span>
                    </div>
                    <?php if ($app['linkedin_url']): ?>
                    <div class="mb-2">
                        <span class="text-muted">LinkedIn:</span><br>
                        <a href="<?= e($app['linkedin_url']) ?>" target="_blank"><?= e($app['linkedin_url']) ?></a>
                    </div>
                    <?php endif; ?>
                    <?php if ($app['portfolio_url']): ?>
                    <div class="mb-2">
                        <span class="text-muted">Portfolio:</span><br>
                        <a href="<?= e($app['portfolio_url']) ?>" target="_blank"><?= e($app['portfolio_url']) ?></a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
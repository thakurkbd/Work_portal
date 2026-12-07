<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');

// Filters
$jobFilter = (int)($_GET['job_id'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];
if ($jobFilter) { $where[] = "a.job_id = ?"; $params[] = $jobFilter; }
if ($statusFilter) { $where[] = "a.status = ?"; $params[] = $statusFilter; }
if ($search) {
    $where[] = "(a.full_name LIKE ? OR a.email LIKE ? OR a.application_code LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}

$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.job_code
    FROM job_applications a
    LEFT JOIN job_openings j ON a.job_id = j.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.id DESC
    LIMIT 500
");
$stmt->execute($params);
$apps = $stmt->fetchAll();

// Stats
$totalApps = $pdo->query("SELECT COUNT(*) FROM job_applications")->fetchColumn();
$newApps = $pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='new'")->fetchColumn();
$shortlisted = $pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='shortlisted'")->fetchColumn();
$selected = $pdo->query("SELECT COUNT(*) FROM job_applications WHERE status='selected'")->fetchColumn();

// Jobs for filter
$jobs = $pdo->query("SELECT id, job_code, title FROM job_openings WHERE deleted_at IS NULL ORDER BY id DESC")->fetchAll();

$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="page-header">
        <h1>Job Applications</h1>
        <p>View and manage all job applications</p>
    </div>

    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-file-earmark-text"></i></div>
            <div class="stat-label">Total</div>
            <div class="stat-value"><?= $totalApps ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-star-fill"></i></div>
            <div class="stat-label">New</div>
            <div class="stat-value"><?= $newApps ?></div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Shortlisted</div>
            <div class="stat-value"><?= $shortlisted ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-trophy-fill"></i></div>
            <div class="stat-label">Selected</div>
            <div class="stat-value"><?= $selected ?></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control" placeholder="Search by name, email, code..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="job_id" class="form-select">
                        <option value="">All Jobs</option>
                        <?php foreach ($jobs as $j): ?>
                            <option value="<?= $j['id'] ?>" <?= $jobFilter==$j['id']?'selected':'' ?>>
                                <?= e($j['job_code']) ?> - <?= e($j['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <?php foreach (['new'=>'New','screening'=>'Screening','shortlisted'=>'Shortlisted','interview'=>'Interview','selected'=>'Selected','rejected'=>'Rejected','hold'=>'On Hold'] as $k=>$v): ?>
                            <option value="<?= $k ?>" <?= $statusFilter==$k?'selected':'' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                    <a href="applications.php" class="btn btn-light"><i class="bi bi-x"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Candidate</th>
                            <th>Applied For</th>
                            <th>Experience</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($apps)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                            No applications found
                        </td></tr>
                    <?php else: foreach ($apps as $a): 
                        $statusColor = match($a['status']) {
                            'new' => 'badge-blue',
                            'screening' => 'badge-amber',
                            'shortlisted' => 'badge-purple',
                            'interview' => 'badge-purple',
                            'selected' => 'badge-green',
                            'rejected' => 'badge-red',
                            'hold' => 'badge-gray',
                            default => 'badge-gray'
                        };
                    ?>
                        <tr>
                            <td><code><?= e($a['application_code']) ?></code></td>
                            <td>
                                <div style="font-weight:600;"><?= e($a['full_name']) ?></div>
                                <small class="text-muted"><?= e($a['email']) ?></small>
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:13px;"><?= e($a['job_title'] ?? '—') ?></div>
                                <small class="text-muted"><?= e($a['job_code'] ?? '') ?></small>
                            </td>
                            <td><small><?= $a['total_experience'] ?> yrs</small></td>
                            <td><span class="badge-soft <?= $statusColor ?>"><?= ucfirst($a['status']) ?></span></td>
                            <td><small><?= time_ago($a['created_at']) ?></small></td>
                            <td class="text-end">
                                <a href="application-view.php?id=<?= $a['id'] ?>" class="btn btn-icon-sm">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($a['resume_file']): ?>
                                    <a href="/work-portal/uploads/resumes/<?= e($a['resume_file']) ?>" 
                                       download class="btn btn-icon-sm">
                                        <i class="bi bi-download"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
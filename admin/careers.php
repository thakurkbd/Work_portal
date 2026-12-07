<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');  // Super admin only

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $pdo->prepare("UPDATE job_openings SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
        if (function_exists('log_audit')) log_audit('delete', 'career', 'job_opening', $id, null, null, "Deleted job opening");
        set_flash('success', 'Job deleted successfully.');
    }
    redirect(BASE_URL . '/admin/careers.php');
}

// Filters
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$where = ["j.deleted_at IS NULL"];
$params = [];
if ($search) {
    $where[] = "(j.title LIKE ? OR j.job_code LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s);
}
if ($statusFilter) { $where[] = "j.status = ?"; $params[] = $statusFilter; }

$stmt = $pdo->prepare("
    SELECT j.*, d.name AS dept_name,
           (SELECT COUNT(*) FROM job_applications WHERE job_id = j.id) AS app_count
    FROM job_openings j
    LEFT JOIN departments d ON j.department_id = d.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY j.id DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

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

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Career Management</h1>
            <p>Manage job openings and career postings</p>
        </div>
        <div class="d-flex gap-2">
            <a href="careers.php" class="btn btn-light"><i class="bi bi-arrow-clockwise"></i> Refresh</a>
            <a href="career-add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Post New Job
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stat-grid mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-briefcase-fill"></i></div>
            <div class="stat-label">Total Jobs</div>
            <div class="stat-value"><?= count($jobs) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-label">Active</div>
            <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'open')) ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
            <div class="stat-label">Draft</div>
            <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'draft')) ?></div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-label">Applications</div>
            <div class="stat-value"><?= array_sum(array_column($jobs, 'app_count')) ?></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <input type="text" name="q" class="form-control" placeholder="Search jobs..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="open" <?= $statusFilter=='open'?'selected':'' ?>>Open</option>
                        <option value="draft" <?= $statusFilter=='draft'?'selected':'' ?>>Draft</option>
                        <option value="closed" <?= $statusFilter=='closed'?'selected':'' ?>>Closed</option>
                        <option value="on_hold" <?= $statusFilter=='on_hold'?'selected':'' ?>>On Hold</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                    <a href="careers.php" class="btn btn-light"><i class="bi bi-x"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Jobs Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Job Code</th>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Apps</th>
                            <th>Status</th>
                            <th>Posted</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($jobs)): ?>
                        <tr><td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-briefcase" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                            No jobs yet. <a href="career-add.php">Post your first job</a>
                        </td></tr>
                    <?php else: foreach ($jobs as $j): 
                        $statusColor = match($j['status']) {
                            'open' => 'badge-green',
                            'draft' => 'badge-gray',
                            'closed' => 'badge-red',
                            'on_hold' => 'badge-amber',
                            default => 'badge-gray'
                        };
                    ?>
                        <tr>
                            <td><code><?= e($j['job_code']) ?></code></td>
                            <td>
                                <strong><?= e($j['title']) ?></strong>
                                <?php if ($j['is_featured']): ?>
                                    <span class="badge-soft badge-amber ms-1" style="font-size:10px;">Featured</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?= e($j['dept_name'] ?? '—') ?></small></td>
                            <td><small><?= e($j['location']) ?></small></td>
                            <td><small><?= ucfirst(str_replace('_',' ',$j['job_type'])) ?></small></td>
                            <td>
                                <a href="applications.php?job_id=<?= $j['id'] ?>" style="font-weight:700;color:#2563EB;">
                                    <?= $j['app_count'] ?>
                                </a>
                            </td>
                            <td><span class="badge-soft <?= $statusColor ?>"><?= ucfirst(str_replace('_',' ',$j['status'])) ?></span></td>
                            <td><small><?= time_ago($j['posted_at']) ?></small></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="/work-portal/public/career-detail.php?slug=<?= urlencode($j['slug']) ?>" 
                                       target="_blank" class="btn btn-icon-sm" title="View Public">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="applications.php?job_id=<?= $j['id'] ?>" 
                                       class="btn btn-icon-sm" title="View Applications">
                                        <i class="bi bi-people"></i>
                                    </a>
                                    <a href="career-edit.php?id=<?= $j['id'] ?>" 
                                       class="btn btn-icon-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" style="display:inline;" 
                                          onsubmit="return confirm('Delete this job and all its applications?');">
                                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                        <button class="btn btn-icon-sm danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
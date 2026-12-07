<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM job_openings WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$job = $stmt->fetch();
if (!$job) { set_flash('danger', 'Job not found'); redirect(BASE_URL . '/admin/careers.php'); }

$errors = [];
$data = $job;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $fields = ['title','department_id','location','job_type','experience_min','experience_max',
               'salary_min','salary_max','salary_period','openings','description','responsibilities',
               'requirements','benefits','skills','education','deadline','status'];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');
    $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;

    if (empty($data['title'])) $errors[] = 'Title required';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE job_openings SET 
                    title=?, department_id=?, location=?, job_type=?,
                    experience_min=?, experience_max=?, salary_min=?, salary_max=?,
                    salary_period=?, openings=?, description=?, responsibilities=?,
                    requirements=?, benefits=?, skills=?, education=?, deadline=?,
                    status=?, is_featured=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['title'], $data['department_id'] ?: null, $data['location'], $data['job_type'],
                (int)$data['experience_min'], (int)$data['experience_max'],
                (float)($data['salary_min'] ?: 0), (float)($data['salary_max'] ?: 0),
                $data['salary_period'], (int)$data['openings'], $data['description'],
                $data['responsibilities'] ?: null, $data['requirements'] ?: null,
                $data['benefits'] ?: null, $data['skills'] ?: null, $data['education'] ?: null,
                $data['deadline'] ?: null, $data['status'], $data['is_featured'], $id
            ]);

            if (function_exists('log_audit')) log_audit('update', 'career', 'job_opening', $id, $job, $data, "Updated job");

            set_flash('success', 'Job updated successfully!');
            redirect(BASE_URL . '/admin/careers.php');
        } catch (Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

$departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Edit Job — <?= e($job['job_code']) ?></h1>
            <p>Update job opening details</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/work-portal/public/career-detail.php?slug=<?= urlencode($job['slug']) ?>" target="_blank" class="btn btn-light">
                <i class="bi bi-eye"></i> View Public
            </a>
            <a href="careers.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Basic Information</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Job Title *</label>
                                <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" value="<?= e($data['location']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Job Type</label>
                                <select name="job_type" class="form-select">
                                    <?php foreach (['full_time'=>'Full Time','part_time'=>'Part Time','contract'=>'Contract','internship'=>'Internship','remote'=>'Remote'] as $k=>$v): ?>
                                        <option value="<?= $k ?>" <?= $data['job_type']==$k?'selected':'' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Experience (Years)</label>
                                <div class="d-flex gap-2">
                                    <input type="number" name="experience_min" class="form-control" value="<?= e($data['experience_min']) ?>">
                                    <input type="number" name="experience_max" class="form-control" value="<?= e($data['experience_max']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Openings</label>
                                <input type="number" name="openings" class="form-control" value="<?= e($data['openings']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Salary Min (₹)</label>
                                <input type="number" name="salary_min" class="form-control" value="<?= e($data['salary_min']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Salary Max (₹)</label>
                                <input type="number" name="salary_max" class="form-control" value="<?= e($data['salary_max']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Salary Period</label>
                                <select name="salary_period" class="form-select">
                                    <option value="yearly" <?= $data['salary_period']=='yearly'?'selected':'' ?>>Yearly</option>
                                    <option value="monthly" <?= $data['salary_period']=='monthly'?'selected':'' ?>>Monthly</option>
                                    <option value="negotiable" <?= $data['salary_period']=='negotiable'?'selected':'' ?>>Negotiable</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Deadline</label>
                                <input type="date" name="deadline" class="form-control" value="<?= e($data['deadline']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Education</label>
                                <input type="text" name="education" class="form-control" value="<?= e($data['education']) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0">Job Details</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="5"><?= e($data['description']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Responsibilities</label>
                            <textarea name="responsibilities" class="form-control" rows="4"><?= e($data['responsibilities']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Requirements</label>
                            <textarea name="requirements" class="form-control" rows="4"><?= e($data['requirements']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Benefits</label>
                            <textarea name="benefits" class="form-control" rows="3"><?= e($data['benefits']) ?></textarea>
                        </div>
                        <div>
                            <label class="form-label">Skills</label>
                            <input type="text" name="skills" class="form-control" value="<?= e($data['skills']) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Settings</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?= $data['status']=='draft'?'selected':'' ?>>Draft</option>
                                <option value="open" <?= $data['status']=='open'?'selected':'' ?>>Open</option>
                                <option value="on_hold" <?= $data['status']=='on_hold'?'selected':'' ?>>On Hold</option>
                                <option value="closed" <?= $data['status']=='closed'?'selected':'' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="feat" <?= $data['is_featured']?'checked':'' ?>>
                            <label class="form-check-label" for="feat">Featured</label>
                        </div>
                        <hr>
                        <div class="small text-muted">
                            <div><strong>Job Code:</strong> <?= e($job['job_code']) ?></div>
                            <div><strong>Views:</strong> <?= number_format($job['views']) ?></div>
                            <div><strong>Posted:</strong> <?= date('d M Y', strtotime($job['posted_at'])) ?></div>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                        <a href="careers.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
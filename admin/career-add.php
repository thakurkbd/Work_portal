<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('user.manage');

$errors = [];
$data = [
    'title'=>'', 'department_id'=>'', 'location'=>'', 'job_type'=>'full_time',
    'experience_min'=>'0', 'experience_max'=>'5', 'salary_min'=>'', 'salary_max'=>'',
    'salary_period'=>'yearly', 'openings'=>'1', 'description'=>'', 'responsibilities'=>'',
    'requirements'=>'', 'benefits'=>'', 'skills'=>'', 'education'=>'',
    'deadline'=>'', 'status'=>'draft', 'is_featured'=>0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);
    $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;

    if (empty($data['title'])) $errors[] = 'Job title required';
    if (empty($data['location'])) $errors[] = 'Location required';
    if (empty($data['description'])) $errors[] = 'Description required';

    if (empty($errors)) {
        try {
            // Generate code
            $lastCode = $pdo->query("SELECT job_code FROM job_openings ORDER BY id DESC LIMIT 1")->fetchColumn();
            $num = $lastCode ? (int)substr($lastCode, 4) + 1 : 1;
            $code = 'JOB-' . str_pad($num, 4, '0', STR_PAD_LEFT);

            // Slug
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $data['title']));
            $slug = trim($slug, '-') . '-' . $num;

            $stmt = $pdo->prepare("
                INSERT INTO job_openings 
                (job_code, title, slug, department_id, location, job_type,
                 experience_min, experience_max, salary_min, salary_max, salary_period,
                 openings, description, responsibilities, requirements, benefits, skills,
                 education, deadline, status, is_featured, posted_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $code, $data['title'], $slug,
                $data['department_id'] ? (int)$data['department_id'] : null,
                $data['location'], $data['job_type'],
                (int)$data['experience_min'], (int)$data['experience_max'],
                (float)($data['salary_min'] ?: 0), (float)($data['salary_max'] ?: 0),
                $data['salary_period'], (int)$data['openings'],
                $data['description'], $data['responsibilities'] ?: null,
                $data['requirements'] ?: null, $data['benefits'] ?: null,
                $data['skills'] ?: null, $data['education'] ?: null,
                $data['deadline'] ?: null, $data['status'],
                $data['is_featured'], $_SESSION['user_id']
            ]);

            $newId = $pdo->lastInsertId();
            if (function_exists('log_audit')) log_audit('create', 'career', 'job_opening', $newId, null, $data, "Posted job: $code");

            set_flash('success', "Job $code posted successfully!");
            redirect(BASE_URL . '/admin/careers.php');
        } catch (Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

$departments = $pdo->query("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$flashes = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Post New Job</h1>
            <p>Create a new job opening</p>
        </div>
        <a href="careers.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="row g-3">
            <div class="col-lg-8">
                <!-- Basic Info -->
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-info-circle"></i> Basic Information</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Job Title *</label>
                                <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>><?= e($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location *</label>
                                <input type="text" name="location" class="form-control" value="<?= e($data['location']) ?>" placeholder="e.g. Mumbai, India" required>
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
                                    <input type="number" name="experience_min" class="form-control" placeholder="Min" value="<?= e($data['experience_min']) ?>" min="0">
                                    <input type="number" name="experience_max" class="form-control" placeholder="Max" value="<?= e($data['experience_max']) ?>" min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Number of Openings</label>
                                <input type="number" name="openings" class="form-control" value="<?= e($data['openings']) ?>" min="1">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Salary Min (₹)</label>
                                <input type="number" name="salary_min" class="form-control" value="<?= e($data['salary_min']) ?>" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Salary Max (₹)</label>
                                <input type="number" name="salary_max" class="form-control" value="<?= e($data['salary_max']) ?>" min="0">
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
                                <label class="form-label">Application Deadline</label>
                                <input type="date" name="deadline" class="form-control" value="<?= e($data['deadline']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Education</label>
                                <input type="text" name="education" class="form-control" value="<?= e($data['education']) ?>" placeholder="B.Tech / MBA / Any Graduate">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Details -->
                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-file-text"></i> Job Details</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Job Description *</label>
                            <textarea name="description" class="form-control" rows="5" required placeholder="HTML allowed: <p>, <ul>, <li>"><?= e($data['description']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Key Responsibilities</label>
                            <textarea name="responsibilities" class="form-control" rows="4" placeholder="HTML allowed"><?= e($data['responsibilities']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Requirements</label>
                            <textarea name="requirements" class="form-control" rows="4" placeholder="HTML allowed"><?= e($data['requirements']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Benefits</label>
                            <textarea name="benefits" class="form-control" rows="3" placeholder="HTML allowed"><?= e($data['benefits']) ?></textarea>
                        </div>
                        <div>
                            <label class="form-label">Required Skills (comma separated)</label>
                            <input type="text" name="skills" class="form-control" value="<?= e($data['skills']) ?>" placeholder="PHP, MySQL, JavaScript">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-gear-fill"></i> Publish Settings</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?= $data['status']=='draft'?'selected':'' ?>>Save as Draft</option>
                                <option value="open" <?= $data['status']=='open'?'selected':'' ?>>Publish (Open)</option>
                                <option value="on_hold" <?= $data['status']=='on_hold'?'selected':'' ?>>On Hold</option>
                                <option value="closed" <?= $data['status']=='closed'?'selected':'' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="feat" <?= $data['is_featured']?'checked':'' ?>>
                            <label class="form-check-label" for="feat">Mark as Featured</label>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Post Job
                        </button>
                        <a href="careers.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
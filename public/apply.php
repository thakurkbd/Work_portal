<?php
require_once __DIR__ . '/../config/database.php';

$jobId = (int)($_GET['job_id'] ?? 0);
if (!$jobId) { header('Location: careers.php'); exit; }

$stmt = $pdo->prepare("
    SELECT j.*, d.name AS dept_name FROM job_openings j
    LEFT JOIN departments d ON j.department_id = d.id
    WHERE j.id = ? AND j.status = 'open' AND j.deleted_at IS NULL
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();
if (!$job) { header('Location: careers.php'); exit; }

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['full_name','email','mobile','alt_mobile','date_of_birth','gender',
               'current_location','current_company','current_designation',
               'total_experience','current_ctc','expected_ctc','notice_period',
               'highest_qualification','university','passing_year','skills',
               'cover_letter','linkedin_url','portfolio_url'];
    foreach ($fields as $f) $old[$f] = trim($_POST[$f] ?? '');

    if (empty($old['full_name'])) $errors['full_name'] = 'Full name is required';
    if (empty($old['email']) || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email required';
    if (empty($old['mobile'])) $errors['mobile'] = 'Mobile number is required';

    // Check duplicate
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM job_applications WHERE job_id = ? AND email = ?");
        $stmt->execute([$jobId, $old['email']]);
        if ($stmt->fetch()) $errors['general'] = 'You have already applied for this position.';
    }

    // Resume upload
    $resumeFile = null;
    if (!empty($_FILES['resume']['name'])) {
        $file = $_FILES['resume'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['resume'] = 'File upload failed';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'doc', 'docx'])) $errors['resume'] = 'Only PDF, DOC, DOCX allowed';
            elseif ($file['size'] > 5 * 1024 * 1024) $errors['resume'] = 'File must be less than 5 MB';
            else {
                $uploadDir = __DIR__ . '/../uploads/resumes';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $resumeFile = 'resume_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $resumeFile)) {
                    $errors['resume'] = 'Failed to save file';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $lastCode = $pdo->query("SELECT application_code FROM job_applications ORDER BY id DESC LIMIT 1")->fetchColumn();
            $num = $lastCode ? (int)substr($lastCode, 4) + 1 : 1;
            $appCode = 'APP-' . str_pad($num, 6, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("
                INSERT INTO job_applications 
                (application_code, job_id, full_name, email, mobile, alt_mobile, date_of_birth, gender,
                 current_location, current_company, current_designation, total_experience,
                 current_ctc, expected_ctc, notice_period, highest_qualification, university,
                 passing_year, skills, cover_letter, linkedin_url, portfolio_url, resume_file,
                 status, source, ip_address, user_agent)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $appCode, $jobId, $old['full_name'], $old['email'], $old['mobile'],
                $old['alt_mobile'] ?: null, $old['date_of_birth'] ?: null, $old['gender'] ?: null,
                $old['current_location'] ?: null, $old['current_company'] ?: null,
                $old['current_designation'] ?: null, (float)($old['total_experience'] ?: 0),
                (float)($old['current_ctc'] ?: 0), (float)($old['expected_ctc'] ?: 0),
                $old['notice_period'] ?: null, $old['highest_qualification'] ?: null,
                $old['university'] ?: null, $old['passing_year'] ?: null,
                $old['skills'] ?: null, $old['cover_letter'] ?: null,
                $old['linkedin_url'] ?: null, $old['portfolio_url'] ?: null,
                $resumeFile, 'new', 'website',
                $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
            ]);

            $appId = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO application_history (application_id, to_status, notes) VALUES (?,?,?)")
                ->execute([$appId, 'new', 'Application submitted']);

            // Notify HR
            try {
                $admins = $pdo->query("SELECT id FROM users WHERE role_id IN (SELECT id FROM roles WHERE name IN ('admin','super_admin')) AND is_active=1 LIMIT 5")->fetchAll();
                foreach ($admins as $a) {
                    $pdo->prepare("INSERT INTO notifications (user_id, title, message, category, action_url, type) VALUES (?,?,?,?,?,?)")
                        ->execute([$a['id'], 'New Job Application', $old['full_name'] . ' applied for ' . $job['title'], 'application', '/work-portal/admin/applications.php', 'info']);
                }
            } catch (Exception $e) {}

            $_SESSION['app_success'] = ['code' => $appCode, 'name' => $old['full_name'], 'email' => $old['email'], 'job' => $job['title']];
            header('Location: application-success.php');
            exit;
        } catch (Exception $e) {
            $errors['general'] = 'Error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Apply — ' . $job['title'];
$activePage = 'careers';
include __DIR__ . '/includes/header.php';
?>

<section style="background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%); color: #fff; padding: 40px 0;">
    <div class="container">
        <a href="career-detail.php?slug=<?= urlencode($job['slug']) ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 13.5px; margin-bottom: 8px; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-arrow-left"></i> Back to job
        </a>
        <h1 style="color: #fff; font-size: 28px; font-weight: 800; margin-bottom: 6px;">Apply for <?= htmlspecialchars($job['title']) ?></h1>
        <p style="color: rgba(255,255,255,0.8); margin: 0;"><?= htmlspecialchars($job['dept_name'] ?? 'Work Portal') ?> • <?= htmlspecialchars($job['location']) ?></p>
    </div>
</section>

<section style="padding: 40px 0 80px; background: #f8fafc;">
    <div class="container">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" style="border-radius: 12px;">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($errors['general']) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <form method="POST" enctype="multipart/form-data" style="background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 8px 24px rgba(0,0,0,0.06);">

                    <div style="margin-bottom: 36px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                        <h3 style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:20px;">
                            <i class="bi bi-person-fill" style="color:var(--primary);"></i> Personal Information
                        </h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Email *</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Mobile *</label>
                                <input type="tel" name="mobile" class="form-control" value="<?= htmlspecialchars($old['mobile'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Alt Mobile</label>
                                <input type="tel" name="alt_mobile" class="form-control" value="<?= htmlspecialchars($old['alt_mobile'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($old['date_of_birth'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">Select</option>
                                    <option value="male" <?= ($old['gender'] ?? '')=='male'?'selected':'' ?>>Male</option>
                                    <option value="female" <?= ($old['gender'] ?? '')=='female'?'selected':'' ?>>Female</option>
                                    <option value="other" <?= ($old['gender'] ?? '')=='other'?'selected':'' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Current Location</label>
                                <input type="text" name="current_location" class="form-control" value="<?= htmlspecialchars($old['current_location'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 36px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                        <h3 style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:20px;">
                            <i class="bi bi-briefcase-fill" style="color:var(--primary);"></i> Professional Information
                        </h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Current Company</label>
                                <input type="text" name="current_company" class="form-control" value="<?= htmlspecialchars($old['current_company'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Current Designation</label>
                                <input type="text" name="current_designation" class="form-control" value="<?= htmlspecialchars($old['current_designation'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Experience (Years)</label>
                                <input type="number" name="total_experience" class="form-control" step="0.1" min="0" value="<?= htmlspecialchars($old['total_experience'] ?? '0') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Current CTC</label>
                                <input type="number" name="current_ctc" class="form-control" step="1000" min="0" value="<?= htmlspecialchars($old['current_ctc'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Expected CTC</label>
                                <input type="number" name="expected_ctc" class="form-control" step="1000" min="0" value="<?= htmlspecialchars($old['expected_ctc'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Notice Period</label>
                                <input type="text" name="notice_period" class="form-control" value="<?= htmlspecialchars($old['notice_period'] ?? '') ?>" placeholder="e.g. 30 days">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Key Skills</label>
                                <input type="text" name="skills" class="form-control" value="<?= htmlspecialchars($old['skills'] ?? '') ?>" placeholder="PHP, MySQL">
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 36px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                        <h3 style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:20px;">
                            <i class="bi bi-mortarboard-fill" style="color:var(--primary);"></i> Education
                        </h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Qualification</label>
                                <input type="text" name="highest_qualification" class="form-control" value="<?= htmlspecialchars($old['highest_qualification'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">University</label>
                                <input type="text" name="university" class="form-control" value="<?= htmlspecialchars($old['university'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Passing Year</label>
                                <input type="number" name="passing_year" class="form-control" min="1980" max="<?= date('Y') ?>" value="<?= htmlspecialchars($old['passing_year'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 36px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                        <h3 style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:20px;">
                            <i class="bi bi-file-earmark-pdf-fill" style="color:var(--primary);"></i> Resume / CV *
                        </h3>
                        <label for="resumeInput" id="uploadBox" style="display: block; border: 2px dashed var(--gray-300); border-radius: 12px; padding: 32px; text-align: center; cursor: pointer; background: var(--gray-50);">
                            <i class="bi bi-cloud-arrow-up-fill" style="font-size: 42px; color: var(--primary); margin-bottom: 12px; display: block;"></i>
                            <p id="uploadText" style="margin: 0; color: var(--gray-500); font-size: 13.5px;"><strong>Click to upload</strong> or drag and drop</p>
                            <div style="font-size: 12px; color: var(--gray-500); margin-top: 8px;">PDF, DOC, DOCX • Max 5 MB</div>
                            <input type="file" name="resume" id="resumeInput" accept=".pdf,.doc,.docx" style="display: none;">
                        </label>
                        <?php if (isset($errors['resume'])): ?>
                            <div class="text-danger mt-2" style="font-size:12px;"><?= $errors['resume'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-bottom: 36px;">
                        <h3 style="font-size:17px;font-weight:700;color:var(--navy);margin-bottom:20px;">
                            <i class="bi bi-link-45deg" style="color:var(--primary);"></i> Additional Information
                        </h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">LinkedIn</label>
                                <input type="url" name="linkedin_url" class="form-control" value="<?= htmlspecialchars($old['linkedin_url'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Portfolio</label>
                                <input type="url" name="portfolio_url" class="form-control" value="<?= htmlspecialchars($old['portfolio_url'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" style="font-size:13px;font-weight:600;">Cover Letter</label>
                                <textarea name="cover_letter" class="form-control" rows="5"><?= htmlspecialchars($old['cover_letter'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                        <button type="submit" class="btn-hero-primary">
                            <i class="bi bi-send-fill"></i> Submit Application
                        </button>
                        <a href="career-detail.php?slug=<?= urlencode($job['slug']) ?>" style="color: #64748b; text-decoration: none; font-size: 14px;">Cancel</a>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div style="background: #fff; border-radius: 16px; padding: 24px; box-shadow: var(--shadow-sm); position: sticky; top: 90px;">
                    <h4 style="font-size: 15px; font-weight: 700; color: var(--navy); margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">You're applying for</h4>
                    <div style="font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 4px;"><?= htmlspecialchars($job['title']) ?></div>
                    <div style="font-size: 13.5px; color: #64748b; margin-bottom: 16px;"><?= htmlspecialchars($job['dept_name'] ?? 'Work Portal') ?></div>

                    <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                        <span style="color: #64748b;">Location</span>
                        <span style="font-weight: 600;"><?= htmlspecialchars($job['location']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px;">
                        <span style="color: #64748b;">Experience</span>
                        <span style="font-weight: 600;"><?= $job['experience_min'] ?>-<?= $job['experience_max'] ?> yrs</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 10px 0; font-size: 13px;">
                        <span style="color: #64748b;">Job Code</span>
                        <span style="font-weight: 600;"><?= htmlspecialchars($job['job_code']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('resumeInput')?.addEventListener('change', function() {
    const box = document.getElementById('uploadBox');
    const text = document.getElementById('uploadText');
    if (this.files && this.files[0]) {
        const file = this.files[0];
        box.style.borderColor = '#10b981';
        box.style.background = '#f0fdf4';
        text.innerHTML = '<strong>' + file.name + '</strong><br><small>' + (file.size/1024).toFixed(1) + ' KB</small>';
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
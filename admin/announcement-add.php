<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('announcement.manage');

$errors = [];
$data = ['title'=>'','content'=>'','type'=>'general','target_type'=>'all','target_id'=>'','is_pinned'=>0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);
    $data['is_pinned'] = isset($_POST['is_pinned']) ? 1 : 0;

    $errors = validation_errors($data, [
        'title' => ['required','min:3','max:255'],
        'content' => ['required','min:10']
    ]);

    if (empty($errors)) {
        $pdo->prepare("
            INSERT INTO announcements (title, content, type, target_type, target_id, is_pinned, publish_at, created_by)
            VALUES (?,?,?,?,?,?,NOW(),?)
        ")->execute([
            $data['title'], $data['content'], $data['type'],
            $data['target_type'],
            $data['target_id'] ? (int)$data['target_id'] : null,
            $data['is_pinned'], $_SESSION['user_id']
        ]);

        // Notify all users (or targeted)
        if ($data['target_type'] === 'all') {
            $users = $pdo->query("SELECT id FROM users WHERE is_active=1 AND deleted_at IS NULL")->fetchAll();
        } else {
            $users = [['id' => (int)$data['target_id']]];
        }
        foreach ($users as $u) {
            if ($u['id'] != $_SESSION['user_id']) {
                create_notification($u['id'], 'New Announcement', $data['title'], 
                    'announcement', '/work-portal/admin/announcements.php');
            }
        }

        flash_success('Announcement published!');
        redirect('announcements.php');
    }
}

$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div><h1>New Announcement</h1><p>Publish important information to your team</p></div>
        <a href="announcements.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content *</label>
                            <textarea name="content" class="form-control" rows="10" required 
                                      placeholder="Write your announcement here..."><?= e($data['content']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Settings</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="general">General</option>
                                <option value="important">Important</option>
                                <option value="department">Department</option>
                                <option value="holiday">Holiday</option>
                                <option value="system">System</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Target Audience</label>
                            <select name="target_type" class="form-select" onchange="toggleTarget(this.value)">
                                <option value="all">All Employees</option>
                                <option value="department">Specific Department</option>
                            </select>
                        </div>
                        <div class="mb-3" id="targetDept" style="display:none;">
                            <label class="form-label">Department</label>
                            <select name="target_id" class="form-select">
                                <option value="">Select department</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="is_pinned" class="form-check-input" id="pin" <?= $data['is_pinned']?'checked':'' ?>>
                            <label class="form-check-label" for="pin">Pin to top</label>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send"></i> Publish
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="/work-portal/assets/js/admin-pages/announcement-add.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
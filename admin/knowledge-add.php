<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('knowledgebase.manage');

$errors = [];
$data = ['title'=>'','content'=>'','category'=>'','tags'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);

    $errors = validation_errors($data, [
        'title' => ['required','min:3','max:255'],
        'content' => ['required','min:10']
    ]);

    if (empty($errors)) {
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $data['title']));
        $slug = trim($slug, '-') . '-' . time();

        $pdo->prepare("
            INSERT INTO knowledge_base (title, slug, content, category, tags, created_by)
            VALUES (?,?,?,?,?,?)
        ")->execute([
            $data['title'], $slug, $data['content'],
            $data['category'] ?: null, $data['tags'] ?: null, $_SESSION['user_id']
        ]);

        flash_success('Article published!');
        redirect('knowledge-base.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div><h1>New Article</h1><p>Add to knowledge base</p></div>
        <a href="knowledge-base.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content * (HTML supported)</label>
                            <textarea name="content" class="form-control" rows="15" required 
                                      placeholder="<p>Write your content here...</p>"><?= e($data['content']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" 
                                   value="<?= e($data['category']) ?>" placeholder="e.g. HR Policies">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tags (comma separated)</label>
                            <input type="text" name="tags" class="form-control" 
                                   value="<?= e($data['tags']) ?>" placeholder="hr, policy, leave">
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Publish
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
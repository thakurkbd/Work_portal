<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$errors = [];
$data = ['title'=>'','excerpt'=>'','content'=>'','category'=>'','tags'=>'','status'=>'draft','is_featured'=>0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);
    $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;

    if (empty($data['title'])) $errors[] = 'Title required';
    if (empty($data['content'])) $errors[] = 'Content required';

    if (empty($errors)) {
        try {
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $data['title']));
            $slug = trim($slug, '-') . '-' . time();

            $stmt = $pdo->prepare("
                INSERT INTO blog_posts (title, slug, excerpt, content, category, tags, status, is_featured, published_at, author_id)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $data['title'], $slug, $data['excerpt'] ?: null, $data['content'],
                $data['category'] ?: null, $data['tags'] ?: null, $data['status'],
                $data['is_featured'],
                $data['status'] === 'published' ? date('Y-m-d H:i:s') : null,
                $_SESSION['user_id']
            ]);

            set_flash('success', 'Post created!');
            redirect(BASE_URL . '/admin/blog.php');
        } catch (Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between">
        <div><h1>New Blog Post</h1></div>
        <a href="blog.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= e($e) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Excerpt</label>
                            <textarea name="excerpt" class="form-control" rows="2"><?= e($data['excerpt']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content (HTML allowed) *</label>
                            <textarea name="content" class="form-control" rows="15" required><?= e($data['content']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" value="<?= e($data['category']) ?>" placeholder="e.g. Career, News">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tags</label>
                            <input type="text" name="tags" class="form-control" value="<?= e($data['tags']) ?>" placeholder="comma, separated">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?= $data['status']=='draft'?'selected':'' ?>>Draft</option>
                                <option value="published" <?= $data['status']=='published'?'selected':'' ?>>Published</option>
                                <option value="archived" <?= $data['status']=='archived'?'selected':'' ?>>Archived</option>
                            </select>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="feat" <?= $data['is_featured']?'checked':'' ?>>
                            <label class="form-check-label" for="feat">Featured</label>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-circle"></i> Publish</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
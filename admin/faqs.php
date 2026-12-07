<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

// Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $q = trim($_POST['question'] ?? '');
        $a = $_POST['answer'] ?? '';
        $c = trim($_POST['category'] ?? 'General');
        $s = (int)($_POST['sort_order'] ?? 0);
        $pub = isset($_POST['is_published']) ? 1 : 0;

        if ($q && $a) {
            if ($id) {
                $pdo->prepare("UPDATE faqs SET question=?, answer=?, category=?, sort_order=?, is_published=? WHERE id=?")
                    ->execute([$q, $a, $c, $s, $pub, $id]);
                set_flash('success', 'FAQ updated');
            } else {
                $pdo->prepare("INSERT INTO faqs (question, answer, category, sort_order, is_published) VALUES (?,?,?,?,?)")
                    ->execute([$q, $a, $c, $s, $pub]);
                set_flash('success', 'FAQ added');
            }
        }
        redirect(BASE_URL . '/admin/faqs.php');
    }

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM faqs WHERE id = ?")->execute([(int)$_POST['id']]);
        set_flash('success', 'FAQ deleted');
        redirect(BASE_URL . '/admin/faqs.php');
    }
}

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY category, sort_order, id")->fetchAll();
$editId = (int)($_GET['edit'] ?? 0);
$editFaq = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->execute([$editId]);
    $editFaq = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header">
        <h1>FAQ Management</h1>
        <p>Manage frequently asked questions</p>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><?= $editFaq ? 'Edit FAQ' : 'Add New FAQ' ?></h5></div>
                <div class="card-body">
                    <form method="POST">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="<?= $editFaq ? 'edit' : 'add' ?>">
                        <input type="hidden" name="id" value="<?= $editFaq['id'] ?? 0 ?>">
                        <div class="mb-3">
                            <label class="form-label">Question *</label>
                            <input type="text" name="question" class="form-control" value="<?= e($editFaq['question'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Answer (HTML allowed) *</label>
                            <textarea name="answer" class="form-control" rows="4" required><?= e($editFaq['answer'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" value="<?= e($editFaq['category'] ?? 'General') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= e($editFaq['sort_order'] ?? 0) ?>">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="is_published" class="form-check-input" id="pub" <?= ($editFaq['is_published'] ?? 1)?'checked':'' ?>>
                            <label class="form-check-label" for="pub">Published</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> <?= $editFaq ? 'Update' : 'Add' ?>
                        </button>
                        <?php if ($editFaq): ?>
                            <a href="faqs.php" class="btn btn-light w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">All FAQs (<?= count($faqs) ?>)</h5></div>
                <div class="card-body p-0">
                    <?php if (empty($faqs)): ?>
                        <div class="text-center py-5 text-muted">No FAQs yet</div>
                    <?php else: foreach ($faqs as $f): ?>
                        <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9;">
                            <div class="d-flex justify-content-between gap-2">
                                <div style="flex:1;">
                                    <div style="font-weight: 600; margin-bottom: 4px;"><?= e($f['question']) ?></div>
                                    <div style="font-size: 12px; color: #64748b;">
                                        <span class="badge-soft badge-blue"><?= e($f['category']) ?></span>
                                        <?php if (!$f['is_published']): ?>
                                            <span class="badge-soft badge-gray">Unpublished</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="?edit=<?= $f['id'] ?>" class="btn btn-icon-sm"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                        <button class="btn btn-icon-sm danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
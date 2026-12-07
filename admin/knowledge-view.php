<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$slug = $_GET['slug'] ?? '';
if (!$slug) { redirect('knowledge-base.php'); }

$stmt = $pdo->prepare("
    SELECT kb.*, u.full_name AS author_name, u.avatar AS author_avatar
    FROM knowledge_base kb
    LEFT JOIN users u ON kb.created_by = u.id
    WHERE kb.slug = ? AND kb.is_published = 1
");
$stmt->execute([$slug]);
$a = $stmt->fetch();
if (!$a) { flash_error('Article not found'); redirect('knowledge-base.php'); }

$pdo->prepare("UPDATE knowledge_base SET views = views + 1 WHERE id = ?")->execute([$a['id']]);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <a href="knowledge-base.php" class="btn btn-light mb-3">
        <i class="bi bi-arrow-left"></i> Back to Knowledge Base
    </a>

    <div class="card">
        <div class="card-body p-4">
            <?php if ($a['category']): ?>
                <span class="badge-soft badge-blue mb-2"><?= e($a['category']) ?></span>
            <?php endif; ?>

            <h1 style="font-size:28px;"><?= e($a['title']) ?></h1>

            <div class="d-flex align-items-center gap-3 py-3 border-bottom mb-4">
                <img src="<?= e(get_avatar_url($a['author_avatar'], $a['author_name'])) ?>" 
                     class="rounded-circle" width="40" height="40">
                <div>
                    <div style="font-weight:600;"><?= e($a['author_name']) ?></div>
                    <small class="text-muted">
                        <?= date('d M Y', strtotime($a['created_at'])) ?> • 
                        <i class="bi bi-eye"></i> <?= $a['views'] ?> views
                    </small>
                </div>
            </div>

            <div style="font-size:15px;line-height:1.7;">
                <?= $a['content'] ?>
            </div>

            <?php if ($a['tags']): ?>
                <div class="mt-4 pt-3 border-top">
                    <strong>Tags:</strong>
                    <?php foreach (explode(',', $a['tags']) as $tag): ?>
                        <span class="badge-soft badge-gray"><?= e(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
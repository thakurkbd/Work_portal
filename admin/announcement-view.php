<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS author_name, u.avatar AS author_avatar
    FROM announcements a
    LEFT JOIN users u ON a.created_by = u.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) { flash_error('Announcement not found'); redirect('announcements.php'); }

// Track view
$pdo->prepare("INSERT IGNORE INTO announcement_views (announcement_id, user_id) VALUES (?, ?)")
    ->execute([$id, $_SESSION['user_id']]);
$pdo->prepare("UPDATE announcements SET views = views + 1 WHERE id = ?")->execute([$id]);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <a href="announcements.php" class="btn btn-light mb-3">
        <i class="bi bi-arrow-left"></i> Back to Announcements
    </a>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex gap-2 mb-3">
                <?php 
                $typeColor = match($a['type']) {
                    'important' => 'danger', 'holiday' => 'warning',
                    'system' => 'info', 'department' => 'purple', default => 'blue'
                };
                ?>
                <span class="badge-soft badge-<?= $typeColor ?>"><?= ucfirst($a['type']) ?></span>
                <?php if ($a['is_pinned']): ?>
                    <span class="badge-soft badge-amber"><i class="bi bi-pin-angle-fill"></i> Pinned</span>
                <?php endif; ?>
            </div>

            <h1 style="font-size:28px;"><?= e($a['title']) ?></h1>

            <div class="d-flex align-items-center gap-3 py-3 border-bottom mb-4">
                <img src="<?= e(get_avatar_url($a['author_avatar'], $a['author_name'])) ?>" 
                     class="rounded-circle" width="40" height="40">
                <div>
                    <div style="font-weight:600;"><?= e($a['author_name']) ?></div>
                    <small class="text-muted">
                        <?= date('d M Y, H:i', strtotime($a['created_at'])) ?> • 
                        <i class="bi bi-eye"></i> <?= $a['views'] ?> views
                    </small>
                </div>
            </div>

            <div style="font-size:15px;line-height:1.7;">
                <?= nl2br(e($a['content'])) ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
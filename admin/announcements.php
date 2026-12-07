<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$announcements = $pdo->query("
    SELECT a.*, u.full_name AS author_name, u.avatar AS author_avatar,
           (SELECT COUNT(*) FROM announcement_views WHERE announcement_id = a.id) AS view_count
    FROM announcements a
    LEFT JOIN users u ON a.created_by = u.id
    WHERE a.publish_at IS NULL OR a.publish_at <= NOW()
    ORDER BY a.is_pinned DESC, a.id DESC
")->fetchAll();

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Announcements</h1>
            <p>Important updates from the management</p>
        </div>
        <?php if (can('announcement.manage')): ?>
            <a href="announcement-add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Announcement
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($announcements)): ?>
        <div class="card"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-megaphone" style="font-size:48px;opacity:0.3;display:block;margin-bottom:12px;"></i>
            <h5>No announcements yet</h5>
            <p>Check back later for updates</p>
        </div></div>
    <?php else: foreach ($announcements as $a):
        $typeColor = match($a['type']) {
            'important' => 'danger',
            'holiday'   => 'warning',
            'system'    => 'info',
            'department'=> 'purple',
            default     => 'blue'
        };
        $typeIcon = match($a['type']) {
            'important' => 'exclamation-triangle-fill',
            'holiday'   => 'calendar-heart-fill',
            'system'    => 'gear-fill',
            'department'=> 'building-fill',
            default     => 'megaphone-fill'
        };
    ?>
        <div class="card mb-3" <?= $a['is_pinned'] ? 'style="border-left:4px solid #2563EB;"' : '' ?>>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge-soft badge-<?= $typeColor ?>">
                            <i class="bi bi-<?= $typeIcon ?>"></i> <?= ucfirst($a['type']) ?>
                        </span>
                        <?php if ($a['is_pinned']): ?>
                            <span class="badge-soft badge-amber"><i class="bi bi-pin-angle-fill"></i> Pinned</span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted"><?= time_ago($a['created_at']) ?></small>
                </div>

                <h5 class="mb-2">
                    <a href="announcement-view.php?id=<?= $a['id'] ?>" class="text-decoration-none text-dark">
                        <?= e($a['title']) ?>
                    </a>
                </h5>
                <p class="text-muted mb-3">
                    <?= e(substr(strip_tags($a['content']), 0, 200)) ?>...
                </p>

                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= e(get_avatar_url($a['author_avatar'], $a['author_name'])) ?>" 
                             class="rounded-circle" width="24" height="24">
                        <small class="text-muted">By <?= e($a['author_name']) ?></small>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <small class="text-muted">
                            <i class="bi bi-eye"></i> <?= $a['view_count'] ?>
                        </small>
                        <a href="announcement-view.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-light">
                            Read More <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
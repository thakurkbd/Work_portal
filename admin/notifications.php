<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

// Mark all as read if requested
if (!empty($_GET['mark_all'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ?")
        ->execute([$_SESSION['user_id']]);
    flash_success('All notifications marked as read');
    redirect('notifications.php');
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute([$_SESSION['user_id']]);
$notifs = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Notifications</h1>
            <p>All your notifications in one place</p>
        </div>
        <?php if ($total > 0): ?>
            <a href="?mark_all=1" class="btn btn-light">
                <i class="bi bi-check2-all"></i> Mark All Read
            </a>
        <?php endif; ?>
    </div>

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="card">
        <div class="card-body p-0">
            <?php if (empty($notifs)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bell-slash" style="font-size:48px;opacity:0.3;display:block;margin-bottom:12px;"></i>
                    <p>No notifications yet</p>
                </div>
            <?php else: foreach ($notifs as $n): ?>
                <a href="<?= e($n['action_url'] ?: '#') ?>" 
                   class="d-flex gap-3 p-3 border-bottom text-decoration-none text-dark <?= $n['is_read']?'':'bg-light' ?>"
                   onclick="fetch('/work-portal/admin/api/notification-read.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id=<?= $n['id'] ?>'});">
                    <div style="width:40px;height:40px;border-radius:50%;background:#dbeafe;color:#1e40af;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-<?= $n['type']=='success'?'check-circle':($n['type']=='warning'?'exclamation-triangle':($n['type']=='danger'?'x-circle':'info-circle')) ?>"></i>
                    </div>
                    <div class="flex-fill">
                        <div style="font-weight:600;"><?= e($n['title']) ?></div>
                        <div class="text-muted small"><?= e($n['message']) ?></div>
                        <small class="text-muted"><?= time_ago($n['created_at']) ?></small>
                    </div>
                    <?php if (!$n['is_read']): ?>
                        <span class="badge-soft badge-blue" style="height:fit-content;">New</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i==$page?'active':'' ?>">
                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
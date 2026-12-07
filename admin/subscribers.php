<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

// Export CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subscribers_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Name', 'Status', 'Subscribed At']);
    $rows = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY id DESC")->fetchAll();
    foreach ($rows as $r) fputcsv($out, [$r['email'], $r['name'], $r['status'], $r['subscribed_at']]);
    fclose($out);
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?")->execute([(int)$_GET['delete']]);
    set_flash('success', 'Subscriber removed');
    redirect(BASE_URL . '/admin/subscribers.php');
}

$subs = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY id DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Newsletter Subscribers</h1>
            <p>Manage email subscribers (<?= count($subs) ?> total)</p>
        </div>
        <a href="?export=1" class="btn btn-primary"><i class="bi bi-download"></i> Export CSV</a>
    </div>

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr><th>Email</th><th>Name</th><th>Status</th><th>Subscribed</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($subs)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">No subscribers yet</td></tr>
                    <?php else: foreach ($subs as $s): ?>
                        <tr>
                            <td><strong><?= e($s['email']) ?></strong></td>
                            <td><?= e($s['name'] ?? '—') ?></td>
                            <td>
                                <span class="badge-soft <?= $s['status']=='active'?'badge-green':'badge-gray' ?>">
                                    <?= ucfirst($s['status']) ?>
                                </span>
                            </td>
                            <td><small><?= date('d M Y', strtotime($s['subscribed_at'])) ?></small></td>
                            <td class="text-end">
                                <a href="?delete=<?= $s['id'] ?>" class="btn btn-icon-sm danger" onclick="return confirm('Delete?');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('audit.view');

$search = trim($_GET['q'] ?? '');
$module = $_GET['module'] ?? '';
$action = $_GET['action'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];

if ($search) {
    $where[] = "(user_name LIKE ? OR description LIKE ? OR entity_type LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
if ($module) { $where[] = "module = ?"; $params[] = $module; }
if ($action) { $where[] = "action = ?"; $params[] = $action; }

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare("
    SELECT * FROM audit_logs 
    WHERE $whereClause
    ORDER BY id DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get distinct modules and actions
$modules = $pdo->query("SELECT DISTINCT module FROM audit_logs ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
$actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Audit Logs</h1>
            <p>Complete system activity trail</p>
        </div>
        <div class="text-muted small">
            <i class="bi bi-info-circle"></i> Total: <strong><?= number_format($total) ?></strong> records
        </div>
    </div>

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control" 
                           placeholder="Search user, description..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="module" class="form-select">
                        <option value="">All Modules</option>
                        <?php foreach ($modules as $m): ?>
                            <option <?= $module==$m?'selected':'' ?>><?= e($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <?php foreach ($actions as $a): ?>
                            <option <?= $action==$a?'selected':'' ?>><?= e($a) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                    <a href="audit-logs.php" class="btn btn-light"><i class="bi bi-x"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrapper">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                            No logs found
                        </td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <tr>
                            <td><small><?= date('d M Y H:i:s', strtotime($l['created_at'])) ?></small></td>
                            <td><strong><?= e($l['user_name'] ?? 'System') ?></strong></td>
                            <td>
                                <?php 
                                $actColor = match($l['action']) {
                                    'create' => 'badge-green',
                                    'update' => 'badge-blue',
                                    'delete' => 'badge-red',
                                    'login' => 'badge-purple',
                                    'logout' => 'badge-gray',
                                    default => 'badge-amber'
                                };
                                ?>
                                <span class="badge-soft <?= $actColor ?>"><?= e($l['action']) ?></span>
                            </td>
                            <td><code><?= e($l['module']) ?></code></td>
                            <td><small><?= e(substr($l['description'] ?? '', 0, 80)) ?></small></td>
                            <td><small class="text-muted"><?= e($l['ip_address'] ?? '-') ?></small></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination mb-0 justify-content-center">
                    <?php 
                    $qp = $_GET;
                    for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++):
                        $qp['page'] = $i;
                    ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query($qp) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
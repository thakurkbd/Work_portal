<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('report.export');

$type = $_GET['type'] ?? 'tasks';
$format = $_GET['format'] ?? 'csv';
$range = (int)($_GET['range'] ?? 30);

// Build query
$where = "t.deleted_at IS NULL AND t.created_at >= DATE_SUB(NOW(), INTERVAL $range DAY)";
$params = [];

if (!empty($_GET['dept'])) {
    $where .= " AND t.department_id = ?";
    $params[] = (int)$_GET['dept'];
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tasks_export_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM

    fputcsv($out, [
        'Task ID', 'Title', 'Category', 'Assignee', 'Priority', 
        'Status', 'Progress %', 'Department', 'Due Date', 'Created'
    ]);

    $stmt = $pdo->prepare("
        SELECT t.task_id, t.title, c.name AS cat, u.full_name AS assignee,
               p.name AS priority, s.name AS status, t.completion_percent,
               d.name AS dept, t.due_date, t.created_at
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN users u ON t.assignee_id = u.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN departments d ON t.department_id = d.id
        WHERE $where
        ORDER BY t.id DESC
    ");
    $stmt->execute($params);

    while ($row = $stmt->fetch()) {
        fputcsv($out, [
            $row['task_id'],
            $row['title'],
            $row['cat'],
            $row['assignee'],
            $row['priority'],
            $row['status'],
            round($row['completion_percent'] * 100) . '%',
            $row['dept'],
            $row['due_date'],
            $row['created_at']
        ]);
    }
    fclose($out);
    exit;
}

// Show export options page
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header">
        <h1>Export Data</h1>
        <p>Download your data in various formats</p>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body text-center p-5">
                    <i class="bi bi-filetype-csv" style="font-size:64px;color:#059669;"></i>
                    <h4 class="mt-3">CSV Export</h4>
                    <p class="text-muted">Excel / Google Sheets compatible</p>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <select id="range" class="form-select form-select-sm">
                                <option value="7">Last 7 days</option>
                                <option value="30" selected>Last 30 days</option>
                                <option value="90">Last 90 days</option>
                                <option value="365">Last year</option>
                                <option value="99999">All time</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <select id="dept" class="form-select form-select-sm">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button class="btn btn-primary w-100" onclick="doExport()">
                        <i class="bi bi-download"></i> Download CSV
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-body text-center p-5">
                    <i class="bi bi-printer" style="font-size:64px;color:#2563EB;"></i>
                    <h4 class="mt-3">Print Report</h4>
                    <p class="text-muted">Print-friendly task report</p>
                    <button class="btn btn-primary w-100" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/export.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
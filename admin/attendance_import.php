<?php
/**
 * Attendance Excel Import — Dedicated Page
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

// ============================================================
// HANDLE IMPORT
// ============================================================
$importResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_excel') {
    verify_csrf();
    try {
        if (empty($_FILES['file']['tmp_name'])) throw new Exception('No file uploaded');
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx', 'xls'])) throw new Exception('Only CSV/XLSX/XLS allowed');

        $rows = [];
        if ($ext === 'csv') {
            $fh = fopen($_FILES['file']['tmp_name'], 'r');
            while (($r = fgetcsv($fh)) !== false) $rows[] = $r;
            fclose($fh);
        } else {
            // Simple XLSX reader fallback — requires PhpSpreadsheet
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                throw new Exception('XLSX requires PhpSpreadsheet. Use CSV format.');
            }
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['file']['tmp_name']);
            $rows = $spreadsheet->getActiveSheet()->toArray();
        }

        if (count($rows) < 2) throw new Exception('File is empty');

        $header = array_map('trim', array_shift($rows));
        $empCodeIdx = null;
        $dateIdx = null;
        $statusIdx = null;
        foreach ($header as $i => $h) {
            $h = strtolower($h);
            if (in_array($h, ['employee_code', 'emp_code', 'code'])) $empCodeIdx = $i;
            if (in_array($h, ['date', 'attendance_date'])) $dateIdx = $i;
            if (in_array($h, ['status'])) $statusIdx = $i;
        }
        if ($empCodeIdx === null || $dateIdx === null || $statusIdx === null) {
            throw new Exception('Missing required columns: employee_code, date, status');
        }

        $pdo->beginTransaction();

        // Ensure imports table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance_imports` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `file_name` VARCHAR(255),
            `total_rows` INT DEFAULT 0,
            `imported` INT DEFAULT 0,
            `updated` INT DEFAULT 0,
            `errors` INT DEFAULT 0,
            `period_from` DATE NULL,
            `period_to` DATE NULL,
            `imported_by` INT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $imported = 0; $updated = 0; $errors = 0;
        $minDate = null; $maxDate = null;

        foreach ($rows as $r) {
            $code   = trim($r[$empCodeIdx] ?? '');
            $date   = trim($r[$dateIdx] ?? '');
            $status = strtolower(trim($r[$statusIdx] ?? ''));

            if (!$code || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $errors++; continue; }

            $statusMap = [
                'p'=>'present','present'=>'present','a'=>'absent','absent'=>'absent',
                'l'=>'leave','leave'=>'leave','cl'=>'leave','pl'=>'leave',
                'wfh'=>'wfh','wo'=>'weekend','ho'=>'holiday','hd'=>'half_day','half day'=>'half_day',
            ];
            $dbStatus = $statusMap[$status] ?? 'present';

            try {
                $u = $pdo->prepare("SELECT id FROM users WHERE employee_code = ? LIMIT 1");
                $u->execute([$code]);
                $uid = $u->fetchColumn();
                if (!$uid) { $errors++; continue; }

                $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                $chk->execute([$uid, $date]);
                $attId = $chk->fetchColumn();

                if ($attId) {
                    $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$dbStatus, $attId]);
                    $updated++;
                } else {
                    $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, created_at) VALUES (?,?,?,NOW())")
                        ->execute([$uid, $date, $dbStatus]);
                    $imported++;
                }
                if (!$minDate || $date < $minDate) $minDate = $date;
                if (!$maxDate || $date > $maxDate) $maxDate = $date;
            } catch (Exception $e) { $errors++; }
        }

        $pdo->prepare("INSERT INTO attendance_imports (file_name, total_rows, imported, updated, errors, period_from, period_to, imported_by, created_at)
                       VALUES (?,?,?,?,?,?,?,?,NOW())")
            ->execute([$_FILES['file']['name'], count($rows), $imported, $updated, $errors, $minDate, $maxDate, current_user_id()]);

        $pdo->commit();
        flash_success("Import complete: $imported inserted, $updated updated, $errors errors");
        redirect('attendance_import.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_error('Import failed: ' . $e->getMessage());
    }
}

$history = [];
try {
    $history = $pdo->query("SELECT ai.*, u.full_name AS user_name FROM attendance_imports ai
        LEFT JOIN users u ON ai.imported_by = u.id ORDER BY ai.id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance_import.css">

<div class="imp-page">
    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <a href="monthly_attendance-report_manage.php" class="imp-back">
        <i class="bi bi-arrow-left"></i> Back to Attendance
    </a>

    <div class="imp-hero">
        <h1>📥 Import Attendance Data</h1>
        <p>Upload CSV or XLSX file to bulk-import attendance records</p>
    </div>

    <div class="imp-card">
        <form method="POST" enctype="multipart/form-data" id="importForm">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="import_excel">

            <div class="imp-drop" id="dropZone" onclick="document.getElementById('fileInput').click()">
                <i class="bi bi-cloud-arrow-up-fill"></i>
                <div class="imp-drop-title">Click to upload or drag & drop</div>
                <div class="imp-drop-sub">CSV, XLSX, XLS — Max 5MB</div>
                <input type="file" name="file" id="fileInput" accept=".csv,.xlsx,.xls" style="display:none;" required>
            </div>

            <div class="imp-file-info" id="fileInfo">
                <i class="bi bi-file-earmark-check-fill" style="font-size:24px;color:#10b981;"></i>
                <div style="flex:1;">
                    <div style="font-weight:800;font-size:13px;" id="fileName">—</div>
                    <div style="font-size:11.5px;color:#64748b;" id="fileSize">—</div>
                </div>
                <button type="button" class="imp-btn ghost" onclick="clearFile(event)" style="padding:7px 12px;font-size:12px;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="imp-template">
                <strong><i class="bi bi-info-circle-fill"></i> Required columns:</strong>
                <code>employee_code</code> <code>date</code> (YYYY-MM-DD) <code>status</code><br>
                <strong>Valid statuses:</strong> present, absent, leave, wfh, half_day, holiday, weekend
            </div>

            <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="imp-btn primary">
                    <i class="bi bi-cloud-upload-fill"></i> Start Import
                </button>
                <a href="?download_template=1" class="imp-btn ghost" onclick="downloadTemplate(event)">
                    <i class="bi bi-download"></i> Download Template
                </a>
            </div>
        </form>
    </div>

    <?php if (!empty($history)): ?>
    <div class="imp-card">
        <h3 style="font-size:15px;font-weight:900;margin:0 0 16px;color:#0a0f1a;">
            <i class="bi bi-clock-history" style="color:#2563eb;"></i> Import History
        </h3>
        <div style="overflow-x:auto;">
            <table class="imp-table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Period</th>
                        <th>Rows</th>
                        <th>Inserted</th>
                        <th>Updated</th>
                        <th>Errors</th>
                        <th>Imported By</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr>
                        <td><strong><?= e(substr($h['file_name'], 0, 34)) ?></strong></td>
                        <td><?= e($h['period_from'] ?? '—') ?> → <?= e($h['period_to'] ?? '—') ?></td>
                        <td><?= (int)$h['total_rows'] ?></td>
                        <td><span class="imp-badge g">+<?= (int)$h['imported'] ?></span></td>
                        <td><span class="imp-badge a">↻<?= (int)$h['updated'] ?></span></td>
                        <td>
                            <?php if ((int)$h['errors'] > 0): ?>
                                <span class="imp-badge r">✗<?= (int)$h['errors'] ?></span>
                            <?php else: ?>
                                <span class="imp-badge g">✓</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($h['user_name'] ?? '—') ?></td>
                        <td><?= date('d M Y H:i', strtotime($h['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="/work-portal/assets/js/admin-pages/attendance_import.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
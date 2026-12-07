<?php
/**
 * Admin — Attendance Excel Import (Native, no Composer)
 * Uses SimpleXlsxReader — works with .xlsx, .xls, .csv
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../config/SimpleXlsxReader.php';

require_login();
require_permission('attendance.manage');

$userId = $_SESSION['user_id'] ?? 0;

// ============================================================
// AUTO-MIGRATE
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `attendance_imports` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `file_name` VARCHAR(255) NOT NULL,
            `total_rows` INT DEFAULT 0,
            `imported` INT DEFAULT 0,
            `updated` INT DEFAULT 0,
            `skipped` INT DEFAULT 0,
            `errors` INT DEFAULT 0,
            `period_from` DATE NULL,
            `period_to` DATE NULL,
            `imported_by` INT NULL,
            `import_log` LONGTEXT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $aCols = [];
    try {
        $aCols = $pdo->query("SHOW COLUMNS FROM attendance")->fetchAll(PDO::FETCH_COLUMN);
        $aCols = array_map('strtolower', $aCols);
    } catch (Exception $e) {}
    if (!in_array('notes', $aCols, true)) {
        try { $pdo->exec("ALTER TABLE attendance ADD COLUMN `notes` VARCHAR(255) NULL"); } catch (Exception $e) {}
    }

    $uCols = [];
    try {
        $uCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $uCols = array_map('strtolower', $uCols);
    } catch (Exception $e) {}
    if (!in_array('employee_code', $uCols, true)) {
        try { $pdo->exec("ALTER TABLE users ADD COLUMN `employee_code` VARCHAR(50) NULL"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD INDEX `idx_emp_code` (`employee_code`)"); } catch (Exception $e) {}
    }
} catch (Exception $e) {}

// ============================================================
// STATUS MAPPING
// ============================================================
function ai_mapStatus($raw) {
    $raw = strtoupper(trim((string)$raw));

    $map = [
        'PP'       => ['status' => 'present',  'label' => 'Present'],
        'PP-MP'    => ['status' => 'present',  'label' => 'Present (Manual Punch)'],
        'P'        => ['status' => 'present',  'label' => 'Present'],
        'PRESENT'  => ['status' => 'present',  'label' => 'Present'],
        'AA'       => ['status' => 'absent',   'label' => 'Absent'],
        'A'        => ['status' => 'absent',   'label' => 'Absent'],
        'ABSENT'   => ['status' => 'absent',   'label' => 'Absent'],
        'WO'       => ['status' => 'weekend',  'label' => 'Week Off'],
        'W/O'      => ['status' => 'weekend',  'label' => 'Week Off'],
        'HO'       => ['status' => 'holiday',  'label' => 'Holiday'],
        'HOLIDAY'  => ['status' => 'holiday',  'label' => 'Holiday'],
        'RH'       => ['status' => 'holiday',  'label' => 'Restricted Holiday'],
        'WFH'      => ['status' => 'wfh',      'label' => 'Work From Home'],
        'OD'       => ['status' => 'present',  'label' => 'On Duty'],
        'LL-MT'    => ['status' => 'leave',    'label' => 'Maternity Leave'],
        'LL-SL'    => ['status' => 'leave',    'label' => 'Sick Leave'],
        'LL-CL'    => ['status' => 'leave',    'label' => 'Casual Leave'],
        'LL-EL'    => ['status' => 'leave',    'label' => 'Earned Leave'],
        'LL-PT'    => ['status' => 'leave',    'label' => 'Paid Leave'],
        'LL-PL'    => ['status' => 'leave',    'label' => 'Paid Leave'],
        'LL-RH'    => ['status' => 'leave',    'label' => 'Restricted Holiday'],
        'SWL'      => ['status' => 'weekend',  'label' => 'Special Week Leave'],
        'HD-AA'    => ['status' => 'half_day', 'label' => 'Half Day - Absent'],
        'HD-CL'    => ['status' => 'half_day', 'label' => 'Half Day - Casual'],
        'HD-SL'    => ['status' => 'half_day', 'label' => 'Half Day - Sick'],
        'HD-EL'    => ['status' => 'half_day', 'label' => 'Half Day - Earned'],
        'HD-HDPL'  => ['status' => 'half_day', 'label' => 'Half Day - PL'],
        'HL-SL-AA' => ['status' => 'half_day', 'label' => 'Half Leave - Sick'],
        'HL-HDPL'  => ['status' => 'half_day', 'label' => 'Half Leave - PL'],
        'HL-EL-AA' => ['status' => 'half_day', 'label' => 'Half EL + Absent'],
        'LL-HDPL'  => ['status' => 'leave',    'label' => 'Paid Leave'],
        'NJ'       => ['status' => 'present',  'label' => 'New Joining'],
        'COMM OFF' => ['status' => 'holiday',  'label' => 'Comp Off'],
    ];

    if (isset($map[$raw])) return $map[$raw];

    if (strpos($raw, 'LL-') === 0) return ['status' => 'leave',    'label' => 'Leave'];
    if (strpos($raw, 'HD-') === 0) return ['status' => 'half_day', 'label' => 'Half Day'];
    if (strpos($raw, 'HL-') === 0) return ['status' => 'half_day', 'label' => 'Half Leave'];
    if (strpos($raw, 'PP') === 0)  return ['status' => 'present',  'label' => 'Present'];
    if (strpos($raw, 'AA') === 0)  return ['status' => 'absent',   'label' => 'Absent'];

    if ($raw === '' || $raw === '-') return ['status' => null, 'label' => 'Not Marked'];

    return ['status' => null, 'label' => 'Unknown (' . $raw . ')'];
}

// ============================================================
// HANDLE IMPORT
// ============================================================
$importResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    try {
        // ---------- VALIDATE ----------
        if (empty($_FILES['file']['tmp_name'])) {
            throw new Exception('Please select an Excel or CSV file.');
        }
        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload failed (error code ' . $file['error'] . ')');
        }
        if ($file['size'] > 20 * 1024 * 1024) {
            throw new Exception('File too large (max 20MB).');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
            throw new Exception('Only .xlsx, .xls, .csv files are allowed.');
        }

        // ---------- MOVE ----------
        $tmp = sys_get_temp_dir() . '/att_' . uniqid() . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $tmp)) {
            throw new Exception('Could not read uploaded file.');
        }

        // ---------- PARSE (NATIVE) ----------
        try {
            $rows = SimpleXlsxReader::read($tmp, $ext);
        } catch (Exception $e) {
            @unlink($tmp);
            throw $e;
        }
        @unlink($tmp);

        if (count($rows) < 2) {
            throw new Exception('File is empty or has no data rows.');
        }

        // ---------- FIND HEADER ----------
        $headerRowIdx = null;
        foreach ($rows as $i => $row) {
            foreach ($row as $cell) {
                $c = strtolower(trim((string)$cell));
                if ($c === 'orgempcode' || $c === 'employee' || $c === 'employee code') {
                    $headerRowIdx = $i;
                    break 2;
                }
            }
        }
        if ($headerRowIdx === null) {
            throw new Exception('Could not find header row. Make sure file has "Employee" or "OrgEmpCode" column.');
        }

        $headers  = $rows[$headerRowIdx];
        $dataRows = array_slice($rows, $headerRowIdx + 1);

        // ---------- MAP COLUMNS ----------
        $colMap   = ['employee' => null, 'orgcode' => null];
        $dateCols = [];

        foreach ($headers as $ci => $h) {
            $h = strtolower(trim((string)$h));
            if ($h === 'employee')            $colMap['employee'] = $ci;
            elseif ($h === 'orgempcode')      $colMap['orgcode']  = $ci;
            else {
                if (preg_match('#^(\d{1,2})[/\-](\d{1,2})[/\-](\d{2,4})$#', $h, $m)) {
                    $dd = (int)$m[1]; $mm = (int)$m[2]; $yy = (int)$m[3];
                    if ($yy < 100) $yy += 2000;
                    $dateCols[$ci] = sprintf('%04d-%02d-%02d', $yy, $mm, $dd);
                } elseif (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $h, $m)) {
                    $dateCols[$ci] = $m[1] . '-' . $m[2] . '-' . $m[3];
                }
            }
        }

        if ($colMap['orgcode'] === null && $colMap['employee'] === null) {
            throw new Exception('Could not find "OrgEmpCode" or "Employee" column.');
        }
        if (empty($dateCols)) {
            throw new Exception('No date columns found. Headers should look like 01/09/2026.');
        }

        $periodFrom = min($dateCols);
        $periodTo   = max($dateCols);

        // ---------- LOAD USERS ----------
        $userByCode = [];
        $userByName = [];
        try {
            $stmt = $pdo->query("
                SELECT id, full_name, employee_code 
                FROM users 
                WHERE deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00'
            ");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
                if (!empty($u['employee_code'])) {
                    $userByCode[strtoupper(trim($u['employee_code']))] = $u;
                }
                if (!empty($u['full_name'])) {
                    $userByName[strtolower(trim($u['full_name']))] = $u;
                }
            }
        } catch (Exception $e) {}

        // ---------- PREPARE STATEMENTS ----------
        $checkStmt  = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1");
        $updateStmt = $pdo->prepare("UPDATE attendance SET status = ?, notes = ?, check_in = ?, check_out = ? WHERE id = ?");
        $insertStmt = $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, notes, check_in, check_out, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");

        // ---------- PROCESS ----------
        $pdo->beginTransaction();

        $totalRows = 0;
        $inserted  = 0;
        $updated   = 0;
        $skipped   = 0;
        $errors    = 0;
        $logLines  = [];

        $logLines[] = "=== ATTENDANCE IMPORT ===";
        $logLines[] = "File: " . $file['name'];
        $logLines[] = "Format: " . strtoupper($ext);
        $logLines[] = "Period: {$periodFrom} to {$periodTo}";
        $logLines[] = "Date columns: " . count($dateCols);
        $logLines[] = "";

        foreach ($dataRows as $rowNum => $row) {
            $rowStr = implode('', array_map(fn($v) => trim((string)$v), $row));
            if ($rowStr === '') continue;

            $totalRows++;

            $orgCode = $colMap['orgcode']  !== null ? trim((string)($row[$colMap['orgcode']] ?? ''))  : '';
            $empName = $colMap['employee'] !== null ? trim((string)($row[$colMap['employee']] ?? '')) : '';

            if ($orgCode === '' && $empName === '') { $skipped++; continue; }

            $user = null;
            if ($orgCode !== '' && isset($userByCode[strtoupper($orgCode)])) {
                $user = $userByCode[strtoupper($orgCode)];
            } elseif ($empName !== '' && isset($userByName[strtolower($empName)])) {
                $user = $userByName[strtolower($empName)];
            }

            if (!$user) {
                $errors++;
                if (count($logLines) < 500) {
                    $logLines[] = "X Row " . ($rowNum + 1) . ": No match for code='{$orgCode}' name='{$empName}'";
                }
                continue;
            }

            if (empty($user['employee_code']) && $orgCode !== '') {
                try {
                    $pdo->prepare("UPDATE users SET employee_code = ? WHERE id = ?")->execute([$orgCode, $user['id']]);
                    $user['employee_code'] = $orgCode;
                    $userByCode[strtoupper($orgCode)] = $user;
                } catch (Exception $e) {}
            }

            foreach ($dateCols as $ci => $date) {
                $rawVal = trim((string)($row[$ci] ?? ''));
                if ($rawVal === '' || $rawVal === '-') continue;

                $mapped = ai_mapStatus($rawVal);
                if ($mapped['status'] === null) { $skipped++; continue; }

                $status = $mapped['status'];
                $note   = $mapped['label'];

                $checkIn = $checkOut = null;
                if (in_array($status, ['present', 'wfh'])) {
                    $checkIn = '09:30:00'; $checkOut = '18:00:00';
                } elseif ($status === 'half_day') {
                    $checkIn = '09:30:00'; $checkOut = '13:30:00';
                }

                try {
                    $checkStmt->execute([$user['id'], $date]);
                    $existingId = $checkStmt->fetchColumn();

                    if ($existingId) {
                        $updateStmt->execute([$status, $note, $checkIn, $checkOut, $existingId]);
                        $updated++;
                    } else {
                        $insertStmt->execute([$user['id'], $date, $status, $note, $checkIn, $checkOut]);
                        $inserted++;
                    }
                } catch (Exception $e) {
                    $errors++;
                    if (count($logLines) < 500) {
                        $logLines[] = "X {$empName} @ {$date}: " . $e->getMessage();
                    }
                }
            }
        }

        // Save import history
        try {
            $pdo->prepare("
                INSERT INTO attendance_imports 
                (file_name, total_rows, imported, updated, skipped, errors, period_from, period_to, imported_by, import_log)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $file['name'], $totalRows, $inserted, $updated, $skipped, $errors,
                $periodFrom, $periodTo, $userId, implode("\n", array_slice($logLines, 0, 500))
            ]);
        } catch (Exception $e) {}

        $pdo->commit();

        $importResult = [
            'success'  => true,
            'file'     => $file['name'],
            'total'    => $totalRows,
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
            'period'   => $periodFrom . ' to ' . $periodTo,
            'log'      => $logLines
        ];

        if (function_exists('log_audit')) {
            log_audit('import', 'attendance', null, null, null,
                ['inserted' => $inserted, 'updated' => $updated],
                "Imported {$file['name']}: {$inserted} new, {$updated} updated");
        }

        if (function_exists('flash_success')) {
            flash_success("Import complete: {$inserted} new, {$updated} updated");
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $importResult = ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================================
// RECENT IMPORTS
// ============================================================
$recentImports = [];
try {
    $recentImports = $pdo->query("
        SELECT ai.*, u.full_name AS user_name
        FROM attendance_imports ai
        LEFT JOIN users u ON ai.imported_by = u.id
        ORDER BY ai.id DESC
        LIMIT 15
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ============================================================
// STATS
// ============================================================
$totalUsers = 0;
$withCode = 0;
try {
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn();
    $withCode   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE employee_code IS NOT NULL AND employee_code != ''")->fetchColumn();
} catch (Exception $e) {}

$hasZip = class_exists('ZipArchive');
$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance-import.css">

<div class="ai-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="ai-hero">
        <div class="ai-hero-inner">
            <div>
                <h1>📥 Import Attendance from Excel</h1>
                <p>Upload your HRMS attendance sheet — supports <strong>.xlsx</strong>, <strong>.xls</strong>, and <strong>.csv</strong>. Records matched by <strong>OrgEmpCode</strong>.</p>
            </div>
            <div class="ai-hero-stats">
                <div class="ai-hero-stat"><div class="val"><?= number_format($totalUsers) ?></div><div class="lbl">Total Users</div></div>
                <div class="ai-hero-stat"><div class="val"><?= number_format($withCode) ?></div><div class="lbl">With Code</div></div>
                <div class="ai-hero-stat"><div class="val"><?= count($recentImports) ?></div><div class="lbl">Imports</div></div>
            </div>
        </div>
    </div>

    <div class="ai-layout">

        <!-- LEFT: UPLOAD -->
        <div>
            <?php if (!$hasZip): ?>
                <div class="ai-warn">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        <strong>ZIP extension not enabled.</strong><br>
                        .xlsx files need PHP's ZIP extension. Open <code>C:\xampp\php\php.ini</code>, find <code>;extension=zip</code>, remove the semicolon, save, and restart Apache.<br><br>
                        <strong>Or simply upload a CSV file</strong> — no configuration needed.
                    </div>
                </div>
            <?php else: ?>
                <div class="ai-ok">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>
                        <strong>Ready to import!</strong> ZIP extension is enabled. Upload <code>.xlsx</code>, <code>.xls</code>, or <code>.csv</code> files.
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($importResult): ?>
                <?php if ($importResult['success']): ?>
                    <div class="ai-result success">
                        <div class="ai-result-head">
                            <div class="ai-result-icon"><i class="bi bi-check-lg"></i></div>
                            <div>
                                <h3 class="ai-result-title">Import Completed!</h3>
                                <p class="ai-result-sub">
                                    <strong><?= e($importResult['file']) ?></strong><br>
                                    Period: <?= e($importResult['period']) ?>
                                </p>
                            </div>
                        </div>
                        <div class="ai-result-stats">
                            <div class="ai-result-stat"><div class="v"><?= number_format($importResult['total']) ?></div><div class="l">Rows</div></div>
                            <div class="ai-result-stat success"><div class="v"><?= number_format($importResult['inserted']) ?></div><div class="l">Inserted</div></div>
                            <div class="ai-result-stat warning"><div class="v"><?= number_format($importResult['updated']) ?></div><div class="l">Updated</div></div>
                            <div class="ai-result-stat"><div class="v"><?= number_format($importResult['skipped']) ?></div><div class="l">Skipped</div></div>
                            <div class="ai-result-stat danger"><div class="v"><?= number_format($importResult['errors']) ?></div><div class="l">Errors</div></div>
                        </div>
                        <?php if (!empty($importResult['log'])): ?>
                            <details>
                                <summary style="cursor:pointer;font-size:13px;font-weight:700;color:var(--ai-muted);margin-bottom:8px;">
                                    View log (<?= count($importResult['log']) ?> lines)
                                </summary>
                                <div class="ai-log"><?= htmlspecialchars(implode("\n", array_slice($importResult['log'], 0, 300))) ?></div>
                            </details>
                        <?php endif; ?>
                        <div class="ai-actions">
                            <a href="monthly_attendance-report_manage.php" class="ai-btn primary">
                                <i class="bi bi-table"></i> View Report
                            </a>
                            <a href="attendance-import.php" class="ai-btn">
                                <i class="bi bi-arrow-clockwise"></i> Import Another
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="ai-result error">
                        <div class="ai-result-head">
                            <div class="ai-result-icon"><i class="bi bi-x-lg"></i></div>
                            <div>
                                <h3 class="ai-result-title">Import Failed</h3>
                                <p class="ai-result-sub"><?= htmlspecialchars($importResult['error']) ?></p>
                            </div>
                        </div>
                        <div class="ai-actions">
                            <a href="attendance-import.php" class="ai-btn primary">
                                <i class="bi bi-arrow-clockwise"></i> Try Again
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="ai-card">
                <div class="ai-card-head">
                    <div class="ai-card-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                        <i class="bi bi-cloud-arrow-up-fill"></i>
                    </div>
                    <div>
                        <h5 class="ai-card-title">Upload Attendance File</h5>
                        <p class="ai-card-sub">Drag & drop or click to browse</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data" id="importForm">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input type="hidden" name="action" value="import">

                    <label class="ai-drop" id="dropZone" for="fileInput">
                        <input type="file" name="file" id="fileInput" accept=".xlsx,.xls,.csv">
                        <div class="ai-drop-icon">
                            <i class="bi bi-file-earmark-excel"></i>
                        </div>
                        <h3>Drop your file here</h3>
                        <p>Accepts .xlsx, .xls, .csv — max 20MB</p>
                        <div class="ai-file-info" id="fileInfo"></div>
                    </label>

                    <div class="ai-actions">
                        <button type="button" class="ai-btn ghost" onclick="resetForm()">
                            <i class="bi bi-x-lg"></i> Reset
                        </button>
                        <button type="submit" class="ai-btn primary" id="submitBtn" disabled>
                            <i class="bi bi-cloud-arrow-up"></i> Import Attendance
                        </button>
                    </div>
                </form>
            </div>

            <!-- Expected Format -->
            <div class="ai-card">
                <div class="ai-card-head">
                    <div class="ai-card-icon" style="background: linear-gradient(135deg, #0ea5e9, #2563eb);">
                        <i class="bi bi-info-circle-fill"></i>
                    </div>
                    <div>
                        <h5 class="ai-card-title">Expected File Format</h5>
                        <p class="ai-card-sub">Required headers in the sheet</p>
                    </div>
                </div>
                <div style="font-size:12.5px;color:var(--ai-muted);line-height:1.8;">
                    <p style="margin:0 0 8px;"><strong>Required columns:</strong></p>
                    <ul style="margin:0 0 12px;padding-left:20px;">
                        <li><code>Employee</code> — full name</li>
                        <li><code>OrgEmpCode</code> — matches <code>users.employee_code</code></li>
                    </ul>
                    <p style="margin:0 0 8px;"><strong>Date columns:</strong> one column per day like <code>01/09/2026</code></p>
                    <p style="margin:0 0 8px;"><strong>Status codes supported:</strong></p>
                    <div style="display:flex;flex-wrap:wrap;gap:5px;">
                        <?php foreach (['PP','AA','WO','HO','WFH','OD','RH','LL-SL','LL-CL','LL-EL','LL-MT','HD-AA','HD-CL','HD-SL','HD-EL','SWL','NJ'] as $code): ?>
                            <span style="padding:3px 9px;background:var(--ai-card-2);border:1px solid var(--ai-border);border-radius:8px;font-family:monospace;font-size:11px;font-weight:700;"><?= $code ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: RECENT IMPORTS -->
        <div>
            <div class="ai-card">
                <div class="ai-card-head">
                    <div class="ai-card-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <h5 class="ai-card-title">Recent Imports</h5>
                        <p class="ai-card-sub">Last 15 import sessions</p>
                    </div>
                </div>

                <?php if (empty($recentImports)): ?>
                    <div class="ai-empty">
                        <i class="bi bi-inbox"></i>
                        <h5>No imports yet</h5>
                        <p>Your first import will appear here</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentImports as $imp): ?>
                        <div class="ai-list-item">
                            <div class="ai-list-icon">
                                <i class="bi bi-file-earmark-excel-fill"></i>
                            </div>
                            <div class="ai-list-info">
                                <div class="ai-list-name" title="<?= e($imp['file_name']) ?>">
                                    <?= e(substr($imp['file_name'], 0, 38)) ?>
                                </div>
                                <div class="ai-list-meta">
                                    <?= date('d M Y H:i', strtotime($imp['created_at'])) ?>
                                    · <?= e($imp['period_from'] ?? '—') ?> → <?= e($imp['period_to'] ?? '—') ?>
                                    <?php if (!empty($imp['user_name'])): ?>
                                        · by <?= e($imp['user_name']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ai-list-badges">
                                <span class="ai-badge g" title="Inserted">+<?= (int)$imp['imported'] ?></span>
                                <span class="ai-badge a" title="Updated">↻<?= (int)$imp['updated'] ?></span>
                                <?php if ((int)$imp['errors'] > 0): ?>
                                    <span class="ai-badge r" title="Errors">✗<?= (int)$imp['errors'] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/attendance-import.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
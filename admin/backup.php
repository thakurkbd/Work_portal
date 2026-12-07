<?php
/**
 * Database Backup — Secure Version
 * - POST-based operations (CSRF safe)
 * - Better mysqldump handling (--result-file)
 * - Proper permission checks
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('backup.manage');

$backupDir = BASE_PATH . '/backups';
if (!is_dir($backupDir)) @mkdir($backupDir, 0755, true);

// ============================================================
// GENERATE BACKUP (POST only)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate') {
    verify_csrf();

    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backupDir . '/' . $filename;

    try {
        // Try mysqldump first
        $mysqldump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        $usedMysqldump = false;

        if (file_exists($mysqldump)) {
            // Use --result-file to avoid shell redirect issues on Windows
            $cmd = sprintf(
                '%s --host=%s --user=%s --password=%s --result-file=%s --single-transaction --routines --triggers %s',
                escapeshellarg($mysqldump),
                escapeshellarg(DB_HOST),
                escapeshellarg(DB_USER),
                escapeshellarg(DB_PASS),
                escapeshellarg($filepath),
                escapeshellarg(DB_NAME)
            );

            $output = [];
            $return = 0;
            exec($cmd . ' 2>&1', $output, $return);

            if ($return === 0 && file_exists($filepath) && filesize($filepath) > 0) {
                $usedMysqldump = true;
            } else {
                // Log the actual error for debugging
                error_log('mysqldump failed: ' . implode("\n", $output));
                @unlink($filepath); // remove empty file
            }
        }

        // Fallback: PHP-based dump
        if (!$usedMysqldump) {
            $isPg = defined('DB_DRIVER') && DB_DRIVER === 'pgsql';
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $out  = "-- Work Portal Backup\n";
            $out .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
            $out .= "-- Engine: PHP Fallback (" . ($isPg ? 'PostgreSQL' : 'MySQL') . ")\n\n";
            if ($isPg) {
                $out .= "BEGIN;\n\n";
            } else {
                $out .= "SET FOREIGN_KEY_CHECKS=0;\n";
                $out .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
                $out .= "SET time_zone='+00:00';\n\n";
            }

            foreach ($tables as $t) {
                if (!$isPg) {
                    $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch();
                    $out .= "DROP TABLE IF EXISTS `$t`;\n";
                    $out .= ($create['Create Table'] ?? $create[1]) . ";\n\n";
                }

                $qTbl = $isPg ? "\"$t\"" : "`$t`";
                $rows = $pdo->query("SELECT * FROM $qTbl")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $batch = [];
                    foreach ($rows as $r) {
                        $vals = array_map(
                            fn($v) => $v === null ? 'NULL' : $pdo->quote($v),
                            $r
                        );
                        $batch[] = '(' . implode(',', $vals) . ')';

                        if (count($batch) >= 100) {
                            $out .= "INSERT INTO $qTbl VALUES " . implode(",\n", $batch) . ";\n";
                            $batch = [];
                        }
                    }
                    if (!empty($batch)) {
                        $out .= "INSERT INTO $qTbl VALUES " . implode(",\n", $batch) . ";\n";
                    }
                    $out .= "\n";
                }
            }

            $out .= $isPg ? "COMMIT;\n" : "SET FOREIGN_KEY_CHECKS=1;\n";

            if (file_put_contents($filepath, $out) === false) {
                throw new Exception('Failed to write backup file');
            }
        }

        // Delete old backups (keep last 5)
        $backups = glob($backupDir . '/backup_*.sql') ?: [];
        usort($backups, fn($a, $b) => filemtime($b) - filemtime($a));
        foreach (array_slice($backups, 5) as $old) @unlink($old);

        log_audit('create', 'backup', null, null, null, null, "Backup: $filename");
        flash_success("Backup created: $filename (" . round(filesize($filepath) / 1024, 1) . " KB)");

    } catch (Exception $e) {
        flash_error('Backup failed: ' . $e->getMessage());
    }

    redirect('backup.php');
}

// ============================================================
// DOWNLOAD BACKUP (POST + CSRF verified, then stream)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'download') {
    verify_csrf();

    $file = basename($_POST['file'] ?? '');
    $path = $backupDir . '/' . $file;

    // Strict validation
    if (
        $file &&
        preg_match('/^backup_[\d\-_]+\.sql$/', $file) &&
        file_exists($path) &&
        pathinfo($path, PATHINFO_EXTENSION) === 'sql'
    ) {
        // Clean output buffer
        while (ob_get_level()) ob_end_clean();

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        readfile($path);
        exit;
    }

    flash_error('File not found or invalid');
    redirect('backup.php');
}

// ============================================================
// DELETE BACKUP (POST only)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();

    $file = basename($_POST['file'] ?? '');
    $path = $backupDir . '/' . $file;

    if (
        $file &&
        preg_match('/^backup_[\d\-_]+\.sql$/', $file) &&
        file_exists($path)
    ) {
        if (@unlink($path)) {
            log_audit('delete', 'backup', null, null, null, null, "Deleted: $file");
            flash_success('Backup deleted: ' . $file);
        } else {
            flash_error('Failed to delete file');
        }
    } else {
        flash_error('File not found or invalid');
    }

    redirect('backup.php');
}

// ============================================================
// LIST BACKUPS
// ============================================================
$backups = glob($backupDir . '/backup_*.sql') ?: [];
usort($backups, fn($a, $b) => filemtime($b) - filemtime($a));

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Database Backup</h1>
            <p>Create and manage database backups</p>
        </div>

        <!-- ✅ FIXED: POST form with CSRF -->
        <form method="POST" class="m-0"
              onsubmit="return confirm('Create a new backup? This may take a moment.');">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="generate">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-download"></i> Create Backup
            </button>
        </form>
    </div>

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-archive"></i> Recent Backups (<?= count($backups) ?>)
            </h5>
            <?php if (count($backups) > 0): ?>
                <small class="text-muted">
                    Last 5 backups are kept automatically
                </small>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if (empty($backups)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                    No backups yet
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>File Name</th>
                                <th>Size</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($backups as $b): 
                            $name = basename($b);
                            $sizeBytes = filesize($b);
                            $size = $sizeBytes >= 1048576
                                ? round($sizeBytes / 1048576, 2) . ' MB'
                                : round($sizeBytes / 1024, 1) . ' KB';
                            $time = filemtime($b);
                        ?>
                            <tr>
                                <td>
                                    <code style="font-size:12.5px;"><?= e($name) ?></code>
                                </td>
                                <td><?= $size ?></td>
                                <td>
                                    <?= date('d M Y H:i', $time) ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= time_ago(date('Y-m-d H:i:s', $time)) ?>
                                    </small>
                                </td>
                                <td class="text-end">
                                    <!-- Download form (POST) -->
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="download">
                                        <input type="hidden" name="file" value="<?= e($name) ?>">
                                        <button type="submit" class="btn btn-icon-sm" title="Download">
                                            <i class="bi bi-download"></i>
                                        </button>
                                    </form>

                                    <!-- Delete form (POST with confirm) -->
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this backup?\n\n<?= e($name) ?>');">
                                        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="file" value="<?= e($name) ?>">
                                        <button type="submit" class="btn btn-icon-sm danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
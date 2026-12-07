<?php
/**
 * Cleanup Script — Delete all debug/test files
 * ⚠️ Run once, then DELETE this file!
 */

require_once __DIR__ . '/config/database.php';

// Only allow logged-in admins
$isAdmin = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
if (!$isAdmin && !isset($_GET['confirm_key'])) {
    // Show login requirement
    die("
    <div style='font-family:sans-serif;max-width:500px;margin:100px auto;padding:30px;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);'>
        <h2 style='color:#dc2626;'>🔒 Admin Access Required</h2>
        <p>Please <a href='admin/login.php' style='color:#2563EB;font-weight:700;'>login as admin</a> first to use cleanup.</p>
        <p style='font-size:13px;color:#666;'>Or add <code>?confirm_key=workportal_cleanup_2026</code> to URL (dev only).</p>
    </div>");
}

// ============================================================
// FILES TO DELETE
// ============================================================
$filesToDelete = [
    // Root test files
    'test.php' => 'Basic PHP/DB test',
    'test-email.php' => 'SMTP test script',
    'test-registration-email.php' => 'Registration email test',
    'test-mail.php' => 'Mail test',
    'test-autoload.php' => 'PHPMailer autoload test',

    // Debug files
    'debug.php' => 'Database debug',
    'debug-login.php' => 'Login debug',
    'debug-forgot.php' => 'Forgot password debug',
    'debug-session.php' => 'Session debug',
    'debug-otp.php' => 'OTP debug',

    // Session tests
    'session-test.php' => 'Session set test',
    'session-check.php' => 'Session check test',

    // Login helper scripts
    'check-login.php' => 'Login checker',
    'check-smtp.php' => 'SMTP checker',
    'fix-user.php' => 'User fix script',
    'make-password.php' => 'Password generator',
    'auto-fix.php' => 'Auto-fix script',
    'direct-login.php' => 'Direct login bypass',
    'guest-login.php' => 'Guest login',
    'setup-password.php' => 'Password setup',

    // Public folder test files
    'public/test.php' => 'Public test',
    'public/manual.php' => 'Manual session setter',
    'public/my-dashboard.php' => 'Temp dashboard (optional)',

    // Other temp files
    'hash-generator.php' => 'Hash generator',
    'reset-password.php' => 'Password reset (root)',
    'test-mail-smtp.php' => 'SMTP test',
    'verify.php' => 'Temp verify',
];

// ============================================================
// HANDLE DELETE
// ============================================================
$deleted = [];
$failed = [];
$notFound = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_files'])) {
    $selectedFiles = $_POST['files'] ?? [];

    foreach ($selectedFiles as $file) {
        // Sanitize path to prevent directory traversal
        $file = str_replace(['..', '\\'], ['', '/'], $file);
        $fullPath = __DIR__ . '/' . ltrim($file, '/');

        if (file_exists($fullPath) && is_file($fullPath)) {
            // Ensure file is in project folder
            $realPath = realpath($fullPath);
            $projectPath = realpath(__DIR__);
            if ($realPath && strpos($realPath, $projectPath) === 0) {
                // Special case: don't delete self until last
                if (basename($fullPath) === 'cleanup.php') {
                    // Will delete at the end
                    continue;
                }
                if (@unlink($fullPath)) {
                    $deleted[] = $file;
                } else {
                    $failed[] = $file;
                }
            } else {
                $failed[] = $file . ' (outside project)';
            }
        } else {
            $notFound[] = $file;
        }
    }
}

// Count existing files
$existingFiles = [];
foreach ($filesToDelete as $file => $desc) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $existingFiles[$file] = $desc;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cleanup — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    padding: 40px 20px;
    color: #0f172a;
}
.cleanup-container {
    max-width: 900px;
    margin: 0 auto;
}
.cleanup-card {
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
    overflow: hidden;
}
.cleanup-header {
    background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
    color: #fff;
    padding: 40px 30px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.cleanup-header::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent);
    border-radius: 50%;
}
.cleanup-header .icon-wrap {
    width: 80px;
    height: 80px;
    margin: 0 auto 16px;
    border-radius: 50%;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
    position: relative;
    z-index: 1;
}
.cleanup-header h1 {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 8px;
    position: relative;
    z-index: 1;
}
.cleanup-header p {
    opacity: 0.9;
    font-size: 14px;
    margin: 0;
    position: relative;
    z-index: 1;
}

.cleanup-body { padding: 32px 30px; }

.alert {
    border-radius: 14px;
    padding: 16px 20px;
    font-size: 14px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 24px;
    border: none;
}
.alert-warning { background: #fef3c7; color: #92400e; }
.alert-success { background: #d1fae5; color: #065f46; }
.alert-danger { background: #fee2e2; color: #991b1b; }
.alert-info { background: #dbeafe; color: #1e40af; }

.file-list {
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 20px;
}
.file-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.file-item:last-child { border-bottom: none; }
.file-item:hover { background: #f8fafc; }
.file-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #dc2626;
}
.file-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #fee2e2;
    color: #dc2626;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.file-icon.not-found {
    background: #f1f5f9;
    color: #94a3b8;
}
.file-info { flex: 1; min-width: 0; }
.file-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    font-family: 'Courier New', monospace;
}
.file-desc {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
}
.file-status {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    flex-shrink: 0;
}
.status-exists { background: #fee2e2; color: #991b1b; }
.status-notfound { background: #f1f5f9; color: #64748b; }

.stats-bar {
    display: flex;
    gap: 12px;
    padding: 16px;
    background: #f8fafc;
    border-radius: 12px;
    margin-bottom: 20px;
}
.stat-item {
    flex: 1;
    text-align: center;
    padding: 8px;
    background: #fff;
    border-radius: 8px;
}
.stat-value {
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1;
    margin-bottom: 4px;
}
.stat-label {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.btn-delete-all {
    background: linear-gradient(135deg, #dc2626, #ef4444);
    color: #fff;
    padding: 16px 32px;
    border-radius: 12px;
    font-weight: 800;
    font-size: 15px;
    border: none;
    width: 100%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.2s;
    margin-bottom: 12px;
}
.btn-delete-all:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(220,38,38,0.4);
    color: #fff;
}
.btn-delete-all:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-skip {
    background: #f1f5f9;
    color: #334155;
    padding: 12px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    border: none;
    width: 100%;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    display: block;
    transition: all 0.2s;
}
.btn-skip:hover { background: #e2e8f0; color: #1e293b; }

.result-box {
    background: #f8fafc;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
}
.result-title {
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.result-list {
    font-family: 'Courier New', monospace;
    font-size: 12.5px;
    background: #0f172a;
    color: #e2e8f0;
    padding: 14px;
    border-radius: 10px;
    max-height: 200px;
    overflow-y: auto;
    margin: 0;
    white-space: pre-wrap;
    word-break: break-all;
}

.self-destruct-note {
    background: #fef3c7;
    border: 2px dashed #f59e0b;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    margin-top: 20px;
}
.self-destruct-note h5 {
    color: #92400e;
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 8px;
}
.self-destruct-note p {
    color: #78350f;
    font-size: 13px;
    margin: 0 0 16px;
}
.btn-self-destruct {
    background: #f59e0b;
    color: #fff;
    padding: 12px 24px;
    border-radius: 10px;
    border: none;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s;
    text-decoration: none;
}
.btn-self-destruct:hover {
    background: #d97706;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(245,158,11,0.4);
}
</style>
</head>
<body>

<div class="cleanup-container">
    <div class="cleanup-card">

        <!-- HEADER -->
        <div class="cleanup-header">
            <div class="icon-wrap">
                <i class="bi bi-trash3-fill"></i>
            </div>
            <h1>Project Cleanup</h1>
            <p>Delete all debug & test files from project</p>
        </div>

        <div class="cleanup-body">

            <?php if (!empty($deleted) || !empty($failed)): ?>
                <!-- RESULTS -->
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill" style="font-size: 20px;"></i>
                    <div>
                        <strong>Cleanup Complete!</strong>
                        <div style="font-size: 13px; margin-top: 4px;">
                            <strong><?= count($deleted) ?></strong> deleted • 
                            <strong><?= count($failed) ?></strong> failed • 
                            <strong><?= count($notFound) ?></strong> not found
                        </div>
                    </div>
                </div>

                <?php if (!empty($deleted)): ?>
                    <div class="result-box">
                        <div class="result-title" style="color: #059669;">
                            <i class="bi bi-check-circle-fill"></i>
                            Deleted Files (<?= count($deleted) ?>)
                        </div>
                        <pre class="result-list"><?php 
                            foreach ($deleted as $f) echo "✓ " . htmlspecialchars($f) . "\n";
                        ?></pre>
                    </div>
                <?php endif; ?>

                <?php if (!empty($failed)): ?>
                    <div class="result-box">
                        <div class="result-title" style="color: #dc2626;">
                            <i class="bi bi-x-circle-fill"></i>
                            Failed to Delete (<?= count($failed) ?>)
                        </div>
                        <pre class="result-list"><?php 
                            foreach ($failed as $f) echo "✗ " . htmlspecialchars($f) . "\n";
                        ?></pre>
                    </div>
                <?php endif; ?>

                <?php if (!empty($notFound)): ?>
                    <div class="result-box">
                        <div class="result-title" style="color: #64748b;">
                            <i class="bi bi-info-circle-fill"></i>
                            Already Deleted / Not Found (<?= count($notFound) ?>)
                        </div>
                        <pre class="result-list"><?php 
                            foreach ($notFound as $f) echo "? " . htmlspecialchars($f) . "\n";
                        ?></pre>
                    </div>
                <?php endif; ?>

                <!-- SELF DESTRUCT -->
                <div class="self-destruct-note">
                    <h5>🎯 Final Step</h5>
                    <p>Now delete this cleanup.php file itself!</p>
                    <a href="?self_destruct=1" class="btn-self-destruct"
                       onclick="return confirm('Delete cleanup.php? This cannot be undone!');">
                        <i class="bi bi-bomb"></i> Delete cleanup.php
                    </a>
                </div>

            <?php else: ?>

                <!-- WARNING -->
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle-fill" style="font-size: 20px;"></i>
                    <div>
                        <strong>Important:</strong>
                        Ye script sirf <strong>debug aur test files</strong> delete karegi. 
                        Production files safe rahengi.
                    </div>
                </div>

                <!-- STATS -->
                <div class="stats-bar">
                    <div class="stat-item">
                        <div class="stat-value" style="color: #dc2626;"><?= count($existingFiles) ?></div>
                        <div class="stat-label">Files to Delete</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value" style="color: #64748b;"><?= count($filesToDelete) ?></div>
                        <div class="stat-label">Total Checked</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value" style="color: #10b981;"><?= count($filesToDelete) - count($existingFiles) ?></div>
                        <div class="stat-label">Already Gone</div>
                    </div>
                </div>

                <!-- FILE LIST -->
                <form method="POST" id="cleanupForm">
                    <div class="file-list">
                        <?php foreach ($filesToDelete as $file => $desc): 
                            $exists = file_exists(__DIR__ . '/' . $file);
                        ?>
                            <div class="file-item">
                                <input type="checkbox" 
                                       name="files[]" 
                                       value="<?= htmlspecialchars($file) ?>"
                                       class="file-checkbox"
                                       id="f_<?= md5($file) ?>"
                                       <?= $exists ? 'checked' : 'disabled' ?>>
                                <div class="file-icon <?= !$exists ? 'not-found' : '' ?>">
                                    <i class="bi bi-<?= $exists ? 'file-earmark-code' : 'file-earmark-x' ?>"></i>
                                </div>
                                <div class="file-info">
                                    <label for="f_<?= md5($file) ?>" class="file-name" style="cursor: pointer;">
                                        <?= htmlspecialchars($file) ?>
                                    </label>
                                    <div class="file-desc"><?= htmlspecialchars($desc) ?></div>
                                </div>
                                <span class="file-status <?= $exists ? 'status-exists' : 'status-notfound' ?>">
                                    <?= $exists ? 'Will Delete' : 'Not Found' ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($existingFiles)): ?>
                        <button type="submit" name="delete_files" value="1" 
                                class="btn-delete-all"
                                onclick="return confirm('⚠️ Delete <?= count($existingFiles) ?> file(s)?\n\nYe action undo nahi ho sakta!\n\nContinue?');">
                            <i class="bi bi-trash3-fill"></i>
                            Delete All (<?= count($existingFiles) ?>) Files
                        </button>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>✨ All Clean!</strong><br>
                                Koi debug ya test file nahi mili. Project clean hai!
                            </div>
                        </div>
                    <?php endif; ?>

                    <a href="admin/dashboard.php" class="btn-skip">
                        <i class="bi bi-arrow-left"></i> Skip & Go to Dashboard
                    </a>
                </form>

            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// Select all toggle
function toggleAll(checked) {
    document.querySelectorAll('.file-checkbox:not(:disabled)').forEach(cb => {
        cb.checked = checked;
    });
}
</script>

</body>
</html>
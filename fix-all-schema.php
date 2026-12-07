<?php
/**
 * MASTER SCHEMA FIX — Adds all missing columns
 * Run once, then DELETE this file!
 */

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
<title>Schema Fix — Work Portal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f8fafc; padding: 30px; font-family: monospace; }
.fix-box { background: #fff; padding: 24px; border-radius: 12px; max-width: 900px; margin: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
.success { color: #059669; }
.error { color: #dc2626; }
h2 { font-family: 'Segoe UI', sans-serif; }
</style>
</head>
<body>
<div class="fix-box">
<h2>🔧 Work Portal — Schema Fix</h2>
<hr>
<?php

$fixes = [
    // ============================================================
    // LEAVE REQUESTS
    // ============================================================
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS is_half_day TINYINT(1) DEFAULT 0",
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS half_day_period ENUM('morning','afternoon') NULL",
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS attachment VARCHAR(500) NULL",
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL",
    "ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    
    // ============================================================
    // LEAVE TYPES
    // ============================================================
    "ALTER TABLE leave_types ADD COLUMN IF NOT EXISTS max_consecutive INT DEFAULT 15",
    "ALTER TABLE leave_types ADD COLUMN IF NOT EXISTS max_carry_forward INT DEFAULT 0",
    "ALTER TABLE leave_types ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE leave_types ADD COLUMN IF NOT EXISTS color VARCHAR(20) DEFAULT '#3b82f6'",
    
    // ============================================================
    // LEAVE BALANCE
    // ============================================================
    "ALTER TABLE leave_balance ADD COLUMN IF NOT EXISTS pending DECIMAL(4,1) DEFAULT 0",
    "ALTER TABLE leave_balance ADD COLUMN IF NOT EXISTS carry_forward DECIMAL(4,1) DEFAULT 0",
    
    // ============================================================
    // CHAT ROOMS
    // ============================================================
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS avatar VARCHAR(500) NULL",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS last_message_at DATETIME NULL",
    
    // ============================================================
    // CHAT MESSAGES
    // ============================================================
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS is_edited TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment VARCHAR(500) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_name VARCHAR(255) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_size INT NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_type VARCHAR(50) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS reply_to_id INT NULL",
    
    // ============================================================
    // CHAT MEMBERS
    // ============================================================
    "ALTER TABLE chat_members ADD COLUMN IF NOT EXISTS is_muted TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_members ADD COLUMN IF NOT EXISTS role VARCHAR(20) DEFAULT 'member'",
    
    // ============================================================
    // CHAT TYPING
    // ============================================================
    "ALTER TABLE chat_typing ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    
    // ============================================================
    // TASKS
    // ============================================================
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS progress DECIMAL(5,2) DEFAULT 0",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS estimated_hours DECIMAL(6,2) DEFAULT 0",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS actual_hours DECIMAL(6,2) DEFAULT 0",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS start_date DATE NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS project_id INT NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS tags VARCHAR(500) NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS task_type VARCHAR(50) DEFAULT 'general'",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS reviewer_id INT NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS approved_by INT NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS approved_at DATETIME NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS last_updated_by INT NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS is_archived TINYINT(1) DEFAULT 0",
    
    // ============================================================
    // TIME ENTRIES
    // ============================================================
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS user_id INT NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS started_at DATETIME NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS ended_at DATETIME NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS duration_seconds INT DEFAULT 0",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS is_manual TINYINT(1) DEFAULT 0",
    
    // ============================================================
    // ACTIVITY LOG
    // ============================================================
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS user_id INT NULL",
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS entity_type VARCHAR(50) NULL",
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS entity_id INT NULL",
    
    // ============================================================
    // ATTENDANCE
    // ============================================================
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS break_minutes INT DEFAULT 0",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS early_leave_minutes INT DEFAULT 0",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS overtime_hours DECIMAL(5,2) DEFAULT 0",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS check_in_ip VARCHAR(45) NULL",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS check_out_ip VARCHAR(45) NULL",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS check_in_location VARCHAR(200) NULL",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS check_out_location VARCHAR(200) NULL",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    
    // ============================================================
    // NOTIFICATIONS
    // ============================================================
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS category VARCHAR(50) DEFAULT 'system'",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS action_url VARCHAR(500) NULL",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS reference_type VARCHAR(50) NULL",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS reference_id INT NULL",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS read_at DATETIME NULL",
    
    // ============================================================
    // ANNOUNCEMENTS
    // ============================================================
    "ALTER TABLE announcements ADD COLUMN IF NOT EXISTS is_pinned TINYINT(1) DEFAULT 0",
    "ALTER TABLE announcements ADD COLUMN IF NOT EXISTS publish_at DATETIME NULL",
    "ALTER TABLE announcements ADD COLUMN IF NOT EXISTS expires_at DATETIME NULL",
    "ALTER TABLE announcements ADD COLUMN IF NOT EXISTS views INT DEFAULT 0",
    
    // ============================================================
    // PROJECTS
    // ============================================================
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS spent DECIMAL(15,2) DEFAULT 0",
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS priority ENUM('low','medium','high','critical') DEFAULT 'medium'",
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS color VARCHAR(20) DEFAULT '#2563EB'",
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS tags VARCHAR(500) NULL",
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS progress DECIMAL(5,2) DEFAULT 0",
    
    // ============================================================
    // USERS
    // ============================================================
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS theme VARCHAR(20) DEFAULT 'light'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS timezone VARCHAR(50) DEFAULT 'Asia/Kolkata'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS language VARCHAR(10) DEFAULT 'en'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS two_factor_enabled TINYINT(1) DEFAULT 0",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS two_factor_secret VARCHAR(255) NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS password_changed_at DATETIME NULL",
];

$success = 0;
$failed = 0;
$errors = [];
$alreadyExists = 0;

foreach ($fixes as $sql) {
    try {
        $pdo->exec($sql);
        $success++;
        echo "<div class='success'>✅ " . htmlspecialchars(substr($sql, 0, 80)) . "...</div>";
    } catch (Exception $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'Duplicate column') !== false) {
            $alreadyExists++;
            echo "<div style='color:#94a3b8;'>⏭️  Already exists: " . htmlspecialchars(substr($sql, 0, 70)) . "...</div>";
        } else {
            $failed++;
            $errors[] = $sql . " → " . $msg;
            echo "<div class='error'>❌ " . htmlspecialchars(substr($sql, 0, 70)) . " → " . htmlspecialchars($msg) . "</div>";
        }
    }
}

echo "<hr>";
echo "<h4>📊 Summary</h4>";
echo "<div class='success'>✅ Added: <b>$success</b> columns</div>";
echo "<div style='color:#94a3b8;'>⏭️  Already existed: <b>$alreadyExists</b></div>";
echo "<div class='error'>❌ Failed: <b>$failed</b></div>";

if (!empty($errors)) {
    echo "<h5 class='error mt-3'>Errors:</h5>";
    echo "<pre style='background:#fee2e2;padding:12px;border-radius:8px;font-size:12px;'>";
    foreach ($errors as $e) echo htmlspecialchars($e) . "\n";
    echo "</pre>";
}

echo "<hr>";
echo "<div class='alert alert-warning mt-3'>";
echo "<b>⚠️ IMPORTANT:</b> Delete this file now: <code>fix-all-schema.php</code>";
echo "</div>";

echo "<div class='mt-3'>";
echo "<a href='/work-portal/admin/dashboard.php' class='btn btn-primary'>Go to Dashboard</a> ";
echo "<a href='/work-portal/admin/leave.php' class='btn btn-light'>Test Leave Page</a>";
echo "</div>";
?>
</div>
</body>
</html>
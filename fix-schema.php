<?php
require_once __DIR__ . '/config/database.php';

$fixes = [
    // chat_rooms
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS avatar VARCHAR(500) NULL",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE chat_rooms ADD COLUMN IF NOT EXISTS last_message_at DATETIME NULL",
    
    // chat_messages
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS is_edited TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment VARCHAR(500) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_name VARCHAR(255) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_size INT NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS attachment_type VARCHAR(50) NULL",
    "ALTER TABLE chat_messages ADD COLUMN IF NOT EXISTS reply_to_id INT NULL",
    
    // chat_members
    "ALTER TABLE chat_members ADD COLUMN IF NOT EXISTS is_muted TINYINT(1) DEFAULT 0",
    "ALTER TABLE chat_members ADD COLUMN IF NOT EXISTS role VARCHAR(20) DEFAULT 'member'",
    
    // tasks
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
    
    // time_entries
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS user_id INT NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS started_at DATETIME NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS ended_at DATETIME NULL",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS duration_seconds INT DEFAULT 0",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE time_entries ADD COLUMN IF NOT EXISTS is_manual TINYINT(1) DEFAULT 0",
    
    // activity_log
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS user_id INT NULL",
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS entity_type VARCHAR(50) NULL",
    "ALTER TABLE activity_log ADD COLUMN IF NOT EXISTS entity_id INT NULL",
];

$success = 0;
$failed = 0;
$errors = [];

foreach ($fixes as $sql) {
    try {
        $pdo->exec($sql);
        $success++;
    } catch (Exception $e) {
        // Ignore duplicate column errors
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $failed++;
            $errors[] = $sql . " → " . $e->getMessage();
        } else {
            $success++; // Already exists = success
        }
    }
}

echo "<pre style='font-family:monospace;padding:20px;background:#f8f9fa;'>";
echo "===========================================\n";
echo "  SCHEMA FIX REPORT\n";
echo "===========================================\n\n";
echo "✅ Success: $success\n";
echo "❌ Failed: $failed\n\n";

if (!empty($errors)) {
    echo "--- ERRORS ---\n";
    foreach ($errors as $e) echo "• $e\n";
} else {
    echo "All good! Schema updated successfully.\n";
}

echo "\n===========================================\n";
echo "⚠️ DELETE this file now!\n";
echo "</pre>";
<?php
/**
 * Notification helpers
 */

function create_notification($userId, $title, $message, $category = 'system', $actionUrl = null, $referenceId = null, $type = 'info') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications 
            (user_id, title, message, category, action_url, reference_id, type)
            VALUES (?,?,?,?,?,?,?)
        ");
        $stmt->execute([$userId, $title, $message, $category, $actionUrl, $referenceId, $type]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

function notify_task_assignees($taskId, $title, $message, $excludeUserId = null) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT user_id FROM task_assignees WHERE task_id = ?");
    $stmt->execute([$taskId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
        if ($uid != $excludeUserId) {
            create_notification($uid, $title, $message, 'task', 
                '/work-portal/admin/task-detail.php?id=' . $taskId, $taskId);
        }
    }
    
    // Also notify primary assignee if not in task_assignees
    $stmt = $pdo->prepare("SELECT assignee_id FROM tasks WHERE id = ?");
    $stmt->execute([$taskId]);
    $primary = $stmt->fetchColumn();
    if ($primary && $primary != $excludeUserId) {
        create_notification($primary, $title, $message, 'task',
            '/work-portal/admin/task-detail.php?id=' . $taskId, $taskId);
    }
}

function get_unread_notifications($userId, $limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND is_read = 0
        ORDER BY id DESC LIMIT ?
    ");
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_unread_count($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
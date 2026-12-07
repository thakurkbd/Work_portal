<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.delete');

$id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $csrf)) {
    flash_error('Invalid request');
    redirect('tasks.php');
}

if ($id) {
    $pdo->prepare("UPDATE tasks SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
    log_audit('delete', 'task', 'task', $id, null, null, "Deleted task ID: $id");
    flash_success('Task deleted');
}
redirect('tasks.php');
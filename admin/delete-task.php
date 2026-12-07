<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]);
    setFlash('success', 'Task deleted successfully.');
}
redirect('tasks.php');
?>
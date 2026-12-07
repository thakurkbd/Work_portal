<?php
// offer-public.php — Public candidate view (no login required)
require_once __DIR__ . '/../config/bootstrap.php';

$token = trim($_GET['token'] ?? '');
if (!$token) { die('Invalid link'); }

$stmt = $pdo->prepare("SELECT ol.*, u.full_name AS sender_name FROM offer_letters ol LEFT JOIN users u ON ol.created_by = u.id WHERE ol.public_token = ?");
$stmt->execute([$token]);
$offer = $stmt->fetch();
if (!$offer) { die('Offer not found or expired'); }

// Track view
try {
    $pdo->prepare("UPDATE offer_letters SET viewed_at = COALESCE(viewed_at, NOW()) WHERE id = ?")->execute([$offer['id']]);
} catch (Exception $e) {}

// Handle accept/decline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'respond') {
    $response = $_POST['response'] ?? '';
    $name = trim($_POST['name'] ?? '');
    if (in_array($response, ['accepted', 'declined'])) {
        try {
            $pdo->prepare("UPDATE offer_letters SET status = ?, responded_at = NOW(), accepted_name = ? WHERE id = ?")
                ->execute([$response, $name ?: null, $offer['id']]);
            flash_success('Response submitted: ' . ucfirst($response));
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        } catch (Exception $e) {}
    }
}

// Render same letter HTML as offer-view.php but public
// ... (copy letter HTML from offer-view.php)
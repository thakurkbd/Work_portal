<?php
require_once __DIR__ . '/../config/database.php';

$slug = trim($_GET['slug'] ?? 'about');
$stmt = $pdo->prepare("SELECT * FROM system_pages WHERE slug = ? AND is_published = 1");
$stmt->execute([$slug]);
$page = $stmt->fetch();
if (!$page) { header('Location: index.php'); exit; }

$pageTitle = $page['title'];
$activePage = '';
include __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding: 60px 0 40px;">
    <div class="container">
        <h1 class="hero-title" style="font-size: 42px;"><?= e($page['title']) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <div style="max-width: 900px; margin: 0 auto; background: #fff; padding: 48px; border-radius: 20px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); font-size: 15px; line-height: 1.8; color: #334155;">
            <?= $page['content'] ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['cat'] ?? '');

$where = ["is_published = 1"];
$params = [];

if ($search) {
    $where[] = "(title LIKE ? OR content LIKE ? OR tags LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
if ($category) {
    $where[] = "category = ?";
    $params[] = $category;
}

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT kb.*, u.full_name AS author_name
    FROM knowledge_base kb
    LEFT JOIN users u ON kb.created_by = u.id
    WHERE $whereClause
    ORDER BY kb.is_featured DESC, kb.views DESC, kb.id DESC
");
$stmt->execute($params);
$articles = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM knowledge_base WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Knowledge Base</h1>
            <p>Company policies, SOPs and documentation</p>
        </div>
        <?php if (can('knowledgebase.manage')): ?>
            <a href="knowledge-add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> New Article
            </a>
        <?php endif; ?>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="q" class="form-control" 
                           placeholder="Search articles..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-4">
                    <select name="cat" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option <?= $category==$c?'selected':'' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($articles)): ?>
        <div class="card"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-journal-text" style="font-size:48px;opacity:0.3;display:block;margin-bottom:12px;"></i>
            <h5>No articles found</h5>
        </div></div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($articles as $a): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex gap-2 mb-2">
                                <?php if ($a['category']): ?>
                                    <span class="badge-soft badge-blue"><?= e($a['category']) ?></span>
                                <?php endif; ?>
                                <?php if ($a['is_featured']): ?>
                                    <span class="badge-soft badge-amber">⭐ Featured</span>
                                <?php endif; ?>
                            </div>
                            <h5 class="mb-2">
                                <a href="knowledge-view.php?slug=<?= e($a['slug']) ?>" class="text-decoration-none text-dark">
                                    <?= e($a['title']) ?>
                                </a>
                            </h5>
                            <p class="text-muted small mb-3">
                                <?= e(substr(strip_tags($a['content']), 0, 120)) ?>...
                            </p>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-eye"></i> <?= $a['views'] ?> views</small>
                            <a href="knowledge-view.php?slug=<?= e($a['slug']) ?>" class="btn btn-sm btn-light">
                                Read <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
/**
 * Admin — Manage Testimonials (FINAL)
 * CRUD + filters + bulk actions + approve/reject + feature
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-SETUP: testimonials table + columns
// ============================================================
function tm_ensure_table($pdo) {
    // Create table
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `testimonials` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(120) NOT NULL,
                `designation` VARCHAR(150) NULL,
                `company` VARCHAR(150) NULL,
                `email` VARCHAR(150) NULL,
                `avatar_url` VARCHAR(255) NULL,
                `message` TEXT NOT NULL,
                `rating` TINYINT(1) DEFAULT 5,
                `category` VARCHAR(60) NULL,
                `is_featured` TINYINT(1) DEFAULT 0,
                `is_published` TINYINT(1) DEFAULT 1,
                `sort_order` INT DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {}

    // Ensure columns exist for existing tables
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM testimonials")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);

        $required = [
            'designation'  => "ALTER TABLE testimonials ADD COLUMN `designation` VARCHAR(150) NULL",
            'company'      => "ALTER TABLE testimonials ADD COLUMN `company` VARCHAR(150) NULL",
            'email'        => "ALTER TABLE testimonials ADD COLUMN `email` VARCHAR(150) NULL",
            'avatar_url'   => "ALTER TABLE testimonials ADD COLUMN `avatar_url` VARCHAR(255) NULL",
            'category'     => "ALTER TABLE testimonials ADD COLUMN `category` VARCHAR(60) NULL",
            'is_featured'  => "ALTER TABLE testimonials ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0",
            'is_published' => "ALTER TABLE testimonials ADD COLUMN `is_published` TINYINT(1) DEFAULT 1",
            'sort_order'   => "ALTER TABLE testimonials ADD COLUMN `sort_order` INT DEFAULT 0",
            'updated_at'   => "ALTER TABLE testimonials ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
tm_ensure_table($pdo);

$success = '';
$error = '';
$editTesti = null;

// ============================================================
// HANDLERS
// ============================================================

// ---------- SAVE (create / update) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'name'         => trim($_POST['name'] ?? ''),
        'designation'  => trim($_POST['designation'] ?? ''),
        'company'      => trim($_POST['company'] ?? ''),
        'email'        => trim($_POST['email'] ?? ''),
        'avatar_url'   => trim($_POST['avatar_url'] ?? ''),
        'message'      => trim($_POST['message'] ?? ''),
        'rating'       => max(1, min(5, (int)($_POST['rating'] ?? 5))),
        'category'     => trim($_POST['category'] ?? ''),
        'is_featured'  => !empty($_POST['is_featured']) ? 1 : 0,
        'is_published' => !empty($_POST['is_published']) ? 1 : 0,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
    ];

    if ($data['name'] === '' || $data['message'] === '') {
        $error = 'Name and message are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE testimonials SET name=?, designation=?, company=?, email=?, avatar_url=?,
                        message=?, rating=?, category=?, is_featured=?, is_published=?, sort_order=?
                    WHERE id=?
                ")->execute([
                    $data['name'], $data['designation'], $data['company'], $data['email'], $data['avatar_url'],
                    $data['message'], $data['rating'], $data['category'], $data['is_featured'], $data['is_published'],
                    $data['sort_order'], $id
                ]);
                $success = 'Testimonial updated';
            } else {
                $pdo->prepare("
                    INSERT INTO testimonials (name, designation, company, email, avatar_url, message, rating, category, is_featured, is_published, sort_order)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)
                ")->execute([
                    $data['name'], $data['designation'], $data['company'], $data['email'], $data['avatar_url'],
                    $data['message'], $data['rating'], $data['category'], $data['is_featured'], $data['is_published'],
                    $data['sort_order']
                ]);
                $success = 'Testimonial added';
            }
        } catch (Exception $e) {
            $error = 'Save failed: ' . $e->getMessage();
        }
    }
}

// ---------- DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM testimonials WHERE id = ?")->execute([$id]);
        $success = 'Testimonial deleted';
    } catch (Exception $e) {
        $error = 'Delete failed: ' . $e->getMessage();
    }
}

// ---------- TOGGLE PUBLISHED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_published') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_published FROM testimonials WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE testimonials SET is_published = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Unpublished' : 'Published';
    } catch (Exception $e) { $error = 'Failed'; }
}

// ---------- TOGGLE FEATURED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_featured') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_featured FROM testimonials WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE testimonials SET is_featured = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Unfeatured' : 'Featured';
    } catch (Exception $e) { $error = 'Failed'; }
}

// ---------- BULK ACTIONS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
    $bulk = $_POST['bulk_action'] ?? '';
    if (!empty($ids) && $bulk) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            if ($bulk === 'publish')   { $pdo->prepare("UPDATE testimonials SET is_published=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' published'; }
            if ($bulk === 'unpublish') { $pdo->prepare("UPDATE testimonials SET is_published=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' unpublished'; }
            if ($bulk === 'feature')   { $pdo->prepare("UPDATE testimonials SET is_featured=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' featured'; }
            if ($bulk === 'unfeature') { $pdo->prepare("UPDATE testimonials SET is_featured=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' unfeatured'; }
            if ($bulk === 'delete')    { $pdo->prepare("DELETE FROM testimonials WHERE id IN ($ph)")->execute($ids); $success = count($ids).' deleted'; }
        } catch (Exception $e) { $error = 'Bulk failed'; }
    }
}

// ============================================================
// FETCH
// ============================================================
$search   = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? '';
$catFilter = trim($_GET['cat'] ?? '');
$featuredFilter = $_GET['featured'] ?? '';
$sortBy   = $_GET['sort'] ?? 'newest';

$where = ["1=1"];
$params = [];
if ($search !== '') {
    $where[] = "(name LIKE ? OR company LIKE ? OR message LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
if ($status === 'published') $where[] = "is_published = 1";
if ($status === 'unpublished') $where[] = "is_published = 0";
if ($catFilter !== '') { $where[] = "category = ?"; $params[] = $catFilter; }
if ($featuredFilter === '1') $where[] = "is_featured = 1";

$orderBy = 'id DESC';
switch ($sortBy) {
    case 'oldest': $orderBy = 'id ASC'; break;
    case 'name':   $orderBy = 'name ASC'; break;
    case 'rating': $orderBy = 'rating DESC'; break;
    case 'sort':   $orderBy = 'sort_order ASC, id DESC'; break;
}

$testimonials = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM testimonials
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy
    ");
    $stmt->execute($params);
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $error = 'Fetch failed: ' . $e->getMessage(); }

$categories = [];
try {
    $categories = $pdo->query("SELECT DISTINCT category FROM testimonials WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

$stats = ['total'=>0, 'published'=>0, 'featured'=>0, 'avg'=>0];
try {
    $stats['total']     = (int)$pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn();
    $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_published=1")->fetchColumn();
    $stats['featured']  = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_featured=1")->fetchColumn();
    $stats['avg']       = round((float)$pdo->query("SELECT COALESCE(AVG(rating),0) FROM testimonials WHERE is_published=1")->fetchColumn(), 1);
} catch (Exception $e) {}

// Edit mode
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editTesti = $stmt->fetch(PDO::FETCH_ASSOC);
}

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/testimonials.css">

<div class="tm-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="tm-hero">
        <div class="tm-hero-inner">
            <div>
                <h1>💬 Manage Testimonials</h1>
                <p>Add, edit and manage client & team testimonials</p>
            </div>
            <div class="tm-hero-actions">
                <a href="/work-portal/public/testimonials.php" target="_blank" class="tm-hero-btn">
                    <i class="bi bi-eye"></i> View Public
                </a>
                <a href="?edit=new#editor" class="tm-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Add Testimonial
                </a>
            </div>
        </div>
    </div>

    <div class="tm-stats">
        <div class="tm-stat">
            <div class="tm-stat-icon" style="--tm-bg: #eff6ff; --tm-color: #2563EB;"><i class="bi bi-chat-quote-fill"></i></div>
            <div><div class="tm-stat-value"><?= $stats['total'] ?></div><div class="tm-stat-label">Total</div></div>
        </div>
        <div class="tm-stat">
            <div class="tm-stat-icon" style="--tm-bg: #d1fae5; --tm-color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="tm-stat-value"><?= $stats['published'] ?></div><div class="tm-stat-label">Published</div></div>
        </div>
        <div class="tm-stat">
            <div class="tm-stat-icon" style="--tm-bg: #fef3c7; --tm-color: #d97706;"><i class="bi bi-star-fill"></i></div>
            <div><div class="tm-stat-value"><?= $stats['featured'] ?></div><div class="tm-stat-label">Featured</div></div>
        </div>
        <div class="tm-stat">
            <div class="tm-stat-icon" style="--tm-bg: #fce7f3; --tm-color: #db2777;"><i class="bi bi-star-half"></i></div>
            <div><div class="tm-stat-value"><?= $stats['avg'] ?></div><div class="tm-stat-label">Avg Rating</div></div>
        </div>
    </div>

    <div class="tm-layout" id="editor">

        <!-- ============ EDITOR ============ -->
        <div class="tm-card" style="position: sticky; top: 80px;">
            <div class="tm-card-head">
                <h5 class="tm-card-title">
                    <i class="bi <?= $editTesti ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editTesti ? 'Edit Testimonial' : 'Add Testimonial' ?>
                </h5>
                <?php if ($editTesti): ?>
                    <a href="testimonials.php" class="tm-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editTesti['id'] ?? 0) ?>">

                <div class="tm-fg">
                    <label>Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($editTesti['name'] ?? '') ?>" placeholder="e.g. Rahul Sharma">
                </div>

                <div class="tm-grid-2">
                    <div class="tm-fg">
                        <label>Designation</label>
                        <input type="text" name="designation" value="<?= htmlspecialchars($editTesti['designation'] ?? '') ?>" placeholder="e.g. CEO">
                    </div>
                    <div class="tm-fg">
                        <label>Company</label>
                        <input type="text" name="company" value="<?= htmlspecialchars($editTesti['company'] ?? '') ?>" placeholder="e.g. Acme Inc">
                    </div>
                </div>

                <div class="tm-grid-2">
                    <div class="tm-fg">
                        <label>Email (optional)</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($editTesti['email'] ?? '') ?>">
                    </div>
                    <div class="tm-fg">
                        <label>Category</label>
                        <input type="text" name="category" value="<?= htmlspecialchars($editTesti['category'] ?? '') ?>" placeholder="e.g. Client, Employee" list="cat-list">
                        <datalist id="cat-list">
                            <?php foreach ($categories as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="tm-fg">
                    <label>Avatar URL</label>
                    <input type="text" name="avatar_url" value="<?= htmlspecialchars($editTesti['avatar_url'] ?? '') ?>" placeholder="https://... (or leave blank for initial)">
                </div>

                <div class="tm-fg">
                    <label>Message *</label>
                    <textarea name="message" required placeholder="Write the testimonial..."><?= htmlspecialchars($editTesti['message'] ?? '') ?></textarea>
                </div>

                <div class="tm-fg">
                    <label>Rating</label>
                    <?php $curRating = (int)($editTesti['rating'] ?? 5); ?>
                    <div class="tm-rating-picker">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label>
                                <input type="radio" name="rating" value="<?= $i ?>" <?= $curRating === $i ? 'checked' : '' ?>>
                                <i class="bi bi-star-fill"></i>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="tm-grid-2">
                    <div class="tm-fg">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" value="<?= (int)($editTesti['sort_order'] ?? 0) ?>">
                    </div>
                </div>

                <label class="tm-toggle">
                    <input type="checkbox" name="is_published" value="1" <?= ($editTesti['is_published'] ?? 1) ? 'checked' : '' ?>>
                    <span class="tm-toggle-track"></span>
                    <span class="tm-toggle-label">Publish on site</span>
                </label>

                <label class="tm-toggle">
                    <input type="checkbox" name="is_featured" value="1" <?= ($editTesti['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    <span class="tm-toggle-track"></span>
                    <span class="tm-toggle-label">Featured (highlight)</span>
                </label>

                <button type="submit" class="tm-btn primary" style="width: 100%; justify-content: center; margin-top: 8px; padding: 13px;">
                    <i class="bi bi-check-lg"></i> <?= $editTesti ? 'Update' : 'Add Testimonial' ?>
                </button>
            </form>
        </div>

        <!-- ============ LIST ============ -->
        <div>
            <form method="GET" class="tm-toolbar">
                <div class="tm-toolbar-left">
                    <div class="tm-search">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" placeholder="Search testimonials..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <select name="status" class="tm-filter-select" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="published" <?= $status==='published'?'selected':'' ?>>Published</option>
                        <option value="unpublished" <?= $status==='unpublished'?'selected':'' ?>>Unpublished</option>
                    </select>
                    <select name="cat" class="tm-filter-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $catFilter===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="featured" class="tm-filter-select" onchange="this.form.submit()">
                        <option value="">All</option>
                        <option value="1" <?= $featuredFilter==='1'?'selected':'' ?>>Featured Only</option>
                    </select>
                    <select name="sort" class="tm-filter-select" onchange="this.form.submit()">
                        <option value="newest" <?= $sortBy==='newest'?'selected':'' ?>>Newest</option>
                        <option value="oldest" <?= $sortBy==='oldest'?'selected':'' ?>>Oldest</option>
                        <option value="name"   <?= $sortBy==='name'?'selected':'' ?>>Name A-Z</option>
                        <option value="rating" <?= $sortBy==='rating'?'selected':'' ?>>Top Rated</option>
                        <option value="sort"   <?= $sortBy==='sort'?'selected':'' ?>>Custom Order</option>
                    </select>
                    <button type="submit" class="tm-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
                    <?php if ($search || $status || $catFilter || $featuredFilter || $sortBy !== 'newest'): ?>
                        <a href="testimonials.php" class="tm-btn"><i class="bi bi-x-circle"></i> Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="tm-bulk-bar" id="bulkBar">
                <span class="tm-bulk-count" id="bulkCount">0 selected</span>
                <button type="button" class="tm-btn sm success" onclick="bulkAction('publish')"><i class="bi bi-check-circle"></i> Publish</button>
                <button type="button" class="tm-btn sm" onclick="bulkAction('unpublish')"><i class="bi bi-x-circle"></i> Unpublish</button>
                <button type="button" class="tm-btn sm" onclick="bulkAction('feature')"><i class="bi bi-star"></i> Feature</button>
                <button type="button" class="tm-btn sm" onclick="bulkAction('unfeature')"><i class="bi bi-star-half"></i> Unfeature</button>
                <button type="button" class="tm-btn sm danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
                <button type="button" class="tm-btn sm" onclick="clearSelection()" style="margin-left: auto;">Cancel</button>
            </div>

            <div class="tm-table-card">
                <?php if (empty($testimonials)): ?>
                    <div class="tm-empty">
                        <i class="bi bi-chat-quote"></i>
                        <h3>No testimonials yet</h3>
                        <p>Add your first testimonial from the form on the left</p>
                    </div>
                <?php else: ?>
                    <form method="POST" id="bulkForm">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="bulk_action">
                        <input type="hidden" name="bulk_action" id="bulkActionInput">
                        <input type="hidden" name="ids" id="bulkIds">

                        <table class="tm-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="tm-checkbox" id="selectAll" onchange="toggleAll(this)">
                                    </th>
                                    <th>Author</th>
                                    <th class="tm-msg-col">Message</th>
                                    <th>Rating</th>
                                    <th>Status</th>
                                    <th style="width: 180px; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($testimonials as $t): ?>
                                <tr data-id="<?= (int)$t['id'] ?>">
                                    <td><input type="checkbox" class="tm-checkbox row-check" value="<?= (int)$t['id'] ?>" onchange="updateSelection()"></td>
                                    <td>
                                        <div class="tm-author-cell">
                                            <div class="tm-avatar">
                                                <?php if (!empty($t['avatar_url'])): ?>
                                                    <img src="<?= htmlspecialchars($t['avatar_url']) ?>" alt="">
                                                <?php else: ?>
                                                    <?= strtoupper(substr($t['name'], 0, 1)) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="tm-author-name">
                                                    <?= htmlspecialchars($t['name']) ?>
                                                    <?php if (!empty($t['is_featured'])): ?>
                                                        <span class="tm-badge featured"><i class="bi bi-star-fill"></i></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="tm-author-role">
                                                    <?= htmlspecialchars($t['designation'] ?? '') ?>
                                                    <?= !empty($t['company']) ? ' • ' . htmlspecialchars($t['company']) : '' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="tm-msg-col">
                                        <div class="tm-message-preview"><?= htmlspecialchars($t['message']) ?></div>
                                    </td>
                                    <td>
                                        <div class="tm-stars-inline">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="bi bi-star<?= $i <= $t['rating'] ? '-fill' : '' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="tm-badge <?= $t['is_published'] ? 'published' : 'unpublished' ?>">
                                            <?= $t['is_published'] ? 'Published' : 'Draft' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="tm-actions">
                                            <a href="?edit=<?= (int)$t['id'] ?>#editor" class="tm-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <button type="button" class="tm-btn sm icon-only" title="Toggle Featured" onclick="doAction('toggle_featured', <?= (int)$t['id'] ?>)"><i class="bi bi-star<?= $t['is_featured'] ? '-fill' : '' ?>"></i></button>
                                            <button type="button" class="tm-btn sm icon-only" title="Toggle Publish" onclick="doAction('toggle_published', <?= (int)$t['id'] ?>)"><i class="bi bi-toggle-<?= $t['is_published'] ? 'on' : 'off' ?>"></i></button>
                                            <button type="button" class="tm-btn sm icon-only danger" title="Delete" onclick="confirmDelete(<?= (int)$t['id'] ?>, '<?= htmlspecialchars(addslashes($t['name'])) ?>')"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- DELETE MODAL -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); z-index:9500; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:20px; max-width:440px; width:100%; padding:28px; box-shadow:0 30px 60px rgba(15,23,42,0.3);">
        <div style="width:62px; height:62px; border-radius:18px; background:linear-gradient(135deg,#fee2e2,#fecaca); color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:28px; margin:0 auto 16px;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <h3 style="font-size:20px; font-weight:900; text-align:center; color:#0f172a; margin:0 0 8px;">Delete Testimonial?</h3>
        <p id="deleteMsg" style="text-align:center; font-size:14px; color:#64748b; margin:0 0 24px; line-height:1.5;"></p>
        <div style="display:flex; gap:10px;">
            <button type="button" class="tm-btn" onclick="closeDeleteModal()" style="flex:1; justify-content:center; padding:12px;">Cancel</button>
            <button type="button" class="tm-btn danger" onclick="executeDelete()" style="flex:1; justify-content:center; padding:12px;"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<script src="/work-portal/assets/js/admin-pages/testimonials.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
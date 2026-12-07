<?php
/**
 * Admin — Manage Blog Posts (FINAL)
 * Full CRUD + filters + search + duplicate + toggle status/featured + bulk
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE: blog_posts columns
// ============================================================
function mb_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM blog_posts")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        $required = [
            'is_featured'  => "ALTER TABLE blog_posts ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0",
            'views_count'  => "ALTER TABLE blog_posts ADD COLUMN `views_count` INT DEFAULT 0",
            'read_time'    => "ALTER TABLE blog_posts ADD COLUMN `read_time` INT DEFAULT 5",
            'tags'         => "ALTER TABLE blog_posts ADD COLUMN `tags` TEXT NULL",
            'meta_title'   => "ALTER TABLE blog_posts ADD COLUMN `meta_title` VARCHAR(255) NULL",
            'meta_description' => "ALTER TABLE blog_posts ADD COLUMN `meta_description` TEXT NULL",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
mb_ensure_columns($pdo);

$success = '';
$error = '';

// ============================================================
// HANDLERS
// ============================================================
// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_post') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        try { $pdo->prepare("UPDATE blog_posts SET deleted_at = NOW() WHERE id = ?")->execute([$id]); }
        catch (Exception $e) { $pdo->prepare("DELETE FROM blog_posts WHERE id = ?")->execute([$id]); }
        $success = 'Post deleted successfully';
    } catch (Exception $e) {
        $error = 'Delete failed: ' . $e->getMessage();
    }
}

// Toggle status (published <-> draft)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT status FROM blog_posts WHERE id = ?");
        $stmt->execute([$id]);
        $cur = $stmt->fetchColumn();
        $new = $cur === 'published' ? 'draft' : 'published';
        $extra = $new === 'published' ? ", published_at = COALESCE(published_at, NOW())" : "";
        $pdo->prepare("UPDATE blog_posts SET status = ? $extra WHERE id = ?")->execute([$new, $id]);
        $success = "Post marked as " . ucfirst($new);
    } catch (Exception $e) {
        $error = 'Failed: ' . $e->getMessage();
    }
}

// Toggle featured
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_featured') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT is_featured FROM blog_posts WHERE id = ?");
        $stmt->execute([$id]);
        $cur = (int)$stmt->fetchColumn();
        $pdo->prepare("UPDATE blog_posts SET is_featured = ? WHERE id = ?")->execute([$cur ? 0 : 1, $id]);
        $success = $cur ? 'Removed from featured' : 'Marked as featured';
    } catch (Exception $e) {
        $error = 'Failed: ' . $e->getMessage();
    }
}

// Duplicate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate_post') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
        $stmt->execute([$id]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($post) {
            unset($post['id']);
            $post['title'] = $post['title'] . ' (Copy)';
            $post['slug']  = $post['slug'] . '-copy-' . time();
            $post['status'] = 'draft';
            $post['is_featured'] = 0;
            $post['views_count'] = 0;
            if (isset($post['created_at'])) $post['created_at'] = date('Y-m-d H:i:s');
            if (isset($post['updated_at'])) $post['updated_at'] = date('Y-m-d H:i:s');
            $cols = array_keys($post);
            $ph = implode(',', array_fill(0, count($cols), '?'));
            $sql = "INSERT INTO blog_posts (" . implode(',', $cols) . ") VALUES ($ph)";
            $pdo->prepare($sql)->execute(array_values($post));
            $success = 'Post duplicated successfully';
        }
    } catch (Exception $e) {
        $error = 'Duplicate failed: ' . $e->getMessage();
    }
}

// Bulk action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
    $bulkAction = $_POST['bulk_action'] ?? '';
    if (!empty($ids) && $bulkAction) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            if ($bulkAction === 'publish') {
                $pdo->prepare("UPDATE blog_posts SET status='published', published_at = COALESCE(published_at, NOW()) WHERE id IN ($ph)")->execute($ids);
                $success = count($ids) . ' post(s) published';
            }
            if ($bulkAction === 'draft') {
                $pdo->prepare("UPDATE blog_posts SET status='draft' WHERE id IN ($ph)")->execute($ids);
                $success = count($ids) . ' post(s) moved to draft';
            }
            if ($bulkAction === 'feature') {
                $pdo->prepare("UPDATE blog_posts SET is_featured=1 WHERE id IN ($ph)")->execute($ids);
                $success = count($ids) . ' post(s) featured';
            }
            if ($bulkAction === 'unfeature') {
                $pdo->prepare("UPDATE blog_posts SET is_featured=0 WHERE id IN ($ph)")->execute($ids);
                $success = count($ids) . ' post(s) unfeatured';
            }
            if ($bulkAction === 'delete') {
                try { $pdo->prepare("UPDATE blog_posts SET deleted_at=NOW() WHERE id IN ($ph)")->execute($ids); }
                catch (Exception $e) { $pdo->prepare("DELETE FROM blog_posts WHERE id IN ($ph)")->execute($ids); }
                $success = count($ids) . ' post(s) deleted';
            }
        } catch (Exception $e) {
            $error = 'Bulk action failed: ' . $e->getMessage();
        }
    }
}

// ============================================================
// FETCH FILTERS
// ============================================================
$search   = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? '';
$catFilter = trim($_GET['cat'] ?? '');
$featuredFilter = $_GET['featured'] ?? '';
$sortBy   = $_GET['sort'] ?? 'newest';

$where  = ["b.deleted_at IS NULL"];
$params = [];

if ($search !== '') {
    $where[] = "(b.title LIKE ? OR b.slug LIKE ? OR b.excerpt LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
}
if ($status !== '') { $where[] = "b.status = ?"; $params[] = $status; }
if ($catFilter !== '') { $where[] = "b.category = ?"; $params[] = $catFilter; }
if ($featuredFilter === '1') { $where[] = "b.is_featured = 1"; }

$orderBy = 'b.published_at DESC, b.id DESC';
switch ($sortBy) {
    case 'oldest': $orderBy = 'b.published_at ASC, b.id ASC'; break;
    case 'title':  $orderBy = 'b.title ASC'; break;
    case 'views':  $orderBy = 'b.views_count DESC'; break;
    case 'updated': $orderBy = 'b.updated_at DESC'; break;
}

$posts = [];
try {
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS author_name
        FROM blog_posts b
        LEFT JOIN users u ON b.author_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy
    ");
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Fetch failed: ' . $e->getMessage();
}

// Categories
$categories = [];
try {
    $categories = $pdo->query("
        SELECT DISTINCT category FROM blog_posts
        WHERE category IS NOT NULL AND category != '' AND deleted_at IS NULL
        ORDER BY category
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

// Stats
$stats = ['total'=>0, 'published'=>0, 'draft'=>0, 'featured'=>0, 'views'=>0, 'comments'=>0];
try {
    $stats['total']     = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE deleted_at IS NULL")->fetchColumn();
    $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status='published' AND deleted_at IS NULL")->fetchColumn();
    $stats['draft']     = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status='draft' AND deleted_at IS NULL")->fetchColumn();
    $stats['featured']  = (int)$pdo->query("SELECT COUNT(*) FROM blog_posts WHERE is_featured=1 AND deleted_at IS NULL")->fetchColumn();
    $stats['views']     = (int)$pdo->query("SELECT COALESCE(SUM(views_count),0) FROM blog_posts WHERE deleted_at IS NULL")->fetchColumn();
    try { $stats['comments'] = (int)$pdo->query("SELECT COUNT(*) FROM blog_comments")->fetchColumn(); } catch (Exception $e) {}
} catch (Exception $e) {}

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-blog.css">

<div class="mb-page">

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

    <!-- HERO -->
    <div class="mb-hero">
        <div class="mb-hero-inner">
            <div>
                <h1>📝 Manage Blog Posts</h1>
                <p>Create, edit and manage blog articles — everything in one place</p>
            </div>
            <div class="mb-hero-actions">
                <a href="/work-portal/public/blog.php" target="_blank" class="mb-hero-btn">
                    <i class="bi bi-eye"></i> View Public
                </a>
                <a href="blog-add.php" class="mb-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> New Post
                </a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="mb-stats">
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #eff6ff; --mb-color: #2563EB;"><i class="bi bi-journal-richtext"></i></div>
            <div>
                <div class="mb-stat-value"><?= $stats['total'] ?></div>
                <div class="mb-stat-label">Total Posts</div>
            </div>
        </div>
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #d1fae5; --mb-color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
            <div>
                <div class="mb-stat-value"><?= $stats['published'] ?></div>
                <div class="mb-stat-label">Published</div>
            </div>
        </div>
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #f1f5f9; --mb-color: #64748b;"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div>
                <div class="mb-stat-value"><?= $stats['draft'] ?></div>
                <div class="mb-stat-label">Drafts</div>
            </div>
        </div>
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #fef3c7; --mb-color: #d97706;"><i class="bi bi-star-fill"></i></div>
            <div>
                <div class="mb-stat-value"><?= $stats['featured'] ?></div>
                <div class="mb-stat-label">Featured</div>
            </div>
        </div>
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #e0f2fe; --mb-color: #0284c7;"><i class="bi bi-eye-fill"></i></div>
            <div>
                <div class="mb-stat-value"><?= number_format($stats['views']) ?></div>
                <div class="mb-stat-label">Total Views</div>
            </div>
        </div>
        <?php if ($stats['comments'] > 0): ?>
        <div class="mb-stat">
            <div class="mb-stat-icon" style="--mb-bg: #ede9fe; --mb-color: #7c3aed;"><i class="bi bi-chat-dots-fill"></i></div>
            <div>
                <div class="mb-stat-value"><?= number_format($stats['comments']) ?></div>
                <div class="mb-stat-label">Comments</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="mb-toolbar">
        <div class="mb-toolbar-left">
            <div class="mb-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search posts..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <select name="status" class="mb-filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="published" <?= $status==='published'?'selected':'' ?>>Published</option>
                <option value="draft"     <?= $status==='draft'?'selected':'' ?>>Draft</option>
            </select>

            <select name="cat" class="mb-filter-select" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $catFilter===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="featured" class="mb-filter-select" onchange="this.form.submit()">
                <option value="">All Posts</option>
                <option value="1" <?= $featuredFilter==='1'?'selected':'' ?>>Featured Only</option>
            </select>

            <select name="sort" class="mb-filter-select" onchange="this.form.submit()">
                <option value="newest"  <?= $sortBy==='newest'?'selected':'' ?>>Newest First</option>
                <option value="oldest"  <?= $sortBy==='oldest'?'selected':'' ?>>Oldest First</option>
                <option value="title"   <?= $sortBy==='title'?'selected':'' ?>>Title A-Z</option>
                <option value="views"   <?= $sortBy==='views'?'selected':'' ?>>Most Viewed</option>
                <option value="updated" <?= $sortBy==='updated'?'selected':'' ?>>Recently Updated</option>
            </select>
        </div>

        <div class="mb-toolbar-right" style="flex: 0 0 auto;">
            <button type="submit" class="mb-btn primary">
                <i class="bi bi-funnel-fill"></i> Apply
            </button>
            <?php if ($search || $status || $catFilter || $featuredFilter || $sortBy !== 'newest'): ?>
                <a href="manage-blog.php" class="mb-btn">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- BULK BAR -->
    <div class="mb-bulk-bar" id="bulkBar">
        <span class="mb-bulk-count" id="bulkCount">0 selected</span>
        <button type="button" class="mb-btn sm success" onclick="bulkAction('publish')"><i class="bi bi-send-check"></i> Publish</button>
        <button type="button" class="mb-btn sm" onclick="bulkAction('draft')"><i class="bi bi-file-earmark-text"></i> Draft</button>
        <button type="button" class="mb-btn sm" onclick="bulkAction('feature')"><i class="bi bi-star"></i> Feature</button>
        <button type="button" class="mb-btn sm" onclick="bulkAction('unfeature')"><i class="bi bi-star-half"></i> Unfeature</button>
        <button type="button" class="mb-btn sm danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
        <button type="button" class="mb-btn sm" onclick="clearSelection()" style="margin-left: auto;">Cancel</button>
    </div>

    <!-- TABLE -->
    <div class="mb-table-card">
        <?php if (empty($posts)): ?>
            <div class="mb-empty">
                <i class="bi bi-journal-text"></i>
                <h3>No blog posts found</h3>
                <p><?= ($search || $status || $catFilter || $featuredFilter) ? 'Try adjusting filters' : 'Write your first blog post to get started' ?></p>
                <a href="blog-add.php" class="mb-btn primary" style="margin-top: 16px;">
                    <i class="bi bi-plus-lg"></i> New Post
                </a>
            </div>
        <?php else: ?>
            <form method="POST" id="bulkForm">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="bulk_action">
                <input type="hidden" name="bulk_action" id="bulkActionInput">
                <input type="hidden" name="ids" id="bulkIds">

                <table class="mb-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;">
                                <input type="checkbox" class="mb-checkbox" id="selectAll" onchange="toggleAll(this)">
                            </th>
                            <th>Post</th>
                            <th class="mb-meta-col">Details</th>
                            <th class="mb-stats-col">Stats</th>
                            <th>Status</th>
                            <th style="width: 200px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($posts as $p):
                        $pubDate = !empty($p['published_at']) ? date('d M Y', strtotime($p['published_at'])) : '—';
                        $excerpt = mb_substr(strip_tags($p['excerpt'] ?? $p['content'] ?? ''), 0, 70);
                    ?>
                        <tr data-id="<?= (int)$p['id'] ?>">
                            <td>
                                <input type="checkbox" class="mb-checkbox row-check" value="<?= (int)$p['id'] ?>" onchange="updateSelection()">
                            </td>
                            <td>
                                <div class="mb-post-cell">
                                    <div class="mb-post-thumb">
                                        <?php if (!empty($p['featured_image'])): ?>
                                            <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="">
                                        <?php else: ?>
                                            <i class="bi bi-journal-richtext"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-post-info">
                                        <div class="mb-post-title">
                                            <a href="blog-edit.php?id=<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['title']) ?></a>
                                            <?php if (!empty($p['is_featured'])): ?>
                                                <span class="mb-badge featured"><i class="bi bi-star-fill"></i></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mb-post-meta">
                                            <?php if (!empty($p['category'])): ?>
                                                <span><i class="bi bi-tag-fill"></i> <?= htmlspecialchars($p['category']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($p['author_name'])): ?>
                                                <span><i class="bi bi-person-circle"></i> <?= htmlspecialchars($p['author_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="mb-meta-col">
                                <div style="font-size: 12px; color: #94a3b8; line-height: 1.5;">
                                    <div><i class="bi bi-calendar3"></i> <?= $pubDate ?></div>
                                    <?php if (isset($p['read_time']) && $p['read_time']): ?>
                                        <div style="margin-top: 3px;"><i class="bi bi-clock"></i> <?= (int)$p['read_time'] ?> min read</div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="mb-stats-col">
                                <div class="mb-mini-stats">
                                    <div class="mb-mini-stat">
                                        <div class="mb-mini-stat-value"><?= number_format((int)($p['views_count'] ?? 0)) ?></div>
                                        <div class="mb-mini-stat-label">Views</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php $statusClass = $p['status'] === 'published' ? 'published' : 'draft'; ?>
                                <span class="mb-badge <?= $statusClass ?>"><?= ucfirst($p['status']) ?></span>
                            </td>
                            <td style="text-align: right;">
                                <div class="mb-actions" style="justify-content: flex-end;">
                                    <a href="/work-portal/public/blog-detail.php?slug=<?= urlencode($p['slug']) ?>" target="_blank"
                                       class="mb-btn sm icon-only" title="Preview">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="blog-edit.php?id=<?= (int)$p['id'] ?>"
                                       class="mb-btn sm icon-only" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button"
                                            class="mb-btn sm icon-only"
                                            title="Toggle Featured"
                                            onclick="doAction('toggle_featured', <?= (int)$p['id'] ?>)">
                                        <i class="bi bi-star<?= !empty($p['is_featured']) ? '-fill' : '' ?>"></i>
                                    </button>
                                    <button type="button"
                                            class="mb-btn sm icon-only"
                                            title="Toggle Status"
                                            onclick="doAction('toggle_status', <?= (int)$p['id'] ?>)">
                                        <i class="bi bi-toggle-<?= $p['status'] === 'published' ? 'on' : 'off' ?>"></i>
                                    </button>
                                    <button type="button"
                                            class="mb-btn sm icon-only"
                                            title="Duplicate"
                                            onclick="doAction('duplicate_post', <?= (int)$p['id'] ?>)">
                                        <i class="bi bi-files"></i>
                                    </button>
                                    <button type="button"
                                            class="mb-btn sm icon-only danger"
                                            title="Delete"
                                            onclick="confirmDelete(<?= (int)$p['id'] ?>, '<?= htmlspecialchars(addslashes($p['title'])) ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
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

<!-- DELETE MODAL -->
<div class="mb-modal-bg" id="deleteModal">
    <div class="mb-modal">
        <div class="mb-modal-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <h3>Delete Post?</h3>
        <p id="deleteMsg">This action cannot be undone.</p>
        <div class="mb-modal-actions">
            <button type="button" class="mb-btn" onclick="closeDeleteModal()">Cancel</button>
            <button type="button" class="mb-btn danger" onclick="executeDelete()">
                <i class="bi bi-trash"></i> Delete
            </button>
        </div>
    </div>
</div>

<!-- HIDDEN ACTION FORM -->
<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<script src="/work-portal/assets/js/admin-pages/manage-blog.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
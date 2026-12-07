<?php
/**
 * Admin — Manage FAQs (FINAL)
 * CRUD + filters + bulk actions + categories
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-SETUP: faqs table + columns
// ============================================================
function faq_ensure_table($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `faqs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `category` VARCHAR(120) DEFAULT 'General',
                `question` VARCHAR(500) NOT NULL,
                `answer` LONGTEXT NOT NULL,
                `icon` VARCHAR(60) DEFAULT 'bi-question-circle-fill',
                `is_published` TINYINT(1) DEFAULT 1,
                `is_featured` TINYINT(1) DEFAULT 0,
                `sort_order` INT DEFAULT 0,
                `views_count` INT DEFAULT 0,
                `helpful_yes` INT DEFAULT 0,
                `helpful_no` INT DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {}

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM faqs")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        $required = [
            'category'     => "ALTER TABLE faqs ADD COLUMN `category` VARCHAR(120) DEFAULT 'General'",
            'icon'         => "ALTER TABLE faqs ADD COLUMN `icon` VARCHAR(60) DEFAULT 'bi-question-circle-fill'",
            'is_published' => "ALTER TABLE faqs ADD COLUMN `is_published` TINYINT(1) DEFAULT 1",
            'is_featured'  => "ALTER TABLE faqs ADD COLUMN `is_featured` TINYINT(1) DEFAULT 0",
            'sort_order'   => "ALTER TABLE faqs ADD COLUMN `sort_order` INT DEFAULT 0",
            'views_count'  => "ALTER TABLE faqs ADD COLUMN `views_count` INT DEFAULT 0",
            'helpful_yes'  => "ALTER TABLE faqs ADD COLUMN `helpful_yes` INT DEFAULT 0",
            'helpful_no'   => "ALTER TABLE faqs ADD COLUMN `helpful_no` INT DEFAULT 0",
            'updated_at'   => "ALTER TABLE faqs ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
faq_ensure_table($pdo);

// Seed defaults if empty
try {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
    if ($count === 0) {
        $defaults = [
            ['General', 'How do I apply for a job?', '<p>You can browse all open positions on our <a href="careers.php">Careers page</a> and click "Apply Now" on any job that interests you. Our team will review your application and get back to you within 5-7 business days.</p>', 'bi-briefcase-fill', 1, 1],
            ['General', 'What is the typical hiring process?', '<p>Our hiring process usually involves:<br>1. Application review<br>2. Initial screening call<br>3. Technical/Functional interview<br>4. Final interview with leadership<br>5. Offer & onboarding</p>', 'bi-diagram-3-fill', 2, 0],
            ['General', 'Can I apply for multiple positions?', '<p>Absolutely! We encourage you to apply to any roles that match your skills and interests. Each application is reviewed independently.</p>', 'bi-check2-circle', 3, 0],
            ['Careers', 'Do you offer remote work options?', '<p>Yes, many of our roles are remote-friendly or offer hybrid flexibility. The specific arrangement is mentioned in each job listing.</p>', 'bi-house-door-fill', 4, 0],
            ['Careers', 'What benefits do you offer?', '<p>We offer comprehensive health insurance, flexible hours, learning stipend, wellness programs, and generous paid time off. Details vary by location.</p>', 'bi-gift-fill', 5, 0],
            ['Careers', 'Do you hire freshers?', '<p>Yes! We have dedicated graduate and internship programs. Check our careers page for entry-level openings.</p>', 'bi-mortarboard-fill', 6, 0],
            ['Application', 'How long does it take to hear back?', '<p>We typically respond within 5-7 business days. If you don\'t hear back, feel free to reach out via our contact form.</p>', 'bi-clock-history', 7, 0],
            ['Application', 'Can I update my application after submitting?', '<p>Yes, you can update your profile anytime by logging into your account and visiting the "My Applications" section.</p>', 'bi-pencil-square', 8, 0],
        ];
        $ins = $pdo->prepare("INSERT INTO faqs (category, question, answer, icon, sort_order, is_featured) VALUES (?,?,?,?,?,?)");
        foreach ($defaults as $d) $ins->execute($d);
    }
} catch (Exception $e) {}

$success = '';
$error = '';
$editFaq = null;

// ============================================================
// HANDLERS
// ============================================================
// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'category'     => trim($_POST['category'] ?? 'General') ?: 'General',
        'question'     => trim($_POST['question'] ?? ''),
        'answer'       => trim($_POST['answer'] ?? ''),
        'icon'         => trim($_POST['icon'] ?? 'bi-question-circle-fill'),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'is_featured'  => isset($_POST['is_featured']) ? 1 : 0,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
    ];
    if ($d['question'] === '' || $d['answer'] === '') {
        $error = 'Question and answer are required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("UPDATE faqs SET category=?, question=?, answer=?, icon=?, is_published=?, is_featured=?, sort_order=? WHERE id=?")
                    ->execute([...array_values($d), $id]);
                $success = 'FAQ updated';
            } else {
                $pdo->prepare("INSERT INTO faqs (category, question, answer, icon, is_published, is_featured, sort_order) VALUES (?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $success = 'FAQ added';
            }
        } catch (Exception $e) { $error = 'Save failed: ' . $e->getMessage(); }
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $pdo->prepare("DELETE FROM faqs WHERE id = ?")->execute([(int)$_POST['id']]);
        $success = 'FAQ deleted';
    } catch (Exception $e) { $error = 'Delete failed'; }
}

// Toggle published
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_published') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $cur = $pdo->prepare("SELECT is_published FROM faqs WHERE id = ?");
        $cur->execute([(int)$_POST['id']]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE faqs SET is_published = ? WHERE id = ?")->execute([$c ? 0 : 1, (int)$_POST['id']]);
        $success = $c ? 'Unpublished' : 'Published';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Toggle featured
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_featured') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $cur = $pdo->prepare("SELECT is_featured FROM faqs WHERE id = ?");
        $cur->execute([(int)$_POST['id']]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE faqs SET is_featured = ? WHERE id = ?")->execute([$c ? 0 : 1, (int)$_POST['id']]);
        $success = $c ? 'Unfeatured' : 'Featured';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Bulk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
    $bulk = $_POST['bulk_action'] ?? '';
    if (!empty($ids) && $bulk) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            if ($bulk === 'publish')   { $pdo->prepare("UPDATE faqs SET is_published=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' published'; }
            if ($bulk === 'unpublish') { $pdo->prepare("UPDATE faqs SET is_published=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' unpublished'; }
            if ($bulk === 'feature')   { $pdo->prepare("UPDATE faqs SET is_featured=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' featured'; }
            if ($bulk === 'unfeature') { $pdo->prepare("UPDATE faqs SET is_featured=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' unfeatured'; }
            if ($bulk === 'delete')    { $pdo->prepare("DELETE FROM faqs WHERE id IN ($ph)")->execute($ids); $success = count($ids).' deleted'; }
        } catch (Exception $e) { $error = 'Bulk failed'; }
    }
}

// ============================================================
// FETCH
// ============================================================
$search     = trim($_GET['q'] ?? '');
$catFilter  = trim($_GET['cat'] ?? '');
$status     = $_GET['status'] ?? '';
$sortBy     = $_GET['sort'] ?? 'order';

$where = ["1=1"];
$params = [];
if ($search !== '') {
    $where[] = "(question LIKE ? OR answer LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s);
}
if ($catFilter !== '') { $where[] = "category = ?"; $params[] = $catFilter; }
if ($status === 'published') $where[] = "is_published = 1";
if ($status === 'draft')     $where[] = "is_published = 0";
if ($status === 'featured')  $where[] = "is_featured = 1";

$orderBy = 'sort_order ASC, id ASC';
switch ($sortBy) {
    case 'newest': $orderBy = 'id DESC'; break;
    case 'oldest': $orderBy = 'id ASC'; break;
    case 'views':  $orderBy = 'views_count DESC'; break;
    case 'question': $orderBy = 'question ASC'; break;
}

$faqs = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy");
    $stmt->execute($params);
    $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $error = 'Fetch failed: ' . $e->getMessage(); }

$categories = [];
try {
    $categories = $pdo->query("SELECT DISTINCT category FROM faqs WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

$stats = ['total'=>0, 'published'=>0, 'draft'=>0, 'featured'=>0, 'categories'=>0];
try {
    $stats['total']      = (int)$pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
    $stats['published']  = (int)$pdo->query("SELECT COUNT(*) FROM faqs WHERE is_published=1")->fetchColumn();
    $stats['draft']      = (int)$pdo->query("SELECT COUNT(*) FROM faqs WHERE is_published=0")->fetchColumn();
    $stats['featured']   = (int)$pdo->query("SELECT COUNT(*) FROM faqs WHERE is_featured=1")->fetchColumn();
    $stats['categories'] = count($categories);
} catch (Exception $e) {}

if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editFaq = $stmt->fetch(PDO::FETCH_ASSOC);
}

$iconOptions = [
    'bi-question-circle-fill','bi-briefcase-fill','bi-diagram-3-fill','bi-check2-circle',
    'bi-house-door-fill','bi-gift-fill','bi-mortarboard-fill','bi-clock-history',
    'bi-pencil-square','bi-shield-check','bi-person-badge-fill','bi-cash-stack',
    'bi-calendar-check-fill','bi-chat-dots-fill','bi-lightbulb-fill','bi-star-fill',
    'bi-patch-question-fill','bi-info-circle-fill','bi-gear-fill','bi-heart-fill',
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-faqs.css">

<div class="fq-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="fq-hero">
        <div class="fq-hero-inner">
            <div>
                <h1>❓ Manage FAQs</h1>
                <p>Create, organize and manage frequently asked questions</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/work-portal/public/faq.php" target="_blank" class="fq-hero-btn">
                    <i class="bi bi-eye"></i> View Public
                </a>
                <a href="faq-settings.php" class="fq-hero-btn">
                    <i class="bi bi-gear-fill"></i> Page Settings
                </a>
                <a href="?edit=new#editor" class="fq-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> Add FAQ
                </a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="fq-stats">
        <div class="fq-stat">
            <div class="fq-stat-icon" style="--fq-bg: #eff6ff; --fq-color: #2563EB;"><i class="bi bi-question-circle-fill"></i></div>
            <div><div class="fq-stat-value"><?= $stats['total'] ?></div><div class="fq-stat-label">Total</div></div>
        </div>
        <div class="fq-stat">
            <div class="fq-stat-icon" style="--fq-bg: #d1fae5; --fq-color: #059669;"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="fq-stat-value"><?= $stats['published'] ?></div><div class="fq-stat-label">Published</div></div>
        </div>
        <div class="fq-stat">
            <div class="fq-stat-icon" style="--fq-bg: #f1f5f9; --fq-color: #64748b;"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div><div class="fq-stat-value"><?= $stats['draft'] ?></div><div class="fq-stat-label">Draft</div></div>
        </div>
        <div class="fq-stat">
            <div class="fq-stat-icon" style="--fq-bg: #fef3c7; --fq-color: #d97706;"><i class="bi bi-star-fill"></i></div>
            <div><div class="fq-stat-value"><?= $stats['featured'] ?></div><div class="fq-stat-label">Featured</div></div>
        </div>
        <div class="fq-stat">
            <div class="fq-stat-icon" style="--fq-bg: #ede9fe; --fq-color: #7c3aed;"><i class="bi bi-tag-fill"></i></div>
            <div><div class="fq-stat-value"><?= $stats['categories'] ?></div><div class="fq-stat-label">Categories</div></div>
        </div>
    </div>

    <div class="fq-layout" id="editor">

        <!-- ============ EDITOR ============ -->
        <div class="fq-card" style="position: sticky; top: 80px;">
            <div class="fq-card-head">
                <h5 class="fq-card-title">
                    <i class="bi <?= $editFaq ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editFaq ? 'Edit FAQ' : 'Add FAQ' ?>
                </h5>
                <?php if ($editFaq): ?>
                    <a href="manage-faqs.php" class="fq-btn sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editFaq['id'] ?? 0) ?>">

                <div class="fq-fg">
                    <label>Category *</label>
                    <input type="text" name="category" required list="cat-list"
                           value="<?= htmlspecialchars($editFaq['category'] ?? 'General') ?>"
                           placeholder="e.g. General, Careers, Application">
                    <datalist id="cat-list">
                        <?php foreach ($categories as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?php endforeach; ?>
                    </datalist>
                    <small>Group related FAQs together</small>
                </div>

                <div class="fq-fg">
                    <label>Question *</label>
                    <input type="text" name="question" required
                           value="<?= htmlspecialchars($editFaq['question'] ?? '') ?>"
                           placeholder="e.g. How do I apply for a job?"
                           maxlength="500">
                </div>

                <div class="fq-fg">
                    <label>Answer * (HTML allowed)</label>
                    <textarea name="answer" required placeholder="Write the answer..."><?= htmlspecialchars($editFaq['answer'] ?? '') ?></textarea>
                    <small>You can use &lt;p&gt;, &lt;ul&gt;, &lt;a&gt;, &lt;strong&gt; tags</small>
                </div>

                <div class="fq-fg">
                    <label>Icon</label>
                    <div class="fq-icon-picker">
                        <?php foreach ($iconOptions as $ic): ?>
                            <label class="fq-icon-pick" title="<?= $ic ?>">
                                <input type="radio" name="icon" value="<?= $ic ?>" <?= ($editFaq['icon'] ?? 'bi-question-circle-fill') === $ic ? 'checked' : '' ?>>
                                <span><i class="bi <?= $ic ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="fq-fg">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?= (int)($editFaq['sort_order'] ?? 0) ?>">
                    <small>Lower number = appears first</small>
                </div>

                <label class="fq-toggle">
                    <input type="checkbox" name="is_published" value="1" <?= ($editFaq['is_published'] ?? 1) ? 'checked' : '' ?>>
                    <span class="fq-toggle-track"></span>
                    <span class="fq-toggle-label">Published on site</span>
                </label>

                <label class="fq-toggle">
                    <input type="checkbox" name="is_featured" value="1" <?= ($editFaq['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    <span class="fq-toggle-track"></span>
                    <span class="fq-toggle-label">Featured (highlighted)</span>
                </label>

                <button type="submit" class="fq-btn primary" style="width: 100%; justify-content: center; margin-top: 8px; padding: 13px;">
                    <i class="bi bi-check-lg"></i> <?= $editFaq ? 'Update FAQ' : 'Add FAQ' ?>
                </button>
            </form>
        </div>

        <!-- ============ LIST ============ -->
        <div>
            <form method="GET" class="fq-toolbar">
                <div class="fq-toolbar-left">
                    <div class="fq-search">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" placeholder="Search FAQs..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <select name="cat" class="fq-filter-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $catFilter===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="fq-filter-select" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="published" <?= $status==='published'?'selected':'' ?>>Published</option>
                        <option value="draft"     <?= $status==='draft'?'selected':'' ?>>Draft</option>
                        <option value="featured"  <?= $status==='featured'?'selected':'' ?>>Featured</option>
                    </select>
                    <select name="sort" class="fq-filter-select" onchange="this.form.submit()">
                        <option value="order" <?= $sortBy==='order'?'selected':'' ?>>Custom Order</option>
                        <option value="newest" <?= $sortBy==='newest'?'selected':'' ?>>Newest</option>
                        <option value="oldest" <?= $sortBy==='oldest'?'selected':'' ?>>Oldest</option>
                        <option value="question" <?= $sortBy==='question'?'selected':'' ?>>Question A-Z</option>
                        <option value="views" <?= $sortBy==='views'?'selected':'' ?>>Most Viewed</option>
                    </select>
                    <button type="submit" class="fq-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
                    <?php if ($search || $catFilter || $status || $sortBy !== 'order'): ?>
                        <a href="manage-faqs.php" class="fq-btn"><i class="bi bi-x-circle"></i> Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="fq-bulk-bar" id="bulkBar">
                <span class="fq-bulk-count" id="bulkCount">0 selected</span>
                <button type="button" class="fq-btn sm success" onclick="bulkAction('publish')"><i class="bi bi-check-circle"></i> Publish</button>
                <button type="button" class="fq-btn sm" onclick="bulkAction('unpublish')"><i class="bi bi-x-circle"></i> Unpublish</button>
                <button type="button" class="fq-btn sm" onclick="bulkAction('feature')"><i class="bi bi-star"></i> Feature</button>
                <button type="button" class="fq-btn sm" onclick="bulkAction('unfeature')"><i class="bi bi-star-half"></i> Unfeature</button>
                <button type="button" class="fq-btn sm danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
                <button type="button" class="fq-btn sm" onclick="clearSelection()" style="margin-left:auto;">Cancel</button>
            </div>

            <div class="fq-list">
                <?php if (empty($faqs)): ?>
                    <div class="fq-empty">
                        <i class="bi bi-question-circle"></i>
                        <h3>No FAQs found</h3>
                        <p><?= ($search || $catFilter || $status) ? 'Try adjusting filters' : 'Add your first FAQ to get started' ?></p>
                        <a href="?edit=new#editor" class="fq-btn primary" style="margin-top: 12px;">
                            <i class="bi bi-plus-lg"></i> Add FAQ
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" id="bulkForm">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="bulk_action">
                        <input type="hidden" name="bulk_action" id="bulkActionInput">
                        <input type="hidden" name="ids" id="bulkIds">

                        <?php foreach ($faqs as $f): ?>
                            <div class="fq-item">
                                <div class="fq-item-check">
                                    <input type="checkbox" class="fq-row-check" value="<?= (int)$f['id'] ?>" onchange="updateSelection()">
                                </div>
                                <div class="fq-item-icon">
                                    <i class="bi <?= htmlspecialchars($f['icon'] ?: 'bi-question-circle-fill') ?>"></i>
                                </div>
                                <div class="fq-item-body">
                                    <div class="fq-item-q">
                                        <?= htmlspecialchars($f['question']) ?>
                                        <?php if (!empty($f['is_featured'])): ?>
                                            <span class="fq-badge featured"><i class="bi bi-star-fill"></i> Featured</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fq-item-a"><?= htmlspecialchars(strip_tags($f['answer'])) ?></div>
                                    <div class="fq-item-meta">
                                        <span class="fq-badge cat"><?= htmlspecialchars($f['category'] ?: 'General') ?></span>
                                        <span class="fq-badge <?= $f['is_published'] ? 'published' : 'draft' ?>">
                                            <?= $f['is_published'] ? 'Published' : 'Draft' ?>
                                        </span>
                                        <span><i class="bi bi-sort-numeric-down"></i> Order <?= (int)$f['sort_order'] ?></span>
                                        <?php if (!empty($f['views_count'])): ?>
                                            <span><i class="bi bi-eye"></i> <?= (int)$f['views_count'] ?> views</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="fq-item-actions">
                                    <a href="?edit=<?= (int)$f['id'] ?>#editor" class="fq-btn sm icon-only" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <button type="button" class="fq-btn sm icon-only" title="Toggle Featured" onclick="doAction('toggle_featured', <?= (int)$f['id'] ?>)"><i class="bi bi-star<?= $f['is_featured'] ? '-fill' : '' ?>"></i></button>
                                    <button type="button" class="fq-btn sm icon-only" title="Toggle Publish" onclick="doAction('toggle_published', <?= (int)$f['id'] ?>)"><i class="bi bi-toggle-<?= $f['is_published'] ? 'on' : 'off' ?>"></i></button>
                                    <button type="button" class="fq-btn sm icon-only danger" title="Delete" onclick="confirmDelete(<?= (int)$f['id'] ?>, '<?= htmlspecialchars(addslashes(substr($f['question'], 0, 50))) ?>')"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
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
        <h3 style="font-size:20px; font-weight:900; text-align:center; color:#0f172a; margin:0 0 8px;">Delete FAQ?</h3>
        <p id="deleteMsg" style="text-align:center; font-size:14px; color:#64748b; margin:0 0 24px; line-height:1.5;"></p>
        <div style="display:flex; gap:10px;">
            <button type="button" class="fq-btn" onclick="closeDeleteModal()" style="flex:1; justify-content:center; padding:12px;">Cancel</button>
            <button type="button" class="fq-btn danger" onclick="executeDelete()" style="flex:1; justify-content:center; padding:12px;"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<script src="/work-portal/assets/js/admin-pages/manage-faqs.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
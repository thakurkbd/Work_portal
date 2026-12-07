<?php
/**
 * Admin — Contact Messages Inbox (FINAL)
 * View, filter, mark read, reply, delete, bulk actions
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// AUTO-MIGRATE: contact_messages columns
// ============================================================
function cm_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM contact_messages")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        $required = [
            'mobile'       => "ALTER TABLE contact_messages ADD COLUMN `mobile` VARCHAR(20) NULL",
            'subject'      => "ALTER TABLE contact_messages ADD COLUMN `subject` VARCHAR(255) NULL",
            'is_read'      => "ALTER TABLE contact_messages ADD COLUMN `is_read` TINYINT(1) DEFAULT 0",
            'is_starred'   => "ALTER TABLE contact_messages ADD COLUMN `is_starred` TINYINT(1) DEFAULT 0",
            'is_archived'  => "ALTER TABLE contact_messages ADD COLUMN `is_archived` TINYINT(1) DEFAULT 0",
            'ip_address'   => "ALTER TABLE contact_messages ADD COLUMN `ip_address` VARCHAR(45) NULL",
            'user_agent'   => "ALTER TABLE contact_messages ADD COLUMN `user_agent` VARCHAR(255) NULL",
            'replied_at'   => "ALTER TABLE contact_messages ADD COLUMN `replied_at` DATETIME NULL",
            'replied_by'   => "ALTER TABLE contact_messages ADD COLUMN `replied_by` INT NULL",
            'notes'        => "ALTER TABLE contact_messages ADD COLUMN `notes` TEXT NULL",
            'updated_at'   => "ALTER TABLE contact_messages ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];
        foreach ($required as $col => $sql) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
cm_ensure_columns($pdo);

$success = '';
$error = '';
$viewMessage = null;

// ============================================================
// HANDLERS
// ============================================================
// Mark as read/unread
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_read') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_read FROM contact_messages WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE contact_messages SET is_read = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Marked as unread' : 'Marked as read';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Toggle starred
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_starred') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_starred FROM contact_messages WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE contact_messages SET is_starred = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Unstarred' : 'Starred';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Toggle archived
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_archived') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $cur = $pdo->prepare("SELECT is_archived FROM contact_messages WHERE id = ?");
        $cur->execute([$id]);
        $c = (int)$cur->fetchColumn();
        $pdo->prepare("UPDATE contact_messages SET is_archived = ? WHERE id = ?")->execute([$c ? 0 : 1, $id]);
        $success = $c ? 'Restored from archive' : 'Archived';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
        $success = 'Message deleted';
    } catch (Exception $e) { $error = 'Delete failed: ' . $e->getMessage(); }
}

// Save notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_notes') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    try {
        $pdo->prepare("UPDATE contact_messages SET notes = ? WHERE id = ?")->execute([$notes, $id]);
        $success = 'Notes saved';
    } catch (Exception $e) { $error = 'Failed'; }
}

// Bulk action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
    $bulk = $_POST['bulk_action'] ?? '';
    if (!empty($ids) && $bulk) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            if ($bulk === 'read')     { $pdo->prepare("UPDATE contact_messages SET is_read=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' marked as read'; }
            if ($bulk === 'unread')   { $pdo->prepare("UPDATE contact_messages SET is_read=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' marked as unread'; }
            if ($bulk === 'star')     { $pdo->prepare("UPDATE contact_messages SET is_starred=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' starred'; }
            if ($bulk === 'archive')  { $pdo->prepare("UPDATE contact_messages SET is_archived=1 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' archived'; }
            if ($bulk === 'restore')  { $pdo->prepare("UPDATE contact_messages SET is_archived=0 WHERE id IN ($ph)")->execute($ids); $success = count($ids).' restored'; }
            if ($bulk === 'delete')   { $pdo->prepare("DELETE FROM contact_messages WHERE id IN ($ph)")->execute($ids); $success = count($ids).' deleted'; }
        } catch (Exception $e) { $error = 'Bulk action failed'; }
    }
}

// ============================================================
// FETCH FILTERS
// ============================================================
$search     = trim($_GET['q'] ?? '');
$status     = $_GET['status'] ?? '';
$sortBy     = $_GET['sort'] ?? 'newest';
$viewId     = (int)($_GET['view'] ?? 0);

$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s, $s);
}

switch ($status) {
    case 'unread':   $where[] = "is_read = 0"; break;
    case 'read':     $where[] = "is_read = 1"; break;
    case 'starred':  $where[] = "is_starred = 1"; break;
    case 'archived': $where[] = "is_archived = 1"; break;
    default:         $where[] = "is_archived = 0";
}

$orderBy = 'id DESC';
switch ($sortBy) {
    case 'oldest': $orderBy = 'id ASC'; break;
    case 'name':   $orderBy = 'name ASC'; break;
}

$messages = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy");
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $error = 'Fetch failed: ' . $e->getMessage(); }

// View single message
if ($viewId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = ?");
        $stmt->execute([$viewId]);
        $viewMessage = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($viewMessage && !$viewMessage['is_read']) {
            $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$viewId]);
            $viewMessage['is_read'] = 1;
        }
    } catch (Exception $e) {}
}

// Stats
$stats = ['total'=>0, 'unread'=>0, 'starred'=>0, 'archived'=>0, 'today'=>0];
try {
    $stats['total']    = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    $stats['unread']   = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0 AND is_archived=0")->fetchColumn();
    $stats['starred']  = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_starred=1")->fetchColumn();
    $stats['archived'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_archived=1")->fetchColumn();
    $stats['today']    = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE DATE(created_at) = CURDATE()")->fetchColumn();
} catch (Exception $e) {}

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/contact-messages.css">

<div class="cm-page">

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

    <!-- HERO -->
    <div class="cm-hero">
        <div class="cm-hero-inner">
            <div>
                <h1>📬 Contact Messages</h1>
                <p>Read, reply and manage incoming messages from your visitors</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="contact-settings.php" class="cm-hero-btn">
                    <i class="bi bi-gear-fill"></i> Page Settings
                </a>
                <a href="/work-portal/public/contact.php" target="_blank" class="cm-hero-btn primary">
                    <i class="bi bi-eye"></i> View Public
                </a>
            </div>
        </div>
    </div>

    <!-- STATS -->
    <div class="cm-stats">
        <a href="?status=all" class="cm-stat <?= $status === 'all' || $status === '' ? 'active' : '' ?>">
            <div class="cm-stat-icon" style="--cm-bg: #eff6ff; --cm-color: #2563EB;"><i class="bi bi-inbox-fill"></i></div>
            <div><div class="cm-stat-value"><?= $stats['total'] ?></div><div class="cm-stat-label">All</div></div>
        </a>
        <a href="?status=unread" class="cm-stat <?= $status === 'unread' ? 'active' : '' ?>">
            <div class="cm-stat-icon" style="--cm-bg: #fee2e2; --cm-color: #dc2626;"><i class="bi bi-envelope-fill"></i></div>
            <div><div class="cm-stat-value"><?= $stats['unread'] ?></div><div class="cm-stat-label">Unread</div></div>
        </a>
        <a href="?status=starred" class="cm-stat <?= $status === 'starred' ? 'active' : '' ?>">
            <div class="cm-stat-icon" style="--cm-bg: #fef3c7; --cm-color: #d97706;"><i class="bi bi-star-fill"></i></div>
            <div><div class="cm-stat-value"><?= $stats['starred'] ?></div><div class="cm-stat-label">Starred</div></div>
        </a>
        <a href="?status=archived" class="cm-stat <?= $status === 'archived' ? 'active' : '' ?>">
            <div class="cm-stat-icon" style="--cm-bg: #f1f5f9; --cm-color: #64748b;"><i class="bi bi-archive-fill"></i></div>
            <div><div class="cm-stat-value"><?= $stats['archived'] ?></div><div class="cm-stat-label">Archived</div></div>
        </a>
        <a href="?status=all" class="cm-stat">
            <div class="cm-stat-icon" style="--cm-bg: #d1fae5; --cm-color: #059669;"><i class="bi bi-calendar-day"></i></div>
            <div><div class="cm-stat-value"><?= $stats['today'] ?></div><div class="cm-stat-label">Today</div></div>
        </a>
    </div>

    <!-- TOOLBAR -->
    <form method="GET" class="cm-toolbar">
        <?php if ($viewId): ?><input type="hidden" name="view" value="<?= $viewId ?>"><?php endif; ?>
        <div class="cm-toolbar-left">
            <div class="cm-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search messages..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <select name="status" class="cm-filter-select" onchange="this.form.submit()">
                <option value="">Inbox</option>
                <option value="all"      <?= $status==='all'?'selected':'' ?>>All Messages</option>
                <option value="unread"   <?= $status==='unread'?'selected':'' ?>>Unread</option>
                <option value="read"     <?= $status==='read'?'selected':'' ?>>Read</option>
                <option value="starred"  <?= $status==='starred'?'selected':'' ?>>Starred</option>
                <option value="archived" <?= $status==='archived'?'selected':'' ?>>Archived</option>
            </select>

            <select name="sort" class="cm-filter-select" onchange="this.form.submit()">
                <option value="newest" <?= $sortBy==='newest'?'selected':'' ?>>Newest</option>
                <option value="oldest" <?= $sortBy==='oldest'?'selected':'' ?>>Oldest</option>
                <option value="name"   <?= $sortBy==='name'?'selected':'' ?>>Name A-Z</option>
            </select>
        </div>

        <div class="cm-toolbar-right">
            <button type="submit" class="cm-btn primary"><i class="bi bi-funnel-fill"></i> Apply</button>
            <?php if ($search || $status || $sortBy !== 'newest'): ?>
                <a href="contact-messages.php" class="cm-btn"><i class="bi bi-x-circle"></i> Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- BULK -->
    <div class="cm-bulk-bar" id="bulkBar">
        <span class="cm-bulk-count" id="bulkCount">0 selected</span>
        <button type="button" class="cm-btn sm success" onclick="bulkAction('read')"><i class="bi bi-check-circle"></i> Read</button>
        <button type="button" class="cm-btn sm" onclick="bulkAction('unread')"><i class="bi bi-envelope"></i> Unread</button>
        <button type="button" class="cm-btn sm" onclick="bulkAction('star')"><i class="bi bi-star"></i> Star</button>
        <button type="button" class="cm-btn sm" onclick="bulkAction('archive')"><i class="bi bi-archive"></i> Archive</button>
        <button type="button" class="cm-btn sm" onclick="bulkAction('restore')"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
        <button type="button" class="cm-btn sm danger" onclick="bulkAction('delete')"><i class="bi bi-trash"></i> Delete</button>
        <button type="button" class="cm-btn sm" onclick="clearSelection()" style="margin-left:auto;">Cancel</button>
    </div>

    <!-- LIST + DETAIL -->
    <div class="cm-layout <?= $viewMessage ? 'has-view' : '' ?>">

        <!-- LIST -->
        <div class="cm-list">
            <?php if (empty($messages)): ?>
                <div class="cm-empty">
                    <i class="bi bi-inbox"></i>
                    <h3>No messages found</h3>
                    <p><?= ($search || $status) ? 'Try adjusting filters' : 'New messages will appear here' ?></p>
                </div>
            <?php else: foreach ($messages as $m):
                $initial = strtoupper(substr($m['name'] ?? '?', 0, 1));
                $isActive = $viewId === (int)$m['id'];
            ?>
                <div class="cm-item <?= !$m['is_read'] ? 'unread' : '' ?> <?= $isActive ? 'active' : '' ?>"
                     data-id="<?= (int)$m['id'] ?>">
                    <div class="cm-item-check">
                        <input type="checkbox" class="cm-row-check" value="<?= (int)$m['id'] ?>" onchange="updateSelection()">
                    </div>
                    <div class="cm-item-avatar"><?= htmlspecialchars($initial) ?></div>
                    <a href="?view=<?= (int)$m['id'] ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
                       class="cm-item-body" style="text-decoration:none;color:inherit;">
                        <div class="cm-item-top">
                            <div class="cm-item-name">
                                <?= htmlspecialchars($m['name']) ?>
                                <?php if (!empty($m['is_starred'])): ?>
                                    <i class="bi bi-star-fill cm-item-star"></i>
                                <?php endif; ?>
                            </div>
                            <div class="cm-item-time">
                                <i class="bi bi-clock"></i>
                                <?= !empty($m['created_at']) ? date('d M, H:i', strtotime($m['created_at'])) : '' ?>
                            </div>
                        </div>
                        <div class="cm-item-subject">
                            <?= htmlspecialchars($m['subject'] ?: 'No Subject') ?>
                        </div>
                        <div class="cm-item-preview">
                            <?= htmlspecialchars(mb_substr($m['message'] ?? '', 0, 100)) ?>...
                        </div>
                    </a>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- DETAIL -->
        <?php if ($viewMessage): ?>
            <div class="cm-detail">
                <div class="cm-detail-head">
                    <div class="cm-detail-sender">
                        <div class="cm-detail-avatar"><?= strtoupper(substr($viewMessage['name'], 0, 1)) ?></div>
                        <div class="cm-detail-info">
                            <div class="cm-detail-name"><?= htmlspecialchars($viewMessage['name']) ?></div>
                            <div class="cm-detail-email">
                                <span><i class="bi bi-envelope-fill"></i> <a href="mailto:<?= htmlspecialchars($viewMessage['email']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($viewMessage['email']) ?></a></span>
                                <?php if (!empty($viewMessage['mobile'])): ?>
                                    <span><i class="bi bi-telephone-fill"></i> <a href="tel:<?= htmlspecialchars($viewMessage['mobile']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($viewMessage['mobile']) ?></a></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="cm-detail-actions">
                        <button type="button" class="cm-btn sm icon-only" title="<?= $viewMessage['is_starred'] ? 'Unstar' : 'Star' ?>" onclick="doAction('toggle_starred', <?= (int)$viewMessage['id'] ?>)">
                            <i class="bi bi-star<?= $viewMessage['is_starred'] ? '-fill' : '' ?>" style="<?= $viewMessage['is_starred'] ? 'color:#f59e0b;' : '' ?>"></i>
                        </button>
                        <button type="button" class="cm-btn sm icon-only" title="<?= $viewMessage['is_archived'] ? 'Restore' : 'Archive' ?>" onclick="doAction('toggle_archived', <?= (int)$viewMessage['id'] ?>)">
                            <i class="bi bi-archive<?= $viewMessage['is_archived'] ? '-fill' : '' ?>"></i>
                        </button>
                        <button type="button" class="cm-btn sm icon-only danger" title="Delete" onclick="confirmDelete(<?= (int)$viewMessage['id'] ?>, '<?= htmlspecialchars(addslashes($viewMessage['name'])) ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                        <a href="contact-messages.php" class="cm-btn sm icon-only" title="Close"><i class="bi bi-x-lg"></i></a>
                    </div>
                </div>

                <?php if (!empty($viewMessage['subject'])): ?>
                    <div class="cm-detail-subject">
                        <i class="bi bi-tag-fill"></i> <?= htmlspecialchars($viewMessage['subject']) ?>
                    </div>
                <?php endif; ?>

                <div class="cm-detail-meta">
                    <span><i class="bi bi-calendar3"></i> <?= date('d M Y, H:i', strtotime($viewMessage['created_at'])) ?></span>
                    <?php if (!empty($viewMessage['ip_address'])): ?>
                        <span><i class="bi bi-hdd-network"></i> <?= htmlspecialchars($viewMessage['ip_address']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($viewMessage['replied_at'])): ?>
                        <span style="color:#10b981;"><i class="bi bi-check-circle-fill"></i> Replied on <?= date('d M Y', strtotime($viewMessage['replied_at'])) ?></span>
                    <?php endif; ?>
                </div>

                <div class="cm-detail-body"><?= htmlspecialchars($viewMessage['message']) ?></div>

                <!-- Notes -->
                <form method="POST" class="cm-notes">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save_notes">
                    <input type="hidden" name="id" value="<?= (int)$viewMessage['id'] ?>">
                    <label><i class="bi bi-journal-text"></i> Internal Notes (only visible to admins)</label>
                    <textarea name="notes" placeholder="Add a note about this message..."><?= htmlspecialchars($viewMessage['notes'] ?? '') ?></textarea>
                    <button type="submit" class="cm-btn primary" style="margin-top:8px;">
                        <i class="bi bi-check-lg"></i> Save Note
                    </button>
                </form>

                <div class="cm-detail-footer">
                    <a href="mailto:<?= htmlspecialchars($viewMessage['email']) ?>?subject=Re: <?= htmlspecialchars($viewMessage['subject'] ?: 'Your message') ?>"
                       class="cm-btn primary">
                        <i class="bi bi-reply-fill"></i> Reply via Email
                    </a>
                    <?php if (!empty($viewMessage['mobile'])): ?>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $viewMessage['mobile']) ?>" target="_blank"
                           class="cm-btn success">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                    <button type="button" class="cm-btn" onclick="doAction('toggle_read', <?= (int)$viewMessage['id'] ?>)">
                        <i class="bi bi-envelope<?= $viewMessage['is_read'] ? '' : '-open' ?>-fill"></i>
                        Mark as <?= $viewMessage['is_read'] ? 'Unread' : 'Read' ?>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="cm-detail-empty">
                <i class="bi bi-envelope-open"></i>
                <h3>Select a message</h3>
                <p>Click on any message from the list to view details</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- DELETE MODAL -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); z-index:9500; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:20px; max-width:440px; width:100%; padding:28px; box-shadow:0 30px 60px rgba(15,23,42,0.3);">
        <div style="width:62px; height:62px; border-radius:18px; background:linear-gradient(135deg,#fee2e2,#fecaca); color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:28px; margin:0 auto 16px;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <h3 style="font-size:20px; font-weight:900; text-align:center; color:#0f172a; margin:0 0 8px;">Delete Message?</h3>
        <p id="deleteMsg" style="text-align:center; font-size:14px; color:#64748b; margin:0 0 24px; line-height:1.5;"></p>
        <div style="display:flex; gap:10px;">
            <button type="button" class="cm-btn" onclick="closeDeleteModal()" style="flex:1; justify-content:center; padding:12px;">Cancel</button>
            <button type="button" class="cm-btn danger" onclick="executeDelete()" style="flex:1; justify-content:center; padding:12px;"><i class="bi bi-trash"></i> Delete</button>
        </div>
    </div>
</div>

<form method="POST" id="actionForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<form method="POST" id="bulkForm" style="display:none;">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
    <input type="hidden" name="action" value="bulk_action">
    <input type="hidden" name="bulk_action" id="bulkActionInput">
    <input type="hidden" name="ids" id="bulkIds">
</form>

<script src="/work-portal/assets/js/admin-pages/contact-messages.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
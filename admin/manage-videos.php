<?php
/**
 * Admin — Manage Homepage Videos (PREMIUM v1.0)
 * CRUD + drag-drop reorder + inline toggle + live preview
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$userId = $_SESSION['user_id'] ?? 0;

// Safe helpers (self-contained)
if (!function_exists('_mv_can')) {
    function _mv_can($slug) {
        if (function_exists('can')) { try { return can($slug); } catch (Exception $e) {} }
        if (function_exists('is_super_admin') && is_super_admin()) return true;
        $level = (int)($_SESSION['role_level'] ?? 0);
        return $level >= 100;
    }
}
if (!function_exists('_mv_super')) {
    function _mv_super() {
        if (function_exists('is_super_admin')) return is_super_admin();
        return (int)($_SESSION['role_level'] ?? 0) >= 100;
    }
}
if (!_mv_can('settings.manage') && !_mv_super()) {
    if (function_exists('flash_error')) flash_error('You do not have permission to manage videos.');
    $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
    header('Location: ' . $base . '/admin/dashboard.php');
    exit;
}

// ============================================================
// AUTO-CREATE TABLE
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `homepage_videos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `description` TEXT NULL,
            `video_type` ENUM('youtube','vimeo','mp4','upload') DEFAULT 'youtube',
            `video_url` VARCHAR(500) NOT NULL,
            `thumbnail_url` VARCHAR(500) NULL,
            `duration` VARCHAR(20) NULL,
            `badge` VARCHAR(50) NULL,
            `sort_order` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_active_sort` (`is_active`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Ensure a 'videos' block exists in homepage_blocks
    try {
        $pdo->exec("
            INSERT IGNORE INTO `homepage_blocks` (`block_key`, `block_name`, `is_enabled`, `sort_order`)
            VALUES ('videos', 'Video Showcase', 1, 25)
        ");
    } catch (Exception $e) {}
} catch (Exception $e) { error_log('Video table init: ' . $e->getMessage()); }

// ============================================================
// VIDEO URL PARSER
// ============================================================
function parseVideoInfo($type, $url, $customThumb = '') {
    $type = strtolower($type);
    $embed = '';
    $thumb = $customThumb;

    if ($type === 'youtube') {
        preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
        $id = $m[1] ?? '';
        if ($id) {
            $embed = "https://www.youtube.com/embed/{$id}";
            if (!$thumb) $thumb = "https://img.youtube.com/vi/{$id}/maxresdefault.jpg";
        }
    } elseif ($type === 'vimeo') {
        preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m);
        $id = $m[1] ?? '';
        if ($id) $embed = "https://player.vimeo.com/video/{$id}";
    } else {
        $embed = $url;
    }

    return ['embed' => $embed, 'thumb' => $thumb, 'id' => $id ?? ''];
}

// ============================================================
// POST HANDLERS
// ============================================================
$flash = function_exists('get_flashes') ? get_flashes() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $action = $_POST['action'] ?? '';

    try {
        // ---------- SAVE (add/edit) ----------
        if ($action === 'save_video') {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $type = $_POST['video_type'] ?? 'youtube';
            $url  = trim($_POST['video_url'] ?? '');
            $thumb = trim($_POST['thumbnail_url'] ?? '');
            $duration = trim($_POST['duration'] ?? '');
            $badge = trim($_POST['badge'] ?? '');
            $sort = (int)($_POST['sort_order'] ?? 0);
            $active = isset($_POST['is_active']) ? 1 : 0;

            if (!$title) throw new Exception('Title is required');
            if (!$url) throw new Exception('Video URL is required');
            if (!in_array($type, ['youtube','vimeo','mp4','upload'])) $type = 'youtube';

            if ($id) {
                $stmt = $pdo->prepare("
                    UPDATE homepage_videos
                    SET title=?, description=?, video_type=?, video_url=?, thumbnail_url=?,
                        duration=?, badge=?, sort_order=?, is_active=?
                    WHERE id=?
                ");
                $stmt->execute([$title, $desc, $type, $url, $thumb, $duration, $badge, $sort, $active, $id]);
                if (function_exists('flash_success')) flash_success('Video updated successfully.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO homepage_videos
                    (title, description, video_type, video_url, thumbnail_url, duration, badge, sort_order, is_active)
                    VALUES (?,?,?,?,?,?,?,?,?)
                ");
                $stmt->execute([$title, $desc, $type, $url, $thumb, $duration, $badge, $sort, $active]);
                if (function_exists('flash_success')) flash_success('Video added successfully.');
            }
            header('Location: manage-videos.php');
            exit;
        }

        // ---------- TOGGLE ----------
        if ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $cur = $pdo->prepare("SELECT is_active FROM homepage_videos WHERE id=?");
            $cur->execute([$id]);
            $c = (int)$cur->fetchColumn();
            $pdo->prepare("UPDATE homepage_videos SET is_active=? WHERE id=?")->execute([$c ? 0 : 1, $id]);
            if (function_exists('flash_success')) flash_success($c ? 'Video disabled.' : 'Video enabled.');
            header('Location: manage-videos.php');
            exit;
        }

        // ---------- DELETE ----------
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM homepage_videos WHERE id=?")->execute([$id]);
            if (function_exists('flash_success')) flash_success('Video deleted.');
            header('Location: manage-videos.php');
            exit;
        }

        // ---------- REORDER ----------
        if ($action === 'reorder') {
            header('Content-Type: application/json');
            $order = json_decode($_POST['order'] ?? '[]', true) ?: [];
            $stmt = $pdo->prepare("UPDATE homepage_videos SET sort_order=? WHERE id=?");
            foreach ($order as $i => $id) $stmt->execute([($i + 1) * 10, (int)$id]);
            echo json_encode(['ok' => true]);
            exit;
        }
    } catch (Exception $e) {
        if (function_exists('flash_error')) flash_error('Error: ' . $e->getMessage());
    }
}

// ============================================================
// LOAD VIDEOS
// ============================================================
$videos = [];
try {
    $videos = $pdo->query("SELECT * FROM homepage_videos ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$editVideo = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_videos WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editVideo = $stmt->fetch(PDO::FETCH_ASSOC);
}

$stats = [
    'total' => count($videos),
    'active' => count(array_filter($videos, fn($v) => $v['is_active'])),
];

$flash = function_exists('get_flashes') ? get_flashes() : [];
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/manage-videos.css">

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<div class="mv-page">

    <div class="mv-toasts" id="mvToasts"></div>

    <!-- HERO -->
    <div class="mv-hero">
        <div class="mv-hero-inner">
            <div>
                <h1>🎬 Manage Homepage Videos</h1>
                <p>Showcase your company story with a premium video slider. Supports YouTube, Vimeo, and MP4.</p>
            </div>
            <div class="mv-hero-stats">
                <div class="mv-hero-stat"><div class="val"><?= $stats['total'] ?></div><div class="lbl">Total</div></div>
                <div class="mv-hero-stat"><div class="val"><?= $stats['active'] ?></div><div class="lbl">Active</div></div>
            </div>
        </div>
    </div>

    <div class="mv-layout">

        <!-- LEFT: FORM -->
        <div class="mv-card mv-sticky">
            <div class="mv-card-head">
                <h5 class="mv-card-title">
                    <i class="bi <?= $editVideo ? 'bi-pencil-fill' : 'bi-plus-circle-fill' ?>"></i>
                    <?= $editVideo ? 'Edit Video' : 'Add New Video' ?>
                </h5>
            </div>

            <form method="POST">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="save_video">
                <input type="hidden" name="id" value="<?= (int)($editVideo['id'] ?? 0) ?>">

                <div class="mv-fg">
                    <label>Video Type *</label>
                    <div class="mv-type-picker">
                        <?php $curType = $editVideo['video_type'] ?? 'youtube'; ?>
                        <input type="radio" name="video_type" value="youtube" id="vt_y" <?= $curType === 'youtube' ? 'checked' : '' ?>>
                        <label for="vt_y"><i class="bi bi-youtube"></i> YouTube</label>

                        <input type="radio" name="video_type" value="vimeo" id="vt_v" <?= $curType === 'vimeo' ? 'checked' : '' ?>>
                        <label for="vt_v"><i class="bi bi-play-circle"></i> Vimeo</label>

                        <input type="radio" name="video_type" value="mp4" id="vt_m" <?= $curType === 'mp4' ? 'checked' : '' ?>>
                        <label for="vt_m"><i class="bi bi-file-play"></i> MP4</label>

                        <input type="radio" name="video_type" value="upload" id="vt_u" <?= $curType === 'upload' ? 'checked' : '' ?>>
                        <label for="vt_u"><i class="bi bi-cloud-arrow-up"></i> Upload</label>
                    </div>
                </div>

                <div class="mv-fg">
                    <label>Video URL / Path *</label>
                    <input type="text" name="video_url" required
                           value="<?= htmlspecialchars($editVideo['video_url'] ?? '') ?>"
                           placeholder="https://youtube.com/watch?v=... or /uploads/video.mp4">
                    <small>Paste a YouTube/Vimeo URL or direct MP4 path</small>
                </div>

                <div class="mv-fg">
                    <label>Title *</label>
                    <input type="text" name="title" required maxlength="255"
                           value="<?= htmlspecialchars($editVideo['title'] ?? '') ?>"
                           placeholder="e.g. Our Company Story 2024">
                </div>

                <div class="mv-fg">
                    <label>Description</label>
                    <textarea name="description" maxlength="500"
                              placeholder="Short description (1-2 sentences)"><?= htmlspecialchars($editVideo['description'] ?? '') ?></textarea>
                </div>

                <div class="mv-grid-2">
                    <div class="mv-fg">
                        <label>Duration</label>
                        <input type="text" name="duration" maxlength="20"
                               value="<?= htmlspecialchars($editVideo['duration'] ?? '') ?>"
                               placeholder="2:35">
                    </div>
                    <div class="mv-fg">
                        <label>Badge / Tag</label>
                        <input type="text" name="badge" maxlength="50"
                               value="<?= htmlspecialchars($editVideo['badge'] ?? '') ?>"
                               placeholder="New">
                    </div>
                </div>

                <div class="mv-fg">
                    <label>Custom Thumbnail (optional)</label>
                    <input type="text" name="thumbnail_url" maxlength="500"
                           value="<?= htmlspecialchars($editVideo['thumbnail_url'] ?? '') ?>"
                           placeholder="Leave empty for auto YouTube thumbnail">
                </div>

                <div class="mv-fg">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" value="<?= (int)($editVideo['sort_order'] ?? 0) ?>">
                </div>

                <label class="mv-toggle" style="margin-bottom:14px;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editVideo['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <span class="mv-toggle-track"></span>
                    <span class="mv-toggle-label">Active (show on homepage)</span>
                </label>

                <button type="submit" class="mv-btn primary" style="width:100%;justify-content:center;">
                    <i class="bi bi-check-lg"></i> <?= $editVideo ? 'Update Video' : 'Add Video' ?>
                </button>

                <?php if ($editVideo): ?>
                    <a href="manage-videos.php" class="mv-btn" style="width:100%;justify-content:center;margin-top:8px;">
                        <i class="bi bi-x-lg"></i> Cancel Edit
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- RIGHT: LIST -->
        <div>
            <?php if (empty($videos)): ?>
                <div class="mv-card mv-empty">
                    <i class="bi bi-camera-video"></i>
                    <h3>No videos yet</h3>
                    <p>Add your first video using the form on the left</p>
                </div>
            <?php else: ?>
                <div class="mv-card" style="padding:14px;">
                    <div class="mv-list" id="videoList">
                        <?php foreach ($videos as $v):
                            $info = parseVideoInfo($v['video_type'], $v['video_url'], $v['thumbnail_url'] ?? '');
                            $thumb = $info['thumb'];
                        ?>
                            <div class="mv-item <?= !$v['is_active'] ? 'disabled' : '' ?>" data-id="<?= (int)$v['id'] ?>">
                                <span class="mv-drag"><i class="bi bi-grip-vertical"></i></span>

                                <div class="mv-thumb">
                                    <?php if ($thumb): ?>
                                        <img src="<?= htmlspecialchars($thumb) ?>" alt="">
                                    <?php endif; ?>
                                    <div class="mv-play"><i class="bi bi-play-circle-fill"></i></div>
                                </div>

                                <div class="mv-item-body">
                                    <div class="mv-item-title">
                                        <?= htmlspecialchars($v['title']) ?>
                                        <?php if (!$v['is_active']): ?>
                                            <span class="mv-badge inactive">Disabled</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($v['description']): ?>
                                        <div class="mv-item-desc"><?= htmlspecialchars($v['description']) ?></div>
                                    <?php endif; ?>
                                    <div class="mv-item-meta">
                                        <span class="mv-badge type">
                                            <i class="bi bi-<?= $v['video_type'] === 'youtube' ? 'youtube' : ($v['video_type'] === 'vimeo' ? 'play-circle' : 'file-play') ?>"></i>
                                            <?= strtoupper($v['video_type']) ?>
                                        </span>
                                        <?php if ($v['duration']): ?>
                                            <span class="mv-badge duration"><i class="bi bi-clock"></i> <?= htmlspecialchars($v['duration']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($v['badge']): ?>
                                            <span class="mv-badge tag"><i class="bi bi-tag-fill"></i> <?= htmlspecialchars($v['badge']) ?></span>
                                        <?php endif; ?>
                                        <span style="font-size:11px;color:var(--mv-muted);">
                                            <i class="bi bi-sort-numeric-down"></i> <?= (int)$v['sort_order'] ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="mv-item-actions">
                                    <div class="mv-item-actions-row">
                                        <a href="?edit=<?= (int)$v['id'] ?>" class="mv-btn sm icon-only" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="mv-btn sm icon-only" title="Toggle"
                                                onclick="doAction('toggle', <?= (int)$v['id'] ?>)">
                                            <i class="bi bi-toggle-<?= $v['is_active'] ? 'on' : 'off' ?>"></i>
                                        </button>
                                        <button type="button" class="mv-btn sm icon-only danger" title="Delete"
                                                onclick="confirmDelete(<?= (int)$v['id'] ?>, '<?= htmlspecialchars(addslashes($v['title'])) ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<form method="POST" id="actionForm" style="display:none;">
    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="id" id="actionId">
</form>

<script>
(function() {
    'use strict';

    function showToast(msg, type = 'success') {
        const icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-triangle-fill', warning: 'bi-exclamation-circle-fill', info: 'bi-info-circle-fill' };
        const el = document.createElement('div');
        el.className = 'mv-toast ' + type;
        el.innerHTML = `<i class="bi ${icons[type] || icons.success}"></i><div>${msg}</div>`;
        document.getElementById('mvToasts').appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.3s, transform 0.3s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(100%)';
            setTimeout(() => el.remove(), 300);
        }, 3400);
    }

    <?php foreach ($flash as $f): ?>
        document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($f['message']) ?>, <?= json_encode($f['type']) ?>));
    <?php endforeach; ?>

    window.doAction = function(action, id) {
        document.getElementById('actionName').value = action;
        document.getElementById('actionId').value = id;
        document.getElementById('actionForm').submit();
    };

    window.confirmDelete = function(id, title) {
        if (!confirm(`Delete video "${title}"?`)) return;
        doAction('delete', id);
    };

    // Drag & drop reorder
    const list = document.getElementById('videoList');
    if (list && typeof Sortable !== 'undefined') {
        new Sortable(list, {
            animation: 200,
            handle: '.mv-drag',
            ghostClass: 'dragging',
            onEnd: () => {
                const ids = [...list.querySelectorAll('.mv-item')].map(el => el.dataset.id);
                fetch('manage-videos.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new URLSearchParams({ action: 'reorder', order: JSON.stringify(ids) })
                })
                .then(r => r.json())
                .then(d => { if (d.ok) showToast('Order saved', 'success'); })
                .catch(() => showToast('Could not save order', 'error'));
            }
        });
    }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
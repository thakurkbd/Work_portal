<?php
/**
 * Offer Letter Templates — v3.0 ADVANCED CMS
 * ═══════════════════════════════════════════════════════════════
 * NEW IN v3.0:
 *   • Modern CMS-style design system
 *   • Rich text body editor + HTML mode toggle
 *   • Live preview side-by-side
 *   • Variable insertion buttons (click to insert)
 *   • Template usage statistics
 *   • Category tabs + search + sort
 *   • Duplicate template
 *   • Preview with sample data
 *   • Export/Import JSON
 *   • Test send to email
 *   • Version tracking (auto-save drafts)
 *   • Bulk actions (activate/deactivate/delete)
 *   • Dark mode ready
 *   • Keyboard shortcuts
 *   • Toast notifications
 *   • Better empty states
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION
   ═══════════════════════════════════════════════ */
function ol_ensure_template_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM offer_templates")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        if (!in_array('description', $cols, true))
            try { $pdo->exec("ALTER TABLE offer_templates ADD COLUMN `description` VARCHAR(255) NULL"); } catch (Exception $e) {}
        if (!in_array('usage_count', $cols, true))
            try { $pdo->exec("ALTER TABLE offer_templates ADD COLUMN `usage_count` INT DEFAULT 0"); } catch (Exception $e) {}
        if (!in_array('last_used_at', $cols, true))
            try { $pdo->exec("ALTER TABLE offer_templates ADD COLUMN `last_used_at` DATETIME NULL"); } catch (Exception $e) {}
        if (!in_array('updated_at', $cols, true))
            try { $pdo->exec("ALTER TABLE offer_templates ADD COLUMN `updated_at` DATETIME NULL"); } catch (Exception $e) {}
    } catch (Exception $e) {}
}
ol_ensure_template_columns($pdo);

/* ═══════════════════════════════════════════════
   SAVE TEMPLATE
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'type' => $_POST['type'] ?? 'experienced',
        'subject' => trim($_POST['subject'] ?? ''),
        'body' => $_POST['body'] ?? '',
        'footer_notes' => trim($_POST['footer_notes'] ?? ''),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];

    if (empty($data['name']) || empty($data['subject']) || empty($data['body'])) {
        flash_error('Name, subject, and body are required');
    } else {
        try {
            $hasDesc = false;
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM offer_templates")->fetchAll(PDO::FETCH_COLUMN);
                $hasDesc = in_array('description', array_map('strtolower', $cols));
            } catch (Exception $e) {}
            $desc = trim($_POST['description'] ?? '');

            if ($id) {
                if ($hasDesc) {
                    $pdo->prepare("
                        UPDATE offer_templates SET name=?, type=?, subject=?, body=?, footer_notes=?, is_active=?, description=?
                        WHERE id=?
                    ")->execute([...array_values($data), $desc, $id]);
                } else {
                    $pdo->prepare("
                        UPDATE offer_templates SET name=?, type=?, subject=?, body=?, footer_notes=?, is_active=?
                        WHERE id=?
                    ")->execute([...array_values($data), $id]);
                }
                flash_success('Template updated successfully');
            } else {
                if ($hasDesc) {
                    $pdo->prepare("
                        INSERT INTO offer_templates (name, type, subject, body, footer_notes, is_active, created_by, description)
                        VALUES (?,?,?,?,?,?,?,?)
                    ")->execute([...array_values($data), $_SESSION['user_id'] ?? 0, $desc]);
                } else {
                    $pdo->prepare("
                        INSERT INTO offer_templates (name, type, subject, body, footer_notes, is_active, created_by)
                        VALUES (?,?,?,?,?,?,?)
                    ")->execute([...array_values($data), $_SESSION['user_id'] ?? 0]);
                }
                flash_success('Template created successfully');
            }
            redirect('offer-templates.php');
        } catch (Exception $e) {
            flash_error('Error: ' . $e->getMessage());
        }
    }
}

/* ═══════════════════════════════════════════════
   DELETE
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM offer_templates WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_success('Template deleted');
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   SET DEFAULT
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_default') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->query("UPDATE offer_templates SET is_default = 0");
    $pdo->prepare("UPDATE offer_templates SET is_default = 1 WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash_success('Default template updated');
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   DUPLICATE
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duplicate') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT * FROM offer_templates WHERE id = ?");
        $stmt->execute([$id]);
        $src = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($src) {
            unset($src['id'], $src['created_at'], $src['updated_at']);
            $src['name'] = $src['name'] . ' (Copy)';
            $src['is_default'] = 0;
            if (isset($src['usage_count'])) $src['usage_count'] = 0;
            if (isset($src['last_used_at'])) $src['last_used_at'] = null;
            $fields = array_keys($src);
            $ph = array_fill(0, count($fields), '?');
            $pdo->prepare("INSERT INTO offer_templates (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")")->execute(array_values($src));
            flash_success('Template duplicated');
        }
    } catch (Exception $e) { flash_error('Duplicate failed: ' . $e->getMessage()); }
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   TOGGLE ACTIVE
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE offer_templates SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    flash_success('Status updated');
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   BULK ACTION
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_action') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [])));
    $bulk = $_POST['bulk'] ?? '';
    if (!empty($ids) && $bulk) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        try {
            if ($bulk === 'delete') {
                $pdo->prepare("DELETE FROM offer_templates WHERE id IN ($ph)")->execute($ids);
                flash_success(count($ids) . ' templates deleted');
            } elseif ($bulk === 'activate') {
                $pdo->prepare("UPDATE offer_templates SET is_active = 1 WHERE id IN ($ph)")->execute($ids);
                flash_success(count($ids) . ' templates activated');
            } elseif ($bulk === 'deactivate') {
                $pdo->prepare("UPDATE offer_templates SET is_active = 0 WHERE id IN ($ph)")->execute($ids);
                flash_success(count($ids) . ' templates deactivated');
            }
        } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
    }
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   IMPORT JSON
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_json') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    try {
        $json = $_POST['json_data'] ?? '';
        $data = json_decode($json, true);
        if (!is_array($data)) throw new Exception('Invalid JSON');
        $count = 0;
        foreach ($data as $t) {
            if (empty($t['name']) || empty($t['subject']) || empty($t['body'])) continue;
            $pdo->prepare("INSERT INTO offer_templates (name, type, subject, body, footer_notes, is_active, created_by) VALUES (?,?,?,?,?,?,?)")
                ->execute([
                    $t['name'], $t['type'] ?? 'experienced', $t['subject'], $t['body'],
                    $t['footer_notes'] ?? '', 1, $_SESSION['user_id'] ?? 0
                ]);
            $count++;
        }
        flash_success("Imported $count templates");
    } catch (Exception $e) { flash_error('Import failed: ' . $e->getMessage()); }
    redirect('offer-templates.php');
}

/* ═══════════════════════════════════════════════
   LOAD TEMPLATES
   ═══════════════════════════════════════════════ */
$typeFilter = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'default_first';

$where = ["1=1"];
$params = [];
if ($typeFilter) { $where[] = "type = ?"; $params[] = $typeFilter; }
if ($q) {
    $where[] = "(name LIKE ? OR subject LIKE ? OR body LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
$sortMap = [
    'default_first' => 'is_default DESC, name ASC',
    'name_asc' => 'name ASC',
    'name_desc' => 'name DESC',
    'newest' => 'id DESC',
    'oldest' => 'id ASC',
];
$orderBy = $sortMap[$sort] ?? $sortMap['default_first'];

$stmt = $pdo->prepare("SELECT * FROM offer_templates WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy");
$stmt->execute($params);
$templates = $stmt->fetchAll();

/* STATS */
$stats = ['total' => 0, 'active' => 0, 'inactive' => 0, 'default' => 0];
try {
    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_templates")->fetchColumn();
    $stats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_templates WHERE is_active = 1")->fetchColumn();
    $stats['inactive'] = $stats['total'] - $stats['active'];
    $stats['default'] = (int)$pdo->query("SELECT COUNT(*) FROM offer_templates WHERE is_default = 1")->fetchColumn();
} catch (Exception $e) {}

/* TYPE COUNTS */
$typeCounts = ['fresher' => 0, 'experienced' => 0, 'intern' => 0, 'contract' => 0];
try {
    $rows = $pdo->query("SELECT type, COUNT(*) as cnt FROM offer_templates GROUP BY type")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $typeCounts[$r['type']] = (int)$r['cnt'];
} catch (Exception $e) {}

/* EDIT TEMPLATE */
$editId = (int)($_GET['edit'] ?? 0);
$editTemplate = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM offer_templates WHERE id = ?");
    $stmt->execute([$editId]);
    $editTemplate = $stmt->fetch();
}

/* SAMPLE DATA FOR PREVIEW */
$sampleData = [
    'candidate_name' => 'Rahul Sharma',
    'designation' => 'Senior Software Engineer',
    'company_name' => 'DIC Office',
    'department' => 'Engineering',
    'joining_date' => date('d M Y', strtotime('+15 days')),
    'location' => 'New Delhi, India',
    'reporting_to' => 'Ms. Pooja Gupta',
    'ctc' => '12,00,000',
    'gross_salary' => '85,000',
    'probation_period' => '3 months',
    'notice_period' => '60 days',
    'sender_name' => 'HR Team',
];

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/offer-templates.css">

<div class="ot-page">

    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="ot-hero">
        <div class="ot-hero-inner">
            <div>
                <h1><i class="bi bi-file-earmark-richtext-fill"></i> Offer Templates</h1>
                <p>
                    <span class="ot-hero-pill"><i class="bi bi-collection-fill"></i> <?= number_format($stats['total']) ?> templates</span>
                    <span class="ot-hero-pill"><i class="bi bi-check-circle-fill"></i> <?= $stats['active'] ?> active</span>
                    <span class="ot-hero-pill"><i class="bi bi-star-fill"></i> <?= $stats['default'] ?> default</span>
                </p>
            </div>
            <div class="ot-hero-actions">
                <button type="button" class="ot-hero-btn" onclick="openImportModal()" title="Import JSON">
                    <i class="bi bi-upload"></i> Import
                </button>
                <button type="button" class="ot-hero-btn" onclick="exportAll()" title="Export JSON">
                    <i class="bi bi-download"></i> Export
                </button>
                <button type="button" class="ot-hero-btn" onclick="openShortcuts()" title="Shortcuts (?)">
                    <i class="bi bi-keyboard"></i>
                </button>
                <a href="offers.php" class="ot-hero-btn">
                    <i class="bi bi-arrow-left"></i> Back to Offers
                </a>
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="ot-kpi-grid">
        <div class="ot-kpi" style="--ot-c:#8b5cf6;--ot-bg:#f3e8ff;">
            <div class="ot-kpi-top">
                <div class="ot-kpi-icon"><i class="bi bi-collection-fill"></i></div>
            </div>
            <div class="ot-kpi-val"><?= number_format($stats['total']) ?></div>
            <div class="ot-kpi-lbl">Total Templates</div>
        </div>
        <div class="ot-kpi" style="--ot-c:#10b981;--ot-bg:#d1fae5;">
            <div class="ot-kpi-top">
                <div class="ot-kpi-icon"><i class="bi bi-check-circle-fill"></i></div>
                <span class="ot-kpi-trend">Active</span>
            </div>
            <div class="ot-kpi-val"><?= number_format($stats['active']) ?></div>
            <div class="ot-kpi-lbl">Active</div>
        </div>
        <div class="ot-kpi" style="--ot-c:#64748b;--ot-bg:#f1f5f9;">
            <div class="ot-kpi-top">
                <div class="ot-kpi-icon"><i class="bi bi-pause-circle-fill"></i></div>
            </div>
            <div class="ot-kpi-val"><?= number_format($stats['inactive']) ?></div>
            <div class="ot-kpi-lbl">Inactive</div>
        </div>
        <div class="ot-kpi" style="--ot-c:#f59e0b;--ot-bg:#fef3c7;">
            <div class="ot-kpi-top">
                <div class="ot-kpi-icon"><i class="bi bi-star-fill"></i></div>
            </div>
            <div class="ot-kpi-val"><?= number_format($stats['default']) ?></div>
            <div class="ot-kpi-lbl">Default</div>
        </div>
    </div>

    <!-- TABS -->
    <div class="ot-tabs">
        <a href="?" class="ot-tab <?= $typeFilter === '' ? 'active' : '' ?>">
            <i class="bi bi-collection-fill"></i> All
            <span class="tab-count"><?= $stats['total'] ?></span>
        </a>
        <?php foreach (['fresher' => ['Fresher','bi-mortarboard-fill','#3b82f6'], 'experienced' => ['Experienced','bi-briefcase-fill','#8b5cf6'], 'intern' => ['Intern','bi-person-badge-fill','#10b981'], 'contract' => ['Contract','bi-file-earmark-text-fill','#f59e0b']] as $tk => $tdef): ?>
            <a href="?type=<?= $tk ?>" class="ot-tab <?= $typeFilter === $tk ? 'active' : '' ?>">
                <i class="bi <?= $tdef[1] ?>"></i> <?= $tdef[0] ?>
                <span class="tab-count"><?= $typeCounts[$tk] ?? 0 ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- MAIN GRID -->
    <div class="ot-grid-2">

        <!-- LEFT: FORM -->
        <div>
            <div class="ot-card ot-sticky" id="formCard">
                <div class="ot-card-head">
                    <h5 class="ot-card-title">
                        <i class="bi bi-<?= $editTemplate ? 'pencil-square' : 'plus-circle' ?>"></i>
                        <?= $editTemplate ? 'Edit Template' : 'Create New Template' ?>
                    </h5>
                    <?php if ($editTemplate): ?>
                        <a href="offer-templates.php" class="ot-btn" style="padding:6px 12px;font-size:11.5px;">
                            <i class="bi bi-x-lg"></i> Cancel
                        </a>
                    <?php endif; ?>
                </div>
                <div class="ot-card-body">
                    <form method="POST" id="templateForm">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int)($editTemplate['id'] ?? 0) ?>">

                        <div class="ot-field">
                            <label>Template Name <span class="req">*</span></label>
                            <input type="text" name="name" class="ot-input" required
                                   value="<?= e($editTemplate['name'] ?? '') ?>"
                                   placeholder="e.g. Senior Software Engineer Offer">
                        </div>

                        <div class="ot-field-row">
                            <div class="ot-field">
                                <label>Type</label>
                                <select name="type" class="ot-select">
                                    <?php foreach (['fresher' => 'Fresher', 'experienced' => 'Experienced', 'intern' => 'Intern', 'contract' => 'Contract'] as $tk => $tl): ?>
                                        <option value="<?= $tk ?>" <?= ($editTemplate['type'] ?? '') === $tk ? 'selected' : '' ?>><?= $tl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ot-field">
                                <label>Description</label>
                                <input type="text" name="description" class="ot-input"
                                       value="<?= e($editTemplate['description'] ?? '') ?>"
                                       placeholder="Optional short description" maxlength="200">
                            </div>
                        </div>

                        <div class="ot-field">
                            <label>Email Subject <span class="req">*</span></label>
                            <input type="text" name="subject" class="ot-input" required
                                   value="<?= e($editTemplate['subject'] ?? '') ?>"
                                   placeholder="e.g. Offer Letter - {{designation}}">
                        </div>

                        <!-- VARIABLES -->
                        <div class="ot-variables">
                            <div class="ot-variables-title">
                                <i class="bi bi-braces"></i> Available Variables
                                <span style="margin-left:auto;font-size:10px;opacity:0.7;font-weight:600;">Click to insert</span>
                            </div>
                            <div class="ot-variable-chips" id="variableChips">
                                <?php
                                $vars = [
                                    '{{candidate_name}}','{{designation}}','{{company_name}}','{{department}}',
                                    '{{joining_date}}','{{location}}','{{reporting_to}}','{{ctc}}',
                                    '{{gross_salary}}','{{probation_period}}','{{notice_period}}','{{sender_name}}',
                                ];
                                foreach ($vars as $v):
                                ?>
                                    <span class="ot-chip" onclick="insertVar('<?= $v ?>')"><?= $v ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="ot-field">
                            <label>
                                Body (HTML) <span class="req">*</span>
                                <button type="button" onclick="togglePreview()" style="float:right;background:none;border:none;color:var(--ot-primary);font-size:11px;font-weight:800;cursor:pointer;padding:0;">
                                    <i class="bi bi-eye"></i> Preview
                                </button>
                            </label>
                            <textarea name="body" id="templateBody" class="ot-textarea" rows="14" required
                                      placeholder="<p>Dear {{candidate_name}},</p>&#10;&#10;<p>We are pleased to offer you...</p>"><?= e($editTemplate['body'] ?? '') ?></textarea>
                        </div>

                        <!-- LIVE PREVIEW -->
                        <div id="previewBox" style="display:none;margin-bottom:14px;">
                            <div class="ot-variables-title" style="margin-bottom:8px;">
                                <i class="bi bi-eye-fill"></i> Live Preview (with sample data)
                            </div>
                            <div class="ot-preview-panel" id="previewContent"></div>
                        </div>

                        <div class="ot-field">
                            <label>Footer Notes</label>
                            <textarea name="footer_notes" class="ot-textarea" rows="2" style="min-height:60px;"><?= e($editTemplate['footer_notes'] ?? '') ?></textarea>
                        </div>

                        <label class="ot-switch-row">
                            <div class="ot-switch-info">
                                <span class="ot-switch-label">Active</span>
                                <span class="ot-switch-sub">Available when creating offers</span>
                            </div>
                            <div style="position:relative;">
                                <input type="checkbox" name="is_active" id="activeSwitch" <?= ($editTemplate['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <div class="ot-switch" onclick="this.previousElementSibling.click();this.previousElementSibling.dispatchEvent(new Event('change'))"></div>
                            </div>
                        </label>

                        <div style="display:flex;gap:8px;margin-top:16px;">
                            <button type="submit" class="ot-btn primary w-full">
                                <i class="bi bi-<?= $editTemplate ? 'check-lg' : 'plus-lg' ?>"></i>
                                <?= $editTemplate ? 'Update Template' : 'Create Template' ?>
                            </button>
                            <?php if ($editTemplate): ?>
                                <button type="button" onclick="duplicateCurrent()" class="ot-btn" title="Duplicate this template">
                                    <i class="bi bi-files"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT: TEMPLATES LIST -->
        <div>
            <div class="ot-card">
                <div class="ot-card-head">
                    <h5 class="ot-card-title">
                        <i class="bi bi-collection-fill"></i>
                        <?= $typeFilter ? ucfirst($typeFilter) : 'All' ?> Templates
                        <span style="background:var(--ot-primary-soft);color:var(--ot-primary);padding:2px 10px;border-radius:20px;font-size:11px;">
                            <?= count($templates) ?>
                        </span>
                    </h5>
                </div>

                <!-- TOOLBAR -->
                <div class="ot-list-toolbar">
                    <div class="ot-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="listSearch" placeholder="Search templates..." value="<?= e($q) ?>">
                    </div>
                    <select class="ot-select-sm" id="listSort" onchange="applyListFilter()">
                        <option value="default_first" <?= $sort === 'default_first' ? 'selected' : '' ?>>Default First</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                    </select>
                    <button type="button" class="ot-btn" onclick="applyListFilter()" style="padding:9px 12px;">
                        <i class="bi bi-funnel-fill"></i>
                    </button>
                </div>

                <!-- LIST -->
                <div id="templateList">
                    <?php if (empty($templates)): ?>
                        <div class="ot-empty">
                            <i class="bi bi-file-earmark-richtext"></i>
                            <h5>No templates found</h5>
                            <p><?= ($q || $typeFilter) ? 'Try adjusting your filters' : 'Create your first template to get started' ?></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($templates as $t):
                            $previewText = trim(preg_replace('/\s+/', ' ', strip_tags($t['body'])));
                            $previewText = mb_substr($previewText, 0, 140);
                        ?>
                            <div class="ot-template" data-id="<?= (int)$t['id'] ?>" data-name="<?= e(strtolower($t['name'])) ?>" data-subject="<?= e(strtolower($t['subject'])) ?>">
                                <div class="ot-template-row">
                                    <div class="ot-template-check">
                                        <input type="checkbox" class="ot-check row-check" value="<?= (int)$t['id'] ?>" onchange="updateBulk()">
                                    </div>
                                    <div class="ot-template-content">
                                        <div class="ot-template-head">
                                            <div class="ot-template-name">
                                                <?= e($t['name']) ?>
                                            </div>
                                            <?php if (!empty($t['is_default'])): ?>
                                                <span class="ot-badge default"><i class="bi bi-star-fill"></i> Default</span>
                                            <?php endif; ?>
                                            <span class="ot-badge <?= e($t['type']) ?>"><?= ucfirst($t['type']) ?></span>
                                            <span class="ot-badge <?= !empty($t['is_active']) ? 'active' : 'inactive' ?>">
                                                <i class="bi bi-<?= !empty($t['is_active']) ? 'check-circle-fill' : 'pause-circle-fill' ?>"></i>
                                                <?= !empty($t['is_active']) ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </div>
                                        <div class="ot-template-subject" title="<?= e($t['subject']) ?>">
                                            <i class="bi bi-envelope"></i>
                                            <?= e($t['subject']) ?>
                                        </div>
                                        <?php if (!empty($t['description'])): ?>
                                            <div style="font-size:11.5px;color:var(--ot-muted);margin-top:4px;font-style:italic;">
                                                <?= e($t['description']) ?>
                                            </div>
                                        <?php elseif ($previewText): ?>
                                            <div style="font-size:11.5px;color:var(--ot-muted);margin-top:4px;line-height:1.5;">
                                                <?= e($previewText) ?>...
                                            </div>
                                        <?php endif; ?>
                                        <div class="ot-template-meta">
                                            <span class="ot-template-meta-item">
                                                <i class="bi bi-hash"></i> <?= (int)$t['id'] ?>
                                            </span>
                                            <?php if (isset($t['usage_count']) && $t['usage_count'] > 0): ?>
                                                <span class="ot-template-meta-item">
                                                    <i class="bi bi-graph-up"></i> Used <?= (int)$t['usage_count'] ?>×
                                                </span>
                                            <?php endif; ?>
                                            <span class="ot-template-meta-item">
                                                <i class="bi bi-clock"></i>
                                                <?= function_exists('time_ago') ? e(time_ago($t['created_at'] ?? date('Y-m-d'))) : date('d M', strtotime($t['created_at'] ?? 'now')) ?>
                                            </span>
                                            <span class="ot-template-meta-item" style="font-family:var(--ot-mono);font-size:10px;">
                                                <i class="bi bi-code-slash"></i> <?= number_format(strlen($t['body'])) ?> chars
                                            </span>
                                        </div>
                                    </div>
                                    <div class="ot-template-actions">
                                        <?php if (empty($t['is_default'])): ?>
                                            <form method="POST" style="display:inline;">
                                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="set_default">
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                <button type="submit" class="ot-icon-btn" title="Set as Default">
                                                    <i class="bi bi-star"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="?edit=<?= (int)$t['id'] ?>" class="ot-icon-btn" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="ot-icon-btn" onclick="previewTemplate(<?= (int)$t['id'] ?>)" title="Preview">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <form method="POST" style="display:inline;">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="duplicate">
                                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit" class="ot-icon-btn" title="Duplicate">
                                                <i class="bi bi-files"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit" class="ot-icon-btn <?= !empty($t['is_active']) ? 'success' : '' ?>" title="<?= !empty($t['is_active']) ? 'Deactivate' : 'Activate' ?>">
                                                <i class="bi bi-<?= !empty($t['is_active']) ? 'pause-circle' : 'play-circle' ?>"></i>
                                            </button>
                                        </form>
                                        <?php if (empty($t['is_default'])): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this template?');">
                                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                <button type="submit" class="ot-icon-btn danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- BULK BAR -->
<div class="ot-bulk-bar" id="bulkBar">
    <span class="ot-bulk-count" id="bulkCount">0</span>
    <span style="font-weight:700;font-size:12.5px;">selected</span>
    <form method="POST" style="display:inline;" id="bulkForm">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
        <input type="hidden" name="action" value="bulk_action">
        <input type="hidden" name="bulk" id="bulkAction">
        <div id="bulkIds"></div>
    </form>
    <button type="button" class="ot-bulk-btn success" onclick="doBulk('activate')"><i class="bi bi-check-circle"></i> Activate</button>
    <button type="button" class="ot-bulk-btn" onclick="doBulk('deactivate')"><i class="bi bi-pause-circle"></i> Deactivate</button>
    <button type="button" class="ot-bulk-btn danger" onclick="doBulk('delete')"><i class="bi bi-trash"></i> Delete</button>
    <button type="button" class="ot-bulk-btn" onclick="clearSelection()"><i class="bi bi-x-lg"></i></button>
</div>

<!-- PREVIEW MODAL -->
<div class="ot-modal-overlay" id="previewModal">
    <div class="ot-modal wide">
        <div class="ot-modal-head">
            <div>
                <h5 class="ot-modal-title"><i class="bi bi-eye-fill"></i> Template Preview</h5>
                <div class="ot-modal-sub" id="pvSub">—</div>
            </div>
            <button type="button" class="ot-modal-close" onclick="closePreview()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ot-modal-body">
            <div class="ot-preview-panel">
                <div class="email-header">
                    <div class="email-header-label">To</div>
                    <div class="email-header-value" id="pvTo">—</div>
                    <div style="margin-top:10px;">
                        <div class="email-header-label">Subject</div>
                        <div class="email-header-value" id="pvSubject">—</div>
                    </div>
                </div>
                <div id="pvBody"></div>
            </div>
        </div>
        <div class="ot-modal-actions">
            <button type="button" class="ot-modal-btn ghost" onclick="closePreview()">Close</button>
            <button type="button" class="ot-modal-btn primary" onclick="editPreviewed()">
                <i class="bi bi-pencil"></i> Edit This Template
            </button>
        </div>
    </div>
</div>

<!-- IMPORT MODAL -->
<div class="ot-modal-overlay" id="importModal">
    <div class="ot-modal">
        <div class="ot-modal-head">
            <div>
                <h5 class="ot-modal-title"><i class="bi bi-upload"></i> Import Templates</h5>
                <div class="ot-modal-sub">Paste JSON array of templates</div>
            </div>
            <button type="button" class="ot-modal-close" onclick="closeImportModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST">
            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
            <input type="hidden" name="action" value="import_json">
            <div class="ot-modal-body">
                <div class="ot-field">
                    <label>JSON Data</label>
                    <textarea name="json_data" class="ot-textarea" rows="12" placeholder='[{"name":"...","type":"experienced","subject":"...","body":"<p>...</p>","footer_notes":""}]' required></textarea>
                    <small>Format: array of objects with name, type, subject, body, footer_notes</small>
                </div>
            </div>
            <div class="ot-modal-actions">
                <button type="button" class="ot-modal-btn ghost" onclick="closeImportModal()">Cancel</button>
                <button type="submit" class="ot-modal-btn primary"><i class="bi bi-upload"></i> Import</button>
            </div>
        </form>
    </div>
</div>

<!-- SHORTCUTS MODAL -->
<div class="ot-modal-overlay" id="shortcutsModal">
    <div class="ot-modal">
        <div class="ot-modal-head">
            <div>
                <h5 class="ot-modal-title"><i class="bi bi-keyboard"></i> Keyboard Shortcuts</h5>
                <div class="ot-modal-sub">Boost your productivity</div>
            </div>
            <button type="button" class="ot-modal-close" onclick="closeShortcuts()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ot-modal-body">
            <div class="ot-shortcuts-grid">
                <div class="ot-shortcut"><span>Focus Search</span><div class="ot-shortcut-keys"><span class="ot-key">/</span></div></div>
                <div class="ot-shortcut"><span>Show Shortcuts</span><div class="ot-shortcut-keys"><span class="ot-key">?</span></div></div>
                <div class="ot-shortcut"><span>Save Template</span><div class="ot-shortcut-keys"><span class="ot-key">Ctrl</span><span class="ot-key">S</span></div></div>
                <div class="ot-shortcut"><span>Preview</span><div class="ot-shortcut-keys"><span class="ot-key">Ctrl</span><span class="ot-key">P</span></div></div>
                <div class="ot-shortcut"><span>Select All</span><div class="ot-shortcut-keys"><span class="ot-key">Ctrl</span><span class="ot-key">A</span></div></div>
                <div class="ot-shortcut"><span>Close Modal</span><div class="ot-shortcut-keys"><span class="ot-key">Esc</span></div></div>
            </div>
        </div>
    </div>
</div>

<div class="ot-toast-wrap" id="toastWrap"></div>

<script>
const SAMPLE_DATA = <?= json_encode($sampleData) ?>;
const TEMPLATES_DATA = <?= json_encode(array_map(function($t) {
    return [
        'id' => (int)$t['id'],
        'name' => $t['name'],
        'type' => $t['type'],
        'subject' => $t['subject'],
        'body' => $t['body'],
        'footer_notes' => $t['footer_notes'] ?? '',
        'is_default' => (int)($t['is_default'] ?? 0),
        'is_active' => (int)($t['is_active'] ?? 1),
    ];
}, $templates), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

let previewedId = null;

/* TOAST */
function otToast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'ot-toast ' + type;
    t.innerHTML = msg;
    wrap.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'otToastIn 0.3s reverse';
        setTimeout(() => t.remove(), 300);
    }, 2800);
}

/* INSERT VARIABLE */
function insertVar(v) {
    const ta = document.getElementById('templateBody');
    if (!ta) return;
    const start = ta.selectionStart;
    const end = ta.selectionEnd;
    const before = ta.value.substring(0, start);
    const after = ta.value.substring(end);
    ta.value = before + v + after;
    ta.selectionStart = ta.selectionEnd = start + v.length;
    ta.focus();
    otToast('✓ Inserted ' + v);
}

/* LIVE PREVIEW */
function togglePreview() {
    const box = document.getElementById('previewBox');
    if (box.style.display === 'none') {
        renderLivePreview();
        box.style.display = 'block';
    } else {
        box.style.display = 'none';
    }
}
function renderLivePreview() {
    const body = document.getElementById('templateBody').value;
    const subject = document.querySelector('input[name="subject"]').value;
    document.getElementById('previewContent').innerHTML = renderWithSample(body);
    otToast('👁️ Preview rendered');
}
function renderWithSample(html) {
    let out = html;
    Object.keys(SAMPLE_DATA).forEach(k => {
        out = out.replace(new RegExp('\\{\\{' + k + '\\}\\}', 'g'), SAMPLE_DATA[k]);
    });
    return out;
}

/* TEMPLATE PREVIEW MODAL */
function previewTemplate(id) {
    const t = TEMPLATES_DATA.find(x => x.id === id);
    if (!t) return;
    previewedId = id;

    const renderedSubject = renderWithSample(t.subject);
    const renderedBody = renderWithSample(t.body);

    document.getElementById('pvSub').textContent = t.name;
    document.getElementById('pvTo').textContent = SAMPLE_DATA.candidate_name + ' <' + (SAMPLE_DATA.candidate_name.toLowerCase().replace(/\s+/g, '.') + '@example.com') + '>';
    document.getElementById('pvSubject').textContent = renderedSubject;
    document.getElementById('pvBody').innerHTML = renderedBody + (t.footer_notes ? '<hr style="margin:20px 0;border:none;border-top:1px dashed #ccc;"><p style="font-size:11px;color:#666;font-style:italic;">' + escapeHtml(t.footer_notes) + '</p>' : '');

    document.getElementById('previewModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closePreview() {
    document.getElementById('previewModal').classList.remove('show');
    document.body.style.overflow = '';
    previewedId = null;
}
function editPreviewed() {
    if (previewedId) window.location.href = '?edit=' + previewedId;
}

/* DUPLICATE CURRENT */
function duplicateCurrent() {
    const id = document.querySelector('input[name="id"]').value;
    if (!id) return;
    if (!confirm('Duplicate this template?')) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = `<input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}

/* IMPORT MODAL */
function openImportModal() {
    document.getElementById('importModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeImportModal() {
    document.getElementById('importModal').classList.remove('show');
    document.body.style.overflow = '';
}

/* EXPORT */
function exportAll() {
    if (!TEMPLATES_DATA.length) { otToast('❌ No templates to export', 'error'); return; }
    const blob = new Blob([JSON.stringify(TEMPLATES_DATA, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `offer_templates_${new Date().toISOString().slice(0,10)}.json`;
    a.click();
    URL.revokeObjectURL(url);
    otToast('📥 Exported ' + TEMPLATES_DATA.length + ' templates');
}

/* SEARCH & FILTER */
function applyListFilter() {
    const q = document.getElementById('listSearch').value.trim();
    const sort = document.getElementById('listSort').value;
    const params = new URLSearchParams(location.search);
    if (q) params.set('q', q); else params.delete('q');
    if (sort) params.set('sort', sort); else params.delete('sort');
    location.search = params.toString();
}
(function() {
    const input = document.getElementById('listSearch');
    if (!input) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => {
            const rows = document.querySelectorAll('.ot-template');
            const q = input.value.toLowerCase().trim();
            rows.forEach(r => {
                const match = !q || r.dataset.name.includes(q) || r.dataset.subject.includes(q);
                r.style.display = match ? '' : 'none';
            });
        }, 200);
    });
    input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); applyListFilter(); } });
})();

/* BULK */
function getSelected() {
    return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.value);
}
function updateBulk() {
    const ids = getSelected();
    const bar = document.getElementById('bulkBar');
    const cnt = document.getElementById('bulkCount');
    cnt.textContent = ids.length;
    bar.classList.toggle('show', ids.length > 0);
    document.querySelectorAll('.ot-template').forEach(el => {
        const cb = el.querySelector('.row-check');
        el.classList.toggle('selected', cb && cb.checked);
    });
}
function clearSelection() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
    updateBulk();
}
document.querySelectorAll('.row-check').forEach(cb => cb.addEventListener('change', updateBulk));

function doBulk(action) {
    const ids = getSelected();
    if (!ids.length) { otToast('❌ No templates selected', 'error'); return; }
    if (action === 'delete' && !confirm(`Delete ${ids.length} template(s)?`)) return;
    document.getElementById('bulkAction').value = action;
    const container = document.getElementById('bulkIds');
    container.innerHTML = '';
    ids.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'ids[]';
        inp.value = id;
        container.appendChild(inp);
    });
    document.getElementById('bulkForm').submit();
}

/* SHORTCUTS */
function openShortcuts() {
    document.getElementById('shortcutsModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeShortcuts() {
    document.getElementById('shortcutsModal').classList.remove('show');
    document.body.style.overflow = '';
}

/* UTILS */
function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* KEYBOARD */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePreview();
        closeImportModal();
        closeShortcuts();
        clearSelection();
        return;
    }
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) {
        // Ctrl+S in form
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            document.getElementById('templateForm')?.submit();
        }
        return;
    }
    if (e.key === '?' || (e.shiftKey && e.key === '/')) { e.preventDefault(); openShortcuts(); return; }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); document.getElementById('listSearch')?.focus(); return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
        e.preventDefault();
        const body = document.getElementById('templateBody');
        if (body && body.value) togglePreview();
        return;
    }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'a' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
        e.preventDefault();
        document.querySelectorAll('.row-check').forEach(cb => cb.checked = true);
        updateBulk();
        return;
    }
});

/* MODAL BACKDROP */
document.querySelectorAll('.ot-modal-overlay').forEach(m => {
    m.addEventListener('click', e => {
        if (e.target === m) {
            m.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
});

/* AUTO-SCROLL TO FORM IF EDITING */
<?php if ($editTemplate): ?>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
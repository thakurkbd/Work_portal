<?php
/**
 * PDF Report Designer v2.0 — ADVANCED
 * Column merge, groups, conditional formatting, themes, presets, undo/redo
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}
$CURRENT_UID = current_user_id();
$isEmbedded = ($_GET['embed'] ?? '') === '1';
$reportReturnParams = array_intersect_key($_GET, array_flip(['from', 'to', 'month', 'year', 'department', 'status', 'search', 'view', 'tab']));
$reportReturnParams['auto_print'] = '1';
$reportAction = 'monthly_attendance-report_manage?' . http_build_query($reportReturnParams);

// ============================================================
// AUTO-CREATE TABLES
// ============================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `pdf_report_presets` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `preset_name` VARCHAR(120) NOT NULL,
            `category` VARCHAR(50) DEFAULT 'general',
            `tags` VARCHAR(200) DEFAULT NULL,
            `config_json` LONGTEXT NOT NULL,
            `is_default` TINYINT(1) DEFAULT 0,
            `created_by` INT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Auto-add new columns if missing
    $cols = $pdo->query("SHOW COLUMNS FROM pdf_report_presets")->fetchAll(PDO::FETCH_COLUMN);
    $cols = array_map('strtolower', $cols);
    if (!in_array('category', $cols)) {
        try { $pdo->exec("ALTER TABLE pdf_report_presets ADD COLUMN `category` VARCHAR(50) DEFAULT 'general'"); } catch (Exception $e) {}
    }
    if (!in_array('tags', $cols)) {
        try { $pdo->exec("ALTER TABLE pdf_report_presets ADD COLUMN `tags` VARCHAR(200) DEFAULT NULL"); } catch (Exception $e) {}
    }
} catch (Exception $e) {}

// ============================================================
// COLUMN DETECTION
// ============================================================
function getTableColumns($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[$c['Field']] = true;
        return $cache[$table] = $cols;
    } catch (Exception $e) { return $cache[$table] = []; }
}
$uCols = getTableColumns($pdo, 'users');
$aCols = getTableColumns($pdo, 'attendance');
function hc($c, $n) { return isset($c[$n]); }

$hasEmpCode  = hc($uCols, 'employee_code');
$hasDeptId   = hc($uCols, 'department_id');
$hasDesig    = hc($uCols, 'designation');
$hasLocation = hc($uCols, 'location');
$hasIsActive = hc($uCols, 'is_active');
$hasWorkingHours = hc($aCols, 'working_hours');
$hasNotes        = hc($aCols, 'notes');

// ============================================================
// PROJECT LOOKUP
// ============================================================
$PROJECT_BY_CODE = [
    'DIC-320' => 'Kisan Sarathi 2.0', 'DIC-542' => 'Kisan Sarathi 2.0', 'DIC-328' => 'Kisan Sarathi 2.0',
    'DIC-558' => 'Kisan Sarathi 2.0', 'DIC-451' => 'Kisan Sarathi 2.0', 'DIC-361' => 'Kisan Sarathi 2.0',
    'DIC-305' => 'Kisan Sarathi 2.0', 'DIC-578' => 'Kisan Sarathi 2.0', 'DIC-582' => 'Kisan Sarathi 2.0',
    'DIC-610' => 'Kisan Sarathi 2.0', 'DIC-541' => 'E-Saras', 'DIC-395' => 'E-Saras',
    'DIC-492' => 'E-Saras', 'DIC-431' => 'E-Saras', 'DIC-203' => 'MOT', 'DIC-455' => 'MOT',
    'DIC-458' => 'MOT', 'DIC-326' => 'MOT', 'DIC-R062' => 'MOT', 'DIC-449' => 'MOT',
    'DIC-440' => 'MOT', 'DIC-442' => 'MOT', 'DIC-499' => 'MOT', 'DIC-462' => 'MOT',
    'DIC-454' => 'MOT', 'DIC-423' => 'MOT', 'DIC-311' => 'MOT', 'DIC-416' => 'MOT',
    'DIC-318' => 'MOT', 'DIC-315' => 'MOT', 'DIC-366' => 'MOT', 'DIC-393' => 'MOT',
    'DIC-425' => 'MOT', 'DIC-430' => 'MOT', 'DIC-383' => 'MOT', 'DIC-456' => 'MOT',
    'DIC-443' => 'MOT', 'DIC-360' => 'MOT', 'DIC-357' => 'MOT', 'DIC-401' => 'MOT',
    'DIC-428' => 'MOT', 'DIC-307' => 'MOT', 'DIC-364' => 'MOT', 'DIC-420' => 'MOT',
    'DIC-595' => 'MOT', 'DIC-604' => 'MOT', 'DIC-583' => 'NCB Manas', 'DIC-457' => 'NCB Manas',
    'DIC-523' => 'NCB Manas', 'DIC-566' => 'NCB Manas', 'DIC-545' => 'NCB Manas',
    'DIC-485' => 'NCW', 'DIC-410' => 'NCW', 'DIC-374' => 'NCW', 'DIC-556' => 'NCW',
    'DIC-310' => 'NCW', 'DIC-415' => 'NCW', 'DIC-502' => 'MYBharat', 'DIC-498' => 'MYBharat',
    'DIC-501' => 'MYBharat', 'DIC-487' => 'MYBharat', 'DIC-504' => 'MYBharat',
    'DIC-507' => 'MYBharat', 'DIC-481' => 'MYBharat', 'DIC-479' => 'MYBharat',
    'DIC-510' => 'MYBharat', 'DIC-483' => 'MYBharat', 'DIC-490' => 'MYBharat',
    'DIC-540' => 'MYBharat', 'DIC-538' => 'MYBharat', 'DIC-NeGD-080' => 'MYBharat',
    'DIC-NeGD-229' => 'MYBharat', 'DIC-589' => 'MYBharat', 'DIC-323' => 'MYBharat',
    'DIC-306' => 'MYBharat', 'DIC-543' => 'MYBharat', 'DIC-544' => 'MYBharat',
    'DIC-525' => 'MYBharat', 'DIC-527' => 'MYBharat', 'DIC-614' => 'MYBharat',
    'DIC-616' => 'MYBharat', 'DIC-617' => 'MYBharat', 'DIC-619' => 'MYBharat',
    'DIC-613' => 'MYBharat', 'DIC-624' => 'E-Saras', 'DIC-625' => 'NCW',
    'DIC-626' => 'Kisan Sarathi 2.0', 'DIC-621' => 'Manas', 'DIC-622' => 'Kisan Sarathi 2.0',
];

// ============================================================
// DEFAULT CONFIG
// ============================================================
function pdf_default_config() {
    return [
        'report_title'    => 'DIC OFFICE — MONTHLY ATTENDANCE SHEET',
        'report_subtitle' => 'Monthly Attendance Report',
        'company_name'    => 'DIC Office',
        'logo_url'        => '',
        'show_logo'       => true,
        'show_generated_at' => true,
        'show_signatures' => true,
        'signature1'      => 'Prepared By',
        'signature2'      => 'Verified By',
        'signature3'      => 'Approved By',
        'footer_text'     => 'This is a computer-generated report.',
        'watermark_text'  => 'CONFIDENTIAL',
        'show_watermark'  => false,
        'paper_size'      => 'A4',
        'paper_orientation' => 'landscape',
        'margin_top'      => 8,
        'margin_bottom'   => 10,
        'margin_left'     => 6,
        'margin_right'    => 6,
        'font_size'       => 8,
        'font_family'     => 'Arial',
        'density'         => 'normal',
        'header_bg'       => '#f0f4f8',
        'header_text'     => '#1B365D',
        'vertical_labels' => false,
        'label_height'    => 0,
        'show_summary'    => false,
        'multi_page'      => false,
        'columns' => [
            ['id' => 'sno',         'label' => 'S.No',         'enabled' => true,  'width' => 24, 'align' => 'center'],
            ['id' => 'project',     'label' => 'Project',      'enabled' => true,  'width' => 70, 'align' => 'left'],
            ['id' => 'name',        'label' => 'Employee Name','enabled' => true,  'width' => 160,'align' => 'left'],
            ['id' => 'designation', 'label' => 'Designation',  'enabled' => true,  'width' => 150,'align' => 'left'],
            ['id' => 'location',    'label' => 'Location',     'enabled' => true,  'width' => 60, 'align' => 'left'],
        ],
        'merged_columns' => [],
        'column_groups' => [
            // ['id' => 'grp1', 'label' => 'Employee Info', 'columns' => ['sno','name'], 'bg' => '#e2e8f0']
        ],
        'conditional_rules' => [
            // ['id' => 'rule1', 'match' => 'equals', 'value' => 'A', 'bg' => '#fee2e2', 'fg' => '#dc2626', 'bold' => true]
        ],
        'status_colors' => [
            'P'         => ['bg' => '#ecfdf5', 'fg' => '#000000'],
            'A'         => ['bg' => '#fef2f2', 'fg' => '#b91c1c'],
            'L'         => ['bg' => '#f5f3ff', 'fg' => '#6d28d9'],
            'WFH'       => ['bg' => '#f0f9ff', 'fg' => '#0369a1'],
            'HD'        => ['bg' => '#ecfeff', 'fg' => '#0e7490'],
            'HO'        => ['bg' => '#fed7aa', 'fg' => '#9a3412'],
            'SATURDAY'  => ['bg' => '#fef3c7', 'fg' => '#b45309'],
            'SUNDAY'    => ['bg' => '#fecaca', 'fg' => '#991b1b'],
            'WEEKEND'   => ['bg' => '#fee2e2', 'fg' => '#991b1b'],
        ],
    ];
}

// ============================================================
// COLOR THEMES
// ============================================================
function pdf_themes() {
    return [
        'default' => ['label' => 'Classic Blue', 'header_bg' => '#f0f4f8', 'header_text' => '#1B365D'],
        'modern'  => ['label' => 'Modern Gray',  'header_bg' => '#e5e7eb', 'header_text' => '#111827'],
        'green'   => ['label' => 'Forest Green', 'header_bg' => '#d1fae5', 'header_text' => '#065f46'],
        'purple'  => ['label' => 'Royal Purple', 'header_bg' => '#ede9fe', 'header_text' => '#5b21b6'],
        'rose'    => ['label' => 'Warm Rose',    'header_bg' => '#fce7f3', 'header_text' => '#9d174d'],
        'amber'   => ['label' => 'Amber Gold',   'header_bg' => '#fef3c7', 'header_text' => '#92400e'],
        'slate'   => ['label' => 'Slate Dark',   'header_bg' => '#1e293b', 'header_text' => '#ffffff'],
    ];
}

// ============================================================
// SAVE PRESET
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_preset') {
    header('Content-Type: application/json');
    try {
        $name = trim($_POST['preset_name'] ?? '');
        $config = $_POST['config_json'] ?? '{}';
        $category = trim($_POST['category'] ?? 'general');
        $tags = trim($_POST['tags'] ?? '');
        if (!$name) throw new Exception('Preset name required');
        if (!is_array(json_decode($config, true))) throw new Exception('Invalid config');
        $stmt = $pdo->prepare("INSERT INTO pdf_report_presets (preset_name, category, tags, config_json, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $tags, $config, $CURRENT_UID]);
        echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Preset saved']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// UPDATE PRESET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_preset') {
    header('Content-Type: application/json');
    try {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['preset_name'] ?? '');
        $config = $_POST['config_json'] ?? '{}';
        $category = trim($_POST['category'] ?? 'general');
        $tags = trim($_POST['tags'] ?? '');
        if (!$id) throw new Exception('Invalid ID');
        $pdo->prepare("UPDATE pdf_report_presets SET preset_name = ?, category = ?, tags = ?, config_json = ? WHERE id = ?")
            ->execute([$name, $category, $tags, $config, $id]);
        echo json_encode(['success' => true, 'message' => 'Preset updated']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// DELETE PRESET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_preset') {
    header('Content-Type: application/json');
    try {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM pdf_report_presets WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Preset deleted']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// SET DEFAULT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_default') {
    header('Content-Type: application/json');
    try {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->exec("UPDATE pdf_report_presets SET is_default = 0");
        $pdo->prepare("UPDATE pdf_report_presets SET is_default = 1 WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Default set']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// LOAD PRESETS
// ============================================================
$presets = [];
try {
    $presets = $pdo->query("SELECT * FROM pdf_report_presets ORDER BY is_default DESC, updated_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ============================================================
// LOAD ACTIVE PRESET
// ============================================================
$hasSessionConfig = is_array($_SESSION['pdf_config'] ?? null);
$activeConfig = array_merge(pdf_default_config(), $hasSessionConfig ? $_SESSION['pdf_config'] : []);
$activePresetId = (int)($_GET['preset_id'] ?? 0);
if ($activePresetId) {
    foreach ($presets as $p) {
        if ((int)$p['id'] === $activePresetId) {
            $decoded = json_decode($p['config_json'], true);
            if (is_array($decoded)) $activeConfig = array_merge($activeConfig, $decoded);
            break;
        }
    }
} elseif (!$hasSessionConfig) {
    foreach ($presets as $p) {
        if (!empty($p['is_default'])) {
            $decoded = json_decode($p['config_json'], true);
            if (is_array($decoded)) $activeConfig = array_merge($activeConfig, $decoded);
            $activePresetId = (int)$p['id'];
            break;
        }
    }
}
if ($isEmbedded) {
    if (empty(trim((string)($activeConfig['report_title'] ?? ''))) || $activeConfig['report_title'] === 'DIC OFFICE — MONTHLY ATTENDANCE SHEET') {
        $activeConfig['report_title'] = 'Monthly Status Report (Summary Report)';
    }
    if (empty(trim((string)($activeConfig['report_subtitle'] ?? ''))) || $activeConfig['report_subtitle'] === 'Monthly Attendance Report') {
        $activeConfig['report_subtitle'] = 'Monthly Attendance Summary';
    }
    if (empty(trim((string)($activeConfig['company_name'] ?? ''))) || $activeConfig['company_name'] === 'DIC Office') {
        $activeConfig['company_name'] = 'Digital India Corporation';
    }
    $activeConfig['paper_size'] = 'A4';
    $activeConfig['paper_orientation'] = 'landscape';
}

// ============================================================
// SAMPLE DATA (real employees)
// ============================================================
$sampleEmployees = [];
try {
    $sql = "SELECT u.id, u.full_name, u.email";
    if ($hasEmpCode)  $sql .= ", u.employee_code";
    if ($hasDesig)    $sql .= ", u.designation";
    if ($hasLocation) $sql .= ", u.location";
    $sql .= " FROM users u WHERE u.is_active = 1 AND u.deleted_at IS NULL ORDER BY u.full_name LIMIT 15";
    $sampleEmployees = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Get all distinct project names from master
$allProjects = array_values(array_unique(array_values($PROJECT_BY_CODE)));
sort($allProjects);

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/pdf_report.css">

<div class="dr-page<?= $isEmbedded ? ' dr-embedded' : '' ?>">
<div class="dr-wrap">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="dr-hero">
        <div class="dr-hero-inner">
            <div>
                <h1>🎨 PDF Report Designer v2.0</h1>
                <p>Columns • Merge • Groups • Themes • Conditional Formatting • Presets • Live Preview</p>
            </div>
            <div class="dr-hero-actions">
                <a href="monthly_attendance-report_manage.php" class="dr-hero-btn">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <button type="button" class="dr-hero-btn" onclick="undo()" title="Undo (Ctrl+Z)">
                    <i class="bi bi-arrow-counterclockwise"></i> Undo
                </button>
                <button type="button" class="dr-hero-btn" onclick="redo()" title="Redo (Ctrl+Y)">
                    <i class="bi bi-arrow-clockwise"></i> Redo
                </button>
                <button type="button" class="dr-hero-btn" onclick="resetConfig()">
                    <i class="bi bi-arrow-repeat"></i> Reset
                </button>
                <button type="button" class="dr-hero-btn" onclick="exportConfig()">
                    <i class="bi bi-download"></i> Export
                </button>
                <button type="button" class="dr-hero-btn" onclick="openImportModal()">
                    <i class="bi bi-upload"></i> Import
                </button>
                <button type="button" class="dr-hero-btn primary" onclick="generatePDF()">
                    <i class="bi bi-file-earmark-pdf-fill"></i> Generate PDF
                </button>
            </div>
        </div>
    </div>

    <div class="dr-layout">

        <!-- LEFT: SETTINGS -->
        <div class="dr-panel-col">

            <!-- PRESETS -->
            <div class="dr-panel">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-bookmarks-fill"></i> Presets (<?= count($presets) ?>)</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <div class="dr-field">
                        <input type="text" class="dr-input" id="presetSearch" placeholder="🔍 Search presets...">
                    </div>
                    <div id="presetList">
                        <?php if (empty($presets)): ?>
                            <div class="dr-empty" style="padding:20px;">
                                <i class="bi bi-inbox"></i>
                                <p style="font-size:12px;">No presets yet</p>
                            </div>
                        <?php else: foreach ($presets as $p): ?>
                            <div class="dr-preset-item <?= (int)$p['id'] === $activePresetId ? 'active' : '' ?>"
                                 data-name="<?= e(strtolower($p['preset_name'])) ?>"
                                 data-cat="<?= e(strtolower($p['category'] ?? 'general')) ?>">
                                <div class="dr-preset-info">
                                    <div class="dr-preset-name">
                                        <?= e($p['preset_name']) ?>
                                        <?php if ($p['is_default']): ?><span class="dr-preset-badge">★</span><?php endif; ?>
                                        <?php if (!empty($p['category']) && $p['category'] !== 'general'): ?>
                                            <span class="dr-preset-cat"><?= e($p['category']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dr-preset-meta"><?= date('d M Y H:i', strtotime($p['updated_at'] ?? $p['created_at'])) ?></div>
                                </div>
                                <div class="dr-preset-actions">
                                    <button type="button" class="dr-preset-btn" onclick="loadPreset(<?= (int)$p['id'] ?>)" title="Load"><i class="bi bi-box-arrow-in-down"></i></button>
                                    <button type="button" class="dr-preset-btn" onclick="setDefaultPreset(<?= (int)$p['id'] ?>)" title="Set Default"><i class="bi bi-star"></i></button>
                                    <button type="button" class="dr-preset-btn danger" onclick="deletePreset(<?= (int)$p['id'] ?>, '<?= e(addslashes($p['preset_name'])) ?>')" title="Delete"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <div style="margin-top:12px;">
                        <input type="text" class="dr-input" id="newPresetName" placeholder="Preset name..." style="margin-bottom:6px;">
                        <div class="dr-grid-2" style="margin-bottom:6px;">
                            <select class="dr-select" id="newPresetCategory">
                                <option value="general">General</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="project">Project-wise</option>
                                <option value="detailed">Detailed</option>
                                <option value="compact">Compact</option>
                            </select>
                            <input type="text" class="dr-input" id="newPresetTags" placeholder="Tags (comma)">
                        </div>
                        <button type="button" class="dr-btn primary full" onclick="savePreset()">
                            <i class="bi bi-save"></i> Save as Preset
                        </button>
                    </div>
                </div>
            </div>

            <!-- THEMES -->
            <div class="dr-panel">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-palette-fill"></i> Quick Themes</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <div class="dr-theme-grid" id="themeGrid"></div>
                </div>
            </div>

            <!-- COLUMNS -->
            <div class="dr-panel">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-layout-three-columns"></i> Columns</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <p style="font-size:11.5px;color:var(--dr-muted);margin:0 0 12px;">
                        <i class="bi bi-info-circle"></i> Drag <i class="bi bi-list"></i> to reorder. Toggle to show/hide.
                    </p>
                    <div class="dr-col-list" id="colList"></div>
                    <button type="button" class="dr-btn full" onclick="addCustomColumn()" style="margin-top:12px;">
                        <i class="bi bi-plus-circle"></i> Add Custom Column
                    </button>
                </div>
            </div>

            <!-- MERGED COLUMNS -->
            <div class="dr-panel">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-intersect"></i> Merged Columns</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <p style="font-size:11.5px;color:var(--dr-muted);margin:0 0 12px;">
                        <i class="bi bi-info-circle"></i> Merge multiple columns into one.
                    </p>
                    <div id="mergeList"></div>
                    <button type="button" class="dr-btn full" onclick="openMergeModal()">
                        <i class="bi bi-plus-circle"></i> Create Merge
                    </button>
                </div>
            </div>

            <!-- COLUMN GROUPS -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-columns-gap"></i> Column Groups</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <p style="font-size:11.5px;color:var(--dr-muted);margin:0 0 12px;">
                        <i class="bi bi-info-circle"></i> Group columns with a header spanning across them.
                    </p>
                    <div id="groupList"></div>
                    <button type="button" class="dr-btn full" onclick="addColumnGroup()">
                        <i class="bi bi-plus-circle"></i> Add Group
                    </button>
                </div>
            </div>

            <!-- CONDITIONAL FORMATTING -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-magic"></i> Conditional Formatting</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <p style="font-size:11.5px;color:var(--dr-muted);margin:0 0 12px;">
                        <i class="bi bi-info-circle"></i> Auto-color cells based on rules.
                    </p>
                    <div id="ruleList"></div>
                    <button type="button" class="dr-btn full" onclick="addRule()">
                        <i class="bi bi-plus-circle"></i> Add Rule
                    </button>
                </div>
            </div>

            <!-- HEADER & TITLE -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-type-h1"></i> Header & Title</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <div class="dr-field"><label class="dr-label">Main Title</label><input type="text" class="dr-input" id="cfg_report_title"></div>
                    <div class="dr-field"><label class="dr-label">Subtitle</label><input type="text" class="dr-input" id="cfg_report_subtitle"></div>
                    <div class="dr-field"><label class="dr-label">Company Name</label><input type="text" class="dr-input" id="cfg_company_name"></div>
                    <div class="dr-field"><label class="dr-label">Logo URL</label><input type="text" class="dr-input" id="cfg_logo_url" placeholder="https://..."></div>
                    <div class="dr-grid-2">
                        <div class="dr-field">
                            <label class="dr-label">Header BG</label>
                            <div class="dr-color-row"><input type="color" class="dr-color-input" id="cfg_header_bg"><input type="text" class="dr-input" id="cfg_header_bg_text" readonly></div>
                        </div>
                        <div class="dr-field">
                            <label class="dr-label">Header Text</label>
                            <div class="dr-color-row"><input type="color" class="dr-color-input" id="cfg_header_text"><input type="text" class="dr-input" id="cfg_header_text_text" readonly></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PAPER & LAYOUT -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-file-earmark"></i> Paper & Layout</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <div class="dr-grid-2">
                        <div class="dr-field"><label class="dr-label">Paper Size</label>
                            <select class="dr-select" id="cfg_paper_size">
                                <option value="A4">A4</option><option value="A3">A3</option>
                                <option value="Letter">Letter</option><option value="Legal">Legal</option>
                            </select>
                        </div>
                        <div class="dr-field"><label class="dr-label">Orientation</label>
                            <select class="dr-select" id="cfg_paper_orientation">
                                <option value="landscape">Landscape</option><option value="portrait">Portrait</option>
                            </select>
                        </div>
                    </div>
                    <div class="dr-grid-2">
                        <div class="dr-field"><label class="dr-label">Font Size (px)</label><input type="number" class="dr-input" id="cfg_font_size" min="5" max="16" step="0.5"></div>
                        <div class="dr-field"><label class="dr-label">Font Family</label>
                            <select class="dr-select" id="cfg_font_family">
                                <option value="Arial">Arial</option>
                                <option value="Helvetica">Helvetica</option>
                                <option value="Times New Roman">Times New Roman</option>
                                <option value="Georgia">Georgia</option>
                                <option value="Verdana">Verdana</option>
                                <option value="Tahoma">Tahoma</option>
                                <option value="Calibri">Calibri</option>
                            </select>
                        </div>
                    </div>
                    <div class="dr-grid-3">
                        <div class="dr-field"><label class="dr-label">Top</label><input type="number" class="dr-input" id="cfg_margin_top" min="0" max="30"></div>
                        <div class="dr-field"><label class="dr-label">Bottom</label><input type="number" class="dr-input" id="cfg_margin_bottom" min="0" max="30"></div>
                        <div class="dr-field"><label class="dr-label">Left</label><input type="number" class="dr-input" id="cfg_margin_left" min="0" max="30"></div>
                    </div>
                    <div class="dr-grid-3">
                        <div class="dr-field"><label class="dr-label">Right</label><input type="number" class="dr-input" id="cfg_margin_right" min="0" max="30"></div>
                        <div class="dr-field"><label class="dr-label">Watermark</label><input type="text" class="dr-input" id="cfg_watermark_text"></div>
                        <div class="dr-field"><label class="dr-label">Density</label>
                            <select class="dr-select" id="cfg_density">
                                <option value="compact">Compact</option>
                                <option value="normal">Normal</option>
                                <option value="relaxed">Relaxed</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATUS COLORS -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-palette"></i> Status Colors</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <div id="statusColorsList"></div>
                </div>
            </div>

            <!-- OPTIONS -->
            <div class="dr-panel collapsed">
                <div class="dr-panel-head" onclick="togglePanel(this)">
                    <h5 class="dr-panel-title"><i class="bi bi-toggles"></i> Options</h5>
                    <i class="bi bi-chevron-down dr-panel-toggle"></i>
                </div>
                <div class="dr-panel-body">
                    <label class="dr-toggle"><input type="checkbox" id="cfg_show_logo"><span class="dr-toggle-track"></span><span>Show Logo</span></label>
                    <label class="dr-toggle"><input type="checkbox" id="cfg_show_generated_at"><span class="dr-toggle-track"></span><span>Show Generated Timestamp</span></label>
                    <label class="dr-toggle"><input type="checkbox" id="cfg_show_signatures"><span class="dr-toggle-track"></span><span>Show Signatures</span></label>
                    <label class="dr-toggle"><input type="checkbox" id="cfg_show_watermark"><span class="dr-toggle-track"></span><span>Show Watermark</span></label>
                    <label class="dr-toggle"><input type="checkbox" id="cfg_show_summary"><span class="dr-toggle-track"></span><span>Show Summary (P/A/L/W totals)</span></label>
                    <input type="hidden" id="cfg_vertical_labels" value="0">
                    <div class="dr-field" style="margin-top:10px;">
                        <label class="dr-label">Footer Text</label>
                        <textarea class="dr-textarea" id="cfg_footer_text"></textarea>
                    </div>
                    <div class="dr-grid-3">
                        <div class="dr-field"><label class="dr-label">Sig 1</label><input type="text" class="dr-input" id="cfg_signature1"></div>
                        <div class="dr-field"><label class="dr-label">Sig 2</label><input type="text" class="dr-input" id="cfg_signature2"></div>
                        <div class="dr-field"><label class="dr-label">Sig 3</label><input type="text" class="dr-input" id="cfg_signature3"></div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT: LIVE PREVIEW -->
        <div class="dr-preview-col">
            <div class="dr-preview-wrap">
                <div class="dr-preview-head">
                    <h5 class="dr-preview-title"><i class="bi bi-eye-fill"></i> Live Preview</h5>
                    <div class="dr-preview-actions">
                        <div class="dr-zoom-group">
                            <button type="button" class="dr-zoom-btn" onclick="setZoom(50)">50%</button>
                            <button type="button" class="dr-zoom-btn" onclick="setZoom(75)">75%</button>
                            <button type="button" class="dr-zoom-btn active" onclick="setZoom(100)">100%</button>
                            <button type="button" class="dr-zoom-btn" onclick="setZoom(125)">125%</button>
                            <button type="button" class="dr-zoom-btn" onclick="setZoom(150)">150%</button>
                        </div>
                        <button type="button" class="dr-btn sm" onclick="printPreview()" title="Print preview">
                            <i class="bi bi-printer"></i>
                        </button>
                    </div>
                </div>
                <div class="dr-preview-area" id="previewArea">
                    <div class="dr-pdf-paper" id="pdfPaper"></div>
                </div>
            </div>
        </div>

    </div>

</div>
</div>

<!-- MERGE MODAL -->
<div class="dr-modal-overlay" id="mergeModal">
    <div class="dr-modal">
        <div class="dr-modal-head">
            <h5 class="dr-modal-title"><i class="bi bi-intersect"></i> Create Merged Column</h5>
            <button type="button" class="dr-modal-close" onclick="closeMergeModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="dr-modal-body">
            <div class="dr-field">
                <label class="dr-label">Merged Column Label</label>
                <input type="text" class="dr-input" id="mergeLabel" placeholder="e.g. S.No / Project">
            </div>
            <div class="dr-field">
                <label class="dr-label">Select columns to merge (min 2)</label>
                <input type="text" class="dr-merge-search" id="mergeSearch" placeholder="🔍 Filter...">
                <div id="mergeOptionsList" style="max-height:300px;overflow-y:auto;"></div>
            </div>
            <div id="mergeOrderPreview"></div>
        </div>
        <div class="dr-modal-actions">
            <button type="button" class="dr-modal-btn ghost" onclick="closeMergeModal()">Cancel</button>
            <button type="button" class="dr-modal-btn primary" onclick="applyMerge()">
                <i class="bi bi-check-lg"></i> Create Merge
            </button>
        </div>
    </div>
</div>

<!-- IMPORT MODAL -->
<div class="dr-modal-overlay" id="importModal">
    <div class="dr-modal">
        <div class="dr-modal-head">
            <h5 class="dr-modal-title"><i class="bi bi-upload"></i> Import Configuration</h5>
            <button type="button" class="dr-modal-close" onclick="closeImportModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="dr-modal-body">
            <div class="dr-field">
                <label class="dr-label">Paste JSON config</label>
                <textarea class="dr-textarea" id="importJson" placeholder='{"report_title": "...", ...}' style="min-height:200px;font-family:monospace;font-size:11.5px;"></textarea>
            </div>
            <div class="dr-field">
                <label class="dr-label">Or upload .json file</label>
                <input type="file" id="importFile" accept=".json" class="dr-input">
            </div>
        </div>
        <div class="dr-modal-actions">
            <button type="button" class="dr-modal-btn ghost" onclick="closeImportModal()">Cancel</button>
            <button type="button" class="dr-modal-btn primary" onclick="applyImport()">
                <i class="bi bi-check-lg"></i> Import
            </button>
        </div>
    </div>
</div>

<!-- Hidden form for PDF -->
<form method="POST" action="<?= e($reportAction) ?>" id="pdfForm" target="_blank" data-embedded="<?= $isEmbedded ? '1' : '0' ?>" style="display:none;">
    <input type="hidden" name="action" value="save_pdf_config">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
    <input type="hidden" name="pdf_config" id="pdfConfigInput">
</form>

<div class="dr-toast" id="drToast"></div>

<!-- KEYBOARD HINT -->
<div class="dr-kbd-hint">
    <span class="dr-kbd">Ctrl+S</span> Save
    <span class="dr-kbd">Ctrl+Z</span> Undo
    <span class="dr-kbd">Ctrl+Y</span> Redo
    <span class="dr-kbd">Ctrl+P</span> Print
</div>

<script>
/* ============================================================
   PDF REPORT DESIGNER v2.0 — SCRIPT
   ============================================================ */

const DEFAULT_CONFIG = <?= json_encode(pdf_default_config()) ?>;
let CONFIG = <?= json_encode($activeConfig) ?>;
const SAMPLE_EMPLOYEES = <?= json_encode($sampleEmployees) ?>;
const PROJECT_BY_CODE = <?= json_encode($PROJECT_BY_CODE) ?>;
const ALL_PROJECTS = <?= json_encode($allProjects) ?>;
const THEMES = <?= json_encode(pdf_themes()) ?>;
const ACTIVE_PRESET_ID = <?= (int)$activePresetId ?>;

let historyStack = [];
let historyIndex = -1;
let isApplyingHistory = false;

/* ============================================================
   HELPERS
   ============================================================ */
function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}
function escapeAttr(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function drToast(msg) {
    const t = document.getElementById('drToast');
    t.innerHTML = msg;
    t.classList.add('show');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2400);
}

/* ============================================================
   HISTORY (Undo/Redo)
   ============================================================ */
function pushHistory() {
    if (isApplyingHistory) return;
    historyStack = historyStack.slice(0, historyIndex + 1);
    historyStack.push(JSON.stringify(CONFIG));
    if (historyStack.length > 30) historyStack.shift();
    historyIndex = historyStack.length - 1;
}
function undo() {
    if (historyIndex <= 0) { drToast('⏪ Nothing to undo'); return; }
    historyIndex--;
    isApplyingHistory = true;
    CONFIG = JSON.parse(historyStack[historyIndex]);
    initUI();
    isApplyingHistory = false;
    drToast('⏪ Undo');
}
function redo() {
    if (historyIndex >= historyStack.length - 1) { drToast('⏩ Nothing to redo'); return; }
    historyIndex++;
    isApplyingHistory = true;
    CONFIG = JSON.parse(historyStack[historyIndex]);
    initUI();
    isApplyingHistory = false;
    drToast('⏩ Redo');
}

/* ============================================================
   PANEL TOGGLE
   ============================================================ */
function togglePanel(headEl) {
    headEl.parentElement.classList.toggle('collapsed');
}

/* ============================================================
   COLUMNS EDITOR
   ============================================================ */
let draggedColIdx = null;

function renderColumns() {
    const list = document.getElementById('colList');
    list.innerHTML = '';
    CONFIG.columns.forEach((col, idx) => {
        const item = document.createElement('div');
        item.className = 'dr-col-item' + (col.enabled ? '' : ' disabled');
        item.draggable = true;
        item.dataset.idx = idx;
        item.innerHTML = `
            <div class="dr-drag-handle"><i class="bi bi-list"></i></div>
            <div>
                <input type="text" value="${escapeAttr(col.label)}" data-field="label" data-idx="${idx}" placeholder="Label">
                <div style="font-size:9.5px;color:var(--dr-muted-2);margin-top:2px;font-family:monospace;">${escapeHtml(col.id)}</div>
            </div>
            <input type="number" value="${col.width}" data-field="width" data-idx="${idx}" min="20" max="400" title="Width px">
            <select data-field="align" data-idx="${idx}">
                <option value="left" ${col.align==='left'?'selected':''}>L</option>
                <option value="center" ${col.align==='center'?'selected':''}>C</option>
                <option value="right" ${col.align==='right'?'selected':''}>R</option>
            </select>
            <div style="display:flex;flex-direction:column;gap:2px;align-items:center;">
                <input type="checkbox" class="dr-col-check" ${col.enabled?'checked':''} data-field="enabled" data-idx="${idx}" title="Enable">
                ${!isSystemColumn(col.id) ? `<button type="button" class="dr-col-del" onclick="removeColumn(${idx})" title="Delete" style="font-size:11px;"><i class="bi bi-x"></i></button>` : ''}
            </div>
        `;

        item.addEventListener('dragstart', e => { draggedColIdx = idx; item.classList.add('dragging'); });
        item.addEventListener('dragend', () => {
            item.classList.remove('dragging');
            document.querySelectorAll('.dr-col-item').forEach(i => i.classList.remove('drag-over'));
        });
        item.addEventListener('dragover', e => { e.preventDefault(); item.classList.add('drag-over'); });
        item.addEventListener('dragleave', () => item.classList.remove('drag-over'));
        item.addEventListener('drop', e => {
            e.preventDefault();
            item.classList.remove('drag-over');
            if (draggedColIdx === null || draggedColIdx === idx) return;
            pushHistory();
            const moved = CONFIG.columns.splice(draggedColIdx, 1)[0];
            CONFIG.columns.splice(idx, 0, moved);
            draggedColIdx = null;
            renderColumns();
            updatePreview();
        });

        list.appendChild(item);
    });

    list.querySelectorAll('input, select').forEach(el => {
        el.addEventListener('change', e => {
            const idx = parseInt(e.target.dataset.idx);
            const field = e.target.dataset.field;
            if (!field || isNaN(idx)) return;
            pushHistory();
            if (field === 'enabled') {
                CONFIG.columns[idx][field] = e.target.checked;
                e.target.closest('.dr-col-item').classList.toggle('disabled', !e.target.checked);
            } else if (field === 'width') {
                CONFIG.columns[idx][field] = parseInt(e.target.value) || 60;
            } else {
                CONFIG.columns[idx][field] = e.target.value;
            }
            updatePreview();
        });
    });
}

function isSystemColumn(id) {
    return ['sno','project','name','designation','location'].includes(id);
}

function addCustomColumn() {
    const label = prompt('Column label:', 'Custom');
    if (!label) return;
    const source = prompt('Data source:\nemp_code, email, project, name, designation, location, blank', 'blank');
    pushHistory();
    CONFIG.columns.push({
        id: 'custom_' + Date.now(),
        label: label,
        enabled: true,
        width: 80,
        align: 'center',
        custom: true,
        source: (source || 'blank').trim()
    });
    renderColumns();
    updatePreview();
    drToast('✅ Custom column added');
}

function removeColumn(idx) {
    if (!confirm('Remove this column?')) return;
    pushHistory();
    CONFIG.columns.splice(idx, 1);
    renderColumns();
    updatePreview();
}

/* ============================================================
   MERGE EDITOR
   ============================================================ */
function renderMerges() {
    const list = document.getElementById('mergeList');
    list.innerHTML = '';
    if (!CONFIG.merged_columns || CONFIG.merged_columns.length === 0) {
        list.innerHTML = `<div style="padding:16px;text-align:center;font-size:12px;color:var(--dr-muted-2);">
            <i class="bi bi-intersect" style="font-size:28px;display:block;margin-bottom:6px;opacity:0.3;"></i>
            No merged columns
        </div>`;
        return;
    }
    CONFIG.merged_columns.forEach((m, idx) => {
        const item = document.createElement('div');
        item.className = 'dr-merge-item';
        item.innerHTML = `
            <div class="dr-merge-head">
                <div class="dr-merge-title"><i class="bi bi-intersect"></i> ${escapeHtml(m.label || 'Merged')}</div>
                <button type="button" class="dr-preset-btn danger" onclick="removeMerge(${idx})" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <div class="dr-merge-sources">
                ${(m.merges || []).map(s => `<span class="dr-merge-chip">${escapeHtml(s)}</span>`).join('')}
            </div>
            <label style="display:flex;align-items:center;gap:6px;margin-top:8px;font-size:12px;font-weight:700;cursor:pointer;">
                <input type="checkbox" ${m.enabled?'checked':''} onchange="toggleMerge(${idx}, this.checked)">
                Enable
            </label>
            <div class="dr-field" style="margin-top:8px;">
                <label class="dr-label">Width (px)</label>
                <input type="number" class="dr-input" value="${m.width || 90}" min="20" max="400" onchange="setMergeWidth(${idx}, this.value)">
            </div>
        `;
        list.appendChild(item);
    });
}

function toggleMerge(idx, val) {
    pushHistory();
    CONFIG.merged_columns[idx].enabled = val;
    updatePreview();
}
function setMergeWidth(idx, val) {
    pushHistory();
    CONFIG.merged_columns[idx].width = parseInt(val) || 90;
    updatePreview();
}
function removeMerge(idx) {
    if (!confirm('Remove this merged column?')) return;
    pushHistory();
    CONFIG.merged_columns.splice(idx, 1);
    renderMerges();
    updatePreview();
}

let mergeSelectedSources = [];
function openMergeModal() {
    mergeSelectedSources = [];
    document.getElementById('mergeLabel').value = '';
    document.getElementById('mergeSearch').value = '';
    renderMergeOptions();
    updateMergeOrderPreview();
    document.getElementById('mergeModal').classList.add('show');
}
function closeMergeModal() {
    document.getElementById('mergeModal').classList.remove('show');
}
document.getElementById('mergeModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeMergeModal();
});

function renderMergeOptions() {
    const list = document.getElementById('mergeOptionsList');
    const q = (document.getElementById('mergeSearch').value || '').toLowerCase();
    const avail = CONFIG.columns.filter(c => c.enabled && !isMergeColumn(c.id));
    list.innerHTML = '';
    avail.filter(c => !q || c.label.toLowerCase().includes(q) || c.id.toLowerCase().includes(q)).forEach(c => {
        const selected = mergeSelectedSources.includes(c.id);
        const opt = document.createElement('div');
        opt.className = 'dr-merge-option' + (selected ? ' selected' : '');
        opt.innerHTML = `<input type="checkbox" ${selected?'checked':''}> <strong>${escapeHtml(c.label)}</strong> <span style="color:var(--dr-muted-2);font-size:11px;font-family:monospace;">${escapeHtml(c.id)}</span>`;
        opt.onclick = (e) => {
            e.preventDefault();
            if (selected) {
                mergeSelectedSources = mergeSelectedSources.filter(x => x !== c.id);
            } else {
                mergeSelectedSources.push(c.id);
            }
            renderMergeOptions();
            updateMergeOrderPreview();
        };
        list.appendChild(opt);
    });
    if (list.innerHTML === '') {
        list.innerHTML = '<div style="padding:12px;text-align:center;color:var(--dr-muted-2);font-size:12px;">No columns available</div>';
    }
}
document.getElementById('mergeSearch')?.addEventListener('input', renderMergeOptions);

function updateMergeOrderPreview() {
    const div = document.getElementById('mergeOrderPreview');
    if (mergeSelectedSources.length === 0) { div.innerHTML = ''; return; }
    div.innerHTML = `<div style="font-size:11px;font-weight:800;color:var(--dr-muted);text-transform:uppercase;margin-bottom:4px;">Merged Order:</div>
        <div class="dr-merge-order">${mergeSelectedSources.map((s,i) => `<span class="dr-merge-order-chip"><span class="ord">${i+1}.</span>${escapeHtml(s)}</span>`).join('<i class="bi bi-arrow-right" style="color:var(--dr-muted-2);"></i>')}</div>`;
}

function applyMerge() {
    const label = (document.getElementById('mergeLabel').value || '').trim();
    if (!label) { drToast('❌ Enter label'); return; }
    if (mergeSelectedSources.length < 2) { drToast('❌ Select at least 2 columns'); return; }
    pushHistory();
    CONFIG.merged_columns = CONFIG.merged_columns || [];
    CONFIG.merged_columns.push({
        id: 'merge_' + Date.now(),
        label: label,
        merges: mergeSelectedSources.slice(),
        enabled: true,
        width: 90
    });
    closeMergeModal();
    renderMerges();
    updatePreview();
    drToast('✅ Merge created');
}

function isMergeColumn(id) {
    return id && id.startsWith('merge_');
}

/* ============================================================
   COLUMN GROUPS
   ============================================================ */
function renderGroups() {
    const list = document.getElementById('groupList');
    list.innerHTML = '';
    if (!CONFIG.column_groups || CONFIG.column_groups.length === 0) {
        list.innerHTML = `<div style="padding:16px;text-align:center;font-size:12px;color:var(--dr-muted-2);">
            <i class="bi bi-columns-gap" style="font-size:28px;display:block;margin-bottom:6px;opacity:0.3;"></i>
            No groups
        </div>`;
        return;
    }
    CONFIG.column_groups.forEach((g, idx) => {
        const div = document.createElement('div');
        div.style.cssText = 'padding:10px 12px;background:rgba(37,99,235,0.05);border:1.5px solid rgba(37,99,235,0.2);border-radius:10px;margin-bottom:8px;';
        div.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:12.5px;">${escapeHtml(g.label)}</strong>
                <button type="button" class="dr-preset-btn danger" onclick="removeGroup(${idx})"><i class="bi bi-trash"></i></button>
            </div>
            <div style="font-size:10.5px;color:var(--dr-muted);margin-top:4px;">${(g.columns || []).map(escapeHtml).join(' · ')}</div>
        `;
        list.appendChild(div);
    });
}
function addColumnGroup() {
    const label = prompt('Group label (e.g. Employee Info):', 'Group');
    if (!label) return;
    const colsStr = prompt('Column IDs (comma-separated):\nAvailable: ' + CONFIG.columns.filter(c => c.enabled).map(c => c.id).join(', '));
    if (!colsStr) return;
    const cols = colsStr.split(',').map(s => s.trim()).filter(Boolean);
    if (cols.length < 1) { drToast('❌ Invalid'); return; }
    pushHistory();
    CONFIG.column_groups = CONFIG.column_groups || [];
    CONFIG.column_groups.push({ id: 'grp_' + Date.now(), label, columns: cols });
    renderGroups();
    updatePreview();
}
function removeGroup(idx) {
    if (!confirm('Remove this group?')) return;
    pushHistory();
    CONFIG.column_groups.splice(idx, 1);
    renderGroups();
    updatePreview();
}

/* ============================================================
   CONDITIONAL RULES
   ============================================================ */
function renderRules() {
    const list = document.getElementById('ruleList');
    list.innerHTML = '';
    if (!CONFIG.conditional_rules || CONFIG.conditional_rules.length === 0) {
        list.innerHTML = `<div style="padding:16px;text-align:center;font-size:12px;color:var(--dr-muted-2);">
            <i class="bi bi-magic" style="font-size:28px;display:block;margin-bottom:6px;opacity:0.3;"></i>
            No rules
        </div>`;
        return;
    }
    CONFIG.conditional_rules.forEach((r, idx) => {
        const div = document.createElement('div');
        div.className = 'dr-rule-item';
        div.innerHTML = `
            <select onchange="setRuleField(${idx}, 'match', this.value)">
                <option value="equals" ${r.match==='equals'?'selected':''}>Equals</option>
                <option value="contains" ${r.match==='contains'?'selected':''}>Contains</option>
            </select>
            <input type="text" value="${escapeAttr(r.value || '')}" placeholder="Value" onchange="setRuleField(${idx}, 'value', this.value)" style="width:70px;">
            <input type="color" value="${r.bg || '#fee2e2'}" onchange="setRuleField(${idx}, 'bg', this.value)" style="width:38px;height:30px;border:none;border-radius:6px;cursor:pointer;">
            <input type="color" value="${r.fg || '#dc2626'}" onchange="setRuleField(${idx}, 'fg', this.value)" style="width:38px;height:30px;border:none;border-radius:6px;cursor:pointer;">
            <button type="button" class="dr-preset-btn danger" onclick="removeRule(${idx})"><i class="bi bi-trash"></i></button>
        `;
        list.appendChild(div);
    });
}
function setRuleField(idx, field, val) {
    pushHistory();
    CONFIG.conditional_rules[idx][field] = val;
    updatePreview();
}
function addRule() {
    pushHistory();
    CONFIG.conditional_rules = CONFIG.conditional_rules || [];
    CONFIG.conditional_rules.push({ id: 'rule_' + Date.now(), match: 'equals', value: '', bg: '#fee2e2', fg: '#dc2626' });
    renderRules();
}
function removeRule(idx) {
    pushHistory();
    CONFIG.conditional_rules.splice(idx, 1);
    renderRules();
    updatePreview();
}

/* ============================================================
   THEMES
   ============================================================ */
function renderThemes() {
    const grid = document.getElementById('themeGrid');
    grid.innerHTML = '';
    Object.keys(THEMES).forEach(key => {
        const t = THEMES[key];
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dr-theme-btn' + (CONFIG.header_bg === t.header_bg ? ' active' : '');
        btn.onclick = () => applyTheme(key);
        btn.innerHTML = `
            <div class="dr-theme-swatch">
                <span style="background:${t.header_bg};border:1px solid #999;"></span>
                <span style="background:${t.header_text};"></span>
            </div>
            <div class="dr-theme-name">${escapeHtml(t.label)}</div>
        `;
        grid.appendChild(btn);
    });
}
function applyTheme(key) {
    if (!THEMES[key]) return;
    pushHistory();
    CONFIG.header_bg = THEMES[key].header_bg;
    CONFIG.header_text = THEMES[key].header_text;
    document.getElementById('cfg_header_bg').value = CONFIG.header_bg;
    document.getElementById('cfg_header_bg_text').value = CONFIG.header_bg;
    document.getElementById('cfg_header_text').value = CONFIG.header_text;
    document.getElementById('cfg_header_text_text').value = CONFIG.header_text;
    renderThemes();
    updatePreview();
    drToast('🎨 Theme applied');
}

/* ============================================================
   STATUS COLORS
   ============================================================ */
function renderStatusColors() {
    const list = document.getElementById('statusColorsList');
    if (!CONFIG.status_colors) CONFIG.status_colors = {};
    list.innerHTML = '';
    const keys = ['P','A','L','WFH','HD','HO','SATURDAY','SUNDAY','WEEKEND'];
    keys.forEach(k => {
        const c = CONFIG.status_colors[k] || { bg: '#ffffff', fg: '#000000' };
        const row = document.createElement('div');
        row.style.cssText = 'display:grid;grid-template-columns:60px 1fr 1fr;gap:8px;align-items:center;margin-bottom:8px;';
        row.innerHTML = `
            <div style="font-size:12px;font-weight:800;">${k}</div>
            <div class="dr-color-row"><input type="color" class="dr-color-input" value="${c.bg}" onchange="setStatusColor('${k}','bg',this.value)"><span style="font-size:10px;color:var(--dr-muted-2);">BG</span></div>
            <div class="dr-color-row"><input type="color" class="dr-color-input" value="${c.fg}" onchange="setStatusColor('${k}','fg',this.value)"><span style="font-size:10px;color:var(--dr-muted-2);">FG</span></div>
        `;
        list.appendChild(row);
    });
}
function setStatusColor(k, field, val) {
    pushHistory();
    if (!CONFIG.status_colors[k]) CONFIG.status_colors[k] = { bg: '#fff', fg: '#000' };
    CONFIG.status_colors[k][field] = val;
    updatePreview();
}

/* ============================================================
   CONFIG BINDINGS
   ============================================================ */
function bindConfigFields() {
    const map = {
        cfg_report_title: 'report_title', cfg_report_subtitle: 'report_subtitle',
        cfg_company_name: 'company_name', cfg_logo_url: 'logo_url',
        cfg_header_bg: 'header_bg', cfg_header_text: 'header_text',
        cfg_paper_size: 'paper_size', cfg_paper_orientation: 'paper_orientation',
        cfg_font_size: 'font_size', cfg_font_family: 'font_family',
        cfg_density: 'density',
        cfg_margin_top: 'margin_top', cfg_margin_bottom: 'margin_bottom',
        cfg_margin_left: 'margin_left', cfg_margin_right: 'margin_right',
        cfg_watermark_text: 'watermark_text', cfg_footer_text: 'footer_text',
        cfg_signature1: 'signature1', cfg_signature2: 'signature2', cfg_signature3: 'signature3',
        cfg_show_logo: 'show_logo', cfg_show_generated_at: 'show_generated_at',
        cfg_show_signatures: 'show_signatures', cfg_show_watermark: 'show_watermark',
        cfg_show_summary: 'show_summary'
    };
    Object.keys(map).forEach(elemId => {
        const el = document.getElementById(elemId);
        if (!el) return;
        const key = map[elemId];
        if (el.type === 'checkbox') el.checked = !!CONFIG[key];
        else el.value = CONFIG[key] ?? '';
        el.addEventListener('change', e => {
            pushHistory();
            if (e.target.type === 'checkbox') CONFIG[key] = e.target.checked;
            else if (e.target.type === 'number') CONFIG[key] = parseFloat(e.target.value) || 0;
            else CONFIG[key] = e.target.value;
            if (key === 'header_bg') document.getElementById('cfg_header_bg_text').value = e.target.value;
            if (key === 'header_text') document.getElementById('cfg_header_text_text').value = e.target.value;
            if (key === 'header_bg' || key === 'header_text') renderThemes();
            updatePreview();
        });
    });
    document.getElementById('cfg_header_bg_text').value = CONFIG.header_bg || '#f0f4f8';
    document.getElementById('cfg_header_text_text').value = CONFIG.header_text || '#1B365D';
}

/* ============================================================
   LIVE PREVIEW
   ============================================================ */
function updatePreview() {
    const paper = document.getElementById('pdfPaper');
    const paperW = CONFIG.paper_orientation === 'portrait' ? 700 : 1000;
    paper.style.width = paperW + 'px';
    paper.style.padding = `${CONFIG.margin_top || 8}px ${CONFIG.margin_right || 6}px ${CONFIG.margin_bottom || 10}px ${CONFIG.margin_left || 6}px`;
    paper.style.setProperty('--header-bg', CONFIG.header_bg || '#dde4ec');
    paper.style.fontFamily = (CONFIG.font_family || 'Arial') + ', sans-serif';

    // Sample days
    const sampleDays = [];
    const today = new Date();
    const y = today.getFullYear();
    const m = today.getMonth();
    const dim = daysInMonth(y, m);
    const limit = CONFIG.multi_page ? Math.min(dim, 31) : Math.min(dim, 15);
    for (let d = 1; d <= limit; d++) {
        const dt = new Date(y, m, d);
        const dow = dt.getDay();
        sampleDays.push({
            d: d, dow: dow,
            saturday: dow === 6,
            sunday: dow === 0,
            is_holiday: false,
            holiday_name: ''
        });
    }

    const finalCols = buildFinalColumns();
    const title = CONFIG.report_title || '';
    const subtitle = CONFIG.report_subtitle || '';
    const company = CONFIG.company_name || '';
    const logo = CONFIG.logo_url || '';

    const colSpan = finalCols.length + sampleDays.length + (CONFIG.show_summary ? 4 : 0);

    let html = '<table class="dr-pdf-table">';

    // Title row
    html += `<thead><tr class="title-row"><td colspan="${colSpan}">
        <div class="dr-pdf-header-wrap">
            <div class="dr-pdf-header-left">
                ${CONFIG.show_logo && logo ? `<img src="${escapeAttr(logo)}" class="dr-pdf-logo" alt="">` : ''}
                <div>
                    <div class="dr-pdf-company">${escapeHtml(company)}</div>
                    <div class="dr-pdf-subtitle">${escapeHtml(subtitle)}</div>
                </div>
            </div>
            <div>
                <div class="dr-pdf-main-title">${escapeHtml(title)}</div>
                <div class="dr-pdf-period"><b>Period:</b> 01 ${monthName(m)} ${y} — ${dim} ${monthName(m)} ${y}</div>
                ${CONFIG.show_generated_at ? `<div class="dr-pdf-generated">Generated: ${new Date().toLocaleString()}</div>` : ''}
            </div>
        </div>
    </td></tr>`;

    // Column group header row
    if (CONFIG.column_groups && CONFIG.column_groups.length > 0) {
        html += `<tr class="group-row">`;
        let usedCols = new Set();
        // Build column-index map for grouping
        const colIndexMap = {};
        finalCols.forEach((c, i) => colIndexMap[c.id] = i);

        // Simple: just render group labels over their columns
        const rendered = new Set();
        finalCols.forEach((c, i) => {
            if (rendered.has(i)) return;
            const grp = (CONFIG.column_groups || []).find(g => g.columns.includes(c.id));
            if (grp) {
                // Count how many of this group's columns appear consecutively
                let span = 0;
                for (let j = i; j < finalCols.length; j++) {
                    if (grp.columns.includes(finalCols[j].id)) { span++; rendered.add(j); }
                    else break;
                }
                html += `<th colspan="${span}" style="background:${CONFIG.header_bg};color:${CONFIG.header_text};">${escapeHtml(grp.label)}</th>`;
            } else {
                html += `<th style="background:${CONFIG.header_bg};"></th>`;
                rendered.add(i);
            }
        });
        sampleDays.forEach(() => html += `<th style="background:${CONFIG.header_bg};"></th>`);
        if (CONFIG.show_summary) for (let i = 0; i < 4; i++) html += `<th style="background:${CONFIG.header_bg};"></th>`;
        html += `</tr>`;
    }

    // Header row
    html += `<tr>`;
    finalCols.forEach(c => {
        html += `<th class="head-cell" style="width:${c.width}px;text-align:${c.align};">${escapeHtml(c.label)}</th>`;
    });
    sampleDays.forEach(sd => {
        let cls = 'head-cell';
        if (sd.is_holiday) cls += ' hol-bg';
        else if (sd.sunday) cls += ' sun-bg';
        else if (sd.saturday) cls += ' sat-bg';
        html += `<th class="${cls}"><div style="font-size:8.5px;font-weight:900;">${sd.d}</div>
            <div style="font-size:6px;opacity:0.7;">${['S','M','T','W','T','F','S'][sd.dow]}</div></th>`;
    });
    if (CONFIG.show_summary) {
        html += `<th class="head-cell" style="background:#d1fae5;color:#059669;font-weight:900;">P</th>`;
        html += `<th class="head-cell" style="background:#fee2e2;color:#dc2626;font-weight:900;">A</th>`;
        html += `<th class="head-cell" style="background:#ede9fe;color:#7c3aed;font-weight:900;">L</th>`;
        html += `<th class="head-cell" style="background:#e0f2fe;color:#0369a1;font-weight:900;">W</th>`;
    }
    html += `</tr></thead><tbody>`;

    // Body
    const sampleStatuses = ['P','P','A','WFH','P','L','HD','HO','P','P','P','WFH'];
    SAMPLE_EMPLOYEES.forEach((emp, idx) => {
        html += `<tr>`;
        finalCols.forEach(c => {
            const val = renderCellValue(c, emp, idx);
            html += `<td style="text-align:${c.align};font-size:${CONFIG.font_size || 8}px;">${val}</td>`;
        });
        const counts = { P: 0, A: 0, L: 0, W: 0 };
        sampleDays.forEach((sd, i) => {
            let code = sampleStatuses[(idx + i) % sampleStatuses.length];
            if (sd.is_holiday) code = 'HO';
            else if (sd.sunday) code = '';
            else if (sd.saturday) code = '';
            if (code === 'P' || code === 'WFH') counts.P++;
            else if (code === 'A') counts.A++;
            else if (code === 'L') counts.L++;
            else if (code === 'WFH') counts.W++;

            // Apply status color
            let bg = '#fff', fg = '#000';
            if (code === '') {
                const key = sd.sunday ? 'SUNDAY' : sd.saturday ? 'SATURDAY' : 'WEEKEND';
                const sc = CONFIG.status_colors[key] || { bg: '#fff', fg: '#000' };
                bg = sc.bg; fg = sc.fg;
            } else {
                const sc = CONFIG.status_colors[code] || { bg: '#fff', fg: '#000' };
                bg = sc.bg; fg = sc.fg;
            }

            // Apply conditional rules
            (CONFIG.conditional_rules || []).forEach(r => {
                if (!r.value) return;
                if (r.match === 'equals' && code === r.value) { bg = r.bg; fg = r.fg; }
                if (r.match === 'contains' && code.includes(r.value)) { bg = r.bg; fg = r.fg; }
            });

            html += `<td style="background:${bg};color:${fg};font-size:${CONFIG.font_size || 8}px;">${code}</td>`;
        });
        if (CONFIG.show_summary) {
            html += `<td style="background:#d1fae5;font-weight:900;">${counts.P}</td>`;
            html += `<td style="background:#fee2e2;font-weight:900;">${counts.A}</td>`;
            html += `<td style="background:#ede9fe;font-weight:900;">${counts.L}</td>`;
            html += `<td style="background:#e0f2fe;font-weight:900;">${counts.W}</td>`;
        }
        html += `</tr>`;
    });

    if (SAMPLE_EMPLOYEES.length === 0) {
        html += `<tr><td colspan="${colSpan}" style="padding:20px;text-align:center;color:#94a3b8;">No employee data available</td></tr>`;
    }

    html += `</tbody></table>`;

    // Footer + Signatures
    if (CONFIG.footer_text) {
        html += `<div style="text-align:center;font-size:8px;color:#555;font-style:italic;margin-top:10px;font-family:${CONFIG.font_family || 'Arial'};">${escapeHtml(CONFIG.footer_text)}</div>`;
    }
    if (CONFIG.show_signatures) {
        html += `<div style="display:flex;justify-content:space-between;font-size:9.5px;font-family:${CONFIG.font_family || 'Arial'};margin-top:26px;">
            <div style="text-align:center;padding-top:30px;border-top:1.5px solid #000;width:160px;font-weight:700;">${escapeHtml(CONFIG.signature1)}</div>
            <div style="text-align:center;padding-top:30px;border-top:1.5px solid #000;width:160px;font-weight:700;">${escapeHtml(CONFIG.signature2)}</div>
            <div style="text-align:center;padding-top:30px;border-top:1.5px solid #000;width:160px;font-weight:700;">${escapeHtml(CONFIG.signature3)}</div>
        </div>`;
    }

    paper.innerHTML = html;
}

function buildFinalColumns() {
    const finalCols = [];
    const usedIds = new Set();
    (CONFIG.merged_columns || []).forEach(m => {
        if (!m.enabled) return;
        finalCols.push({
            id: m.id, label: m.label, width: m.width || 90, align: 'left', mergeSources: m.merges
        });
        (m.merges || []).forEach(s => usedIds.add(s));
    });
    CONFIG.columns.forEach(c => {
        if (!c.enabled || usedIds.has(c.id)) return;
        finalCols.push(c);
    });
    return finalCols;
}

function renderCellValue(col, emp, idx) {
    const lookup = (src) => {
        switch (src) {
            case 'sno': return (idx + 1);
            case 'project': return PROJECT_BY_CODE[emp.employee_code] || '—';
            case 'name': return emp.full_name || '';
            case 'designation': return (emp.designation || '').substring(0, 30);
            case 'location': return emp.location || '—';
            case 'emp_code': return emp.employee_code || '—';
            case 'email': return emp.email || '—';
            default: return '';
        }
    };
    if (col.mergeSources) {
        return escapeHtml(col.mergeSources.map(lookup).filter(Boolean).join(' · '));
    }
    if (col.custom && col.source && col.source !== 'blank') {
        return escapeHtml(String(lookup(col.source) || '—'));
    }
    if (col.custom) return '—';
    return escapeHtml(String(lookup(col.id) || '—'));
}

function monthName(m) { return ['January','February','March','April','May','June','July','August','September','October','November','December'][m]; }
function daysInMonth(y, m) { return new Date(y, m + 1, 0).getDate(); }

/* ============================================================
   PRESET MANAGEMENT
   ============================================================ */
async function savePreset() {
    const name = document.getElementById('newPresetName').value.trim();
    if (!name) { drToast('❌ Enter name'); return; }
    const category = document.getElementById('newPresetCategory').value;
    const tags = document.getElementById('newPresetTags').value;
    const fd = new FormData();
    fd.append('action', 'save_preset');
    fd.append('preset_name', name);
    fd.append('category', category);
    fd.append('tags', tags);
    fd.append('config_json', JSON.stringify(CONFIG));
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) { drToast('✅ Preset saved'); setTimeout(() => location.reload(), 700); }
        else drToast('❌ ' + data.message);
    } catch (e) { drToast('❌ ' + e.message); }
}
function loadPreset(id) { const url = new URL(location.href); url.searchParams.set('preset_id', id); location.href = url.toString(); }
async function setDefaultPreset(id) {
    const fd = new FormData(); fd.append('action', 'set_default'); fd.append('id', id);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) { drToast('⭐ Default set'); setTimeout(() => location.reload(), 600); }
    } catch (e) { drToast('❌ ' + e.message); }
}
async function deletePreset(id, name) {
    if (!confirm(`Delete "${name}"?`)) return;
    const fd = new FormData(); fd.append('action', 'delete_preset'); fd.append('id', id);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) { drToast('🗑️ Deleted'); setTimeout(() => location.reload(), 600); }
    } catch (e) { drToast('❌ ' + e.message); }
}
document.getElementById('presetSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.dr-preset-item').forEach(el => {
        const name = el.dataset.name || '';
        const cat = el.dataset.cat || '';
        el.style.display = (name.includes(q) || cat.includes(q)) ? '' : 'none';
    });
});

/* ============================================================
   EXPORT / IMPORT / RESET
   ============================================================ */
function exportConfig() {
    const blob = new Blob([JSON.stringify(CONFIG, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'pdf-report-config-' + Date.now() + '.json';
    a.click();
    URL.revokeObjectURL(url);
    drToast('📥 Exported');
}
function openImportModal() {
    document.getElementById('importJson').value = '';
    document.getElementById('importFile').value = '';
    document.getElementById('importModal').classList.add('show');
}
function closeImportModal() { document.getElementById('importModal').classList.remove('show'); }
document.getElementById('importModal')?.addEventListener('click', function(e) { if (e.target === this) closeImportModal(); });
document.getElementById('importFile')?.addEventListener('change', function() {
    const f = this.files[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = e => document.getElementById('importJson').value = e.target.result;
    r.readAsText(f);
});
function applyImport() {
    const txt = document.getElementById('importJson').value.trim();
    if (!txt) { drToast('❌ Paste JSON or upload file'); return; }
    try {
        const obj = JSON.parse(txt);
        if (typeof obj !== 'object') throw new Error('Invalid');
        pushHistory();
        CONFIG = Object.assign(DEFAULT_CONFIG, obj);
        initUI();
        closeImportModal();
        drToast('✅ Imported');
    } catch (e) { drToast('❌ ' + e.message); }
}
function resetConfig() {
    if (!confirm('Reset all settings?')) return;
    pushHistory();
    CONFIG = JSON.parse(JSON.stringify(DEFAULT_CONFIG));
    initUI();
    drToast('♻️ Reset');
}

/* ============================================================
   ZOOM
   ============================================================ */
let currentZoom = 100;
function setZoom(v) {
    currentZoom = v;
    document.querySelectorAll('.dr-zoom-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.dr-zoom-btn').forEach(b => {
        if (b.textContent === v + '%') b.classList.add('active');
    });
    document.getElementById('pdfPaper').style.transform = `scale(${v / 100})`;
    document.getElementById('pdfPaper').style.transformOrigin = 'top left';
}

/* ============================================================
   GENERATE PDF / PRINT
   ============================================================ */
function generatePDF() {
    const form = document.getElementById('pdfForm');
    if (form.dataset.embedded === '1' && window.parent !== window) {
        window.parent.postMessage({ type: 'mar-pdf-generate', config: CONFIG }, location.origin);
        drToast('📄 Preparing the selected monthly report...');
        return;
    }
    document.getElementById('pdfConfigInput').value = JSON.stringify(CONFIG);
    form.submit();
    drToast('📄 Opening PDF...');
}
function printPreview() {
    const paper = document.getElementById('pdfPaper');
    const w = window.open('', '_blank');
    w.document.write(`<html><head><title>Preview</title>
    <link rel="stylesheet" href="/work-portal/assets/css/admin-pages/pdf_report-2.css"></head><body>${paper.innerHTML}</body></html>`);
    w.document.close();
    setTimeout(() => w.print(), 300);
}

/* ============================================================
   KEYBOARD SHORTCUTS
   ============================================================ */
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); savePreset(); }
    if ((e.ctrlKey || e.metaKey) && e.key === 'z') { e.preventDefault(); undo(); }
    if ((e.ctrlKey || e.metaKey) && e.key === 'y') { e.preventDefault(); redo(); }
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') { e.preventDefault(); printPreview(); }
    if (e.key === 'Escape') { closeMergeModal(); closeImportModal(); }
});

/* ============================================================
   INIT
   ============================================================ */
function initUI() {
    bindConfigFields();
    renderThemes();
    renderColumns();
    renderMerges();
    renderGroups();
    renderRules();
    renderStatusColors();
    updatePreview();
    if (historyStack.length === 0) pushHistory();
}

document.addEventListener('DOMContentLoaded', initUI);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
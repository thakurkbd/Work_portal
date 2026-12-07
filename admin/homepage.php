<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('settings.manage');

$success = '';
$error = '';

// ============================================================
// SAVE SETTINGS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    try {
        $pdo->beginTransaction();
        foreach ($_POST['settings'] ?? [] as $key => $value) {
            $pdo->prepare("
                INSERT INTO homepage_settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ")->execute([$key, trim($value)]);
        }
        $pdo->commit();
        $success = 'Settings saved successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}

// ============================================================
// ADD/EDIT SECTION
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_section') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'section_type' => $_POST['section_type'] ?? 'benefit',
        'icon' => trim($_POST['icon'] ?? 'bi-star'),
        'title' => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'color' => trim($_POST['color'] ?? '#2563EB'),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];

    if (empty($data['title'])) {
        $error = 'Title is required';
    } else {
        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE homepage_sections SET 
                        section_type=?, icon=?, title=?, description=?, color=?, sort_order=?, is_active=?
                    WHERE id=?
                ")->execute([...array_values($data), $id]);
                $success = 'Section updated!';
            } else {
                $pdo->prepare("
                    INSERT INTO homepage_sections (section_type, icon, title, description, color, sort_order, is_active)
                    VALUES (?,?,?,?,?,?,?)
                ")->execute(array_values($data));
                $success = 'Section added!';
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// ============================================================
// DELETE SECTION
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_section') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }
    $pdo->prepare("DELETE FROM homepage_sections WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    $success = 'Section deleted!';
}

// ============================================================
// LOAD DATA
// ============================================================
$stmt = $pdo->query("SELECT setting_key, setting_value FROM homepage_settings");
$settings = [];
foreach ($stmt->fetchAll() as $row) $settings[$row['setting_key']] = $row['setting_value'];

$sections = $pdo->query("SELECT * FROM homepage_sections ORDER BY section_type, sort_order, id")->fetchAll();
$benefits = array_filter($sections, fn($x) => $x['section_type'] === 'benefit');

$editSection = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM homepage_sections WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editSection = $stmt->fetch();
}

// Icon list (common ones)
$icons = [
    'bi-star', 'bi-star-fill', 'bi-heart', 'bi-heart-fill', 'bi-graph-up-arrow',
    'bi-cash-stack', 'bi-palette-fill', 'bi-house-door-fill', 'bi-people-fill',
    'bi-trophy-fill', 'bi-rocket-takeoff-fill', 'bi-shield-check', 'bi-lightning-charge-fill',
    'bi-briefcase-fill', 'bi-building', 'bi-award-fill', 'bi-patch-check-fill',
    'bi-heart-pulse-fill', 'bi-mortarboard-fill', 'bi-globe'
];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Homepage Management</h1>
            <p>Manage content shown on the public homepage</p>
        </div>
        <a href="/work-portal/public/index.php" target="_blank" class="btn btn-light">
            <i class="bi bi-eye"></i> Preview Homepage
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" style="border-bottom: 2px solid #e2e8f0;">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-hero">
                <i class="bi bi-stars"></i> Hero Section
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-sections">
                <i class="bi bi-grid-3x3-gap"></i> Sections
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-benefits">
                <i class="bi bi-heart"></i> Why Us
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-cta">
                <i class="bi bi-megaphone"></i> CTA
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- ==============================================
             TAB 1: HERO SETTINGS
             ============================================== -->
        <div class="tab-pane fade show active" id="tab-hero">
            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_settings">

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Hero Section Content</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Badge Text (Top Pill)</label>
                                <input type="text" name="settings[hero_badge]" class="form-control"
                                       value="<?= e($settings['hero_badge'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Title Line 1</label>
                                <input type="text" name="settings[hero_title_line1]" class="form-control"
                                       value="<?= e($settings['hero_title_line1'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Title Line 2 (Gradient)</label>
                                <input type="text" name="settings[hero_title_line2]" class="form-control"
                                       value="<?= e($settings['hero_title_line2'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subtitle</label>
                                <textarea name="settings[hero_subtitle]" class="form-control" rows="3"><?= e($settings['hero_subtitle'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Button 1 Text</label>
                                <input type="text" name="settings[hero_btn1_text]" class="form-control"
                                       value="<?= e($settings['hero_btn1_text'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Button 1 Link</label>
                                <input type="text" name="settings[hero_btn1_link]" class="form-control"
                                       value="<?= e($settings['hero_btn1_link'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Button 2 Text</label>
                                <input type="text" name="settings[hero_btn2_text]" class="form-control"
                                       value="<?= e($settings['hero_btn2_text'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Button 2 Link</label>
                                <input type="text" name="settings[hero_btn2_link]" class="form-control"
                                       value="<?= e($settings['hero_btn2_link'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h5 class="card-title mb-0">Show/Hide Sections</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php 
                            $toggleSections = [
                                'show_stats' => 'Stats Counter Section',
                                'show_featured_jobs' => 'Featured Jobs',
                                'show_benefits' => 'Why Choose Us',
                                'show_testimonials' => 'Testimonials',
                                'show_cta' => 'Bottom CTA Section',
                            ];
                            foreach ($toggleSections as $key => $label): 
                            ?>
                                <div class="col-md-4">
                                    <div class="form-check form-switch" style="padding: 12px; background: #f8fafc; border-radius: 10px;">
                                        <input type="hidden" name="settings[<?= $key ?>]" value="0">
                                        <input type="checkbox" name="settings[<?= $key ?>]" value="1"
                                               class="form-check-input" id="tog_<?= $key ?>"
                                               <?= ($settings[$key] ?? '1') == '1' ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="tog_<?= $key ?>">
                                            <?= e($label) ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Save Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ==============================================
             TAB 2: BENEFITS SECTIONS
             ============================================== -->
        <div class="tab-pane fade" id="tab-benefits">
            <div class="row g-3">
                <!-- Add/Edit Form -->
                <div class="col-lg-4">
                    <div class="card" style="position: sticky; top: 80px;">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <?= $editSection ? 'Edit Benefit' : 'Add New Benefit' ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                <input type="hidden" name="action" value="save_section">
                                <input type="hidden" name="section_type" value="benefit">
                                <input type="hidden" name="id" value="<?= $editSection['id'] ?? 0 ?>">

                                <div class="mb-3">
                                    <label class="form-label">Title *</label>
                                    <input type="text" name="title" class="form-control" 
                                           value="<?= e($editSection['title'] ?? '') ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3"><?= e($editSection['description'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Icon</label>
                                    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px;">
                                        <?php foreach ($icons as $ic): ?>
                                            <label style="cursor: pointer;">
                                                <input type="radio" name="icon" value="<?= $ic ?>" 
                                                       <?= ($editSection['icon'] ?? 'bi-star') === $ic ? 'checked' : '' ?>
                                                       style="display:none;" class="icon-radio">
                                                <div class="icon-pick" 
                                                     style="padding: 10px; text-align: center; border: 2px solid #e2e8f0; border-radius: 8px; transition: all 0.15s;
                                                            <?= ($editSection['icon'] ?? 'bi-star') === $ic ? 'border-color:#2563EB;background:#eff6ff;' : '' ?>">
                                                    <i class="bi <?= $ic ?>" style="font-size: 18px;"></i>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Color</label>
                                        <input type="color" name="color" class="form-control form-control-color w-100"
                                               value="<?= e($editSection['color'] ?? '#2563EB') ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Order</label>
                                        <input type="number" name="sort_order" class="form-control"
                                               value="<?= e($editSection['sort_order'] ?? 0) ?>">
                                    </div>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input type="checkbox" name="is_active" class="form-check-input" id="act"
                                           <?= ($editSection['is_active'] ?? 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="act">Active</label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check-circle"></i>
                                    <?= $editSection ? 'Update' : 'Add Benefit' ?>
                                </button>
                                <?php if ($editSection): ?>
                                    <a href="homepage.php" class="btn btn-light w-100 mt-2">Cancel</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- List -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Current Benefits (<?= count($benefits) ?>)</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($benefits)): ?>
                                <div class="text-center py-5 text-muted">No benefits yet</div>
                            <?php else: foreach ($benefits as $b): ?>
                                <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 16px;">
                                    <div style="width: 48px; height: 48px; border-radius: 12px; background: <?= e($b['color']) ?>1a; color: <?= e($b['color']) ?>; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0;">
                                        <i class="bi <?= e($b['icon']) ?>"></i>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-weight: 700; color: #1B365D;"><?= e($b['title']) ?></div>
                                        <div style="font-size: 13px; color: #64748b;"><?= e($b['description']) ?></div>
                                        <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">
                                            Order: <?= $b['sort_order'] ?> • 
                                            <?= $b['is_active'] ? '<span style="color:#10b981;">Active</span>' : '<span style="color:#dc2626;">Inactive</span>' ?>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="?edit=<?= $b['id'] ?>" class="btn btn-icon-sm">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this benefit?');">
                                            <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_section">
                                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                            <button class="btn btn-icon-sm danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==============================================
             TAB 3: CTA SETTINGS
             ============================================== -->
        <div class="tab-pane fade" id="tab-cta">
            <form method="POST">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_settings">

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Bottom CTA Section</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">CTA Title</label>
                                <input type="text" name="settings[cta_title]" class="form-control"
                                       value="<?= e($settings['cta_title'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">CTA Subtitle</label>
                                <textarea name="settings[cta_subtitle]" class="form-control" rows="2"><?= e($settings['cta_subtitle'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">CTA Button Text</label>
                                <input type="text" name="settings[cta_btn_text]" class="form-control"
                                       value="<?= e($settings['cta_btn_text'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">CTA Button Link</label>
                                <input type="text" name="settings[cta_btn_link]" class="form-control"
                                       value="<?= e($settings['cta_btn_link'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Why Section Title</label>
                                <input type="text" name="settings[why_title]" class="form-control"
                                       value="<?= e($settings['why_title'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Why Section Subtitle</label>
                                <input type="text" name="settings[why_subtitle]" class="form-control"
                                       value="<?= e($settings['why_subtitle'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Save CTA Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tab 4 placeholder -->
        <div class="tab-pane fade" id="tab-sections">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-info-circle" style="font-size: 48px; color: #cbd5e1;"></i>
                    <h4 class="mt-3">Coming Soon</h4>
                    <p class="text-muted">More section management features coming soon.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/work-portal/assets/js/admin-pages/homepage.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
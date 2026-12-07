<?php
/**
 * Homepage Builder — Design + Content + Sections
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../helpers/homepage.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// ============================================================
// HANDLE POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // ---------- Save theme ----------
    if ($action === 'save_theme') {
        $fields = ['primary_color','secondary_color','accent_color','gradient_end','success_color',
                   'heading_font','body_font','base_font_size','border_radius','btn_radius',
                   'container_width','section_padding','hero_bg_style','hero_bg_from','hero_bg_via',
                   'hero_bg_to','hero_bg_solid'];
        $stmt = $pdo->prepare("INSERT INTO homepage_theme (setting_key, setting_value) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($fields as $f) {
            $stmt->execute([$f, $_POST[$f] ?? '']);
        }
        // toggles
        foreach (['enable_blobs','enable_grid','enable_animations'] as $t) {
            $stmt->execute([$t, !empty($_POST[$t]) ? '1' : '0']);
        }
        flash_success('✅ Design saved');
        redirect('homepage-builder.php?tab=design');
    }

    // ---------- Save blocks (order + visibility) ----------
    if ($action === 'save_blocks') {
        $order = $_POST['order'] ?? [];
        $enabled = $_POST['enabled'] ?? [];
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE homepage_blocks SET sort_order = ?, is_enabled = ? WHERE block_key = ?");
            foreach ($order as $key => $pos) {
                $stmt->execute([(int)$pos, isset($enabled[$key]) ? 1 : 0, $key]);
            }
            $pdo->commit();
            flash_success('✅ Sections updated');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash_error('Failed: ' . $e->getMessage());
        }
        redirect('homepage-builder.php?tab=sections');
    }

    // ---------- Save content (homepage_settings) ----------
    if ($action === 'save_content') {
        $fields = ['hero_badge','hero_title_line1','hero_title_line2','hero_subtitle',
                   'hero_btn1_text','hero_btn1_link','hero_btn2_text','hero_btn2_link',
                   'why_title','why_subtitle','cta_title','cta_subtitle','cta_btn_text','cta_btn_link'];
        $stmt = $pdo->prepare("INSERT INTO homepage_settings (setting_key, setting_value) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($fields as $f) {
            $stmt->execute([$f, $_POST[$f] ?? '']);
        }
        flash_success('✅ Content saved');
        redirect('homepage-builder.php?tab=content');
    }

    // ---------- Benefit CRUD ----------
    if ($action === 'save_benefit') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'title'       => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'icon'        => trim($_POST['icon'] ?? 'bi-star-fill'),
            'color'       => trim($_POST['color'] ?? '#2563EB'),
            'sort_order'  => (int)($_POST['sort_order'] ?? 0),
            'is_active'   => !empty($_POST['is_active']) ? 1 : 0,
        ];
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE homepage_sections SET title=?, description=?, icon=?, color=?, sort_order=?, is_active=? WHERE id=? AND section_type='benefit'");
                $stmt->execute([$data['title'],$data['description'],$data['icon'],$data['color'],$data['sort_order'],$data['is_active'],$id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO homepage_sections (section_type, title, description, icon, color, sort_order, is_active) VALUES ('benefit',?,?,?,?,?,?)");
                $stmt->execute([$data['title'],$data['description'],$data['icon'],$data['color'],$data['sort_order'],$data['is_active']]);
            }
            flash_success('✅ Benefit saved');
        } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
        redirect('homepage-builder.php?tab=benefits');
    }
    if ($action === 'delete_benefit') {
        $pdo->prepare("DELETE FROM homepage_sections WHERE id=? AND section_type='benefit'")->execute([(int)$_POST['id']]);
        flash_success('Deleted');
        redirect('homepage-builder.php?tab=benefits');
    }

    // ---------- Testimonial CRUD ----------
    if ($action === 'save_testimonial') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'name'          => trim($_POST['name'] ?? ''),
            'designation'   => trim($_POST['designation'] ?? ''),
            'company'       => trim($_POST['company'] ?? ''),
            'message'       => trim($_POST['message'] ?? ''),
            'rating'        => max(1, min(5, (int)($_POST['rating'] ?? 5))),
            'is_featured'   => !empty($_POST['is_featured']) ? 1 : 0,
            'is_published'  => !empty($_POST['is_published']) ? 1 : 0,
            'sort_order'    => (int)($_POST['sort_order'] ?? 0),
        ];
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE testimonials SET name=?, designation=?, company=?, message=?, rating=?, is_featured=?, is_published=?, sort_order=? WHERE id=?");
                $stmt->execute([...array_values($data), $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO testimonials (name, designation, company, message, rating, is_featured, is_published, sort_order) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute(array_values($data));
            }
            flash_success('✅ Testimonial saved');
        } catch (Exception $e) { flash_error('Failed: ' . $e->getMessage()); }
        redirect('homepage-builder.php?tab=testimonials');
    }
    if ($action === 'delete_testimonial') {
        $pdo->prepare("DELETE FROM testimonials WHERE id=?")->execute([(int)$_POST['id']]);
        flash_success('Deleted');
        redirect('homepage-builder.php?tab=testimonials');
    }
}

// ============================================================
// FETCH
// ============================================================
$tab = $_GET['tab'] ?? 'design';
$theme = get_homepage_theme($pdo);
$blocks = get_homepage_blocks($pdo);

$settings = [];
try {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM homepage_settings")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];
} catch (Exception $e) {}
$s = fn($k, $d = '') => $settings[$k] ?? $d;

$benefits = [];
try {
    $benefits = $pdo->query("SELECT * FROM homepage_sections WHERE section_type='benefit' ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$testimonials = [];
try {
    $testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY sort_order, id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$editBenefit = null;
if (($eid = (int)($_GET['benefit_id'] ?? 0))) {
    foreach ($benefits as $b) if ($b['id'] == $eid) $editBenefit = $b;
}
$editTesti = null;
if (($tid = (int)($_GET['testi_id'] ?? 0))) {
    foreach ($testimonials as $t) if ($t['id'] == $tid) $editTesti = $t;
}

$fontOptions = ['Inter','Poppins','Outfit','Manrope','Plus Jakarta Sans','DM Sans','Figtree','Sora','Space Grotesk','Urbanist','Rubik','Nunito'];

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/homepage-builder.css">

<div class="hb-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <div class="hb-hero">
        <div class="hb-hero-inner">
            <div>
                <h1>🎨 Homepage Builder</h1>
                <p>Design, content, sections — sab kuch yahin se manage karo</p>
            </div>
            <div style="display:flex;gap:8px;">
                <a href="../index.php" target="_blank" class="hb-hero-btn">
                    <i class="bi bi-eye"></i> Preview Homepage
                </a>
            </div>
        </div>
    </div>

    <div class="hb-tabs">
        <a href="?tab=design" class="hb-tab <?= $tab==='design'?'active':'' ?>"><i class="bi bi-palette-fill"></i> Design</a>
        <a href="?tab=sections" class="hb-tab <?= $tab==='sections'?'active':'' ?>"><i class="bi bi-layers-fill"></i> Sections</a>
        <a href="?tab=content" class="hb-tab <?= $tab==='content'?'active':'' ?>"><i class="bi bi-file-text-fill"></i> Content</a>
        <a href="?tab=benefits" class="hb-tab <?= $tab==='benefits'?'active':'' ?>"><i class="bi bi-heart-fill"></i> Benefits</a>
        <a href="?tab=testimonials" class="hb-tab <?= $tab==='testimonials'?'active':'' ?>"><i class="bi bi-chat-quote-fill"></i> Testimonials</a>
    </div>

    <?php if ($tab === 'design'): ?>

        <form method="POST">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="save_theme">

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-palette2"></i> Brand Colors</h5>
                </div>
                <div class="hb-grid-4">
                    <?php foreach ([
                        'primary_color' => 'Primary',
                        'secondary_color' => 'Secondary',
                        'accent_color' => 'Accent',
                        'gradient_end' => 'Gradient End',
                        'success_color' => 'Success',
                    ] as $k => $lbl): ?>
                        <div class="hb-form-group">
                            <label><?= $lbl ?></label>
                            <div class="hb-color-input">
                                <input type="color" value="<?= e($theme[$k]) ?>" oninput="this.nextElementSibling.value=this.value">
                                <input type="text" name="<?= $k ?>" value="<?= e($theme[$k]) ?>" oninput="this.previousElementSibling.value=this.value">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-fonts"></i> Typography</h5>
                </div>
                <div class="hb-grid-3">
                    <div class="hb-form-group">
                        <label>Heading Font</label>
                        <select name="heading_font">
                            <?php foreach ($fontOptions as $f): ?>
                                <option value="<?= $f ?>" <?= $theme['heading_font']===$f?'selected':'' ?>><?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="hb-form-group">
                        <label>Body Font</label>
                        <select name="body_font">
                            <?php foreach ($fontOptions as $f): ?>
                                <option value="<?= $f ?>" <?= $theme['body_font']===$f?'selected':'' ?>><?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="hb-form-group">
                        <label>Base Font Size (px)</label>
                        <input type="number" name="base_font_size" value="<?= e($theme['base_font_size']) ?>" min="12" max="22">
                    </div>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-bounding-box"></i> Layout & Shape</h5>
                </div>
                <div class="hb-grid-3">
                    <div class="hb-form-group">
                        <label>Card Border Radius (px)</label>
                        <input type="number" name="border_radius" value="<?= e($theme['border_radius']) ?>" min="0" max="50">
                    </div>
                    <div class="hb-form-group">
                        <label>Button Radius (px)</label>
                        <input type="number" name="btn_radius" value="<?= e($theme['btn_radius']) ?>" min="0" max="50">
                    </div>
                    <div class="hb-form-group">
                        <label>Container Width (px)</label>
                        <input type="number" name="container_width" value="<?= e($theme['container_width']) ?>" min="900" max="1600">
                    </div>
                    <div class="hb-form-group">
                        <label>Section Padding (px)</label>
                        <input type="number" name="section_padding" value="<?= e($theme['section_padding']) ?>" min="30" max="150">
                    </div>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-image-fill"></i> Hero Background</h5>
                </div>
                <div class="hb-form-group">
                    <label>Style</label>
                    <select name="hero_bg_style">
                        <option value="gradient" <?= $theme['hero_bg_style']==='gradient'?'selected':'' ?>>Gradient</option>
                        <option value="solid" <?= $theme['hero_bg_style']==='solid'?'selected':'' ?>>Solid Color</option>
                    </select>
                </div>
                <div class="hb-grid-3">
                    <div class="hb-form-group">
                        <label>Gradient From</label>
                        <div class="hb-color-input">
                            <input type="color" value="<?= e($theme['hero_bg_from']) ?>" oninput="this.nextElementSibling.value=this.value">
                            <input type="text" name="hero_bg_from" value="<?= e($theme['hero_bg_from']) ?>">
                        </div>
                    </div>
                    <div class="hb-form-group">
                        <label>Gradient Via</label>
                        <div class="hb-color-input">
                            <input type="color" value="<?= e($theme['hero_bg_via']) ?>" oninput="this.nextElementSibling.value=this.value">
                            <input type="text" name="hero_bg_via" value="<?= e($theme['hero_bg_via']) ?>">
                        </div>
                    </div>
                    <div class="hb-form-group">
                        <label>Gradient To</label>
                        <div class="hb-color-input">
                            <input type="color" value="<?= e($theme['hero_bg_to']) ?>" oninput="this.nextElementSibling.value=this.value">
                            <input type="text" name="hero_bg_to" value="<?= e($theme['hero_bg_to']) ?>">
                        </div>
                    </div>
                </div>
                <div class="hb-form-group">
                    <label>Solid Color (fallback)</label>
                    <div class="hb-color-input">
                        <input type="color" value="<?= e($theme['hero_bg_solid']) ?>" oninput="this.nextElementSibling.value=this.value">
                        <input type="text" name="hero_bg_solid" value="<?= e($theme['hero_bg_solid']) ?>">
                    </div>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-magic"></i> Effects</h5>
                </div>
                <div class="hb-grid-3">
                    <label class="hb-toggle">
                        <input type="checkbox" name="enable_blobs" value="1" <?= $theme['enable_blobs']==='1'?'checked':'' ?>>
                        <span>Floating Blobs</span>
                    </label>
                    <label class="hb-toggle">
                        <input type="checkbox" name="enable_grid" value="1" <?= $theme['enable_grid']==='1'?'checked':'' ?>>
                        <span>Grid Pattern</span>
                    </label>
                    <label class="hb-toggle">
                        <input type="checkbox" name="enable_animations" value="1" <?= $theme['enable_animations']==='1'?'checked':'' ?>>
                        <span>Animations</span>
                    </label>
                </div>
            </div>

            <div class="hb-save-bar">
                <button type="submit" class="hb-btn primary" style="padding:12px 24px;font-size:14px;">
                    <i class="bi bi-check-lg"></i> Save Design
                </button>
            </div>
        </form>

    <?php elseif ($tab === 'sections'): ?>

        <form method="POST" id="blocksForm">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="save_blocks">

            <div class="hb-card">
                <div class="hb-card-head">
                    <h5 class="hb-card-title"><i class="bi bi-layers-fill"></i> Sections — drag to reorder, toggle to enable/disable</h5>
                </div>

                <div id="blocksList">
                    <?php $i = 0; foreach ($blocks as $key => $b): $i++; ?>
                        <div class="hb-block <?= !$b['is_enabled']?'disabled':'' ?>" draggable="true" data-key="<?= e($key) ?>">
                            <i class="bi bi-grip-vertical hb-block-handle"></i>
                            <div class="hb-block-order"><?= $i ?></div>
                            <div class="hb-block-info">
                                <div class="hb-block-name"><?= e($b['block_name']) ?></div>
                                <span class="hb-block-key"><?= e($key) ?></span>
                            </div>
                            <input type="hidden" name="order[<?= e($key) ?>]" value="<?= (int)$b['sort_order'] ?>" class="order-input">
                            <label class="hb-switch" onclick="event.stopPropagation();">
                                <input type="checkbox" name="enabled[<?= e($key) ?>]" value="1" <?= $b['is_enabled']?'checked':'' ?>
                                       onchange="this.closest('.hb-block').classList.toggle('disabled', !this.checked)">
                                <span class="hb-switch-track"></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="hb-save-bar">
                <button type="submit" class="hb-btn primary" style="padding:12px 24px;font-size:14px;">
                    <i class="bi bi-check-lg"></i> Save Sections
                </button>
            </div>
        </form>

        <script src="/work-portal/assets/js/admin-pages/homepage-builder.js"></script>

    <?php elseif ($tab === 'content'): ?>

        <form method="POST">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="save_content">

            <div class="hb-card">
                <div class="hb-card-head"><h5 class="hb-card-title"><i class="bi bi-stars"></i> Hero Section</h5></div>
                <div class="hb-form-group">
                    <label>Badge Text</label>
                    <input type="text" name="hero_badge" value="<?= e($s('hero_badge')) ?>">
                </div>
                <div class="hb-grid-2">
                    <div class="hb-form-group">
                        <label>Heading Line 1</label>
                        <input type="text" name="hero_title_line1" value="<?= e($s('hero_title_line1')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>Heading Line 2 (gradient)</label>
                        <input type="text" name="hero_title_line2" value="<?= e($s('hero_title_line2')) ?>">
                    </div>
                </div>
                <div class="hb-form-group">
                    <label>Subtitle</label>
                    <textarea name="hero_subtitle"><?= e($s('hero_subtitle')) ?></textarea>
                </div>
                <div class="hb-grid-2">
                    <div class="hb-form-group">
                        <label>Primary Button Text</label>
                        <input type="text" name="hero_btn1_text" value="<?= e($s('hero_btn1_text')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>Primary Button Link</label>
                        <input type="text" name="hero_btn1_link" value="<?= e($s('hero_btn1_link')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>Secondary Button Text</label>
                        <input type="text" name="hero_btn2_text" value="<?= e($s('hero_btn2_text')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>Secondary Button Link</label>
                        <input type="text" name="hero_btn2_link" value="<?= e($s('hero_btn2_link')) ?>">
                    </div>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head"><h5 class="hb-card-title"><i class="bi bi-heart-fill"></i> Why Us Section</h5></div>
                <div class="hb-grid-2">
                    <div class="hb-form-group">
                        <label>Title</label>
                        <input type="text" name="why_title" value="<?= e($s('why_title')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>Subtitle</label>
                        <input type="text" name="why_subtitle" value="<?= e($s('why_subtitle')) ?>">
                    </div>
                </div>
            </div>

            <div class="hb-card">
                <div class="hb-card-head"><h5 class="hb-card-title"><i class="bi bi-megaphone-fill"></i> CTA Section</h5></div>
                <div class="hb-form-group">
                    <label>CTA Title</label>
                    <input type="text" name="cta_title" value="<?= e($s('cta_title')) ?>">
                </div>
                <div class="hb-form-group">
                    <label>CTA Subtitle</label>
                    <textarea name="cta_subtitle"><?= e($s('cta_subtitle')) ?></textarea>
                </div>
                <div class="hb-grid-2">
                    <div class="hb-form-group">
                        <label>CTA Button Text</label>
                        <input type="text" name="cta_btn_text" value="<?= e($s('cta_btn_text')) ?>">
                    </div>
                    <div class="hb-form-group">
                        <label>CTA Button Link</label>
                        <input type="text" name="cta_btn_link" value="<?= e($s('cta_btn_link')) ?>">
                    </div>
                </div>
            </div>

            <div class="hb-save-bar">
                <button type="submit" class="hb-btn primary" style="padding:12px 24px;font-size:14px;">
                    <i class="bi bi-check-lg"></i> Save Content
                </button>
            </div>
        </form>

    <?php elseif ($tab === 'benefits'): ?>

        <div class="hb-card">
            <div class="hb-card-head">
                <h5 class="hb-card-title"><i class="bi bi-heart-fill"></i> Benefits / Why Us Cards</h5>
                <a href="?tab=benefits&benefit_id=0" class="hb-btn primary sm">
                    <i class="bi bi-plus-lg"></i> New Benefit
                </a>
            </div>

            <?php if ($editBenefit !== null || isset($_GET['benefit_id'])): 
                $b = $editBenefit ?: ['id'=>0,'title'=>'','description'=>'','icon'=>'bi-star-fill','color'=>'#2563EB','sort_order'=>count($benefits)+1,'is_active'=>1];
            ?>
                <form method="POST" style="background:#f8fafc;padding:18px;border-radius:12px;margin-bottom:20px;">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="save_benefit">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <div class="hb-grid-2">
                        <div class="hb-form-group">
                            <label>Title</label>
                            <input type="text" name="title" value="<?= e($b['title']) ?>" required>
                        </div>
                        <div class="hb-form-group">
                            <label>Icon (Bootstrap Icon class)</label>
                            <input type="text" name="icon" value="<?= e($b['icon']) ?>" placeholder="bi-star-fill">
                        </div>
                    </div>
                    <div class="hb-form-group">
                        <label>Description</label>
                        <textarea name="description" required><?= e($b['description']) ?></textarea>
                    </div>
                    <div class="hb-grid-3">
                        <div class="hb-form-group">
                            <label>Color</label>
                            <div class="hb-color-input">
                                <input type="color" value="<?= e($b['color']) ?>" oninput="this.nextElementSibling.value=this.value">
                                <input type="text" name="color" value="<?= e($b['color']) ?>">
                            </div>
                        </div>
                        <div class="hb-form-group">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" value="<?= (int)$b['sort_order'] ?>">
                        </div>
                        <div class="hb-form-group">
                            <label>Active</label>
                            <label class="hb-toggle">
                                <input type="checkbox" name="is_active" value="1" <?= $b['is_active']?'checked':'' ?>>
                                <span>Show on homepage</span>
                            </label>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="hb-btn primary"><i class="bi bi-check-lg"></i> Save</button>
                        <a href="?tab=benefits" class="hb-btn">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (empty($benefits)): ?>
                <div class="hb-empty"><i class="bi bi-heart"></i><p>No benefits yet</p></div>
            <?php else: ?>
                <table class="hb-table">
                    <thead>
                        <tr><th width="60">Icon</th><th>Title</th><th>Description</th><th width="80">Active</th><th width="140">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($benefits as $b): ?>
                        <tr>
                            <td>
                                <div style="width:40px;height:40px;border-radius:10px;background:<?= e($b['color']) ?>20;color:<?= e($b['color']) ?>;display:flex;align-items:center;justify-content:center;font-size:18px;">
                                    <i class="bi <?= e($b['icon']) ?>"></i>
                                </div>
                            </td>
                            <td><strong><?= e($b['title']) ?></strong></td>
                            <td style="max-width:400px;font-size:12.5px;color:#64748b;"><?= e(substr($b['description'],0,100)) ?>...</td>
                            <td><?= $b['is_active'] ? '<span style="color:#10b981;font-weight:800;">✓</span>' : '<span style="color:#94a3b8;">—</span>' ?></td>
                            <td>
                                <a href="?tab=benefits&benefit_id=<?= (int)$b['id'] ?>" class="hb-btn sm"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_benefit">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button class="hb-btn sm danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'testimonials'): ?>

        <div class="hb-card">
            <div class="hb-card-head">
                <h5 class="hb-card-title"><i class="bi bi-chat-quote-fill"></i> Testimonials</h5>
                <a href="?tab=testimonials&testi_id=0" class="hb-btn primary sm">
                    <i class="bi bi-plus-lg"></i> New Testimonial
                </a>
            </div>

            <?php if ($editTesti !== null || isset($_GET['testi_id'])):
                $t = $editTesti ?: ['id'=>0,'name'=>'','designation'=>'','company'=>'','message'=>'','rating'=>5,'is_featured'=>0,'is_published'=>1,'sort_order'=>0];
            ?>
                <form method="POST" style="background:#f8fafc;padding:18px;border-radius:12px;margin-bottom:20px;">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="save_testimonial">
                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <div class="hb-grid-3">
                        <div class="hb-form-group"><label>Name</label><input type="text" name="name" value="<?= e($t['name']) ?>" required></div>
                        <div class="hb-form-group"><label>Designation</label><input type="text" name="designation" value="<?= e($t['designation']) ?>"></div>
                        <div class="hb-form-group"><label>Company</label><input type="text" name="company" value="<?= e($t['company']) ?>"></div>
                    </div>
                    <div class="hb-form-group">
                        <label>Message</label>
                        <textarea name="message" required><?= e($t['message']) ?></textarea>
                    </div>
                    <div class="hb-grid-4">
                        <div class="hb-form-group">
                            <label>Rating (1-5)</label>
                            <input type="number" name="rating" value="<?= (int)$t['rating'] ?>" min="1" max="5">
                        </div>
                        <div class="hb-form-group">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" value="<?= (int)$t['sort_order'] ?>">
                        </div>
                        <div class="hb-form-group">
                            <label>Featured</label>
                            <label class="hb-toggle"><input type="checkbox" name="is_featured" value="1" <?= $t['is_featured']?'checked':'' ?>><span>Featured</span></label>
                        </div>
                        <div class="hb-form-group">
                            <label>Published</label>
                            <label class="hb-toggle"><input type="checkbox" name="is_published" value="1" <?= $t['is_published']?'checked':'' ?>><span>Show</span></label>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="hb-btn primary"><i class="bi bi-check-lg"></i> Save</button>
                        <a href="?tab=testimonials" class="hb-btn">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (empty($testimonials)): ?>
                <div class="hb-empty"><i class="bi bi-chat-quote"></i><p>No testimonials yet</p></div>
            <?php else: ?>
                <table class="hb-table">
                    <thead>
                        <tr><th>Name</th><th>Role</th><th>Rating</th><th>Status</th><th width="140">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($testimonials as $t): ?>
                        <tr>
                            <td><strong><?= e($t['name']) ?></strong></td>
                            <td><?= e($t['designation']) ?><?= $t['company'] ? ' • ' . e($t['company']) : '' ?></td>
                            <td><?= str_repeat('★', (int)$t['rating']) ?></td>
                            <td>
                                <?= $t['is_published'] ? '<span style="color:#10b981;font-weight:800;">Published</span>' : '<span style="color:#94a3b8;">Draft</span>' ?>
                                <?= $t['is_featured'] ? ' <span style="color:#f59e0b;">★</span>' : '' ?>
                            </td>
                            <td>
                                <a href="?tab=testimonials&testi_id=<?= (int)$t['id'] ?>" class="hb-btn sm"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_testimonial">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button class="hb-btn sm danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
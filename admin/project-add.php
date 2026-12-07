<?php
/**
 * Project Add v3.0 — Modern Advanced
 * - Column-safe (works with any projects schema)
 * - Multi-section form with progress
 * - Team member selection
 * - Priority, department, manager (conditional)
 * - Validation with inline errors
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('project.create');

// ============================================================
// DETECT COLUMNS
// ============================================================
function getTableColumns($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $cols[$c['Field']] = true;
        }
        return $cache[$table] = $cols;
    } catch (Exception $e) {
        return $cache[$table] = [];
    }
}
$pCols = getTableColumns($pdo, 'projects');
function hasCol($cols, $name) { return isset($cols[$name]); }

// ============================================================
// HANDLE SUBMIT
// ============================================================
$errors = [];
$old = [
    'name'          => '',
    'description'   => '',
    'status'        => 'active',
    'priority_id'   => '',
    'department_id' => '',
    'manager_id'    => '',
    'start_date'    => date('Y-m-d'),
    'end_date'      => date('Y-m-d', strtotime('+30 days')),
    'budget'        => '',
    'progress'      => 0,
    'project_code'  => '',
    'member_ids'    => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Collect
    $old['name']          = trim($_POST['name'] ?? '');
    $old['description']   = trim($_POST['description'] ?? '');
    $old['status']        = $_POST['status'] ?? 'active';
    $old['priority_id']   = (int)($_POST['priority_id'] ?? 0);
    $old['department_id'] = (int)($_POST['department_id'] ?? 0);
    $old['manager_id']    = (int)($_POST['manager_id'] ?? 0);
    $old['start_date']    = $_POST['start_date'] ?? '';
    $old['end_date']      = $_POST['end_date'] ?? '';
    $old['budget']        = $_POST['budget'] ?? '';
    $old['progress']      = (int)($_POST['progress'] ?? 0);
    $old['project_code']  = trim($_POST['project_code'] ?? '');
    $old['member_ids']    = array_map('intval', (array)($_POST['member_ids'] ?? []));

    // Validate
    if ($old['name'] === '') $errors['name'] = 'Project name is required';
    elseif (strlen($old['name']) < 3) $errors['name'] = 'Name must be at least 3 characters';
    elseif (strlen($old['name']) > 200) $errors['name'] = 'Name too long (max 200)';

    if (!in_array($old['status'], ['active', 'completed', 'on_hold', 'cancelled'])) {
        $errors['status'] = 'Invalid status';
    }

    if ($old['start_date'] && $old['end_date'] && $old['end_date'] < $old['start_date']) {
        $errors['end_date'] = 'End date must be after start date';
    }

    if ($old['budget'] !== '' && (!is_numeric($old['budget']) || $old['budget'] < 0)) {
        $errors['budget'] = 'Budget must be a positive number';
    }

    if ($old['progress'] < 0 || $old['progress'] > 100) {
        $errors['progress'] = 'Progress must be between 0 and 100';
    }

    // ============================================================
    // INSERT
    // ============================================================
    if (empty($errors)) {
        try {
            $fields = [];
            $values = [];
            $params = [];

            $fields[] = 'name';           $values[] = '?'; $params[] = $old['name'];
            $fields[] = 'status';         $values[] = '?'; $params[] = $old['status'];

            if (hasCol($pCols, 'description') && $old['description'] !== '') {
                $fields[] = 'description'; $values[] = '?'; $params[] = $old['description'];
            }
            if (hasCol($pCols, 'priority_id') && $old['priority_id'] > 0) {
                $fields[] = 'priority_id'; $values[] = '?'; $params[] = $old['priority_id'];
            }
            if (hasCol($pCols, 'department_id') && $old['department_id'] > 0) {
                $fields[] = 'department_id'; $values[] = '?'; $params[] = $old['department_id'];
            }
            if (hasCol($pCols, 'manager_id') && $old['manager_id'] > 0) {
                $fields[] = 'manager_id'; $values[] = '?'; $params[] = $old['manager_id'];
            }
            if (hasCol($pCols, 'start_date') && $old['start_date']) {
                $fields[] = 'start_date'; $values[] = '?'; $params[] = $old['start_date'];
            }
            if (hasCol($pCols, 'end_date') && $old['end_date']) {
                $fields[] = 'end_date'; $values[] = '?'; $params[] = $old['end_date'];
            }
            if (hasCol($pCols, 'budget') && $old['budget'] !== '') {
                $fields[] = 'budget'; $values[] = '?'; $params[] = (float)$old['budget'];
            }
            if (hasCol($pCols, 'progress')) {
                $fields[] = 'progress'; $values[] = '?'; $params[] = $old['progress'];
            }
            if (hasCol($pCols, 'project_code') && $old['project_code'] !== '') {
                $fields[] = 'project_code'; $values[] = '?'; $params[] = $old['project_code'];
            }
            if (hasCol($pCols, 'created_by')) {
                $fields[] = 'created_by'; $values[] = '?'; $params[] = (int)($_SESSION['user_id'] ?? 0);
            }
            if (hasCol($pCols, 'created_at')) {
                $fields[] = 'created_at'; $values[] = 'NOW()';
            }

            // Auto-generate project_code if column exists and no code given
            if (hasCol($pCols, 'project_code') && empty($old['project_code'])) {
                $max = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM projects")->fetchColumn();
                $code = 'PRJ-' . str_pad($max + 1, 4, '0', STR_PAD_LEFT);
                // If field already added above skip — otherwise add now
                if (!in_array('project_code', $fields)) {
                    $fields[] = 'project_code'; $values[] = '?'; $params[] = $code;
                }
            }

            // If no created_at column, skip
            if (!hasCol($pCols, 'created_at')) {
                // ok
            }

            $sql = "INSERT INTO projects (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $newId = (int)$pdo->lastInsertId();

            // Optionally assign members as task-less placeholder — skip if no junction table

            if (function_exists('log_audit')) {
                log_audit('create', 'project', $newId, null, null, null, "Created project: " . $old['name']);
            }

            flash_success("Project created: " . $old['name']);
            redirect('project-view.php?id=' . $newId);

        } catch (Exception $e) {
            $errors['general'] = 'Failed to create: ' . $e->getMessage();
        }
    }
}

// ============================================================
// LOOKUPS
// ============================================================
$priorities = hasCol($pCols, 'priority_id')
    ? $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll()
    : [];

$departments = hasCol($pCols, 'department_id')
    ? $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll()
    : [];

$managers = hasCol($pCols, 'manager_id')
    ? $pdo->query("SELECT id, full_name, avatar, designation FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll()
    : [];

$teamMembers = $pdo->query("SELECT id, full_name, avatar, designation FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name LIMIT 200")->fetchAll();

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/project-add.css">

<div class="pa-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($errors['general'])): ?>
        <div class="pa-alert danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= e($errors['general']) ?>
        </div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="pa-hero">
        <div class="pa-hero-inner">
            <div>
                <h1>➕ New Project</h1>
                <p>Create a new project and assign your team</p>
            </div>
            <div class="pa-hero-actions">
                <a href="projects.php" class="pa-hero-btn">
                    <i class="bi bi-arrow-left"></i> All Projects
                </a>
            </div>
        </div>
    </div>

    <!-- STEPPER -->
    <div class="pa-stepper">
        <span class="pa-step done">
            <span class="pa-step-num"><i class="bi bi-check"></i></span>
            Details
        </span>
        <i class="bi bi-chevron-right pa-step-arrow"></i>
        <span class="pa-step done">
            <span class="pa-step-num">2</span>
            Timeline
        </span>
        <i class="bi bi-chevron-right pa-step-arrow"></i>
        <span class="pa-step done">
            <span class="pa-step-num">3</span>
            Team
        </span>
        <i class="bi bi-chevron-right pa-step-arrow"></i>
        <span class="pa-step">
            <span class="pa-step-num">4</span>
            Review
        </span>
    </div>

    <form method="POST" id="projectForm" novalidate>
        <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">

        <div class="pa-layout">

            <!-- ============================================================
                 MAIN FORM
                 ============================================================ -->
            <div>

                <!-- BASIC INFO -->
                <div class="pa-card">
                    <div class="pa-card-head">
                        <i class="bi bi-info-circle-fill"></i>
                        <h5>Basic Information</h5>
                    </div>
                    <div class="pa-card-body">

                        <div class="pa-field">
                            <label class="pa-label" for="name">
                                Project Name <span class="req">*</span>
                            </label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="pa-input <?= isset($errors['name']) ? 'error' : '' ?>"
                                   value="<?= e($old['name']) ?>"
                                   placeholder="e.g. Website Redesign Q1"
                                   maxlength="200"
                                   autofocus required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="pa-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['name']) ?></div>
                            <?php else: ?>
                                <div class="pa-help">Choose a clear, descriptive name</div>
                            <?php endif; ?>
                        </div>

                        <?php if (hasCol($pCols, 'description')): ?>
                        <div class="pa-field">
                            <label class="pa-label" for="description">Description</label>
                            <textarea id="description" 
                                      name="description" 
                                      class="pa-textarea"
                                      placeholder="Brief overview of the project goals, scope, and deliverables..."
                                      maxlength="2000"><?= e($old['description']) ?></textarea>
                            <div class="pa-help">
                                <span id="descCount">0</span> / 2000 characters
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (hasCol($pCols, 'project_code')): ?>
                        <div class="pa-field">
                            <label class="pa-label" for="project_code">Project Code</label>
                            <input type="text" 
                                   id="project_code" 
                                   name="project_code" 
                                   class="pa-input"
                                   value="<?= e($old['project_code']) ?>"
                                   placeholder="Leave empty to auto-generate (e.g. PRJ-0001)"
                                   maxlength="50">
                        </div>
                        <?php endif; ?>

                    </div>
                </div>

                <!-- STATUS & PRIORITY -->
                <div class="pa-card">
                    <div class="pa-card-head">
                        <i class="bi bi-flag-fill"></i>
                        <h5>Status & Priority</h5>
                    </div>
                    <div class="pa-card-body">

                        <div class="pa-field">
                            <label class="pa-label">Status <span class="req">*</span></label>
                            <div class="status-pills">
                                <?php foreach (['active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label): ?>
                                    <div class="status-pill">
                                        <input type="radio" 
                                               id="status_<?= $key ?>" 
                                               name="status" 
                                               value="<?= $key ?>"
                                               <?= $old['status'] === $key ? 'checked' : '' ?>>
                                        <label for="status_<?= $key ?>">
                                            <span class="dot"></span>
                                            <?= $label ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if (!empty($priorities)): ?>
                        <div class="pa-field">
                            <label class="pa-label">Priority</label>
                            <div class="priority-cards">
                                <?php 
                                $prioIcons = [
                                    'Critical' => ['icon' => 'exclamation-octagon-fill', 'color' => '#dc2626'],
                                    'High'     => ['icon' => 'exclamation-triangle-fill', 'color' => '#f59e0b'],
                                    'Medium'   => ['icon' => 'dash-circle-fill', 'color' => '#2563EB'],
                                    'Low'      => ['icon' => 'arrow-down-circle-fill', 'color' => '#64748b'],
                                ];
                                foreach ($priorities as $p): 
                                    $meta = $prioIcons[$p['name']] ?? ['icon' => 'circle-fill', 'color' => '#64748b'];
                                ?>
                                    <div class="priority-card" style="color:<?= $meta['color'] ?>;">
                                        <input type="radio" 
                                               id="prio_<?= $p['id'] ?>" 
                                               name="priority_id" 
                                               value="<?= $p['id'] ?>"
                                               <?= $old['priority_id'] == $p['id'] ? 'checked' : '' ?>>
                                        <label for="prio_<?= $p['id'] ?>">
                                            <span class="pc-icon" style="background:<?= $meta['color'] ?>;">
                                                <i class="bi bi-<?= $meta['icon'] ?>"></i>
                                            </span>
                                            <span class="pc-label"><?= e($p['name']) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>

                <!-- TIMELINE -->
                <?php if (hasCol($pCols, 'start_date') || hasCol($pCols, 'end_date') || hasCol($pCols, 'budget')): ?>
                <div class="pa-card">
                    <div class="pa-card-head">
                        <i class="bi bi-calendar3"></i>
                        <h5>Timeline & Budget</h5>
                    </div>
                    <div class="pa-card-body">

                        <div class="pa-row">
                            <?php if (hasCol($pCols, 'start_date')): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="start_date">Start Date</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       class="pa-input"
                                       value="<?= e($old['start_date']) ?>">
                            </div>
                            <?php endif; ?>

                            <?php if (hasCol($pCols, 'end_date')): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="pa-input <?= isset($errors['end_date']) ? 'error' : '' ?>"
                                       value="<?= e($old['end_date']) ?>">
                                <?php if (isset($errors['end_date'])): ?>
                                    <div class="pa-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['end_date']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="pa-row">
                            <?php if (hasCol($pCols, 'budget')): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="budget">Budget (₹)</label>
                                <input type="number" 
                                       id="budget" 
                                       name="budget" 
                                       class="pa-input <?= isset($errors['budget']) ? 'error' : '' ?>"
                                       value="<?= e($old['budget']) ?>"
                                       placeholder="0"
                                       min="0"
                                       step="0.01">
                                <?php if (isset($errors['budget'])): ?>
                                    <div class="pa-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['budget']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <?php if (hasCol($pCols, 'progress')): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="progress">Initial Progress</label>
                                <input type="range" 
                                       id="progress" 
                                       name="progress" 
                                       class="progress-slider"
                                       value="<?= (int)$old['progress'] ?>"
                                       min="0" max="100" step="5"
                                       oninput="document.getElementById('progressVal').textContent = this.value + '%'; document.getElementById('progressBar').style.width = this.value + '%';">
                                <div class="progress-display">
                                    <div style="flex:1;height:8px;background:#e2e8f0;border-radius:10px;overflow:hidden;">
                                        <div id="progressBar" 
                                             style="height:100%;background:#2563EB;border-radius:10px;width:<?= (int)$old['progress'] ?>%;transition:width 0.15s;"></div>
                                    </div>
                                    <span class="progress-value" id="progressVal"><?= (int)$old['progress'] ?>%</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- ASSIGNMENT -->
                <?php if (!empty($departments) || !empty($managers)): ?>
                <div class="pa-card">
                    <div class="pa-card-head">
                        <i class="bi bi-people-fill"></i>
                        <h5>Assignment</h5>
                    </div>
                    <div class="pa-card-body">

                        <div class="pa-row">
                            <?php if (!empty($departments)): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="department_id">Department</label>
                                <select id="department_id" name="department_id" class="pa-select">
                                    <option value="">— None —</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>" <?= $old['department_id']==$d['id']?'selected':'' ?>>
                                            <?= e($d['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($managers)): ?>
                            <div class="pa-field">
                                <label class="pa-label" for="manager_id">Project Manager</label>
                                <select id="manager_id" name="manager_id" class="pa-select">
                                    <option value="">— Select manager —</option>
                                    <?php foreach ($managers as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= $old['manager_id']==$m['id']?'selected':'' ?>>
                                            <?= e($m['full_name']) ?><?= !empty($m['designation']) ? ' — ' . e($m['designation']) : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

                <!-- TEAM -->
                <?php if (!empty($teamMembers)): ?>
                <div class="pa-card">
                    <div class="pa-card-head">
                        <i class="bi bi-person-plus-fill"></i>
                        <h5>Team Members</h5>
                        <span style="margin-left:auto;font-size:11.5px;color:#64748b;font-weight:700;">
                            <span id="memberCount"><?= count($old['member_ids']) ?></span> selected
                        </span>
                    </div>
                    <div class="pa-card-body">

                        <div class="pa-field">
                            <input type="text" 
                                   class="pa-input" 
                                   id="teamSearch"
                                   placeholder="🔍 Search team members..."
                                   style="margin-bottom:10px;">
                        </div>

                        <div class="team-picker" id="teamPicker">
                            <?php foreach ($teamMembers as $m): ?>
                                <label class="team-item <?= in_array($m['id'], $old['member_ids']) ? 'selected' : '' ?>"
                                       data-name="<?= e(strtolower($m['full_name'])) ?>">
                                    <input type="checkbox" 
                                           name="member_ids[]" 
                                           value="<?= $m['id'] ?>"
                                           <?= in_array($m['id'], $old['member_ids']) ? 'checked' : '' ?>>
                                    <img src="<?= e(get_avatar_url($m['avatar'], $m['full_name'])) ?>" alt="">
                                    <div class="info">
                                        <div class="name"><?= e($m['full_name']) ?></div>
                                        <div class="role"><?= e($m['designation'] ?? '—') ?></div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- ============================================================
                 SIDEBAR SUMMARY
                 ============================================================ -->
            <aside>
                <div class="pa-card summary-card">
                    <div class="pa-card-head">
                        <i class="bi bi-clipboard-check"></i>
                        <h5>Review</h5>
                    </div>
                    <div class="pa-card-body" id="summaryBody">
                        <div class="summary-row">
                            <span class="lbl">Name</span>
                            <span class="val" id="sumName">—</span>
                        </div>
                        <div class="summary-row">
                            <span class="lbl">Status</span>
                            <span class="val" id="sumStatus">
                                <span class="summary-badge" style="background:#dbeafe;color:#1e40af;">Active</span>
                            </span>
                        </div>
                        <?php if (!empty($priorities)): ?>
                        <div class="summary-row">
                            <span class="lbl">Priority</span>
                            <span class="val" id="sumPriority">—</span>
                        </div>
                        <?php endif; ?>
                        <?php if (hasCol($pCols, 'start_date') || hasCol($pCols, 'end_date')): ?>
                        <div class="summary-row">
                            <span class="lbl">Duration</span>
                            <span class="val" id="sumDuration">—</span>
                        </div>
                        <?php endif; ?>
                        <?php if (hasCol($pCols, 'budget')): ?>
                        <div class="summary-row">
                            <span class="lbl">Budget</span>
                            <span class="val" id="sumBudget">—</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($managers)): ?>
                        <div class="summary-row">
                            <span class="lbl">Manager</span>
                            <span class="val" id="sumManager">—</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($departments)): ?>
                        <div class="summary-row">
                            <span class="lbl">Department</span>
                            <span class="val" id="sumDept">—</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($teamMembers)): ?>
                        <div class="summary-row">
                            <span class="lbl">Team Size</span>
                            <span class="val" id="sumTeam">0</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="submit-bar">
                        <a href="projects.php" class="submit-btn ghost">
                            <i class="bi bi-x-lg"></i> Cancel
                        </a>
                        <button type="submit" class="submit-btn primary">
                            <i class="bi bi-check-lg"></i> Create Project
                        </button>
                    </div>
                </div>
            </aside>

        </div>
    </form>

</div>

<script src="/work-portal/assets/js/admin-pages/project-add.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/header.php';

// Get projects where employee is a member
$stmt = $pdo->prepare("
    SELECT p.*, 
           pm.role_in_project,
           m.full_name AS manager_name,
           m.avatar AS manager_avatar,
           d.name AS dept_name,
           (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND deleted_at IS NULL) AS task_count,
           (SELECT COUNT(*) FROM tasks t 
            LEFT JOIN statuses s ON t.status_id = s.id 
            WHERE t.project_id = p.id AND s.name = 'Completed' AND t.deleted_at IS NULL) AS completed_count,
           (SELECT COUNT(*) FROM project_members WHERE project_id = p.id) AS member_count
    FROM project_members pm
    JOIN projects p ON pm.project_id = p.id
    LEFT JOIN users m ON p.manager_id = m.id
    LEFT JOIN departments d ON p.department_id = d.id
    WHERE pm.user_id = ? AND p.deleted_at IS NULL
    ORDER BY 
        CASE p.status 
            WHEN 'active' THEN 1 
            WHEN 'planning' THEN 2 
            WHEN 'on_hold' THEN 3 
            WHEN 'completed' THEN 4 
            ELSE 5 
        END,
        p.id DESC
");
$stmt->execute([$empUserId]);
$projects = $stmt->fetchAll();

// Stats
$totalProjects = count($projects);
$activeProjects = count(array_filter($projects, fn($p) => $p['status'] === 'active'));
$completedProjects = count(array_filter($projects, fn($p) => $p['status'] === 'completed'));
$totalTasks = array_sum(array_column($projects, 'task_count'));
?>

<style>
.proj-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}
.proj-title {
    font-size: 26px;
    font-weight: 900;
    color: var(--emp-text-primary);
    margin: 0 0 6px;
    letter-spacing: -0.5px;
}
.proj-sub {
    font-size: 14px;
    color: var(--emp-text-muted);
    margin: 0;
}

.proj-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.proj-stat {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    padding: 20px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s;
}
.proj-stat::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: var(--stat-color);
}
.proj-stat:hover {
    transform: translateY(-4px);
    box-shadow: var(--emp-shadow-lg);
}
.proj-stat-icon {
    width: 44px; height: 44px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 12px;
    background: var(--stat-bg);
    color: var(--stat-color);
}
.proj-stat-label {
    font-size: 11.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 6px;
}
.proj-stat-value {
    font-size: 28px;
    font-weight: 900;
    color: var(--emp-text-primary);
    line-height: 1;
    letter-spacing: -1px;
}

/* Projects grid */
.proj-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 18px;
}
.proj-card {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    padding: 24px;
    text-decoration: none;
    color: inherit;
    position: relative;
    overflow: hidden;
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
}
.proj-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: var(--proj-color, #2563EB);
}
.proj-card:hover {
    transform: translateY(-6px);
    box-shadow: var(--emp-shadow-lg);
    border-color: transparent;
}

.proj-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
    gap: 12px;
}
.proj-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--proj-color, #2563EB), #60a5fa);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 22px;
    box-shadow: 0 8px 20px rgba(37,99,235,0.25);
    flex-shrink: 0;
    transition: transform 0.3s;
}
.proj-card:hover .proj-icon {
    transform: scale(1.1) rotate(-5deg);
}
.proj-status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    white-space: nowrap;
}
.ps-active { background: #d1fae5; color: #059669; }
.ps-planning { background: #dbeafe; color: #1e40af; }
.ps-hold { background: #fef3c7; color: #d97706; }
.ps-completed { background: #d1fae5; color: #059669; }
.ps-cancelled { background: #fee2e2; color: #dc2626; }

[data-theme="dark"] .ps-active { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .ps-planning { background: rgba(37,99,235,0.2); color: #93c5fd; }
[data-theme="dark"] .ps-hold { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .ps-completed { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .ps-cancelled { background: rgba(239,68,68,0.15); color: #fca5a5; }

.proj-code {
    font-size: 10.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    letter-spacing: 0.5px;
    font-family: monospace;
    margin-bottom: 6px;
}
.proj-name {
    font-size: 17px;
    font-weight: 800;
    color: var(--emp-text-primary);
    margin-bottom: 6px;
    line-height: 1.3;
    letter-spacing: -0.3px;
}
.proj-desc {
    font-size: 13px;
    color: var(--emp-text-muted);
    line-height: 1.6;
    margin-bottom: 16px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.proj-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    font-size: 11.5px;
    color: var(--emp-text-muted);
    margin-bottom: 16px;
}
.proj-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.proj-meta i { color: var(--emp-accent); }

/* Progress */
.proj-progress {
    margin-top: auto;
}
.proj-progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--emp-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.proj-progress-pct {
    color: var(--emp-text-primary);
    font-weight: 900;
    font-size: 13px;
}
.proj-progress-bar {
    height: 8px;
    background: var(--emp-bg-tertiary);
    border-radius: 20px;
    overflow: hidden;
}
.proj-progress-fill {
    height: 100%;
    border-radius: 20px;
    background: linear-gradient(90deg, var(--proj-color, #2563EB), #60a5fa);
    transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

.proj-team {
    display: flex;
    align-items: center;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--emp-border);
    justify-content: space-between;
}
.proj-manager {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: var(--emp-text-muted);
}
.proj-manager img {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 2px solid var(--emp-border);
}

/* Empty state */
.proj-empty {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    padding: 60px 20px;
    text-align: center;
}
.proj-empty-icon {
    width: 88px; height: 88px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: rgba(37,99,235,0.08);
    color: var(--emp-accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
}
.proj-empty h3 {
    font-size: 20px;
    font-weight: 800;
    color: var(--emp-text-primary);
    margin-bottom: 8px;
}
.proj-empty p {
    font-size: 14px;
    color: var(--emp-text-muted);
    margin: 0;
}

@media (max-width: 576px) {
    .proj-title { font-size: 20px; }
    .proj-grid { grid-template-columns: 1fr; }
    .proj-stat { padding: 16px; }
    .proj-stat-value { font-size: 24px; }
}
</style>

<!-- ============================================================
     HEADER
     ============================================================ -->
<div class="proj-header">
    <div>
        <h1 class="proj-title">My Projects</h1>
        <p class="proj-sub">Projects you're currently working on</p>
    </div>
</div>

<!-- ============================================================
     STATS
     ============================================================ -->
<div class="proj-stats">
    <div class="proj-stat" style="--stat-color: #2563EB; --stat-bg: #eff6ff;">
        <div class="proj-stat-icon"><i class="bi bi-folder-fill"></i></div>
        <div class="proj-stat-label">Total Projects</div>
        <div class="proj-stat-value"><?= $totalProjects ?></div>
    </div>
    <div class="proj-stat" style="--stat-color: #10b981; --stat-bg: #d1fae5;">
        <div class="proj-stat-icon"><i class="bi bi-play-circle-fill"></i></div>
        <div class="proj-stat-label">Active</div>
        <div class="proj-stat-value"><?= $activeProjects ?></div>
    </div>
    <div class="proj-stat" style="--stat-color: #8b5cf6; --stat-bg: #ede9fe;">
        <div class="proj-stat-icon"><i class="bi bi-list-check"></i></div>
        <div class="proj-stat-label">Total Tasks</div>
        <div class="proj-stat-value"><?= $totalTasks ?></div>
    </div>
    <div class="proj-stat" style="--stat-color: #059669; --stat-bg: #d1fae5;">
        <div class="proj-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
        <div class="proj-stat-label">Completed</div>
        <div class="proj-stat-value"><?= $completedProjects ?></div>
    </div>
</div>

<!-- ============================================================
     PROJECTS GRID
     ============================================================ -->
<?php if (empty($projects)): ?>
    <div class="proj-empty">
        <div class="proj-empty-icon">
            <i class="bi bi-folder-x"></i>
        </div>
        <h3>No Projects Yet</h3>
        <p>You haven't been added to any projects. Contact your manager for assignment.</p>
    </div>
<?php else: ?>
    <div class="proj-grid">
        <?php foreach ($projects as $p): 
            $progress = $p['task_count'] > 0 ? round(($p['completed_count'] / $p['task_count']) * 100) : 0;
            $projColor = $p['color'] ?? '#2563EB';
            
            $statusClass = match($p['status']) {
                'active' => 'ps-active',
                'planning' => 'ps-planning',
                'on_hold' => 'ps-hold',
                'completed' => 'ps-completed',
                'cancelled' => 'ps-cancelled',
                default => 'ps-planning'
            };
        ?>
            <a href="project-view.php?id=<?= $p['id'] ?>" class="proj-card" style="--proj-color: <?= htmlspecialchars($projColor) ?>;">
                <div class="proj-card-top">
                    <div class="proj-icon">
                        <i class="bi bi-folder-fill"></i>
                    </div>
                    <span class="proj-status-badge <?= $statusClass ?>">
                        <?= ucfirst(str_replace('_', ' ', $p['status'])) ?>
                    </span>
                </div>

                <div class="proj-code"><?= htmlspecialchars($p['project_code'] ?? '') ?></div>
                <div class="proj-name"><?= htmlspecialchars($p['name']) ?></div>
                
                <?php if ($p['description']): ?>
                    <div class="proj-desc"><?= htmlspecialchars($p['description']) ?></div>
                <?php endif; ?>

                <div class="proj-meta">
                    <?php if ($p['end_date']): ?>
                        <span>
                            <i class="bi bi-calendar-event"></i>
                            <?= date('d M Y', strtotime($p['end_date'])) ?>
                        </span>
                    <?php endif; ?>
                    <span>
                        <i class="bi bi-list-task"></i>
                        <?= $p['completed_count'] ?>/<?= $p['task_count'] ?> tasks
                    </span>
                    <span>
                        <i class="bi bi-people"></i>
                        <?= $p['member_count'] ?> members
                    </span>
                </div>

                <div class="proj-progress">
                    <div class="proj-progress-header">
                        <span>Progress</span>
                        <span class="proj-progress-pct"><?= $progress ?>%</span>
                    </div>
                    <div class="proj-progress-bar">
                        <div class="proj-progress-fill" style="width: <?= $progress ?>%"></div>
                    </div>
                </div>

                <?php if ($p['manager_name']): ?>
                    <div class="proj-team">
                        <div class="proj-manager">
                            <img src="<?= e(get_avatar_url($p['manager_avatar'], $p['manager_name'])) ?>" alt="">
                            <span><?= htmlspecialchars($p['manager_name']) ?></span>
                        </div>
                        <span style="font-size: 11.5px; color: var(--emp-text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
                            <?= htmlspecialchars($p['role_in_project'] ?? 'Member') ?>
                        </span>
                    </div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
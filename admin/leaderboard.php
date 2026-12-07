<?php
/**
 * Leaderboard v2.0 — Enhanced
 * - Summary stats
 * - Trend indicators (vs previous period)
 * - Achievement badges
 * - Department leaderboard
 * - Chart + Export
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

// ============================================================
// PERIOD CONFIG
// ============================================================
$periodOptions = [
    'week'    => ['days' => 7,   'label' => 'This Week',    'prev' => 'Last Week'],
    'month'   => ['days' => 30,  'label' => 'This Month',   'prev' => 'Last Month'],
    'quarter' => ['days' => 90,  'label' => 'This Quarter', 'prev' => 'Last Quarter'],
    'year'    => ['days' => 365, 'label' => 'This Year',    'prev' => 'Last Year'],
    'all'     => ['days' => 0,   'label' => 'All Time',     'prev' => ''],
];

$period = $_GET['period'] ?? 'month';
if (!isset($periodOptions[$period])) $period = 'month';
$config = $periodOptions[$period];
$days = $config['days'];

// Department filter
$deptFilter = (int)($_GET['dept'] ?? 0);

// View tab
$view = $_GET['view'] ?? 'individual';
if (!in_array($view, ['individual', 'department'])) $view = 'individual';

// Build date conditions
$currentWhere = '';
$prevWhere = '';
if ($days > 0) {
    $currentWhere = "AND t.completed_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
    $prevWhere = "AND t.completed_at >= DATE_SUB(NOW(), INTERVAL " . ($days * 2) . " DAY)
                  AND t.completed_at < DATE_SUB(NOW(), INTERVAL $days DAY)";
}

$deptCond = $deptFilter > 0 ? "AND u.department_id = " . (int)$deptFilter : '';

// ============================================================
// CURRENT LEADERS
// ============================================================
$leaders = $pdo->query("
    SELECT u.id, u.full_name, u.avatar, u.designation, u.email,
           d.name AS dept, d.id AS dept_id,
           COUNT(t.id) AS completed,
           AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.completed_at)) AS avg_hours,
           ROUND(AVG(t.completion_percent) * 100, 0) AS avg_pct,
           SUM(CASE WHEN t.due_date IS NOT NULL AND t.completed_at <= t.due_date THEN 1 ELSE 0 END) AS on_time,
           SUM(CASE WHEN t.due_date IS NOT NULL THEN 1 ELSE 0 END) AS with_due
    FROM users u
    JOIN tasks t ON t.assignee_id = u.id
    LEFT JOIN statuses s ON t.status_id = s.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE s.name = 'Completed' AND t.deleted_at IS NULL
      $currentWhere
      $deptCond
    GROUP BY u.id, d.name, d.id
    ORDER BY completed DESC, avg_hours ASC
    LIMIT 50
")->fetchAll();

// ============================================================
// PREVIOUS PERIOD (for trend comparison)
// ============================================================
$prevLeadersMap = [];
if ($days > 0) {
    $prevLeaders = $pdo->query("
        SELECT u.id, COUNT(t.id) AS completed
        FROM users u
        JOIN tasks t ON t.assignee_id = u.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE s.name = 'Completed' AND t.deleted_at IS NULL
          $prevWhere
          $deptCond
        GROUP BY u.id
    ")->fetchAll();
    foreach ($prevLeaders as $p) {
        $prevLeadersMap[(int)$p['id']] = (int)$p['completed'];
    }
}

// ============================================================
// TREND COMPUTATION & ACHIEVEMENTS
// ============================================================
foreach ($leaders as &$l) {
    $prev = $prevLeadersMap[(int)$l['id']] ?? 0;
    $curr = (int)$l['completed'];

    $l['prev_completed'] = $prev;
    if ($prev > 0) {
        $l['trend_pct'] = round((($curr - $prev) / $prev) * 100);
    } elseif ($curr > 0) {
        $l['trend_pct'] = 100; // new performer
    } else {
        $l['trend_pct'] = 0;
    }
    $l['trend_dir'] = $l['trend_pct'] > 0 ? 'up' : ($l['trend_pct'] < 0 ? 'down' : 'flat');

    // On-time percentage
    $l['on_time_pct'] = $l['with_due'] > 0
        ? round(($l['on_time'] / $l['with_due']) * 100)
        : null;

    // Achievements
    $badges = [];
    if ($curr >= 20) $badges[] = ['icon' => 'fire', 'label' => 'Hot Streak', 'color' => '#ef4444'];
    if ($curr >= 10 && $curr < 20) $badges[] = ['icon' => 'lightning-charge-fill', 'label' => 'Productive', 'color' => '#f59e0b'];
    if (($l['avg_hours'] ?? 0) > 0 && $l['avg_hours'] < 24) $badges[] = ['icon' => 'rocket-takeoff-fill', 'label' => 'Speedster', 'color' => '#8b5cf6'];
    if (($l['avg_pct'] ?? 0) >= 95) $badges[] = ['icon' => 'bullseye', 'label' => 'Precision', 'color' => '#10b981'];
    if (($l['on_time_pct'] ?? 0) >= 90 && $l['with_due'] >= 3) $badges[] = ['icon' => 'clock-history', 'label' => 'On Time', 'color' => '#0ea5e9'];
    if ($l['trend_pct'] >= 50 && $prev > 0) $badges[] = ['icon' => 'graph-up-arrow', 'label' => 'Rising', 'color' => '#2563EB'];
    $l['badges'] = $badges;
}
unset($l);

// ============================================================
// DEPARTMENT LEADERBOARD
// ============================================================
$deptLeaders = [];
if ($view === 'department') {
    $deptLeaders = $pdo->query("
        SELECT d.id, d.name AS dept,
               COUNT(DISTINCT u.id) AS members,
               COUNT(t.id) AS completed,
               AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.completed_at)) AS avg_hours,
               ROUND(AVG(t.completion_percent) * 100, 0) AS avg_pct,
               COUNT(t.id) / NULLIF(COUNT(DISTINCT u.id), 0) AS per_member
        FROM departments d
        LEFT JOIN users u ON u.department_id = d.id AND u.deleted_at IS NULL
        LEFT JOIN tasks t ON t.assignee_id = u.id AND t.deleted_at IS NULL
        LEFT JOIN statuses s ON t.status_id = s.id AND s.name = 'Completed'
        WHERE t.id IS NOT NULL
          $currentWhere
        GROUP BY d.id
        ORDER BY completed DESC
        LIMIT 30
    ")->fetchAll();
}

// ============================================================
// SUMMARY STATS
// ============================================================
$totalCompleted = array_sum(array_column($leaders, 'completed'));
$totalMembers = count($leaders);
$avgTimeAll = 0;
$avgOnTime = null;
$countOnTime = 0;
$sumOnTime = 0;

foreach ($leaders as $l) {
    if ($l['avg_hours'] > 0) $avgTimeAll += $l['avg_hours'];
    if ($l['on_time_pct'] !== null) {
        $sumOnTime += $l['on_time_pct'];
        $countOnTime++;
    }
}
$avgTimeAll = $totalMembers > 0 ? round($avgTimeAll / $totalMembers, 1) : 0;
$avgOnTime = $countOnTime > 0 ? round($sumOnTime / $countOnTime) : null;

// Top department
$topDept = null;
$deptStats = [];
foreach ($leaders as $l) {
    if ($l['dept']) {
        $deptStats[$l['dept']] = ($deptStats[$l['dept']] ?? 0) + (int)$l['completed'];
    }
}
if (!empty($deptStats)) {
    arsort($deptStats);
    $topDeptName = array_key_first($deptStats);
    $topDept = ['name' => $topDeptName, 'count' => $deptStats[$topDeptName]];
}

// Departments list for filter
$allDepts = $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name")->fetchAll();

// ============================================================
// CSV EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leaderboard_' . $period . '_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Rank', 'Employee', 'Designation', 'Department', 'Completed', 'Avg Hours', 'Avg Progress %', 'On-Time %', 'Trend %']);
    foreach ($leaders as $i => $l) {
        fputcsv($out, [
            $i + 1,
            $l['full_name'],
            $l['designation'] ?? '',
            $l['dept'] ?? '',
            $l['completed'],
            round($l['avg_hours'] ?? 0, 1),
            $l['avg_pct'] ?? 0,
            $l['on_time_pct'] ?? 'N/A',
            $l['trend_pct'] ?? 0,
        ]);
    }
    fclose($out);
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leaderboard.css">

<div class="page-container">

    <!-- HERO -->
    <div class="lb-hero">
        <div class="lb-hero-inner">
            <div>
                <h1>🏆 Leaderboard</h1>
                <p>
                    <?= e($config['label']) ?> — Top performing employees
                    <?php if ($deptFilter > 0): 
                        $deptName = '';
                        foreach ($allDepts as $d) if ((int)$d['id'] === $deptFilter) $deptName = $d['name'];
                    ?>
                        • <strong><?= e($deptName) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="lb-hero-actions">
                <select onchange="location.href='?period='+this.value+'&view=<?= e($view) ?>&dept=<?= $deptFilter ?>'">
                    <?php foreach ($periodOptions as $key => $opt): ?>
                        <option value="<?= $key ?>" <?= $period===$key?'selected':'' ?>>
                            <?= e($opt['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select onchange="location.href='?period=<?= e($period) ?>&view=<?= e($view) ?>&dept='+this.value">
                    <option value="0">All Departments</option>
                    <?php foreach ($allDepts as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $deptFilter==(int)$d['id']?'selected':'' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <a href="?period=<?= e($period) ?>&view=<?= e($view) ?>&dept=<?= $deptFilter ?>&export=csv"
                   class="lb-btn">
                    <i class="bi bi-download"></i> Export CSV
                </a>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="lb-tabs">
        <a href="?period=<?= e($period) ?>&view=individual&dept=<?= $deptFilter ?>"
           class="lb-tab <?= $view==='individual'?'active':'' ?>">
            <i class="bi bi-person-fill"></i> Individual
        </a>
        <a href="?period=<?= e($period) ?>&view=department&dept=<?= $deptFilter ?>"
           class="lb-tab <?= $view==='department'?'active':'' ?>">
            <i class="bi bi-building"></i> Department
        </a>
    </div>

    <?php if ($view === 'individual'): ?>

        <!-- SUMMARY STATS -->
        <div class="summary-grid">
            <div class="sum-card">
                <div class="sum-icon" style="background:#d1fae5;color:#059669;">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <div class="sum-val"><?= number_format($totalCompleted) ?></div>
                    <div class="sum-lbl">Tasks Completed</div>
                </div>
            </div>

            <div class="sum-card">
                <div class="sum-icon" style="background:#dbeafe;color:#1e40af;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="sum-val"><?= $totalMembers ?></div>
                    <div class="sum-lbl">Active Members</div>
                </div>
            </div>

            <div class="sum-card">
                <div class="sum-icon" style="background:#ede9fe;color:#7c3aed;">
                    <i class="bi bi-stopwatch-fill"></i>
                </div>
                <div>
                    <div class="sum-val"><?= $avgTimeAll ?>h</div>
                    <div class="sum-lbl">Avg Completion</div>
                </div>
            </div>

            <?php if ($topDept): ?>
            <div class="sum-card">
                <div class="sum-icon" style="background:#fef3c7;color:#d97706;">
                    <i class="bi bi-trophy-fill"></i>
                </div>
                <div>
                    <div class="sum-val" style="font-size:16px;"><?= e($topDept['name']) ?></div>
                    <div class="sum-lbl">Top Dept • <?= $topDept['count'] ?> tasks</div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($avgOnTime !== null): ?>
            <div class="sum-card">
                <div class="sum-icon" style="background:#e0f2fe;color:#0ea5e9;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="sum-val"><?= $avgOnTime ?>%</div>
                    <div class="sum-lbl">Avg On-Time</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- PODIUM -->
        <?php if (count($leaders) >= 3): 
            $top3 = array_slice($leaders, 0, 3);
            $order = [1, 0, 2];
            $rankMeta = [
                0 => ['class' => 'gold',   'medal' => '🥇'],
                1 => ['class' => 'silver', 'medal' => '🥈'],
                2 => ['class' => 'bronze', 'medal' => '🥉'],
            ];
        ?>
        <div class="podium-wrap">
            <?php foreach ($order as $idx): 
                $emp = $top3[$idx];
                $meta = $rankMeta[$idx];
            ?>
                <div class="podium-card <?= $meta['class'] ?>">
                    <?php if ($idx === 0): ?>
                        <div class="podium-crown">👑</div>
                    <?php else: ?>
                        <div class="podium-medal"><?= $meta['medal'] ?></div>
                    <?php endif; ?>

                    <img src="<?= e(get_avatar_url($emp['avatar'], $emp['full_name'])) ?>"
                         class="podium-avatar" alt="">
                    <div class="podium-name"><?= e($emp['full_name']) ?></div>
                    <div class="podium-role"><?= e($emp['designation'] ?? '—') ?></div>
                    <div class="podium-count"><?= (int)$emp['completed'] ?></div>
                    <div class="podium-sub">Tasks Completed</div>

                    <?php if ($emp['trend_pct'] != 0): ?>
                        <span class="trend <?= $emp['trend_dir'] ?>">
                            <i class="bi bi-<?= $emp['trend_dir']==='up'?'arrow-up':'arrow-down' ?>"></i>
                            <?= abs($emp['trend_pct']) ?>%
                        </span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- CHART -->
        <?php if (count($leaders) >= 3): ?>
        <div class="chart-card">
            <div class="chart-card-header">
                <i class="bi bi-bar-chart-fill"></i>
                Top <?= min(10, count($leaders)) ?> Performers — <?= e($config['label']) ?>
            </div>
            <div class="chart-box">
                <canvas id="topChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- FULL RANKINGS -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-list-ol"></i> Full Rankings
                </h5>
                <small class="text-muted"><?= count($leaders) ?> employees</small>
            </div>
            <div class="card-body p-0">
                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th style="width:70px;">Rank</th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th class="text-center">Completed</th>
                                <th class="text-center">Trend</th>
                                <th class="text-center">Avg Time</th>
                                <th class="text-center">Progress</th>
                                <th class="text-center">On-Time</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($leaders)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                                    No completed tasks in this period
                                </td>
                            </tr>
                        <?php else: foreach ($leaders as $i => $l): 
                            $rank = $i + 1;
                            $rankClass = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : 'rank-n'));
                            $pct = (int)($l['avg_pct'] ?? 0);
                            $barColor = $pct >= 90 ? '#10b981' : ($pct >= 70 ? '#f59e0b' : '#ef4444');
                        ?>
                            <tr>
                                <td>
                                    <span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span>
                                </td>
                                <td>
                                    <div class="emp-cell">
                                        <img src="<?= e(get_avatar_url($l['avatar'], $l['full_name'])) ?>" alt="">
                                        <div style="min-width:0;flex:1;">
                                            <div class="name">
                                                <a href="employee-profile.php?id=<?= (int)$l['id'] ?>">
                                                    <?= e($l['full_name']) ?>
                                                </a>
                                            </div>
                                            <div class="role"><?= e($l['designation'] ?? '—') ?></div>

                                            <?php if (!empty($l['badges'])): ?>
                                            <div class="badge-stack">
                                                <?php foreach (array_slice($l['badges'], 0, 3) as $b): ?>
                                                    <span class="ach-badge" style="background:<?= e($b['color']) ?>;">
                                                        <i class="bi bi-<?= e($b['icon']) ?>"></i>
                                                        <?= e($b['label']) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><small><?= e($l['dept'] ?? '—') ?></small></td>
                                <td class="text-center">
                                    <strong style="font-size:16px;color:#059669;"><?= (int)$l['completed'] ?></strong>
                                </td>
                                <td class="text-center">
                                    <?php if ($l['trend_pct'] != 0): ?>
                                        <span class="trend <?= $l['trend_dir'] ?>">
                                            <i class="bi bi-<?= $l['trend_dir']==='up'?'arrow-up':($l['trend_dir']==='down'?'arrow-down':'dash') ?>"></i>
                                            <?= abs($l['trend_pct']) ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="trend flat"><i class="bi bi-dash"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <small><?= round($l['avg_hours'] ?? 0, 1) ?>h</small>
                                </td>
                                <td class="text-center">
                                    <div class="mini-bar">
                                        <div class="mini-bar-fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>;"></div>
                                    </div>
                                    <small style="font-weight:700;color:<?= $barColor ?>;"><?= $pct ?>%</small>
                                </td>
                                <td class="text-center">
                                    <?php if ($l['on_time_pct'] !== null): 
                                        $otColor = $l['on_time_pct'] >= 90 ? '#059669' : ($l['on_time_pct'] >= 70 ? '#d97706' : '#dc2626');
                                    ?>
                                        <small style="font-weight:700;color:<?= $otColor ?>;">
                                            <?= $l['on_time_pct'] ?>%
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">—</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>

        <!-- DEPARTMENT LEADERBOARD -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-building"></i> Department Rankings
                </h5>
                <small class="text-muted"><?= e($config['label']) ?></small>
            </div>
            <div class="card-body p-0">
                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th style="width:70px;">Rank</th>
                                <th>Department</th>
                                <th class="text-center">Members</th>
                                <th class="text-center">Completed</th>
                                <th class="text-center">Per Member</th>
                                <th class="text-center">Avg Time</th>
                                <th class="text-center">Avg Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($deptLeaders)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox" style="font-size:40px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                                    No department data in this period
                                </td>
                            </tr>
                        <?php else: foreach ($deptLeaders as $i => $d): 
                            $rank = $i + 1;
                            $rankClass = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : 'rank-n'));
                        ?>
                            <tr>
                                <td><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;color:#2563EB;display:flex;align-items:center;justify-content:center;font-size:16px;">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <strong><?= e($d['dept']) ?></strong>
                                    </div>
                                </td>
                                <td class="text-center"><?= (int)$d['members'] ?></td>
                                <td class="text-center">
                                    <strong style="font-size:16px;color:#059669;"><?= (int)$d['completed'] ?></strong>
                                </td>
                                <td class="text-center">
                                    <span class="cb cb-blue"><?= round($d['per_member'], 1) ?></span>
                                </td>
                                <td class="text-center"><small><?= round($d['avg_hours'] ?? 0, 1) ?>h</small></td>
                                <td class="text-center">
                                    <?php $pct = (int)($d['avg_pct'] ?? 0); ?>
                                    <?= $pct ?>%
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php if ($view === 'individual' && count($leaders) >= 3): ?>
<script>
const topData = <?= json_encode(array_slice($leaders, 0, 10)) ?>;

if (topData.length > 0 && document.getElementById('topChart')) {
    new Chart(document.getElementById('topChart'), {
        type: 'bar',
        data: {
            labels: topData.map(d => d.full_name.split(' ')[0]),
            datasets: [{
                label: 'Tasks Completed',
                data: topData.map(d => d.completed),
                backgroundColor: topData.map((_, i) =>
                    i === 0 ? '#fbbf24' : (i === 1 ? '#94a3b8' : (i === 2 ? '#d97706' : '#2563EB'))
                ),
                borderRadius: 8,
                barThickness: 32,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const d = topData[ctx.dataIndex];
                            return [
                                `Tasks: ${d.completed}`,
                                `Avg: ${Math.round(d.avg_hours)}h`,
                                `Progress: ${d.avg_pct}%`
                            ];
                        }
                    }
                }
            },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                y: { grid: { display: false } }
            }
        }
    });
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
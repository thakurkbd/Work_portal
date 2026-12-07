<?php
/**
 * Calendar v3.0 — Modern with FullCalendar
 * - 5 views (month/week/day/list/timeline)
 * - Drag & drop + resize
 * - Filters + quick add + preview modal
 * - Stats + upcoming panel
 * - Color coding, dark mode, mobile
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('task.view');

// ============================================================
// FILTERS
// ============================================================
$assigneeId = (int)($_GET['assignee'] ?? 0);
$priorityId = (int)($_GET['priority'] ?? 0);
$deptId     = (int)($_GET['dept'] ?? 0);
$statusId   = (int)($_GET['status'] ?? 0);
$colorBy    = $_GET['color_by'] ?? 'priority';
if (!in_array($colorBy, ['priority', 'status', 'dept'])) $colorBy = 'priority';

$where  = ["t.deleted_at IS NULL", "t.due_date IS NOT NULL"];
$params = [];

if ($assigneeId) { $where[] = "t.assignee_id = ?";    $params[] = $assigneeId; }
if ($priorityId) { $where[] = "t.priority_id = ?";    $params[] = $priorityId; }
if ($deptId)     { $where[] = "t.department_id = ?";  $params[] = $deptId; }
if ($statusId)   { $where[] = "t.status_id = ?";      $params[] = $statusId; }

$whereClause = implode(' AND ', $where);

// ============================================================
// LOOKUPS
// ============================================================
$assignees   = $pdo->query("SELECT id, full_name, avatar FROM users WHERE is_active=1 AND deleted_at IS NULL ORDER BY full_name")->fetchAll();
$priorities  = $pdo->query("SELECT * FROM priorities ORDER BY FIELD(name,'Critical','High','Medium','Low')")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE is_active=1 ORDER BY name")->fetchAll();
$statuses    = $pdo->query("SELECT * FROM statuses ORDER BY id")->fetchAll();

// ============================================================
// FETCH TASKS AS EVENTS
// ============================================================
$sql = "SELECT t.id, t.task_id, t.title, t.description,
               t.due_date, t.start_date, t.created_at,
               t.completion_percent, t.assignee_id, t.priority_id, t.status_id, t.department_id,
               a.full_name AS assignee_name, a.avatar AS assignee_avatar,
               p.name AS priority_name,
               s.name AS status_name,
               d.name AS dept_name,
               c.name AS category_name,
               (SELECT COUNT(*) FROM task_comments WHERE task_id = t.id AND deleted_at IS NULL) AS comment_count
        FROM tasks t
        LEFT JOIN users a ON t.assignee_id = a.id
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN statuses s ON t.status_id = s.id
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE $whereClause
        ORDER BY t.due_date ASC
        LIMIT 2000";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// ============================================================
// BUILD EVENTS FOR FULLCALENDAR
// ============================================================
$colorMap = [
    'Critical'   => '#dc2626',
    'High'       => '#f59e0b',
    'Medium'     => '#2563EB',
    'Low'        => '#64748b',
    'Completed'  => '#10b981',
    'In Progress'=> '#2563EB',
    'Blocked'    => '#dc2626',
    'Under Review' => '#8b5cf6',
];

// Status-based colors
$statusColors = [
    'Completed'    => '#10b981',
    'In Progress'  => '#2563EB',
    'Blocked'      => '#dc2626',
    'Under Review' => '#8b5cf6',
    'Pending'      => '#f59e0b',
    'To Do'        => '#64748b',
];

// Dept-based colors
$deptPalette = ['#2563EB', '#10b981', '#f59e0b', '#dc2626', '#8b5cf6', '#ec4899', '#14b8a6', '#0ea5e9'];
$deptColorMap = [];
$i = 0;
foreach ($departments as $d) {
    $deptColorMap[$d['id']] = $deptPalette[$i % count($deptPalette)];
    $i++;
}

$events = [];
$now = time();
foreach ($tasks as $t) {
    // Determine color
    if ($colorBy === 'priority') {
        $color = $colorMap[$t['priority_name']] ?? '#2563EB';
    } elseif ($colorBy === 'status') {
        $color = $statusColors[$t['status_name']] ?? '#64748b';
    } else {
        $color = $deptColorMap[$t['department_id']] ?? '#2563EB';
    }

    $isOverdue = strtotime($t['due_date']) < $now && $t['status_name'] !== 'Completed';
    $isCompleted = $t['status_name'] === 'Completed';
    $progress = round((float)$t['completion_percent'] * 100);

    $events[] = [
        'id'              => (int)$t['id'],
        'title'           => $t['title'],
        'start'           => $t['start_date'] ?? $t['due_date'],
        'end'             => $t['due_date'],
        'allDay'          => true,
        'backgroundColor' => $color,
        'borderColor'     => $color,
        'textColor'       => '#fff',
        'classNames'      => array_filter([
            $isOverdue ? 'ev-overdue' : null,
            $isCompleted ? 'ev-completed' : null,
        ]),
        'extendedProps' => [
            'task_id'         => $t['task_id'],
            'description'     => $t['description'] ?? '',
            'assignee_name'   => $t['assignee_name'],
            'assignee_avatar' => get_avatar_url($t['assignee_avatar'], $t['assignee_name']),
            'priority'        => $t['priority_name'],
            'status'          => $t['status_name'],
            'dept'            => $t['dept_name'],
            'category'        => $t['category_name'],
            'progress'        => $progress,
            'comment_count'   => (int)$t['comment_count'],
            'is_overdue'      => $isOverdue,
            'is_completed'    => $isCompleted,
        ],
    ];
}

// ============================================================
// STATS
// ============================================================
$todayCount = 0;
$overdueCount = 0;
$weekCount = 0;
$monthCount = 0;
$todayStr = date('Y-m-d');
$weekEnd = date('Y-m-d', strtotime('+7 days'));
$monthEnd = date('Y-m-d', strtotime('+30 days'));

foreach ($tasks as $t) {
    $due = $t['due_date'];
    if ($due === $todayStr) $todayCount++;
    if (strtotime($due) < $now && $t['status_name'] !== 'Completed') $overdueCount++;
    if ($due >= $todayStr && $due <= $weekEnd) $weekCount++;
    if ($due >= $todayStr && $due <= $monthEnd) $monthCount++;
}

// ============================================================
// UPCOMING (Next 7 days)
// ============================================================
$upcoming = array_filter($tasks, function($t) use ($todayStr, $weekEnd) {
    return $t['due_date'] >= $todayStr && $t['due_date'] <= $weekEnd && $t['status_name'] !== 'Completed';
});
usort($upcoming, fn($a, $b) => strcmp($a['due_date'], $b['due_date']));
$upcoming = array_slice($upcoming, 0, 8);

// ============================================================
// iCal EXPORT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'ical') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="tasks_' . date('Y-m-d') . '.ics"');

    echo "BEGIN:VCALENDAR\r\n";
    echo "VERSION:2.0\r\n";
    echo "PRODID:-//Work Portal//Tasks Calendar//EN\r\n";
    echo "CALSCALE:GREGORIAN\r\n";
    echo "METHOD:PUBLISH\r\n";

    foreach ($tasks as $t) {
        if (empty($t['due_date'])) continue;
        $dt = date('Ymd', strtotime($t['due_date']));
        $dtNext = date('Ymd', strtotime($t['due_date'] . ' +1 day'));
        $uid = 'task-' . $t['id'] . '@work-portal';
        $stamp = date('Ymd\THis\Z', strtotime($t['created_at'] ?? 'now'));

        echo "BEGIN:VEVENT\r\n";
        echo "UID:$uid\r\n";
        echo "DTSTAMP:$stamp\r\n";
        echo "DTSTART;VALUE=DATE:$dt\r\n";
        echo "DTEND;VALUE=DATE:$dtNext\r\n";
        echo "SUMMARY:" . ical_escape($t['title']) . "\r\n";
        if (!empty($t['description'])) {
            echo "DESCRIPTION:" . ical_escape(substr($t['description'], 0, 300)) . "\r\n";
        }
        echo "CATEGORIES:" . ical_escape($t['priority_name'] ?? 'Task') . "\r\n";
        echo "STATUS:" . ($t['status_name'] === 'Completed' ? 'COMPLETED' : 'CONFIRMED') . "\r\n";
        echo "END:VEVENT\r\n";
    }

    echo "END:VCALENDAR\r\n";
    exit;
}

function ical_escape($s) {
    return str_replace(["\\", ",", ";", "\n"], ["\\\\", "\\,", "\\;", "\\n"], (string)$s);
}

include __DIR__ . '/../includes/header.php';
?>

<!-- FullCalendar v6 -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/calendar.css">

<div class="cal-page">

    <!-- ============================================================
         HERO
         ============================================================ -->
    <div class="cal-hero">
        <div class="cal-hero-inner">
            <div>
                <h1>📅 Task Calendar</h1>
                <p>Drag events to reschedule • Click to view details</p>
                <div class="cal-hero-stats">
                    <div class="cal-hero-stat">
                        <span class="v"><?= $todayCount ?></span>
                        <span class="l">Today</span>
                    </div>
                    <div class="cal-hero-stat">
                        <span class="v" style="<?= $overdueCount > 0 ? 'color:#fecaca;' : '' ?>"><?= $overdueCount ?></span>
                        <span class="l">Overdue</span>
                    </div>
                    <div class="cal-hero-stat">
                        <span class="v"><?= $weekCount ?></span>
                        <span class="l">This Week</span>
                    </div>
                    <div class="cal-hero-stat">
                        <span class="v"><?= $monthCount ?></span>
                        <span class="l">30 Days</span>
                    </div>
                </div>
            </div>
            <div class="cal-hero-actions">
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'ical'])) ?>" 
                   class="cal-hero-btn">
                    <i class="bi bi-calendar-plus"></i> Export iCal
                </a>
                <?php if (can('task.create')): ?>
                <a href="task-add.php" class="cal-hero-btn primary">
                    <i class="bi bi-plus-lg"></i> New Task
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
         LAYOUT
         ============================================================ -->
    <div class="cal-layout">

        <!-- ============================================================
             SIDEBAR
             ============================================================ -->
        <aside class="cal-sidebar">

            <!-- Mini Calendar -->
            <div class="side-card">
                <div class="side-card-head">
                    <i class="bi bi-calendar3"></i> Quick Jump
                </div>
                <div class="side-card-body">
                    <div class="mini-cal-header">
                        <button type="button" class="mini-cal-nav" id="miniPrev">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span id="miniMonthLabel"><?= date('F Y') ?></span>
                        <button type="button" class="mini-cal-nav" id="miniNext">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                    <div class="mini-cal-head">
                        <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
                    </div>
                    <div class="mini-cal" id="miniCal"></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="side-card">
                <div class="side-card-head">
                    <i class="bi bi-funnel-fill"></i> Filters
                </div>
                <div class="side-card-body">
                    <form method="GET" id="filterForm">
                        <div class="filter-field-sm">
                            <label>Color By</label>
                            <select name="color_by" onchange="this.form.submit()">
                                <option value="priority" <?= $colorBy==='priority'?'selected':'' ?>>Priority</option>
                                <option value="status" <?= $colorBy==='status'?'selected':'' ?>>Status</option>
                                <option value="dept" <?= $colorBy==='dept'?'selected':'' ?>>Department</option>
                            </select>
                        </div>

                        <div class="filter-field-sm">
                            <label>Assignee</label>
                            <select name="assignee" onchange="this.form.submit()">
                                <option value="">All</option>
                                <?php foreach ($assignees as $a): ?>
                                    <option value="<?= $a['id'] ?>" <?= $assigneeId==$a['id']?'selected':'' ?>>
                                        <?= e($a['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field-sm">
                            <label>Priority</label>
                            <select name="priority" onchange="this.form.submit()">
                                <option value="">All</option>
                                <?php foreach ($priorities as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $priorityId==$p['id']?'selected':'' ?>>
                                        <?= e($p['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field-sm">
                            <label>Status</label>
                            <select name="status" onchange="this.form.submit()">
                                <option value="">All</option>
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= $statusId==$s['id']?'selected':'' ?>>
                                        <?= e($s['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field-sm">
                            <label>Department</label>
                            <select name="dept" onchange="this.form.submit()">
                                <option value="">All</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $deptId==$d['id']?'selected':'' ?>>
                                        <?= e($d['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if (!empty(array_filter([$assigneeId, $priorityId, $deptId, $statusId]))): ?>
                            <a href="calendar.php" class="cal-modal-btn ghost" 
                               style="width:100%;justify-content:center;margin-top:8px;font-size:12px;padding:7px;">
                                <i class="bi bi-x-lg"></i> Clear Filters
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Upcoming -->
            <div class="side-card">
                <div class="side-card-head">
                    <i class="bi bi-clock-history"></i> Upcoming (7 days)
                </div>
                <div class="upcoming-list">
                    <?php if (empty($upcoming)): ?>
                        <div style="text-align:center;padding:30px 16px;color:#94a3b8;font-size:12px;">
                            <i class="bi bi-calendar-check" style="font-size:24px;display:block;margin-bottom:6px;opacity:0.4;"></i>
                            Nothing due this week
                        </div>
                    <?php else: foreach ($upcoming as $u): 
                        $dueTs = strtotime($u['due_date']);
                        $daysLeft = (int)round(($dueTs - strtotime('today')) / 86400);
                        $dotColor = '#2563EB';
                        if ($u['priority_name'] === 'Critical') $dotColor = '#dc2626';
                        elseif ($u['priority_name'] === 'High') $dotColor = '#f59e0b';
                    ?>
                        <a class="upcoming-item" 
                           href="task-detail.php?id=<?= $u['id'] ?>">
                            <span class="upcoming-dot" style="background:<?= $dotColor ?>;"></span>
                            <div class="upcoming-info">
                                <div class="upcoming-title"><?= e($u['title']) ?></div>
                                <div class="upcoming-meta">
                                    <span class="<?= $daysLeft <= 1 ? 'urgent' : ($daysLeft <= 3 ? 'soon' : '') ?>">
                                        <i class="bi bi-calendar3"></i>
                                        <?php if ($daysLeft == 0): ?>Today
                                        <?php elseif ($daysLeft == 1): ?>Tomorrow
                                        <?php else: ?>In <?= $daysLeft ?>d
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($u['assignee_name']): ?>
                                        <span><i class="bi bi-person"></i> <?= e(explode(' ', $u['assignee_name'])[0]) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>

        </aside>

        <!-- ============================================================
             MAIN CALENDAR
             ============================================================ -->
        <div class="cal-main">
            <div id="fullCalendar"></div>

            <!-- Legend -->
            <div class="cal-legend">
                <?php if ($colorBy === 'priority'): ?>
                    <?php foreach ($priorities as $p): 
                        $c = $colorMap[$p['name']] ?? '#2563EB';
                    ?>
                        <span class="cal-legend-item">
                            <span class="cal-legend-dot" style="background:<?= $c ?>;"></span>
                            <?= e($p['name']) ?>
                        </span>
                    <?php endforeach; ?>
                <?php elseif ($colorBy === 'status'): ?>
                    <?php foreach ($statuses as $s): 
                        $c = $statusColors[$s['name']] ?? '#64748b';
                    ?>
                        <span class="cal-legend-item">
                            <span class="cal-legend-dot" style="background:<?= $c ?>;"></span>
                            <?= e($s['name']) ?>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($departments as $d): 
                        $c = $deptColorMap[$d['id']] ?? '#2563EB';
                    ?>
                        <span class="cal-legend-item">
                            <span class="cal-legend-dot" style="background:<?= $c ?>;"></span>
                            <?= e($d['name']) ?>
                        </span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<!-- ============================================================
     TASK MODAL
     ============================================================ -->
<div class="cal-modal-overlay" id="modalOverlay"></div>
<aside class="cal-modal" id="taskModal">
    <div class="cal-modal-head">
        <h5 class="cal-modal-title">
            <i class="bi bi-clipboard-check"></i> Task Details
        </h5>
        <button type="button" class="cal-modal-close" id="modalClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="cal-modal-body" id="modalBody"></div>
    <div class="cal-modal-actions">
        <a href="#" class="cal-modal-btn primary" id="modalOpen">
            <i class="bi bi-box-arrow-up-right"></i> Open Full Task
        </a>
        <button type="button" class="cal-modal-btn ghost" id="modalCloseBtn">
            Close
        </button>
    </div>
</aside>

<!-- Toast -->
<div class="cal-toast" id="calToast"></div>

<script>
/* ============================================================
   CALENDAR SCRIPT
   ============================================================ */

const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
const CSRF_VAL  = '<?= csrf_token() ?>';
const EVENTS    = <?= json_encode($events, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const TASK_DATES = <?= json_encode(array_count_values(array_column($tasks, 'due_date'))) ?>;

/* ---------- Toast ---------- */
function showToast(msg, type = '') {
    const t = document.getElementById('calToast');
    t.className = 'cal-toast show ' + type;
    t.textContent = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* ---------- FullCalendar ---------- */
document.addEventListener('DOMContentLoaded', function() {
    const calEl = document.getElementById('fullCalendar');
    if (!calEl) return;

    const calendar = new FullCalendar.Calendar(calEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        buttonText: {
            today: 'Today',
            month: 'Month',
            week: 'Week',
            day: 'Day',
            list: 'List'
        },
        events: EVENTS,
        editable: true,
        droppable: false,
        eventResizableFromStart: false,
        dayMaxEvents: 4,
        navLinks: true,
        weekNumbers: false,
        nowIndicator: true,
        firstDay: 1,
        height: 'auto',
        contentHeight: 700,
        expandRows: true,
        slotMinTime: '06:00:00',
        slotMaxTime: '22:00:00',
        allDayText: 'All Day',
        noEventsText: 'No tasks scheduled',
        loading: function(isLoading) {
            if (isLoading) {
                // optional: show loader
            }
        },

        /* Click on event */
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            const p = info.event.extendedProps;
            openTaskModal({
                id: info.event.id,
                task_id: p.task_id,
                title: info.event.title,
                description: p.description,
                assignee_name: p.assignee_name,
                assignee_avatar: p.assignee_avatar,
                priority: p.priority,
                status: p.status,
                dept: p.dept,
                category: p.category,
                progress: p.progress,
                comment_count: p.comment_count,
                due_date: info.event.startStr,
                is_overdue: p.is_overdue,
                is_completed: p.is_completed
            });
        },

        /* Drag: change dates */
        eventDrop: async function(info) {
            const taskId = info.event.id;
            const newDue = info.event.startStr;

            try {
                const res = await fetch('calendar-api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        [CSRF_NAME]: CSRF_VAL,
                        action: 'reschedule',
                        task_id: taskId,
                        due_date: newDue
                    })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('✓ Task rescheduled to ' + formatDateShort(newDue), 'success');
                } else {
                    showToast('Failed: ' + (data.message || 'Error'), 'error');
                    info.revert();
                }
            } catch (e) {
                showToast('Network error', 'error');
                info.revert();
            }
        },

        /* Resize multi-day event */
        eventResize: async function(info) {
            const taskId = info.event.id;
            const newEnd = info.event.endStr || info.event.startStr;

            try {
                const res = await fetch('calendar-api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        [CSRF_NAME]: CSRF_VAL,
                        action: 'reschedule_end',
                        task_id: taskId,
                        due_date: newEnd
                    })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('✓ Duration updated', 'success');
                } else {
                    showToast('Failed: ' + (data.message || 'Error'), 'error');
                    info.revert();
                }
            } catch (e) {
                showToast('Network error', 'error');
                info.revert();
            }
        },

        /* Click on empty date → quick add */
        dateClick: function(info) {
            <?php if (can('task.create')): ?>
            const go = confirm('Create a new task on ' + formatDateLong(info.date) + '?');
            if (go) {
                location.href = 'task-add.php?due_date=' + info.dateStr;
            }
            <?php endif; ?>
        }
    });

    calendar.render();

    /* Expose globally for sidebar mini-cal jumps */
    window.calendar = calendar;

    /* Keyboard shortcuts */
    document.addEventListener('keydown', function(e) {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        switch (e.key.toLowerCase()) {
            case 't': calendar.today(); break;
            case 'm': calendar.changeView('dayGridMonth'); break;
            case 'w': calendar.changeView('timeGridWeek'); break;
            case 'd': calendar.changeView('timeGridDay'); break;
            case 'l': calendar.changeView('listWeek'); break;
            case 'arrowleft': calendar.prev(); break;
            case 'arrowright': calendar.next(); break;
        }
    });
});

/* ---------- Mini Calendar ---------- */
(function() {
    const grid = document.getElementById('miniCal');
    const label = document.getElementById('miniMonthLabel');
    const prevBtn = document.getElementById('miniPrev');
    const nextBtn = document.getElementById('miniNext');
    if (!grid) return;

    let current = new Date();
    current.setDate(1);

    function render() {
        const year = current.getFullYear();
        const month = current.getMonth();

        label.textContent = current.toLocaleString('en', { month: 'long', year: 'numeric' });

        const firstDay = new Date(year, month, 1).getDay(); // 0 = Sun
        const startOffset = (firstDay + 6) % 7; // Monday = 0
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const todayStr = new Date().toISOString().slice(0, 10);

        let html = '';
        for (let i = 0; i < startOffset; i++) {
            html += '<div class="mini-cal-day empty"></div>';
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const isToday = dateStr === todayStr;
            const hasTasks = TASK_DATES[dateStr] > 0;

            const cls = [
                'mini-cal-day',
                isToday ? 'today' : '',
                hasTasks ? 'has-tasks' : ''
            ].filter(Boolean).join(' ');

            html += `<div class="${cls}" data-date="${dateStr}" title="${hasTasks ? TASK_DATES[dateStr] + ' tasks' : ''}">${d}</div>`;
        }
        grid.innerHTML = html;

        grid.querySelectorAll('.mini-cal-day[data-date]').forEach(el => {
            el.addEventListener('click', function() {
                const dt = this.dataset.date;
                if (window.calendar) {
                    window.calendar.gotoDate(dt);
                    window.calendar.changeView('timeGridDay');
                }
            });
        });
    }

    prevBtn?.addEventListener('click', function() {
        current.setMonth(current.getMonth() - 1);
        render();
    });
    nextBtn?.addEventListener('click', function() {
        current.setMonth(current.getMonth() + 1);
        render();
    });

    render();
})();

/* ---------- Modal ---------- */
(function() {
    const overlay = document.getElementById('modalOverlay');
    const modal = document.getElementById('taskModal');
    const body = document.getElementById('modalBody');
    const openBtn = document.getElementById('modalOpen');

    window.openTaskModal = function(t) {
        const pClass = 'kb-badge p-' + (t.priority || 'medium').toLowerCase();
        const statusColor = {
            'Completed': '#10b981',
            'In Progress': '#2563EB',
            'Blocked': '#dc2626',
            'Under Review': '#8b5cf6'
        }[t.status] || '#64748b';

        body.innerHTML = `
            <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;align-items:center;">
                <span style="font-family:monospace;font-size:11.5px;font-weight:800;padding:3px 9px;background:#eff6ff;color:#1e40af;border-radius:6px;">${esc(t.task_id)}</span>
                <span class="${pClass}" style="display:inline-flex;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:800;text-transform:uppercase;background:${
                    t.priority === 'Critical' ? '#fee2e2' : (t.priority === 'High' ? '#fef3c7' : '#dbeafe')
                };color:${
                    t.priority === 'Critical' ? '#991b1b' : (t.priority === 'High' ? '#92400e' : '#1e40af')
                };">${esc(t.priority || '—')}</span>
                <span style="display:inline-flex;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:800;background:${statusColor}20;color:${statusColor};">${esc(t.status)}</span>
                ${t.is_overdue ? '<span style="display:inline-flex;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:800;background:#fee2e2;color:#dc2626;"><i class="bi bi-exclamation-triangle-fill"></i> OVERDUE</span>' : ''}
            </div>

            <h3 style="font-size:17px;font-weight:800;color:#1e293b;line-height:1.4;margin:0 0 12px;">${esc(t.title)}</h3>

            ${t.description ? `<p style="color:#64748b;font-size:13.5px;line-height:1.6;margin-bottom:16px;">${esc(t.description.substring(0, 300))}${t.description.length > 300 ? '...' : ''}</p>` : ''}

            <div class="cal-field">
                <span class="lbl">Assignee</span>
                <span class="val">
                    ${t.assignee_name 
                        ? `<img src="${esc(t.assignee_avatar)}" alt=""> ${esc(t.assignee_name)}`
                        : '<em style="color:#94a3b8;">Unassigned</em>'}
                </span>
            </div>

            ${t.dept ? `
            <div class="cal-field">
                <span class="lbl">Department</span>
                <span class="val">${esc(t.dept)}</span>
            </div>` : ''}

            ${t.category ? `
            <div class="cal-field">
                <span class="lbl">Category</span>
                <span class="val">${esc(t.category)}</span>
            </div>` : ''}

            <div class="cal-field">
                <span class="lbl">Due Date</span>
                <span class="val">
                    <i class="bi bi-calendar3"></i> ${formatDateLong(t.due_date)}
                </span>
            </div>

            <div class="cal-field">
                <span class="lbl">Progress</span>
                <span class="val">
                    <div style="flex:1;max-width:200px;height:8px;background:#e2e8f0;border-radius:10px;overflow:hidden;">
                        <div style="width:${t.progress}%;height:100%;background:#2563EB;border-radius:10px;"></div>
                    </div>
                    <strong>${t.progress}%</strong>
                </span>
            </div>

            ${t.comment_count > 0 ? `
            <div class="cal-field">
                <span class="lbl">Comments</span>
                <span class="val"><i class="bi bi-chat"></i> ${t.comment_count}</span>
            </div>` : ''}
        `;

        openBtn.href = 'task-detail.php?id=' + t.id;
        overlay.classList.add('show');
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    };

    function close() {
        overlay.classList.remove('show');
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.getElementById('modalClose')?.addEventListener('click', close);
    document.getElementById('modalCloseBtn')?.addEventListener('click', close);
    overlay?.addEventListener('click', close);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') close();
    });
})();

/* ---------- Helpers ---------- */
function esc(s) {
    if (s == null) return '';
    return String(s).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}
function formatDateLong(d) {
    try {
        return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', { 
            weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' 
        });
    } catch { return d; }
}
function formatDateShort(d) {
    try {
        return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', { 
            day: '2-digit', month: 'short', year: 'numeric' 
        });
    } catch { return d; }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
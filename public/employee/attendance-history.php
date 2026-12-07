<?php
require_once __DIR__ . '/includes/header.php';

// Month filter
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

// Get records for the month
$stmt = $pdo->prepare("
    SELECT * FROM attendance 
    WHERE user_id = ? 
      AND MONTH(attendance_date) = ? 
      AND YEAR(attendance_date) = ?
    ORDER BY attendance_date ASC
");
$stmt->execute([$empUserId, $month, $year]);
$allRecords = $stmt->fetchAll();

// Index by day
$recordsByDay = [];
foreach ($allRecords as $r) {
    $recordsByDay[(int)date('j', strtotime($r['attendance_date']))] = $r;
}

// Month stats
$totalHours = 0;
$presentDays = 0;
$lateDays = 0;
$absentDays = 0;
$leaveDays = 0;
$overtime = 0;

foreach ($allRecords as $r) {
    $totalHours += (float)$r['working_hours'];
    $overtime += (float)$r['overtime_hours'];
    if (in_array($r['status'], ['present'])) $presentDays++;
    if ($r['status'] === 'late') { $lateDays++; $presentDays++; }
    if ($r['status'] === 'absent') $absentDays++;
    if ($r['status'] === 'leave') $leaveDays++;
}

// Calendar setup
$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startWeekday = (int)date('N', $firstDay); // 1=Mon

$monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

// Prev / next
$prevMonth = $month == 1 ? 12 : $month - 1;
$prevYear = $month == 1 ? $year - 1 : $year;
$nextMonth = $month == 12 ? 1 : $month + 1;
$nextYear = $month == 12 ? $year + 1 : $year;
?>

<style>
.hist-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}
.hist-title {
    font-size: 26px;
    font-weight: 900;
    color: var(--emp-text-primary);
    margin: 0 0 6px;
    letter-spacing: -0.5px;
}
.hist-sub {
    font-size: 14px;
    color: var(--emp-text-muted);
    margin: 0;
}
.hist-nav {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 12px;
    padding: 6px;
}
.hist-nav-btn {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    background: transparent;
    border: none;
    color: var(--emp-text-secondary);
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    text-decoration: none;
}
.hist-nav-btn:hover {
    background: var(--emp-accent);
    color: #fff;
}
.hist-nav-month {
    padding: 0 14px;
    font-size: 14px;
    font-weight: 800;
    color: var(--emp-text-primary);
    white-space: nowrap;
}

.hist-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 14px;
    margin-bottom: 24px;
}
.hist-stat {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 14px;
    padding: 18px;
    text-align: center;
    transition: all 0.2s;
    position: relative;
    overflow: hidden;
}
.hist-stat::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--stat-color);
}
.hist-stat:hover {
    transform: translateY(-3px);
    box-shadow: var(--emp-shadow-md);
}
.hist-stat-value {
    font-size: 26px;
    font-weight: 900;
    color: var(--stat-color);
    line-height: 1;
    letter-spacing: -1px;
}
.hist-stat-label {
    font-size: 11px;
    color: var(--emp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-top: 6px;
}

/* Calendar */
.cal-card {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 24px;
}
.cal-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.cal-header h3 {
    font-size: 15px;
    font-weight: 800;
    color: var(--emp-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.cal-header h3 i { color: var(--emp-accent); }

.cal-legend {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    font-size: 11.5px;
    color: var(--emp-text-muted);
}
.cal-legend span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-weight: 600;
}
.cal-legend .dot {
    width: 10px;
    height: 10px;
    border-radius: 3px;
}

.cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 8px;
    padding: 20px;
}
.cal-day-name {
    text-align: center;
    font-weight: 800;
    color: var(--emp-text-muted);
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 8px 0;
}
.cal-cell {
    aspect-ratio: 1;
    min-height: 70px;
    background: var(--emp-bg-tertiary);
    border: 1px solid var(--emp-border);
    border-radius: 10px;
    padding: 8px;
    display: flex;
    flex-direction: column;
    position: relative;
    transition: all 0.2s;
    cursor: pointer;
}
.cal-cell:hover {
    border-color: var(--emp-accent);
    transform: translateY(-2px);
}
.cal-cell.empty {
    background: transparent;
    border: none;
    cursor: default;
}
.cal-cell.empty:hover { transform: none; }
.cal-cell.today {
    border-color: var(--emp-accent);
    background: rgba(37,99,235,0.08);
    box-shadow: 0 0 0 2px rgba(37,99,235,0.15);
}
.cal-cell.weekend {
    background: var(--emp-bg-primary);
    opacity: 0.6;
}
.cal-cell.present { background: rgba(16,185,129,0.1); border-color: rgba(16,185,129,0.3); }
.cal-cell.late { background: rgba(245,158,11,0.1); border-color: rgba(245,158,11,0.3); }
.cal-cell.absent { background: rgba(239,68,68,0.1); border-color: rgba(239,68,68,0.3); }
.cal-cell.leave { background: rgba(37,99,235,0.1); border-color: rgba(37,99,235,0.3); }

.cal-date {
    font-size: 13px;
    font-weight: 800;
    color: var(--emp-text-primary);
    margin-bottom: auto;
}
.cal-cell.today .cal-date {
    background: var(--emp-accent);
    color: #fff;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}
.cal-hours {
    font-size: 10px;
    font-weight: 700;
    color: var(--emp-text-muted);
    text-align: right;
    font-family: monospace;
}

/* Records table */
.hist-table-card {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    overflow: hidden;
}
.hist-table-card .header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border);
}
.hist-table-card .header h3 {
    font-size: 15px;
    font-weight: 800;
    color: var(--emp-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.hist-table-card .header h3 i { color: var(--emp-accent); }

.hist-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.hist-table thead th {
    background: var(--emp-bg-tertiary);
    color: var(--emp-text-muted);
    font-weight: 700;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 12px 20px;
    text-align: left;
    white-space: nowrap;
}
.hist-table tbody td {
    padding: 14px 20px;
    border-bottom: 1px solid var(--emp-border);
    color: var(--emp-text-secondary);
}
.hist-table tbody tr:hover { background: var(--emp-bg-tertiary); }
.hist-table tbody tr:last-child td { border-bottom: none; }

.hist-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
}
.hb-present { background: #d1fae5; color: #059669; }
.hb-late { background: #fef3c7; color: #d97706; }
.hb-absent { background: #fee2e2; color: #dc2626; }
.hb-leave { background: #dbeafe; color: #1e40af; }

[data-theme="dark"] .hb-present { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .hb-late { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .hb-absent { background: rgba(239,68,68,0.15); color: #fca5a5; }
[data-theme="dark"] .hb-leave { background: rgba(37,99,235,0.2); color: #93c5fd; }

@media (max-width: 576px) {
    .cal-grid { padding: 12px; gap: 4px; }
    .cal-cell { min-height: 50px; padding: 5px; }
    .cal-date { font-size: 11px; }
    .cal-hours { font-size: 9px; }
    .hist-title { font-size: 20px; }
    .hist-table thead th, .hist-table tbody td { padding: 10px 12px; font-size: 12px; }
}
</style>

<!-- ============================================================
     HEADER
     ============================================================ -->
<div class="hist-header">
    <div>
        <h1 class="hist-title">Attendance History</h1>
        <p class="hist-sub">View your complete attendance records</p>
    </div>
    <div class="hist-nav">
        <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="hist-nav-btn" title="Previous">
            <i class="bi bi-chevron-left"></i>
        </a>
        <div class="hist-nav-month"><?= $monthNames[$month] ?> <?= $year ?></div>
        <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="hist-nav-btn" title="Next">
            <i class="bi bi-chevron-right"></i>
        </a>
        <a href="?month=<?= date('n') ?>&year=<?= date('Y') ?>" class="hist-nav-btn" title="Today" style="margin-left: 4px;">
            <i class="bi bi-calendar-check"></i>
        </a>
    </div>
</div>

<!-- ============================================================
     STATS
     ============================================================ -->
<div class="hist-stats">
    <div class="hist-stat" style="--stat-color: #10b981;">
        <div class="hist-stat-value"><?= $presentDays ?></div>
        <div class="hist-stat-label">Present</div>
    </div>
    <div class="hist-stat" style="--stat-color: #f59e0b;">
        <div class="hist-stat-value"><?= $lateDays ?></div>
        <div class="hist-stat-label">Late</div>
    </div>
    <div class="hist-stat" style="--stat-color: #dc2626;">
        <div class="hist-stat-value"><?= $absentDays ?></div>
        <div class="hist-stat-label">Absent</div>
    </div>
    <div class="hist-stat" style="--stat-color: #2563EB;">
        <div class="hist-stat-value"><?= number_format($totalHours, 1) ?>h</div>
        <div class="hist-stat-label">Total Hours</div>
    </div>
    <div class="hist-stat" style="--stat-color: #8b5cf6;">
        <div class="hist-stat-value"><?= number_format($overtime, 1) ?>h</div>
        <div class="hist-stat-label">Overtime</div>
    </div>
    <div class="hist-stat" style="--stat-color: #14b8a6;">
        <div class="hist-stat-value"><?= $leaveDays ?></div>
        <div class="hist-stat-label">Leave</div>
    </div>
</div>

<!-- ============================================================
     CALENDAR
     ============================================================ -->
<div class="cal-card">
    <div class="cal-header">
        <h3><i class="bi bi-calendar3"></i> Monthly View</h3>
        <div class="cal-legend">
            <span><span class="dot" style="background: #10b981;"></span> Present</span>
            <span><span class="dot" style="background: #f59e0b;"></span> Late</span>
            <span><span class="dot" style="background: #dc2626;"></span> Absent</span>
            <span><span class="dot" style="background: #2563EB;"></span> Leave</span>
        </div>
    </div>

    <div class="cal-grid">
        <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
            <div class="cal-day-name"><?= $d ?></div>
        <?php endforeach; ?>

        <?php
        // Empty cells before first day
        for ($i = 1; $i < $startWeekday; $i++) {
            echo '<div class="cal-cell empty"></div>';
        }

        // Days
        for ($day = 1; $day <= $daysInMonth; $day++):
            $currentDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $weekday = (int)date('N', strtotime($currentDate));
            $isWeekend = $weekday >= 6;
            $isToday = $currentDate === date('Y-m-d');
            $rec = $recordsByDay[$day] ?? null;

            $cls = '';
            if ($rec) {
                $cls = match($rec['status']) {
                    'present' => 'present',
                    'late' => 'late',
                    'absent' => 'absent',
                    'leave' => 'leave',
                    default => ''
                };
            } elseif ($isWeekend) {
                $cls = 'weekend';
            }
        ?>
            <div class="cal-cell <?= $cls ?> <?= $isToday ? 'today' : '' ?>">
                <div class="cal-date"><?= $day ?></div>
                <?php if ($rec && $rec['working_hours'] > 0): ?>
                    <div class="cal-hours"><?= number_format($rec['working_hours'], 1) ?>h</div>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>

<!-- ============================================================
     RECORDS TABLE
     ============================================================ -->
<div class="hist-table-card">
    <div class="header">
        <h3><i class="bi bi-list-ul"></i> All Records (<?= count($allRecords) ?>)</h3>
    </div>

    <?php if (empty($allRecords)): ?>
        <div style="padding: 44px 20px; text-align: center;">
            <i class="bi bi-calendar-x" style="font-size: 44px; color: var(--emp-text-muted); opacity: 0.4;"></i>
            <p style="margin-top: 12px; color: var(--emp-text-muted);">No records for this month</p>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="hist-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Hours</th>
                        <th>Late</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_reverse($allRecords) as $r): 
                    $cls = match($r['status']) {
                        'present' => 'hb-present',
                        'late' => 'hb-late',
                        'absent' => 'hb-absent',
                        'leave' => 'hb-leave',
                        default => 'hb-present'
                    };
                ?>
                    <tr>
                        <td>
                            <strong><?= date('d M Y', strtotime($r['attendance_date'])) ?></strong>
                            <div style="font-size: 11px; color: var(--emp-text-muted);">
                                <?= date('l', strtotime($r['attendance_date'])) ?>
                            </div>
                        </td>
                        <td><?= $r['check_in'] ? date('h:i A', strtotime($r['check_in'])) : '—' ?></td>
                        <td><?= $r['check_out'] ? date('h:i A', strtotime($r['check_out'])) : '—' ?></td>
                        <td>
                            <?php if ($r['working_hours'] > 0): ?>
                                <strong><?= number_format($r['working_hours'], 2) ?>h</strong>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['late_minutes'] > 0): ?>
                                <span style="color: #dc2626; font-weight: 700;"><?= $r['late_minutes'] ?> min</span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="hist-badge <?= $cls ?>">
                                <?= ucfirst(str_replace('_', ' ', $r['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/header.php';

// ============================================================
// HANDLE CHECK IN / CHECK OUT
// ============================================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    try {
        // Get today's attendance
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND attendance_date = ?");
        $stmt->execute([$empUserId, $today]);
        $att = $stmt->fetch();

        if ($action === 'check_in') {
            if ($att && $att['check_in']) {
                $message = 'You have already checked in today.';
                $messageType = 'warning';
            } else {
                // Determine late status (office start 9:30 AM)
                $status = 'present';
                $lateMinutes = 0;
                $officeStart = '09:30:00';
                $currentTime = date('H:i:s');

                if ($currentTime > $officeStart) {
                    $lateMinutes = (int)((strtotime($currentTime) - strtotime($officeStart)) / 60);
                    if ($lateMinutes > 15) $status = 'late';
                }

                if ($att) {
                    $pdo->prepare("UPDATE attendance SET check_in = ?, status = ?, late_minutes = ?, check_in_ip = ? WHERE id = ?")
                        ->execute([$now, $status, $lateMinutes, $_SERVER['REMOTE_ADDR'] ?? '', $att['id']]);
                } else {
                    $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, check_in, status, late_minutes, check_in_ip) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$empUserId, $today, $now, $status, $lateMinutes, $_SERVER['REMOTE_ADDR'] ?? '']);
                }

                $message = 'Checked in successfully at ' . date('h:i A') . '!';
                $messageType = 'success';
            }
        }

        if ($action === 'check_out') {
            if (!$att || !$att['check_in']) {
                $message = 'Please check in first.';
                $messageType = 'warning';
            } elseif ($att['check_out']) {
                $message = 'You have already checked out today.';
                $messageType = 'warning';
            } else {
                // Calculate working hours
                $seconds = strtotime($now) - strtotime($att['check_in']);
                $hours = round($seconds / 3600, 2);
                $overtime = max(0, $hours - 9);

                // Early leave (office ends 6 PM)
                $earlyLeave = 0;
                if (date('H:i:s') < '18:00:00') {
                    $earlyLeave = (int)((strtotime('18:00:00') - strtotime(date('H:i:s'))) / 60);
                }

                $pdo->prepare("UPDATE attendance SET check_out = ?, working_hours = ?, early_leave_minutes = ?, overtime_hours = ?, check_out_ip = ? WHERE id = ?")
                    ->execute([$now, $hours, $earlyLeave, $overtime, $_SERVER['REMOTE_ADDR'] ?? '', $att['id']]);

                $message = 'Checked out at ' . date('h:i A') . '. Total hours: ' . $hours . 'h';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get today's attendance (fresh)
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? AND attendance_date = CURDATE()");
$stmt->execute([$empUserId]);
$todayAtt = $stmt->fetch();

// This month stats
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
        SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) AS leave_days,
        COALESCE(SUM(working_hours), 0) AS total_hours,
        COALESCE(SUM(overtime_hours), 0) AS overtime_hours
    FROM attendance
    WHERE user_id = ? 
      AND MONTH(attendance_date) = MONTH(CURDATE())
      AND YEAR(attendance_date) = YEAR(CURDATE())
");
$stmt->execute([$empUserId]);
$monthStats = $stmt->fetch();

// Today's hours
$todayHours = 0;
if ($todayAtt && $todayAtt['check_in'] && !$todayAtt['check_out']) {
    $todayHours = round((time() - strtotime($todayAtt['check_in'])) / 3600, 2);
} elseif ($todayAtt && $todayAtt['working_hours']) {
    $todayHours = (float)$todayAtt['working_hours'];
}
?>

<style>
.att-hero {
    background: linear-gradient(135deg, #1B365D 0%, #2563EB 50%, #8b5cf6 100%);
    border-radius: 20px;
    padding: 36px;
    color: #fff;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}
.att-hero::before {
    content: '';
    position: absolute;
    top: -50%; right: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.12), transparent 60%);
    border-radius: 50%;
}
.att-hero-inner {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 30px;
    align-items: center;
}
.att-hero h2 {
    font-size: 26px;
    font-weight: 900;
    margin-bottom: 8px;
    color: #fff;
    letter-spacing: -0.5px;
}
.att-hero-date {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 20px;
}
.att-clock {
    font-family: 'Courier New', monospace;
    font-size: 42px;
    font-weight: 900;
    letter-spacing: 2px;
    margin-bottom: 6px;
}
.att-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    border-radius: 30px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.25);
    font-size: 13px;
    font-weight: 600;
    backdrop-filter: blur(10px);
}
.att-status-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    background: #10b981;
    animation: attPulse 2s infinite;
}
.att-status-dot.in { background: #f59e0b; }
.att-status-dot.out { background: #10b981; }
@keyframes attPulse {
    0%, 100% { box-shadow: 0 0 0 0 currentColor; }
    50% { box-shadow: 0 0 0 8px transparent; }
}

.att-action-card {
    background: rgba(255,255,255,0.1);
    border-radius: 16px;
    padding: 24px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    min-width: 260px;
}
.att-action-time {
    font-size: 12px;
    opacity: 0.85;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 6px;
}
.att-action-value {
    font-size: 20px;
    font-weight: 800;
    margin-bottom: 16px;
    font-family: monospace;
}
.att-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    font-size: 14.5px;
    font-weight: 800;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
}
.att-action-btn.checkin {
    background: #10b981;
    color: #fff;
    box-shadow: 0 8px 20px rgba(16,185,129,0.4);
}
.att-action-btn.checkin:hover {
    background: #059669;
    transform: translateY(-2px);
    color: #fff;
}
.att-action-btn.checkout {
    background: #ef4444;
    color: #fff;
    box-shadow: 0 8px 20px rgba(239,68,68,0.4);
}
.att-action-btn.checkout:hover {
    background: #dc2626;
    transform: translateY(-2px);
    color: #fff;
}
.att-action-btn.done {
    background: rgba(255,255,255,0.15);
    color: #fff;
    cursor: not-allowed;
}

.att-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.att-stat {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    padding: 20px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s;
}
.att-stat::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: var(--stat-color, #2563EB);
}
.att-stat:hover {
    transform: translateY(-4px);
    box-shadow: var(--emp-shadow-lg);
}
.att-stat-icon {
    width: 44px; height: 44px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 12px;
    background: var(--stat-bg, #eff6ff);
    color: var(--stat-color, #2563EB);
}
.att-stat-label {
    font-size: 11.5px;
    color: var(--emp-text-muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 6px;
}
.att-stat-value {
    font-size: 28px;
    font-weight: 900;
    color: var(--emp-text-primary);
    line-height: 1;
    letter-spacing: -1px;
}

.att-card {
    background: var(--emp-card-bg);
    border: 1px solid var(--emp-border);
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 20px;
}
.att-card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--emp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.att-card-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--emp-text-primary);
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}
.att-card-title i { color: var(--emp-accent); font-size: 18px; }

.att-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.att-table thead th {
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
.att-table tbody td {
    padding: 14px 20px;
    border-bottom: 1px solid var(--emp-border);
    color: var(--emp-text-secondary);
}
.att-table tbody tr:hover {
    background: var(--emp-bg-tertiary);
}
.att-table tbody tr:last-child td { border-bottom: none; }

.att-status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
}
.att-present { background: #d1fae5; color: #059669; }
.att-late { background: #fef3c7; color: #d97706; }
.att-absent { background: #fee2e2; color: #dc2626; }
.att-leave { background: #dbeafe; color: #1e40af; }

[data-theme="dark"] .att-present { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .att-late { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .att-absent { background: rgba(239,68,68,0.15); color: #fca5a5; }
[data-theme="dark"] .att-leave { background: rgba(37,99,235,0.2); color: #93c5fd; }

.att-alert {
    padding: 14px 18px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13.5px;
    font-weight: 600;
    margin-bottom: 20px;
}
.att-alert.success { background: #d1fae5; color: #065f46; }
.att-alert.warning { background: #fef3c7; color: #78350f; }
.att-alert.danger { background: #fee2e2; color: #991b1b; }

[data-theme="dark"] .att-alert.success { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .att-alert.warning { background: rgba(245,158,11,0.15); color: #fcd34d; }
[data-theme="dark"] .att-alert.danger { background: rgba(239,68,68,0.15); color: #fca5a5; }

@media (max-width: 768px) {
    .att-hero-inner { grid-template-columns: 1fr; gap: 20px; }
    .att-clock { font-size: 32px; }
    .att-action-card { min-width: auto; }
    .att-hero { padding: 24px; }
    .att-hero h2 { font-size: 20px; }
}
</style>

<!-- ============================================================
     ALERT MESSAGE
     ============================================================ -->
<?php if ($message): ?>
    <div class="att-alert <?= $messageType ?>">
        <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : ($messageType === 'warning' ? 'exclamation-triangle-fill' : 'x-circle-fill') ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- ============================================================
     HERO / CHECK IN-OUT
     ============================================================ -->
<div class="att-hero">
    <div class="att-hero-inner">
        <div>
            <h2>Hello, <?= htmlspecialchars(explode(' ', $empUser['full_name'])[0]) ?>! 👋</h2>
            <div class="att-hero-date">
                <?= date('l, d F Y') ?>
            </div>
            <div class="att-clock" id="liveClock">
                <?= date('h:i:s A') ?>
            </div>
            <div class="att-status-pill">
                <span class="att-status-dot <?= $todayAtt && $todayAtt['check_in'] ? ($todayAtt['check_out'] ? 'out' : 'in') : '' ?>"></span>
                <?php if ($todayAtt && $todayAtt['check_in'] && !$todayAtt['check_out']): ?>
                    Working since <?= date('h:i A', strtotime($todayAtt['check_in'])) ?>
                <?php elseif ($todayAtt && $todayAtt['check_out']): ?>
                    Day completed — <?= number_format($todayAtt['working_hours'], 2) ?>h logged
                <?php else: ?>
                    Not checked in yet
                <?php endif; ?>
            </div>
        </div>

        <div class="att-action-card">
            <?php if ($todayAtt && $todayAtt['check_in']): ?>
                <div class="att-action-time">Check In</div>
                <div class="att-action-value"><?= date('h:i A', strtotime($todayAtt['check_in'])) ?></div>
            <?php else: ?>
                <div class="att-action-time">Status</div>
                <div class="att-action-value">Ready</div>
            <?php endif; ?>

            <?php if (!$todayAtt || !$todayAtt['check_in']): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="check_in">
                    <button type="submit" class="att-action-btn checkin">
                        <i class="bi bi-box-arrow-in-right"></i> Check In Now
                    </button>
                </form>
            <?php elseif (!$todayAtt['check_out']): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="check_out">
                    <button type="submit" class="att-action-btn checkout"
                            onclick="return confirm('Check out now? This will end your work session.');">
                        <i class="bi bi-box-arrow-right"></i> Check Out
                    </button>
                </form>
            <?php else: ?>
                <button class="att-action-btn done" disabled>
                    <i class="bi bi-check-circle-fill"></i> Completed (<?= number_format($todayAtt['working_hours'], 2) ?>h)
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================
     MONTHLY STATS
     ============================================================ -->
<div class="att-stats">
    <div class="att-stat" style="--stat-color: #10b981; --stat-bg: #d1fae5;">
        <div class="att-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
        <div class="att-stat-label">Present Days</div>
        <div class="att-stat-value"><?= (int)($monthStats['present_days'] ?? 0) ?></div>
    </div>
    <div class="att-stat" style="--stat-color: #f59e0b; --stat-bg: #fef3c7;">
        <div class="att-stat-icon"><i class="bi bi-clock-history"></i></div>
        <div class="att-stat-label">Late Arrivals</div>
        <div class="att-stat-value"><?= (int)($monthStats['late_days'] ?? 0) ?></div>
    </div>
    <div class="att-stat" style="--stat-color: #2563EB; --stat-bg: #eff6ff;">
        <div class="att-stat-icon"><i class="bi bi-hourglass-split"></i></div>
        <div class="att-stat-label">Total Hours</div>
        <div class="att-stat-value"><?= number_format($monthStats['total_hours'] ?? 0, 1) ?>h</div>
    </div>
    <div class="att-stat" style="--stat-color: #8b5cf6; --stat-bg: #ede9fe;">
        <div class="att-stat-icon"><i class="bi bi-rocket-takeoff"></i></div>
        <div class="att-stat-label">Overtime</div>
        <div class="att-stat-value"><?= number_format($monthStats['overtime_hours'] ?? 0, 1) ?>h</div>
    </div>
</div>

<!-- ============================================================
     RECENT RECORDS
     ============================================================ -->
<div class="att-card">
    <div class="att-card-header">
        <h3 class="att-card-title">
            <i class="bi bi-clock-history"></i> Recent Records
        </h3>
        <a href="attendance-history.php" style="font-size: 13px; color: var(--emp-accent); text-decoration: none; font-weight: 700;">
            View All <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <?php
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY attendance_date DESC LIMIT 7");
    $stmt->execute([$empUserId]);
    $records = $stmt->fetchAll();
    ?>

    <?php if (empty($records)): ?>
        <div style="padding: 44px 20px; text-align: center;">
            <i class="bi bi-calendar-x" style="font-size: 44px; color: var(--emp-text-muted); opacity: 0.4;"></i>
            <p style="margin-top: 12px; color: var(--emp-text-muted);">No attendance records yet</p>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="att-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Hours</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($records as $r): 
                    $statusClass = match($r['status']) {
                        'present' => 'att-present',
                        'late' => 'att-late',
                        'absent' => 'att-absent',
                        'leave' => 'att-leave',
                        default => 'att-present'
                    };
                ?>
                    <tr>
                        <td>
                            <strong><?= date('d M Y', strtotime($r['attendance_date'])) ?></strong>
                            <div style="font-size: 11px; color: var(--emp-text-muted);"><?= date('l', strtotime($r['attendance_date'])) ?></div>
                        </td>
                        <td><?= $r['check_in'] ? date('h:i A', strtotime($r['check_in'])) : '—' ?></td>
                        <td><?= $r['check_out'] ? date('h:i A', strtotime($r['check_out'])) : '—' ?></td>
                        <td>
                            <?php if ($r['working_hours'] > 0): ?>
                                <strong style="color: var(--emp-text-primary);"><?= number_format($r['working_hours'], 2) ?>h</strong>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="att-status-badge <?= $statusClass ?>">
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

<script>
// Live clock
setInterval(() => {
    const el = document.getElementById('liveClock');
    if (!el) return;
    const now = new Date();
    const h = String(now.getHours() % 12 || 12).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    const ap = now.getHours() >= 12 ? 'PM' : 'AM';
    el.textContent = `${h}:${m}:${s} ${ap}`;
}, 1000);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
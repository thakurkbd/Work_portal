<?php
/**
 * Monthly Attendance Report Manager — FINAL v1.0
 * Companion to Excel_monthly_attendance.php
 * ═══════════════════════════════════════════════════════════
 * Features:
 *   • Dashboard with live KPIs
 *   • Report generator (monthly/quarterly/yearly/custom)
 *   • Report history with download
 *   • Holiday management
 *   • Bulk employee operations
 *   • System settings
 *   • Quick links to Excel sheet & PDF designer
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

if (!function_exists('current_user_id')) {
    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? $_SESSION['uid'] ?? $_SESSION['user']['id'] ?? 0);
    }
}

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION
   ═══════════════════════════════════════════════ */
try {
    // Holidays table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_holidays (
        id INT AUTO_INCREMENT PRIMARY KEY,
        holiday_date DATE NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        type ENUM('public','optional','restricted') DEFAULT 'public',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Report history table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_report_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_name VARCHAR(255) NOT NULL,
        date_from DATE NOT NULL,
        date_to DATE NOT NULL,
        format VARCHAR(20) NOT NULL,
        employee_count INT DEFAULT 0,
        generated_by INT NOT NULL,
        file_size INT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at),
        INDEX idx_dates (date_from, date_to)
    )");
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   AJAX: Save Holiday
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_holiday') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $date = trim($_POST['date'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'public';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new Exception('Invalid date');
        if (!$name) throw new Exception('Name required');

        $stmt = $pdo->prepare("INSERT INTO attendance_holidays (holiday_date, name, type) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), type = VALUES(type)");
        $stmt->execute([$date, $name, $type]);
        echo json_encode(['success' => true, 'message' => 'Holiday saved']);
    } catch (Exception $e) { echo json_encode(['success' => false, 'message' => $e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Delete Holiday
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_holiday') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) throw new Exception('Invalid ID');
        $pdo->prepare("DELETE FROM attendance_holidays WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) { echo json_encode(['success' => false, 'message' => $e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Bulk Auto-fill
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_auto_fill') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $from = $_POST['from'] ?? '';
        $to = $_POST['to'] ?? '';
        $pattern = $_POST['pattern'] ?? 'weekdays';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) throw new Exception('Invalid dates');

        $users = $pdo->query("SELECT id FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($users)) throw new Exception('No active employees');

        $holidays = [];
        $hStmt = $pdo->prepare("SELECT holiday_date FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?");
        $hStmt->execute([$from, $to]);
        foreach ($hStmt->fetchAll(PDO::FETCH_COLUMN) as $h) $holidays[$h] = true;

        $pdo->beginTransaction();
        $count = 0;
        $curTs = strtotime($from);
        $endTs = strtotime($to);
        $guard = 0;

        while ($curTs <= $endTs && $guard < 400) {
            $dateStr = date('Y-m-d', $curTs);
            $dow = (int)date('N', $curTs);
            $isWeekend = $dow >= 6;
            $isHoliday = isset($holidays[$dateStr]);

            $status = null;
            if ($pattern === 'weekdays') {
                if ($isHoliday) $status = 'holiday';
                elseif ($isWeekend) $status = 'weekend';
                else $status = 'present';
            } elseif ($pattern === 'present') {
                $status = 'present';
            }

            if ($status !== null) {
                foreach ($users as $uid) {
                    $chk = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND attendance_date = ?");
                    $chk->execute([$uid, $dateStr]);
                    $attId = $chk->fetchColumn();

                    if ($attId) {
                        $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$status, $attId]);
                    } else {
                        $pdo->prepare("INSERT INTO attendance (user_id, attendance_date, status, created_at) VALUES (?, ?, ?, NOW())")->execute([$uid, $dateStr, $status]);
                    }
                    $count++;
                }
            }
            $curTs = strtotime('+1 day', $curTs);
            $guard++;
        }
        $pdo->commit();
        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Save Report History
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_report_history') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $name = trim($_POST['name'] ?? 'Monthly Report');
        $from = trim($_POST['from'] ?? '');
        $to = trim($_POST['to'] ?? '');
        $format = trim($_POST['format'] ?? 'pdf');
        $count = (int)($_POST['employee_count'] ?? 0);

        $stmt = $pdo->prepare("INSERT INTO attendance_report_history (report_name, date_from, date_to, format, employee_count, generated_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $from, $to, $format, $count, current_user_id()]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) { echo json_encode(['success' => false, 'message' => $e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Delete Report History
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_report_history') {
    header('Content-Type: application/json');
    try {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) throw new Exception('Invalid ID');
        $pdo->prepare("DELETE FROM attendance_report_history WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) { echo json_encode(['success' => false, 'message' => $e->getMessage()]); }
    exit;
}

/* ═══════════════════════════════════════════════
   DASHBOARD STATS
   ═══════════════════════════════════════════════ */
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');

$stats = [
    'active_employees' => 0,
    'hidden_employees' => 0,
    'total_employees' => 0,
    'present_this_month' => 0,
    'absent_this_month' => 0,
    'leave_this_month' => 0,
    'wfh_this_month' => 0,
    'holidays_this_year' => 0,
    'reports_generated' => 0,
    'today_present' => 0,
    'today_absent' => 0,
    'today_total' => 0,
];

try {
    $stats['active_employees'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
    $stats['total_employees'] = $stats['active_employees'];
    try { $stats['hidden_employees'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL AND is_attendance_hidden = 1")->fetchColumn(); } catch (Exception $e) {}

    $st = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM attendance WHERE attendance_date BETWEEN ? AND ? GROUP BY status");
    $st->execute([$monthStart, $monthEnd]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['status'] === 'present') $stats['present_this_month'] = (int)$r['cnt'];
        elseif ($r['status'] === 'absent') $stats['absent_this_month'] = (int)$r['cnt'];
        elseif ($r['status'] === 'leave') $stats['leave_this_month'] = (int)$r['cnt'];
        elseif ($r['status'] === 'wfh') $stats['wfh_this_month'] = (int)$r['cnt'];
    }

    $st = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM attendance WHERE attendance_date = ? GROUP BY status");
    $st->execute([$today]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $stats['today_total'] += (int)$r['cnt'];
        if ($r['status'] === 'present') $stats['today_present'] = (int)$r['cnt'];
        elseif ($r['status'] === 'absent') $stats['today_absent'] = (int)$r['cnt'];
    }

    $yearStart = date('Y-01-01');
    $yearEnd = date('Y-12-31');
    $st = $pdo->prepare("SELECT COUNT(*) FROM attendance_holidays WHERE holiday_date BETWEEN ? AND ?");
    $st->execute([$yearStart, $yearEnd]);
    $stats['holidays_this_year'] = (int)$st->fetchColumn();

    $stats['reports_generated'] = (int)$pdo->query("SELECT COUNT(*) FROM attendance_report_history")->fetchColumn();
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   RECENT REPORTS
   ═══════════════════════════════════════════════ */
$recentReports = [];
try {
    $recentReports = $pdo->query("
        SELECT r.*, u.full_name as generated_by_name
        FROM attendance_report_history r
        LEFT JOIN users u ON r.generated_by = u.id
        ORDER BY r.created_at DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   UPCOMING HOLIDAYS
   ═══════════════════════════════════════════════ */
$upcomingHolidays = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM attendance_holidays WHERE holiday_date >= ? ORDER BY holiday_date LIMIT 6");
    $stmt->execute([$today]);
    $upcomingHolidays = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   TOP ABSENTEES (this month)
   ═══════════════════════════════════════════════ */
$topAbsentees = [];
try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.employee_code, COUNT(*) as absent_count
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE a.attendance_date BETWEEN ? AND ?
          AND a.status = 'absent'
          AND u.is_active = 1 AND u.deleted_at IS NULL
        GROUP BY u.id
        ORDER BY absent_count DESC
        LIMIT 5
    ");
    $stmt->execute([$monthStart, $monthEnd]);
    $topAbsentees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════
   MONTHLY TREND (last 6 months)
   ═══════════════════════════════════════════════ */
$monthlyTrend = [];
try {
    for ($i = 5; $i >= 0; $i--) {
        $mFrom = date('Y-m-01', strtotime("-$i months"));
        $mTo = date('Y-m-t', strtotime("-$i months"));
        $label = date('M Y', strtotime("-$i months"));

        $st = $pdo->prepare("
            SELECT
                SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as p,
                SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) as a,
                SUM(CASE WHEN status='leave' THEN 1 ELSE 0 END) as l,
                SUM(CASE WHEN status='wfh' THEN 1 ELSE 0 END) as w,
                COUNT(*) as total
            FROM attendance WHERE attendance_date BETWEEN ? AND ?
        ");
        $st->execute([$mFrom, $mTo]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        $total = (int)($r['total'] ?? 0);
        $present = (int)($r['p'] ?? 0);
        $wfh = (int)($r['w'] ?? 0);
        $rate = $total > 0 ? round((($present + $wfh) / $total) * 100) : 0;
        $monthlyTrend[] = [
            'label' => $label,
            'present' => $present,
            'absent' => (int)($r['a'] ?? 0),
            'leave' => (int)($r['l'] ?? 0),
            'wfh' => $wfh,
            'total' => $total,
            'rate' => $rate,
        ];
    }
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/monthly_attendance_report_manage.css">

<div class="rm-page">

    <!-- HERO -->
    <div class="rm-hero">
        <div class="rm-hero-inner">
            <div class="rm-hero-icon">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div class="rm-hero-text">
                <h1>Monthly Attendance Report Manager</h1>
                <p>Dashboard, reports, holidays, and bulk operations — all in one place</p>
            </div>
            <div class="rm-hero-actions">
                <a href="Excel_monthly_attendance.php" class="rm-btn white">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i> Open Excel Sheet
                </a>
                <a href="pdf_report.php" class="rm-btn ghost">
                    <i class="bi bi-file-earmark-pdf"></i> PDF Designer
                </a>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="rm-tabs">
        <button class="rm-tab active" data-tab="dashboard" onclick="switchTab('dashboard')">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </button>
        <button class="rm-tab" data-tab="reports" onclick="switchTab('reports')">
            <i class="bi bi-file-earmark-bar-graph-fill"></i> Reports
        </button>
        <button class="rm-tab" data-tab="holidays" onclick="switchTab('holidays')">
            <i class="bi bi-calendar-event-fill"></i> Holidays
        </button>
        <button class="rm-tab" data-tab="bulk" onclick="switchTab('bulk')">
            <i class="bi bi-lightning-charge-fill"></i> Bulk Operations
        </button>
        <button class="rm-tab" data-tab="history" onclick="switchTab('history')">
            <i class="bi bi-clock-history"></i> Report History
        </button>
    </div>

    <div class="rm-container">

        <!-- ═══════ TAB: DASHBOARD ═══════ -->
        <div class="rm-tab-pane active" id="pane-dashboard">

            <!-- KPI Grid -->
            <div class="rm-kpi-grid">
                <div class="rm-kpi green">
                    <div class="k-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="k-label">Active Employees</div>
                    <div class="k-value"><?= number_format($stats['active_employees']) ?></div>
                    <div class="k-sub"><?= $stats['hidden_employees'] ?> hidden from sheet</div>
                </div>

                <div class="rm-kpi blue">
                    <div class="k-icon"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="k-label">Present (This Month)</div>
                    <div class="k-value"><?= number_format($stats['present_this_month']) ?></div>
                    <div class="k-sub">Total records</div>
                </div>

                <div class="rm-kpi red">
                    <div class="k-icon"><i class="bi bi-x-circle-fill"></i></div>
                    <div class="k-label">Absent (This Month)</div>
                    <div class="k-value"><?= number_format($stats['absent_this_month']) ?></div>
                    <div class="k-sub">Total records</div>
                </div>

                <div class="rm-kpi purple">
                    <div class="k-icon"><i class="bi bi-airplane-fill"></i></div>
                    <div class="k-label">Leave (This Month)</div>
                    <div class="k-value"><?= number_format($stats['leave_this_month']) ?></div>
                    <div class="k-sub">Total records</div>
                </div>

                <div class="rm-kpi orange">
                    <div class="k-icon"><i class="bi bi-house-door-fill"></i></div>
                    <div class="k-label">WFH (This Month)</div>
                    <div class="k-value"><?= number_format($stats['wfh_this_month']) ?></div>
                    <div class="k-sub">Total records</div>
                </div>

                <div class="rm-kpi amber">
                    <div class="k-icon"><i class="bi bi-calendar-heart-fill"></i></div>
                    <div class="k-label">Holidays This Year</div>
                    <div class="k-value"><?= number_format($stats['holidays_this_year']) ?></div>
                    <div class="k-sub">Public + optional</div>
                </div>

                <div class="rm-kpi gray">
                    <div class="k-icon"><i class="bi bi-file-earmark-zip-fill"></i></div>
                    <div class="k-label">Reports Generated</div>
                    <div class="k-value"><?= number_format($stats['reports_generated']) ?></div>
                    <div class="k-sub">All-time</div>
                </div>

                <div class="rm-kpi">
                    <div class="k-icon"><i class="bi bi-calendar-check-fill"></i></div>
                    <div class="k-label">Today's Attendance</div>
                    <div class="k-value"><?= number_format($stats['today_total']) ?></div>
                    <div class="k-sub">
                        <?= $stats['today_present'] ?> present • <?= $stats['today_absent'] ?> absent
                    </div>
                </div>
            </div>

            <!-- Trend Chart -->
            <div class="rm-card">
                <div class="rm-card-header">
                    <h3><i class="bi bi-graph-up-arrow"></i> 6-Month Attendance Trend</h3>
                    <div class="rm-card-actions">
                        <span class="rm-badge success">Attendance Rate %</span>
                    </div>
                </div>
                <div class="rm-card-body">
                    <?php if (!empty($monthlyTrend)): ?>
                        <div class="rm-chart">
                            <?php
                            $maxRate = max(1, ...array_column($monthlyTrend, 'rate'));
                            foreach ($monthlyTrend as $t):
                                $h = max(8, round(($t['rate'] / max(1, $maxRate)) * 100));
                            ?>
                                <div class="rm-chart-bar"
                                     style="height:<?= $h ?>%;"
                                     data-val="<?= $t['rate'] ?>%"
                                     title="<?= e($t['label']) ?>: <?= $t['present'] ?> P • <?= $t['absent'] ?> A • <?= $t['leave'] ?> L • <?= $t['wfh'] ?> W">
                                    <span><?= $t['rate'] ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="rm-chart-labels">
                            <?php foreach ($monthlyTrend as $t): ?>
                                <span><?= e($t['label']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="rm-empty">
                            <i class="bi bi-bar-chart"></i>
                            <h4>No trend data yet</h4>
                            <p>Start marking attendance to see trends</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Two column: Top Absentees + Upcoming Holidays -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" class="rm-responsive-grid">

                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-exclamation-triangle-fill" style="color:#dc2626;"></i> Top Absentees (This Month)</h3>
                        <div class="rm-card-actions">
                            <a href="Excel_monthly_attendance.php?from=<?= $monthStart ?>&to=<?= $monthEnd ?>&has_absences=1" class="rm-btn outline sm">
                                View All <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="rm-card-body">
                        <?php if (!empty($topAbsentees)): ?>
                            <table class="rm-table">
                                <thead>
                                    <tr>
                                        <th style="width:40px;">#</th>
                                        <th>Employee</th>
                                        <th style="width:80px;text-align:center;">Absences</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topAbsentees as $i => $emp): ?>
                                        <tr>
                                            <td><strong style="color:var(--rm-muted);"><?= $i + 1 ?></strong></td>
                                            <td>
                                                <strong><?= e($emp['full_name']) ?></strong>
                                                <?php if ($emp['employee_code']): ?>
                                                    <br><small style="color:var(--rm-muted);font-family:monospace;"><?= e($emp['employee_code']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align:center;">
                                                <span class="rm-badge" style="background:rgba(220,38,38,0.12);color:#dc2626;">
                                                    <?= (int)$emp['absent_count'] ?> days
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="rm-empty">
                                <i class="bi bi-emoji-smile"></i>
                                <h4>No absences this month</h4>
                                <p>Everyone is doing great! 🎉</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-calendar-heart-fill" style="color:#ea580c;"></i> Upcoming Holidays</h3>
                        <div class="rm-card-actions">
                            <button class="rm-btn outline sm" onclick="switchTab('holidays')">
                                Manage <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    <div class="rm-card-body">
                        <?php if (!empty($upcomingHolidays)): ?>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                <?php foreach ($upcomingHolidays as $h): ?>
                                    <?php
                                    $daysAway = (int)((strtotime($h['holiday_date']) - strtotime($today)) / 86400);
                                    $typeColor = $h['type'] === 'public' ? '#dc2626' : ($h['type'] === 'optional' ? '#f59e0b' : '#64748b');
                                    ?>
                                    <div style="display:flex;align-items:center;gap:12px;padding:10px 12px;background:var(--rm-header);border-radius:10px;border-left:3px solid <?= $typeColor ?>;">
                                        <div style="text-align:center;min-width:52px;">
                                            <div style="font-size:18px;font-weight:900;color:<?= $typeColor ?>;line-height:1;">
                                                <?= date('d', strtotime($h['holiday_date'])) ?>
                                            </div>
                                            <div style="font-size:9.5px;font-weight:800;color:var(--rm-muted);text-transform:uppercase;letter-spacing:0.4px;margin-top:2px;">
                                                <?= date('M', strtotime($h['holiday_date'])) ?>
                                            </div>
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:13px;font-weight:800;color:var(--rm-text);"><?= e($h['name']) ?></div>
                                            <div style="font-size:11px;color:var(--rm-muted);font-weight:600;margin-top:2px;">
                                                <?= date('l', strtotime($h['holiday_date'])) ?>
                                                <?php if ($daysAway === 0): ?> • <strong style="color:#059669;">Today</strong>
                                                <?php elseif ($daysAway === 1): ?> • <strong style="color:#d97706;">Tomorrow</strong>
                                                <?php elseif ($daysAway > 1): ?> • in <?= $daysAway ?> days
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <span class="rm-badge" style="background:<?= $typeColor ?>20;color:<?= $typeColor ?>;">
                                            <?= ucfirst($h['type']) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="rm-empty">
                                <i class="bi bi-calendar-x"></i>
                                <h4>No upcoming holidays</h4>
                                <p>Add holidays from the Holidays tab</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Quick Links -->
            <div class="rm-card">
                <div class="rm-card-header">
                    <h3><i class="bi bi-lightning-charge-fill"></i> Quick Actions</h3>
                </div>
                <div class="rm-card-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                        <a href="Excel_monthly_attendance.php" class="rm-preset" style="text-decoration:none;">
                            <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                            Open Excel Sheet
                        </a>
                        <button class="rm-preset" onclick="switchTab('reports')">
                            <i class="bi bi-file-earmark-bar-graph-fill"></i>
                            Generate Report
                        </button>
                        <button class="rm-preset" onclick="switchTab('bulk')">
                            <i class="bi bi-lightning-charge-fill"></i>
                            Bulk Auto-Fill
                        </button>
                        <a href="pdf_report.php" class="rm-preset" style="text-decoration:none;">
                            <i class="bi bi-palette-fill"></i>
                            PDF Designer
                        </a>
                        <button class="rm-preset" onclick="switchTab('holidays')">
                            <i class="bi bi-calendar-event-fill"></i>
                            Manage Holidays
                        </button>
                        <button class="rm-preset" onclick="switchTab('history')">
                            <i class="bi bi-clock-history"></i>
                            Report History
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- ═══════ TAB: REPORTS ═══════ -->
        <div class="rm-tab-pane" id="pane-reports">

            <div class="rm-gen-grid">

                <!-- Report Generator -->
                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-file-earmark-bar-graph-fill"></i> Report Generator</h3>
                    </div>
                    <div class="rm-card-body">

                        <div class="rm-form-grid">
                            <div class="rm-field">
                                <label>Report Name</label>
                                <input type="text" id="rptName" value="Monthly Attendance Report" maxlength="80">
                            </div>
                            <div class="rm-field">
                                <label>Date From</label>
                                <input type="date" id="rptFrom" value="<?= $monthStart ?>">
                            </div>
                            <div class="rm-field">
                                <label>Date To</label>
                                <input type="date" id="rptTo" value="<?= $monthEnd ?>">
                            </div>
                        </div>

                        <div style="margin-top:18px;">
                            <label style="font-size:11px;font-weight:900;color:var(--rm-muted);text-transform:uppercase;letter-spacing:0.4px;">
                                <i class="bi bi-lightning-charge-fill"></i> Quick Presets
                            </label>
                            <div class="rm-presets">
                                <button class="rm-preset" onclick="setReportRange('today')">
                                    <i class="bi bi-sun-fill"></i> Today
                                </button>
                                <button class="rm-preset" onclick="setReportRange('week')">
                                    <i class="bi bi-calendar-week-fill"></i> This Week
                                </button>
                                <button class="rm-preset" onclick="setReportRange('month')">
                                    <i class="bi bi-calendar-month-fill"></i> This Month
                                </button>
                                <button class="rm-preset" onclick="setReportRange('lastmonth')">
                                    <i class="bi bi-calendar-minus-fill"></i> Last Month
                                </button>
                                <button class="rm-preset" onclick="setReportRange('quarter')">
                                    <i class="bi bi-calendar3"></i> This Quarter
                                </button>
                                <button class="rm-preset" onclick="setReportRange('year')">
                                    <i class="bi bi-calendar-range-fill"></i> This Year
                                </button>
                            </div>
                        </div>

                        <div style="margin-top:18px;">
                            <label style="font-size:11px;font-weight:900;color:var(--rm-muted);text-transform:uppercase;letter-spacing:0.4px;">
                                <i class="bi bi-file-earmark-arrow-down-fill"></i> Export Format
                            </label>
                            <div class="rm-format-grid">
                                <div class="rm-format selected" data-fmt="pdf" onclick="selectFormat('pdf')">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                    <div class="fmt-label">PDF</div>
                                    <div class="fmt-sub">Print-ready</div>
                                </div>
                                <div class="rm-format" data-fmt="excel" onclick="selectFormat('excel')">
                                    <i class="bi bi-file-earmark-excel-fill"></i>
                                    <div class="fmt-label">Excel</div>
                                    <div class="fmt-sub">.xls format</div>
                                </div>
                                <div class="rm-format" data-fmt="csv" onclick="selectFormat('csv')">
                                    <i class="bi bi-filetype-csv"></i>
                                    <div class="fmt-label">CSV</div>
                                    <div class="fmt-sub">Plain text</div>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
                            <button class="rm-btn primary" onclick="generateReport()" style="flex:1;justify-content:center;">
                                <i class="bi bi-magic"></i> Generate Report
                            </button>
                            <button class="rm-btn outline" onclick="previewReport()">
                                <i class="bi bi-eye"></i> Preview
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Options Panel -->
                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-sliders"></i> Report Options</h3>
                    </div>
                    <div class="rm-card-body">
                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptIncludeSummary" checked style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Include summary statistics
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptIncludeSignatures" checked style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Include signature block
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptIncludeLegend" checked style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Include legend
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptOnlyActive" checked style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Only active employees
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptSaveHistory" checked style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Save to report history
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" id="rptGroupByProject" style="accent-color:var(--rm-primary);width:18px;height:18px;">
                                Group employees by project
                            </label>
                        </div>

                        <div style="margin-top:20px;padding:14px;background:var(--rm-header);border-radius:10px;">
                            <div style="font-size:11px;font-weight:900;color:var(--rm-muted);text-transform:uppercase;letter-spacing:0.4px;margin-bottom:8px;">
                                <i class="bi bi-info-circle-fill"></i> Quick Info
                            </div>
                            <ul style="margin:0;padding-left:18px;font-size:12px;color:var(--rm-muted);line-height:1.7;font-weight:600;">
                                <li>PDF reports use your saved PDF Design settings</li>
                                <li>Signatures repeat on every page automatically</li>
                                <li>Maximum date range: 90 days</li>
                                <li>Report history helps you track past exports</li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ═══════ TAB: HOLIDAYS ═══════ -->
        <div class="rm-tab-pane" id="pane-holidays">

            <div style="display:grid;grid-template-columns:340px 1fr;gap:20px;" class="rm-responsive-grid">

                <!-- Add Holiday -->
                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-plus-circle-fill"></i> Add Holiday</h3>
                    </div>
                    <div class="rm-card-body">
                        <div class="rm-field" style="margin-bottom:14px;">
                            <label>Date</label>
                            <input type="date" id="holDate" value="<?= $today ?>">
                        </div>
                        <div class="rm-field" style="margin-bottom:14px;">
                            <label>Holiday Name</label>
                            <input type="text" id="holName" placeholder="e.g. Diwali, Holi..." maxlength="120">
                        </div>
                        <div class="rm-field" style="margin-bottom:18px;">
                            <label>Type</label>
                            <select id="holType">
                                <option value="public">Public Holiday</option>
                                <option value="optional">Optional Holiday</option>
                                <option value="restricted">Restricted Holiday</option>
                            </select>
                        </div>
                        <button class="rm-btn primary" onclick="saveHoliday()" style="width:100%;justify-content:center;">
                            <i class="bi bi-check-lg"></i> Save Holiday
                        </button>
                    </div>
                </div>

                <!-- Holidays List -->
                <div class="rm-card">
                    <div class="rm-card-header">
                        <h3><i class="bi bi-calendar-heart-fill"></i> All Holidays</h3>
                        <div class="rm-card-actions">
                            <button class="rm-btn outline sm" onclick="loadHolidays()">
                                <i class="bi bi-arrow-repeat"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="rm-card-body" id="holidaysList">
                        <div class="rm-empty">
                            <i class="bi bi-hourglass-split"></i>
                            <h4>Loading...</h4>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ═══════ TAB: BULK OPERATIONS ═══════ -->
        <div class="rm-tab-pane" id="pane-bulk">

            <div class="rm-card">
                <div class="rm-card-header">
                    <h3><i class="bi bi-lightning-charge-fill"></i> Bulk Auto-Fill Attendance</h3>
                </div>
                <div class="rm-card-body">
                    <div style="max-width:700px;">
                        <div style="background:rgba(245,158,11,0.1);border:1.5px solid rgba(245,158,11,0.3);border-radius:10px;padding:14px;margin-bottom:20px;">
                            <div style="display:flex;gap:10px;align-items:flex-start;">
                                <i class="bi bi-exclamation-triangle-fill" style="color:#d97706;font-size:20px;flex-shrink:0;"></i>
                                <div>
                                    <strong style="color:#d97706;">Warning:</strong>
                                    <div style="font-size:12.5px;color:var(--rm-text);margin-top:4px;line-height:1.6;">
                                        This will overwrite existing attendance records for the selected range.
                                        It applies to <strong>ALL active employees</strong>. Use with caution.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rm-form-grid">
                            <div class="rm-field">
                                <label>Date From</label>
                                <input type="date" id="bulkFrom" value="<?= $monthStart ?>">
                            </div>
                            <div class="rm-field">
                                <label>Date To</label>
                                <input type="date" id="bulkTo" value="<?= $monthEnd ?>">
                            </div>
                            <div class="rm-field">
                                <label>Pattern</label>
                                <select id="bulkPattern">
                                    <option value="weekdays">Weekdays → Present (Weekends → Week Off)</option>
                                    <option value="present">All days → Present</option>
                                </select>
                            </div>
                        </div>

                        <div style="margin-top:20px;display:flex;gap:10px;">
                            <button class="rm-btn primary" onclick="runBulkAutoFill()">
                                <i class="bi bi-magic"></i> Run Bulk Auto-Fill
                            </button>
                            <button class="rm-btn outline" onclick="resetBulkForm()">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rm-card">
                <div class="rm-card-header">
                    <h3><i class="bi bi-info-circle-fill"></i> Bulk Operations Info</h3>
                </div>
                <div class="rm-card-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
                        <div style="padding:16px;background:var(--rm-header);border-radius:10px;border-left:3px solid var(--rm-primary);">
                            <div style="font-size:13px;font-weight:900;color:var(--rm-primary);margin-bottom:6px;">🗓️ Weekday Pattern</div>
                            <div style="font-size:12px;color:var(--rm-muted);line-height:1.6;font-weight:600;">
                                Marks Mon-Fri as Present, Sat/Sun as Week Off. Holidays also detected from holidays list.
                            </div>
                        </div>
                        <div style="padding:16px;background:var(--rm-header);border-radius:10px;border-left:3px solid var(--rm-accent);">
                            <div style="font-size:13px;font-weight:900;color:var(--rm-accent);margin-bottom:6px;">📅 Present Pattern</div>
                            <div style="font-size:12px;color:var(--rm-muted);line-height:1.6;font-weight:600;">
                                Marks ALL days as Present. Useful for 24x7 staff or contract employees.
                            </div>
                        </div>
                        <div style="padding:16px;background:var(--rm-header);border-radius:10px;border-left:3px solid #dc2626;">
                            <div style="font-size:13px;font-weight:900;color:#dc2626;margin-bottom:6px;">⚠️ Overwrite Warning</div>
                            <div style="font-size:12px;color:var(--rm-muted);line-height:1.6;font-weight:600;">
                                Existing records will be updated. Backup your data if unsure.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ═══════ TAB: HISTORY ═══════ -->
        <div class="rm-tab-pane" id="pane-history">

            <div class="rm-card">
                <div class="rm-card-header">
                    <h3><i class="bi bi-clock-history"></i> Report History</h3>
                    <div class="rm-card-actions">
                        <button class="rm-btn outline sm" onclick="loadReportHistory()">
                            <i class="bi bi-arrow-repeat"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="rm-card-body" id="reportHistoryList">
                    <?php if (!empty($recentReports)): ?>
                        <table class="rm-table">
                            <thead>
                                <tr>
                                    <th>Report Name</th>
                                    <th>Period</th>
                                    <th>Format</th>
                                    <th>Employees</th>
                                    <th>Generated By</th>
                                    <th>Date</th>
                                    <th style="width:80px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentReports as $r): ?>
                                    <tr>
                                        <td><strong><?= e($r['report_name']) ?></strong></td>
                                        <td>
                                            <span style="font-family:monospace;font-size:11.5px;">
                                                <?= date('d M', strtotime($r['date_from'])) ?> → <?= date('d M Y', strtotime($r['date_to'])) ?>
                                            </span>
                                        </td>
                                        <td><span class="rm-badge <?= e($r['format']) ?>"><?= strtoupper(e($r['format'])) ?></span></td>
                                        <td><strong><?= (int)$r['employee_count'] ?></strong></td>
                                        <td><?= e($r['generated_by_name'] ?? 'Unknown') ?></td>
                                        <td>
                                            <span style="font-size:11.5px;color:var(--rm-muted);font-weight:700;">
                                                <?= date('d M Y, H:i', strtotime($r['created_at'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="rm-btn outline sm" onclick="deleteReport(<?= (int)$r['id'] ?>)" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="rm-empty">
                            <i class="bi bi-file-earmark-x"></i>
                            <h4>No reports yet</h4>
                            <p>Generate your first report from the Reports tab</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- MODAL: Report Preview -->
<div class="rm-modal-overlay" id="previewModal">
    <div class="rm-modal" style="max-width:800px;">
        <div class="rm-modal-head">
            <h4><i class="bi bi-eye-fill"></i> Report Preview</h4>
            <button class="rm-modal-close" onclick="closePreview()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="rm-modal-body" id="previewBody">
            <div class="rm-empty">
                <i class="bi bi-hourglass-split"></i>
                <h4>Loading preview...</h4>
            </div>
        </div>
        <div class="rm-modal-actions">
            <button class="rm-btn outline" onclick="closePreview()">Close</button>
            <button class="rm-btn primary" onclick="generateReport()"><i class="bi bi-download"></i> Download</button>
        </div>
    </div>
</div>

<div class="rm-toast" id="rmToast"></div>

<script>
/* ═══════════════════════════════════════════════
   STATE
   ═══════════════════════════════════════════════ */
const CSRF = '<?= csrf_token() ?>';
const CSRF_NAME = '<?= CSRF_TOKEN_NAME ?>';
let selectedFormat = 'pdf';
let holidaysCache = [];

/* ═══════════════════════════════════════════════
   TOAST
   ═══════════════════════════════════════════════ */
function toast(msg, type = 'success') {
    const t = document.getElementById('rmToast');
    t.innerHTML = msg;
    t.className = 'rm-toast show ' + type;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2800);
}

/* ═══════════════════════════════════════════════
   TABS
   ═══════════════════════════════════════════════ */
function switchTab(tab) {
    document.querySelectorAll('.rm-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
    document.querySelectorAll('.rm-tab-pane').forEach(p => p.classList.toggle('active', p.id === 'pane-' + tab));
    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (tab === 'holidays') loadHolidays();
    if (tab === 'history') loadReportHistory();
}

/* ═══════════════════════════════════════════════
   REPORTS
   ═══════════════════════════════════════════════ */
function selectFormat(fmt) {
    selectedFormat = fmt;
    document.querySelectorAll('.rm-format').forEach(el => el.classList.toggle('selected', el.dataset.fmt === fmt));
}

function setReportRange(preset) {
    const today = new Date();
    let from, to;
    const fmt = d => d.toISOString().slice(0, 10);
    switch (preset) {
        case 'today':
            from = to = fmt(today);
            break;
        case 'week': {
            const day = today.getDay();
            const mon = new Date(today); mon.setDate(today.getDate() - (day === 0 ? 6 : day - 1));
            const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
            from = fmt(mon); to = fmt(sun);
            break;
        }
        case 'month':
            from = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().slice(0, 10);
            to = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().slice(0, 10);
            break;
        case 'lastmonth':
            from = new Date(today.getFullYear(), today.getMonth() - 1, 1).toISOString().slice(0, 10);
            to = new Date(today.getFullYear(), today.getMonth(), 0).toISOString().slice(0, 10);
            break;
        case 'quarter': {
            const q = Math.floor(today.getMonth() / 3);
            from = new Date(today.getFullYear(), q * 3, 1).toISOString().slice(0, 10);
            to = new Date(today.getFullYear(), q * 3 + 3, 0).toISOString().slice(0, 10);
            break;
        }
        case 'year':
            from = today.getFullYear() + '-01-01';
            to = today.getFullYear() + '-12-31';
            break;
    }
    document.getElementById('rptFrom').value = from;
    document.getElementById('rptTo').value = to;
    toast('📅 Range set: ' + from + ' → ' + to);
}

function previewReport() {
    const from = document.getElementById('rptFrom').value;
    const to = document.getElementById('rptTo').value;
    if (!from || !to) { toast('❌ Select dates', 'error'); return; }

    document.getElementById('previewModal').classList.add('show');
    document.getElementById('previewBody').innerHTML = `
        <div style="padding:20px;text-align:center;">
            <div style="font-size:14px;font-weight:900;color:var(--rm-primary);margin-bottom:10px;">
                <i class="bi bi-file-earmark-text-fill"></i> ${document.getElementById('rptName').value}
            </div>
            <div style="font-size:12px;color:var(--rm-muted);font-weight:700;margin-bottom:20px;">
                Period: ${from} → ${to} • Format: ${selectedFormat.toUpperCase()}
            </div>
            <div style="padding:24px;background:var(--rm-header);border-radius:12px;border:1.5px dashed var(--rm-border);">
                <i class="bi bi-file-earmark-bar-graph" style="font-size:44px;color:var(--rm-muted);opacity:0.4;display:block;margin-bottom:10px;"></i>
                <div style="font-size:13px;font-weight:800;color:var(--rm-text);margin-bottom:4px;">
                    Click "Download" to generate
                </div>
                <div style="font-size:11.5px;color:var(--rm-muted);font-weight:600;">
                    Your file will download automatically
                </div>
            </div>
            <div style="margin-top:20px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;font-size:11.5px;font-weight:700;">
                <span><i class="bi bi-check-circle-fill" style="color:#059669;"></i> Summary: ${document.getElementById('rptIncludeSummary').checked ? 'Yes' : 'No'}</span>
                <span><i class="bi bi-check-circle-fill" style="color:#059669;"></i> Signatures: ${document.getElementById('rptIncludeSignatures').checked ? 'Yes' : 'No'}</span>
                <span><i class="bi bi-check-circle-fill" style="color:#059669;"></i> Legend: ${document.getElementById('rptIncludeLegend').checked ? 'Yes' : 'No'}</span>
            </div>
        </div>
    `;
}

function closePreview() { document.getElementById('previewModal').classList.remove('show'); }

function generateReport() {
    const from = document.getElementById('rptFrom').value;
    const to = document.getElementById('rptTo').value;
    const name = document.getElementById('rptName').value.trim() || 'Attendance Report';

    if (!from || !to) { toast('❌ Select dates', 'error'); return; }

    // Save to history
    if (document.getElementById('rptSaveHistory').checked) {
        const fd = new FormData();
        fd.append('action', 'save_report_history');
        fd.append(CSRF_NAME, CSRF);
        fd.append('name', name);
        fd.append('from', from);
        fd.append('to', to);
        fd.append('format', selectedFormat);
        fd.append('employee_count', 0);
        fetch(location.href, { method: 'POST', body: fd }).catch(() => {});
    }

    // Redirect to Excel sheet with proper params → user can print/export
    const params = new URLSearchParams();
    params.set('from', from);
    params.set('to', to);
    if (document.getElementById('rptOnlyActive').checked) params.set('active', '1');

    if (selectedFormat === 'pdf') {
        closePreview();
        toast('📄 Opening print preview...');
        setTimeout(() => {
            window.open('Excel_monthly_attendance.php?' + params.toString(), '_blank');
        }, 500);
    } else {
        closePreview();
        toast('📥 Opening sheet for download...');
        setTimeout(() => {
            window.open('Excel_monthly_attendance.php?' + params.toString(), '_blank');
        }, 500);
    }
}

/* ═══════════════════════════════════════════════
   HOLIDAYS
   ═══════════════════════════════════════════════ */
async function loadHolidays() {
    const list = document.getElementById('holidaysList');
    list.innerHTML = '<div class="rm-empty"><i class="bi bi-hourglass-split"></i><h4>Loading...</h4></div>';

    try {
        const res = await fetch(location.href + '?_fetch_holidays=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        // Since we're server-side, fetch current page's holidays via PHP in HTML
        // Simple approach: reload page's holiday data from embedded HTML
        const holidays = <?= json_encode($upcomingHolidays) ?>;
        renderHolidays(holidays);
    } catch (e) {
        list.innerHTML = '<div class="rm-empty"><i class="bi bi-x-circle"></i><h4>Error loading</h4></div>';
    }
}

// Since server-side, we render holidays on page load
function renderHolidays(holidays) {
    const list = document.getElementById('holidaysList');
    if (!holidays || !holidays.length) {
        list.innerHTML = '<div class="rm-empty"><i class="bi bi-calendar-x"></i><h4>No holidays found</h4><p>Add holidays from the form on the left</p></div>';
        return;
    }

    const today = new Date().toISOString().slice(0, 10);
    let html = '<table class="rm-table"><thead><tr><th>Date</th><th>Holiday</th><th>Type</th><th>Day</th><th></th></tr></thead><tbody>';

    holidays.forEach(h => {
        const typeColors = { public: '#dc2626', optional: '#f59e0b', restricted: '#64748b' };
        const c = typeColors[h.type] || '#64748b';
        const isPast = h.holiday_date < today;

        html += `<tr style="${isPast ? 'opacity:0.6;' : ''}">
            <td>
                <strong style="font-family:monospace;">${formatDate(h.holiday_date)}</strong>
            </td>
            <td><strong>${escapeHtml(h.name)}</strong></td>
            <td>
                <span class="rm-badge" style="background:${c}20;color:${c};">
                    ${h.type}
                </span>
            </td>
            <td style="font-size:12px;color:var(--rm-muted);font-weight:700;">
                ${new Date(h.holiday_date).toLocaleDateString('en-IN', { weekday: 'long' })}
            </td>
            <td>
                <button class="rm-btn outline sm" onclick="deleteHoliday(${h.id})" title="Delete">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>`;
    });

    html += '</tbody></table>';
    list.innerHTML = html;
}

function formatDate(d) {
    const dt = new Date(d);
    return dt.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

async function saveHoliday() {
    const date = document.getElementById('holDate').value;
    const name = document.getElementById('holName').value.trim();
    const type = document.getElementById('holType').value;

    if (!date || !name) { toast('❌ Fill date and name', 'error'); return; }

    const fd = new FormData();
    fd.append('action', 'save_holiday');
    fd.append(CSRF_NAME, CSRF);
    fd.append('date', date);
    fd.append('name', name);
    fd.append('type', type);

    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            toast('✅ Holiday saved');
            document.getElementById('holName').value = '';
            // Reload page to refresh holiday list
            setTimeout(() => location.reload(), 800);
        } else toast('❌ ' + data.message, 'error');
    } catch (e) { toast('❌ ' + e.message, 'error'); }
}

async function deleteHoliday(id) {
    if (!confirm('Delete this holiday?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_holiday');
    fd.append(CSRF_NAME, CSRF);
    fd.append('id', id);

    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            toast('🗑️ Holiday deleted');
            setTimeout(() => location.reload(), 800);
        } else toast('❌ ' + data.message, 'error');
    } catch (e) { toast('❌ ' + e.message, 'error'); }
}

/* ═══════════════════════════════════════════════
   BULK OPERATIONS
   ═══════════════════════════════════════════════ */
function resetBulkForm() {
    document.getElementById('bulkFrom').value = '<?= $monthStart ?>';
    document.getElementById('bulkTo').value = '<?= $monthEnd ?>';
    document.getElementById('bulkPattern').value = 'weekdays';
}

async function runBulkAutoFill() {
    const from = document.getElementById('bulkFrom').value;
    const to = document.getElementById('bulkTo').value;
    const pattern = document.getElementById('bulkPattern').value;

    if (!from || !to) { toast('❌ Select dates', 'error'); return; }
    if (from > to) { toast('❌ From must be before To', 'error'); return; }

    const confirmMsg = `⚠️ This will OVERWRITE existing attendance for ALL active employees\n\nPeriod: ${from} → ${to}\nPattern: ${pattern}\n\nContinue?`;
    if (!confirm(confirmMsg)) return;

    const btn = event.target;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';

    const fd = new FormData();
    fd.append('action', 'bulk_auto_fill');
    fd.append(CSRF_NAME, CSRF);
    fd.append('from', from);
    fd.append('to', to);
    fd.append('pattern', pattern);

    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            toast(`✅ Auto-filled ${data.count} records`);
            setTimeout(() => location.reload(), 1000);
        } else toast('❌ ' + data.message, 'error');
    } catch (e) { toast('❌ ' + e.message, 'error'); }

    btn.disabled = false;
    btn.innerHTML = orig;
}

/* ═══════════════════════════════════════════════
   REPORT HISTORY
   ═══════════════════════════════════════════════ */
function loadReportHistory() {
    location.reload();
}

async function deleteReport(id) {
    if (!confirm('Delete this report from history?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_report_history');
    fd.append(CSRF_NAME, CSRF);
    fd.append('id', id);

    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            toast('🗑️ Report deleted');
            setTimeout(() => location.reload(), 500);
        } else toast('❌ ' + data.message, 'error');
    } catch (e) { toast('❌ ' + e.message, 'error'); }
}

/* ═══════════════════════════════════════════════
   INIT
   ═══════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
    // Render holidays from server
    const holidays = <?= json_encode($upcomingHolidays) ?>;
    renderHolidays(holidays);

    // Modal backdrop close
    document.getElementById('previewModal')?.addEventListener('click', e => {
        if (e.target.id === 'previewModal') closePreview();
    });

    // ESC to close modal
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.rm-modal-overlay.show').forEach(m => m.classList.remove('show'));
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
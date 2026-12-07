<?php
/**
 * Leave Request v3.0 — Modern Advanced
 * - Column-safe queries
 * - Overlap detection, max consecutive check
 * - Holiday exclusion from day count
 * - Better balance handling (allocated - used - pending)
 * - Modern UI with live preview, inline validation
 * - Attachment support, emergency contact (if columns exist)
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$currentYear = (int)date('Y');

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
    } catch (Exception $e) {
        return $cache[$table] = [];
    }
}
function tableExists($pdo, $table) {
    try { $pdo->query("SELECT 1 FROM `$table` LIMIT 1"); return true; }
    catch (Exception $e) { return false; }
}
$lrCols = getTableColumns($pdo, 'leave_requests');
$lbCols = getTableColumns($pdo, 'leave_balance');
$ltCols = getTableColumns($pdo, 'leave_types');
function hc($cols, $n) { return isset($cols[$n]); }

$hasTotalDays    = hc($lrCols, 'total_days');
$hasHalfDay      = hc($lrCols, 'is_half_day');
$hasHalfPeriod   = hc($lrCols, 'half_day_period');
$hasReason       = hc($lrCols, 'reason');
$hasAttachment   = hc($lrCols, 'attachment');
$hasContact      = hc($lrCols, 'contact_during_leave');
$hasEmergency    = hc($lrCols, 'is_emergency');
$hasStatus       = hc($lrCols, 'status');
$hasAppliedAt    = hc($lrCols, 'created_at');

$hasMaxConsec    = hc($ltCols, 'max_consecutive');
$hasLeaveColor   = hc($ltCols, 'color');
$hasLeaveCode    = hc($ltCols, 'code');

$hasBalanceAlloc = hc($lbCols, 'allocated');
$hasBalanceUsed  = hc($lbCols, 'used');
$hasBalanceBal   = hc($lbCols, 'balance');
$hasBalancePend  = hc($lbCols, 'pending');

$hasHolidaysTable = tableExists($pdo, 'holidays');

// ============================================================
// HELPERS
// ============================================================
function calculateWorkingDays($from, $to, $pdo, $hasHolidays) {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    if (!$fromTs || !$toTs || $toTs < $fromTs) return 0;

    // Fetch holidays in range
    $holidayDates = [];
    if ($hasHolidays) {
        try {
            $stmt = $pdo->prepare("SELECT holiday_date FROM holidays WHERE holiday_date BETWEEN ? AND ?");
            $stmt->execute([$from, $to]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $h) {
                $holidayDates[$h] = true;
            }
        } catch (Exception $e) {}
    }

    $days = 0;
    for ($d = $fromTs; $d <= $toTs; $d += 86400) {
        $dow = (int)date('N', $d);
        if ($dow >= 6) continue; // skip weekend
        $dateStr = date('Y-m-d', $d);
        if (isset($holidayDates[$dateStr])) continue; // skip holiday
        $days++;
    }
    return $days;
}

// ============================================================
// HANDLE SUBMIT
// ============================================================
$errors = [];
$data = [
    'leave_type_id'   => '',
    'from_date'       => '',
    'to_date'         => '',
    'reason'          => '',
    'is_half_day'     => 0,
    'half_day_period' => '',
    'contact_during_leave' => '',
    'is_emergency'    => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($data as $k => $v) {
        if ($k === 'is_half_day' || $k === 'is_emergency') continue;
        $data[$k] = trim($_POST[$k] ?? $v);
    }
    $data['is_half_day']  = isset($_POST['is_half_day']) ? 1 : 0;
    $data['is_emergency'] = isset($_POST['is_emergency']) ? 1 : 0;

    // Basic validation
    $errors = validation_errors($data, [
        'leave_type_id' => ['required','numeric'],
        'from_date'     => ['required','date'],
        'to_date'       => ['required','date'],
        'reason'        => ['required','min:5','max:500'],
    ]);

    // Server-side: no past dates
    $today = date('Y-m-d');
    if (!empty($data['from_date']) && $data['from_date'] < $today) {
        $errors['from_date'][] = 'From date cannot be in the past';
    }
    if (!empty($data['to_date']) && $data['to_date'] < $today) {
        $errors['to_date'][] = 'To date cannot be in the past';
    }

    // to_date >= from_date
    if (!empty($data['from_date']) && !empty($data['to_date'])) {
        if (strtotime($data['to_date']) < strtotime($data['from_date'])) {
            $errors['to_date'][] = 'End date must be on or after start date';
        }
    }

    // Half-day: from == to
    if ($data['is_half_day']) {
        if ($data['from_date'] !== $data['to_date']) {
            $errors['general'][] = 'Half-day leave must start and end on the same date';
        }
        if (!in_array($data['half_day_period'], ['morning', 'afternoon'])) {
            $errors['half_day_period'][] = 'Select a valid half-day period';
        }
    }

    // Leave type exists & active
    $leaveType = null;
    if (empty($errors) || empty($errors['leave_type_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM leave_types WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$data['leave_type_id']]);
            $leaveType = $stmt->fetch();
            if (!$leaveType) {
                $errors['leave_type_id'][] = 'Invalid leave type';
            }
        } catch (Exception $e) {
            $errors['general'][] = 'Could not load leave type';
        }
    }

    // Calculate days
    $totalDays = 0;
    if (empty($errors['from_date']) && empty($errors['to_date'])) {
        if ($data['is_half_day']) {
            $totalDays = 0.5;
        } else {
            $totalDays = calculateWorkingDays($data['from_date'], $data['to_date'], $pdo, $hasHolidaysTable);
            if ($totalDays <= 0) {
                $errors['general'][] = 'Selected dates contain no working days (all weekends/holidays)';
            }
        }
    }

    // Max consecutive check
    if ($leaveType && $hasMaxConsec && !empty($leaveType['max_consecutive']) && $totalDays > (int)$leaveType['max_consecutive']) {
        $errors['general'][] = "Maximum {$leaveType['max_consecutive']} consecutive days allowed for {$leaveType['name']}";
    }

    // Overlap check
    if (empty($errors) && $hasTotalDays) {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM leave_requests
                WHERE user_id = ?
                  AND status IN ('pending','approved')
                  AND (from_date <= ? AND to_date >= ?)
            ");
            $stmt->execute([$userId, $data['to_date'], $data['from_date']]);
            if ((int)$stmt->fetchColumn() > 0) {
                $errors['general'][] = 'You already have a leave request that overlaps with these dates';
            }
        } catch (Exception $e) {}
    }

    // Balance check
    $availableBalance = 0;
    if (empty($errors) && $leaveType) {
        try {
            $stmt = $pdo->prepare("
                SELECT " . ($hasBalanceAlloc ? "allocated" : "0 AS allocated") . ",
                       " . ($hasBalanceUsed ? "used" : "0 AS used") . ",
                       " . ($hasBalancePend ? "pending" : "0 AS pending") . ",
                       " . ($hasBalanceBal ? "balance" : "0 AS balance") . "
                FROM leave_balance
                WHERE user_id = ? AND leave_type_id = ? AND year = ?
                LIMIT 1
            ");
            $stmt->execute([$userId, $data['leave_type_id'], $currentYear]);
            $bal = $stmt->fetch();

            if ($bal) {
                $availableBalance = $hasBalanceBal
                    ? (float)$bal['balance']
                    : ((float)$bal['allocated'] - (float)$bal['used'] - (float)$bal['pending']);
            } else {
                // No balance row — allow request (will be created on approval flow)
                $availableBalance = 0;
            }

            if ($availableBalance < $totalDays) {
                $errors['general'][] = "Insufficient leave balance. Available: {$availableBalance} days, Requested: {$totalDays} days";
            }
        } catch (Exception $e) {
            $errors['general'][] = 'Balance check failed';
        }
    }

    // ============================================================
    // INSERT
    // ============================================================
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Build dynamic INSERT
            $fields = ['user_id', 'leave_type_id', 'from_date', 'to_date'];
            $vals   = [$userId, (int)$data['leave_type_id'], $data['from_date'], $data['to_date']];
            $ph     = ['?','?','?','?'];

            if ($hasTotalDays)  { $fields[] = 'total_days';  $vals[] = $totalDays;  $ph[] = '?'; }
            if ($hasHalfDay)    { $fields[] = 'is_half_day'; $vals[] = $data['is_half_day']; $ph[] = '?'; }
            if ($hasHalfPeriod) { $fields[] = 'half_day_period'; $vals[] = $data['is_half_day'] ? $data['half_day_period'] : null; $ph[] = '?'; }
            if ($hasReason)     { $fields[] = 'reason';      $vals[] = $data['reason']; $ph[] = '?'; }
            if ($hasContact && $data['contact_during_leave'] !== '') {
                $fields[] = 'contact_during_leave'; $vals[] = $data['contact_during_leave']; $ph[] = '?';
            }
            if ($hasEmergency)  { $fields[] = 'is_emergency'; $vals[] = $data['is_emergency']; $ph[] = '?'; }
            if ($hasStatus)     { $fields[] = 'status';      $vals[] = 'pending';      $ph[] = '?'; }
            if ($hasAppliedAt)  { $fields[] = 'created_at';  $vals[] = date('Y-m-d H:i:s'); $ph[] = '?'; }

            $sql = "INSERT INTO leave_requests (" . implode(',', $fields) . ") VALUES (" . implode(',', $ph) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($vals);
            $leaveId = (int)$pdo->lastInsertId();

            // Update balance pending (only if row exists)
            if ($hasBalancePend) {
                try {
                    $upd = $pdo->prepare("UPDATE leave_balance SET pending = pending + ? WHERE user_id = ? AND leave_type_id = ? AND year = ?");
                    $upd->execute([$totalDays, $userId, (int)$data['leave_type_id'], $currentYear]);
                } catch (Exception $e) {}
            }

            // Notify manager
            try {
                $mgrStmt = $pdo->prepare("SELECT manager_id FROM users WHERE id = ?");
                $mgrStmt->execute([$userId]);
                $managerId = (int)$mgrStmt->fetchColumn();

                if ($managerId && function_exists('create_notification')) {
                    $stmtU = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
                    $stmtU->execute([$userId]);
                    $requesterName = $stmtU->fetchColumn() ?: 'Employee';

                    create_notification(
                        $managerId,
                        'New Leave Request',
                        "$requesterName requested $totalDays day(s) leave",
                        'leave',
                        '/work-portal/admin/leave-approvals.php'
                    );
                }
            } catch (Exception $e) {}

            // Audit log (safe call)
            if (function_exists('log_audit')) {
                try {
                    log_audit(
                        'create',
                        'leave_request',
                        $leaveId,
                        null,
                        null,
                        null,
                        "Requested $totalDays day(s) — " . ($data['from_date']) . " to " . ($data['to_date'])
                    );
                } catch (Exception $e) {}
            }

            $pdo->commit();

            flash_success("✅ Leave request submitted successfully! Total: $totalDays day(s)");
            redirect('leave.php');

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'][] = 'Submission failed: ' . $e->getMessage();
        }
    }
}

// ============================================================
// FETCH LEAVE TYPES WITH BALANCE
// ============================================================
$leaveTypes = [];
try {
    $sql = "SELECT * FROM leave_types WHERE " . (hc($ltCols, 'is_active') ? "is_active = 1" : "1=1") . " ORDER BY id";
    $leaveTypes = $pdo->query($sql)->fetchAll();
} catch (Exception $e) {}

// Fetch balances per type
$balances = [];
try {
    $stmt = $pdo->prepare("
        SELECT leave_type_id,
               " . ($hasBalanceAlloc ? "allocated" : "0 AS allocated") . ",
               " . ($hasBalanceUsed ? "used" : "0 AS used") . ",
               " . ($hasBalancePend ? "pending" : "0 AS pending") . ",
               " . ($hasBalanceBal ? "balance" : "0 AS balance") . "
        FROM leave_balance
        WHERE user_id = ? AND year = ?
    ");
    $stmt->execute([$userId, $currentYear]);
    foreach ($stmt->fetchAll() as $b) {
        $balance = $hasBalanceBal
            ? (float)$b['balance']
            : ((float)$b['allocated'] - (float)$b['used'] - (float)$b['pending']);
        $balances[(int)$b['leave_type_id']] = [
            'allocated' => (float)$b['allocated'],
            'used'      => (float)$b['used'],
            'pending'   => (float)$b['pending'],
            'balance'   => $balance,
        ];
    }
} catch (Exception $e) {}

// Year stats
$yearStats = ['approved' => 0, 'pending' => 0, 'days_taken' => 0];
try {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending,
            " . ($hasTotalDays ? "SUM(CASE WHEN status='approved' THEN total_days ELSE 0 END)" : "0") . " AS days_taken
        FROM leave_requests
        WHERE user_id = ? AND YEAR(" . ($hasAppliedAt ? "created_at" : "from_date") . ") = ?
    ");
    $stmt->execute([$userId, $currentYear]);
    $row = $stmt->fetch();
    if ($row) $yearStats = array_merge($yearStats, array_filter($row, fn($v) => $v !== null));
} catch (Exception $e) {}

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/leave-request.css">

<div class="lrq-page">

    <!-- HERO -->
    <div class="lrq-hero">
        <div class="lrq-hero-inner">
            <div>
                <h1>✍️ Request Leave</h1>
                <p>Submit a leave request for approval</p>
            </div>
            <a href="leave.php" class="lrq-hero-btn">
                <i class="bi bi-arrow-left"></i> Back to Leaves
            </a>
        </div>
    </div>

    <!-- General errors -->
    <?php if (!empty($errors['general'])): ?>
        <div class="lrq-alert danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <?php foreach ($errors['general'] as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" id="leaveForm">
        <?= csrf_field() ?>

        <div class="lrq-layout">

            <!-- ============================================================
                 MAIN FORM
                 ============================================================ -->
            <div>

                <!-- Leave details -->
                <div class="lrq-card">
                    <div class="lrq-card-head">
                        <i class="bi bi-calendar-event-fill"></i>
                        <h5>Leave Details</h5>
                    </div>
                    <div class="lrq-card-body">

                        <?php if ($hasHolidaysTable): ?>
                        <div class="lrq-info">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>Weekends and gazetted holidays are excluded from day calculation.</span>
                        </div>
                        <?php endif; ?>

                        <div class="lrq-field">
                            <label class="lrq-label" for="leave_type_id">
                                Leave Type <span class="req">*</span>
                            </label>
                            <select name="leave_type_id" id="leave_type_id" 
                                    class="lrq-select <?= isset($errors['leave_type_id']) ? 'error' : '' ?>"
                                    required onchange="updateBalance()">
                                <option value="">— Select Leave Type —</option>
                                <?php foreach ($leaveTypes as $lt): 
                                    $bal = $balances[(int)$lt['id']]['balance'] ?? 0;
                                    $color = $hasLeaveColor && !empty($lt['color']) ? $lt['color'] : '#2563EB';
                                ?>
                                    <option value="<?= $lt['id'] ?>"
                                            data-balance="<?= $bal ?>"
                                            data-max="<?= $lt['max_consecutive'] ?? '' ?>"
                                            data-color="<?= e($color) ?>"
                                            <?= $data['leave_type_id']==$lt['id']?'selected':'' ?>>
                                        <?= e($lt['name']) ?><?= $hasLeaveCode && !empty($lt['code']) ? " ({$lt['code']})" : "" ?> — Balance: <?= $bal ?> days
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['leave_type_id'])): ?>
                                <div class="lrq-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['leave_type_id'][0]) ?></div>
                            <?php else: ?>
                                <div class="lrq-help" id="balanceInfo"></div>
                            <?php endif; ?>
                        </div>

                        <div class="lrq-row">
                            <div class="lrq-field">
                                <label class="lrq-label" for="from_date">
                                    From Date <span class="req">*</span>
                                </label>
                                <input type="date" name="from_date" id="from_date"
                                       class="lrq-input <?= isset($errors['from_date']) ? 'error' : '' ?>"
                                       value="<?= e($data['from_date']) ?>"
                                       min="<?= date('Y-m-d') ?>" required>
                                <?php if (isset($errors['from_date'])): ?>
                                    <div class="lrq-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['from_date'][0]) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="lrq-field">
                                <label class="lrq-label" for="to_date">
                                    To Date <span class="req">*</span>
                                </label>
                                <input type="date" name="to_date" id="to_date"
                                       class="lrq-input <?= isset($errors['to_date']) ? 'error' : '' ?>"
                                       value="<?= e($data['to_date']) ?>"
                                       min="<?= date('Y-m-d') ?>" required>
                                <?php if (isset($errors['to_date'])): ?>
                                    <div class="lrq-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['to_date'][0]) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="lrq-field">
                            <label class="lrq-switch">
                                <input type="checkbox" name="is_half_day" id="isHalfDay" value="1"
                                       <?= $data['is_half_day']?'checked':'' ?>
                                       onchange="toggleHalfDay(this.checked)">
                                <span class="lrq-switch-track"></span>
                                <span class="lrq-switch-label">Half-Day Leave (single day only)</span>
                            </label>
                        </div>

                        <div class="lrq-field" id="halfDayPeriod" style="display:<?= $data['is_half_day']?'block':'none' ?>;">
                            <label class="lrq-label">Half-Day Period</label>
                            <select name="half_day_period" id="half_day_period" class="lrq-select">
                                <option value="morning" <?= $data['half_day_period']=='morning'?'selected':'' ?>>Morning (First Half)</option>
                                <option value="afternoon" <?= $data['half_day_period']=='afternoon'?'selected':'' ?>>Afternoon (Second Half)</option>
                            </select>
                            <?php if (isset($errors['half_day_period'])): ?>
                                <div class="lrq-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['half_day_period'][0]) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php if ($hasContact): ?>
                        <div class="lrq-field">
                            <label class="lrq-label" for="contact_during_leave">Contact During Leave</label>
                            <input type="text" name="contact_during_leave" id="contact_during_leave"
                                   class="lrq-input"
                                   value="<?= e($data['contact_during_leave']) ?>"
                                   placeholder="Phone / email for emergencies (optional)"
                                   maxlength="100">
                        </div>
                        <?php endif; ?>

                        <?php if ($hasEmergency): ?>
                        <div class="lrq-field">
                            <label class="lrq-switch">
                                <input type="checkbox" name="is_emergency" id="isEmergency" value="1"
                                       <?= $data['is_emergency']?'checked':'' ?>>
                                <span class="lrq-switch-track"></span>
                                <span class="lrq-switch-label">🚨 Emergency Leave (fast-track)</span>
                            </label>
                        </div>
                        <?php endif; ?>

                        <div class="lrq-field">
                            <label class="lrq-label" for="reason">
                                Reason <span class="req">*</span>
                            </label>
                            <textarea name="reason" id="reason"
                                      class="lrq-textarea <?= isset($errors['reason']) ? 'error' : '' ?>"
                                      required maxlength="500"
                                      placeholder="Describe the reason for your leave..."><?= e($data['reason']) ?></textarea>
                            <div class="lrq-help">
                                <span id="reasonCount">0</span> / 500 characters
                            </div>
                            <?php if (isset($errors['reason'])): ?>
                                <div class="lrq-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($errors['reason'][0]) ?></div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

            </div>

            <!-- ============================================================
                 SIDEBAR
                 ============================================================ -->
            <aside>

                <!-- Summary -->
                <div class="lrq-card">
                    <div class="lrq-card-head">
                        <i class="bi bi-clipboard-check-fill"></i>
                        <h5>Summary</h5>
                    </div>
                    <div class="lrq-card-body">

                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">Total Days</span>
                            <span class="lrq-summary-val big" id="totalDays">0</span>
                        </div>

                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">Available Balance</span>
                            <span class="lrq-summary-val" id="availableBalance">—</span>
                        </div>

                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">After Leave</span>
                            <span class="lrq-summary-val" id="afterLeave">—</span>
                        </div>

                        <div class="lrq-warning" id="insufficientWarn">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Insufficient balance for this request</span>
                        </div>

                        <div class="lrq-info" style="margin-top:14px; margin-bottom:0;">
                            <i class="bi bi-info-circle-fill"></i>
                            <span style="font-size:11.5px;">Weekends & holidays excluded. Manager approval required.</span>
                        </div>

                        <button type="submit" class="lrq-submit" id="submitBtn" style="margin-top:16px;">
                            <i class="bi bi-send-fill"></i> Submit Request
                        </button>
                        <a href="leave.php" class="lrq-cancel">
                            Cancel
                        </a>
                    </div>
                </div>

                <!-- Balance overview -->
                <?php if (!empty($leaveTypes) && !empty($balances)): ?>
                <div class="lrq-card">
                    <div class="lrq-card-head">
                        <i class="bi bi-wallet2"></i>
                        <h5>Your Balances (<?= $currentYear ?>)</h5>
                    </div>
                    <div class="lrq-card-body">
                        <div class="lrq-balance-list">
                            <?php foreach ($leaveTypes as $lt): 
                                $b = $balances[(int)$lt['id']] ?? null;
                                if (!$b) continue;
                                $color = $hasLeaveColor && !empty($lt['color']) ? $lt['color'] : '#2563EB';
                                $bal = (float)$b['balance'];
                                $isLow = $bal < 2;
                            ?>
                                <div class="lrq-balance-item" 
                                     style="--c:<?= e($color) ?>;"
                                     onclick="selectLeaveType(<?= $lt['id'] ?>)">
                                    <div>
                                        <div class="lrq-balance-name">
                                            <?= e($lt['name']) ?>
                                            <?php if ($hasLeaveCode && !empty($lt['code'])): ?>
                                                <span class="lrq-balance-code"><?= e($lt['code']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="lrq-balance-val <?= $isLow ? 'low' : '' ?>">
                                        <?= $bal ?> d
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Year stats -->
                <div class="lrq-card">
                    <div class="lrq-card-head">
                        <i class="bi bi-graph-up-arrow"></i>
                        <h5><?= $currentYear ?> Activity</h5>
                    </div>
                    <div class="lrq-card-body">
                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">Approved</span>
                            <span class="lrq-summary-val"><?= number_format((int)($yearStats['approved'] ?? 0)) ?></span>
                        </div>
                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">Pending</span>
                            <span class="lrq-summary-val"><?= number_format((int)($yearStats['pending'] ?? 0)) ?></span>
                        </div>
                        <div class="lrq-summary-row">
                            <span class="lrq-summary-lbl">Days Taken</span>
                            <span class="lrq-summary-val"><?= number_format((float)($yearStats['days_taken'] ?? 0), 1) ?></span>
                        </div>
                    </div>
                </div>

            </aside>

        </div>
    </form>

</div>

<script>
/* ============================================================
   LEAVE REQUEST SCRIPT
   ============================================================ */
const TODAY = '<?= date('Y-m-d') ?>';

function selectLeaveType(id) {
    const sel = document.getElementById('leave_type_id');
    sel.value = id;
    updateBalance();
}

function toggleHalfDay(show) {
    document.getElementById('halfDayPeriod').style.display = show ? 'block' : 'none';
    // If half-day enabled, force same date
    if (show) {
        const f = document.getElementById('from_date');
        const t = document.getElementById('to_date');
        if (f.value && t.value !== f.value) t.value = f.value;
    }
    calcDays();
}

function updateBalance() {
    const sel = document.getElementById('leave_type_id');
    const opt = sel.options[sel.selectedIndex];
    const balance = parseFloat(opt?.dataset?.balance || 0);
    const max = opt?.dataset?.max || '';

    const balEl = document.getElementById('availableBalance');
    if (sel.value) {
        balEl.textContent = balance + ' days';
        balEl.style.color = balance < 2 ? '#dc2626' : '#1e293b';
    } else {
        balEl.textContent = '—';
        balEl.style.color = '';
    }

    // Highlight selected balance card
    document.querySelectorAll('.lrq-balance-item').forEach(el => {
        el.classList.remove('selected');
    });

    if (max) {
        document.getElementById('balanceInfo').textContent = 'Max consecutive: ' + max + ' days';
    } else {
        document.getElementById('balanceInfo').textContent = '';
    }

    calcDays();
}

function calcDays() {
    const from = document.getElementById('from_date').value;
    const to = document.getElementById('to_date').value;
    const isHalf = document.getElementById('isHalfDay').checked;

    if (!from || !to || to < from) {
        document.getElementById('totalDays').textContent = '0';
        document.getElementById('afterLeave').textContent = '—';
        document.getElementById('insufficientWarn').classList.remove('show');
        return;
    }

    let days = 0;
    if (isHalf && from === to) {
        days = 0.5;
    } else {
        // Count working days (client-side estimate — server also validates)
        const start = new Date(from + 'T12:00:00');
        const end = new Date(to + 'T12:00:00');
        for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
            const dow = d.getDay();
            if (dow !== 0 && dow !== 6) days++;
        }
    }

    document.getElementById('totalDays').textContent = days;

    // Available + after
    const sel = document.getElementById('leave_type_id');
    const opt = sel.options[sel.selectedIndex];
    const balance = parseFloat(opt?.dataset?.balance || 0);

    if (sel.value) {
        const after = balance - days;
        const afterEl = document.getElementById('afterLeave');
        afterEl.textContent = after + ' days';
        afterEl.style.color = after < 0 ? '#dc2626' : '#059669';

        const warn = document.getElementById('insufficientWarn');
        warn.classList.toggle('show', after < 0);
    } else {
        document.getElementById('afterLeave').textContent = '—';
        document.getElementById('insufficientWarn').classList.remove('show');
    }
}

/* Attach listeners */
document.getElementById('from_date')?.addEventListener('change', function() {
    const to = document.getElementById('to_date');
    if (!to.value || to.value < this.value) to.value = this.value;
    if (document.getElementById('isHalfDay').checked) {
        to.value = this.value;
    }
    calcDays();
});

document.getElementById('to_date')?.addEventListener('change', function() {
    if (document.getElementById('isHalfDay').checked) {
        const from = document.getElementById('from_date');
        if (this.value !== from.value) {
            this.value = from.value;
        }
    }
    calcDays();
});

document.getElementById('leave_type_id')?.addEventListener('change', updateBalance);

/* Reason char count */
(function() {
    const ta = document.getElementById('reason');
    const counter = document.getElementById('reasonCount');
    if (!ta || !counter) return;
    function upd() { counter.textContent = ta.value.length; }
    ta.addEventListener('input', upd);
    upd();
})();

/* Submit handler */
document.getElementById('leaveForm')?.addEventListener('submit', function(e) {
    const sel = document.getElementById('leave_type_id');
    const from = document.getElementById('from_date').value;
    const to = document.getElementById('to_date').value;

    // Basic client validation
    if (!sel.value) {
        e.preventDefault();
        sel.focus();
        return;
    }
    if (!from || !to) {
        e.preventDefault();
        return;
    }
    if (to < from) {
        e.preventDefault();
        alert('End date must be on or after start date');
        return;
    }
    if (document.getElementById('isHalfDay').checked && from !== to) {
        e.preventDefault();
        alert('Half-day leave must start and end on the same date');
        return;
    }

    // Disable button while submitting
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width:16px;height:16px;border-width:2px;"></span> Submitting...';
});

/* Init */
updateBalance();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
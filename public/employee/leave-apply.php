<?php
require_once __DIR__ . '/includes/header.php';

$errors = [];
$success = '';
$data = ['leave_type_id'=>'', 'from_date'=>date('Y-m-d'), 'to_date'=>date('Y-m-d'), 'reason'=>'', 'is_half_day'=>0];

// Get leave types with balance
$stmt = $pdo->prepare("
    SELECT lt.*, COALESCE(lb.balance, 0) AS balance
    FROM leave_types lt
    LEFT JOIN leave_balance lb ON lb.leave_type_id = lt.id AND lb.user_id = ? AND lb.year = ?
    WHERE lt.is_active = 1
    ORDER BY lt.id
");
$stmt->execute([$empUserId, date('Y')]);
$leaveTypes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    foreach (['leave_type_id','from_date','to_date','reason'] as $f) {
        $data[$f] = trim($_POST[$f] ?? '');
    }
    $data['is_half_day'] = isset($_POST['is_half_day']) ? 1 : 0;

    if (empty($data['leave_type_id'])) $errors['leave_type_id'] = 'Leave type required';
    if (empty($data['from_date'])) $errors['from_date'] = 'Start date required';
    if (empty($data['to_date'])) $errors['to_date'] = 'End date required';
    if (empty($data['reason']) || strlen($data['reason']) < 10) $errors['reason'] = 'Reason required (min 10 chars)';

    $totalDays = 0;
    if (empty($errors)) {
        $from = strtotime($data['from_date']);
        $to = strtotime($data['to_date']);

        if ($to < $from) {
            $errors['to_date'] = 'End date must be after start date';
        } elseif ($data['is_half_day'] && $from === $to) {
            $totalDays = 0.5;
        } else {
            for ($d = $from; $d <= $to; $d += 86400) {
                $w = (int)date('N', $d);
                if ($w < 6) $totalDays++;
            }
        }

        // Check balance
        if (empty($errors)) {
            $ltId = (int)$data['leave_type_id'];
            $stmt = $pdo->prepare("SELECT balance FROM leave_balance WHERE user_id = ? AND leave_type_id = ? AND year = ?");
            $stmt->execute([$empUserId, $ltId, date('Y')]);
            $balance = (float)$stmt->fetchColumn();
            if ($totalDays > $balance) {
                $errors['general'] = "Insufficient balance. Available: $balance days, Requested: $totalDays days";
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO leave_requests 
                (user_id, leave_type_id, from_date, to_date, total_days, is_half_day, reason)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $empUserId, (int)$data['leave_type_id'],
                $data['from_date'], $data['to_date'], $totalDays,
                $data['is_half_day'], $data['reason']
            ]);

            // Update pending
            $pdo->prepare("
                UPDATE leave_balance SET pending = pending + ? 
                WHERE user_id = ? AND leave_type_id = ? AND year = ?
            ")->execute([$totalDays, $empUserId, (int)$data['leave_type_id'], date('Y')]);

            $pdo->commit();
            $success = "Leave applied! Total: $totalDays day(s). Awaiting approval.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['general'] = 'Error: ' . $e->getMessage();
        }
    }
}
?>

<style>
.lap-header { margin-bottom: 24px; }
.lap-title { font-size: 26px; font-weight: 900; color: var(--emp-text-primary); margin: 0 0 6px; letter-spacing: -0.5px; }
.lap-sub { font-size: 14px; color: var(--emp-text-muted); margin: 0; }

.lap-alert {
    padding: 14px 18px; border-radius: 12px;
    display: flex; align-items: flex-start; gap: 10px;
    font-size: 13.5px; font-weight: 600; margin-bottom: 20px;
}
.lap-alert.success { background: #d1fae5; color: #065f46; }
.lap-alert.danger { background: #fee2e2; color: #991b1b; }
[data-theme="dark"] .lap-alert.success { background: rgba(16,185,129,0.15); color: #6ee7b7; }
[data-theme="dark"] .lap-alert.danger { background: rgba(239,68,68,0.15); color: #fca5a5; }

.lap-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: start; }

.lap-card {
    background: var(--emp-card-bg); border: 1px solid var(--emp-border);
    border-radius: 16px; padding: 28px;
}
.lap-card-title {
    font-size: 15px; font-weight: 800; color: var(--emp-text-primary);
    margin: 0 0 20px; display: flex; align-items: center; gap: 10px;
}
.lap-card-title i { color: var(--emp-accent); font-size: 18px; }

.form-label {
    font-size: 13px; font-weight: 700; color: var(--emp-text-secondary);
    margin-bottom: 6px; display: block;
}
.form-control, .form-select {
    width: 100%; padding: 12px 14px; border-radius: 10px;
    border: 1.5px solid var(--emp-border);
    background: var(--emp-bg-secondary);
    color: var(--emp-text-primary);
    font-family: inherit; font-size: 14px;
    transition: all 0.2s;
}
.form-control:focus, .form-select:focus {
    outline: none; border-color: var(--emp-accent);
    box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
}
.form-control.is-invalid, .form-select.is-invalid { border-color: #dc2626; }

.lap-leave-type {
    padding: 14px; border-radius: 12px; border: 1.5px solid var(--emp-border);
    background: var(--emp-bg-tertiary); cursor: pointer;
    transition: all 0.2s; margin-bottom: 10px;
    display: flex; align-items: center; gap: 12px;
}
.lap-leave-type:hover { border-color: var(--emp-accent); }
.lap-leave-type.selected {
    border-color: var(--emp-accent);
    background: rgba(37,99,235,0.08);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
}
.lap-leave-type input[type=radio] { display: none; }
.lap-type-icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; font-weight: 800; flex-shrink: 0;
    font-family: monospace;
}
.lap-type-info { flex: 1; }
.lap-type-name { font-size: 13.5px; font-weight: 700; color: var(--emp-text-primary); }
.lap-type-code { font-size: 11px; color: var(--emp-text-muted); font-family: monospace; margin-top: 2px; }
.lap-type-balance { font-size: 18px; font-weight: 900; color: var(--emp-accent); }
.lap-type-balance-label { font-size: 10px; color: var(--emp-text-muted); text-transform: uppercase; text-align: center; letter-spacing: 0.3px; font-weight: 700; }

.lap-summary {
    background: var(--emp-bg-tertiary); border-radius: 12px;
    padding: 18px; margin-bottom: 20px;
}
.lap-summary-row {
    display: flex; justify-content: space-between; padding: 8px 0;
    font-size: 13px; color: var(--emp-text-secondary);
    border-bottom: 1px solid var(--emp-border);
}
.lap-summary-row:last-child { border-bottom: none; font-weight: 800; font-size: 15px; color: var(--emp-text-primary); padding-top: 12px; margin-top: 6px; border-top: 2px solid var(--emp-border); }

.lap-submit-btn {
    display: flex; align-items: center; justify-content: center; gap: 10px;
    width: 100%; padding: 15px; border-radius: 12px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff; font-weight: 800; font-size: 14.5px;
    border: none; cursor: pointer; transition: all 0.2s;
    box-shadow: 0 8px 20px rgba(37,99,235,0.3);
}
.lap-submit-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(37,99,235,0.4); }

@media (max-width: 991px) {
    .lap-grid { grid-template-columns: 1fr; }
}
@media (max-width: 576px) {
    .lap-title { font-size: 20px; }
    .lap-card { padding: 20px; }
}
</style>

<div class="lap-header">
    <h1 class="lap-title">Apply for Leave</h1>
    <p class="lap-sub">Submit a new leave request for approval</p>
</div>

<?php if ($success): ?>
    <div class="lap-alert success">
        <i class="bi bi-check-circle-fill"></i>
        <div>
            <?= htmlspecialchars($success) ?>
            <div style="margin-top: 8px;">
                <a href="leaves.php" style="color: inherit; font-weight: 800; text-decoration: underline;">View My Leaves</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($errors['general'])): ?>
    <div class="lap-alert danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= htmlspecialchars($errors['general']) ?></div>
    </div>
<?php endif; ?>

<form method="POST" id="leaveForm">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

    <div class="lap-grid">
        <!-- LEFT: Form -->
        <div class="lap-card">
            <h3 class="lap-card-title"><i class="bi bi-calendar-plus"></i> Leave Details</h3>

            <div style="margin-bottom: 22px;">
                <label class="form-label">Leave Type *</label>
                <?php foreach ($leaveTypes as $lt): ?>
                    <label class="lap-leave-type <?= (string)$data['leave_type_id'] === (string)$lt['id'] ? 'selected' : '' ?>">
                        <input type="radio" name="leave_type_id" value="<?= $lt['id'] ?>" 
                               <?= (string)$data['leave_type_id'] === (string)$lt['id'] ? 'checked' : '' ?>
                               onchange="selectType(this)">
                        <div class="lap-type-icon" style="background: <?= htmlspecialchars($lt['color']) ?>20; color: <?= htmlspecialchars($lt['color']) ?>;">
                            <?= htmlspecialchars($lt['code']) ?>
                        </div>
                        <div class="lap-type-info">
                            <div class="lap-type-name"><?= htmlspecialchars($lt['name']) ?></div>
                            <div class="lap-type-code"><?= htmlspecialchars($lt['code']) ?></div>
                        </div>
                        <div>
                            <div class="lap-type-balance" style="color: <?= htmlspecialchars($lt['color']) ?>;">
                                <?= (float)$lt['balance'] ?>
                            </div>
                            <div class="lap-type-balance-label">Available</div>
                        </div>
                    </label>
                <?php endforeach; ?>
                <?php if (isset($errors['leave_type_id'])): ?>
                    <div style="color: #dc2626; font-size: 12px; margin-top: 4px;"><?= htmlspecialchars($errors['leave_type_id']) ?></div>
                <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <div>
                    <label class="form-label">From Date *</label>
                    <input type="date" name="from_date" id="fromDate" class="form-control <?= isset($errors['from_date']) ? 'is-invalid' : '' ?>" 
                           value="<?= htmlspecialchars($data['from_date']) ?>" min="<?= date('Y-m-d') ?>" required onchange="calcDays()">
                    <?php if (isset($errors['from_date'])): ?><div style="color: #dc2626; font-size: 12px; margin-top: 4px;"><?= htmlspecialchars($errors['from_date']) ?></div><?php endif; ?>
                </div>
                <div>
                    <label class="form-label">To Date *</label>
                    <input type="date" name="to_date" id="toDate" class="form-control <?= isset($errors['to_date']) ? 'is-invalid' : '' ?>" 
                           value="<?= htmlspecialchars($data['to_date']) ?>" min="<?= date('Y-m-d') ?>" required onchange="calcDays()">
                    <?php if (isset($errors['to_date'])): ?><div style="color: #dc2626; font-size: 12px; margin-top: 4px;"><?= htmlspecialchars($errors['to_date']) ?></div><?php endif; ?>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label class="form-label">
                    <input type="checkbox" name="is_half_day" value="1" <?= $data['is_half_day'] ? 'checked' : '' ?> onchange="calcDays()">
                    Half Day Leave (only for single day)
                </label>
            </div>

            <div style="margin-bottom: 20px;">
                <label class="form-label">Reason *</label>
                <textarea name="reason" class="form-control <?= isset($errors['reason']) ? 'is-invalid' : '' ?>" 
                          rows="4" placeholder="Describe the reason for your leave..." 
                          required maxlength="500"><?= htmlspecialchars($data['reason']) ?></textarea>
                <?php if (isset($errors['reason'])): ?><div style="color: #dc2626; font-size: 12px; margin-top: 4px;"><?= htmlspecialchars($errors['reason']) ?></div><?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Summary -->
        <div class="lap-card" style="position: sticky; top: 90px;">
            <h3 class="lap-card-title"><i class="bi bi-clipboard-check"></i> Summary</h3>

            <div class="lap-summary">
                <div class="lap-summary-row">
                    <span>From</span>
                    <span id="sumFrom"><?= date('d M Y', strtotime($data['from_date'])) ?></span>
                </div>
                <div class="lap-summary-row">
                    <span>To</span>
                    <span id="sumTo"><?= date('d M Y', strtotime($data['to_date'])) ?></span>
                </div>
                <div class="lap-summary-row">
                    <span>Total Days</span>
                    <span id="sumDays">0</span>
                </div>
                <div class="lap-summary-row">
                    <span>Available Balance</span>
                    <span id="sumBalance">0</span>
                </div>
            </div>

            <div style="background: #fef3c7; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: 12px; color: #78350f; line-height: 1.6;">
                <strong>ℹ️ Note:</strong> Weekends are excluded. Your request will be sent to your manager for approval.
            </div>

            <button type="submit" class="lap-submit-btn">
                <i class="bi bi-send-fill"></i> Submit Leave Request
            </button>

            <a href="leaves.php" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; margin-top: 10px; background: var(--emp-bg-tertiary); color: var(--emp-text-secondary); border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                Cancel
            </a>
        </div>
    </div>
</form>

<script>
const leaveBalances = <?= json_encode(array_column($leaveTypes, 'balance', 'id')) ?>;

function selectType(el) {
    document.querySelectorAll('.lap-leave-type').forEach(l => l.classList.remove('selected'));
    el.closest('.lap-leave-type').classList.add('selected');
    calcDays();
}

function calcDays() {
    const from = document.getElementById('fromDate').value;
    const to = document.getElementById('toDate').value;
    const isHalf = document.querySelector('input[name="is_half_day"]').checked;
    const selectedType = document.querySelector('input[name="leave_type_id"]:checked');

    document.getElementById('sumFrom').textContent = from ? new Date(from).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—';
    document.getElementById('sumTo').textContent = to ? new Date(to).toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) : '—';

    if (selectedType) {
        const bal = leaveBalances[selectedType.value] || 0;
        document.getElementById('sumBalance').textContent = bal + ' days';
    }

    if (!from || !to) { document.getElementById('sumDays').textContent = '0'; return; }

    if (isHalf && from === to) { document.getElementById('sumDays').textContent = '0.5'; return; }

    let days = 0;
    const start = new Date(from);
    const end = new Date(to);
    for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
        const w = d.getDay();
        if (w !== 0 && w !== 6) days++;
    }
    document.getElementById('sumDays').textContent = days;
}

// Initial calc
calcDays();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
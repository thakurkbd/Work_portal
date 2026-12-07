<?php
require_once __DIR__ . '/../config/database.php';

$cardNumber = trim($_GET['card'] ?? '');
$employee = null;
$valid = false;
$error = '';

if ($cardNumber) {
    try {
        $stmt = $pdo->prepare("
            SELECT u.full_name, u.employee_code, u.designation, u.email, u.mobile,
                   u.joining_date, u.avatar, d.name AS dept_name,
                   ic.card_number, ic.issue_date, ic.expiry_date, ic.is_active,
                   ic.blood_group
            FROM employee_id_cards ic
            JOIN users u ON ic.user_id = u.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE ic.card_number = ? AND u.is_active = 1
        ");
        $stmt->execute([$cardNumber]);
        $employee = $stmt->fetch();

        if ($employee) {
            $valid = true;
        } else {
            $error = 'Invalid card number. This card does not exist in our records.';
        }
    } catch (Exception $e) {
        $error = 'Verification system temporarily unavailable.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify ID Card — Work Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0f2444 0%, #2563EB 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.verify-card {
    background: #fff;
    border-radius: 24px;
    max-width: 520px;
    width: 100%;
    overflow: hidden;
    box-shadow: 0 30px 60px rgba(0,0,0,0.35);
    animation: fadeIn 0.5s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.verify-header {
    padding: 40px 30px 30px;
    text-align: center;
    color: #fff;
    position: relative;
    overflow: hidden;
}
.verify-header.valid { background: linear-gradient(135deg, #059669, #10b981); }
.verify-header.invalid { background: linear-gradient(135deg, #dc2626, #ef4444); }
.verify-header.pending { background: linear-gradient(135deg, #1B365D, #2563EB); }

.verify-icon {
    width: 90px;
    height: 90px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 44px;
}
.verify-header h1 {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 6px;
    color: #fff;
}
.verify-header p {
    font-size: 14px;
    opacity: 0.9;
    margin: 0;
}

.verify-body { padding: 32px 30px; }

.search-box {
    display: flex;
    gap: 8px;
    margin-bottom: 24px;
}
.search-box input {
    flex: 1;
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 14.5px;
    font-family: inherit;
    outline: none;
    transition: all 0.2s;
}
.search-box input:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
}
.search-box button {
    padding: 0 24px;
    background: linear-gradient(135deg, #1B365D, #2563EB);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
}
.search-box button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(37,99,235,0.4);
}

.employee-profile {
    text-align: center;
    padding: 24px;
    background: #f8fafc;
    border-radius: 16px;
    margin-bottom: 20px;
}
.employee-profile img {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #fff;
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    margin-bottom: 14px;
}
.employee-profile h2 {
    font-size: 22px;
    font-weight: 800;
    color: #1B365D;
    margin-bottom: 4px;
}
.employee-profile .designation {
    font-size: 14px;
    color: #64748b;
    margin-bottom: 16px;
}

.verify-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}
.verify-item {
    padding: 12px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.verify-item .label {
    font-size: 11px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    margin-bottom: 4px;
}
.verify-item .value {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
    word-break: break-word;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    background: #d1fae5;
    color: #059669;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 14px;
}

.footer-note {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #f1f5f9;
    text-align: center;
    font-size: 13px;
    color: #64748b;
}
</style>
</head>
<body>

<div class="verify-card">

    <div class="verify-header <?= $cardNumber ? ($valid ? 'valid' : 'invalid') : 'pending' ?>">
        <div class="verify-icon">
            <?php if (!$cardNumber): ?>
                <i class="bi bi-shield-check"></i>
            <?php elseif ($valid): ?>
                <i class="bi bi-check-circle-fill"></i>
            <?php else: ?>
                <i class="bi bi-x-circle-fill"></i>
            <?php endif; ?>
        </div>
        <h1>
            <?php if (!$cardNumber): ?>
                ID Card Verification
            <?php elseif ($valid): ?>
                ✓ Valid ID Card
            <?php else: ?>
                Invalid Card
            <?php endif; ?>
        </h1>
        <p>
            <?php if ($valid): ?>
                Verified on <?= date('d M Y, h:i A') ?>
            <?php elseif ($cardNumber && !$valid): ?>
                <?= htmlspecialchars($error) ?>
            <?php else: ?>
                Enter card number to verify
            <?php endif; ?>
        </p>
    </div>

    <div class="verify-body">

        <form method="GET" class="search-box">
            <input type="text" name="card" placeholder="Enter card number (WP-2026-0001)" 
                   value="<?= htmlspecialchars($cardNumber) ?>" autofocus>
            <button type="submit">Verify</button>
        </form>

        <?php if ($valid && $employee): 
            $photoUrl = function_exists('get_avatar_url') 
                ? get_avatar_url($employee['avatar'], $employee['full_name']) 
                : 'https://ui-avatars.com/api/?name=' . urlencode($employee['full_name']) . '&size=200';
        ?>
            <div class="employee-profile">
                <img src="<?= htmlspecialchars($photoUrl) ?>" alt="">
                <h2><?= htmlspecialchars($employee['full_name']) ?></h2>
                <div class="designation">
                    <?= htmlspecialchars($employee['designation'] ?? 'Employee') ?>
                    <?php if ($employee['dept_name']): ?>
                        • <?= htmlspecialchars($employee['dept_name']) ?>
                    <?php endif; ?>
                </div>
                <div class="status-badge">
                    <i class="bi bi-patch-check-fill"></i> Active Employee
                </div>
            </div>

            <div class="verify-details">
                <div class="verify-item">
                    <div class="label">Employee Code</div>
                    <div class="value"><?= htmlspecialchars($employee['employee_code'] ?? '—') ?></div>
                </div>
                <div class="verify-item">
                    <div class="label">Card Number</div>
                    <div class="value"><?= htmlspecialchars($employee['card_number']) ?></div>
                </div>
                <div class="verify-item">
                    <div class="label">Blood Group</div>
                    <div class="value"><?= htmlspecialchars($employee['blood_group'] ?? 'N/A') ?></div>
                </div>
                <div class="verify-item">
                    <div class="label">Joining Date</div>
                    <div class="value"><?= $employee['joining_date'] ? date('d M Y', strtotime($employee['joining_date'])) : '—' ?></div>
                </div>
                <div class="verify-item">
                    <div class="label">Valid From</div>
                    <div class="value"><?= $employee['issue_date'] ? date('d M Y', strtotime($employee['issue_date'])) : '—' ?></div>
                </div>
                <div class="verify-item">
                    <div class="label">Valid Till</div>
                    <div class="value"><?= $employee['expiry_date'] ? date('d M Y', strtotime($employee['expiry_date'])) : '—' ?></div>
                </div>
            </div>

            <div class="footer-note">
                <i class="bi bi-shield-check" style="color: #10b981;"></i>
                This card is verified and belongs to an active employee of Work Portal.
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>
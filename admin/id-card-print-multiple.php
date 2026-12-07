<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$userIds = $_POST['user_ids'] ?? [];
$userIds = array_map('intval', $userIds);
if (empty($userIds)) { die("No employees selected"); }

$placeholders = implode(',', array_fill(0, count($userIds), '?'));

$stmt = $pdo->prepare("
    SELECT u.*, d.name AS dept_name, ic.card_number, ic.issue_date, ic.expiry_date,
           ic.blood_group AS card_blood, ic.emergency_contact_name, ic.emergency_contact_phone,
           ic.emergency_contact_relation
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN employee_id_cards ic ON ic.user_id = u.id
    WHERE u.id IN ($placeholders)
    ORDER BY u.full_name
");
$stmt->execute($userIds);
$employees = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Print ID Cards</title>
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/id-card-print-multiple.css">
</head>
<body>

<div class="toolbar">
    <button onclick="window.print()">🖨️ Print All Cards</button>
</div>

<div class="cards-container">
    <?php foreach ($employees as $emp): 
        $cardNumber = $emp['card_number'] ?: 'WP-' . date('Y') . '-' . str_pad($emp['id'], 4, '0', STR_PAD_LEFT);
        $bloodGroup = $emp['card_blood'] ?: $emp['blood_group'] ?: 'N/A';
        $expiryDate = $emp['expiry_date'] ?: date('Y-m-d', strtotime('+2 years'));
        $photoUrl = get_avatar_url($emp['avatar'], $emp['full_name']);
        $verifyUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/verify.php?card=' . urlencode($cardNumber);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($verifyUrl) . '&margin=0';
    ?>
        <div class="card-pair">
            <!-- FRONT -->
            <div class="id-card card-front">
                <div class="card-header-row">
                    <div class="card-logo">
                        <div class="card-logo-icon">W</div>
                        <div class="card-logo-text">Work Portal<small>Employee ID</small></div>
                    </div>
                    <div class="card-type-label">IDENTITY</div>
                </div>
                <div class="card-body-row">
                    <div class="card-photo"><img src="<?= e($photoUrl) ?>"></div>
                    <div class="card-info">
                        <div class="card-name"><?= e($emp['full_name']) ?></div>
                        <div class="card-designation"><?= e($emp['designation'] ?? 'Employee') ?></div>
                        <div class="card-info-row"><span class="label">ID No.</span><span class="card-id-value"><?= e($cardNumber) ?></span></div>
                        <div class="card-info-row"><span class="label">Dept.</span><span class="value"><?= e($emp['dept_name'] ?? '—') ?></span></div>
                        <div class="card-info-row"><span class="label">Blood</span><span class="value"><?= e($bloodGroup) ?></span></div>
                    </div>
                </div>
                <div class="card-footer-row">
                    <div class="card-validity">Valid Till<strong><?= date('d M Y', strtotime($expiryDate)) ?></strong></div>
                    <div class="card-qr"><img src="<?= e($qrUrl) ?>"></div>
                </div>
            </div>

            <!-- BACK -->
            <div class="id-card card-back">
                <div class="card-header-row">
                    <div class="card-back-title">Employee Details</div>
                    <div style="font-size: 8px; opacity: 0.8;"><?= e($emp['employee_code'] ?? '') ?></div>
                </div>
                <div class="card-back-section">
                    <div class="card-back-section-title">Emergency Contact</div>
                    <div class="card-back-row"><span class="label">Name</span><span class="value"><?= e($emp['emergency_contact_name'] ?? '—') ?></span></div>
                    <div class="card-back-row"><span class="label">Phone</span><span class="value"><?= e($emp['emergency_contact_phone'] ?? '—') ?></span></div>
                </div>
                <div class="card-terms">
                    This card is the property of Work Portal. If found, please return to the nearest office. Non-transferable.
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) { redirect('id-cards.php'); }

// Get employee data
$stmt = $pdo->prepare("
    SELECT u.*, d.name AS dept_name, ic.card_number, ic.issue_date, ic.expiry_date,
           ic.blood_group AS card_blood, ic.emergency_contact_name, ic.emergency_contact_phone,
           ic.emergency_contact_relation
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN employee_id_cards ic ON ic.user_id = u.id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$emp = $stmt->fetch();
if (!$emp) { redirect('id-cards.php'); }

// Card data
$cardNumber = $emp['card_number'] ?: 'WP-' . date('Y') . '-' . str_pad($userId, 4, '0', STR_PAD_LEFT);
$bloodGroup = $emp['card_blood'] ?: $emp['blood_group'] ?: 'N/A';
$issueDate = $emp['issue_date'] ?: date('Y-m-d');
$expiryDate = $emp['expiry_date'] ?: date('Y-m-d', strtotime('+2 years'));
$photoUrl = get_avatar_url($emp['avatar'], $emp['full_name']);

// QR code data
$verifyUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/verify.php?card=' . urlencode($cardNumber);
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($verifyUrl) . '&margin=0';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ID Card — <?= e($emp['full_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/id-card-print.css">
</head>
<body>

<!-- Toolbar -->
<div class="toolbar">
    <button onclick="window.print()" class="btn-print">
        <i>🖨️</i> Print ID Card
    </button>
    <a href="id-cards.php" class="btn-back">← Back to List</a>
</div>

<!-- Cards -->
<div class="id-cards-wrap">

    <!-- FRONT -->
    <div class="id-card card-front">
        <div class="card-header-row">
            <div class="card-logo">
                <div class="card-logo-icon">W</div>
                <div class="card-logo-text">
                    Work Portal
                    <small>Employee ID</small>
                </div>
            </div>
            <div class="card-type-label">IDENTITY CARD</div>
        </div>

        <div class="card-body-row">
            <div class="card-photo">
                <img src="<?= e($photoUrl) ?>" alt="Photo">
            </div>
            <div class="card-info">
                <div class="card-name"><?= e($emp['full_name']) ?></div>
                <div class="card-designation"><?= e($emp['designation'] ?? 'Employee') ?></div>

                <div class="card-info-row">
                    <span class="label">ID No.</span>
                    <span class="card-id-value"><?= e($cardNumber) ?></span>
                </div>
                <div class="card-info-row">
                    <span class="label">Dept.</span>
                    <span class="value"><?= e($emp['dept_name'] ?? '—') ?></span>
                </div>
                <div class="card-info-row">
                    <span class="label">Blood</span>
                    <span class="value"><?= e($bloodGroup) ?></span>
                </div>
                <div class="card-info-row">
                    <span class="label">Joined</span>
                    <span class="value"><?= $emp['joining_date'] ? date('d M Y', strtotime($emp['joining_date'])) : '—' ?></span>
                </div>
            </div>
        </div>

        <div class="card-footer-row">
            <div class="card-validity">
                Valid Till
                <strong><?= date('d M Y', strtotime($expiryDate)) ?></strong>
            </div>
            <div class="card-qr">
                <img src="<?= e($qrUrl) ?>" alt="QR">
            </div>
        </div>
    </div>

    <!-- BACK -->
    <div class="id-card card-back">
        <div class="card-back-header">
            <div class="card-back-title">Employee Details</div>
            <div class="card-logo-text" style="text-align: right; opacity: 0.8;">
                <?= e($emp['employee_code'] ?? '') ?>
            </div>
        </div>

        <div class="card-back-body">
            <div class="card-back-section">
                <div class="card-back-section-title">Contact</div>
                <div class="card-back-row">
                    <span class="label">Mobile</span>
                    <span class="value"><?= e($emp['mobile'] ?? '—') ?></span>
                </div>
                <div class="card-back-row">
                    <span class="label">Email</span>
                    <span class="value" style="font-size: 7.5px;"><?= e($emp['email']) ?></span>
                </div>
            </div>

            <div class="card-back-section">
                <div class="card-back-section-title">Emergency Contact</div>
                <div class="card-back-row">
                    <span class="label">Name</span>
                    <span class="value"><?= e($emp['emergency_contact_name'] ?? '—') ?></span>
                </div>
                <div class="card-back-row">
                    <span class="label">Phone</span>
                    <span class="value"><?= e($emp['emergency_contact_phone'] ?? '—') ?></span>
                </div>
                <div class="card-back-row">
                    <span class="label">Relation</span>
                    <span class="value"><?= e($emp['emergency_contact_relation'] ?? '—') ?></span>
                </div>
            </div>

            <div class="card-terms">
                This card is the property of Work Portal. If found, please return to the nearest office or contact 
                our HR department. This card is non-transferable and must be surrendered upon leaving the organization.
            </div>

            <div class="card-signature">
                <div class="card-signature-line"></div>
                Authorized Signatory
            </div>
        </div>
    </div>

</div>

</body>
</html>
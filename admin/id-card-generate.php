<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.edit');

$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) { flash_error('Invalid employee'); redirect('id-cards.php'); }

// Get user
$stmt = $pdo->prepare("
    SELECT u.*, d.name AS dept_name 
    FROM users u 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.id = ? AND u.deleted_at IS NULL
");
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) { flash_error('Employee not found'); redirect('id-cards.php'); }

// Get existing card
$stmt = $pdo->prepare("SELECT * FROM employee_id_cards WHERE user_id = ?");
$stmt->execute([$userId]);
$card = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $data = [
        'blood_group' => trim($_POST['blood_group'] ?? ''),
        'emergency_contact_name' => trim($_POST['emergency_contact_name'] ?? ''),
        'emergency_contact_phone' => trim($_POST['emergency_contact_phone'] ?? ''),
        'emergency_contact_relation' => trim($_POST['emergency_contact_relation'] ?? ''),
        'issue_date' => $_POST['issue_date'] ?? date('Y-m-d'),
        'expiry_date' => $_POST['expiry_date'] ?? date('Y-m-d', strtotime('+2 years')),
        'notes' => trim($_POST['notes'] ?? ''),
    ];

    // Update user info (blood group etc)
    try {
        $pdo->prepare("
            UPDATE users SET 
                blood_group = ?,
                emergency_contact_name = ?,
                emergency_contact_phone = ?,
                emergency_contact_relation = ?
            WHERE id = ?
        ")->execute([
            $data['blood_group'] ?: null,
            $data['emergency_contact_name'] ?: null,
            $data['emergency_contact_phone'] ?: null,
            $data['emergency_contact_relation'] ?: null,
            $userId
        ]);

        // Generate card number
        $cardNumber = 'WP-' . date('Y') . '-' . str_pad($userId, 4, '0', STR_PAD_LEFT);

        if ($card) {
            // Update existing
            $pdo->prepare("
                UPDATE employee_id_cards SET
                    blood_group = ?, emergency_contact_name = ?, emergency_contact_phone = ?,
                    emergency_contact_relation = ?, issue_date = ?, expiry_date = ?,
                    notes = ?, is_active = 1
                WHERE user_id = ?
            ")->execute([
                $data['blood_group'] ?: null,
                $data['emergency_contact_name'] ?: null,
                $data['emergency_contact_phone'] ?: null,
                $data['emergency_contact_relation'] ?: null,
                $data['issue_date'], $data['expiry_date'],
                $data['notes'] ?: null, $userId
            ]);
            flash_success('ID Card updated successfully!');
        } else {
            // Insert new
            $pdo->prepare("
                INSERT INTO employee_id_cards 
                (user_id, card_number, blood_group, emergency_contact_name, emergency_contact_phone,
                 emergency_contact_relation, issue_date, expiry_date, is_active, issued_by, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
            ")->execute([
                $userId, $cardNumber,
                $data['blood_group'] ?: null,
                $data['emergency_contact_name'] ?: null,
                $data['emergency_contact_phone'] ?: null,
                $data['emergency_contact_relation'] ?: null,
                $data['issue_date'], $data['expiry_date'],
                $_SESSION['user_id'], $data['notes'] ?: null
            ]);
            flash_success("ID Card generated! Card #: $cardNumber");
        }

        if (function_exists('log_audit')) {
            log_audit($card ? 'update' : 'create', 'id_card', 'employee_id_card', $userId, null, $data, "Generated ID card");
        }

        redirect('id-card-print.php?user_id=' . $userId);

    } catch (Exception $e) {
        $errors['general'] = $e->getMessage();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1><?= $card ? 'Edit' : 'Generate' ?> ID Card</h1>
            <p><?= e($user['full_name']) ?> (<?= e($user['employee_code'] ?? '—') ?>)</p>
        </div>
        <a href="id-cards.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="bi bi-person-vcard"></i> Card Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">Select</option>
                                    <?php foreach (['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg): ?>
                                        <option value="<?= $bg ?>" <?= ($card['blood_group'] ?? $user['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Issue Date</label>
                                <input type="date" name="issue_date" class="form-control"
                                       value="<?= e($card['issue_date'] ?? date('Y-m-d')) ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Expiry Date</label>
                                <input type="date" name="expiry_date" class="form-control"
                                       value="<?= e($card['expiry_date'] ?? date('Y-m-d', strtotime('+2 years'))) ?>">
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="mb-3"><i class="bi bi-telephone-fill"></i> Emergency Contact</h6>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Contact Name</label>
                                <input type="text" name="emergency_contact_name" class="form-control"
                                       value="<?= e($card['emergency_contact_name'] ?? $user['emergency_contact_name'] ?? '') ?>"
                                       placeholder="e.g. Ramesh Kumar">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Contact Phone</label>
                                <input type="text" name="emergency_contact_phone" class="form-control"
                                       value="<?= e($card['emergency_contact_phone'] ?? $user['emergency_contact_phone'] ?? '') ?>"
                                       placeholder="+91 98765 43210">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Relation</label>
                                <input type="text" name="emergency_contact_relation" class="form-control"
                                       value="<?= e($card['emergency_contact_relation'] ?? $user['emergency_contact_relation'] ?? '') ?>"
                                       placeholder="e.g. Father, Spouse">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"><?= e($card['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="bi bi-info-circle"></i> Employee Info</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img src="<?= e(get_avatar_url($user['avatar'], $user['full_name'])) ?>" 
                                 class="rounded-circle" width="80" height="80">
                            <div class="mt-2">
                                <strong><?= e($user['full_name']) ?></strong><br>
                                <small class="text-muted"><?= e($user['designation'] ?? '—') ?></small>
                            </div>
                        </div>
                        <hr>
                        <div class="small">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Code:</span>
                                <strong><?= e($user['employee_code'] ?? '—') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Department:</span>
                                <strong><?= e($user['dept_name'] ?? '—') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Email:</span>
                                <small><?= e($user['email']) ?></small>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Mobile:</span>
                                <strong><?= e($user['mobile'] ?? '—') ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> 
                            <?= $card ? 'Update & Print' : 'Generate & Print' ?>
                        </button>
                        <a href="id-cards.php" class="btn btn-light w-100 mt-2">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
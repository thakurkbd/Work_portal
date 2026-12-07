<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.edit');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('offers.php'); }

$stmt = $pdo->prepare("SELECT * FROM offer_letters WHERE id = ?");
$stmt->execute([$id]);
$offer = $stmt->fetch();
if (!$offer) { flash_error('Offer not found'); redirect('offers.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    $data = $offer;
    $fields = ['candidate_name','candidate_email','candidate_mobile','candidate_address',
               'designation','department','joining_date','location','reporting_to',
               'ctc','gross_salary','probation_period','notice_period','additional_terms',
               'subject','body','valid_until','status'];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');
    $data['status'] = $_POST['status'] ?? 'draft';

    if (empty($data['candidate_name'])) $errors[] = 'Name required';

    if (empty($errors)) {
        try {
            $pdo->prepare("
                UPDATE offer_letters SET 
                    candidate_name = ?, candidate_email = ?, candidate_mobile = ?, candidate_address = ?,
                    designation = ?, department = ?, joining_date = ?, location = ?, reporting_to = ?,
                    ctc = ?, gross_salary = ?, probation_period = ?, notice_period = ?, additional_terms = ?,
                    subject = ?, body = ?, valid_until = ?, status = ?
                WHERE id = ?
            ")->execute([
                $data['candidate_name'], $data['candidate_email'], $data['candidate_mobile'] ?: null,
                $data['candidate_address'] ?: null, $data['designation'], $data['department'] ?: null,
                $data['joining_date'] ?: null, $data['location'] ?: null, $data['reporting_to'] ?: null,
                (float)$data['ctc'], (float)$data['gross_salary'],
                $data['probation_period'], $data['notice_period'], $data['additional_terms'] ?: null,
                $data['subject'], $data['body'], $data['valid_until'] ?: null, $data['status'], $id
            ]);

            flash_success('Offer updated');
            redirect("offer-view.php?id=$id");
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Edit Offer — <?= e($offer['offer_number']) ?></h1>
        </div>
        <a href="offer-view.php?id=<?= $id ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Candidate Details</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Name</label>
                                <input type="text" name="candidate_name" class="form-control" value="<?= e($offer['candidate_name']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label">Email</label>
                                <input type="email" name="candidate_email" class="form-control" value="<?= e($offer['candidate_email']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Mobile</label>
                                <input type="text" name="candidate_mobile" class="form-control" value="<?= e($offer['candidate_mobile']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Address</label>
                                <input type="text" name="candidate_address" class="form-control" value="<?= e($offer['candidate_address']) ?>"></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Position</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Designation</label>
                                <input type="text" name="designation" class="form-control" value="<?= e($offer['designation']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Department</label>
                                <input type="text" name="department" class="form-control" value="<?= e($offer['department']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Joining Date</label>
                                <input type="date" name="joining_date" class="form-control" value="<?= e($offer['joining_date']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" value="<?= e($offer['location']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Reporting To</label>
                                <input type="text" name="reporting_to" class="form-control" value="<?= e($offer['reporting_to']) ?>"></div>
                            <div class="col-md-6"><label class="form-label">Valid Until</label>
                                <input type="date" name="valid_until" class="form-control" value="<?= e($offer['valid_until']) ?>"></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Letter Body</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" class="form-control" value="<?= e($offer['subject']) ?>">
                        </div>
                        <div>
                            <label class="form-label">Body (HTML allowed)</label>
                            <textarea name="body" class="form-control" rows="15"><?= e($offer['body']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card" style="position: sticky; top: 80px;">
                    <div class="card-header"><h5 class="card-title mb-0">Status & Compensation</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['draft','sent','accepted','declined','expired'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $offer['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">CTC (₹)</label>
                            <input type="number" name="ctc" class="form-control" value="<?= e($offer['ctc']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gross Salary (₹)</label>
                            <input type="number" name="gross_salary" class="form-control" value="<?= e($offer['gross_salary']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Probation</label>
                            <input type="text" name="probation_period" class="form-control" value="<?= e($offer['probation_period']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notice Period</label>
                            <input type="text" name="notice_period" class="form-control" value="<?= e($offer['notice_period']) ?>">
                        </div>
                        <div>
                            <label class="form-label">Additional Terms</label>
                            <textarea name="additional_terms" class="form-control" rows="3"><?= e($offer['additional_terms']) ?></textarea>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                        <a href="offer-view.php?id=<?= $id ?>" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
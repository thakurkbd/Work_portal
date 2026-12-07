<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.create');

$templates = $pdo->query("SELECT * FROM offer_templates WHERE is_active = 1 ORDER BY is_default DESC, name")->fetchAll();

$errors = [];
$data = [
    'template_id' => $templates[0]['id'] ?? 0,
    'candidate_name' => '', 'candidate_email' => '', 'candidate_mobile' => '',
    'candidate_address' => '', 'designation' => '', 'department' => '',
    'joining_date' => date('Y-m-d', strtotime('+15 days')),
    'location' => '', 'reporting_to' => '',
    'ctc' => '', 'gross_salary' => '',
    'probation_period' => '3 months', 'notice_period' => '30 days',
    'additional_terms' => '',
    'valid_until' => date('Y-m-d', strtotime('+15 days')),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf')) { try { verify_csrf(); } catch (Exception $e) {} }

    foreach ($data as $k => $v) $data[$k] = trim($_POST[$k] ?? $v);

    if (empty($data['candidate_name'])) $errors[] = 'Candidate name is required';
    if (empty($data['candidate_email']) || !filter_var($data['candidate_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    if (empty($data['designation'])) $errors[] = 'Designation is required';

    if (empty($errors)) {
        try {
            // Generate offer number
            $lastNum = $pdo->query("SELECT offer_number FROM offer_letters ORDER BY id DESC LIMIT 1")->fetchColumn();
            $num = $lastNum ? (int)substr($lastNum, 4) + 1 : 1;
            $offerNumber = 'OFR-' . str_pad($num, 5, '0', STR_PAD_LEFT);

            // Get template and process
            $templateId = (int)$data['template_id'];
            $stmt = $pdo->prepare("SELECT * FROM offer_templates WHERE id = ?");
            $stmt->execute([$templateId]);
            $template = $stmt->fetch();

            $subject = $template['subject'] ?? 'Offer Letter';
            $body = $template['body'] ?? '';

            // Replace placeholders
            $replacements = [
                '{{candidate_name}}' => $data['candidate_name'],
                '{{designation}}' => $data['designation'],
                '{{department}}' => $data['department'] ?: 'N/A',
                '{{joining_date}}' => date('d M Y', strtotime($data['joining_date'])),
                '{{location}}' => $data['location'] ?: 'Mumbai',
                '{{reporting_to}}' => $data['reporting_to'] ?: 'Department Head',
                '{{ctc}}' => number_format((float)$data['ctc']),
                '{{gross_salary}}' => number_format((float)$data['gross_salary']),
                '{{probation_period}}' => $data['probation_period'],
                '{{notice_period}}' => $data['notice_period'],
                '{{company_name}}' => defined('SITE_NAME') ? SITE_NAME : 'Work Portal',
                '{{today}}' => date('d M Y'),
                '{{sender_name}}' => $_SESSION['user_name'] ?? 'HR Team',
                '{{sender_designation}}' => 'HR Department',
            ];

            foreach ($replacements as $k => $v) {
                $subject = str_replace($k, $v, $subject);
                $body = str_replace($k, $v, $body);
            }

            $stmt = $pdo->prepare("
                INSERT INTO offer_letters 
                (offer_number, template_id, candidate_name, candidate_email, candidate_mobile,
                 candidate_address, designation, department, joining_date, location, reporting_to,
                 ctc, gross_salary, probation_period, notice_period, additional_terms,
                 subject, body, status, valid_until, created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'draft',?,?)
            ");
            $stmt->execute([
                $offerNumber, $templateId,
                $data['candidate_name'], $data['candidate_email'], $data['candidate_mobile'] ?: null,
                $data['candidate_address'] ?: null,
                $data['designation'], $data['department'] ?: null, $data['joining_date'] ?: null,
                $data['location'] ?: null, $data['reporting_to'] ?: null,
                (float)$data['ctc'], (float)$data['gross_salary'],
                $data['probation_period'], $data['notice_period'],
                $data['additional_terms'] ?: null,
                $subject, $body,
                $data['valid_until'] ?: null,
                $_SESSION['user_id']
            ]);

            $newId = $pdo->lastInsertId();

            if (function_exists('log_audit')) {
                log_audit('create', 'offer_letter', 'offer_letter', $newId, null, $data, "Created offer letter: $offerNumber");
            }

            flash_success("Offer letter $offerNumber created!");
            redirect("offer-view.php?id=$newId");

        } catch (Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h1>Create Offer Letter</h1>
            <p>Generate a new offer letter for a candidate</p>
        </div>
        <a href="offers.php" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST">
        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

        <div class="row g-3">
            <div class="col-lg-8">

                <!-- Candidate -->
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-person"></i> Candidate Details</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Candidate Name *</label>
                                <input type="text" name="candidate_name" class="form-control" required
                                       value="<?= e($data['candidate_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email *</label>
                                <input type="email" name="candidate_email" class="form-control" required
                                       value="<?= e($data['candidate_email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="candidate_mobile" class="form-control"
                                       value="<?= e($data['candidate_mobile']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Address</label>
                                <input type="text" name="candidate_address" class="form-control"
                                       value="<?= e($data['candidate_address']) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Position -->
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-briefcase-fill"></i> Position Details</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Designation *</label>
                                <input type="text" name="designation" class="form-control" required
                                       value="<?= e($data['designation']) ?>"
                                       placeholder="e.g. Senior PHP Developer">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <input type="text" name="department" class="form-control"
                                       value="<?= e($data['department']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Joining Date</label>
                                <input type="date" name="joining_date" class="form-control"
                                       value="<?= e($data['joining_date']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Work Location</label>
                                <input type="text" name="location" class="form-control"
                                       value="<?= e($data['location']) ?>"
                                       placeholder="e.g. Mumbai">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reporting To</label>
                                <input type="text" name="reporting_to" class="form-control"
                                       value="<?= e($data['reporting_to']) ?>"
                                       placeholder="e.g. Mr. Satvir Singh">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Valid Until</label>
                                <input type="date" name="valid_until" class="form-control"
                                       value="<?= e($data['valid_until']) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compensation -->
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-cash-stack"></i> Compensation</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Annual CTC (₹)</label>
                                <input type="number" name="ctc" class="form-control" step="1000" min="0"
                                       value="<?= e($data['ctc']) ?>" placeholder="e.g. 800000">
                                <small class="text-muted">LPA: ₹<?= $data['ctc'] ? number_format((float)$data['ctc']/100000, 2) : '0' ?> Lakhs</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Monthly Gross (₹)</label>
                                <input type="number" name="gross_salary" class="form-control" step="100" min="0"
                                       value="<?= e($data['gross_salary']) ?>" placeholder="e.g. 66000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Probation Period</label>
                                <input type="text" name="probation_period" class="form-control"
                                       value="<?= e($data['probation_period']) ?>" placeholder="e.g. 3 months">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Notice Period</label>
                                <input type="text" name="notice_period" class="form-control"
                                       value="<?= e($data['notice_period']) ?>" placeholder="e.g. 30 days">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Additional Terms (optional)</label>
                                <textarea name="additional_terms" class="form-control" rows="3"
                                          placeholder="Any special terms or conditions..."><?= e($data['additional_terms']) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Panel -->
            <div class="col-lg-4">
                <div class="card" style="position: sticky; top: 80px;">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-file-earmark-text"></i> Template</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Choose Template</label>
                            <select name="template_id" class="form-select">
                                <?php foreach ($templates as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= $data['template_id'] == $t['id'] ? 'selected' : '' ?>>
                                        <?= e($t['name']) ?> <?= $t['is_default'] ? '(Default)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="background: #f0f4ff; border-left: 4px solid #2563EB; border-radius: 8px; padding: 14px; margin-top: 16px;">
                            <div style="font-size: 12px; font-weight: 700; color: #1e40af; margin-bottom: 8px;">
                                📋 Placeholders auto-filled:
                            </div>
                            <div style="font-size: 11.5px; color: #1e40af; line-height: 1.8; font-family: monospace;">
                                {{candidate_name}}<br>
                                {{designation}}<br>
                                {{joining_date}}<br>
                                {{ctc}}<br>
                                {{company_name}}
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Generate Offer
                        </button>
                        <a href="offers.php" class="btn btn-light w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
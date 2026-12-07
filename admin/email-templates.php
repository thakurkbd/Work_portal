<?php
/**
 * Email Templates Manager
 * List + Create + Edit + Preview + Test Send
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../helpers/email_template.php';
require_login();
require_permission('settings.manage');

$pdo = $GLOBALS['pdo'] ?? $pdo;

// Ensure table
ensure_email_templates_table($pdo);

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// ============================================================
// HANDLE: Save
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_template') {
    verify_csrf();
    $id = (int)$_POST['id'];
    $data = [
        'name'        => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'subject'     => trim($_POST['subject'] ?? ''),
        'body_html'   => (string)($_POST['body_html'] ?? ''),
        'body_text'   => (string)($_POST['body_text'] ?? ''),
        'is_active'   => !empty($_POST['is_active']) ? 1 : 0,
    ];

    if ($data['name'] === '' || $data['subject'] === '' || $data['body_html'] === '') {
        flash_error('Name, subject and HTML body are required');
        redirect('email-templates.php?action=edit&id=' . $id);
    }

    if (save_email_template($pdo, $id, $data)) {
        flash_success('✅ Template saved');
    } else {
        flash_error('Save failed');
    }
    redirect('email-templates.php?action=edit&id=' . $id);
}

// ============================================================
// HANDLE: Create
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_template') {
    verify_csrf();
    $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['template_key'] ?? '')));
    if (!$key) { flash_error('Template key required'); redirect('email-templates.php'); }

    try {
        $emptyHtml = '<h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;">Hello {{user_name}},</h1>
<p style="margin:0;font-size:15px;color:#475569;line-height:1.6;">Your new email body goes here.</p>';

        create_email_template($pdo, [
            'template_key' => $key,
            'name'         => trim($_POST['name'] ?? ucfirst($key)),
            'description'  => '',
            'subject'      => trim($_POST['subject'] ?? 'Notification from {{site_name}}'),
            'body_html'    => $emptyHtml,
            'body_text'    => 'Hello {{user_name}},',
        ]);
        flash_success('✅ Template created');
        redirect('email-templates.php');
    } catch (Exception $e) {
        flash_error('Create failed: ' . $e->getMessage());
        redirect('email-templates.php');
    }
}

// ============================================================
// HANDLE: Delete
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_template') {
    verify_csrf();
    $id = (int)$_POST['id'];
    if (delete_email_template($pdo, $id)) flash_success('Deleted');
    else flash_error('Cannot delete system template');
    redirect('email-templates.php');
}

// ============================================================
// HANDLE: Test send
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'test_send') {
    verify_csrf();
    $id = (int)$_POST['id'];
    $to = trim($_POST['test_email'] ?? '');

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        flash_error('Invalid test email');
        redirect('email-templates.php?action=edit&id=' . $id);
    }

    $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
    $stmt->execute([$id]);
    $tpl = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tpl) { flash_error('Template not found'); redirect('email-templates.php'); }

    // sample vars
    $sample = [
        'user_name'        => 'John Doe',
        'otp'              => '123456',
        'expiry_minutes'   => '10',
        'login_time'       => date('d M Y, h:i A'),
        'reset_url'        => 'https://example.com/reset?token=abc123',
        'candidate_name'   => 'Jane Smith',
        'job_title'        => 'Senior Software Engineer',
        'offer_url'        => 'https://example.com/offer/abc',
        'start_date'       => date('d M Y', strtotime('+15 days')),
        'reporting_manager'=> 'Alex Johnson',
    ];

    $all = array_merge(get_email_global_vars(), $sample);
    $subject = render_email_string($tpl['subject'], $all);
    $html    = render_email_string($tpl['body_html'], $all);
    $text    = render_email_string($tpl['body_text'] ?: strip_tags($html), $all);

    // send
    $autoload = __DIR__ . '/../vendor/autoload.php';
    $ok = false;
    if (file_exists($autoload)) {
        require_once $autoload;
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = SMTP_PORT;
                $mail->CharSet    = 'UTF-8';
                $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
                $mail->addAddress($to);
                $mail->isHTML(true);
                $mail->Subject = '[TEST] ' . $subject;
                $mail->Body    = $html;
                $mail->AltBody = $text;
                $mail->send();
                $ok = true;
            } catch (Exception $e) {
                flash_error('Send failed: ' . $mail->ErrorInfo);
            }
        }
    }

    if ($ok) flash_success("✅ Test email sent to $to");
    else if (!isset($_SESSION['_flash']['error'])) flash_error('Send failed (check SMTP config)');

    redirect('email-templates.php?action=edit&id=' . $id);
}

// ============================================================
// FETCH
// ============================================================
$templates = get_all_email_templates($pdo);
$globalVars = get_email_global_vars();

$editing = null;
if ($action === 'edit' && $editId) {
    $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch(PDO::FETCH_ASSOC);
}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/email-templates.css">

<div class="et-page">

    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?php if ($action === 'edit' && $editing): ?>

        <!-- ================= EDITOR ================= -->
        <div class="et-hero">
            <div class="et-hero-inner">
                <div>
                    <h1>✏️ Edit Template</h1>
                    <p><?= e($editing['name']) ?> • <code style="color:#fde68a;"><?= e($editing['template_key']) ?></code></p>
                </div>
                <div class="et-hero-actions">
                    <a href="email-templates.php" class="et-btn">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>

        <form method="POST" id="etForm">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="save_template">
            <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">

            <div class="et-editor">

                <!-- LEFT: Form -->
                <div class="et-card" style="padding:22px;">

                    <div class="et-form-group">
                        <label>Template Name</label>
                        <input type="text" name="name" value="<?= e($editing['name']) ?>" required>
                    </div>

                    <div class="et-form-group">
                        <label>Subject Line</label>
                        <input type="text" name="subject" value="<?= e($editing['subject']) ?>" required
                               oninput="updatePreview()">
                    </div>

                    <div class="et-vars">
                        <h5><i class="bi bi-code-slash"></i> Global Variables (click to insert)</h5>
                        <div>
                            <?php foreach ($globalVars as $k => $v): ?>
                                <span class="et-var-chip global" onclick="insertVar('{{<?= $k ?>}}', event)"
                                      title="<?= e($v) ?>">{{<?= $k ?>}}</span>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        $tplVars = json_decode($editing['variables'] ?? '[]', true) ?: [];
                        if ($tplVars):
                        ?>
                            <h5 style="margin-top:12px;"><i class="bi bi-braces"></i> Template Variables</h5>
                            <div>
                                <?php foreach ($tplVars as $v): ?>
                                    <span class="et-var-chip" onclick="insertVar('{{<?= e($v) ?>}}', event)">{{<?= e($v) ?>}}</span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="et-form-group">
                        <label>HTML Body</label>
                        <textarea name="body_html" class="code" id="bodyHtml"
                                  oninput="updatePreview()" required><?= e($editing['body_html']) ?></textarea>
                    </div>

                    <div class="et-form-group">
                        <label>Plain Text Body (fallback)</label>
                        <textarea name="body_text" style="min-height:120px;"><?= e($editing['body_text']) ?></textarea>
                    </div>

                    <div class="et-form-group" style="display:flex;align-items:center;gap:10px;">
                        <label style="margin:0;cursor:pointer;display:flex;align-items:center;gap:10px;">
                            <input type="checkbox" name="is_active" value="1"
                                   <?= $editing['is_active'] ? 'checked' : '' ?>
                                   style="width:18px;height:18px;cursor:pointer;">
                            <span style="text-transform:none;letter-spacing:0;">Template Active</span>
                        </label>
                    </div>

                </div>

                <!-- RIGHT: Preview + Test -->
                <div>
                    <div class="et-preview">
                        <div class="et-preview-head">
                            <h5><i class="bi bi-eye"></i> Live Preview</h5>
                            <button type="button" class="et-mini-btn" onclick="openFullPreview()">
                                <i class="bi bi-arrows-fullscreen"></i> Full
                            </button>
                        </div>
                        <div class="et-preview-subject" id="subjectPreview">
                            <?= e($editing['subject']) ?>
                        </div>
                        <div class="et-preview-body">
                            <iframe id="previewFrame" style="width:100%;height:560px;border:0;background:#f1f5f9;"></iframe>
                        </div>
                    </div>

                    <div class="et-card" style="padding:16px;margin-top:14px;">
                        <h5 style="margin:0 0 10px;font-size:12px;font-weight:800;color:#64748b;text-transform:uppercase;">
                            <i class="bi bi-send-check"></i> Send Test Email
                        </h5>
                        <div style="display:flex;gap:8px;">
                            <input type="email" id="testEmail" placeholder="you@example.com"
                                   style="flex:1;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:13px;outline:none;">
                            <button type="button" class="et-mini-btn primary" onclick="sendTest()">
                                <i class="bi bi-send"></i> Send
                            </button>
                        </div>
                        <p style="margin:8px 0 0;font-size:11px;color:#94a3b8;">
                            Sample data will be used for {{variables}}
                        </p>
                    </div>
                </div>

            </div>

            <div class="et-save-bar">
                <span style="font-size:12.5px;font-weight:800;color:#92400e;background:#fef3c7;padding:6px 14px;border-radius:20px;">
                    <i class="bi bi-exclamation-circle-fill"></i> Save to apply
                </span>
                <button type="submit" class="et-mini-btn primary" style="padding:11px 22px;font-size:13.5px;">
                    <i class="bi bi-check-lg"></i> Save Template
                </button>
            </div>
        </form>

        <!-- Test form (hidden) -->
        <form method="POST" id="testForm" style="display:none;">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="test_send">
            <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
            <input type="hidden" name="test_email" id="testEmailHidden">
        </form>

    <?php else: ?>

        <!-- ================= LIST ================= -->
        <div class="et-hero">
            <div class="et-hero-inner">
                <div>
                    <h1>📧 Email Templates</h1>
                    <p>Manage all system email templates — edit subject, body and design</p>
                </div>
                <div class="et-hero-actions">
                    <button type="button" class="et-btn primary" onclick="showCreateModal()">
                        <i class="bi bi-plus-lg"></i> New Template
                    </button>
                </div>
            </div>
        </div>

        <?php if (empty($templates)): ?>
            <div class="et-card" style="padding:60px;text-align:center;">
                <i class="bi bi-mailbox" style="font-size:48px;color:#cbd5e1;"></i>
                <h4 style="margin:14px 0 6px;color:#475569;">No templates yet</h4>
                <p style="color:#94a3b8;">Click "New Template" to get started</p>
            </div>
        <?php else: ?>
            <div class="et-grid">
                <?php foreach ($templates as $t): ?>
                    <div class="et-tpl <?= !$t['is_active'] ? 'is-inactive' : '' ?>">
                        <div class="et-tpl-top">
                            <div>
                                <h3 class="et-tpl-name"><?= e($t['name']) ?></h3>
                                <span class="et-tpl-key"><?= e($t['template_key']) ?></span>
                            </div>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;">
                                <?php if ($t['is_system']): ?>
                                    <span class="et-badge system">System</span>
                                <?php endif; ?>
                                <span class="et-badge <?= $t['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $t['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </div>
                        </div>

                        <?php if (!empty($t['description'])): ?>
                            <p class="et-tpl-desc"><?= e($t['description']) ?></p>
                        <?php endif; ?>

                        <div class="et-tpl-subject">
                            <i class="bi bi-envelope"></i> <?= e($t['subject']) ?>
                        </div>

                        <div class="et-tpl-actions">
                            <a href="email-templates.php?action=edit&id=<?= (int)$t['id'] ?>" class="et-mini-btn primary">
                                <i class="bi bi-pencil-fill"></i> Edit
                            </a>
                            <?php if (!$t['is_system']): ?>
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Delete this template?');">
                                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_template">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="et-mini-btn danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Create Modal -->
        <div id="createModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9500;align-items:center;justify-content:center;padding:20px;">
            <form method="POST" style="background:#fff;border-radius:18px;padding:28px;width:100%;max-width:480px;">
                <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="create_template">
                <h3 style="margin:0 0 6px;font-size:18px;font-weight:900;color:#1e293b;">Create Template</h3>
                <p style="margin:0 0 20px;font-size:13px;color:#64748b;">A starter HTML body will be pre-filled.</p>

                <div class="et-form-group">
                    <label>Template Key <small style="text-transform:none;color:#94a3b8;">(lowercase, no spaces)</small></label>
                    <input type="text" name="template_key" required pattern="[a-z0-9_]+"
                           placeholder="e.g. invoice_ready" oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '_')">
                </div>
                <div class="et-form-group">
                    <label>Name</label>
                    <input type="text" name="name" required placeholder="e.g. Invoice Ready">
                </div>
                <div class="et-form-group">
                    <label>Default Subject</label>
                    <input type="text" name="subject" required value="Notification from {{site_name}}">
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="et-mini-btn" onclick="hideCreateModal()">Cancel</button>
                    <button type="submit" class="et-mini-btn primary"><i class="bi bi-plus-lg"></i> Create</button>
                </div>
            </form>
        </div>

    <?php endif; ?>

</div>

<script>
/* ============================================================
   EDITOR LOGIC
   ============================================================ */
<?php if ($action === 'edit' && $editing): ?>

const SAMPLE_VARS = {
    user_name: 'John Doe',
    otp: '123456',
    expiry_minutes: '10',
    login_time: '<?= date('d M Y, h:i A') ?>',
    reset_url: 'https://example.com/reset?token=abc123',
    candidate_name: 'Jane Smith',
    job_title: 'Senior Software Engineer',
    offer_url: 'https://example.com/offer/abc',
    start_date: '<?= date('d M Y', strtotime('+15 days')) ?>',
    reporting_manager: 'Alex Johnson',
    site_name: '<?= e(defined("SITE_NAME") ? SITE_NAME : "Work Portal") ?>',
    site_url: '<?= e(defined("BASE_URL") ? BASE_URL : "https://example.com") ?>',
    site_email: '<?= e(defined("SMTP_USER") ? SMTP_USER : "no-reply@example.com") ?>',
    current_year: '<?= date('Y') ?>',
    logo_url: '',
    primary_color: '#2563EB',
    support_email: '<?= e(defined("SMTP_USER") ? SMTP_USER : "support@example.com") ?>',
};

function render(tpl) {
    return tpl.replace(/\{\{\s*([a-zA-Z0-9_\.]+)\s*\}\}/g, (_, k) => SAMPLE_VARS[k] ?? '{{' + k + '}}');
}

function updatePreview() {
    const subject = document.querySelector('input[name=subject]').value;
    const html = document.getElementById('bodyHtml').value;

    document.getElementById('subjectPreview').textContent = render(subject);
    document.getElementById('previewFrame').srcdoc = render(html);
}

function insertVar(v, event) {
    event.preventDefault();
    const ta = document.getElementById('bodyHtml');
    const start = ta.selectionStart;
    const end = ta.selectionEnd;
    ta.value = ta.value.slice(0, start) + v + ta.value.slice(end);
    ta.selectionStart = ta.selectionEnd = start + v.length;
    ta.focus();
    updatePreview();
}

function openFullPreview() {
    const html = render(document.getElementById('bodyHtml').value);
    const w = window.open('', '_blank');
    w.document.write(html);
    w.document.close();
}

function sendTest() {
    const email = document.getElementById('testEmail').value.trim();
    if (!email) { alert('Enter an email'); return; }
    document.getElementById('testEmailHidden').value = email;
    document.getElementById('testForm').submit();
}

// Init preview on load
document.addEventListener('DOMContentLoaded', updatePreview);

<?php else: ?>

function showCreateModal() {
    document.getElementById('createModal').style.display = 'flex';
}
function hideCreateModal() {
    document.getElementById('createModal').style.display = 'none';
}

<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
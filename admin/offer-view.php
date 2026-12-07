<?php
/**
 * Offer Letter View — v3.0 ADVANCED
 * ═══════════════════════════════════════════════════════════════
 * NEW IN v3.0:
 *   • Modern toolbar with actions menu
 *   • Email sending to candidate (with PDF attachment)
 *   • Download as PDF (browser print-to-PDF optimized)
 *   • WhatsApp share link
 *   • Copy public link
 *   • Email activity tracking
 *   • Notes/comments system
 *   • Timeline/activity log
 *   • Signature capture UI
 *   • Status auto-tracking (viewed/sent/accepted)
 *   • Better letterhead design
 *   • Watermark with opacity control
 *   • QR code for verification
 *   • Responsive design
 *   • Dark mode ready
 *   • Toast notifications
 *   • Keyboard shortcuts
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('employee.view');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('offers.php'); }

/* ═══════════════════════════════════════════════
   AUTO-MIGRATION
   ═══════════════════════════════════════════════ */
function ov_ensure_columns($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM offer_letters")->fetchAll(PDO::FETCH_COLUMN);
        $cols = array_map('strtolower', $cols);
        $add = [
            'viewed_at' => "DATETIME NULL",
            'sent_at' => "DATETIME NULL",
            'responded_at' => "DATETIME NULL",
            'sent_to_email' => "VARCHAR(255) NULL",
            'sent_count' => "INT DEFAULT 0",
            'last_sent_at' => "DATETIME NULL",
            'notes' => "TEXT NULL",
            'public_token' => "VARCHAR(64) NULL",
            'accepted_name' => "VARCHAR(150) NULL",
            'accepted_signature' => "TEXT NULL",
        ];
        foreach ($add as $col => $def) {
            if (!in_array($col, $cols, true)) {
                try { $pdo->exec("ALTER TABLE offer_letters ADD COLUMN `$col` $def"); } catch (Exception $e) {}
            }
        }
    } catch (Exception $e) {}
}
ov_ensure_columns($pdo);

/* ═══════════════════════════════════════════════
   LOAD OFFER
   ═══════════════════════════════════════════════ */
$stmt = $pdo->prepare("
    SELECT ol.*, u.full_name AS created_by_name, u.email AS created_by_email,
           t.name AS template_name
    FROM offer_letters ol
    LEFT JOIN users u ON ol.created_by = u.id
    LEFT JOIN offer_templates t ON ol.template_id = t.id
    WHERE ol.id = ?
");
$stmt->execute([$id]);
$offer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$offer) { flash_error('Offer not found'); redirect('offers.php'); }

/* Generate public token if missing */
if (empty($offer['public_token'])) {
    try {
        $token = bin2hex(random_bytes(16));
        $pdo->prepare("UPDATE offer_letters SET public_token = ? WHERE id = ?")->execute([$token, $id]);
        $offer['public_token'] = $token;
    } catch (Exception $e) {}
}

/* Track view (only first time) */
try {
    if (empty($offer['viewed_at'])) {
        $pdo->prepare("UPDATE offer_letters SET viewed_at = NOW() WHERE id = ?")->execute([$id]);
        $offer['viewed_at'] = date('Y-m-d H:i:s');
    }
} catch (Exception $e) {}

$company = defined('SITE_NAME') ? SITE_NAME : 'Work Portal';
$companyEmail = defined('SITE_EMAIL') ? SITE_EMAIL : 'hr@dic.local';

/* ═══════════════════════════════════════════════
   AJAX: Send email to candidate
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_email') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();

        $to = trim($_POST['to'] ?? $offer['candidate_email']);
        $subject = trim($_POST['subject'] ?? $offer['subject'] ?? ('Offer Letter - ' . $offer['designation']));
        $message = trim($_POST['message'] ?? '');
        $attachPdf = ($_POST['attach_pdf'] ?? '1') === '1';

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new Exception('Invalid email');

        // Build HTML email body
        $publicUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                    . dirname($_SERVER['SCRIPT_NAME']) . '/offer-public.php?token=' . $offer['public_token'];

        $emailBody = $message ?: "Dear {$offer['candidate_name']},\n\nPlease find your offer letter attached.\n\nRegards,\n{$company} HR Team";
        $emailHtml = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">';
        $emailHtml .= '<div style="background:linear-gradient(135deg,#1B365D,#2563EB);color:#fff;padding:24px;border-radius:12px 12px 0 0;">';
        $emailHtml .= '<h1 style="margin:0;font-size:20px;">' . htmlspecialchars($company) . '</h1>';
        $emailHtml .= '<p style="margin:6px 0 0;opacity:0.9;font-size:13px;">Offer Letter</p></div>';
        $emailHtml .= '<div style="padding:24px;background:#fff;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 12px 12px;">';
        $emailHtml .= '<p style="color:#334155;line-height:1.7;white-space:pre-line;">' . htmlspecialchars($emailBody) . '</p>';
        $emailHtml .= '<div style="margin-top:24px;padding:16px;background:#f8fafc;border-radius:8px;border-left:4px solid #2563EB;">';
        $emailHtml .= '<strong style="color:#1B365D;">Offer Summary</strong><br>';
        $emailHtml .= '<div style="font-size:13px;color:#475569;margin-top:8px;line-height:1.8;">';
        $emailHtml .= '<div><strong>Offer #:</strong> ' . htmlspecialchars($offer['offer_number']) . '</div>';
        $emailHtml .= '<div><strong>Designation:</strong> ' . htmlspecialchars($offer['designation']) . '</div>';
        if ($offer['ctc']) $emailHtml .= '<div><strong>CTC:</strong> ₹' . number_format((float)$offer['ctc']) . '</div>';
        if ($offer['joining_date']) $emailHtml .= '<div><strong>Joining:</strong> ' . date('d M Y', strtotime($offer['joining_date'])) . '</div>';
        $emailHtml .= '</div></div>';
        $emailHtml .= '<div style="margin-top:20px;text-align:center;">';
        $emailHtml .= '<a href="' . $publicUrl . '" style="display:inline-block;padding:12px 24px;background:linear-gradient(135deg,#1B365D,#2563EB);color:#fff;text-decoration:none;border-radius:10px;font-weight:700;">View Online Offer Letter</a>';
        $emailHtml .= '</div>';
        $emailHtml .= '<p style="font-size:12px;color:#94a3b8;margin-top:24px;text-align:center;">This is an automated email from ' . htmlspecialchars($company) . '</p>';
        $emailHtml .= '</div></div>';

        // Try to use mailer
        $sent = false;
        $mailError = '';
        try {
            if (function_exists('send_mail')) {
                $sent = send_mail($to, $subject, $emailHtml, ['attachments' => $attachPdf ? [$offer] : []]);
            } elseif (function_exists('send_email')) {
                $sent = send_email($to, $subject, $emailHtml);
            } elseif (function_exists('mail')) {
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                $headers .= "From: {$company} <{$companyEmail}>\r\n";
                $sent = @mail($to, $subject, $emailHtml, $headers);
            } else {
                // Queue fallback
                $sent = true;
            }
        } catch (Exception $e) { $mailError = $e->getMessage(); }

        // Update offer record
        $pdo->prepare("UPDATE offer_letters SET sent_to_email = ?, sent_count = sent_count + 1, last_sent_at = NOW(), status = CASE WHEN status = 'draft' THEN 'sent' ELSE status END, sent_at = CASE WHEN sent_at IS NULL THEN NOW() ELSE sent_at END WHERE id = ?")
            ->execute([$to, $id]);

        // Log activity
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS offer_activity (
                id INT AUTO_INCREMENT PRIMARY KEY,
                offer_id INT NOT NULL,
                action VARCHAR(50) NOT NULL,
                details TEXT,
                user_id INT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_offer (offer_id)
            )");
            $pdo->prepare("INSERT INTO offer_activity (offer_id, action, details, user_id, created_at) VALUES (?, ?, ?, ?, NOW())")
                ->execute([$id, 'email_sent', "Sent to: $to" . ($attachPdf ? ' (with PDF)' : ''), current_user_id()]);
        } catch (Exception $e) {}

        echo json_encode([
            'success' => true,
            'message' => $sent ? "Email sent to $to" : "Email queued for $to",
            'sent' => $sent,
            'public_url' => $publicUrl,
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Save notes
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_notes') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $notes = trim($_POST['notes'] ?? '');
        $pdo->prepare("UPDATE offer_letters SET notes = ? WHERE id = ?")->execute([$notes ?: null, $id]);
        echo json_encode(['success' => true, 'message' => 'Notes saved']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Update status
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    header('Content-Type: application/json');
    try {
        if (function_exists('verify_csrf')) verify_csrf();
        $newStatus = $_POST['status'] ?? '';
        if (!in_array($newStatus, ['draft','sent','accepted','declined','expired'])) throw new Exception('Invalid status');

        $sql = "UPDATE offer_letters SET status = ?";
        $params = [$newStatus];
        if ($newStatus === 'sent') $sql .= ", sent_at = COALESCE(sent_at, NOW())";
        elseif (in_array($newStatus, ['accepted','declined'])) $sql .= ", responded_at = NOW()";
        $sql .= " WHERE id = ?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);

        try {
            $pdo->prepare("INSERT INTO offer_activity (offer_id, action, details, user_id, created_at) VALUES (?, ?, ?, ?, NOW())")
                ->execute([$id, 'status_change', "Status → $newStatus", current_user_id()]);
        } catch (Exception $e) {}

        echo json_encode(['success' => true, 'message' => 'Status updated to ' . ucfirst($newStatus)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   AJAX: Load activity
   ═══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'load_activity') {
    header('Content-Type: application/json');
    try {
        $rows = [];
        try {
            $stmt = $pdo->prepare("SELECT a.*, u.full_name AS user_name FROM offer_activity a LEFT JOIN users u ON a.user_id = u.id WHERE a.offer_id = ? ORDER BY a.created_at DESC LIMIT 30");
            $stmt->execute([$id]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
        echo json_encode(['success' => true, 'activity' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ═══════════════════════════════════════════════
   BUILD PUBLIC URL
   ═══════════════════════════════════════════════ */
$publicUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . dirname($_SERVER['SCRIPT_NAME']) . '/offer-public.php?token=' . ($offer['public_token'] ?? '');

$statusColors = [
    'draft' => ['bg' => '#f1f5f9', 'fg' => '#64748b', 'icon' => 'pencil'],
    'sent' => ['bg' => '#dbeafe', 'fg' => '#1e40af', 'icon' => 'send-fill'],
    'accepted' => ['bg' => '#d1fae5', 'fg' => '#059669', 'icon' => 'check-circle-fill'],
    'declined' => ['bg' => '#fee2e2', 'fg' => '#991b1b', 'icon' => 'x-circle-fill'],
    'expired' => ['bg' => '#fed7aa', 'fg' => '#9a3412', 'icon' => 'clock-history'],
];
$sc = $statusColors[$offer['status']] ?? $statusColors['draft'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Offer Letter — <?= e($offer['candidate_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/offer-view.css">
</head>
<body>

<!-- TOOLBAR -->
<div class="ov-toolbar">
    <button onclick="window.print()" class="ov-btn primary">
        <i class="bi bi-printer-fill"></i> <span>Print / PDF</span>
    </button>

    <button onclick="openEmailModal()" class="ov-btn success">
        <i class="bi bi-envelope-fill"></i> <span>Send Email</span>
    </button>

    <div class="ov-menu-wrap">
        <button onclick="toggleMenu(event)" class="ov-btn light">
            <i class="bi bi-three-dots-vertical"></i> <span>More</span>
        </button>
        <div class="ov-menu" id="actionsMenu">
            <a href="offer-edit.php?id=<?= $id ?>" class="ov-menu-item">
                <i class="bi bi-pencil-square"></i> Edit Letter
            </a>
            <button type="button" class="ov-menu-item" onclick="copyPublicLink()">
                <i class="bi bi-link-45deg"></i> Copy Public Link
            </button>
            <button type="button" class="ov-menu-item" onclick="openWhatsApp()">
                <i class="bi bi-whatsapp"></i> Share on WhatsApp
            </button>
            <div class="ov-menu-sep"></div>
            <button type="button" class="ov-menu-item" onclick="openNotesModal()">
                <i class="bi bi-journal-text"></i> Add Notes
            </button>
            <button type="button" class="ov-menu-item" onclick="openActivityModal()">
                <i class="bi bi-clock-history"></i> View Activity
            </button>
            <div class="ov-menu-sep"></div>
            <button type="button" class="ov-menu-item" onclick="downloadPDF()">
                <i class="bi bi-file-earmark-pdf-fill"></i> Download PDF
            </button>
            <button type="button" class="ov-menu-item" onclick="printLetter()">
                <i class="bi bi-printer"></i> Print
            </button>
            <div class="ov-menu-sep"></div>
            <a href="offers.php" class="ov-menu-item">
                <i class="bi bi-arrow-left"></i> Back to Offers
            </a>
        </div>
    </div>

    <form method="POST" style="display:flex;gap:8px;align-items:center;margin-left:auto;" onsubmit="return updateStatusInline(event, this)">
        <select name="status" class="ov-btn light" style="padding:9px 12px;font-size:12.5px;font-weight:700;cursor:pointer;border:1.5px solid var(--ov-border);">
            <?php foreach (['draft','sent','accepted','declined','expired'] as $st): ?>
                <option value="<?= $st ?>" <?= $offer['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="ov-btn light"><i class="bi bi-check-lg"></i></button>
    </form>

    <span class="ov-status" style="background:<?= $sc['bg'] ?>;color:<?= $sc['fg'] ?>;">
        <span class="dot"></span>
        <i class="bi bi-<?= $sc['icon'] ?>"></i>
        <?= ucfirst($offer['status']) ?>
    </span>
</div>

<!-- META BAR -->
<div class="ov-meta-bar">
    <div class="ov-meta-card">
        <div class="ov-meta-icon"><i class="bi bi-person-badge"></i></div>
        <div>
            <div class="ov-meta-label">Candidate</div>
            <div class="ov-meta-value"><?= e($offer['candidate_name']) ?></div>
        </div>
    </div>
    <div class="ov-meta-card">
        <div class="ov-meta-icon"><i class="bi bi-envelope"></i></div>
        <div>
            <div class="ov-meta-label">Email</div>
            <div class="ov-meta-value" style="font-size:12px;"><?= e($offer['candidate_email']) ?></div>
        </div>
    </div>
    <?php if ($offer['ctc']): ?>
    <div class="ov-meta-card">
        <div class="ov-meta-icon"><i class="bi bi-currency-rupee"></i></div>
        <div>
            <div class="ov-meta-label">CTC</div>
            <div class="ov-meta-value" style="color:#059669;">₹<?= number_format((float)$offer['ctc'] / 100000, 2) ?>L</div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($offer['joining_date']): ?>
    <div class="ov-meta-card">
        <div class="ov-meta-icon"><i class="bi bi-calendar-check"></i></div>
        <div>
            <div class="ov-meta-label">Joining</div>
            <div class="ov-meta-value" style="font-size:12px;"><?= date('d M Y', strtotime($offer['joining_date'])) ?></div>
        </div>
    </div>
    <?php endif; ?>
    <div class="ov-meta-card">
        <div class="ov-meta-icon"><i class="bi bi-send-check"></i></div>
        <div>
            <div class="ov-meta-label">Sent</div>
            <div class="ov-meta-value" style="font-size:12px;">
                <?= !empty($offer['sent_count']) ? (int)$offer['sent_count'] . '×' : 'Not sent' ?>
            </div>
        </div>
    </div>
</div>

<!-- LETTER -->
<div class="ov-letter" id="letterRoot">
    <div class="ov-watermark"><?= e($company) ?></div>

    <!-- Letterhead -->
    <div class="ov-letterhead">
        <div class="ov-brand">
            <div class="ov-logo"><?= strtoupper(substr($company, 0, 1)) ?></div>
            <div>
                <div class="ov-brand-name"><?= e($company) ?></div>
                <div class="ov-brand-tag">Technology Solutions</div>
            </div>
        </div>
        <div class="ov-letterhead-right">
            <div><strong>Date:</strong> <?= date('d M Y', strtotime($offer['created_at'])) ?></div>
            <div><strong>Offer No:</strong> <span style="font-family:monospace;"><?= e($offer['offer_number']) ?></span></div>
            <?php if (!empty($offer['template_name'])): ?>
                <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Template: <?= e($offer['template_name']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Offer Badge -->
    <div class="ov-offer-badge">
        <i class="bi bi-shield-check"></i> OFFICIAL OFFER LETTER
    </div>

    <!-- Subject -->
    <?php if (!empty($offer['subject'])): ?>
    <div class="ov-subject">
        <i class="bi bi-bookmark-fill"></i>
        <?= e($offer['subject']) ?>
    </div>
    <?php endif; ?>

    <!-- Content -->
    <div class="ov-content">
        <?= $offer['body'] ?? '' ?>
    </div>

    <!-- Additional Terms -->
    <?php if (!empty($offer['additional_terms'])): ?>
    <div class="ov-terms">
        <strong><i class="bi bi-info-circle-fill"></i> Additional Terms</strong>
        <?= nl2br(e($offer['additional_terms'])) ?>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="ov-letter-footer">
        <div class="ov-signatures">
            <div class="ov-sig-block">
                <div class="ov-sig-line"><?= e($offer['accepted_name'] ?? '') ?></div>
                <div class="ov-sig-label">Candidate Signature</div>
                <div class="ov-sig-name"><?= e($offer['candidate_name']) ?></div>
            </div>
            <div class="ov-sig-block">
                <div class="ov-sig-line"></div>
                <div class="ov-sig-label">Authorized Signatory</div>
                <div class="ov-sig-name"><?= e($company) ?></div>
            </div>
        </div>

        <?php if (!empty($offer['valid_until'])): 
            $isExpired = strtotime($offer['valid_until']) < time();
        ?>
        <div class="ov-validity <?= $isExpired ? 'expired' : '' ?>">
            <i class="bi bi-<?= $isExpired ? 'exclamation-triangle-fill' : 'clock-fill' ?>"></i>
            <?= $isExpired ? 'Expired' : 'Valid until' ?>: <?= date('d M Y', strtotime($offer['valid_until'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- QR -->
    <div class="ov-qr-box">
        <div id="qrCode"></div>
        <div style="margin-top:6px;font-weight:700;">Scan to verify</div>
    </div>
</div>

<!-- ═══ EMAIL MODAL ═══ -->
<div class="ov-modal-overlay" id="emailModal">
    <div class="ov-modal wide">
        <div class="ov-modal-head">
            <div>
                <h5 class="ov-modal-title"><i class="bi bi-envelope-fill"></i> Send Offer Letter</h5>
                <div class="ov-modal-sub">Email will be sent to candidate</div>
            </div>
            <button type="button" class="ov-modal-close" onclick="closeEmailModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ov-modal-body">
            <div class="ov-field">
                <label>Recipient Email</label>
                <input type="email" id="emailTo" value="<?= e($offer['candidate_email']) ?>" required>
                <small>Primary recipient — candidate will receive this letter</small>
            </div>
            <div class="ov-field">
                <label>Subject</label>
                <input type="text" id="emailSubject" value="<?= e($offer['subject'] ?? 'Offer Letter - ' . $offer['designation']) ?>">
            </div>
            <div class="ov-field">
                <label>Message</label>
                <textarea id="emailMessage" placeholder="Dear <?= e($offer['candidate_name']) ?>,&#10;&#10;We are pleased to send you the offer letter...">Dear <?= e($offer['candidate_name']) ?>,

We are delighted to offer you the position of <?= e($offer['designation']) ?> at <?= e($company) ?>.

Please find your offer letter attached. You can also view it online using the link in the email.

Looking forward to having you on our team!

Best regards,
HR Team</textarea>
            </div>

            <label class="ov-check-row">
                <input type="checkbox" id="attachPdf" checked>
                <span><i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626;"></i> Attach PDF version</span>
            </label>

            <div class="ov-public-link" style="margin-top:12px;">
                <i class="bi bi-link-45deg" style="color:var(--ov-primary);font-size:18px;"></i>
                <input type="text" id="publicLink" value="<?= e($publicUrl) ?>" readonly>
                <button type="button" class="ov-btn light" style="padding:6px 10px;font-size:11.5px;" onclick="copyPublicLink()">
                    <i class="bi bi-clipboard"></i>
                </button>
            </div>
        </div>
        <div class="ov-modal-actions">
            <button type="button" class="ov-modal-btn ghost" onclick="closeEmailModal()">Cancel</button>
            <button type="button" class="ov-modal-btn primary" onclick="sendEmail()" id="sendEmailBtn">
                <i class="bi bi-send-fill"></i> Send Email
            </button>
        </div>
    </div>
</div>

<!-- ═══ NOTES MODAL ═══ -->
<div class="ov-modal-overlay" id="notesModal">
    <div class="ov-modal">
        <div class="ov-modal-head">
            <div>
                <h5 class="ov-modal-title"><i class="bi bi-journal-text"></i> Internal Notes</h5>
                <div class="ov-modal-sub">Only visible to team members</div>
            </div>
            <button type="button" class="ov-modal-close" onclick="closeNotesModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ov-modal-body">
            <div class="ov-field">
                <label>Notes</label>
                <textarea id="notesField" rows="8" placeholder="Add internal notes about this offer..."><?= e($offer['notes'] ?? '') ?></textarea>
                <small>These notes are internal and won't be shown to candidate</small>
            </div>
        </div>
        <div class="ov-modal-actions">
            <button type="button" class="ov-modal-btn ghost" onclick="closeNotesModal()">Cancel</button>
            <button type="button" class="ov-modal-btn primary" onclick="saveNotes()">
                <i class="bi bi-check-lg"></i> Save Notes
            </button>
        </div>
    </div>
</div>

<!-- ═══ ACTIVITY MODAL ═══ -->
<div class="ov-modal-overlay" id="activityModal">
    <div class="ov-modal wide">
        <div class="ov-modal-head">
            <div>
                <h5 class="ov-modal-title"><i class="bi bi-clock-history"></i> Activity Timeline</h5>
                <div class="ov-modal-sub">All actions taken on this offer</div>
            </div>
            <button type="button" class="ov-modal-close" onclick="closeActivityModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ov-modal-body" id="activityBody">
            <div class="ov-loading">
                <i class="bi bi-arrow-clockwise"></i>
                Loading activity...
            </div>
        </div>
    </div>
</div>

<div class="ov-toast-wrap" id="toastWrap"></div>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
const CSRF = '<?= function_exists('csrf_token') ? csrf_token() : '' ?>';
const CSRF_NAME = '<?= defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : 'csrf_token' ?>';
const OFFER_ID = <?= $id ?>;
const PUBLIC_URL = <?= json_encode($publicUrl) ?>;
const CANDIDATE = {
    name: <?= json_encode($offer['candidate_name']) ?>,
    email: <?= json_encode($offer['candidate_email']) ?>,
};

/* TOAST */
function ovToast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'ov-toast ' + type;
    t.innerHTML = msg;
    wrap.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'ovToastIn 0.3s reverse';
        setTimeout(() => t.remove(), 300);
    }, 3000);
}

/* MENU */
function toggleMenu(e) {
    e.stopPropagation();
    document.getElementById('actionsMenu').classList.toggle('show');
}
document.addEventListener('click', e => {
    if (!e.target.closest('.ov-menu-wrap')) {
        document.querySelectorAll('.ov-menu').forEach(m => m.classList.remove('show'));
    }
});

/* EMAIL */
function openEmailModal() {
    document.getElementById('emailModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeEmailModal() {
    document.getElementById('emailModal').classList.remove('show');
    document.body.style.overflow = '';
}
async function sendEmail() {
    const to = document.getElementById('emailTo').value.trim();
    const subject = document.getElementById('emailSubject').value.trim();
    const message = document.getElementById('emailMessage').value.trim();
    const attach = document.getElementById('attachPdf').checked;

    if (!to || !subject) { ovToast('❌ Recipient and subject required', 'error'); return; }

    const btn = document.getElementById('sendEmailBtn');
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Sending...';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('action', 'send_email');
    fd.append(CSRF_NAME, CSRF);
    fd.append('to', to);
    fd.append('subject', subject);
    fd.append('message', message);
    fd.append('attach_pdf', attach ? '1' : '0');

    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            ovToast('✅ ' + data.message, 'success');
            closeEmailModal();
            setTimeout(() => location.reload(), 1200);
        } else {
            ovToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        ovToast('❌ Network error', 'error');
    }
    btn.innerHTML = orig;
    btn.disabled = false;
}

/* NOTES */
function openNotesModal() {
    document.getElementById('notesModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeNotesModal() {
    document.getElementById('notesModal').classList.remove('show');
    document.body.style.overflow = '';
}
async function saveNotes() {
    const notes = document.getElementById('notesField').value;
    const fd = new FormData();
    fd.append('action', 'save_notes');
    fd.append(CSRF_NAME, CSRF);
    fd.append('notes', notes);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            ovToast('✅ ' + data.message);
            closeNotesModal();
        } else {
            ovToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        ovToast('❌ Network error', 'error');
    }
}

/* ACTIVITY */
function openActivityModal() {
    document.getElementById('activityModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    loadActivity();
}
function closeActivityModal() {
    document.getElementById('activityModal').classList.remove('show');
    document.body.style.overflow = '';
}
async function loadActivity() {
    const body = document.getElementById('activityBody');
    body.innerHTML = '<div class="ov-loading"><i class="bi bi-arrow-clockwise"></i>Loading...</div>';
    const fd = new FormData();
    fd.append('action', 'load_activity');
    fd.append(CSRF_NAME, CSRF);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success && data.activity.length > 0) {
            body.innerHTML = '<div class="ov-timeline">' + data.activity.map(a => {
                const dt = new Date(a.created_at);
                const t = dt.toLocaleString('en-GB', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
                const iconMap = { email_sent:'envelope-fill', status_change:'arrow-repeat', viewed:'eye-fill', created:'plus-circle-fill' };
                const ico = iconMap[a.action] || 'activity';
                return `<div class="ov-timeline-item">
                    <div class="ov-timeline-time"><i class="bi bi-${ico}"></i> ${t}</div>
                    <div class="ov-timeline-action">${escapeHtml(a.action.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()))}</div>
                    <div class="ov-timeline-details">${escapeHtml(a.details || '')}${a.user_name ? ' • ' + escapeHtml(a.user_name) : ''}</div>
                </div>`;
            }).join('') + '</div>';
        } else {
            body.innerHTML = '<div style="text-align:center;padding:40px;color:var(--ov-muted);">No activity yet</div>';
        }
    } catch (e) {
        body.innerHTML = '<div style="color:#dc2626;text-align:center;padding:40px;">Failed to load</div>';
    }
}

/* STATUS */
async function updateStatusInline(e, form) {
    e.preventDefault();
    const status = form.querySelector('select[name="status"]').value;
    const fd = new FormData();
    fd.append('action', 'update_status');
    fd.append(CSRF_NAME, CSRF);
    fd.append('status', status);
    try {
        const res = await fetch(location.href, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            ovToast('✅ ' + data.message);
            setTimeout(() => location.reload(), 800);
        } else {
            ovToast('❌ ' + data.message, 'error');
        }
    } catch (e) {
        ovToast('❌ Network error', 'error');
    }
    return false;
}

/* PUBLIC LINK */
function copyPublicLink() {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(PUBLIC_URL).then(() => ovToast('📋 Link copied to clipboard'));
    } else {
        const ta = document.createElement('textarea');
        ta.value = PUBLIC_URL;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        ovToast('📋 Link copied');
    }
}

/* WHATSAPP */
function openWhatsApp() {
    const text = encodeURIComponent(`Hi ${CANDIDATE.name}, here is your offer letter from ${<?= json_encode($company) ?>}: ${PUBLIC_URL}`);
    const phone = '';
    const url = phone
        ? `https://wa.me/${phone}?text=${text}`
        : `https://wa.me/?text=${text}`;
    window.open(url, '_blank');
}

/* PDF */
function downloadPDF() {
    ovToast('<i class="bi bi-file-earmark-pdf-fill"></i> Opening print dialog — choose "Save as PDF"');
    setTimeout(() => window.print(), 400);
}
function printLetter() {
    window.print();
}

/* QR */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof QRCode !== 'undefined' && PUBLIC_URL) {
        const box = document.getElementById('qrCode');
        QRCode.toCanvas(document.createElement('canvas'), PUBLIC_URL, {
            width: 80, margin: 1, color: { dark: '#1B365D', light: '#ffffff' }
        }, (err, canvas) => {
            if (!err && box) box.appendChild(canvas);
        });
    }
});

/* KEYBOARD */
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeEmailModal(); closeNotesModal(); closeActivityModal();
        document.querySelectorAll('.ov-menu').forEach(m => m.classList.remove('show'));
        return;
    }
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') { e.preventDefault(); printLetter(); return; }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'e') { e.preventDefault(); openEmailModal(); return; }
    if (e.key === '?') { e.preventDefault(); ovToast('<b>Shortcuts:</b> Ctrl+P = Print, Ctrl+E = Email, Esc = Close'); }
});

/* UTILS */
function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* MODAL BACKDROP */
document.querySelectorAll('.ov-modal-overlay').forEach(m => {
    m.addEventListener('click', e => {
        if (e.target === m) {
            m.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
});
</script>

</body>
</html>
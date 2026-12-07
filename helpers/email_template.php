<?php
/**
 * Email Template System
 * - DB-driven templates with {{variables}}
 * - Default templates auto-seeded
 * - PHPMailer wrapper
 */

require_once __DIR__ . '/../config/database.php';

// ============================================================
// AUTO-SETUP: email_templates table
// ============================================================
if (!function_exists('email_templates_table_exists')) {
    function email_templates_table_exists($pdo) {
        try { $pdo->query("SELECT 1 FROM email_templates LIMIT 1"); return true; }
        catch (Exception $e) { return false; }
    }
}

if (!function_exists('ensure_email_templates_table')) {
    function ensure_email_templates_table($pdo) {
        if (email_templates_table_exists($pdo)) return;

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `email_templates` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `template_key` VARCHAR(60) NOT NULL UNIQUE,
                `name` VARCHAR(120) NOT NULL,
                `description` VARCHAR(255) DEFAULT '',
                `subject` VARCHAR(255) NOT NULL,
                `body_html` LONGTEXT NOT NULL,
                `body_text` TEXT,
                `variables` TEXT,
                `is_active` TINYINT(1) DEFAULT 1,
                `is_system` TINYINT(1) DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed defaults
        foreach (get_default_email_templates() as $tpl) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO email_templates
                (template_key, name, description, subject, body_html, body_text, variables, is_system)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([
                $tpl['key'], $tpl['name'], $tpl['description'],
                $tpl['subject'], $tpl['html'], $tpl['text'],
                json_encode($tpl['vars'] ?? [])
            ]);
        }
    }
}

// ============================================================
// GLOBAL VARIABLES (always available in every template)
// ============================================================
if (!function_exists('get_email_global_vars')) {
    function get_email_global_vars() {
        return [
            'site_name'     => defined('SITE_NAME') ? SITE_NAME : 'Work Portal',
            'site_url'      => defined('BASE_URL')  ? BASE_URL  : '',
            'site_email'    => defined('SMTP_USER') ? SMTP_USER : '',
            'current_year'  => date('Y'),
            'logo_url'      => (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/assets/images/logo.png',
            'primary_color' => '#2563EB',
            'support_email' => defined('SMTP_USER') ? SMTP_USER : 'support@example.com',
        ];
    }
}

// ============================================================
// FETCH
// ============================================================
if (!function_exists('get_email_template')) {
    function get_email_template($pdo, $key) {
        ensure_email_templates_table($pdo);
        try {
            $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE template_key = ? LIMIT 1");
            $stmt->execute([$key]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) { return null; }
    }
}

if (!function_exists('get_all_email_templates')) {
    function get_all_email_templates($pdo) {
        ensure_email_templates_table($pdo);
        try {
            return $pdo->query("SELECT * FROM email_templates ORDER BY is_system DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) { return []; }
    }
}

// ============================================================
// RENDER: {{variable}} substitution
// ============================================================
if (!function_exists('render_email_string')) {
    function render_email_string($str, array $vars) {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_\.]+)\s*\}\}/', function($m) use ($vars) {
            $key = $m[1];
            return isset($vars[$key]) ? (string)$vars[$key] : '';
        }, (string)$str);
    }
}

if (!function_exists('render_email_template')) {
    /**
     * @return array ['subject' => ..., 'html' => ..., 'text' => ...] | null
     */
    function render_email_template($pdo, $key, array $vars = []) {
        $tpl = get_email_template($pdo, $key);
        if (!$tpl || !$tpl['is_active']) return null;

        $allVars = array_merge(get_email_global_vars(), $vars);

        return [
            'subject' => render_email_string($tpl['subject'], $allVars),
            'html'    => render_email_string($tpl['body_html'], $allVars),
            'text'    => render_email_string($tpl['body_text'] ?: strip_tags($tpl['body_html']), $allVars),
        ];
    }
}

// ============================================================
// SAVE
// ============================================================
if (!function_exists('save_email_template')) {
    function save_email_template($pdo, $id, array $data) {
        $stmt = $pdo->prepare("
            UPDATE email_templates
            SET name = ?, description = ?, subject = ?, body_html = ?, body_text = ?, is_active = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['subject'],
            $data['body_html'],
            $data['body_text'] ?? '',
            !empty($data['is_active']) ? 1 : 0,
            (int)$id,
        ]);
    }
}

if (!function_exists('create_email_template')) {
    function create_email_template($pdo, array $data) {
        $stmt = $pdo->prepare("
            INSERT INTO email_templates
            (template_key, name, description, subject, body_html, body_text, variables, is_system)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        return $stmt->execute([
            $data['template_key'],
            $data['name'],
            $data['description'] ?? '',
            $data['subject'],
            $data['body_html'],
            $data['body_text'] ?? '',
            json_encode($data['variables'] ?? []),
        ]);
    }
}

if (!function_exists('delete_email_template')) {
    function delete_email_template($pdo, $id) {
        // system templates cannot be deleted
        $stmt = $pdo->prepare("DELETE FROM email_templates WHERE id = ? AND is_system = 0");
        return $stmt->execute([(int)$id]);
    }
}

// ============================================================
// SEND
// ============================================================
if (!function_exists('send_templated_email')) {
    /**
     * @param string|array $to  Single email or ['email' => ..., 'name' => ...]
     * @return bool
     */
    function send_templated_email($pdo, $to, $templateKey, array $vars = [], $attachments = []) {
        $rendered = render_email_template($pdo, $templateKey, $vars);
        if (!$rendered) {
            error_log("Email template missing or inactive: $templateKey");
            return false;
        }

        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($autoload)) { error_log("PHPMailer autoload missing"); return false; }
        require_once $autoload;

        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("PHPMailer class missing"); return false;
        }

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
            $mail->SMTPDebug  = 0;

            $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
            if (is_array($to)) {
                $mail->addAddress($to['email'], $to['name'] ?? '');
            } else {
                $mail->addAddress($to);
            }

            foreach ($attachments as $att) {
                if (is_array($att) && !empty($att['path'])) {
                    $mail->addAttachment($att['path'], $att['name'] ?? '');
                }
            }

            $mail->isHTML(true);
            $mail->Subject = $rendered['subject'];
            $mail->Body    = $rendered['html'];
            $mail->AltBody = $rendered['text'];

            $mail->send();

            // log
            $logDir = __DIR__ . '/../logs';
            if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
            @file_put_contents(
                $logDir . '/email_templates_log.txt',
                date('Y-m-d H:i:s') . " | tpl={$templateKey} | to=" . (is_array($to) ? $to['email'] : $to) . " | OK\n",
                FILE_APPEND
            );

            return true;

        } catch (\Exception $e) {
            error_log("Templated email failed: " . $mail->ErrorInfo);
            $logDir = __DIR__ . '/../logs';
            if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
            @file_put_contents(
                $logDir . '/email_templates_log.txt',
                date('Y-m-d H:i:s') . " | tpl={$templateKey} | FAILED - " . $mail->ErrorInfo . "\n",
                FILE_APPEND
            );
            return false;
        }
    }
}

// ============================================================
// DEFAULT TEMPLATES
// ============================================================
if (!function_exists('get_default_email_templates')) {
    function get_default_email_templates() {
        // Reusable wrapper layout
        $wrap = function($title, $bodyBlock, $accentColor = '#2563EB') {
            return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:40px 16px;">
  <tr>
    <td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(15,36,68,0.08);">

        <!-- HEADER -->
        <tr>
          <td style="background:linear-gradient(135deg,#1B365D 0%,{$accentColor} 100%);padding:32px 40px;text-align:center;">
            <div style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:-0.3px;">
              {{site_name}}
            </div>
          </td>
        </tr>

        <!-- BODY -->
        <tr>
          <td style="padding:40px;">
            {$bodyBlock}
          </td>
        </tr>

        <!-- FOOTER -->
        <tr>
          <td style="background:#f8fafc;padding:24px 40px;border-top:1px solid #e2e8f0;text-align:center;">
            <p style="margin:0 0 6px;font-size:12px;color:#64748b;">
              This is an automated message from {{site_name}}.
            </p>
            <p style="margin:0;font-size:12px;color:#94a3b8;">
              © {{current_year}} {{site_name}}. All rights reserved.
            </p>
          </td>
        </tr>

      </table>

      <p style="margin:20px 0 0;font-size:11px;color:#94a3b8;">
        Need help? Contact <a href="mailto:{{support_email}}" style="color:{$accentColor};text-decoration:none;">{{support_email}}</a>
      </p>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
        };

        $btn = function($text, $url, $color = '#2563EB') {
            return <<<HTML
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:28px 0;">
  <tr>
    <td align="center" style="border-radius:10px;background:{$color};">
      <a href="{$url}" style="display:inline-block;padding:14px 32px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">
        {$text}
      </a>
    </td>
  </tr>
</table>
HTML;
        };

        // ---------------- OTP ----------------
        $otpBody = <<<HTML
<h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;">🔐 Login Verification</h1>
<p style="margin:0 0 8px;font-size:15px;color:#475569;line-height:1.6;">
  Hi <strong>{{user_name}}</strong>,
</p>
<p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.6;">
  Use the one-time password below to complete your login. Do not share this code with anyone.
</p>

<div style="background:#eef2ff;border:2px dashed #c7d2fe;border-radius:12px;padding:24px;text-align:center;margin-bottom:24px;">
  <div style="font-size:11px;font-weight:700;color:#6366f1;letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;">Your OTP Code</div>
  <div style="font-size:40px;font-weight:900;color:#1e40af;letter-spacing:12px;font-family:'Courier New',monospace;">{{otp}}</div>
</div>

<p style="margin:0 0 6px;font-size:13px;color:#64748b;">
  ⏱ Valid for <strong>{{expiry_minutes}} minutes</strong>
</p>
<p style="margin:0;font-size:13px;color:#64748b;">
  🕐 Requested at {{login_time}}
</p>

<div style="background:#fef3c7;border-left:4px solid #f59e0b;border-radius:8px;padding:14px 18px;margin-top:28px;">
  <p style="margin:0;font-size:13px;color:#78350f;">
    <strong>⚠️ Security tip:</strong> If you didn't request this code, someone may be trying to access your account. Please ignore this email and consider changing your password.
  </p>
</div>
HTML;
        $otpHtml = $wrap('Login OTP', $otpBody, '#2563EB');

        // ---------------- Welcome ----------------
        $welcomeBody = <<<HTML
<h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;">👋 Welcome aboard!</h1>
<p style="margin:0 0 20px;font-size:15px;color:#475569;line-height:1.6;">
  Hi <strong>{{user_name}}</strong>, we're thrilled to have you at <strong>{{site_name}}</strong>.
</p>
<p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.6;">
  Your account has been created successfully. You can now log in and start exploring your workspace.
</p>
{$btn('Go to Dashboard', '{{site_url}}/admin/login.php', '#2563EB')}
<p style="margin:0;font-size:13px;color:#64748b;">
  Or copy this link: <br>
  <a href="{{site_url}}/admin/login.php" style="color:#2563EB;word-break:break-all;">{{site_url}}/admin/login.php</a>
</p>
HTML;
        $welcomeHtml = $wrap('Welcome', $welcomeBody, '#10b981');

        // ---------------- Password Reset ----------------
        $resetBody = <<<HTML
<h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;">🔑 Reset Your Password</h1>
<p style="margin:0 0 20px;font-size:15px;color:#475569;line-height:1.6;">
  Hi <strong>{{user_name}}</strong>, we received a request to reset your password.
</p>
<p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.6;">
  Click the button below to choose a new password. This link will expire in <strong>{{expiry_minutes}} minutes</strong>.
</p>
{$btn('Reset Password', '{{reset_url}}', '#7c3aed')}
<p style="margin:0 0 6px;font-size:13px;color:#64748b;">
  Or copy: <a href="{{reset_url}}" style="color:#7c3aed;word-break:break-all;">{{reset_url}}</a>
</p>
<div style="background:#fee2e2;border-left:4px solid #dc2626;border-radius:8px;padding:14px 18px;margin-top:24px;">
  <p style="margin:0;font-size:13px;color:#7f1d1d;">
    If you didn't request this, you can safely ignore this email. Your password won't change.
  </p>
</div>
HTML;
        $resetHtml = $wrap('Password Reset', $resetBody, '#7c3aed');

        // ---------------- Offer Letter ----------------
        $offerBody = <<<HTML
<h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#1e293b;">🎉 Congratulations!</h1>
<p style="margin:0 0 20px;font-size:15px;color:#475569;line-height:1.6;">
  Dear <strong>{{candidate_name}}</strong>,
</p>
<p style="margin:0 0 20px;font-size:15px;color:#475569;line-height:1.6;">
  We are pleased to offer you the position of <strong>{{job_title}}</strong> at {{site_name}}.
</p>
<p style="margin:0 0 24px;font-size:15px;color:#475569;line-height:1.6;">
  Please find the offer letter attached to this email. Kindly review, sign and return at your earliest convenience.
</p>
{$btn('View Offer Details', '{{offer_url}}', '#10b981')}
<p style="margin:0;font-size:13px;color:#64748b;">
  Start Date: <strong>{{start_date}}</strong><br>
  Reporting To: <strong>{{reporting_manager}}</strong>
</p>
HTML;
        $offerHtml = $wrap('Offer Letter', $offerBody, '#10b981');

        return [
            [
                'key' => 'otp',
                'name' => 'Login OTP',
                'description' => 'Sent when user requests OTP for login',
                'subject' => 'Your Login OTP - {{site_name}}',
                'html' => $otpHtml,
                'text' => "Your OTP is: {{otp}}\nValid for {{expiry_minutes}} minutes.\nIf you didn't request this, ignore this email.",
                'vars' => ['user_name','otp','expiry_minutes','login_time'],
            ],
            [
                'key' => 'welcome',
                'name' => 'Welcome / Account Created',
                'description' => 'Sent when a new user account is created',
                'subject' => 'Welcome to {{site_name}}!',
                'html' => $welcomeHtml,
                'text' => "Welcome {{user_name}}!\nYour account at {{site_name}} is ready.\nLogin: {{site_url}}/admin/login.php",
                'vars' => ['user_name'],
            ],
            [
                'key' => 'password_reset',
                'name' => 'Password Reset',
                'description' => 'Password reset link email',
                'subject' => 'Reset Your Password - {{site_name}}',
                'html' => $resetHtml,
                'text' => "Reset your password: {{reset_url}}\nValid for {{expiry_minutes}} minutes.",
                'vars' => ['user_name','reset_url','expiry_minutes'],
            ],
            [
                'key' => 'offer_letter',
                'name' => 'Offer Letter',
                'description' => 'Sent to selected candidates',
                'subject' => 'Job Offer - {{job_title}} at {{site_name}}',
                'html' => $offerHtml,
                'text' => "Dear {{candidate_name}}, Congratulations! Offer for {{job_title}}.",
                'vars' => ['candidate_name','job_title','offer_url','start_date','reporting_manager'],
            ],
        ];
    }
}
<?php
/**
 * Work Portal - Legacy Helper Functions (v2 FINAL)
 * - All functions wrapped in function_exists() guards
 * - sendOTPEmail() now uses DB-driven email template system
 * - Fallback to inline HTML if template system unavailable
 * - New: sendWelcomeEmail(), sendPasswordResetEmail(), sendOfferLetterEmail()
 */

require_once __DIR__ . '/../config/database.php';

// ============================================================
// SANITIZATION & SESSION HELPERS
// ============================================================

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin() {
        if (!isLoggedIn()) {
            $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
            header('Location: ' . $base . '/admin/login.php');
            exit;
        }

        $timeout = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200;
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
            session_unset();
            session_destroy();
            $base = defined('BASE_URL') ? BASE_URL : '/work-portal';
            header('Location: ' . $base . '/admin/login.php?timeout=1');
            exit;
        }
        $_SESSION['last_activity'] = time();
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit;
    }
}

if (!function_exists('setFlash')) {
    function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('getFlash')) {
    function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}

// ============================================================
// PDO RESOLVER (for template system)
// ============================================================

if (!function_exists('get_pdo')) {
    /**
     * Returns the shared PDO instance from any context.
     */
    function get_pdo() {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            return $GLOBALS['pdo'];
        }
        if (function_exists('db')) {
            try {
                $db = db();
                if ($db instanceof PDO) return $db;
            } catch (Exception $e) {}
        }
        return null;
    }
}

// ============================================================
// EMAIL TEMPLATE SYSTEM LOADER
// ============================================================

if (!function_exists('load_email_template_system')) {
    /**
     * Loads the templated email system, returns true if available.
     */
    function load_email_template_system() {
        static $loaded = null;
        if ($loaded !== null) return $loaded;

        $path = __DIR__ . '/email_template.php';
        if (!file_exists($path)) {
            $loaded = false;
            return false;
        }

        require_once $path;
        $loaded = function_exists('send_templated_email');
        return $loaded;
    }
}

// ============================================================
// OTP HELPERS
// ============================================================

if (!function_exists('generateOTP')) {
    function generateOTP() {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('sendOTPEmail')) {
    /**
     * Send OTP email using template system (with legacy fallback).
     *
     * @param string $toEmail
     * @param string $otp
     * @param string $userName  Optional - user's display name
     * @return bool
     */
    function sendOTPEmail($toEmail, $otp, $userName = '') {
        $pdo = get_pdo();

        // ---- Try template system first ----
        if ($pdo && load_email_template_system()) {
            // Auto-resolve name if missing
            if ($userName === '' && $pdo) {
                try {
                    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE email = ? LIMIT 1");
                    $stmt->execute([$toEmail]);
                    $userName = $stmt->fetchColumn() ?: '';
                } catch (Exception $e) {}
            }

            $vars = [
                'user_name'      => $userName ?: 'there',
                'otp'            => $otp,
                'expiry_minutes' => defined('OTP_EXPIRY_MINUTES') ? OTP_EXPIRY_MINUTES : 10,
                'login_time'     => date('d M Y, h:i A'),
            ];

            $sent = send_templated_email($pdo, $toEmail, 'otp', $vars);
            if ($sent) {
                _log_email_event('otp_log.txt', $toEmail, "OTP: {$otp} | SENT (templated)");
                return true;
            }
            // If template fails, silently fall through to legacy
            _log_email_event('otp_log.txt', $toEmail, "OTP: {$otp} | TEMPLATE FAILED — trying legacy");
        }

        // ---- Legacy fallback (inline HTML) ----
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';

        if (!file_exists($autoloadPath)) {
            error_log("PHPMailer autoload not found at: $autoloadPath");
            if (defined('DEV_MODE') && DEV_MODE) {
                $_SESSION['dev_otp'] = $otp;
                return true;
            }
            return false;
        }

        require_once $autoloadPath;

        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("PHPMailer class not found after autoload");
            if (defined('DEV_MODE') && DEV_MODE) {
                $_SESSION['dev_otp'] = $otp;
                return true;
            }
            return false;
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
            $mail->Debugoutput = function($str, $level) {
                error_log("PHPMailer [$level]: $str");
            };

            $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = 'Your Login OTP - ' . SITE_NAME;

            $expMin = defined('OTP_EXPIRY_MINUTES') ? OTP_EXPIRY_MINUTES : 10;
            $mail->Body = "
                <div style='font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:500px;margin:auto;padding:28px;border:1px solid #e2e8f0;border-radius:14px;background:#ffffff'>
                    <div style='background:linear-gradient(135deg,#1B365D,#2563EB);margin:-28px -28px 24px;padding:22px 28px;border-radius:14px 14px 0 0;'>
                        <h2 style='color:#ffffff;margin:0;font-size:18px;font-weight:800;letter-spacing:-0.3px;'>" . SITE_NAME . "</h2>
                    </div>
                    <h3 style='color:#1e293b;margin:0 0 8px;font-size:18px;'>🔐 Login Verification</h3>
                    <p style='color:#475569;margin:0 0 20px;font-size:14.5px;line-height:1.6;'>
                        Use the code below to complete your login.
                    </p>
                    <div style='background:#eef2ff;border:2px dashed #c7d2fe;border-radius:12px;padding:22px;text-align:center;margin:20px 0;'>
                        <div style='font-size:11px;font-weight:700;color:#6366f1;letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;'>OTP Code</div>
                        <div style='color:#1e40af;letter-spacing:10px;font-size:34px;font-weight:900;font-family:Courier New,monospace;'>{$otp}</div>
                    </div>
                    <p style='color:#64748b;font-size:13px;margin:20px 0 0;'>⏱ Valid for <strong>{$expMin} minutes</strong></p>
                    <hr style='border:none;border-top:1px solid #e5e7eb;margin:22px 0'>
                    <p style='color:#94a3b8;font-size:12px;margin:0;'>If you didn't request this, please ignore this email.</p>
                </div>
            ";
            $mail->AltBody = "Your OTP is: $otp (valid for {$expMin} minutes)";

            $mail->send();

            _log_email_event('otp_log.txt', $toEmail, "OTP: {$otp} | SENT (legacy)");
            return true;

        } catch (\Exception $e) {
            error_log("Mail Error: " . $mail->ErrorInfo);
            _log_email_event('otp_log.txt', $toEmail, "OTP: {$otp} | FAILED — " . $mail->ErrorInfo);

            if (defined('DEV_MODE') && DEV_MODE) {
                $_SESSION['dev_otp'] = $otp;
                return true;
            }
            return false;
        }
    }
}

// ============================================================
// CONVENIENCE WRAPPERS for other templates
// ============================================================

if (!function_exists('sendWelcomeEmail')) {
    function sendWelcomeEmail($toEmail, $userName = '') {
        $pdo = get_pdo();
        if (!$pdo || !load_email_template_system()) return false;

        return send_templated_email($pdo, $toEmail, 'welcome', [
            'user_name' => $userName ?: 'there',
        ]);
    }
}

if (!function_exists('sendPasswordResetEmail')) {
    function sendPasswordResetEmail($toEmail, $resetUrl, $userName = '', $expiryMinutes = 30) {
        $pdo = get_pdo();
        if (!$pdo || !load_email_template_system()) return false;

        return send_templated_email($pdo, $toEmail, 'password_reset', [
            'user_name'      => $userName ?: 'there',
            'reset_url'      => $resetUrl,
            'expiry_minutes' => $expiryMinutes,
        ]);
    }
}

if (!function_exists('sendOfferLetterEmail')) {
    function sendOfferLetterEmail($toEmail, $data = [], $attachments = []) {
        $pdo = get_pdo();
        if (!$pdo || !load_email_template_system()) return false;

        $vars = array_merge([
            'candidate_name'    => 'Candidate',
            'job_title'         => 'Position',
            'offer_url'         => '#',
            'start_date'        => date('d M Y'),
            'reporting_manager' => 'Team Lead',
        ], $data);

        return send_templated_email($pdo, $toEmail, 'offer_letter', $vars, $attachments);
    }
}

// ============================================================
// LOG HELPER (internal)
// ============================================================

if (!function_exists('_log_email_event')) {
    function _log_email_event($file, $to, $info) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
        @file_put_contents(
            $logDir . '/' . $file,
            date('Y-m-d H:i:s') . " | To: {$to} | {$info}\n",
            FILE_APPEND
        );
    }
}

// ============================================================
// TASK CALCULATION HELPERS
// ============================================================

if (!function_exists('calculateActionAlert')) {
    function calculateActionAlert($status, $dueDate) {
        if ($status === 'Completed') return 'Completed';
        if (empty($dueDate)) return 'Pending';

        $today = new DateTime();
        $due = new DateTime($dueDate);
        $diff = (int)$today->diff($due)->format('%r%a');

        if ($diff < 0) return 'Overdue Alert';
        if ($diff <= 1) return 'Urgent Attention';
        if ($diff <= 3) return 'Upcoming';
        return 'On Track';
    }
}

if (!function_exists('calculateDaysRemaining')) {
    function calculateDaysRemaining($status, $dueDate) {
        if ($status === 'Completed') return 0;
        if (empty($dueDate)) return null;
        $today = new DateTime();
        $due = new DateTime($dueDate);
        return (int)$today->diff($due)->format('%r%a');
    }
}

if (!function_exists('isOverdue')) {
    function isOverdue($status, $dueDate) {
        if ($status === 'Completed' || empty($dueDate)) return false;
        return strtotime($dueDate) < strtotime(date('Y-m-d'));
    }
}

if (!function_exists('getProgressValue')) {
    function getProgressValue($status) {
        $map = [
            'Completed'    => 1,
            'Under Review' => 0.75,
            'In Progress'  => 0.5,
            'On Hold'      => 0.25,
            'Blocked'      => 0.1,
            'Not Started'  => 0,
            'Cancelled'    => 0
        ];
        return $map[$status] ?? 0;
    }
}

if (!function_exists('generateTaskId')) {
    function generateTaskId($pdo) {
        $stmt = $pdo->query("SELECT MAX(id) as max_id FROM tasks");
        $row = $stmt->fetch();
        $nextId = ($row['max_id'] ?? 0) + 1;
        return 'TSK-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('getQuarter')) {
    function getQuarter($date) {
        $month = (int)date('n', strtotime($date));
        return 'Q' . ceil($month / 3);
    }
}

if (!function_exists('getMonthName')) {
    function getMonthName($date) {
        return date('F', strtotime($date));
    }
}
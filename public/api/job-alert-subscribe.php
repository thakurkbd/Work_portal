<?php
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$name = trim($_POST['name'] ?? '');
$departmentId = (int)($_POST['department_id'] ?? 0) ?: null;
$jobType = trim($_POST['job_type'] ?? '') ?: null;
$location = trim($_POST['location'] ?? '') ?: null;
$keywords = trim($_POST['keywords'] ?? '') ?: null;
$frequency = $_POST['frequency'] ?? 'daily';

// Validation
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

if (!in_array($frequency, ['instant', 'daily', 'weekly'])) {
    $frequency = 'daily';
}

try {
    // Check if exists
    $stmt = $pdo->prepare("SELECT * FROM job_alerts WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['status'] === 'active') {
            echo json_encode(['success' => false, 'message' => 'This email is already subscribed to job alerts']);
            exit;
        }
        // Reactivate
        $pdo->prepare("
            UPDATE job_alerts 
            SET status = 'active', unsubscribed_at = NULL, 
                department_id = ?, job_type = ?, location = ?, keywords = ?, frequency = ?
            WHERE id = ?
        ")->execute([$departmentId, $jobType, $location, $keywords, $frequency, $existing['id']]);

        echo json_encode(['success' => true, 'message' => 'Welcome back! Your job alerts have been reactivated.']);
        exit;
    }

    // New subscription
    $token = bin2hex(random_bytes(32));

    $pdo->prepare("
        INSERT INTO job_alerts 
        (email, name, department_id, job_type, location, keywords, frequency, verify_token, is_verified, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
    ")->execute([
        $email, $name ?: null, $departmentId, $jobType, $location, $keywords,
        $frequency, $token, $_SERVER['REMOTE_ADDR'] ?? null
    ]);

    // Send welcome email
    sendJobAlertWelcome($email, $name, $token);

    echo json_encode([
        'success' => true,
        'message' => 'Successfully subscribed! You will receive job alerts at ' . $email
    ]);

} catch (Exception $e) {
    error_log("Job alert error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}

function sendJobAlertWelcome($email, $name, $token) {
    $siteName = 'Work Portal';
    $unsubscribeLink = 'http://' . $_SERVER['HTTP_HOST'] . '/work-portal/public/unsubscribe-alerts.php?token=' . $token;

    $html = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; background: #f8fafc; border-radius: 12px; overflow: hidden;'>
        <div style='background: linear-gradient(135deg, #1B365D, #2563EB); padding: 30px; text-align: center; color: #fff;'>
            <h1 style='margin: 0; font-size: 24px;'>🎯 Job Alerts Activated</h1>
        </div>
        <div style='background: #fff; padding: 32px;'>
            <p>Hi " . htmlspecialchars($name ?: 'there') . ",</p>
            <p>Thank you for subscribing to job alerts at <strong>$siteName</strong>!</p>
            <p>We'll notify you whenever new job openings match your preferences.</p>
            <p style='color: #64748b; font-size: 13px; margin-top: 24px;'>
                Don't want these emails? <a href='$unsubscribeLink' style='color: #2563EB;'>Unsubscribe here</a>
            </p>
        </div>
    </div>";

    // Try PHPMailer
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = defined('SMTP_USER') ? SMTP_USER : '';
                $mail->Password = defined('SMTP_PASS') ? SMTP_PASS : '';
                $mail->SMTPSecure = 'tls';
                $mail->Port = defined('SMTP_PORT') ? SMTP_PORT : 587;
                $mail->setFrom(defined('SMTP_USER') ? SMTP_USER : 'noreply@workportal.local', 'Work Portal');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Job Alerts Activated — Work Portal';
                $mail->Body = $html;
                $mail->send();
                return true;
            } catch (Exception $e) {
                error_log("Alert welcome email error: " . $e->getMessage());
            }
        }
    }
    return false;
}
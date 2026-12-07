<?php
require_once __DIR__ . 'config/database.php';

// Enable error display
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<pre style='font-family:monospace;padding:20px;background:#f8f9fa;font-size:14px;'>";
echo "===== REGISTRATION EMAIL TEST =====\n\n";

// Check constants
echo "SMTP_HOST: " . (defined('SMTP_HOST') ? SMTP_HOST : '❌ NOT DEFINED') . "\n";
echo "SMTP_PORT: " . (defined('SMTP_PORT') ? SMTP_PORT : '❌ NOT DEFINED') . "\n";
echo "SMTP_USER: " . (defined('SMTP_USER') ? SMTP_USER : '❌ NOT DEFINED') . "\n";
echo "SMTP_PASS: " . (defined('SMTP_PASS') ? str_repeat('*', strlen(SMTP_PASS)) . ' (' . strlen(SMTP_PASS) . ' chars)' : '❌ NOT DEFINED') . "\n";
echo "SMTP_FROM_NAME: " . (defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'NOT DEFINED') . "\n";
echo "SITE_NAME: " . (defined('SITE_NAME') ? SITE_NAME : 'NOT DEFINED') . "\n\n";

if (defined('SMTP_PASS') && strlen(SMTP_PASS) !== 16) {
    echo "⚠️  WARNING: SMTP_PASS length is " . strlen(SMTP_PASS) . " (expected 16 for Gmail App Password)\n\n";
}

$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die("❌ PHPMailer not found at: $autoloadPath\n");
}
require_once $autoloadPath;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);
$mail->SMTPDebug = 2;
$mail->Debugoutput = function($str, $level) { echo "SMTP [$level]: $str\n"; };

try {
    echo "\n===== SENDING TEST =====\n";
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
    $mail->addAddress(SMTP_USER, 'Test Recipient');
    $mail->isHTML(true);
    $mail->Subject = 'Test — Registration Email System';
    $mail->Body = '<h2>Test Email</h2><p>If you received this, registration emails will work!</p>';
    $mail->send();

    echo "\n\n✅✅✅ EMAIL SENT SUCCESSFULLY!\n";
    echo "Check inbox: " . SMTP_USER . "\n";
} catch (Exception $e) {
    echo "\n\n❌❌❌ FAILED: " . $mail->ErrorInfo . "\n";
}
echo "</pre>";
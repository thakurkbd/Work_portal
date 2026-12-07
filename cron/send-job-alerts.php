<?php
/**
 * Send Job Alerts — Cron Script
 * 
 * Windows Task Scheduler:
 *   schtasks /create /tn "JobAlerts" /tr "C:\xampp\php\php.exe C:\xampp\htdocs\work-portal\cron\send-job-alerts.php" /sc daily /st 09:00
 * 
 * Linux Cron:
 *   0 9 * * * php /path/to/cron/send-job-alerts.php
 */

if (php_sapi_name() !== 'cli' && !isset($_GET['key'])) {
    die('CLI only');
}

require_once __DIR__ . '/../config/database.php';

$log = "[".date('Y-m-d H:i:s')."] Job Alerts Cron Started\n";

try {
    // Get new jobs from last 24 hours
    $stmt = $pdo->query("
        SELECT * FROM job_openings 
        WHERE status = 'open' 
          AND deleted_at IS NULL
          AND posted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $newJobs = $stmt->fetchAll();

    if (empty($newJobs)) {
        $log .= "No new jobs in last 24 hours. Skipping.\n";
        file_put_contents(__DIR__ . '/../logs/job-alerts.log', $log, FILE_APPEND);
        echo $log;
        exit;
    }

    $log .= "Found " . count($newJobs) . " new jobs\n";

    // Get active subscribers
    $stmt = $pdo->query("SELECT * FROM job_alerts WHERE status = 'active'");
    $subscribers = $stmt->fetchAll();

    $log .= "Processing " . count($subscribers) . " subscribers\n";

    $sent = 0;
    $failed = 0;

    foreach ($subscribers as $sub) {
        // Filter jobs based on subscriber preferences
        $matchedJobs = [];
        foreach ($newJobs as $job) {
            $match = true;

            if ($sub['department_id'] && $job['department_id'] != $sub['department_id']) {
                $match = false;
            }
            if ($sub['job_type'] && $job['job_type'] !== $sub['job_type']) {
                $match = false;
            }
            if ($sub['location'] && stripos($job['location'], $sub['location']) === false) {
                $match = false;
            }
            if ($sub['keywords']) {
                $keywords = array_map('trim', explode(',', $sub['keywords']));
                $matchText = strtolower($job['title'] . ' ' . ($job['skills'] ?? '') . ' ' . ($job['description'] ?? ''));
                $found = false;
                foreach ($keywords as $kw) {
                    if ($kw && stripos($matchText, $kw) !== false) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) $match = false;
            }

            if ($match) $matchedJobs[] = $job;
        }

        if (empty($matchedJobs)) continue;

        // Send email
        if (sendJobAlertEmail($sub, $matchedJobs)) {
            $sent++;
            $pdo->prepare("
                UPDATE job_alerts 
                SET last_sent_at = NOW(), total_sent = total_sent + 1 
                WHERE id = ?
            ")->execute([$sub['id']]);

            // Log which jobs were sent
            foreach ($matchedJobs as $job) {
                $pdo->prepare("INSERT INTO job_alert_logs (alert_id, job_id) VALUES (?, ?)")
                    ->execute([$sub['id'], $job['id']]);
            }
        } else {
            $failed++;
        }
    }

    $log .= "Sent: $sent | Failed: $failed\n";
    $log .= "[".date('Y-m-d H:i:s')."] Job Alerts Cron Completed\n\n";

} catch (Exception $e) {
    $log .= "[ERROR] " . $e->getMessage() . "\n";
}

$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
file_put_contents($logDir . '/job-alerts.log', $log, FILE_APPEND);
echo $log;

/**
 * Send job alert email
 */
function sendJobAlertEmail($sub, $jobs) {
    $siteName = 'Work Portal';
    $unsubLink = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/work-portal/public/unsubscribe-alerts.php?token=' . $sub['verify_token'];

    $jobsHtml = '';
    foreach ($jobs as $job) {
        $url = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/work-portal/public/career-detail.php?slug=' . urlencode($job['slug']);
        $jobsHtml .= "
        <div style='border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 12px;'>
            <a href='$url' style='text-decoration: none; color: #1B365D; font-weight: 700; font-size: 16px; display: block; margin-bottom: 6px;'>
                " . htmlspecialchars($job['title']) . "
            </a>
            <div style='font-size: 13px; color: #64748b; margin-bottom: 8px;'>
                📍 " . htmlspecialchars($job['location']) . " • 
                💼 " . ucfirst(str_replace('_', ' ', $job['job_type'])) . " • 
                ⏱️ " . $job['experience_min'] . "-" . $job['experience_max'] . " years
            </div>
            <a href='$url' style='color: #2563EB; font-weight: 600; font-size: 13px; text-decoration: none;'>
                View Details & Apply →
            </a>
        </div>";
    }

    $html = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; background: #f8fafc; border-radius: 12px; overflow: hidden;'>
        <div style='background: linear-gradient(135deg, #1B365D, #2563EB); padding: 30px; text-align: center; color: #fff;'>
            <h1 style='margin: 0; font-size: 22px;'>🎯 New Job Openings</h1>
            <p style='margin: 8px 0 0; opacity: 0.9; font-size: 14px;'>" . count($jobs) . " job" . (count($jobs) > 1 ? 's' : '') . " matching your interests</p>
        </div>
        <div style='background: #fff; padding: 24px;'>
            <p>Hi " . htmlspecialchars($sub['name'] ?: 'there') . ",</p>
            <p style='color: #64748b; margin-bottom: 20px;'>We found new opportunities you might be interested in:</p>
            $jobsHtml
            <div style='text-align: center; margin-top: 30px;'>
                <a href='http://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "/work-portal/public/careers.php' 
                   style='display: inline-block; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; padding: 14px 32px; border-radius: 10px; text-decoration: none; font-weight: 700;'>
                    Browse All Jobs
                </a>
            </div>
            <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 30px 0 20px;'>
            <p style='font-size: 12px; color: #94a3b8; text-align: center;'>
                <a href='$unsubLink' style='color: #64748b;'>Unsubscribe from job alerts</a>
            </p>
        </div>
    </div>";

    // Send via PHPMailer
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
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
                $mail->setFrom(defined('SMTP_USER') ? SMTP_USER : 'noreply@workportal.local', $siteName);
                $mail->addAddress($sub['email']);
                $mail->isHTML(true);
                $mail->Subject = '🎯 ' . count($jobs) . ' New Job Opening' . (count($jobs) > 1 ? 's' : '') . ' at ' . $siteName;
                $mail->Body = $html;
                $mail->send();
                return true;
            } catch (Exception $e) {
                error_log("Job alert email error: " . $e->getMessage());
                return false;
            }
        }
    }
    return false;
}
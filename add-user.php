<?php
/**
 * One-time script to add a new user
 * DELETE THIS FILE AFTER USE!
 */

require_once __DIR__ . '/config/database.php';

// ============================================================
// USER DETAILS — Change these if needed
// ============================================================
$fullName    = 'KBD Sahil';
$email       = 'kbdsahil9@gmail.com';
$mobile      = '+91 9876543210';
$password    = 'Sahil@123';
$roleName    = 'manager';        // super_admin | admin | manager | employee | viewer
$deptCode    = 'IT';           // OPS | HR | IHM | ADMIN | IT | FIN | LEGAL | MKT | SALES | ENG | CS | QA
$designation = 'Administrator';

// ============================================================
// PROCESS
// ============================================================
try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        // User exists — update password and reactivate
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("
            UPDATE users 
            SET password_hash = ?, 
                is_active = 1, 
                deleted_at = NULL,
                updated_at = NOW()
            WHERE email = ?
        ")->execute([$hash, $email]);

        echo "<h2 style='color:orange;'>⚠️ User Already Existed — Updated</h2>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>New Password:</strong> $password</p>";
        echo "<p><strong>User ID:</strong> {$existing['id']}</p>";
    } else {
        // Get role ID
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
        $stmt->execute([$roleName]);
        $roleId = $stmt->fetchColumn();
        if (!$roleId) throw new Exception("Role '$roleName' not found");

        // Get department ID
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ?");
        $stmt->execute([$deptCode]);
        $deptId = $stmt->fetchColumn();
        if (!$deptId) $deptId = null;

        // Generate employee code
        $lastCode = $pdo->query("SELECT employee_code FROM users WHERE employee_code IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
        $num = $lastCode ? (int)substr($lastCode, 3) + 1 : 1;
        $empCode = 'EMP' . str_pad($num, 4, '0', STR_PAD_LEFT);

        // Hash password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO users 
            (employee_code, full_name, email, mobile, password_hash, role_id, department_id, 
             designation, joining_date, is_active, is_email_verified, email_verified_at, created_at)
            VALUES (?,?,?,?,?,?,?,?,CURDATE(),1,1,NOW(),NOW())
        ");
        $stmt->execute([
            $empCode, $fullName, $email, $mobile, $hash,
            $roleId, $deptId, $designation
        ]);

        $newId = $pdo->lastInsertId();

        // Initialize leave balance for the new user
        try {
            $leaveTypes = $pdo->query("SELECT id, days_per_year FROM leave_types WHERE is_active = 1")->fetchAll();
            $stmtLB = $pdo->prepare("
                INSERT IGNORE INTO leave_balance 
                (user_id, leave_type_id, year, allocated, used, pending, balance)
                VALUES (?,?,?,?,0,0,?)
            ");
            foreach ($leaveTypes as $lt) {
                $stmtLB->execute([$newId, $lt['id'], date('Y'), $lt['days_per_year'], $lt['days_per_year']]);
            }
        } catch (Exception $e) {
            // Ignore if leave_balance doesn't exist
        }

        echo "<h2 style='color:green;'>✅ User Created Successfully!</h2>";
        echo "<p><strong>User ID:</strong> $newId</p>";
        echo "<p><strong>Employee Code:</strong> $empCode</p>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Password:</strong> $password</p>";
        echo "<p><strong>Role:</strong> $roleName</p>";
        echo "<p><strong>Department:</strong> $deptCode</p>";
    }

    echo "<hr>";
    echo "<div style='background:#fee2e2;padding:15px;border-radius:8px;border-left:4px solid #dc2626;'>";
    echo "<strong>⚠️ IMPORTANT:</strong> Delete this file now: <code>add-user.php</code>";
    echo "</div>";
    echo "<p style='margin-top:20px;'><a href='/work-portal/admin/login.php' style='padding:10px 20px;background:#2563EB;color:#fff;text-decoration:none;border-radius:8px;'>Go to Login →</a></p>";

} catch (Exception $e) {
    echo "<h2 style='color:red;'>❌ Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>
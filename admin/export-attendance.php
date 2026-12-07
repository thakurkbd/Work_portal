<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.view');

$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="attendance_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($out, ['Employee', 'Code', 'Department', 'Date', 'Check In', 'Check Out', 'Hours', 'Status', 'Late (min)']);

$stmt = $pdo->prepare("
    SELECT u.full_name, u.employee_code, d.name AS dept,
           a.attendance_date, a.check_in, a.check_out, a.working_hours, a.status, a.late_minutes
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?
    ORDER BY a.attendance_date DESC, u.full_name
");
$stmt->execute([$month, $year]);

while ($r = $stmt->fetch()) {
    fputcsv($out, [
        $r['full_name'], $r['employee_code'], $r['dept'],
        $r['attendance_date'],
        $r['check_in'] ? date('h:i A', strtotime($r['check_in'])) : '',
        $r['check_out'] ? date('h:i A', strtotime($r['check_out'])) : '',
        $r['working_hours'], $r['status'], $r['late_minutes']
    ]);
}
fclose($out);
exit;
<?php
/**
 * Holiday Calendar Management
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
require_permission('attendance.manage');

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance_holidays` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `holiday_date` DATE NOT NULL UNIQUE,
        `name` VARCHAR(150) NOT NULL,
        `type` ENUM('public','restricted','optional') DEFAULT 'public',
        `description` TEXT,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $date = $_POST['holiday_date'] ?? '';
            $name = trim($_POST['name'] ?? '');
            $type = $_POST['type'] ?? 'public';
            $desc = trim($_POST['description'] ?? '');
            if (!$date || !$name) throw new Exception('Date and name required');
            $pdo->prepare("INSERT INTO attendance_holidays (holiday_date, name, type, description) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE name = VALUES(name), type = VALUES(type), description = VALUES(description)")
                ->execute([$date, $name, $type, $desc]);
            flash_success('Holiday saved');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM attendance_holidays WHERE id = ?")->execute([$id]);
            flash_success('Holiday deleted');
        }
    } catch (Exception $e) { flash_error($e->getMessage()); }
    redirect('attendance_holidays.php?year=' . ($_POST['year'] ?? date('Y')));
}

$year = (int)($_GET['year'] ?? date('Y'));
$holidays = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM attendance_holidays WHERE YEAR(holiday_date) = ? ORDER BY holiday_date");
    $stmt->execute([$year]);
    $holidays = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$flash = get_flashes();
include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/attendance_holidays.css">

<div class="hol-page">
    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <a href="monthly_attendance-report_manage.php" class="hol-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>

    <div class="hol-hero">
        <h1>🎉 Holiday Calendar</h1>
        <p>Manage public, restricted and optional holidays</p>
    </div>

    <div class="hol-year-nav">
        <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
            <a href="?year=<?= $y ?>" class="<?= $y == $year ? 'active' : '' ?>"><?= $y ?></a>
        <?php endfor; ?>
    </div>

    <div class="hol-card">
        <h3 style="font-size:14px;font-weight:900;margin:0 0 16px;color:#0a0f1a;">
            <i class="bi bi-plus-circle-fill" style="color:#7c3aed;"></i> Add Holiday
        </h3>
        <form method="POST" class="hol-form">
            <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="year" value="<?= $year ?>">
            <div class="hol-field">
                <label>Date</label>
                <input type="date" name="holiday_date" required>
            </div>
            <div class="hol-field">
                <label>Holiday Name</label>
                <input type="text" name="name" placeholder="e.g. Diwali" required>
            </div>
            <div class="hol-field">
                <label>Type</label>
                <select name="type">
                    <option value="public">Public</option>
                    <option value="restricted">Restricted</option>
                    <option value="optional">Optional</option>
                </select>
            </div>
            <div class="hol-field">
                <label>Description</label>
                <input type="text" name="description" placeholder="Optional">
            </div>
            <button type="submit" class="hol-btn">
                <i class="bi bi-check-lg"></i> Save
            </button>
        </form>
    </div>

    <div class="hol-card">
        <h3 style="font-size:14px;font-weight:900;margin:0 0 8px;color:#0a0f1a;">
            <i class="bi bi-calendar-event-fill" style="color:#7c3aed;"></i>
            <?= $year ?> Holidays (<?= count($holidays) ?>)
        </h3>
        <?php if (empty($holidays)): ?>
            <div style="padding:40px 20px;text-align:center;color:#94a3b8;">
                <i class="bi bi-calendar-x" style="font-size:50px;opacity:0.3;display:block;margin-bottom:12px;"></i>
                No holidays added for <?= $year ?>
            </div>
        <?php else: foreach ($holidays as $h): ?>
            <div class="hol-list-item">
                <div class="hol-date-badge">
                    <div class="d"><?= date('d', strtotime($h['holiday_date'])) ?></div>
                    <div class="m"><?= date('M', strtotime($h['holiday_date'])) ?></div>
                </div>
                <div class="hol-info">
                    <div class="hol-name"><?= e($h['name']) ?></div>
                    <?php if ($h['description']): ?>
                        <div class="hol-desc"><?= e($h['description']) ?></div>
                    <?php endif; ?>
                </div>
                <span class="hol-type <?= $h['type'] ?>"><?= $h['type'] ?></span>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this holiday?')">
                    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $h['id'] ?>">
                    <input type="hidden" name="year" value="<?= $year ?>">
                    <button type="submit" class="hol-del"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
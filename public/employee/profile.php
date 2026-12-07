<?php
require_once __DIR__ . '/includes/header.php';
?>

<h1 style="font-size: 26px; font-weight: 900; color: #1B365D; margin-bottom: 6px; letter-spacing: -0.5px;">
    My Profile
</h1>
<p style="color: #64748b; margin: 0 0 24px; font-size: 14px;">Your account details and information</p>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">

    <!-- Profile Card -->
    <div style="background: linear-gradient(180deg, #1B365D 0%, #0f2444 100%); border-radius: 24px; padding: 36px 32px; text-align: center; color: #fff; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -50%; right: -30%; width: 300px; height: 300px; background: radial-gradient(circle, rgba(37,99,235,0.3), transparent); border-radius: 50%; pointer-events: none;"></div>

        <div style="position: relative; z-index: 1;">
            <div style="width: 110px; height: 110px; margin: 0 auto 20px; border-radius: 50%; background: linear-gradient(135deg, #2563EB, #8b5cf6); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 48px; font-weight: 900; box-shadow: 0 12px 30px rgba(37,99,235,0.5); border: 4px solid rgba(255,255,255,0.15);">
                <?= strtoupper(substr($empUser['full_name'], 0, 1)) ?>
            </div>

            <h2 style="font-size: 22px; font-weight: 800; margin-bottom: 6px; letter-spacing: -0.3px;">
                <?= htmlspecialchars($empUser['full_name']) ?>
            </h2>
            <p style="opacity: 0.75; font-size: 14px; margin: 0 0 18px;">
                <?= htmlspecialchars($empUser['designation'] ?? 'Employee') ?>
            </p>

            <div style="display: inline-flex; gap: 8px; flex-wrap: wrap; justify-content: center;">
                <span style="padding: 5px 14px; background: rgba(37,99,235,0.3); color: #93c5fd; border-radius: 20px; font-size: 11.5px; font-weight: 700; border: 1px solid rgba(96,165,250,0.3);">
                    <?= htmlspecialchars($empUser['role_display'] ?? 'Employee') ?>
                </span>
                <?php if ($empUser['is_active']): ?>
                    <span style="padding: 5px 14px; background: rgba(16,185,129,0.2); color: #6ee7b7; border-radius: 20px; font-size: 11.5px; font-weight: 700; border: 1px solid rgba(110,231,183,0.3);">
                        ● Active
                    </span>
                <?php endif; ?>
            </div>

            <div style="margin-top: 28px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1); text-align: left;">
                <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; font-size: 13.5px; color: rgba(255,255,255,0.85);">
                    <i class="bi bi-envelope-fill" style="color: #60a5fa; width: 20px; text-align: center;"></i>
                    <span style="word-break: break-word;"><?= htmlspecialchars($empUser['email']) ?></span>
                </div>
                <?php if ($empUser['mobile']): ?>
                    <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; font-size: 13.5px; color: rgba(255,255,255,0.85);">
                        <i class="bi bi-phone-fill" style="color: #60a5fa; width: 20px; text-align: center;"></i>
                        <?= htmlspecialchars($empUser['mobile']) ?>
                    </div>
                <?php endif; ?>
                <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; font-size: 13.5px; color: rgba(255,255,255,0.85);">
                    <i class="bi bi-building" style="color: #60a5fa; width: 20px; text-align: center;"></i>
                    <?= htmlspecialchars($empUser['dept_name'] ?? 'Not assigned') ?>
                </div>
                <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; font-size: 13.5px; color: rgba(255,255,255,0.85);">
                    <i class="bi bi-person-badge-fill" style="color: #60a5fa; width: 20px; text-align: center;"></i>
                    <?= htmlspecialchars($empUser['employee_code'] ?? 'Not assigned') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="emp-card">
        <div class="emp-card-header">
            <h3 class="emp-card-title">
                <i class="bi bi-person-vcard"></i> Employee Information
            </h3>
        </div>
        <div class="emp-card-body" style="padding: 32px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 28px;">
                <?php 
                $info = [
                    ['label' => 'Full Name', 'value' => $empUser['full_name'], 'icon' => 'bi-person'],
                    ['label' => 'Employee Code', 'value' => $empUser['employee_code'] ?? '—', 'icon' => 'bi-hash'],
                    ['label' => 'Designation', 'value' => $empUser['designation'] ?? '—', 'icon' => 'bi-briefcase'],
                    ['label' => 'Department', 'value' => $empUser['dept_name'] ?? '—', 'icon' => 'bi-building'],
                    ['label' => 'Joining Date', 'value' => $empUser['joining_date'] ? date('d M Y', strtotime($empUser['joining_date'])) : '—', 'icon' => 'bi-calendar-check'],
                    ['label' => 'Role', 'value' => $empUser['role_display'] ?? '—', 'icon' => 'bi-shield-check'],
                    ['label' => 'Last Login', 'value' => $empUser['last_login_at'] ? date('d M Y, h:i A', strtotime($empUser['last_login_at'])) : 'First time', 'icon' => 'bi-clock-history'],
                    ['label' => 'Mobile', 'value' => $empUser['mobile'] ?? '—', 'icon' => 'bi-phone'],
                ];
                foreach ($info as $item): 
                ?>
                    <div>
                        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="bi <?= $item['icon'] ?>" style="color: #2563EB;"></i>
                            <?= $item['label'] ?>
                        </div>
                        <div style="font-size: 15px; font-weight: 600; color: #1e293b; word-break: break-word;">
                            <?= htmlspecialchars($item['value']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 36px; padding-top: 28px; border-top: 1px solid #f1f5f9;">
                <div style="background: #eff6ff; border-left: 4px solid #2563EB; border-radius: 10px; padding: 16px; margin-bottom: 20px;">
                    <p style="color: #1e40af; font-size: 13.5px; margin: 0; line-height: 1.6;">
                        <i class="bi bi-info-circle-fill"></i>
                        To update your profile information, please contact HR department.
                    </p>
                </div>
                <a href="../admin/profile.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg, #1B365D, #2563EB); color: #fff; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; box-shadow: 0 8px 20px rgba(37,99,235,0.3);">
                    <i class="bi bi-pencil-square"></i> Edit Full Profile
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media (max-width: 991px) {
    div[style*="grid-template-columns: 1fr 2fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
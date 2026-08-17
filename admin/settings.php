<?php
/**
 * Lubcan Technologies - System & Store Settings
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$msg = '';
$msgError = '';

// Handle General Store Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    $settingsToUpdate = [
        'site_name' => sanitizeInput($_POST['site_name'] ?? 'Lubcan Technologies'),
        'site_tagline' => sanitizeInput($_POST['site_tagline'] ?? ''),
        'contact_phone' => sanitizeInput($_POST['contact_phone'] ?? ''),
        'contact_phone_alt' => sanitizeInput($_POST['contact_phone_alt'] ?? ''),
        'whatsapp_number' => sanitizeInput($_POST['whatsapp_number'] ?? ''),
        'contact_email' => sanitizeInput($_POST['contact_email'] ?? ''),
        'store_address' => sanitizeInput($_POST['store_address'] ?? ''),
        'currency_symbol' => sanitizeInput($_POST['currency_symbol'] ?? 'KSh'),
        'working_hours' => sanitizeInput($_POST['working_hours'] ?? ''),
        'banner_announcement' => sanitizeInput($_POST['banner_announcement'] ?? ''),
        'repair_guarantee' => sanitizeInput($_POST['repair_guarantee'] ?? '')
    ];

    foreach ($settingsToUpdate as $key => $val) {
        $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $val, $val]);
    }

    $msg = "Store settings saved successfully!";
}

// Handle Admin Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    $adminId = $_SESSION['admin_user_id'];

    if (empty($currentPass) || empty($newPass)) {
        $msgError = "Please fill in all password fields.";
    } elseif ($newPass !== $confirmPass) {
        $msgError = "New password and confirmation do not match.";
    } elseif (strlen($newPass) < 6) {
        $msgError = "New password must be at least 6 characters long.";
    } else {
        $uStmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $uStmt->execute([$adminId]);
        $user = $uStmt->fetch();

        if ($user && password_verify($currentPass, $user['password_hash'])) {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $upd->execute([$newHash, $adminId]);
            $msg = "Admin password updated successfully in database!";
        } else {
            $msgError = "Current password was incorrect.";
        }
    }
}

$pageTitle = "Store & Security Settings";
$pageHeader = "Store Configuration & Security";
require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($msg)): ?>
    <div class="admin-alert admin-alert-success">
        <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>
<?php if (!empty($msgError)): ?>
    <div class="admin-alert admin-alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($msgError) ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Store Info Form -->
    <div class="admin-card">
        <div class="admin-card-header">
            <div class="admin-card-title">
                <i class="bi bi-sliders text-primary"></i> General Store Information
            </div>
        </div>
        <div class="admin-card-body">
            <form action="settings.php" method="POST">
                <input type="hidden" name="action" value="update_settings">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Store / Brand Name</label>
                        <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars(getSetting('site_name', 'Lubcan Technologies')) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control" value="<?= htmlspecialchars(getSetting('currency_symbol', 'KSh')) ?>" required style="font-weight: 700;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Tagline / Mission</label>
                    <input type="text" name="site_tagline" class="form-control" value="<?= htmlspecialchars(getSetting('site_tagline', '')) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Primary Phone</label>
                        <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars(getSetting('contact_phone', '')) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">WhatsApp Number (with country code)</label>
                        <input type="text" name="whatsapp_number" class="form-control" value="<?= htmlspecialchars(getSetting('whatsapp_number', '')) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Alternate Phone</label>
                        <input type="text" name="contact_phone_alt" class="form-control" value="<?= htmlspecialchars(getSetting('contact_phone_alt', '')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars(getSetting('contact_email', '')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Physical Shop Location / Address</label>
                    <textarea name="store_address" class="form-control" rows="2"><?= htmlspecialchars(getSetting('store_address', '')) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Working Hours</label>
                    <input type="text" name="working_hours" class="form-control" value="<?= htmlspecialchars(getSetting('working_hours', '')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Top Banner Announcement Bar Text</label>
                    <input type="text" name="banner_announcement" class="form-control" value="<?= htmlspecialchars(getSetting('banner_announcement', '')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Repair Guarantee Statement</label>
                    <input type="text" name="repair_guarantee" class="form-control" value="<?= htmlspecialchars(getSetting('repair_guarantee', '')) ?>">
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn-admin btn-admin-primary" style="padding: 12px 24px;">
                        <i class="bi bi-check2-circle"></i> Save Store Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Security & Password Changer -->
    <div class="admin-card" style="align-self: start;">
        <div class="admin-card-header">
            <div class="admin-card-title">
                <i class="bi bi-shield-lock-fill text-warning"></i> Admin Security & Password
            </div>
        </div>
        <div class="admin-card-body">
            <form action="settings.php" method="POST">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label class="form-label">Current Password *</label>
                    <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
                </div>

                <div class="form-group">
                    <label class="form-label">New Password *</label>
                    <input type="password" name="new_password" class="form-control" required placeholder="At least 6 characters">
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password *</label>
                    <input type="password" name="confirm_password" class="form-control" required placeholder="Confirm new password">
                </div>

                <button type="submit" class="btn-admin btn-admin-warning" style="width: 100%; justify-content: center; padding: 10px;">
                    <i class="bi bi-key-fill"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

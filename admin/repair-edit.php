<?php
/**
 * Lubcan Technologies - Edit Repair Ticket
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$repairId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM repairs WHERE id = ?");
$stmt->execute([$repairId]);
$repair = $stmt->fetch();

if (!$repair) {
    header('Location: repairs.php');
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $custName = sanitizeInput($_POST['customer_name'] ?? '');
    $custPhone = sanitizeInput($_POST['customer_phone'] ?? '');
    $custEmail = sanitizeInput($_POST['customer_email'] ?? '');
    $deviceType = sanitizeInput($_POST['device_type'] ?? 'Laptop');
    $deviceBrand = sanitizeInput($_POST['device_brand'] ?? '');
    $deviceModel = sanitizeInput($_POST['device_model'] ?? '');
    $serialNo = sanitizeInput($_POST['serial_no'] ?? '');
    $issueDesc = sanitizeInput($_POST['issue_description'] ?? '');
    $diagNotes = sanitizeInput($_POST['diagnostic_notes'] ?? '');
    $estCost = (float)($_POST['estimated_cost'] ?? 0);
    $finalCost = (float)($_POST['final_cost'] ?? $estCost);
    $advancePaid = (float)($_POST['advance_paid'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'Received');
    $techName = sanitizeInput($_POST['technician_name'] ?? '');
    $pickupDate = !empty($_POST['pickup_date']) ? sanitizeInput($_POST['pickup_date']) : null;

    $upd = $db->prepare("
        UPDATE repairs SET
            customer_name = ?, customer_phone = ?, customer_email = ?,
            device_type = ?, device_brand = ?, device_model = ?, serial_no = ?,
            issue_description = ?, diagnostic_notes = ?, estimated_cost = ?,
            final_cost = ?, advance_paid = ?, status = ?, technician_name = ?, pickup_date = ?
        WHERE id = ?
    ");

    $upd->execute([
        $custName, $custPhone, $custEmail,
        $deviceType, $deviceBrand, $deviceModel, $serialNo,
        $issueDesc, $diagNotes, $estCost,
        $finalCost, $advancePaid, $status, $techName, $pickupDate,
        $repairId
    ]);

    header("Location: repairs.php?msg=Repair ticket {$repair['ticket_no']} updated successfully!");
    exit;
}

$pageTitle = "Edit Ticket - " . $repair['ticket_no'];
$pageHeader = "Update Repair Diagnostic & Progress";
require_once __DIR__ . '/includes/admin-header.php';
?>

<div style="max-width: 840px; margin: 0 auto;">
    <div class="admin-card">
        <div class="admin-card-header">
            <div class="admin-card-title">
                <i class="bi bi-wrench-adjustable text-primary"></i> Ticket: <?= htmlspecialchars($repair['ticket_no']) ?>
            </div>
            <a href="repairs.php" class="btn-admin btn-admin-outline btn-admin-sm">&larr; Back to Tickets</a>
        </div>

        <div class="admin-card-body">
            <form action="repair-edit.php?id=<?= $repairId ?>" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Full Name *</label>
                        <input type="text" name="customer_name" class="form-control" required value="<?= htmlspecialchars($repair['customer_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Customer Phone / WhatsApp *</label>
                        <input type="text" name="customer_phone" class="form-control" required value="<?= htmlspecialchars($repair['customer_phone']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control" value="<?= htmlspecialchars($repair['customer_email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Device Type *</label>
                        <select name="device_type" class="form-control" required>
                            <option value="Laptop" <?= ($repair['device_type'] === 'Laptop') ? 'selected' : '' ?>>Laptop</option>
                            <option value="MacBook / iMac" <?= ($repair['device_type'] === 'MacBook / iMac') ? 'selected' : '' ?>>MacBook / iMac</option>
                            <option value="Desktop Computer" <?= ($repair['device_type'] === 'Desktop Computer') ? 'selected' : '' ?>>Desktop Computer</option>
                            <option value="Monitor / Display" <?= ($repair['device_type'] === 'Monitor / Display') ? 'selected' : '' ?>>Monitor / Display</option>
                            <option value="Accessories / Component" <?= ($repair['device_type'] === 'Accessories / Component') ? 'selected' : '' ?>>Accessories / Component</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Brand & Model *</label>
                        <input type="text" name="device_brand" class="form-control" required value="<?= htmlspecialchars($repair['device_brand']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model Details / Serial #</label>
                        <input type="text" name="device_model" class="form-control" value="<?= htmlspecialchars($repair['device_model'] ?? '') ?>" placeholder="e.g. Pavilion 15 / Serial No">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Reported Customer Issue *</label>
                    <textarea name="issue_description" class="form-control" rows="2" required><?= htmlspecialchars($repair['issue_description']) ?></textarea>
                </div>

                <!-- Technician Diagnosis Notes Box -->
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" style="color: #1e40af; font-weight: 700;">
                            <i class="bi bi-chat-square-text-fill me-1"></i> Technician Diagnosis & Progress Log
                        </label>
                        <textarea name="diagnostic_notes" class="form-control" rows="3" placeholder="Enter findings: shorted capacitor replaced, screen fitted, thermal paste renewed, parts ordered..."><?= htmlspecialchars($repair['diagnostic_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Estimated Repair Cost (KSh)</label>
                        <input type="number" step="0.01" name="estimated_cost" class="form-control" value="<?= htmlspecialchars($repair['estimated_cost']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Final Cost (KSh)</label>
                        <input type="number" step="0.01" name="final_cost" class="form-control" value="<?= htmlspecialchars($repair['final_cost']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Advance Deposit Paid (KSh)</label>
                        <input type="number" step="0.01" name="advance_paid" class="form-control" value="<?= htmlspecialchars($repair['advance_paid']) ?>" style="font-weight: 700; color: #10b981;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Repair Status *</label>
                        <select name="status" class="form-control" required style="font-weight: 700;">
                            <option value="Received" <?= ($repair['status'] === 'Received') ? 'selected' : '' ?>>Received</option>
                            <option value="Diagnosing" <?= ($repair['status'] === 'Diagnosing') ? 'selected' : '' ?>>Diagnosing</option>
                            <option value="In Progress" <?= ($repair['status'] === 'In Progress') ? 'selected' : '' ?>>In Progress</option>
                            <option value="Waiting for Parts" <?= ($repair['status'] === 'Waiting for Parts') ? 'selected' : '' ?>>Waiting for Parts</option>
                            <option value="Ready for Pickup" <?= ($repair['status'] === 'Ready for Pickup') ? 'selected' : '' ?>>Ready for Pickup</option>
                            <option value="Delivered / Completed" <?= ($repair['status'] === 'Delivered / Completed') ? 'selected' : '' ?>>Delivered / Completed</option>
                            <option value="Cancelled" <?= ($repair['status'] === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Assigned Technician</label>
                        <input type="text" name="technician_name" class="form-control" value="<?= htmlspecialchars($repair['technician_name'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Expected Pickup Date</label>
                        <input type="date" name="pickup_date" class="form-control" value="<?= htmlspecialchars($repair['pickup_date'] ?? '') ?>">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 20px;">
                    <a href="repairs.php" class="btn-admin btn-admin-outline">Cancel</a>
                    <button type="submit" class="btn-admin btn-admin-primary" style="padding: 12px 24px;">
                        <i class="bi bi-check2-circle"></i> Save Ticket Updates
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

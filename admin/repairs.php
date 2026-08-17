<?php
/**
 * Lubcan Technologies - Repair Jobs & Ticket Management
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$msg = sanitizeInput($_GET['msg'] ?? '');

// Handle New Walk-in Repair Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    $custName = sanitizeInput($_POST['customer_name'] ?? '');
    $custPhone = sanitizeInput($_POST['customer_phone'] ?? '');
    $custEmail = sanitizeInput($_POST['customer_email'] ?? '');
    $deviceType = sanitizeInput($_POST['device_type'] ?? 'Laptop');
    $deviceBrand = sanitizeInput($_POST['device_brand'] ?? '');
    $deviceModel = sanitizeInput($_POST['device_model'] ?? '');
    $serialNo = sanitizeInput($_POST['serial_no'] ?? '');
    $issueDesc = sanitizeInput($_POST['issue_description'] ?? '');
    $estCost = (float)($_POST['estimated_cost'] ?? 0);
    $advancePaid = (float)($_POST['advance_paid'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'Received');
    $techName = sanitizeInput($_POST['technician_name'] ?? 'Technician James');

    $ticketNo = generateRepairTicket();

    $stmt = $db->prepare("
        INSERT INTO repairs (
            ticket_no, customer_name, customer_phone, customer_email, 
            device_type, device_brand, device_model, serial_no, 
            issue_description, estimated_cost, final_cost, advance_paid, 
            status, technician_name
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            ?, ?
        )
    ");

    $stmt->execute([
        $ticketNo, $custName, $custPhone, $custEmail,
        $deviceType, $deviceBrand, $deviceModel, $serialNo,
        $issueDesc, $estCost, $estCost, $advancePaid,
        $status, $techName
    ]);

    header("Location: repairs.php?msg=Repair ticket {$ticketNo} created successfully!");
    exit;
}

// Quick Status Update via GET
if (isset($_GET['action']) && $_GET['action'] === 'quick_status' && isset($_GET['id']) && isset($_GET['new_status'])) {
    $rId = (int)$_GET['id'];
    $newStatus = sanitizeInput($_GET['new_status']);
    $upd = $db->prepare("UPDATE repairs SET status = ? WHERE id = ?");
    $upd->execute([$newStatus, $rId]);
    header("Location: repairs.php?msg=Ticket status updated to '{$newStatus}'");
    exit;
}

// Filter Status
$statusFilter = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

$sql = "SELECT * FROM repairs WHERE 1=1";
$params = [];

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

if (!empty($search)) {
    $sql .= " AND (ticket_no LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR device_brand LIKE ?)";
    $sw = "%$search%";
    $params[] = $sw;
    $params[] = $sw;
    $params[] = $sw;
    $params[] = $sw;
}

$sql .= " ORDER BY id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$repairs = $stmt->fetchAll();

// Counts for KPI pills
$counts = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Received' THEN 1 ELSE 0 END) as received,
        SUM(CASE WHEN status = 'Diagnosing' THEN 1 ELSE 0 END) as diagnosing,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Ready for Pickup' THEN 1 ELSE 0 END) as ready,
        SUM(CASE WHEN status = 'Delivered / Completed' THEN 1 ELSE 0 END) as delivered
    FROM repairs
")->fetch();

$pageTitle = "Repair Workshop Tickets";
$pageHeader = "Repair Services & Workshop Management";
require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($msg)): ?>
    <div class="admin-alert admin-alert-success">
        <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<!-- Workshop Stat Pills -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-title">Active Repair Jobs</div>
            <div class="kpi-value" style="color: #2563eb;"><?= (int)($counts['in_progress'] + $counts['diagnosing'] + $counts['received']) ?> Devices</div>
            <div class="kpi-subtitle"><?= (int)$counts['diagnosing'] ?> under multi-meter diagnostics</div>
        </div>
        <div class="kpi-icon blue"><i class="bi bi-gear-wide-connected"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Ready for Customer Pickup</div>
            <div class="kpi-value" style="color: #10b981;"><?= (int)$counts['ready'] ?> Units</div>
            <div class="kpi-subtitle">Repairs completed and tested</div>
        </div>
        <div class="kpi-icon green"><i class="bi bi-bell-fill"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Completed & Delivered</div>
            <div class="kpi-value" style="color: #0f172a;"><?= (int)$counts['delivered'] ?> Jobs</div>
            <div class="kpi-subtitle">Lifetime completed repairs</div>
        </div>
        <div class="kpi-icon purple"><i class="bi bi-check2-circle"></i></div>
    </div>
</div>

<!-- Controls Bar -->
<div class="admin-card">
    <div class="admin-card-body" style="padding: 16px;">
        <form action="repairs.php" method="GET" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 220px;">
                <input type="text" name="search" class="form-control" placeholder="Search ticket #, customer name, phone..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div style="min-width: 200px;">
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="Received" <?= $statusFilter === 'Received' ? 'selected' : '' ?>>Received</option>
                    <option value="Diagnosing" <?= $statusFilter === 'Diagnosing' ? 'selected' : '' ?>>Diagnosing</option>
                    <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Waiting for Parts" <?= $statusFilter === 'Waiting for Parts' ? 'selected' : '' ?>>Waiting for Parts</option>
                    <option value="Ready for Pickup" <?= $statusFilter === 'Ready for Pickup' ? 'selected' : '' ?>>Ready for Pickup</option>
                    <option value="Delivered / Completed" <?= $statusFilter === 'Delivered / Completed' ? 'selected' : '' ?>>Delivered / Completed</option>
                    <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <button type="submit" class="btn-admin btn-admin-primary">
                <i class="bi bi-search"></i> Filter
            </button>
            <a href="repairs.php" class="btn-admin btn-admin-outline">Reset</a>

            <div style="margin-left: auto;">
                <button type="button" class="btn-admin btn-admin-success" data-admin-modal="newRepairModal">
                    <i class="bi bi-plus-circle-fill"></i> New Walk-In Ticket
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Repairs Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-tools text-primary"></i> Service Tickets (<?= count($repairs) ?> Jobs)
        </div>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Customer</th>
                    <th>Device Details</th>
                    <th>Reported Problem</th>
                    <th>Cost & Balance</th>
                    <th>Status</th>
                    <th>Technician</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 40px; color: #64748b;">No repair tickets found.</td></tr>
                <?php else: ?>
                    <?php foreach ($repairs as $r): ?>
                        <?php
                            $balance = max(0, $r['estimated_cost'] - $r['advance_paid']);
                            
                            // WhatsApp update message
                            if ($r['status'] === 'Ready for Pickup') {
                                $msgText = "Hello {$r['customer_name']}! 👋\nGreat news from Lubcan Technologies!\nYour device *{$r['device_brand']} {$r['device_model']}* (Ticket #{$r['ticket_no']}) has been successfully repaired and tested.\nIt is now *Ready for Pickup* at our CBD shop.\nBalance due: " . formatCurrency($balance) . "\nThank you!";
                            } else {
                                $msgText = "Hello {$r['customer_name']}! 👋\nLubcan Technologies Repair Update regarding Ticket #{$r['ticket_no']} for {$r['device_brand']}:\nCurrent Status: *{$r['status']}*.\nTechnician Notes: " . ($r['diagnostic_notes'] ?: 'Undergoing testing.') . "\nBalance: " . formatCurrency($balance);
                            }
                            $waAlertUrl = buildWhatsAppUrl($r['customer_phone'], $msgText);
                        ?>
                        <tr>
                            <td>
                                <strong style="color: #2563eb; font-size: 14px;"><?= htmlspecialchars($r['ticket_no']) ?></strong>
                                <div style="font-size: 11px; color: #64748b;"><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($r['customer_name']) ?></strong>
                                <div style="font-size: 11.5px; color: #64748b;"><?= htmlspecialchars($r['customer_phone']) ?></div>
                            </td>
                            <td>
                                <div><strong><?= htmlspecialchars($r['device_brand']) ?></strong> <?= htmlspecialchars($r['device_model'] ?? '') ?></div>
                                <span class="badge badge-light" style="background:#f1f5f9; font-size: 10.5px;"><?= htmlspecialchars($r['device_type']) ?></span>
                            </td>
                            <td>
                                <div style="font-size: 12.5px; max-width: 220px; line-height: 1.35; color: #334155;">
                                    <?= htmlspecialchars($r['issue_description']) ?>
                                </div>
                            </td>
                            <td>
                                <div>Est: <strong><?= formatPrice($r['estimated_cost']) ?></strong></div>
                                <div style="font-size: 11px; color: #10b981;">Paid: <?= formatPrice($r['advance_paid']) ?></div>
                                <?php if ($balance > 0): ?>
                                    <div style="font-size: 11px; color: #ef4444; font-weight: 700;">Bal: <?= formatPrice($balance) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= getRepairStatusBadge($r['status']) ?>
                            </td>
                            <td>
                                <span style="font-size: 12px; color: #475569;"><?= htmlspecialchars($r['technician_name'] ?? 'Assigned Tech') ?></span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 4px;">
                                    <a href="repair-edit.php?id=<?= $r['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm" title="Edit Repair Details">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="<?= $waAlertUrl ?>" target="_blank" class="btn-admin btn-admin-success btn-admin-sm" title="Send WhatsApp Status Update to Customer">
                                        <i class="bi bi-whatsapp"></i> Update
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: New Walk-In Repair Ticket -->
<div class="modal-overlay" id="newRepairModal">
    <div class="modal-box" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="bi bi-wrench text-primary"></i> Create Walk-In Repair Ticket</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="repairs.php" method="POST">
            <input type="hidden" name="action" value="create_ticket">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Name *</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="e.g. Samuel Mutiso" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Customer Phone / WhatsApp *</label>
                        <input type="text" name="customer_phone" class="form-control" placeholder="e.g. +254 712 345 678" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Device Type *</label>
                        <select name="device_type" class="form-control" required>
                            <option value="Laptop">Laptop (Windows / Linux)</option>
                            <option value="MacBook / iMac">Apple MacBook / iMac</option>
                            <option value="Desktop Computer">Desktop PC Tower</option>
                            <option value="Monitor / Display">Monitor / Display</option>
                            <option value="Accessories / Component">Component / Motherboard Only</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand & Model *</label>
                        <input type="text" name="device_brand" class="form-control" placeholder="e.g. HP EliteBook 840 G6" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Serial # / Service Tag</label>
                        <input type="text" name="serial_no" class="form-control" placeholder="e.g. 5CD98129">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assigned Technician</label>
                        <input type="text" name="technician_name" class="form-control" value="Technician James" placeholder="e.g. Technician James">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Issue Description *</label>
                    <textarea name="issue_description" class="form-control" rows="2" placeholder="e.g. Broken screen, won't turn on, liquid spill..." required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Estimated Repair Cost (KSh)</label>
                        <input type="number" step="0.01" name="estimated_cost" class="form-control" placeholder="e.g. 6500" value="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Advance Deposit Paid (KSh)</label>
                        <input type="number" step="0.01" name="advance_paid" class="form-control" placeholder="e.g. 2000" value="0.00">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Initial Status</label>
                    <select name="status" class="form-control">
                        <option value="Received">Received</option>
                        <option value="Diagnosing">Diagnosing</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Waiting for Parts">Waiting for Parts</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-primary"><i class="bi bi-check2"></i> Generate Repair Ticket</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

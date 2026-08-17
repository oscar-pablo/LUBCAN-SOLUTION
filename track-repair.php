<?php
/**
 * Lubcan Technologies - Public Repair Status Tracker & API
 */
require_once __DIR__ . '/config/functions.php';

$db = getDBConnection();

// JSON API endpoint for live AJAX lookup
if (isset($_GET['action']) && $_GET['action'] === 'lookup') {
    header('Content-Type: application/json');
    $ticket = sanitizeInput($_GET['ticket'] ?? '');
    
    if (empty($ticket)) {
        echo json_encode(['success' => false, 'message' => 'Ticket number is required']);
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM repairs WHERE ticket_no = ?");
    $stmt->execute([$ticket]);
    $repair = $stmt->fetch();

    if ($repair) {
        $badge = getRepairStatusBadge($repair['status']);
        echo json_encode([
            'success' => true,
            'repair' => [
                'ticket_no' => $repair['ticket_no'],
                'customer_name' => $repair['customer_name'],
                'device_type' => $repair['device_type'],
                'device_brand' => $repair['device_brand'],
                'device_model' => $repair['device_model'],
                'issue_description' => $repair['issue_description'],
                'diagnostic_notes' => $repair['diagnostic_notes'],
                'estimated_cost' => $repair['estimated_cost'],
                'final_cost' => $repair['final_cost'],
                'advance_paid' => $repair['advance_paid'],
                'status' => $repair['status'],
                'technician_name' => $repair['technician_name'],
                'received_date' => date('d M Y', strtotime($repair['created_at'])),
                'pickup_date' => !empty($repair['pickup_date']) ? date('d M Y', strtotime($repair['pickup_date'])) : 'Pending Diagnosis'
            ],
            'statusBadge' => $badge
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No repair found with ticket ' . $ticket]);
    }
    exit;
}

// Standalone Web View
$searchedTicket = sanitizeInput($_GET['ticket'] ?? '');
$repairData = null;
if (!empty($searchedTicket)) {
    $stmt = $db->prepare("SELECT * FROM repairs WHERE ticket_no = ?");
    $stmt->execute([$searchedTicket]);
    $repairData = $stmt->fetch();
}

$pageTitle = "Track Repair Ticket Status";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <a href="repairs.php">Repairs</a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;">Track Repair Ticket</span>
    </div>

    <!-- Search Card -->
    <div style="background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: var(--shadow-sm); max-width: 760px; margin: 0 auto 36px auto;">
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="width: 50px; height: 50px; background: #eff6ff; color: #2563eb; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 10px;">
                <i class="bi bi-search"></i>
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a;">Track Device Repair Status</h1>
            <p style="font-size: 14px; color: #64748b;">Enter your repair ticket number to view current diagnostic status and technician notes.</p>
        </div>

        <form action="track-repair.php" method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="ticket" class="form-control" placeholder="e.g. LUB-REP-1001" value="<?= htmlspecialchars($searchedTicket) ?>" style="font-weight: 700; text-transform: uppercase; font-size: 15px;" required>
            <button type="submit" class="btn-primary-hero" style="white-space: nowrap; border: none; cursor: pointer; padding: 0 24px;">
                <i class="bi bi-search"></i> Search Ticket
            </button>
        </form>
    </div>

    <!-- Results Display -->
    <?php if (!empty($searchedTicket)): ?>
        <?php if ($repairData): ?>
            <?php
                // Timeline progress index
                $statusSteps = ['Received', 'Diagnosing', 'In Progress', 'Ready for Pickup', 'Delivered / Completed'];
                $currentStepIdx = array_search($repairData['status'], $statusSteps);
                if ($currentStepIdx === false) $currentStepIdx = 1;
            ?>
            <div style="background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 36px; box-shadow: var(--shadow-md); max-width: 860px; margin: 0 auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <span style="font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Ticket Reference</span>
                        <h2 style="font-size: 24px; font-weight: 800; color: #1e3a8a;"><?= htmlspecialchars($repairData['ticket_no']) ?></h2>
                    </div>
                    <div>
                        <?= getRepairStatusBadge($repairData['status']) ?>
                    </div>
                </div>

                <!-- Visual Step Progress Bar -->
                <div style="margin-bottom: 36px;">
                    <div style="display: flex; justify-content: space-between; position: relative;">
                        <?php foreach ($statusSteps as $idx => $step): ?>
                            <?php $isDone = ($idx <= $currentStepIdx); ?>
                            <div style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                <div style="width: 36px; height: 36px; border-radius: 50%; background: <?= $isDone ? '#2563eb' : '#e2e8f0' ?>; color: <?= $isDone ? '#fff' : '#64748b' ?>; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; margin-bottom: 8px;">
                                    <?= $isDone ? '<i class="bi bi-check-lg"></i>' : ($idx + 1) ?>
                                </div>
                                <span style="font-size: 12px; font-weight: 600; color: <?= $isDone ? '#1e3a8a' : '#94a3b8' ?>; text-align: center;"><?= $step ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Repair Details Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div style="background: #f8fafc; padding: 18px; border-radius: 10px; border: 1px solid #e2e8f0;">
                        <h3 style="font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 12px; text-transform: uppercase;">Device & Customer Info</h3>
                        <div style="font-size: 13.5px; display: flex; flex-direction: column; gap: 8px;">
                            <div><strong>Device:</strong> <?= htmlspecialchars($repairData['device_brand']) ?> <?= htmlspecialchars($repairData['device_model'] ?? '') ?> (<?= htmlspecialchars($repairData['device_type']) ?>)</div>
                            <div><strong>Customer:</strong> <?= htmlspecialchars($repairData['customer_name']) ?></div>
                            <div><strong>Date Received:</strong> <?= date('d M Y, h:i A', strtotime($repairData['created_at'])) ?></div>
                            <div><strong>Assigned Tech:</strong> <?= htmlspecialchars($repairData['technician_name'] ?? 'Lead Hardware Tech') ?></div>
                        </div>
                    </div>

                    <div style="background: #f8fafc; padding: 18px; border-radius: 10px; border: 1px solid #e2e8f0;">
                        <h3 style="font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 12px; text-transform: uppercase;">Cost & Payment Summary</h3>
                        <div style="font-size: 13.5px; display: flex; flex-direction: column; gap: 8px;">
                            <div><strong>Estimated Cost:</strong> <?= formatCurrency($repairData['estimated_cost']) ?></div>
                            <div style="color: #15803d;"><strong>Advance Deposit:</strong> <?= formatCurrency($repairData['advance_paid']) ?></div>
                            <div style="color: #b91c1c; font-weight: 700;"><strong>Balance Due:</strong> <?= formatCurrency($repairData['estimated_cost'] - $repairData['advance_paid']) ?></div>
                            <div><strong>Ready Date:</strong> <?= !empty($repairData['pickup_date']) ? date('d M Y', strtotime($repairData['pickup_date'])) : 'In Progress' ?></div>
                        </div>
                    </div>
                </div>

                <!-- Technician Notes Box -->
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 18px; margin-bottom: 24px;">
                    <h3 style="font-size: 14px; font-weight: 700; color: #1e40af; margin-bottom: 6px;"><i class="bi bi-chat-left-text me-1"></i> Technician Diagnostic & Progress Notes:</h3>
                    <p style="font-size: 13.5px; color: #1e3a8a; margin: 0; line-height: 1.5;">
                        <?= !empty($repairData['diagnostic_notes']) ? nl2br(htmlspecialchars($repairData['diagnostic_notes'])) : 'Device has been checked into our service lab and is currently queued for multi-meter board and component diagnostics.' ?>
                    </p>
                </div>

                <!-- WhatsApp Assistance -->
                <div style="text-align: center;">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '+254712345678')) ?>?text=<?= urlencode("Hello Lubcan Repair Team! I am checking on Ticket #{$repairData['ticket_no']} for {$repairData['device_brand']}.") ?>" target="_blank" class="btn-whatsapp-order" style="display: inline-flex; padding: 12px 24px; font-size: 14px;">
                        <i class="bi bi-whatsapp"></i> Chat with Technician Regarding this Ticket
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 36px; text-align: center; color: #991b1b; max-width: 600px; margin: 0 auto;">
                <i class="bi bi-exclamation-triangle" style="font-size: 40px; display: block; margin-bottom: 10px;"></i>
                <h3 style="font-weight: 800; font-size: 20px;">Ticket "<?= htmlspecialchars($searchedTicket) ?>" Not Found</h3>
                <p style="font-size: 14px; margin-top: 6px;">Please double-check your repair receipt or WhatsApp message for the correct ticket number.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

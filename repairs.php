<?php
/**
 * Lubcan Technologies - Dedicated Repair Services & Diagnostic Center
 */
require_once __DIR__ . '/config/functions.php';

$db = getDBConnection();
$msgSuccess = '';
$newTicketNo = '';

// Handle Booking Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'submit_booking') {
    $custName = sanitizeInput($_POST['customer_name'] ?? '');
    $custPhone = sanitizeInput($_POST['customer_phone'] ?? '');
    $custEmail = sanitizeInput($_POST['customer_email'] ?? '');
    $deviceType = sanitizeInput($_POST['device_type'] ?? 'Laptop');
    $deviceBrand = sanitizeInput($_POST['device_brand'] ?? '');
    $deviceModel = sanitizeInput($_POST['device_model'] ?? '');
    $serialNo = sanitizeInput($_POST['serial_no'] ?? '');
    $issueDesc = sanitizeInput($_POST['issue_description'] ?? '');

    if (!empty($custName) && !empty($custPhone) && !empty($issueDesc)) {
        $newTicketNo = generateRepairTicket();
        
        $insertStmt = $db->prepare("INSERT INTO repairs (ticket_no, customer_name, customer_phone, customer_email, device_type, device_brand, device_model, serial_no, issue_description, status, estimated_cost, advance_paid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Received', 0.00, 0.00)");
        $insertStmt->execute([
            $newTicketNo,
            $custName,
            $custPhone,
            $custEmail,
            $deviceType,
            $deviceBrand,
            $deviceModel,
            $serialNo,
            $issueDesc
        ]);

        $msgSuccess = "Your repair diagnostic request has been logged successfully! Ticket Number: <strong>{$newTicketNo}</strong>";
    }
}

$pageTitle = "Computer & Laptop Repair Services";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;">Repair & Technical Diagnostics Center</span>
    </div>

    <!-- Booking Success Alert -->
    <?php if (!empty($msgSuccess)): ?>
        <?php
            $techPhone = getSetting('whatsapp_number', '+254712345678');
            $repairWaMsg = "Hello Lubcan Repair Team! 👋\nI just submitted an online repair booking:\n\n*Ticket #:* {$newTicketNo}\n*Customer:* {$custName}\n*Phone:* {$custPhone}\n*Device:* {$deviceBrand} ({$deviceType})\n*Issue:* {$issueDesc}\n\nPlease advise when I can bring the device or arrange pickup.";
            $repairWaUrl = buildWhatsAppUrl($techPhone, $repairWaMsg);
        ?>
        <div style="background: #ecfdf5; border: 2px solid #10b981; border-radius: 12px; padding: 24px; margin-bottom: 30px; text-align: center;">
            <div style="width: 50px; height: 50px; background: #10b981; color: #fff; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 12px;">
                <i class="bi bi-check2"></i>
            </div>
            <h2 style="font-size: 22px; font-weight: 800; color: #065f46; margin-bottom: 8px;">Repair Ticket Created Successfully!</h2>
            <p style="font-size: 15px; color: #047857; margin-bottom: 16px;"><?= $msgSuccess ?></p>
            
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="<?= $repairWaUrl ?>" target="_blank" class="btn-whatsapp-order" style="padding: 10px 20px; font-size: 14px;">
                    <i class="bi bi-whatsapp"></i> Notify Technician on WhatsApp
                </a>
                <a href="track-repair.php?ticket=<?= urlencode($newTicketNo) ?>" class="btn-admin btn-admin-outline" style="padding: 10px 20px; font-size: 14px;">
                    <i class="bi bi-search"></i> View Live Ticket Timeline
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Header Banner -->
    <div style="background: linear-gradient(135deg, #091224, #1e3a8a); border-radius: 16px; padding: 40px 32px; color: #fff; margin-bottom: 36px; box-shadow: var(--shadow-md);">
        <div style="max-width: 760px;">
            <span class="badge badge-warning text-dark" style="font-size: 12px; margin-bottom: 12px; font-weight: 800;"><i class="bi bi-shield-lock-fill me-1"></i> Certified Repair Technicians</span>
            <h1 style="font-size: 32px; font-weight: 800; line-height: 1.2; margin-bottom: 12px;">Expert Computer, Laptop & Apple MacBook Repairs</h1>
            <p style="font-size: 15px; color: #cbd5e1; line-height: 1.6; margin-bottom: 24px;">
                Fast, professional hardware diagnostics and micro-soldering repairs. We service all major laptop brands: HP, Dell, Lenovo, Apple MacBook, Asus, Acer, and Toshiba with a 90-day warranty.
            </p>
            <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                <a href="#repair-booking-form" class="btn-primary-hero" style="font-size: 14px; padding: 11px 22px;">
                    <i class="bi bi-tools"></i> Book Repair Diagnostic
                </a>
                <a href="track-repair.php" class="btn-track-repair" style="font-size: 14px; padding: 11px 22px;">
                    <i class="bi bi-search"></i> Track Existing Ticket
                </a>
            </div>
        </div>
    </div>

    <!-- Repair Services Breakdown Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; margin-bottom: 48px;">
        <!-- Card 1 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-display"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Screen & Display Replacement</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                Cracked or distorted screens replaced in under 60 minutes. We stock genuine FHD, IPS, 120Hz, and Touchscreen panels for all sizes (13.3", 14.0", 15.6", 17.3").
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> From KSh 4,500 (Free Fitting)
            </div>
        </div>

        <!-- Card 2 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-motherboard"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Chip-Level Logic Board Repair</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                Advanced motherboard troubleshooting: dead machines, shorted MOSFET power rails, BIOS corruptions, and charging controller IC replacements.
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> From KSh 5,000 (Free Diagnostics)
            </div>
        </div>

        <!-- Card 3 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-droplet-half"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Liquid Spill & Corrosion Cleanup</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                Spilled water or coffee? Bring it in immediately! Our ultrasonic PCB cleaning bath removes corrosion and restores damaged circuit traces.
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> Express Emergency Treatment
            </div>
        </div>

        <!-- Card 4 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-battery-charging"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Swollen / Dead Battery Replacement</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                We install genuine, high-health OEM internal and external batteries for HP, Dell, Lenovo, and Apple MacBooks with battery health calibration.
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> 6 Months Replacement Warranty
            </div>
        </div>

        <!-- Card 5 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-speedometer"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">NVMe SSD & RAM Turbo Upgrades</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                Upgrade from slow spinning mechanical drives to Samsung/Kingston NVMe PCIe SSDs. Includes complete 1:1 data cloning and OS optimization.
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> 10x Speed Boot Boost
            </div>
        </div>

        <!-- Card 6 -->
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div class="repair-icon"><i class="bi bi-fan"></i></div>
            <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Overheating & Thermal Overhaul</h3>
            <p style="font-size: 13.5px; color: #64748b; line-height: 1.5; margin-bottom: 14px;">
                Complete cooling fan service, heatsink de-dusting, and application of premium Arctic MX-4 thermal paste to stop thermal throttling and fan noise.
            </p>
            <div style="font-size: 12.5px; color: #2563eb; font-weight: 700;">
                <i class="bi bi-tag-fill me-1"></i> From KSh 1,500
            </div>
        </div>
    </div>

    <!-- Booking Form Section -->
    <div id="repair-booking-form" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 36px; box-shadow: var(--shadow-md); max-width: 840px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 28px;">
            <span class="badge badge-primary" style="font-size: 12px; margin-bottom: 8px;">ONLINE BOOKING</span>
            <h2 style="font-size: 24px; font-weight: 800; color: #0f172a;">Book a Technician Diagnosis / Repair</h2>
            <p style="font-size: 14px; color: #64748b; margin-top: 4px;">Fill out the form below to receive your tracking ticket number.</p>
        </div>

        <form action="repairs.php?action=submit_booking" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="customer_name" class="form-control" placeholder="e.g. Samuel Mutiso" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone / WhatsApp Number *</label>
                    <input type="text" name="customer_phone" class="form-control" placeholder="e.g. +254 712 345 678" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email Address (Optional)</label>
                    <input type="email" name="customer_email" class="form-control" placeholder="e.g. name@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Device Type *</label>
                    <select name="device_type" class="form-control" required>
                        <option value="Laptop">Laptop (HP, Dell, Lenovo, Asus, etc.)</option>
                        <option value="MacBook / iMac">Apple MacBook (Air / Pro) or iMac</option>
                        <option value="Desktop Computer">Desktop PC Tower / Workstation</option>
                        <option value="Monitor / Display">Computer Monitor / Display</option>
                        <option value="Accessories / Component">Motherboard / Part Only</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Device Brand & Model *</label>
                    <input type="text" name="device_brand" class="form-control" placeholder="e.g. HP EliteBook 840 G6" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Serial Number / Service Tag (Optional)</label>
                    <input type="text" name="serial_no" class="form-control" placeholder="e.g. 5CD8920KLM">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Describe the Issue in Detail *</label>
                <textarea name="issue_description" class="form-control" rows="4" placeholder="Please describe what is happening: does it turn on? is the screen broken? did water spill on it? is it freezing or making beep sounds?" required></textarea>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 20px; font-size: 13px; color: #475569;">
                <i class="bi bi-geo-alt-fill text-primary me-1"></i>
                <strong>Drop-Off Location:</strong> Shop #14, Ground Floor, Digital Tech Plaza, Kimathi Street, Nairobi CBD. Free parking & courier drop-off accepted.
            </div>

            <button type="submit" class="btn-primary-hero" style="width: 100%; justify-content: center; font-size: 16px; padding: 14px; border: none; cursor: pointer;">
                <i class="bi bi-check-circle-fill"></i> Submit Repair Request & Get Ticket ID
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Lubcan Technologies - Reseller & Wholesale Program (Application & Info)
 */
require_once __DIR__ . '/config/functions.php';

$db = getDBConnection();
$msgSuccess = '';
$msgError = '';

// Handle Reseller Application Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'apply') {
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $bizName = sanitizeInput($_POST['business_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $idNum = sanitizeInput($_POST['id_number'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if (empty($fullName) || empty($bizName) || empty($phone) || empty($email) || empty($password)) {
        $msgError = "Please fill in all required fields (Full Name, Business Name, Phone, Email, and Password).";
    } elseif (strlen($password) < 6) {
        $msgError = "Password must be at least 6 characters long.";
    } else {
        // Check if email or phone already exists
        $chk = $db->prepare("SELECT id, status FROM resellers WHERE email = ? OR phone = ? LIMIT 1");
        $chk->execute([$email, $phone]);
        $existing = $chk->fetch();

        if ($existing) {
            $msgError = "A wholesale account with this email or phone number already exists (Status: " . ucfirst($existing['status']) . "). If approved, please log in below.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertReseller = $db->prepare("
                INSERT INTO resellers (
                    full_name, business_name, phone, email, password_hash, 
                    id_number, address, credit_limit, notes, status
                ) VALUES (
                    ?, ?, ?, ?, ?, 
                    ?, ?, 50000.00, ?, 'pending'
                )
            ");
            $insertReseller->execute([
                $fullName, $bizName, $phone, $email, $passwordHash,
                $idNum, $address, $notes
            ]);

            $msgSuccess = "Your application to join Lubcan Technologies Wholesale Partner Network has been submitted! Our admin team will review your application and activate your account. You will receive a WhatsApp message once approved.";
        }
    }
}

// Fetch wholesale items preview
$wholesaleProducts = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 AND p.wholesale_price > 0 ORDER BY p.id DESC LIMIT 6")->fetchAll();

$pageTitle = "Wholesale & Reseller Partner Program";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;">Wholesale & Reseller Partner Program</span>
    </div>

    <!-- Success Message -->
    <?php if (!empty($msgSuccess)): ?>
        <?php
            $adminPhone = getSetting('whatsapp_number', '+254712345678');
            $appWaMsg = "Hello Lubcan Technologies Admin! 👋\nI just submitted my Wholesale Reseller Application:\n- Name: {$fullName}\n- Shop: {$bizName}\n- Phone: {$phone}\n- Email: {$email}\n\nPlease review and activate my wholesale account.";
            $appWaUrl = buildWhatsAppUrl($adminPhone, $appWaMsg);
        ?>
        <div style="background: #ecfdf5; border: 2px solid #10b981; border-radius: 12px; padding: 24px; margin-bottom: 28px; text-align: center; color: #065f46;">
            <i class="bi bi-check-circle-fill" style="font-size: 32px; display: block; margin-bottom: 10px; color: #10b981;"></i>
            <h3 style="font-size: 20px; font-weight: 800; margin-bottom: 8px;">Application Submitted Successfully!</h3>
            <p style="font-size: 14px; max-width: 650px; margin: 0 auto 16px auto;"><?= $msgSuccess ?></p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="<?= $appWaUrl ?>" target="_blank" class="btn-whatsapp-order" style="padding: 10px 20px; font-size: 14px;">
                    <i class="bi bi-whatsapp"></i> Notify Admin on WhatsApp for Fast Approval
                </a>
                <a href="reseller-login.php" class="btn-admin btn-admin-outline" style="padding: 10px 20px; font-size: 14px;">
                    <i class="bi bi-box-arrow-in-right"></i> Go to Wholesaler Login
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Error Message -->
    <?php if (!empty($msgError)): ?>
        <div style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 16px; margin-bottom: 28px; text-align: center; color: #991b1b;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($msgError) ?>
        </div>
    <?php endif; ?>

    <!-- Main Hero Banner for Wholesalers -->
    <div style="background: linear-gradient(135deg, #1c1917, #292524); border-radius: 16px; padding: 40px 32px; color: #fff; margin-bottom: 36px; border-left: 6px solid #f97316; box-shadow: var(--shadow-md);">
        <div style="max-width: 820px;">
            <span class="badge badge-warning text-dark" style="font-size: 12px; margin-bottom: 12px; font-weight: 800;"><i class="bi bi-boxes me-1"></i> B2B Wholesale Partner Network</span>
            <h1 style="font-size: 32px; font-weight: 800; line-height: 1.25; margin-bottom: 14px;">Stock Laptops & Replacement Parts at Wholesale Rates</h1>
            <p style="font-size: 15px; color: #d6d3d1; line-height: 1.6; margin-bottom: 24px;">
                Are you an electronics retailer, computer shop owner, or repair technician? Apply below to access exclusive wholesale pricing and <strong>"Pay Later / Credit Ledger"</strong> facilities. Approved partners get dedicated portal access.
            </p>
            <div style="display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
                <a href="#apply-form-section" class="btn-primary-hero" style="font-size: 14px; padding: 12px 24px;">
                    <i class="bi bi-pencil-square"></i> Apply for Wholesaler Account
                </a>
                <a href="reseller-login.php" class="btn-outline-hero" style="font-size: 14px; padding: 12px 24px; background: #2563eb; border-color: #2563eb;">
                    <i class="bi bi-box-arrow-in-right"></i> Wholesaler Portal Login &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Wholesale Program Benefits Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div style="width: 44px; height: 44px; background: #fff7ed; color: #ea580c; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px;">
                <i class="bi bi-percent"></i>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Special Wholesale Pricing</h3>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5;">
                Access heavily discounted trade pricing on laptops, screens, and accessories not visible to ordinary retail buyers.
            </p>
        </div>

        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div style="width: 44px; height: 44px; background: #eff6ff; color: #2563eb; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px;">
                <i class="bi bi-clock-history"></i>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Take Stock & Pay Later</h3>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5;">
                Approved partners receive credit terms (7 to 30 days) to clear balances after selling inventory to their local clients.
            </p>
        </div>

        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div style="width: 44px; height: 44px; background: #ecfdf5; color: #10b981; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px;">
                <i class="bi bi-truck"></i>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Nationwide Dispatch</h3>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5;">
                Fast, insured countrywide dispatch via reputable courier services directly to your workshop or store.
            </p>
        </div>

        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm);">
            <div style="width: 44px; height: 44px; background: #fdf2f8; color: #ec4899; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 14px;">
                <i class="bi bi-shield-check"></i>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Dedicated Partner Portal</h3>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5;">
                Private dashboard to track your live credit limit, invoice history, payment receipts, and wholesale catalog.
            </p>
        </div>
    </div>

    <!-- Application Form Section -->
    <div id="apply-form-section" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 36px; box-shadow: var(--shadow-md); max-width: 800px; margin: 0 auto 40px auto;">
        <div style="text-align: center; margin-bottom: 26px;">
            <span class="badge badge-warning text-dark" style="font-size: 12px; margin-bottom: 6px; font-weight: 800;">WHOLESALE REGISTRATION</span>
            <h2 style="font-size: 24px; font-weight: 800; color: #0f172a;">Apply for Wholesaler Account</h2>
            <p style="font-size: 14px; color: #64748b; margin-top: 4px;">Fill out the form below. Once approved by our team, you can log in to view trade prices and order stock.</p>
        </div>

        <form action="resellers.php?action=apply#apply-form-section" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Full Name (Contact Person) *</label>
                    <input type="text" name="full_name" class="form-control" placeholder="e.g. Kelvin Mwangi" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Shop / Business Name *</label>
                    <input type="text" name="business_name" class="form-control" placeholder="e.g. Nairobi PC Clinic & Spares" required value="<?= htmlspecialchars($_POST['business_name'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Phone / WhatsApp Number *</label>
                    <input type="text" name="phone" class="form-control" placeholder="e.g. +254 722 111 222" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="e.g. kelvin@pcclinic.co.ke" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Create Portal Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Choose a secure password (min 6 chars)" required>
                    <small style="color: #64748b; font-size: 11px;">You will use this password to log in to your Wholesaler Portal once approved.</small>
                </div>
                <div class="form-group">
                    <label class="form-label">National ID / Business Reg Number</label>
                    <input type="text" name="id_number" class="form-control" placeholder="e.g. ID29837461" value="<?= htmlspecialchars($_POST['id_number'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Town & Physical Shop Location *</label>
                <input type="text" name="address" class="form-control" placeholder="e.g. Shop B4, Rahimtulla Trust Bldg, Nairobi CBD" required value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Product Types / Volume Needed</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="e.g. We repair laptops and need screens, chargers, and 5-10 refurbished laptops monthly..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 20px; font-size: 12.5px; color: #475569;">
                <i class="bi bi-info-circle-fill text-primary me-1"></i>
                <strong>Approval Process:</strong> Applications are reviewed within 1-2 hours during working hours. You will receive an approval confirmation via WhatsApp.
            </div>

            <button type="submit" class="btn-primary-hero" style="width: 100%; justify-content: center; font-size: 16px; padding: 14px; border: none; cursor: pointer;">
                <i class="bi bi-send-fill"></i> Submit Wholesaler Application
            </button>

            <div style="text-align: center; margin-top: 20px; font-size: 13.5px; color: #64748b;">
                Already an approved wholesale partner? 
                <a href="reseller-login.php" style="color: #2563eb; font-weight: 700;">Login to Wholesaler Portal &rarr;</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

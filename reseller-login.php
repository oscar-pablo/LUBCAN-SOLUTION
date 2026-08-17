<?php
/**
 * Lubcan Technologies - Dedicated Wholesaler / Reseller Login
 */
require_once __DIR__ . '/config/functions.php';

// If already logged in as reseller, redirect to portal
if (isResellerLoggedIn()) {
    header('Location: reseller-portal.php');
    exit;
}

$errorMessage = '';
$infoMessage = sanitizeInput($_GET['msg'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim(sanitizeInput($_POST['identifier'] ?? '')); // email or phone
    $password = trim($_POST['password'] ?? '');

    if (!empty($identifier) && !empty($password)) {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM resellers WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $reseller = $stmt->fetch();

        if ($reseller && password_verify($password, $reseller['password_hash'])) {
            // Check account status
            if ($reseller['status'] === 'pending') {
                $errorMessage = "Your wholesale account is currently PENDING review and approval by the admin. You will receive a WhatsApp notification once activated.";
            } elseif ($reseller['status'] === 'suspended') {
                $errorMessage = "Your wholesaler access has been suspended/revoked. Please contact Lubcan Technologies management.";
            } elseif ($reseller['status'] === 'rejected') {
                $errorMessage = "Your wholesale application was not approved. Please contact support for further inquiries.";
            } else {
                // Active & Approved!
                $_SESSION['reseller_logged_in'] = true;
                $_SESSION['reseller_id'] = $reseller['id'];
                $_SESSION['reseller_name'] = $reseller['full_name'];
                $_SESSION['reseller_business'] = $reseller['business_name'];
                $_SESSION['reseller_phone'] = $reseller['phone'];
                $_SESSION['reseller_email'] = $reseller['email'];

                header('Location: reseller-portal.php');
                exit;
            }
        } else {
            $errorMessage = "Invalid email/phone or password. Please try again.";
        }
    } else {
        $errorMessage = "Please enter your email/phone and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wholesaler & Reseller Login | Lubcan Technologies</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1c1917, #0f172a); padding: 20px;">

<div style="background: #fff; width: 100%; max-width: 440px; border-radius: 16px; padding: 36px; box-shadow: 0 20px 40px rgba(0,0,0,0.35);">
    <div style="text-align: center; margin-bottom: 24px;">
        <div style="width: 54px; height: 54px; background: linear-gradient(135deg, #f97316, #ea580c); color: #fff; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 12px;">
            <i class="bi bi-boxes"></i>
        </div>
        <h2 style="font-size: 22px; font-weight: 800; color: #0f172a;">Wholesaler Partner Portal</h2>
        <p style="color: #64748b; font-size: 13.5px; margin-top: 4px;">Sign in to view trade prices and manage credit</p>
    </div>

    <?php if (!empty($errorMessage)): ?>
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div><?= htmlspecialchars($errorMessage) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($infoMessage)): ?>
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-info-circle-fill"></i>
            <div><?= htmlspecialchars($infoMessage) ?></div>
        </div>
    <?php endif; ?>

    <form action="reseller-login.php" method="POST">
        <div class="form-group" style="margin-bottom: 16px;">
            <label class="form-label">Email Address or Phone Number *</label>
            <input type="text" name="identifier" class="form-control" placeholder="e.g. kelvin@pcclinic.co.ke or +254722111222" required autofocus value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>">
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>

        <button type="submit" class="btn-primary-hero" style="width: 100%; justify-content: center; padding: 12px; font-size: 15px; border: none; cursor: pointer; border-radius: 8px;">
            <i class="bi bi-box-arrow-in-right"></i> Sign In to Wholesaler Portal
        </button>
    </form>

    <div style="margin-top: 24px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; color: #475569;">
        <div style="font-weight: 700; color: #0f172a; margin-bottom: 4px;"><i class="bi bi-key-fill text-warning me-1"></i> Sample Partner Demo Login:</div>
        <div>Email: <strong>kelvin@pcclinic.co.ke</strong></div>
        <div>Password: <strong>reseller123</strong></div>
    </div>

    <div style="text-align: center; margin-top: 24px; padding-top: 16px; border-top: 1px solid #e2e8f0; font-size: 13px;">
        <div style="color: #64748b; margin-bottom: 8px;">Not yet a registered wholesaler?</div>
        <a href="resellers.php#apply-form-section" style="color: #ea580c; font-weight: 700;">Apply for Wholesaler Account &rarr;</a>
    </div>

    <div style="text-align: center; margin-top: 16px;">
        <a href="index.php" style="color: #64748b; font-size: 12.5px;">
            &larr; Return to Main Store
        </a>
    </div>
</div>

</body>
</html>

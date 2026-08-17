<?php
/**
 * Lubcan Technologies - Dedicated Wholesaler & Reseller Dashboard Portal
 */
require_once __DIR__ . '/config/functions.php';
requireReseller();

$db = getDBConnection();
$resellerId = $_SESSION['reseller_id'];

// Fetch latest reseller account info
$resStmt = $db->prepare("SELECT * FROM resellers WHERE id = ?");
$resStmt->execute([$resellerId]);
$reseller = $resStmt->fetch();

if (!$reseller || $reseller['status'] !== 'active') {
    // If status was changed by admin, force logout
    header('Location: reseller-logout.php');
    exit;
}

// Fetch all credit orders for this reseller
$ordersStmt = $db->prepare("
    SELECT o.*, 
        GROUP_CONCAT(CONCAT(i.quantity, 'x ', i.product_title) SEPARATOR '<br>') as items_summary
    FROM reseller_credit_orders o
    LEFT JOIN reseller_credit_items i ON o.id = i.order_id
    WHERE o.reseller_id = ?
    GROUP BY o.id
    ORDER BY o.id DESC
");
$ordersStmt->execute([$resellerId]);
$orders = $ordersStmt->fetchAll();

// Calculate totals
$totalCredit = array_sum(array_column($orders, 'total_amount'));
$totalPaid = array_sum(array_column($orders, 'paid_amount'));
$totalOwed = array_sum(array_column($orders, 'balance_amount'));
$availableCredit = max(0, $reseller['credit_limit'] - $totalOwed);

// Fetch all available products with wholesale trade pricing
$prodStmt = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = 1 AND p.wholesale_price > 0
    ORDER BY p.id DESC
");
$wholesaleCatalog = $prodStmt->fetchAll();

// Fetch payment logs
$payStmt = $db->prepare("
    SELECT p.*, o.order_no 
    FROM reseller_payments p 
    JOIN reseller_credit_orders o ON p.order_id = o.id 
    WHERE p.reseller_id = ? 
    ORDER BY p.id DESC
");
$payStmt->execute([$resellerId]);
$paymentLogs = $payStmt->fetchAll();

$pageTitle = "Wholesaler Portal - " . $reseller['business_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Lubcan Technologies</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .portal-header {
            background: #0f172a;
            color: #fff;
            padding: 16px 0;
            border-bottom: 3px solid #f97316;
        }
        .portal-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .portal-stat-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            box-shadow: var(--shadow-sm);
        }
    </style>
</head>
<body style="background: #f8fafc;">

<!-- Dedicated Wholesaler Header -->
<header class="portal-header">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="brand-logo" style="color: #fff;">
                <div class="logo-icon"><i class="bi bi-boxes"></i></div>
                <div>LUBCAN <span class="accent" style="color: #f97316;">WHOLESALE</span></div>
            </div>
            <span class="badge badge-warning text-dark" style="font-size: 11px; font-weight: 800;">B2B PARTNER PORTAL</span>
        </div>

        <div style="display: flex; align-items: center; gap: 16px;">
            <div style="text-align: right;">
                <div style="font-weight: 700; font-size: 14px;"><?= htmlspecialchars($reseller['business_name']) ?></div>
                <div style="font-size: 11.5px; color: #94a3b8;"><?= htmlspecialchars($reseller['full_name']) ?></div>
            </div>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '+254712345678')) ?>?text=<?= urlencode("Hello Lubcan Wholesale Desk! Inquiry from {$reseller['business_name']} ({$reseller['full_name']}).") ?>" target="_blank" class="btn-whatsapp-order" style="padding: 8px 14px; font-size: 13px;">
                <i class="bi bi-whatsapp"></i> Wholesale Hotline
            </a>
            <a href="reseller-logout.php" class="btn-admin btn-admin-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2); font-size: 12.5px;">
                <i class="bi bi-box-arrow-right"></i> Sign Out
            </a>
        </div>
    </div>
</header>

<main class="container" style="padding-top: 28px; padding-bottom: 60px;">
    <!-- Welcome Banner -->
    <div style="background: linear-gradient(135deg, #1e3a8a, #0f172a); border-radius: 14px; padding: 24px 28px; color: #fff; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 22px; font-weight: 800; margin-bottom: 4px;">Welcome, <?= htmlspecialchars($reseller['business_name']) ?></h1>
            <p style="color: #cbd5e1; font-size: 13.5px; margin: 0;">Access trade pricing, manage your credit ledger, and request direct bulk parcel dispatches.</p>
        </div>
        <div>
            <span class="badge badge-success" style="font-size: 13px; padding: 6px 14px;">
                <i class="bi bi-patch-check-fill me-1"></i> Verified Wholesale Partner
            </span>
        </div>
    </div>

    <!-- Partner Credit Ledger KPI Cards -->
    <div class="portal-stat-grid">
        <div class="portal-stat-card">
            <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Approved Credit Limit</div>
            <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= formatPrice($reseller['credit_limit']) ?></div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">Maximum allowable credit balance</div>
        </div>

        <div class="portal-stat-card">
            <div style="font-size: 11.5px; font-weight: 700; color: #ef4444; text-transform: uppercase;">Outstanding Debt Balance</div>
            <div style="font-size: 22px; font-weight: 800; color: #ef4444; margin-top: 4px;"><?= formatCurrency($totalOwed) ?></div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">Awaiting payment settlement</div>
        </div>

        <div class="portal-stat-card">
            <div style="font-size: 11.5px; font-weight: 700; color: #10b981; text-transform: uppercase;">Available Credit Remaining</div>
            <div style="font-size: 22px; font-weight: 800; color: #10b981; margin-top: 4px;"><?= formatPrice($availableCredit) ?></div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">You can take up to this amount on credit</div>
        </div>

        <div class="portal-stat-card">
            <div style="font-size: 11.5px; font-weight: 700; color: #2563eb; text-transform: uppercase;">Total Cleared Payments</div>
            <div style="font-size: 22px; font-weight: 800; color: #2563eb; margin-top: 4px;"><?= formatPrice($totalPaid) ?></div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">Lifetime cleared installments</div>
        </div>
    </div>

    <!-- EXCLUSIVE WHOLESALE TRADE CATALOG -->
    <div style="background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 28px; margin-bottom: 36px; box-shadow: var(--shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <div>
                <h2 style="font-size: 19px; font-weight: 800; color: #0f172a;"><i class="bi bi-tag-fill text-primary"></i> Exclusive Wholesale Trade Catalog</h2>
                <p style="font-size: 13px; color: #64748b; margin-top: 2px;">Your special reseller trade prices and current live stock remaining in store.</p>
            </div>
            <div>
                <span class="badge badge-info" style="font-size: 12px; padding: 6px 12px;">
                    <i class="bi bi-shield-lock-fill me-1"></i> Confidential Trade Rates
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product Details</th>
                        <th>Category</th>
                        <th>Item Condition</th>
                        <th>In Store Stock</th>
                        <th style="color: #ea580c;">Your Wholesale Price</th>
                        <th>Normal Retail Price</th>
                        <th style="color: #10b981;">Your Profit Margin</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wholesaleCatalog as $wp): ?>
                        <?php
                            $margin = $wp['selling_price'] - $wp['wholesale_price'];
                            $orderWaMsg = "Hello Lubcan Wholesale Desk! 👋\nPartner Order from *{$reseller['business_name']}* ({$reseller['full_name']}):\n- Item: *{$wp['title']}*\n- Agreed Wholesale Price: " . formatPrice($wp['wholesale_price']) . "\n- Quantity Requested: [Enter Qty]\n- Dispatch to: {$reseller['address']}\n\nPlease confirm availability and dispatch schedule.";
                            $orderWaUrl = buildWhatsAppUrl(getSetting('whatsapp_number', '+254712345678'), $orderWaMsg);
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="<?= htmlspecialchars($wp['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" alt="<?= htmlspecialchars($wp['title']) ?>" style="width: 44px; height: 44px; object-fit: contain; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div>
                                        <strong style="color: #0f172a; font-size: 13.5px;"><?= htmlspecialchars($wp['title']) ?></strong>
                                        <div style="font-size: 11px; color: #64748b;">Brand: <strong><?= htmlspecialchars($wp['brand']) ?></strong></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($wp['category_name']) ?></td>
                            <td><?= getConditionBadge($wp['condition_type']) ?></td>
                            <td><?= getStockBadge($wp['stock_qty'], $wp['min_stock_alert']) ?></td>
                            <td>
                                <strong style="color: #ea580c; font-size: 15px;"><?= formatPrice($wp['wholesale_price']) ?></strong>
                            </td>
                            <td>
                                <span style="color: #94a3b8; text-decoration: line-through;"><?= formatPrice($wp['selling_price']) ?></span>
                            </td>
                            <td>
                                <strong style="color: #10b981; font-size: 14px;">+<?= formatPrice($margin) ?></strong>
                            </td>
                            <td>
                                <a href="<?= $orderWaUrl ?>" target="_blank" class="btn-whatsapp-order" style="padding: 6px 12px; font-size: 12px; white-space: nowrap;">
                                    <i class="bi bi-whatsapp"></i> Order Bulk
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MY CREDIT INVOICES & "PAY LATER" STATEMENT -->
    <div style="background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 28px; margin-bottom: 36px; box-shadow: var(--shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="font-size: 19px; font-weight: 800; color: #0f172a;"><i class="bi bi-receipt text-primary"></i> My Credit / "Pay Later" Invoices</h2>
                <p style="font-size: 13px; color: #64748b; margin-top: 2px;">Track all inventory items collected on credit and your balance payment schedule.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Date Taken</th>
                        <th>Products Collected</th>
                        <th>Total Amount</th>
                        <th>Paid Deposit</th>
                        <th>Balance Due</th>
                        <th>Payment Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8" style="text-align: center; padding: 30px; color: #64748b;">No credit orders issued yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td><strong style="color: #2563eb;"><?= htmlspecialchars($ord['order_no']) ?></strong></td>
                                <td><?= date('d M Y', strtotime($ord['created_at'])) ?></td>
                                <td>
                                    <div style="font-size: 13px; line-height: 1.35;">
                                        <?= $ord['items_summary'] ?? 'Products' ?>
                                    </div>
                                </td>
                                <td><strong><?= formatPrice($ord['total_amount']) ?></strong></td>
                                <td><strong style="color: #10b981;"><?= formatPrice($ord['paid_amount']) ?></strong></td>
                                <td>
                                    <?php if ($ord['balance_amount'] > 0): ?>
                                        <strong style="color: #ef4444; font-size: 14.5px;"><?= formatCurrency($ord['balance_amount']) ?></strong>
                                    <?php else: ?>
                                        <span style="color: #10b981; font-weight: 700;">Cleared (0.00)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-size: 12.5px; font-weight: 600;"><?= date('d M Y', strtotime($ord['due_date'])) ?></span>
                                </td>
                                <td><?= getCreditStatusBadge($ord['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- REPAYMENT RECEIPTS LOG -->
    <div style="background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 28px; box-shadow: var(--shadow-sm);">
        <h2 style="font-size: 19px; font-weight: 800; color: #0f172a; margin-bottom: 4px;"><i class="bi bi-clock-history text-primary"></i> Payment Receipts & Installment Logs</h2>
        <p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">History of all installments cleared via M-Pesa, Cash, and Bank.</p>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Invoice Reference</th>
                        <th>Payment Method</th>
                        <th>Transaction / M-Pesa Reference</th>
                        <th>Amount Paid</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paymentLogs)): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">No payment records logged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($paymentLogs as $pLog): ?>
                            <tr>
                                <td><?= date('d M Y, h:i A', strtotime($pLog['payment_date'])) ?></td>
                                <td><strong><?= htmlspecialchars($pLog['order_no']) ?></strong></td>
                                <td><span class="badge badge-info"><?= htmlspecialchars($pLog['payment_method']) ?></span></td>
                                <td><strong><?= htmlspecialchars($pLog['reference_no'] ?? 'N/A') ?></strong></td>
                                <td><strong style="color: #10b981; font-size: 14px;"><?= formatCurrency($pLog['amount']) ?></strong></td>
                                <td><?= htmlspecialchars($pLog['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<footer class="footer-bottom" style="background: #fff; border-top: 1px solid #e2e8f0; text-align: center; padding: 20px; font-size: 13px; color: #64748b;">
    Lubcan Technologies Wholesaler Partner Network &bull; Need help? Call: <strong><?= htmlspecialchars(getSetting('contact_phone', '+254 712 345 678')) ?></strong>
</footer>

</body>
</html>

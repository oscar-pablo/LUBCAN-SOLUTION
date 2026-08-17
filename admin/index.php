<?php
/**
 * Lubcan Technologies - Admin Dashboard (Premium Redesign)
 */
$pageTitle  = "Dashboard";
$pageHeader = "Business Overview";
require_once __DIR__ . '/includes/admin-header.php';

$db = getDBConnection();

// 1. Inventory & Capital / Profit Metrics
$inventoryStats = $db->query("
    SELECT 
        COUNT(*) as total_products,
        SUM(stock_qty) as total_units_in_stock,
        SUM(buying_price * stock_qty) as total_capital_invested,
        SUM(selling_price * stock_qty) as total_retail_value,
        SUM((selling_price - buying_price) * stock_qty) as expected_retail_profit,
        SUM(wholesale_price * stock_qty) as total_wholesale_value,
        SUM((wholesale_price - buying_price) * stock_qty) as expected_wholesale_profit
    FROM products WHERE is_active = 1
")->fetch();

// 2. Reseller Credit Metrics
$resellerStats = $db->query("
    SELECT 
        COUNT(*) as total_credit_orders,
        SUM(total_amount) as total_credit_given,
        SUM(paid_amount) as total_debt_collected,
        SUM(balance_amount) as total_debt_outstanding
    FROM reseller_credit_orders
")->fetch();

// 3. Realized Sales & Profits
$salesStats = $db->query("
    SELECT 
        COUNT(*) as total_sales_count,
        SUM(total_buying_cost) as total_cost_sold,
        SUM(total_selling_amount) as total_revenue_realized,
        SUM(total_profit) as total_profit_realized
    FROM sales_transactions
")->fetch();

// 4. Repair Stats
$repairStats = $db->query("
    SELECT 
        COUNT(*) as total_repairs,
        SUM(CASE WHEN status IN ('Received', 'Diagnosing', 'In Progress', 'Waiting for Parts') THEN 1 ELSE 0 END) as active_repairs,
        SUM(CASE WHEN status = 'Ready for Pickup' THEN 1 ELSE 0 END) as ready_repairs,
        SUM(final_cost) as total_repair_revenue
    FROM repairs
")->fetch();

// 5. Pending Wholesale Applicants
$pendingResellers = $db->query("SELECT COUNT(*) FROM resellers WHERE status = 'pending'")->fetchColumn();
$activeResellers  = $db->query("SELECT COUNT(*) FROM resellers WHERE status = 'active'")->fetchColumn();

// 6. Low Stock Products
$lowStockItems = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock_qty <= p.min_stock_alert AND p.is_active = 1 
    ORDER BY p.stock_qty ASC 
    LIMIT 6
")->fetchAll();

// 7. Outstanding Reseller Debts
$unpaidOrders = $db->query("
    SELECT o.*, r.full_name as reseller_name, r.business_name, r.phone as reseller_phone 
    FROM reseller_credit_orders o 
    JOIN resellers r ON o.reseller_id = r.id 
    WHERE o.balance_amount > 0 
    ORDER BY o.due_date ASC 
    LIMIT 5
")->fetchAll();

// 8. Recent Repair Tickets
$recentRepairs = $db->query("
    SELECT * FROM repairs ORDER BY id DESC LIMIT 5
")->fetchAll();

// Quick calculations
$capitalInvested = (float)($inventoryStats['total_capital_invested'] ?? 0);
$retailProfit    = (float)($inventoryStats['expected_retail_profit'] ?? 0);
$debtOwed        = (float)($resellerStats['total_debt_outstanding'] ?? 0);
$netProfit       = (float)($salesStats['total_profit_realized'] ?? 0);

// Profit margin %
$profitPct = $capitalInvested > 0 ? round(($retailProfit / $capitalInvested) * 100, 1) : 0;
?>

<!-- ══════════════════════════════════════════════════════
     WELCOME BANNER
══════════════════════════════════════════════════════ -->
<div style="background: linear-gradient(135deg, #0d1117, #0f2147); border-radius: 16px; padding: 28px 32px; color: #fff; margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; position: relative; overflow: hidden;">
    <!-- Decorative circles -->
    <div style="position:absolute; right:-40px; top:-40px; width:200px; height:200px; background: rgba(249,115,22,0.08); border-radius: 50%;"></div>
    <div style="position:absolute; right:60px; top:20px; width:100px; height:100px; background: rgba(37,99,235,0.1); border-radius: 50%;"></div>

    <div style="position: relative; z-index: 1;">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <div style="width: 8px; height: 8px; background: #22c55e; border-radius: 50%; box-shadow: 0 0 8px #22c55e;"></div>
            <span style="font-size: 12px; color: #6b7280; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;">System Online</span>
        </div>
        <h1 style="font-size: 26px; font-weight: 900; letter-spacing: -0.5px; margin-bottom: 6px;">
            Good <?= (date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening')) ?>, <?= htmlspecialchars(explode(' ', $_SESSION['admin_full_name'] ?? 'Admin')[0]) ?> 👋
        </h1>
        <p style="color: #6b7280; font-size: 13.5px;">
            <?= date('l, F j, Y') ?> &bull; Here's your business performance snapshot.
        </p>
    </div>

    <div style="display: flex; gap: 10px; flex-wrap: wrap; position: relative; z-index: 1;">
        <a href="product-add.php" class="btn-admin btn-admin-orange">
            <i class="bi bi-plus-lg"></i> Add Product
        </a>
        <a href="sales.php" class="btn-admin btn-admin-success">
            <i class="bi bi-cart-check-fill"></i> Record Sale
        </a>
        <a href="../index.php" target="_blank" class="btn-admin btn-admin-outline" style="background:rgba(255,255,255,0.08); border-color:rgba(255,255,255,0.15); color:#fff;">
            <i class="bi bi-eye"></i> Live Store
        </a>
    </div>
</div>

<!-- Pending Wholesaler Alert -->
<?php if ($pendingResellers > 0): ?>
<div class="admin-alert admin-alert-warning" style="border-radius: 12px; padding: 14px 18px; margin-bottom: 18px;">
    <div style="width:36px;height:36px;background:#fef3c7;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">⏳</div>
    <div style="flex:1;">
        <strong><?= (int)$pendingResellers ?> wholesale application<?= $pendingResellers > 1 ? 's' : '' ?> awaiting approval</strong>
        <div style="font-size:12px;margin-top:2px;color:#92400e;">New reseller registrations need your review before they can access the wholesale portal.</div>
    </div>
    <a href="resellers.php?status=pending" class="btn-admin btn-admin-warning btn-admin-sm" style="flex-shrink:0;">
        <i class="bi bi-eye"></i> Review Now
    </a>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════
     TOP KPI ROW
══════════════════════════════════════════════════════ -->
<div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="kpi-card blue">
        <div class="kpi-content">
            <div class="kpi-title">Capital Invested</div>
            <div class="kpi-value"><?= formatPrice($capitalInvested) ?></div>
            <div class="kpi-meta">
                <i class="bi bi-boxes" style="color:#2563eb;"></i>
                <?= (int)($inventoryStats['total_units_in_stock'] ?? 0) ?> units &bull; <?= (int)$inventoryStats['total_products'] ?> SKUs
            </div>
        </div>
        <div class="kpi-icon blue"><i class="bi bi-wallet2"></i></div>
    </div>

    <div class="kpi-card green">
        <div class="kpi-content">
            <div class="kpi-title">Projected Retail Profit</div>
            <div class="kpi-value" style="color:var(--green);"><?= formatPrice($retailProfit) ?></div>
            <div class="kpi-meta">
                <span class="kpi-delta up"><i class="bi bi-arrow-up-short"></i><?= $profitPct ?>%</span>
                profit margin on cost
            </div>
        </div>
        <div class="kpi-icon green"><i class="bi bi-graph-up-arrow"></i></div>
    </div>

    <div class="kpi-card red">
        <div class="kpi-content">
            <div class="kpi-title">Reseller Credit Owed</div>
            <div class="kpi-value" style="color:var(--red);"><?= formatPrice($debtOwed) ?></div>
            <div class="kpi-meta">
                <i class="bi bi-people" style="color:var(--red);"></i>
                <?= (int)$activeResellers ?> active wholesale partners
            </div>
        </div>
        <div class="kpi-icon red"><i class="bi bi-clock-history"></i></div>
    </div>

    <div class="kpi-card purple">
        <div class="kpi-content">
            <div class="kpi-title">Realized Net Profit</div>
            <div class="kpi-value" style="color:var(--purple);"><?= formatPrice($netProfit) ?></div>
            <div class="kpi-meta">
                <i class="bi bi-receipt" style="color:var(--purple);"></i>
                From <?= (int)$salesStats['total_sales_count'] ?> completed sales
            </div>
        </div>
        <div class="kpi-icon purple"><i class="bi bi-piggy-bank"></i></div>
    </div>

    <div class="kpi-card orange">
        <div class="kpi-content">
            <div class="kpi-title">Active Repairs</div>
            <div class="kpi-value" style="color:var(--orange);"><?= (int)$repairStats['active_repairs'] ?></div>
            <div class="kpi-meta">
                <i class="bi bi-bell" style="color:var(--orange);"></i>
                <?= (int)$repairStats['ready_repairs'] ?> ready for pickup
            </div>
        </div>
        <div class="kpi-icon orange"><i class="bi bi-tools"></i></div>
    </div>

    <div class="kpi-card teal">
        <div class="kpi-content">
            <div class="kpi-title">Wholesale Partners</div>
            <div class="kpi-value" style="color:var(--teal);"><?= (int)$activeResellers ?></div>
            <div class="kpi-meta">
                <?php if ($pendingResellers > 0): ?>
                    <span class="badge badge-warning" style="font-size:10px;"><?= $pendingResellers ?> Pending</span>
                <?php else: ?>
                    <i class="bi bi-check-circle" style="color:var(--teal);"></i> All accounts active
                <?php endif; ?>
            </div>
        </div>
        <div class="kpi-icon teal"><i class="bi bi-people-fill"></i></div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     INVENTORY VALUATION BREAKDOWN
══════════════════════════════════════════════════════ -->
<div class="section-label"><i class="bi bi-bar-chart-fill" style="color:#f97316;"></i> Inventory Valuation & Profit Tiers</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; margin-bottom: 22px;">
    <!-- Cost Basis -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:var(--text-m);">Buying Cost (Cost Basis)</span>
            <div style="width:34px;height:34px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;color:#374151;">📦</div>
        </div>
        <div style="font-size:22px;font-weight:800;color:var(--text-h);margin-bottom:6px;"><?= formatCurrency($capitalInvested) ?></div>
        <div style="font-size:12px;color:var(--text-m);">Capital locked in physical stock</div>
        <div class="mini-progress" style="margin-top:10px;"><div class="mini-progress-fill" style="width:100%;background:#e2e8f0;"></div></div>
    </div>

    <!-- Wholesale Tier -->
    <div style="background:#fff; border:1px solid #fed7aa; border-radius:14px; padding:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#ea580c;">Wholesale Tier</span>
            <div style="width:34px;height:34px;background:#fff7ed;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;">🤝</div>
        </div>
        <div style="font-size:22px;font-weight:800;color:#9a3412;margin-bottom:4px;"><?= formatCurrency($inventoryStats['total_wholesale_value'] ?? 0) ?></div>
        <div style="font-size:12px;color:#c2410c;">
            Profit at wholesale: <strong><?= formatCurrency($inventoryStats['expected_wholesale_profit'] ?? 0) ?></strong>
        </div>
        <div class="mini-progress" style="margin-top:10px;">
            <?php $wPct = $capitalInvested > 0 ? min(100, round((float)($inventoryStats['total_wholesale_value'] ?? 0) / $capitalInvested * 70)) : 0; ?>
            <div class="mini-progress-fill" style="width:<?= $wPct ?>%;background:linear-gradient(90deg,#f97316,#fb923c);"></div>
        </div>
    </div>

    <!-- Retail Tier -->
    <div style="background:#fff; border:1px solid #a7f3d0; border-radius:14px; padding:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#059669;">Retail Tier</span>
            <div style="width:34px;height:34px;background:#ecfdf5;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;">🏪</div>
        </div>
        <div style="font-size:22px;font-weight:800;color:#065f46;margin-bottom:4px;"><?= formatCurrency($inventoryStats['total_retail_value'] ?? 0) ?></div>
        <div style="font-size:12px;color:#047857;">
            Profit at retail: <strong><?= formatCurrency($inventoryStats['expected_retail_profit'] ?? 0) ?></strong>
        </div>
        <div class="mini-progress" style="margin-top:10px;">
            <?php $rPct = $capitalInvested > 0 ? min(100, round((float)($inventoryStats['total_retail_value'] ?? 0) / $capitalInvested * 65)) : 0; ?>
            <div class="mini-progress-fill" style="width:<?= $rPct ?>%;background:linear-gradient(90deg,#10b981,#34d399);"></div>
        </div>
    </div>

    <!-- Repairs Revenue -->
    <div style="background:#fff; border:1px solid #bfdbfe; border-radius:14px; padding:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#1d4ed8;">Workshop Revenue</span>
            <div style="width:34px;height:34px;background:#eff6ff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;">🔧</div>
        </div>
        <div style="font-size:22px;font-weight:800;color:#1e3a8a;margin-bottom:4px;"><?= formatCurrency($repairStats['total_repair_revenue'] ?? 0) ?></div>
        <div style="font-size:12px;color:#1d4ed8;">
            <?= (int)$repairStats['total_repairs'] ?> total repair jobs &bull; <?= (int)$repairStats['active_repairs'] ?> in progress
        </div>
        <div class="mini-progress" style="margin-top:10px;">
            <div class="mini-progress-fill" style="width:<?= $repairStats['active_repairs'] > 0 ? min(100, (int)$repairStats['active_repairs'] * 15) : 0 ?>%;background:linear-gradient(90deg,#2563eb,#60a5fa);"></div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     TWO-COLUMN: LOW STOCK + RESELLER DEBTS
══════════════════════════════════════════════════════ -->
<div class="section-label"><i class="bi bi-exclamation-triangle-fill" style="color:#f59e0b;"></i> Alerts & Actions Required</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 20px;">

    <!-- Low Stock Card -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <div>
                <div class="admin-card-title">
                    <span style="width:28px;height:28px;background:#fffbeb;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:14px;">⚠️</span>
                    Low Stock Alerts
                </div>
                <div class="admin-card-subtitle">Items at or below reorder threshold</div>
            </div>
            <a href="products.php" class="btn-admin btn-admin-outline btn-admin-sm">Manage All</a>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Stock</th>
                        <th>Cost</th>
                        <th>Adjust</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lowStockItems)): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:28px;color:var(--green);">
                                <i class="bi bi-check-circle-fill" style="font-size:22px;display:block;margin-bottom:6px;"></i>
                                All stock levels healthy!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lowStockItems as $item): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;color:var(--text-h);font-size:13px;"><?= htmlspecialchars(mb_substr($item['title'], 0, 30)) ?>...</div>
                                <div style="font-size:11px;color:var(--text-m);"><?= htmlspecialchars($item['brand']) ?></div>
                            </td>
                            <td>
                                <span id="stock-badge-container-<?= $item['id'] ?>">
                                    <?= getStockBadge($item['stock_qty'], $item['min_stock_alert']) ?>
                                </span>
                            </td>
                            <td><span style="font-weight:700;color:var(--text-h);"><?= formatPrice($item['buying_price']) ?></span></td>
                            <td>
                                <div class="stock-adjust-group">
                                    <button class="btn-stock-adj minus" data-product-id="<?= $item['id'] ?>" data-action="minus">−</button>
                                    <span class="stock-qty-display" id="stock-display-<?= $item['id'] ?>"><?= $item['stock_qty'] ?></span>
                                    <button class="btn-stock-adj plus" data-product-id="<?= $item['id'] ?>" data-action="plus">+</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reseller Debts Card -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <div>
                <div class="admin-card-title">
                    <span style="width:28px;height:28px;background:#fef2f2;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:14px;">💳</span>
                    Outstanding Credit Balances
                </div>
                <div class="admin-card-subtitle">Reseller "Pay Later" debt summary</div>
            </div>
            <a href="resellers.php" class="btn-admin btn-admin-outline btn-admin-sm">View Ledger</a>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Reseller</th>
                        <th>Balance</th>
                        <th>Due</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($unpaidOrders)): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:28px;color:var(--green);">
                                <i class="bi bi-check-circle-fill" style="font-size:22px;display:block;margin-bottom:6px;"></i>
                                No outstanding debts!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($unpaidOrders as $order): ?>
                        <?php
                            $reminderMsg = "Hello {$order['reseller_name']} ({$order['business_name']}),\nPayment reminder from Lubcan Technologies.\nInvoice #{$order['order_no']} — Balance: " . formatCurrency($order['balance_amount']) . "\nDue: {$order['due_date']}\nPlease settle via M-Pesa or Bank. Thank you!";
                            $reminderWaUrl = buildWhatsAppUrl($order['reseller_phone'], $reminderMsg);
                            $isOverdue = strtotime($order['due_date']) < time();
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;color:var(--text-h);font-size:13px;"><?= htmlspecialchars($order['reseller_name']) ?></div>
                                <div style="font-size:11px;color:var(--text-m);"><?= htmlspecialchars($order['business_name']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight:800;color:var(--red);font-size:14px;"><?= formatCurrency($order['balance_amount']) ?></div>
                                <div style="font-size:11px;color:var(--text-m);">Paid: <?= formatPrice($order['paid_amount']) ?></div>
                            </td>
                            <td>
                                <span style="font-size:12px;font-weight:600;color:<?= $isOverdue ? 'var(--red)' : 'var(--text-b)' ?>;">
                                    <?= $isOverdue ? '⚠️ ' : '' ?><?= date('d M', strtotime($order['due_date'])) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;">
                                    <a href="reseller-ledger.php?id=<?= $order['reseller_id'] ?>" class="btn-admin btn-admin-primary btn-admin-sm" title="View Ledger"><i class="bi bi-file-text"></i></a>
                                    <a href="<?= $reminderWaUrl ?>" target="_blank" class="btn-whatsapp-order" style="padding:5px 10px;font-size:12px;" title="Send WhatsApp Reminder"><i class="bi bi-whatsapp"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     RECENT REPAIR TICKETS
══════════════════════════════════════════════════════ -->
<div class="section-label"><i class="bi bi-tools" style="color:#2563eb;"></i> Recent Repair Workshop Tickets</div>

<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <div class="admin-card-title">
                <span style="width:28px;height:28px;background:#eff6ff;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:14px;">🔧</span>
                Repair Service Tickets
            </div>
            <div class="admin-card-subtitle">Last 5 repair jobs logged in the workshop</div>
        </div>
        <a href="repairs.php" class="btn-admin btn-admin-primary btn-admin-sm">
            <i class="bi bi-grid"></i> All Tickets
        </a>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Customer</th>
                    <th>Device</th>
                    <th>Issue</th>
                    <th>Est. Cost</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentRepairs)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-m);">No repair tickets yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentRepairs as $rep): ?>
                    <tr>
                        <td><strong style="color:var(--blue);font-family:monospace;"><?= htmlspecialchars($rep['ticket_no']) ?></strong></td>
                        <td>
                            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($rep['customer_name']) ?></div>
                            <div style="font-size:11px;color:var(--text-m);"><?= htmlspecialchars($rep['customer_phone']) ?></div>
                        </td>
                        <td style="font-size:13px;"><?= htmlspecialchars($rep['device_brand']) ?> <?= htmlspecialchars($rep['device_model'] ?? '') ?></td>
                        <td><span style="font-size:12.5px;color:var(--text-m);"><?= htmlspecialchars(mb_substr($rep['issue_description'], 0, 45)) ?>...</span></td>
                        <td>
                            <strong style="color:var(--text-h);"><?= formatCurrency($rep['estimated_cost']) ?></strong>
                            <div style="font-size:11px;color:var(--green);">Deposit: <?= formatPrice($rep['advance_paid']) ?></div>
                        </td>
                        <td><?= getRepairStatusBadge($rep['status']) ?></td>
                        <td>
                            <a href="repair-edit.php?id=<?= $rep['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm">
                                <i class="bi bi-pencil"></i> Update
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Quick Navigation Shortcuts -->
<div class="section-label" style="margin-top:6px;"><i class="bi bi-lightning-fill" style="color:#f59e0b;"></i> Quick Actions</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(180px, 1fr));gap:12px;margin-bottom:24px;">
    <?php
    $shortcuts = [
        ['href'=>'product-add.php',   'icon'=>'bi-plus-square-fill', 'label'=>'Add New Product',   'color'=>'#2563eb', 'bg'=>'#eff6ff'],
        ['href'=>'sales.php',         'icon'=>'bi-cart-check-fill',  'label'=>'Record a Sale',      'color'=>'#10b981', 'bg'=>'#ecfdf5'],
        ['href'=>'repairs.php',       'icon'=>'bi-tools',            'label'=>'Manage Repairs',     'color'=>'#f97316', 'bg'=>'#fff7ed'],
        ['href'=>'resellers.php',     'icon'=>'bi-people-fill',      'label'=>'Wholesalers',        'color'=>'#8b5cf6', 'bg'=>'#f5f3ff'],
        ['href'=>'products.php',      'icon'=>'bi-boxes',            'label'=>'Product Inventory',  'color'=>'#0d9488', 'bg'=>'#f0fdfa'],
        ['href'=>'settings.php',      'icon'=>'bi-gear-fill',        'label'=>'Store Settings',     'color'=>'#374151', 'bg'=>'#f9fafb'],
    ];
    foreach ($shortcuts as $s): ?>
    <a href="<?= $s['href'] ?>" style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:16px;display:flex;align-items:center;gap:12px;box-shadow:var(--shadow-xs);transition:all 0.18s;font-weight:600;font-size:13px;color:var(--text-h);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow-md)';" onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow-xs)';">
        <div style="width:38px;height:38px;border-radius:9px;background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">
            <i class="bi <?= $s['icon'] ?>"></i>
        </div>
        <?= $s['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

<?php
/**
 * Lubcan Technologies - Sales & Profit/Loss Management
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$msg = '';
$msgError = '';

// Handle Record Direct Sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_sale') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $customerType = sanitizeInput($_POST['customer_type'] ?? 'Retail');
    $customerName = sanitizeInput($_POST['customer_name'] ?? 'Walk-in Customer');
    $customerPhone = sanitizeInput($_POST['customer_phone'] ?? '');
    $customSellPrice = (float)($_POST['selling_price'] ?? 0);
    $paymentMethod = sanitizeInput($_POST['payment_method'] ?? 'Cash');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if ($productId <= 0 || $quantity <= 0) {
        $msgError = "Please select a valid product and quantity.";
    } else {
        $pStmt = $db->prepare("SELECT * FROM products WHERE id = ?");
        $pStmt->execute([$productId]);
        $prod = $pStmt->fetch();

        if (!$prod) {
            $msgError = "Product not found.";
        } elseif ($prod['stock_qty'] < $quantity) {
            $msgError = "Insufficient stock! Only {$prod['stock_qty']} units left in store.";
        } else {
            $unitBuying = (float)$prod['buying_price'];
            $unitSelling = ($customSellPrice > 0) ? $customSellPrice : ($customerType === 'Wholesale' ? (float)$prod['wholesale_price'] : (float)$prod['selling_price']);
            
            $totalCost = $unitBuying * $quantity;
            $totalRevenue = $unitSelling * $quantity;
            $totalProfit = $totalRevenue - $totalCost;

            $receiptNo = generateReceiptNumber();

            // 1. Insert Sales Transaction
            $saleStmt = $db->prepare("
                INSERT INTO sales_transactions (
                    receipt_no, customer_type, customer_name, customer_phone, 
                    total_buying_cost, total_selling_amount, total_profit, payment_method, notes
                ) VALUES (
                    ?, ?, ?, ?, 
                    ?, ?, ?, ?, ?
                )
            ");
            $saleStmt->execute([
                $receiptNo, $customerType, $customerName, $customerPhone,
                $totalCost, $totalRevenue, $totalProfit, $paymentMethod, $notes
            ]);
            $saleId = $db->lastInsertId();

            // 2. Insert Sales Item
            $itemStmt = $db->prepare("
                INSERT INTO sales_items (
                    sale_id, product_id, product_title, quantity, 
                    unit_buying_price, unit_selling_price, subtotal_profit, subtotal_amount
                ) VALUES (
                    ?, ?, ?, ?, 
                    ?, ?, ?, ?
                )
            ");
            $itemStmt->execute([
                $saleId, $productId, $prod['title'], $quantity,
                $unitBuying, $unitSelling, $totalProfit, $totalRevenue
            ]);

            // 3. Deduct Stock from Inventory
            $newStock = $prod['stock_qty'] - $quantity;
            $updStock = $db->prepare("UPDATE products SET stock_qty = ? WHERE id = ?");
            $updStock->execute([$newStock, $productId]);

            $msg = "Sale completed! Receipt #{$receiptNo} issued. {$quantity}x {$prod['title']} deducted from stock. Realized Profit: " . formatCurrency($totalProfit);
        }
    }
}

// Fetch sales with items
$sales = $db->query("
    SELECT s.*, 
        GROUP_CONCAT(CONCAT(i.quantity, 'x ', i.product_title) SEPARATOR '<br>') as items_summary
    FROM sales_transactions s
    LEFT JOIN sales_items i ON s.id = i.sale_id
    GROUP BY s.id
    ORDER BY s.id DESC
")->fetchAll();

// Calculate Profit & Loss KPI totals
$totalRevenue = array_sum(array_column($sales, 'total_selling_amount'));
$totalCost = array_sum(array_column($sales, 'total_buying_cost'));
$totalProfit = array_sum(array_column($sales, 'total_profit'));
$grossMarginPct = ($totalRevenue > 0) ? round(($totalProfit / $totalRevenue) * 100, 1) : 0;

// Fetch active products for Sale Modal
$saleProducts = $db->query("SELECT id, title, brand, stock_qty, buying_price, wholesale_price, selling_price FROM products WHERE is_active = 1 AND stock_qty > 0 ORDER BY title ASC")->fetchAll();

$pageTitle = "Sales & Profit Tracking";
$pageHeader = "Sales Transactions & Profit / Loss Statement";
require_once __DIR__ . '/includes/admin-header.php';
?>

<!-- Alerts -->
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

<!-- Profit & Loss Summary Cards -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-title">Total Sales Revenue</div>
            <div class="kpi-value"><?= formatPrice($totalRevenue) ?></div>
            <div class="kpi-subtitle">From <?= count($sales) ?> transactions</div>
        </div>
        <div class="kpi-icon blue"><i class="bi bi-cash-stack"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Cost of Goods Sold (COGS)</div>
            <div class="kpi-value" style="color: #64748b;"><?= formatPrice($totalCost) ?></div>
            <div class="kpi-subtitle">Original buying cost of sold items</div>
        </div>
        <div class="kpi-icon orange"><i class="bi bi-box-arrow-left"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Total Net Realized Profit</div>
            <div class="kpi-value" style="color: #10b981;"><?= formatPrice($totalProfit) ?></div>
            <div class="kpi-subtitle">Gross Profit Margin: <strong><?= $grossMarginPct ?>%</strong></div>
        </div>
        <div class="kpi-icon green"><i class="bi bi-graph-up-arrow"></i></div>
    </div>
</div>

<!-- Sales Transactions Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-journal-check text-primary"></i> Completed Sales & Profit Log
        </div>
        <button type="button" class="btn-admin btn-admin-success" data-admin-modal="recordSaleModal">
            <i class="bi bi-cart-plus-fill"></i> Record Walk-In / Direct Sale
        </button>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Items Sold</th>
                    <th>Buying Cost</th>
                    <th>Selling Amount</th>
                    <th>Realized Profit</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sales)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 40px; color: #64748b;">No sales transactions recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($sales as $s): ?>
                        <tr>
                            <td><strong style="color: #2563eb;"><?= htmlspecialchars($s['receipt_no']) ?></strong></td>
                            <td><?= date('d M Y, h:i A', strtotime($s['created_at'])) ?></td>
                            <td>
                                <div><strong><?= htmlspecialchars($s['customer_name']) ?></strong></div>
                                <span class="badge badge-light" style="background: #f1f5f9; font-size: 10.5px;"><?= htmlspecialchars($s['customer_type']) ?></span>
                            </td>
                            <td>
                                <div style="font-size: 13px; line-height: 1.35;">
                                    <?= $s['items_summary'] ?? 'Items' ?>
                                </div>
                            </td>
                            <td>
                                <span style="color: #64748b; font-weight: 600;"><?= formatPrice($s['total_buying_cost']) ?></span>
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 14.5px;"><?= formatPrice($s['total_selling_amount']) ?></strong>
                            </td>
                            <td>
                                <strong style="color: #10b981; font-size: 14.5px;">+<?= formatPrice($s['total_profit']) ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= htmlspecialchars($s['payment_method']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Record Walk-In / Direct Sale -->
<div class="modal-overlay" id="recordSaleModal">
    <div class="modal-box" style="max-width: 650px;">
        <div class="modal-header">
            <h3><i class="bi bi-cart-check text-success"></i> Record Direct Sale & Calculate Profit</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="sales.php" method="POST">
            <input type="hidden" name="action" value="record_sale">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Product from Store Inventory *</label>
                    <select name="product_id" id="sale_product_select" class="form-control" required onchange="handleSaleProductChange()">
                        <option value="">-- Choose Product --</option>
                        <?php foreach ($saleProducts as $sp): ?>
                            <option value="<?= $sp['id'] ?>" 
                                data-buying="<?= $sp['buying_price'] ?>" 
                                data-wholesale="<?= $sp['wholesale_price'] ?>" 
                                data-retail="<?= $sp['selling_price'] ?>" 
                                data-stock="<?= $sp['stock_qty'] ?>">
                                <?= htmlspecialchars($sp['title']) ?> (In Store: <?= $sp['stock_qty'] ?> | Cost: <?= formatPrice($sp['buying_price']) ?> | Retail: <?= formatPrice($sp['selling_price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sale Type *</label>
                        <select name="customer_type" id="sale_customer_type" class="form-control" required onchange="handleSaleProductChange()">
                            <option value="Retail">Retail Walk-in Customer</option>
                            <option value="Wholesale">Wholesale Reseller Cash Sale</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Quantity Sold *</label>
                        <input type="number" name="quantity" id="sale_qty" class="form-control" value="1" min="1" required oninput="recalcSaleMargin()">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Selling Price / Unit (KSh) *</label>
                        <input type="number" step="0.01" name="selling_price" id="sale_unit_price" class="form-control" required oninput="recalcSaleMargin()" style="font-weight: 800; font-size: 15px;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="Cash">Cash</option>
                            <option value="M-Pesa">M-Pesa</option>
                            <option value="Card">Credit / Debit Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Name</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Walk-in Customer" value="Walk-in Customer">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Customer Phone (Optional)</label>
                        <input type="text" name="customer_phone" class="form-control" placeholder="e.g. +254 712 345 678">
                    </div>
                </div>

                <!-- Live Profit / Loss Calculation Box -->
                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                        <span>Total Revenue:</span>
                        <strong id="sale_calc_revenue" style="color: #0f172a;">KSh 0.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                        <span>Buying Cost (COGS):</span>
                        <strong id="sale_calc_cost" style="color: #64748b;">KSh 0.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 15px; color: #065f46; font-weight: 800; padding-top: 6px; border-top: 1px solid #6ee7b7;">
                        <span>Realized Net Profit from this Sale:</span>
                        <span id="sale_calc_profit">KSh 0.00</span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Sale Notes / Warranty Serial Numbers</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g. Serial: 5CD8923KL">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-success">
                    <i class="bi bi-check2-circle"></i> Complete Sale & Deduct Inventory
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentProductBuyingPrice = 0;

function handleSaleProductChange() {
    const sel = document.getElementById('sale_product_select');
    const custType = document.getElementById('sale_customer_type').value;
    const selectedOption = sel.options[sel.selectedIndex];

    if (!selectedOption || !selectedOption.value) return;

    currentProductBuyingPrice = parseFloat(selectedOption.getAttribute('data-buying')) || 0;
    const retailPrice = parseFloat(selectedOption.getAttribute('data-retail')) || 0;
    const wholesalePrice = parseFloat(selectedOption.getAttribute('data-wholesale')) || 0;

    const unitPriceEl = document.getElementById('sale_unit_price');
    if (custType === 'Wholesale') {
        unitPriceEl.value = wholesalePrice;
    } else {
        unitPriceEl.value = retailPrice;
    }

    recalcSaleMargin();
}

function recalcSaleMargin() {
    const qty = parseFloat(document.getElementById('sale_qty').value) || 0;
    const sellPrice = parseFloat(document.getElementById('sale_unit_price').value) || 0;

    const totalRevenue = qty * sellPrice;
    const totalCost = qty * currentProductBuyingPrice;
    const totalProfit = totalRevenue - totalCost;

    document.getElementById('sale_calc_revenue').textContent = 'KSh ' + totalRevenue.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('sale_calc_cost').textContent = 'KSh ' + totalCost.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('sale_calc_profit').textContent = 'KSh ' + totalProfit.toLocaleString('en-US', { minimumFractionDigits: 2 });
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

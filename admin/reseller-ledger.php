<?php
/**
 * Lubcan Technologies - Detailed Reseller Account Statement & "Pay Later" Ledger
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$resellerId = (int)($_GET['id'] ?? 0);

$resellerStmt = $db->prepare("SELECT * FROM resellers WHERE id = ?");
$resellerStmt->execute([$resellerId]);
$reseller = $resellerStmt->fetch();

if (!$reseller) {
    header('Location: resellers.php');
    exit;
}

$msg = '';
$msgError = '';

// ACTION 1: Issue Stock on Credit (Pay Later Order)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue_credit_order') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 1);
    $customWholesalePrice = (float)($_POST['unit_wholesale_price'] ?? 0);
    $downPayment = (float)($_POST['down_payment'] ?? 0);
    $dueDate = sanitizeInput($_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days')));
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if ($productId <= 0 || $qty <= 0) {
        $msgError = "Please select a valid product and quantity.";
    } else {
        // Fetch product details
        $pStmt = $db->prepare("SELECT * FROM products WHERE id = ?");
        $pStmt->execute([$productId]);
        $prod = $pStmt->fetch();

        if (!$prod) {
            $msgError = "Selected product does not exist.";
        } elseif ($prod['stock_qty'] < $qty) {
            $msgError = "Insufficient inventory stock! Available in store: {$prod['stock_qty']} units.";
        } else {
            $unitBuying = (float)$prod['buying_price'];
            $unitWholesale = ($customWholesalePrice > 0) ? $customWholesalePrice : (float)$prod['wholesale_price'];
            $totalAmount = $unitWholesale * $qty;
            $balance = max(0, $totalAmount - $downPayment);
            $status = ($balance == 0) ? 'Fully Paid' : (($downPayment > 0) ? 'Partially Paid' : 'Pending');

            $orderNo = generateCreditOrderNumber();

            // 1. Insert Credit Order
            $orderStmt = $db->prepare("INSERT INTO reseller_credit_orders (order_no, reseller_id, total_amount, paid_amount, balance_amount, status, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $orderStmt->execute([$orderNo, $resellerId, $totalAmount, $downPayment, $balance, $status, $dueDate, $notes]);
            $orderId = $db->lastInsertId();

            // 2. Insert Order Item
            $itemStmt = $db->prepare("INSERT INTO reseller_credit_items (order_id, product_id, product_title, quantity, unit_buying_price, unit_wholesale_price, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $itemStmt->execute([$orderId, $productId, $prod['title'], $qty, $unitBuying, $unitWholesale, $totalAmount]);

            // 3. Deduct Stock from Product Inventory!
            $newStock = $prod['stock_qty'] - $qty;
            $stockUpdate = $db->prepare("UPDATE products SET stock_qty = ? WHERE id = ?");
            $stockUpdate->execute([$newStock, $productId]);

            // 4. If Down payment was made, log initial payment
            if ($downPayment > 0) {
                $payStmt = $db->prepare("INSERT INTO reseller_payments (order_id, reseller_id, amount, payment_method, reference_no, notes) VALUES (?, ?, ?, 'M-Pesa', 'DOWNPAYMENT', 'Initial deposit upon stock collection')");
                $payStmt->execute([$orderId, $resellerId, $downPayment]);
            }

            $msg = "Stock successfully issued on credit! {$qty}x {$prod['title']} deducted from store inventory. Invoice #{$orderNo} generated.";
        }
    }
}

// ACTION 2: Record Repayment / Installment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $payAmount = (float)($_POST['payment_amount'] ?? 0);
    $payMethod = sanitizeInput($_POST['payment_method'] ?? 'M-Pesa');
    $refNo = sanitizeInput($_POST['reference_no'] ?? '');
    $payNotes = sanitizeInput($_POST['payment_notes'] ?? '');

    if ($orderId <= 0 || $payAmount <= 0) {
        $msgError = "Invalid order or payment amount.";
    } else {
        $oStmt = $db->prepare("SELECT * FROM reseller_credit_orders WHERE id = ? AND reseller_id = ?");
        $oStmt->execute([$orderId, $resellerId]);
        $order = $oStmt->fetch();

        if (!$order) {
            $msgError = "Credit order not found.";
        } else {
            $newPaid = (float)$order['paid_amount'] + $payAmount;
            $newBalance = max(0, (float)$order['total_amount'] - $newPaid);
            $newStatus = ($newBalance <= 0) ? 'Fully Paid' : 'Partially Paid';

            // Update order
            $updOrder = $db->prepare("UPDATE reseller_credit_orders SET paid_amount = ?, balance_amount = ?, status = ? WHERE id = ?");
            $updOrder->execute([$newPaid, $newBalance, $newStatus, $orderId]);

            // Record payment log
            $insPay = $db->prepare("INSERT INTO reseller_payments (order_id, reseller_id, amount, payment_method, reference_no, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $insPay->execute([$orderId, $resellerId, $payAmount, $payMethod, $refNo, $payNotes]);

            $msg = "Payment of " . formatCurrency($payAmount) . " recorded successfully for Invoice #{$order['order_no']}!";
        }
    }
}

// Fetch all credit orders for this reseller with items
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

// Calculate totals for reseller summary
$totalCredit = array_sum(array_column($orders, 'total_amount'));
$totalPaid = array_sum(array_column($orders, 'paid_amount'));
$totalOwed = array_sum(array_column($orders, 'balance_amount'));

// Fetch available products with stock for the modal form
$availableProducts = $db->query("SELECT id, title, brand, stock_qty, wholesale_price FROM products WHERE is_active = 1 AND stock_qty > 0 ORDER BY title ASC")->fetchAll();

// Fetch payment history logs
$payLogs = $db->prepare("SELECT p.*, o.order_no FROM reseller_payments p JOIN reseller_credit_orders o ON p.order_id = o.id WHERE p.reseller_id = ? ORDER BY p.id DESC");
$payLogs->execute([$resellerId]);
$paymentsHistory = $payLogs->fetchAll();

$pageTitle = "Reseller Ledger - " . $reseller['business_name'];
$pageHeader = "Reseller Account Statement & Credit Ledger";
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

<!-- Reseller Profile Header & Debt Summary Card -->
<div class="admin-card">
    <div class="admin-card-body">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px;">
            <div>
                <span class="badge badge-warning text-dark" style="font-size: 11px; margin-bottom: 6px; font-weight: 800;">WHOLESALE PARTNER LEDGER</span>
                <h2 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 4px;"><?= htmlspecialchars($reseller['business_name']) ?></h2>
                <div style="font-size: 13.5px; color: #64748b; display: flex; gap: 16px; flex-wrap: wrap;">
                    <span><i class="bi bi-person-fill text-primary"></i> <?= htmlspecialchars($reseller['full_name']) ?></span>
                    <span><i class="bi bi-telephone-fill text-success"></i> <?= htmlspecialchars($reseller['phone']) ?></span>
                    <span><i class="bi bi-geo-alt-fill text-danger"></i> <?= htmlspecialchars($reseller['address'] ?? 'N/A') ?></span>
                    <span><i class="bi bi-card-heading text-secondary"></i> <?= htmlspecialchars($reseller['id_number'] ?? 'N/A') ?></span>
                </div>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="btn-admin btn-admin-primary" data-admin-modal="issueStockModal">
                    <i class="bi bi-cart-plus-fill"></i> Issue Products on Credit
                </button>
                <?php
                    $stmtText = "Hello {$reseller['full_name']} ({$reseller['business_name']}),\nHere is your Lubcan Technologies account balance statement:\n- Total Invoiced: " . formatCurrency($totalCredit) . "\n- Total Payments Cleared: " . formatCurrency($totalPaid) . "\n- Current Outstanding Balance Due: " . formatCurrency($totalOwed) . "\n\nPlease let us know when making your next installment. Thank you!";
                    $stmtWaUrl = buildWhatsAppUrl($reseller['phone'], $stmtText);
                ?>
                <a href="<?= $stmtWaUrl ?>" target="_blank" class="btn-admin btn-admin-success">
                    <i class="bi bi-whatsapp"></i> Send Statement on WhatsApp
                </a>
                <a href="resellers.php" class="btn-admin btn-admin-outline">&larr; Back to Directory</a>
            </div>
        </div>

        <!-- Financial KPI Cards for Reseller -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 24px; padding-top: 20px; border-top: 1px solid #f1f5f9;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Approved Credit Limit</div>
                <div style="font-size: 18px; font-weight: 800; color: #0f172a;"><?= formatPrice($reseller['credit_limit']) ?></div>
            </div>

            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #2563eb; text-transform: uppercase;">Total Credit Issued</div>
                <div style="font-size: 18px; font-weight: 800; color: #1e3a8a;"><?= formatPrice($totalCredit) ?></div>
            </div>

            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #10b981; text-transform: uppercase;">Total Amount Cleared</div>
                <div style="font-size: 18px; font-weight: 800; color: #065f46;"><?= formatPrice($totalPaid) ?></div>
            </div>

            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #ef4444; text-transform: uppercase;">Outstanding Debt Balance</div>
                <div style="font-size: 20px; font-weight: 800; color: #991b1b;"><?= formatCurrency($totalOwed) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Invoices & Credit Orders Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-receipt text-primary"></i> Credit Invoices & "Pay Later" Transactions (<?= count($orders) ?> Orders)
        </div>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Date Issued</th>
                    <th>Items Taken on Credit</th>
                    <th>Total Invoiced</th>
                    <th>Paid Deposit</th>
                    <th>Balance Due</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="9" style="text-align: center; padding: 40px; color: #64748b;">No credit orders recorded for this reseller yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td><strong style="color: #2563eb;"><?= htmlspecialchars($ord['order_no']) ?></strong></td>
                            <td><?= date('d M Y', strtotime($ord['created_at'])) ?></td>
                            <td>
                                <div style="font-size: 13px; line-height: 1.4;">
                                    <?= $ord['items_summary'] ?? 'Items' ?>
                                </div>
                                <?php if (!empty($ord['notes'])): ?>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;"><em>Note: <?= htmlspecialchars($ord['notes']) ?></em></div>
                                <?php endif; ?>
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
                            <td>
                                <?php if ($ord['balance_amount'] > 0): ?>
                                    <button type="button" class="btn-admin btn-admin-success btn-admin-sm" onclick="openPaymentModal(<?= $ord['id'] ?>, '<?= $ord['order_no'] ?>', <?= $ord['balance_amount'] ?>)">
                                        <i class="bi bi-cash-stack"></i> Pay
                                    </button>
                                <?php else: ?>
                                    <span class="badge badge-success"><i class="bi bi-check2-all"></i> Paid</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Repayment History Logs -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-clock-history text-primary"></i> Repayment & Installment Payment Receipts Log
        </div>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Receipt Date</th>
                    <th>Invoice Ref</th>
                    <th>Payment Method</th>
                    <th>Reference / M-Pesa Code</th>
                    <th>Amount Paid</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paymentsHistory)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">No payment records logged yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($paymentsHistory as $pay): ?>
                        <tr>
                            <td><?= date('d M Y, h:i A', strtotime($pay['payment_date'])) ?></td>
                            <td><strong><?= htmlspecialchars($pay['order_no']) ?></strong></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($pay['payment_method']) ?></span></td>
                            <td><strong><?= htmlspecialchars($pay['reference_no'] ?? 'N/A') ?></strong></td>
                            <td><strong style="color: #10b981; font-size: 14px;"><?= formatCurrency($pay['amount']) ?></strong></td>
                            <td><?= htmlspecialchars($pay['notes'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal 1: Issue Stock on Credit -->
<div class="modal-overlay" id="issueStockModal">
    <div class="modal-box" style="max-width: 650px;">
        <div class="modal-header">
            <h3><i class="bi bi-box-seam text-primary"></i> Issue Stock on Credit (Pay Later)</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="reseller-ledger.php?id=<?= $resellerId ?>" method="POST">
            <input type="hidden" name="action" value="issue_credit_order">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Product from Inventory *</label>
                    <select name="product_id" id="credit_product_select" class="form-control" required onchange="updateProductWholesalePrice()">
                        <option value="">-- Choose Product --</option>
                        <?php foreach ($availableProducts as $ap): ?>
                            <option value="<?= $ap['id'] ?>" data-wholesale="<?= $ap['wholesale_price'] ?>" data-stock="<?= $ap['stock_qty'] ?>">
                                <?= htmlspecialchars($ap['title']) ?> (In Store: <?= $ap['stock_qty'] ?> | Wholesale: <?= formatPrice($ap['wholesale_price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Quantity to Issue *</label>
                        <input type="number" name="quantity" id="credit_qty" class="form-control" value="1" min="1" required oninput="recalcCreditTotal()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Unit Wholesale Price (KSh) *</label>
                        <input type="number" step="0.01" name="unit_wholesale_price" id="credit_unit_price" class="form-control" required oninput="recalcCreditTotal()">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Down Payment / Deposit (Optional)</label>
                        <input type="number" step="0.01" name="down_payment" id="credit_deposit" class="form-control" value="0.00" oninput="recalcCreditTotal()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Due Date *</label>
                        <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
                    </div>
                </div>

                <!-- Live Calculations Summary -->
                <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 14px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                        <span>Total Invoiced:</span>
                        <strong id="credit_calc_total">KSh 0.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 14px; color: #991b1b; font-weight: 800; padding-top: 6px; border-top: 1px solid #fdba74;">
                        <span>Remaining Balance to be Paid Later:</span>
                        <span id="credit_calc_balance">KSh 0.00</span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Order Notes / Specific Serial Numbers</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Dispatched via Modern Coast Shuttle to client shop."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-primary">
                    <i class="bi bi-check-circle"></i> Issue Stock & Deduct Inventory
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Record Repayment / Installment -->
<div class="modal-overlay" id="recordPaymentModal">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="bi bi-cash-coin text-success"></i> Record Repayment Installment</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="reseller-ledger.php?id=<?= $resellerId ?>" method="POST">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="order_id" id="pay_modal_order_id">
            <div class="modal-body">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 16px;">
                    <div>Invoice: <strong id="pay_modal_invoice_no" style="color: #2563eb;"></strong></div>
                    <div>Remaining Balance: <strong id="pay_modal_balance" style="color: #ef4444;"></strong></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Amount (KSh) *</label>
                    <input type="number" step="0.01" name="payment_amount" id="pay_modal_amount_input" class="form-control" required style="font-weight: 800; font-size: 16px; color: #10b981;">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="M-Pesa">M-Pesa</option>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer / EFT</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reference / Receipt #</label>
                        <input type="text" name="reference_no" class="form-control" placeholder="e.g. SJE9812934">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Notes</label>
                    <input type="text" name="payment_notes" class="form-control" placeholder="e.g. Cleared installment 2 of 3">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-success">
                    <i class="bi bi-check2-circle"></i> Save Payment Record
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updateProductWholesalePrice() {
    const sel = document.getElementById('credit_product_select');
    const selectedOption = sel.options[sel.selectedIndex];
    const wholesale = selectedOption.getAttribute('data-wholesale') || 0;
    document.getElementById('credit_unit_price').value = wholesale;
    recalcCreditTotal();
}

function recalcCreditTotal() {
    const qty = parseFloat(document.getElementById('credit_qty').value) || 0;
    const price = parseFloat(document.getElementById('credit_unit_price').value) || 0;
    const deposit = parseFloat(document.getElementById('credit_deposit').value) || 0;

    const total = qty * price;
    const balance = Math.max(0, total - deposit);

    document.getElementById('credit_calc_total').textContent = 'KSh ' + total.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('credit_calc_balance').textContent = 'KSh ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 });
}

function openPaymentModal(orderId, orderNo, balance) {
    document.getElementById('pay_modal_order_id').value = orderId;
    document.getElementById('pay_modal_invoice_no').textContent = orderNo;
    document.getElementById('pay_modal_balance').textContent = 'KSh ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 });
    document.getElementById('pay_modal_amount_input').value = balance;
    document.getElementById('recordPaymentModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

<?php
/**
 * Lubcan Technologies - Reseller Partners Directory & Account Approvals
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$msg = sanitizeInput($_GET['msg'] ?? '');
$msgError = '';

// ACTION 1: Approve / Accept Wholesaler Application
if (isset($_GET['action']) && $_GET['action'] === 'approve' && isset($_GET['id'])) {
    $resellerId = (int)$_GET['id'];
    $creditLimit = (float)($_POST['approved_credit_limit'] ?? 50000);
    
    $appStmt = $db->prepare("UPDATE resellers SET status = 'active', credit_limit = ? WHERE id = ?");
    $appStmt->execute([$creditLimit, $resellerId]);
    
    header("Location: resellers.php?msg=Wholesaler account approved and activated with KSh " . number_format($creditLimit) . " credit limit!");
    exit;
}

// ACTION 2: Revoke / Suspend Wholesaler Access
if (isset($_GET['action']) && $_GET['action'] === 'revoke' && isset($_GET['id'])) {
    $resellerId = (int)$_GET['id'];
    $revStmt = $db->prepare("UPDATE resellers SET status = 'suspended' WHERE id = ?");
    $revStmt->execute([$resellerId]);
    
    header("Location: resellers.php?msg=Wholesaler access has been revoked/suspended.");
    exit;
}

// ACTION 3: Re-activate Suspended Wholesaler
if (isset($_GET['action']) && $_GET['action'] === 'reactivate' && isset($_GET['id'])) {
    $resellerId = (int)$_GET['id'];
    $actStmt = $db->prepare("UPDATE resellers SET status = 'active' WHERE id = ?");
    $actStmt->execute([$resellerId]);
    
    header("Location: resellers.php?msg=Wholesaler account has been re-activated successfully!");
    exit;
}

// ACTION 4: Remove / Delete Wholesaler
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $resellerId = (int)$_GET['id'];
    // Check if there are active credit balances
    $chkDebt = $db->prepare("SELECT SUM(balance_amount) FROM reseller_credit_orders WHERE reseller_id = ?");
    $chkDebt->execute([$resellerId]);
    $debt = (float)$chkDebt->fetchColumn();

    if ($debt > 0) {
        $msgError = "Cannot delete wholesaler with outstanding unpaid debt of " . formatCurrency($debt) . ". Please clear the ledger or suspend access instead.";
    } else {
        $delStmt = $db->prepare("DELETE FROM resellers WHERE id = ?");
        $delStmt->execute([$resellerId]);
        header("Location: resellers.php?msg=Wholesaler account removed successfully.");
        exit;
    }
}

// ACTION 5: Add Wholesaler Directly (Admin Form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_reseller_admin') {
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $bizName = sanitizeInput($_POST['business_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? 'reseller123';
    $idNum = sanitizeInput($_POST['id_number'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $creditLimit = (float)($_POST['credit_limit'] ?? 50000);
    $status = sanitizeInput($_POST['status'] ?? 'active');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if (!empty($fullName) && !empty($bizName) && !empty($phone) && !empty($email)) {
        $chk = $db->prepare("SELECT id FROM resellers WHERE email = ? OR phone = ?");
        $chk->execute([$email, $phone]);
        if ($chk->fetch()) {
            $msgError = "A wholesaler with this email or phone number already exists.";
        } else {
            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $db->prepare("
                INSERT INTO resellers (
                    full_name, business_name, phone, email, password_hash, 
                    id_number, address, credit_limit, notes, status
                ) VALUES (
                    ?, ?, ?, ?, ?, 
                    ?, ?, ?, ?, ?
                )
            ");
            $ins->execute([$fullName, $bizName, $phone, $email, $passHash, $idNum, $address, $creditLimit, $notes, $status]);
            header('Location: resellers.php?msg=New wholesaler added and configured successfully!');
            exit;
        }
    } else {
        $msgError = "Please fill in all required fields.";
    }
}

// Filter Status
$filterStatus = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

$sql = "
    SELECT 
        r.*, 
        COALESCE(SUM(o.balance_amount), 0) as total_balance_owed,
        COALESCE(SUM(o.total_amount), 0) as total_credit_issued,
        COALESCE(SUM(o.paid_amount), 0) as total_amount_paid,
        COUNT(o.id) as order_count
    FROM resellers r
    LEFT JOIN reseller_credit_orders o ON r.id = o.reseller_id
    WHERE 1=1
";
$params = [];

if (!empty($filterStatus)) {
    $sql .= " AND r.status = ?";
    $params[] = $filterStatus;
}

if (!empty($search)) {
    $sql .= " AND (r.full_name LIKE ? OR r.business_name LIKE ? OR r.phone LIKE ? OR r.email LIKE ?)";
    $sw = "%$search%";
    $params[] = $sw;
    $params[] = $sw;
    $params[] = $sw;
    $params[] = $sw;
}

$sql .= " GROUP BY r.id ORDER BY (r.status = 'pending') DESC, total_balance_owed DESC, r.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$resellers = $stmt->fetchAll();

// Counts for KPI tabs
$statusCounts = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_count
    FROM resellers
")->fetch();

$pageTitle = "Wholesaler & Reseller Accounts";
$pageHeader = "Wholesalers & Reseller Account Management";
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

<!-- Pending Approval Warning Banner (If Any) -->
<?php if ($statusCounts['pending_count'] > 0): ?>
    <div style="background: #fffbeb; border: 2px solid #f59e0b; border-radius: 10px; padding: 16px 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 38px; height: 38px; background: #f59e0b; color: #fff; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <strong style="color: #92400e; font-size: 15px;">You have <?= (int)$statusCounts['pending_count'] ?> pending wholesaler application(s) awaiting approval!</strong>
                <div style="color: #b45309; font-size: 12.5px;">Review their details below and accept or reject their requests.</div>
            </div>
        </div>
        <a href="resellers.php?status=pending" class="btn-admin btn-admin-warning btn-admin-sm">
            <i class="bi bi-eye"></i> View Pending Applications
        </a>
    </div>
<?php endif; ?>

<!-- Top Stat Row -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-title">Active Wholesalers</div>
            <div class="kpi-value" style="color: #10b981;"><?= (int)$statusCounts['active_count'] ?> Approved</div>
            <div class="kpi-subtitle">Can log in to portal & order on credit</div>
        </div>
        <div class="kpi-icon green"><i class="bi bi-patch-check-fill"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Pending Applications</div>
            <div class="kpi-value" style="color: #f59e0b;"><?= (int)$statusCounts['pending_count'] ?> Pending</div>
            <div class="kpi-subtitle">Awaiting admin review</div>
        </div>
        <div class="kpi-icon orange"><i class="bi bi-person-plus-fill"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-title">Revoked / Suspended</div>
            <div class="kpi-value" style="color: #ef4444;"><?= (int)$statusCounts['suspended_count'] ?> Users</div>
            <div class="kpi-subtitle">Access locked</div>
        </div>
        <div class="kpi-icon red"><i class="bi bi-slash-circle-fill"></i></div>
    </div>
</div>

<!-- Controls & Filter Tabs Bar -->
<div class="admin-card">
    <div class="admin-card-body" style="padding: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <!-- Filter Tabs -->
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                <a href="resellers.php" class="btn-admin <?= empty($filterStatus) ? 'btn-admin-primary' : 'btn-admin-outline' ?>">
                    All (<?= (int)$statusCounts['total'] ?>)
                </a>
                <a href="resellers.php?status=pending" class="btn-admin <?= ($filterStatus === 'pending') ? 'btn-admin-warning' : 'btn-admin-outline' ?>">
                    Pending Review (<?= (int)$statusCounts['pending_count'] ?>)
                </a>
                <a href="resellers.php?status=active" class="btn-admin <?= ($filterStatus === 'active') ? 'btn-admin-success' : 'btn-admin-outline' ?>">
                    Active (<?= (int)$statusCounts['active_count'] ?>)
                </a>
                <a href="resellers.php?status=suspended" class="btn-admin <?= ($filterStatus === 'suspended') ? 'btn-admin-danger' : 'btn-admin-outline' ?>">
                    Revoked (<?= (int)$statusCounts['suspended_count'] ?>)
                </a>
            </div>

            <!-- Search and Add -->
            <div style="display: flex; gap: 10px; align-items: center;">
                <form action="resellers.php" method="GET" style="display: flex; gap: 6px;">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                    <input type="text" name="search" class="form-control" placeholder="Search name, phone, shop..." value="<?= htmlspecialchars($search) ?>" style="font-size: 13px; padding: 6px 12px;">
                    <button type="submit" class="btn-admin btn-admin-outline"><i class="bi bi-search"></i></button>
                </form>
                <button type="button" class="btn-admin btn-admin-primary" data-admin-modal="addResellerModal">
                    <i class="bi bi-plus-circle-fill"></i> Add Wholesaler
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Wholesalers Table Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-people-fill text-primary"></i> Wholesaler Directory (<?= count($resellers) ?> Partners)
        </div>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Reseller / Business Name</th>
                    <th>Contact Info</th>
                    <th>Town & Location</th>
                    <th>Credit Limit</th>
                    <th>Outstanding Debt</th>
                    <th>Status</th>
                    <th>Admin Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($resellers)): ?>
                    <tr><td colspan="7" style="text-align: center; padding: 40px; color: #64748b;">No wholesalers found in this category.</td></tr>
                <?php else: ?>
                    <?php foreach ($resellers as $r): ?>
                        <?php
                            $hasDebt = $r['total_balance_owed'] > 0;
                            $portalUrl = "http://" . $_SERVER['HTTP_HOST'] . "/lubcantechnologies/reseller-login.php";
                            
                            // WhatsApp welcome message on approval
                            $approvalWaMsg = "Congratulations {$r['full_name']}! 🎉\nYour wholesale partner account for *{$r['business_name']}* has been APPROVED at Lubcan Technologies.\n\n- Approved Credit Limit: " . formatPrice($r['credit_limit']) . "\n- Wholesaler Portal Login: {$portalUrl}\n- Username/Email: {$r['email']}\n\nYou can now sign in to view exclusive trade prices and request stock on credit. Welcome aboard!";
                            $approvalWaUrl = buildWhatsAppUrl($r['phone'], $approvalWaMsg);
                        ?>
                        <tr style="<?= ($r['status'] === 'pending') ? 'background: #fffdf5;' : '' ?>">
                            <td>
                                <div>
                                    <strong style="color: #0f172a; font-size: 14px;"><?= htmlspecialchars($r['business_name']) ?></strong>
                                </div>
                                <div style="font-size: 11.5px; color: #64748b;">
                                    Contact: <strong><?= htmlspecialchars($r['full_name']) ?></strong>
                                    <?php if (!empty($r['id_number'])): ?>
                                        &bull; ID: <?= htmlspecialchars($r['id_number']) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($r['notes'])): ?>
                                    <div style="font-size: 11px; color: #b45309; margin-top: 2px;"><em>Note: <?= htmlspecialchars($r['notes']) ?></em></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><i class="bi bi-telephone-fill text-success me-1"></i> <?= htmlspecialchars($r['phone']) ?></div>
                                <div style="font-size: 11.5px; color: #64748b;"><i class="bi bi-envelope-fill text-primary me-1"></i> <?= htmlspecialchars($r['email']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($r['address'] ?? 'N/A') ?></td>
                            <td><strong><?= formatPrice($r['credit_limit']) ?></strong></td>
                            <td>
                                <?php if ($hasDebt): ?>
                                    <strong style="color: #ef4444; font-size: 14px;"><?= formatCurrency($r['total_balance_owed']) ?></strong>
                                <?php else: ?>
                                    <span style="color: #10b981; font-weight: 700;">Cleared (0.00)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= getResellerStatusBadge($r['status']) ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <!-- ACCEPT / APPROVE BUTTON -->
                                        <button type="button" class="btn-admin btn-admin-success btn-admin-sm" onclick="openApprovalModal(<?= $r['id'] ?>, '<?= addslashes($r['full_name']) ?>', '<?= addslashes($r['business_name']) ?>', <?= $r['credit_limit'] ?>)" title="Accept & Approve Application">
                                            <i class="bi bi-check-lg"></i> Accept
                                        </button>
                                        <a href="resellers.php?action=revoke&id=<?= $r['id'] ?>" class="btn-admin btn-admin-danger btn-admin-sm" title="Reject Application" onclick="return confirm('Reject this wholesale application?');">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </a>
                                    <?php elseif ($r['status'] === 'active'): ?>
                                        <a href="reseller-ledger.php?id=<?= $r['id'] ?>" class="btn-admin btn-admin-primary btn-admin-sm" title="View Credit Ledger">
                                            <i class="bi bi-journal-text"></i> Ledger
                                        </a>
                                        <a href="<?= $approvalWaUrl ?>" target="_blank" class="btn-admin btn-admin-success btn-admin-sm" title="Send Login Credentials via WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                        <!-- REVOKE BUTTON -->
                                        <a href="resellers.php?action=revoke&id=<?= $r['id'] ?>" class="btn-admin btn-admin-danger btn-admin-sm" title="Revoke Wholesaler Access" onclick="return confirm('Revoke wholesale portal access for this partner?');">
                                            <i class="bi bi-slash-circle"></i> Revoke
                                        </a>
                                    <?php elseif ($r['status'] === 'suspended'): ?>
                                        <a href="reseller-ledger.php?id=<?= $r['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm" title="View Credit Ledger">
                                            <i class="bi bi-journal-text"></i> Ledger
                                        </a>
                                        <!-- REACTIVATE BUTTON -->
                                        <a href="resellers.php?action=reactivate&id=<?= $r['id'] ?>" class="btn-admin btn-admin-success btn-admin-sm" title="Re-activate Wholesaler Access" onclick="return confirm('Re-activate wholesale portal access for this partner?');">
                                            <i class="bi bi-check2-circle"></i> Restore
                                        </a>
                                    <?php endif; ?>

                                    <!-- REMOVE / DELETE BUTTON -->
                                    <a href="resellers.php?action=delete&id=<?= $r['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm" style="color: #ef4444;" title="Delete User" onclick="return confirm('Are you sure you want to completely remove this user?');">
                                        <i class="bi bi-trash"></i>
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

<!-- Modal 1: Approve / Accept Wholesaler Application -->
<div class="modal-overlay" id="approvalModal">
    <div class="modal-box" style="max-width: 520px;">
        <div class="modal-header">
            <h3><i class="bi bi-check-circle text-success"></i> Approve Wholesaler Application</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form id="approvalForm" action="" method="POST">
            <div class="modal-body">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 16px;">
                    <div>Applicant: <strong id="app_modal_name" style="color: #0f172a;"></strong></div>
                    <div>Shop: <strong id="app_modal_business" style="color: #2563eb;"></strong></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Set Approved Credit Limit (KSh) *</label>
                    <input type="number" step="1000" name="approved_credit_limit" id="app_modal_limit" class="form-control" value="50000" required style="font-weight: 800; font-size: 16px; color: #10b981;">
                    <small style="color: #64748b; font-size: 11px;">Maximum amount of stock this partner can take on credit.</small>
                </div>

                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 12px; font-size: 12.5px; color: #065f46;">
                    <i class="bi bi-info-circle-fill me-1"></i> Once approved, the partner will be able to sign in to the Wholesaler Portal and order stock.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-success"><i class="bi bi-check2-all"></i> Approve & Activate Account</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Add Wholesaler Directly (Admin Form) -->
<div class="modal-overlay" id="addResellerModal">
    <div class="modal-box" style="max-width: 650px;">
        <div class="modal-header">
            <h3><i class="bi bi-person-plus text-primary"></i> Add Wholesaler Directly</h3>
            <button class="modal-close-btn admin-modal-close" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="resellers.php" method="POST">
            <input type="hidden" name="action" value="add_reseller_admin">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Full Name (Contact Person) *</label>
                        <input type="text" name="full_name" class="form-control" placeholder="e.g. Peter Njoroge" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Shop / Business Name *</label>
                        <input type="text" name="business_name" class="form-control" placeholder="e.g. QuickFix PC Spares" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Phone / WhatsApp Number *</label>
                        <input type="text" name="phone" class="form-control" placeholder="e.g. +254 712 345 678" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" placeholder="e.g. shop@quickfix.co.ke" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Portal Password *</label>
                        <input type="password" name="password" class="form-control" value="reseller123" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Credit Limit (KSh)</label>
                        <input type="number" step="1000" name="credit_limit" class="form-control" value="50000">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">National ID / Business Reg</label>
                        <input type="text" name="id_number" class="form-control" placeholder="e.g. ID30192847">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Account Status</label>
                        <select name="status" class="form-control">
                            <option value="active">Active (Pre-Approved)</option>
                            <option value="pending">Pending Review</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Town & Physical Shop Location *</label>
                    <input type="text" name="address" class="form-control" placeholder="e.g. Nyeri Town, Gakere Road, Shop #8" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Internal Notes / Guarantees</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Recommended partner."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline admin-modal-close">Cancel</button>
                <button type="submit" class="btn-admin btn-admin-success"><i class="bi bi-check2"></i> Save & Create Wholesaler</button>
            </div>
        </form>
    </div>
</div>

<script>
function openApprovalModal(resellerId, fullName, bizName, creditLimit) {
    document.getElementById('app_modal_name').textContent = fullName;
    document.getElementById('app_modal_business').textContent = bizName;
    document.getElementById('app_modal_limit').value = creditLimit || 50000;
    document.getElementById('approvalForm').action = 'resellers.php?action=approve&id=' + resellerId;
    document.getElementById('approvalModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

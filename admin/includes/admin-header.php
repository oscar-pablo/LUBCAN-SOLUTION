<?php
/**
 * Lubcan Technologies - Admin Header & Navigation
 */
require_once __DIR__ . '/../../config/functions.php';
requireAdmin();

$adminName = $_SESSION['admin_full_name'] ?? 'Administrator';
$adminRole = $_SESSION['admin_role'] ?? 'Admin';
$currentScript = basename($_SERVER['PHP_SELF']);

// Quick queries for notification badges
$db = getDBConnection();
$lowStockCount = $db->query("SELECT COUNT(*) FROM products WHERE stock_qty <= min_stock_alert AND is_active = 1")->fetchColumn();
$pendingRepairsCount = $db->query("SELECT COUNT(*) FROM repairs WHERE status IN ('Received', 'Diagnosing', 'In Progress')")->fetchColumn();
$unpaidResellerCount = $db->query("SELECT COUNT(*) FROM reseller_credit_orders WHERE status IN ('Pending', 'Partially Paid', 'Overdue')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>Lubcan Tech Admin Panel</title>
    
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Admin Stylesheet -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<!-- Sidebar Navigation -->
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo-icon"><i class="bi bi-cpu-fill"></i></div>
        <div>
            <span class="sidebar-brand-name">LUBCAN TECH</span>
            <span class="sidebar-brand-sub">Management Suite</span>
        </div>
    </div>

    <ul class="sidebar-nav">
        <li class="sidebar-section-title">Core Management</li>
        <li>
            <a href="index.php" class="<?= $currentScript === 'index.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="products.php" class="<?= in_array($currentScript, ['products.php', 'product-add.php', 'product-edit.php']) ? 'active' : '' ?>">
                <i class="bi bi-laptop"></i> Products & Stock
                <?php if ($lowStockCount > 0): ?>
                    <span class="badge badge-warning" style="background:#f59e0b; color:#fff; font-size:10px;"><?= $lowStockCount ?> Low</span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="sales.php" class="<?= $currentScript === 'sales.php' ? 'active' : '' ?>">
                <i class="bi bi-cash-stack"></i> Sales & Profit/Loss
            </a>
        </li>

        <li class="sidebar-section-title">Operations & B2B</li>
        <li>
            <a href="resellers.php" class="<?= in_array($currentScript, ['resellers.php', 'reseller-ledger.php']) ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i> Wholesaler Accounts
                <?php
                    $pendingResellerCount = $db->query("SELECT COUNT(*) FROM resellers WHERE status = 'pending'")->fetchColumn();
                    if ($pendingResellerCount > 0): ?>
                    <span class="nav-badge"><?= $pendingResellerCount ?> New</span>
                <?php elseif ($unpaidResellerCount > 0): ?>
                    <span class="nav-badge" style="background: #ef4444;"><?= $unpaidResellerCount ?> Debt</span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="repairs.php" class="<?= in_array($currentScript, ['repairs.php', 'repair-edit.php']) ? 'active' : '' ?>">
                <i class="bi bi-tools"></i> Repair Tickets
                <?php if ($pendingRepairsCount > 0): ?>
                    <span class="nav-badge" style="background: #0284c7;"><?= $pendingRepairsCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sidebar-section-title">System</li>
        <li>
            <a href="settings.php" class="<?= $currentScript === 'settings.php' ? 'active' : '' ?>">
                <i class="bi bi-gear-fill"></i> Store Settings
            </a>
        </li>
        <li>
            <a href="../index.php" target="_blank">
                <i class="bi bi-box-arrow-up-right"></i> View Website
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="admin-user-info">
            <div class="admin-avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
            <div>
                <span class="admin-name"><?= htmlspecialchars($adminName) ?></span>
                <span class="admin-role"><?= htmlspecialchars($adminRole) ?></span>
            </div>
        </div>
        <a href="logout.php" title="Logout" style="color: #ef4444; font-size: 18px; flex-shrink:0;">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>

<!-- Mobile overlay -->
<div id="sidebarOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:199;" onclick="closeSidebar()"></div>

<!-- Main Wrapper -->
<div class="admin-main">
    <!-- Topbar -->
    <header class="admin-topbar">
        <div style="display:flex; align-items:center; gap:12px;">
            <button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" title="Toggle Menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="admin-topbar-title">
                <?= isset($pageHeader) ? htmlspecialchars($pageHeader) : 'Dashboard Overview' ?>
            </div>
        </div>
        <div class="admin-topbar-actions">
            <a href="product-add.php" class="btn-admin btn-admin-primary btn-admin-sm">
                <i class="bi bi-plus-lg"></i> <span class="btn-label">Add Product</span>
            </a>
            <a href="repairs.php" class="btn-admin btn-admin-outline btn-admin-sm">
                <i class="bi bi-wrench"></i> <span class="btn-label">Repairs</span>
            </a>
            <a href="sales.php" class="btn-admin btn-admin-success btn-admin-sm">
                <i class="bi bi-cart-check"></i> <span class="btn-label">Record Sale</span>
            </a>
        </div>
    </header>

    <!-- Admin Body Content Container -->
    <div class="admin-content">

<script>
function toggleSidebar() {
    var s = document.querySelector('.admin-sidebar');
    var o = document.getElementById('sidebarOverlay');
    s.classList.toggle('open');
    o.style.display = s.classList.contains('open') ? 'block' : 'none';
}
function closeSidebar() {
    var s = document.querySelector('.admin-sidebar');
    var o = document.getElementById('sidebarOverlay');
    s.classList.remove('open');
    o.style.display = 'none';
}
// Open modals
document.addEventListener('click', function(e) {
    var t = e.target.closest('[data-admin-modal]');
    if (t) {
        var id = t.getAttribute('data-admin-modal');
        var el = document.getElementById(id);
        if (el) el.classList.add('active');
    }
    if (e.target.classList.contains('admin-modal-close') || e.target.closest('.admin-modal-close')) {
        var modals = document.querySelectorAll('.modal-overlay.active');
        modals.forEach(function(m) { m.classList.remove('active'); });
    }
});
</script>

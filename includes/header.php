<?php
/**
 * Lubcan Technologies - Frontend Header
 */
require_once __DIR__ . '/../config/functions.php';

$siteName = getSetting('site_name', 'Lubcan Technologies');
$phone = getSetting('contact_phone', '+254 712 345 678');
$whatsapp = getSetting('whatsapp_number', '+254712345678');
$address = getSetting('store_address', 'Shop #14, Digital Tech Plaza, Kimathi Street, Nairobi');
$announcement = getSetting('banner_announcement', '🚀 Special Wholesale Rates for Tech Resellers & Technicians! 1-Hour Diagnostics!');

// Fetch categories for menu
$db = getDBConnection();
$catStmt = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
$navCategories = $catStmt->fetchAll();

// Current script name for active menu highlight
$currentScript = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' . htmlspecialchars($siteName) : htmlspecialchars($siteName) . ' - Laptops, Accessories & Expert Repairs' ?></title>
    <meta name="description" content="Lubcan Technologies - Premier store for high performance laptops, genuine computer accessories, and expert motherboard & screen repairs at wholesale & retail prices.">
    
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Top Info Bar -->
<div class="top-bar">
    <div class="container">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span class="top-badge">ANNOUNCEMENT</span>
            <span><?= htmlspecialchars($announcement) ?></span>
        </div>
        <div class="top-links">
            <span><i class="bi bi-geo-alt me-1 text-warning"></i> Nairobi CBD</span>
            <a href="tel:<?= preg_replace('/[^0-9+]/', '', $phone) ?>"><i class="bi bi-telephone-fill me-1"></i> <?= htmlspecialchars($phone) ?></a>
            <a href="resellers.php" style="color: #f97316; font-weight: 700;"><i class="bi bi-boxes me-1"></i> Reseller Wholesale</a>
            <a href="admin/login.php" style="color: #94a3b8;"><i class="bi bi-lock-fill me-1"></i> Admin Portal</a>
        </div>
    </div>
</div>

<!-- Main Sticky Header -->
<header class="main-header">
    <div class="container">
        <div class="header-wrapper">
            <!-- Brand Logo -->
            <a href="index.php" class="brand-logo">
                <div class="logo-icon"><i class="bi bi-cpu-fill"></i></div>
                <div>LUBCAN <span class="accent">TECH</span></div>
            </a>

            <!-- Live Search Bar -->
            <div class="search-container">
                <form action="shop.php" method="GET" class="search-form">
                    <select name="category" class="search-category-select">
                        <option value="">All Categories</option>
                        <?php foreach ($navCategories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['slug']) ?>" <?= (isset($_GET['category']) && $_GET['category'] === $cat['slug']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="q" class="search-input" placeholder="Search laptops (e.g. HP EliteBook, Core i7, 16GB, SSD)..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button type="submit" class="search-btn">
                        <i class="bi bi-search"></i> Search
                    </button>
                </form>
            </div>

            <!-- Header Action Buttons -->
            <div class="header-actions">
                <button type="button" class="btn-repair-cta" data-modal-target="bookRepairModal">
                    <i class="bi bi-tools"></i> Book Repair
                </button>

                <a href="#" class="action-item" data-modal-target="trackRepairModal" title="Track Repair Status">
                    <i class="bi bi-search-heart"></i>
                    <span style="display:none; @media(min-width:992px){display:inline;}">Track Repair</span>
                </a>

                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>?text=<?= urlencode('Hello Lubcan Tech! I have an inquiry regarding laptop stock and repair services.') ?>" target="_blank" class="action-item" style="color: #25d366;" title="WhatsApp Us">
                    <i class="bi bi-whatsapp"></i>
                </a>

                <div class="action-item" id="cart-drawer-trigger" title="View Cart">
                    <i class="bi bi-cart3"></i>
                    <span class="cart-badge" style="display:none;">0</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Sub-bar -->
    <nav class="sub-nav">
        <div class="container">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div class="category-dropdown-trigger">
                    <i class="bi bi-grid-fill"></i> Store Categories
                </div>
                <ul class="nav-menu">
                    <li><a href="index.php" class="<?= $currentScript === 'index.php' ? 'active' : '' ?>">Home</a></li>
                    <li><a href="shop.php" class="<?= $currentScript === 'shop.php' ? 'active' : '' ?>">All Products</a></li>
                    <li><a href="shop.php?category=laptops-ultrabooks">Laptops</a></li>
                    <li><a href="shop.php?category=accessories">Accessories</a></li>
                    <li><a href="repairs.php" class="<?= $currentScript === 'repairs.php' ? 'active' : '' ?>" style="color: #2563eb; font-weight:700;"><i class="bi bi-wrench-adjustable me-1"></i> Repair Services</a></li>
                    <li><a href="resellers.php" class="<?= $currentScript === 'resellers.php' ? 'active' : '' ?>" style="color: #f97316; font-weight:700;"><i class="bi bi-people-fill me-1"></i> Resellers / Wholesale</a></li>
                    <li><a href="track-repair.php" class="<?= $currentScript === 'track-repair.php' ? 'active' : '' ?>">Track Repair</a></li>
                </ul>
            </div>
            <div>
                <a href="tel:<?= preg_replace('/[^0-9+]/', '', $phone) ?>" style="font-size: 13px; color: #1e3a8a; font-weight: 700; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-headset"></i> Hotline: <?= htmlspecialchars($phone) ?>
                </a>
            </div>
        </div>
    </nav>
</header>

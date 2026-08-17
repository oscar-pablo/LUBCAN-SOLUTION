<?php
/**
 * Lubcan Technologies - Homepage (Jumia-inspired Storefront & Repair Hub)
 */
$pageTitle = "Home | Laptops, Accessories & Expert Repairs";
require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch featured/deal products
$dealStmt = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 AND p.is_deal = 1 ORDER BY p.id DESC LIMIT 4");
$dealProducts = $dealStmt->fetchAll();

// Fetch all active products
$prodStmt = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.is_featured DESC, p.id DESC LIMIT 8");
$featuredProducts = $prodStmt->fetchAll();

// Fetch categories for sidebar
$catListStmt = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 WHERE c.is_active = 1 GROUP BY c.id ORDER BY c.display_order ASC");
$allCategories = $catListStmt->fetchAll();
?>

<main class="container">
    <!-- Hero Banner Grid (Jumia-style 3-column layout) -->
    <div class="hero-grid">
        <!-- Left Category Navigation -->
        <div class="hero-categories-card">
            <h4 style="font-size: 13.5px; font-weight: 800; color: #0f172a; padding: 6px 12px 10px 12px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-list-ul text-primary"></i> Browse Categories
            </h4>
            <ul class="hero-cat-list">
                <?php foreach ($allCategories as $c): ?>
                    <li>
                        <a href="shop.php?category=<?= htmlspecialchars($c['slug']) ?>">
                            <span><i class="bi <?= htmlspecialchars($c['icon'] ?? 'bi-laptop') ?> me-2 text-muted"></i> <?= htmlspecialchars($c['name']) ?></span>
                            <span class="badge badge-light" style="background:#f1f5f9; font-size:10.5px;"><?= (int)$c['product_count'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="repairs.php" style="color: #2563eb; font-weight: 700;">
                        <span><i class="bi bi-tools me-2 text-primary"></i> Laptop & PC Repairs</span>
                        <i class="bi bi-chevron-right" style="font-size: 11px;"></i>
                    </a>
                </li>
                <li>
                    <a href="resellers.php" style="color: #f97316; font-weight: 700;">
                        <span><i class="bi bi-boxes me-2 text-warning"></i> Wholesale / Resellers</span>
                        <i class="bi bi-chevron-right" style="font-size: 11px;"></i>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Center Main Promotional Banner -->
        <div class="hero-main-slider">
            <span class="hero-badge-tag"><i class="bi bi-fire"></i> Mega Tech Deals & Repairs</span>
            <h1>High Performance Laptops & <span>Expert Repairs</span></h1>
            <p>
                Get premium business & gaming laptops, genuine chargers, SSD/RAM upgrades, and professional chip-level repairs backed by warranty.
            </p>
            <div class="hero-cta-group">
                <a href="shop.php" class="btn-primary-hero">
                    <i class="bi bi-bag-check-fill"></i> Shop Now
                </a>
                <button type="button" class="btn-outline-hero" data-modal-target="bookRepairModal">
                    <i class="bi bi-wrench-adjustable"></i> Book a Repair
                </button>
            </div>
        </div>

        <!-- Right Quick Promo Cards -->
        <div class="hero-side-cards">
            <div class="side-promo-card">
                <div>
                    <span style="font-size: 11px; font-weight: 800; color: #2563eb; text-transform: uppercase;">1-Hour Diagnostics</span>
                    <h3>Screen & Board Repairs</h3>
                    <p>Accidental spill? Broken display? We fix laptop logic boards, replace screens & revive dead machines.</p>
                </div>
                <a href="repairs.php" class="link-cta">Learn More <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="side-promo-card reseller-card">
                <div>
                    <span style="font-size: 11px; font-weight: 800; color: #ea580c; text-transform: uppercase;">Partner Program</span>
                    <h3>Wholesale For Resellers</h3>
                    <p>Stock your tech shop or repair business with discounted wholesale laptops, screens, and parts on credit.</p>
                </div>
                <a href="resellers.php" class="link-cta">Join Reseller Tier <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>

    <!-- Trust & Service Badges -->
    <div class="trust-bar">
        <div class="trust-item">
            <div class="trust-icon"><i class="bi bi-shield-check"></i></div>
            <div>
                <h4>Certified Quality & Warranty</h4>
                <p>Up to 1-Year warranty on all laptops and genuine parts.</p>
            </div>
        </div>
        <div class="trust-item">
            <div class="trust-icon"><i class="bi bi-lightning-charge-fill"></i></div>
            <div>
                <h4>Fast Repair Turnaround</h4>
                <p>Same-day screen replacements & express diagnostics.</p>
            </div>
        </div>
        <div class="trust-item">
            <div class="trust-icon"><i class="bi bi-tags-fill"></i></div>
            <div>
                <h4>Wholesale & Retail Prices</h4>
                <p>Affordable multi-tier pricing for clients & resellers.</p>
            </div>
        </div>
        <div class="trust-item">
            <div class="trust-icon"><i class="bi bi-truck"></i></div>
            <div>
                <h4>Fast Island-wide Delivery</h4>
                <p>Safe countrywide parcel delivery to your doorstep.</p>
            </div>
        </div>
    </div>

    <!-- Flash Deals & Hot Offers -->
    <?php if (!empty($dealProducts)): ?>
    <section class="section">
        <div class="section-header" style="background: linear-gradient(135deg, #f97316, #ea580c); padding: 12px 20px; border-radius: 10px; color: #fff;">
            <div class="section-title" style="color: #fff;">
                <i class="bi bi-lightning-fill text-warning"></i> Hot Deals & Special Offers
            </div>
            <a href="shop.php?deal=1" class="view-all-link" style="color: #fff; font-weight: 700;">
                View All Deals <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="products-grid" style="margin-top: 16px;">
            <?php foreach ($dealProducts as $p): ?>
                <?php
                    $discountPct = ($p['original_price'] > $p['selling_price']) ? round((($p['original_price'] - $p['selling_price']) / $p['original_price']) * 100) : 0;
                    $specsSummary = !empty($p['specs']) ? explode('|', $p['specs'])[0] : $p['brand'];
                    $waText = "Hello Lubcan Tech! I am interested in purchasing:\n*{$p['title']}*\nPrice: " . formatPrice($p['selling_price']) . "\nCondition: {$p['condition_type']}\nIs it still available in store?";
                ?>
                <div class="product-card">
                    <div class="card-badges">
                        <?= getConditionBadge($p['condition_type']) ?>
                        <?php if ($discountPct > 0): ?>
                            <span class="discount-badge">-<?= $discountPct ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-image-box">
                        <img src="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                        <a href="product.php?id=<?= $p['id'] ?>" class="quick-view-btn"><i class="bi bi-eye me-1"></i> Quick View</a>
                    </div>
                    <div class="product-content">
                        <div class="product-brand"><?= htmlspecialchars($p['brand']) ?></div>
                        <a href="product.php?id=<?= $p['id'] ?>" class="product-title" title="<?= htmlspecialchars($p['title']) ?>">
                            <?= htmlspecialchars($p['title']) ?>
                        </a>
                        <div class="product-specs-snippet" title="<?= htmlspecialchars($p['specs']) ?>">
                            <i class="bi bi-cpu me-1"></i> <?= htmlspecialchars(trim($specsSummary)) ?>
                        </div>
                        <div class="stock-indicator-row">
                            <?= getStockBadge($p['stock_qty'], $p['min_stock_alert']) ?>
                        </div>
                        <div class="product-price-row">
                            <span class="current-price"><?= formatPrice($p['selling_price']) ?></span>
                            <?php if (!empty($p['original_price']) && $p['original_price'] > $p['selling_price']): ?>
                                <span class="old-price"><?= formatPrice($p['original_price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wholesale-hint">
                            <i class="bi bi-boxes"></i> Wholesale: <?= formatPrice($p['wholesale_price']) ?>
                        </div>
                        <div class="product-actions">
                            <a href="<?= buildWhatsAppUrl(getSetting('whatsapp_number', '+254712345678'), $waText) ?>" target="_blank" class="btn-whatsapp-order">
                                <i class="bi bi-whatsapp"></i> Buy on WhatsApp
                            </a>
                            <button type="button" class="btn-add-cart" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title']) ?>" data-price="<?= $p['selling_price'] ?>" data-image="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" title="Add to Cart">
                                <i class="bi bi-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- FEATURED PRODUCT SHOWCASE -->
    <section class="section">
        <div class="section-header">
            <div class="section-title">
                <i class="bi bi-laptop"></i> Featured Laptops & Computer Accessories
            </div>
            <a href="shop.php" class="view-all-link">
                Browse Full Catalog <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="products-grid">
            <?php foreach ($featuredProducts as $p): ?>
                <?php
                    $discountPct = ($p['original_price'] > $p['selling_price']) ? round((($p['original_price'] - $p['selling_price']) / $p['original_price']) * 100) : 0;
                    $specsSummary = !empty($p['specs']) ? explode('|', $p['specs'])[0] : $p['brand'];
                    $waText = "Hello Lubcan Tech! I am interested in purchasing:\n*{$p['title']}*\nPrice: " . formatPrice($p['selling_price']) . "\nCondition: {$p['condition_type']}\nIs it still available in store?";
                ?>
                <div class="product-card">
                    <div class="card-badges">
                        <?= getConditionBadge($p['condition_type']) ?>
                        <?php if ($discountPct > 0): ?>
                            <span class="discount-badge">-<?= $discountPct ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-image-box">
                        <img src="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                        <a href="product.php?id=<?= $p['id'] ?>" class="quick-view-btn"><i class="bi bi-eye me-1"></i> Quick View</a>
                    </div>
                    <div class="product-content">
                        <div class="product-brand"><?= htmlspecialchars($p['brand']) ?></div>
                        <a href="product.php?id=<?= $p['id'] ?>" class="product-title" title="<?= htmlspecialchars($p['title']) ?>">
                            <?= htmlspecialchars($p['title']) ?>
                        </a>
                        <div class="product-specs-snippet" title="<?= htmlspecialchars($p['specs']) ?>">
                            <i class="bi bi-cpu me-1"></i> <?= htmlspecialchars(trim($specsSummary)) ?>
                        </div>
                        <div class="stock-indicator-row">
                            <?= getStockBadge($p['stock_qty'], $p['min_stock_alert']) ?>
                        </div>
                        <div class="product-price-row">
                            <span class="current-price"><?= formatPrice($p['selling_price']) ?></span>
                            <?php if (!empty($p['original_price']) && $p['original_price'] > $p['selling_price']): ?>
                                <span class="old-price"><?= formatPrice($p['original_price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wholesale-hint">
                            <i class="bi bi-boxes"></i> Wholesale: <?= formatPrice($p['wholesale_price']) ?>
                        </div>
                        <div class="product-actions">
                            <a href="<?= buildWhatsAppUrl(getSetting('whatsapp_number', '+254712345678'), $waText) ?>" target="_blank" class="btn-whatsapp-order">
                                <i class="bi bi-whatsapp"></i> WhatsApp Order
                            </a>
                            <button type="button" class="btn-add-cart" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title']) ?>" data-price="<?= $p['selling_price'] ?>" data-image="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" title="Add to Cart">
                                <i class="bi bi-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- DEDICATED REPAIRS & TECH SUPPORT SPOTLIGHT SECTION (Prominently Featured) -->
    <section class="section" id="repairs-spotlight">
        <div class="repairs-hub-wrapper">
            <div class="repairs-hub-header">
                <span class="repairs-tag"><i class="bi bi-wrench"></i> Expert Repair & Diagnostic Hub</span>
                <h2>Professional Laptop, Desktop & MacBook Repairs</h2>
                <p>From cracked displays and dead power rails to liquid spill treatment and speed upgrades, our certified technicians fix your devices with precision and genuine parts.</p>
            </div>

            <!-- Repair Services Grid -->
            <div class="repairs-service-grid">
                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-display"></i></div>
                    <h3>Screen & Display Replacement</h3>
                    <p>Same-day replacement for broken, flickering, lines, or dim LCD/OLED screens for HP, Dell, Lenovo, Apple, and Asus.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> FHD IPS & 4K OLED Genuine Screens</div>
                        <div><i class="bi bi-check2-circle me-1"></i> Free Installation & Hinge Calibration</div>
                    </div>
                </div>

                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-motherboard"></i></div>
                    <h3>Chip-Level Motherboard Repair</h3>
                    <p>Advanced BGA micro-soldering, shorted capacitor replacement, power IC replacement, and no-power diagnosis.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> Power Rail & Charging Circuit Fixes</div>
                        <div><i class="bi bi-check2-circle me-1"></i> High Success Rate on Dead Boards</div>
                    </div>
                </div>

                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-battery-charging"></i></div>
                    <h3>Battery & Charging Port Renewal</h3>
                    <p>Fix loose Type-C/DC charging ports, replace swollen or fast-draining batteries with high-capacity OEM units.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> Genuine 6-cell / 4-cell OEM Batteries</div>
                        <div><i class="bi bi-check2-circle me-1"></i> 6-Month Replacement Warranty</div>
                    </div>
                </div>

                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-droplet-half"></i></div>
                    <h3>Liquid Spill & Corrosion Cleanup</h3>
                    <p>Professional ultrasonic bath cleaning, logic board drying, and trace repair to save water-damaged laptops.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> Fast Emergency Chemical Cleaning</div>
                        <div><i class="bi bi-check2-circle me-1"></i> Board Component Desoldering & Salvage</div>
                    </div>
                </div>

                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-speedometer2"></i></div>
                    <h3>Super-Fast SSD & RAM Upgrades</h3>
                    <p>Make your slow PC 10x faster. We clone your old drive to ultra-fast NVMe SSDs without losing any data or software.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> 100% Data & OS Migration Included</div>
                        <div><i class="bi bi-check2-circle me-1"></i> DDR4 & DDR5 Dual-Channel Upgrades</div>
                    </div>
                </div>

                <div class="repair-service-card">
                    <div class="repair-icon"><i class="bi bi-shield-lock-fill"></i></div>
                    <h3>OS Setup & Virus / Data Recovery</h3>
                    <p>Clean installations of Windows 11 Pro / macOS, malware removal, deep data recovery from failing hard disks.</p>
                    <div class="repair-perks">
                        <div><i class="bi bi-check2-circle me-1"></i> Genuine Drivers & Office Suite Setup</div>
                        <div><i class="bi bi-check2-circle me-1"></i> Lost File & Partition Recovery</div>
                    </div>
                </div>
            </div>

            <!-- Interactive Diagnostic Estimator Box -->
            <div style="background: rgba(15, 23, 42, 0.9); border: 1px solid rgba(255,255,255,0.15); border-radius: 12px; padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px; color: #38bdf8; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-calculator"></i> Quick Repair Cost Estimator
                </h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" style="color: #cbd5e1;">Select Your Device:</label>
                        <select id="calc-device-type" class="form-control" style="background: #1e293b; color: #fff; border-color: #334155;">
                            <option value="laptop">Windows Laptop (HP, Dell, Lenovo, etc.)</option>
                            <option value="macbook">Apple MacBook (Air / Pro / M1 / M2)</option>
                            <option value="desktop">Desktop PC / Workstation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="color: #cbd5e1;">Select Problem / Repair Need:</label>
                        <select id="calc-issue-type" class="form-control" style="background: #1e293b; color: #fff; border-color: #334155;">
                            <option value="screen">Broken / Cracked Screen Replacement</option>
                            <option value="battery">Battery Swollen / Fast Drain Replacement</option>
                            <option value="motherboard">Dead Laptop / Won't Turn On (Board Repair)</option>
                            <option value="liquid">Liquid / Tea / Water Spill Cleanup</option>
                            <option value="upgrade">Slow Performance (SSD + RAM Upgrade)</option>
                            <option value="keyboard">Broken Keys / Keyboard Replacement</option>
                        </select>
                    </div>
                </div>
                <div id="calc-estimate-result" style="background: #0f172a; padding: 12px 16px; border-radius: 8px; border: 1px solid #334155; font-size: 13.5px; color: #f8fafc;">
                    <i class="bi bi-tag-fill me-1 text-warning"></i> <strong>Estimated Range:</strong> KSh 4,500 - 7,500 (FHD IPS screen replacement + Free installation)
                </div>
            </div>

            <!-- Repairs Action Bar -->
            <div class="repairs-action-bar">
                <div>
                    <h4>Need Your Device Inspected Today?</h4>
                    <p>Visit our CBD repair center or book a technician diagnosis online with live ticket tracking.</p>
                </div>
                <div class="repairs-btns">
                    <button type="button" class="btn-book-repair" data-modal-target="bookRepairModal">
                        <i class="bi bi-calendar-check"></i> Book a Repair Now
                    </button>
                    <button type="button" class="btn-track-repair" data-modal-target="trackRepairModal">
                        <i class="bi bi-search"></i> Track Repair Ticket
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- RESELLER & WHOLESALE PROGRAM HIGHLIGHT -->
    <div class="reseller-highlight-banner">
        <div class="reseller-banner-content">
            <h3>Are You a Tech Shop Owner, Reseller, or Repair Technician?</h3>
            <p>
                Join Lubcan Technologies Wholesale Partner Network. Access discounted bulk rates on quality refurbished laptops, genuine chargers, replacement screens, and take advantage of our <strong>"Pay Later / Credit Facility"</strong> for trusted partners.
            </p>
            <div class="reseller-perk-chips">
                <span class="perk-chip"><i class="bi bi-tag-fill"></i> Wholesale Margin Pricing</span>
                <span class="perk-chip"><i class="bi bi-clock-history"></i> Flexible Credit / Pay Later Terms</span>
                <span class="perk-chip"><i class="bi bi-truck"></i> Bulk Dispatch Nationwide</span>
                <span class="perk-chip"><i class="bi bi-patch-check-fill"></i> Dedicated Technician Support</span>
            </div>
        </div>
        <div>
            <a href="resellers.php" class="btn-primary-hero" style="white-space: nowrap;">
                <i class="bi bi-person-badge-fill"></i> Explore Reseller Portal
            </a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

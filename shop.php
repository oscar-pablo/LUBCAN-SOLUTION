<?php
/**
 * Lubcan Technologies - Shop / Product Catalog
 */
$pageTitle = "Shop Products | Laptops & Accessories";
require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Filters & Query Parameters
$catSlug = sanitizeInput($_GET['category'] ?? '');
$searchQuery = sanitizeInput($_GET['q'] ?? '');
$conditionFilter = sanitizeInput($_GET['condition'] ?? '');
$brandFilter = sanitizeInput($_GET['brand'] ?? '');
$sortBy = sanitizeInput($_GET['sort'] ?? 'newest');
$dealOnly = isset($_GET['deal']) && $_GET['deal'] == '1';

// Build SQL Query
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1";
$params = [];

if (!empty($catSlug)) {
    $sql .= " AND c.slug = ?";
    $params[] = $catSlug;
}

if (!empty($searchQuery)) {
    $sql .= " AND (p.title LIKE ? OR p.brand LIKE ? OR p.model LIKE ? OR p.specs LIKE ?)";
    $searchWild = "%$searchQuery%";
    $params[] = $searchWild;
    $params[] = $searchWild;
    $params[] = $searchWild;
    $params[] = $searchWild;
}

if (!empty($conditionFilter)) {
    $sql .= " AND p.condition_type = ?";
    $params[] = $conditionFilter;
}

if (!empty($brandFilter)) {
    $sql .= " AND p.brand = ?";
    $params[] = $brandFilter;
}

if ($dealOnly) {
    $sql .= " AND p.is_deal = 1";
}

// Sorting
switch ($sortBy) {
    case 'price_low':
        $sql .= " ORDER BY p.selling_price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.selling_price DESC";
        break;
    case 'stock':
        $sql .= " ORDER BY p.stock_qty DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY p.id DESC";
        break;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get brands for sidebar filter
$brandsStmt = $db->query("SELECT DISTINCT brand FROM products WHERE is_active = 1 ORDER BY brand ASC");
$allBrands = $brandsStmt->fetchAll(PDO::FETCH_COLUMN);

// Categories with counts
$catStmt = $db->query("SELECT c.*, COUNT(p.id) as count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 WHERE c.is_active = 1 GROUP BY c.id ORDER BY c.display_order ASC");
$categories = $catStmt->fetchAll();
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;">Shop All Catalog</span>
        <?php if (!empty($catSlug)): ?>
            &rsaquo; <span style="color: #f68b1e; font-weight: 600;"><?= htmlspecialchars(ucwords(str_replace('-', ' ', $catSlug))) ?></span>
        <?php endif; ?>
        <?php if (!empty($searchQuery)): ?>
            &rsaquo; Search results for "<em><?= htmlspecialchars($searchQuery) ?></em>"
        <?php endif; ?>
    </div>

    <div style="display: grid; grid-template-columns: 260px 1fr; gap: 24px; align-items: start;">
        <!-- Filters Sidebar -->
        <aside style="background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9;">
                <h4 style="font-size: 15px; font-weight: 800; color: #0f172a;"><i class="bi bi-sliders me-1 text-primary"></i> Filter Catalog</h4>
                <a href="shop.php" style="font-size: 12px; color: #ef4444; font-weight: 600;">Reset All</a>
            </div>

            <!-- Categories -->
            <div style="margin-bottom: 20px;">
                <label style="font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 8px; display: block;">Categories</label>
                <ul style="list-style: none; font-size: 13px; display: flex; flex-direction: column; gap: 6px;">
                    <li>
                        <a href="shop.php<?= !empty($searchQuery) ? '?q='.urlencode($searchQuery) : '' ?>" style="display: flex; justify-content: space-between; color: <?= empty($catSlug) ? '#f68b1e; font-weight:700;' : '#475569;' ?>">
                            <span>All Products</span>
                        </a>
                    </li>
                    <?php foreach ($categories as $c): ?>
                        <li>
                            <a href="shop.php?category=<?= htmlspecialchars($c['slug']) ?><?= !empty($searchQuery) ? '&q='.urlencode($searchQuery) : '' ?>" style="display: flex; justify-content: space-between; color: <?= ($catSlug === $c['slug']) ? '#f68b1e; font-weight:700;' : '#475569;' ?>">
                                <span><?= htmlspecialchars($c['name']) ?></span>
                                <span style="color: #94a3b8; font-size: 11px;">(<?= $c['count'] ?>)</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Condition Filter -->
            <div style="margin-bottom: 20px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <label style="font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 8px; display: block;">Item Condition</label>
                <div style="display: flex; flex-direction: column; gap: 6px; font-size: 13px;">
                    <?php
                    $conditions = ['Brand New', 'Refurbished', 'Open Box'];
                    foreach ($conditions as $cond):
                        $isActive = ($conditionFilter === $cond);
                    ?>
                        <a href="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&condition=<?= urlencode($cond) ?>" style="color: <?= $isActive ? '#f68b1e; font-weight:700;' : '#475569;' ?>">
                            <i class="bi <?= $isActive ? 'bi-check-square-fill text-primary' : 'bi-square text-muted' ?> me-1"></i> <?= $cond ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Brand Filter -->
            <div style="margin-bottom: 20px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <label style="font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 8px; display: block;">Brand</label>
                <div style="display: flex; flex-direction: column; gap: 6px; font-size: 13px;">
                    <?php foreach ($allBrands as $b): ?>
                        <a href="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&brand=<?= urlencode($b) ?>" style="color: <?= ($brandFilter === $b) ? '#f68b1e; font-weight:700;' : '#475569;' ?>">
                            <i class="bi <?= ($brandFilter === $b) ? 'bi-check-square-fill text-primary' : 'bi-square text-muted' ?> me-1"></i> <?= htmlspecialchars($b) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Repair Service Callout in Sidebar -->
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; margin-top: 10px; font-size: 12.5px;">
                <strong style="color: #1e40af; display: block; margin-bottom: 4px;"><i class="bi bi-tools"></i> Need a Repair?</strong>
                <p style="color: #1e3a8a; margin-bottom: 8px;">We replace screens, fix logic boards, and revive slow PCs.</p>
                <button type="button" class="btn-repair-cta" data-modal-target="bookRepairModal" style="width: 100%; justify-content: center; font-size: 12px; padding: 6px 10px;">
                    Book Repair
                </button>
            </div>
        </aside>

        <!-- Main Product Area -->
        <div>
            <!-- Top Controls Bar -->
            <div style="background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div style="font-size: 14px; font-weight: 600; color: #334155;">
                    Showing <strong><?= count($products) ?></strong> items in store
                </div>

                <!-- Sort dropdown -->
                <div style="display: flex; align-items: center; gap: 10px; font-size: 13.5px;">
                    <label style="color: #64748b;">Sort by:</label>
                    <select onchange="location = this.value;" style="padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; outline:none; background:#fff;">
                        <option value="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&sort=newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                        <option value="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&sort=price_low" <?= $sortBy === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&sort=price_high" <?= $sortBy === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="shop.php?category=<?= urlencode($catSlug) ?>&q=<?= urlencode($searchQuery) ?>&sort=stock" <?= $sortBy === 'stock' ? 'selected' : '' ?>>Stock Quantity</option>
                    </select>
                </div>
            </div>

            <!-- Product Grid -->
            <?php if (empty($products)): ?>
                <div style="background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; padding: 60px 20px; text-align: center;">
                    <i class="bi bi-search" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 12px;"></i>
                    <h3 style="font-size: 18px; font-weight: 700; color: #1e293b;">No products matched your criteria</h3>
                    <p style="color: #64748b; font-size: 13.5px; margin-top: 6px;">Try adjusting your filters or search keywords.</p>
                    <a href="shop.php" class="btn-primary-hero" style="margin-top: 18px; display: inline-flex;">View All Products</a>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $p): ?>
                        <?php
                            $discountPct = ($p['original_price'] > $p['selling_price']) ? round((($p['original_price'] - $p['selling_price']) / $p['original_price']) * 100) : 0;
                            $specsSummary = !empty($p['specs']) ? explode('|', $p['specs'])[0] : $p['brand'];
                            $waText = "Hello Lubcan Tech! I want to order:\n*{$p['title']}*\nSelling Price: " . formatPrice($p['selling_price']) . "\nCondition: {$p['condition_type']}\nStock remaining: {$p['stock_qty']}\nPlease confirm order details.";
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
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

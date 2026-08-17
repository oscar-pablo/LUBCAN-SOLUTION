<?php
/**
 * Lubcan Technologies - Product Details Page
 */
require_once __DIR__ . '/config/functions.php';

$db = getDBConnection();
$productId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.is_active = 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: shop.php");
    exit;
}

$pageTitle = $product['title'];
require_once __DIR__ . '/includes/header.php';

// Calculate discount
$discountPct = ($product['original_price'] > $product['selling_price']) ? round((($product['original_price'] - $product['selling_price']) / $product['original_price']) * 100) : 0;

// Fetch related products in same category
$relStmt = $db->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1 LIMIT 4");
$relStmt->execute([$product['category_id'], $productId]);
$relatedProducts = $relStmt->fetchAll();

// Specifications parsing
$specsList = !empty($product['specs']) ? explode('|', $product['specs']) : [];

// WhatsApp order message
$waMessage = "Hello Lubcan Technologies! 👋\nI am interested in buying this item:\n\n*{$product['title']}*\n- Selling Price: " . formatPrice($product['selling_price']) . "\n- Condition: {$product['condition_type']}\n- Warranty: {$product['warranty_period']}\n- Stock Available: {$product['stock_qty']} units\n\nPlease let me know how I can make payment and arrange collection/delivery.";
$waUrl = buildWhatsAppUrl(getSetting('whatsapp_number', '+254712345678'), $waMessage);
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 24px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <a href="shop.php">Shop</a> &rsaquo; 
        <a href="shop.php?category=<?= htmlspecialchars($product['category_slug']) ?>"><?= htmlspecialchars($product['category_name']) ?></a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;"><?= htmlspecialchars($product['brand']) ?> <?= htmlspecialchars($product['model'] ?? '') ?></span>
    </div>

    <!-- Main Product Layout Grid -->
    <div style="display: grid; grid-template-columns: 480px 1fr; gap: 36px; background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); margin-bottom: 40px;">
        <!-- Left: Image Showcase -->
        <div>
            <div style="background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; padding: 24px; display: flex; align-items: center; justify-content: center; height: 380px; position: relative;">
                <img src="<?= htmlspecialchars($product['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" alt="<?= htmlspecialchars($product['title']) ?>" style="max-height: 320px; object-fit: contain;">
                
                <div style="position: absolute; top: 16px; left: 16px; display: flex; flex-direction: column; gap: 6px;">
                    <?= getConditionBadge($product['condition_type']) ?>
                    <?php if ($discountPct > 0): ?>
                        <span class="discount-badge" style="font-size: 13px; padding: 4px 10px;">-<?= $discountPct ?>% OFF</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Trust Highlights under image -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px;">
                <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 10px; font-size: 12.5px;">
                    <i class="bi bi-shield-check" style="font-size: 20px; color: #10b981;"></i>
                    <div>
                        <strong><?= htmlspecialchars($product['warranty_period']) ?></strong>
                        <div style="color: #64748b; font-size: 11px;">Hardware Guarantee</div>
                    </div>
                </div>
                <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 10px; font-size: 12.5px;">
                    <i class="bi bi-truck" style="font-size: 20px; color: #2563eb;"></i>
                    <div>
                        <strong>Express Dispatch</strong>
                        <div style="color: #64748b; font-size: 11px;">Same-Day in Nairobi</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Details & Purchase Actions -->
        <div>
            <div style="font-size: 12.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">
                Brand: <strong style="color: #1e3a8a;"><?= htmlspecialchars($product['brand']) ?></strong> | Category: <?= htmlspecialchars($product['category_name']) ?>
            </div>

            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.3; margin-bottom: 14px;">
                <?= htmlspecialchars($product['title']) ?>
            </h1>

            <!-- Stock status banner -->
            <div style="margin-bottom: 18px; display: flex; align-items: center; gap: 12px;">
                <?= getStockBadge($product['stock_qty'], $product['min_stock_alert']) ?>
                <span style="font-size: 12.5px; color: #64748b;">
                    <i class="bi bi-geo-alt"></i> Available at Kimathi St Shop
                </span>
            </div>

            <!-- Price Box -->
            <div style="background: #fff7ed; border: 1px solid #ffedd5; border-radius: 10px; padding: 18px 20px; margin-bottom: 24px;">
                <div style="display: flex; align-items: baseline; gap: 12px; margin-bottom: 6px;">
                    <span style="font-size: 28px; font-weight: 800; color: #0f172a;"><?= formatPrice($product['selling_price']) ?></span>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['selling_price']): ?>
                        <span style="font-size: 16px; color: #94a3b8; text-decoration: line-through;"><?= formatPrice($product['original_price']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Wholesale banner -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 10px; border-top: 1px solid #fed7aa; font-size: 13px;">
                    <div style="color: #9a3412;">
                        <i class="bi bi-boxes me-1"></i> <strong>Wholesale Reseller Rate:</strong> <?= formatPrice($product['wholesale_price']) ?> (For bulk orders & verified resellers)
                    </div>
                    <a href="resellers.php" style="color: #ea580c; font-weight: 700; text-decoration: underline;">Reseller Terms</a>
                </div>
            </div>

            <!-- Key Specifications -->
            <?php if (!empty($specsList)): ?>
                <div style="margin-bottom: 24px;">
                    <h3 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-cpu-fill text-primary"></i> Technical Specifications
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr; gap: 6px;">
                        <?php foreach ($specsList as $spec): ?>
                            <div style="background: #f8fafc; border: 1px solid #f1f5f9; padding: 8px 12px; border-radius: 6px; font-size: 13px; color: #334155; display: flex; align-items: center; gap: 8px;">
                                <i class="bi bi-check-circle-fill text-success" style="font-size: 12px;"></i>
                                <?= htmlspecialchars(trim($spec)) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Description -->
            <?php if (!empty($product['description'])): ?>
                <div style="margin-bottom: 24px;">
                    <h3 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Overview & Condition Details</h3>
                    <p style="font-size: 13.5px; color: #475569; line-height: 1.6;">
                        <?= nl2br(htmlspecialchars($product['description'])) ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Call to Actions -->
            <div style="display: flex; gap: 14px; align-items: center;">
                <a href="<?= $waUrl ?>" target="_blank" class="btn-whatsapp-order" style="flex: 1; padding: 14px 20px; font-size: 15px; border-radius: 8px; justify-content: center;">
                    <i class="bi bi-whatsapp" style="font-size: 18px;"></i> Buy Directly on WhatsApp
                </a>
                <button type="button" class="btn-add-cart" data-id="<?= $product['id'] ?>" data-title="<?= htmlspecialchars($product['title']) ?>" data-price="<?= $product['selling_price'] ?>" data-image="<?= htmlspecialchars($product['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" style="padding: 14px 24px; font-size: 15px; font-weight: 700; border-radius: 8px; display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
    <section class="section">
        <div class="section-header">
            <div class="section-title">
                <i class="bi bi-grid-fill"></i> Related Products in this Category
            </div>
        </div>
        <div class="products-grid">
            <?php foreach ($relatedProducts as $p): ?>
                <?php
                    $waText = "Hello Lubcan Tech! I want to order:\n*{$p['title']}*\nSelling Price: " . formatPrice($p['selling_price']);
                ?>
                <div class="product-card">
                    <div class="card-badges">
                        <?= getConditionBadge($p['condition_type']) ?>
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
                        <div class="stock-indicator-row">
                            <?= getStockBadge($p['stock_qty'], $p['min_stock_alert']) ?>
                        </div>
                        <div class="product-price-row">
                            <span class="current-price"><?= formatPrice($p['selling_price']) ?></span>
                        </div>
                        <div class="product-actions">
                            <a href="<?= buildWhatsAppUrl(getSetting('whatsapp_number', '+254712345678'), $waText) ?>" target="_blank" class="btn-whatsapp-order">
                                <i class="bi bi-whatsapp"></i> WhatsApp Order
                            </a>
                            <button type="button" class="btn-add-cart" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title']) ?>" data-price="<?= $p['selling_price'] ?>" data-image="<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>">
                                <i class="bi bi-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

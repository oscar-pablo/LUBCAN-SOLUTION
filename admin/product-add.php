<?php
/**
 * Lubcan Technologies - Add New Product
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $title = sanitizeInput($_POST['title'] ?? '');
    $brand = sanitizeInput($_POST['brand'] ?? '');
    $model = sanitizeInput($_POST['model'] ?? '');
    $conditionType = sanitizeInput($_POST['condition_type'] ?? 'Refurbished');
    $buyingPrice = (float)($_POST['buying_price'] ?? 0);
    $wholesalePrice = (float)($_POST['wholesale_price'] ?? 0);
    $sellingPrice = (float)($_POST['selling_price'] ?? 0);
    $originalPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
    $stockQty = (int)($_POST['stock_qty'] ?? 0);
    $minStockAlert = (int)($_POST['min_stock_alert'] ?? 2);
    $specs = sanitizeInput($_POST['specs'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $warrantyPeriod = sanitizeInput($_POST['warranty_period'] ?? '6 Months Warranty');
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isDeal = isset($_POST['is_deal']) ? 1 : 0;

    if (empty($title) || $categoryId <= 0 || $sellingPrice <= 0) {
        $error = "Please fill in all required fields (Title, Category, Selling Price).";
    } else {
        $slug = generateSlug($title);
        // Ensure slug uniqueness
        $slugCheck = $db->prepare("SELECT id FROM products WHERE slug = ?");
        $slugCheck->execute([$slug]);
        if ($slugCheck->fetch()) {
            $slug .= '-' . time();
        }

        // Handle image upload
        $imagePath = 'assets/images/products/hp-840-g7.jpg'; // default fallback
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = handleImageUpload($_FILES['product_image'], __DIR__ . '/../uploads/products/');
            if ($uploaded) {
                $imagePath = $uploaded;
            }
        }

        $stmt = $db->prepare("
            INSERT INTO products (
                category_id, title, slug, brand, model, condition_type, 
                specs, description, buying_price, wholesale_price, selling_price, 
                original_price, stock_qty, min_stock_alert, main_image, 
                is_featured, is_deal, is_active, warranty_period
            ) VALUES (
                ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, 
                ?, ?, 1, ?
            )
        ");

        $stmt->execute([
            $categoryId, $title, $slug, $brand, $model, $conditionType,
            $specs, $description, $buyingPrice, $wholesalePrice, $sellingPrice,
            $originalPrice, $stockQty, $minStockAlert, $imagePath,
            $isFeatured, $isDeal, $warrantyPeriod
        ]);

        header('Location: products.php?msg=Product added successfully with inventory and pricing configured!');
        exit;
    }
}

// Fetch categories
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();

$pageTitle = "Add New Product";
$pageHeader = "Add New Product & Stock Inventory";
require_once __DIR__ . '/includes/admin-header.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="admin-alert admin-alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="admin-card">
        <div class="admin-card-header">
            <div class="admin-card-title">
                <i class="bi bi-plus-circle-fill text-primary"></i> Product Details, Multi-Tier Pricing & Stock
            </div>
            <a href="products.php" class="btn-admin btn-admin-outline btn-admin-sm">&larr; Back to Catalog</a>
        </div>

        <div class="admin-card-body">
            <form action="product-add.php" method="POST" enctype="multipart/form-data">
                <!-- Title & Category -->
                <div class="form-group">
                    <label class="form-label">Product Title / Model Name *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. HP EliteBook 840 G8 - Intel Core i7 11th Gen, 16GB RAM, 512GB NVMe SSD" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Store Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Brand / Manufacturer *</label>
                        <input type="text" name="brand" class="form-control" placeholder="e.g. HP, Dell, Lenovo, Apple, Samsung" required value="<?= htmlspecialchars($_POST['brand'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Model Name / Number</label>
                        <input type="text" name="model" class="form-control" placeholder="e.g. EliteBook 840 G8 / XPS 13" value="<?= htmlspecialchars($_POST['model'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Item Condition *</label>
                        <select name="condition_type" class="form-control" required>
                            <option value="Refurbished">Ex-UK Refurbished (Grade A+)</option>
                            <option value="Brand New">Brand New (Sealed in Box)</option>
                            <option value="Open Box">Open Box</option>
                            <option value="Tested Working">Tested & Certified Working</option>
                        </select>
                    </div>
                </div>

                <!-- Multi-Tier Pricing Engine (Buying, Wholesale, Selling) -->
                <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 20px; margin: 20px 0;">
                    <h4 style="font-size: 14px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-calculator-fill text-primary"></i> Multi-Tier Pricing & Profit Tracking
                    </h4>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px;">
                        <!-- Buying Price -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #475569;">
                                1. Buying Price (Cost Capital) *
                            </label>
                            <input type="number" step="0.01" id="buying_price" name="buying_price" class="form-control" placeholder="e.g. 30000" required value="<?= htmlspecialchars($_POST['buying_price'] ?? '') ?>" style="font-weight: 700;">
                            <small style="color: #64748b; font-size: 11px;">What you paid to purchase/import.</small>
                        </div>

                        <!-- Wholesale Price -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #ea580c;">
                                2. Wholesale Price (Resellers) *
                            </label>
                            <input type="number" step="0.01" id="wholesale_price" name="wholesale_price" class="form-control" placeholder="e.g. 36000" required value="<?= htmlspecialchars($_POST['wholesale_price'] ?? '') ?>" style="font-weight: 700; color: #ea580c;">
                            <small style="color: #ea580c; font-size: 11px;">Price offered to partner resellers.</small>
                        </div>

                        <!-- Selling Price -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #10b981;">
                                3. Selling Price (Retail Price) *
                            </label>
                            <input type="number" step="0.01" id="selling_price" name="selling_price" class="form-control" placeholder="e.g. 42000" required value="<?= htmlspecialchars($_POST['selling_price'] ?? '') ?>" style="font-weight: 800; font-size: 15px; color: #10b981;">
                            <small style="color: #10b981; font-size: 11px;">Price charged to normal retail walk-in.</small>
                        </div>
                    </div>

                    <!-- Live Real-Time Profit Margin Preview Box -->
                    <div class="margin-calculator-box">
                        <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                            <i class="bi bi-lightning-charge-fill text-warning"></i> Real-Time Margin Projections:
                        </div>
                        <div class="margin-grid">
                            <div class="margin-stat-item">
                                <div class="margin-label">Retail Gross Profit / Unit:</div>
                                <div style="display: flex; align-items: baseline;">
                                    <span class="margin-val" id="calc_retail_profit" style="color: #10b981;">KSh 0.00</span>
                                    <span class="margin-pct pos" id="calc_retail_margin">0%</span>
                                </div>
                            </div>
                            <div class="margin-stat-item">
                                <div class="margin-label">Wholesale Profit / Unit:</div>
                                <div style="display: flex; align-items: baseline;">
                                    <span class="margin-val" id="calc_wholesale_profit" style="color: #2563eb;">KSh 0.00</span>
                                    <span class="margin-pct pos" id="calc_wholesale_margin">0%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stock Quantities -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Initial Stock Quantity (Units in Store) *</label>
                        <input type="number" name="stock_qty" class="form-control" placeholder="e.g. 5" required value="<?= htmlspecialchars($_POST['stock_qty'] ?? '5') ?>" style="font-weight: 700;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Low Stock Alert Threshold</label>
                        <input type="number" name="min_stock_alert" class="form-control" placeholder="e.g. 2" value="2">
                        <small style="color: #64748b; font-size: 11px;">Triggers "Only X Left" badge on homepage when stock reaches this level.</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Original Price (For Discount Display Strike-through)</label>
                        <input type="number" step="0.01" name="original_price" class="form-control" placeholder="e.g. 48000">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Warranty Period</label>
                        <input type="text" name="warranty_period" class="form-control" value="6 Months Warranty" placeholder="e.g. 6 Months Warranty / 1 Year Warranty">
                    </div>
                </div>

                <!-- Specifications & Description -->
                <div class="form-group">
                    <label class="form-label">Key Specifications (Pipe '|' Separated for bullet pills)</label>
                    <textarea name="specs" class="form-control" rows="2" placeholder="e.g. Intel Core i7-10610U | 16GB DDR4 RAM | 512GB NVMe SSD | 14 FHD IPS | Backlit Keyboard"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Detailed Product Description & Condition</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Provide full description, battery health, ports, and packaging details..."></textarea>
                </div>

                <!-- Image Upload -->
                <div class="form-group">
                    <label class="form-label">Product Photo Upload (JPG, PNG, WEBP)</label>
                    <input type="file" name="product_image" class="form-control" accept="image/*">
                </div>

                <!-- Featured / Deal checkboxes -->
                <div style="display: flex; gap: 24px; margin: 20px 0; padding: 14px; background: #f8fafc; border-radius: 8px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; font-size: 13.5px;">
                        <input type="checkbox" name="is_featured" value="1" checked style="width: 18px; height: 18px;">
                        Feature on Homepage
                    </label>

                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; font-size: 13.5px;">
                        <input type="checkbox" name="is_deal" value="1" style="width: 18px; height: 18px;">
                        Include in Flash Deals
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px;">
                    <a href="products.php" class="btn-admin btn-admin-outline">Cancel</a>
                    <button type="submit" class="btn-admin btn-admin-success" style="padding: 12px 24px; font-size: 14px;">
                        <i class="bi bi-check2-circle"></i> Save Product to Inventory
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

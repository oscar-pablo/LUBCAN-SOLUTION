<?php
/**
 * Lubcan Technologies - Edit Product & Stock
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$productId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

$error = '';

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
        $imagePath = $product['main_image'];
        // Check if new image uploaded
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = handleImageUpload($_FILES['product_image'], __DIR__ . '/../uploads/products/');
            if ($uploaded) {
                $imagePath = $uploaded;
            }
        }

        $updateStmt = $db->prepare("
            UPDATE products SET
                category_id = ?, title = ?, brand = ?, model = ?, condition_type = ?,
                specs = ?, description = ?, buying_price = ?, wholesale_price = ?, selling_price = ?,
                original_price = ?, stock_qty = ?, min_stock_alert = ?, main_image = ?,
                is_featured = ?, is_deal = ?, warranty_period = ?
            WHERE id = ?
        ");

        $updateStmt->execute([
            $categoryId, $title, $brand, $model, $conditionType,
            $specs, $description, $buyingPrice, $wholesalePrice, $sellingPrice,
            $originalPrice, $stockQty, $minStockAlert, $imagePath,
            $isFeatured, $isDeal, $warrantyPeriod, $productId
        ]);

        header('Location: products.php?msg=Product updated successfully!');
        exit;
    }
}

// Fetch categories
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();

$pageTitle = "Edit Product - " . $product['title'];
$pageHeader = "Edit Product & Stock Level";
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
                <i class="bi bi-pencil-square text-primary"></i> Edit: <?= htmlspecialchars($product['title']) ?>
            </div>
            <a href="products.php" class="btn-admin btn-admin-outline btn-admin-sm">&larr; Back to Catalog</a>
        </div>

        <div class="admin-card-body">
            <form action="product-edit.php?id=<?= $productId ?>" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Product Title / Model Name *</label>
                    <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($product['title']) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Store Category *</label>
                        <select name="category_id" class="form-control" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Brand / Manufacturer *</label>
                        <input type="text" name="brand" class="form-control" required value="<?= htmlspecialchars($product['brand']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Model Name / Number</label>
                        <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($product['model'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Item Condition *</label>
                        <select name="condition_type" class="form-control" required>
                            <option value="Refurbished" <?= ($product['condition_type'] === 'Refurbished') ? 'selected' : '' ?>>Ex-UK Refurbished (Grade A+)</option>
                            <option value="Brand New" <?= ($product['condition_type'] === 'Brand New') ? 'selected' : '' ?>>Brand New (Sealed in Box)</option>
                            <option value="Open Box" <?= ($product['condition_type'] === 'Open Box') ? 'selected' : '' ?>>Open Box</option>
                            <option value="Tested Working" <?= ($product['condition_type'] === 'Tested Working') ? 'selected' : '' ?>>Tested & Certified Working</option>
                        </select>
                    </div>
                </div>

                <!-- Multi-Tier Pricing Engine -->
                <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 20px; margin: 20px 0;">
                    <h4 style="font-size: 14px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-calculator-fill text-primary"></i> Multi-Tier Pricing & Profit Tracking
                    </h4>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #475569;">1. Buying Price (Cost) *</label>
                            <input type="number" step="0.01" id="buying_price" name="buying_price" class="form-control" required value="<?= htmlspecialchars($product['buying_price']) ?>" style="font-weight: 700;">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #ea580c;">2. Wholesale Price (Reseller) *</label>
                            <input type="number" step="0.01" id="wholesale_price" name="wholesale_price" class="form-control" required value="<?= htmlspecialchars($product['wholesale_price']) ?>" style="font-weight: 700; color: #ea580c;">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #10b981;">3. Selling Price (Retail) *</label>
                            <input type="number" step="0.01" id="selling_price" name="selling_price" class="form-control" required value="<?= htmlspecialchars($product['selling_price']) ?>" style="font-weight: 800; font-size: 15px; color: #10b981;">
                        </div>
                    </div>

                    <!-- Margin Box -->
                    <div class="margin-calculator-box">
                        <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                            <i class="bi bi-lightning-charge-fill text-warning"></i> Real-Time Margin Projections:
                        </div>
                        <div class="margin-grid">
                            <div class="margin-stat-item">
                                <div class="margin-label">Retail Profit / Unit:</div>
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
                        <label class="form-label">Stock Quantity (Remaining Units in Store) *</label>
                        <input type="number" name="stock_qty" class="form-control" required value="<?= htmlspecialchars($product['stock_qty']) ?>" style="font-weight: 700;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Low Stock Alert Threshold</label>
                        <input type="number" name="min_stock_alert" class="form-control" value="<?= htmlspecialchars($product['min_stock_alert']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Original Price (Strike-through)</label>
                        <input type="number" step="0.01" name="original_price" class="form-control" value="<?= htmlspecialchars($product['original_price'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Warranty Period</label>
                        <input type="text" name="warranty_period" class="form-control" value="<?= htmlspecialchars($product['warranty_period']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Key Specifications (Pipe '|' Separated)</label>
                    <textarea name="specs" class="form-control" rows="2"><?= htmlspecialchars($product['specs'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Detailed Product Description & Condition</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>

                <!-- Current Image & Upload New -->
                <div class="form-group">
                    <label class="form-label">Product Image</label>
                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 8px;">
                        <img src="../<?= htmlspecialchars($product['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" style="width: 60px; height: 60px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 6px; background:#f8fafc;">
                        <input type="file" name="product_image" class="form-control" accept="image/*">
                    </div>
                </div>

                <div style="display: flex; gap: 24px; margin: 20px 0; padding: 14px; background: #f8fafc; border-radius: 8px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; font-size: 13.5px;">
                        <input type="checkbox" name="is_featured" value="1" <?= ($product['is_featured'] == 1) ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                        Feature on Homepage
                    </label>

                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; font-size: 13.5px;">
                        <input type="checkbox" name="is_deal" value="1" <?= ($product['is_deal'] == 1) ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                        Include in Flash Deals
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px;">
                    <a href="products.php" class="btn-admin btn-admin-outline">Cancel</a>
                    <button type="submit" class="btn-admin btn-admin-primary" style="padding: 12px 24px; font-size: 14px;">
                        <i class="bi bi-check2-circle"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

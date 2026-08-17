<?php
/**
 * Lubcan Technologies - Product & Inventory Management
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();

// AJAX Endpoint: Quick Stock Increment/Decrement (+ / -)
if (isset($_GET['action']) && $_GET['action'] === 'quick_stock' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $productId = (int)($_POST['product_id'] ?? 0);
    $adjType = sanitizeInput($_POST['action'] ?? '');

    if ($productId <= 0 || !in_array($adjType, ['plus', 'minus'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $pStmt = $db->prepare("SELECT stock_qty, min_stock_alert FROM products WHERE id = ?");
    $pStmt->execute([$productId]);
    $prod = $pStmt->fetch();

    if (!$prod) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $currentStock = (int)$prod['stock_qty'];
    $newStock = ($adjType === 'plus') ? $currentStock + 1 : max(0, $currentStock - 1);

    $updStmt = $db->prepare("UPDATE products SET stock_qty = ? WHERE id = ?");
    $updStmt->execute([$newStock, $productId]);

    $badgeHtml = getStockBadge($newStock, $prod['min_stock_alert']);

    echo json_encode([
        'success' => true,
        'new_stock' => $newStock,
        'badge_html' => $badgeHtml
    ]);
    exit;
}

// Filters & Querying
$catFilter = (int)($_GET['category_id'] ?? 0);
$stockStatus = sanitizeInput($_GET['stock_status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1";
$params = [];

if ($catFilter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $catFilter;
}

if ($stockStatus === 'low') {
    $sql .= " AND p.stock_qty <= p.min_stock_alert AND p.stock_qty > 0";
} elseif ($stockStatus === 'out') {
    $sql .= " AND p.stock_qty = 0";
}

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.brand LIKE ? OR p.model LIKE ?)";
    $sw = "%$search%";
    $params[] = $sw;
    $params[] = $sw;
    $params[] = $sw;
}

$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories for filter
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

$pageTitle = "Inventory & Products";
$pageHeader = "Inventory & Products Management";
require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (isset($_GET['msg'])): ?>
    <div class="admin-alert admin-alert-success">
        <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($_GET['msg']) ?>
    </div>
<?php endif; ?>

<!-- Top Actions & Filter Bar -->
<div class="admin-card">
    <div class="admin-card-body" style="padding: 16px;">
        <form action="products.php" method="GET" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 220px;">
                <input type="text" name="search" class="form-control" placeholder="Search by title, brand, model..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div style="min-width: 180px;">
                <select name="category_id" class="form-control" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="min-width: 160px;">
                <select name="stock_status" class="form-control" onchange="this.form.submit()">
                    <option value="">All Stock Levels</option>
                    <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Low Stock Alert</option>
                    <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock (0)</option>
                </select>
            </div>

            <button type="submit" class="btn-admin btn-admin-primary">
                <i class="bi bi-search"></i> Filter
            </button>
            <a href="products.php" class="btn-admin btn-admin-outline">Reset</a>
            
            <div style="margin-left: auto;">
                <a href="product-add.php" class="btn-admin btn-admin-success">
                    <i class="bi bi-plus-circle-fill"></i> Add New Product
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <div class="admin-card-title">
            <i class="bi bi-boxes text-primary"></i> Product Catalog (<?= count($products) ?> Items)
        </div>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category & Condition</th>
                    <th>Buying Price (Cost)</th>
                    <th>Wholesale Price</th>
                    <th>Selling Price (Retail)</th>
                    <th>Retail Margin</th>
                    <th>Stock Quantity</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 40px; color: #64748b;">No products found matching query.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                            $retailMargin = $p['selling_price'] - $p['buying_price'];
                            $retailMarginPct = ($p['selling_price'] > 0) ? round(($retailMargin / $p['selling_price']) * 100, 1) : 0;
                            $wholesaleMargin = $p['wholesale_price'] - $p['buying_price'];
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <img src="../<?= htmlspecialchars($p['main_image'] ?? 'assets/images/products/hp-840-g7.jpg') ?>" alt="<?= htmlspecialchars($p['title']) ?>" style="width: 44px; height: 44px; object-fit: contain; border-radius: 6px; border: 1px solid #e2e8f0; background: #f8fafc;">
                                    <div>
                                        <a href="product-edit.php?id=<?= $p['id'] ?>" style="font-weight: 700; color: #1e293b; display: block; max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= htmlspecialchars($p['title']) ?>
                                        </a>
                                        <div style="font-size: 11px; color: #64748b;">Brand: <strong><?= htmlspecialchars($p['brand']) ?></strong></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($p['category_name']) ?></div>
                                <div style="margin-top: 2px;"><?= getConditionBadge($p['condition_type']) ?></div>
                            </td>
                            <td>
                                <strong style="color: #64748b;"><?= formatPrice($p['buying_price']) ?></strong>
                            </td>
                            <td>
                                <strong style="color: #ea580c;"><?= formatPrice($p['wholesale_price']) ?></strong>
                                <div style="font-size: 11px; color: #15803d;">+<?= formatPrice($wholesaleMargin) ?> profit</div>
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 14.5px;"><?= formatPrice($p['selling_price']) ?></strong>
                            </td>
                            <td>
                                <strong style="color: #10b981;">+<?= formatPrice($retailMargin) ?></strong>
                                <span class="margin-pct pos" style="display: block; font-size: 11px;"><?= $retailMarginPct ?>% Margin</span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <span id="stock-badge-container-<?= $p['id'] ?>">
                                        <?= getStockBadge($p['stock_qty'], $p['min_stock_alert']) ?>
                                    </span>
                                    <!-- Quick Stock +/- adjuster -->
                                    <div class="stock-adjust-group">
                                        <button class="btn-stock-adj minus" data-product-id="<?= $p['id'] ?>" data-action="minus" title="Decrease Stock by 1">-</button>
                                        <span class="stock-qty-display" id="stock-display-<?= $p['id'] ?>"><?= $p['stock_qty'] ?></span>
                                        <button class="btn-stock-adj plus" data-product-id="<?= $p['id'] ?>" data-action="plus" title="Increase Stock by 1">+</button>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <a href="product-edit.php?id=<?= $p['id'] ?>" class="btn-admin btn-admin-outline btn-admin-sm" title="Edit Product">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="product-delete.php?id=<?= $p['id'] ?>" onclick="return confirm('Are you sure you want to delete this product?');" class="btn-admin btn-admin-danger btn-admin-sm" title="Delete Product">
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

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

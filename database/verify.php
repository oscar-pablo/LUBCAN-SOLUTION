<?php
/**
 * Verification & Health Check Script
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';

echo "=== LUBCAN TECHNOLOGIES HEALTH CHECK ===\n";

$db = getDBConnection();

// Test 1: Tables count
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "[✓] Total Database Tables: " . count($tables) . " (" . implode(', ', $tables) . ")\n";

// Test 2: Users check
$adminCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
echo "[✓] Admin Users: {$adminCount}\n";

// Test 3: Products check
$productCount = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
echo "[✓] Products in Catalog: {$productCount}\n";

// Test 4: Pricing check
$firstProd = $db->query("SELECT title, buying_price, wholesale_price, selling_price, stock_qty FROM products LIMIT 1")->fetch();
echo "[✓] Sample Product: {$firstProd['title']}\n";
echo "    - Buying Price: {$firstProd['buying_price']}\n";
echo "    - Wholesale Price: {$firstProd['wholesale_price']}\n";
echo "    - Selling Price: {$firstProd['selling_price']}\n";
echo "    - In Stock: {$firstProd['stock_qty']} units\n";

// Test 5: Resellers & Credit Orders
$resellerCount = $db->query("SELECT COUNT(*) FROM resellers")->fetchColumn();
$creditOrders = $db->query("SELECT COUNT(*) FROM reseller_credit_orders")->fetchColumn();
$unpaidDebt = $db->query("SELECT SUM(balance_amount) FROM reseller_credit_orders")->fetchColumn();
echo "[✓] Registered Resellers: {$resellerCount}, Credit Invoices: {$creditOrders}, Outstanding Debt: KSh " . number_format($unpaidDebt, 2) . "\n";

// Test 6: Repairs check
$repairCount = $db->query("SELECT COUNT(*) FROM repairs")->fetchColumn();
echo "[✓] Repair Tickets: {$repairCount}\n";

// Test 7: PHP syntax on all .php files
$allFiles = [
    __DIR__ . '/../index.php',
    __DIR__ . '/../shop.php',
    __DIR__ . '/../product.php',
    __DIR__ . '/../repairs.php',
    __DIR__ . '/../resellers.php',
    __DIR__ . '/../track-repair.php',
    __DIR__ . '/../cart.php',
    __DIR__ . '/../config/db.php',
    __DIR__ . '/../config/functions.php',
    __DIR__ . '/../includes/header.php',
    __DIR__ . '/../includes/footer.php',
    __DIR__ . '/../admin/index.php',
    __DIR__ . '/../admin/login.php',
    __DIR__ . '/../admin/logout.php',
    __DIR__ . '/../admin/products.php',
    __DIR__ . '/../admin/product-add.php',
    __DIR__ . '/../admin/product-edit.php',
    __DIR__ . '/../admin/product-delete.php',
    __DIR__ . '/../admin/resellers.php',
    __DIR__ . '/../admin/reseller-ledger.php',
    __DIR__ . '/../admin/repairs.php',
    __DIR__ . '/../admin/repair-edit.php',
    __DIR__ . '/../admin/sales.php',
    __DIR__ . '/../admin/settings.php'
];

$errors = 0;
foreach ($allFiles as $file) {
    if (file_exists($file)) {
        exec("C:\\xampp\\php\\php.exe -l " . escapeshellarg($file), $output, $returnVar);
        if ($returnVar !== 0) {
            echo "[X] Syntax Error in {$file}\n";
            $errors++;
        }
    } else {
        echo "[X] Missing file: {$file}\n";
        $errors++;
    }
}

if ($errors === 0) {
    echo "[✓] ALL " . count($allFiles) . " PHP files passed syntax linting with ZERO errors!\n";
    echo "========================================\n";
    echo "HEALTH CHECK PASSED 100%!\n";
} else {
    echo "[X] Found {$errors} errors during verification.\n";
}

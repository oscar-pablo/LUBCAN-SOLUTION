<?php
/**
 * Lubcan Technologies - Delete/Deactivate Product
 */
require_once __DIR__ . '/../config/functions.php';
requireAdmin();

$db = getDBConnection();
$productId = (int)($_GET['id'] ?? 0);

if ($productId > 0) {
    $stmt = $db->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
    $stmt->execute([$productId]);
    header('Location: products.php?msg=Product removed from catalog successfully.');
    exit;
}

header('Location: products.php');
exit;

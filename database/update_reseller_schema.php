<?php
/**
 * Update Resellers Schema: Add password_hash and pending/active/suspended/rejected status
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();

try {
    // Check if password_hash column exists
    $columns = $pdo->query("SHOW COLUMNS FROM resellers LIKE 'password_hash'")->fetchAll();
    if (empty($columns)) {
        $pdo->exec("ALTER TABLE resellers ADD COLUMN password_hash VARCHAR(255) NULL AFTER email");
        echo "[✓] Added password_hash column to resellers table.\n";
    }

    // Modify status column enum to include 'pending', 'active', 'suspended', 'rejected'
    $pdo->exec("ALTER TABLE resellers MODIFY COLUMN status ENUM('pending', 'active', 'suspended', 'rejected') DEFAULT 'pending'");
    echo "[✓] Updated resellers status ENUM.\n";

    // Set default password for existing sample resellers (password: 'reseller123')
    $sampleHash = password_hash('reseller123', PASSWORD_DEFAULT);
    $pdo->exec("UPDATE resellers SET password_hash = '{$sampleHash}' WHERE password_hash IS NULL OR password_hash = ''");
    echo "[✓] Updated sample resellers with default password 'reseller123'.\n";

} catch (Exception $e) {
    echo "[X] Error updating schema: " . $e->getMessage() . "\n";
}

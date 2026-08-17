<?php
/**
 * Lubcan Technologies - Database Initializer & Migrator
 */

require_once __DIR__ . '/../config/db.php';

echo "Initializing Lubcan Technologies Database...\n";

try {
    $pdo = getDBConnection();
    
    // Read and run schema
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schema);
    echo "[✓] Schema tables created/verified successfully.\n";
    
    // Read and run seed data
    $seed = file_get_contents(__DIR__ . '/seed.sql');
    $pdo->exec($seed);
    echo "[✓] Seed data inserted/updated successfully.\n";
    
    echo "====================================================\n";
    echo "Lubcan Technologies Database Setup Completed!\n";
    echo "Default Admin: admin | Password: admin123\n";
    echo "====================================================\n";
} catch (Exception $e) {
    echo "[X] Error initializing database: " . $e->getMessage() . "\n";
}

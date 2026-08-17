<?php
require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();
$newHash = password_hash('admin123', PASSWORD_DEFAULT);

echo "Generated fresh hash for 'admin123': " . $newHash . "\n";

// Update the user record in database
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin' OR id = 1");
$stmt->execute([$newHash]);

echo "Updated database users table.\n";

// Re-verify
$u = $pdo->query("SELECT * FROM users WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
echo "Verification check: " . (password_verify('admin123', $u['password_hash']) ? "PASSED (MATCH!)" : "FAILED") . "\n";

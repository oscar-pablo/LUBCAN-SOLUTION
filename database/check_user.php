<?php
require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();
$stmt = $pdo->query("SELECT * FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Users in database:\n";
foreach ($users as $u) {
    echo "ID: " . $u['id'] . "\n";
    echo "Username: " . $u['username'] . "\n";
    echo "Email: " . $u['email'] . "\n";
    echo "Hash: " . $u['password_hash'] . "\n";
    $verify = password_verify('admin123', $u['password_hash']);
    echo "password_verify('admin123') result: " . ($verify ? "TRUE (MATCH!)" : "FALSE (MISMATCH!)") . "\n";
}

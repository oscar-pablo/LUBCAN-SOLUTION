<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';

echo "Testing login authentication simulation...\n";

$inputUsername = 'admin';
$inputPassword = 'admin123';

$db = getDBConnection();
$stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
$stmt->execute([$inputUsername, $inputUsername]);
$user = $stmt->fetch();

if (!$user) {
    echo "[X] User not found!\n";
} else {
    echo "[✓] User record found: ID=" . $user['id'] . ", Username=" . $user['username'] . "\n";
    $matched = password_verify($inputPassword, $user['password_hash']);
    if ($matched) {
        echo "[✓] SUCCESS: Password matches! Login succeeds 100%!\n";
    } else {
        echo "[X] FAILED: Password mismatch!\n";
    }
}

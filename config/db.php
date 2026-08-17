<?php
/**
 * Lubcan Technologies - Database Connection Configuration
 */

// Define database constants
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lubcantech_db');
define('DB_CHARSET', 'utf8mb4');

// Initialize session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get PDO Database Connection
 * @return PDO
 */
function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // If database does not exist, try to connect without dbname and create it
            try {
                $tempPdo = new PDO("mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET, DB_USER, DB_PASS, $options);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                // Now connect to the new DB
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                // Auto-run schema
                $schemaFile = __DIR__ . '/../database/schema.sql';
                $seedFile = __DIR__ . '/../database/seed.sql';
                if (file_exists($schemaFile)) {
                    $pdo->exec(file_get_contents($schemaFile));
                }
                if (file_exists($seedFile)) {
                    $pdo->exec(file_get_contents($seedFile));
                }
            } catch (PDOException $ex) {
                die("Database Connection Error: " . $ex->getMessage());
            }
        }
    }
    return $pdo;
}

// Global db instance
$db = getDBConnection();

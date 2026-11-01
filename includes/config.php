<?php
// Start session properly
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Database configuration
define('DB_HOST', 'sql313.infinityfree.com');
define('DB_NAME', 'if0_41762557_fashion');
define('DB_USER', 'if0_41762557');
define('DB_PASS', 'Tworatwore2900');

// Site configuration
define('SITE_NAME', 'FashionHub');
define('SITE_URL', 'http://fashionhub26.page.gd');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
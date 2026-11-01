<?php
require_once 'includes/config.php';

echo "<h1>Database Connection Test</h1>";

// Test connection
if ($pdo) {
    echo "<p style='color:green'>✅ Database connected successfully!</p>";
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch();
    echo "<p>📦 Total products in database: " . $result['count'] . "</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "<p>👥 Total users in database: " . $result['count'] . "</p>";
    
} else {
    echo "<p style='color:red'>❌ Database connection failed!</p>";
}

// Show all tables
echo "<h2>Database Tables:</h2>";
$tables = $pdo->query("SHOW TABLES")->fetchAll();
echo "<ul>";
foreach($tables as $table) {
    echo "<li>" . implode('', $table) . "</li>";
}
echo "</ul>";
?>
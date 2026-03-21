<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Test database connection
try {
    require_once 'config/db_connect_infinityfree.php';
    echo "Database connection successful!<br>";
    
    // Test if admins table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
    echo "Admins table exists: " . ($stmt->rowCount() > 0 ? 'Yes' : 'No') . "<br>";
    
    // Show admin users
    if ($stmt->rowCount() > 0) {
        $admins = $pdo->query("SELECT * FROM admins")->fetchAll();
        echo "Number of admin users: " . count($admins) . "<br>";
        echo "<pre>";
        print_r($admins);
        echo "</pre>";
    }
    
} catch(PDOException $e) {
    die("ERROR: " . $e->getMessage());
}
?>

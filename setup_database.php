<?php
// Database Setup Script
// Run this first to create the database: http://localhost/MidtermSoftEng/setup_database.php

$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without specifying database
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>✅ Connected to MySQL server</h1>";

    // Drop existing database if exists
    echo "<h2>🗑️ Dropping existing database...</h2>";
    $pdo->exec("DROP DATABASE IF EXISTS eduschedule_db");

    // Create new database
    echo "<h2>🆕 Creating new database...</h2>";
    $pdo->exec("CREATE DATABASE eduschedule_db");
    echo "<p>✅ Database 'eduschedule_db' created successfully</p>";

    // Use the new database
    $pdo->exec("USE eduschedule_db");

    // Create admins table
    echo "<h2>👑 Creating admins table...</h2>";
    $pdo->exec("CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert default admin (username: admin, password: admin123)
    $pdo->exec("INSERT INTO admins (username, password_hash)
    VALUES (
        'admin',
        -- Password: admin123
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
    )");
    echo "<p>✅ Created admin user: admin / admin123</p>";

    // Create teachers table
    echo "<h2>👨‍🏫 Creating teachers table...</h2>";
    $pdo->exec("CREATE TABLE teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Insert a test teacher (password: 123)
    $pdo->exec("INSERT INTO teachers (first_name, last_name, email, password_hash)
    VALUES (
        'Teacher',
        'One',
        'teacher@test.com',
        -- Password: 123
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
    )");
    echo "<p>✅ Created test teacher: teacher@test.com / 123</p>";

    // Create sessions table
    echo "<h2>🔐 Creating sessions table...</h2>";
    $pdo->exec("CREATE TABLE sessions (
        id VARCHAR(255) PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('teacher', 'admin') NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES teachers(id) ON DELETE CASCADE
    )");

    // Create indexes for better performance
    $pdo->exec("CREATE INDEX idx_teacher_email ON teachers(email)");
    $pdo->exec("CREATE INDEX idx_session_user ON sessions(user_id, user_type)");

    echo "<p>✅ Created indexes for better performance</p>";

    echo "<h2>🎉 Database setup complete!</h2>";
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>Test Accounts:</strong><br>";
    echo "👨‍🏫 Teacher: teacher@test.com / 123<br>";
    echo "🔑 Admin: admin / admin123<br>";
    echo "</div>";

    echo "<p><a href='setup_web.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Continue to Schedule Setup</a></p>";

} catch(PDOException $e) {
    echo "<h1>❌ Database error: " . $e->getMessage() . "</h1>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL server is started</li>";
    echo "<li>PHP PDO MySQL driver is enabled</li>";
    echo "</ul>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}
h1 { color: #333; }
h2 { color: #555; margin-top: 30px; }
p { margin: 15px 0; }
</style>

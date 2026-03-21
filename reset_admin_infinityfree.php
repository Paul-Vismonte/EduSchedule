<?php
// Admin Account Reset for InfinityFree
// Upload and run this to reset admin credentials

require_once 'config/db_connect_infinityfree.php';

try {
    // Delete existing admin
    $pdo->exec("DELETE FROM admins WHERE username = 'admin'");
    
    // Insert new admin with password: admin123
    $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
    $stmt->execute(['admin', $passwordHash]);
    
    echo "<h2>✅ Admin account reset successfully!</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><a href='admin_login.php'>Click here to login</a></p>";
    
    // Test the password
    $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify('admin123', $admin['password_hash'])) {
        echo "<p>✅ Password verification test passed!</p>";
    } else {
        echo "<p>❌ Password verification test failed!</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Error resetting admin account:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    
    // Debug info
    echo "<h3>Debug Info:</h3>";
    echo "<p>Database Host: sql210.infinityfree.com</p>";
    echo "<p>Database Name: if0_41429881_eduschedule_db</p>";
    echo "<p>Username: if0_41429881</p>";
}
?>

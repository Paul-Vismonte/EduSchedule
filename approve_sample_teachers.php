<?php
// Update sample teachers to be approved for testing
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Mark existing teachers as approved
    $approvedCount = $pdo->exec("UPDATE teachers SET is_approved = TRUE, approved_at = NOW() WHERE is_approved = FALSE");

    if ($approvedCount > 0) {
        echo "✅ Approved $approvedCount teacher(s) for schedule viewing\n";
    } else {
        echo "ℹ️ All teachers are already approved or no teachers found\n";
    }

    // Check current approved teachers count
    $approvedTeachers = $pdo->query('SELECT COUNT(*) FROM teachers WHERE is_approved = TRUE')->fetchColumn();
    echo "📊 Total approved teachers: $approvedTeachers\n";

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

<?php
// Delete all subjects script
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Count current subjects
    $count = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    echo "Current subjects count: $count\n\n";

    if ($count > 0) {
        // Delete all subjects
        $deleted = $pdo->exec('DELETE FROM subjects');
        echo "✅ Deleted $deleted subject(s) from database\n";

        // Verify deletion
        $newCount = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
        echo "Remaining subjects count: $newCount\n";

        if ($newCount == 0) {
            echo "🎉 All subjects successfully deleted!\n";
        } else {
            echo "⚠️ Warning: $newCount subjects still remain\n";
        }
    } else {
        echo "ℹ️ No subjects found to delete\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

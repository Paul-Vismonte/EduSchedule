<?php
// Verify deletion results
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Check final counts
    $subjectsCount = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    $schedulesCount = $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();

    echo "📊 Final Database Status:\n";
    echo "Subjects: $subjectsCount\n";
    echo "Schedules: $schedulesCount\n";

    if ($subjectsCount == 0) {
        echo "✅ All subjects have been deleted\n";
    } else {
        echo "⚠️ $subjectsCount subjects still remain\n";
    }

    if ($schedulesCount < 168) {
        echo "✅ Schedule 168 has been deleted\n";
    } else {
        echo "⚠️ Schedule deletion may not have completed\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

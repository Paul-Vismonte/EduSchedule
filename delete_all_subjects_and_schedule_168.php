<?php
// Delete all subjects and schedule 168
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Count current subjects
    $subjectsCount = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    echo "Current subjects count: $subjectsCount\n";

    // Delete all subjects
    if ($subjectsCount > 0) {
        $deletedSubjects = $pdo->exec('DELETE FROM subjects');
        echo "✅ Deleted $deletedSubjects subject(s) from database\n";

        // Verify subjects deletion
        $newSubjectsCount = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
        echo "Remaining subjects count: $newSubjectsCount\n";

        if ($newSubjectsCount == 0) {
            echo "🎉 All subjects successfully deleted!\n";
        } else {
            echo "⚠️ Warning: $newSubjectsCount subjects still remain\n";
        }
    } else {
        echo "ℹ️ No subjects found to delete\n";
    }

    echo "\n" . str_repeat('-', 50) . "\n\n";

    // Count current schedules
    $schedulesCount = $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
    echo "Current schedules count: $schedulesCount\n";

    // Check if schedule 168 exists
    $checkStmt = $pdo->prepare('SELECT id, title FROM schedules WHERE id = ?');
    $checkStmt->execute([168]);
    $schedule = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($schedule) {
        echo "Found schedule 168: {$schedule['title']}\n";

        // Delete schedule 168
        $deleteStmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
        $deleteStmt->execute([168]);

        $deletedRows = $deleteStmt->rowCount();
        echo "✅ Deleted $deletedRows schedule(s) with ID 168\n";

        // Verify schedule 168 deletion
        $verifyStmt = $pdo->prepare('SELECT COUNT(*) FROM schedules WHERE id = ?');
        $verifyStmt->execute([168]);
        $stillExists = $verifyStmt->fetchColumn();

        if ($stillExists == 0) {
            echo "✅ Schedule 168 successfully deleted!\n";
        } else {
            echo "❌ Schedule 168 still exists in database\n";
        }
    } else {
        echo "ℹ️ Schedule 168 not found in database\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

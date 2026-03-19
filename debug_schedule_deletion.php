<?php
// Debug script to test schedule deletion
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Check current schedules count
    $count = $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
    echo "Current schedules count: $count\n\n";

    if ($count > 0) {
        // Get a sample schedule ID for testing
        $sampleSchedule = $pdo->query('SELECT id, teacher_id, title FROM schedules LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        if ($sampleSchedule) {
            $scheduleId = $sampleSchedule['id'];
            echo "Testing deletion of schedule ID: $scheduleId\n";
            echo "Schedule details: {$sampleSchedule['title']} (Teacher ID: {$sampleSchedule['teacher_id']})\n\n";

            // Test the deletion
            $stmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
            $stmt->execute([$scheduleId]);

            $rowCount = $stmt->rowCount();
            echo "Rows affected by deletion: $rowCount\n";

            if ($rowCount > 0) {
                echo "✅ Deletion successful!\n";

                // Verify the schedule was actually deleted
                $verifyStmt = $pdo->prepare('SELECT COUNT(*) FROM schedules WHERE id = ?');
                $verifyStmt->execute([$scheduleId]);
                $stillExists = $verifyStmt->fetchColumn();

                if ($stillExists == 0) {
                    echo "✅ Schedule completely removed from database\n";
                } else {
                    echo "❌ Schedule still exists in database\n";
                }
            } else {
                echo "❌ No rows were affected by the deletion\n";
                echo "This could mean:\n";
                echo "- Schedule ID doesn't exist\n";
                echo "- Foreign key constraints prevent deletion\n";
                echo "- Database permissions issue\n";
            }
        } else {
            echo "❌ No schedules found to test with\n";
        }
    } else {
        echo "ℹ️ No schedules found in database\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>

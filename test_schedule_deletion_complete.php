<?php
// Create a test schedule and then delete it to verify deletion works
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Create a test schedule
    $testScheduleId = null;
    try {
        // Get a teacher and subject for the test
        $teacher = $pdo->query('SELECT id FROM teachers LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $subject = $pdo->query('SELECT id FROM subjects LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $classroom = $pdo->query('SELECT id FROM classrooms LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        if ($teacher && $subject && $classroom) {
            $stmt = $pdo->prepare('INSERT INTO schedules (teacher_id, subject_id, classroom_id, title, date, start_time, end_time, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $result = $stmt->execute([
                $teacher['id'],
                $subject['id'],
                $classroom['id'],
                'Test Schedule for Deletion',
                date('Y-m-d', strtotime('+1 day')),
                '09:00:00',
                '10:00:00',
                'Test Location',
                'Test notes for deletion verification'
            ]);

            if ($result) {
                $testScheduleId = $pdo->lastInsertId();
                echo "✅ Created test schedule with ID: $testScheduleId\n";

                // Now test deletion
                $deleteStmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
                $deleteStmt->execute([$testScheduleId]);

                $deleteRowCount = $deleteStmt->rowCount();
                echo "Deletion affected $deleteRowCount rows\n";

                if ($deleteRowCount > 0) {
                    echo "✅ Test schedule deletion successful!\n";

                    // Verify it's gone
                    $verifyStmt = $pdo->prepare('SELECT COUNT(*) FROM schedules WHERE id = ?');
                    $verifyStmt->execute([$testScheduleId]);
                    $stillExists = $verifyStmt->fetchColumn();

                    if ($stillExists == 0) {
                        echo "✅ Test schedule completely removed from database\n";
                        echo "🎉 Schedule deletion is working perfectly!\n";
                    } else {
                        echo "❌ Test schedule still exists in database\n";
                    }
                } else {
                    echo "❌ Test schedule deletion failed - no rows affected\n";
                }
            } else {
                echo "❌ Failed to create test schedule\n";
            }
        } else {
            echo "❌ Missing test data (teacher/subject/classroom)\n";
        }

    } catch (PDOException $e) {
        echo "❌ Error during test: " . $e->getMessage() . "\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
}
?>

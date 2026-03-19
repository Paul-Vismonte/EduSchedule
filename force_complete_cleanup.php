<?php
// Force delete everything - subjects and remaining schedules
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Database connection: SUCCESS\n\n";

    // Count and delete subjects
    $subjectsCount = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    echo "Current subjects count: $subjectsCount\n";

    if ($subjectsCount > 0) {
        $deletedSubjects = $pdo->exec('DELETE FROM subjects');
        echo "✅ FORCE DELETED $deletedSubjects subject(s)\n";
    }

    // Count and delete schedules
    $schedulesCount = $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
    echo "Current schedules count: $schedulesCount\n";

    if ($schedulesCount > 0) {
        $deletedSchedules = $pdo->exec('DELETE FROM schedules');
        echo "✅ FORCE DELETED $deletedSchedules schedule(s)\n";
    }

    // Also clear classrooms and teachers if needed
    $classroomsCount = $pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn();
    $teachersCount = $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();

    echo "\n📊 Additional cleanup:\n";
    echo "Classrooms: $classroomsCount\n";
    echo "Teachers: $teachersCount\n";

    if ($classroomsCount > 0) {
        $deletedClassrooms = $pdo->exec('DELETE FROM classrooms');
        echo "✅ FORCE DELETED $deletedClassrooms classroom(s)\n";
    }

    if ($teachersCount > 0) {
        $deletedTeachers = $pdo->exec('DELETE FROM teachers');
        echo "✅ FORCE DELETED $deletedTeachers teacher(s)\n";
    }

    // Final verification
    echo "\n" . str_repeat('=', 50) . "\n";
    echo "FINAL DATABASE STATUS:\n";
    echo str_repeat('=', 50) . "\n";

    $finalSubjects = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    $finalSchedules = $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
    $finalClassrooms = $pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn();
    $finalTeachers = $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();

    echo "📚 Subjects: $finalSubjects\n";
    echo "📅 Schedules: $finalSchedules\n";
    echo "🏫 Classrooms: $finalClassrooms\n";
    echo "👨‍🏫 Teachers: $finalTeachers\n";

    if ($finalSubjects == 0 && $finalSchedules == 0 && $finalClassrooms == 0 && $finalTeachers == 0) {
        echo "\n🎉 COMPLETE CLEANUP SUCCESSFUL!\n";
        echo "🗑️ All data has been removed from the database\n";
    } else {
        echo "\n⚠️ Some data still remains\n";
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

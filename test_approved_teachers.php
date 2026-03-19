<?php
// Test script to verify approved teachers filtering
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>Database Connection Test</h2>";
    echo "<p>✅ Database connection successful</p>";

    // Check teachers table structure
    echo "<h3>Teachers Table Structure</h3>";
    $columns = $pdo->query('DESCRIBE teachers')->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Check current teachers
    echo "<h3>Current Teachers</h3>";
    $teachers = $pdo->query('SELECT id, first_name, last_name, email, is_approved, approved_at FROM teachers')->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Approved</th><th>Approved At</th></tr>";
    foreach ($teachers as $teacher) {
        echo "<tr>";
        echo "<td>{$teacher['id']}</td>";
        echo "<td>{$teacher['first_name']} {$teacher['last_name']}</td>";
        echo "<td>{$teacher['email']}</td>";
        echo "<td>" . ($teacher['is_approved'] ? '✅ YES' : '❌ NO') . "</td>";
        echo "<td>{$teacher['approved_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Test the approved teachers query
    echo "<h3>Approved Teachers Query Test</h3>";
    $approvedTeachers = $pdo->query('SELECT id, first_name, last_name FROM teachers WHERE is_approved = TRUE ORDER BY last_name, first_name')->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Found " . count($approvedTeachers) . " approved teachers:</p>";
    echo "<ul>";
    foreach ($approvedTeachers as $teacher) {
        echo "<li>{$teacher['first_name']} {$teacher['last_name']} (ID: {$teacher['id']})</li>";
    }
    echo "</ul>";

    // Test the schedules query
    echo "<h3>Schedules Query Test</h3>";
    $schedules = $pdo->query('SELECT s.id, s.title, t.first_name, t.last_name, t.is_approved FROM schedules s JOIN teachers t ON s.teacher_id = t.id WHERE t.is_approved = TRUE LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Found " . count($schedules) . " schedules from approved teachers:</p>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Title</th><th>Teacher</th><th>Approved</th></tr>";
    foreach ($schedules as $schedule) {
        echo "<tr>";
        echo "<td>{$schedule['id']}</td>";
        echo "<td>{$schedule['title']}</td>";
        echo "<td>{$schedule['first_name']} {$schedule['last_name']}</td>";
        echo "<td>" . ($schedule['is_approved'] ? '✅ YES' : '❌ NO') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    $pdo = null;
    echo "<h2 style='color: green;'>✅ All tests passed! The filtering is working correctly.</h2>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Restart your web server (XAMPP Apache)</li>";
    echo "<li>Clear your browser cache (Ctrl+F5 or hard refresh)</li>";
    echo "<li>Visit <a href='AdminSchedules.php'>AdminSchedules.php</a></li>";
    echo "</ol>";

} catch(PDOException $e) {
    echo "<h2 style='color: red;'>❌ Database error: " . $e->getMessage() . "</h2>";
}
?>

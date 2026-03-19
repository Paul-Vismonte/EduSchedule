<?php
// Schedule System Verification Script
// Run this to verify everything is working: http://localhost/MidtermSoftEng/verify_setup.php

$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>✅ Connected to database successfully</h1>";

    echo "<h2>📊 Database Tables Status:</h2>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; font-family: monospace;'>";

    $tables = ['admins', 'teachers', 'subjects', 'classrooms', 'schedules'];
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "  ✅ $table: {$result['count']} records<br>";
        } catch(PDOException $e) {
            echo "  ❌ $table: Error - " . $e->getMessage() . "<br>";
        }
    }
    echo "</div>";

    echo "<h2>👥 User Accounts:</h2>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; font-family: monospace;'>";

    // Check admin accounts
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  👑 Admins: {$result['count']} accounts<br>";

    // Check teacher accounts
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = TRUE");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  👨‍🏫 Approved Teachers: {$result['count']} accounts<br>";

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = FALSE");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  ⏳ Pending Teachers: {$result['count']} accounts<br>";

    echo "</div>";

    echo "<h2>📋 Sample Data Preview:</h2>";

    // Show sample subjects
    echo "<h3>📚 Subjects:</h3>";
    $stmt = $pdo->query("SELECT * FROM subjects LIMIT 5");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($subjects) > 0) {
        echo "<ul>";
        foreach ($subjects as $subject) {
            echo "<li>{$subject['name']}" . ($subject['code'] ? " ({$subject['code']})" : "") . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No subjects found</p>";
    }

    // Show sample classrooms
    echo "<h3>🏫 Classrooms:</h3>";
    $stmt = $pdo->query("SELECT * FROM classrooms LIMIT 5");
    $classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($classrooms) > 0) {
        echo "<ul>";
        foreach ($classrooms as $classroom) {
            echo "<li>{$classroom['name']}" . ($classroom['capacity'] ? " (Capacity: {$classroom['capacity']})" : "") . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No classrooms found</p>";
    }

    // Show recent schedules
    echo "<h3>📅 Recent Schedules:</h3>";
    $stmt = $pdo->query("SELECT s.*, t.first_name, t.last_name, subj.name as subject_name, c.name as classroom_name
                         FROM schedules s
                         JOIN teachers t ON s.teacher_id = t.id
                         LEFT JOIN subjects subj ON s.subject_id = subj.id
                         LEFT JOIN classrooms c ON s.classroom_id = c.id
                         ORDER BY s.date DESC, s.start_time DESC LIMIT 5");
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($schedules) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'><th>Date</th><th>Time</th><th>Teacher</th><th>Subject</th><th>Classroom</th></tr>";
        foreach ($schedules as $schedule) {
            echo "<tr>";
            echo "<td>{$schedule['date']}</td>";
            echo "<td>{$schedule['start_time']} - {$schedule['end_time']}</td>";
            echo "<td>{$schedule['first_name']} {$schedule['last_name']}</td>";
            echo "<td>{$schedule['subject_name']}</td>";
            echo "<td>{$schedule['classroom_name']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No schedules found</p>";
    }

    echo "<h2>🎯 Ready to Test!</h2>";
    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>Test the system:</strong><br>";
    echo "1. <a href='admin_login.php'>Login as Admin</a> (admin / admin123)<br>";
    echo "2. <a href='login.php'>Login as Teacher</a> (teacher@test.com / 123)<br>";
    echo "3. <a href='AdminSchedules.php'>View Admin Schedules</a><br>";
    echo "4. <a href='MySchedule.php'>View Teacher Schedule</a><br>";
    echo "5. <a href='SchedulingAdmin.php'>Create New Schedules</a><br>";
    echo "</div>";

} catch(PDOException $e) {
    echo "<h1>❌ Database error: " . $e->getMessage() . "</h1>";
    echo "<p>Please run the setup scripts in order:</p>";
    echo "<ol>";
    echo "<li><a href='setup_database.php'>Setup Database</a></li>";
    echo "<li><a href='setup_web.php'>Setup Schedule System</a></li>";
    echo "</ol>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}
h1 { color: #333; }
h2 { color: #555; margin-top: 30px; }
h3 { color: #666; margin-top: 25px; }
table { border: 1px solid #ddd; }
th, td { padding: 8px 12px; text-align: left; }
th { background-color: #f8f9fa; }
</style>

<?php
// Schedule System Test Script
// Run this to verify the schedule system is working: http://localhost/MidtermSoftEng/test_schedules.php

$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>✅ Database connected successfully</h1>";

    // Test 1: Check if we have approved teachers
    echo "<h2>👨‍🏫 Teachers Status:</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = TRUE");
    $approvedTeachers = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>✅ Approved teachers: {$approvedTeachers['count']}</p>";

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = FALSE");
    $pendingTeachers = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>⏳ Pending teachers: {$pendingTeachers['count']}</p>";

    // Test 2: Check schedules count
    echo "<h2>📅 Schedules Status:</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM schedules");
    $totalSchedules = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>📊 Total schedules: {$totalSchedules['count']}</p>";

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM schedules s JOIN teachers t ON s.teacher_id = t.id WHERE t.is_approved = TRUE");
    $approvedSchedules = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>✅ Approved teacher schedules: {$approvedSchedules['count']}</p>";

    // Test 3: Show sample data
    echo "<h2>📋 Sample Schedule Data:</h2>";
    $stmt = $pdo->query("SELECT s.*, t.first_name, t.last_name, subj.name as subject_name
                         FROM schedules s
                         JOIN teachers t ON s.teacher_id = t.id
                         LEFT JOIN subjects subj ON s.subject_id = subj.id
                         WHERE t.is_approved = TRUE
                         ORDER BY s.date, s.start_time
                         LIMIT 5");
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($schedules) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'><th>Date</th><th>Time</th><th>Teacher</th><th>Subject</th></tr>";
        foreach ($schedules as $schedule) {
            echo "<tr>";
            echo "<td>{$schedule['date']}</td>";
            echo "<td>{$schedule['start_time']} - {$schedule['end_time']}</td>";
            echo "<td>{$schedule['first_name']} {$schedule['last_name']}</td>";
            echo "<td>{$schedule['subject_name']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No schedules found for approved teachers</p>";
    }

    echo "<h2>🎯 System Status:</h2>";
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px;'>";

    if ($approvedTeachers['count'] > 0 && $approvedSchedules['count'] > 0) {
        echo "<h3>✅ System is working correctly!</h3>";
        echo "<p>Both admin and teacher schedule views should be functional.</p>";
    } else {
        echo "<h3>⚠️ Setup may be incomplete</h3>";
        echo "<p>Run the setup scripts to create sample data.</p>";
    }

    echo "<strong>Test Links:</strong><br>";
    echo "<a href='admin_login.php'>Admin Login</a> | ";
    echo "<a href='login.php'>Teacher Login</a> | ";
    echo "<a href='AdminSchedules.php'>Admin Schedules</a> | ";
    echo "<a href='MySchedule.php'>Teacher Schedule</a>";
    echo "</div>";

} catch(PDOException $e) {
    echo "<h1>❌ Database error: " . $e->getMessage() . "</h1>";
    echo "<p>Please run the setup scripts first.</p>";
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
table { border: 1px solid #ddd; }
th, td { padding: 8px 12px; text-align: left; }
th { background-color: #f8f9fa; }
</style>

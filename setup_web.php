<?php
// Web-based Schedule System Setup
// Access this file through: http://localhost/MidtermSoftEng/setup_web.php

$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h1>✅ Connected to database successfully</h1>";

    // 1. Create/ensure schedules table exists
    echo "<h2>📋 Setting up schedules table...</h2>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        subject_id INT NULL,
        classroom_id INT NULL,
        title VARCHAR(150) NOT NULL,
        date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        location VARCHAR(150) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_teacher_date (teacher_id, date),
        CONSTRAINT fk_sched_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
        CONSTRAINT fk_sched_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
        CONSTRAINT fk_sched_classroom FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Create/ensure subjects table exists
    echo "<h2>📚 Setting up subjects table...</h2>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(32) DEFAULT NULL,
        name VARCHAR(150) NOT NULL,
        UNIQUE KEY uniq_subject (code, name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Create/ensure classrooms table exists
    echo "<h2>🏫 Setting up classrooms table...</h2>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS classrooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        capacity INT DEFAULT NULL,
        UNIQUE KEY uniq_classroom (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Add approval columns to teachers table if they don't exist
    echo "<h2>👨‍🏫 Setting up teacher approval system...</h2>";
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN is_approved BOOLEAN DEFAULT FALSE");
        echo "<p>✅ Added is_approved column</p>";
    } catch(PDOException $e) {
        echo "<p>ℹ️ is_approved column may already exist: " . $e->getMessage() . "</p>";
    }
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL");
        echo "<p>✅ Added approved_at column</p>";
    } catch(PDOException $e) {
        echo "<p>ℹ️ approved_at column may already exist: " . $e->getMessage() . "</p>";
    }
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN approved_by INT NULL");
        echo "<p>✅ Added approved_by column</p>";
    } catch(PDOException $e) {
        echo "<p>ℹ️ approved_by column may already exist: " . $e->getMessage() . "</p>";
    }

    // 5. Approve the test teacher
    echo "<h2>✅ Approving test teacher...</h2>";
    $stmt = $pdo->prepare("UPDATE teachers SET is_approved = TRUE, approved_at = NOW() WHERE email = ?");
    $stmt->execute(['teacher@test.com']);
    $approvedCount = $stmt->rowCount();
    echo "<p>✅ Approved $approvedCount teacher(s)</p>";

    // 6. Create sample subjects
    echo "<h2>📚 Creating sample subjects...</h2>";
    $sampleSubjects = [
        ['MATH101', 'Mathematics 101'],
        ['ENG101', 'English Literature'],
        ['PHYS101', 'Physics Fundamentals'],
        ['CHEM101', 'Chemistry Basics'],
        ['HIST101', 'World History'],
        ['CS101', 'Computer Science'],
        ['BIO101', 'Biology'],
        ['ART101', 'Visual Arts']
    ];

    $subjectCount = 0;
    foreach ($sampleSubjects as $subject) {
        try {
            $stmt = $pdo->prepare("INSERT INTO subjects (code, name) VALUES (?, ?)");
            $stmt->execute($subject);
            $subjectCount++;
        } catch(PDOException $e) {
            // Subject might already exist
        }
    }
    echo "<p>✅ Created $subjectCount sample subjects</p>";

    // 7. Create sample classrooms
    echo "<h2>🏫 Creating sample classrooms...</h2>";
    $sampleClassrooms = [
        ['Room 101', 30],
        ['Room 102', 25],
        ['Room 201', 35],
        ['Room 202', 40],
        ['Room 301', 20],
        ['Auditorium A', 100],
        ['Lab 1', 15],
        ['Lab 2', 15]
    ];

    $classroomCount = 0;
    foreach ($sampleClassrooms as $classroom) {
        try {
            $stmt = $pdo->prepare("INSERT INTO classrooms (name, capacity) VALUES (?, ?)");
            $stmt->execute($classroom);
            $classroomCount++;
        } catch(PDOException $e) {
            // Classroom might already exist
        }
    }
    echo "<p>✅ Created $classroomCount sample classrooms</p>";

    // 8. Create sample schedules
    echo "<h2>📅 Creating sample schedules...</h2>";

    // Get teacher ID
    $stmt = $pdo->query("SELECT id FROM teachers WHERE email = 'teacher@test.com'");
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    $teacherId = $teacher['id'];

    // Get some subject and classroom IDs
    $stmt = $pdo->query("SELECT id FROM subjects LIMIT 4");
    $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->query("SELECT id FROM classrooms LIMIT 4");
    $classrooms = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $currentWeek = strtotime('monday this week');
    $successCount = 0;

    for ($day = 0; $day < 5; $day++) { // Monday to Friday
        for ($hour = 9; $hour <= 15; $hour += 2) { // 9 AM to 3 PM, every 2 hours
            $date = date('Y-m-d', strtotime("+$day days", $currentWeek));
            $startTime = sprintf('%02d:00:00', $hour);
            $endTime = sprintf('%02d:00:00', $hour + 2);

            if (count($subjects) > 0 && count($classrooms) > 0) {
                $subjectId = $subjects[array_rand($subjects)];
                $classroomId = $classrooms[array_rand($classrooms)];

                try {
                    $stmt = $pdo->prepare("INSERT INTO schedules (teacher_id, subject_id, classroom_id, title, date, start_time, end_time, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$teacherId, $subjectId, $classroomId, 'Regular Class', $date, $startTime, $endTime, 'Main Campus']);
                    $successCount++;
                } catch(PDOException $e) {
                    // Schedule might already exist or conflict
                }
            }
        }
    }

    echo "<p>✅ Created $successCount sample schedules</p>";

    // 9. Display summary
    echo "<h2>📊 Database Summary:</h2>";
    echo "<div style='background: #f5f5f5; padding: 15px; border-radius: 5px; font-family: monospace;'>";

    $tables = ['teachers', 'subjects', 'classrooms', 'schedules'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "  • $table: {$result['count']} records<br>";
    }

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = TRUE");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  • Approved teachers: {$result['count']} teachers<br>";

    echo "</div>";

    echo "<h2>🎉 Schedule system setup complete!</h2>";
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>Test Accounts:</strong><br>";
    echo "👨‍🏫 Teacher: teacher@test.com / 123<br>";
    echo "🔑 Admin: admin / admin123<br>";
    echo "</div>";

    echo "<p><a href='AdminSchedules.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Admin Schedules</a> ";
    echo "<a href='MySchedule.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Teacher Schedule</a></p>";

} catch(PDOException $e) {
    echo "<h1>❌ Database error: " . $e->getMessage() . "</h1>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL server is started</li>";
    echo "<li>Database 'eduschedule_db' exists (run setup.sql first)</li>";
    echo "</ul>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}
h1 { color: #333; }
h2 { color: #555; margin-top: 30px; }
p { margin: 15px 0; }
</style>

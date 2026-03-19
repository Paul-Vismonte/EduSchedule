<?php
// Comprehensive Schedule System Setup Script
// This script sets up the complete schedule system with sample data

$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ Connected to database successfully\n\n";

    // 1. Create/ensure schedules table exists
    echo "📋 Setting up schedules table...\n";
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
    echo "📚 Setting up subjects table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(32) DEFAULT NULL,
        name VARCHAR(150) NOT NULL,
        UNIQUE KEY uniq_subject (code, name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Create/ensure classrooms table exists
    echo "🏫 Setting up classrooms table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS classrooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        capacity INT DEFAULT NULL,
        UNIQUE KEY uniq_classroom (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. Add approval columns to teachers table if they don't exist
    echo "👨‍🏫 Setting up teacher approval system...\n";
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN is_approved BOOLEAN DEFAULT FALSE");
    } catch(PDOException $e) {
        // Column might already exist
    }
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL");
    } catch(PDOException $e) {
        // Column might already exist
    }
    try {
        $pdo->exec("ALTER TABLE teachers ADD COLUMN approved_by INT NULL");
    } catch(PDOException $e) {
        // Column might already exist
    }

    // 5. Approve the test teacher
    echo "✅ Approving test teacher...\n";
    $stmt = $pdo->prepare("UPDATE teachers SET is_approved = TRUE, approved_at = NOW() WHERE email = ?");
    $stmt->execute(['teacher@test.com']);
    $approvedCount = $stmt->rowCount();
    echo "✅ Approved $approvedCount teacher(s)\n";

    // 6. Create sample subjects
    echo "📚 Creating sample subjects...\n";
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

    foreach ($sampleSubjects as $subject) {
        try {
            $stmt = $pdo->prepare("INSERT INTO subjects (code, name) VALUES (?, ?)");
            $stmt->execute($subject);
        } catch(PDOException $e) {
            // Subject might already exist
        }
    }
    echo "✅ Created " . count($sampleSubjects) . " sample subjects\n";

    // 7. Create sample classrooms
    echo "🏫 Creating sample classrooms...\n";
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

    foreach ($sampleClassrooms as $classroom) {
        try {
            $stmt = $pdo->prepare("INSERT INTO classrooms (name, capacity) VALUES (?, ?)");
            $stmt->execute($classroom);
        } catch(PDOException $e) {
            // Classroom might already exist
        }
    }
    echo "✅ Created " . count($sampleClassrooms) . " sample classrooms\n";

    // 8. Create sample schedules
    echo "📅 Creating sample schedules...\n";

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

    echo "✅ Created $successCount sample schedules\n";

    // 9. Display summary
    echo "\n📊 Database Summary:\n";

    $tables = ['teachers', 'subjects', 'classrooms', 'schedules'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "  • $table: {$result['count']} records\n";
    }

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM teachers WHERE is_approved = TRUE");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  • Approved teachers: {$result['count']} teachers\n";

    echo "\n🎉 Schedule system setup complete!\n";
    echo "📝 Test teacher login: teacher@test.com / 123\n";
    echo "🔑 Admin login: admin / admin123\n";

} catch(PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    exit(1);
}
?>

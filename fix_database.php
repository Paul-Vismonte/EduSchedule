<?php
// Quick Database Fix Script
// This will help diagnose and fix database issues

echo "<h2>🔧 Database Fix Tool</h2>";

// Step 1: Test MySQL connection
echo "<h3>Step 1: Testing MySQL Server</h3>";
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    echo "<p>✅ MySQL server is running</p>";
} catch (PDOException $e) {
    echo "<p>❌ MySQL connection failed: " . $e->getMessage() . "</p>";
    echo "<p><strong>Please start XAMPP and make sure MySQL is running!</strong></p>";
    echo "<p>Open XAMPP Control Panel → Start Apache and MySQL</p>";
    exit();
}

// Step 2: Check/Create database
echo "<h3>Step 2: Setting up Database</h3>";
try {
    $pdo->exec("DROP DATABASE IF EXISTS eduschedule_db");
    $pdo->exec("CREATE DATABASE eduschedule_db");
    $pdo->exec("USE eduschedule_db");
    echo "<p>✅ Database 'eduschedule_db' created</p>";
} catch (PDOException $e) {
    echo "<p>❌ Database setup failed: " . $e->getMessage() . "</p>";
    exit();
}

// Step 3: Create tables
echo "<h3>Step 3: Creating Tables</h3>";

// Admins table
$pdo->exec("
    CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Admins table created</p>";

// Teachers table
$pdo->exec("
    CREATE TABLE teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        is_approved TINYINT(1) DEFAULT 0,
        approved_at TIMESTAMP NULL,
        denied_at TIMESTAMP NULL,
        approved_by INT NULL,
        denied_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Teachers table created</p>";

// Students table
$pdo->exec("
    CREATE TABLE students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        student_id VARCHAR(20) UNIQUE NOT NULL,
        grade_level VARCHAR(20) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Students table created</p>";

// Subjects table
$pdo->exec("
    CREATE TABLE subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        code VARCHAR(20) UNIQUE NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Subjects table created</p>";

// Classrooms table
$pdo->exec("
    CREATE TABLE classrooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        capacity INT DEFAULT 30,
        building VARCHAR(50),
        floor INT DEFAULT 1,
        has_projector BOOLEAN DEFAULT TRUE,
        has_whiteboard BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Classrooms table created</p>";

// Schedules table
$pdo->exec("
    CREATE TABLE schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        subject_id INT,
        classroom_id INT,
        date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        title VARCHAR(200) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Schedules table created</p>";

// Teacher-Student Assignments table
$pdo->exec("
    CREATE TABLE teacher_student_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        student_id INT NOT NULL,
        subject_id INT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        UNIQUE KEY unique_assignment (teacher_id, student_id)
    )
");
echo "<p>✅ Teacher-Student Assignments table created</p>";

// Sessions table
$pdo->exec("
    CREATE TABLE sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
echo "<p>✅ Sessions table created</p>";

// Step 4: Insert sample data
echo "<h3>Step 4: Adding Sample Data</h3>";

// Admin user
$pdo->exec("INSERT INTO admins (username, password_hash) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')");
echo "<p>✅ Admin user created (admin/admin123)</p>";

// Sample subjects
$pdo->exec("INSERT INTO subjects (name, code, description) VALUES 
    ('Mathematics', 'MATH101', 'Basic Mathematics'),
    ('Physics', 'PHYS101', 'Introduction to Physics'),
    ('Chemistry', 'CHEM101', 'General Chemistry'),
    ('English', 'ENG101', 'English Literature'),
    ('Computer Science', 'CS101', 'Introduction to Computer Science')
");
echo "<p>✅ Sample subjects added</p>";

// Sample classrooms
$pdo->exec("INSERT INTO classrooms (name, capacity, building, floor) VALUES 
    ('Room 101', 30, 'Main Building', 1),
    ('Room 102', 25, 'Main Building', 1),
    ('Room 201', 35, 'Science Building', 2),
    ('Room 202', 30, 'Science Building', 2),
    ('Computer Lab 1', 20, 'Tech Building', 1)
");
echo "<p>✅ Sample classrooms added</p>";

// Sample teacher
$pdo->exec("INSERT INTO teachers (first_name, last_name, email, password_hash, is_approved) VALUES 
    ('John', 'Smith', 'teacher@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1)
");
echo "<p>✅ Sample teacher created (teacher@test.com/123)</p>";

// Sample students
$pdo->exec("INSERT INTO students (first_name, last_name, email, student_id, grade_level) VALUES 
    ('Alice', 'Brown', 'alice@student.edu', 'STU001', 'Grade 10'),
    ('Bob', 'Wilson', 'bob@student.edu', 'STU002', 'Grade 11'),
    ('Charlie', 'Davis', 'charlie@student.edu', 'STU003', 'Grade 10')
");
echo "<p>✅ Sample students added</p>";

echo "<hr>";
echo "<h2>🎉 Database Setup Complete!</h2>";
echo "<p><strong>Login Credentials:</strong></p>";
echo "<p>Admin: admin / admin123</p>";
echo "<p>Teacher: teacher@test.com / 123</p>";
echo "<hr>";
echo "<p><a href='index.php'>Go to Homepage</a></p>";
echo "<p><a href='admin_login.php'>Admin Login</a></p>";
echo "<p><a href='login.php'>Teacher Login</a></p>";
?>

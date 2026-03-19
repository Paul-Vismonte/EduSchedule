<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'eduschedule_db';

try {
    // Connect to MySQL without selecting a database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Drop and recreate the database
    $pdo->exec("DROP DATABASE IF EXISTS `$dbname`");
    $pdo->exec("CREATE DATABASE `$dbname`");
    $pdo->exec("USE `$dbname`");

    // Create admins table
    $pdo->exec("
        CREATE TABLE admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create teachers table
    $pdo->exec("
        CREATE TABLE teachers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            is_approved BOOLEAN DEFAULT 0,
            approved_at DATETIME NULL,
            denied_at DATETIME NULL,
            approved_by INT NULL,
            denied_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create sessions table
    $pdo->exec("
        CREATE TABLE sessions (
            id VARCHAR(255) PRIMARY KEY,
            user_id INT NOT NULL,
            user_type ENUM('teacher', 'admin') NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create classrooms table
    $pdo->exec("
        CREATE TABLE classrooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            capacity INT NOT NULL DEFAULT 30,
            location VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create subjects table
    $pdo->exec("
        CREATE TABLE subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create students table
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

    // Create teacher_student_assignments table
    $pdo->exec("
        CREATE TABLE teacher_student_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_id INT NOT NULL,
            student_id INT NOT NULL,
            subject_id INT NULL,
            assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            notes TEXT,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
            UNIQUE KEY unique_assignment (teacher_id, student_id)
        )
    ");

    // Create schedules table
    $pdo->exec("
        CREATE TABLE schedules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_id INT NOT NULL,
            subject_id INT,
            classroom_id INT,
            date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            title VARCHAR(255),
            location VARCHAR(255),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
            FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL
        )
    ");

    // Create indexes for schedules
    $pdo->exec("CREATE INDEX idx_schedule_teacher_date ON schedules(teacher_id, date)");
    $pdo->exec("CREATE INDEX idx_schedule_date ON schedules(date)");

    // Insert sample data
    $pdo->exec("INSERT INTO classrooms (name, capacity, location) VALUES 
        ('Room 101', 30, 'Building A'),
        ('Room 102', 25, 'Building A'),
        ('Room 201', 35, 'Building B'),
        ('Room 301', 40, 'Building C')
    ");

    $pdo->exec("INSERT INTO subjects (name, code, description) VALUES 
        ('Mathematics', 'MATH101', 'Basic Mathematics'),
        ('Physics', 'PHYS101', 'Introduction to Physics'),
        ('Chemistry', 'CHEM101', 'General Chemistry'),
        ('Biology', 'BIO101', 'Introduction to Biology'),
        ('English', 'ENG101', 'English Literature')
    ");

    // Insert sample teachers first
    $pdo->exec("INSERT INTO teachers (first_name, last_name, email, password_hash, is_approved, approved_at, approved_by) VALUES 
        ('Teacher', 'One', 'teacher@test.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), 1),
        ('Teacher', 'Two', 'teacher2@test.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, NULL, NULL)
    ");

    // Insert admin user
    $pdo->exec("INSERT INTO admins (username, password_hash) VALUES 
        ('admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
    ");

    // Insert sample schedule after teachers exist
    $pdo->exec("INSERT INTO schedules (teacher_id, subject_id, classroom_id, date, start_time, end_time, title) VALUES 
        (1, 1, 1, DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY), '09:00:00', '10:30:00', 'Mathematics Class')
    ");

    // Insert sample students
    $pdo->exec("INSERT INTO students (first_name, last_name, email, student_id, grade_level, phone, address) VALUES 
        ('John', 'Smith', 'john.smith@school.edu', 'STU001', 'Grade 10', '555-0101', '123 Main St, City'),
        ('Jane', 'Doe', 'jane.doe@school.edu', 'STU002', 'Grade 11', '555-0102', '456 Oak Ave, City'),
        ('Mike', 'Johnson', 'mike.johnson@school.edu', 'STU003', 'Grade 10', '555-0103', '789 Pine Rd, City'),
        ('Sarah', 'Williams', 'sarah.williams@school.edu', 'STU004', 'Grade 12', '555-0104', '321 Elm St, City')
    ");

    // Insert sample teacher-student assignments
    $pdo->exec("INSERT INTO teacher_student_assignments (teacher_id, student_id, subject_id, notes) VALUES 
        (1, 1, 1, 'Mathematics - Advanced student'),
        (1, 2, 1, 'Mathematics - Good progress'),
        (1, 3, 2, 'Physics - Needs extra help'),
        (2, 4, 3, 'Chemistry - Excellent performance')
    ");

    echo "Database reset successfully!<br>";
    echo "Admin credentials:<br>";
    echo "- Username: admin<br>";
    echo "- Password: admin123<br><br>";
    
    echo "Test teacher credentials:<br>";
    echo "- Email: teacher@test.com<br>";
    echo "- Password: 123<br>";

} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>

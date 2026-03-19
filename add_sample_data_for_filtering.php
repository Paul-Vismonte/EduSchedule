<?php
// Add sample teachers and schedules for testing the filter functionality
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Add sample teachers
    $teachers = [
        ['John', 'Smith', 'john.smith@email.com'],
        ['Sarah', 'Johnson', 'sarah.johnson@email.com'],
        ['Michael', 'Brown', 'michael.brown@email.com'],
        ['Emily', 'Davis', 'emily.davis@email.com']
    ];

    foreach ($teachers as $teacher) {
        try {
            $pdo->prepare('INSERT INTO teachers (first_name, last_name, email) VALUES (?, ?, ?)')->execute($teacher);
            echo "Added teacher: {$teacher[0]} {$teacher[1]}\n";
        } catch (PDOException $e) {
            if ($e->getCode() != 23000) { // Ignore duplicate key errors
                echo "Error adding teacher {$teacher[0]} {$teacher[1]}: " . $e->getMessage() . "\n";
            }
        }
    }

    // Add sample classrooms
    $classrooms = [
        ['Room 101', 30],
        ['Room 102', 25],
        ['Room 203', 35],
        ['Auditorium A', 100]
    ];

    foreach ($classrooms as $classroom) {
        try {
            $pdo->prepare('INSERT INTO classrooms (name, capacity) VALUES (?, ?)')->execute($classroom);
            echo "Added classroom: {$classroom[0]}\n";
        } catch (PDOException $e) {
            if ($e->getCode() != 23000) {
                echo "Error adding classroom {$classroom[0]}: " . $e->getMessage() . "\n";
            }
        }
    }

    // Add sample subjects
    $subjects = [
        ['MATH101', 'Mathematics 101'],
        ['ENG101', 'English Literature'],
        ['SCI101', 'General Science'],
        ['HIST101', 'World History']
    ];

    foreach ($subjects as $subject) {
        try {
            $pdo->prepare('INSERT INTO subjects (code, name) VALUES (?, ?)')->execute($subject);
            echo "Added subject: {$subject[0]} - {$subject[1]}\n";
        } catch (PDOException $e) {
            if ($e->getCode() != 23000) {
                echo "Error adding subject {$subject[0]}: " . $e->getMessage() . "\n";
            }
        }
    }

    // Add sample schedules for different teachers and dates
    $schedules = [
        [1, 1, 1, 'Mathematics Class', '2024-10-21', '09:00:00', '10:00:00', 'Room 101', 'Regular math class'],
        [1, 2, 2, 'English Literature', '2024-10-22', '10:00:00', '11:00:00', 'Room 102', 'Literature discussion'],
        [2, 3, 3, 'Science Lab', '2024-10-23', '14:00:00', '16:00:00', 'Auditorium A', 'Lab experiments'],
        [3, 4, 1, 'History Lecture', '2024-10-24', '11:00:00', '12:00:00', 'Room 203', 'World history overview'],
        [4, 1, 4, 'Advanced Math', '2024-10-25', '15:00:00', '16:30:00', 'Room 101', 'Advanced mathematics']
    ];

    foreach ($schedules as $schedule) {
        try {
            $pdo->prepare('INSERT INTO schedules (teacher_id, subject_id, classroom_id, title, date, start_time, end_time, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($schedule);
            echo "Added schedule: {$schedule[3]} on {$schedule[4]}\n";
        } catch (PDOException $e) {
            echo "Error adding schedule: " . $e->getMessage() . "\n";
        }
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

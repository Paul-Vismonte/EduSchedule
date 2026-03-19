<?php
// Add sample subjects to database
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Add some sample subjects
    $subjects = [
        ['MATH101', 'Mathematics 101'],
        ['ENG101', 'English Literature'],
        ['SCI101', 'General Science'],
        ['HIST101', 'World History'],
        ['PHYS101', 'Physics Fundamentals'],
        ['CHEM101', 'Chemistry Basics'],
        ['BIO101', 'Biology Introduction'],
        ['CS101', 'Computer Science 101']
    ];

    foreach ($subjects as $subject) {
        try {
            $pdo->prepare('INSERT INTO subjects (code, name) VALUES (?, ?)')->execute($subject);
            echo 'Added: ' . $subject[0] . ' - ' . $subject[1] . "\n";
        } catch (PDOException $e) {
            if ($e->getCode() != 23000) { // Ignore duplicate key errors
                echo 'Error adding ' . $subject[0] . ': ' . $e->getMessage() . "\n";
            }
        }
    }

    $count = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    echo "\nTotal subjects in database: $count\n";

    $pdo = null;
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

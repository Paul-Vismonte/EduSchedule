<?php
// Final verification - check if database is completely empty
$host = 'localhost';
$dbname = 'eduschedule_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "🔍 FINAL VERIFICATION\n";
    echo str_repeat('=', 30) . "\n\n";

    $tables = ['subjects', 'schedules', 'classrooms', 'teachers'];
    $allEmpty = true;

    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "📊 $table: $count records\n";

        if ($count > 0) {
            $allEmpty = false;

            // Show what's still there
            echo "   Remaining data in $table:\n";
            $stmt = $pdo->query("SELECT * FROM $table LIMIT 3");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                echo "   - ";
                foreach ($row as $key => $value) {
                    echo "$key: $value ";
                }
                echo "\n";
            }
            echo "\n";
        }
    }

    if ($allEmpty) {
        echo "🎉 DATABASE IS COMPLETELY EMPTY!\n";
        echo "✅ All tables are now clean\n";
    } else {
        echo "⚠️ Some data still remains - running additional cleanup...\n";

        // Force delete any remaining records
        foreach ($tables as $table) {
            $remaining = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            if ($remaining > 0) {
                $deleted = $pdo->exec("DELETE FROM $table");
                echo "🗑️ Deleted $deleted remaining records from $table\n";
            }
        }
    }

    $pdo = null;
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

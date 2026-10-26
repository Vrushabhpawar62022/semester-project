<?php
// migrate.php - Helper to set up the database and import SQL files automatically
$host = 'localhost';
$user = 'root';
$pass = ''; // Default XAMPP

try {
    echo "Connecting to MySQL server...\n";
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
    ]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Dropping and recreating database 'campusai'...\n";
    $pdo->exec("DROP DATABASE IF EXISTS campusai;");
    $pdo->exec("CREATE DATABASE campusai;");
    $pdo->exec("USE campusai;");
    
    $files = [
        'database.sql',
        'database_phase2.sql',
        'database_phase3.sql',
        'database_phase4.sql',
        'database_phase5.sql',
        'database_phase7.sql'
    ];
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            echo "Importing $file...\n";
            $sql = file_get_contents($file);
            if (!empty(trim($sql))) {
                // PDO exec can handle multiple statements if configured or by splitting, 
                // but usually exec handles the entire script in modern PDO
                try {
                    $pdo->exec($sql);
                    echo " -> Success\n";
                } catch (Exception $e) {
                    echo " -> Error executing $file: " . $e->getMessage() . "\n";
                }
            }
        }
    }
    echo "Migration complete! The database is ready.\n";
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}

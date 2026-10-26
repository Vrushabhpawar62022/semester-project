<?php
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    echo "Connected successfully to MySQL.\n";
    $stmt = $pdo->query("SHOW DATABASES LIKE 'campusai'");
    if($stmt->rowCount() > 0) {
        echo "Database campusai exists.\n";
    } else {
        echo "Database campusai does NOT exist.\n";
    }
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

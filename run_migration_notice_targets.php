<?php
require_once 'includes/db.php';
$queries = [
    "ALTER TABLE documents ADD COLUMN IF NOT EXISTS target_department_id INT NULL",
    "ALTER TABLE documents ADD COLUMN IF NOT EXISTS target_year INT NULL",
    "ALTER TABLE documents ADD COLUMN IF NOT EXISTS target_semester INT NULL"
];
foreach ($queries as $sql) {
    try {
        $pdo->exec($sql);
        echo "Executed: $sql\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "Error executing: $sql - " . $e->getMessage() . "\n";
        }
    }
}
?>

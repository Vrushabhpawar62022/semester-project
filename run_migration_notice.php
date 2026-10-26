<?php
// run_migration_notice.php
// Safe migration to add required columns for notice management.
require_once 'includes/db.php';

$queries = [];
// Add description column
$queries[] = "ALTER TABLE documents ADD COLUMN IF NOT EXISTS description TEXT NULL";
// Add publish_date column (default now)
$queries[] = "ALTER TABLE documents ADD COLUMN IF NOT EXISTS publish_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
// Add expiry_date column (nullable)
$queries[] = "ALTER TABLE documents ADD COLUMN IF NOT EXISTS expiry_date DATETIME NULL";
// Add is_published flag
$queries[] = "ALTER TABLE documents ADD COLUMN IF NOT EXISTS is_published TINYINT(1) NOT NULL DEFAULT 0";
// Add original filename column for display
$queries[] = "ALTER TABLE documents ADD COLUMN IF NOT EXISTS original_filename VARCHAR(255) NULL";

foreach ($queries as $sql) {
    try {
        $pdo->exec($sql);
        echo "Executed: $sql\n";
    } catch (PDOException $e) {
        // If column already exists, ignore error 1060 (duplicate column)
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            echo "Error executing: $sql - " . $e->getMessage() . "\n";
        }
    }
}
?>

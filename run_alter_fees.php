<?php
require 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE fees MODIFY COLUMN status ENUM('pending','partial','paid','overpaid') DEFAULT 'pending'");
    echo "Added overpaid status to fees table.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

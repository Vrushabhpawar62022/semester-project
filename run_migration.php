<?php
require 'includes/db.php';
$sql = file_get_contents('new_fees_tables.sql');
try {
    $pdo->exec($sql);
    echo "Migration successful.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

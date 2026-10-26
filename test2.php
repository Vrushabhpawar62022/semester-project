<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT * FROM students");
print_r($stmt->fetchAll());
?>

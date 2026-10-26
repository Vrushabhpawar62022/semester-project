<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT * FROM students");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
$stmt2 = $pdo->query("SELECT id, username, role FROM users");
print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
?>

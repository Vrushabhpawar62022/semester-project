<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT * FROM users WHERE role='admin'");
print_r($stmt->fetchAll());
?>

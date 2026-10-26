<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT id, role, username, email FROM users WHERE role='student'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>

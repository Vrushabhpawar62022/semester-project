<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT id, role, username, email FROM users");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>

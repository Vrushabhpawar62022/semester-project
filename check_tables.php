<?php
require 'includes/db.php';
$stmt = $pdo->query("DESCRIBE courses");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

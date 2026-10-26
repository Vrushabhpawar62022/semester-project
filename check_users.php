<?php
require_once 'includes/db.php';
$columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);

$roles = $pdo->query("SELECT DISTINCT role FROM users")->fetchAll(PDO::FETCH_COLUMN);
print_r($roles);

<?php
require 'includes/db.php';
$stmt = $pdo->query('DESCRIBE documents');
$cols = $stmt->fetchAll();
print_r($cols);
?>

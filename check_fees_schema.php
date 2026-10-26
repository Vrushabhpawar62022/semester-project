<?php
require 'includes/db.php';
$stmt = $pdo->query("SHOW COLUMNS FROM fees WHERE Field = 'status'");
print_r($stmt->fetch());

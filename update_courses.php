<?php
require 'includes/db.php';
$pdo->exec("UPDATE courses SET department_id = (SELECT id FROM departments WHERE code='CE' LIMIT 1)");
echo "Updated all courses to CE.";
?>

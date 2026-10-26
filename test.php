<?php
require 'includes/db.php';
$pdo->exec("UPDATE students SET course_id = 1 WHERE course_id IS NULL");
echo "Students updated.\n";
?>

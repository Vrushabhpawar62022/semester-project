<?php
require 'includes/db.php';
$pdo->exec("UPDATE courses SET department_id = 1 WHERE id = (SELECT course_id FROM students WHERE user_id = 2)");
echo "Student course department updated to CE";
?>

<?php
session_start();
echo "<pre>";
print_r($_SESSION);
require 'includes/db.php';
if(isset($_SESSION['user_id'])){
    $stmt = $pdo->prepare("SELECT d.code FROM students s JOIN courses c ON s.course_id = c.id JOIN departments d ON c.department_id = d.id WHERE s.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    echo "DeptCode: " . $stmt->fetchColumn();
}
echo "</pre>";
?>

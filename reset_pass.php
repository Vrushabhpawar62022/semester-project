<?php
require 'includes/db.php';
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'student'");
$stmt->execute([password_hash('student123', PASSWORD_DEFAULT)]);
echo "Password reset to student123";
?>

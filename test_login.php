<?php
require_once 'includes/db.php';
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE username = 'admin'");
$stmt->execute(['hash' => $hash]);
echo "Password updated successfully to admin123!\n";
?>

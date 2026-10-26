<?php
require 'includes/db.php';
$hash = password_hash('password', PASSWORD_DEFAULT);
$pdo->exec("UPDATE users SET password_hash = '$hash' WHERE role='admin'");
echo "Admin password updated to 'password'.\n";

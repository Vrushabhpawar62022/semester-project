<?php
require 'includes/db.php';
$admin = $pdo->query("SELECT email, password_hash FROM users WHERE role='admin' LIMIT 1")->fetch();
echo "Admin Email: " . $admin['email'] . "\n";
echo "Password Hash: " . $admin['password_hash'] . "\n";

<?php
require 'includes/config.php';
require 'includes/db.php';

$admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
$student_pass = password_hash('student123', PASSWORD_DEFAULT);

$stmt = $pdo->query("SELECT id, username FROM users WHERE role='admin' LIMIT 1");
$admin = $stmt->fetch();
if ($admin) {
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$admin_pass, $admin['id']]);
    echo "Admin Username: " . $admin['username'] . "\n";
    echo "Admin Password: admin123\n\n";
} else {
    echo "No admin found!\n";
}

$stmt = $pdo->query("SELECT id, username FROM users WHERE role='student' LIMIT 1");
$student = $stmt->fetch();
if ($student) {
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$student_pass, $student['id']]);
    echo "Student Username: " . $student['username'] . "\n";
    echo "Student Password: student123\n";
} else {
    echo "No student found!\n";
}
?>

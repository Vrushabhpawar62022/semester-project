<?php
// run_migration_teacher.php
require 'includes/db.php';

try {
    echo "1. Updating users table role enum...\n";
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'student', 'faculty', 'teacher') NOT NULL");
    echo "Users role enum updated successfully.\n";

    echo "2. Creating teachers table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teachers (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            department_id INT(11) DEFAULT NULL,
            employee_code VARCHAR(50) NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            designation VARCHAR(100) DEFAULT 'Assistant Professor',
            subject_specialization VARCHAR(150) DEFAULT NULL,
            phone VARCHAR(15) DEFAULT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY (user_id),
            UNIQUE KEY (employee_code),
            KEY (department_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "Teachers table verified/created.\n";

    echo "3. Checking student_doubts table for teacher_id column...\n";
    $cols = $pdo->query("SHOW COLUMNS FROM student_doubts LIKE 'teacher_id'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE student_doubts ADD COLUMN teacher_id INT(11) NULL AFTER admin_id");
        echo "Added teacher_id column to student_doubts.\n";
    } else {
        echo "teacher_id column already exists in student_doubts.\n";
    }

    echo "4. Checking/Seeding default teacher user...\n";
    $checkTeacher = $pdo->prepare("SELECT id FROM users WHERE username = 'teacher'");
    $checkTeacher->execute();
    $teacherUser = $checkTeacher->fetch();

    $dept = $pdo->query("SELECT id FROM departments LIMIT 1")->fetch();
    $deptId = $dept ? $dept['id'] : null;

    if (!$teacherUser) {
        $passHash = password_hash('teacher123', PASSWORD_DEFAULT);
        $stmtU = $pdo->prepare("INSERT INTO users (role, username, email, password_hash) VALUES ('teacher', 'teacher', 'teacher@campusai.local', ?)");
        $stmtU->execute([$passHash]);
        $teacherUserId = $pdo->lastInsertId();

        $stmtT = $pdo->prepare("
            INSERT INTO teachers (user_id, department_id, employee_code, first_name, last_name, designation, subject_specialization, phone, status)
            VALUES (?, ?, 'EMP-T101', 'Prof. Rajesh', 'Deshmukh', 'Senior Assistant Professor', 'Computer Science & AI', '9876543210', 'active')
        ");
        $stmtT->execute([$teacherUserId, $deptId]);
        echo "Default teacher created! (Username: teacher, Password: teacher123)\n";
    } else {
        echo "Teacher user already exists (ID: {$teacherUser['id']}).\n";
        // Ensure record in teachers table
        $checkT = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
        $checkT->execute([$teacherUser['id']]);
        if (!$checkT->fetch()) {
            $stmtT = $pdo->prepare("
                INSERT INTO teachers (user_id, department_id, employee_code, first_name, last_name, designation, subject_specialization, phone, status)
                VALUES (?, ?, 'EMP-T101', 'Prof. Rajesh', 'Deshmukh', 'Senior Assistant Professor', 'Computer Science & AI', '9876543210', 'active')
            ");
            $stmtT->execute([$teacherUser['id'], $deptId]);
            echo "Teacher profile linked.\n";
        }
    }

    echo "\n=== MIGRATION COMPLETED SUCCESSFULLY ===\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

<?php
require 'includes/db.php';

try {


    // 1. Create classrooms
    $pdo->exec("CREATE TABLE IF NOT EXISTS classrooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_number VARCHAR(50) NOT NULL UNIQUE,
        room_type ENUM('Classroom', 'Laboratory', 'Workshop', 'Seminar Hall') DEFAULT 'Classroom',
        capacity INT DEFAULT 60,
        status ENUM('active', 'inactive') DEFAULT 'active'
    )");

    // 2. Create subjects
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        semester INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        code VARCHAR(20) NOT NULL,
        type ENUM('Theory', 'Practical', 'Tutorial') DEFAULT 'Theory',
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )");

    // 3. Create faculty
    $pdo->exec("CREATE TABLE IF NOT EXISTS faculty (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        department_id INT NULL,
        name VARCHAR(100) NOT NULL,
        employee_code VARCHAR(50) NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
    )");

    // 4. Alter timetable
    $columns = $pdo->query("DESCRIBE timetable")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('academic_year', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN academic_year VARCHAR(20) NOT NULL DEFAULT '2026-2027' AFTER course_id");
    }
    if (!in_array('division', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN division VARCHAR(10) NOT NULL DEFAULT 'A' AFTER semester");
    }
    if (!in_array('lecture_type', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN lecture_type ENUM('Theory', 'Practical', 'Tutorial', 'Laboratory') NOT NULL DEFAULT 'Theory' AFTER end_time");
    }
    if (!in_array('status', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN status ENUM('draft', 'published') NOT NULL DEFAULT 'published' AFTER classroom");
    }
    if (!in_array('remarks', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN remarks VARCHAR(255) NULL AFTER status");
    }
    if (!in_array('updated_by', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN updated_by INT NULL");
    }
    if (!in_array('created_at', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
    if (!in_array('updated_at', $columns)) {
        $pdo->exec("ALTER TABLE timetable ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }

    // Seed Data if empty
    $classCount = $pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
    if ($classCount == 0) {
        $pdo->exec("INSERT INTO classrooms (room_number, room_type, capacity) VALUES 
            ('101', 'Classroom', 60),
            ('102', 'Classroom', 60),
            ('COMP-LAB-1', 'Laboratory', 30),
            ('201', 'Seminar Hall', 120)
        ");
    }

    $subCount = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    if ($subCount == 0) {
        // assuming course_id 1 is Computer Engineering
        $courseId = $pdo->query("SELECT id FROM courses LIMIT 1")->fetchColumn();
        if ($courseId) {
            $pdo->exec("INSERT INTO subjects (course_id, semester, name, code, type) VALUES 
                ($courseId, 1, 'Engineering Mathematics I', 'MATH101', 'Theory'),
                ($courseId, 1, 'Computer Programming', 'CS101', 'Theory'),
                ($courseId, 1, 'Programming Lab', 'CS101-L', 'Practical')
            ");
        }
    }

    $facCount = $pdo->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
    if ($facCount == 0) {
        $deptId = $pdo->query("SELECT id FROM departments LIMIT 1")->fetchColumn();
        if ($deptId) {
            $pdo->exec("INSERT INTO faculty (department_id, name, employee_code) VALUES 
                ($deptId, 'Dr. Alan Turing', 'EMP001'),
                ($deptId, 'Ada Lovelace', 'EMP002')
            ");
        }
    }

    echo "Migration successful.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}

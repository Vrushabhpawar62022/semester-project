<?php
require 'includes/db.php';

try {
    // 1. subject_requirements table
    $pdo->exec("CREATE TABLE IF NOT EXISTS subject_requirements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        subject_id INT NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        division VARCHAR(10) NOT NULL,
        theory_per_week INT DEFAULT 0,
        practical_per_week INT DEFAULT 0,
        tutorial_per_week INT DEFAULT 0,
        lab_per_week INT DEFAULT 0,
        duration_theory INT DEFAULT 60,
        duration_practical INT DEFAULT 120,
        duration_tutorial INT DEFAULT 60,
        duration_lab INT DEFAULT 120,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY subj_yr_div (subject_id, academic_year, division),
        FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
    )");

    // 2. faculty_availability table
    $pdo->exec("CREATE TABLE IF NOT EXISTS faculty_availability (
        id INT AUTO_INCREMENT PRIMARY KEY,
        faculty_id INT NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        working_days VARCHAR(255) DEFAULT '[\"Monday\",\"Tuesday\",\"Wednesday\",\"Thursday\",\"Friday\"]',
        start_time TIME DEFAULT '09:00:00',
        end_time TIME DEFAULT '17:00:00',
        max_lectures_per_day INT DEFAULT 4,
        max_hours_per_week INT DEFAULT 20,
        unavailable_slots TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY fac_yr (faculty_id, academic_year),
        FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
    )");

    echo "Advanced timetable migration successful.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}

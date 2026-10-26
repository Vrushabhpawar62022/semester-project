<?php
require_once 'includes/db.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS study_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        department_id INT NOT NULL,
        year INT NOT NULL, 
        semester INT NOT NULL, 
        subject_code VARCHAR(20) NOT NULL,
        subject_name VARCHAR(100) NOT NULL,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS study_units (
        id INT AUTO_INCREMENT PRIMARY KEY,
        subject_id INT NOT NULL,
        unit_number INT NOT NULL,
        unit_name VARCHAR(100) NOT NULL,
        FOREIGN KEY (subject_id) REFERENCES study_subjects(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS study_topics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        unit_id INT NOT NULL,
        topic_name VARCHAR(255) NOT NULL,
        description TEXT,
        FOREIGN KEY (unit_id) REFERENCES study_units(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS study_materials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        topic_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        content_text TEXT, 
        uploaded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (topic_id) REFERENCES study_topics(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
    )",
    // Add FULLTEXT index for lightweight retrieval
    "ALTER TABLE study_materials ADD FULLTEXT(content_text)",
    "ALTER TABLE study_materials ADD FULLTEXT(title)",
    
    // Check if Computer Engineering exists, if not create it
    "INSERT IGNORE INTO departments (id, name, code) VALUES (1, 'Computer Engineering', 'CE')"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "Success: " . substr($q, 0, 50) . "...\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') === false && strpos($e->getMessage(), 'already exists') === false) {
            echo "Error: " . $e->getMessage() . "\n";
        }
    }
}
?>

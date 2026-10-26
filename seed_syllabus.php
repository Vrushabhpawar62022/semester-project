<?php
require 'includes/db.php';
$pdo->exec("INSERT IGNORE INTO study_subjects (id, department_id, year, semester, subject_code, subject_name) VALUES (1, 1, 1, 1, 'CS101', 'Data Structures')");
$pdo->exec("INSERT IGNORE INTO study_units (id, subject_id, unit_number, unit_name) VALUES (1, 1, 1, 'Introduction to Arrays')");
$pdo->exec("INSERT IGNORE INTO study_topics (id, unit_id, topic_name, description) VALUES (1, 1, 'Array Operations', 'Insertion, deletion, traversal.')");
$pdo->exec("INSERT IGNORE INTO study_materials (topic_id, title, file_path, content_text) VALUES (1, 'Array Notes', '', 'Arrays are linear data structures where elements are stored in contiguous memory locations. Insertions and deletions take O(N) time in worst case.')");
echo "Seeded data.";
?>

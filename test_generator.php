<?php
// Test script for API timetable generation
// First, insert subject_requirements
require 'includes/db.php';
$url = BASE_URL . '/admin/api_timetable_generate.php';
$pdo->exec("INSERT IGNORE INTO subject_requirements (subject_id, academic_year, division, theory_per_week, practical_per_week) VALUES (1, '2026-2027', 'A', 2, 1)");
$pdo->exec("INSERT IGNORE INTO faculty_availability (faculty_id, academic_year, max_lectures_per_day, max_hours_per_week) VALUES (1, '2026-2027', 4, 20)");

$data = [
    'action' => 'generate',
    'academic_year' => '2026-2027',
    'course_id' => 1,
    'semester' => 1,
    'division' => 'A'
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data)
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "Generator Result:\n";
echo print_r(json_decode($result, true), true);

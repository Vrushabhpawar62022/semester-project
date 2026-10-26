<?php
// Mock session and method
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

// Override file_get_contents to mock php://input
function custom_get_contents() {
    return json_encode([
        'action' => 'generate',
        'academic_year' => '2026-2027',
        'course_id' => 1,
        'semester' => 1,
        'division' => 'A'
    ]);
}

// Rename file_get_contents in the script? No, let's just create a modified copy of the API for testing
$code = file_get_contents('admin/api_timetable_generate.php');
$code = str_replace("file_get_contents('php://input')", "custom_get_contents()", $code);
file_put_contents('test_api.php', $code);

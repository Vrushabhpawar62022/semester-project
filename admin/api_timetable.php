<?php
// admin/api_timetable.php
require_once '../includes/auth.php';
requireRole('admin');

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_courses') {
        $dept_id = (int)($_GET['department_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name FROM courses WHERE department_id = ? ORDER BY name ASC");
        $stmt->execute([$dept_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } 
    elseif ($action === 'get_faculty') {
        $dept_id = (int)($_GET['department_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name FROM faculty WHERE department_id = ? AND status = 'active' ORDER BY name ASC");
        $stmt->execute([$dept_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    elseif ($action === 'get_subjects') {
        $course_id = (int)($_GET['course_id'] ?? 0);
        $semester = (int)($_GET['semester'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name, type FROM subjects WHERE course_id = ? AND semester = ? ORDER BY name ASC");
        $stmt->execute([$course_id, $semester]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error']);
}

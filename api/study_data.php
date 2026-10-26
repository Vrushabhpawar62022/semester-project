<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

header('Content-Type: application/json');
$type = $_GET['type'] ?? '';

try {
    if ($type === 'subjects') {
        $sem = (int)$_GET['semester'];
        $stmt = $pdo->prepare("SELECT id, subject_code, subject_name FROM study_subjects WHERE semester = ? ORDER BY subject_name");
        $stmt->execute([$sem]);
        echo json_encode($stmt->fetchAll());
    } elseif ($type === 'units') {
        $sub = (int)$_GET['subject_id'];
        $stmt = $pdo->prepare("SELECT id, unit_number, unit_name FROM study_units WHERE subject_id = ? ORDER BY unit_number");
        $stmt->execute([$sub]);
        echo json_encode($stmt->fetchAll());
    } elseif ($type === 'topics') {
        $unit = (int)$_GET['unit_id'];
        $stmt = $pdo->prepare("SELECT id, topic_name FROM study_topics WHERE unit_id = ? ORDER BY id");
        $stmt->execute([$unit]);
        echo json_encode($stmt->fetchAll());
    } else {
        echo json_encode([]);
    }
} catch (Exception $e) {
    echo json_encode([]);
}
?>

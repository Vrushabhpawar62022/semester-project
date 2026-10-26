<?php
// includes/functions.php
require_once 'db.php';

function getStudentId($userId, $pdo) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? $result['id'] : null;
}

function logStudentActivity($studentId, $activityType, $description, $pdo) {
    if (!$studentId) return;
    $stmt = $pdo->prepare("INSERT INTO student_activity_logs (student_id, activity_type, description) VALUES (?, ?, ?)");
    $stmt->execute([$studentId, $activityType, $description]);
}

function sendNotification($pdo, $userId, $title, $message, $category = 'Doubt') {
    if (!$userId) return;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, category, title, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $category, $title, $message]);
    } catch (Exception $e) {
        // Fallback with System category if custom enum has issue
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, category, title, message) VALUES (?, 'System', ?, ?)");
        $stmt->execute([$userId, $title, $message]);
    }
}

function timeAgo($datetime) {
    if (!$datetime) return '';
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return "Just now";
    if ($diff < 3600) return floor($diff / 60) . " mins ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    if ($diff < 604800) return floor($diff / 86400) . " days ago";
    return date("M j, Y g:i A", $time);
}
?>

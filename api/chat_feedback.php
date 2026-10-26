<?php
// api/chat_feedback.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$messageId = $input['message_id'] ?? null;
$feedback = $input['feedback'] ?? null; // 1 or -1

if (!$messageId || !in_array($feedback, [1, -1])) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

try {
    // Validate message belongs to user's session
    $stmt = $pdo->prepare("
        SELECT m.id FROM chat_messages m
        JOIN chat_sessions s ON m.session_id = s.id
        WHERE m.id = ? AND s.user_id = ? AND m.role = 'assistant'
    ");
    $stmt->execute([$messageId, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    
    // Update feedback
    $pdo->prepare("UPDATE chat_messages SET feedback = ? WHERE id = ?")->execute([$feedback, $messageId]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>

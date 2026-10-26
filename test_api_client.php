<?php
// Script to test the api/study_assistant_api.php directly mimicking frontend
require 'includes/db.php';
session_start();

// Fake a student session
$_SESSION['user_id'] = 2;
$_SESSION['user_role'] = 'student';
$_SESSION['username'] = 'student';

// We need to bypass the session check in study_assistant_api if we call it via HTTP.
// To do this, let's just create a cookie or call it internally.
// The easiest way is to mock the session by directly requiring the API file in a controlled environment,
// OR send a cURL request with the session cookie.
$sessionId = session_id();
session_write_close();

function testQuestion($question, $action, $topicId, $sessionId) {
    echo "--- Testing Question: $question ---\n";
    $url = BASE_URL . '/api/study_assistant_api.php';
    $data = [
        'action' => $action,
        'topic_id' => $topicId,
        'subject_id' => 1,
        'question' => $question
    ];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . $sessionId);
    
    $start = microtime(true);
    $response = curl_exec($ch);
    $time = round((microtime(true) - $start) * 1000);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "HTTP Status: $httpCode\n";
    echo "Time: {$time}ms\n";
    echo "Response: $response\n\n";
}

testQuestion("Explain the TCP three-way handshake in simple English. Include SYN, SYN-ACK, ACK, and one practical cybersecurity example.", "tutor", 1, $sessionId);
testQuestion("What is the difference between TCP and UDP? Give examples of how each is used in networking.", "tutor", 1, $sessionId);
testQuestion("Explain DNS resolution step by step and describe one way DNS logs can help a SOC analyst investigate suspicious activity.", "tutor", 1, $sessionId);
testQuestion("What is an Array and what is its worst case insertion time?", "pdf_assistant", 1, $sessionId);
?>

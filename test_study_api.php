<?php
// Test script bypassing auth to just test the logic directly
require_once 'includes/db.php';
require_once 'includes/ai_functions.php';

$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

$systemPrompt = "You are an expert AI Study Assistant for Computer Engineering students. Topic: Array Operations.";
$messagesPayload = [['role' => 'user', 'content' => 'Explain insertion in O(N) time using simple analogy.']];

$res = callAIProvider($systemPrompt, $messagesPayload, 300, 0.3);

echo "AI Response:\n";
print_r($res);
?>

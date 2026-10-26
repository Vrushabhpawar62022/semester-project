<?php
require 'includes/db.php';
require 'includes/ai_functions.php';

// Force environment variables for the test if not loaded
putenv('AI_PROVIDER=ollama');
putenv('OLLAMA_BASE_URL=http://127.0.0.1:11434');
putenv('OLLAMA_MODEL=qwen2.5:3b');

$questions = [
    "1. Programming: What is the difference between a compiler and an interpreter?",
    "2. OOP: What are the four main pillars of Object-Oriented Programming?",
    "3. C Programming: What is a pointer and how is it used?",
    "4. Electronics: Explain the working of a p-n junction diode in forward bias.",
    "5. DBMS: What is the difference between a Primary Key and a Foreign Key?",
    "6. Data Structures: What is the time complexity of QuickSort in the best, average, and worst cases?",
    "7. Operating Systems: What is the difference between a process and a thread?",
    "8. Digital Logic: State De Morgan's Laws.",
    "9. Networking: What is the difference between TCP and UDP?",
    "10. Mathematics: Explain what a derivative represents in calculus."
];

$systemPrompt = "You are CampusAI, a highly intelligent Computer Engineering tutor. 
Provide concise, accurate answers for 1st and 2nd-year engineering students. 
Keep your answers under 3-4 sentences each.";

echo "Starting 10-Question Accuracy Test using Ollama (qwen2.5:3b)...\n";
echo "==============================================================\n\n";

$i = 1;
foreach ($questions as $q) {
    echo "Q$i: $q\n";
    $messages = [
        ['role' => 'user', 'content' => $q]
    ];
    
    $start = microtime(true);
    // 300 tokens max to keep it fast and concise
    $result = callAIProvider($systemPrompt, $messages, 300, 0.3);
    $time = round(microtime(true) - $start, 2);
    
    echo "Response Time: {$time}s\n";
    if (isset($result['error'])) {
        echo "Error: " . $result['error'] . "\n";
    } else {
        echo "A: " . trim($result['reply']) . "\n";
    }
    echo "--------------------------------------------------------------\n";
    $i++;
}

echo "Test Complete.\n";
?>

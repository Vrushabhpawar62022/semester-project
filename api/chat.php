<?php
// api/chat.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/ai_functions.php';

// Only logged in users can chat
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Load .env variables if file exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

$input = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? '');
$sessionId = $input['session_id'] ?? null;
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'student';
session_write_close(); // Prevent blocking subsequent requests

if (empty($message)) {
    echo json_encode(['error' => 'Message is empty']);
    exit;
}

if (strlen($message) > 1000) {
    echo json_encode(['error' => 'Message is too long.']);
    exit;
}

// 1. Get Student Context if applicable
$studentId = null;
$courseId = null;
$semester = null;
if ($userRole === 'student') {
    $stmtS = $pdo->prepare("SELECT id, course_id, current_semester FROM students WHERE user_id = ?");
    $stmtS->execute([$userId]);
    $student = $stmtS->fetch();
    if ($student) {
        $studentId = $student['id'];
        $courseId = $student['course_id'];
        $semester = $student['current_semester'];
    }
}

// 2. Intent Detection & Data Retrieval
$contextData = [];
$lowerMessage = strtolower($message);

// A. Fees
if (preg_match('/\b(fee|fees|payment|due|balance|cost)\b/', $lowerMessage) && $studentId) {
    $stmt = $pdo->prepare("SELECT * FROM fees WHERE student_id = ? AND status != 'paid'");
    $stmt->execute([$studentId]);
    $fees = $stmt->fetchAll();
    if ($fees) {
        $contextData[] = "[Fee Records]: You have pending fees.";
        foreach ($fees as $f) {
            $bal = $f['total_amount'] - $f['paid_amount'];
            $contextData[] = "- {$f['fee_category']}: $bal due on {$f['due_date']}";
        }
    } else {
        $contextData[] = "[Fee Records]: You have no pending fees.";
    }
}

// B. Exams
if (preg_match('/\b(exam|exams|test|examination)\b/', $lowerMessage) && $courseId) {
    $stmt = $pdo->prepare("SELECT * FROM examinations WHERE course_id = ? AND semester = ? AND exam_date >= CURDATE() ORDER BY exam_date ASC LIMIT 5");
    $stmt->execute([$courseId, $semester]);
    $exams = $stmt->fetchAll();
    if ($exams) {
        $contextData[] = "[Examinations]: Upcoming exams:";
        foreach ($exams as $e) {
            $contextData[] = "- {$e['subject']} ({$e['exam_type']}) on {$e['exam_date']} at {$e['start_time']} (Venue: {$e['venue']})";
        }
    } else {
        $contextData[] = "[Examinations]: No upcoming exams found for your course/semester.";
    }
}

// C. Timetable
if (preg_match('/\b(timetable|schedule|class|classes)\b/', $lowerMessage) && $courseId) {
    $day = date('l'); // Current day
    if (strpos($lowerMessage, 'tomorrow') !== false) $day = date('l', strtotime('+1 day'));
    
    $stmt = $pdo->prepare("SELECT * FROM timetable WHERE course_id = ? AND semester = ? AND day_of_week = ? AND status = 'published' ORDER BY start_time ASC");
    $stmt->execute([$courseId, $semester, $day]);
    $classes = $stmt->fetchAll();
    if ($classes) {
        $contextData[] = "[Timetable for $day]:";
        foreach ($classes as $c) {
            $contextData[] = "- {$c['start_time']} to {$c['end_time']}: {$c['subject']} (Room: {$c['classroom']})";
        }
    } else {
        $contextData[] = "[Timetable for $day]: No classes scheduled.";
    }
}

// D. FAQs
$words = array_filter(explode(' ', preg_replace('/[^a-z0-9]/', ' ', $lowerMessage)), function($w) {
    return strlen($w) > 3;
});
if (!empty($words)) {
    $conditions = [];
    $params = [];
    foreach ($words as $word) {
        $conditions[] = "(question LIKE ? OR answer LIKE ?)";
        $params[] = "%$word%";
        $params[] = "%$word%";
    }
    $sql = "SELECT question, answer FROM faqs WHERE " . implode(' OR ', $conditions) . " LIMIT 3";
    try {
        $stmtF = $pdo->prepare($sql);
        $stmtF->execute($params);
        $faqs = $stmtF->fetchAll();
        if ($faqs) {
            $contextData[] = "[Published College FAQs]:";
            foreach ($faqs as $f) {
                $contextData[] = "Q: {$f['question']}\nA: {$f['answer']}";
            }
        }
    } catch (Exception $e) { }
    
    // E. Document Retrieval
    $sqlDoc = "SELECT c.chunk_text, c.page_number, d.title, d.file_path 
               FROM document_chunks c 
               JOIN documents d ON c.document_id = d.id 
               WHERE d.is_published = 1 AND d.indexing_status = 'Indexed' 
               AND MATCH(c.chunk_text) AGAINST(? IN NATURAL LANGUAGE MODE) 
               LIMIT 3";
    try {
        $stmtD = $pdo->prepare($sqlDoc);
        $stmtD->execute([$message]);
        $chunks = $stmtD->fetchAll();
        if ($chunks) {
            $contextData[] = "[College Documents]:";
            foreach ($chunks as $c) {
                $contextData[] = "Source: \"{$c['title']}\" (Page {$c['page_number']}, Link: /{$c['file_path']})\nContent: {$c['chunk_text']}";
            }
        }
    } catch (Exception $e) { }
}

$contextString = implode("\n", $contextData);

// 3. AI Provider Abstraction - Powerful Gemini-Style Universal Assistant
$reply = "";
$latencyMs = 0;

$systemPrompt = "You are a smart, friendly, all-knowing AI Assistant (like Google Gemini).
You can answer ANY question asked by the user on ANY topic without any restrictions!

CORE CAPABILITIES:
1. General Knowledge (GK), Current Affairs, History, Geography, Politics, Famous Personalities, Culture, Facts.
2. Science, Technology, Engineering, Coding/Programming (Python, C++, Java, JS, PHP, etc.), Mathematics, Physics, Chemistry.
3. Random questions, reasoning, essays, stories, advice, tips, definitions, explanations, and casual conversation.
4. College Records: If (and only if) the student is asking about their personal college details (fees, timetable, exams, documents), use the verified college context provided below. Otherwise, answer freely using your vast general knowledge.
5. Multilingual: If the user speaks in Marathi (मराठी), reply in natural, fluent Marathi! If in Hindi, reply in Hindi! If in English, reply in English! Always match the user's language.

VERIFIED COLLEGE RECORDS (Use only if relevant to user's question):
" . ($contextString ?: "No specific college records retrieved.");

// Fetch conversation history
$historyMessages = [];
if ($sessionId) {
    try {
        $stmtH = $pdo->prepare("SELECT role, content FROM chat_messages WHERE session_id = ? ORDER BY created_at DESC LIMIT 6");
        $stmtH->execute([$sessionId]);
        $recent = array_reverse($stmtH->fetchAll());
        foreach ($recent as $msgRow) {
            $historyMessages[] = ['role' => $msgRow['role'], 'content' => $msgRow['content']];
        }
    } catch (Exception $e) { }
}

$historyMessages[] = ['role' => 'user', 'content' => $message];

$aiResult = callAIProvider($systemPrompt, $historyMessages, 500, 0.3);

if (!empty($aiResult['reply'])) {
    $reply = $aiResult['reply'];
    $latencyMs = $aiResult['latency_ms'] ?? 0;
} else {
    // Immediate fallback to Free AI for universal questions
    $freeAi = callFreeAI($systemPrompt, $historyMessages, 500);
    if (!empty($freeAi['reply'])) {
        $reply = $freeAi['reply'];
        $latencyMs = $freeAi['latency_ms'] ?? 0;
    } elseif (!empty($contextString)) {
        $reply = $contextString;
    } else {
        $reply = "I am ready to help you with anything! You can ask me any GK question, coding problem, science concept, college doubts, or chat in Marathi, Hindi, or English.";
    }
}

// 4. Save Chat History (if schema exists)
try {
    // Check if session exists or create one
    if (!$sessionId) {
        $token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("INSERT INTO chat_sessions (user_id, session_token) VALUES (?, ?)");
        $stmt->execute([$userId, $token]);
        $sessionId = $pdo->lastInsertId();
    } else {
        // Validate session belongs to user
        $stmt = $pdo->prepare("SELECT id FROM chat_sessions WHERE id = ? AND user_id = ?");
        $stmt->execute([$sessionId, $userId]);
        if (!$stmt->fetch()) {
            $sessionId = null; // Invalid session
        }
    }
    
    if ($sessionId) {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, role, content) VALUES (?, 'user', ?)");
        $stmt->execute([$sessionId, $message]);
        
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, role, content, latency_ms) VALUES (?, 'assistant', ?, ?)");
        $stmt->execute([$sessionId, $reply, $latencyMs ?? 0]);
        $messageId = $pdo->lastInsertId();
    }
} catch (Exception $e) {
    // Ignore DB errors if chat history tables don't exist yet
    $messageId = null;
}

echo json_encode([
    'reply' => $reply,
    'session_id' => $sessionId,
    'message_id' => $messageId ?? null
]);
?>

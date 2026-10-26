<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/ai_functions.php';

if (!isLoggedIn() || $_SESSION['user_role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Load env
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$topicId = $input['topic_id'] ?? null;
$subjectId = $input['subject_id'] ?? null;
$question = $input['question'] ?? '';

if (!$action || (!$topicId && !$subjectId)) {
    echo json_encode(['error' => 'Missing required parameters.']);
    exit;
}

// Rate Limiting: Max 5 requests per minute per student
$currentTime = time();
if (!isset($_SESSION['ai_requests'])) {
    $_SESSION['ai_requests'] = [];
}
$_SESSION['ai_requests'] = array_filter($_SESSION['ai_requests'], function($time) use ($currentTime) {
    return ($currentTime - $time) < 60;
});
if (count($_SESSION['ai_requests']) >= 5) {
    echo json_encode(['error' => 'Rate limit exceeded. Please wait a minute before making another request.']);
    exit;
}
$_SESSION['ai_requests'][] = $currentTime;

// 1. Fetch Subject & Topic Context
$contextString = "";
$topicName = "";
$subjectName = "";

if ($topicId) {
    $stmt = $pdo->prepare("SELECT t.topic_name, t.description, u.unit_name, s.subject_name 
                           FROM study_topics t 
                           JOIN study_units u ON t.unit_id = u.id 
                           JOIN study_subjects s ON u.subject_id = s.id 
                           WHERE t.id = ?");
    $stmt->execute([$topicId]);
    $topicInfo = $stmt->fetch();
    if ($topicInfo) {
        $topicName = $topicInfo['topic_name'];
        $subjectName = $topicInfo['subject_name'];
        $contextString .= "Subject: {$topicInfo['subject_name']}\n";
        $contextString .= "Unit: {$topicInfo['unit_name']}\n";
        $contextString .= "Topic: {$topicInfo['topic_name']}\n";
        if ($topicInfo['description']) {
            $contextString .= "Topic Description: {$topicInfo['description']}\n";
        }
    }
} elseif ($subjectId) {
    $stmt = $pdo->prepare("SELECT subject_name FROM study_subjects WHERE id = ?");
    $stmt->execute([$subjectId]);
    $subjectName = $stmt->fetchColumn();
    $contextString .= "Subject: {$subjectName}\n";
}

// 2. Fetch Study Materials Context
// If action is pdf_assistant and there's a question, use FULLTEXT search.
// Otherwise, just pull a summary or the first 1000 chars of related materials.
$materialsContext = "";
if ($topicId) {
    if ($action === 'pdf_assistant' && !empty($question)) {
        $stmtM = $pdo->prepare("SELECT title, content_text FROM study_materials 
                                WHERE topic_id = ? AND MATCH(content_text) AGAINST(? IN NATURAL LANGUAGE MODE) LIMIT 3");
        $stmtM->execute([$topicId, $question]);
    } else {
        $stmtM = $pdo->prepare("SELECT title, content_text FROM study_materials WHERE topic_id = ? LIMIT 2");
        $stmtM->execute([$topicId]);
    }
    
    $materials = $stmtM->fetchAll();
    if ($materials) {
        $materialsContext .= "\n[Available Study Materials]:\n";
        foreach ($materials as $m) {
            $text = substr($m['content_text'] ?? '', 0, 1500); // Limit to avoid massive token usage
            $materialsContext .= "Source: {$m['title']}\nContent Excerpt: {$text}\n\n";
        }
    } else {
        $materialsContext .= "\n[Available Study Materials]: No uploaded documents found for this topic.\n";
    }
}

// 3. Build Action-Specific Prompt
$systemPrompt = "You are an expert AI Study Assistant for Computer Engineering students.
You must provide accurate, highly structured, and easy-to-understand educational content.
Subject: $subjectName
Topic: $topicName

$contextString
$materialsContext

Action Required: ";

$maxTokens = getenv('OLLAMA_MAX_TOKENS') ? (int)getenv('OLLAMA_MAX_TOKENS') : 800; // Configurable output limit

switch ($action) {
    case 'tutor':
        $systemPrompt .= "Act as a friendly tutor. Explain the student's question clearly. Use simple English and analogies if helpful.";
        break;
    case 'notes':
        $systemPrompt .= "Generate highly structured, comprehensive revision notes for the specified topic. Include bullet points, key definitions, and important formulas or concepts.";
        $question = "Please generate complete study notes for: " . ($topicName ?: $subjectName);
        break;
    case 'explainer':
        $systemPrompt .= "Explain the topic step-by-step with practical examples. Break down complex reasoning into simple, digestible steps.";
        $question = "Please explain: " . ($topicName ?: $subjectName);
        break;
    case 'numerical':
        $systemPrompt .= "Act as a math and technical problem solver. Explain the solution to the provided numerical or technical problem step-by-step, showing all calculations.";
        break;
    case 'mcq':
        $systemPrompt .= "Generate exactly 5 Multiple Choice Questions (MCQs) for this topic. For each question, provide 4 options (A, B, C, D), the correct answer, and a brief explanation of why it is correct.";
        $question = "Generate MCQs for: " . ($topicName ?: $subjectName);
        break;
    case 'exam_practice':
        $systemPrompt .= "Generate 3 short-answer questions (2-4 marks) and 2 long-answer questions (8-10 marks) for exam practice on this topic. Provide bullet-point hints for the expected answers. Clearly state: 'Note: These are AI-generated practice questions and are not guaranteed to appear in official university examinations.'";
        $question = "Generate exam practice questions for: " . ($topicName ?: $subjectName);
        break;
    case 'pdf_assistant':
        $systemPrompt .= "Answer the student's question clearly and comprehensively. If relevant study materials are provided below, reference them; otherwise answer thoroughly based on general and academic knowledge in the student's language (English, Marathi, or Hindi).";
        break;
    default:
        echo json_encode(['error' => 'Invalid action.']);
        exit;
}

$messagesPayload = [
    ['role' => 'user', 'content' => $question]
];

// Caching: Check if we already answered this exact prompt recently
$cacheDir = __DIR__ . '/../cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0777, true);
}
$cacheKey = md5($systemPrompt . json_encode($messagesPayload));
$cacheFile = $cacheDir . '/' . $cacheKey . '.json';

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 3600) { // 1 hour cache
    $cachedData = json_decode(file_get_contents($cacheFile), true);
    if (isset($cachedData['reply'])) {
        echo json_encode(['reply' => $cachedData['reply'], 'cached' => true]);
        exit;
    }
}

// Call AI
$result = callAIProvider($systemPrompt, $messagesPayload, $maxTokens, 0.3);

if (!empty($result['reply'])) {
    @file_put_contents($cacheFile, json_encode(['reply' => $result['reply']]));
    echo json_encode(['reply' => $result['reply']]);
} else {
    // Intelligent Offline Study Material Generator
    $topicTitle = htmlspecialchars($topicName ?: $subjectName);
    $unitTitle = htmlspecialchars($topicInfo['unit_name'] ?? 'Core Curriculum');
    $subjectTitle = htmlspecialchars($subjectName ?: 'Course Subject');
    $desc = htmlspecialchars($topicInfo['description'] ?? 'Fundamental study module and academic syllabus concepts.');

    $fallbackReply = "";

    switch ($action) {
        case 'summary':
            $fallbackReply = "### 📖 Topic Overview: {$topicTitle}\n\n" .
                "**Subject:** {$subjectTitle} | **Unit:** {$unitTitle}\n\n" .
                "#### Key Summary:\n" .
                "{$desc}\n\n" .
                "- **Module Objective:** Understand the core architecture, syntax, logic, and operational methods associated with **{$topicTitle}**.\n" .
                "- **Scope:** Covers practical implementations, problem-solving, and examination preparation in {$subjectTitle}.\n" .
                "- **Recommended Approach:** Review class lecture slides, write code/pseudocode examples, and solve the practice problems in this unit.";
            break;

        case 'key_concepts':
            $fallbackReply = "### 🔑 Key Concepts & Definitions: {$topicTitle}\n\n" .
                "1. **Core Definition of {$topicTitle}:**\n" .
                "   {$desc}\n\n" .
                "2. **Fundamental Principles:**\n" .
                "   - Principle of systematic problem decomposition.\n" .
                "   - Standard operations, algorithmic complexity, and structure.\n" .
                "   - Industry and academic best practices in {$subjectTitle}.\n\n" .
                "3. **Practical Application:**\n" .
                "   - Common patterns and use-cases in real-world scenarios.\n" .
                "   - Edge cases, constraints, and typical exam pitfalls to avoid.";
            break;

        case 'exam_questions':
            $fallbackReply = "### 🎯 Exam Practice Questions: {$topicTitle}\n\n" .
                "#### Section A (2 Marks - Short Answer)\n" .
                "1. Define **{$topicTitle}** and state its primary purpose in {$subjectTitle}.\n" .
                "2. List any two advantages or key characteristics of {$topicTitle}.\n\n" .
                "#### Section B (5 Marks - Conceptual & Analytical)\n" .
                "3. Explain the working mechanism or architecture of **{$topicTitle}** with a neat diagram.\n" .
                "4. Compare and contrast {$topicTitle} with standard alternative approaches in {$unitTitle}.\n\n" .
                "#### Section C (10 Marks - In-depth / Practical)\n" .
                "5. Detail an end-to-end practical case study or algorithmic implementation of **{$topicTitle}**. Discuss its complexity, constraints, and optimization techniques.";
            break;

        case 'qa':
        case 'pdf_assistant':
        default:
            if (!empty($question)) {
                $fallbackReply = "### 💡 Study Clarification on: {$topicTitle}\n\n" .
                    "**Question:** " . htmlspecialchars($question) . "\n\n" .
                    "**Explanation:**\n" .
                    "Regarding **{$topicTitle}** in **{$subjectTitle}** ({$unitTitle}):\n" .
                    "{$desc}\n\n" .
                    "For detailed reference, please check your lecture notes or consult the assigned course faculty in the **Student Doubts** section.";
            } else {
                $fallbackReply = "Please specify a question regarding **{$topicTitle}** to receive instant study assistance.";
            }
            break;
    }

    echo json_encode(['reply' => $fallbackReply, 'fallback' => true]);
}
?>

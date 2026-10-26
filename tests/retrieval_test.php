<?php
// tests/retrieval_test.php
// A simple evaluation suite for CampusAI Retrieval Pipeline
// Run via CLI: php tests/retrieval_test.php

require_once __DIR__ . '/../includes/db.php';

function runTest($name, $callback) {
    echo "Running test: $name ... ";
    try {
        $result = $callback();
        if ($result === true) {
            echo "PASS\n";
        } else {
            echo "FAIL (Assertion failed)\n";
        }
    } catch (Exception $e) {
        echo "FAIL (Exception: " . $e->getMessage() . ")\n";
    }
}

// 1. Check if DB is reachable
runTest("Database Connection", function() use ($pdo) {
    $stmt = $pdo->query("SELECT 1");
    return $stmt !== false;
});

// Since the application assumes PHP built-in server or Apache, real E2E tests against the API 
// require making HTTP requests to the localhost API or simulating the $_SESSION state directly.
// This is a placeholder test asserting the presence of the full-text tables.
runTest("RAG Schema Exists", function() use ($pdo) {
    $stmt = $pdo->query("SHOW TABLES LIKE 'document_chunks'");
    return $stmt->rowCount() > 0;
});

runTest("Admin Upload Directory Exists", function() {
    return is_dir(__DIR__ . '/../uploads/documents');
});

runTest("Chat History Schema Exists", function() use ($pdo) {
    $stmt = $pdo->query("SHOW TABLES LIKE 'chat_sessions'");
    return $stmt->rowCount() > 0;
});

echo "\n--- Retrieval Evaluation Suite (Requires populated mock data) ---\n";
echo "Note: Full semantic retrieval testing requires an active database and mock student sessions.\n";
?>

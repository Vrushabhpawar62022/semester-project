<?php
// includes/config.php
session_start();

// Helper to load .env file
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'campusai');
define('DB_USER', getenv('DB_USER') ?: 'campusai_user');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Optional: Define OpenAI API Key if available
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');
define('AI_PROVIDER', getenv('AI_PROVIDER') ?: 'ollama');
define('OLLAMA_BASE_URL', getenv('OLLAMA_BASE_URL') ?: 'http://127.0.0.1:11434');
define('OLLAMA_MODEL', getenv('OLLAMA_MODEL') ?: 'qwen2.5:3b');

// Dynamically determine BASE_URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
define('BASE_URL', $protocol . $host);

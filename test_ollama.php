<?php
require 'includes/db.php';
require 'includes/ai_functions.php';

$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    foreach(file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') !== 0) {
            list($n, $v) = explode('=', $line, 2);
            putenv(trim($n).'='.trim($v));
        }
    }
}

$res = callAIProvider('You are a test assistant.', [['role'=>'user', 'content'=>'Say hello']]);
print_r($res);
?>

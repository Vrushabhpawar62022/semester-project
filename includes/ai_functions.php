<?php
// includes/ai_functions.php

/**
 * Free cloud AI inference fallback (Zero-setup, no API key needed, unlimited length).
 */
function callFreeAI(string $systemPrompt, array $messagesPayload, int $maxTokens = 500): array {
    $payload = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($messagesPayload as $msg) {
        $payload[] = $msg;
    }

    $postData = [
        'messages' => $payload,
        'model' => 'openai'
    ];

    $ch = curl_init('https://text.pollinations.ai/');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);

    $startTime = microtime(true);
    $response = curl_exec($ch);
    $latencyMs = round((microtime(true) - $startTime) * 1000);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && !empty($response)) {
        return [
            'reply' => trim($response),
            'error' => null,
            'latency_ms' => $latencyMs
        ];
    }

    return [
        'reply' => null,
        'error' => 'Free AI service temporarily unavailable.',
        'latency_ms' => $latencyMs
    ];
}

/**
 * Call the configured AI provider with a system prompt and a list of messages.
 * Automatically falls back to free AI if provider is offline or missing keys.
 */
function callAIProvider(string $systemPrompt, array $messagesPayload, int $maxTokens = 500, float $temperature = 0.2): array {
    $provider = getenv('AI_PROVIDER') ?: 'free';
    $payload = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($messagesPayload as $msg) {
        $payload[] = $msg;
    }

    // 1. Direct Free AI Provider
    if ($provider === 'free') {
        return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
    }

    // 2. Ollama Local AI
    if ($provider === 'ollama') {
        $baseUrl = getenv('OLLAMA_BASE_URL') ?: 'http://127.0.0.1:11434';
        $model = getenv('OLLAMA_MODEL') ?: 'qwen2.5:3b';
        $endpoint = rtrim($baseUrl, '/') . '/api/chat';
        
        $postData = [
            'model' => $model,
            'messages' => $payload,
            'stream' => false,
            'options' => [
                'temperature' => $temperature,
                'num_predict' => $maxTokens
            ]
        ];
        
        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $latencyMs = round((microtime(true) - $startTime) * 1000);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        $reply = null;
        $error = null;
        
        if (curl_errno($ch)) {
            // Ollama offline, fallback to free AI
            curl_close($ch);
            return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
        } else {
            if ($httpCode === 200) {
                $data = json_decode($response, true);
                $reply = $data['message']['content'] ?? null;
            } else {
                curl_close($ch);
                return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
            }
        }
        curl_close($ch);
        
        return [
            'reply' => $reply,
            'error' => $error,
            'latency_ms' => $latencyMs
        ];
    } elseif ($provider === 'groq') {
        $apiKey = getenv('GROQ_API_KEY');
        if (!$apiKey) {
            // No Groq key, fallback to free AI
            return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
        }
        
        $model = getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile';
        $endpoint = 'https://api.groq.com/openai/v1/chat/completions';
        
        $postData = [
            'model' => $model,
            'messages' => $payload,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens
        ];

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $latencyMs = round((microtime(true) - $startTime) * 1000);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        $reply = null;
        $error = null;
        
        if (curl_errno($ch)) {
            curl_close($ch);
            return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
        } else {
            if ($httpCode === 200) {
                $data = json_decode($response, true);
                $reply = $data['choices'][0]['message']['content'] ?? null;
            } else {
                curl_close($ch);
                return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
            }
        }
        curl_close($ch);
        
        return [
            'reply' => $reply,
            'error' => $error,
            'latency_ms' => $latencyMs
        ];
    } else {
        // Fallback to OpenAI / OpenAI-compatible endpoint
        $apiKey = getenv('OPENAI_API_KEY');
        if (!$apiKey) {
            return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
        }
        
        $model = getenv('OPENAI_MODEL') ?: 'gpt-4o-mini';
        $apiEndpoint = getenv('OPENAI_BASE_URL') ?: 'https://api.openai.com/v1/chat/completions';
        
        $ch = curl_init($apiEndpoint);
        $postData = [
            'model' => $model,
            'messages' => $payload,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $latencyMs = round((microtime(true) - $startTime) * 1000);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        $reply = null;
        $error = null;
        
        if (curl_errno($ch)) {
            curl_close($ch);
            return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
        } else {
            if ($httpCode === 200) {
                $data = json_decode($response, true);
                $reply = $data['choices'][0]['message']['content'] ?? null;
            } else {
                curl_close($ch);
                return callFreeAI($systemPrompt, $messagesPayload, $maxTokens);
            }
        }
        curl_close($ch);
        
        return [
            'reply' => $reply,
            'error' => $error,
            'latency_ms' => $latencyMs
        ];
    }
}
?>

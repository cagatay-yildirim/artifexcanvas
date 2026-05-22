<?php
require_once __DIR__ . '/../config.php';

$input = json_decode(file_get_contents('php://input'), true);
$prompt = trim($input['prompt'] ?? '');

if (empty($prompt)) {
    http_response_code(400);
    echo json_encode(['error' => 'Prompt is required']);
    exit;
}

try {
    $enhanceSystemPrompt = "You are a professional prompt engineer for AI image, video, and music generation. Given a user's brief description, enhance it into a rich, detailed, and vivid prompt that will produce stunning results. Be specific about lighting, mood, colors, composition, style, and atmosphere. Return ONLY the enhanced prompt text, nothing else. Do not use markdown or quotes.";

    $provider = PROMPT_ENHANCE_PROVIDER;
    $model = PROMPT_ENHANCE_MODEL;

    if ($provider === 'ollama') {
        // --- Ollama Provider ---
        $ch = curl_init(rtrim(OLLAMA_BASE_URL, '/') . '/api/chat');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $enhanceSystemPrompt],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'stream' => false,
                'options' => ['num_predict' => 512],
            ]),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);
    } else {
        // --- OpenRouter Provider (default) ---
        $ch = curl_init(OPENROUTER_BASE_URL . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . PROMPT_ENHANCE_API_KEY,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $enhanceSystemPrompt],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'max_tokens' => 512,
                'stream' => false,
            ]),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        http_response_code(500);
        echo json_encode(['error' => 'API request failed: ' . $curlError]);
        exit;
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || !$result) {
        $errorMsg = $result['error']['message'] ?? $result['error'] ?? 'Enhancement failed (HTTP ' . $httpCode . ')';
        if (is_array($errorMsg)) $errorMsg = json_encode($errorMsg);
        http_response_code($httpCode >= 400 ? $httpCode : 500);
        echo json_encode(['error' => $errorMsg]);
        exit;
    }

    // Extract content — Ollama and OpenRouter have different response structures
    if ($provider === 'ollama') {
        $enhanced = $result['message']['content'] ?? '';
    } else {
        $enhanced = $result['choices'][0]['message']['content'] ?? '';
    }
    $enhanced = trim(preg_replace('/^["\']|["\']$/', '', $enhanced));

    if (empty($enhanced)) {
        http_response_code(500);
        echo json_encode(['error' => 'Empty enhancement result']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'original' => $prompt,
        'enhanced' => $enhanced,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal error: ' . $e->getMessage()]);
}
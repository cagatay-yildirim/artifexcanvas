<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/comfyui-client.php';

// Initialize database
initDatabase();

// Authenticate: session user or API key
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($apiKey) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT user_id FROM api_keys WHERE `key` = :key AND active = 1");
        $stmt->execute([':key' => $apiKey]);
        $row = $stmt->fetch();
        if ($row) {
            $userId = $row['user_id'];
            $pdo->prepare("UPDATE api_keys SET last_used = NOW() WHERE `key` = :key")->execute([':key' => $apiKey]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid or inactive API key']);
            exit;
        }
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required. Login or provide X-API-Key header.']);
        exit;
    }
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$prompt = trim($input['prompt'] ?? '');
$model = trim($input['model'] ?? 'google/gemini-2.5-flash-image');

if (empty($prompt)) {
    http_response_code(400);
    echo json_encode(['error' => 'Prompt is required']);
    exit;
}

$user_ip = getUserIP();

// Check subscription / usage limit
$pdo = getDB();
if (!checkFreeLimit($pdo, $userId, 'image')) {
    // Try to deduct from credits
    if (!deductCreditOrUpgrade($pdo, $userId)) {
        http_response_code(403);
        echo json_encode(['error' => 'usage_limit', 'message' => 'Free limit reached. Please subscribe to continue generating.']);
        exit;
    }
}

// Get style ref from input
$styleRef = trim($input['style_ref'] ?? '');
$aspectRatio = trim($input['aspect_ratio'] ?? '');
$imageSize = trim($input['image_size'] ?? '');

// Build params
$quality = trim($input['quality'] ?? '');
$outputFormat = trim($input['output_format'] ?? '');
$background = trim($input['background'] ?? '');
$compression = isset($input['compression']) && $input['compression'] !== null && $input['compression'] !== '' ? intval($input['compression']) : null;

$logParams = array_filter([
    'aspect_ratio' => $aspectRatio ?: null,
    'image_size' => $imageSize ?: null,
    'quality' => $quality ?: null,
    'output_format' => $outputFormat ?: null,
    'background' => $background ?: null,
    'compression' => $compression,
]);

// Log the generation request
$logId = logGeneration('image', $model, $prompt, $user_ip, 'pending', null, null, null, null, $userId, $styleRef ?: null, $logParams);

try {
    // === ComfyUI Branch ===
    if (isComfyUIModel($model)) {
        // Ping ComfyUI first
        if (!comfyuiPing()) {
            updateLogStatus($logId, 'failed', null, null, 'ComfyUI is not running. Please start ComfyUI at ' . COMFYUI_BASE_URL);
            http_response_code(503);
            echo json_encode(['error' => 'ComfyUI is not running. Please start ComfyUI at ' . COMFYUI_BASE_URL]);
            exit;
        }

        // Parse width/height from image_size or aspect_ratio
        $width = 1024;
        $height = 1024;
        if (!empty($imageSize)) {
            $parts = explode('x', strtolower(str_replace('×', 'x', $imageSize)));
            if (count($parts) === 2) {
                $width = intval(trim($parts[0]));
                $height = intval(trim($parts[1]));
            }
        } elseif (!empty($aspectRatio)) {
            $ratioParts = explode(':', $aspectRatio);
            if (count($ratioParts) === 2) {
                $arW = floatval($ratioParts[0]);
                $arH = floatval($ratioParts[1]);
                if ($arW > 0 && $arH > 0) {
                    $base = 1024;
                    if ($arW >= $arH) {
                        $width = $base;
                        $height = intval($base * $arH / $arW);
                    } else {
                        $height = $base;
                        $width = intval($base * $arW / $arH);
                    }
                    // Keep dimensions multiple of 8 (required by SD)
                    $width = intval(ceil($width / 8) * 8);
                    $height = intval(ceil($height / 8) * 8);
                }
            }
        }

        // Extend execution time for ComfyUI generation
        set_time_limit(0);

        // Build ComfyUI workflow
        $workflow = comfyuiBuildImageWorkflow($prompt, $model, [
            'width' => $width,
            'height' => $height,
            'negative_prompt' => $input['negative_prompt'] ?? '',
        ]);

        // Queue the prompt
        $promptId = comfyuiQueuePrompt($workflow);
        if ($promptId === false) {
            updateLogStatus($logId, 'failed', null, null, 'Failed to queue prompt on ComfyUI');
            http_response_code(500);
            echo json_encode(['error' => 'Failed to queue prompt on ComfyUI']);
            exit;
        }

        // Store job_id for ComfyUI tracking
        $pdo->prepare("UPDATE " . LOGS_TABLE . " SET job_id = :job_id WHERE id = :id")
            ->execute([':job_id' => $promptId, ':id' => $logId]);

        // Poll for completion (up to 180s, check every 2s) — supports up to 3 min generation
        $history = comfyuiPollHistory($promptId, 90, 2);

        if ($history === null) {
            // Still processing — return async response
            echo json_encode([
                'success' => true,
                'async' => true,
                'id' => $logId,
                'job_id' => $promptId,
                'status' => 'pending',
                'model' => $model,
                'provider' => 'comfyui',
            ]);
            exit;
        }

        // Extract and download output images
        $outputs = comfyuiExtractOutputs($history);
        $saved = false;

        if (!empty($outputs['images'])) {
            $img = $outputs['images'][0];
            $imageData = comfyuiGetOutput($img['filename'], $img['subfolder'] ?? '', $img['type'] ?? 'output');
            if ($imageData !== false) {
                $ext = pathinfo($img['filename'], PATHINFO_EXTENSION) ?: 'png';
                $filename = uniqid('gen_') . '_' . time() . '.' . $ext;
                $filePath = UPLOAD_IMAGE_PATH . $filename;
                file_put_contents($filePath, $imageData);
                $saved = [
                    'path' => 'uploads/images/' . $filename,
                    'url' => BASE_URL . '/uploads/images/' . $filename,
                ];
            }
        }

        if ($saved === false) {
            updateLogStatus($logId, 'failed', null, null, 'No images generated by ComfyUI');
            http_response_code(500);
            echo json_encode(['error' => 'No images were generated by ComfyUI. Try a different model or prompt.']);
            exit;
        }

        // Update log as completed
        updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, null);

        echo json_encode([
            'success' => true,
            'id' => $logId,
            'image_url' => $saved['url'],
            'image_path' => $saved['path'],
            'model' => $model,
            'provider' => 'comfyui',
        ]);
        exit;
    }

    // === OpenRouter Branch (unchanged) ===
    // Get system prompt
    $systemPrompt = getSystemPrompt('image');
    
    // Determine if model is a native image generator (Gemini Image, Flux, Seedream, etc.)
    // These models generate images directly without needing the openrouter:image_generation server tool.
    // Text models (GPT-5 Image, etc.) need the server tool to trigger image generation.
    $nativeImageModels = [
        'google/gemini-2.5-flash-image',
        'google/gemini-3.1-flash-image-preview',
        'google/gemini-3-pro-image-preview',
        'black-forest-labs/flux.',
        'bytedance-seed/seedream-',
        'sourceful/riverflow-',
    ];
    $isNativeImageModel = false;
    foreach ($nativeImageModels as $prefix) {
        if (strpos($model, $prefix) === 0) {
            $isNativeImageModel = true;
            break;
        }
    }
    
    // Build request body
    $refImageData = trim($input['ref_image_data'] ?? '');
    $userContent = $prompt;
    
    // If reference image is provided, build multimodal content
    if (!empty($refImageData)) {
        $userContent = [
            [
                'type' => 'text',
                'text' => $prompt,
            ],
            [
                'type' => 'image_url',
                'image_url' => [
                    'url' => $refImageData,
                ],
            ],
        ];
    }
    
    $requestBody = [
        'model' => $model,
        'messages' => [
            [
                'role' => 'system',
                'content' => $systemPrompt,
            ],
            [
                'role' => 'user',
                'content' => $userContent,
            ],
        ],
        'max_tokens' => 4096,
        'stream' => false,
    ];

    if ($isNativeImageModel) {
        // Native image models generate images directly — no server tool needed.
        // Pass optional parameters directly in the request body.
        if (!empty($aspectRatio)) {
            $requestBody['aspect_ratio'] = $aspectRatio;
        }
        if (!empty($imageSize)) {
            $requestBody['size'] = $imageSize;
        }
        if (!empty($quality)) {
            $requestBody['quality'] = $quality;
        }
        if (!empty($outputFormat)) {
            $requestBody['output_format'] = $outputFormat;
        }
        if (!empty($background)) {
            $requestBody['background'] = $background;
        }
        if ($compression !== null && $compression >= 0 && $compression <= 100) {
            $requestBody['output_compression'] = $compression;
        }
    } else {
        // Text models need the openrouter:image_generation server tool to trigger image generation
        $toolParams = [];
        if (!empty($aspectRatio)) {
            $toolParams['aspect_ratio'] = $aspectRatio;
        }
        if (!empty($imageSize)) {
            $toolParams['size'] = $imageSize;
        }
        if (!empty($quality)) {
            $toolParams['quality'] = $quality;
        }
        if (!empty($outputFormat)) {
            $toolParams['output_format'] = $outputFormat;
        }
        if (!empty($background)) {
            $toolParams['background'] = $background;
        }
        if ($compression !== null && $compression >= 0 && $compression <= 100) {
            $toolParams['output_compression'] = $compression;
        }

        $requestBody['tools'] = [
            [
                'type' => 'openrouter:image_generation',
                'parameters' => $toolParams,
            ],
        ];
        
        // Allow fallbacks to providers that support tool use
        $requestBody['provider'] = [
            'allow_fallbacks' => true,
        ];
    }

    // Call OpenRouter API
    $ch = curl_init(OPENROUTER_BASE_URL . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($requestBody),
        CURLOPT_TIMEOUT => 120,
        CURLOPT_CONNECTTIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        updateLogStatus($logId, 'failed', null, null, 'CURL error: ' . $curlError);
        http_response_code(500);
        echo json_encode(['error' => 'API request failed: ' . $curlError]);
        exit;
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || !$result) {
        $errorMsg = $result['error']['message'] ?? 'Unknown API error (HTTP ' . $httpCode . ')';
        updateLogStatus($logId, 'failed', null, null, $errorMsg);
        http_response_code($httpCode);
        echo json_encode(['error' => $errorMsg]);
        exit;
    }

    // Extract cost - OpenRouter may return it in different keys
    $cost = $result['usage']['total_cost'] ?? $result['usage']['cost'] ?? $result['cost'] ?? null;

    // --- Universal image extraction ---
    // OpenRouter returns images in message.images[] with one of these formats:
    //   A) images[].data            = raw base64 string  (Gemini Image)
    //   B) images[].image_url.url   = data:image/...;base64,...  (Flux, Riverflow, Seedream, etc.)
    //   C) OR a direct HTTP URL in content text or result.imageUrl (server tools, some models)
    $message = $result['choices'][0]['message'] ?? [];
    $text = $message['content'] ?? '';
    $saved = false;

    // Helper: save raw image binary data
    $saveImageData = function ($binaryData, $mimeType = null) {
        $extMap = [
            'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp', 'image/gif' => 'gif',
        ];
        $format = 'png';
        if ($mimeType && isset($extMap[$mimeType])) {
            $format = $extMap[$mimeType];
        }
        $filename = uniqid('gen_') . '_' . time() . '.' . $format;
        $filePath = UPLOAD_IMAGE_PATH . $filename;
        file_put_contents($filePath, $binaryData);
        return [
            'path' => 'uploads/images/' . $filename,
            'url' => BASE_URL . '/uploads/images/' . $filename,
        ];
    };

    // 1) Try message.images[] — handles Gemini (data) and Flux/Seedream/Riverflow (image_url.url)
    if (!empty($message['images'])) {
        foreach ($message['images'] as $img) {
            // Format A: raw base64 in 'data'
            if (!empty($img['data'])) {
                $imageData = base64_decode($img['data']);
                if ($imageData !== false) {
                    $saved = $saveImageData($imageData, $img['mime_type'] ?? null);
                    break;
                }
            }
            // Format B: data URI in image_url.url
            if (!empty($img['image_url']['url'])) {
                $uri = $img['image_url']['url'];
                // Check if it's a base64 data URI
                if (preg_match('/^data:image\\/([a-z]+);base64,(.+)$/si', $uri, $m)) {
                    $imageData = base64_decode($m[2]);
                    if ($imageData !== false) {
                        $saved = $saveImageData($imageData, 'image/' . $m[1]);
                        break;
                    }
                } else {
                    // Plain URL — download it
                    $saved = downloadAndSaveFile($uri, 'image');
                    if ($saved) break;
                }
            }
        }
    }

    // 2) Fallback: try top-level image_url in result
    if (!$saved && !empty($result['image_url'])) {
        $saved = downloadAndSaveFile($result['image_url'], 'image');
    }

    // 3) Fallback: data[0].url
    if (!$saved && !empty($result['data'][0]['url'])) {
        $saved = downloadAndSaveFile($result['data'][0]['url'], 'image');
    }

    // 4) Fallback: extract URL from content text (server tools)
    if (!$saved) {
        $imageUrl = extractImageUrlFromContent($text);
        if ($imageUrl) {
            $saved = downloadAndSaveFile($imageUrl, 'image');
        }
    }

    // 5) Fallback: check tool_calls for imageUrl (server tools)
    if (!$saved && !empty($message['tool_calls'])) {
        foreach ($message['tool_calls'] as $tc) {
            $args = null;
            if (isset($tc['function']['arguments'])) {
                $args = json_decode($tc['function']['arguments'], true);
            } elseif (isset($tc['arguments'])) {
                $args = is_string($tc['arguments']) ? json_decode($tc['arguments'], true) : $tc['arguments'];
            }
            if ($args) {
                $url = $args['imageUrl'] ?? $args['result']['imageUrl'] ?? null;
                if ($url) {
                    $saved = downloadAndSaveFile($url, 'image');
                    if ($saved) break;
                }
            }
        }
    }

    // 6) Fallback: try parsing content as JSON (tool result format)
    if (!$saved) {
        $decoded = json_decode($text, true);
        if (is_array($decoded) && !empty($decoded['imageUrl'])) {
            $saved = downloadAndSaveFile($decoded['imageUrl'], 'image');
        }
    }

    if ($saved === false) {
        updateLogStatus($logId, 'failed', null, null, 'No images generated in response');
        http_response_code(500);
        echo json_encode(['error' => 'No images were generated. Try a different prompt or model.']);
        exit;
    }

    // Update log as completed
    updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, $cost);

    // Return success
    echo json_encode([
        'success' => true,
        'id' => $logId,
        'image_url' => $saved['url'],
        'image_path' => $saved['path'],
        'text' => $text,
        'model' => $model,
        'cost' => $cost,
    ]);

} catch (Exception $e) {
    updateLogStatus($logId, 'failed', null, null, 'Exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

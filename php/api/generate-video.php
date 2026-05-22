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
$model = trim($input['model'] ?? 'google/veo-3.1-fast');
$duration = intval($input['duration'] ?? 5);
$resolution = trim($input['resolution'] ?? '720p');
$aspect_ratio = trim($input['aspect_ratio'] ?? '16:9');

if (empty($prompt)) {
    http_response_code(400);
    echo json_encode(['error' => 'Prompt is required']);
    exit;
}

$user_ip = getUserIP();

// Check subscription / usage limit
$pdo = getDB();
if (!checkFreeLimit($pdo, $userId, 'video')) {
    if (!deductCreditOrUpgrade($pdo, $userId)) {
        http_response_code(403);
        echo json_encode(['error' => 'usage_limit', 'message' => 'Free limit reached. Please subscribe to continue generating.']);
        exit;
    }
}

// Get style ref from input
$styleRef = trim($input['style_ref'] ?? '');

// Build params
$logParams = array_filter([
    'duration' => $duration ?: null,
    'resolution' => $resolution ?: null,
    'aspect_ratio' => $aspect_ratio ?: null,
]);

// Log the generation request
$logId = logGeneration('video', $model, $prompt, $user_ip, 'pending', null, null, null, null, $userId, $styleRef ?: null, $logParams);

try {
    // === ComfyUI Branch ===
    if (isComfyUIModel($model)) {
        set_time_limit(0);
        if (!comfyuiPing()) {
            updateLogStatus($logId, 'failed', null, null, 'ComfyUI is not running');
            http_response_code(503);
            echo json_encode(['error' => 'ComfyUI is not running. Please start ComfyUI at ' . COMFYUI_BASE_URL]);
            exit;
        }

        // Parse resolution to width/height
        $width = 512;
        $height = 512;
        if ($resolution === '720p') { $width = 1280; $height = 720; }
        elseif ($resolution === '1080p') { $width = 1920; $height = 1080; }
        elseif ($resolution === '480p') { $width = 854; $height = 480; }

        // Build video workflow
        $workflow = comfyuiBuildVideoWorkflow($prompt, $model, [
            'duration' => $duration,
            'width' => $width,
            'height' => $height,
            'frame_rate' => 8,
        ]);

        $promptId = comfyuiQueuePrompt($workflow);
        if ($promptId === false) {
            updateLogStatus($logId, 'failed', null, null, 'Failed to queue video on ComfyUI');
            http_response_code(500);
            echo json_encode(['error' => 'Failed to queue video on ComfyUI']);
            exit;
        }

        // Store job_id
        $pdo->prepare("UPDATE " . LOGS_TABLE . " SET job_id = :job_id WHERE id = :id")
            ->execute([':job_id' => $promptId, ':id' => $logId]);

        // Return async — frontend polls
        echo json_encode([
            'success' => true,
            'async' => true,
            'id' => $logId,
            'job_id' => $promptId,
            'status' => 'pending',
            'model' => $model,
            'duration' => $duration,
            'resolution' => $resolution,
            'provider' => 'comfyui',
        ]);
        exit;
    }

    // === OpenRouter Branch (unchanged) ===
    // Get system prompt
    $systemPrompt = getSystemPrompt('video');
    
    // Handle reference image for video
    $refImageData = trim($input['ref_image_data'] ?? '');
    
    // Step 1: Submit video generation job
    $videoPayload = [
        'model' => $model,
        'prompt' => $prompt,
        'duration' => $duration,
        'resolution' => $resolution,
        'aspect_ratio' => $aspect_ratio,
    ];
    
    // If reference image provided, add it
    if (!empty($refImageData)) {
        $videoPayload['prompt'] = $prompt;
        $videoPayload['image'] = $refImageData; // Some video models accept image_url
    }
    
    $ch = curl_init(OPENROUTER_BASE_URL . '/videos');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($videoPayload),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 15,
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

    if ($httpCode !== 200 && $httpCode !== 202) {
        $errorMsg = $result['error']['message'] ?? 'Failed to submit video job (HTTP ' . $httpCode . ')';
        updateLogStatus($logId, 'failed', null, null, $errorMsg);
        http_response_code($httpCode);
        echo json_encode(['error' => $errorMsg]);
        exit;
    }

    // Extract job info from response
    $jobStatus = $result['status'] ?? 'pending';
    $jobId = $result['id'] ?? null;
    $generationId = $result['generation_id'] ?? null;
    $pollingUrl = $result['polling_url'] ?? null;

    // If job completed immediately, handle it
    if ($jobStatus === 'completed') {
        $unsignedUrls = $result['unsigned_urls'] ?? $result['output'] ?? $result['output_url'] ?? [];
        if (is_string($unsignedUrls)) $unsignedUrls = [$unsignedUrls];
        $cost = $result['usage']['total_cost'] ?? $result['usage']['cost'] ?? $result['cost'] ?? null;
        
        if (!empty($unsignedUrls)) {
            $videoUrl = is_array($unsignedUrls) ? $unsignedUrls[0] : $unsignedUrls;
            $videoData = downloadVideoContent($videoUrl);
            if ($videoData) {
                $saved = saveVideoFile($videoData, $model);
                if ($saved) {
                    updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, $cost);
                    echo json_encode(['success' => true, 'id' => $logId, 'video_url' => $saved['url'], 'video_path' => $saved['path'], 'model' => $model, 'duration' => $duration, 'resolution' => $resolution, 'cost' => $cost]);
                    exit;
                }
            }
        }
    }

    if (!$jobId) {
        updateLogStatus($logId, 'failed', null, null, 'No job ID returned from API');
        http_response_code(500);
        echo json_encode(['error' => 'No job ID returned from API']);
        exit;
    }

    // Store job_id in the log for async polling
    $pdo->prepare("UPDATE " . LOGS_TABLE . " SET job_id = :job_id WHERE id = :id")
        ->execute([':job_id' => $jobId, ':id' => $logId]);

    // If already completed (unlikely but possible), download via content endpoint
    if ($jobStatus === 'completed') {
        tryDownloadAndComplete($logId, $jobId, $model, $duration, $resolution);
        exit;
    }

    // Return immediately — frontend will poll for status
    echo json_encode([
        'success' => true,
        'async' => true,
        'id' => $logId,
        'job_id' => $jobId,
        'status' => $jobStatus,
        'model' => $model,
        'duration' => $duration,
        'resolution' => $resolution,
    ]);

} catch (Exception $e) {
    if (isset($logId)) {
        updateLogStatus($logId, 'failed', null, null, 'Exception: ' . $e->getMessage());
    }
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}

/**
 * Download video content from an unsigned URL.
 */
function downloadVideoContent($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 120,
    ]);
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($httpCode === 200 && !empty($data)) ? $data : false;
}

/**
 * Save video data to disk and return path/url info.
 */
function saveVideoFile($videoData, $model = null) {
    $filename = uniqid('gen_') . '_' . time() . '.mp4';
    $filePath = UPLOAD_VIDEO_PATH . $filename;
    if (!file_put_contents($filePath, $videoData)) {
        return false;
    }
    $relativePath = 'uploads/videos/' . $filename;
    $fileUrl = BASE_URL . '/' . $relativePath;
    return ['path' => $relativePath, 'url' => $fileUrl, 'filename' => $filename];
}

/**
 * Try to download via the /content endpoint and complete the log.
 * Falls back to polling URL if the content endpoint fails.
 */
function tryDownloadAndComplete($logId, $jobId, $model, $duration, $resolution) {
    // First try the /content endpoint (streams the video)
    $contentUrl = OPENROUTER_BASE_URL . '/videos/' . $jobId . '/content';
    $ch = curl_init($contentUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
        ],
        CURLOPT_TIMEOUT => 120,
    ]);
    $videoData = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && !empty($videoData)) {
        $saved = saveVideoFile($videoData, $model);
        if ($saved) {
            updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, null);
            echo json_encode([
                'success' => true,
                'id' => $logId,
                'video_url' => $saved['url'],
                'video_path' => $saved['path'],
                'model' => $model,
                'duration' => $duration,
                'resolution' => $resolution,
            ]);
            return;
        }
    }

    // Fallback: poll for unsigned_urls
    $maxAttempts = 20;
    $attempt = 0;
    $pollInterval = 10;

    while ($attempt < $maxAttempts) {
        sleep($pollInterval);
        $attempt++;

        $pollCh = curl_init(OPENROUTER_BASE_URL . '/videos/' . $jobId);
        curl_setopt_array($pollCh, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . OPENROUTER_API_KEY],
            CURLOPT_TIMEOUT => 30,
        ]);
        $pollResponse = curl_exec($pollCh);
        $pollHttpCode = curl_getinfo($pollCh, CURLINFO_HTTP_CODE);
        curl_close($pollCh);

        if ($pollHttpCode !== 200) continue;

        $pollResult = json_decode($pollResponse, true);
        $status = $pollResult['status'] ?? 'pending';

        if ($status === 'completed') {
            $unsignedUrls = $pollResult['unsigned_urls'] ?? [];
            if (is_string($unsignedUrls)) $unsignedUrls = [$unsignedUrls];
            $cost = $pollResult['usage']['total_cost'] ?? $pollResult['usage']['cost'] ?? $pollResult['cost'] ?? null;

            if (!empty($unsignedUrls)) {
                $videoData = downloadVideoContent($unsignedUrls[0]);
                if ($videoData) {
                    $saved = saveVideoFile($videoData, $model);
                    if ($saved) {
                        updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, $cost);
                        echo json_encode([
                            'success' => true,
                            'id' => $logId,
                            'video_url' => $saved['url'],
                            'video_path' => $saved['path'],
                            'model' => $model,
                            'duration' => $duration,
                            'resolution' => $resolution,
                            'cost' => $cost,
                        ]);
                        return;
                    }
                }
            }
            // No urls yet but status=completed, try the content endpoint again
            break;
        } elseif (in_array($status, ['failed', 'cancelled', 'expired'])) {
            $errorMsg = $pollResult['error'] ?? 'Job ' . $status;
            updateLogStatus($logId, 'failed', null, null, $errorMsg);
            http_response_code(500);
            echo json_encode(['error' => 'Video generation ' . $status . ': ' . $errorMsg]);
            return;
        }

        if ($attempt > 5) $pollInterval = 15;
        if ($attempt > 10) $pollInterval = 20;
    }

    // Fallback: set status to pending and let the frontend poll
    updateLogStatus($logId, 'pending', null, null, null);
    echo json_encode([
        'success' => true,
        'async' => true,
        'id' => $logId,
        'job_id' => $jobId,
        'status' => 'pending',
        'model' => $model,
        'duration' => $duration,
        'resolution' => $resolution,
    ]);
}

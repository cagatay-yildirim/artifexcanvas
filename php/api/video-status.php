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
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
}

$action = $_GET['action'] ?? 'status';
$logId = intval($_GET['id'] ?? 0);

if (!$logId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing log ID']);
    exit;
}

$pdo = getDB();

// Fetch the log entry, verify ownership
$stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id AND user_id = :uid");
$stmt->execute([':id' => $logId, ':uid' => $userId]);
$log = $stmt->fetch();

if (!$log) {
    http_response_code(404);
    echo json_encode(['error' => 'Log not found']);
    exit;
}

if ($log['type'] !== 'video') {
    http_response_code(400);
    echo json_encode(['error' => 'Not a video generation log']);
    exit;
}

$jobId = $log['job_id'];

switch ($action) {
    case 'status':
        handleStatus($pdo, $log, $jobId);
        break;
    case 'download':
        handleDownload($pdo, $log, $jobId);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}

/**
 * Download video via OpenRouter /content endpoint or ComfyUI /view endpoint.
 */
function handleDownload($pdo, $log, $jobId) {
    if (empty($jobId)) {
        http_response_code(400);
        echo json_encode(['error' => 'No job ID available']);
        return;
    }

    // If already completed with a local file, redirect to it
    if ($log['status'] === 'completed' && $log['file_url']) {
        header('Location: ' . $log['file_url']);
        exit;
    }

    // ComfyUI download
    if (isComfyUIModel($log['model'])) {
        $history = comfyuiGetHistory($jobId);
        if ($history !== null) {
            $outputs = comfyuiExtractOutputs($history);
            $videoData = null;
            if (!empty($outputs['videos'])) {
                $vid = $outputs['videos'][0];
                $videoData = comfyuiGetOutput($vid['filename'], $vid['subfolder'] ?? '', $vid['type'] ?? 'output');
            } elseif (!empty($outputs['images'])) {
                $img = $outputs['images'][0];
                $videoData = comfyuiGetOutput($img['filename'], $img['subfolder'] ?? '', $img['type'] ?? 'output');
            }
            if ($videoData !== false && !empty($videoData)) {
                $saved = saveVideoFileWorker($videoData);
                if ($saved) {
                    updateLogStatus($log['id'], 'completed', $saved['path'], $saved['url'], null, null);
                    header('Location: ' . $saved['url']);
                    exit;
                }
            }
        }
        http_response_code(404);
        echo json_encode(['error' => 'ComfyUI video not available']);
        return;
    }

    // If still pending/failed, try to download via content endpoint
    if ($log['status'] === 'pending' && $jobId) {
        $contentUrl = OPENROUTER_BASE_URL . '/videos/' . $jobId . '/content';
        $ch = curl_init($contentUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . OPENROUTER_API_KEY,
            ],
            CURLOPT_TIMEOUT => 180,
        ]);
        $videoData = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($videoData)) {
            $saved = saveVideoFileWorker($videoData);
            if ($saved) {
                updateLogStatus($log['id'], 'completed', $saved['path'], $saved['url'], null, null);
                header('Location: ' . $saved['url']);
                exit;
            }
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Video content not available']);
}

/**
 * Poll OpenRouter or ComfyUI for video job status and return current state.
 * If completed, download the video and update the log.
 */
function handleStatus($pdo, $log, $jobId) {
    // If already completed or failed, just return current state
    if (in_array($log['status'], ['completed', 'failed'])) {
        $response = formatVideoResponse($log);
        $response['provider'] = isComfyUIModel($log['model']) ? 'comfyui' : 'openrouter';
        echo json_encode($response);
        return;
    }

    if (empty($jobId)) {
        echo json_encode(formatVideoResponse($log));
        return;
    }

    // === ComfyUI Branch ===
    if (isComfyUIModel($log['model'])) {
        $history = comfyuiGetHistory($jobId);

        if ($history === null) {
            // Still running or queued
            echo json_encode(array_merge(formatVideoResponse($log), ['provider' => 'comfyui']));
            return;
        }

        // Check outputs
        $outputs = comfyuiExtractOutputs($history);
        $saved = false;

        // Try images first (AnimateDiff produces frames as images)
        // Then try videos/gifs
        $videoData = null;
        if (!empty($outputs['videos'])) {
            $vid = $outputs['videos'][0];
            $videoData = comfyuiGetOutput($vid['filename'], $vid['subfolder'] ?? '', $vid['type'] ?? 'output');
        } elseif (!empty($outputs['images'])) {
            // AnimateDiff may output frames; use the first frame as fallback
            $img = $outputs['images'][0];
            $videoData = comfyuiGetOutput($img['filename'], $img['subfolder'] ?? '', $img['type'] ?? 'output');
        }

        if ($videoData !== false && !empty($videoData)) {
            $filename = uniqid('gen_') . '_' . time() . '.mp4';
            $filePath = UPLOAD_VIDEO_PATH . $filename;
            if (file_put_contents($filePath, $videoData)) {
                $relativePath = 'uploads/videos/' . $filename;
                $fileUrl = BASE_URL . '/' . $relativePath;
                updateLogStatus($log['id'], 'completed', $relativePath, $fileUrl, null, null);
                $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
                $stmt->execute([':id' => $log['id']]);
                echo json_encode(array_merge(formatVideoResponse($stmt->fetch()), ['provider' => 'comfyui']));
                return;
            }
        }

        // No outputs yet
        echo json_encode(array_merge(formatVideoResponse($log), ['provider' => 'comfyui']));
        return;
    }

    // === OpenRouter Branch (unchanged) ===
    // Poll OpenRouter for status
    $ch = curl_init(OPENROUTER_BASE_URL . '/videos/' . $jobId);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError || $httpCode !== 200) {
        // Return current state on polling failure
        $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
        $stmt->execute([':id' => $log['id']]);
        echo json_encode(formatVideoResponse($stmt->fetch()));
        return;
    }

    $result = json_decode($response, true);
    $status = $result['status'] ?? 'pending';

    if ($status === 'completed') {
        // Try the /content endpoint first to download the video
        $downloaded = downloadViaContentEndpoint($log['id'], $jobId, $pdo);
        if ($downloaded) {
            $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
            $stmt->execute([':id' => $log['id']]);
            echo json_encode(formatVideoResponse($stmt->fetch()));
            return;
        }

        // Fallback: unsigned_urls
        $unsignedUrls = $result['unsigned_urls'] ?? [];
        if (is_string($unsignedUrls)) $unsignedUrls = [$unsignedUrls];
        $cost = $result['usage']['total_cost'] ?? $result['usage']['cost'] ?? $result['cost'] ?? null;

        if (!empty($unsignedUrls)) {
            $videoData = downloadVideoContentWorker($unsignedUrls[0]);
            if ($videoData) {
                $saved = saveVideoFileWorker($videoData);
                if ($saved) {
                    $params = $log['params'] ? json_decode($log['params'], true) : [];
                    updateLogStatus($log['id'], 'completed', $saved['path'], $saved['url'], null, $cost);
                    
                    // Add cost to params
                    $params['cost'] = $cost;
                    $pdo->prepare("UPDATE " . LOGS_TABLE . " SET params = :params WHERE id = :id")
                        ->execute([':params' => json_encode($params), ':id' => $log['id']]);

                    $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
                    $stmt->execute([':id' => $log['id']]);
                    echo json_encode(formatVideoResponse($stmt->fetch()));
                    return;
                }
            }
        }
    } elseif (in_array($status, ['failed', 'cancelled', 'expired'])) {
        $errorMsg = $result['error'] ?? 'Job ' . $status;
        updateLogStatus($log['id'], 'failed', null, null, $errorMsg);
        $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
        $stmt->execute([':id' => $log['id']]);
        echo json_encode(formatVideoResponse($stmt->fetch()));
        return;
    }

    // Still pending — update generation_id if available
    $generationId = $result['generation_id'] ?? null;
    if ($generationId) {
        $params = $log['params'] ? json_decode($log['params'], true) : [];
        $params['generation_id'] = $generationId;
        $pdo->prepare("UPDATE " . LOGS_TABLE . " SET params = :params WHERE id = :id")
            ->execute([':params' => json_encode($params), ':id' => $log['id']]);
    }

    // Return current state
    $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " WHERE id = :id");
    $stmt->execute([':id' => $log['id']]);
    echo json_encode(formatVideoResponse($stmt->fetch()));
}

/**
 * Download video via OpenRouter's /content endpoint.
 */
function downloadViaContentEndpoint($logId, $jobId, $pdo) {
    $contentUrl = OPENROUTER_BASE_URL . '/videos/' . $jobId . '/content';
    $ch = curl_init($contentUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
        ],
        CURLOPT_TIMEOUT => 180,
    ]);
    $videoData = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || empty($videoData)) {
        return false;
    }

    $saved = saveVideoFileWorker($videoData);
    if (!$saved) {
        return false;
    }

    // Get cost from the status endpoint
    $cost = null;
    $statusCh = curl_init(OPENROUTER_BASE_URL . '/videos/' . $jobId);
    curl_setopt_array($statusCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . OPENROUTER_API_KEY],
        CURLOPT_TIMEOUT => 10,
    ]);
    $statusResponse = curl_exec($statusCh);
    $statusHttpCode = curl_getinfo($statusCh, CURLINFO_HTTP_CODE);
    curl_close($statusCh);
    if ($statusHttpCode === 200) {
        $statusResult = json_decode($statusResponse, true);
        $cost = $statusResult['usage']['total_cost'] ?? $statusResult['usage']['cost'] ?? $statusResult['cost'] ?? null;
    }

    updateLogStatus($logId, 'completed', $saved['path'], $saved['url'], null, $cost);
    return true;
}

/**
 * Download content from a URL (unsigned_urls).
 */
function downloadVideoContentWorker($url) {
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
 * Save video file to disk.
 */
function saveVideoFileWorker($videoData) {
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
 * Format a log row into a clean response object.
 */
function formatVideoResponse($log) {
    if (!$log) {
        return ['status' => 'unknown'];
    }
    $params = $log['params'] ? json_decode($log['params'], true) : null;
    return [
        'id' => (int)$log['id'],
        'job_id' => $log['job_id'],
        'status' => $log['status'],
        'model' => $log['model'],
        'prompt' => $log['prompt'],
        'file_url' => $log['file_url'],
        'file_path' => $log['file_path'],
        'error_message' => $log['error_message'],
        'cost' => $log['cost'] ? (float)$log['cost'] : null,
        'params' => $params,
        'provider' => isComfyUIModel($log['model']) ? 'comfyui' : 'openrouter',
        'created_at' => $log['created_at'],
        'completed_at' => $log['completed_at'],
    ];
}

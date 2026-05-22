<?php
// OpenRouter API Configuration
define('OPENROUTER_API_KEY', '');
define('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1');

// Prompt Enhancement Configuration
define('PROMPT_ENHANCE_PROVIDER', 'ollama'); // 'openrouter' or 'ollama'
define('PROMPT_ENHANCE_MODEL', 'gemma4:e4b'); // model to use for prompt enhancement -- z-ai/glm-4.5-air:free
define('PROMPT_ENHANCE_API_KEY', OPENROUTER_API_KEY); // API key (for OpenRouter)
define('OLLAMA_BASE_URL', 'http://localhost:11434'); // Ollama base URL

// ComfyUI Configuration (local instance)
define('COMFYUI_BASE_URL', 'http://127.0.0.1:8188');
define('COMFYUI_MODEL_PREFIX', 'comfyui/');
// Default CLIP text encoder model (overridable if your setup uses custom CLIP models)
define('COMFYUI_CLIP_MODEL', 'qwen_3_4b.safetensors');
// Default VAE model for UNET-based workflows (set to empty string to skip explicit VAE loading)
define('COMFYUI_VAE_MODEL', 'qwen_image_vae.safetensors');

/**
 * Model-specific ComfyUI workflow overrides.
 * Key = model filename (case-insensitive, partial match).
 * Settings override defaults in comfyuiBuildImageWorkflow().
 */
define('COMFYUI_MODEL_CONFIGS', json_encode([
    'z_image_turbo_bf16' => [
        'weight_dtype' => 'fp8_e4m3fn',
        'clip_type' => 'qwen_image',
        'clip_model' => 'qwen_3_4b.safetensors',
        'vae_model' => 'ae.safetensors',
        'sampler' => 'euler',
        'scheduler' => 'normal',
        'steps' => 28,
        'cfg' => 1.0,
        'empty_latent_op' => null,
    ],
    'anisee' => [
        'weight_dtype' => 'fp8_e4m3fn',
        'checkpoint_no_clip_vae' => true,
        'clip_type' => 'lumina2',
        'clip_model' => 'gemma_3_12B_it_fp4_mixed.safetensors',
        'vae_model' => 'qwen_image_vae.safetensors',
        'sampler' => 'er_sde',
        'scheduler' => 'simple',
        'steps' => 40,
        'cfg' => 4.5,
    ],
    'flux1-schnell-fp8' => [
        'weight_dtype' => 'fp8_e4m3fn',
        'clip_type' => 'qwen_image',
        'clip_model' => 'qwen_3_4b.safetensors',
        'scheduler' => 'simple',
        'steps' => 4,
        'cfg' => 1.0,
    ],
    'flux' => [
        'weight_dtype' => 'bf16',
        'clip_type' => 'qwen_image',
        'clip_model' => 'qwen_3_4b.safetensors',
        'scheduler' => 'simple',
        'steps' => 28,
        'cfg' => 1.0,
    ],
    'Juggernaut_Z_V1_by_RunDiffusion' => [
        'clip_type' => 'sdxl',
        'steps' => 25,
        'cfg' => 7.0,
        'sampler' => 'euler',
        'scheduler' => 'normal',
    ],
    'cyberrealisticXL_v100' => [
        'clip_type' => 'sdxl',
        'steps' => 25,
        'cfg' => 7.0,
        'sampler' => 'euler',
        'scheduler' => 'normal',
    ],
    'v1-5-pruned' => [
        'clip_type' => 'stable_diffusion',
        'steps' => 20,
        'cfg' => 7.0,
        'sampler' => 'euler',
        'scheduler' => 'normal',
    ],
    'ltx-2.3-22b-dev-fp8' => [
        'weight_dtype' => 'fp8_e4m3fn',
        'clip_type' => 'ltxv',
        'steps' => 20,
        'cfg' => 3.0,
        'sampler' => 'euler',
        'scheduler' => 'normal',
    ],
]));

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'artifexc_db');
define('DB_USER', 'artifexc_user');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Upload paths
define('UPLOAD_IMAGE_PATH', __DIR__ . '/../uploads/images/');
define('UPLOAD_VIDEO_PATH', __DIR__ . '/../uploads/videos/');
define('UPLOAD_AUDIO_PATH', __DIR__ . '/../uploads/audio/');

// Admin credentials (change these!)
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', password_hash('EPz-DP&tqavO', PASSWORD_DEFAULT));

// Site URL (dynamically detected)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'artifexcanvas.com';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
// If script is in a subdirectory like /php/api/ or /php/admin/, go up to root
if (preg_match('#/php/(api|admin)/#', $scriptName)) {
    $rootPath = '';
} else {
    $rootPath = rtrim(dirname($scriptName), '/');
}
define('BASE_URL', $scheme . '://' . $host . $rootPath);

// System prompts path
define('IMAGE_SYSTEM_PROMPT_PATH', __DIR__ . '/../prompts/image-system-prompt.md');
define('VIDEO_SYSTEM_PROMPT_PATH', __DIR__ . '/../prompts/video-system-prompt.md');
define('AUDIO_SYSTEM_PROMPT_PATH', __DIR__ . '/../prompts/audio-system-prompt.md');

// Logs table name
define('LOGS_TABLE', 'generation_logs');

// Session config - MUST be before any output
if (session_status() === PHP_SESSION_NONE) {
    // Use project-specific session path to avoid temp directory issues
    $sessionPath = __DIR__ . '/sessions';
    if (!is_dir($sessionPath)) {
        @mkdir($sessionPath, 0777, true);
    }
    ini_set('session.save_path', $sessionPath);
    
    // Set GC lifetime BEFORE session start so it applies to the session handler
    ini_set('session.gc_maxlifetime', 86400 * 30);
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 1000);
    
    // Only accept initialized session IDs to prevent fixation
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_cookies', 1);
    ini_set('session.use_only_cookies', 1);
    
    session_set_cookie_params([
        'lifetime' => 86400 * 30, // 30 days
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
    
    // Regenerate session ID periodically to prevent fixation (but not on every request)
    if (!isset($_SESSION['_session_init_time'])) {
        $_SESSION['_session_init_time'] = time();
    } elseif (time() - $_SESSION['_session_init_time'] > 300) {
        // Regenerate every 5 minutes if session is active
        session_regenerate_id(true);
        $_SESSION['_session_init_time'] = time();
    }
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// CORS headers - only set if not yet sent
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

// Only set JSON content-type for API endpoints (not HTML pages)
$isApiRequest = isset($_SERVER['SCRIPT_NAME']) && (
    strpos($_SERVER['SCRIPT_NAME'], '/api/') !== false
);

if (!headers_sent() && $isApiRequest) {
    header('Content-Type: application/json; charset=utf-8');
}

// Database connection function
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

// Initialize database tables
function initDatabase() {
    $pdo = getDB();
    $table = LOGS_TABLE;
    
    // Users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(100) NOT NULL UNIQUE,
            `email` VARCHAR(255) DEFAULT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `plan` ENUM('free','monthly') DEFAULT 'free',
            `credits` DECIMAL(10,4) DEFAULT 0.0000,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `last_login` DATETIME DEFAULT NULL,
            `remember_token` VARCHAR(64) DEFAULT NULL,
            INDEX `username_idx` (`username`),
            INDEX `remember_token_idx` (`remember_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    // Add columns if missing (upgrade safety)
    try { $pdo->query("SELECT `plan` FROM `users` LIMIT 1"); } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `plan` ENUM('free','monthly') DEFAULT 'free' AFTER `password_hash`");
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `credits` DECIMAL(10,4) DEFAULT 0.0000 AFTER `plan`");
    }
    // Add cost column if missing
    try { $pdo->query("SELECT `cost` FROM `$table` LIMIT 1"); } catch (PDOException $e) {} // already exists
    
    // Check if user_id column exists, add if not
    try {
        $pdo->query("SELECT `user_id` FROM `$table` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `user_id` INT DEFAULT NULL AFTER `user_ip`, ADD INDEX `user_id_idx` (`user_id`)");
    }
    
    // Add style_ref column if missing (upgrade safety)
    try {
        $pdo->query("SELECT `style_ref` FROM `$table` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `style_ref` VARCHAR(255) DEFAULT NULL AFTER `user_id`");
    }
    
    // Add params JSON column if missing (upgrade safety)
    try {
        $pdo->query("SELECT `params` FROM `$table` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `params` JSON DEFAULT NULL AFTER `style_ref`");
    }
    
    // Add job_id column for async video jobs (upgrade safety)
    try {
        $pdo->query("SELECT `job_id` FROM `$table` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `job_id` VARCHAR(255) DEFAULT NULL AFTER `id`, ADD INDEX `job_id_idx` (`job_id`)");
    }
    
    // Add remember_token column for "Remember Me" (upgrade safety)
    try {
        $pdo->query("SELECT `remember_token` FROM `users` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `remember_token` VARCHAR(64) DEFAULT NULL AFTER `last_login`, ADD INDEX `remember_token_idx` (`remember_token`)");
    }
    
    // Add archived column (upgrade safety)
    try {
        $pdo->query("SELECT `archived` FROM `$table` LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `archived` TINYINT(1) DEFAULT 0 AFTER `cost`, ADD INDEX `archived_idx` (`archived`)");
    }
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `$table` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `type` ENUM('image', 'video', 'audio') NOT NULL,
            `model` VARCHAR(255) NOT NULL,
            `prompt` TEXT NOT NULL,
            `user_ip` VARCHAR(45) NOT NULL,
            `user_id` INT DEFAULT NULL,
            `style_ref` VARCHAR(255) DEFAULT NULL,
            `params` JSON DEFAULT NULL,
            `file_path` VARCHAR(500) DEFAULT NULL,
            `file_url` VARCHAR(1000) DEFAULT NULL,
            `status` ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
            `error_message` TEXT DEFAULT NULL,
            `cost` DECIMAL(10, 6) DEFAULT NULL,
            `archived` TINYINT(1) DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `completed_at` DATETIME DEFAULT NULL,
            INDEX `type_idx` (`type`),
            INDEX `status_idx` (`status`),
            INDEX `archived_idx` (`archived`),
            INDEX `created_at_idx` (`created_at`),
            INDEX `user_id_idx` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Add audio to type enum if upgrading
    try {
        $pdo->exec("ALTER TABLE `$table` MODIFY COLUMN `type` ENUM('image', 'video', 'audio') NOT NULL");
    } catch (PDOException $e) {}
    // Create style_references table (bilingual)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `style_references` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `ref_type` ENUM('painter', 'director', 'musician') NOT NULL,
            `name` VARCHAR(255) NOT NULL,
            `name_tr` VARCHAR(255) DEFAULT NULL,
            `era` VARCHAR(255) NOT NULL,
            `era_tr` VARCHAR(255) DEFAULT NULL,
            `category` VARCHAR(255) DEFAULT NULL,
            `category_tr` VARCHAR(255) DEFAULT NULL,
            `description` TEXT NOT NULL,
            `description_tr` TEXT DEFAULT NULL,
            `example_images` JSON DEFAULT NULL,
            `movies` JSON DEFAULT NULL,
            `known_songs` JSON DEFAULT NULL,
            `sort_order` INT DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `ref_type_idx` (`ref_type`),
            INDEX `sort_order_idx` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Add known_songs column if missing (upgrade safety)
    try { $pdo->query("SELECT `known_songs` FROM `style_references` LIMIT 1"); } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE `style_references` ADD COLUMN `known_songs` JSON DEFAULT NULL AFTER `movies`");
    }
    // Update ref_type enum to include musician
    try {
        $pdo->exec("ALTER TABLE `style_references` MODIFY COLUMN `ref_type` ENUM('painter', 'director', 'musician') NOT NULL");
    } catch (PDOException $e) {}
    
    // API keys table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `api_keys` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `key` VARCHAR(64) NOT NULL UNIQUE,
            `name` VARCHAR(100) DEFAULT 'Default',
            `active` TINYINT(1) DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `last_used` DATETIME DEFAULT NULL,
            INDEX `user_id_idx` (`user_id`),
            INDEX `key_idx` (`key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    // Subscriptions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `subscriptions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL UNIQUE,
            `plan` ENUM('free','monthly') DEFAULT 'free',
            `start_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `end_date` DATETIME DEFAULT NULL,
            `active` TINYINT(1) DEFAULT 1,
            INDEX `user_id_idx` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

// Log generation to database
function logGeneration($type, $model, $prompt, $user_ip, $status = 'pending', $filePath = null, $fileUrl = null, $errorMessage = null, $cost = null, $userId = null, $styleRef = null, $params = null) {
    $pdo = getDB();
    $table = LOGS_TABLE;
    $completedStatuses = ['completed', 'failed'];
    $completedAt = in_array($status, $completedStatuses) ? date('Y-m-d H:i:s') : null;
    
    // Detect provider from model ID
    $provider = 'openrouter';
    if (defined('COMFYUI_MODEL_PREFIX') && strpos($model, COMFYUI_MODEL_PREFIX) === 0) {
        $provider = 'comfyui';
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO `$table` (`type`, `model`, `prompt`, `user_ip`, `user_id`, `style_ref`, `params`, `status`, `file_path`, `file_url`, `error_message`, `cost`, `completed_at`)
        VALUES (:type, :model, :prompt, :user_ip, :user_id, :style_ref, :params, :status, :file_path, :file_url, :error_message, :cost, :completed_at)
    ");
    $stmt->execute([
        ':type' => $type,
        ':model' => $model,
        ':prompt' => $prompt,
        ':user_ip' => $user_ip,
        ':user_id' => $userId,
        ':style_ref' => $styleRef,
        ':params' => $params ? json_encode($params) : null,
        ':status' => $status,
        ':completed_at' => $completedAt,
        ':file_path' => $filePath,
        ':file_url' => $fileUrl,
        ':error_message' => $errorMessage,
        ':cost' => $cost,
    ]);
    return $pdo->lastInsertId();
}

// Update log status
function updateLogStatus($id, $status, $filePath = null, $fileUrl = null, $errorMessage = null, $cost = null) {
    $pdo = getDB();
    $table = LOGS_TABLE;
    $sql = "UPDATE `$table` SET `status` = :status";
    $params = [':id' => $id, ':status' => $status];
    
    if ($filePath !== null) {
        $sql .= ", `file_path` = :file_path";
        $params[':file_path'] = $filePath;
    }
    if ($fileUrl !== null) {
        $sql .= ", `file_url` = :file_url";
        $params[':file_url'] = $fileUrl;
    }
    if ($errorMessage !== null) {
        $sql .= ", `error_message` = :error_message";
        $params[':error_message'] = $errorMessage;
    }
    if ($cost !== null) {
        $sql .= ", `cost` = :cost";
        $params[':cost'] = $cost;
    }
    if (in_array($status, ['completed', 'failed'])) {
        $sql .= ", `completed_at` = NOW()";
    }
    $sql .= " WHERE `id` = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

// Read system prompt
function getSystemPrompt($type) {
    if ($type === 'image') {
        $path = IMAGE_SYSTEM_PROMPT_PATH;
    } elseif ($type === 'video') {
        $path = VIDEO_SYSTEM_PROMPT_PATH;
    } elseif ($type === 'audio') {
        $path = AUDIO_SYSTEM_PROMPT_PATH;
    } else {
        return '';
    }
    if (file_exists($path)) {
        return file_get_contents($path);
    }
    return '';
}

// Save base64 file
function saveBase64File($base64Data, $type) {
    // Extract mime type and data
    if (preg_match('/^data:(image\/(\w+));base64,/', $base64Data, $matches)) {
        $extension = $matches[2];
        $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
        $dir = UPLOAD_IMAGE_PATH;
    } elseif (preg_match('/^data:video\/(\w+);base64,/', $base64Data, $matches)) {
        $extension = $matches[1];
        $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
        $dir = UPLOAD_VIDEO_PATH;
    } elseif (preg_match('/^data:audio\/(\w+);base64,/', $base64Data, $matches)) {
        $extension = $matches[1];
        $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
        $dir = UPLOAD_AUDIO_PATH;
    } else {
        if ($type === 'image') { $dir = UPLOAD_IMAGE_PATH; $extension = 'png'; }
        elseif ($type === 'video') { $dir = UPLOAD_VIDEO_PATH; $extension = 'mp4'; }
        else { $dir = UPLOAD_AUDIO_PATH; $extension = 'wav'; }
    }
    
    $filename = uniqid('gen_') . '_' . time() . '.' . $extension;
    $filePath = $dir . $filename;
    
    $data = base64_decode($base64Data);
    if ($data === false) {
        return false;
    }
    
    file_put_contents($filePath, $data);
    
    $relativePath = ($type === 'image' ? 'uploads/images/' : ($type === 'video' ? 'uploads/videos/' : 'uploads/audio/')) . $filename;
    $fileUrl = BASE_URL . '/' . $relativePath;
    
    return [
        'path' => $relativePath,
        'url' => $fileUrl,
    ];
}

// Download a file from a URL and save it locally
function downloadAndSaveFile($url, $type) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
    ]);
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($httpCode !== 200 || $data === false) {
        return false;
    }

    // Determine extension from content-type or URL
    if ($type === 'image') {
        $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $extension = $extMap[$contentType] ?? 'png';
        $dir = UPLOAD_IMAGE_PATH;
    } elseif ($type === 'video') {
        $extension = 'mp4';
        $dir = UPLOAD_VIDEO_PATH;
    } else {
        $extension = 'wav';
        $dir = UPLOAD_AUDIO_PATH;
    }

    $filename = uniqid('gen_') . '_' . time() . '.' . $extension;
    $filePath = $dir . $filename;
    file_put_contents($filePath, $data);

    $relativePath = ($type === 'image' ? 'uploads/images/' : ($type === 'video' ? 'uploads/videos/' : 'uploads/audio/')) . $filename;
    $fileUrl = BASE_URL . '/' . $relativePath;

    return [
        'path' => $relativePath,
        'url' => $fileUrl,
    ];
}

// Extract image URL from OpenRouter response content (for server tools image generation)
function extractImageUrlFromContent($content) {
    if (empty($content)) return null;
    // Try markdown image syntax: ![alt](url)
    if (preg_match('/!\[.*?\]\((https?:\/\/[^\s)]+)\)/', $content, $m)) {
        return $m[1];
    }
    // Try plain URL that looks like an image (png, jpg, jpeg, webp, gif)
    if (preg_match('/(https?:\/\/[^\s]+\.(?:png|jpg|jpeg|webp|gif))(?:\?[^\s]*)?/i', $content, $m)) {
        return $m[1];
    }
    // Try OpenRouter image URL pattern: https://...openrouter...image...
    if (preg_match('/(https?:\/\/[^\s]*(?:openrouter|image|img|upload|storage|generation)[^\s]*)/i', $content, $m)) {
        return $m[1];
    }
    // Fallback: any http(s) URL in the content
    if (preg_match('/(https?:\/\/[^\s]+)/', $content, $m)) {
        return $m[1];
    }
    return null;
}

// Get user IP
function getUserIP() {
    $ip = '';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    if (strpos($ip, ',') !== false) {
        $ip = trim(explode(',', $ip)[0]);
    }
    return $ip;
}

// Check free user generation limit (2 image generations per lifetime, no video)
function checkFreeLimit($pdo, $userId, $type = 'image') {
    $stmt = $pdo->prepare("SELECT plan FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
    if (!$user) return true;

    if ($user['plan'] !== 'free') return true; // paid users have no limit

    // Free users cannot generate video or audio
    if ($type === 'video' || $type === 'audio') return false;

    // Free users limited to 2 image generations
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM " . LOGS_TABLE . " WHERE user_id = :uid AND type = 'image' AND status IN ('completed','pending')");
    $stmt->execute([':uid' => $userId]);
    $count = $stmt->fetch()['cnt'];

    return $count < 2;
}

// Deduct $5 credit or return false
function deductCreditOrUpgrade($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT plan, credits FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
    if (!$user) return false;

    if ($user['plan'] === 'monthly' && $user['credits'] >= 0.01) {
        // Deduct estimated cost (will be updated after generation completes)
        $pdo->prepare("UPDATE users SET credits = GREATEST(credits - 0.05, 0) WHERE id = :id")->execute([':id' => $userId]);
        return true;
    }
    return false; // not enough credits or not subscribed
}

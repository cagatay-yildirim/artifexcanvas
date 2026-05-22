<?php
require_once __DIR__ . '/../config.php';

$action = $_GET['action'] ?? '';

try {
    $pdo = getDB();
    initDatabase();

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        exit;
    }

    $userId = $_SESSION['user_id'];

    switch ($action) {
        case 'list':
            listKeys($pdo, $userId);
            break;
        case 'create':
            createKey($pdo, $userId);
            break;
        case 'revoke':
            revokeKey($pdo, $userId);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function listKeys($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT id, `key`, name, active, created_at, last_used FROM api_keys WHERE user_id = :uid ORDER BY created_at DESC");
    $stmt->execute([':uid' => $userId]);
    $keys = $stmt->fetchAll();
    // Mask keys for display
    foreach ($keys as &$k) {
        $k['key_masked'] = substr($k['key'], 0, 8) . '...' . substr($k['key'], -4);
    }
    echo json_encode(['data' => $keys]);
}

function createKey($pdo, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? 'Default');
    $key = bin2hex(random_bytes(32)); // 64-char hex key

    $stmt = $pdo->prepare("INSERT INTO api_keys (user_id, `key`, name) VALUES (:uid, :key, :name)");
    $stmt->execute([':uid' => $userId, ':key' => $key, ':name' => $name]);

    echo json_encode(['success' => true, 'key' => $key, 'key_masked' => substr($key, 0, 8) . '...' . substr($key, -4)]);
}

function revokeKey($pdo, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'Key ID required']);
        return;
    }
    $stmt = $pdo->prepare("UPDATE api_keys SET active = 0 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $userId]);
    echo json_encode(['success' => true]);
}
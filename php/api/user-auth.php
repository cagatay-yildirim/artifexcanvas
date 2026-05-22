<?php
require_once __DIR__ . '/../config.php';

$action = $_GET['action'] ?? '';

try {
    $pdo = getDB();
    initDatabase();

    switch ($action) {
        case 'register':
            register($pdo);
            break;
        case 'login':
            login($pdo);
            break;
        case 'logout':
            logout();
            break;
        case 'check':
            checkSession();
            break;
        case 'history':
            getHistory($pdo);
            break;
        case 'delete_history':
            deleteHistory($pdo);
            break;
        case 'archive_history':
            archiveHistory($pdo);
            break;
        case 'unarchive_history':
            unarchiveHistory($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function register($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $email = trim($input['email'] ?? '');

    if (strlen($username) < 3 || strlen($password) < 4) {
        http_response_code(400);
        echo json_encode(['error' => 'Username must be at least 3 chars, password at least 4 chars']);
        return;
    }

    // Check existing
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u");
    $stmt->execute([':u' => $username]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Username already exists']);
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, plan) VALUES (:u, :e, :h, 'free')");
    $stmt->execute([':u' => $username, ':e' => $email ?: null, ':h' => $hash]);
    $userId = $pdo->lastInsertId();

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    // Regenerate session ID after login to prevent fixation attacks
    session_regenerate_id(true);
    session_write_close();

    echo json_encode(['success' => true, 'user' => ['id' => $userId, 'username' => $username, 'plan' => 'free']]);
}

function login($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // --- Remember token auto-login ---
    $rememberToken = trim($input['remember_token'] ?? '');
    if ($rememberToken !== '') {
        $hash = hash('sha256', $rememberToken);
        $stmt = $pdo->prepare("SELECT id, username, plan FROM users WHERE remember_token = :token LIMIT 1");
        $stmt->execute([':token' => $hash]);
        $user = $stmt->fetch();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid remember token']);
            return;
        }
        // Rotate token: generate a new one, invalidate old
        $newRaw = bin2hex(random_bytes(32));
        $newHash = hash('sha256', $newRaw);
        $stmt = $pdo->prepare("UPDATE users SET remember_token = :token, last_login = NOW() WHERE id = :id");
        $stmt->execute([':token' => $newHash, ':id' => $user['id']]);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        session_regenerate_id(true);
        session_write_close();
        
        echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'plan' => $user['plan']], 'remember_token' => $newRaw]);
        return;
    }
    
    // --- Normal username/password login ---
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if ($username === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Username and password are required']);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT id, username, password_hash, plan FROM users WHERE username = :u");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid username or password']);
        return;
    }
    
    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id")->execute([':id' => $user['id']]);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    session_regenerate_id(true);
    
    // Remember Me: generate token if requested
    $response = ['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'plan' => $user['plan']]];
    if (!empty($input['remember_me'])) {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $pdo->prepare("UPDATE users SET remember_token = :token WHERE id = :id")->execute([':token' => $tokenHash, ':id' => $user['id']]);
        $response['remember_token'] = $rawToken;
    }
    
    session_write_close();
    echo json_encode($response);
}

function logout() {
    // Clear remember token if user is logged in
    if (isset($_SESSION['user_id'])) {
        $pdo = getDB();
        $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = :id")->execute([':id' => $_SESSION['user_id']]);
    }
    session_destroy();
    echo json_encode(['success' => true]);
}

function checkSession() {
    if (isset($_SESSION['user_id'])) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, username, plan FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        echo json_encode(['logged_in' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'plan' => $user['plan']]]);
    } else {
        echo json_encode(['logged_in' => false]);
    }
}

function getHistory($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        return;
    }
    $userId = $_SESSION['user_id'];
    $type = $_GET['type'] ?? '';
    $search = trim($_GET['search'] ?? '');
    $showArchived = $_GET['show_archived'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(5, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $where = "WHERE user_id = :uid";
    if (!$showArchived) {
        $where .= " AND archived = 0";
    }
    $params = [':uid' => $userId];
    if ($type === 'image' || $type === 'video' || $type === 'audio') {
        $where .= " AND type = :type";
        $params[':type'] = $type;
    }
    if ($search !== '') {
        $where .= " AND prompt LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM " . LOGS_TABLE . " $where");
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT * FROM " . LOGS_TABLE . " $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    // Decode params JSON and add provider
    foreach ($logs as &$log) {
        $log['params'] = $log['params'] ? json_decode($log['params'], true) : null;
        $log['provider'] = (defined('COMFYUI_MODEL_PREFIX') && strpos($log['model'], COMFYUI_MODEL_PREFIX) === 0) ? 'comfyui' : 'openrouter';
    }

    echo json_encode([
        'logs' => $logs,
        'total' => (int)$total,
        'page' => $page,
        'pages' => ceil($total / $limit),
    ]);
}

function deleteHistory($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $logId = intval($input['id'] ?? 0);
    
    if (!$logId) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid log ID']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    
    // Only allow deleting own logs
    $stmt = $pdo->prepare("SELECT id, file_path FROM " . LOGS_TABLE . " WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    $log = $stmt->fetch();
    
    if (!$log) {
        http_response_code(404);
        echo json_encode(['error' => 'Log not found']);
        return;
    }
    
    // Delete the physical file if it exists
    if ($log['file_path'] && file_exists($log['file_path'])) {
        @unlink($log['file_path']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM " . LOGS_TABLE . " WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    
    echo json_encode(['success' => true]);
}

function archiveHistory($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $logId = intval($input['id'] ?? 0);
    
    if (!$logId) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid log ID']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("SELECT id FROM " . LOGS_TABLE . " WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Log not found']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE " . LOGS_TABLE . " SET archived = 1 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    
    echo json_encode(['success' => true]);
}

function unarchiveHistory($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Not logged in']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $logId = intval($input['id'] ?? 0);
    
    if (!$logId) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid log ID']);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("SELECT id FROM " . LOGS_TABLE . " WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Log not found']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE " . LOGS_TABLE . " SET archived = 0 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $logId, ':uid' => $userId]);
    
    echo json_encode(['success' => true]);
}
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
        case 'status':
            getStatus($pdo, $userId);
            break;
        case 'subscribe':
            subscribe($pdo, $userId);
            break;
        case 'cancel':
            cancelPlan($pdo, $userId);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getStatus($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT plan, credits FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    // Count free usage (only image generations count toward limit)
    $stmt2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM " . LOGS_TABLE . " WHERE user_id = :uid AND type = 'image' AND status IN ('completed','pending')");
    $stmt2->execute([':uid' => $userId]);
    $usageCount = $stmt2->fetch()['cnt'];

    $canGenerate = true;
    $limitReason = null;

    if ($user['plan'] === 'free') {
        if ($usageCount >= 2) {
            $canGenerate = false;
            $limitReason = 'free_limit';
        }
    } elseif ($user['plan'] === 'monthly') {
        if (($user['credits'] ?? 0) < 0.01) {
            $canGenerate = false;
            $limitReason = 'no_credits';
        }
    }

    echo json_encode([
        'plan' => $user['plan'] ?? 'free',
        'credits' => $user['credits'] ?? 0,
        'usage_count' => (int)$usageCount,
        'free_limit' => 2,
        'can_generate' => $canGenerate,
        'limit_reason' => $limitReason,
    ]);
}

function subscribe($pdo, $userId) {
    http_response_code(403);
    echo json_encode(['error' => 'Subscription is currently unavailable.']);
}

function cancelPlan($pdo, $userId) {
    $pdo->prepare("UPDATE subscriptions SET active=0 WHERE user_id=:uid")->execute([':uid' => $userId]);
    $pdo->prepare("UPDATE users SET plan='free', credits=0 WHERE id=:id")->execute([':id' => $userId]);
    echo json_encode(['success' => true]);
}
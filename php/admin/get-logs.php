<?php
require_once __DIR__ . '/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

initDatabase();
$pdo = getDB();
$table = LOGS_TABLE;

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = min(100, max(10, intval($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

// Filters
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$where = [];
$params = [];

if (!empty($typeFilter) && in_array($typeFilter, ['image', 'video', 'audio'])) {
    $where[] = "`type` = :type";
    $params[':type'] = $typeFilter;
}
if (!empty($statusFilter) && in_array($statusFilter, ['pending', 'completed', 'failed'])) {
    $where[] = "`status` = :status";
    $params[':status'] = $statusFilter;
}
if (!empty($search)) {
    $where[] = "(`prompt` LIKE :search OR `model` LIKE :search2 OR `user_ip` LIKE :search3)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM `$table` $whereClause");
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];

// Get logs with username
$stmt = $pdo->prepare("
    SELECT l.*, u.username 
    FROM `$table` l
    LEFT JOIN `users` u ON l.user_id = u.id
    $whereClause 
    ORDER BY l.`created_at` DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Decode params JSON
foreach ($logs as &$log) {
    $log['params'] = $log['params'] ? json_decode($log['params'], true) : null;
}

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN `type` = 'image' THEN 1 ELSE 0 END) as total_images,
        SUM(CASE WHEN `type` = 'video' THEN 1 ELSE 0 END) as total_videos,
        SUM(CASE WHEN `type` = 'audio' THEN 1 ELSE 0 END) as total_audio,
        SUM(CASE WHEN `status` = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN `status` = 'failed' THEN 1 ELSE 0 END) as failed,
        SUM(CASE WHEN `status` = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(`cost`) as total_cost
    FROM `$table`
");
$stats = $statsStmt->fetch();

echo json_encode([
    'logs' => $logs,
    'total' => (int)$total,
    'page' => $page,
    'limit' => $limit,
    'pages' => ceil($total / $limit),
    'stats' => $stats,
]);

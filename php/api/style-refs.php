<?php
require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

try {
    $pdo = getDB();

    switch ($action) {
        case 'list':
            listRefs($pdo);
            break;
        case 'get':
            getRef($pdo);
            break;
        case 'create':
            createRef($pdo);
            break;
        case 'update':
            updateRef($pdo);
            break;
        case 'delete':
            deleteRef($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function listRefs($pdo) {
    $type = $_GET['type'] ?? '';
    $sql = "SELECT * FROM style_references";
    $params = [];
    if ($type === 'painter' || $type === 'director' || $type === 'musician') {
        $sql .= " WHERE ref_type = :type";
        $params[':type'] = $type;
    }
    $sql .= " ORDER BY sort_order ASC, name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $refs = $stmt->fetchAll();

    // Decode JSON fields
    foreach ($refs as &$ref) {
        $ref['example_images'] = json_decode($ref['example_images'] ?? '[]', true);
        $ref['movies'] = json_decode($ref['movies'] ?? '[]', true);
        $ref['known_songs'] = json_decode($ref['known_songs'] ?? '[]', true);
    }

    echo json_encode(['data' => $refs]);
}

function getRef($pdo) {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM style_references WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $ref = $stmt->fetch();
    if (!$ref) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        return;
    }
    $ref['example_images'] = json_decode($ref['example_images'] ?? '[]', true);
    $ref['movies'] = json_decode($ref['movies'] ?? '[]', true);
    $ref['known_songs'] = json_decode($ref['known_songs'] ?? '[]', true);
    echo json_encode($ref);
}

function createRef($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $required = ['ref_type', 'name', 'era', 'description'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "$field is required"]);
            return;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO style_references (ref_type, name, name_tr, era, era_tr, category, category_tr, description, description_tr, example_images, movies, known_songs, sort_order)
        VALUES (:ref_type, :name, :name_tr, :era, :era_tr, :category, :category_tr, :description, :description_tr, :example_images, :movies, :known_songs, :sort_order)
    ");
    $stmt->execute([
        ':ref_type' => $input['ref_type'],
        ':name' => $input['name'],
        ':name_tr' => $input['name_tr'] ?? $input['name'],
        ':era' => $input['era'],
        ':era_tr' => $input['era_tr'] ?? $input['era'],
        ':category' => $input['category'] ?? null,
        ':category_tr' => $input['category_tr'] ?? $input['category'] ?? null,
        ':description' => $input['description'],
        ':description_tr' => $input['description_tr'] ?? $input['description'],
        ':example_images' => json_encode($input['example_images'] ?? []),
        ':movies' => json_encode($input['movies'] ?? []),
        ':known_songs' => json_encode($input['known_songs'] ?? []),
        ':sort_order' => intval($input['sort_order'] ?? 0),
    ]);

    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
}

function updateRef($pdo) {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        return;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $fields = [];
    $params = [':id' => $id];

    foreach (['ref_type', 'name', 'name_tr', 'era', 'era_tr', 'category', 'category_tr', 'description', 'description_tr', 'sort_order'] as $f) {
        if (isset($input[$f])) {
            $fields[] = "`$f` = :$f";
            $params[":$f"] = $input[$f];
        }
    }
    if (isset($input['example_images'])) {
        $fields[] = "`example_images` = :example_images";
        $params[':example_images'] = json_encode($input['example_images']);
    }
    if (isset($input['movies'])) {
        $fields[] = "`movies` = :movies";
        $params[':movies'] = json_encode($input['movies']);
    }
    if (isset($input['known_songs'])) {
        $fields[] = "`known_songs` = :known_songs";
        $params[':known_songs'] = json_encode($input['known_songs']);
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'No fields to update']);
        return;
    }

    $sql = "UPDATE style_references SET " . implode(', ', $fields) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true]);
}

function deleteRef($pdo) {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        return;
    }
    $stmt = $pdo->prepare("DELETE FROM style_references WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['success' => true]);
}
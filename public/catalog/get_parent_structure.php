<?php
require_once '../auth.php';
require_once '../config/database.php';

$childId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;

if (!$childId) {
    http_response_code(400);
    echo json_encode(['error' => 'Не указан ID подразделения']);
    exit;
}

try {
    // Сначала получаем ID родительского подразделения
    $stmt = $pdo->prepare("SELECT parent_id FROM structure WHERE id = ?");
    $stmt->execute([$childId]);
    $parentResult = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$parentResult || !$parentResult['parent_id']) {
        // Если нет родителя, возвращаем пустую структуру
        echo json_encode([]);
        exit;
    }

    $parentId = (int)$parentResult['parent_id'];

    // Получаем полную структуру родительского подразделения
    $tree = getDepartmentTree($pdo, $parentId);

    // Возвращаем JSON с данными структуры
    header('Content-Type: application/json');
    echo json_encode($tree, JSON_HEX_QUOT | JSON_HEX_TAG);
} catch (PDOException $e) {
    error_log('Ошибка получения родительской структуры: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка сервера при получении структуры']);
}
?>

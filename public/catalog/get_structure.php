<?php
require_once '../config/database.php';

$departmentId = isset($_GET['department_id']) ? intval($_GET['department_id']) : 1;

try {
    // Получаем структуру подразделения (рекурсивно)
    function getStructureTree($pdo, $parentId) {
        $stmt = $pdo->prepare("
            SELECT s.id, s.name, s.shortname, s.parent_id
            FROM structure s
            WHERE s.parent_id = ? AND s.visibility = 1
            ORDER BY s.name
        ");
        $stmt->execute([$parentId]);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $tree = [];
        foreach ($children as $child) {
            $childTree = getStructureTree($pdo, $child['id']);
            if (!empty($childTree)) {
                $child['children'] = $childTree;
            }
            $tree[] = $child;
        }
        return $tree;
    }

    $structure = getStructureTree($pdo, $departmentId);

    header('Content-Type: application/json');
    echo json_encode($structure, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка загрузки структуры: ' . $e->getMessage()]);
}
?>

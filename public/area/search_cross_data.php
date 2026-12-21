<?php
require_once '../auth.php';
if (!is_logged_in()) {
    http_response_code(401);
    exit;
}

require_once '../config/database.php';

$searchTerm = $_GET['q'] ?? '';
$areaId = $_GET['area_id'] ?? 0;

if (empty($searchTerm) || !$areaId) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            k.id,
            k.data AS cross_data,
            n.ncatalog_number AS phone_number,
            n.ncatalog_name AS abonent_name,
            n.ncatalog_cabinet AS cabinet,
            r.raspred_name AS raspred,
            t.type_name AS type,
            k.comment AS comment,
            a.area_name AS area_name
        FROM krossdata k
        LEFT JOIN ncatalog n ON k.ncatalog_id = n.id
        LEFT JOIN raspred r ON k.raspred_id = r.id
        LEFT JOIN type t ON k.type_id = t.id
        LEFT JOIN area a ON k.area_id = a.id
        WHERE k.area_id = ?
        AND k.data LIKE ?
        LIMIT 10
    ");
    $stmt->execute([
        $areaId,
        '%' . $searchTerm . '%'
    ]);

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($results);
} catch (Exception $e) {
    error_log("Ошибка SQL: " . $e->getMessage());
    header('Content-Type: application/json', true, 500);
    echo json_encode(['error' => 'Ошибка сервера']);
}
?>

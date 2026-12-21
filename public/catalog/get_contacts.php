<?php
require_once '../config/database.php';

// Получаем ID подразделения из GET‑параметра
$structureId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

if ($structureId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID подразделения']);
    exit;
}

try {
    // Запрос к БД для получения контактов подразделения из таблицы ncatalog
    $stmt = $pdo->prepare('
        SELECT
            nc.id,
            nc.ncatalog_number AS phone,
            nc.ncatalog_name AS name,
            nc.ncatalog_cabinet AS room_number
        FROM ncatalog nc
        WHERE nc.structure_id = ?
          AND nc.visibility = 1
        ORDER BY nc.authority DESC, nc.ncatalog_name
    ');
    $stmt->execute([$structureId]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Возвращаем данные в формате JSON
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($contacts);
} catch (PDOException $e) {
    error_log('Ошибка в get_contacts.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
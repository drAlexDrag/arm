<?php
require_once '../auth.php';
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

function findRootDepartment($pdo, $departmentId) {
    $currentId = $departmentId;

    while (true) {
        $stmt = $pdo->prepare("SELECT id, parent_id FROM structure WHERE id = ?");
        $stmt->execute([$currentId]);
        $department = $stmt->fetch();

        if (!$department) {
            break;
        }

        if ($department['parent_id'] == 1 || $department['parent_id'] === null) {
            return $department['id']; // Нашли корневое подразделение
        }

        $currentId = $department['parent_id']; // Поднимаемся выше
    }
    return $departmentId; // Если не нашли parent_id = 1, возвращаем исходный ID
}

$response = [
    'success' => false,
    'message' => '',
    'department_id' => null,
    'root_department_id' => null,
    'department_name' => null,
    'debug' => []
];

if (!isset($_GET['phone']) || empty(trim($_GET['phone']))) {
    $response['message'] = 'Номер телефона не указан';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$phone = trim($_GET['phone']);
$response['debug']['received_phone'] = $phone;

try {
    // Нормализуем номер: убираем всё, кроме цифр
    $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);

    // Приводим к единому формату: если начинается с 7, заменяем на 8
    if (substr($normalizedPhone, 0, 1) == '7') {
        $normalizedPhone = '8' . substr($normalizedPhone, 1);
    }
    $response['debug']['normalized_phone'] = $normalizedPhone;

    // Точный поиск: ищем совпадение нормализованного номера в БД
    $stmt = $pdo->prepare("
        SELECT
            s.id AS department_id,
            s.name AS department_name,
            n.ncatalog_number,
            n.ncatalog_name AS contact_name,
            n.ncatalog_cabinet AS room_number
        FROM ncatalog n
        JOIN structure s ON n.structure_id = s.id
        WHERE n.visibility = 1
        AND (
            n.ncatalog_number = ?
            OR REPLACE(REPLACE(REPLACE(n.ncatalog_number, ' ', ''), '-', ''), '(', '') = ?
        )
        ORDER BY n.authority DESC
        LIMIT 1
    ");

    $searchValues = [
        $normalizedPhone, // точное совпадение нормализованного номера
        $normalizedPhone  // совпадение после удаления разделителей из номера в БД
    ];
    $stmt->execute($searchValues);
    $result = $stmt->fetch();

    if ($result) {
        // Находим корневое подразделение
        $currentId = $result['department_id'];
        $rootId = findRootDepartment($pdo, $currentId);

        $response['success'] = true;
        $response['department_id'] = $currentId;
        $response['root_department_id'] = $rootId;
        $response['department_name'] = $result['department_name'];
        $response['found_phone'] = $result['ncatalog_number'];
        $response['contact_name'] = $result['contact_name'];
        $response['room_number'] = $result['room_number'];
        $response['message'] = 'Абонент найден';
    } else {
        $response['message'] = 'Абонент с номером "' . $phone . '" не найден';
    }
} catch (PDOException $e) {
    $response['error'] = 'Ошибка базы данных: ' . $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>

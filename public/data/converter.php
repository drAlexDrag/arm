<?php
// Настройка отображения ошибок (только для разработки)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Подключение к БД (предполагается, что $pdo уже инициализирован)
// Если нет, раскомментируйте и настройте:
/*
try {
    $pdo = new PDO('mysql:host=localhost;dbname=your_database', 'username', 'password');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}
*/
// require_once '../config/database.php'; // Подключение к БД
// Получаем ID департамента из GET‑параметра или используем 1 по умолчанию
$department = isset($_GET['department']) ? (int)$_GET['department'] : 1;

// Проверяем существование корневого подразделения (без учёта visibility)
$stmt = $pdo->prepare("SELECT name FROM structure WHERE id = ?");
$stmt->execute([$department]);
$departmentName = $stmt->fetchColumn();

if ($departmentName === false) {
    http_response_code(404);
    die(json_encode(["error" => "Департамент с ID $department не найден."]));
}

// Рекурсивный запрос для получения всего дерева (для MySQL 8.0+)
$sql = "
WITH RECURSIVE department_tree AS (
    -- Базовый случай: корневое подразделение
    SELECT id, name, parent_id, collapsed, shortname
    FROM structure
    WHERE id = ?

    UNION ALL

    -- Рекурсивный случай: дочерние подразделения
    SELECT s.id, s.name, s.parent_id, s.collapsed, s.shortname
    FROM structure s
    INNER JOIN department_tree dt ON s.parent_id = dt.id
)
SELECT * FROM department_tree ORDER BY parent_id, name";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$department]);
    $treeData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(["error" => "Ошибка выполнения запроса: " . $e->getMessage()]));
}

/**
 * Построение иерархического дерева подразделений
 * @param array $data Все подразделения
 * @param int $rootId ID корневого подразделения
 * @return array Иерархическое дерево
 */
function buildDepartmentTree(array $data, int $rootId): array
{
    // Создаём индекс по ID для быстрого доступа
    $index = [];
    foreach ($data as $item) {
        $index[$item['id']] = [
            'id' => $item['id'],
            'name' => $item['name'],
            'parent_id' => $item['parent_id'],
            'shortname' => $item['shortname'],
            'collapsed' => (bool)$item['collapsed'],
            'children' => []
        ];
    }

    // Формируем иерархию
    $tree = [];

    foreach ($data as $item) {
        if ($item['id'] == $rootId) {
            // Корневой узел
            $tree[] = &$index[$item['id']];
        } elseif (isset($index[$item['parent_id']])) {
            // Дочерний узел
            $index[$item['parent_id']]['children'][] = &$index[$item['id']];
        }
    }

    return $tree;
}

/**
 * Модифицирует флаг collapsed в дереве подразделений
 * @param array &$tree Иерархическое дерево (передаётся по ссылке)
 * @param int $departmentId ID департамента
 * @return void
 */
function modifyCollapsedForTree(array &$tree, int $departmentId): void
{
    // Если департамент не 1, применяем правило для parent_id = 1
    if ($departmentId !== 1) {
        foreach ($tree as &$node) {
            modifyCollapsedRecursive($node, $departmentId);
        }
        unset($node); // Освобождаем ссылку
    }
    // Для департамента 1 ничего не делаем — оставляем как есть
}

/**
 * Рекурсивно обрабатывает узел и его потомков
 * @param array &$node Узел дерева (передаётся по ссылке)
 * @param int $departmentId ID департамента
 * @return void
 */
function modifyCollapsedRecursive(array &$node, int $departmentId): void
{
    // Если у узла parent_id == 1, сбрасываем collapsed в 0
    if (isset($node['parent_id']) && $node['parent_id'] == 1) {
        $node['collapsed'] = false; // или 0, если в БД хранится как INT
    }

    // Рекурсивно обрабатываем детей
    if (!empty($node['children']) && is_array($node['children'])) {
        foreach ($node['children'] as &$child) {
            modifyCollapsedRecursive($child, $departmentId);
        }
        unset($child); // Освобождаем ссылку
    }
}

// Строим иерархическое дерево
$outputTree = buildDepartmentTree($treeData, $department);

// Модифицируем collapsed согласно правилам:
// - для департамента 1: оставляем как есть
// - для остальных: parent_id=1 → collapsed=0
modifyCollapsedForTree($outputTree, $department);

// Подготавливаем пути к файлам
$datasetFile = "../data/" . $department . ".js";
$datasetJson = "../data/" . $department . ".json";

// Создаём директорию, если её нет
$directory = dirname($datasetFile);
if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}

try {
    // Извлекаем первый элемент из массива, если он есть
    $singleObject = !empty($outputTree) ? $outputTree[0] : (object)[];

    // JSON для JS‑файла: теперь это объект, а не массив с объектом
    $stringDataJs = "var convertdata = " . json_encode($singleObject, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";";
    file_put_contents($datasetFile, $stringDataJs);

    // Чистый JSON: записываем объект, а не массив
    $stringDataJson = json_encode($singleObject, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($datasetJson, $stringDataJson);
} catch (Exception $e) {
    http_response_code(500);
    die(json_encode(["error" => "Ошибка записи файлов: " . $e->getMessage()]));
}

// Устанавливаем заголовок и выводим JSON‑результат
// header('Content-Type: application/json; charset=utf-8');
// echo $stringDataJson;
?>

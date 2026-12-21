<?php
require_once '../auth.php';
require_once '../config/database.php';

if (!is_logged_in()) {
    header('Location: ../login.php');
    exit;
}

$original_kross_id = $_POST['original_kross_id'] ?? null;
$cross_data = $_POST['cross_data'] ?? null;
$krossdata_id = $_POST['krossdata_id'] ?? null;
$raspred_id = $_POST['raspred_id'] ?? null;
$action = $_POST['action'] ?? null;
print_r ($original_kross_id);
echo $cross_data;
echo $krossdata_id;
echo $raspred_id;
echo $action;
// Проверяем существование кросс‑данных на текущей площадке
// $check_stmt = $pdo->prepare("
//     SELECT id, raspred_id
//     FROM krossdata
//     WHERE data = ? AND area_id = (
//         SELECT area_id FROM krossdata WHERE id = ?
//     )
// ");
// $check_stmt->execute([$cross_data, $original_kross_id]);
// $existing_record = $check_stmt->fetch(PDO::FETCH_ASSOC);

// $target_krossdata_id = null;

// if ($existing_record) {
//     // Кросс‑данные найдены — используем их ID и распределение
//     $target_krossdata_id = $existing_record['id'];
//     if (!$raspred_id) {
//         $raspred_id = $existing_record['raspred_id'];
//     }
// } else {
//     // Кросс‑данных нет — создаём новую запись с распределением исходной записи
//     $create_stmt = $pdo->prepare("
//         INSERT INTO krossdata (data, area_id, raspred_id, created_at)
//         VALUES (?, ?, ?, NOW())
//     ");
//     $area_stmt = $pdo->prepare("SELECT area_id FROM krossdata WHERE id = ?");
//     $area_stmt->execute([$original_kross_id]);
//     $area_id = $area_stmt->fetchColumn();

//     $create_stmt->execute([$cross_data, $area_id, $raspred_id]);
//     $target_krossdata_id = $pdo->lastInsertId();
// }

// Дальнейшая логика обработки действия (перекроссирование/копирование)
// ...
?>

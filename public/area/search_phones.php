<?php
header('Content-Type: application/json; charset=utf-8');

// Подключение к БД
require_once '../config/database.php';

// Получаем поисковый запрос
$searchTerm = $_GET['q'] ?? '';

if (empty($searchTerm)) {
    echo json_encode([]);
    exit;
}

// Поиск телефонов по шаблону LIKE '%searchTerm%'
$stmt = $pdo->prepare("
    SELECT id, ncatalog_number AS number, ncatalog_name AS name
    FROM ncatalog
    WHERE ncatalog_number LIKE ?
    LIMIT 10
");
$stmt->execute(['%' . $searchTerm . '%']);
$phones = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($phones);
?>

<?php
header('Content-Type: application/json');

// Конфигурация БД (лучше вынести в отдельный файл)
$config = [
    'host' => 'mariadb-10.4',
    'dbname' => 'graph_db',
    'username' => 'dron',
    'password' => 'port2100',
];

try {
    $pdo = new PDO(
        "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка подключения к БД: ' . $e->getMessage()]);
    exit;
}

try {
    // Получение узлов
    $nodesStmt = $pdo->query("SELECT * FROM nodes");
    $nodes = $nodesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Получение связей
    $edgesStmt = $pdo->query("SELECT * FROM edges");
    $edges = $edgesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Формирование структуры для G6
    $graphData = [
        'nodes' => array_map(function ($node) {
            return [
                'id' => htmlspecialchars($node['id']),
                'label' => htmlspecialchars($node['label']),
                'type' => htmlspecialchars($node['type']),
            ];
        }, $nodes),
        'edges' => array_map(function ($edge) {
            return [
                'id' => htmlspecialchars($edge['id']),
                'source' => htmlspecialchars($edge['source']),
                'target' => htmlspecialchars($edge['target']),
                'label' => htmlspecialchars($edge['label']),
            ];
        }, $edges),
    ];

    echo json_encode($graphData, JSON_HEX_QUOT | JSON_HEX_TAG);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка запроса к БД: ' . $e->getMessage()]);
}
?>

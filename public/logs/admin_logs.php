<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

// Только для администраторов
// if (!is_logged_in() || !is_admin()) {
//     header('Location: login.php');
//     exit;
// }
function highlight_changes($old_data, $new_data) {
    if (!$old_data || !$new_data) {
        return ['old' => $old_data ?? 'Нет данных', 'new' => $new_data ?? 'Нет данных'];
    }

    $old_array = json_decode($old_data, true);
    $new_array = json_decode($new_data, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['old' => 'Ошибка парсинга JSON', 'new' => 'Ошибка парсинга JSON'];
    }

    $result_old = [];
    $result_new = [];

    $all_keys = array_unique(array_merge(array_keys($old_array), array_keys($new_array)));

    foreach ($all_keys as $key) {
        $old_val = $old_array[$key] ?? '—';
        $new_val = $new_array[$key] ?? '—';

        if ($old_val !== $new_val) {
            $result_old[$key] = '<span class="changed-field">' . htmlspecialchars($old_val) . '</span>';
            $result_new[$key] = '<span class="changed-field">' . htmlspecialchars($new_val) . '</span>';
        } else {
            $result_old[$key] = htmlspecialchars($old_val);
            $result_new[$key] = htmlspecialchars($new_val);
        }
    }

    return [
        'old' => '<pre>' . implode("\n", array_map(function($k, $v) { return "$k: $v"; }, array_keys($result_old), $result_old)) . '</pre>',
        'new' => '<pre>' . implode("\n", array_map(function($k, $v) { return "$k: $v"; }, array_keys($result_new), $result_new)) . '</pre>'
    ];
}

// Получаем записи журнала
$sql = "SELECT l.*, u.login as username
FROM admin_logs l
LEFT JOIN users u ON l.user_id = u.id
ORDER BY l.created_at DESC
LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Журнал действий</title>
    <style>
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .logs-table th, .logs-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .logs-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2a5298;
        }
        .action-delete { color: #dc3545; }
        .action-edit { color: #ffc107; }
        .action-add { color: #28a745; }
        .log-details {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #dee2e6;
        }

        .log-details pre {
            max-height: 200px;
            overflow-y: auto;
            font-size: 0.9em;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .action-add:hover,
        .action-edit:hover,
        .action-delete:hover {
            cursor: pointer;
            text-decoration: underline;
        }
        .logs-table th:nth-child(4),
        .logs-table td:nth-child(4) {
            text-align: center;
            width: 150px;
        }
        .changed-field {
            background-color: #ffca28; /* жёлтый фон */
            padding: 2px 4px;
            border-radius: 3px;
            border: 1px solid #ffeaa7;
        }

        .log-details {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #dee2e6;
        }

        .log-details pre {
            max-height: 200px;
            overflow-y: auto;
            font-size: 0.9em;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .action-add:hover,
        .action-edit:hover,
        .action-delete:hover {
            cursor: pointer;
            text-decoration: underline;
        }
        /* Общие стили */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        footer {
            text-align: center;
            padding: 20px 0;
            color: #666;
            font-size: 0.9em;
            margin-top: 30px;
            border-top: 1px solid #ddd;
        }

        /* Шапка сайта */
        .main-header {
            background: linear-gradient(135deg, #2a5298, #1e3c72);
            color: white;
            padding: 15px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .logo p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Навигация */
        .main-nav ul {
            list-style: none;
            display: flex;
        }

        .main-nav li {
            margin-left: 20px;
        }

        .main-nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .main-nav a:hover,
        .main-nav a.active {
            opacity: 0.8;
            text-decoration: underline;
        }

        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: #ffc107;
            color: #2a5298;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #ffca28;
            transform: translateY(-2px);
        }

        /* Основной контейнер */
        .container-fluid {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: #2a5298;
            margin-bottom: 20px;
            border-bottom: 2px solid #2a5298;
            padding-bottom: 10px;
        }

        /* Стили журнала */
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .logs-table th, .logs-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .logs-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2a5298;
        }

        .action-delete { color: #dc3545; }
        .action-edit { color: #ffc107; }
        .action-add { color: #28a745; }

        /* Подсветка изменений */
        .changed-field {
            background-color: #fff3cd;
            padding: 2px 4px;
            border-radius: 3px;
            border: 1px solid #ffeaa7;
        }

        .log-details {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #dee2e6;
        }

        .log-details pre {
            max-height: 200px;
            overflow-y: auto;
            font-size: 0.9em;
            white-space: pre-wrap;
            word-break: break-all;
        }

        /* Сообщения об ошибках/успехе */
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        /* Форма фильтрации */
        .filter-form {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

    </style>
</head>
<body>
    <header class="main-header">
        <div class="header-container">
            <div class="logo">АРМ — Справочник телефонных абонентов предприятия</div>
            <nav class="main-nav">
                <ul>
                    <li><a href="contacts.php">Справочник абонентов</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="../admin/dashboard.php">Панель администратора</a></li>
                        <?php if (is_admin()): ?>
                            <li><a href="admin_logs.php" class="active">Журнал действий</a></li>
                        <?php endif; ?>
                        <li><a href="../logout.php">Выйти</a></li>
                    <?php else: ?>
                        <li><a href="../login.php" class="btn login-link">Войти в систему</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
</header>
<div class="container-fluid">
    <h1>Журнал действий</h1>

    <table class="logs-table">
        <thead>
            <tr>
                <th>Время</th>
                <th>Пользователь</th>
                <th>Действие</th>
                <th>Номер телефона</th>
                <th>Контакт ID</th>
                <th>IP‑адрес</th>
                <th>Детали</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                    <td><?php echo htmlspecialchars($log['username'] ?? 'Система'); ?></td>
                    <td>
                        <span class="action-<?php echo htmlspecialchars($log['action_type']); ?>"
                          onclick="toggleDetails('details-<?php echo $log['id']; ?>')">
                          <?php
                          switch ($log['action_type']) {
                            case 'add': echo 'Добавление'; break;
                            case 'edit': echo 'Редактирование'; break;
                            case 'delete': echo 'Удаление'; break;
                            default: echo htmlspecialchars($log['action_type']);
                        }
                        ?>
                    </span>
                </td>
                <!-- Новый столбец: номер телефона -->
                <td>
                    <?php
                    $phone = $log['ncatalog_number'] ?? null;

            // Если номер есть в основной таблице — выводим его
                    if ($phone) {
                        echo htmlspecialchars($phone);
                    } else {
                // Иначе пытаемся извлечь из старых/новых данных (для операций edit/delete)
                        $data_source = null;
                        if ($log['old_data']) {
                            $old_data = json_decode($log['old_data'], true);
                            if (isset($old_data['ncatalog_number'])) {
                                $data_source = $old_data['ncatalog_number'];
                            }
                        }
                        if (!$data_source && $log['new_data']) {
                            $new_data = json_decode($log['new_data'], true);
                            if (isset($new_data['ncatalog_number'])) {
                                $data_source = $new_data['ncatalog_number'];
                            }
                        }

                        echo $data_source ? htmlspecialchars($data_source) : '—';
                    }
                    ?>
                </td>
                <!-- Конец нового столбца -->
                <td><?php echo htmlspecialchars($log['contact_id'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                <td>
                    <div id="details-<?php echo $log['id']; ?>" class="log-details" style="display: none;">
                        <strong>Старые данные:</strong><br>
                        <?php
                        $changes = highlight_changes($log['old_data'], $log['new_data']);
                        echo $changes['old'];
                        ?>
                        <br>
                        <strong>Новые данные:</strong><br>
                        <?php echo $changes['new']; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>


</div>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>
<script>
function toggleDetails(detailsId) {
    const detailsElement = document.getElementById(detailsId);
    if (detailsElement) {
        if (detailsElement.style.display === 'none') {
            detailsElement.style.display = 'block';
        } else {
            detailsElement.style.display = 'none';
        }
    }
}
</script>
</body>
</html>

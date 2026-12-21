<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

// Обработка сессионных сообщений
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Если пользователь не авторизован или не администратор — перенаправляем
if (!is_logged_in()) {
    header('Location: ../index.php');
    exit;
}

// Получаем параметры поиска
$search_name = $_GET['search_name'] ?? '';
$search_number = $_GET['search_number'] ?? '';

// Параметры пагинации
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Гарантируем, что page ≥ 1
$page = max(1, $page);
$offset = max(0, $offset);

$error = '';
$success = '';

// Формируем условия WHERE для поиска
$where_conditions = [];
$params = [];

// Условие видимости для неавторизованных пользователей
if (!is_logged_in()) {
    $where_conditions[] = 'n.visibility = 1';
}

// Условия поиска по имени
if (!empty($search_name)) {
    $where_conditions[] = 'n.ncatalog_name LIKE ?';
    $params[] = '%' . trim($search_name) . '%';
}

// Условия поиска по номеру
if (!empty($search_number)) {
    $where_conditions[] = 'n.ncatalog_number LIKE ?';
    $params[] = '%' . trim($search_number) . '%';
}

// Собираем WHERE‑часть запроса
$where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Получаем общее количество записей с учётом фильтров
try {
    $count_sql = "SELECT COUNT(*) as total FROM ncatalog n $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_contacts = $stmt->fetch()['total'];
    $total_pages = ceil($total_contacts / $per_page);
} catch (PDOException $e) {
    $error = 'Ошибка при загрузке статистики: ' . $e->getMessage();
}

// Получаем контакты с пагинацией, сортировкой и фильтрацией
try {
    $sql = "
        SELECT n.*, s.name as structure_name
        FROM ncatalog n
        LEFT JOIN structure s ON n.structure_id = s.id
        $where_sql
        ORDER BY n.id ASC, n.ncatalog_name
        LIMIT $per_page OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Ошибка при загрузке контактов: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Справочник телефонных абонентов</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        .container-fluid {
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0 auto;
            padding: 0 20px;
        }
        .logo {
            font-size: 1.5em;
            font-weight: bold;
        }
        nav ul {
            list-style: none;
            display: flex;
            gap: 15px;
            align-items: center;
            margin: 0;
            padding: 0;
        }
        nav a {
            color: white;
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background 0.3s;
        }
        nav a:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stats-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #2a5298;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #2a5298;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: background 0.3s;
            text-align: center;
        }
        .btn:hover {
            background: #1e3c72;
        }
        .login-link {
            background: #4CAF50;
        }
        .login-link:hover {
            background: #388E3C;
        }
        .contacts-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .contacts-table th,
        .contacts-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .contacts-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2a5298;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .page-link {
            padding: 8px 16px;
            background: white;
            color: #2a5298;
            text-decoration: none;
            border: 1px solid #2a5298;
            border-radius: 4px;
            transition: all 0.3s;
        }
        .page-link:hover {
            background: #2a5298;
            color: white;
        }
        .page-current {
            padding: 8px 16px;
            background: #2a5298;
            color: white;
            border: 1px solid #2a5298;
            border-radius: 4px;
        }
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
        footer {
            text-align: center;
            padding: 20px 0;
            color: #666;
            font-size: 0.9em
                    }
        .search-filter {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .search-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .search-form input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 250px;
        }
        .search-form button {
            margin-left: 10px;
        }
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .dashboard {
                grid-template-columns: 1fr;
            }
            nav ul {
                justify-content: center;
            }
            .search-form div {
                width: 100%;
            }
            .search-form input[type="text"] {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">АРМ — Справочник телефонных абонентов предприятия</div>
            <nav>
                <ul>
                    <li><a href="../index.php">Справочник абонентов</a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="../admin/dashboard.php">Панель администратора</a></li>
                <li><a href="../logout.php">Выйти</a></li>
            <?php else: ?>
                <li><a href="../login.php" class="btn login-link">Войти в систему</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<div class="container-fluid">
    <h1>Справочник телефонных абонентов</h1>

    <?php if (isset($error)): ?>
        <div class="alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <!-- Форма поиска -->
    <div class="search-filter">
        <form method="GET" action="contacts.php" class="search-form">
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <div>
                    <label for="search_name">Поиск по имени:</label>
                    <input type="text" id="search_name" name="search_name"
                   value="<?php echo htmlspecialchars($_GET['search_name'] ?? ''); ?>"
                   placeholder="Введите имя абонента">
                </div>
                <div>
                    <label for="search_number">Поиск по номеру:</label>
                    <input type="text" id="search_number" name="search_number"
                   value="<?php echo htmlspecialchars($_GET['search_number'] ?? ''); ?>"
                   placeholder="Введите номер телефона">
                </div>
                <button type="submit" class="btn">Найти</button>
                <?php if (!empty($_GET['search_name']) || !empty($_GET['search_number'])): ?>
                    <a href="contacts.php" class="btn" style="background: #6c757d;">
                Сбросить фильтр
            </a>
        <?php endif; ?>
            </div>
        </form>
    </div>
<!-- Блок пагинации с сохранением параметров поиска -->
        <div class="pagination">
    <?php
    // Сохраняем параметры поиска в URL
    $query_params = [];
    if (!empty($search_name)) {
        $query_params['search_name'] = $search_name;
    }
    if (!empty($search_number)) {
        $query_params['search_number'] = $search_number;
    }

    // Кнопка «В начало» (только если не на первой странице)
    if ($page > 1) {
        $first_params = $query_params + ['page' => 1];
        echo '<a href="?'. http_build_query($first_params) .'" class="page-link">⏮ В начало</a>';
    }

    // Кнопка «Назад»
    if ($page > 1) {
        $prev_params = $query_params + ['page' => $page - 1];
        echo '<a href="?'. http_build_query($prev_params) .'" class="page-link">← Назад</a>';
    }

    // Номера страниц (ограничиваем диапазон для удобства)
    $start_page = max(1, $page - 9);
    $end_page = min($total_pages, $page + 9);

    for ($i = $start_page; $i <= $end_page; $i++) {
        $page_params = $query_params + ['page' => $i];
        if ($i == $page) {
            echo '<span class="page-current">'. $i .'</span>';
        } else {
            echo '<a href="?'. http_build_query($page_params) .'" class="page-link">'. $i .'</a>';
        }
    }

    // Кнопка «Вперёд»
    if ($page < $total_pages) {
        $next_params = $query_params + ['page' => $page + 1];
        echo '<a href="?'. http_build_query($next_params) .'" class="page-link">Вперёд →</a>';
    }

    // Кнопка «В конец» (только если не на последней странице)
    if ($page < $total_pages) {
        $last_params = $query_params + ['page' => $total_pages];
        echo '<a href="?'. http_build_query($last_params) .'" class="page-link">В конец ⏭</a>';
    }
    ?>
</div>
<!--     <div class="dashboard">
        <div class="card">
            <h3>Статистика справочника</h3>
            <div class="stats-number"><?php echo (int)$total_contacts; ?></div>
            <p>Записей в справочнике (с учётом фильтров)</p>
        </div>
    </div> -->

    <?php if (empty($contacts)): ?>
        <div style="text-align: center; padding: 40px; background: white; border-radius: 8px;">
            <p>По вашему запросу абонентов не найдено.</p>
        </div>
    <?php else: ?>
        <?php if (is_logged_in()): ?>
    <div style="margin: 20px 0;">
        <a href="add_contact.php" class="btn" style="background: #28a745;">
            + Добавить нового абонента
        </a>
    </div>
<?php endif; ?>
        <table class="contacts-table">
        <thead>
            <tr>
                <th>Номер телефона</th>
                <th>Имя абонента</th>
                <th>Помещение</th>
                <!-- <th>Подразделение</th> -->
                <th>Видимость</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contacts as $contact): ?>
                <tr>
                    <td><?php echo htmlspecialchars($contact['ncatalog_number'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($contact['ncatalog_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($contact['ncatalog_cabinet'] ?? ''); ?></td>
                    <!-- <td><?php echo htmlspecialchars($contact['structure_name'] ?? 'Не указано'); ?></td> -->
                    <td>
                <?php
                if ($contact['visibility'] == 1) {
                    echo '<span style="color: green; font-weight: bold;">Видимый</span>';
                } else {
            echo '<span style="color: red; font-weight: bold;">Скрытый</span>';
                }
                ?>
            </td>
            <td>
                <?php if (is_logged_in()): ?>
                    <a href="edit_contact.php?id=<?php echo (int)$contact['id']; ?>"
               class="btn" style="background: #ffc107; color: #333; margin-bottom: 5px;">
                Редактировать
            </a>
        <?php endif; ?>
            <?php if (is_admin()): ?>
            <form method="POST" action="delete_contact.php"
                  style="display: inline;"
                  onsubmit="return confirm('Вы уверены, что хотите удалить этого абонента?');">
                <input type="hidden" name="contact_id" value="<?php echo (int)$contact['id']; ?>">
                <button type="submit" class="btn" style="background: #dc3545;">
                    Удалить
                </button>
            </form>
        <?php endif; ?>
            </td>
        </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

        <!-- Блок пагинации с сохранением параметров поиска -->
        <!-- Блок пагинации с сохранением параметров поиска -->
        <div class="pagination">
    <?php
    // Сохраняем параметры поиска в URL
    $query_params = [];
    if (!empty($search_name)) {
        $query_params['search_name'] = $search_name;
    }
    if (!empty($search_number)) {
        $query_params['search_number'] = $search_number;
    }

    // Кнопка «В начало» (только если не на первой странице)
    if ($page > 1) {
        $first_params = $query_params + ['page' => 1];
        echo '<a href="?'. http_build_query($first_params) .'" class="page-link">⏮ В начало</a>';
    }

    // Кнопка «Назад»
    if ($page > 1) {
        $prev_params = $query_params + ['page' => $page - 1];
        echo '<a href="?'. http_build_query($prev_params) .'" class="page-link">← Назад</a>';
    }

    // Номера страниц (ограничиваем диапазон для удобства)
    $start_page = max(1, $page - 9);
    $end_page = min($total_pages, $page + 9);

    for ($i = $start_page; $i <= $end_page; $i++) {
        $page_params = $query_params + ['page' => $i];
        if ($i == $page) {
            echo '<span class="page-current">'. $i .'</span>';
        } else {
            echo '<a href="?'. http_build_query($page_params) .'" class="page-link">'. $i .'</a>';
        }
    }

    // Кнопка «Вперёд»
    if ($page < $total_pages) {
        $next_params = $query_params + ['page' => $page + 1];
        echo '<a href="?'. http_build_query($next_params) .'" class="page-link">Вперёд →</a>';
    }

    // Кнопка «В конец» (только если не на последней странице)
    if ($page < $total_pages) {
        $last_params = $query_params + ['page' => $total_pages];
        echo '<a href="?'. http_build_query($last_params) .'" class="page-link">В конец ⏭</a>';
    }
    ?>
</div>
    <?php endif; ?>
</div>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>
</body>
</html>

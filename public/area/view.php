<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';

// Проверка авторизации
if (!is_logged_in()) {
    header('Location: ../login.php');
    exit;
}

// Подключение к БД
require_once '../config/database.php';

// Параметры пагинации
$per_page_options = [25, 50, 100];
$per_page = isset($_GET['per_page']) && in_array((int)$_GET['per_page'], $per_page_options) ? (int)$_GET['per_page'] : 25;
$page = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// ID area из URL
$area_id = isset($_GET['id']) && (int)$_GET['id'] > 0 ? (int)$_GET['id'] : 0;
// Получаем параметр поиска номер телефона
$phone_search = $_GET['phone'] ?? '';
$phone_search = is_string($phone_search) ? trim($phone_search) : '';
// Получаем параметр поиска кроссовые
$cross_data_search = $_GET['cross_data'] ?? '';
$cross_data_search = is_string($cross_data_search) ? trim($cross_data_search) : '';

if ($area_id === 0) {
    die('Не указан ID кроссового журнала');
}

try {
    // Получаем название area для заголовка (если нужно для отображения)
    $stmt = $pdo->prepare("SELECT area_name FROM area WHERE id = ?");
    $stmt->execute([$area_id]);
    $area_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$area_info) {
        die('Кроссовый журнал с указанным ID не найден');
    }
    $area_name = htmlspecialchars($area_info['area_name']);

    // Получаем общее количество записей для пагинации
    $sql_count = "
        SELECT COUNT(*)
        FROM krossdata k
        JOIN ncatalog n ON k.ncatalog_id = n.id
        JOIN area a ON k.area_id = a.id
    ";
    $params_count = [];

    // Если есть поисковый запрос, добавляем условие
    if (!empty($phone_search)) {
        $sql_count .= " AND n.ncatalog_number LIKE ?";
        $params_count[] = '%' . $phone_search . '%';
    } 
    elseif (!empty($cross_data_search)) {
        $sql_count .= "WHERE a.id = ?";        
        $params_count[] = '' . $area_id . '';
        $sql_count .= " AND k.data LIKE ?";
        $params_count[] = '%' . $cross_data_search . '%';
        // print_r($params_count);
    }
    else  {
        $sql_count .= "WHERE a.id = ?";        
        $params_count[] = '' . $area_id . '';
    }

    $stmt = $pdo->prepare($sql_count);
    $stmt->execute($params_count);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $per_page);

    // Получаем данные для текущей страницы с информацией из связанных таблиц
    $sql_select = "
        SELECT
            k.id AS kross_id,
            n.ncatalog_number AS phone,
            n.ncatalog_name AS name,
            n.ncatalog_cabinet AS cabinet,
            t.type_name AS type,
            r.raspred_name AS raspred,
            k.data AS cross_data,
            k.comment AS comment,
            a.area_name AS area,
            a.id AS area_id
        FROM krossdata k
        JOIN ncatalog n ON k.ncatalog_id = n.id
        JOIN type t ON k.type_id = t.id
        JOIN raspred r ON k.raspred_id = r.id
        JOIN area a on k.area_id = a.id
    ";

    if (!empty($phone_search)) {
        $sql_select .= " WHERE n.ncatalog_number = ?";
        $sql_select .= " ORDER BY a.id LIMIT ? OFFSET ?";
    } elseif (!empty($cross_data_search)) {
        $sql_select .= " WHERE a.id = ?";
        $sql_select .= " AND k.data LIKE ?";
        $sql_select .= " ORDER BY a.id LIMIT ? OFFSET ?";
        // echo $sql_select;
    }
    else {
        $sql_select .= " WHERE a.id = ?";
        // $sql_select .= " ORDER BY kross_id LIMIT ? OFFSET ?";
        $sql_select .= " ORDER BY cross_data LIMIT ? OFFSET ?";
    }

    // $sql_select .= " ORDER BY a.id LIMIT ? OFFSET ?";



    $stmt = $pdo->prepare($sql_select);


    // Явно привязываем параметры с указанием типов
    $param_index = 1;
    if (!empty($phone_search)) {
        $stmt->bindValue($param_index, $phone_search, PDO::PARAM_STR);
        $param_index++;
    } elseif (!empty($cross_data_search)) {
        $stmt->bindValue($param_index, (int)$area_id, PDO::PARAM_INT);
        $param_index++;
        $stmt->bindValue($param_index, '%' . $cross_data_search . '%', PDO::PARAM_STR);
        $param_index++;
    }
     else {
        $stmt->bindValue($param_index, (int)$area_id, PDO::PARAM_INT);
        $param_index++;
    }

    $stmt->bindValue($param_index, (int)$per_page, PDO::PARAM_INT);
    $stmt->bindValue($param_index + 1, (int)$offset, PDO::PARAM_INT);

    $stmt->execute();
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Ошибка при загрузке данных: ' . htmlspecialchars($e->getMessage()));
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../icon/raphaelicons/raphaelicons.css" type="text/css">
    <title>Кроссовый журнал: <?php echo $area_name; ?></title>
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
        .container {
            max-width: 1200px;
            margin: 20px auto;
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
        h1 {
            margin-bottom: 20px;
            color: #2a5298;
        }
        .controls {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
            flex-wrap: wrap;
            gap: 10px;
        }
        select, .btn {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }
        .btn {
            color: white;
            text-decoration: none;
            background: #2a5298;
            cursor: pointer;
            border: none;
        }
        .btn:hover {
            background: #1e3c72;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2a5298;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-style: italic;
        }
        footer {
            text-align: center;
            padding: 20px 0;
            color: #666;
            font-size: 0.9em;
            margin-top: 30px;
            border-top: 1px solid #ddd;
        }
.search-container {
    padding: 15px;
    background: #f9f9f9;
    border-radius: 8px;
    font-family: Arial, sans-serif;
}

.search-container form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 15px;
}

.search-group {
    margin-bottom: 0;
    flex: 1 1 280px;
}

.search-group label {
    display: inline-block;
    width: 140px;
    font-weight: bold;
    vertical-align: middle;
}

.search-group input {
    padding: 8px 10px;
    width: calc(100% - 150px);
    border: 1px solid #ddd;
    border-radius: 4px;
    box-sizing: border-box;
    vertical-align: middle;
    font-size: 14px;
}

.search-group input:focus {
    outline: 2px solid #007bff;
    border-color: #007bff;
}

.search-actions {
    flex: 0 1 auto;
    margin-top: 0;
}

.btn {
    padding: 9px 18px;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: background-color 0.2s;
}

.btn:hover {
    background: #0056b3;
}

.btn-clear {
    background: #dc3545;
}

.btn-clear:hover {
    background: #c82333;
}


.modal {
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.5);
}

.modal-content {
  background-color: white;
  margin: 5% auto;
  padding: 20px;
  border-radius: 8px;
  width: 80%;
  max-width: 600px;
}

.close {
  color: #aaa;
  float: right;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
}

.close:hover {
  color: black;
}


    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">АРМ</div>
            <nav>
                <ul>
                    <li><a href="../index.php">Справочник абонентов</a></li>
                    <li><a href="../admin/dashboard.php">Панель администратора</a></li>
                    <?php if (is_admin()): ?>
                        <li><a href="../admin/dashboard_admin.php">Управление пользователями</a></li>
                    <?php endif; ?>
                    <li><a href="../logout.php">Выйти</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container-fluid">
        <h1>Кроссовый журнал: <?php echo $area_name; ?></h1>
        
        <div class="controls">
            <div class="search-container">
    <form method="get" action="" id="search-form">
        <!-- Сохраняем существующие параметры -->
        <input type="hidden" name="id" value="<?php echo $area_id; ?>">
        <input type="hidden" name="per_page" value="<?php echo $per_page; ?>">
        <input type="hidden" name="page" value="1">

        <!-- Группа поиска по телефону -->
        <div class="search-group">
            <label for="phone_search">Поиск по телефону:</label>
            <input
                type="text"
                id="phone_search"
                name="phone"
                value="<?php echo htmlspecialchars($_GET['phone'] ?? ''); ?>"
                placeholder="Введите номер телефона"
            >
        </div>

        <!-- Группа поиска по данным -->
        <div class="search-group">
            <label for="cross_data_search">Поиск по данным:</label>
            <input
                type="text"
                id="cross_data_search"
                name="cross_data"
                value="<?php echo htmlspecialchars($_GET['cross_data'] ?? ''); ?>"
                placeholder="Введите данные"
            >
        </div>

        <!-- Кнопки управления -->
        <div class="search-actions">
            <button type="submit" class="btn">Найти</button>
            <?php if (isset($_GET['phone']) && !empty($_GET['phone']) ||
                       isset($_GET['cross_data']) && !empty($_GET['cross_data'])): ?>
                <!-- <button type="button" class="btn btn-clear" onclick="clearSearchFields()">
                    Очистить поиск
                </button> -->
                <a href="?id=<?php echo $area_id; ?>&per_page=<?php echo $per_page; ?>" class="btn btn-clear" style="background: #dc3545;">
                Очистить поиск
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>
            <div class="pagination">
    <div>
        <label for="per_page">Показывать:</label>
        <select id="per_page" onchange="changePerPage(this.value)">
            <?php foreach ($per_page_options as $option): ?>
                <option value="<?php echo $option; ?>" <?php echo $per_page == $option ? 'selected' : ''; ?>>
                    <?php echo $option; ?>
                </option>
            <?php endforeach; ?>
        </select>
        записей на странице
    </div>

    <div>
        <?php if ($total_pages > 1): ?>
            <button class="btn" onclick="goToPage(1)" <?php echo $page == 1 ? 'disabled' : ''; ?>>Первая</button>
            <button class="btn" onclick="goToPage(<?php echo $page - 1; ?>)" <?php echo $page == 1 ? 'disabled' : ''; ?>>Назад</button>

            <?php
            // Логика отображения номеров страниц (максимум 7 ссылок)
            $start = max(1, $page - 3);
            $end = min($total_pages, $start + 6);

            if ($start > 1) {
                echo '<span>...</span>';
            }

            for ($i = $start; $i <= $end; $i++): ?>
                <button
                    class="btn <?php echo $page == $i ? 'active' : ''; ?>"
                    onclick="goToPage(<?php echo $i; ?>)">
                    <?php echo $i; ?>
                </button>
            <?php endfor;

            if ($end < $total_pages) {
                echo '<span>...</span>';
            }
            ?>

            <button class="btn" onclick="goToPage(<?php echo $page + 1; ?>)" <?php echo $page == $total_pages ? 'disabled' : ''; ?>>Вперед</button>
            <button class="btn" onclick="goToPage(<?php echo $total_pages; ?>)" <?php echo $page == $total_pages ? 'disabled' : ''; ?>>Последняя</button>
        <?php endif; ?>
    </div>
</div>

<p>Всего записей: <?php echo $total_records; ?>, страница <?php echo $page; ?> из <?php echo $total_pages; ?></p>

</div>

<?php if (empty($records)): ?>
    <div class="no-data">
        В кроссовом журнале «<?php echo $area_name; ?>» нет данных для отображения.
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <!-- <th>ID</th> -->
                <th>Кросс‑данные</th>
                <th>Распределение</th>
                <th>Телефон</th>
                <th>Имя абонента</th>
                <th>Тип</th>
                <th>Комментарий</th>
                <th>Кабинет</th>
                <th>Площадка</th>
                <th>Действия</th>

            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td onmousedown="isKeyPressed(event, <?php echo $record['kross_id']?>)">
        <?php echo htmlspecialchars(substr($record['cross_data'], 0, 50)); ?>
        <!-- <span class="icon">?</span> -->
      </td>
                    <td><?php echo htmlspecialchars($record['raspred']); ?></td>
                    <!-- <td><?php echo htmlspecialchars($record['phone']); ?></td> -->
                    <td><a href="../area/view.php?id=<?php echo htmlspecialchars($record['area_id']); ?>&phone=<?php echo urlencode($record['phone']); ?>" class="btn"><?php echo htmlspecialchars($record['phone']); ?></a></td>
                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                    <td><?php echo htmlspecialchars($record['type']); ?></td>
                    <td><?php echo htmlspecialchars(substr($record['comment'], 0, 70));
                // if (strlen($record['comment']) > 30) echo '...'; ?></td>
                    <td><?php echo htmlspecialchars($record['cabinet']); ?></td>
                    <td><?php echo htmlspecialchars($record['area']); ?></td>
                    <td><a href="edit_record.php?id=<?php echo $record['kross_id']; ?>" class="btn">Редактировать</a>                    
            
        </tr>
    <?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</div>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>

<script>

function clearSearchFields() {
    document.getElementById('phone_search').value = '';
    document.getElementById('cross_data_search').value = '';
    // Дополнительно: можно сбросить форму или отправить пустой запрос
    // document.getElementById('search-form').submit();
}

function changePerPage(perPage) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('per_page', perPage);
    urlParams.set('page', 1); // При смене количества записей переходим на первую страницу
    window.location.search = urlParams;
}

function goToPage(page) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('page', page);
    window.location.search = urlParams;
}
function isKeyPressed(event, id) {
  if (event.altKey) {
    alert("ID Данных: "+id);
  } else {
    editData(id);
  }
}




</script>


</body>
</html>

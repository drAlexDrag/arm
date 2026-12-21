<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';

// Проверка авторизации
if (!is_logged_in()) {
    header('Location: ../login.php');
    exit;
}
// Получаем ID записи из URL
$record_id = $_GET['id'] ?? null;

if (!$record_id) {
    die("ID записи не указан.");
}

// Подключение к БД
require_once '../config/database.php';

// Получаем данные записи и связанных таблиц
$stmt = $pdo->prepare("
    SELECT
    k.*,
    n.ncatalog_number AS phone,
    n.ncatalog_name AS name,
    n.ncatalog_cabinet AS cabinet,
    r.raspred_name AS raspred,
    t.type_name AS type,
    a.area_name AS area_name
    FROM krossdata k
    LEFT JOIN ncatalog n ON k.ncatalog_id = n.id
    LEFT JOIN raspred r ON k.raspred_id = r.id
    LEFT JOIN type t ON k.type_id = t.id
    LEFT JOIN area a ON k.area_id = a.id
    WHERE k.id = ?
    ");
$stmt->execute([$record_id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    die("Запись не найдена.");
}

$phone_number = htmlspecialchars($record['phone']);
// Получаем списки для выпадающих меню
$raspred_list = $pdo->query("SELECT id, raspred_name FROM raspred")->fetchAll(PDO::FETCH_ASSOC);
$type_list = $pdo->query("SELECT id, type_name FROM type")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
$success = $_GET['success'] ?? null;
$error = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование записи</title>
    <style>
        /* Используем те же стили, что и в contacts.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 30px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        textarea { min-height: 80px; resize: vertical; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #2a5298;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 4px;
            /*font-weight: bold;*/
            transition: background 0.3s;
            cursor: pointer;
        }
        .btn:hover { background: #1e3c72; }
        .btn-clear {
            background: #dc3545;
        }

        .btn-clear:hover {
            background: #c82333;
        }
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .alert-danger { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .readonly-field { background-color: #f9f9f9; color: #666; border: 1px solid #e0e0e0; cursor: not-allowed; }
        .phone-select { position: relative; }
        .dropdown {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            z-index: 1000;
            max-height: 300px;
            overflow-y: auto;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .phone-table {
            width: 100%;
            border-collapse: collapse;
        }
        .phone-table th,
        .phone-table td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .phone-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .phone-table tr:hover {
            background-color: #f0f8ff;
            cursor: pointer;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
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
    <div class="container">
        <?php if ($success): ?>
            <div class="alert-success">
                Данные успешно обновлены!
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-danger">
                Ошибка: <?php echo htmlspecialchars(urldecode($error)); ?>
            </div>
        <?php endif; ?>
        <h2>Редактирование данных #<?php echo htmlspecialchars($record['data']); ?> кросса <?php echo htmlspecialchars($record['area_name']); ?></h2>

        <form action="update_record.php" method="post">
            <!-- Скрытое поле с ID записи -->
            <input type="hidden" name="kross_id" value="<?php echo htmlspecialchars($record['id']); ?>">

            <!-- Поле «Кросс‑данные» — только для чтения -->
            <div class="form-group">
                <label>Кросс‑данные:</label>
                <input type="text" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['data']); ?>">
            </div>

            <div class="form-group">
                <label for="raspred_id">Распределение:</label>
                <select id="raspred_id" name="raspred_id">
                    <?php foreach ($raspred_list as $raspred): ?>
                        <option value="<?php echo $raspred['id']; ?>"
                            <?php if ($raspred['id'] == $record['raspred_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($raspred['raspred_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Поле «Телефон абонента» с выпадающим списком в виде таблицы -->
            <div class="form-group phone-select">
                <label for="phone">Телефон абонента:</label>
                <input type="text" id="phone-search" placeholder="Начните вводить номер..." value="<?php echo htmlspecialchars($record['phone']); ?>">

                <div id="phone-dropdown" class="dropdown">
                    <table class="phone-table">
                        <thead>
                            <tr>
                                <th>Номер телефона</th>
                                <th>Имя абонента</th>
                            </tr>
                        </thead>
                        <tbody id="phone-results">
                            <!-- Результаты поиска будут загружаться сюда -->
                        </tbody>
                    </table>
                </div>
                <!-- Скрытое поле для хранения ID выбранного абонента -->
                <input type="hidden" id="ncatalog_id" name="ncatalog_id" value="<?php echo htmlspecialchars($record['ncatalog_id']); ?>">
            </div>

<!-- Поле «Имя абонента» — только для чтения -->
<div class="form-group">
    <label for="name">Имя абонента:</label>
    <input type="text" id="name" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['name']); ?>">
</div>

<div class="form-group">
    <label for="type_id">Тип:</label>
    <select id="type_id" name="type_id">
        <?php foreach ($type_list as $type): ?>
            <option value="<?php echo $type['id']; ?>"
                <?php if ($type['id'] == $record['type_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($type['type_name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-group">
    <label for="comment">Комментарий:</label>
    <textarea id="comment" name="comment"><?php echo htmlspecialchars($record['comment']); ?></textarea>
</div>

<!-- Поле «Кабинет» — только для чтения -->
<div class="form-group">
    <label>Кабинет:</label>
    <input type="text" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['cabinet']); ?>">
</div>

<div class="form-actions">
    <button type="submit" class="btn">Сохранить изменения</button>
    <a href="../area/cross_copy_record.php?id=<?php echo htmlspecialchars($record['id']); ?>"
       class="btn" style="background: #28a745;">
       Перекроссировать/скопировать
    </a>
    <a href="../area/clear_record.php?id=<?php echo $record_id; ?>" class="btn btn-clear">Очистить</a>
    <a href="../area/view.php?id=<?php echo htmlspecialchars($record['area_id']); ?>&cross_data=<?php echo urlencode($record['data']); ?>" class="btn">Завершить</a>
</div>
</form>
</div>
<script>
    const phoneSearch = document.getElementById('phone-search');
    const phoneDropdown = document.getElementById('phone-dropdown');
    const phoneResults = document.getElementById('phone-results');
    const nameField = document.getElementById('name');
    const ncatalogIdField = document.getElementById('ncatalog_id');

    phoneSearch.addEventListener('input', function() {
        const searchTerm = this.value.trim();

        if (searchTerm.length < 3) {
            phoneDropdown.style.display = 'none';
            return;
        }

    // AJAX‑запрос для поиска телефонов
        fetch('search_phones.php?q=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            phoneResults.innerHTML = '';

            if (data.length === 0) {
                phoneDropdown.style.display = 'none';
                return;
            }

            data.forEach(phone => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${phone.number}</td>
            <td>${phone.name}</td>
                `;
                tr.dataset.id = phone.id;
                tr.dataset.name = phone.name;
                tr.dataset.number = phone.number;

                tr.addEventListener('click', function() {
                    phoneSearch.value = phone.number;
                    nameField.value = phone.name;
                    ncatalogIdField.value = phone.id;
                    phoneDropdown.style.display = 'none';
                });
                phoneResults.appendChild(tr);
            });

            phoneDropdown.style.display = 'block';
        })
        .catch(error => {
            console.error('Ошибка при поиске телефонов:', error);
            phoneDropdown.style.display = 'none';
        });
    });

// Скрываем выпадающий список при клике вне его
    document.addEventListener('click', function(e) {
        if (!phoneDropdown.contains(e.target) && e.target !== phoneSearch) {
            phoneDropdown.style.display = 'none';
        }
    });
</script>


</body>
</html>
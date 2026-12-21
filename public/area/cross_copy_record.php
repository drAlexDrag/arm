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

// Получаем списки для выпадающих меню (для полей, которые не readonly)
$type_list = $pdo->query("SELECT id, type_name FROM type")->fetchAll(PDO::FETCH_ASSOC);
$raspred_list = $pdo->query("SELECT id, raspred_name FROM raspred")->fetchAll(PDO::FETCH_ASSOC);

// Получаем список кросс‑данных для поиска (только для текущей площадки)
$area_id = $record['area_id'];
$cross_data_list = $pdo->prepare("
    SELECT DISTINCT data
    FROM krossdata
    WHERE area_id = ?
    AND data IS NOT NULL
    AND data != ''
    ORDER BY data
");
$cross_data_list->execute([$area_id]);
$cross_data_options = $cross_data_list->fetchAll(PDO::FETCH_ASSOC);

?>
<?php
$success = $_GET['success'] ?? null;
$error = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Перекроссирование/копирование записи</title>
    <style>
        /* Используем те же стили, что и в edit_record.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 30px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        textarea { min-height: 80px; resize: vertical; }
        .btn { display: inline-block; padding: 12px 24px; background: #2a5298; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; transition: background 0.3s; }
        .btn:hover { background: #1e3c72; }
        .btn-clear {
            background: #dc3545;
        }
        .btn-clear:hover {
            background: #c82333;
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
        .cross-data-select {
    position: relative;
}

#cross-data-dropdown {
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

#cross-data-results tr:hover {
    background-color: #f0f8ff;
    cursor: pointer;
}
.action-options {
    display: flex;
    gap: 20px;
    margin-top: 5px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
}
.form-80percent {
    width: 80%;
    margin-left: auto;
    margin-right: auto; /* центрирует форму */
    max-width: 1200px; /* ограничение максимальной ширины */
    padding: 20px;
    box-sizing: border-box;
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
    <?php if ($success): ?>
        <div class="alert-success">
            Данные успешно скопированы для перекроссирования!
        </div>
    <?php endif; ?>
        <h2>Перекроссирование/копирование данных #<?php echo htmlspecialchars($record['data']); ?> кросса <?php echo htmlspecialchars($record['area_name']); ?></h2>

    <form class="form-80percent" action="process_cross_copy.php" method="post">
        <!-- Скрытое поле с ID исходной записи -->
        <input type="hidden" name="original_kross_id" value="<?php echo htmlspecialchars($record['id']); ?>">

        <!-- Блок выбора действия -->
<div class="form-group">
    <label>Выберите действие:</label>
    <div class="action-options">
        <label class="checkbox-label">
            <input type="checkbox" id="action_cross" name="action" value="cross">
            Перекроссировать
        </label>
        <label class="checkbox-label">
            <input type="checkbox" id="action_copy" name="action" value="copy">
            Копировать
        </label>
    </div>
    <div id="action-error" class="alert-danger" style="display: none;">
        Пожалуйста, выберите действие: «перекроссировать» или «копировать»
    </div>
</div>
<div class="form-group cross-data-select" style="display: flex; gap: 15px; align-items: start;">
    <!-- 10 % ширины — текущее значение (только для чтения) -->
    <div style="flex: 0 0 30%;">
        <label>Текущие кросс‑данные:</label>
        <input type="text" id="current-cross-data" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['data']); ?>">
    </div>

    <!-- 90 % ширины — поле поиска с выпадающим списком -->
    <div style="flex: 0 0 70%; position: relative;">
        <label for="cross-data-search">Кросс‑данные, на которые будем копировать или перекроссировать:</label>
        <input
            type="text"
            id="cross-data-search"
            name="cross_data"
            placeholder="Начните вводить кросс‑данные..."
            value="<?php echo htmlspecialchars($record['data']); ?>"
            required
            style="width: 100%; padding: 8px; box-sizing: border-box;"
        >

        <!-- Выпадающий список с результатами поиска -->
        <div id="cross-data-dropdown" class="dropdown">
            <table class="phone-table">
                <thead>
                    <tr>
                        <th>Кросс‑данные</th>
                        <th>Номер телефона</th>
                        <th>Имя абонента</th>
                        <th>Тип</th>
                        <th>Комментарий</th>
            </tr>
                </thead>
                <tbody id="cross-data-results">
                    <!-- Результаты поиска будут загружаться сюда -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Скрытое поле для хранения ID выбранного кросс‑данных -->
    <input type="hidden" id="krossdata_id" name="krossdata_id" value="<?php echo htmlspecialchars($record['id']); ?>">
</div>



        <div class="form-group raspred-select" style="display: flex; gap: 15px; align-items: start;">
    <!-- 30 % ширины — текущее распределение (только для чтения) -->
    <div style="flex: 0 0 30%;">
        <label>Текущее распределение:</label>
        <input type="text" id="current-raspred" class="readonly-field" readonly
               value="<?php echo htmlspecialchars($record['raspred'] ?? ''); ?>">
    </div>

    <!-- 70 % ширины — поле поиска/выбора с выпадающим списком -->
    <div style="flex: 0 0 70%; position: relative;">
        <label>Распределение, выбранных кроссданных:</label>
    <input
        type="text"
        id="selected-raspred"
        class="readonly-field"
        readonly
        value="<?php echo htmlspecialchars($record['raspred'] ?? ''); ?>"
    >
    <!-- Скрытое поле для передачи ID распределения на сервер -->
    <input
        type="hidden"
        id="raspred_id"
        name="raspred_id"
        value="<?php echo htmlspecialchars($record['raspred_id'] ?? ''); ?>"
    >
    </div>

    <!-- Скрытое поле для хранения ID выбранного распределения -->
    <input type="hidden" id="raspred_id" name="raspred_id"
           value="<?php echo htmlspecialchars($record['raspred_id'] ?? ''); ?>">
</div>


        <!-- Поле «Телефон абонента» — только для чтения -->

<!-- Поле «Телефон абонента» — только для чтения -->
<div class="form-group">
    <label for="phone">Телефон абонента:</label>
    <input
        type="text"
        id="phone"
        class="readonly-field"
        readonly
        value="<?php echo htmlspecialchars($record['phone']); ?>"
    >
</div>

<!-- Поле «Имя абонента» — только для чтения -->
<div class="form-group">
    <label for="name">Имя абонента:</label>
    <input
        type="text"
        id="name"
        class="readonly-field"
        readonly
        value="<?php echo htmlspecialchars($record['name']); ?>"
    >
</div>

<div class="form-group">
    <label for="type_id">Текущий тип данных:</label>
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
    <button type="submit" class="btn" style="background: #28a745;">
        Создать новую запись
    </button>
    <a href="../area/view.php?id=<?php echo htmlspecialchars($record['area_id']); ?>&cross_data=<?php echo urlencode($record['data']); ?>" class="btn">Вернуться</a>
</div>
</form>
</div>
<script>
    // const phoneSearch = document.getElementById('phone-search');
    // const phoneDropdown = document.getElementById('phone-dropdown');
    // const phoneResults = document.getElementById('phone-results');
    // const nameField = document.getElementById('name');
    // const ncatalogIdField = document.getElementById('ncatalog_id');

    // Обработчик для поиска телефонов (аналогично edit_record.php)
//     phoneSearch.addEventListener('input', function() {
//         const searchTerm = this.value.trim();

//         if (searchTerm.length < 3) {
//             phoneDropdown.style.display = 'none';
//             return;
//         }

//         // AJAX‑запрос для поиска телефонов
//         fetch('search_phones.php?q=' + encodeURIComponent(searchTerm))
//             .then(response => response.json())
//             .then(data => {
//                 phoneResults.innerHTML = '';

//                 if (data.length === 0) {
//                     phoneDropdown.style.display = 'none';
//                     return;
//                 }

//                 data.forEach(phone => {
//                     const tr = document.createElement('tr');
//             tr.innerHTML = `
//                 <td>${phone.number}</td>
//                 <td>${phone.name}</td>
//             `;
//             tr.dataset.id = phone.id;
//             tr.dataset.name = phone.name;
//             tr.dataset.number = phone.number;

//             tr.addEventListener('click', function() {
//                 phoneSearch.value = phone.number;
//                 nameField.value = phone.name;
//                 ncatalogIdField.value = phone.id;
//                 phoneDropdown.style.display = 'none';
//             });
//             phoneResults.appendChild(tr);
//         });

//         phoneDropdown.style.display = 'block';
//     })
//     .catch(error => {
//         console.error('Ошибка при поиске телефонов:', error);
//         phoneDropdown.style.display = 'none';
//     });
// });

    // Скрываем выпадающий список при клике вне его
    // document.addEventListener('click', function(e) {
    //     if (!phoneDropdown.contains(e.target) && e.target !== phoneSearch) {
    //         phoneDropdown.style.display = 'none';
    //     }
    // });

    const crossDataSearch = document.getElementById('cross-data-search');
const crossDataDropdown = document.getElementById('cross-data-dropdown');
const crossDataResults = document.getElementById('cross-data-results');
const krossdataIdField = document.getElementById('krossdata_id');

// Обработчик для поиска кросс‑данных
crossDataSearch.addEventListener('input', function() {
    const searchTerm = this.value.trim();
    const areaId = <?php echo $record['area_id']; ?>;

    if (searchTerm.length < 2) {
        crossDataDropdown.style.display = 'none';
        return;
    }

    fetch(`search_cross_data.php?q=${encodeURIComponent(searchTerm)}&area_id=${areaId}`)
        .then(response => response.json())
        .then(data => {
            crossDataResults.innerHTML = '';

            if (data.length === 0) {
                crossDataDropdown.style.display = 'none';
                return;
            }

data.forEach(crossData => {
    const tr = document.createElement('tr');

    // Кросс‑данные
    const tdData = document.createElement('td');
    tdData.textContent = crossData.cross_data;
    tr.appendChild(tdData);

    // Номер телефона
    const tdPhone = document.createElement('td');
    tdPhone.textContent = crossData.phone_number || 'Не указан';
    tr.appendChild(tdPhone);

    // Имя абонента
    const tdName = document.createElement('td');
    tdName.textContent = crossData.abonent_name || 'Не указано';
    tr.appendChild(tdName);

    // // Распределение
    // const tdRaspred = document.createElement('td');
    // tdRaspred.textContent = crossData.raspred || 'Не указано';
    // tr.appendChild(tdRaspred);

    // Тип
    const tdType = document.createElement('td');
    tdType.textContent = crossData.type || 'Не указан';
    tr.appendChild(tdType);

    // Комментарий
    const tdComment = document.createElement('td');
    tdComment.textContent = crossData.comment || 'Нет комментария';
    tr.appendChild(tdComment);

    // // Кабинет
    // const tdCabinet = document.createElement('td');
    // tdCabinet.textContent = crossData.cabinet || 'Не указан';
    // tr.appendChild(tdCabinet);

    // // Площадка (новая ячейка)
    // const tdArea = document.createElement('td');
    // tdArea.textContent = crossData.area_name || 'Не указана';
    // tr.appendChild(tdArea);

    // Добавляем данные в дата‑атрибуты
    tr.dataset.id = crossData.id;
    tr.dataset.data = crossData.cross_data;
    tr.dataset.phone = crossData.phone_number;
    tr.dataset.name = crossData.abonent_name;
    tr.dataset.raspred = crossData.raspred;
    tr.dataset.type = crossData.type;
    tr.dataset.comment = crossData.comment;
    tr.dataset.cabinet = crossData.cabinet;
    tr.dataset.area = crossData.area_name; // Новая запись в dataset

    // Обработчик клика
    tr.addEventListener('click', function() {
        crossDataSearch.value = crossData.cross_data;
        krossdataIdField.value = crossData.id;

        // Обновляем другие поля формы
        // if (crossData.phone_number) {
        //     document.getElementById('phone-search').value = crossData.phone_number;
        // }
        // if (crossData.abonent_name) {
        //     document.getElementById('name').value = crossData.abonent_name;
        // }
        if (crossData.comment) {
            document.getElementById('comment').value = crossData.comment;
        }
        if (crossData.cabinet) {
        // Явно выбираем поле кабинета (исключаем readonly‑поля)
        const cabinetField = document.querySelector('input[name="cabinet"]');
        if (cabinetField) {
            cabinetField.value = crossData.cabinet;
        }
    }

        crossDataDropdown.style.display = 'none';
        // Обновляем поле распределения
if (crossData.raspred) {
    document.getElementById('selected-raspred').value = crossData.raspred;
    document.getElementById('raspred_id').value = crossData.raspred_id;
} else {
    // Если распределение не найдено, используем текущее распределение исходной записи
    document.getElementById('selected-raspred').value = <?php echo json_encode($record['raspred']); ?>;
    document.getElementById('raspred_id').value = <?php echo $record['raspred_id']; ?>;
}

    });

    crossDataResults.appendChild(tr);
});

if (data.length > 0) {
    crossDataDropdown.style.display = 'block';
} else {
    crossDataDropdown.style.display = 'none';
}


if (data.length > 0) {
    crossDataDropdown.style.display = 'block';
} else {
    crossDataDropdown.style.display = 'none';
}

    crossDataDropdown.style.display = 'block';
})
.catch(error => {
    console.error('Ошибка при поиске кросс‑данных:', error);
    crossDataDropdown.style.display = 'none';
});
});


// Скрываем выпадающий список при клике вне его
document.addEventListener('click', function(e) {
    if (!crossDataDropdown.contains(e.target) && e.target !== crossDataSearch) {
        crossDataDropdown.style.display = 'none';
    }
});

// Получаем элементы
const crossCheckbox = document.getElementById('action_cross');
const copyCheckbox = document.getElementById('action_copy');
const submitButton = document.querySelector('button[type="submit"]');
const actionError = document.getElementById('action-error');

// Функция проверки выбора действия
function validateActionSelection() {
    const isCrossSelected = crossCheckbox.checked;
    const isCopySelected = copyCheckbox.checked;

    if (!isCrossSelected && !isCopySelected) {
        submitButton.disabled = true;
        actionError.style.display = 'block';
    } else {
        submitButton.disabled = false;
        actionError.style.display = 'none';
    }
}

// Обработчики изменений чекбоксов
crossCheckbox.addEventListener('change', validateActionSelection);
copyCheckbox.addEventListener('change', validateActionSelection);

// Проверяем при загрузке страницы
validateActionSelection();

// Дополнительно: предотвращаем выбор обоих вариантов (опционально)
crossCheckbox.addEventListener('change', function() {
    if (this.checked) {
        copyCheckbox.checked = false;
    }
    validateActionSelection();
});

copyCheckbox.addEventListener('change', function() {
    if (this.checked) {
        crossCheckbox.checked = false;
    }
    validateActionSelection();
});

</script>
</body>
</html>

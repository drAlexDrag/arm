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

// Получаем список типов для выпадающего меню
$type_list = $pdo->query("SELECT id, type_name FROM type")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Очистка записи</title>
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
        .alert-danger { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .readonly-field { background-color: #f9f9f9; color: #666; border: 1px solid #e0e0e0; cursor: not-allowed; }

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
        <h2>Очистка данных #<?php echo htmlspecialchars($record['data']); ?> кросса <?php echo htmlspecialchars($record['area_name']); ?></h2>
        <?php
    $success = $_GET['success'] ?? null;
    $error = $_GET['error'] ?? null;
    ?>

    <?php if ($success): ?>
        <div class="alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-danger">
            Ошибка: <?php echo htmlspecialchars(urldecode($error)); ?>
        </div>
    <?php endif; ?>

        <form action="process_clear.php" method="post">
            <!-- Скрытое поле с ID записи -->
            <input type="hidden" name="kross_id" value="<?php echo htmlspecialchars($record['id']); ?>">

            <!-- Поле «Кросс‑данные» — только для чтения -->
            <div class="form-group">
                <label>Кросс‑данные:</label>
                <input type="text" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['data']); ?>">
            </div>

            <div class="form-group">
                <label for="type_id">Тип после очистки:</label>
                <select id="type_id" name="type_id">
            <?php foreach ($type_list as $type): ?>
                <option value="<?php echo $type['id']; ?>">
                    <?php echo htmlspecialchars($type['type_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Поле «Телефон абонента» — только для чтения -->
    <div class="form-group">
        <label>Телефон абонента:</label>
        <input type="text" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['phone']); ?>">
    </div>

    <!-- Поле «Имя абонента» — только для чтения -->
    <div class="form-group">
        <label for="name">Имя абонента:</label>
        <input type="text" id="name" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['name']); ?>">
    </div>

    <!-- Поле «Кабинет» — только для чтения -->
    <div class="form-group">
        <label>Кабинет:</label>
        <input type="text" class="readonly-field" readonly value="<?php echo htmlspecialchars($record['cabinet']); ?>">
    </div>

    <div class="form-group">
        <label for="comment">Комментарий (сохранится):</label>
        <textarea id="comment" name="comment"><?php echo htmlspecialchars($record['comment']); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn">Очистить запись</button>
        <a href="../area/view.php?id=<?php echo htmlspecialchars($record['area_id']); ?>&cross_data=<?php echo ($record['data']); ?>" class="btn">Завершить</a>
    </div>
</form>
</div>
</body>
</html>

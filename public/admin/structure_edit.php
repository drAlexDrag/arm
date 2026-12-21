<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

require_admin();


$message = '';
$error = [];
$mode = $_GET['mode'] ?? 'add'; // add или edit
$item_id = $_GET['id'] ?? null;

// Инициализируем $item как пустой массив
$item = [];

// Загрузка данных для редактирования
if ($mode === 'edit' && $item_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM structure WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: []; // гарантируем массив

        if (empty($item)) {
            $error[] = 'Подразделение не найдено';
            $mode = 'add';
            $item_id = null;
        }
    } catch (PDOException $e) {
        $error[] = 'Ошибка при загрузке данных: ' . $e->getMessage();
        $mode = 'add';
        $item_id = null;
    }
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $collapsed = isset($_POST['collapsed']) ? 1 : 0;
    $shortname = trim($_POST['shortname']);
    $visibility = isset($_POST['visibility']) ? 1 : 0;

    // Валидация
    if (empty($name)) {
        $error[] = 'Название подразделения не может быть пустым';
    } else {
        try {
            if ($mode === 'add') {
                $stmt = $pdo->prepare(
                    "INSERT INTO structure (name, parent_id, collapsed, shortname, visibility)
            VALUES (?, ?, ?, ?, ?)"
        );
                $stmt->execute([$name, $parent_id, $collapsed, $shortname, $visibility]);
                $message = 'Подразделение успешно добавлено!';
            } else { // edit
                $stmt = $pdo->prepare(
            "UPDATE structure
            SET name = ?, parent_id = ?, collapsed = ?, shortname = ?, visibility = ?
            WHERE id = ?"
        );
                $stmt->execute([$name, $parent_id, $collapsed, $shortname, $visibility, $item_id]);
                $message = 'Подразделение успешно обновлено!';
            }
            // После успешного сохранения перенаправляем на просмотр
            header('Location: structure_view.php');
            exit;
        } catch (PDOException $e) {
            $error[] = 'Ошибка при сохранении: ' . $e->getMessage();
        }
    }
}

// Получаем список всех подразделений для выбора родителя
try {
    $stmt = $pdo->prepare("SELECT id, name FROM structure ORDER BY name");
    $stmt->execute();
    $all_units = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error[] = 'Ошибка при загрузке списка подразделений: ' . $e->getMessage();
    $all_units = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $mode === 'add' ? 'Добавление подразделения' : 'Редактирование подразделения'; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 40px auto; padding: 20px; }
        header { background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 15px 0; margin-bottom: 30px; }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .logo { font-size: 1.5em; font-weight: bold; }
        nav ul { list-style: none; display: flex; gap: 15px; }
        nav a { color: white; text-decoration: none; padding: 5px 10px; border-radius: 4px; transition: background 0.3s; }
        nav a:hover { background: rgba(255, 255, 255, 0.2); }
        h1 { color: #2a5298; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .btn { display: inline-block; padding: 10px 20px; background: #2a5298; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; transition: background 0.3s; margin-right: 10px; }
        .btn:hover { background: #1e3c72; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218837; }
        .btn-cancel { background: #6c757d; }
        .btn-cancel:hover { background: #545b62; }
        .messages { margin-bottom: 20px; padding: 10px; border-radius: 4px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Панель администратора</div>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
            <li><a href="users_list.php">Управление пользователями</a></li>
            <li><a href="structure_view.php">Структура организации</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1><?php echo $mode === 'add' ? 'Добавить подразделение' : 'Редактировать подразделение'; ?></h1>

        <!-- Вывод сообщений -->
        <?php if ($message): ?>
            <div class="messages success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="messages error">
                <?php foreach ($error as $err): ?>
                    <p><?php echo htmlspecialchars($err); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Название подразделения *</label>
                <input type="text" id="name" name="name"
                       value="<?php echo htmlspecialchars($item['name'] ?? ''); ?>"
                       required>
            </div>

            <div class="form-group">
    <label for="parent_id">Родительское подразделение</label>
    <select id="parent_id" name="parent_id">
        <option value="">Корневой уровень</option>
        <?php foreach ($all_units as $unit): ?>
            <option value="<?php echo (int)$unit['id']; ?>"
                <?php
                $selected = false;

                // Режим редактирования: проверяем parent_id из БД
                if ($mode === 'edit') {
                    $selected = ($item['parent_id'] ?? null) === $unit['id'];
                }

                // Режим добавления: проверяем parent_id из POST (если была ошибка валидации)
                if (!$selected && isset($_POST['parent_id'])) {
                    $selected = (int)$_POST['parent_id'] === $unit['id'];
                }

                if ($selected) {
                    echo 'selected';
                }
                ?>>
                <?php echo htmlspecialchars($unit['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>


<div class="form-group">
    <label for="shortname">Сокращённое название</label>
    <input type="text" id="shortname" name="shortname"
       value="<?php echo htmlspecialchars($item['shortname'] ?? ''); ?>">
</div>


<div class="form-group checkbox-group">
    <label>
        <input type="checkbox" id="collapsed" name="collapsed"
               <?php
               if ($mode === 'edit') {
                   // Безопасное обращение с оператором ??
                   if ($item['collapsed'] ?? 0) {
                       echo 'checked';
                   }
               } else {
                   // По умолчанию свёрнуто (collapsed = 1)
                   if (!isset($_POST['collapsed']) || $_POST['collapsed'] == '1') {
                       echo 'checked';
                   }
               }
               ?>>
        Свёрнуто по умолчанию
    </label>
</div>

<div class="form-group checkbox-group">
    <label>
        <input type="checkbox" id="visibility" name="visibility"
               <?php
               if ($mode === 'edit') {
                   if ($item['visibility'] ?? 1) { // по умолчанию видимо
                       echo 'checked';
                   }
               } else {
                   // По умолчанию видимо (visibility = 1)
                   if (!isset($_POST['visibility']) || $_POST['visibility'] == '1') {
                       echo 'checked';
                   }
               }
               ?>>
        Видимость
    </label>
</div>


<div class="form-actions">
    <button type="submit" class="btn btn-success">
        <?php echo $mode === 'add' ? 'Добавить подразделение' : 'Сохранить изменения'; ?>
    </button>
    <a href="structure_view.php" class="btn btn-cancel">Отмена</a>
</div>
</form>
</div>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>
</body>
</html>

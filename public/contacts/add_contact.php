<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

// Проверяем авторизацию
if (!is_logged_in()) {
    header('Location: ../index.php');
    exit;
}

$error = '';
$success = '';

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $number = trim($_POST['number'] ?? '');
    $cabinet = trim($_POST['cabinet'] ?? '');
    $structure_id = (int)($_POST['structure_id'] ?? 0);
    $visibility = isset($_POST['visibility']) ? 1 : 0;

    // Валидация
    if (empty($name)) {
        $error = 'Имя абонента обязательно для заполнения';
    } elseif (empty($number)) {
        $error = 'Номер телефона обязателен для заполнения';
    } else {
        try {
            // Проверяем, не существует ли уже такой номер
            $check_sql = "SELECT id FROM ncatalog WHERE ncatalog_number = ?";
            $stmt = $pdo->prepare($check_sql);
            $stmt->execute([$number]);

            if ($stmt->fetch()) {
                $error = 'Абонент с таким номером уже существует';
            } else {
                // Добавляем нового абонента
                $insert_sql = "INSERT INTO ncatalog
                (ncatalog_name, ncatalog_number, ncatalog_cabinet, structure_id, visibility)
                VALUES (?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($insert_sql);
                $stmt->execute([$name, $number, $cabinet, $structure_id, $visibility]);

                $_SESSION['success'] = 'Абонент успешно добавлен';
                header('Location: contacts.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Ошибка при добавлении абонента: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить абонента — Справочник телефонных абонентов</title>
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
            max-width: 800px;
            margin: 40px auto;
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
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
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
        }
        .btn:hover {
            background: #1e3c72;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        footer {
            text-align: center;
            padding: 20px 0;
            color: #666;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">АРМ — Справочник телефонных абонентов предприятия</div>
            <nav>
                <ul>
                    <li><a href="contacts.php">Справочник абонентов</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="../admin/dashboard.php">Панель администратора</a></li>
                        <li><a href="../logout.php">Выйти</a></li>
                    <?php else: ?>
                        <li><a href="../login.php" class="btn login-link">Войти в систему</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </header>

        <div class="container">
            <h1>Добавить нового абонента</h1>

            <?php if ($error): ?>
                <div class="alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Имя абонента *</label>
                    <input type="text" id="name" name="name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label for="number">Номер телефона *</label>
                    <input type="text" id="number" name="number"
                    value="<?php echo htmlspecialchars($_POST['number'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label for="cabinet">Помещение</label>
                    <input type="text" id="cabinet" name="cabinet"
                    value="<?php echo htmlspecialchars($_POST['cabinet'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="structure_id">Подразделение</label>
                    <select id="structure_id" name="structure_id">
                        <option value="0">Не указано</option>
                        <?php
                // Получаем список подразделений
                        try {
                            $stmt = $pdo->query("SELECT id, name FROM structure ORDER BY name");
                            $structures = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($structures as $structure): ?>
                                <option value="<?php echo (int)$structure['id']; ?>"
                                    <?php if (isset($_POST['structure_id']) && (int)$_POST['structure_id'] === $structure['id']): ?>
                                    selected
                                    <?php endif; ?>>
                                    <?php echo htmlspecialchars($structure['name']); ?>
                                </option>
                            <?php endforeach; ?>
                            <?php
                        } catch (PDOException $e) {
                            $error = 'Ошибка при загрузке списка подразделений: ' . $e->getMessage();
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="visibility" name="visibility"
                        <?php if (isset($_POST['visibility'])) echo 'checked'; ?>>
                        Видимость в справочнике
                    </label>
                </div>

                <button type="submit" class="btn">Добавить абонента</button>
                <a href="contacts.php" class="btn" style="background: #6c757d; margin-left: 10px;">
                    Отмена
                </a>
            </form>
        </div>

        <footer>
            <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
        </footer>
    </body>
    </html>

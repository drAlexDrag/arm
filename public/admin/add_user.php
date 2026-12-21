<?php
// Проверка авторизации и прав администратора
session_start();
require_once '../auth.php';

if (!is_logged_in() || !is_admin()) {
    header('Location: ../index.php');
    exit;
}

require_once '../config/database.php';

$message = '';
$error = [];

// Обработка формы при отправке
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $is_admin = isset($_POST['admin']) ? 1 : 0;

    // Валидация данных
    if (empty($login)) {
        $error[] = 'Логин не может быть пустым';
    }

    if (strlen($login) < 3) {
        $error[] = 'Логин должен содержать минимум 3 символа';
    }

    if (empty($password)) {
        $error[] = 'Пароль не может быть пустым';
    }

    if (strlen($password) < 6) {
        $error[] = 'Пароль должен содержать минимум 6 символов';
    }

    if ($password !== $confirm_password) {
        $error[] = 'Пароли не совпадают';
    }

    // Если ошибок нет — добавляем пользователя
    if (empty($error)) {
        try {
            // Проверяем, не существует ли пользователь с таким логином
            $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
            $stmt->execute([$login]);
            if ($stmt->fetch()) {
                $error[] = 'Пользователь с таким логином уже существует';
            } else {
                // Хешируем пароль с проверкой
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                if ($hashed_password === false) {
                    $error[] = 'Ошибка при создании хеша пароля';
                } else {
                    // Добавляем пользователя в базу
                    $stmt = $pdo->prepare(
                "INSERT INTO users (login, password, admin, reg_date)
                VALUES (?, ?, ?, NOW())"
            );
            $stmt->execute([$login, $hashed_password, $is_admin]);

            $message = '<div class="success">
                Пользователь успешно добавлен! <a href="users_list.php">Вернуться к списку</a>
            </div>';
                }
            }
        } catch (PDOException $e) {
            $error[] = 'Ошибка при добавлении пользователя: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Добавить нового пользователя</title>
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
            max-width: 600px;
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
            max-width: 1200px;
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
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1em;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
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
        .btn-back {
            background: #6c757d;
        }
        .btn-back:hover {
            background: #545b62;
        }
        .error {
            color: red;
            margin: 10px 0;
            padding: 10px;
            background: #f8d7da;
            border-radius: 4px;
        }
        .success {
            color: green;
            margin: 10px 0;
            padding: 10px;
            background: #d4edda;
            border-radius: 4px;
        }
        footer {
            text-align: center;
            padding: 20px 0;
            color: #666;
            font-size: 0.9em;
            margin-top: 30px;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Панель администратора</div>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
                    <li><a href="dashboard.php">Управление пользователями</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1>Добавить нового пользователя</h1>

        <!-- Вывод сообщений об ошибках -->
        <?php if (!empty($error)): ?>
            <div class="error">
                <?php foreach ($error as $err): ?>
                    <p><?php echo htmlspecialchars($err); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Вывод сообщения об успехе -->
        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php else: ?>
            <!-- Форма добавления пользователя -->
            <form method="POST">
                <div class="form-group">
                    <label for="login">Логин:</label>
                    <input type="text" id="login" name="login" value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Пароль:</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Подтвердите пароль:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" id="admin" name="admin" value="1">
                    <label for="admin">Администратор</label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Добавить пользователя</button>
                    <a href="dashboard.php" class="btn btn-back">Назад к списку</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <footer>
        <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
    </footer>
</body>
</html>

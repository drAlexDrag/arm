<?php
// Проверка авторизации и прав администратора
session_start();
require_once '../auth.php';

if (!is_logged_in() || !is_admin()) {
    header('Location: ../index.php');
    exit;
}

require_once '../config/database.php';

$user_id = $_GET['id'] ?? null;
$message = '';
$error = [];

// Получаем данные пользователя для отображения в форме
if (!$user_id) {
    $error[] = 'Не указан ID пользователя';
} else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error[] = 'Пользователь не найден';
    }
}

// Обработка формы при отправке
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id && $user) {
    $login = trim($_POST['login']);
    $admin = isset($_POST['admin']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    // Валидация данных
    if (empty($login)) {
        $error[] = 'Логин не может быть пустым';
    }

    if (strlen($login) < 3) {
        $error[] = 'Логин должен содержать минимум 3 символа';
    }

    // Проверяем, не занят ли логин другим пользователем
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ? AND id != ?");
    $stmt->execute([$login, $user_id]);
    if ($stmt->fetch()) {
        $error[] = 'Этот логин уже используется другим пользователем';
    }

    // Обновляем данные пользователя
    if (empty($error)) {
        try {
            if (!empty($password)) {
                // Хешируем новый пароль (используем более безопасный алгоритм, чем md7)
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "UPDATE users SET login = ?, password = ?, admin = ? WHERE id = ?"
                );
                $stmt->execute([$login, $hashed_password, $admin, $user_id]);
            } else {
                // Обновляем без изменения пароля
                $stmt = $pdo->prepare(
            "UPDATE users SET login = ?, admin = ? WHERE id = ?"
                );
                $stmt->execute([$login, $admin, $user_id]);
            }

            $message = '<div style="color: green; padding: 10px; background: #d4edda; border-radius: 4px;">
                Данные пользователя успешно обновлены! <a href="users_list.php">Вернуться к списку</a>
            </div>';
        } catch (PDOException $e) {
            $error[] = 'Ошибка при обновлении пользователя: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование пользователя</title>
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
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 10px 20px;
            background: #2a5298;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover {
            background: #1e3c72;
        }
        .btn-back {
            background: #6c757d;
        }
        .error {
            color: red;
            margin-bottom: 15px;
        }
        .success {
            color: green;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
<header>
    <div class="header-content">
        <div class="logo">АРМ — Справочник телефонных абонентов</div>
        <nav>
            <ul>
                <li><a href="dashboard.php">Панель управления</a></li>
                <li><a href="users_list.php">Список пользователей</a></li>
                <li><a href="../logout.php">Выйти</a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container">
    <?php if (!empty($error)): ?>
        <div class="error">
            <?php foreach ($error as $err): ?>
                <p><?php echo htmlspecialchars($err); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <?php echo $message; ?>
    <?php elseif ($user): ?>
        <h2>Редактирование пользователя: <?php echo htmlspecialchars($user['login']); ?></h2>
        <form method="POST">
            <div class="form-group">
                <label for="login">Логин:</label>
                <input type="text" id="login" name="login" value="<?php echo htmlspecialchars($user['login']); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Новый пароль (оставьте пустым, чтобы не менять):</label>
                <input type="password" id="password" name="password">
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="admin" name="admin" value="1" <?php echo $user['admin'] ? 'checked' : ''; ?>>
                <label for="admin">Администратор</label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Сохранить изменения</button>
                <a href="users_list.php" class="btn btn-back">Отмена</a>
            </div>
        </form>
    <?php elseif (!empty($error)): ?>
        <div class="error">
            <?php foreach ($error as $err): ?>
                <p><?php echo htmlspecialchars($err); ?></p>
            <?php endforeach; ?>
            <a href="users_list.php" class="btn btn-back" style="display: inline-block; margin-top: 15px;">Вернуться к списку</a>
        </div>
    <?php endif; ?>
</div>

<footer style="text-align: center; margin-top: 40px; padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
    <p>АРМ — Справочник телефонных абонентов предприятия | <?php echo date('Y'); ?></p>
</footer>
</body>
</html>

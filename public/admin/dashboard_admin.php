<?php
// Проверка авторизации и прав администратора
session_start();
require_once '../auth.php';
require_admin();
// Если пользователь  не администратор — перенаправляем
// if (!is_logged_in() || !is_admin()) {
//     header('Location: ../admin/dashboard.php');
//     exit;
// }

require_once '../config/database.php';

$message = '';

// Обработка удаления пользователя
if (isset($_GET['delete']) && isset($_GET['token'])) {
    $user_id = (int)$_GET['delete'];
    
    // Простая CSRF‑защита: проверяем токен
    if ($_GET['token'] === $_SESSION['csrf_token']) {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND id != ?");
            $stmt->execute([$user_id, $_SESSION['user_id']]); // Запрещаем удаление самого себя
            
            if ($stmt->rowCount() > 0) {
                $message = '<div style="color: green;">Пользователь успешно удалён.</div>';
            } else {
                $message = '<div style="color: orange;">Пользователь не найден или нельзя удалить себя.</div>';
            }
        } catch (PDOException $e) {
            $message = '<div style="color: red;">Ошибка при удалении: ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div style="color: red;">Неверный токен безопасности.</div>';
    }
}

// Генерация CSRF‑токена, если его нет
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Получение списка пользователей
try {
    $stmt = $pdo->prepare("SELECT id, login, admin, reg_date FROM users ORDER BY login");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
    $message = '<div style="color: red;">Ошибка загрузки списка пользователей: ' . $e->getMessage() . '</div>';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора — Управление пользователями</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #2a5298;
            color: white;
        }
        tr:hover {
            background-color: #f9f9f9;
        }
        .btn {
            display: inline-block;
            padding: 6px 12px;
            margin: 2px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .btn-edit {
            background: #4CAF50;
            color: white;
        }
        .btn-delete {
            background: #f44336;
            color: white;
        }
        .btn-add {
            background: #2196F3;
            color: white;
            margin-bottom: 20px;
            display: inline-block;
        }
        .message {
            margin: 15px 0;
            padding: 10px;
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
            <li><a href="../admin/dashboard.php">Панель администратора</a></li>
            <li><a href="../logout.php">Выйти</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1>Управление пользователями системы</h1>
        
        <!-- Вывод сообщений -->
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <a href="../admin/add_user.php" class="btn btn-add">Добавить нового пользователя</a>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
            <th>Логин</th>
            <th>Администратор</th>
            <th>Дата регистрации</th>
            <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                <td><?php echo htmlspecialchars($user['id']); ?></td>
                <td><?php echo htmlspecialchars($user['login']); ?></td>
                <td><?php echo $user['admin'] ? 'Да' : 'Нет'; ?></td>
                <td><?php echo htmlspecialchars($user['reg_date']); ?></td>
                <td>
                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-edit">Редактировать</a>
            <a href="?delete=<?php echo $user['id']; ?>&token=<?php echo $_SESSION['csrf_token']; ?>"
               class="btn btn-delete"
               onclick="return confirm('Вы уверены, что хотите удалить этого пользователя?')">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <footer>
        <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
    </footer>
</body>
</html>

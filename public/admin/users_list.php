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

// Обработка удаления пользователя
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    
    // Нельзя удалить самого себя
    if ($delete_id == $_SESSION['user_id']) {
        $error[] = 'Нельзя удалить текущего пользователя!';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$delete_id]);
            
            $message = 'Пользователь успешно удалён!';
        } catch (PDOException $e) {
            $error[] = 'Ошибка при удалении пользователя: ' . $e->getMessage();
        }
    }
}

// Получение списка пользователей
try {
    $stmt = $pdo->prepare("
        SELECT id, login, reg_date, admin
        FROM users
        ORDER BY admin DESC, login ASC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error[] = 'Ошибка при получении списка пользователей: ' . $e->getMessage();
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список пользователей</title>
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
        h1 {
            color: #2a5298;
            margin-bottom: 20px;
        }
        .actions {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 10px 20px;
            background: #2a5298;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #1e3c72;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218837;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
            color: #495057;
        }
        tr:hover {
            background: #f1f3f4;
        }
        .admin-badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8em;
        }
        .error {
            color: red;
            background: #f8d7da;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .success {
            color: green;
            background: #d4edda;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .actions-cell {
            white-space: nowrap;
        }
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            table {
                display: block;
                overflow-x: auto;
            }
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
                <li><a href="../logout.php">Выйти</a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container">
    <?php if ($message): ?>
        <div class="success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?php foreach ($error as $err): ?>
                <p><?php echo htmlspecialchars($err); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h1>Список пользователей системы</h1>

    <div class="actions">
        <a href="add_user.php" class="btn btn-success">Добавить нового пользователя</a>
    </div>

    <?php if (empty($users)): ?>
        <p>В системе пока нет пользователей.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
            <th>Логин</th>
            <th>Дата регистрации</th>
            <th>Статус</th>
            <th class="actions-cell">Действия</th>
        </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                <td><?php echo htmlspecialchars($user['id']); ?></td>
                <td><?php echo htmlspecialchars($user['login']); ?></td>
                <td><?php echo htmlspecialchars($user['reg_date']); ?></td>
                <td>
                    <?php if ($user['admin']): ?>
                        <span class="admin-badge">Администратор</span>
            <?php else: ?>
                Обычный пользователь
            <?php            endif; ?>
                </td>
                <td class="actions-cell">
                    <a href="edit_user.php?id=<?php echo htmlspecialchars($user['id']); ?>"
               class="btn" style="font-size: 0.9em; padding: 5px 10px;">Редактировать</a>
            <?php if ($user['id'] != $_SESSION['user_id']): // Нельзя удалить себя ?>
                <a href="?delete_id=<?php echo htmlspecialchars($user['id']); ?>"
                   class="btn btn-danger"
                   onclick="return confirm('Вы уверены, что хотите удалить этого пользователя?')"
                   style="font-size: 0.9em; padding: 5px 10px;">Удалить</a>
            <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<footer style="text-align: center; margin-top: 40px; padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
    <p>АРМ — Справочник телефонных абонентов предприятия | <?php echo date('Y'); ?></p>
</footer>
</body>
</html>

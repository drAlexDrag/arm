<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';

// Получаем количество абонентов для отображения в статистике
try {
    require_once '../config/database.php'; // Подключение к БД

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM ncatalog WHERE visibility = 1");
    $stmt->execute();
    $total_contacts = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $total_contacts = 'Ошибка загрузки';
}
try {
    // require_once 'config/database.php'; // Подключение к БД

    $stmt = $pdo->prepare("SELECT COUNT(*) as totalnotv FROM ncatalog WHERE visibility = 0");
    $stmt->execute();
    $total_contacts_not_v = $stmt->fetch()['totalnotv'];
} catch (PDOException $e) {
    $total_contacts_not_v = 'Ошибка загрузки';
}

// Получаем список структурных единиц с parent_id = 1 для неавторизованных,
// не выводить структурные единицы для неавторизованных с visibility=0
$structure_units = [];
$structure_error = '';

if (!is_logged_in()) {
    try {
        $stmt = $pdo->prepare("SELECT id, name FROM structure WHERE parent_id = ? AND visibility = 1 ORDER BY name");
        $stmt->execute([1]);
        $structure_units = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $structure_error = 'Ошибка при загрузке структурных единиц';
    }
}
// Получаем список area_name из таблицы area
$areas = [];
$area_error = '';

try {
    $stmt = $pdo->prepare("SELECT id, area_name FROM area ORDER BY id");
    $stmt->execute();
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $area_error = 'Ошибка при загрузке данных из таблицы area';
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АРМ — Справочник телефонных абонентов предприятия</title>
    <!-- <link rel="stylesheet" href="../css/department.css" /> -->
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
        .container-fluid {
            margin: 0 auto;
            padding: 20px;
        }
        .structure-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
            align-items: center; /* Выравнивание по вертикали */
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
            align-items: center; /* Вертикальное выравнивание пунктов меню */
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
        .user-actions {
            text-align: right;
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 1px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stats-number {
            font-size: 1.5em;
            font-weight: bold;
            color: #2a5298;
            margin: 10px 0;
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
            text-align: center;
        }
        .btn:hover {
            background: #1e3c72;
        }
        .login-link {
            background: #4CAF50;
        }
        .login-link:hover {
            background: #388E3C;
        }

        .structure-link {
            display: block;
            padding: 4px 7px;
            color: #333;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .structure-link:hover {
            background: #e3f2fd;
            color: #2a5298;
            transform: translateX(5px);
        }

        .structure-link:focus {
            outline: 2px solid #2a5298;
            outline-offset: 2px;
        }
        .structure-list {
            list-style-type: none;
            padding-left: 0;
        }
        .structure-item {
            padding: 8px 11px;
            margin-bottom: 4px;
            background: #f8f9fa;
            border-left: 4px solid #2a5298;
            border-radius: 0 4px 4px 0;
        }
        .structure-title {
            font-size: 1.2em;
            margin-bottom: 20px;
            color: #2a5298;
        }
        .structure-prompt {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: #e3f2fd;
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
        .alert {
            padding: 15px;
            margin: 20px auto;
            max-width: 800px;
            border-radius: 4px;
            text-align: center;
        }
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .dashboard {
                grid-template-columns: 1fr;
            }
            nav ul {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">АРМ</div>
            <nav>
                <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                    <form id="globalSearchForm" style="display: flex; gap: 5px; flex: 1; max-width: 400px;">
                        <input
                        type="text"
                        id="globalPhoneSearch"
                        placeholder="Поиск по номеру телефона (по всей базе)..."
                        style="flex: 1; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;"
                        >
                        <button
                        type="submit"
                        style="padding: 8px 16px; background: #2a5298; color: white; border: none; border-radius: 4px; cursor: pointer;"
                        >
                        Найти
                    </button>
                </form>
                <ul style="list-style: none; display: flex; gap: 15px; margin: 0; padding: 0;">
                    <!-- Остальные пункты меню остаются как есть -->
                    <?php if (is_logged_in()): ?>
                        <li><a href="../index.php">Справочник абонентов</a></li>
                        <li><a href="../logs/admin_logs.php">Журнал действий</a></li>
                        <li><a href="../contacts/contacts.php">Редактировать имена абонентов</a></li>
                        <li><a href="../structure/structure_edit.php">Редактировать структуру</a></li><li>
                            <?php if (is_admin()): ?>
                                <li><a href="../admin/dashboard_admin.php">Управление пользователями</a></li>
                            <?php endif; ?>
                            <li><a href="../logout.php">Выйти</a></li>
                        <?php else: ?>
                            <!-- <li><a href="../catalog/department.php?department=1">Стуктурный вид</a></li> -->

                            <li><a href="../login.php" class="btn login-link">Войти в АРМ</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>

        </div>
    </header>

    <?php
if (is_logged_in()) { // Функция из auth.php
    $user_login = $_SESSION['user_login'];
    ?>
    <div class="container-fluid">
        <h1>Добро пожаловать в панель администратора</h1>
        <p style="margin-bottom: 30px;">
            Здесь вы можете найти контактные данные сотрудников предприятия.
            Видимые абоненты отсортированы по структурным подразделениям.
        </p>

        <div class="dashboard">
            <!-- Новые карточки для area_name -->
    <?php if ($area_error): ?>
        <!-- Если произошла ошибка при загрузке данных -->
        <div class="card alert alert-danger">
            <h3>Ошибка</h3>
            <p><?php echo htmlspecialchars($area_error); ?></p>
        </div>
    <?php elseif (empty($areas)): ?>
        <!-- Если данных нет -->
        <div class="card alert alert-warning">
            <h3>Информация</h3>
            <p>Данные о кроссовых журналах отсутствуют.</p>
        </div>
    <?php else: ?>
        <!-- Выводим карточки для каждого area_name -->
        <?php foreach ($areas as $area): ?>
            <div class="card">
                <!-- <h3>Кроссовый журнал</h3> -->
                <div class="stats-number">
                    <a href="../area/view.php?id=<?php echo (int)$area['id']; ?>"
               class="structure-link"
               style="text-decoration: none;">
                <?php echo htmlspecialchars($area['area_name']); ?>
            </a>
        </div>
                <!-- <p>ID: <?php echo (int)$area['id']; ?></p> -->
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
        </div>

        <div class="dashboard">
            <div class="card">
                <h3>Пользователь</h3>
                <div class="stats-number"><?php echo $user_login; ?></div>
                <?php if (is_admin()): ?>
                    <p>Администратор</p>
                <?php else: ?>
                    <p>Пользователь</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Общая статистика</h3>
                <div class="stats-number"><?php echo $total_contacts_not_v; ?></div>
                <p>Абонентов не доступных для просмотра в справочнике</p>
            </div>

            <div class="card">
                <h3>Быстрый доступ</h3>
                <a href="../index.php" class="btn">Открыть справочник абонентов</a>
            </div>

            <div class="card">
                <h3>Информация</h3>
                <p>Для доступа к административным функциям.</p>
                <?php if (!is_admin()): ?>
                    <p style="margin-top: 15px;">
                        <a href="../login.php" class="btn login-link">Войдите в систему</a>
                    </p>
                <?php endif; ?>
            </div>



            <div class="card">
                <h3>Общая статистика</h3>
                <div class="stats-number"><?php echo $total_contacts; ?></div>
                <p>Видимых абонентов в справочнике</p>
            </div>

            <div class="card">
                <h3>Общая статистика</h3>
                <div class="stats-number"><?php echo $total_contacts_not_v; ?></div>
                <p>Абонентов не доступных для просмотра в справочнике</p>
            </div>

        </div>


        <div style="margin-top: 40px; background: white; padding: 20px; border-radius: 8px;">
            <h3>Как пользоваться справочником:</h3>
            <ol style="padding-left: 20px;">
                <li>Перейдите в <a href="contacts.php">справочник абонентов</a>, чтобы увидеть список контактов.</li>
                <li>Используйте поиск и фильтрацию для быстрого нахождения нужного абонента.</li>
                <li><?php if (is_logged_in()): ?>
                Авторизованные пользователи могут также управлять данными через <a href="admin/dashboard_admin.php">панель администратора</a>.
            <?php else: ?>
                Для доступа к функциям управления данными войдите в систему.
                <?php endif; ?></li>
            </ol>
        </div>
    </div>
    <?php
} else {
    // Контент для неавторизованных пользователей — список структурных единиц в виде ссылок
    ?>

    <?php
}
?>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>
<script>
    document.getElementById('globalSearchForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const searchQuery = document.getElementById('globalPhoneSearch').value.trim();

        if (!searchQuery) {
            alert('Введите номер телефона для поиска');
            return;
        }

        try {
            console.log('Отправляем запрос на поиск:', searchQuery);
            const response = await fetch('../catalog/search_handler.php?phone=' + encodeURIComponent(searchQuery));
            const data = await response.json();

            console.log('Ответ сервера:', data);

            if (data.success && data.root_department_id) {
                console.log('Переходим на department.php с корневым ID:', data.root_department_id);
                window.location.href = '../catalog/department.php?department=' +
                data.root_department_id+'&successor_department_id='+data.department_id + '&highlight=' + encodeURIComponent(searchQuery);
            } else if (data.success && data.department_id) {
                    // Если корневое не найдено, показываем текущее подразделение
                window.location.href = '../catalog/department.php?department=' +
                data.department_id + '&highlight=' + encodeURIComponent(searchQuery);
            } else {
                alert(data.message || 'Абонент с номером "' + searchQuery + '" не найден.');
            }
        } catch (error) {
            console.error('Ошибка поиска:', error);
            alert('Произошла ошибка при поиске. Проверьте консоль для деталей.');
        }
    });
</script>
</body>
</html>

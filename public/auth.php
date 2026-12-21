<?php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['admin'] === 1;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        echo 'Доступ запрещён';
        exit;
    }
}

function logout() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

/**
 * Аутентификация пользователя
 * @param PDO $pdo Подключение к базе данных
 * @param string $login Введённый логин
 * @param string $password Введённый пароль
 * @return bool Успешность авторизации
 */
function authenticate_user($pdo, $login, $password) {
    // Получаем пользователя по логину
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // Успешная авторизация
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_login'] = $user['login'];
        $_SESSION['admin'] = $user['admin'];
        return true;
    }
    return false;
}
/**
 * Записывает действие администратора в журнал
 *
 * @param string $action_type Тип действия ('delete', 'edit', 'add')
 * @param int|null $contact_id ID контакта (если применимо)
 * @param array|null $old_data Старые данные (для редактирования)
 * @param array|null $new_data Новые данные (для добавления/редактирования)
 */
function log_admin_action($action_type, $contact_id = null, $old_data = null, $new_data = null) {
    global $pdo;

    // Проверяем авторизацию — логируем только для авторизованных пользователей
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    try {
        $sql = "INSERT INTO admin_logs
            (user_id, action_type, contact_id, old_data, new_data, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        // Получаем данные о пользователе и запросе
        $user_id = (int)$_SESSION['user_id'];
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Очищаем данные перед сериализацией
        $old_data_serialized = null;
        $new_data_serialized = null;

        if ($old_data !== null) {
            // Удаляем потенциально опасные поля перед логированием
            $safe_old_data = array_filter($old_data, function($key) {
                return !in_array($key, ['password', 'passwd']);
            }, ARRAY_FILTER_USE_KEY);
            $old_data_serialized = json_encode($safe_old_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        if ($new_data !== null) {
            $safe_new_data = array_filter($new_data, function($key) {
                return !in_array($key, ['password', 'passwd']);
            }, ARRAY_FILTER_USE_KEY);
            $new_data_serialized = json_encode($safe_new_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        $stmt->execute([
            $user_id,
            $action_type,
            $contact_id,
            $old_data_serialized,
            $new_data_serialized,
            $ip_address,
            $user_agent
        ]);
    } catch (PDOException $e) {
        // Логируем ошибку в файл для отладки
        error_log('Ошибка записи в журнал действий: ' . $e->getMessage() .
            ' | Action: ' . $action_type .
            ' | User ID: ' . $user_id);
    }
}
?>
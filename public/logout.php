<?php
/**
 * Файл для выхода пользователя из системы
 * Очищает сессию и перенаправляет на страницу входа
 */

// Начинаем или возобновляем сессию
session_start();

// Получаем информацию о текущем пользователе перед очисткой сессии (для логирования, если нужно)
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$current_login = isset($_SESSION['login']) ? $_SESSION['login'] : 'unknown';

// Очищаем все данные сессии
session_unset();
session_destroy();

// Дополнительно удаляем сессионный cookie, если он был установлен
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Логирование выхода (опционально)
// Если требуется записывать в лог факт выхода, раскомментируйте и настройте блок ниже:
/*
require_once 'config/database.php';
try {
    $stmt = $pdo->prepare("
        INSERT INTO logs (table_name, record_id, action, user_id, change_date)
        VALUES ('users', ?, 'LOGOUT', ?, NOW())
    ");
    $stmt->execute([$current_user_id, $current_user_id]);
} catch (PDOException $e) {
    // В реальной системе сюда можно добавить запись в файл логов
    // error_log('Ошибка при записи лога выхода: ' . $e->getMessage());
}
*/

// Перенаправляем пользователя на страницу входа
//
header('Location: index.php');
//header('Location: login.php');
exit;
?>

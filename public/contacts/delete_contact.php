<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

// Проверяем авторизацию
if (!is_logged_in() || !is_admin()) {
    // $error = 'Ошибка при загрузке контактов: ';
    header('Location: ../login.php');
    exit;
}
// Получаем ID контакта
$contact_id = $_POST['contact_id'] ?? 0;

if ($contact_id <= 0) {
    $_SESSION['error'] = 'Некорректный ID контакта';
    header('Location: contacts.php');
    exit;
}

try {
    // Получаем данные контакта перед удалением (для логирования)
    $get_sql = "SELECT * FROM ncatalog WHERE id = ?";
    $get_stmt = $pdo->prepare($get_sql);
    $get_stmt->execute([$contact_id]);
    $contact_data = $get_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contact_data) {
        $_SESSION['error'] = 'Контакт не найден';
        header('Location: contacts.php');
        exit;
    }

    // Удаляем контакт
    $delete_sql = "DELETE FROM ncatalog WHERE id = ?";
    $delete_stmt = $pdo->prepare($delete_sql);
    $result = $delete_stmt->execute([$contact_id]);

    if ($result) {
        // Записываем в журнал действий
        log_admin_action('delete', $contact_id, $contact_data);
        $_SESSION['success'] = 'Контакт успешно удалён';
    } else {
        $_SESSION['error'] = 'Ошибка при удалении контакта';
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Ошибка базы данных: ' . $e->getMessage();
}

header('Location: contacts.php');
exit;
?>

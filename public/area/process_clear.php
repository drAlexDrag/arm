<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';

// Проверка авторизации
if (!is_logged_in()) {
    header('Location: ../login.php');
    exit;
}

// Подключение к БД
require_once '../config/database.php';

// Получаем данные из формы
$kross_id = $_POST['kross_id'] ?? null;
$type_id = $_POST['type_id'] ?? null;
$comment = $_POST['comment'] ?? null;

if (!$kross_id || !$type_id) {
    $error_msg = 'Не все данные указаны';
    header('Location: ../area/clear_record.php?id=' . $kross_id . '&error=' . urlencode($error_msg));
    exit;
}

try {
    // Выполняем обновление записи
    $stmt = $pdo->prepare("
        UPDATE krossdata
        SET
            type_id = ?,
            ncatalog_id = 3000,
            -- комментарий остаётся без изменений
            comment = ?
        WHERE id = ?
    ");
    $result = $stmt->execute([$type_id, $comment, $kross_id]);

    if ($result) {
        // Успешное обновление — перенаправляем обратно на clear_record.php с сообщением об успехе
        $success_msg = 'Запись успешно очищена';
        header('Location: ../area/clear_record.php?id=' . $kross_id . '&success=' . urlencode($success_msg));
    } else {
        $error_msg = 'Ошибка при очистке записи';
        header('Location: ../area/clear_record.php?id=' . $kross_id . '&error=' . urlencode($error_msg));
    }
} catch (PDOException $e) {
    $error_msg = 'Ошибка базы данных: ' . $e->getMessage();
    header('Location: ../area/clear_record.php?id=' . $kross_id . '&error=' . urlencode($error_msg));
}
exit;
?>

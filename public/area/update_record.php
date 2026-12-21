<?php
// Подключение к БД
require_once '../config/database.php';


// Получаем данные из формы
$kross_id = $_POST['kross_id'] ?? null;
$raspred_id = $_POST['raspred_id'] ?? null;
$type_id = $_POST['type_id'] ?? null;
$comment = $_POST['comment'] ?? '';
$ncatalog_id = $_POST['ncatalog_id'] ?? null; // ID абонента из ncatalog

if (!$kross_id) {
    die("ID записи не указан.");
}

try {
    // Начинаем транзакцию
    $pdo->beginTransaction();

    // Если выбран абонент из списка (есть ncatalog_id), используем его данные
    if ($ncatalog_id) {
        // Проверяем существование абонента в ncatalog
        $stmt = $pdo->prepare("
            SELECT ncatalog_number, ncatalog_name
            FROM ncatalog
            WHERE id = ?
        ");
        $stmt->execute([$ncatalog_id]);
        $abonent = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$abonent) {
            throw new Exception("Выбранный абонент не найден в базе данных. Выберите другой номер из списка.");
        }

        // Обновляем запись, используя данные из ncatalog
        $stmt = $pdo->prepare("
            UPDATE krossdata
            SET
                ncatalog_id = ?,
                raspred_id = ?,
                type_id = ?,
                comment = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $ncatalog_id,
            $raspred_id,
            $type_id,
            $comment,
            $kross_id
        ]);
    } else {
        // Режим ручного ввода — разрешаем только если уже есть связь с ncatalog
        // (т. е. редактируем существующую запись без смены абонента)

        $phone = $_POST['phone'] ?? '';
        $name = $_POST['name'] ?? '';

        // Ищем абонента по номеру телефона (только существующий)
        $stmt = $pdo->prepare("
            SELECT id
            FROM ncatalog
            WHERE ncatalog_number = ?
        ");
        $stmt->execute([$phone]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Если номер существует — используем его ID
            $ncatalog_id = $existing['id'];

            $stmt = $pdo->prepare("
                UPDATE krossdata
                SET
                    ncatalog_id = ?,
            raspred_id = ?,
            type_id = ?,
            comment = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $ncatalog_id,
                $raspred_id,
                $type_id,
                $comment,
                $kross_id
            ]);
        } else {
            // Если номер не найден — запрещаем сохранение
            throw new Exception(
                "Номер телефона '$phone' не найден в базе абонентов. " .
                "Выберите номер из выпадающего списка."
            );
        }
    }

    // Завершаем транзакцию
    $pdo->commit();

    // Перенаправляем обратно с сообщением об успехе
    header("Location: edit_record.php?id=$kross_id&success=1");
    exit;

} catch (Exception $e) {
    // Откатываем транзакцию при ошибке
    $pdo->rollBack();

    // Перенаправляем с сообщением об ошибке
    $error = urlencode($e->getMessage());
    header("Location: edit_record.php?id=$kross_id&error=$error");
    exit;
}
?>

<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';

// Проверяем авторизацию
if (!is_logged_in()) {
    header('Location: ../login.php');
    exit;
}

$contact_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Загрузка данных контакта
try {
    $stmt = $pdo->prepare("SELECT * FROM ncatalog WHERE id = ?");
    $stmt->execute([$contact_id]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);

    // Перед обновлением получаем старые данные
$old_sql = "SELECT * FROM ncatalog WHERE id = ?";
$old_stmt = $pdo->prepare($old_sql);
$old_stmt->execute([$contact_id]);
$old_data = $old_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contact) {
        $error = 'Контакт не найден';
    }
} catch (PDOException $e) {
    $error = 'Ошибка при загрузке контакта: ' . $e->getMessage();
}

// Обработка формы сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    try {
        $name = trim($_POST['name']);
        $number = trim($_POST['number']);
        $cabinet = trim($_POST['cabinet']);
        // $structure_id = (int)$_POST['structure_id'];
        $visibility = isset($_POST['visibility']) ? (int)$_POST['visibility'] : 1; // по умолчанию — видимый

        if (empty($name) || empty($number)) {
            $error = 'Имя и номер телефона обязательны для заполнения';
        } else {
            // Формируем массив новых данных для логирования
            $new_contact_data = [
                'ncatalog_name' => $name,
                'ncatalog_number' => $number,
                'ncatalog_cabinet' => $cabinet,
                // 'structure_id' => $structure_id,
                'visibility' => $visibility
            ];
            $stmt = $pdo->prepare("
                UPDATE ncatalog
                SET ncatalog_name = ?, ncatalog_number = ?, ncatalog_cabinet = ?, visibility = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $number, $cabinet, $visibility, $contact_id]);

            $success = 'Контакт успешно обновлён';
            // Обновляем данные после сохранения
            $contact['ncatalog_name'] = $name;
            $contact['ncatalog_number'] = $number;
            $contact['ncatalog_cabinet'] = $cabinet;
            // $contact['structure_id'] = $structure_id;
            $contact['visibility'] = $visibility;
        }
        // После успешного обновления добавляем запись в журнал
log_admin_action('edit', $contact_id, $old_data, $new_contact_data);
    } catch (PDOException $e) {
        $error = 'Ошибка при сохранении: ' . $e->getMessage();
    }
}

// Получаем список подразделений для выпадающего списка
try {
    $stmt = $pdo->query("SELECT id, name FROM structure ORDER BY name");
    $structures = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Ошибка при загрузке подразделений: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование абонента</title>
    <style>
        /* Используем те же стили, что и в contacts.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 30px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { display: inline-block; padding: 12px 24px; background: #2a5298; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; transition: background 0.3s; }
        .btn:hover { background: #1e3c72; }
        .alert-danger { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Редактирование абонента</h1>

        <?php if (isset($error)): ?>
            <div class="alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($contact && !$error): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Имя абонента *</label>
                    <input type="text" id="name" name="name"
                    value="<?php echo htmlspecialchars($contact['ncatalog_name'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label for="number">Номер телефона *</label>
                    <input type="text" id="number" name="number"
                    value="<?php echo htmlspecialchars($contact['ncatalog_number'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label for="cabinet">Помещение</label>
                    <input type="text" id="cabinet" name="cabinet"
                    value="<?php echo htmlspecialchars($contact['ncatalog_cabinet'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="visibility">Видимость контакта</label>
                    <select id="visibility" name="visibility">
                        <option value="1" <?php echo ($contact['visibility'] ?? 1) == 1 ? 'selected' : ''; ?>>
                            Видимый
                        </option>
                        <option value="0" <?php echo ($contact['visibility'] ?? 1) == 0 ? 'selected' : ''; ?>>
                            Скрытый
                        </option>
                    </select>
                </div>

               <!--  <div class="form-group">
                    <label for="structure_id">Подразделение</label>
                    <select id="structure_id" name="structure_id">
                <option value="0">Не указано</option>
                <?php foreach ($structures as $structure): ?>
                    <option value="<?php echo (int)$structure['id']; ?>"
                        <?php echo ($contact['structure_id'] ?? 0) == $structure['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($structure['name']); ?>
            </option>
                <?php endforeach; ?>
            </select>
                </div> -->

                <input type="hidden" name="save" value="1">

                <button type="submit" class="btn">Сохранить изменения</button>
                <a href="contacts.php" class="btn" style="background: #6c757d; margin-left: 10px;">
                    Вернуться к списку
                </a>
            </form>
        <?php else: ?>
            <p>Не удалось загрузить контакт для редактирования.</p>
            <a href="contacts.php" class="btn" style="background: #6c757d;">
                Вернуться к списку абонентов
            </a>
        <?php endif; ?>
    </div>
</body>
</html>

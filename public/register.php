<?php
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Валидация
    if (empty($login) || empty($password) || empty($confirm_password)) {
        $error = 'Заполните все поля';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } else {
        // Хеширование пароля
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (login, password) VALUES (?, ?)");
            $stmt->execute([$login, $hashed_password]);
            $success = 'Пользователь успешно зарегистрирован';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Дубликат логина
                $error = 'Пользователь с таким логином уже существует';
            } else {
                $error = 'Ошибка при регистрации';
            }
        }
    }
}
?>
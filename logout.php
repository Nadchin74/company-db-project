<?php
// Завжди запускаємо сесію, щоб мати до неї доступ
session_start();

// Знищуємо всі дані сесії
$_SESSION = [];

// Якщо використовуються сесійні cookies, видаляємо і їх
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Фінально, знищуємо сесію на сервері
session_destroy();

// Перенаправляємо користувача на сторінку входу
header("Location: login.php");
exit;
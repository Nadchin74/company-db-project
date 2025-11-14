<?php

?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Адмін-панель - Облік Працівників</title>
    <!-- Підключаємо наш файл стилів -->
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav class="container">
            <h1><a href="admin_panel.php">Панель Адміністратора</a></h1>
            <ul>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Якщо користувач увійшов, показуємо посилання "Вихід" -->
                    <li><span>Вітаємо, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span></li>
                    <li><a href="logout.php" class="btn-logout">Вихід</a></li>
                <?php else: ?>
                    <!-- Якщо ні - посилання на Вхід та Реєстрацію -->
                    <li><a href="login.php">Вхід</a></li>
                    <li><a href="register.php">Реєстрація</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    
    <main class="container">
        
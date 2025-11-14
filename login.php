<?php
require_once 'config.php';

$error_message = '';
$success_message = '';

// Перевіряємо, чи є повідомлення про успішну реєстрацію
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    // Видаляємо повідомлення, щоб воно не з'являлося знову
    unset($_SESSION['success_message']);
}

// Якщо користувач вже залогінений, відправляємо його в адмінку
if (isset($_SESSION['user_id'])) {
    header('Location: admin_panel.php');
    exit;
}

// Перевіряємо, чи форма була відправлена
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error_message = "Будь ласка, введіть логін та пароль.";
    } else {
        
        try {
            // 1. Шукаємо користувача за логіном
            $sql = "SELECT * FROM users WHERE username = :username";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();
            
            // 2. Перевіряємо, чи користувача знайдено І чи пароль вірний
            // password_verify() порівнює введений пароль з хешем у базі даних
            if ($user && password_verify($password, $user['password'])) {
                
                // 3. Зберігаємо дані користувача в сесію
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                // 4. Перенаправляємо на захищену адмін-панель
                header("Location: admin_panel.php");
                exit;
                
            } else {
                // 5. Помилка - або логін, або пароль невірні
                $error_message = "Невірний логін або пароль.";
            }
            
        } catch (PDOException $e) {
            $error_message = "Помилка входу: " . $e->getMessage();
        }
    }
}

// Підключаємо шапку сайту
include 'header.php';
?>

<div class="auth-container">
    <div class="form-section auth-form">
        <h2>Вхід в систему</h2>
        
        <!-- Повідомлення про успіх (після реєстрації) -->
        <?php if ($success_message): ?>
            <div class="message success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <!-- Повідомлення про помилки -->
        <?php if ($error_message): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Ім'я користувача (логін):</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn-submit">Увійти</button>
        </form>
        <p class="auth-switch">Немає акаунту? <a href="register.php">Зареєструватися</a></p>
    </div>
</div>

<?php
// Підключаємо підвал сайту
include 'footer.php';
?>
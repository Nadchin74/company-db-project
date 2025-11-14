<?php
require_once 'config.php';

$error_message = '';
$success_message = '';

// Перевіряємо, чи форма була відправлена
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Отримуємо дані з форми
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    
    // Валідація (перевірки)
    if (empty($username) || empty($email) || empty($password) || empty($password_confirm)) {
        $error_message = "Будь ласка, заповніть всі поля.";
    } elseif ($password !== $password_confirm) {
        $error_message = "Паролі не збігаються.";
    } elseif (strlen($password) < 6) {
        $error_message = "Пароль має бути не менше 6 символів.";
    } else {
        
        try {
            // 1. Перевірка, чи не існує вже такий email або username
            $sql_check = "SELECT * FROM users WHERE username = :username OR email = :email";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([':username' => $username, ':email' => $email]);
            $existing_user = $stmt_check->fetch();
            
            if ($existing_user) {
                $error_message = "Користувач з таким логіном або email вже існує.";
            } else {
                
                // 2. Все добре, хешуємо пароль
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // 3. Вставляємо нового користувача в БД
                $sql_insert = "INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)";
                $stmt_insert = $pdo->prepare($sql_insert);
                
                $stmt_insert->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':password' => $hashed_password,
                    ':role' => 'user' // За замовчуванням всі нові - 'user'
                ]);
                
                // 4. Перенаправляємо на сторінку логіну з повідомленням про успіх
                $_SESSION['success_message'] = "Ви успішно зареєстровані! Тепер можете увійти.";
                header("Location: login.php");
                exit;
            }
            
        } catch (PDOException $e) {
            $error_message = "Помилка реєстрації: " . $e->getMessage();
        }
    }
}

// Підключаємо шапку сайту
include 'header.php';
?>

<div class="auth-container">
    <div class="form-section auth-form">
        <h2>Реєстрація</h2>
        
        <!-- Виводимо повідомлення про помилки -->
        <?php if ($error_message): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="username">Ім'я користувача (логін):</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль (мін. 6 символів):</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="password_confirm">Підтвердіть пароль:</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
            
            <button type="submit" class="btn-submit">Зареєструватися</button>
        </form>
        <p class="auth-switch">Вже маєте акаунт? <a href="login.php">Увійти</a></p>
    </div>
</div>

<?php
// Підключаємо підвал сайту
include 'footer.php';
?>
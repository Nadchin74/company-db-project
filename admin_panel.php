<?php
// 1. Підключаємо конфігурацію і запускаємо сесію
require_once 'config.php';

// 2. ЗАХИСТ СТОРІНКИ
// Перевіряємо, чи користувач увійшов в систему.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit; 
}

// 3. ЛОГІКА ОБРОБКИ ФОРМИ
$success_message = '';
$error_message = '';

// Перевіряємо, чи є повідомлення з edit_employee.php
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Видаляємо, щоб не з'являлось знову
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- Форма додавання працівника ---
    if (isset($_POST['add_employee'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $hire_date = $_POST['hire_date'];
        $salary = $_POST['salary'];
        $department_id = $_POST['department_id'];
        $position_id = $_POST['position_id'];

        if (empty($first_name) || empty($last_name) || empty($email) || empty($hire_date) || empty($salary)) {
            $error_message = "Будь ласка, заповніть всі обов'язкові поля.";
        } else {
            try {
                $sql = "INSERT INTO employees (first_name, last_name, email, hire_date, salary, department_id, position_id)
                        VALUES (:first_name, :last_name, :email, :hire_date, :salary, :department_id, :position_id)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':first_name' => $first_name,
                    ':last_name' => $last_name,
                    ':email' => $email,
                    ':hire_date' => $hire_date,
                    ':salary' => $salary,
                    ':department_id' => $department_id,
                    ':position_id' => $position_id
                ]);
                $success_message = "Працівника успішно додано!";
            } catch (PDOException $e) {
                $error_message = "Помилка додавання працівника: " . $e->getMessage();
            }
        }
    }
    
    // --- Форма додавання відділу ---
    elseif (isset($_POST['add_department'])) {
        $dep_name = trim($_POST['department_name']);
        if (empty($dep_name)) {
            $error_message = "Назва відділу не може бути порожньою.";
        } else {
            try {
                $sql = "INSERT INTO departments (name) VALUES (:name)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':name' => $dep_name]);
                $success_message = "Відділ '$dep_name' успішно додано!";
            } catch (PDOException $e) {
                $error_message = "Помилка додавання відділу: " . $e->getMessage();
            }
        }
    }
    
    // --- Форма додавання посади ---
    elseif (isset($_POST['add_position'])) {
        $pos_title = trim($_POST['position_title']);
        if (empty($pos_title)) {
            $error_message = "Назва посади не може бути порожньою.";
        } else {
            try {
                $sql = "INSERT INTO positions (title) VALUES (:title)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':title' => $pos_title]);
                $success_message = "Посаду '$pos_title' успішно додано!";
            } catch (PDOException $e) {
                $error_message = "Помилка додавання посади: " . $e->getMessage();
            }
        }
    }
}


// 4. ЛОГІКА ОТРИМАННЯ ДАНИХ ДЛЯ СТОРІНКИ

// Отримуємо список відділів
try {
    $stmt_deps = $pdo->query("SELECT id, name FROM departments");
    $departments = $stmt_deps->fetchAll();
} catch (PDOException $e) {
    die("Не вдалося завантажити відділи: " . $e->getMessage());
}

// Отримуємо список посад
try {
    $stmt_pos = $pdo->query("SELECT id, title FROM positions");
    $positions = $stmt_pos->fetchAll();
} catch (PDOException $e) {
    die("Не вдалося завантажити посади: " . $e->getMessage());
}

// Отримуємо повний список працівників
try {
    $sql_select = "SELECT e.id, e.first_name, e.last_name, e.email, e.hire_date, e.salary, d.name AS department, p.title AS position
                   FROM employees e
                   JOIN departments d ON e.department_id = d.id
                   JOIN positions p ON e.position_id = p.id";
    
    $stmt_employees = $pdo->query($sql_select);
    $employees = $stmt_employees->fetchAll();
} catch (PDOException $e) {
    die("Не вдалося завантажити список працівників: " . $e->getMessage());
}


// 5. ВІДОБРАЖЕННЯ СТОРІНКИ (HTML)
include 'header.php';
?>

<!-- Повідомлення про успіх або помилку -->
<?php if ($success_message): ?>
    <div class="message success"><?php echo $success_message; ?></div>
<?php endif; ?>
<?php if ($error_message): ?>
    <div class="message error"><?php echo $error_message; ?></div>
<?php endif; ?>


<!-- Секції: Управління Відділами та Посадами -->
<div class="admin-grid">
    
    <!-- Колонка 1: Відділи -->
    <div class="admin-column">
        <!-- Форма додавання відділу -->
        <div class="form-section admin-form-small">
            <h2>Додати відділ</h2>
            <form action="admin_panel.php" method="POST">
                <input type="hidden" name="add_department" value="1">
                <div class="form-group">
                    <label for="department_name">Назва відділу:</label>
                    <input type="text" id="department_name" name="department_name" required>
                </div>
                <button type="submit" class="btn-submit">Додати</button>
            </form>
        </div>
        
        <!-- Таблиця відділів -->
        <div class="table-section admin-table-small">
            <h3>Список відділів</h3>
            <table class="employee-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Назва</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $dep): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($dep['id']); ?></td>
                            <td><?php echo htmlspecialchars($dep['name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Колонка 2: Посади -->
    <div class="admin-column">
        <!-- Форма додавання посади -->
        <div class="form-section admin-form-small">
            <h2>Додати посаду</h2>
            <form action="admin_panel.php" method="POST">
                <input type="hidden" name="add_position" value="1">
                <div class="form-group">
                    <label for="position_title">Назва посади:</label>
                    <input type="text" id="position_title" name="position_title" required>
                </div>
                <button type="submit" class="btn-submit">Додати</button>
            </form>
        </div>
        
        <!-- Таблиця посад -->
        <div class="table-section admin-table-small">
            <h3>Список посад</h3>
            <table class="employee-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Назва</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $pos): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pos['id']); ?></td>
                            <td><?php echo htmlspecialchars($pos['title']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Кінець секцій -->


<!-- Секція 1: Форма додавання нового працівника -->
<div class="form-section">
    <h2>Додати нового працівника</h2>
    <form action="admin_panel.php" method="POST">
        <input type="hidden" name="add_employee" value="1">
        
        <div class="form-grid">
            <div class="form-group">
                <label for="first_name">Ім'я:</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            
            <div class="form-group">
                <label for="last_name">Прізвище:</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="hire_date">Дата найму:</label>
                <input type="date" id="hire_date" name="hire_date" required>
            </div>
            
            <div class="form-group">
                <label for="salary">Зарплата:</label>
                <input type="number" id="salary" name="salary" step="0.01" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="department_id">Відділ:</label>
                <select id="department_id" name="department_id" required>
                    <option value="">Оберіть відділ...</option>
                    <?php foreach ($departments as $dep): ?>
                        <option value="<?php echo htmlspecialchars($dep['id']); ?>">
                            <?php echo htmlspecialchars($dep['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="position_id">Посада:</label>
                <select id="position_id" name="position_id" required>
                    <option value="">Оберіть посаду...</option>
                     <?php foreach ($positions as $pos): ?>
                        <option value="<?php echo htmlspecialchars($pos['id']); ?>">
                            <?php echo htmlspecialchars($pos['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <button type="submit" class="btn-submit">Додати працівника</button>
    </form>
</div>


<!-- Секція 2: Таблиця з працівниками -->
<div class="table-section">
    <h2>Список Працівників</h2>
    <table class="employee-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Ім'я</th>
                <th>Прізвище</th>
                <th>Email</th>
                <th>Дата найму</th>
                <th>Зарплата</th>
                <th>Відділ</th>
                <th>Посада</th>
                <th>Дії</th> <!-- Нова колонка -->
            </tr>
        </thead>
        <tbody>
            <?php if (empty($employees)): ?>
                <tr>
                    <td colspan="9" style="text-align: center;">Працівників ще не додано.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['hire_date']); ?></td>
                        <td><?php echo htmlspecialchars(number_format($row['salary'], 2)); ?></td>
                        <td><?php echo htmlspecialchars($row['department']); ?></td>
                        <td><?php echo htmlspecialchars($row['position']); ?></td>
                        <td class="action-buttons"> <!-- Кнопки дій -->
                            <a href="edit_employee.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit">Ред.</a>
                            
                            <!-- Форма для видалення, щоб було безпечно (POST-запит) -->
                            <!-- Використовуємо onclick для підтвердження -->
                            <form action="delete_employee.php" method="POST" style="display: inline;">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="btn-action btn-delete" 
                                        onclick="return confirm('Ви впевнені, що хочете видалити цього працівника?');">
                                    Вид.
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Підключаємо підвал сайту
include 'footer.php';
?>
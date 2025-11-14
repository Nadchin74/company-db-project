<?php
require_once 'config.php';

// 1. Перевірка сесії
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$message_type = '';
$employee_id = null;
$employee = null;

// 2. Отримання ID працівника з URL
if (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $employee_id = $_GET['id'];
} else {
    // Якщо ID не передано або невірне, повертаємо на адмін-панель
    header("Location: admin_panel.php");
    exit;
}

// 3. Обробка POST-запиту (коли форму збережено або завантажено файл)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // --- A. ОНОВЛЕННЯ ДАНИХ ПРАЦІВНИКА ---
        if (isset($_POST['update_employee'])) {
            $id = $_POST['employee_id'];
            $first_name = $_POST['first_name'];
            $last_name = $_POST['last_name'];
            $email = $_POST['email'];
            $phone_number = $_POST['phone_number'];
            $hire_date = $_POST['hire_date'];
            $salary = $_POST['salary'];
            $department_id = $_POST['department_id'];
            $position_id = $_POST['position_id'];

            // Оновлюємо дані в БД
            $stmt = $pdo->prepare("
                UPDATE employees 
                SET first_name = ?, last_name = ?, email = ?, phone_number = ?, 
                    hire_date = ?, salary = ?, department_id = ?, position_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$first_name, $last_name, $email, $phone_number, $hire_date, $salary, $department_id, $position_id, $id]);
            
            $message = "Дані працівника успішно оновлено!";
            $message_type = "success";
        }

        // --- B. ЗАВАНТАЖЕННЯ НОВОГО ДОКУМЕНТА ---
        if (isset($_POST['upload_document'])) {
            $document_type = $_POST['document_type'];
            
            if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == 0) {
                $file = $_FILES['document_file'];
                $file_name = time() . '_' . basename($file['name']);
                
                // Шлях до папки 'uploads'
                $upload_dir = __DIR__ . '/uploads/';
                $file_path = 'uploads/' . $file_name; // Відносний шлях для БД
                $destination = $upload_dir . $file_name; // Повний шлях для move_uploaded_file

                // Переміщуємо файл
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Зберігаємо в БД
                    $stmt = $pdo->prepare("INSERT INTO employee_documents (employee_id, document_type, file_path) VALUES (?, ?, ?)");
                    $stmt->execute([$employee_id, $document_type, $file_path]);
                    
                    $message = "Документ '$document_type' успішно завантажено.";
                    $message_type = "success";
                } else {
                    $message = "Помилка при переміщенні файлу.";
                    $message_type = "error";
                }
            } else {
                $message = "Помилка завантаження файлу або файл не вибрано.";
                $message_type = "error";
            }
        }

    } catch (PDOException $e) {
        $message = "Помилка! " . $e->getMessage();
        $message_type = "error";
    }
}

// 4. Отримання даних працівника для заповнення форми
try {
    // Завантажуємо дані працівника
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();

    if (!$employee) {
        // Якщо працівника з таким ID не знайдено
        header("Location: admin_panel.php");
        exit;
    }

    // Завантажуємо списки відділів та посад для <select>
    $departments = $pdo->query("SELECT * FROM departments")->fetchAll();
    $positions = $pdo->query("SELECT * FROM positions")->fetchAll();

    // Завантажуємо список документів для цього працівника
    $stmt_docs = $pdo->prepare("SELECT * FROM employee_documents WHERE employee_id = ? ORDER BY upload_date DESC");
    $stmt_docs->execute([$employee_id]);
    $documents = $stmt_docs->fetchAll();

} catch (PDOException $e) {
    die("Помилка при завантаженні даних: " . $e->getMessage());
}

// Перевірка повідомлень з delete_document.php
if(isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Підключаємо шапку сайту
include 'header.php';
?>

<!-- Посилання "Назад" -->
<p><a href="admin_panel.php" style="margin-bottom: 20px; display: inline-block;">&larr; Повернутися до панелі</a></p>

<!-- Блок повідомлень про успіх/помилку -->
<?php if ($message): ?>
    <div class="message <?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Форма редагування -->
<div class="form-section">
    <h2>Редагування працівника: <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h2>
    
    <form action="edit_employee.php?id=<?php echo $employee_id; ?>" method="POST">
        <!-- Приховане поле з ID працівника -->
        <input type="hidden" name="employee_id" value="<?php echo $employee_id; ?>">
        
        <div class="form-grid">
            <div class="form-group">
                <label for="first_name">Ім'я:</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="last_name">Прізвище:</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($employee['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="phone_number">Телефон:</label>
                <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($employee['phone_number']); ?>">
            </div>
            <div class="form-group">
                <label for="hire_date">Дата найму:</label>
                <input type="date" id="hire_date" name="hire_date" value="<?php echo htmlspecialchars($employee['hire_date']); ?>" required>
            </div>
            <div class="form-group">
                <label for="salary">Зарплата (грн):</label>
                <input type="number" step="0.01" id="salary" name="salary" value="<?php echo htmlspecialchars($employee['salary']); ?>" required>
            </div>
            <div class="form-group">
                <label for="department_id">Відділ:</label>
                <select id="department_id" name="department_id" required>
                    <option value="">Оберіть...</option>
                    <?php foreach ($departments as $dep): ?>
                        <option value="<?php echo $dep['id']; ?>" <?php echo ($dep['id'] == $employee['department_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dep['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="position_id">Посада:</label>
                <select id="position_id" name="position_id" required>
                    <option value="">Оберіть...</option>
                    <?php foreach ($positions as $pos): ?>
                        <option value="<?php echo $pos['id']; ?>" <?php echo ($pos['id'] == $employee['position_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($pos['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="update_employee" class="btn btn-submit">Зберегти зміни</button>
        </div>
    </form>
</div>

<!-- НОВА СЕКЦІЯ: Документи Працівника -->
<div class="documents-section">
    <h2>Документи працівника</h2>

    <!-- Форма завантаження -->
    <form action="edit_employee.php?id=<?php echo $employee_id; ?>" method="POST" enctype="multipart/form-data">
        <div class="form-grid" style="gap: 10px;">
            <div class="form-group">
                <label for="document_type">Тип документа:</label>
                <input type="text" id="document_type" name="document_type" placeholder="Напр: Трудова книжка, Паспорт..." required>
            </div>
            <div class="form-group">
                <label for="document_file">Файл:</label>
                <input type="file" id="document_file" name="document_file" required>
            </div>
            <button type="submit" name="upload_document" class="btn" style="align-self: end;">Завантажити</button>
        </div>
    </form>

    <!-- Список завантажених документів -->
    <h3 style="margin-top: 30px;">Завантажені документи:</h3>
    <?php if (empty($documents)): ?>
        <p>У цього працівника ще немає завантажених документів.</p>
    <?php else: ?>
        <ul class="documents-list">
            <?php foreach ($documents as $doc): ?>
                <li>
                    <div class="doc-info">
                        <?php echo htmlspecialchars($doc['document_type']); ?>
                        <span>(<?php echo date('d.m.Y', strtotime($doc['upload_date'])); ?>)</span>
                    </div>
                    <div class="doc-actions">
                        <!-- Посилання для завантаження -->
                        <a href="download_document.php?id=<?php echo $doc['id']; ?>" class="btn-download">Завантажити</a>
                        
                        <!-- Форма для безпечного видалення (через POST) -->
                        <form action="delete_document.php" method="POST" onsubmit="return confirm('Ви впевнені, що хочете видалити цей документ?');">
                            <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                            <input type="hidden" name="employee_id" value="<?php echo $employee_id; ?>">
                            <button type="submit" class="btn-delete">Видалити</Dbutton>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>


<?php
// Підключаємо підвал сайту
include 'footer.php';
?>
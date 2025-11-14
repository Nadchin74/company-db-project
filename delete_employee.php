<?php
require_once 'config.php';

// 1. Перевірка сесії
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. Перевірка, що це POST-запит і ID передано
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['employee_id'])) {
    $employee_id = $_POST['employee_id'];

    try {
        // --- 3. Видалення пов'язаних документів ---
        
        // 3a. Знаходимо всі документи цього працівника
        $stmt_docs = $pdo->prepare("SELECT id, file_path FROM employee_documents WHERE employee_id = ?");
        $stmt_docs->execute([$employee_id]);
        $documents = $stmt_docs->fetchAll();

        if ($documents) {
            foreach ($documents as $doc) {
                // 3b. Видаляємо фізичний файл
                $file_path = __DIR__ . '/' . $doc['file_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            // 3c. Видаляємо записи про документи з БД
            $stmt_delete_docs = $pdo->prepare("DELETE FROM employee_documents WHERE employee_id = ?");
            $stmt_delete_docs->execute([$employee_id]);
        }

        // --- 4. Виконуємо запит на видалення самого працівника ---
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);

        // 5. Встановлюємо повідомлення про успіх
        $_SESSION['message'] = "Працівника (ID: $employee_id) та всі його документи було успішно видалено.";
        $_SESSION['message_type'] = "success";

    } catch (PDOException $e) {
        // 6. Встановлюємо повідомлення про помилку
        // (Наприклад, якщо працівника не можна видалити через обмеження FOREIGN KEY)
        $_SESSION['message'] = "Помилка при видаленні: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
}

// 7. Повертаємо користувача на адмін-панель
header("Location: admin_panel.php");
exit;
?>
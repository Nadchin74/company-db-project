<?php
require_once 'config.php';

// 1. Перевірка сесії
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. Перевірка, що це POST-запит і ID передано
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['document_id'])) {
    $document_id = $_POST['document_id'];
    $employee_id = $_POST['employee_id']; // Потрібно для повернення на правильну сторінку

    try {
        // 3. Спочатку отримуємо шлях до файлу, щоб видалити його
        $stmt = $pdo->prepare("SELECT file_path FROM employee_documents WHERE id = ?");
        $stmt->execute([$document_id]);
        $document = $stmt->fetch();

        if ($document) {
            $file_path = __DIR__ . '/' . $document['file_path'];
            
            // 4. Видаляємо файл з сервера
            if (file_exists($file_path)) {
                unlink($file_path);
            }

            // 5. Видаляємо запис з БД
            $stmt_delete = $pdo->prepare("DELETE FROM employee_documents WHERE id = ?");
            $stmt_delete->execute([$document_id]);

            $_SESSION['message'] = "Документ успішно видалено.";
            $_SESSION['message_type'] = "success";
        }

    } catch (PDOException $e) {
        $_SESSION['message'] = "Помилка при видаленні: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }

    // 6. Повертаємо користувача на сторінку редагування
    header("Location: edit_employee.php?id=" . $employee_id);
    exit;
}

// Якщо щось пішло не так
header("Location: admin_panel.php");
exit;
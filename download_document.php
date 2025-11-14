<?php
require_once 'config.php';

// 1. Перевірка сесії
if (!isset($_SESSION['user_id'])) {
    // Якщо не залогінений, можна або зупинити, або дати доступ, 
    // але для безпеки краще перевіряти.
    die("Доступ заборонено.");
}

// 2. Перевірка ID файлу
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Невірний запит.");
}
$document_id = $_GET['id'];

try {
    // 3. Отримуємо шлях до файлу з БД
    $stmt = $pdo->prepare("SELECT * FROM employee_documents WHERE id = ?");
    $stmt->execute([$document_id]);
    $document = $stmt->fetch();

    if (!$document) {
        die("Файл не знайдено.");
    }

    // 4. Формуємо повний шлях до файлу
    // __DIR__ це поточна директорія (c:/xampp/htdocs/company_db)
    $file_path = __DIR__ . '/' . $document['file_path'];

    if (!file_exists($file_path)) {
        die("Файл не знайдено на сервері.");
    }

    // 5. Віддаємо файл користувачу
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream'); // Тип для "будь-якого файлу"
    header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    
    // Очищуємо буфер виводу
    ob_clean();
    flush();
    
    // Читаємо і віддаємо файл
    readfile($file_path);
    exit;

} catch (PDOException $e) {
    die("Помилка бази даних: " . $e->getMessage());
}
?>
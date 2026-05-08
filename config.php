<?php
// =============================================
// Конфигурация подключения к базе данных
// =============================================

$host = 'localhost';
$dbname = 'ilven_db';
$username = 'root';      // Пользователь БД (для XAMPP - root)
$password = '';          // Пароль БД (для XAMPP - пустая строка)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

// Функция для получения настроек (опционально)
function getSettings($pdo) {
    $settings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch(PDOException $e) {
        // Таблица settings может не существовать - игнорируем
    }
    return $settings;
}

$settings = getSettings($pdo);
?>
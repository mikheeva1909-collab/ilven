<?php
// Установка базы данных для медицинского центра ИльВен

$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Подключаемся без выбора базы данных
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Создаем базу данных
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `ilven_db` CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "✅ База данных 'ilven_db' создана или уже существует<br>";
    
    // Выбираем базу данных
    $pdo->exec("USE `ilven_db`");
    
    // Создаем таблицу appointments
    $sql = "
    CREATE TABLE IF NOT EXISTS `appointments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(255) NOT NULL,
        `phone` varchar(50) NOT NULL,
        `email` varchar(255) DEFAULT NULL,
        `doctor` varchar(255) DEFAULT NULL,
        `service` varchar(255) DEFAULT NULL,
        `date` date DEFAULT NULL,
        `time` varchar(20) DEFAULT NULL,
        `message` text,
        `type` enum('appointment','callback') NOT NULL DEFAULT 'appointment',
        `status` enum('new','processed','canceled') NOT NULL DEFAULT 'new',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_status` (`status`),
        KEY `idx_type` (`type`),
        KEY `idx_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
    ";
    
    $pdo->exec($sql);
    echo "✅ Таблица 'appointments' создана или уже существует<br>";
    
    // Создаем таблицу settings (для настроек)
    $sql_settings = "
    CREATE TABLE IF NOT EXISTS `settings` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `setting_key` varchar(100) NOT NULL,
        `setting_value` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `setting_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
    ";
    
    $pdo->exec($sql_settings);
    echo "✅ Таблица 'settings' создана или уже существует<br>";
    
    // Добавляем начальные настройки
    $insertSettings = "
    INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('site_name', 'ИльВен'),
    ('site_phone', '+7 (937) 167-79-55'),
    ('site_email', 'info@ilven.ru'),
    ('working_hours', 'Пн-Пт: 8:00-19:00, Сб: 8:00-18:00, Вс: 9:00-18:00'),
    ('address', 'с. Чекмагуш, ул. Ленина, 74/а')
    ";
    
    $pdo->exec($insertSettings);
    echo "✅ Настройки добавлены<br>";
    
    echo "<hr>";
    echo "<h3>🚀 Установка завершена успешно!</h3>";
    echo "<p>Теперь вы можете:</p>";
    echo "<ul>";
    echo "<li><a href='index.html'>Перейти на главную страницу</a></li>";
    echo "<li><a href='admin.php'>Войти в админ-панель</a> (логин: admin, пароль: ilven)</li>";
    echo "</ul>";
    
} catch(PDOException $e) {
    die("❌ Ошибка: " . $e->getMessage());
}
?>
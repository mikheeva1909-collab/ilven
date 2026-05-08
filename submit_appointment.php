<?php
// Включаем вывод всех ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Подключение к БД
$host = 'localhost';
$dbname = 'ilven_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка БД: ' . $e->getMessage()]);
    exit;
}

// Получаем данные из POST
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$doctor = trim($_POST['doctor'] ?? '');
$service = trim($_POST['service'] ?? '');
$date = $_POST['date'] ?? null;
$time = $_POST['time'] ?? null;
$message = trim($_POST['message'] ?? '');

// Для отладки - запишем полученные данные в лог
error_log("POST data: " . print_r($_POST, true));

// Валидация
if (empty($name) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Пожалуйста, заполните имя и телефон']);
    exit;
}

if (empty($service)) {
    echo json_encode(['success' => false, 'message' => 'Пожалуйста, выберите услугу']);
    exit;
}

try {
    // Проверяем, существует ли таблица
    $checkTable = $pdo->query("SHOW TABLES LIKE 'appointments'");
    if ($checkTable->rowCount() == 0) {
        // Создаем таблицу, если её нет
        $createTable = "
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
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
        ";
        $pdo->exec($createTable);
    }
    
    $sql = "INSERT INTO appointments (name, phone, email, doctor, service, date, time, message, type, status, created_at) 
            VALUES (:name, :phone, :email, :doctor, :service, :date, :time, :message, 'appointment', 'new', NOW())";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        ':name' => $name,
        ':phone' => $phone,
        ':email' => $email,
        ':doctor' => $doctor,
        ':service' => $service,
        ':date' => $date,
        ':time' => $time,
        ':message' => $message
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => '✅ Заявка принята! Мы свяжемся с вами для подтверждения.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении данных']);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>
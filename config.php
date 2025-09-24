<?php
// Конфигурация базы данных
define('DB_HOST', '78.108.80.33');
define('DB_NAME', 'b157924_calendar');
define('DB_USER', 'u157924_calendar');
define('DB_PASS', 'WXRXMlBX');

// Настройки приложения
define('SITE_NAME', 'Rutina');
define('CITY', 'Kolpino');
define('ADMIN_LOGIN', 'rutina');
define('ADMIN_PASS', '2025');

// Подключение к БД
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

session_start();
?>
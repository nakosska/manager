<?php
// Включаем отображение всех ошибок
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Проверка PHP</h2>";

// Проверяем версию PHP
echo "<p>PHP версия: " . phpversion() . "</p>";

// Проверяем подключение к БД
echo "<h3>Проверка базы данных:</h3>";
try {
    require_once 'config/database.php';
    $db = Database::getInstance()->getConnection();
    echo "<p style='color:green;'>✅ Подключение к БД работает</p>";
    
    // Проверяем таблицы
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Таблиц в БД: " . count($tables) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Ошибка БД: " . $e->getMessage() . "</p>";
}

// Проверяем сессию
echo "<h3>Проверка сессии:</h3>";
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<p style='color:green;'>✅ Вы авторизованы как: {$_SESSION['user_name']} ({$_SESSION['user_role']})</p>";
} else {
    echo "<p style='color:orange;'>⚠️ Вы не авторизованы</p>";
}

// Проверяем наличие файлов
echo "<h3>Проверка файлов:</h3>";
$required_files = [
    'config/database.php',
    'header.php',
    'footer.php',
    'auth.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color:green;'>✅ {$file} - существует</p>";
    } else {
        echo "<p style='color:red;'>❌ {$file} - НЕ НАЙДЕН</p>";
    }
}
?>
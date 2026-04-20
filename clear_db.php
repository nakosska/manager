<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🧹 Очистка базы данных</h2>";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Удаляем и создаем заново базу данных
    $pdo->exec("DROP DATABASE IF EXISTS project_manager");
    echo "<p>✅ Старая база данных удалена</p>";
    
    $pdo->exec("CREATE DATABASE project_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Новая база данных создана</p>";
    
    echo "<h3 style='color:green;'>База данных очищена!</h3>";
    echo "<p>Теперь можно запустить миграцию: <code>php migrate.php</code></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}
?>
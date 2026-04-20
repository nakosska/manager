<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 ИСПРАВЛЕНИЕ БАЗЫ ДАННЫХ</h1>";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS project_manager");
    $pdo->exec("USE project_manager");
    
    // Создаем таблицу users если её нет
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL,
            phone VARCHAR(20),
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Очищаем старых пользователей и добавляем новых с ПРАВИЛЬНЫМИ паролями
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE users");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    $password = password_hash('123', PASSWORD_DEFAULT);
    
    $users = [
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Иван Петров', 'prorab@test.ru', '$password', 'Прораб', '+79991234567')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Анна Смирнова', 'manager@test.ru', '$password', 'Менеджер', '+79995678901')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Алексей Морозов', 'director@test.ru', '$password', 'Директор', '+79996789012')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Елена Соколова', 'buh@test.ru', '$password', 'Бухгалтер', '+79997890123')"
    ];
    
    foreach ($users as $sql) {
        $pdo->exec($sql);
    }
    
    echo "<p style='color:green;'>✅ Пользователи добавлены!</p>";
    
    // Проверяем пароль
    $stmt = $pdo->prepare("SELECT password FROM users WHERE email = 'manager@test.ru'");
    $stmt->execute();
    $hash = $stmt->fetchColumn();
    
    echo "<p>Хеш пароля manager@test.ru: " . substr($hash, 0, 20) . "...</p>";
    
    if (password_verify('123', $hash)) {
        echo "<p style='color:green; font-size: 20px;'>✅✅✅ ПАРОЛЬ РАБОТАЕТ! ВХОД ДОЛЖЕН РАБОТАТЬ!</p>";
    } else {
        echo "<p style='color:red;'>❌ Пароль не работает</p>";
    }
    
    echo "<hr>";
    echo "<h2>✅ ГОТОВО!</h2>";
    echo "<p><a href='login.php' style='font-size: 20px; background: #f97316; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px;'>👉 ПЕРЕЙТИ НА ВХОД 👈</a></p>";
    echo "<p><strong>Логин:</strong> manager@test.ru<br><strong>Пароль:</strong> 123</p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ ОШИБКА: " . $e->getMessage() . "</p>";
}
?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🚑 ЭКСТРЕННОЕ ВОССТАНОВЛЕНИЕ ДОСТУПА</h1>";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Подключение к MySQL</p>";
    
    // Проверяем существование БД
    $stmt = $pdo->query("SHOW DATABASES LIKE 'project_manager'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("CREATE DATABASE project_manager");
        echo "<p>✅ База данных создана</p>";
    }
    
    $pdo->exec("USE project_manager");
    echo "<p>✅ База данных выбрана</p>";
    
    // ВРЕМЕННО ОТКЛЮЧАЕМ ВНЕШНИЕ КЛЮЧИ
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "<p>🔓 Внешние ключи отключены</p>";
    
    // Проверяем таблицу users
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL,
            phone VARCHAR(20),
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
        echo "<p>✅ Таблица users создана</p>";
    }
    
    // Теперь можно очистить таблицу
    $pdo->exec("TRUNCATE TABLE users");
    echo "<p>🧹 Старые пользователи удалены</p>";
    
    // Создаем новых пользователей
    $password = password_hash('123', PASSWORD_DEFAULT);
    
    $users = [
        ['Иван Петров', 'prorab@test.ru', 'Прораб', '+79991234567'],
        ['Анна Смирнова', 'manager@test.ru', 'Менеджер', '+79995678901'],
        ['Алексей Морозов', 'director@test.ru', 'Директор', '+79996789012'],
        ['Елена Соколова', 'buh@test.ru', 'Бухгалтер', '+79997890123']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($users as $user) {
        $stmt->execute($user);
        echo "<p style='color:green;'>✅ Добавлен: {$user[1]} / 123 (роль: {$user[2]})</p>";
    }
    
    // ВКЛЮЧАЕМ ВНЕШНИЕ КЛЮЧИ ОБРАТНО
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<p>🔒 Внешние ключи включены</p>";
    
    // Проверяем, что пользователи добавились
    $stmt = $pdo->query("SELECT id, name, email, role FROM users");
    $all_users = $stmt->fetchAll();
    
    echo "<hr>";
    echo "<h2>📋 Пользователи в базе данных:</h2>";
    echo "<table border='1' cellpadding='5' style='background: white;'>";
    echo "<tr><th>ID</th><th>Имя</th><th>Email</th><th>Роль</th></tr>";
    foreach ($all_users as $u) {
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>{$u['name']}</td>";
        echo "<td>{$u['email']}</td>";
        echo "<td>{$u['role']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Тестируем вход
    echo "<hr>";
    echo "<h2>🔐 ТЕСТ ВХОДА:</h2>";
    
    $test_email = 'manager@test.ru';
    $test_password = '123';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$test_email]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>✅ Пользователь {$test_email} найден в БД</p>";
        
        if (password_verify($test_password, $user['password'])) {
            echo "<p style='color:green; font-size: 18px;'>✅✅✅ ПАРОЛЬ ВЕРНЫЙ! ВХОД ДОЛЖЕН РАБОТАТЬ!</p>";
        } else {
            echo "<p style='color:red;'>❌ Пароль НЕ ПОДХОДИТ! Исправляем...</p>";
            $new_hash = password_hash('123', PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$new_hash, $test_email]);
            echo "<p>✅ Пароль исправлен</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ Пользователь не найден!</p>";
    }
    
    echo "<hr>";
    echo "<h2>✅ ВСЕ ГОТОВО!</h2>";
    echo "<div style='background: #f0f9ff; padding: 20px; border-radius: 10px;'>";
    echo "<p style='font-size: 18px;'><strong>🔑 Данные для входа:</strong></p>";
    echo "<ul style='font-size: 16px;'>";
    echo "<li><b>Менеджер:</b> manager@test.ru / 123</li>";
    echo "<li><b>Прораб:</b> prorab@test.ru / 123</li>";
    echo "<li><b>Директор:</b> director@test.ru / 123</li>";
    echo "<li><b>Бухгалтер:</b> buh@test.ru / 123</li>";
    echo "</ul>";
    echo "</div>";
    echo "<p style='margin-top: 30px;'><a href='login.php' style='font-size: 20px; background: #f97316; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block;'>👉 ПЕРЕЙТИ НА ВХОД 👈</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ ОШИБКА</h2>";
    echo "<p><b>Текст ошибки:</b> " . $e->getMessage() . "</p>";
    echo "<p><b>Код ошибки:</b> " . $e->getCode() . "</p>";
}
?>
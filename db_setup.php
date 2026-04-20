<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 Настройка базы данных</h2>";

$host = 'localhost';
$port = '3306'; // Если поменяли на 3307 - измените здесь
$user = 'root';
$pass = '';

try {
    // Подключаемся БЕЗ выбора БД
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color:green;'>✅ Подключение к MySQL успешно</p>";
    
    // Создаем БД если её нет
    $pdo->exec("CREATE DATABASE IF NOT EXISTS project_manager");
    $pdo->exec("USE project_manager");
    echo "<p style='color:green;'>✅ База данных project_manager готова</p>";
    
    // Удаляем старые таблицы (осторожно!)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $tables = ['users', 'projects', 'tasks', 'task_comments', 'task_photos', 'acts', 'notifications'];
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS $table");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Создаем таблицы
    $sql = "
    CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL,
        phone VARCHAR(20),
        is_active TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        address VARCHAR(300),
        client VARCHAR(200),
        status VARCHAR(20) DEFAULT 'planning',
        progress INT DEFAULT 0,
        budget DECIMAL(15,2) DEFAULT 0,
        spent DECIMAL(15,2) DEFAULT 0,
        deadline DATE,
        manager_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
    );
    
    CREATE TABLE tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        project_id INT NOT NULL,
        assignee_id INT,
        created_by INT,
        deadline DATE,
        status VARCHAR(20) DEFAULT 'todo',
        priority VARCHAR(10) DEFAULT 'medium',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    );
    
    CREATE TABLE task_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        comment TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );
    
    CREATE TABLE task_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        photo_path VARCHAR(500) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );
    
    CREATE TABLE acts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        number VARCHAR(50) NOT NULL,
        date DATE NOT NULL,
        project_id INT NOT NULL,
        sum DECIMAL(15,2) NOT NULL,
        status VARCHAR(20) DEFAULT 'waiting',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
    );
    
    CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(50),
        title VARCHAR(200) NOT NULL,
        message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );
    ";
    
    $pdo->exec($sql);
    echo "<p style='color:green;'>✅ Таблицы созданы</p>";
    
    // Добавляем пользователей
    $password = password_hash('123', PASSWORD_DEFAULT);
    
    $users = [
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Иван Петров', 'prorab@test.ru', '$password', 'Прораб', '+79991234567')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Анна Смирнова', 'manager@test.ru', '$password', 'Менеджер', '+79995678901')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Алексей Морозов', 'director@test.ru', '$password', 'Директор', '+79996789012')",
        "INSERT INTO users (name, email, password, role, phone) VALUES ('Елена Соколова', 'buh@test.ru', '$password', 'Бухгалтер', '+79997890123')"
    ];
    
    foreach ($users as $query) {
        try {
            $pdo->exec($query);
        } catch (Exception $e) {}
    }
    
    echo "<p style='color:green;'>✅ Пользователи добавлены</p>";
    
    // Добавляем тестовые проекты
    $pdo->exec("INSERT INTO projects (name, address, client, budget, deadline, manager_id) VALUES 
        ('ЖК Восход', 'ул. Ленина, 15', 'ООО СтройИнвест', 1500000, '2025-06-01', 2),
        ('Коттедж Берег', 'ул. Береговая, 7', 'Иванов А.А.', 850000, '2025-07-01', 2)");
    
    echo "<p style='color:green;'>✅ Тестовые проекты добавлены</p>";
    
    echo "<hr>";
    echo "<h2>✅ БАЗА ДАННЫХ ГОТОВА!</h2>";
    echo "<p><a href='login.php' style='font-size: 18px; color: blue;'>👉 ПЕРЕЙТИ НА СТРАНИЦУ ВХОДА</a></p>";
    echo "<p>Логин: <b>manager@test.ru</b><br>Пароль: <b>123</b></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red; font-size: 18px;'>❌ ОШИБКА: " . $e->getMessage() . "</p>";
    
    if (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<p><b>Решение:</b> Проверьте пароль MySQL. В XAMPP пароль обычно пустой.</p>";
    } elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
        echo "<p><b>Решение:</b> MySQL не запущен. Запустите MySQL в XAMPP.</p>";
    }
}
?>
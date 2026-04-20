<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>📦 Создание таблиц в базе данных</h2>";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Создаем БД если её нет
    $pdo->exec("CREATE DATABASE IF NOT EXISTS project_manager");
    $pdo->exec("USE project_manager");
    
    echo "<p>✅ База данных выбрана: project_manager</p>";
    
    // Создаем таблицы
    $sql = "
    -- Таблица пользователей
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('Прораб', 'Менеджер', 'Директор', 'Бухгалтер') NOT NULL,
        phone VARCHAR(20),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица проектов
    CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        address VARCHAR(300),
        client VARCHAR(200),
        description TEXT,
        status ENUM('planning', 'active', 'pause', 'completed') DEFAULT 'planning',
        progress INT DEFAULT 0,
        budget DECIMAL(15,2) DEFAULT 0,
        spent DECIMAL(15,2) DEFAULT 0,
        deadline DATE,
        start_date DATE,
        manager_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица задач
    CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        description TEXT,
        project_id INT NOT NULL,
        assignee_id INT,
        created_by INT,
        deadline DATE,
        status ENUM('todo', 'inprogress', 'review', 'done') DEFAULT 'todo',
        priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица актов
    CREATE TABLE IF NOT EXISTS acts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        number VARCHAR(50) NOT NULL,
        date DATE NOT NULL,
        project_id INT NOT NULL,
        sum DECIMAL(15,2) NOT NULL,
        status ENUM('waiting', 'paid', 'cancelled') DEFAULT 'waiting',
        type VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица уведомлений
    CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(50),
        title VARCHAR(200) NOT NULL,
        message TEXT,
        link VARCHAR(500),
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица комментариев
    CREATE TABLE IF NOT EXISTS task_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        comment TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    -- Таблица фотографий
    CREATE TABLE IF NOT EXISTS task_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        photo_path VARCHAR(500) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($sql);
    echo "<p style='color:green;'>✅ Все таблицы созданы!</p>";
    
    // Добавляем тестовых пользователей
    echo "<p>👥 Добавляем пользователей...</p>";
    
    $password = password_hash('123', PASSWORD_DEFAULT);
    
    $users = [
        "INSERT IGNORE INTO users (name, email, password, role, phone) VALUES 
         ('Иван Петров', 'prorab@test.ru', '$password', 'Прораб', '+79991234567')",
        "INSERT IGNORE INTO users (name, email, password, role, phone) VALUES 
         ('Анна Смирнова', 'manager@test.ru', '$password', 'Менеджер', '+79995678901')",
        "INSERT IGNORE INTO users (name, email, password, role, phone) VALUES 
         ('Алексей Морозов', 'director@test.ru', '$password', 'Директор', '+79996789012')",
        "INSERT IGNORE INTO users (name, email, password, role, phone) VALUES 
         ('Елена Соколова', 'buh@test.ru', '$password', 'Бухгалтер', '+79997890123')"
    ];
    
    foreach ($users as $query) {
        $pdo->exec($query);
    }
    
    echo "<p style='color:green;'>✅ Пользователи добавлены!</p>";
    
    // Проверяем
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    
    echo "<hr>";
    echo "<h2 style='color:green;'>✅ ВСЕ ГОТОВО!</h2>";
    echo "<p>📊 Пользователей в базе: <b>$count</b></p>";
    echo "<p>🔑 Данные для входа:</p>";
    echo "<ul>";
    echo "<li><b>Менеджер:</b> manager@test.ru / 123</li>";
    echo "<li><b>Прораб:</b> prorab@test.ru / 123</li>";
    echo "<li><b>Директор:</b> director@test.ru / 123</li>";
    echo "<li><b>Бухгалтер:</b> buh@test.ru / 123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='font-size: 18px; background: #f97316; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👉 ПЕРЕЙТИ НА ВХОД</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ ОШИБКА</h2>";
    echo "<p><b>Текст ошибки:</b> " . $e->getMessage() . "</p>";
    
    if (strpos($e->getMessage(), 'Base table or view not found') !== false) {
        echo "<p>⚠️ Таблицы не найдены. Попробуйте запустить этот скрипт еще раз.</p>";
    }
}
?>
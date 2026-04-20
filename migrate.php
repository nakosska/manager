<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "🔄 Начинаем миграцию данных...\n\n";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Создаем БД если её нет
    $pdo->exec("CREATE DATABASE IF NOT EXISTS project_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE project_manager");
    
    echo "✅ База данных выбрана\n";
    
    // Читаем JSON
    $json_file = __DIR__ . '/project_data.json';
    if (!file_exists($json_file)) {
        die("❌ Файл project_data.json не найден!\n");
    }
    
    $json_data = json_decode(file_get_contents($json_file), true);
    
    // Начинаем транзакцию
    $pdo->beginTransaction();
    
    // Очищаем таблицы
    echo "🧹 Очищаем таблицы...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $tables = ['task_comments', 'task_photos', 'notifications', 'tasks', 'acts', 'projects', 'users'];
    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE $table");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Создаем таблицы если их нет
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('Прораб', 'Менеджер', 'Директор', 'Бухгалтер') NOT NULL,
        phone VARCHAR(20),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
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
    );
    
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
    );
    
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
    );
    ";
    
    $pdo->exec($sql);
    echo "✅ Таблицы созданы/проверены\n";
    
    // Миграция пользователей
    echo "\n👥 Миграция пользователей...\n";
    $users_map = [];
    
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, phone) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $password = password_hash('123', PASSWORD_DEFAULT);
    
    foreach ($json_data['employees'] as $emp) {
        try {
            $stmt->execute([
                $emp['name'],
                $emp['email'],
                $password,
                $emp['role'],
                $emp['phone'] ?? null
            ]);
            $users_map[$emp['id']] = $pdo->lastInsertId();
            echo "  ✅ {$emp['name']} ({$emp['role']})\n";
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                echo "  ⚠️ {$emp['email']} уже существует, получаем ID...\n";
                $stmt2 = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt2->execute([$emp['email']]);
                $user = $stmt2->fetch();
                $users_map[$emp['id']] = $user['id'];
            } else {
                throw $e;
            }
        }
    }
    
    // Миграция проектов
    echo "\n📁 Миграция проектов...\n";
    $projects_map = [];
    
    $stmt = $pdo->prepare("
        INSERT INTO projects (name, address, client, status, progress, budget, spent, deadline, start_date, manager_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($json_data['projects'] as $proj) {
        $manager_id = isset($proj['manager_id']) && isset($users_map[$proj['manager_id']]) 
            ? $users_map[$proj['manager_id']] 
            : null;
        
        $stmt->execute([
            $proj['name'],
            $proj['address'] ?? null,
            $proj['client'] ?? null,
            $proj['status'] ?? 'planning',
            $proj['progress'] ?? 0,
            $proj['budget'] ?? 0,
            $proj['spent'] ?? 0,
            $proj['deadline'] ?? null,
            $proj['start_date'] ?? date('Y-m-d'),
            $manager_id
        ]);
        $projects_map[$proj['id']] = $pdo->lastInsertId();
        echo "  ✅ {$proj['name']}\n";
    }
    
    // Миграция задач
    echo "\n📝 Миграция задач...\n";
    
    $stmt = $pdo->prepare("
        INSERT INTO tasks (title, description, project_id, assignee_id, created_by, deadline, status, priority)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $task_count = 0;
    foreach ($json_data['tasks'] as $task) {
        if (!isset($projects_map[$task['project_id']])) {
            echo "  ⚠️ Пропущена задача (проект не найден): {$task['title']}\n";
            continue;
        }
        
        $assignee_id = isset($task['assignee_id']) && isset($users_map[$task['assignee_id']]) 
            ? $users_map[$task['assignee_id']] 
            : null;
        
        $stmt->execute([
            $task['title'],
            $task['description'] ?? null,
            $projects_map[$task['project_id']],
            $assignee_id,
            $users_map[3] ?? null, // Менеджер
            $task['deadline'] ?? null,
            $task['status'] ?? 'todo',
            $task['priority'] ?? 'medium'
        ]);
        $task_count++;
    }
    echo "  ✅ Добавлено задач: $task_count\n";
    
    // Миграция актов
    echo "\n💰 Миграция актов...\n";
    
    $stmt = $pdo->prepare("
        INSERT INTO acts (number, date, project_id, sum, status, type)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $act_count = 0;
    foreach ($json_data['acts'] as $act) {
        if (!isset($projects_map[$act['project_id']])) {
            continue;
        }
        
        $date = DateTime::createFromFormat('d.m.Y', $act['date']);
        $mysql_date = $date ? $date->format('Y-m-d') : date('Y-m-d');
        
        $stmt->execute([
            $act['number'],
            $mysql_date,
            $projects_map[$act['project_id']],
            $act['sum'] ?? 0,
            $act['status'] ?? 'waiting',
            $act['type'] ?? 'Акт выполненных работ'
        ]);
        $act_count++;
    }
    echo "  ✅ Добавлено актов: $act_count\n";
    
    $pdo->commit();
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "✅ МИГРАЦИЯ УСПЕШНО ЗАВЕРШЕНА!\n";
    echo str_repeat("=", 50) . "\n";
    echo "\n📊 Статистика:\n";
    echo "  👥 Пользователей: " . count($users_map) . "\n";
    echo "  📁 Проектов: " . count($projects_map) . "\n";
    echo "  📝 Задач: $task_count\n";
    echo "  💰 Актов: $act_count\n";
    echo "\n🔑 Данные для входа:\n";
    echo "  Менеджер: manager@test.ru / 123\n";
    echo "  Прораб: prorab@test.ru / 123\n";
    echo "  Директор: director@test.ru / 123\n";
    echo "  Бухгалтер: buh@test.ru / 123\n";
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo "\n❌ ОШИБКА: " . $e->getMessage() . "\n";
}
?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 ДИАГНОСТИКА СИСТЕМЫ</h1>";

echo "<h3>📁 Проверка файлов:</h3>";
$files = [
    'config/database.php' => file_exists('config/database.php'),
    'data.php' => file_exists('data.php'),
    'auth.php' => file_exists('auth.php'),
    'header.php' => file_exists('header.php'),
    'login.php' => file_exists('login.php'),
    'dashboard.php' => file_exists('dashboard.php'),
    'team.php' => file_exists('team.php'),
    'tasks.php' => file_exists('tasks.php'),
    'finance.php' => file_exists('finance.php'),
    'profile.php' => file_exists('profile.php'),
];

foreach ($files as $file => $exists) {
    $color = $exists ? 'green' : 'red';
    $icon = $exists ? '✅' : '❌';
    echo "<p style='color:{$color};'>{$icon} {$file}</p>";
}

echo "<h3>🗄️ Проверка БД:</h3>";
try {
    require_once 'config/database.php';
    $db = Database::getInstance()->getConnection();
    echo "<p style='color:green;'>✅ Подключение к БД работает</p>";
    
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>📊 Таблицы в БД: " . implode(', ', $tables) . "</p>";
    
    if (in_array('users', $tables)) {
        $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        echo "<p>👥 Пользователей: {$count}</p>";
        
        $stmt = $db->query("SELECT id, name, email, role FROM users");
        echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Имя</th><th>Email</th><th>Роль</th></tr>";
        while ($u = $stmt->fetch()) {
            echo "<tr><td>{$u['id']}</td><td>{$u['name']}</td><td>{$u['email']}</td><td>{$u['role']}</td></tr>";
        }
        echo "</table>";
    }
    
    if (in_array('projects', $tables)) {
        $count = $db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
        echo "<p>📁 Проектов: {$count}</p>";
    }
    
    if (in_array('tasks', $tables)) {
        $count = $db->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
        echo "<p>📝 Задач: {$count}</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Ошибка БД: " . $e->getMessage() . "</p>";
}

echo "<h3>🔐 Проверка сессии:</h3>";
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<p style='color:green;'>✅ Вы авторизованы как: {$_SESSION['user_name']} ({$_SESSION['user_role']})</p>";
    echo "<p><a href='logout.php'>Выйти</a> | <a href='dashboard.php'>Дашборд</a></p>";
} else {
    echo "<p style='color:orange;'>⚠️ Вы не авторизованы</p>";
    echo "<p><a href='login.php'>Войти</a></p>";
}

echo "<hr>";
echo "<h3>📝 Тест data.php:</h3>";
try {
    require_once 'data.php';
    $data = loadData();
    echo "<p>✅ data.php загружен</p>";
    echo "<p>Проектов: " . count($data['projects']) . "</p>";
    echo "<p>Задач: " . count($data['tasks']) . "</p>";
    echo "<p>Сотрудников: " . count($data['employees']) . "</p>";
    echo "<p>Актов: " . count($data['acts']) . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Ошибка в data.php: " . $e->getMessage() . "</p>";
}
?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>🔧 ИСПРАВЛЕНИЕ ТАБЛИЦЫ projects</h2>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Проверяем существование колонок
    $stmt = $db->query("SHOW COLUMNS FROM projects");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>Текущие колонки в таблице projects:</p>";
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>$col</li>";
    }
    echo "</ul>";
    
    // Добавляем недостающие колонки
    if (!in_array('tasks_total', $columns)) {
        $db->exec("ALTER TABLE projects ADD COLUMN tasks_total INT DEFAULT 0");
        echo "<p style='color:green;'>✅ Колонка tasks_total добавлена</p>";
    } else {
        echo "<p>✅ Колонка tasks_total уже существует</p>";
    }
    
    if (!in_array('tasks_completed', $columns)) {
        $db->exec("ALTER TABLE projects ADD COLUMN tasks_completed INT DEFAULT 0");
        echo "<p style='color:green;'>✅ Колонка tasks_completed добавлена</p>";
    } else {
        echo "<p>✅ Колонка tasks_completed уже существует</p>";
    }
    
    if (!in_array('workers', $columns)) {
        $db->exec("ALTER TABLE projects ADD COLUMN workers INT DEFAULT 0");
        echo "<p style='color:green;'>✅ Колонка workers добавлена</p>";
    }
    
    echo "<h3>✅ ГОТОВО!</h3>";
    echo "<p><a href='task-add.php'>Вернуться к созданию задачи</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}
?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>🔧 Исправление таблицы projects</h2>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Проверяем колонки
    $stmt = $db->query("SHOW COLUMNS FROM projects");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>Текущие колонки: " . implode(', ', $columns) . "</p>";
    
    // Добавляем недостающие
    $needed = ['tasks_total', 'tasks_completed', 'workers'];
    
    foreach ($needed as $col) {
        if (!in_array($col, $columns)) {
            $db->exec("ALTER TABLE projects ADD COLUMN $col INT DEFAULT 0");
            echo "<p style='color:green;'>✅ Колонка $col добавлена</p>";
        } else {
            echo "<p>✅ Колонка $col уже существует</p>";
        }
    }
    
    // Обновляем счетчики на основе существующих задач
    echo "<h3>📊 Обновление счетчиков задач:</h3>";
    
    $stmt = $db->query("SELECT id FROM projects");
    $projects = $stmt->fetchAll();
    
    foreach ($projects as $p) {
        $project_id = $p['id'];
        
        // Считаем общее количество задач
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE project_id = ?");
        $stmt->execute([$project_id]);
        $total = $stmt->fetchColumn();
        
        // Считаем выполненные задачи
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE project_id = ? AND status = 'done'");
        $stmt->execute([$project_id]);
        $completed = $stmt->fetchColumn();
        
        // Обновляем
        $stmt = $db->prepare("UPDATE projects SET tasks_total = ?, tasks_completed = ? WHERE id = ?");
        $stmt->execute([$total, $completed, $project_id]);
        
        echo "<p>Проект ID=$project_id: всего задач = $total, выполнено = $completed</p>";
    }
    
    echo "<h3 style='color:green;'>✅ ГОТОВО!</h3>";
    echo "<p><a href='tasks.php'>Вернуться к задачам</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}
?>
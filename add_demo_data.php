<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>📦 Добавление демо-данных</h2>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Очищаем старые данные
    echo "<p>🧹 Очистка старых данных...</p>";
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    $db->exec("TRUNCATE TABLE tasks");
    $db->exec("TRUNCATE TABLE projects");
    $db->exec("TRUNCATE TABLE acts");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Получаем ID пользователей
    $stmt = $db->query("SELECT id, role, name FROM users");
    $users = [];
    while ($u = $stmt->fetch()) {
        $users[$u['role']] = $u['id'];
        echo "<p>👤 {$u['name']} ({$u['role']}) - ID: {$u['id']}</p>";
    }
    
    $manager_id = $users['Менеджер'] ?? 1;
    $prorab_id = $users['Прораб'] ?? 2;
    
    // Добавляем проекты
    echo "<p>📁 Добавление проектов...</p>";
    $sql = "INSERT INTO projects (name, address, client, status, progress, budget, spent, deadline, start_date, manager_id) VALUES 
        ('ЖК Восход', 'ул. Ленина, 15', 'ООО СтройИнвест', 'active', 75, 1500000, 1125000, '2025-06-01', '2025-01-15', $manager_id),
        ('Коттедж Берег', 'ул. Береговая, 7', 'Иванов А.А.', 'active', 30, 850000, 255000, '2025-07-01', '2025-02-01', $manager_id),
        ('Ремонт офиса', 'БЦ Плаза', 'ООО ТехноСервис', 'pause', 60, 2100000, 1260000, '2025-05-10', '2025-01-20', $manager_id)";
    $db->exec($sql);
    
    // Получаем ID проектов
    $stmt = $db->query("SELECT id, name FROM projects");
    $projects = [];
    while ($p = $stmt->fetch()) {
        $projects[$p['name']] = $p['id'];
        echo "<p>📁 {$p['name']} - ID: {$p['id']}</p>";
    }
    
    // Добавляем задачи
    echo "<p>📝 Добавление задач...</p>";
    $tasks = [
        ['Сделать замеры', 'ЖК Восход', $prorab_id, '2025-04-20', 'todo', 'high'],
        ['Завезти материалы', 'Коттедж Берег', $prorab_id, '2025-04-18', 'inprogress', 'high'],
        ['Сдать акт', 'Ремонт офиса', $prorab_id, '2025-04-25', 'todo', 'medium'],
        ['Проверить стяжку', 'ЖК Восход', $prorab_id, '2025-04-19', 'review', 'medium'],
        ['Обновить чертежи', 'Коттедж Берег', $prorab_id, '2025-04-22', 'todo', 'low']
    ];
    
    $stmt = $db->prepare("
        INSERT INTO tasks (title, project_id, assignee_id, created_by, deadline, status, priority)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($tasks as $t) {
        $stmt->execute([$t[0], $projects[$t[1]], $t[2], $manager_id, $t[3], $t[4], $t[5]]);
        echo "<p>✅ Задача: {$t[0]}</p>";
    }
    
    // Добавляем акты
    echo "<p>💰 Добавление актов...</p>";
    $acts = [
        ['АКТ-2025-001', '2025-03-01', 'ЖК Восход', 450000, 'paid'],
        ['АКТ-2025-002', '2025-02-28', 'Коттедж Берег', 280000, 'waiting'],
        ['АКТ-2025-003', '2025-02-25', 'Ремонт офиса', 730000, 'paid']
    ];
    
    $stmt = $db->prepare("
        INSERT INTO acts (number, date, project_id, sum, status, type)
        VALUES (?, ?, ?, ?, ?, 'Акт выполненных работ')
    ");
    
    foreach ($acts as $a) {
        $stmt->execute([$a[0], $a[1], $projects[$a[2]], $a[3], $a[4]]);
        echo "<p>✅ Акт: {$a[0]}</p>";
    }
    
    echo "<hr>";
    echo "<h2 style='color:green;'>✅ ДЕМО-ДАННЫЕ ДОБАВЛЕНЫ!</h2>";
    echo "<p><a href='dashboard.php' style='font-size: 18px; background: #f97316; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>👉 ПЕРЕЙТИ НА ДАШБОРД</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ ОШИБКА</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
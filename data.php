<?php
require_once __DIR__ . '/config/database.php';

function loadData() {
    try {
        $db = Database::getInstance()->getConnection();
    } catch (Exception $e) {
        return ['projects' => [], 'tasks' => [], 'employees' => [], 'acts' => []];
    }
    
    $projects = [];
    $tasks = [];
    $employees = [];
    $acts = [];
    
    try {
        // Проекты
        $stmt = $db->query("SELECT * FROM projects ORDER BY created_at DESC");
        $projects = $stmt->fetchAll();
        
        // Задачи с именами
        $stmt = $db->query("
            SELECT t.*, p.name as project_name, u.name as assignee_name 
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u ON t.assignee_id = u.id
            ORDER BY t.deadline ASC
        ");
        $tasks_data = $stmt->fetchAll();
        
        foreach ($tasks_data as $task) {
            $task['project'] = $task['project_name'];
            $task['assignee'] = $task['assignee_name'];
            $tasks[] = $task;
        }
        
        // Сотрудники
        $stmt = $db->query("SELECT * FROM users WHERE is_active = 1 ORDER BY name");
        $employees = $stmt->fetchAll();
        
        // Акты
        $stmt = $db->query("
            SELECT a.*, p.name as project_name
            FROM acts a
            LEFT JOIN projects p ON a.project_id = p.id
            ORDER BY a.date DESC
        ");
        $acts_data = $stmt->fetchAll();
        
        foreach ($acts_data as $act) {
            $act['project'] = $act['project_name'];
            $acts[] = $act;
        }
        
    } catch (PDOException $e) {
        // Игнорируем
    }
    
    return [
        'projects' => $projects,
        'tasks' => $tasks,
        'employees' => $employees,
        'acts' => $acts
    ];
}

function saveData($data) { return true; }
function getNextId($type) { return null; }
?>
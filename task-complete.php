<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

if ($task_id > 0) {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Проверяем, что задача принадлежит прорабу
        if ($user_role == 'Прораб') {
            $stmt = $db->prepare("SELECT assignee_id, status, project_id FROM tasks WHERE id = ?");
            $stmt->execute([$task_id]);
            $task = $stmt->fetch();
            
            if ($task && $task['assignee_id'] == $user_id) {
                // Меняем статус
                $new_status = ($task['status'] == 'done') ? 'todo' : 'done';
                $stmt = $db->prepare("UPDATE tasks SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $task_id]);
                
                // Обновляем счетчик выполненных задач в проекте
                if ($new_status == 'done') {
                    $db->prepare("UPDATE projects SET tasks_completed = COALESCE(tasks_completed, 0) + 1 WHERE id = ?")->execute([$task['project_id']]);
                } else {
                    $db->prepare("UPDATE projects SET tasks_completed = GREATEST(COALESCE(tasks_completed, 0) - 1, 0) WHERE id = ?")->execute([$task['project_id']]);
                }
            }
        }
        
        // Для менеджера - можно менять статус любой задачи
        if ($user_role == 'Менеджер') {
            $stmt = $db->prepare("SELECT status, project_id FROM tasks WHERE id = ?");
            $stmt->execute([$task_id]);
            $task = $stmt->fetch();
            
            if ($task) {
                $new_status = ($task['status'] == 'done') ? 'todo' : 'done';
                $stmt = $db->prepare("UPDATE tasks SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $task_id]);
                
                if ($new_status == 'done') {
                    $db->prepare("UPDATE projects SET tasks_completed = COALESCE(tasks_completed, 0) + 1 WHERE id = ?")->execute([$task['project_id']]);
                } else {
                    $db->prepare("UPDATE projects SET tasks_completed = GREATEST(COALESCE(tasks_completed, 0) - 1, 0) WHERE id = ?")->execute([$task['project_id']]);
                }
            }
        }
        
    } catch (PDOException $e) {
        // Ошибка
    }
}

// Возвращаемся на предыдущую страницу
$redirect = $_SERVER['HTTP_REFERER'] ?? 'tasks.php';
header('Location: ' . $redirect);
exit;
?>
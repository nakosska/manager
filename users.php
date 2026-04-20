<?php
$db = Database::getInstance()->getConnection();

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $db->prepare("
                SELECT id, name, email, role, phone, is_active, created_at
                FROM users
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Добавляем статистику
                $stmt2 = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ?");
                $stmt2->execute([$id]);
                $user['tasks_count'] = $stmt2->fetchColumn();
                
                $stmt2 = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ? AND status = 'done'");
                $stmt2->execute([$id]);
                $user['completed_tasks'] = $stmt2->fetchColumn();
                
                echo json_encode($user);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
            }
        } else {
            // Фильтры
            $where = ["is_active = 1"];
            $params = [];
            
            if (isset($_GET['role'])) {
                $where[] = "role = ?";
                $params[] = $_GET['role'];
            }
            
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            
            $stmt = $db->prepare("
                SELECT id, name, email, role, phone, is_active, created_at
                FROM users
                $whereClause
                ORDER BY name
            ");
            $stmt->execute($params);
            $users = $stmt->fetchAll();
            
            // Добавляем количество задач каждому пользователю
            foreach ($users as &$user) {
                $stmt2 = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ?");
                $stmt2->execute([$user['id']]);
                $user['tasks_count'] = $stmt2->fetchColumn();
            }
            
            echo json_encode($users);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>
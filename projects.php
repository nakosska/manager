<?php
$db = Database::getInstance()->getConnection();

switch ($method) {
    case 'GET':
        if ($id) {
            // Получить один проект
            $stmt = $db->prepare("
                SELECT p.*, u.name as manager_name
                FROM projects p
                LEFT JOIN users u ON p.manager_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$id]);
            $project = $stmt->fetch();
            
            if ($project) {
                echo json_encode($project);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Project not found']);
            }
        } else {
            // Получить все проекты
            $stmt = $db->query("
                SELECT p.*, u.name as manager_name,
                       (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as total_tasks,
                       (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as completed_tasks
                FROM projects p
                LEFT JOIN users u ON p.manager_id = u.id
                ORDER BY p.created_at DESC
            ");
            $projects = $stmt->fetchAll();
            echo json_encode($projects);
        }
        break;
        
    case 'POST':
        // Создать новый проект
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['name'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Project name is required']);
            break;
        }
        
        $stmt = $db->prepare("
            INSERT INTO projects (name, address, client, description, status, budget, deadline, start_date, manager_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ");
        
        $stmt->execute([
            $data['name'],
            $data['address'] ?? null,
            $data['client'] ?? null,
            $data['description'] ?? null,
            $data['status'] ?? 'planning',
            $data['budget'] ?? 0,
            $data['deadline'] ?? null,
            $data['manager_id'] ?? null
        ]);
        
        echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        break;
        
    case 'PUT':
        // Обновить проект
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            break;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $fields = [];
        $params = [];
        
        $allowed = ['name', 'address', 'client', 'description', 'status', 'budget', 'deadline', 'progress', 'spent'];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No fields to update']);
            break;
        }
        
        $params[] = $id;
        $sql = "UPDATE projects SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['success' => true]);
        break;
        
    case 'DELETE':
        // Удалить проект
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            break;
        }
        
        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>
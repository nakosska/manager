<?php
$db = Database::getInstance()->getConnection();

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $db->prepare("
                SELECT t.*, p.name as project_name, u.name as assignee_name, c.name as creator_name
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                LEFT JOIN users u ON t.assignee_id = u.id
                LEFT JOIN users c ON t.created_by = c.id
                WHERE t.id = ?
            ");
            $stmt->execute([$id]);
            $task = $stmt->fetch();
            
            if ($task) {
                echo json_encode($task);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Task not found']);
            }
        } else {
            // Фильтры
            $where = [];
            $params = [];
            
            if (isset($_GET['project_id'])) {
                $where[] = "t.project_id = ?";
                $params[] = $_GET['project_id'];
            }
            if (isset($_GET['assignee_id'])) {
                $where[] = "t.assignee_id = ?";
                $params[] = $_GET['assignee_id'];
            }
            if (isset($_GET['status'])) {
                $where[] = "t.status = ?";
                $params[] = $_GET['status'];
            }
            
            $whereClause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
            
            $stmt = $db->prepare("
                SELECT t.*, p.name as project_name, u.name as assignee_name
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                LEFT JOIN users u ON t.assignee_id = u.id
                $whereClause
                ORDER BY t.deadline ASC
            ");
            $stmt->execute($params);
            $tasks = $stmt->fetchAll();
            
            echo json_encode($tasks);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['title']) || empty($data['project_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Title and project_id are required']);
            break;
        }
        
        $stmt = $db->prepare("
            INSERT INTO tasks (title, description, project_id, assignee_id, created_by, deadline, status, priority)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['title'],
            $data['description'] ?? null,
            $data['project_id'],
            $data['assignee_id'] ?? null,
            $data['created_by'] ?? null,
            $data['deadline'] ?? null,
            $data['status'] ?? 'todo',
            $data['priority'] ?? 'medium'
        ]);
        
        echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        break;
        
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            break;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $fields = [];
        $params = [];
        
        $allowed = ['title', 'description', 'project_id', 'assignee_id', 'deadline', 'status', 'priority'];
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
        $sql = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['success' => true]);
        break;
        
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID is required']);
            break;
        }
        
        $stmt = $db->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

// Для предварительных запросов (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

// Проверка API ключа
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$validKey = 'your-secret-api-key-2024';

//if ($apiKey !== $validKey) {
  //  http_response_code(401);
    //echo json_encode(['error' => 'Invalid API key']);
   // exit;
//}

$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_GET['endpoint'] ?? '';
$id = $_GET['id'] ?? null;

// Подключаем нужный обработчик
switch ($endpoint) {
    case 'projects':
        require_once 'projects.php';
        break;
    case 'tasks':
        require_once 'tasks.php';
        break;
    case 'users':
        require_once 'users.php';
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found', 'available' => ['projects', 'tasks', 'users']]);
}
?>
<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер') {
    header('Location: tasks.php');
    exit;
}

$page_title = 'Новая задача';
include 'header.php';

$db = Database::getInstance()->getConnection();

// Получаем ВСЕ проекты (не только активные)
$stmt = $db->query("SELECT id, name, status FROM projects ORDER BY name");
$projects = $stmt->fetchAll();

// Получаем прорабов
$stmt = $db->query("SELECT id, name FROM users WHERE role = 'Прораб' AND is_active = 1 ORDER BY name");
$employees = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $assignee_id = (int)($_POST['assignee_id'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    $description = $_POST['description'] ?? '';
    
    if (empty($title) || empty($project_id) || empty($assignee_id) || empty($deadline)) {
        $error = 'Заполните все обязательные поля';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO tasks (title, description, project_id, assignee_id, created_by, deadline, status, priority)
                VALUES (?, ?, ?, ?, ?, ?, 'todo', ?)
            ");
            
            $stmt->execute([$title, $description, $project_id, $assignee_id, $_SESSION['user_id'], $deadline, $priority]);
            
            // Обновляем счетчик задач в проекте
            $db->prepare("UPDATE projects SET tasks_total = COALESCE(tasks_total, 0) + 1 WHERE id = ?")->execute([$project_id]);
            
            $success = 'Задача успешно создана!';
            header('refresh:2;url=tasks.php');
            
        } catch (PDOException $e) {
            $error = 'Ошибка: ' . $e->getMessage();
        }
    }
}
?>

<div class="form-container">
    <h2>Создание новой задачи</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (empty($projects)): ?>
        <div class="alert alert-error">
            <p>❌ Нет проектов! Сначала создайте проект.</p>
            <a href="project-add.php" class="btn-primary">Создать проект</a>
        </div>
    <?php elseif (empty($employees)): ?>
        <div class="alert alert-error">
            <p>❌ Нет прорабов! Сначала добавьте прораба.</p>
            <a href="users_manage.php" class="btn-primary">Добавить прораба</a>
        </div>
    <?php else: ?>
        <form method="POST" class="task-form">
            <div class="form-group">
                <label>Название задачи *</label>
                <input type="text" name="title" required placeholder="Например: Сделать замеры">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Проект *</label>
                    <select name="project_id" required>
                        <option value="">Выберите проект</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>">
                                <?php echo htmlspecialchars($project['name']); ?>
                                <?php if ($project['status'] != 'active'): ?>
                                    (<?php 
                                    $statuses = ['planning' => 'Планирование', 'pause' => 'На паузе', 'completed' => 'Завершен'];
                                    echo $statuses[$project['status']] ?? $project['status']; 
                                    ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Исполнитель *</label>
                    <select name="assignee_id" required>
                        <option value="">Выберите прораба</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo htmlspecialchars($emp['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Срок выполнения *</label>
                    <input type="date" name="deadline" required value="<?php echo date('Y-m-d', strtotime('+1 week')); ?>">
                </div>
                
                <div class="form-group">
                    <label>Приоритет</label>
                    <select name="priority">
                        <option value="low">Низкий</option>
                        <option value="medium" selected>Средний</option>
                        <option value="high">Высокий</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Описание задачи</label>
                <textarea name="description" rows="4" placeholder="Подробности задачи..."></textarea>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Создать задачу
                </button>
                <a href="tasks.php" class="btn-secondary">
                    <i class="fas fa-times"></i> Отмена
                </a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
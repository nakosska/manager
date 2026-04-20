<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер') {
    header('Location: projects.php');
    exit;
}

$page_title = 'Новый проект';
include 'header.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $address = $_POST['address'] ?? '';
    $client = $_POST['client'] ?? '';
    $budget = (float)($_POST['budget'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($name) || empty($address) || empty($client)) {
        $error = 'Заполните все обязательные поля';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            $stmt = $db->prepare("
                INSERT INTO projects (name, address, client, description, status, progress, budget, spent, deadline, start_date, manager_id)
                VALUES (?, ?, ?, ?, 'planning', 0, ?, 0, ?, NOW(), ?)
            ");
            
            $stmt->execute([$name, $address, $client, $description, $budget, $deadline, $_SESSION['user_id']]);
            
            $success = 'Проект успешно создан!';
            header('refresh:2;url=projects.php');
            
        } catch (PDOException $e) {
            $error = 'Ошибка при создании проекта: ' . $e->getMessage();
        }
    }
}
?>

<div class="form-container">
    <h2>Создание нового проекта</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="project-form">
        <div class="form-group">
            <label>Название проекта *</label>
            <input type="text" name="name" required placeholder="Например: ЖК 'Восход'">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Адрес *</label>
                <input type="text" name="address" required placeholder="ул. Ленина, 15">
            </div>
            
            <div class="form-group">
                <label>Заказчик *</label>
                <input type="text" name="client" required placeholder="ООО СтройИнвест">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Бюджет (₽)</label>
                <input type="number" name="budget" placeholder="1500000" value="0">
            </div>
            
            <div class="form-group">
                <label>Срок сдачи</label>
                <input type="date" name="deadline" value="<?php echo date('Y-m-d', strtotime('+1 month')); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label>Описание</label>
            <textarea name="description" rows="4" placeholder="Описание проекта..."></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn-primary">
                <i class="fas fa-save"></i> Создать проект
            </button>
            <a href="projects.php" class="btn-secondary">
                <i class="fas fa-times"></i> Отмена
            </a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>
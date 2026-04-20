<?php
session_start();
require_once 'data.php';
require_once 'auth.php';

if (!Auth::checkAuth()) {
    header('Location: login.php');
    exit;
}

$task_id = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

$db = Database::getInstance()->getConnection();

// Получаем информацию о задаче
$stmt = $db->prepare("
    SELECT t.*, p.name as project_name 
    FROM tasks t
    LEFT JOIN projects p ON t.project_id = p.id
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit;
}

// Проверяем права доступа
if ($user_role == 'Прораб' && $task['assignee_id'] != $user_id) {
    header('Location: tasks.php');
    exit;
}

// Обработка загрузки фото
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo'])) {
    $description = $_POST['description'] ?? '';
    $file = $_FILES['photo'];
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
            $upload_dir = __DIR__ . '/uploads/tasks/' . $task_id . '/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $db->prepare("
                    INSERT INTO task_photos (task_id, user_id, photo_path, description, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$task_id, $user_id, 'uploads/tasks/' . $task_id . '/' . $filename, $description]);
                
                // Создаем уведомление для менеджера
                Auth::createNotification(
                    $task['created_by'],
                    'task_photo',
                    'Новое фото к задаче',
                    "Прораб добавил фото к задаче: {$task['title']}",
                    "task-photos.php?task_id={$task_id}"
                );
                
                Auth::logActivity($user_id, 'upload_photo', 'task', $task_id, $filename);
            }
        }
    }
    
    header('Location: task-photos.php?task_id=' . $task_id);
    exit;
}

// Получаем фотографии задачи
$stmt = $db->prepare("
    SELECT p.*, u.name as user_name 
    FROM task_photos p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.task_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$task_id]);
$photos = $stmt->fetchAll();

// Получаем комментарии
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $db->prepare("
            INSERT INTO task_comments (task_id, user_id, comment, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$task_id, $user_id, $comment]);
        
        Auth::logActivity($user_id, 'add_comment', 'task', $task_id);
        
        header('Location: task-photos.php?task_id=' . $task_id);
        exit;
    }
}

$stmt = $db->prepare("
    SELECT c.*, u.name as user_name, u.role as user_role
    FROM task_comments c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.task_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$task_id]);
$comments = $stmt->fetchAll();

$page_title = 'Фото и комментарии';
include 'header.php';
?>

<div class="task-photos-container">
    <div class="page-header">
        <h2>Задача: <?php echo htmlspecialchars($task['title']); ?></h2>
        <a href="tasks.php" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Назад к задачам
        </a>
    </div>
    
    <div class="task-info-card">
        <p><strong>Проект:</strong> <?php echo htmlspecialchars($task['project_name']); ?></p>
        <p><strong>Исполнитель:</strong> <?php echo htmlspecialchars($task['assignee_name'] ?? 'Не назначен'); ?></p>
        <p><strong>Статус:</strong> 
            <span class="status-badge status-<?php echo $task['status']; ?>">
                <?php 
                echo $task['status'] == 'todo' ? 'К выполнению' : 
                     ($task['status'] == 'inprogress' ? 'В работе' : 
                     ($task['status'] == 'review' ? 'На проверке' : 'Выполнено')); 
                ?>
            </span>
        </p>
        <p><strong>Дедлайн:</strong> <?php echo date('d.m.Y', strtotime($task['deadline'])); ?></p>
    </div>
    
    <div class="photos-section">
        <h3>Фотографии</h3>
        
        <?php if ($user_role == 'Прораб' && $task['assignee_id'] == $user_id && $task['status'] != 'done'): ?>
        <form method="POST" enctype="multipart/form-data" class="upload-form">
            <div class="form-group">
                <label>Добавить фото</label>
                <input type="file" name="photo" accept="image/jpeg,image/png" required>
            </div>
            <div class="form-group">
                <label>Описание (необязательно)</label>
                <textarea name="description" rows="2" placeholder="Что изображено на фото?"></textarea>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fas fa-upload"></i> Загрузить
            </button>
        </form>
        <?php endif; ?>
        
        <div class="photos-grid">
            <?php if (empty($photos)): ?>
                <p class="no-data">Нет загруженных фотографий</p>
            <?php else: ?>
                <?php foreach ($photos as $photo): ?>
                <div class="photo-card">
                    <img src="<?php echo $photo['photo_path']; ?>" alt="Фото к задаче" onclick="openLightbox(this.src)">
                    <?php if ($photo['description']): ?>
                    <p class="photo-description"><?php echo htmlspecialchars($photo['description']); ?></p>
                    <?php endif; ?>
                    <div class="photo-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($photo['user_name']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($photo['created_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="comments-section">
        <h3>Комментарии</h3>
        
        <form method="POST" class="comment-form">
            <div class="form-group">
                <textarea name="comment" rows="3" placeholder="Добавить комментарий..." required></textarea>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fas fa-comment"></i> Отправить
            </button>
        </form>
        
        <div class="comments-list">
            <?php if (empty($comments)): ?>
                <p class="no-data">Нет комментариев</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <span class="comment-author">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($comment['user_name']); ?>
                            <span class="user-role-badge"><?php echo $comment['user_role']; ?></span>
                        </span>
                        <span class="comment-time">
                            <i class="fas fa-clock"></i>
                            <?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?>
                        </span>
                    </div>
                    <div class="comment-body">
                        <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Лайтбокс для просмотра фото -->
<div id="lightbox" class="lightbox" onclick="closeLightbox()">
    <span class="close">&times;</span>
    <img class="lightbox-content" id="lightboxImg">
</div>

<style>
.task-photos-container {
    max-width: 1200px;
    margin: 0 auto;
}

.task-info-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
    border: 1px solid #e5e7eb;
}

.photos-section, .comments-section {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #e5e7eb;
}

.photos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.photo-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.2s;
}

.photo-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.photo-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    cursor: pointer;
}

.photo-description {
    padding: 10px;
    margin: 0;
    font-size: 14px;
    color: #4b5563;
}

.photo-meta {
    padding: 10px;
    background: #f8fafc;
    font-size: 12px;
    color: #6b7280;
    display: flex;
    justify-content: space-between;
}

.upload-form {
    background: #f8fafc;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.comment-form {
    margin-bottom: 30px;
}

.comment-item {
    padding: 15px;
    border-bottom: 1px solid #e5e7eb;
}

.comment-item:last-child {
    border-bottom: none;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 14px;
}

.comment-author {
    font-weight: 500;
    color: #1f2937;
}

.comment-author i {
    color: #f97316;
    margin-right: 5px;
}

.user-role-badge {
    background: #e5e7eb;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin-left: 8px;
}

.comment-time {
    color: #6b7280;
    font-size: 12px;
}

.comment-body {
    color: #4b5563;
    line-height: 1.5;
}

.lightbox {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.9);
}

.lightbox-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.close {
    position: absolute;
    top: 20px;
    right: 40px;
    color: white;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}

.no-data {
    text-align: center;
    color: #6b7280;
    padding: 40px;
}
</style>

<script>
function openLightbox(src) {
    document.getElementById('lightbox').style.display = 'block';
    document.getElementById('lightboxImg').src = src;
}

function closeLightbox() {
    document.getElementById('lightbox').style.display = 'none';
}

// Закрытие по Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLightbox();
    }
});
</script>

<?php include 'footer.php'; ?>
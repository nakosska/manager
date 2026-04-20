<?php
session_start();
require_once 'config/database.php';

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance()->getConnection();

// Получаем задачу
$stmt = $db->prepare("
    SELECT t.*, p.name as project_name, u.name as assignee_name 
    FROM tasks t
    LEFT JOIN projects p ON t.project_id = p.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit;
}

// Проверяем права доступа
$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];
$can_edit = ($user_role == 'Прораб' && $task['assignee_id'] == $user_id) || 
            $user_role == 'Менеджер' || 
            $user_role == 'Директор';

// Загрузка фото
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo']) && $can_edit) {
    $file = $_FILES['photo'];
    $description = $_POST['photo_description'] ?? '';
    
    if ($file['error'] == 0 && $file['size'] < 5 * 1024 * 1024) {
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        if (in_array($file['type'], $allowed)) {
            $uploadDir = 'uploads/tasks/' . $task_id . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $path = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $path)) {
                $stmt = $db->prepare("
                    INSERT INTO task_photos (task_id, user_id, photo_path, description, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$task_id, $user_id, $path, $description]);
                
                // Уведомление менеджеру
                $stmt = $db->prepare("
                    INSERT INTO notifications (user_id, type, title, message, link, created_at)
                    SELECT id, 'photo', 'Новое фото', ?, ?, NOW()
                    FROM users WHERE role = 'Менеджер'
                ");
                $stmt->execute(["Фото к задаче: {$task['title']}", "task_detail.php?id=$task_id"]);
            }
        }
    }
    header("Location: task_detail.php?id=$task_id");
    exit;
}

// Добавление комментария
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment']) && $can_edit) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $db->prepare("
            INSERT INTO task_comments (task_id, user_id, comment, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$task_id, $user_id, $comment]);
        
        // Уведомление
        $notify_user = ($user_role == 'Прораб') ? $task['created_by'] : $task['assignee_id'];
        if ($notify_user) {
            $stmt = $db->prepare("
                INSERT INTO notifications (user_id, type, title, message, link, created_at)
                VALUES (?, 'comment', 'Новый комментарий', ?, ?, NOW())
            ");
            $stmt->execute([$notify_user, "К задаче: {$task['title']}", "task_detail.php?id=$task_id"]);
        }
    }
    header("Location: task_detail.php?id=$task_id");
    exit;
}

// Удаление фото (только для автора или менеджера)
if (isset($_GET['delete_photo']) && $can_edit) {
    $photo_id = (int)$_GET['delete_photo'];
    $stmt = $db->prepare("SELECT photo_path, user_id FROM task_photos WHERE id = ?");
    $stmt->execute([$photo_id]);
    $photo = $stmt->fetch();
    
    if ($photo && ($user_role == 'Менеджер' || $photo['user_id'] == $user_id)) {
        if (file_exists($photo['photo_path'])) {
            unlink($photo['photo_path']);
        }
        $stmt = $db->prepare("DELETE FROM task_photos WHERE id = ?");
        $stmt->execute([$photo_id]);
    }
    header("Location: task_detail.php?id=$task_id");
    exit;
}

// Получаем фото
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
$stmt = $db->prepare("
    SELECT c.*, u.name as user_name, u.role as user_role
    FROM task_comments c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.task_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$task_id]);
$comments = $stmt->fetchAll();

$page_title = "Задача: " . $task['title'];
include 'header.php';
?>

<style>
.task-detail-container {
    max-width: 1200px;
    margin: 0 auto;
}

.task-info-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #e5e7eb;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-label {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 4px;
}

.info-value {
    font-size: 16px;
    font-weight: 500;
    color: #1f2937;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 500;
}

.status-todo { background: #e5e7eb; color: #6b7280; }
.status-inprogress { background: #dbeafe; color: #2563eb; }
.status-review { background: #ede9fe; color: #8b5cf6; }
.status-done { background: #d1fae5; color: #10b981; }

.section-title {
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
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
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.photo-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
    position: relative;
}

.photo-card img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    cursor: pointer;
}

.photo-info {
    padding: 10px;
}

.photo-description {
    font-size: 14px;
    color: #4b5563;
    margin-bottom: 5px;
}

.photo-meta {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    color: #9ca3af;
}

.photo-delete {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(239, 68, 68, 0.9);
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    text-decoration: none;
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

.comment-form textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    resize: vertical;
    min-height: 80px;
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
}

.comment-author {
    font-weight: 500;
    color: #1f2937;
}

.comment-role {
    background: #e5e7eb;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin-left: 8px;
}

.comment-time {
    color: #9ca3af;
    font-size: 12px;
}

.comment-text {
    color: #4b5563;
    line-height: 1.5;
    white-space: pre-wrap;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
}

.btn-primary {
    background: #f97316;
    color: white;
}

.btn-secondary {
    background: white;
    color: #6b7280;
    border: 1px solid #e5e7eb;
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

.lightbox img {
    max-width: 90%;
    max-height: 90%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.lightbox-close {
    position: absolute;
    top: 20px;
    right: 40px;
    color: white;
    font-size: 40px;
    cursor: pointer;
}
</style>

<div class="task-detail-container">
    
    <!-- Информация о задаче -->
    <div class="task-info-card">
        <h2 style="margin-bottom: 20px;"><?php echo htmlspecialchars($task['title']); ?></h2>
        
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Проект</span>
                <span class="info-value"><?php echo htmlspecialchars($task['project_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Исполнитель</span>
                <span class="info-value"><?php echo htmlspecialchars($task['assignee_name'] ?? 'Не назначен'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Дедлайн</span>
                <span class="info-value"><?php echo date('d.m.Y', strtotime($task['deadline'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Статус</span>
                <span class="info-value">
                    <span class="status-badge status-<?php echo $task['status']; ?>">
                        <?php 
                        $statuses = ['todo' => '📝 К выполнению', 'inprogress' => '🔄 В работе', 'review' => '👀 На проверке', 'done' => '✅ Выполнено'];
                        echo $statuses[$task['status']] ?? $task['status'];
                        ?>
                    </span>
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Приоритет</span>
                <span class="info-value">
                    <?php 
                    $priorities = ['low' => '🟢 Низкий', 'medium' => '🟡 Средний', 'high' => '🔴 Высокий'];
                    echo $priorities[$task['priority']] ?? $task['priority'];
                    ?>
                </span>
            </div>
        </div>
        
        <?php if ($task['description']): ?>
        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
            <strong>Описание:</strong>
            <p style="margin-top: 10px; color: #4b5563;"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px; display: flex; gap: 10px;">
            <a href="tasks.php" class="btn btn-secondary">← Назад к задачам</a>
            <?php if ($user_role == 'Прораб' && $task['assignee_id'] == $user_id): ?>
            <a href="task-complete.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                <?php echo $task['status'] == 'done' ? '↩️ Вернуть в работу' : '✅ Отметить выполненной'; ?>
            </a>
            <?php endif; ?>
            <?php if ($user_role == 'Менеджер'): ?>
            <a href="task-edit.php?id=<?php echo $task['id']; ?>" class="btn btn-secondary">✏️ Редактировать</a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Фотографии -->
    <div class="photos-section">
        <div class="section-title">
            <span>📸 Фотографии</span>
            <span style="font-size: 14px; color: #6b7280;">(<?php echo count($photos); ?>)</span>
        </div>
        
        <?php if ($can_edit): ?>
        <form method="POST" enctype="multipart/form-data" class="upload-form">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Выберите фото</label>
                <input type="file" name="photo" accept="image/*" required style="width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Описание (необязательно)</label>
                <input type="text" name="photo_description" placeholder="Что изображено на фото?" style="width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px;">
            </div>
            <button type="submit" class="btn btn-primary">📤 Загрузить фото</button>
        </form>
        <?php endif; ?>
        
        <div class="photos-grid">
            <?php if (empty($photos)): ?>
                <p style="color: #9ca3af; text-align: center; grid-column: 1/-1; padding: 40px;">Нет загруженных фотографий</p>
            <?php else: ?>
                <?php foreach ($photos as $photo): ?>
                <div class="photo-card">
                    <?php if ($user_role == 'Менеджер' || $photo['user_id'] == $user_id): ?>
                    <a href="?id=<?php echo $task_id; ?>&delete_photo=<?php echo $photo['id']; ?>" 
                       class="photo-delete" 
                       onclick="return confirm('Удалить фото?')">×</a>
                    <?php endif; ?>
                    <img src="<?php echo $photo['photo_path']; ?>" alt="Фото" onclick="openLightbox(this.src)">
                    <div class="photo-info">
                        <?php if ($photo['description']): ?>
                        <div class="photo-description"><?php echo htmlspecialchars($photo['description']); ?></div>
                        <?php endif; ?>
                        <div class="photo-meta">
                            <span><?php echo htmlspecialchars($photo['user_name']); ?></span>
                            <span><?php echo date('d.m.Y H:i', strtotime($photo['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Комментарии -->
    <div class="comments-section">
        <div class="section-title">
            <span>💬 Комментарии</span>
            <span style="font-size: 14px; color: #6b7280;">(<?php echo count($comments); ?>)</span>
        </div>
        
        <?php if ($can_edit): ?>
        <form method="POST" class="comment-form">
            <textarea name="comment" placeholder="Написать комментарий..." required></textarea>
            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">💬 Отправить</button>
        </form>
        <?php endif; ?>
        
        <div class="comments-list">
            <?php if (empty($comments)): ?>
                <p style="color: #9ca3af; text-align: center; padding: 40px;">Нет комментариев</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <div>
                            <span class="comment-author"><?php echo htmlspecialchars($comment['user_name']); ?></span>
                            <span class="comment-role"><?php echo $comment['user_role']; ?></span>
                        </div>
                        <span class="comment-time"><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></span>
                    </div>
                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Лайтбокс -->
<div id="lightbox" class="lightbox" onclick="closeLightbox()">
    <span class="lightbox-close">&times;</span>
    <img id="lightbox-img" src="">
</div>

<script>
function openLightbox(src) {
    document.getElementById('lightbox').style.display = 'block';
    document.getElementById('lightbox-img').src = src;
}

function closeLightbox() {
    document.getElementById('lightbox').style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLightbox();
    }
});
</script>

<?php include 'footer.php'; ?>
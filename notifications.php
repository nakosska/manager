<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// Отметить как прочитанное
if (isset($_GET['read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['read'], $user_id]);
}

// Получить уведомления
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread = count(array_filter($notifications, fn($n) => !$n['is_read']));

$page_title = 'Уведомления';
include 'header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
    <h2>🔔 Уведомления <?php if ($unread): ?><span style="background: #ef4444; color: white; padding: 2px 10px; border-radius: 20px; font-size: 14px;"><?php echo $unread; ?> новых</span><?php endif; ?></h2>
    
    <?php foreach ($notifications as $n): ?>
    <div style="background: <?php echo $n['is_read'] ? 'white' : '#f0f9ff'; ?>; padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid <?php echo $n['is_read'] ? '#e5e7eb' : '#3b82f6'; ?>;">
        <div style="display: flex; justify-content: space-between;">
            <strong><?php echo htmlspecialchars($n['title']); ?></strong>
            <span style="color: #6b7280; font-size: 12px;"><?php echo date('d.m.Y H:i', strtotime($n['created_at'])); ?></span>
        </div>
        <p style="margin: 10px 0;"><?php echo htmlspecialchars($n['message']); ?></p>
        <div style="display: flex; gap: 10px;">
            <?php if ($n['link']): ?>
            <a href="<?php echo $n['link']; ?>" style="color: #f97316;">Перейти →</a>
            <?php endif; ?>
            <?php if (!$n['is_read']): ?>
            <a href="?read=<?php echo $n['id']; ?>" style="color: #6b7280;">Отметить прочитанным</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
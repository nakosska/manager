<?php
session_start();
require_once 'data.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = 'Профиль';
include 'header.php';

$storage = loadData();
$employees = $storage['employees'] ?? [];
$tasks = $storage['tasks'] ?? [];
$projects = $storage['projects'] ?? [];
$acts = $storage['acts'] ?? [];

// Ищем текущего пользователя
$current_user = null;
foreach ($employees as $emp) {
    if ($emp['id'] == $_SESSION['user_id']) {
        $current_user = $emp;
        break;
    }
}

// Если не нашли - создаем из сессии
if (!$current_user) {
    $current_user = [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
        'email' => $_SESSION['user_email'] ?? '',
        'phone' => '+7 (999) 123-45-67'
    ];
}

// Задачи пользователя
$user_tasks = array_filter($tasks, function($t) use ($current_user) {
    return ($t['assignee_id'] ?? 0) == $current_user['id'];
});
$user_tasks_count = count($user_tasks);
$user_completed_tasks = count(array_filter($user_tasks, function($t) {
    return ($t['status'] ?? '') == 'done';
}));
?>

<div class="profile-container">
 
    <div class="profile-header">
        <div class="profile-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="profile-name"><?php echo htmlspecialchars($current_user['name']); ?></div>
        <div class="profile-role"><?php echo htmlspecialchars($current_user['role']); ?></div>
        <span class="profile-badge">Активен</span>
    </div>

    <div class="profile-grid">
        <div class="profile-card">
            <h3>Личная информация</h3>
            <div class="info-row">
                <span class="info-label">Полное имя:</span>
                <span class="info-value"><?php echo htmlspecialchars($current_user['name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email:</span>
                <span class="info-value"><?php echo htmlspecialchars($current_user['email']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Телефон:</span>
                <span class="info-value"><?php echo htmlspecialchars($current_user['phone'] ?? '+7 (999) 123-45-67'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Должность:</span>
                <span class="info-value"><?php echo htmlspecialchars($current_user['role']); ?></span>
            </div>
        </div>

        <div class="profile-card">
            <h3>Статистика</h3>
            <div class="stat-row">
                <span class="stat-label">Всего задач:</span>
                <span class="stat-value"><?php echo $user_tasks_count; ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">Выполнено:</span>
                <span class="stat-value"><?php echo $user_completed_tasks; ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-label">В работе:</span>
                <span class="stat-value"><?php echo $user_tasks_count - $user_completed_tasks; ?></span>
            </div>
        </div>
    </div>
    
    <?php if ($current_user['role'] == 'Менеджер'): ?>
    <div class="profile-card" style="margin-top: 20px;">
        <h3>Сводка по системе</h3>
        <div class="stats-mini">
            <div class="stat-mini-item">
                <span class="stat-mini-label">Всего проектов:</span>
                <span class="stat-mini-value"><?php echo count($projects); ?></span>
            </div>
            <div class="stat-mini-item">
                <span class="stat-mini-label">Всего задач:</span>
                <span class="stat-mini-value"><?php echo count($tasks); ?></span>
            </div>
            <div class="stat-mini-item">
                <span class="stat-mini-label">Сотрудников:</span>
                <span class="stat-mini-value"><?php echo count($employees); ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
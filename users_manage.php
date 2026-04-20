<?php
session_start();
require_once 'config/database.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!in_array($_SESSION['user_role'], ['Менеджер', 'Директор'])) {
    header('Location: dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Создание пользователя
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create'])) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Прораб';
    $phone = $_POST['phone'] ?? '';
    
    if ($name && $email && $password) {
        $result = Auth::register($name, $email, $password, $role, $phone);
        if ($result['success']) {
            $message = "✅ Пользователь $name успешно создан!";
        } else {
            $error = $result['message'];
        }
    } else {
        $error = 'Заполните все обязательные поля';
    }
}

// Удаление пользователя
if (isset($_GET['delete']) && $_SESSION['user_role'] == 'Менеджер') {
    $id = (int)$_GET['delete'];
    
    // Нельзя удалить самого себя
    if ($id != $_SESSION['user_id']) {
        // Проверяем, есть ли у пользователя задачи
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ?");
        $stmt->execute([$id]);
        $has_tasks = $stmt->fetchColumn() > 0;
        
        if ($has_tasks) {
            $error = "Нельзя удалить пользователя, у которого есть задачи. Сначала переназначьте задачи.";
        } else {
            // Проверяем, не директор ли это
            $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $role = $stmt->fetchColumn();
            
            if ($role == 'Директор') {
                $error = "Нельзя удалить директора";
            } else {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = "✅ Пользователь удален";
            }
        }
    } else {
        $error = "Нельзя удалить самого себя";
    }
}

// Деактивация/активация пользователя
if (isset($_GET['toggle']) && $_SESSION['user_role'] == 'Менеджер') {
    $id = (int)$_GET['toggle'];
    
    if ($id != $_SESSION['user_id']) {
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $message = "✅ Статус пользователя изменен";
    } else {
        $error = "Нельзя деактивировать самого себя";
    }
}

// Получаем всех пользователей
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$page_title = 'Управление пользователями';
include 'header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    
    <?php if ($message): ?>
        <div style="background: #d1fae5; color: #10b981; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div style="background: #fee2e2; color: #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Форма создания -->
    <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 30px;">
        <h3>➕ Создать нового пользователя</h3>
        <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-top: 20px;">
            <input type="text" name="name" placeholder="ФИО" required style="padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">
            <input type="email" name="email" placeholder="Email" required style="padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">
            <input type="password" name="password" placeholder="Пароль" required style="padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">
            <input type="tel" name="phone" placeholder="Телефон" style="padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">
            <select name="role" required style="padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;">
                <option value="Прораб">Прораб</option>
                <option value="Бухгалтер">Бухгалтер</option>
                <?php if ($_SESSION['user_role'] == 'Директор'): ?>
                <option value="Менеджер">Менеджер</option>
                <?php endif; ?>
            </select>
            <button type="submit" name="create" style="background: #f97316; color: white; border: none; padding: 10px; border-radius: 8px; cursor: pointer;">
                Создать
            </button>
        </form>
    </div>
    
    <!-- Список пользователей -->
    <div style="background: white; padding: 20px; border-radius: 12px;">
        <h3>👥 Список пользователей</h3>
        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background: #f8fafc;">
                    <th style="padding: 12px; text-align: left;">ID</th>
                    <th style="padding: 12px; text-align: left;">Имя</th>
                    <th style="padding: 12px; text-align: left;">Email</th>
                    <th style="padding: 12px; text-align: left;">Роль</th>
                    <th style="padding: 12px; text-align: left;">Телефон</th>
                    <th style="padding: 12px; text-align: left;">Статус</th>
                    <th style="padding: 12px; text-align: left;">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 12px;"><?php echo $u['id']; ?></td>
                    <td style="padding: 12px;"><?php echo htmlspecialchars($u['name']); ?></td>
                    <td style="padding: 12px;"><?php echo $u['email']; ?></td>
                    <td style="padding: 12px;"><?php echo $u['role']; ?></td>
                    <td style="padding: 12px;"><?php echo $u['phone'] ?? '—'; ?></td>
                    <td style="padding: 12px;">
                        <?php if ($u['is_active']): ?>
                            <span style="color: green;">✅ Активен</span>
                        <?php else: ?>
                            <span style="color: red;">❌ Заблокирован</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px;">
                        <?php if ($_SESSION['user_role'] == 'Менеджер' && $u['id'] != $_SESSION['user_id'] && $u['role'] != 'Директор'): ?>
                            <a href="?toggle=<?php echo $u['id']; ?>" style="color: #f97316; margin-right: 10px; text-decoration: none;">
                                <?php echo $u['is_active'] ? '🚫 Блокировать' : '✅ Активировать'; ?>
                            </a>
                            <a href="?delete=<?php echo $u['id']; ?>" 
                               onclick="return confirm('Вы уверены, что хотите удалить пользователя?')"
                               style="color: #ef4444; text-decoration: none;">
                                🗑️ Удалить
                            </a>
                        <?php elseif ($u['id'] == $_SESSION['user_id']): ?>
                            <span style="color: #9ca3af;">Это вы</span>
                        <?php else: ?>
                            <span style="color: #9ca3af;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>
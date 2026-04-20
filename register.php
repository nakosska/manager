<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? 'Прораб';
    $phone = $_POST['phone'] ?? '';
    
    if ($password !== $password_confirm) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 3) {
        $error = 'Пароль должен быть не менее 3 символов';
    } elseif (empty($name) || empty($email)) {
        $error = 'Заполните все обязательные поля';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email уже используется';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("
                    INSERT INTO users (name, email, password, role, phone, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, 1, NOW())
                ");
                $stmt->execute([$name, $email, $hashed, $role, $phone]);
                $success = 'Регистрация успешна! Теперь вы можете войти.';
            }
        } catch (Exception $e) {
            $error = 'Ошибка: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-logo">
                <i class="fas fa-hard-hat"></i>
                <h2>Регистрация</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" style="background: #d1fae5; color: #10b981;">
                    <?php echo $success; ?>
                    <br><a href="login.php">Перейти на вход</a>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>ФИО *</label>
                    <input type="text" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Телефон</label>
                    <input type="tel" name="phone">
                </div>
                
                <div class="form-group">
                    <label>Роль *</label>
                    <select name="role" required>
                        <option value="Прораб">Прораб</option>
                        <option value="Бухгалтер">Бухгалтер</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Пароль *</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label>Подтверждение пароля *</label>
                    <input type="password" name="password_confirm" required>
                </div>
                
                <button type="submit" class="btn-primary btn-block">Зарегистрироваться</button>
            </form>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="login.php">Вернуться на вход</a>
            </div>
        </div>
    </div>
</body>
</html>
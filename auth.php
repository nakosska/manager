<?php
require_once __DIR__ . '/config/database.php';

class Auth {
    
    public static function login($email, $password) {
        try {
            $db = Database::getInstance()->getConnection();
            
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_email'] = $user['email'];
                return true;
            }
            
            return false;
            
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public static function register($name, $email, $password, $role, $phone = null) {
        try {
            $db = Database::getInstance()->getConnection();
            
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email уже используется'];
            }
            
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, role, phone, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            
            $stmt->execute([$name, $email, $hashed, $role, $phone]);
            
            return ['success' => true, 'user_id' => $db->lastInsertId()];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public static function checkAuth() {
        return isset($_SESSION['user_id']);
    }
    
    public static function logout() {
        session_destroy();
    }
}
?>
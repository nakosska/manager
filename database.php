<?php
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $host = 'localhost';
            $port = '3306'; // Если поменяли порт - укажите новый
            $dbname = 'project_manager';
            $user = 'root';
            $pass = '';
            
            $this->connection = new PDO(
                "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (PDOException $e) {
            die("❌ Ошибка БД: " . $e->getMessage() . 
                "<br>Проверьте что MySQL запущен в XAMPP (должен быть зеленый)");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}
?>
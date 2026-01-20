<?php
// auth.php
require_once 'config.php';

class Auth {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getPDO();
    }
    
    public function register($name, $email, $password, $user_type, $phone = null, $company = null) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (name, email, password, user_type, phone, company_name) 
                VALUES (:name, :email, :password, :user_type, :phone, :company)";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashed_password,
            ':user_type' => $user_type,
            ':phone' => $phone,
            ':company' => $company
        ]);
    }
    
    public function login($email, $password) {
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            $_SESSION['user'] = $user;
            return $user;
        }
        return false;
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user']);
    }
    
    public function getUser() {
        return $_SESSION['user'] ?? null;
    }
}
?>

<?php
// api/users.php
require_once '../config.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

switch($method) {
    case 'GET':
        // Get user data
        if(isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT id, name, email, user_type, phone, company_name, 
                                  created_at FROM users WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_response($user ?: []);
        } else {
            // Admin: get all users
            if(isAdmin()) {
                $sql = "SELECT id, name, email, user_type, phone, company_name, 
                       status, created_at FROM users";
                $stmt = $pdo->query($sql);
                echo json_response($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
        }
        break;
        
    case 'PUT':
        // Update user profile
        if(!isLoggedIn()) {
            echo json_response(['error' => 'Unauthorized'], 401);
            break;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $sql = "UPDATE users SET name=?, phone=?, company_name=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            $data['name'], $data['phone'], $data['company_name'],
            $_SESSION['user']['id']
        ]);
        
        if($success) {
            $_SESSION['user']['name'] = $data['name'];
            $_SESSION['user']['phone'] = $data['phone'];
            $_SESSION['user']['company_name'] = $data['company_name'];
        }
        
        echo json_response(['success' => $success]);
        break;
}
?>

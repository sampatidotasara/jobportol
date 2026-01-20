<?php
// api/applications.php
require_once '../config.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

switch($method) {
    case 'GET':
        if(isset($_GET['job_id'])) {
            // Get applications for a specific job (employer view)
            $sql = "SELECT a.*, u.name as student_name, u.email, u.phone 
                   FROM applications a 
                   JOIN users u ON a.student_id = u.id 
                   WHERE a.job_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_GET['job_id']]);
            echo json_response($stmt->fetchAll(PDO::FETCH_ASSOC));
        } else if(isset($_GET['student_id'])) {
            // Get student's applications
            $sql = "SELECT a.*, j.title, j.company, j.location, j.salary 
                   FROM applications a 
                   JOIN jobs j ON a.job_id = j.id 
                   WHERE a.student_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_GET['student_id']]);
            echo json_response($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        break;
        
    case 'POST':
        // Apply for a job
        $data = json_decode(file_get_contents('php://input'), true);
        
        if(!isLoggedIn() || $_SESSION['user']['user_type'] !== 'student') {
            echo json_response(['error' => 'Unauthorized'], 401);
            break;
        }
        
        $sql = "INSERT INTO applications (job_id, student_id, employer_id, cover_letter) 
                VALUES (:job_id, :student_id, 
                (SELECT employer_id FROM jobs WHERE id = :job_id), :cover_letter)";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            ':job_id' => $data['job_id'],
            ':student_id' => $_SESSION['user']['id'],
            ':cover_letter' => $data['cover_letter'] ?? ''
        ]);
        
        echo json_response(['success' => $success]);
        break;
        
    case 'PUT':
        // Update application status (employer action)
        if(!isLoggedIn() || $_SESSION['user']['user_type'] !== 'employer') {
            echo json_response(['error' => 'Unauthorized'], 401);
            break;
        }
        
        $data = json_decode

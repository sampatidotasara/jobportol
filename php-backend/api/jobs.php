<?php
// api/jobs.php
require_once '../config.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

switch($method) {
    case 'GET':
        // Get all jobs
        if(isset($_GET['id'])) {
            // Get single job
            $stmt = $pdo->prepare("SELECT j.*, u.company_name FROM jobs j 
                                  LEFT JOIN users u ON j.employer_id = u.id 
                                  WHERE j.id = ?");
            $stmt->execute([$_GET['id']]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_response($job ?: []);
        } else {
            // Get all jobs with filters
            $sql = "SELECT j.*, u.company_name FROM jobs j 
                   LEFT JOIN users u ON j.employer_id = u.id 
                   WHERE j.status = 'active'";
            
            $params = [];
            if(isset($_GET['employer_id'])) {
                $sql .= " AND j.employer_id = ?";
                $params[] = $_GET['employer_id'];
            }
            if(isset($_GET['location'])) {
                $sql .= " AND j.location LIKE ?";
                $params[] = '%' . $_GET['location'] . '%';
            }
            
            $sql .= " ORDER BY j.posted_date DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_response($jobs);
        }
        break;
        
    case 'POST':
        // Create new job
        $data = json_decode(file_get_contents('php://input'), true);
        
        if(!isLoggedIn() || $_SESSION['user']['user_type'] !== 'employer') {
            echo json_response(['error' => 'Unauthorized'], 401);
            break;
        }
        
        $sql = "INSERT INTO jobs (employer_id, title, company, location, salary, 
                description, requirements, job_type) 
                VALUES (:employer_id, :title, :company, :location, :salary, 
                :description, :requirements, :job_type)";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            ':employer_id' => $_SESSION['user']['id'],
            ':title' => $data['title'],
            ':company' => $data['company'] ?? $_SESSION['user']['company_name'],
            ':location' => $data['location'],
            ':salary' => $data['salary'],
            ':description' => $data['description'],
            ':requirements' => $data['requirements'],
            ':job_type' => $data['job_type']
        ]);
        
        echo json_response(['success' => $success, 'job_id' => $pdo->lastInsertId()]);
        break;
        
    case 'PUT':
        // Update job
        parse_str(file_get_contents('php://input'), $data);
        if(isset($_GET['id'])) {
            $sql = "UPDATE jobs SET title=?, location=?, salary=?, description=?, 
                    requirements=?, job_type=? WHERE id=? AND employer_id=?";
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute([
                $data['title'], $data['location'], $data['salary'],
                $data['description'], $data['requirements'], $data['job_type'],
                $_GET['id'], $_SESSION['user']['id']
            ]);
            echo json_response(['success' => $success]);
        }
        break;
        
    case 'DELETE':
        // Delete job
        if(isset($_GET['id'])) {
            $sql = "DELETE FROM jobs WHERE id=? AND employer_id=?";
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute([$_GET['id'], $_SESSION['user']['id']]);
            echo json_response(['success' => $success]);
        }
        break;
}
?>

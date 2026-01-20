<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'student') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'];
    $city = $_POST['city'];
    $gender = $_POST['gender'];
    $work_mode = $_POST['work_mode'];
    $looking_for = $_POST['looking_for'];
    $languages = $_POST['languages'];
    
    $query = "UPDATE students SET 
              first_name = :first_name,
              last_name = :last_name,
              phone = :phone,
              city = :city,
              gender = :gender,
              work_mode = :work_mode,
              looking_for = :looking_for,
              languages = :languages,
              updated_at = NOW()
              WHERE id = :id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_name', $first_name);
    $stmt->bindParam(':last_name', $last_name);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':city', $city);
    $stmt->bindParam(':gender', $gender);
    $stmt->bindParam(':work_mode', $work_mode);
    $stmt->bindParam(':looking_for', $looking_for);
    $stmt->bindParam(':languages', $languages);
    $stmt->bindParam(':id', $_SESSION['user_id']);
    
    if($stmt->execute()) {
        // Update interests
        if(isset($_POST['interests'])) {
            // Delete existing interests
            $delete_query = "DELETE FROM student_interests WHERE student_id = :student_id";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->bindParam(':student_id', $_SESSION['user_id']);
            $delete_stmt->execute();
            
            // Insert new interests
            $interests = $_POST['interests'];
            foreach($interests as $interest) {
                $interest_query = "INSERT INTO student_interests (student_id, interest) VALUES (:student_id, :interest)";
                $interest_stmt = $db->prepare($interest_query);
                $interest_stmt->bindParam(':student_id', $_SESSION['user_id']);
                $interest_stmt->bindParam(':interest', $interest);
                $interest_stmt->execute();
            }
        }
        
        header("Location: student.php?success=1");
        exit();
    } else {
        echo "Error updating profile!";
    }
}
?>

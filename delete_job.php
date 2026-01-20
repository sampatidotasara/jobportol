<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in as employer
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Check if job ID is provided
if(!isset($_GET['id'])) {
    header("Location: employer.php");
    exit();
}

$job_id = $_GET['id'];

// Verify job belongs to employer
$check_query = "SELECT id FROM jobs WHERE id = :id AND employer_id = :employer_id";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':id', $job_id);
$check_stmt->bindParam(':employer_id', $_SESSION['user_id']);
$check_stmt->execute();

if($check_stmt->rowCount() == 0) {
    header("Location: employer.php?error=Job not found or access denied");
    exit();
}

// Delete the job
$delete_query = "DELETE FROM jobs WHERE id = :id AND employer_id = :employer_id";
$delete_stmt = $db->prepare($delete_query);
$delete_stmt->bindParam(':id', $job_id);
$delete_stmt->bindParam(':employer_id', $_SESSION['user_id']);

if($delete_stmt->execute()) {
    // Also delete related applications
    $delete_apps_query = "DELETE FROM applications WHERE job_id = :job_id";
    $delete_apps_stmt = $db->prepare($delete_apps_query);
    $delete_apps_stmt->bindParam(':job_id', $job_id);
    $delete_apps_stmt->execute();
    
    // Update employer's job count
    $update_count_query = "UPDATE employers SET total_jobs_posted = total_jobs_posted - 1 WHERE id = :employer_id";
    $update_count_stmt = $db->prepare($update_count_query);
    $update_count_stmt->bindParam(':employer_id', $_SESSION['user_id']);
    $update_count_stmt->execute();
    
    header("Location: employer.php?success=Job deleted successfully");
    exit();
} else {
    header("Location: employer.php?error=Error deleting job");
    exit();
}
?>

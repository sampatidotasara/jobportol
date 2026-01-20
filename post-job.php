<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $job_type = $_POST['job_type'];
    $location = $_POST['location'];
    $salary_min = $_POST['salary_min'];
    $salary_max = $_POST['salary_max'];
    $salary_type = $_POST['salary_type'];
    $requirements = $_POST['requirements'];
    $skills_required = $_POST['skills_required'];
    
    $query = "INSERT INTO jobs (employer_id, title, description, job_type, location, 
              salary_min, salary_max, salary_type, requirements, skills_required) 
              VALUES (:employer_id, :title, :description, :job_type, :location, 
              :salary_min, :salary_max, :salary_type, :requirements, :skills_required)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employer_id', $_SESSION['user_id']);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':job_type', $job_type);
    $stmt->bindParam(':location', $location);
    $stmt->bindParam(':salary_min', $salary_min);
    $stmt->bindParam(':salary_max', $salary_max);
    $stmt->bindParam(':salary_type', $salary_type);
    $stmt->bindParam(':requirements', $requirements);
    $stmt->bindParam(':skills_required', $skills_required);
    
    if($stmt->execute()) {
        // Update employer's total jobs count
        $update_query = "UPDATE employers SET total_jobs_posted = total_jobs_posted + 1 WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':id', $_SESSION['user_id']);
        $update_stmt->execute();
        
        header("Location: employer.php?success=1");
        exit();
    } else {
        $error = "Error posting job!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Post New Job</title>
    <!-- Add your CSS styles here -->
</head>
<body>
    <h1>Post New Job</h1>
    <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST">
        <input type="text" name="title" placeholder="Job Title" required><br>
        <textarea name="description" placeholder="Job Description" required></textarea><br>
        <select name="job_type" required>
            <option value="full_time">Full Time</option>
            <option value="part_time">Part Time</option>
            <option value="internship">Internship</option>
            <option value="contract">Contract</option>
        </select><br>
        <input type="text" name="location" placeholder="Location" required><br>
        <input type="number" name="salary_min" placeholder="Min Salary" required><br>
        <input type="number" name="salary_max" placeholder="Max Salary" required><br>
        <select name="salary_type" required>
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly</option>
            <option value="fixed">Fixed</option>
        </select><br>
        <textarea name="requirements" placeholder="Requirements"></textarea><br>
        <textarea name="skills_required" placeholder="Skills Required"></textarea><br>
        <button type="submit">Post Job</button>
    </form>
</body>
</html>

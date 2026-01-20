<?php
session_start();
require_once 'config/database.php';

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if user is logged in as student
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'student') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get student data
$query = "SELECT * FROM students WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get student interests
$interests_query = "SELECT interest FROM student_interests WHERE student_id = :student_id";
$interests_stmt = $db->prepare($interests_query);
$interests_stmt->bindParam(':student_id', $_SESSION['user_id']);
$interests_stmt->execute();
$interests = $interests_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get job listings (last 10 active jobs)
$jobs_query = "SELECT j.*, e.company_name FROM jobs j 
               JOIN employers e ON j.employer_id = e.id 
               WHERE j.status = 'active' 
               ORDER BY j.created_at DESC LIMIT 10";
$jobs_stmt = $db->prepare($jobs_query);
$jobs_stmt->execute();
$jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get internship listings
$internships_query = "SELECT j.*, e.company_name FROM jobs j 
                     JOIN employers e ON j.employer_id = e.id 
                     WHERE j.job_type = 'internship' AND j.status = 'active' 
                     ORDER BY j.created_at DESC LIMIT 10";
$internships_stmt = $db->prepare($internships_query);
$internships_stmt->execute();
$internships = $internships_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread messages count
$unread_query = "SELECT COUNT(*) as unread_count FROM messages 
                WHERE receiver_id = :student_id 
                AND receiver_type = 'student' 
                AND is_read = 0";
$unread_stmt = $db->prepare($unread_query);
$unread_stmt->bindParam(':student_id', $_SESSION['user_id']);
$unread_stmt->execute();
$unread = $unread_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent messages
$messages_query = "SELECT m.*, e.company_name, j.title as job_title 
                  FROM messages m
                  LEFT JOIN employers e ON m.sender_id = e.id AND m.sender_type = 'employer'
                  LEFT JOIN jobs j ON m.job_id = j.id
                  WHERE m.receiver_id = :student_id AND m.receiver_type = 'student'
                  ORDER BY m.sent_at DESC LIMIT 4";
$messages_stmt = $db->prepare($messages_query);
$messages_stmt->bindParam(':student_id', $_SESSION['user_id']);
$messages_stmt->execute();
$recent_messages = $messages_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user applications
$applications_query = "SELECT a.*, j.title, e.company_name 
                      FROM applications a
                      JOIN jobs j ON a.job_id = j.id
                      JOIN employers e ON j.employer_id = e.id
                      WHERE a.student_id = :student_id
                      ORDER BY a.applied_at DESC";
$applications_stmt = $db->prepare($applications_query);
$applications_stmt->bindParam(':student_id', $_SESSION['user_id']);
$applications_stmt->execute();
$applications = $applications_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Security token invalid. Please try again.";
    } else {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone']);
        $city = trim($_POST['city']);
        $gender = $_POST['gender'];
        $user_type = $_POST['user_type'];
        
        // Handle checkboxes
        $work_mode = '';
        if(isset($_POST['work_mode']) && is_array($_POST['work_mode'])) {
            $work_mode = implode(',', $_POST['work_mode']);
        } elseif(isset($_POST['work_mode'])) {
            $work_mode = $_POST['work_mode'];
        }
        
        $looking_for = '';
        if(isset($_POST['looking_for']) && is_array($_POST['looking_for'])) {
            $looking_for = implode(',', $_POST['looking_for']);
        } elseif(isset($_POST['looking_for'])) {
            $looking_for = $_POST['looking_for'];
        }
        
        $languages = trim($_POST['languages']);
        $interests_input = $_POST['interests'] ?? [];
        
        // Validate required fields
        $errors = [];
        if(empty($first_name)) $errors[] = "First name is required";
        if(empty($phone)) $errors[] = "Phone number is required";
        if(empty($city)) $errors[] = "City is required";
        if(empty($gender)) $errors[] = "Gender is required";
        if(empty($user_type)) $errors[] = "User type is required";
        if(empty($work_mode)) $errors[] = "Work mode is required";
        if(empty($looking_for)) $errors[] = "Please specify what you're looking for";
        if(empty($languages)) $errors[] = "Languages are required";
        
        // Validate phone format
        if(!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = "Phone number must be 10 digits";
        }
        
        // If interests is a string, convert to array
        if(is_string($interests_input)) {
            $interests_list = explode(',', $interests_input);
            $interests_list = array_filter(array_map('trim', $interests_list));
        } else {
            $interests_list = $interests_input;
        }
        
        if(empty($errors)) {
            $update_query = "UPDATE students SET 
                            first_name = :first_name,
                            last_name = :last_name,
                            phone = :phone,
                            city = :city,
                            gender = :gender,
                            user_type = :user_type,
                            work_mode = :work_mode,
                            looking_for = :looking_for,
                            languages = :languages,
                            updated_at = NOW()
                            WHERE id = :id";
            
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':first_name', $first_name);
            $update_stmt->bindParam(':last_name', $last_name);
            $update_stmt->bindParam(':phone', $phone);
            $update_stmt->bindParam(':city', $city);
            $update_stmt->bindParam(':gender', $gender);
            $update_stmt->bindParam(':user_type', $user_type);
            $update_stmt->bindParam(':work_mode', $work_mode);
            $update_stmt->bindParam(':looking_for', $looking_for);
            $update_stmt->bindParam(':languages', $languages);
            $update_stmt->bindParam(':id', $_SESSION['user_id']);
            
            try {
                $db->beginTransaction();
                
                if($update_stmt->execute()) {
                    // Update interests
                    $delete_interests = "DELETE FROM student_interests WHERE student_id = :student_id";
                    $delete_stmt = $db->prepare($delete_interests);
                    $delete_stmt->bindParam(':student_id', $_SESSION['user_id']);
                    $delete_stmt->execute();
                    
                    // Insert new interests
                    foreach($interests_list as $interest) {
                        $interest = trim($interest);
                        if(!empty($interest)) {
                            $interest_query = "INSERT INTO student_interests (student_id, interest) VALUES (:student_id, :interest)";
                            $interest_stmt = $db->prepare($interest_query);
                            $interest_stmt->bindParam(':student_id', $_SESSION['user_id']);
                            $interest_stmt->bindParam(':interest', $interest);
                            $interest_stmt->execute();
                        }
                    }
                    
                    $db->commit();
                    $success_message = "Profile updated successfully!";
                    
                    // Refresh student data
                    $stmt->execute();
                    $student = $stmt->fetch(PDO::FETCH_ASSOC);
                    $interests_stmt->execute();
                    $interests = $interests_stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    // Regenerate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } else {
                    $error_message = "Error updating profile!";
                }
            } catch (PDOException $e) {
                $db->rollBack();
                $error_message = "Database error: " . $e->getMessage();
            }
        } else {
            $error_message = implode("<br>", $errors);
        }
    }
}

// Generate new CSRF token for form
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>UDHOGIX - Student Dashboard</title>
<style>
/* GLOBAL */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background: #f5f5f5;
  color: #333;
  line-height: 1.6;
  min-height: 100vh;
}

/* NAVBAR */
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 35px;
  background: rgba(255,255,255,0.9);
  border-bottom: 2px solid #0288d1;
  box-shadow: 0 5px 20px rgba(0,0,0,0.1);
  position: relative;
  z-index: 100;
}

.logo {
  font-size: 26px;
  font-weight: bold;
  color: #01579b;
  letter-spacing: 1px;
  position: relative;
  overflow: hidden;
  cursor: pointer;
}

.logo::after {
  content: "";
  position: absolute;
  top: 0;
  left: -100%;
  height: 100%;
  width: 100%;
  background: linear-gradient(120deg, transparent, rgba(255,255,255,0.9), transparent);
  animation: shine 2.5s infinite;
}

@keyframes shine {
  0% { left: -100%; }
  50% { left: 100%; }
  100% { left: 100%; }
}

.nav-right {
  display: flex;
  align-items: center;
  gap: 35px;
}

.nav-item, .message-btn {
  position: relative;
  font-size: 16px;
  cursor: pointer;
  padding: 10px;
  color: #01579b;
  font-weight: 600;
  transition: 0.3s;
}

.nav-item:hover, .message-btn:hover {
  color: #0288d1;
}

.dropdown {
  position: absolute;
  top: 45px;
  left: 0;
  background: white;
  padding: 15px;
  border-radius: 10px;
  box-shadow: 0px 5px 20px rgba(0,0,0,0.15);
  min-width: 250px;
  display: none;
  z-index: 10;
}

.nav-item.active .dropdown {
  display: block;
}

.dropdown a {
  display: block;
  text-decoration: none;
  color: #333;
  padding: 7px 0;
  font-size: 14px;
}

.dropdown a:hover {
  color: #0288d1;
}

/* MESSAGES DROPDOWN */
.messages-dropdown {
  width: 400px;
  max-height: 500px;
  overflow-y: auto;
  padding: 0;
}

.messages-header {
  padding: 15px;
  border-bottom: 1px solid #e0e0e0;
  font-weight: bold;
  color: #333;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.messages-header h3 {
  margin: 0;
  font-size: 18px;
}

.unread-badge {
  background-color: #0288d1;
  color: white;
  border-radius: 50%;
  width: 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
}

.messages-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.message-item {
  padding: 15px;
  border-bottom: 1px solid #f0f0f0;
  cursor: pointer;
  transition: background-color 0.2s;
}

.message-item:hover {
  background-color: #f9f9f9;
}

.message-item.unread {
  background-color: #e3f2fd;
}

.message-company {
  font-weight: bold;
  color: #333;
  margin-bottom: 5px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.message-role {
  color: #666;
  font-size: 14px;
  margin-bottom: 5px;
}

.message-preview {
  color: #888;
  font-size: 13px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.message-preview .you {
  color: #0288d1;
  font-weight: 500;
}

.message-time {
  font-size: 12px;
  color: #aaa;
}

.message-item.unread .message-company {
  color: #0288d1;
}

.message-item.unread .message-role {
  color: #444;
}

.message-item.unread .message-preview {
  color: #666;
}

.messages-footer {
  padding: 10px 15px;
  text-align: center;
  border-top: 1px solid #e0e0e0;
  font-size: 14px;
  color: #0288d1;
  cursor: pointer;
}

.messages-footer:hover {
  background-color: #f5f5f5;
}

/* MAIN CONTENT - HOME PAGE */
.main-content {
  max-width: 1200px;
  margin: 30px auto;
  padding: 0 20px;
}

.welcome-container {
  background: white;
  border-radius: 10px;
  padding: 40px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  text-align: center;
  margin-bottom: 30px;
}

.welcome-container h1 {
  color: #01579b;
  margin-bottom: 20px;
  font-size: 2.5rem;
}

.welcome-container p {
  color: #666;
  margin-bottom: 30px;
  font-size: 1.2rem;
}

.features {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
  margin-top: 40px;
}

.feature-card {
  background: white;
  border-radius: 10px;
  padding: 25px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  text-align: center;
  transition: transform 0.3s, box-shadow 0.3s;
  border: 1px solid #e0e0e0;
}

.feature-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.feature-card h3 {
  color: #0288d1;
  margin-bottom: 15px;
  font-size: 1.5rem;
}

.feature-card p {
  color: #666;
  line-height: 1.6;
}

/* JOB AND INTERNSHIP LISTINGS */
.listings-container {
  display: grid;
  grid-template-columns: 1fr;
  gap: 30px;
}

.listing-section {
  background: white;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  overflow: hidden;
}

.listing-header {
  padding: 20px 30px;
  border-bottom: 1px solid #e0e0e0;
  background: #fafafa;
}

.listing-header h2 {
  color: #01579b;
  margin-bottom: 5px;
  font-size: 1.8rem;
}

.listing-header p {
  color: #666;
  font-size: 14px;
  margin: 0;
}

.listing-items {
  padding: 0;
}

.listing-item {
  padding: 20px 30px;
  border-bottom: 1px solid #f0f0f0;
  transition: background-color 0.2s;
  cursor: pointer;
}

.listing-item:hover {
  background-color: #f9f9f9;
}

.listing-item:last-child {
  border-bottom: none;
}

.listing-badge {
  display: inline-block;
  background: #e8f5e9;
  color: #2e7d32;
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 12px;
  margin-bottom: 10px;
}

.listing-title {
  font-size: 18px;
  font-weight: 600;
  color: #333;
  margin-bottom: 5px;
}

.listing-company {
  font-size: 16px;
  color: #666;
  margin-bottom: 5px;
}

.listing-location {
  font-size: 14px;
  color: #888;
  margin-bottom: 5px;
}

.listing-salary {
  font-size: 14px;
  color: #0288d1;
  font-weight: 600;
}

.listing-duration {
  font-size: 14px;
  color: #888;
  margin-top: 5px;
}

.listing-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
}

.listing-table th, .listing-table td {
  padding: 15px;
  text-align: left;
  border-bottom: 1px solid #e0e0e0;
}

.listing-table th {
  font-weight: 600;
  color: #333;
  background: #f5f5f5;
}

.listing-table td {
  color: #666;
}

.view-details {
  color: #0288d1;
  font-weight: 600;
  cursor: pointer;
}

.view-details:hover {
  text-decoration: underline;
}

/* MAIN CONTENT - EDIT RESUME PAGE */
.profile-container {
  background: white;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  overflow: hidden;
  display: none;
}

.profile-header {
  background: #0288d1;
  color: white;
  padding: 20px 30px;
}

.profile-header h1 {
  font-size: 24px;
  margin-bottom: 5px;
}

.profile-header p {
  opacity: 0.9;
}

.profile-body {
  padding: 30px;
}

.progress-bar {
  display: flex;
  margin-bottom: 30px;
  border-bottom: 1px solid #e0e0e0;
  padding-bottom: 20px;
}

.progress-step {
  flex: 1;
  text-align: center;
  position: relative;
}

.progress-step:not(:last-child):after {
  content: '';
  position: absolute;
  top: 15px;
  right: -50%;
  width: 100%;
  height: 2px;
  background: #e0e0e0;
  z-index: 1;
}

.step-number {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #e0e0e0;
  color: #666;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 10px;
  position: relative;
  z-index: 2;
  font-weight: bold;
}

.step-label {
  font-size: 14px;
  color: #666;
}

.progress-step.active .step-number {
  background: #0288d1;
  color: white;
}

.progress-step.active .step-label {
  color: #0288d1;
  font-weight: 600;
}

.progress-step.completed .step-number {
  background: #4caf50;
  color: white;
}

.progress-step.completed:not(:last-child):after {
  background: #4caf50;
}

/* FORM STYLES */
.form-section {
  margin-bottom: 30px;
  padding: 20px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  background: #fafafa;
}

.form-section h2 {
  font-size: 20px;
  margin-bottom: 15px;
  color: #333;
  display: flex;
  align-items: center;
  padding-bottom: 10px;
  border-bottom: 1px solid #e0e0e0;
}

.form-section h2:before {
  content: '●';
  margin-right: 10px;
  color: #0288d1;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #333;
}

.required:after {
  content: ' *';
  color: #e53935;
}

.form-control {
  width: 100%;
  padding: 12px 15px;
  border: 1px solid #ddd;
  border-radius: 5px;
  font-size: 16px;
  transition: border-color 0.3s;
}

.form-control:focus {
  border-color: #0288d1;
  outline: none;
  box-shadow: 0 0 0 2px rgba(2, 136, 209, 0.2);
}

.checkbox-group, .radio-group {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
  margin-top: 10px;
}

.checkbox-item, .radio-item {
  display: flex;
  align-items: center;
  padding: 8px 12px;
  background: white;
  border-radius: 5px;
  border: 1px solid #e0e0e0;
}

.checkbox-item input, .radio-item input {
  margin-right: 8px;
}

.interest-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-top: 15px;
}

.interest-item {
  padding: 10px 15px;
  border: 1px solid #ddd;
  border-radius: 5px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s;
  background: white;
}

.interest-item:hover {
  background: #f5f5f5;
  border-color: #0288d1;
}

.interest-item.selected {
  background: #e3f2fd;
  border-color: #0288d1;
  color: #0288d1;
  font-weight: 600;
}

.language-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 10px;
}

.language-tag {
  display: flex;
  align-items: center;
  padding: 5px 12px;
  background: #e3f2fd;
  border-radius: 20px;
  font-size: 14px;
  border: 1px solid #0288d1;
}

.language-tag .remove {
  margin-left: 5px;
  cursor: pointer;
  color: #666;
  font-weight: bold;
}

.language-tag .remove:hover {
  color: #e53935;
}

.add-language {
  background: none;
  border: 1px dashed #0288d1;
  color: #0288d1;
  padding: 5px 12px;
  border-radius: 20px;
  cursor: pointer;
  font-size: 14px;
  transition: all 0.3s;
}

.add-language:hover {
  background: #e3f2fd;
}

.form-actions {
  display: flex;
  justify-content: space-between;
  margin-top: 30px;
  padding-top: 20px;
  border-top: 1px solid #e0e0e0;
}

.btn {
  padding: 12px 25px;
  border: none;
  border-radius: 5px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s;
  font-weight: 600;
}

.btn-primary {
  background: #0288d1;
  color: white;
}

.btn-primary:hover {
  background: #0277bd;
}

.btn-secondary {
  background: #f5f5f5;
  color: #333;
  border: 1px solid #ddd;
}

.btn-secondary:hover {
  background: #e0e0e0;
}

.btn-outline {
  background: white;
  border: 1px solid #0288d1;
  color: #0288d1;
}

.btn-outline:hover {
  background: #e3f2fd;
}

.upload-area {
  border: 2px dashed #ddd;
  border-radius: 5px;
  padding: 30px;
  text-align: center;
  margin-top: 10px;
  cursor: pointer;
  transition: border-color 0.3s;
  background: white;
}

.upload-area:hover {
  border-color: #0288d1;
  background: #fafafa;
}

.upload-area i {
  font-size: 40px;
  color: #0288d1;
  margin-bottom: 10px;
}

.upload-text {
  color: #666;
  font-size: 14px;
}

.upload-hint {
  font-size: 12px;
  color: #999;
  margin-top: 5px;
}

/* APPLICATIONS SECTION */
.applications-section {
  background: white;
  border-radius: 10px;
  padding: 30px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  margin-top: 30px;
}

.applications-section h2 {
  color: #01579b;
  margin-bottom: 20px;
  font-size: 1.8rem;
}

.application-item {
  padding: 15px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  margin-bottom: 15px;
  transition: all 0.3s;
}

.application-item:hover {
  border-color: #0288d1;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.application-status {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  margin-bottom: 10px;
}

.status-pending {
  background: #fff3cd;
  color: #856404;
}

.status-reviewed {
  background: #cce5ff;
  color: #004085;
}

.status-shortlisted {
  background: #d4edda;
  color: #155724;
}

.status-rejected {
  background: #f8d7da;
  color: #721c24;
}

.status-accepted {
  background: #d1ecf1;
  color: #0c5460;
}

/* HELP CENTER STYLES */
.help-center {
  background: white;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.05);
  overflow: hidden;
  margin-top: 30px;
}

.help-header {
  background: #0288d1;
  color: white;
  padding: 30px;
}

.help-header h1 {
  font-size: 28px;
  margin-bottom: 10px;
}

.help-header p {
  font-size: 18px;
  opacity: 0.9;
}

.help-content {
  padding: 30px;
}

.help-options {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.help-card {
  background-color: #f8f9fa;
  border-radius: 8px;
  padding: 20px;
  transition: transform 0.3s, box-shadow 0.3s;
  border-left: 4px solid #0288d1;
  cursor: pointer;
}

.help-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.help-card h3 {
  color: #2c3e50;
  margin-bottom: 10px;
  font-size: 18px;
}

.help-card p {
  color: #7f8c8d;
  font-size: 14px;
}

/* HIDDEN STATES */
.hidden {
  display: none;
}

/* MESSAGES/CONVERSATION STYLES */
.full-screen-messages {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: white;
  z-index: 1000;
  display: none;
  flex-direction: column;
}

.messages-header-full {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 30px;
  border-bottom: 1px solid #e0e0e0;
  background: #fafafa;
}

.messages-header-full h2 {
  color: #01579b;
  margin: 0;
}

.close-messages {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #666;
  padding: 5px;
}

.close-messages:hover {
  color: #e53935;
}

/* SAFETY TIPS MODAL */
.full-screen-safety-tips {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: white;
  z-index: 1000;
  display: none;
  flex-direction: column;
}

.safety-tips-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 30px;
  border-bottom: 1px solid #e0e0e0;
  background: #fafafa;
}

.safety-tips-header h2 {
  color: #01579b;
  margin: 0;
}

.close-safety-tips {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #666;
  padding: 5px;
}

.close-safety-tips:hover {
  color: #e53935;
}

.safety-tips-content {
  flex: 1;
  padding: 30px;
  overflow-y: auto;
  max-width: 1000px;
  margin: 0 auto;
  width: 100%;
}

.safety-tips-content h1 {
  color: #01579b;
  margin-bottom: 20px;
  font-size: 2rem;
}

.safety-tips-content p {
  margin-bottom: 20px;
  line-height: 1.6;
  color: #333;
}

.safety-tip-section {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 25px;
  margin-bottom: 25px;
  border-left: 4px solid #0288d1;
}

.safety-tip-section h3 {
  color: #01579b;
  margin-bottom: 15px;
  font-size: 1.3rem;
}

.safety-tip-section p {
  margin-bottom: 10px;
  color: #333;
}

.safety-tip-section ul {
  margin-left: 20px;
  margin-bottom: 15px;
}

.safety-tip-section li {
  margin-bottom: 8px;
  line-height: 1.5;
}

.warning-box {
  background: #fff3e0;
  border: 1px solid #ffb74d;
  border-radius: 8px;
  padding: 20px;
  margin: 25px 0;
}

.warning-box h4 {
  color: #e65100;
  margin-bottom: 10px;
  font-size: 1.1rem;
}

/* SUCCESS/ERROR MESSAGES */
.alert {
  padding: 15px 20px;
  border-radius: 5px;
  margin-bottom: 20px;
  font-weight: 500;
}

.alert-success {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

/* RESPONSIVE */
@media (max-width: 768px) {
  .navbar {
    padding: 15px 20px;
  }
  
  .nav-right {
    gap: 20px;
  }
  
  .interest-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .progress-step:not(:last-child):after {
    right: -40%;
  }
  
  .features {
    grid-template-columns: 1fr;
  }
  
  .welcome-container h1 {
    font-size: 2rem;
  }
  
  .welcome-container p {
    font-size: 1rem;
  }
  
  .form-actions {
    flex-direction: column;
    gap: 10px;
  }
  
  .form-actions .btn {
    width: 100%;
  }
  
  .messages-dropdown {
    width: 320px;
    right: 0;
    left: auto;
  }
  
  .help-options {
    grid-template-columns: 1fr;
  }
  
  .listing-table {
    display: block;
    overflow-x: auto;
  }
}

/* Animation for page transitions */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.main-content > div {
  animation: fadeIn 0.5s ease-out;
}
</style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
  <div class="logo" id="homeLogo">UDHOGIX</div>
  <div class="nav-right">
    <div class="nav-item">
      Jobs ▼
      <div class="dropdown">
        <a href="#" onclick="showAllJobs()">View All Jobs</a>
        <a href="#">Work from home</a>
        <a href="#">Jobs in Bangalore</a>
        <a href="#">Jobs in Delhi</a>
        <a href="#">Jobs in Hyderabad</a>
        <a href="#">Jobs in Gurgaon</a>
        <a href="#">Jobs in Kolkata</a>
        <a href="#">Jobs in Mumbai</a>
        <a href="#">Jobs in Pune</a>
        <a href="#">Jobs in Chennai</a>
        <a href="#">Jobs in Noida</a>
      </div>
    </div>
    <div class="nav-item">
      Internships ▼
      <div class="dropdown">
        <a href="#" onclick="showAllInternships()">View All Internships</a>
        <a href="#">Work from Home</a>
        <a href="#">Internship in Bangalore</a>
        <a href="#">Internship in Delhi</a>
        <a href="#">Internship in Hyderabad</a>
        <a href="#">Internship in Mumbai</a>
        <a href="#">Internship in Chennai</a>
        <a href="#">Internship in Pune</a>
        <a href="#">Internship in Kolkata</a>
        <a href="#">Internship in Jaipur</a>
        <a href="#">International Internship</a>
      </div>
    </div>
    <div class="nav-item">
      Messages ▼
      <div class="dropdown messages-dropdown">
        <div class="messages-header">
          <h3>All messages</h3>
          <div class="unread-badge"><?php echo $unread['unread_count']; ?></div>
        </div>
        <ul class="messages-list">
          <?php if(count($recent_messages) > 0): ?>
            <?php foreach($recent_messages as $message): ?>
            <li class="message-item <?php echo $message['is_read'] ? '' : 'unread'; ?>" 
                onclick="openMessage(<?php echo $message['id']; ?>)">
              <div class="message-company">
                <?php echo htmlspecialchars($message['company_name'] ?? 'Admin'); ?>
                <span class="message-time">
                  <?php echo date('d M', strtotime($message['sent_at'])); ?>
                </span>
              </div>
              <div class="message-role"><?php echo htmlspecialchars($message['job_title'] ?? 'Message'); ?></div>
              <div class="message-preview">
                <span><?php echo substr(htmlspecialchars($message['message']), 0, 50); ?>...</span>
              </div>
            </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li style="padding: 20px; text-align: center; color: #666;">
              No messages yet
            </li>
          <?php endif; ?>
        </ul>
        <div class="messages-footer" onclick="viewAllMessages()">
          View all messages
        </div>
      </div>
    </div>
    <div class="nav-item">
      Profile ▼
      <div class="dropdown">
        <a href="#" id="editResumeLink">Edit Resume</a>
        <a href="#" id="viewApplicationsLink">My Applications</a>
        <a href="#" id="safetyTipsLink">Safety Tips</a>
        <a href="#" id="helpCenterLink">Help Center</a>
        <a href="auth/logout.php" id="logoutLink">Log Out</a>
      </div>
    </div>
  </div>
</div>

<!-- MESSAGES -->
<div class="full-screen-messages" id="fullScreenMessages">
  <div class="messages-header-full">
    <h2>Messages</h2>
    <button class="close-messages" onclick="closeMessages()">×</button>
  </div>
  <div class="messages-container" style="padding: 20px;">
    <div id="messageContent" style="text-align: center; padding: 40px;">
      Select a message to view conversation
    </div>
  </div>
</div>

<!-- SAFETY TIPS -->
<div class="full-screen-safety-tips" id="fullScreenSafetyTips">
  <div class="safety-tips-header">
    <h2>Safety Tips</h2>
    <button class="close-safety-tips" onclick="closeSafetyTips()">×</button>
  </div>
  <div class="safety-tips-content">
    <h1>Safety Tips</h1>
    <p>At UDHOGIX, we are committed to making your online experience a safe and reliable one. The following information is designed to help internship/job seekers identify common red flags and avoid fraud.</p>
    
    <div class="safety-tip-section">
      <h3>Asking for money</h3>
      <p>If an employer asks you for money in the form of training fee, application/admission fee, security deposit, test fee, laptop fee, documentation fee, interview reservation fee, etc., please do not make any payment and report him/her immediately. Charging money is not only a violation of UDHOGIX's rules, it is often a scam.</p>
    </div>
    
    <div class="safety-tip-section">
      <h3>Discrepancy in job description</h3>
      <p>An employer could offer you a different job than what you had applied for on UDHOGIX. If the job offered involves any of the following, please report it:</p>
      <ul>
        <li>Consuming alcohol or smoking or inducing others to do so</li>
        <li>Promoting explicit religious content, a particular religious personality, or a sect, etc</li>
        <li>Gambling or related games</li>
        <li>Network-level marketing - where your only role is to promote or sell a product or service to your friends and family</li>
        <li>Watching or creating content for adult websites</li>
        <li>Undertaking paid courses, workshops or training programmes as part of the internship/job</li>
      </ul>
    </div>
    
    <div class="safety-tip-section">
      <h3>Refusal to pay stipend/salary or issue certificate</h3>
      <p>On UDHOGIX, jobs with CTC less than 2 LPA and unpaid internships are not allowed, unless explicitly mentioned so in the internship/job listing. If you come across any such incident where the stipend/salary mentioned on UDHOGIX and the offer letter do not match, do notify us.</p>
      <p>There also might be a case where the employer might stop responding to you or refuse to pay you the promised salary/stipend or issue the certificate of completion, after you have performed the assigned work.</p>
    </div>
    
    <div class="safety-tip-section">
      <h3>Asking for irrelevant assignments</h3>
      <p>Any assignment that an employer asks you to do should assess your suitability for the role, and should be relevant to the profile.</p>
      <p>Please report employers, if they asks you to do extremely lengthy assignments which may involve making business strategies for their company, writing multiple articles for their blog, promoting their social media accounts in your network, increasing downloads of their app, or designing multiple graphics for their company. These assignments may be a scheme by the company to get free work done.</p>
    </div>
    
    <div class="safety-tip-section">
      <h3>Asking for personal and bank details</h3>
      <p>Be cautious of employers who ask for details like PIN, pan card, bank account, credit card, OTP, Aadhar, etc., via online channels, in exchange for a 'special offer'. This may be a scammer trying to obtain your information to impersonate you.</p>
      <p>Legitimate employers would have had sufficient interaction with you through interviews and would have expressed interest in hiring you, before requesting personal information like bank account details, pan card and marksheets.</p>
    </div>
    
    <div class="safety-tip-section">
      <h3>Hateful or abusive conduct</h3>
      <p>Employers are not allowed to make discriminatory or abusive comments about race, ethnicity, religious affiliation, sexual orientation or gender about any candidate. Any such attempt should be reported immediately.</p>
    </div>
    
    <div class="warning-box">
      <h4>Important Notice</h4>
      <p>If you encounter any suspicious activity or believe you have been a victim of fraud, please report it immediately to our support team. Your safety and security are our top priorities.</p>
    </div>
  </div>
</div>

<!-- MAIN CONTENT - HOME PAGE -->
<div class="main-content" id="homePage">
  <?php if(isset($success_message)): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
  <?php endif; ?>
  <?php if(isset($error_message)): ?>
    <div class="alert alert-error"><?php echo $error_message; ?></div>
  <?php endif; ?>
  
  <div class="welcome-container">
    <h1>Welcome to UDHOGIX, <?php echo htmlspecialchars($student['first_name']); ?>!</h1>
    <p>Your gateway to exciting career opportunities and professional growth</p>
    
    <div class="features">
      <div class="feature-card">
        <h3>Find Jobs</h3>
        <p>Discover thousands of job opportunities from top companies across various industries. Filter by location, salary, experience level and more.</p>
      </div>
      <div class="feature-card">
        <h3>Explore Internships</h3>
        <p>Kickstart your career with internships that match your skills and interests. Gain valuable experience and build your professional network.</p>
      </div>
      <div class="feature-card">
        <h3>Connect with Employers</h3>
        <p>Communicate directly with recruiters and hiring managers through our messaging platform. Get personalized recommendations and updates.</p>
      </div>
    </div>
  </div>
  
  <div class="listings-container">
    <!-- Latest Jobs Section -->
    <div class="listing-section">
      <div class="listing-header">
        <h2>Latest jobs</h2>
        <p>Update your profile to see personalised recommendations</p>
      </div>
      <div class="listing-items">
        <?php if(count($jobs) > 0): ?>
          <?php foreach($jobs as $job): ?>
          <div class="listing-item" onclick="viewJobDetails(<?php echo $job['id']; ?>)">
            <div class="listing-badge">Actively hiring</div>
            <div class="listing-title"><?php echo htmlspecialchars($job['title']); ?></div>
            <div class="listing-company"><?php echo htmlspecialchars($job['company_name']); ?></div>
            <div class="listing-location"><?php echo htmlspecialchars($job['location']); ?></div>
            <div class="listing-salary">
              ₹ <?php echo number_format($job['salary_min']); ?> - <?php echo number_format($job['salary_max']); ?> 
              <?php echo $job['salary_type']; ?>
            </div>
            <?php if($job['job_type'] == 'internship'): ?>
            <div class="listing-duration">Internship</div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding: 30px; text-align: center; color: #666;">
            No jobs available at the moment. Check back later!
          </div>
        <?php endif; ?>
      </div>
    </div>
    
    <!-- Latest Internships Section -->
    <div class="listing-section">
      <div class="listing-header">
        <h2>Latest internships</h2>
        <p>Update your profile to see personalised recommendations</p>
      </div>
      <div class="listing-items">
        <?php if(count($internships) > 0): ?>
          <?php foreach($internships as $internship): ?>
          <div class="listing-item" onclick="viewJobDetails(<?php echo $internship['id']; ?>)">
            <div class="listing-badge">Actively hiring</div>
            <div class="listing-title"><?php echo htmlspecialchars($internship['title']); ?></div>
            <div class="listing-company"><?php echo htmlspecialchars($internship['company_name']); ?></div>
            <div class="listing-location"><?php echo htmlspecialchars($internship['location']); ?></div>
            <div class="listing-salary">
              ₹ <?php echo number_format($internship['salary_min']); ?> - <?php echo number_format($internship['salary_max']); ?> 
              <?php echo $internship['salary_type']; ?>
            </div>
            <div class="listing-duration">Internship</div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding: 30px; text-align: center; color: #666;">
            No internships available at the moment. Check back later!
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- MAIN CONTENT - EDIT RESUME PAGE -->
<div class="main-content" id="editResumePage" style="display: none;">
  <div class="profile-container" id="profileContainer">
    <div class="profile-header">
      <h1>Complete Your Profile</h1>
      <p>Your up-to-date information helps us serve you better</p>
    </div>
    
    <div class="profile-body">
      <!-- Progress Bar -->
      <div class="progress-bar">
        <div class="progress-step completed">
          <div class="step-number">1</div>
          <div class="step-label">Personal Info</div>
        </div>
        <div class="progress-step completed">
          <div class="step-number">2</div>
          <div class="step-label">Preferences</div>
        </div>
        <div class="progress-step active">
          <div class="step-number">3</div>
          <div class="step-label">Edit Resume</div>
        </div>
        <div class="progress-step">
          <div class="step-number">4</div>
          <div class="step-label">Review</div>
        </div>
      </div>
      
      <!-- Edit Resume Form -->
      <form id="editResumeForm" method="POST" action="">
        <input type="hidden" name="update_profile" value="1">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        
        <div class="form-section">
          <h2>Personal Information</h2>
          
          <div class="form-group">
            <label for="firstName" class="required">First name</label>
            <input type="text" id="firstName" name="first_name" class="form-control" 
                   value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="lastName">Last name (Optional)</label>
            <input type="text" id="lastName" name="last_name" class="form-control" 
                   value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>">
          </div>
          
          <div class="form-group">
            <label class="required">Profile picture (Recommended)</label>
            <div class="upload-area">
              <div>📷</div>
              <div class="upload-text">Upload a professional picture of yourself</div>
              <div class="upload-hint">
                Max file size: 1Mb and max resolution: 500px x 500px. File type - jpeg, jpg, png, gif
              </div>
            </div>
          </div>
          
          <div class="form-group">
            <label for="email" class="required">Email</label>
            <input type="email" id="email" class="form-control" 
                   value="<?php echo htmlspecialchars($student['email']); ?>" readonly>
          </div>
          
          <div class="form-group">
            <label for="phone" class="required">Contact number</label>
            <div style="display: flex; gap: 10px;">
              <select class="form-control" style="width: 100px;">
                <option>+91</option>
                <option>+1</option>
                <option>+44</option>
              </select>
              <input type="tel" id="phone" name="phone" class="form-control" 
                     value="<?php echo htmlspecialchars($student['phone']); ?>" 
                     placeholder="Mobile number" required pattern="[0-9]{10}" maxlength="10">
              <small style="align-self: center; color: #666;">10 digits only</small>
            </div>
          </div>
          
          <div class="form-group">
            <label for="city" class="required">Current city</label>
            <input type="text" id="city" name="city" class="form-control" 
                   value="<?php echo htmlspecialchars($student['city'] ?? ''); ?>" 
                   placeholder="Enter your city" required>
          </div>
        </div>
        
        <div class="form-section">
          <h2>Career Preferences</h2>
          
          <div class="form-group">
            <label class="required">Area(s) of interest</label>
            <p style="margin-bottom: 10px; color: #666;">Areas you want to work in or learn about</p>
            
            <div class="interest-grid">
              <?php 
              $all_interests = ['Web Development', 'Software Development', 'Programming', 'Data Science', 
                              'Machine Learning', 'Artificial Intelligence', 'Cloud Computing', 'Cybersecurity',
                              'Mobile App Development', 'UI/UX Design', 'Digital Marketing', 'Content Writing',
                              'Graphic Design', 'Video Editing', 'Social Media Marketing', 'SEO', 'Business Analysis',
                              'Project Management', 'Human Resources', 'Finance', 'Accounting', 'Sales', 'Marketing'];
              
              foreach($all_interests as $interest): 
                $selected = in_array($interest, $interests) ? 'selected' : '';
              ?>
              <div class="interest-item <?php echo $selected; ?>" 
                   onclick="toggleInterest(this, '<?php echo $interest; ?>')">
                <?php echo $interest; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="interests[]" id="selectedInterests" 
                   value="<?php echo implode(',', $interests); ?>">
          </div>
          
          <div class="form-group">
            <label class="required">Currently looking for</label>
            <div class="checkbox-group">
              <div class="checkbox-item">
                <input type="checkbox" id="lookingJobs" name="looking_for[]" value="jobs" 
                       <?php 
                       $looking_for_val = $student['looking_for'] ?? '';
                       $looking_array = explode(',', $looking_for_val);
                       echo (in_array('jobs', $looking_array) || $looking_for_val == 'both' || $looking_for_val == 'jobs') ? 'checked' : ''; 
                       ?>>
                <label for="lookingJobs">Jobs</label>
              </div>
              <div class="checkbox-item">
                <input type="checkbox" id="lookingInternships" name="looking_for[]" value="internships"
                       <?php 
                       echo (in_array('internships', $looking_array) || $looking_for_val == 'both' || $looking_for_val == 'internships') ? 'checked' : ''; 
                       ?>>
                <label for="lookingInternships">Internships</label>
              </div>
            </div>
          </div>
          
          <div class="form-group">
            <label class="required">Work mode</label>
            <div class="checkbox-group">
              <div class="checkbox-item">
                <input type="checkbox" id="workInOffice" name="work_mode[]" value="in_office"
                       <?php 
                       $work_mode_val = $student['work_mode'] ?? '';
                       $work_array = explode(',', $work_mode_val);
                       echo (in_array('in_office', $work_array) || $work_mode_val == 'both' || $work_mode_val == 'in_office') ? 'checked' : ''; 
                       ?>>
                <label for="workInOffice">In-office</label>
              </div>
              <div class="checkbox-item">
                <input type="checkbox" id="workFromHome" name="work_mode[]" value="work_from_home"
                       <?php 
                       echo (in_array('work_from_home', $work_array) || $work_mode_val == 'both' || $work_mode_val == 'work_from_home') ? 'checked' : ''; 
                       ?>>
                <label for="workFromHome">Work from home</label>
              </div>
            </div>
          </div>
        </div>
        
        <div class="form-section">
          <h2>Additional Information</h2>
          
          <div class="form-group">
            <label class="required">Gender</label>
            <div class="radio-group">
              <div class="radio-item">
                <input type="radio" id="genderFemale" name="gender" value="female"
                       <?php echo ($student['gender'] == 'female') ? 'checked' : ''; ?> required>
                <label for="genderFemale">Female</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="genderMale" name="gender" value="male"
                       <?php echo ($student['gender'] == 'male') ? 'checked' : ''; ?> required>
                <label for="genderMale">Male</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="genderOther" name="gender" value="other"
                       <?php echo ($student['gender'] == 'other') ? 'checked' : ''; ?> required>
                <label for="genderOther">Others</label>
              </div>
            </div>
          </div>
          
          <div class="form-group">
            <label class="required">Languages you know</label>
            <div class="language-tags" id="languageTagsContainer">
              <?php 
              $languages_array = $student['languages'] ? explode(',', $student['languages']) : ['English', 'Hindi'];
              foreach($languages_array as $lang): 
                $lang = trim($lang);
                if(!empty($lang)):
              ?>
              <div class="language-tag">
                <?php echo htmlspecialchars($lang); ?> <span class="remove" onclick="removeLanguage(this)">×</span>
              </div>
              <?php 
                endif;
              endforeach; 
              ?>
              <button type="button" class="add-language" onclick="addNewLanguage()">+ Add more languages</button>
            </div>
            <input type="hidden" name="languages" id="languagesInput" 
                   value="<?php echo htmlspecialchars($student['languages'] ?? 'English,Hindi'); ?>">
          </div>
          
          <div class="form-group">
            <label class="required">Type</label>
            <div class="radio-group">
              <div class="radio-item">
                <input type="radio" id="typeStudent" name="user_type" value="college_student"
                       <?php echo ($student['user_type'] == 'college_student') ? 'checked' : ''; ?> required>
                <label for="typeStudent">College student</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="typeFresher" name="user_type" value="fresher"
                       <?php echo ($student['user_type'] == 'fresher') ? 'checked' : ''; ?> required>
                <label for="typeFresher">Fresher</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="typeProfessional" name="user_type" value="working_professional"
                       <?php echo ($student['user_type'] == 'working_professional') ? 'checked' : ''; ?> required>
                <label for="typeProfessional">Working professional</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="typeSchool" name="user_type" value="school_student"
                       <?php echo ($student['user_type'] == 'school_student') ? 'checked' : ''; ?> required>
                <label for="typeSchool">School student</label>
              </div>
              <div class="radio-item">
                <input type="radio" id="typeReturning" name="user_type" value="woman_returning"
                       <?php echo ($student['user_type'] == 'woman_returning') ? 'checked' : ''; ?> required>
                <label for="typeReturning">Woman returning to work</label>
              </div>
            </div>
          </div>
        </div>
        
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" id="backToHome">Back to Home</button>
          <button type="submit" class="btn btn-primary">Save and Continue</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- APPLICATIONS PAGE -->
<div class="main-content" id="applicationsPage" style="display: none;">
  <div class="applications-section">
    <h2>My Applications</h2>
    
    <?php if(count($applications) > 0): ?>
      <?php foreach($applications as $application): ?>
      <div class="application-item">
        <div class="application-status status-<?php echo $application['status']; ?>">
          <?php echo ucfirst($application['status']); ?>
        </div>
        <h3 style="margin-bottom: 5px;"><?php echo htmlspecialchars($application['title']); ?></h3>
        <p style="color: #666; margin-bottom: 5px;"><?php echo htmlspecialchars($application['company_name']); ?></p>
        <p style="color: #888; font-size: 14px;">Applied on: <?php echo date('d M Y', strtotime($application['applied_at'])); ?></p>
      </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div style="text-align: center; padding: 40px; color: #666;">
        <h3>No applications yet</h3>
        <p>Start applying to jobs and internships to see them here!</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- HELP CENTER PAGE -->
<div class="main-content" id="helpCenterPage" style="display: none;">
  <div class="help-center">
    <div class="help-header">
      <h1>Contact > Student Help Center</h1>
      <p id="greeting">Hi <?php echo htmlspecialchars($student['first_name']); ?>, what can we help you with?</p>
    </div>
    
    <div class="help-content">
      <div class="help-options">
        <div class="help-card">
          <h3>Account / Profile</h3>
          <p>Manage your UDHOGIX account</p>
        </div>
        
        <div class="help-card">
          <h3>Find Internships & Jobs</h3>
          <p>Find internships and jobs matching your preferences on UDHOGIX</p>
        </div>
        
        <div class="help-card">
          <h3>My Applications</h3>
          <p>Know about your current application status</p>
        </div>
        
        <div class="help-card">
          <h3>Facing an issue</h3>
          <p>Report any complaint you may have against an internship or job</p>
        </div>
        
        <div class="help-card">
          <h3>Technical Issues</h3>
          <p>Report any technical difficulty you are facing here</p>
        </div>
        
        <div class="help-card">
          <h3>Need Further Assistance?</h3>
          <p>Can't find what you are looking for? Submit your request here</p>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// DOM Elements
const homePage = document.getElementById('homePage');
const editResumePage = document.getElementById('editResumePage');
const applicationsPage = document.getElementById('applicationsPage');
const helpCenterPage = document.getElementById('helpCenterPage');
const editResumeLink = document.getElementById('editResumeLink');
const viewApplicationsLink = document.getElementById('viewApplicationsLink');
const safetyTipsLink = document.getElementById('safetyTipsLink');
const helpCenterLink = document.getElementById('helpCenterLink');
const logoutLink = document.getElementById('logoutLink');
const backToHome = document.getElementById('backToHome');
const homeLogo = document.getElementById('homeLogo');
const fullScreenMessages = document.getElementById('fullScreenMessages');
const fullScreenSafetyTips = document.getElementById('fullScreenSafetyTips');
const selectedInterestsInput = document.getElementById('selectedInterests');
const languagesInput = document.getElementById('languagesInput');

// Selected interests array
let selectedInterests = '<?php echo implode(",", $interests); ?>'.split(',').filter(i => i.trim() !== '');
let selectedLanguages = '<?php echo $student['languages'] ?? "English,Hindi"; ?>'.split(',').map(l => l.trim()).filter(l => l !== '');

// Initialize interest selection on page load
document.addEventListener('DOMContentLoaded', function() {
    // Mark interest items as selected based on PHP data
    selectedInterests.forEach(interest => {
        const interestItem = document.querySelector(`.interest-item:contains('${interest}')`);
        if(interestItem) {
            interestItem.classList.add('selected');
        }
    });
    
    // Initialize languages in hidden input
    updateLanguagesInput();
});

// Navigation dropdown functionality
document.querySelectorAll(".nav-item").forEach(item => {
  item.addEventListener("click", function (e) {
    e.stopPropagation();
    document.querySelectorAll(".nav-item").forEach(i => {
      if (i !== item) i.classList.remove("active");
    });
    item.classList.toggle("active");
  });
});

document.addEventListener("click", () => {
  document.querySelectorAll(".nav-item").forEach(item => item.classList.remove("active"));
});

// Function to show a specific page
function showPage(pageToShow) {
  [homePage, editResumePage, applicationsPage, helpCenterPage].forEach(page => {
    page.style.display = 'none';
  });
  pageToShow.style.display = 'block';
}

// Edit Resume link
editResumeLink.addEventListener('click', (e) => {
  e.preventDefault();
  showPage(editResumePage);
});

// View Applications link
viewApplicationsLink.addEventListener('click', (e) => {
  e.preventDefault();
  showPage(applicationsPage);
});

// Safety Tips link
safetyTipsLink.addEventListener('click', (e) => {
  e.preventDefault();
  fullScreenSafetyTips.style.display = 'flex';
});

// Help Center link
helpCenterLink.addEventListener('click', (e) => {
  e.preventDefault();
  showPage(helpCenterPage);
});

// Back to home functionality
backToHome.addEventListener('click', () => {
  showPage(homePage);
});

// Home logo functionality
homeLogo.addEventListener('click', () => {
  showPage(homePage);
  fullScreenMessages.style.display = 'none';
  fullScreenSafetyTips.style.display = 'none';
});

// Toggle interest selection
function toggleInterest(element, interest) {
  element.classList.toggle('selected');
  
  if(element.classList.contains('selected')) {
    if(!selectedInterests.includes(interest)) {
      selectedInterests.push(interest);
    }
  } else {
    const index = selectedInterests.indexOf(interest);
    if(index > -1) {
      selectedInterests.splice(index, 1);
    }
  }
  
  // Update the hidden input
  selectedInterestsInput.value = selectedInterests.join(',');
}

// Remove language tag
function removeLanguage(element) {
  const language = element.parentElement.textContent.replace('×', '').trim();
  selectedLanguages = selectedLanguages.filter(l => l !== language);
  updateLanguagesInput();
  element.parentElement.remove();
}

// Add new language
function addNewLanguage() {
  const newLanguage = prompt('Enter a language:');
  if (newLanguage && newLanguage.trim() !== '') {
    const lang = newLanguage.trim();
    if(!selectedLanguages.includes(lang)) {
      selectedLanguages.push(lang);
      updateLanguagesInput();
      
      const languageTagsContainer = document.getElementById('languageTagsContainer');
      const newTag = document.createElement('div');
      newTag.className = 'language-tag';
      newTag.innerHTML = `${lang} <span class="remove" onclick="removeLanguage(this)">×</span>`;
      languageTagsContainer.insertBefore(newTag, document.querySelector('.add-language'));
    }
  }
}

// Update languages hidden input
function updateLanguagesInput() {
  languagesInput.value = selectedLanguages.join(',');
}

// Messages functionality
function viewAllMessages() {
  fullScreenMessages.style.display = 'flex';
}

function closeMessages() {
  fullScreenMessages.style.display = 'none';
}

function openMessage(messageId) {
  // In a real application, you would fetch the message conversation via AJAX
  document.getElementById('messageContent').innerHTML = `
    <div style="padding: 20px;">
      <h3>Loading conversation...</h3>
      <p>Message ID: ${messageId}</p>
    </div>
  `;
  fullScreenMessages.style.display = 'flex';
}

// Safety tips close
function closeSafetyTips() {
  fullScreenSafetyTips.style.display = 'none';
}

// Job details
function viewJobDetails(jobId) {
  if(confirm('Apply for this job?')) {
    window.location.href = `apply_job.php?id=${jobId}`;
  }
}

function showAllJobs() {
  alert('Showing all jobs...');
  // In a real app, this would filter/load all jobs
}

function showAllInternships() {
  alert('Showing all internships...');
  // In a real app, this would filter/load all internships
}

// Form validation
const editResumeForm = document.getElementById('editResumeForm');
if(editResumeForm) {
  editResumeForm.addEventListener('submit', function(e) {
    // Validate required fields
    const requiredFields = editResumeForm.querySelectorAll('[required]');
    let valid = true;
    
    requiredFields.forEach(field => {
      if(!field.value.trim()) {
        field.style.borderColor = '#e53935';
        valid = false;
      } else {
        field.style.borderColor = '#ddd';
      }
    });
    
    // Validate checkboxes
    const lookingCheckboxes = document.querySelectorAll('input[name="looking_for[]"]:checked');
    const workCheckboxes = document.querySelectorAll('input[name="work_mode[]"]:checked');
    
    if(lookingCheckboxes.length === 0) {
      alert('Please select at least one option for "Currently looking for"');
      valid = false;
    }
    
    if(workCheckboxes.length === 0) {
      alert('Please select at least one option for "Work mode"');
      valid = false;
    }
    
    // Validate phone number
    const phoneInput = document.getElementById('phone');
    if(phoneInput && !/^[0-9]{10}$/.test(phoneInput.value)) {
      alert('Please enter a valid 10-digit phone number');
      phoneInput.style.borderColor = '#e53935';
      valid = false;
    }
    
    if(!valid) {
      e.preventDefault();
    } else {
      // Update hidden inputs before submission
      selectedInterestsInput.value = selectedInterests.join(',');
      languagesInput.value = selectedLanguages.join(',');
    }
  });
}

// Helper function to check if element contains text
jQuery.expr[':'].contains = function(a, i, m) {
  return jQuery(a).text().toUpperCase().indexOf(m[3].toUpperCase()) >= 0;
};
</script>
</body>
</html>

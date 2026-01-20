<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in as student
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'student') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Check if job ID is provided
if(!isset($_GET['id'])) {
    header("Location: student.php");
    exit();
}

$job_id = $_GET['id'];

// Get job details
$job_query = "SELECT j.*, e.company_name, e.company_email 
              FROM jobs j 
              JOIN employers e ON j.employer_id = e.id 
              WHERE j.id = :id AND j.status = 'active'";
$job_stmt = $db->prepare($job_query);
$job_stmt->bindParam(':id', $job_id);
$job_stmt->execute();

if($job_stmt->rowCount() == 0) {
    header("Location: student.php?error=Job not found or not active");
    exit();
}

$job = $job_stmt->fetch(PDO::FETCH_ASSOC);

// Check if already applied
$check_application = "SELECT id FROM applications WHERE job_id = :job_id AND student_id = :student_id";
$check_stmt = $db->prepare($check_application);
$check_stmt->bindParam(':job_id', $job_id);
$check_stmt->bindParam(':student_id', $_SESSION['user_id']);
$check_stmt->execute();

if($check_stmt->rowCount() > 0) {
    header("Location: student.php?error=You have already applied for this job");
    exit();
}

// Get student data
$student_query = "SELECT * FROM students WHERE id = :id";
$student_stmt = $db->prepare($student_query);
$student_stmt->bindParam(':id', $_SESSION['user_id']);
$student_stmt->execute();
$student = $student_stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cover_letter = $_POST['cover_letter'] ?? '';
    
    // Handle file upload (resume)
    $resume_path = $student['resume_path'] ?? '';
    if(isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if(in_array($_FILES['resume']['type'], $allowed_types) && $_FILES['resume']['size'] <= $max_size) {
            $upload_dir = 'uploads/resumes/';
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
            $new_filename = 'resume_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $resume_path = $upload_dir . $new_filename;
            
            if(move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path)) {
                // Update student's resume path if this is a new resume
                if(empty($student['resume_path'])) {
                    $update_resume = "UPDATE students SET resume_path = :resume_path WHERE id = :id";
                    $update_stmt = $db->prepare($update_resume);
                    $update_stmt->bindParam(':resume_path', $resume_path);
                    $update_stmt->bindParam(':id', $_SESSION['user_id']);
                    $update_stmt->execute();
                }
            }
        }
    }
    
    // Insert application
    $insert_query = "INSERT INTO applications (job_id, student_id, cover_letter, resume_path, status) 
                     VALUES (:job_id, :student_id, :cover_letter, :resume_path, 'pending')";
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->bindParam(':job_id', $job_id);
    $insert_stmt->bindParam(':student_id', $_SESSION['user_id']);
    $insert_stmt->bindParam(':cover_letter', $cover_letter);
    $insert_stmt->bindParam(':resume_path', $resume_path);
    
    if($insert_stmt->execute()) {
        // Update job applicants count
        $update_job = "UPDATE jobs SET applicants_count = applicants_count + 1 WHERE id = :job_id";
        $update_job_stmt = $db->prepare($update_job);
        $update_job_stmt->bindParam(':job_id', $job_id);
        $update_job_stmt->execute();
        
        $success_message = "Application submitted successfully!";
    } else {
        $error_message = "Error submitting application. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Apply for Job - UDHOGIX</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f5f7fa;
    color: #333;
    line-height: 1.6;
}

.container {
    max-width: 1000px;
    margin: 30px auto;
    padding: 0 20px;
}

/* HEADER */
.header {
    background: white;
    padding: 20px 35px;
    border-bottom: 2px solid #0288d1;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
    border-radius: 10px;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.logo {
    font-size: 26px;
    font-weight: bold;
    color: #01579b;
}

.back-btn {
    background: #0288d1;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s;
}

.back-btn:hover {
    background: #0277bd;
    transform: translateY(-2px);
}

/* CONTENT LAYOUT */
.content-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

@media (max-width: 768px) {
    .content-layout {
        grid-template-columns: 1fr;
    }
}

/* JOB DETAILS CARD */
.job-details-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    height: fit-content;
}

.job-details-card h2 {
    color: #01579b;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.job-details-item {
    margin-bottom: 20px;
}

.job-details-item label {
    display: block;
    font-size: 13px;
    color: #666;
    margin-bottom: 5px;
    font-weight: 500;
}

.job-details-item p {
    color: #333;
    font-weight: 500;
    margin: 0;
}

.job-description {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-top: 10px;
    font-size: 14px;
    line-height: 1.5;
}

/* APPLICATION FORM CARD */
.application-form-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.application-form-card h2 {
    color: #01579b;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

/* FORM STYLES */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
    transition: border-color 0.3s;
    font-family: 'Poppins', sans-serif;
}

.form-control:focus {
    border-color: #0288d1;
    outline: none;
    box-shadow: 0 0 0 3px rgba(2, 136, 209, 0.1);
}

textarea.form-control {
    min-height: 150px;
    resize: vertical;
}

/* FILE UPLOAD */
.file-upload {
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 25px;
    text-align: center;
    cursor: pointer;
    transition: 0.3s;
    background: #f8f9fa;
}

.file-upload:hover {
    border-color: #0288d1;
    background: #f0f7ff;
}

.file-upload i {
    font-size: 40px;
    color: #0288d1;
    margin-bottom: 10px;
}

.file-input {
    display: none;
}

.file-info {
    font-size: 13px;
    color: #666;
    margin-top: 10px;
}

.current-resume {
    background: #e8f5e9;
    border: 1px solid #c8e6c9;
    border-radius: 8px;
    padding: 15px;
    margin-top: 15px;
}

.current-resume h4 {
    color: #2e7d32;
    margin-bottom: 5px;
    font-size: 14px;
}

/* BUTTONS */
.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    justify-content: center;
}

.btn-primary {
    background: #0288d1;
    color: white;
}

.btn-primary:hover {
    background: #0277bd;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(2, 136, 209, 0.2);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
}

/* STUDENT INFO */
.student-info {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 4px solid #0288d1;
}

.student-info h3 {
    color: #01579b;
    margin-bottom: 15px;
    font-size: 18px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.info-item label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    display: block;
}

.info-item p {
    font-weight: 500;
    color: #333;
    margin: 0;
}

/* ALERTS */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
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
    .container {
        padding: 0 15px;
    }
    
    .header {
        padding: 15px 20px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-content">
        <div class="logo">UDHOGIX Student</div>
        <a href="student.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    <?php if(isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            <p style="margin-top: 10px; font-size: 14px;">
                <a href="student.php" style="color: #155724; font-weight: 600;">View your applications</a>
            </p>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error_message)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <div class="content-layout">
        <!-- JOB DETAILS -->
        <div class="job-details-card">
            <h2><i class="fas fa-briefcase"></i> Job Details</h2>
            
            <div class="job-details-item">
                <label>Job Title</label>
                <p><?php echo htmlspecialchars($job['title']); ?></p>
            </div>
            
            <div class="job-details-item">
                <label>Company</label>
                <p><?php echo htmlspecialchars($job['company_name']); ?></p>
            </div>
            
            <div class="job-details-item">
                <label>Job Type</label>
                <p><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></p>
            </div>
            
            <div class="job-details-item">
                <label>Location</label>
                <p><?php echo htmlspecialchars($job['location']); ?></p>
            </div>
            
            <div class="job-details-item">
                <label>Salary</label>
                <p>₹ <?php echo number_format($job['salary_min']); ?> - ₹ <?php echo number_format($job['salary_max']); ?> 
                (<?php echo $job['salary_type']; ?>)</p>
            </div>
            
            <div class="job-details-item">
                <label>Requirements</label>
                <div class="job-description">
                    <?php echo nl2br(htmlspecialchars($job['requirements'])); ?>
                </div>
            </div>
            
            <div class="job-details-item">
                <label>Skills Required</label>
                <p><?php echo htmlspecialchars($job['skills_required']); ?></p>
            </div>
            
            <div class="job-details-item">
                <label>Posted On</label>
                <p><?php echo date('d M Y', strtotime($job['created_at'])); ?></p>
            </div>
        </div>
        
        <!-- APPLICATION FORM -->
        <div class="application-form-card">
            <h2><i class="fas fa-file-alt"></i> Apply for this Job</h2>
            
            <!-- STUDENT INFO -->
            <div class="student-info">
                <h3><i class="fas fa-user-graduate"></i> Your Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Name</label>
                        <p><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <p><?php echo htmlspecialchars($student['email']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Phone</label>
                        <p><?php echo htmlspecialchars($student['phone']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>City</label>
                        <p><?php echo htmlspecialchars($student['city'] ?? 'Not specified'); ?></p>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="cover_letter">Cover Letter (Optional)</label>
                    <textarea id="cover_letter" name="cover_letter" class="form-control" 
                              placeholder="Tell the employer why you are a good fit for this position..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Resume *</label>
                    
                    <?php if(!empty($student['resume_path'])): ?>
                    <div class="current-resume">
                        <h4><i class="fas fa-file-pdf"></i> Current Resume</h4>
                        <p>You have a resume uploaded. You can use this or upload a new one.</p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="file-upload" onclick="document.getElementById('resumeFile').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <h3>Upload Resume</h3>
                        <p>Click to select a file or drag and drop</p>
                        <p class="file-info">PDF, DOC, DOCX (Max 5MB)</p>
                        <input type="file" id="resumeFile" name="resume" class="file-input" accept=".pdf,.doc,.docx">
                    </div>
                    <div id="fileName" style="margin-top: 10px; font-size: 14px; color: #666;"></div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='student.php'">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// File upload preview
document.getElementById('resumeFile').addEventListener('change', function(e) {
    const fileName = document.getElementById('fileName');
    if(this.files.length > 0) {
        fileName.innerHTML = `<i class="fas fa-file"></i> Selected: ${this.files[0].name}`;
    } else {
        fileName.innerHTML = '';
    }
});

// Character counter for cover letter
const coverLetter = document.getElementById('cover_letter');
const charCount = document.createElement('div');
charCount.style.fontSize = '12px';
charCount.style.color = '#666';
charCount.style.marginTop = '5px';
charCount.style.textAlign = 'right';
coverLetter.parentNode.appendChild(charCount);

function updateCharCount() {
    const length = coverLetter.value.length;
    charCount.textContent = `${length} / 2000 characters`;
}

coverLetter.addEventListener('input', updateCharCount);
updateCharCount(); // Initial count
</script>
</body>
</html>

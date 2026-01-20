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

// Get job details
$query = "SELECT * FROM jobs WHERE id = :id AND employer_id = :employer_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $job_id);
$stmt->bindParam(':employer_id', $_SESSION['user_id']);
$stmt->execute();

if($stmt->rowCount() == 0) {
    header("Location: employer.php?error=Job not found");
    exit();
}

$job = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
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
    $status = $_POST['status'];
    
    $update_query = "UPDATE jobs SET 
                    title = :title,
                    description = :description,
                    job_type = :job_type,
                    location = :location,
                    salary_min = :salary_min,
                    salary_max = :salary_max,
                    salary_type = :salary_type,
                    requirements = :requirements,
                    skills_required = :skills_required,
                    status = :status,
                    updated_at = NOW()
                    WHERE id = :id AND employer_id = :employer_id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':title', $title);
    $update_stmt->bindParam(':description', $description);
    $update_stmt->bindParam(':job_type', $job_type);
    $update_stmt->bindParam(':location', $location);
    $update_stmt->bindParam(':salary_min', $salary_min);
    $update_stmt->bindParam(':salary_max', $salary_max);
    $update_stmt->bindParam(':salary_type', $salary_type);
    $update_stmt->bindParam(':requirements', $requirements);
    $update_stmt->bindParam(':skills_required', $skills_required);
    $update_stmt->bindParam(':status', $status);
    $update_stmt->bindParam(':id', $job_id);
    $update_stmt->bindParam(':employer_id', $_SESSION['user_id']);
    
    if($update_stmt->execute()) {
        $success_message = "Job updated successfully!";
        // Refresh job data
        $stmt->execute();
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error_message = "Error updating job!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Job - UDHOGIX</title>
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
    max-width: 900px;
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

/* FORM CARD */
.form-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.form-card h1 {
    color: #01579b;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
    font-size: 28px;
}

.form-card h1 i {
    margin-right: 10px;
}

/* FORM STYLES */
.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
    font-size: 15px;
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
    min-height: 120px;
    resize: vertical;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

/* CHECKBOX/RADIO */
.checkbox-group, .radio-group {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 10px;
}

.checkbox-item, .radio-item {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    cursor: pointer;
    transition: 0.3s;
}

.checkbox-item:hover, .radio-item:hover {
    background: #e3f2fd;
    border-color: #0288d1;
}

.checkbox-item input, .radio-item input {
    margin-right: 10px;
    cursor: pointer;
}

/* BUTTONS */
.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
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

.btn-danger {
    background: #dc3545;
    color: white;
}

.btn-danger:hover {
    background: #c82333;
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

/* JOB PREVIEW */
.job-preview {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-top: 30px;
    border-left: 4px solid #0288d1;
}

.job-preview h3 {
    color: #01579b;
    margin-bottom: 15px;
}

.preview-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.preview-item {
    background: white;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
}

.preview-item label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    display: block;
}

.preview-item p {
    font-weight: 500;
    color: #333;
    margin: 0;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .container {
        padding: 0 15px;
    }
    
    .header {
        padding: 15px 20px;
    }
    
    .form-card {
        padding: 20px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-content">
        <div class="logo">UDHOGIX Employer</div>
        <a href="employer.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    <?php if(isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error_message)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <div class="form-card">
        <h1><i class="fas fa-edit"></i> Edit Job: <?php echo htmlspecialchars($job['title']); ?></h1>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Job Title *</label>
                <input type="text" id="title" name="title" class="form-control" 
                       value="<?php echo htmlspecialchars($job['title']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">Job Description *</label>
                <textarea id="description" name="description" class="form-control" required><?php echo htmlspecialchars($job['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="job_type">Job Type *</label>
                    <select id="job_type" name="job_type" class="form-control" required>
                        <option value="full_time" <?php echo $job['job_type'] == 'full_time' ? 'selected' : ''; ?>>Full Time</option>
                        <option value="part_time" <?php echo $job['job_type'] == 'part_time' ? 'selected' : ''; ?>>Part Time</option>
                        <option value="internship" <?php echo $job['job_type'] == 'internship' ? 'selected' : ''; ?>>Internship</option>
                        <option value="contract" <?php echo $job['job_type'] == 'contract' ? 'selected' : ''; ?>>Contract</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="location">Location *</label>
                    <input type="text" id="location" name="location" class="form-control" 
                           value="<?php echo htmlspecialchars($job['location']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="salary_min">Minimum Salary (₹) *</label>
                    <input type="number" id="salary_min" name="salary_min" class="form-control" 
                           value="<?php echo $job['salary_min']; ?>" required min="0">
                </div>
                
                <div class="form-group">
                    <label for="salary_max">Maximum Salary (₹) *</label>
                    <input type="number" id="salary_max" name="salary_max" class="form-control" 
                           value="<?php echo $job['salary_max']; ?>" required min="0">
                </div>
                
                <div class="form-group">
                    <label for="salary_type">Salary Type *</label>
                    <select id="salary_type" name="salary_type" class="form-control" required>
                        <option value="monthly" <?php echo $job['salary_type'] == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        <option value="yearly" <?php echo $job['salary_type'] == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                        <option value="fixed" <?php echo $job['salary_type'] == 'fixed' ? 'selected' : ''; ?>>Fixed</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="requirements">Requirements</label>
                <textarea id="requirements" name="requirements" class="form-control"><?php echo htmlspecialchars($job['requirements']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="skills_required">Skills Required (comma separated)</label>
                <input type="text" id="skills_required" name="skills_required" class="form-control" 
                       value="<?php echo htmlspecialchars($job['skills_required']); ?>" 
                       placeholder="e.g., PHP, MySQL, JavaScript, React">
            </div>
            
            <div class="form-group">
                <label>Job Status *</label>
                <div class="radio-group">
                    <div class="radio-item">
                        <input type="radio" id="status_active" name="status" value="active" 
                               <?php echo $job['status'] == 'active' ? 'checked' : ''; ?> required>
                        <label for="status_active">Active</label>
                    </div>
                    <div class="radio-item">
                        <input type="radio" id="status_closed" name="status" value="closed"
                               <?php echo $job['status'] == 'closed' ? 'checked' : ''; ?>>
                        <label for="status_closed">Closed</label>
                    </div>
                    <div class="radio-item">
                        <input type="radio" id="status_draft" name="status" value="draft"
                               <?php echo $job['status'] == 'draft' ? 'checked' : ''; ?>>
                        <label for="status_draft">Draft</label>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='employer.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Job
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                        <i class="fas fa-trash"></i> Delete Job
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- JOB PREVIEW -->
    <div class="job-preview">
        <h3><i class="fas fa-eye"></i> Job Preview</h3>
        <div class="preview-content">
            <div class="preview-item">
                <label>Job ID</label>
                <p>#JOB<?php echo str_pad($job['id'], 3, '0', STR_PAD_LEFT); ?></p>
            </div>
            <div class="preview-item">
                <label>Posted On</label>
                <p><?php echo date('d M Y', strtotime($job['created_at'])); ?></p>
            </div>
            <div class="preview-item">
                <label>Last Updated</label>
                <p><?php echo date('d M Y', strtotime($job['updated_at'])); ?></p>
            </div>
            <div class="preview-item">
                <label>Applicants</label>
                <p><?php echo $job['applicants_count']; ?></p>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete() {
    if(confirm('Are you sure you want to delete this job? This action cannot be undone.')) {
        window.location.href = 'delete_job.php?id=<?php echo $job_id; ?>';
    }
}

// Real-time preview update
document.addEventListener('DOMContentLoaded', function() {
    const formInputs = document.querySelectorAll('input, select, textarea');
    formInputs.forEach(input => {
        input.addEventListener('input', updatePreview);
        input.addEventListener('change', updatePreview);
    });
    
    function updatePreview() {
        // You can add real-time preview logic here if needed
    }
});
</script>
</body>
</html>

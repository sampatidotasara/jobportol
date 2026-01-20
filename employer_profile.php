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

// Get employer data
$query = "SELECT * FROM employers WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$employer = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $company_name = $_POST['company_name'];
    $hr_name = $_POST['hr_name'];
    $phone = $_POST['phone'];
    $company_address = $_POST['company_address'];
    $website = $_POST['website'];
    
    $update_query = "UPDATE employers SET 
                    company_name = :company_name,
                    hr_name = :hr_name,
                    phone = :phone,
                    company_address = :company_address,
                    website = :website,
                    updated_at = NOW()
                    WHERE id = :id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':company_name', $company_name);
    $update_stmt->bindParam(':hr_name', $hr_name);
    $update_stmt->bindParam(':phone', $phone);
    $update_stmt->bindParam(':company_address', $company_address);
    $update_stmt->bindParam(':website', $website);
    $update_stmt->bindParam(':id', $_SESSION['user_id']);
    
    if($update_stmt->execute()) {
        $success_message = "Profile updated successfully!";
        // Refresh employer data
        $stmt->execute();
        $employer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Update session
        $_SESSION['company_name'] = $company_name;
        $_SESSION['hr_name'] = $hr_name;
    } else {
        $error_message = "Error updating profile!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile Settings - UDHOGIX Employer</title>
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

/* PROFILE CARD */
.profile-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.profile-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
}

.profile-header h1 {
    color: #01579b;
    font-size: 28px;
    display: flex;
    align-items: center;
    gap: 15px;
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

.required:after {
    content: ' *';
    color: #e53935;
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
    min-height: 100px;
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

/* INFO CARD */
.info-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 4px solid #0288d1;
}

.info-card h3 {
    color: #01579b;
    margin-bottom: 15px;
    font-size: 18px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.info-item label {
    font-size: 13px;
    color: #666;
    margin-bottom: 5px;
    display: block;
}

.info-item p {
    font-weight: 500;
    color: #333;
    margin: 0;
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

/* STATUS BADGE */
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    display: inline-block;
}

.status-verified {
    background: #d4edda;
    color: #155724;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-rejected {
    background: #f8d7da;
    color: #721c24;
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
    
    .profile-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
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
    
    <!-- COMPANY INFO -->
    <div class="info-card">
        <h3><i class="fas fa-building"></i> Company Information</h3>
        <div class="info-grid">
            <div class="info-item">
                <label>Company Email</label>
                <p><?php echo htmlspecialchars($employer['company_email']); ?></p>
            </div>
            <div class="info-item">
                <label>Verification Status</label>
                <p>
                    <span class="status-badge status-<?php echo $employer['verification_status']; ?>">
                        <?php echo ucfirst($employer['verification_status']); ?>
                    </span>
                </p>
            </div>
            <div class="info-item">
                <label>Total Jobs Posted</label>
                <p><?php echo $employer['total_jobs_posted']; ?></p>
            </div>
            <div class="info-item">
                <label>Account Created</label>
                <p><?php echo date('d M Y', strtotime($employer['created_at'])); ?></p>
            </div>
        </div>
    </div>
    
    <!-- PROFILE FORM -->
    <div class="profile-card">
        <div class="profile-header">
            <h1><i class="fas fa-user-cog"></i> Profile Settings</h1>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="update_profile" value="1">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="company_name" class="required">Company Name</label>
                    <input type="text" id="company_name" name="company_name" class="form-control" 
                           value="<?php echo htmlspecialchars($employer['company_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="hr_name" class="required">HR/Contact Person Name</label>
                    <input type="text" id="hr_name" name="hr_name" class="form-control" 
                           value="<?php echo htmlspecialchars($employer['hr_name']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control" 
                       value="<?php echo htmlspecialchars($employer['phone'] ?? ''); ?>"
                       placeholder="Company contact number">
            </div>
            
            <div class="form-group">
                <label for="company_address">Company Address</label>
                <textarea id="company_address" name="company_address" class="form-control" 
                          placeholder="Full company address"><?php echo htmlspecialchars($employer['company_address'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="website">Website URL</label>
                <input type="url" id="website" name="website" class="form-control" 
                       value="<?php echo htmlspecialchars($employer['website'] ?? ''); ?>"
                       placeholder="https://www.example.com">
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='employer.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-format phone number
document.getElementById('phone').addEventListener('input', function(e) {
    this.value = this.value.replace(/\D/g, '').slice(0, 15);
});
</script>
</body>
</html>

<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in as admin
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Check if ID and type are provided
if(!isset($_GET['id']) || !isset($_GET['type'])) {
    header("Location: admin.php");
    exit();
}

$user_id = $_GET['id'];
$user_type = $_GET['type'];

// Get user details based on type
if($user_type == 'student') {
    $query = "SELECT * FROM students WHERE id = :id";
    $title = "Student Details";
} elseif($user_type == 'employer') {
    $query = "SELECT * FROM employers WHERE id = :id";
    $title = "Employer Details";
} else {
    header("Location: admin.php");
    exit();
}

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    header("Location: admin.php?error=User not found");
    exit();
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get additional data based on user type
if($user_type == 'student') {
    // Get student interests
    $interests_query = "SELECT interest FROM student_interests WHERE student_id = :student_id";
    $interests_stmt = $db->prepare($interests_query);
    $interests_stmt->bindParam(':student_id', $user_id);
    $interests_stmt->execute();
    $interests = $interests_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get student applications
    $applications_query = "SELECT a.*, j.title, e.company_name 
                          FROM applications a
                          JOIN jobs j ON a.job_id = j.id
                          JOIN employers e ON j.employer_id = e.id
                          WHERE a.student_id = :student_id
                          ORDER BY a.applied_at DESC";
    $applications_stmt = $db->prepare($applications_query);
    $applications_stmt->bindParam(':student_id', $user_id);
    $applications_stmt->execute();
    $applications = $applications_stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif($user_type == 'employer') {
    // Get employer jobs
    $jobs_query = "SELECT * FROM jobs WHERE employer_id = :employer_id ORDER BY created_at DESC";
    $jobs_stmt = $db->prepare($jobs_query);
    $jobs_stmt->bindParam(':employer_id', $user_id);
    $jobs_stmt->execute();
    $jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle actions
if(isset($_GET['action'])) {
    switch($_GET['action']) {
        case 'delete_user':
            if($user_type == 'student') {
                $delete_query = "DELETE FROM students WHERE id = :id";
            } else {
                $delete_query = "DELETE FROM employers WHERE id = :id";
            }
            
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->bindParam(':id', $user_id);
            
            if($delete_stmt->execute()) {
                header("Location: admin.php?success=User deleted successfully");
                exit();
            } else {
                header("Location: admin.php?error=Error deleting user");
                exit();
            }
            break;
            
        case 'verify_employer':
            if($user_type == 'employer') {
                $update_query = "UPDATE employers SET verification_status = 'verified' WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':id', $user_id);
                $update_stmt->execute();
                header("Location: admin_view_user.php?id=$user_id&type=employer&success=Employer verified");
                exit();
            }
            break;
            
        case 'reject_employer':
            if($user_type == 'employer') {
                $update_query = "UPDATE employers SET verification_status = 'rejected' WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':id', $user_id);
                $update_stmt->execute();
                header("Location: admin_view_user.php?id=$user_id&type=employer&success=Employer rejected");
                exit();
            }
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $title; ?> - UDHOGIX Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f8fafc;
    color: #333;
    line-height: 1.6;
}

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}

/* HEADER */
.header {
    background: white;
    padding: 20px 35px;
    border-bottom: 2px solid #1f3ed8;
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
    color: #1f3ed8;
    display: flex;
    align-items: center;
    gap: 10px;
}

.back-btn {
    background: #1f3ed8;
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
    background: #1a34b5;
    transform: translateY(-2px);
}

/* USER PROFILE CARD */
.user-profile-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.user-profile-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
    flex-wrap: wrap;
    gap: 20px;
}

.user-profile-header h1 {
    color: #1f3ed8;
    font-size: 28px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.action-btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.btn-verify {
    background: #2ecc71;
    color: white;
}

.btn-reject {
    background: #e74c3c;
    color: white;
}

.btn-delete {
    background: #34495e;
    color: white;
}

.btn-edit {
    background: #3498db;
    color: white;
}

/* USER INFO GRID */
.user-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.info-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    border-left: 4px solid #1f3ed8;
}

.info-card h3 {
    color: #1f3ed8;
    margin-bottom: 15px;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-item {
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.info-label {
    font-size: 14px;
    color: #666;
    font-weight: 500;
    min-width: 120px;
}

.info-value {
    font-weight: 600;
    color: #333;
    flex: 1;
    text-align: right;
}

.status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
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

/* INTERESTS TAGS */
.interests-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
}

.interest-tag {
    background: #e3f2fd;
    color: #1f3ed8;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    border: 1px solid #bbdefb;
}

/* TABLES */
.table-container {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    margin-bottom: 30px;
    overflow: hidden;
}

.table-container h2 {
    color: #1f3ed8;
    margin-bottom: 20px;
    font-size: 22px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

thead {
    background: #f8fafc;
}

th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #f0f0f0;
    font-size: 14px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    color: #555;
    font-size: 14px;
}

tr:hover {
    background: #f8fafc;
}

.application-status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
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

/* JOB STATUS BADGES */
.job-status-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.job-active {
    background: #d4edda;
    color: #155724;
}

.job-closed {
    background: #f8d7da;
    color: #721c24;
}

.job-draft {
    background: #fff3cd;
    color: #856404;
}

/* EMPTY STATE */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-state i {
    font-size: 48px;
    color: #ccc;
    margin-bottom: 15px;
}

.empty-state h3 {
    margin: 0 0 10px 0;
    color: #555;
}

.empty-state p {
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

/* TIMELINE */
.timeline {
    margin-top: 30px;
}

.timeline-item {
    display: flex;
    margin-bottom: 20px;
    position: relative;
}

.timeline-date {
    min-width: 100px;
    font-size: 13px;
    color: #666;
    font-weight: 500;
}

.timeline-content {
    flex: 1;
    padding-left: 20px;
    position: relative;
}

.timeline-content:before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 2px;
    height: 100%;
    background: #1f3ed8;
}

.timeline-content:after {
    content: '';
    position: absolute;
    left: -6px;
    top: 5px;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: #1f3ed8;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .container {
        padding: 0 15px;
    }
    
    .header {
        padding: 15px 20px;
    }
    
    .user-profile-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .user-actions {
        justify-content: center;
    }
    
    .user-info-grid {
        grid-template-columns: 1fr;
    }
    
    .info-item {
        flex-direction: column;
        gap: 5px;
    }
    
    .info-label, .info-value {
        text-align: left;
        width: 100%;
    }
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-content">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            UDHOGIX Admin
        </div>
        <a href="admin.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>
    
    <!-- USER PROFILE -->
    <div class="user-profile-card">
        <div class="user-profile-header">
            <h1>
                <i class="<?php echo $user_type == 'student' ? 'fas fa-user-graduate' : 'fas fa-building'; ?>"></i>
                <?php echo $title; ?>
            </h1>
            
            <div class="user-actions">
                <?php if($user_type == 'employer'): ?>
                    <?php if($user['verification_status'] == 'pending'): ?>
                    <button class="action-btn btn-verify" onclick="verifyEmployer()">
                        <i class="fas fa-check"></i> Verify
                    </button>
                    <button class="action-btn btn-reject" onclick="rejectEmployer()">
                        <i class="fas fa-times"></i> Reject
                    </button>
                    <?php endif; ?>
                <?php endif; ?>
                
                <button class="action-btn btn-delete" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i> Delete User
                </button>
                <a href="admin.php" class="action-btn btn-edit">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        
        <!-- USER BASIC INFO -->
        <div class="user-info-grid">
            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                
                <?php if($user_type == 'student'): ?>
                <div class="info-item">
                    <span class="info-label">Full Name:</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">City:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['city'] ?? 'Not specified'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Gender:</span>
                    <span class="info-value"><?php echo ucfirst($user['gender'] ?? 'Not specified'); ?></span>
                </div>
                <?php else: ?>
                <div class="info-item">
                    <span class="info-label">Company:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['company_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">HR Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['hr_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['company_email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not specified'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['company_address'] ?? 'Not specified'); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="info-item">
                    <span class="info-label">Joined Date:</span>
                    <span class="info-value">
                        <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                    </span>
                </div>
                
                <?php if($user_type == 'employer'): ?>
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="info-value">
                        <span class="status-badge status-<?php echo $user['verification_status']; ?>">
                            <?php echo ucfirst($user['verification_status']); ?>
                        </span>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- ADDITIONAL INFO -->
            <div class="info-card">
                <h3><i class="fas fa-cog"></i> Additional Information</h3>
                
                <?php if($user_type == 'student'): ?>
                <div class="info-item">
                    <span class="info-label">User Type:</span>
                    <span class="info-value">
                        <?php echo ucfirst(str_replace('_', ' ', $user['user_type'] ?? 'Not specified')); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Work Mode:</span>
                    <span class="info-value">
                        <?php echo ucfirst(str_replace('_', ' ', $user['work_mode'] ?? 'Not specified')); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Looking For:</span>
                    <span class="info-value">
                        <?php echo ucfirst($user['looking_for'] ?? 'Not specified'); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Languages:</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($user['languages'] ?? 'Not specified'); ?>
                    </span>
                </div>
                <?php else: ?>
                <div class="info-item">
                    <span class="info-label">Website:</span>
                    <span class="info-value">
                        <?php if($user['website']): ?>
                        <a href="<?php echo htmlspecialchars($user['website']); ?>" target="_blank">
                            <?php echo htmlspecialchars($user['website']); ?>
                        </a>
                        <?php else: ?>
                        Not specified
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total Jobs:</span>
                    <span class="info-value">
                        <?php echo $user['total_jobs_posted']; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Last Updated:</span>
                    <span class="info-value">
                        <?php echo date('d M Y', strtotime($user['updated_at'])); ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- STUDENT INTERESTS -->
        <?php if($user_type == 'student' && !empty($interests)): ?>
        <div class="info-card">
            <h3><i class="fas fa-star"></i> Areas of Interest</h3>
            <div class="interests-tags">
                <?php foreach($interests as $interest): ?>
                <span class="interest-tag"><?php echo htmlspecialchars($interest); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- STUDENT APPLICATIONS / EMPLOYER JOBS -->
    <div class="table-container">
        <?php if($user_type == 'student'): ?>
            <h2><i class="fas fa-file-alt"></i> Job Applications</h2>
            
            <?php if(count($applications) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Company</th>
                            <th>Applied Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($applications as $application): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($application['title']); ?></td>
                            <td><?php echo htmlspecialchars($application['company_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($application['applied_at'])); ?></td>
                            <td>
                                <span class="application-status status-<?php echo $application['status']; ?>">
                                    <?php echo ucfirst($application['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="action-btn btn-edit" style="font-size: 12px; padding: 5px 10px;">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <h3>No applications yet</h3>
                <p>This student hasn't applied for any jobs yet.</p>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <h2><i class="fas fa-briefcase"></i> Posted Jobs</h2>
            
            <?php if(count($jobs) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Applicants</th>
                            <th>Posted Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($jobs as $job): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($job['title']); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></td>
                            <td><?php echo htmlspecialchars($job['location']); ?></td>
                            <td>
                                <span class="job-status-badge job-<?php echo $job['status']; ?>">
                                    <?php echo ucfirst($job['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $job['applicants_count']; ?></td>
                            <td><?php echo date('d M Y', strtotime($job['created_at'])); ?></td>
                            <td>
                                <button class="action-btn btn-edit" style="font-size: 12px; padding: 5px 10px;" 
                                        onclick="viewJob(<?php echo $job['id']; ?>)">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-briefcase"></i>
                <h3>No jobs posted</h3>
                <p>This employer hasn't posted any jobs yet.</p>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <!-- ACTIVITY TIMELINE -->
    <div class="table-container">
        <h2><i class="fas fa-history"></i> Recent Activity</h2>
        
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-date">
                    <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                </div>
                <div class="timeline-content">
                    <h4>Account Created</h4>
                    <p><?php echo $user_type == 'student' ? 'Student registered on the platform' : 'Employer registered on the platform'; ?></p>
                </div>
            </div>
            
            <?php if($user_type == 'employer' && $user['verification_status'] != 'pending'): ?>
            <div class="timeline-item">
                <div class="timeline-date">
                    <?php echo date('d M Y', strtotime($user['updated_at'])); ?>
                </div>
                <div class="timeline-content">
                    <h4>Account <?php echo ucfirst($user['verification_status']); ?></h4>
                    <p>Account was <?php echo $user['verification_status']; ?> by admin</p>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if($user_type == 'student' && !empty($applications)): ?>
            <div class="timeline-item">
                <div class="timeline-date">
                    <?php echo date('d M Y', strtotime($applications[0]['applied_at'])); ?>
                </div>
                <div class="timeline-content">
                    <h4>First Application</h4>
                    <p>Applied for: <?php echo htmlspecialchars($applications[0]['title']); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function verifyEmployer() {
    if(confirm('Verify this employer? They will be able to post jobs.')) {
        window.location.href = 'admin_view_user.php?action=verify_employer&id=<?php echo $user_id; ?>&type=employer';
    }
}

function rejectEmployer() {
    if(confirm('Reject this employer? They will not be able to post jobs.')) {
        window.location.href = 'admin_view_user.php?action=reject_employer&id=<?php echo $user_id; ?>&type=employer';
    }
}

function confirmDelete() {
    if(confirm('Are you sure you want to delete this <?php echo $user_type; ?>? This action cannot be undone.')) {
        window.location.href = 'admin_view_user.php?action=delete_user&id=<?php echo $user_id; ?>&type=<?php echo $user_type; ?>';
    }
}

function viewJob(jobId) {
    window.open('admin_view_job.php?id=' + jobId, '_blank');
}

// Auto-refresh page every 30 seconds to check for updates
setTimeout(function() {
    window.location.reload();
}, 30000);
</script>
</body>
</html>

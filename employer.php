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

// Get job statistics
$stats_query = "SELECT 
    COUNT(*) as total_jobs,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_jobs,
    SUM(applicants_count) as total_applications
    FROM jobs WHERE employer_id = :employer_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':employer_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get pending reviews (applications)
$pending_query = "SELECT COUNT(*) as pending_reviews FROM applications a
                 JOIN jobs j ON a.job_id = j.id
                 WHERE j.employer_id = :employer_id AND a.status = 'pending'";
$pending_stmt = $db->prepare($pending_query);
$pending_stmt->bindParam(':employer_id', $_SESSION['user_id']);
$pending_stmt->execute();
$pending = $pending_stmt->fetch(PDO::FETCH_ASSOC);

// Get job listings
$jobs_query = "SELECT * FROM jobs WHERE employer_id = :employer_id ORDER BY created_at DESC";
$jobs_stmt = $db->prepare($jobs_query);
$jobs_stmt->bindParam(':employer_id', $_SESSION['user_id']);
$jobs_stmt->execute();
$jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending applications for review panel
$review_query = "SELECT a.*, s.first_name, s.last_name, s.email, j.title as job_title 
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN jobs j ON a.job_id = j.id
                WHERE j.employer_id = :employer_id AND a.status = 'pending'
                ORDER BY a.applied_at DESC LIMIT 10";
$review_stmt = $db->prepare($review_query);
$review_stmt->bindParam(':employer_id', $_SESSION['user_id']);
$review_stmt->execute();
$pending_reviews = $review_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle job deletion
if(isset($_GET['delete_job'])) {
    $job_id = $_GET['delete_job'];
    $delete_query = "DELETE FROM jobs WHERE id = :id AND employer_id = :employer_id";
    $delete_stmt = $db->prepare($delete_query);
    $delete_stmt->bindParam(':id', $job_id);
    $delete_stmt->bindParam(':employer_id', $_SESSION['user_id']);
    
    if($delete_stmt->execute()) {
        $success_message = "Job deleted successfully!";
        // Refresh page to update stats
        header("Location: employer.php?success=Job deleted successfully");
        exit();
    } else {
        $error_message = "Error deleting job!";
    }
}

// Handle application status update
if(isset($_POST['update_application_status'])) {
    $application_id = $_POST['application_id'];
    $status = $_POST['status'];
    
    $update_query = "UPDATE applications SET status = :status WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':status', $status);
    $update_stmt->bindParam(':id', $application_id);
    
    if($update_stmt->execute()) {
        $success_message = "Application status updated!";
    } else {
        $error_message = "Error updating application!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Employer Dashboard – UDHOGIX</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* GLOBAL */
body {
  margin: 0;
  font-family: 'Poppins', sans-serif;
  background: #eef7ff;
}

/* NAVBAR */
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 35px;
  background: white;
  border-bottom: 2px solid #0288d1;
  position: sticky;
  top: 0;
  z-index: 999;
}

.logo {
  font-size: 26px;
  font-weight: bold;
  color: #01579b;
}

/* PROFILE DROPDOWN */
.profile {
  position: relative;
  cursor: pointer;
}

.profile i {
  font-size: 22px;
  color: #01579b;
}

.dropdown {
  position: absolute;
  top: 40px;
  right: 0;
  background: white;
  border-radius: 10px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.15);
  padding: 10px;
  display: none;
  min-width: 180px;
  z-index: 1000;
}

.dropdown a {
  display: block;
  padding: 8px 12px;
  color: #01579b;
  text-decoration: none;
  border-radius: 5px;
}

.dropdown a:hover {
  background: #eef7ff;
}

/* DASHBOARD MAIN */
.dashboard-container {
  width: 90%;
  margin: 30px auto;
}

/* CARDS */
.card-row {
  display: flex;
  gap: 25px;
  flex-wrap: wrap;
  margin-bottom: 30px;
}

.card {
  background: white;
  padding: 22px;
  border-radius: 16px;
  width: 260px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.1);
  transition: 0.3s;
  position: relative;
  cursor: pointer;
}

.card:hover {
  transform: translateY(-6px);
  box-shadow: 0 12px 25px rgba(0,0,0,0.15);
}

.card i {
  font-size: 32px;
  color: #0288d1;
  position: absolute;
  top: 18px;
  right: 20px;
}

.card h3 {
  font-size: 18px;
  color: #01579b;
}

.card p {
  font-size: 34px;
  margin-top: 10px;
  font-weight: bold;
  color: #0288d1;
}

/* TABLE WRAPPER */
.table-box {
  background: white;
  padding: 25px;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.1);
  margin-bottom: 30px;
}

/* SEARCH + FILTER ROW */
.table-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 15px;
}

.table-head h2 {
  color: #01579b;
  margin: 0;
}

.search-bar {
  padding: 10px 14px;
  width: 220px;
  border: 1px solid #88c4f2;
  border-radius: 10px;
  font-size: 14px;
}

.filter {
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid #88c4f2;
  background: white;
  font-size: 14px;
}

/* JOB TABLE */
table {
  width: 100%;
  border-collapse: collapse;
}

th {
  text-align: left;
  padding: 12px 15px;
  color: white;
  background: #0288d1;
  font-weight: 600;
}

td {
  padding: 12px 15px;
  border-bottom: 1px solid #eee;
  vertical-align: middle;
}

tr:hover {
  background: #f8fafc;
}

.action-btn {
  padding: 8px 14px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  color: white;
  font-size: 13px;
  font-weight: 600;
  margin-right: 5px;
  transition: 0.3s;
}

.action-btn:hover {
  opacity: 0.9;
  transform: translateY(-2px);
}

.edit { 
  background: #0288d1; 
}

.delete { 
  background: #e53935; 
}

.view { 
  background: #43a047; 
}

.add-job-btn {
  background: linear-gradient(to right, #0288d1, #01579b);
  color: white;
  padding: 12px 20px;
  border: none;
  border-radius: 12px;
  cursor: pointer;
  margin-bottom: 20px;
  font-weight: bold;
  font-size: 15px;
  transition: 0.3s;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.add-job-btn:hover{
  transform: translateY(-3px);
  box-shadow: 0 5px 15px rgba(2, 136, 209, 0.3);
}

/* RIGHT SIDE SLIDE PANEL */
.review-panel {
  width: 400px;
  height: 100vh;
  background: white;
  position: fixed;
  top: 0;
  right: -420px;
  box-shadow: -5px 0 20px rgba(0,0,0,0.2);
  padding: 25px;
  transition: 0.3s;
  z-index: 1000;
  overflow-y: auto;
}

.review-panel h2 {
  color: #01579b;
  margin-bottom: 20px;
  padding-bottom: 10px;
  border-bottom: 2px solid #eef7ff;
}

.close-btn {
  background: #e53935;
  color: white;
  padding: 8px 15px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  margin-bottom: 20px;
  font-weight: 600;
  transition: 0.3s;
}

.close-btn:hover {
  background: #c62828;
}

.review-item {
  background: #f8fafc;
  padding: 15px;
  margin-bottom: 15px;
  border-radius: 10px;
  border-left: 4px solid #0288d1;
  transition: 0.3s;
}

.review-item:hover {
  background: #eef7ff;
  transform: translateX(5px);
}

.review-item h4 {
  margin: 0 0 5px 0;
  color: #333;
  font-size: 15px;
}

.review-item p {
  margin: 0 0 8px 0;
  color: #666;
  font-size: 13px;
}

.review-item .job-title {
  color: #0288d1;
  font-weight: 600;
  margin-bottom: 5px;
}

.review-actions {
  display: flex;
  gap: 8px;
  margin-top: 10px;
}

.review-action-btn {
  padding: 6px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
  transition: 0.3s;
}

.approve-btn {
  background: #4caf50;
  color: white;
}

.approve-btn:hover {
  background: #388e3c;
}

.reject-btn {
  background: #f44336;
  color: white;
}

.reject-btn:hover {
  background: #d32f2f;
}

.view-btn {
  background: #2196f3;
  color: white;
}

.view-btn:hover {
  background: #1976d2;
}

/* STATUS BADGES */
.status-badge {
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  display: inline-block;
}

.status-active {
  background: #e8f5e9;
  color: #2e7d32;
}

.status-closed {
  background: #ffebee;
  color: #c62828;
}

.status-draft {
  background: #fff3e0;
  color: #f57c00;
}

/* ALERT MESSAGES */
.alert {
  padding: 15px 20px;
  border-radius: 10px;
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

/* RESPONSIVE */
@media (max-width: 768px) {
  .navbar {
    padding: 15px 20px;
  }
  
  .card-row {
    justify-content: center;
  }
  
  .card {
    width: calc(50% - 15px);
  }
  
  .table-head {
    flex-direction: column;
    align-items: stretch;
  }
  
  .search-bar, .filter {
    width: 100%;
  }
  
  table {
    display: block;
    overflow-x: auto;
  }
  
  .review-panel {
    width: 100%;
    right: -100%;
  }
}

@media (max-width: 480px) {
  .card {
    width: 100%;
  }
  
  .action-buttons {
    display: flex;
    flex-direction: column;
    gap: 5px;
  }
  
  .action-btn {
    margin-right: 0;
    width: 100%;
  }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
  <div class="logo">UDHOGIX Employer</div>

  <div style="display:flex; align-items:center; gap:20px;">
    <button class="add-job-btn" onclick="location.href='post-job.php'">
      <i class="fas fa-plus"></i> Post New Job
    </button>

    <div class="profile" onclick="toggleDropdown()">
      <i class="fa-solid fa-user-circle"></i>
      <div id="dropdown" class="dropdown">
        <a href="employer_profile.php">Profile Settings</a>
        <a href="auth/logout.php">Logout</a>
      </div>
    </div>
  </div>
</div>

<!-- RIGHT SIDE PENDING REVIEW PANEL -->
<div id="reviewPanel" class="review-panel">
  <button class="close-btn" onclick="closeReview()">Close Panel</button>
  <h2>Pending Reviews (<?php echo $pending['pending_reviews']; ?>)</h2>
  
  <?php if(count($pending_reviews) > 0): ?>
    <?php foreach($pending_reviews as $review): ?>
    <div class="review-item">
      <div class="job-title"><?php echo htmlspecialchars($review['job_title']); ?></div>
      <h4><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h4>
      <p><?php echo htmlspecialchars($review['email']); ?></p>
      <p style="font-size: 12px; color: #888;">
        Applied: <?php echo date('d M Y', strtotime($review['applied_at'])); ?>
      </p>
      <div class="review-actions">
        <form method="POST" action="employer.php" style="display: inline;">
          <input type="hidden" name="application_id" value="<?php echo $review['id']; ?>">
          <input type="hidden" name="status" value="shortlisted">
          <button type="submit" name="update_application_status" class="review-action-btn approve-btn">
            Shortlist
          </button>
        </form>
        <form method="POST" action="employer.php" style="display: inline;">
          <input type="hidden" name="application_id" value="<?php echo $review['id']; ?>">
          <input type="hidden" name="status" value="rejected">
          <button type="submit" name="update_application_status" class="review-action-btn reject-btn">
            Reject
          </button>
        </form>
        <button class="review-action-btn view-btn" 
                onclick="viewApplication(<?php echo $review['id']; ?>)">
          View
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-check-circle"></i>
      <h3>No pending reviews</h3>
      <p>All applications have been reviewed.</p>
    </div>
  <?php endif; ?>
</div>

<!-- DASHBOARD -->
<div class="dashboard-container">
  <?php if(isset($success_message)): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
  <?php endif; ?>
  <?php if(isset($error_message)): ?>
    <div class="alert alert-error"><?php echo $error_message; ?></div>
  <?php endif; ?>
  
  <!-- CARDS -->
  <div class="card-row">
    <div class="card">
      <i class="fa-solid fa-briefcase"></i>
      <h3>Total Jobs Posted</h3>
      <p><?php echo $stats['total_jops'] ?? 0; ?></p>
    </div>
    
    <div class="card">
      <i class="fa-solid fa-users"></i>
      <h3>Total Applications</h3>
      <p><?php echo $stats['total_applications'] ?? 0; ?></p>
    </div>
    
    <div class="card">
      <i class="fa-solid fa-circle-check"></i>
      <h3>Active Jobs</h3>
      <p><?php echo $stats['active_jobs'] ?? 0; ?></p>
    </div>
    
    <div class="card" onclick="openReview()">
      <i class="fa-solid fa-clock"></i>
      <h3>Pending Reviews</h3>
      <p><?php echo $pending['pending_reviews'] ?? 0; ?></p>
    </div>
  </div>

  <!-- JOB LIST -->
  <div class="table-box">
    <div class="table-head">
      <h2>Your Job Listings</h2>
      <div style="display: flex; gap: 10px;">
        <input class="search-bar" type="text" placeholder="Search Job..." id="jobSearch">
        <select class="filter" id="jobFilter">
          <option value="all">All Jobs</option>
          <option value="active">Active</option>
          <option value="closed">Closed</option>
          <option value="draft">Draft</option>
        </select>
      </div>
    </div>

    <?php if(count($jobs) > 0): ?>
      <table id="jobsTable">
        <tr>
          <th>Job Title</th>
          <th>Applicants</th>
          <th>Status</th>
          <th>Posted Date</th>
          <th>Actions</th>
        </tr>

        <?php foreach($jobs as $job): ?>
        <tr class="job-row" data-status="<?php echo $job['status']; ?>">
          <td><strong><?php echo htmlspecialchars($job['title']); ?></strong></td>
          <td><?php echo $job['applicants_count']; ?></td>
          <td>
            <span class="status-badge status-<?php echo $job['status']; ?>">
              <?php echo ucfirst($job['status']); ?>
            </span>
          </td>
          <td><?php echo date('d M Y', strtotime($job['created_at'])); ?></td>
          <td>
            <div class="action-buttons">
              <button class="action-btn view" onclick="viewJob(<?php echo $job['id']; ?>)">
                View
              </button>
              <button class="action-btn edit" onclick="editJob(<?php echo $job['id']; ?>)">
                Edit
              </button>
              <button class="action-btn delete" onclick="confirmDelete(<?php echo $job['id']; ?>)">
                Delete
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-briefcase"></i>
        <h3>No jobs posted yet</h3>
        <p>Start by posting your first job!</p>
        <button class="add-job-btn" onclick="location.href='post-job.php'" style="margin-top: 15px;">
          <i class="fas fa-plus"></i> Post Your First Job
        </button>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
// Dropdown functionality
function toggleDropdown(){
  let menu = document.getElementById("dropdown");
  menu.style.display = menu.style.display === "block" ? "none" : "block";
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const dropdown = document.getElementById('dropdown');
  const profile = document.querySelector('.profile');
  if (!profile.contains(event.target)) {
    dropdown.style.display = 'none';
  }
});

// Confirm and delete job
function confirmDelete(jobId){
  if(confirm("Are you sure you want to delete this job?")){
    window.location.href = `employer.php?delete_job=${jobId}`;
  }
}

// View job details
function viewJob(jobId){
  window.location.href = `view_job.php?id=${jobId}`;
}

// Edit job
function editJob(jobId){
  window.location.href = `edit_job.php?id=${jobId}`;
}

// View application
function viewApplication(appId){
  window.location.href = `view_application.php?id=${appId}`;
}

/* OPEN & CLOSE PENDING REVIEW PANEL */
function openReview(){
  document.getElementById("reviewPanel").style.right = "0";
}

function closeReview(){
  document.getElementById("reviewPanel").style.right = "-420px";
}

// Job search and filter functionality
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('jobSearch');
  const filterSelect = document.getElementById('jobFilter');
  const jobRows = document.querySelectorAll('.job-row');
  
  function filterJobs() {
    const searchTerm = searchInput.value.toLowerCase();
    const filterValue = filterSelect.value;
    
    jobRows.forEach(row => {
      const jobTitle = row.querySelector('td:first-child strong').textContent.toLowerCase();
      const jobStatus = row.getAttribute('data-status');
      const matchesSearch = jobTitle.includes(searchTerm);
      const matchesFilter = filterValue === 'all' || jobStatus === filterValue;
      
      if (matchesSearch && matchesFilter) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }
  
  searchInput.addEventListener('input', filterJobs);
  filterSelect.addEventListener('change', filterJobs);
});
</script>
</body>
</html>

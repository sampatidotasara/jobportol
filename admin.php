<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

/* ================== ADMIN AUTH ================== */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$db = (new Database())->getConnection();

/* ================== STATS ================== */
$stats = $db->query("
SELECT
(SELECT COUNT(*) FROM students) total_students,
(SELECT COUNT(*) FROM employers WHERE verification_status='verified') verified_employers,
(SELECT COUNT(*) FROM employers WHERE verification_status='pending') pending_employers,
(SELECT COUNT(*) FROM jobs WHERE status='active') active_jobs,
(SELECT COUNT(*) FROM applications WHERE status='pending') pending_applications
")->fetch(PDO::FETCH_ASSOC);

/* ================== ACTIONS ================== */
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];

    switch ($_GET['action']) {
        case 'verify_employer':
            $db->prepare("UPDATE employers SET verification_status='verified' WHERE id=?")->execute([$id]);
            break;

        case 'reject_employer':
            $db->prepare("UPDATE employers SET verification_status='rejected' WHERE id=?")->execute([$id]);
            break;

        case 'delete_user':
            if ($_GET['type'] === 'student') {
                $db->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
            } else {
                $db->prepare("DELETE FROM employers WHERE id=?")->execute([$id]);
            }
            break;

        case 'delete_job':
            $db->prepare("DELETE FROM jobs WHERE id=?")->execute([$id]);
            break;
    }

    header("Location: admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
body{margin:0;font-family:Poppins,sans-serif;background:#f5f7fb;display:flex}
.sidebar{width:240px;background:#1f3ed8;color:#fff;min-height:100vh;padding:20px}
.sidebar a{display:flex;gap:10px;color:#fff;padding:14px;border-radius:8px;text-decoration:none;margin-bottom:8px}
.sidebar a.active,.sidebar a:hover{background:#162db5}
.main{flex:1;padding:30px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px}
.card{background:#fff;padding:20px;border-radius:14px;box-shadow:0 5px 15px rgba(0,0,0,.1)}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{padding:12px;border-bottom:1px solid #eee}
.badge{padding:4px 10px;border-radius:20px;font-size:12px}
.pending{background:#fff3cd}
.verified{background:#d1ecf1}
.rejected{background:#f8d7da}
button{padding:6px 10px;border:none;border-radius:6px;cursor:pointer}
.view{background:#6f42c1;color:#fff}
.delete{background:#dc3545;color:#fff}
.verify{background:#28a745;color:#fff}
.reject{background:#fd7e14;color:#fff}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>UDHOGIX</h2>
    <a class="active" onclick="show('dashboard',this)">Dashboard</a>
    <a onclick="show('users',this)">Users</a>
    <a onclick="show('employers',this)">Employers</a>
    <a onclick="show('jobs',this)">Jobs</a>
    <a onclick="logout()">Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<!-- DASHBOARD -->
<div id="dashboard">
    <h1>Admin Dashboard</h1>
    <div class="cards">
        <div class="card">Users<br><b><?= $stats['total_students'] ?></b></div>
        <div class="card">Verified Employers<br><b><?= $stats['verified_employers'] ?></b></div>
        <div class="card">Active Jobs<br><b><?= $stats['active_jobs'] ?></b></div>
        <div class="card">Pending Reports<br><b><?= $stats['pending_applications'] ?></b></div>
    </div>
</div>

<!-- USERS -->
<div id="users" style="display:none">
<h2>Users</h2>
<table>
<tr><th>ID</th><th>Name</th><th>Email</th><th>Action</th></tr>
<?php
$users=$db->query("SELECT * FROM students ORDER BY created_at DESC");
foreach($users as $u){
echo "<tr>
<td>#STU{$u['id']}</td>
<td>{$u['first_name']} {$u['last_name']}</td>
<td>{$u['email']}</td>
<td>
<button class='view'>View</button>
<button class='delete' onclick=\"go('delete_user',{$u['id']},'student')\">Delete</button>
</td>
</tr>";
}
?>
</table>
</div>

<!-- EMPLOYERS -->
<div id="employers" style="display:none">
<h2>Employers</h2>
<table>
<tr><th>ID</th><th>Company</th><th>Status</th><th>Action</th></tr>
<?php
$emps=$db->query("SELECT * FROM employers ORDER BY created_at DESC");
foreach($emps as $e){
echo "<tr>
<td>#EMP{$e['id']}</td>
<td>{$e['company_name']}</td>
<td><span class='badge {$e['verification_status']}'>{$e['verification_status']}</span></td>
<td>";
if($e['verification_status']=='pending'){
echo "<button class='verify' onclick=\"go('verify_employer',{$e['id']})\">Verify</button>
<button class='reject' onclick=\"go('reject_employer',{$e['id']})\">Reject</button>";
}
echo "</td></tr>";
}
?>
</table>
</div>

<!-- JOBS -->
<div id="jobs" style="display:none">
<h2>Jobs</h2>
<table>
<tr><th>ID</th><th>Title</th><th>Applicants</th><th>Action</th></tr>
<?php
$jobs=$db->query("SELECT * FROM jobs ORDER BY created_at DESC");
foreach($jobs as $j){
$count=$db->prepare("SELECT COUNT(*) FROM applications WHERE job_id=?");
$count->execute([$j['id']]);
echo "<tr>
<td>#JOB{$j['id']}</td>
<td>{$j['title']}</td>
<td>".$count->fetchColumn()."</td>
<td>
<button class='delete' onclick=\"go('delete_job',{$j['id']})\">Delete</button>
</td>
</tr>";
}
?>
</table>
</div>

</div>

<script>
function show(id,el){
['dashboard','users','employers','jobs'].forEach(s=>{
document.getElementById(s).style.display='none';
});
document.getElementById(id).style.display='block';
document.querySelectorAll('.sidebar a').forEach(a=>a.classList.remove('active'));
el.classList.add('active');
}
function go(action,id,type=''){
location=`admin.php?action=${action}&id=${id}${type?`&type=${type}`:''}`;
}
function logout(){
if(confirm('Logout?')) location='auth/logout.php';
}
</script>

</body>
</html>


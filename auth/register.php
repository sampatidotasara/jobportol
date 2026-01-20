<?php
session_start();
require_once __DIR__ . '/../config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= POST CHECK ================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?error=Invalid request");
    exit();
}

if (!isset($_POST['user_type'])) {
    header("Location: ../index.php?error=User type missing");
    exit();
}

$user_type = $_POST['user_type'];

/* ================= DB ================= */
$database = new Database();
$db = $database->getConnection();

/* ================= STUDENT REGISTER ================= */
if ($user_type === 'student') {

    $email      = strtolower(trim($_POST['email'] ?? ''));
    $password   = $_POST['password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    if (!$email || !$password || !$first_name || !$phone) {
        header("Location: ../index.php?error=Missing student fields");
        exit();
    }

    $check = $db->prepare("SELECT id FROM students WHERE email = ?");
    $check->execute([$email]);
    if ($check->rowCount() > 0) {
        header("Location: ../index.php?error=Student already exists");
        exit();
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare(
        "INSERT INTO students (email, password, first_name, last_name, phone)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$email, $hashed, $first_name, $last_name, $phone]);

    $_SESSION['user_id'] = $db->lastInsertId();
    $_SESSION['user_type'] = 'student';

    header("Location: ../student.php");
    exit();
}

/* ================= EMPLOYER REGISTER ================= */
if ($user_type === 'employer') {

    $company_email = strtolower(trim($_POST['company_email'] ?? ''));
    $password      = $_POST['password'] ?? '';
    $company_name  = trim($_POST['company_name'] ?? '');
    $hr_name       = trim($_POST['hr_name'] ?? '');

    if (!$company_email || !$password || !$company_name || !$hr_name) {
        header("Location: ../index.php?error=Missing employer fields");
        exit();
    }

    $check = $db->prepare("SELECT id FROM employers WHERE company_email = ?");
    $check->execute([$company_email]);
    if ($check->rowCount() > 0) {
        header("Location: ../index.php?error=Employer already exists");
        exit();
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare(
        "INSERT INTO employers (company_email, password, company_name, hr_name)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$company_email, $hashed, $company_name, $hr_name]);

    $_SESSION['user_id'] = $db->lastInsertId();
    $_SESSION['user_type'] = 'employer';

    header("Location: ../employer.php");
    exit();
}

/* ================= ADMIN REGISTER ================= */
if ($user_type === 'admin') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $password  = $_POST['password'] ?? '';

    if (!$full_name || !$email || !$password) {
        header("Location: ../index.php?error=Missing admin fields");
        exit();
    }

    $check = $db->prepare("SELECT id FROM admins WHERE email = ?");
    $check->execute([$email]);
    if ($check->rowCount() > 0) {
        header("Location: ../index.php?error=Admin already exists");
        exit();
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare(
        "INSERT INTO admins (full_name, email, password)
         VALUES (?, ?, ?)"
    );
    $stmt->execute([$full_name, $email, $hashed]);

    $_SESSION['user_id'] = $db->lastInsertId();
    $_SESSION['user_type'] = 'admin';

    header("Location: ../admin.php");
    exit();
}

/* ================= INVALID USER TYPE ================= */
header("Location: ../index.php?error=Invalid user type");
exit();


<?php
session_start();
require_once __DIR__ . '/../config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?error=Invalid request");
    exit();
}

$user_type = $_POST['user_type'] ?? '';
$email     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';

if (!$user_type || !$email || !$password) {
    header("Location: ../index.php?error=All fields are required");
    exit();
}

$db = (new Database())->getConnection();

/* ================= STUDENT LOGIN ================= */
if ($user_type === 'student') {

    $stmt = $db->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        header("Location: ../index.php?error=Invalid student credentials");
        exit();
    }

    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_type'] = 'student';
    $_SESSION['email']     = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name']  = $user['last_name'];

    header("Location: ../student.php");
    exit();
}

/* ================= EMPLOYER LOGIN ================= */
if ($user_type === 'employer') {

    $stmt = $db->prepare("SELECT * FROM employers WHERE company_email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        header("Location: ../index.php?error=Invalid employer credentials");
        exit();
    }

    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_type'] = 'employer';
    $_SESSION['email']     = $user['company_email'];
    $_SESSION['company_name'] = $user['company_name'];
    $_SESSION['hr_name']      = $user['hr_name'];

    header("Location: ../employer.php");
    exit();
}

/* ================= ADMIN LOGIN ================= */
if ($user_type === 'admin') {

    $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        header("Location: ../index.php?error=Invalid admin credentials");
        exit();
    }

    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_type'] = 'admin';
    $_SESSION['email']     = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];

    header("Location: ../admin.php");
    exit();
}

/* ================= INVALID TYPE ================= */
header("Location: ../index.php?error=Invalid user type");
exit();


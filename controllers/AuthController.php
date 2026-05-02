<?php
session_start();
require_once "../config/database.php";

$db = new Database();
$conn = $db->connect();

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    /* ================= FETCH USER ================= */
    $stmt = $conn->prepare("
        SELECT * FROM users 
        WHERE email = :email
        LIMIT 1
    ");
    $stmt->execute([':email'=>$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user){
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: ../views/auth/login.php");
        exit();
    }

    /* ================= VERIFY PASSWORD ================= */
    if(!password_verify($password, $user['password'])){
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: ../views/auth/login.php");
        exit();
    }

    /* ================= CHECK USER STATUS ================= */
    if(isset($user['status']) && $user['status'] !== 'active'){
        $_SESSION['error'] = "Your account has been disabled. Please contact administration.";
        header("Location: ../views/auth/login.php");
        exit();
    }

    /* ================= ROLE VALIDATION ================= */

    if($user['role'] === 'student'){

        $stmt = $conn->prepare("
            SELECT * FROM students
            WHERE user_id = :user
            AND deleted_at IS NULL
            AND status = 'active'
        ");
        $stmt->execute([':user'=>$user['id']]);

        if($stmt->rowCount() === 0){
            $_SESSION['error'] = "Your student account is disabled or removed.";
            header("Location: ../views/auth/login.php");
            exit();
        }
    }

    if($user['role'] === 'teacher'){

        $stmt = $conn->prepare("
            SELECT * FROM teachers
            WHERE user_id = :user
            AND status = 'active'
        ");
        $stmt->execute([':user'=>$user['id']]);

        if($stmt->rowCount() === 0){
            $_SESSION['error'] = "Your teacher account is disabled.";
            header("Location: ../views/auth/login.php");
            exit();
        }
    }

    /* ================= LOGIN SUCCESS ================= */

    // Prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name']; // 🔥 FIX dashboard error

    /* ================= REDIRECT BY ROLE ================= */
    switch($user['role']){

        case 'admin':
            header("Location: ../views/admin/dashboard.php");
            break;

        case 'teacher':
            header("Location: ../views/teacher/dashboard.php");
            break;

        case 'student':
            header("Location: ../views/student/dashboard.php");
            break;

        case 'accountant':
            header("Location: ../views/accountant/dashboard.php");
            break;

        default:
            // Unknown role security fallback
            session_destroy();
            $_SESSION['error'] = "Unauthorized access.";
            header("Location: ../views/auth/login.php");
            break;
    }

    exit();
}

<?php
session_start();
require_once "../config/database.php";
require_once "../include/password_reset_helpers.php";

$db = new Database();
$conn = $db->connect();

if(!$conn){
    $_SESSION['error'] = "Unable to connect to the database right now.";
    header("Location: ../views/auth/forgot_password.php");
    exit();
}

if(isset($_POST['request_reset'])){

    $email = trim($_POST['email'] ?? '');
    $_SESSION['success'] = "If that email exists, a password reset link has been prepared.";
    unset($_SESSION['error'], $_SESSION['reset_link_debug']);

    if(filter_var($email, FILTER_VALIDATE_EMAIL)){

        $stmt = $conn->prepare("
            SELECT id, full_name, email, status
            FROM users
            WHERE email = :email
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if($user && ($user['status'] ?? 'active') === 'active'){
            $reset = createPasswordResetToken($conn, (int)$user['id']);

            $subject = "School ERP Password Reset";
            $message = "Hello " . $user['full_name'] . ",\n\n"
                     . "Use the link below to reset your password:\n"
                     . $reset['url'] . "\n\n"
                     . "This link expires in 1 hour.\n"
                     . "If you did not request this, you can ignore this message.";
            $headers = "From: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost');

            $mailSent = @mail($user['email'], $subject, $message, $headers);

            if(!$mailSent && isLocalPasswordResetEnvironment()){
                $_SESSION['reset_link_debug'] = $reset['url'];
                $_SESSION['success'] = "Reset request created. Use the local reset link below.";
            }
        }
    }

    header("Location: ../views/auth/forgot_password.php");
    exit();
}

if(isset($_POST['reset_password'])){

    $token = trim($_POST['token'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if($token === ''){
        $_SESSION['error'] = "Reset token is missing or invalid.";
        header("Location: ../views/auth/forgot_password.php");
        exit();
    }

    if($newPassword !== $confirmPassword){
        $_SESSION['error'] = "New passwords do not match.";
        header("Location: ../views/auth/reset_password.php?token=" . urlencode($token));
        exit();
    }

    if(strlen($newPassword) < 6){
        $_SESSION['error'] = "Password must be at least 6 characters.";
        header("Location: ../views/auth/reset_password.php?token=" . urlencode($token));
        exit();
    }

    $reset = getValidPasswordReset($conn, $token);

    if(!$reset){
        $_SESSION['error'] = "This password reset link is invalid or has expired.";
        header("Location: ../views/auth/forgot_password.php");
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET password = :password
        WHERE id = :id
    ");
    $stmt->execute([
        ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ':id' => $reset['user_id']
    ]);

    markPasswordResetUsed($conn, (int)$reset['id'], (int)$reset['user_id']);

    $_SESSION['success'] = "Password reset successful. You can now log in.";
    unset($_SESSION['error'], $_SESSION['reset_link_debug']);

    header("Location: ../views/auth/login.php");
    exit();
}

header("Location: ../views/auth/login.php");
exit();

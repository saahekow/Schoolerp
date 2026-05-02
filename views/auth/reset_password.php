<?php
session_start();
require_once "../../config/database.php";
require_once "../../include/password_reset_helpers.php";

$db = new Database();
$conn = $db->connect();

$token = trim($_GET['token'] ?? '');
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

$reset = null;

if($conn && $token !== ''){
    $reset = getValidPasswordReset($conn, $token);
}

if(!$reset && $error === ''){
    $error = "This password reset link is invalid or has expired.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password</title>
<link rel="icon" type="image/png" href="../../assets/images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{
    min-height:100vh;
    background:linear-gradient(135deg,#0f172a,#1e3a8a);
    display:flex;
    justify-content:center;
    align-items:center;
    padding:20px;
}
.auth-card{
    width:100%;
    max-width:430px;
    padding:34px 28px;
    background:rgba(255,255,255,0.08);
    backdrop-filter:blur(18px);
    border-radius:20px;
    box-shadow:0 20px 50px rgba(0,0,0,0.35);
    color:white;
}
.auth-card h2{
    text-align:center;
    margin-bottom:12px;
}
.auth-card p{
    color:#e5e7eb;
    font-size:14px;
    margin-bottom:22px;
    line-height:1.6;
}
.form-group{margin-bottom:18px;}
.form-group label{
    display:block;
    font-size:14px;
    margin-bottom:6px;
}
.form-group input{
    width:100%;
    padding:12px;
    border:none;
    border-radius:8px;
    background:rgba(255,255,255,0.15);
    color:white;
    outline:none;
}
.submit-btn{
    width:100%;
    padding:13px;
    border:none;
    border-radius:40px;
    background:linear-gradient(135deg,#fbbf24,#f59e0b);
    color:#111827;
    font-weight:600;
    cursor:pointer;
}
.toast{
    background:#ef4444;
    color:white;
    border-radius:8px;
    padding:12px;
    margin-bottom:16px;
    font-size:14px;
}
.links{
    margin-top:18px;
    text-align:center;
}
.links a{
    color:#fbbf24;
    text-decoration:none;
    font-size:13px;
}
</style>
</head>
<body>
<div class="auth-card">
    <h2>Reset Password</h2>

    <?php if($error): ?>
        <div class="toast"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if($reset): ?>
        <p>Enter your new password below. This reset link can only be used once and expires after one hour.</p>

        <form method="POST" action="../../controllers/PasswordResetController.php">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>

            <button type="submit" name="reset_password" class="submit-btn">Update Password</button>
        </form>
    <?php else: ?>
        <p>Please request a new password reset link and try again.</p>
    <?php endif; ?>

    <div class="links">
        <a href="login.php">Back to login</a>
    </div>
</div>
</body>
</html>

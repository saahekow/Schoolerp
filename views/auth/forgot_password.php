<?php
session_start();

if(isset($_SESSION['user_id'], $_SESSION['role'])){
    header("Location: login.php");
    exit();
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
$resetLinkDebug = $_SESSION['reset_link_debug'] ?? '';

unset($_SESSION['success'], $_SESSION['error'], $_SESSION['reset_link_debug']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password</title>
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
.toast,.success-box,.debug-box{
    border-radius:8px;
    padding:12px;
    margin-bottom:16px;
    font-size:14px;
}
.toast{background:#ef4444;color:white;}
.success-box{background:#10b981;color:white;}
.debug-box{
    background:#eff6ff;
    color:#1e3a8a;
    word-break:break-word;
}
.debug-box a{
    color:#1d4ed8;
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
    <h2>Forgot Password</h2>
    <p>Enter your email address and we will prepare a password reset link for your account.</p>

    <?php if($error): ?>
        <div class="toast"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-box"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if($resetLinkDebug): ?>
        <div class="debug-box">
            <strong>Local reset link:</strong><br>
            <a href="<?php echo htmlspecialchars($resetLinkDebug); ?>"><?php echo htmlspecialchars($resetLinkDebug); ?></a>
        </div>
    <?php endif; ?>

    <form method="POST" action="../../controllers/PasswordResetController.php">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>

        <button type="submit" name="request_reset" class="submit-btn">Send Reset Link</button>
    </form>

    <div class="links">
        <a href="login.php">Back to login</a>
    </div>
</div>
</body>
</html>

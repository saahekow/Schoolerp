<?php
session_start();

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

/* Redirect if already logged in */
if(isset($_SESSION['user_id'], $_SESSION['role'])){

    $role = $_SESSION['role'];

    switch($role){
        case 'admin':
            header("Location: ../admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: ../teacher/dashboard.php");
            break;
        case 'student':
            header("Location: ../student/dashboard.php");
            break;
        case 'accountant':
            header("Location: ../accountant/dashboard.php");
            break;
    }
    exit();
}

if(isset($_SESSION['user_id']) && !isset($_SESSION['role'])){
    unset($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>School Portal Login</title>

<link rel="icon" type="image/png" href="../../assets/images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}

body{
    min-height:100vh;
    background:linear-gradient(135deg,#0f172a,#1e3a8a);
    display:flex;
    justify-content:center;
    align-items:center;
    position:relative;
    padding:20px;
}

/* Background glow */
body::before{
    content:"";
    position:absolute;
    width:400px;
    height:400px;
    background:radial-gradient(circle,#fbbf24,transparent 70%);
    top:-100px;
    right:-100px;
    opacity:0.2;
}

/* Glass Card */
.login-card{
    width:400px;
    padding:40px;
    background:rgba(255,255,255,0.08);
    backdrop-filter:blur(20px);
    border-radius:20px;
    box-shadow:0 20px 50px rgba(0,0,0,0.4);
    color:white;
    animation:fadeIn 0.6s ease;
}

@keyframes fadeIn{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}

.login-card h2{
    margin-bottom:25px;
    font-weight:600;
    text-align:center;
}

/* Form */
.form-group{
    margin-bottom:20px;
}

.form-group label{
    font-size:14px;
    margin-bottom:6px;
    display:block;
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

.form-group input::placeholder{
    color:#ddd;
}

.password-wrap{
    position:relative;
}

.password-wrap input{
    padding-right:48px;
}

.toggle-password{
    position:absolute;
    right:10px;
    top:50%;
    transform:translateY(-50%);
    border:none;
    background:transparent;
    color:#fbbf24;
    font-size:16px;
    cursor:pointer;
    padding:6px 8px;
    border-radius:8px;
}

.toggle-password:hover{
    background:rgba(255,255,255,0.08);
}

.toggle-password:focus{
    outline:2px solid rgba(251,191,36,0.5);
    outline-offset:2px;
}

/* Button */
.submit-btn{
    width:100%;
    padding:14px;
    background:linear-gradient(135deg,#fbbf24,#f59e0b);
    border:none;
    border-radius:40px;
    color:#111827;
    font-weight:600;
    cursor:pointer;
    transition:0.3s ease;
}

.submit-btn:hover{
    transform:translateY(-3px);
    box-shadow:0 10px 20px rgba(251,191,36,0.4);
}

/* Error */
.toast{
    background:#ef4444;
    padding:10px;
    border-radius:6px;
    margin-bottom:15px;
    text-align:center;
    font-size:14px;
}

/* Footer Link */
.back-link{
    text-align:center;
    margin-top:20px;
}

.back-link a{
    color:#fbbf24;
    text-decoration:none;
    font-size:13px;
}

.back-link a:hover{
    text-decoration:underline;
}

/* Responsive */
@media(max-width:768px){
    body{
        padding:20px;
        height:auto;
        min-height:100vh;
    }

    .login-card{
        width:100%;
        max-width:420px;
        padding:35px 25px;
        margin:auto;
        animation:fadeIn 0.6s ease;
    }

    .login-card h2{
        font-size:24px;
        margin-bottom:25px;
    }

    .form-group label{
        font-size:13px;
    }

    .form-group input{
        padding:11px;
        font-size:16px;
    }

    .submit-btn{
        padding:13px;
        font-size:15px;
    }

    .toggle-password{
        right:8px;
        font-size:15px;
    }
}

@media(max-width:480px){
    body{
        padding:15px;
        justify-content:flex-start;
        align-items:flex-start;
        padding-top:30%;
    }

    .login-card{
        width:100%;
        max-width:100%;
        padding:30px 20px;
    }

    .login-card h2{
        font-size:22px;
        margin-bottom:20px;
    }

    .form-group{
        margin-bottom:18px;
    }

    .form-group label{
        font-size:12px;
        margin-bottom:5px;
    }

    .form-group input{
        padding:10px;
        font-size:16px;
        border-radius:6px;
    }

    .submit-btn{
        padding:12px;
        font-size:14px;
        border-radius:35px;
    }

    .back-link{
        margin-top:18px;
    }

    .back-link a{
        font-size:12px;
    }

    .toast{
        font-size:13px;
        padding:9px;
        margin-bottom:12px;
    }
}

@media(max-width:360px){
    body{
        padding:10px;
        padding-top:25%;
    }

    .login-card{
        padding:25px 18px;
    }

    .login-card h2{
        font-size:20px;
        margin-bottom:18px;
    }

    .form-group{
        margin-bottom:15px;
    }

    .form-group input{
        padding:9px 8px;
        font-size:15px;
    }

    .submit-btn{
        padding:11px;
        font-size:13px;
    }
}

</style>
</head>
<body>

<div class="login-wrapper">

<div class="login-card">

    <h2>School Portal Login</h2>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="toast">
            <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']); 
            ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="toast" style="background:#10b981;">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="../../controllers/AuthController.php">

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <div class="password-wrap">
                <input type="password" id="passwordInput" name="password" required>
                <button type="button" id="togglePassword" class="toggle-password" aria-label="Show password" aria-pressed="false">
                    <i id="toggleIcon" class="fa-regular fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <button type="submit" name="login" class="submit-btn">
            &#10148; Login
        </button>

    </form>

    <div class="back-link">
        <div style="margin-bottom:10px;">
            <a href="forgot_password.php">Forgot Password?</a>
        </div>
        <a href="../../index.php">⬅️ Back to School Website</a>
    </div>

</div>
    </div>
<script>
const passwordInput = document.getElementById("passwordInput");
const togglePassword = document.getElementById("togglePassword");
const toggleIcon = document.getElementById("toggleIcon");

if(passwordInput && togglePassword && toggleIcon){
    togglePassword.addEventListener("click", function(){
        const isHidden = passwordInput.type === "password";
        passwordInput.type = isHidden ? "text" : "password";
        togglePassword.setAttribute("aria-pressed", isHidden ? "true" : "false");
        togglePassword.setAttribute("aria-label", isHidden ? "Hide password" : "Show password");
        toggleIcon.className = isHidden ? "fa-regular fa-eye-slash" : "fa-regular fa-eye";
    });
}
</script>
</body>
</html>

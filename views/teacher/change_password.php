<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error = "";

if(isset($_POST['change_password'])){
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = :id");
    $stmt->execute([':id'=>$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user || !password_verify($current, $user['password'])){
        $error = "Current password is incorrect.";
    } elseif($new !== $confirm){
        $error = "New passwords do not match.";
    } elseif(strlen($new) < 6){
        $error = "Password must be at least 6 characters.";
    } else {
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmt->execute([
            ':password'=>$newHash,
            ':id'=>$_SESSION['user_id']
        ]);
        $success = "Password changed successfully!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Change Password</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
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
    color:var(--primary);
    font-size:16px;
    cursor:pointer;
    padding:6px 8px;
    border-radius:8px;
}

.toggle-password:hover{
    background:rgba(37,99,235,0.08);
}

.notice-box,
.warning-box{
    padding:16px 18px;
    border-radius:10px;
    margin-bottom:18px;
    border:1px solid transparent;
}

.notice-box{
    background:#eff6ff;
    border-color:#bfdbfe;
    color:#1e3a8a;
}

.warning-box{
    background:#fff7ed;
    border-color:#fdba74;
    color:#9a3412;
}

.notice-title{
    font-weight:700;
    margin-bottom:6px;
}
</style>
</head>
<body>

<?php include '../../include/teacher_sidebar.php'; ?>

<div class="main">
    <div class="topbar">
        <button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>
        <h2>Change Password</h2>
    </div>

    <?php if($error): ?>
    <div class="toast" style="background:#ef4444;color:white;">
    <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <?php if($success): ?>
    <div class="toast success-toast">
    <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <div class="notice-box">
        <div class="notice-title">Prompt Message</div>
        <div>Update your login password here and choose something strong that you can remember safely.</div>
    </div>

    <div class="warning-box">
        <div class="notice-title">Warning Message</div>
        <div>Changing your password takes effect immediately. Make sure the new password is correct before submitting.</div>
    </div>

    <div class="form-container">
        <form method="POST" class="form-grid" id="passwordForm">
            <div class="form-group">
                <label>Current Password</label>
                <div class="password-wrap">
                    <input type="password" id="currentPassword" name="current_password" required>
                    <button type="button" class="toggle-password" data-target="currentPassword" aria-label="Show current password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>New Password</label>
                <div class="password-wrap">
                    <input type="password" id="newPassword" name="new_password" required>
                    <button type="button" class="toggle-password" data-target="newPassword" aria-label="Show new password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <div class="password-wrap">
                    <input type="password" id="confirmPassword" name="confirm_password" required>
                    <button type="button" class="toggle-password" data-target="confirmPassword" aria-label="Show confirm password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" name="change_password" class="submit-btn">&#128274; Update Password</button>
            </div>
        </form>
    </div>
</div>

<script>
const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

document.querySelectorAll(".toggle-password").forEach(function(btn){
    btn.addEventListener("click", function(){
        const input = document.getElementById(this.dataset.target);
        const icon = this.querySelector("i");
        if(!input || !icon) return;

        const showing = input.type === "text";
        input.type = showing ? "password" : "text";
        icon.className = showing ? "fa-regular fa-eye" : "fa-regular fa-eye-slash";
    });
});

const passwordForm = document.getElementById("passwordForm");

if(passwordForm){
    passwordForm.addEventListener("submit", function(event){
        if(!window.confirm("Change your password now? You will need to use the new password the next time you sign in.")){
            event.preventDefault();
        }
    });
}
</script>

</body>
</html>

<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error = "";

// Generate Employee ID
$employee_id = "EMP" . date("Y") . rand(1000,9999);

if(isset($_POST['add_teacher'])){

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $qualification = $_POST['qualification'];
    $address = $_POST['address'];

    // Check duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email=:email");
    $check->execute([':email'=>$email]);

    if($check->rowCount() > 0){
        $error = "Email already exists!";
    } else {

        $password = password_hash("teacher123", PASSWORD_DEFAULT);

        // Insert into users
        $stmt = $conn->prepare("
            INSERT INTO users (full_name, email, password, role)
            VALUES (:name,:email,:password,'teacher')
        ");

        $stmt->execute([
            ':name'=>$full_name,
            ':email'=>$email,
            ':password'=>$password
        ]);

        $user_id = $conn->lastInsertId();

        // Handle Photo
        $photo_name = "";
        if(!empty($_FILES['photo']['name'])){
            $photo_name = time()."_".$_FILES['photo']['name'];
            move_uploaded_file($_FILES['photo']['tmp_name'],
            "../../assets/uploads/".$photo_name);
        }

        // Insert into teachers table
        $stmt = $conn->prepare("
            INSERT INTO teachers 
            (user_id, employee_id, phone, gender, date_of_birth,
             qualification, address, photo)
            VALUES
            (:user_id,:employee_id,:phone,:gender,:dob,
             :qualification,:address,:photo)
        ");

        $stmt->execute([
            ':user_id'=>$user_id,
            ':employee_id'=>$employee_id,
            ':phone'=>$phone,
            ':gender'=>$gender,
            ':dob'=>$dob,
            ':qualification'=>$qualification,
            ':address'=>$address,
            ':photo'=>$photo_name
        ]);

        $success = "Teacher added successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Teacher</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="breadcrumb">
    <a href="dashboard.php">Dashboard</a> 
    <span> / </span> 
    <a href="teachers.php">Teachers</a> 
    <span> / </span> 
    <span>Add Teacher</span>
    </div>

<h2>Add Teacher</h2>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;">
    <?php echo $error; ?>
</div>
<?php endif; ?>

<?php if($success): ?>
<div class="toast success-toast">
    <?php echo $success; ?>
</div>
<?php endif; ?>

<div class="form-container">

<div class="admission-box">
Employee ID: <strong><?php echo $employee_id; ?></strong>
</div>

<form method="POST" enctype="multipart/form-data">

<div class="form-grid">

<div class="form-group">
<label>Full Name</label>
<input type="text" name="full_name" required>
</div>

<div class="form-group">
<label>Email</label>
<input type="email" name="email" required>
</div>

<div class="form-group">
<label>Phone</label>
<input type="text" name="phone">
</div>

<div class="form-group">
<label>Date of Birth</label>
<input type="date" name="dob">
</div>

<div class="form-group">
<label>Gender</label>
<select name="gender">
<option value="male">Male</option>
<option value="female">Female</option>
</select>
</div>

<div class="form-group">
<label>Qualification</label>
<input type="text" name="qualification">
</div>

<div class="form-group full-width">
<label>Address</label>
<textarea name="address"></textarea>
</div>

<div class="form-group full-width">
<label>Photo</label>
<input type="file" name="photo" id="photoInput">
<img id="previewImage" class="preview-img">
</div>

</div>

<button type="submit" name="add_teacher" class="submit-btn">
&#10003; Add Teacher
</button>

</form>

</div>

</div>

<script>
document.getElementById("photoInput").addEventListener("change", function(e){
    const reader = new FileReader();
    reader.onload = function(){
        document.getElementById("previewImage").src = reader.result;
        document.getElementById("previewImage").style.display = "block";
    }
    reader.readAsDataURL(e.target.files[0]);
});

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

</script>

</body>
</html>

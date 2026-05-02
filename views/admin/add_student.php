<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch Classes
$classes = $conn->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);

// Generate Sequential Admission Number
$year = date("Y");

$stmt = $conn->prepare("SELECT admission_number FROM students 
                        WHERE admission_number LIKE :year_pattern 
                        ORDER BY id DESC LIMIT 1");

$pattern = "ADM" . $year . "%";
$stmt->execute([':year_pattern' => $pattern]);
$last = $stmt->fetch(PDO::FETCH_ASSOC);

if($last){
    $last_number = substr($last['admission_number'], -4);
    $new_number = str_pad($last_number + 1, 4, '0', STR_PAD_LEFT);
} else {
    $new_number = "0001";
}

$admission_number = "ADM" . $year . $new_number;

$success = false;
$error = "";

// Handle Form Submission
if(isset($_POST['add_student'])){

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $class_id = $_POST['class_id'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $guardian_name = $_POST['guardian_name'];
    $guardian_phone = $_POST['guardian_phone'];
    $guardian_email = $_POST['guardian_email'];
    $guardian_relationship = $_POST['guardian_relationship'];
    $guardian_address = $_POST['guardian_address'];
    $address = $_POST['address'];

    // Check Duplicate Email
    $check = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $check->execute([':email' => $email]);

    if($check->rowCount() > 0){
        $error = "Email already exists!";
    } else {

        $default_password = password_hash("student123", PASSWORD_DEFAULT);

        // Insert into users
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) 
                                VALUES (:full_name, :email, :password, 'student')");
        $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':password' => $default_password
        ]);

        $user_id = $conn->lastInsertId();

        // Handle Photo Upload
        $photo_name = "";
        if(!empty($_FILES['photo']['name'])){
            $photo_name = time() . "_" . $_FILES['photo']['name'];
            move_uploaded_file($_FILES['photo']['tmp_name'], "../../assets/uploads/" . $photo_name);
        }

        // Insert into students
        $stmt = $conn->prepare("INSERT INTO students 
            (admission_number, user_id, class_id, date_of_birth, gender, 
             guardian_name, guardian_phone, guardian_email, guardian_relationship, 
             guardian_address, address, photo)
            VALUES 
            (:admission_number, :user_id, :class_id, :dob, :gender, 
             :guardian_name, :guardian_phone, :guardian_email, :guardian_relationship, 
             :guardian_address, :address, :photo)");

        $stmt->execute([
            ':admission_number' => $admission_number,
            ':user_id' => $user_id,
            ':class_id' => $class_id,
            ':dob' => $dob,
            ':gender' => $gender,
            ':guardian_name' => $guardian_name,
            ':guardian_phone' => $guardian_phone,
            ':guardian_email' => $guardian_email,
            ':guardian_relationship' => $guardian_relationship,
            ':guardian_address' => $guardian_address,
            ':address' => $address,
            ':photo' => $photo_name
        ]);

        $success = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Student</title>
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
    <a href="students.php">Students</a> 
    <span> / </span> 
    <span>Add Student</span>
    </div>

    <div class="topbar">
        <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

        <h2>Add New Student</h2>
    </div>

    <?php if(!empty($error)): ?>
        <div class="toast" style="background:#ef4444;color:white;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="toast success-toast">Student added successfully!</div>
    <?php endif; ?>

    <div class="form-container">

        <div class="admission-box">
            Admission Number: <strong><?php echo $admission_number; ?></strong>
        </div>

        <form method="POST" enctype="multipart/form-data" id="studentForm">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                    <small class="error"></small>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                    <small class="error"></small>
                </div>

                <div class="form-group">
                    <label>Class</label>
                    <select name="class_id" required>
                        <option value="">Select Class</option>
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>">
                                <?php echo $class['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" required>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Guardian Name</label>
                    <input type="text" name="guardian_name">
                </div>

                <div class="form-group">
                    <label>Guardian Phone</label>
                    <input type="text" name="guardian_phone">
                </div>

                <div class="form-group">
                    <label>Guardian Email</label>
                    <input type="email" name="guardian_email">
                </div>

                <div class="form-group">
                    <label>Relationship</label>
                    <input type="text" name="guardian_relationship">
                </div>

                <div class="form-group full-width">
                    <label>Guardian Address</label>
                    <textarea name="guardian_address"></textarea>
                </div>

                <div class="form-group full-width">
                    <label>Student Address</label>
                    <textarea name="address"></textarea>
                </div>

                <div class="form-group full-width">
                    <label>Student Photo</label>
                    <input type="file" name="photo" id="photoInput">
                    <img id="previewImage" class="preview-img">
                </div>

            </div>

            <button type="submit" name="add_student" class="submit-btn">
                &#10003; Add Student
            </button>

        </form>

    </div>

</div>

<script>
// Image Preview
document.getElementById("photoInput").addEventListener("change", function(e){
    const reader = new FileReader();
    reader.onload = function(){
        document.getElementById("previewImage").src = reader.result;
        document.getElementById("previewImage").style.display = "block";
    }
    reader.readAsDataURL(e.target.files[0]);
});

// Live Validation
document.querySelectorAll("#studentForm input[required]").forEach(input => {
    input.addEventListener("input", function(){
        if(this.value.trim() === ""){
            this.nextElementSibling.innerText = "This field is required";
        } else {
            this.nextElementSibling.innerText = "";
        }
    });
});

// Auto hide toast
setTimeout(() => {
    const toast = document.querySelector(".toast");
    if(toast){
        toast.style.display = "none";
    }
}, 3000);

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

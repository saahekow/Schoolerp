<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: students.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT students.*, users.full_name, users.email
    FROM students
    JOIN users ON students.user_id = users.id
    WHERE students.id = :id
");
$stmt->execute([':id' => $id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student){
    header("Location: students.php");
    exit();
}

$classes = $conn->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);

// Handle Update
if(isset($_POST['update_student'])){

    $stmt = $conn->prepare("UPDATE users 
                            SET full_name=:name, email=:email 
                            WHERE id=:user_id");

    $stmt->execute([
        ':name' => $_POST['full_name'],
        ':email' => $_POST['email'],
        ':user_id' => $student['user_id']
    ]);

    $stmt = $conn->prepare("
        UPDATE students SET 
        class_id=:class_id,
        date_of_birth=:dob,
        gender=:gender,
        guardian_name=:guardian_name,
        guardian_phone=:guardian_phone,
        guardian_email=:guardian_email,
        guardian_relationship=:guardian_relationship,
        guardian_address=:guardian_address,
        address=:address,
        status=:status
        WHERE id=:id
    ");

    $stmt->execute([
        ':class_id' => $_POST['class_id'],
        ':dob' => $_POST['dob'],
        ':gender' => $_POST['gender'],
        ':guardian_name' => $_POST['guardian_name'],
        ':guardian_phone' => $_POST['guardian_phone'],
        ':guardian_email' => $_POST['guardian_email'],
        ':guardian_relationship' => $_POST['guardian_relationship'],
        ':guardian_address' => $_POST['guardian_address'],
        ':address' => $_POST['address'],
        ':status' => $_POST['status'],
        ':id' => $id
    ]);

    header("Location: view_student.php?id=".$id);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

    <div class="topbar">
        <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

        <h2>Edit Student</h2>
    </div>

    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> 
        <span> / </span> 
        <a href="students.php">Students</a> 
        <span> / </span> 
        <span>Edit</span>
    </div>

    <div class="form-container">

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" 
                           value="<?php echo $student['full_name']; ?>" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" 
                           value="<?php echo $student['email']; ?>" required>
                </div>

                <div class="form-group">
                    <label>Class</label>
                    <select name="class_id">
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"
                                <?php if($class['id'] == $student['class_id']) echo "selected"; ?>>
                                <?php echo $class['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" 
                           value="<?php echo $student['date_of_birth']; ?>">
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="male" <?php if($student['gender']=='male') echo "selected"; ?>>Male</option>
                        <option value="female" <?php if($student['gender']=='female') echo "selected"; ?>>Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?php if($student['status']=='active') echo "selected"; ?>>Active</option>
                        <option value="graduated" <?php if($student['status']=='graduated') echo "selected"; ?>>Graduated</option>
                        <option value="transferred" <?php if($student['status']=='transferred') echo "selected"; ?>>Transferred</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Guardian Name</label>
                    <input type="text" name="guardian_name" 
                           value="<?php echo $student['guardian_name']; ?>">
                </div>

                <div class="form-group">
                    <label>Guardian Phone</label>
                    <input type="text" name="guardian_phone" 
                           value="<?php echo $student['guardian_phone']; ?>">
                </div>

                <div class="form-group">
                    <label>Guardian Email</label>
                    <input type="email" name="guardian_email" 
                           value="<?php echo $student['guardian_email']; ?>">
                </div>

                <div class="form-group">
                    <label>Relationship</label>
                    <input type="text" name="guardian_relationship" 
                           value="<?php echo $student['guardian_relationship']; ?>">
                </div>

                <div class="form-group full-width">
                    <label>Guardian Address</label>
                    <textarea name="guardian_address"><?php echo $student['guardian_address']; ?></textarea>
                </div>

                <div class="form-group full-width">
                    <label>Student Address</label>
                    <textarea name="address"><?php echo $student['address']; ?></textarea>
                </div>

            </div>

            <button type="submit" name="update_student" class="submit-btn">
                &#128190; Update Student
            </button>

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
</script>

</body>
</html>

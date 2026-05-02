<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: teachers.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT teachers.*, users.full_name, users.email
    FROM teachers
    JOIN users ON teachers.user_id = users.id
    WHERE teachers.id = :id
");

$stmt->execute([':id'=>$id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$teacher){
    header("Location: teachers.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Teacher Profile</title>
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

        <h2>Teacher Profile</h2>
        <a href="edit_teacher.php?id=<?php echo $teacher['id']; ?>" class="edit-btn">
            Edit
        </a>
    </div>

    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <span> / </span>
        <a href="teachers.php">Teachers</a>
        <span> / </span>
        <span>Profile</span>
    </div>

    <div class="profile-card">

        <div class="profile-header">

            <?php if($teacher['photo']): ?>
                <img src="../../assets/uploads/<?php echo $teacher['photo']; ?>" class="profile-img">
            <?php else: ?>
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($teacher['full_name'],0,1)); ?>
                </div>
            <?php endif; ?>

            <div>
                <h2><?php echo $teacher['full_name']; ?></h2>
                <p><?php echo $teacher['email']; ?></p>
                <span class="status <?php echo $teacher['status']; ?>">
                    <?php echo ucfirst($teacher['status']); ?>
                </span>
            </div>

        </div>

        <div class="profile-section">
            <h3>Professional Information</h3>
            <p><strong>Employee ID:</strong> <?php echo $teacher['employee_id']; ?></p>
            <p><strong>Phone:</strong> <?php echo $teacher['phone']; ?></p>
            <p><strong>Gender:</strong> <?php echo ucfirst($teacher['gender']); ?></p>
            <p><strong>Date of Birth:</strong> <?php echo $teacher['date_of_birth']; ?></p>
            <p><strong>Qualification:</strong> <?php echo $teacher['qualification']; ?></p>
            <p><strong>Address:</strong> <?php echo $teacher['address']; ?></p>
        </div>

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

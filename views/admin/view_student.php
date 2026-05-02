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
    SELECT students.*, users.full_name, users.email, classes.name as class_name
    FROM students
    LEFT JOIN users ON students.user_id = users.id
    LEFT JOIN classes ON students.class_id = classes.id
    WHERE students.id = :id
");

$stmt->execute([':id' => $id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student){
    header("Location: students.php");
    exit();
}
$stmt = $conn->prepare("
    SELECT 
    COUNT(*) as total_days,
    SUM(status='present') as present_days
    FROM attendance
    WHERE student_id = :student_id
");

$stmt->execute([':student_id' => $student['id']]);
$attendance_stats = $stmt->fetch(PDO::FETCH_ASSOC);

$percentage = 0;
if($attendance_stats['total_days'] > 0){
    $percentage = round(
        ($attendance_stats['present_days'] / $attendance_stats['total_days']) * 100,
        1
    );
}

?>



<!DOCTYPE html>
<html>
<head>
    <title>Student Profile</title>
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

        <h2>Student Profile</h2>
        <a href="edit_student.php?id=<?php echo $student['id']; ?>" class="edit-btn">
            <i class="fas fa-edit"></i> Edit
        </a>
    </div>

    <div class="profile-card">

        <div class="profile-header">
            <?php if($student['photo']): ?>
                <img src="../../assets/uploads/<?php echo $student['photo']; ?>" class="profile-img">
            <?php else: ?>
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($student['full_name'],0,1)); ?>
                </div>
            <?php endif; ?>

            <div>
                <h2><?php echo $student['full_name']; ?></h2>
                <p><?php echo $student['email']; ?></p>
                <span class="status <?php echo $student['status']; ?>">
                    <?php echo ucfirst($student['status']); ?>
                </span>
            </div>
        </div>

        <div class="profile-section">
            <h3>Academic Information</h3>
            <p><strong>Admission Number:</strong> <?php echo $student['admission_number']; ?></p>
            <p><strong>Class:</strong> <?php echo $student['class_name']; ?></p>
            <p><strong>Date of Birth:</strong> <?php echo $student['date_of_birth']; ?></p>
            <p><strong>Gender:</strong> <?php echo ucfirst($student['gender']); ?></p>
            <p><strong>Address:</strong> <?php echo $student['address']; ?></p>
            <p><strong>Attendance Percentage:</strong> <?php echo $percentage; ?>% </p>
        </div>

        <div class="profile-section">
            <h3>Guardian Information</h3>
            <p><strong>Name:</strong> <?php echo $student['guardian_name']; ?></p>
            <p><strong>Phone:</strong> <?php echo $student['guardian_phone']; ?></p>
            <p><strong>Email:</strong> <?php echo $student['guardian_email']; ?></p>
            <p><strong>Relationship:</strong> <?php echo $student['guardian_relationship']; ?></p>
            <p><strong>Address:</strong> <?php echo $student['guardian_address']; ?></p>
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

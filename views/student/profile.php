<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ------------------ FETCH STUDENT ------------------ */
$stmt = $conn->prepare("
SELECT students.*,
users.full_name,
users.email,
classes.name as class_name,
levels.name as level_name
FROM students
JOIN users ON students.user_id = users.id
JOIN classes ON students.class_id = classes.id
JOIN levels ON classes.level_id = levels.id
WHERE students.user_id = :user_id
");

$stmt->execute([
':user_id'=>$_SESSION['user_id']
]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student){
die("Student profile not found.");
}
?>

<!DOCTYPE html>
<html>
<head>

<title>My Profile</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

/* PROFILE CARD */

.profile-card{
background:white;
padding:35px;
border-radius:14px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
max-width:750px;
margin-top:25px;
}

/* HEADER */

.profile-header{
display:flex;
align-items:center;
gap:25px;
margin-bottom:30px;
}

/* AVATAR */

.student-avatar-large{
width:110px;
height:110px;
border-radius:50%;
object-fit:cover;
border:4px solid #f3f4f6;
box-shadow:0 4px 12px rgba(0,0,0,0.1);
}

/* DEFAULT AVATAR */

.default-avatar{
display:flex;
align-items:center;
justify-content:center;
background:#2563eb;
color:white;
font-size:38px;
font-weight:600;
}

/* PROFILE INFO GRID */

.profile-info{
display:grid;
grid-template-columns:1fr 1fr;
gap:16px;
}

.profile-info div{
background:#f9fafb;
padding:12px 15px;
border-radius:8px;
font-size:15px;
}

/* RESPONSIVE */

@media(max-width:700px){

.profile-header{
flex-direction:column;
text-align:center;
}

.profile-info{
grid-template-columns:1fr;
}

}

</style>

</head>

<body>

<?php include '../../include/student_sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>My Profile</h2>

</div>



<div class="profile-card">

<div class="profile-header">

<div class="avatar-wrapper">

<?php if(!empty($student['photo'])): ?>

<img src="../../assets/uploads/<?php echo htmlspecialchars($student['photo']); ?>" 
class="student-avatar-large">

<?php else: ?>

<div class="student-avatar-large default-avatar">

<?php echo strtoupper(substr($student['full_name'],0,1)); ?>

</div>

<?php endif; ?>

</div>

<div>

<h3><?php echo htmlspecialchars($student['full_name']); ?></h3>

<p>
<?php echo htmlspecialchars($student['class_name']); ?> 
(<?php echo htmlspecialchars($student['level_name']); ?>)
</p>

</div>

</div>



<div class="profile-info">

<div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>

<div><strong>Admission No:</strong> <?php echo htmlspecialchars($student['admission_number']); ?></div>

<div><strong>Date of Birth:</strong> <?php echo htmlspecialchars($student['date_of_birth']); ?></div>

<div><strong>Gender:</strong> <?php echo ucfirst($student['gender']); ?></div>

<div><strong>Guardian:</strong> <?php echo htmlspecialchars($student['guardian_name']); ?></div>

<div><strong>Guardian Phone:</strong> <?php echo htmlspecialchars($student['guardian_phone']); ?></div>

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

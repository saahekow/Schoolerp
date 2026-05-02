<?php

session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
header("Location: ../auth/login.php");
exit();
}

$db = new Database();
$conn = $db->connect();

/* ---------------- GET TEACHER ---------------- */

$stmt = $conn->prepare("
SELECT teachers.*, users.full_name
FROM teachers
JOIN users ON teachers.user_id = users.id
WHERE teachers.user_id = :user_id
");

$stmt->execute([':user_id'=>$_SESSION['user_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$teacher){
die("Teacher profile not found.");
}

/* ---------------- ACTIVE YEAR ---------------- */

$year = $conn->query("
SELECT * FROM academic_years WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

/* ---------------- ACTIVE TERM ---------------- */

$term = $conn->query("
SELECT * FROM terms WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);


/* ---------------- SUBJECT ASSIGNMENTS ---------------- */

$stmt=$conn->prepare("
SELECT *
FROM teacher_assignments
WHERE teacher_id=:teacher
AND academic_year_id=:year
");

$stmt->execute([
':teacher'=>$teacher['id'],
':year'=>$year['id']
]);

$subjectsTeaching=$stmt->rowCount();


/* ---------------- STUDENTS COUNT ---------------- */

$stmt=$conn->prepare("
SELECT COUNT(DISTINCT students.id) as total
FROM teacher_assignments ta
JOIN classes c ON ta.level_id=c.level_id
JOIN students ON students.class_id=c.id
WHERE ta.teacher_id=:teacher
AND ta.academic_year_id=:year
");

$stmt->execute([
':teacher'=>$teacher['id'],
':year'=>$year['id']
]);

$totalStudents=$stmt->fetch(PDO::FETCH_ASSOC)['total'];


/* ---------------- ATTENDANCE COUNT ---------------- */

/* ---------------- ATTENDANCE COUNT ---------------- */

$stmt=$conn->prepare("
SELECT COUNT(*) as total
FROM attendance a
JOIN classes c ON a.class_id = c.id
JOIN teacher_assignments ta ON ta.level_id = c.level_id
WHERE ta.teacher_id = :teacher
AND ta.academic_year_id = :year
");

$stmt->execute([
':teacher'=>$teacher['id'],
':year'=>$year['id']
]);

$attendanceTaken=$stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

/* ---------------- RESULTS COUNT ---------------- */

$stmt=$conn->prepare("
SELECT COUNT(*) as total
FROM results r
JOIN teacher_assignments ta
ON ta.subject_id=r.subject_id
WHERE ta.teacher_id=:teacher
");

$stmt->execute([
':teacher'=>$teacher['id']
]);

$resultsSubmitted=$stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;


/* ---------------- ASSIGNMENTS LIST ---------------- */

$stmt=$conn->prepare("
SELECT levels.name as level_name,
subjects.name as subject_name
FROM teacher_assignments ta
JOIN subjects ON ta.subject_id=subjects.id
JOIN levels ON ta.level_id=levels.id
WHERE ta.teacher_id=:teacher
AND ta.academic_year_id=:year
ORDER BY levels.name,subjects.name
");

$stmt->execute([
':teacher'=>$teacher['id'],
':year'=>$year['id']
]);

$assignments=$stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

<title>Teacher Dashboard</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

.teacher-card{
background:white;
padding:20px;
border-radius:12px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
margin-bottom:25px;
}

.table-card{
background:white;
padding:20px;
border-radius:12px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

table{
width:100%;
border-collapse:collapse;
}

th{
background:#1e3a8a;
color:white;
padding:12px;
text-align:left;
}

td{
padding:10px;
border-bottom:1px solid #e5e7eb;
}

.notice-box,
.warning-box{
background:white;
padding:16px 18px;
border-radius:12px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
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

<h2>Welcome, <?php echo htmlspecialchars($teacher['full_name']); ?></h2>

</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Use this dashboard to confirm your current assignments, then move to results or attendance for the active academic year.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Your work is tied to the active academic year. If assignments or class totals look wrong, stop and confirm the active school setup before entering records.</div>
</div>


<!-- TEACHER INFO -->

<div class="teacher-card">

<h3>Teacher Overview</h3>

<p><strong>Name:</strong> <?php echo htmlspecialchars($teacher['full_name']); ?></p>

</div>



<!-- STATISTICS CARDS -->

<div class="cards">

<div class="card blue">
<h3>Total Students</h3>
<p><?php echo $totalStudents; ?></p>
</div>

<div class="card green">
<h3>Subjects Teaching</h3>
<p><?php echo $subjectsTeaching; ?></p>
</div>

<div class="card orange">
<h3>Attendance Taken</h3>
<p><?php echo $attendanceTaken; ?></p>
</div>

<div class="card red">
<h3>Results Submitted</h3>
<p><?php echo $resultsSubmitted; ?></p>
</div>

</div>



<!-- ASSIGNMENTS -->

<div class="table-card" style="margin-top:25px;">

<h3>Your Assigned Subjects</h3>

<table>

<thead>

<tr>

<th>Level</th>
<th>Subject</th>

</tr>

</thead>

<tbody>

<?php if(!empty($assignments)): ?>

<?php foreach($assignments as $assign): ?>

<tr>

<td><?php echo htmlspecialchars($assign['level_name']); ?></td>
<td><?php echo htmlspecialchars($assign['subject_name']); ?></td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="2">No assignments found.</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>


<script>

const mobileBtn=document.getElementById("mobileMenuBtn");
const sidebar=document.querySelector(".sidebar");

if(mobileBtn){
mobileBtn.addEventListener("click",function(){
sidebar.classList.toggle("active");
});
}

</script>

</body>
</html>

<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='admin'){
header("Location: ../auth/login.php");
exit();
}

$db=new Database();
$conn=$db->connect();

/* ACTIVE YEAR */

$year=$conn->query("
SELECT * FROM academic_years 
WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

/* DASHBOARD STATS */

$totalTeachers=$conn->query("
SELECT COUNT(*) FROM teachers WHERE status='active'
")->fetchColumn();

$totalAssignments=$conn->query("
SELECT COUNT(*) FROM teacher_assignments
WHERE academic_year_id=".$year['id']
)->fetchColumn();

/* TEACHER WORKLOAD */

$workload=$conn->query("
SELECT users.full_name,
COUNT(teacher_assignments.id) as total_classes
FROM teacher_assignments
JOIN teachers ON teacher_assignments.teacher_id=teachers.id
JOIN users ON teachers.user_id=users.id
WHERE teacher_assignments.academic_year_id=".$year['id']."
GROUP BY teachers.id
ORDER BY total_classes DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* LEVELS */

$levels=$conn->query("SELECT * FROM levels")->fetchAll(PDO::FETCH_ASSOC);

/* TEACHERS */

$teachers=$conn->query("
SELECT teachers.id,users.full_name
FROM teachers
JOIN users ON teachers.user_id=users.id
WHERE teachers.status='active'
ORDER BY users.full_name
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
<title>Teacher Scheduler</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

.workload-board{
    display:flex;
    flex-direction:column;
    gap:12px;
}

.workload-row{
    display:grid;
    grid-template-columns:minmax(220px, 1.4fr) minmax(110px, 0.6fr) minmax(170px, 0.8fr);
    gap:16px;
    align-items:center;
    padding:14px 18px;
    border-bottom:1px solid #e5e7eb;
}

.workload-row:last-child{
    border-bottom:none;
}

.workload-row.header{
    color:#0f3d91;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:0.4px;
    padding-top:8px;
}

.workload-name{
    font-size:14px;
}

.workload-count{
    font-size:14px;
    text-align:center;
}

.workload-status{
    display:flex;
    justify-content:center;
}

/* MOBILE RESPONSIVE ENHANCEMENTS */

@media (max-width: 768px) {
    .cards {
        flex-direction: column;
        gap: 15px;
    }

    .card {
        width: 100%;
        padding: 20px;
    }

    .table-card {
        padding: 18px;
        margin-top: 20px;
    }

    .table-card h3 {
        font-size: 18px;
        margin-bottom: 15px;
    }

    table {
        font-size: 13px;
    }

    table th,
    table td {
        padding: 10px;
    }

    .status {
        padding: 4px 10px;
        font-size: 11px;
    }

    .workload-row{
        grid-template-columns:minmax(180px, 1fr) 90px 130px;
        gap:12px;
        padding:12px 14px;
    }
}

@media (max-width: 480px) {
    .cards {
        gap: 12px;
    }

    .card {
        padding: 18px 15px;
    }

    .card h3 {
        font-size: 14px;
        margin-bottom: 10px;
    }

    .card p {
        font-size: 22px;
    }

    .table-card {
        padding: 15px;
        overflow-x: auto;
        margin-top: 18px;
    }

    .table-card h3 {
        font-size: 16px;
        margin-bottom: 12px;
    }

    .status {
        padding: 3px 8px;
        font-size: 10px;
    }

    .workload-board{
        min-width:520px;
    }

    .workload-row{
        grid-template-columns:200px 90px 130px;
        padding:10px 8px;
        gap:10px;
    }

    .workload-row.header{
        font-size:11px;
    }
}

@media (max-width: 360px) {
    .card {
        padding: 15px 12px;
    }

    .card h3 {
        font-size: 13px;
    }

    .card p {
        font-size: 20px;
    }

    .table-card {
        padding: 12px;
    }

    .table-card h3 {
        font-size: 15px;
    }

    .status {
        padding: 2px 6px;
        font-size: 9px;
    }

    .workload-board{
        min-width:460px;
    }

    .workload-row{
        grid-template-columns:180px 80px 120px;
    }
}

</style>

</head>

<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Teacher Scheduler</h2>

</div>

<!-- DASHBOARD CARDS -->

<div class="cards">

<div class="card">

<h3>Total Teachers</h3>

<p><?php echo $totalTeachers; ?></p>

</div>

<div class="card">

<h3>Total Assignments</h3>

<p><?php echo $totalAssignments; ?></p>

</div>

<div class="card">

<h3>Academic Year</h3>

<p><?php echo $year['year_name']; ?></p>

</div>

</div>

<!-- WORKLOAD -->

<div class="table-card" style="margin-top:30px;">

<h3>Teacher Workload</h3>

<div style="overflow-x:auto;">
<div class="workload-board">

<div class="workload-row header">
<div>Teacher</div>
<div class="workload-count">Total Classes</div>
<div class="workload-status">Workload Status</div>
</div>

<?php foreach($workload as $w): ?>

<div class="workload-row">

<div class="workload-name"><?php echo htmlspecialchars($w['full_name']); ?></div>

<div class="workload-count"><?php echo (int)$w['total_classes']; ?></div>

<div class="workload-status">

<?php

if($w['total_classes'] <=3){
echo "<span class='status active'>Light</span>";
}

elseif($w['total_classes'] <=6){
echo "<span class='status graduated'>Medium</span>";
}

else{
echo "<span class='status inactive'>Heavy</span>";
}

?>

</div>

</div>

<?php endforeach; ?>

</div>
</div>

</div>

</div>

<script>
const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");
const mobileOverlay = document.getElementById("mobileOverlay");

function toggleMobileSidebar() {
    if (!sidebar) return;
    sidebar.classList.toggle("active");
    if (mobileOverlay) mobileOverlay.classList.toggle("active");
}

if (mobileBtn) {
    mobileBtn.addEventListener("click", toggleMobileSidebar);
}

if (mobileOverlay) {
    mobileOverlay.addEventListener("click", function() {
        if (!sidebar) return;
        sidebar.classList.remove("active");
        mobileOverlay.classList.remove("active");
    });
}
</script>

</body>
</html>

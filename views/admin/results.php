<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ACTIVE YEAR */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

/* ACTIVE TERM */
$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

/* FETCH EXAMS */

$stmt = $conn->prepare("
SELECT * FROM exams
WHERE academic_year_id=:year_id
AND term_id=:term_id
");

$stmt->execute([
':year_id'=>$year['id'],
':term_id'=>$term['id']
]);

$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* FETCH CLASSES */

$classes = $conn->query("
SELECT id,name FROM classes
ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);


$results = [];
$classAverage = 0;


if(isset($_GET['exam_id']) && isset($_GET['class_id'])){

$exam_id  = $_GET['exam_id'];
$class_id = $_GET['class_id'];

/* CLASS RESULTS */

$stmt = $conn->prepare("
SELECT 
users.full_name,
SUM(results.final_score) AS total_score,
ROUND(AVG(COALESCE(results.gpa,0)),2) AS gpa,
RANK() OVER (ORDER BY SUM(results.final_score) DESC) AS position
FROM results
JOIN students ON results.student_id = students.id
JOIN users ON students.user_id = users.id
WHERE results.exam_id = :exam_id
AND students.class_id = :class_id
GROUP BY students.id
ORDER BY total_score DESC
");

$stmt->execute([
':exam_id'=>$exam_id,
':class_id'=>$class_id
]);

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* CLASS AVERAGE */

$stmt = $conn->prepare("
SELECT AVG(total_score) as avg_score
FROM (
SELECT SUM(final_score) as total_score
FROM results
JOIN students ON results.student_id = students.id
WHERE results.exam_id=:exam_id
AND students.class_id=:class_id
GROUP BY students.id
) as class_totals
");

$stmt->execute([
':exam_id'=>$exam_id,
':class_id'=>$class_id
]);

$avg = $stmt->fetch(PDO::FETCH_ASSOC);

$classAverage = round($avg['avg_score'] ?? 0,2);

}

$topStudents = array_slice($results,0,3);

?>

<!DOCTYPE html>
<html>
<head>

<title>Admin Results</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

/* TOP STUDENTS */

.top-students{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
gap:20px;
margin-top:25px;
}

.top-card{
background:linear-gradient(135deg,#1d4ed8,#2563eb);
color:white;
padding:20px;
border-radius:14px;
text-align:center;
box-shadow:0 6px 15px rgba(0,0,0,0.1);
}

.first{
background:linear-gradient(135deg,#d4af37,#f5d76e);
color:#111;
}

/* RESULTS TABLE */

.table-card{
margin-top:25px;
background:white;
padding:20px;
border-radius:12px;
box-shadow:0 6px 15px rgba(0,0,0,0.08);
}

table{
width:100%;
border-collapse:collapse;
}

th{
background:#1d4ed8;
color:white;
padding:12px;
text-align:left;
}

td{
padding:12px;
border-bottom:1px solid #eee;
}

.rank-badge{
font-weight:700;
padding:5px 10px;
border-radius:8px;
background:#e5e7eb;
}

.rank-1{background:#ffe08a;}
.rank-2{background:#e5e7eb;}
.rank-3{background:#ffd8a8;}

.top-student{
background:#fff8d6;
font-weight:600;
}

</style>

</head>

<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Results Management</h2>

</div>


<!-- FILTER FORM -->

<div class="form-container">

<form method="GET" class="form-grid">

<div class="form-group">

<label>Select Exam</label>

<select name="exam_id" required>

<option value="">Choose Exam</option>

<?php foreach($exams as $exam): ?>

<option value="<?php echo $exam['id']; ?>">

<?php echo $exam['name']; ?> (<?php echo ucfirst($exam['status']); ?>)

</option>

<?php endforeach; ?>

</select>

</div>


<div class="form-group">

<label>Select Class</label>

<select name="class_id" required>

<option value="">Choose Class</option>

<?php foreach($classes as $class): ?>

<option value="<?php echo $class['id']; ?>">

<?php echo $class['name']; ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="form-group">

<button type="submit" class="submit-btn">

&#128194; Load Results

</button>

</div>

</form>

</div>


<?php if($results): ?>

<!-- SUMMARY -->

<div class="cards" style="margin-top:20px">

<div class="card">
<h3>Total Students</h3>
<p><?php echo count($results); ?></p>
</div>

<div class="card">
<h3>Class Average</h3>
<p><?php echo $classAverage ?: "N/A"; ?></p>
</div>

</div>


<!-- TOP STUDENTS -->

<div class="top-students">

<?php if(isset($topStudents[0])): ?>

<div class="top-card first">

<h4><i class="fas fa-medal" style="color:#d4af37;"></i> 1st Place</h4>

<p><?php echo $topStudents[0]['full_name']; ?></p>

<span><?php echo $topStudents[0]['total_score']; ?></span>

</div>

<?php endif; ?>


<?php if(isset($topStudents[1])): ?>

<div class="top-card">

<h4><i class="fas fa-medal" style="color:#c0c0c0;"></i> 2nd Place</h4>

<p><?php echo $topStudents[1]['full_name']; ?></p>

<span><?php echo $topStudents[1]['total_score']; ?></span>

</div>

<?php endif; ?>


<?php if(isset($topStudents[2])): ?>

<div class="top-card">

<h4><i class="fas fa-medal" style="color:#cd7f32;"></i> 3rd Place</h4>

<p><?php echo $topStudents[2]['full_name']; ?></p>

<span><?php echo $topStudents[2]['total_score']; ?></span>

</div>

<?php endif; ?>

</div>


<!-- RESULTS TABLE -->

<div class="table-card">

<table>

<thead>

<tr>

<th>Position</th>
<th>Student</th>
<th>Total Score</th>
<th>GPA</th>

</tr>

</thead>

<tbody>

<?php foreach($results as $index=>$row): ?>

<tr class="<?php echo $index==0 ? 'top-student' : ''; ?>">

<td>

<span class="rank-badge rank-<?php echo $row['position']; ?>">

<?php echo $row['position']; ?>

</span>

</td>

<td><?php echo $row['full_name']; ?></td>

<td><?php echo number_format($row['total_score'],2); ?></td>

<td>

<?php

echo $row['gpa'] !== null

? number_format($row['gpa'],2)

: "N/A";

?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

<?php endif; ?>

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

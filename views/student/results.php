<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ------------------ GET STUDENT ------------------ */

$stmt = $conn->prepare("
SELECT id, class_id
FROM students
WHERE user_id = :user_id
");

$stmt->execute([
':user_id'=>$_SESSION['user_id']
]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student){
die("Student profile not found.");
}

$student_id = $student['id'];
$class_id   = $student['class_id'];


/* ------------------ GET PUBLISHED EXAMS ------------------ */

$exams = $conn->query("
SELECT id,name
FROM exams
WHERE status='published'
ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);


$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : null;

$totalScore = 0;
$position   = null;
$gpaAverage = 0;
$results    = [];


/* ------------------ LOAD RESULTS ------------------ */

if($selected_exam){

 $stmt = $conn->prepare("
 SELECT subjects.name AS subject_name,
 COALESCE(results.final_score, results.score) AS score,
 results.grade,
 results.gpa,
 results.total_score,
 results.position
 FROM results
JOIN subjects ON results.subject_id = subjects.id
WHERE results.student_id = :student
AND results.exam_id = :exam
ORDER BY subjects.name ASC
");

$stmt->execute([
':student'=>$student_id,
':exam'=>$selected_exam
]);

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);


if($results){

$totalScore = $results[0]['total_score'] ?? 0;
$position   = $results[0]['position'] ?? "-";


$stmt = $conn->prepare("
SELECT AVG(gpa) as avg_gpa
FROM results
WHERE student_id=:student
AND exam_id=:exam
");

$stmt->execute([
':student'=>$student_id,
':exam'=>$selected_exam
]);

$avg = $stmt->fetch(PDO::FETCH_ASSOC);

$gpaAverage = round($avg['avg_gpa'] ?? 0,2);

}

}

?>

<!DOCTYPE html>
<html>
<head>

<title>My Results</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>

<?php include '../../include/student_sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>My Results</h2>

</div>



<!-- SELECT EXAM -->

<div class="form-container">

<form method="GET" class="form-grid">

<div class="form-group">

<label>Select Exam</label>

<select name="exam_id" onchange="this.form.submit()" required>

<option value="">Choose Exam</option>

<?php foreach($exams as $exam): ?>

<option value="<?php echo $exam['id']; ?>"
<?php if($selected_exam == $exam['id']) echo "selected"; ?>>

<?php echo htmlspecialchars($exam['name']); ?>

</option>

<?php endforeach; ?>

</select>

</div>

</form>

</div>



<?php if($selected_exam && $results): ?>



<!-- RESULT CARDS -->

<div class="cards" style="margin-top:20px;">

<div class="card blue">

<h3>Total Score</h3>
<p><?php echo $totalScore; ?></p>

</div>

<div class="card green">

<h3>GPA Average</h3>
<p><?php echo $gpaAverage; ?></p>

</div>

<div class="card orange">

<h3>Position</h3>
<p><?php echo $position; ?></p>

</div>

</div>



<!-- RESULT TABLE -->

<div class="table-card" style="margin-top:20px;">

<table>

<thead>

<tr>

<th>Subject</th>
<th>Score</th>
<th>Grade</th>
<th>GPA</th>

</tr>

</thead>

<tbody>

<?php foreach($results as $row): ?>

<tr>

<td><?php echo htmlspecialchars($row['subject_name']); ?></td>
<td><?php echo $row['score']; ?></td>
<td><?php echo $row['grade']; ?></td>
<td><?php echo $row['gpa']; ?></td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>



<?php elseif($selected_exam): ?>

<div class="toast" style="background:#ef4444;color:white;">
No results available for this exam.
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

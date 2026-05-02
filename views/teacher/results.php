<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* GET TEACHER */
$stmt = $conn->prepare("SELECT id FROM teachers WHERE user_id = :user_id");
$stmt->execute([':user_id'=>$_SESSION['user_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$teacher){
    die("Teacher profile not found.");
}

/* ACTIVE YEAR & TERM */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("No active academic year or term.");
}

/* CLASS-BASED ASSIGNMENTS */
$stmt = $conn->prepare("
    SELECT ta.class_id,
           ta.subject_id,
           classes.name as class_name,
           subjects.name as subject_name
    FROM teacher_assignments ta
    JOIN classes ON ta.class_id = classes.id
    JOIN subjects ON ta.subject_id = subjects.id
    WHERE ta.teacher_id = :teacher
    AND ta.academic_year_id = :year
");
$stmt->execute([
    ':teacher'=>$teacher['id'],
    ':year'=>$year['id']
]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* EXAMS */
$stmt = $conn->prepare("
    SELECT * FROM exams
    WHERE academic_year_id = :year
    AND term_id = :term
");
$stmt->execute([
    ':year'=>$year['id'],
    ':term'=>$term['id']
]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Enter Results</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.notice-box,
.warning-box{
    padding:16px 18px;
    border-radius:10px;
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
<h2>Enter Results</h2>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Select a draft exam entry below to open result entry for the assigned class and subject.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Published exams are locked. Double-check the class, subject, and exam before opening a result entry screen.</div>
</div>

<?php if(empty($assignments)): ?>
<div class="toast" style="background:#ef4444;color:white;">
No class assignments found.
</div>
<?php endif; ?>

<table class="results-table">
<thead>
<tr>
<th>Class</th>
<th>Subject</th>
<th>Exam</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php foreach($assignments as $assign): ?>
<?php foreach($exams as $exam): ?>
<tr>

<td><?php echo $assign['class_name']; ?></td>
<td><?php echo $assign['subject_name']; ?></td>
<td>
<?php echo $exam['name']; ?>
<?php if($exam['status']=='published'): ?>
<span style="color:green;">(Published)</span>
<?php endif; ?>
</td>

<td>
<?php if($exam['status']=='draft'): ?>
<a href="enter_results.php?class_id=<?php echo $assign['class_id']; ?>&subject_id=<?php echo $assign['subject_id']; ?>&exam_id=<?php echo $exam['id']; ?>" class="edit-btn">
Enter
</a>
<?php else: ?>
Locked
<?php endif; ?>
</td>

</tr>
<?php endforeach; ?>
<?php endforeach; ?>

</tbody>
</table>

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
</main>

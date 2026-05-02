<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='admin'){
header("Location: ../auth/login.php");
exit();
}

$db=new Database();
$conn=$db->connect();

$success="";
$error="";

/* ACTIVE YEAR */

$year=$conn->query("
SELECT * FROM academic_years 
WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

if(!$year){
$error="Activate an Academic Year first.";
}

/* DELETE */

if(isset($_GET['delete']) && $year){

$stmt=$conn->prepare("
DELETE FROM teacher_assignments
WHERE id=:id
AND academic_year_id=:year
");

$stmt->execute([
':id'=>$_GET['delete'],
':year'=>$year['id']
]);

header("Location: assign_teacher.php");
exit();

}

/* TEACHERS */

$teachers=$conn->query("
SELECT teachers.id,users.full_name
FROM teachers
JOIN users ON teachers.user_id=users.id
WHERE teachers.status='active'
ORDER BY users.full_name
")->fetchAll(PDO::FETCH_ASSOC);

/* SUBJECTS */

$subjects=$conn->query("
SELECT subjects.id,
subjects.name,
subjects.level_id,
levels.name as level_name
FROM subjects
JOIN levels ON subjects.level_id=levels.id
WHERE subjects.status='active'
ORDER BY levels.id,subjects.name
")->fetchAll(PDO::FETCH_ASSOC);

/* CLASSES */

$classes=$conn->query("
SELECT classes.id,
classes.name,
classes.level_id,
levels.name as level_name
FROM classes
JOIN levels ON classes.level_id=levels.id
ORDER BY levels.id,classes.name
")->fetchAll(PDO::FETCH_ASSOC);

/* ASSIGN */

if(isset($_POST['assign']) && $year){

$teacher=$_POST['teacher_id'] ?? null;
$subject=$_POST['subject_id'] ?? null;
$class=$_POST['class_id'] ?? null;

if(!$teacher || !$subject || !$class){

$error="Select teacher, subject and class.";

}else{

$stmt=$conn->prepare("
SELECT level_id FROM classes
WHERE id=:id
");

$stmt->execute([':id'=>$class]);
$classData=$stmt->fetch(PDO::FETCH_ASSOC);

/* prevent duplicates */

$check=$conn->prepare("
SELECT id FROM teacher_assignments
WHERE teacher_id=:teacher
AND subject_id=:subject
AND class_id=:class
AND academic_year_id=:year
");

$check->execute([
':teacher'=>$teacher,
':subject'=>$subject,
':class'=>$class,
':year'=>$year['id']
]);

if($check->rowCount()==0){

$insert=$conn->prepare("
INSERT INTO teacher_assignments
(teacher_id,level_id,class_id,subject_id,academic_year_id)
VALUES(:teacher,:level,:class,:subject,:year)
");

$insert->execute([
':teacher'=>$teacher,
':level'=>$classData['level_id'],
':class'=>$class,
':subject'=>$subject,
':year'=>$year['id']
]);

$success="Teacher assigned successfully!";

}else{

$error="This assignment already exists.";

}

}

}

/* ASSIGNMENTS */

$assignments=$conn->query("
SELECT ta.id,
users.full_name,
levels.name as level_name,
classes.name as class_name,
subjects.name as subject_name,
academic_years.year_name
FROM teacher_assignments ta
JOIN teachers ON ta.teacher_id=teachers.id
JOIN users ON teachers.user_id=users.id
JOIN subjects ON ta.subject_id=subjects.id
JOIN classes ON ta.class_id=classes.id
JOIN levels ON ta.level_id=levels.id
JOIN academic_years ON ta.academic_year_id=academic_years.id
ORDER BY ta.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalAssignments=count($assignments);

?>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Teacher Assignment</h2>

</div>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;"><?php echo $error; ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="toast success-toast"><?php echo $success; ?></div>
<?php endif; ?>

<!-- STATISTICS -->

<div class="cards">

<div class="card">
<h3>Total Assignments</h3>
<p><?php echo $totalAssignments; ?></p>
</div>

<div class="card">
<h3>Academic Year</h3>
<p><?php echo $year['year_name']; ?></p>
</div>

</div>


<!-- ASSIGN FORM -->

<div class="form-card" style="margin-top:25px;">

<h3 style="margin-bottom:15px;">Assign Teacher</h3>

<form method="POST" class="form-grid">

<div class="form-group">

<label>Teacher</label>

<select name="teacher_id" required>

<option value="">Select Teacher</option>

<?php foreach($teachers as $teacher): ?>

<option value="<?php echo $teacher['id']; ?>">

<?php echo $teacher['full_name']; ?>

</option>

<?php endforeach; ?>

</select>

</div>


<div class="form-group">

<label>Subject</label>

<select name="subject_id" id="subjectSelect" required>

<option value="">Select Subject</option>

<?php foreach($subjects as $subject): ?>

<option value="<?php echo $subject['id']; ?>"
data-level="<?php echo $subject['level_id']; ?>">

<?php echo $subject['level_name']." - ".$subject['name']; ?>

</option>

<?php endforeach; ?>

</select>

</div>


<div class="form-group">

<label>Class</label>

<select name="class_id" id="classSelect" required>

<option value="">Select Class</option>

<?php foreach($classes as $class): ?>

<option value="<?php echo $class['id']; ?>"
data-level="<?php echo $class['level_id']; ?>">

<?php echo $class['name']." ( ".$class['level_name']." )"; ?>

</option>

<?php endforeach; ?>

</select>

</div>


<div class="form-group">

<button type="submit" name="assign" class="submit-btn">

&#10003; Assign Teacher

</button>

</div>

</form>

</div>


<!-- SEARCH -->

<div style="margin-top:25px;">

<input type="text" id="searchInput" placeholder="Search assignments..."
style="width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;">

</div>


<!-- ASSIGNMENT TABLE -->

<div class="table-card" style="margin-top:20px;">

<h3>Current Assignments</h3>

<table id="assignmentTable">

<thead>

<tr>

<th>Teacher</th>
<th>Level</th>
<th>Class</th>
<th>Subject</th>
<th>Academic Year</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php foreach($assignments as $assign): ?>

<tr>

<td><?php echo $assign['full_name']; ?></td>

<td><?php echo $assign['level_name']; ?></td>

<td><?php echo $assign['class_name']; ?></td>

<td><?php echo $assign['subject_name']; ?></td>

<td><?php echo $assign['year_name']; ?></td>

<td>

<a href="assign_teacher.php?delete=<?php echo $assign['id']; ?>"
onclick="return confirm('Remove this assignment?')"
class="delete-btn">

Remove

</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>


<script>

/* SMART FILTER */

const subjectSelect=document.getElementById("subjectSelect");
const classSelect=document.getElementById("classSelect");

subjectSelect.addEventListener("change",function(){

const level=this.options[this.selectedIndex].dataset.level;

for(let option of classSelect.options){

if(!option.dataset.level) continue;

option.style.display=(option.dataset.level===level)?"block":"none";

}

classSelect.value="";

});

/* SEARCH */

document.getElementById("searchInput").addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll("#assignmentTable tbody tr");

rows.forEach(row=>{
row.style.display=row.innerText.toLowerCase().includes(value)?"":"none";
});

});

/* MOBILE MENU */

const mobileBtn=document.getElementById("mobileMenuBtn");
const sidebar=document.querySelector(".sidebar");

if(mobileBtn){
mobileBtn.addEventListener("click",()=>{
sidebar.classList.toggle("active");
});
}

</script>

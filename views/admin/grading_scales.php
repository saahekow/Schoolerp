<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
header("Location: ../auth/login.php");
exit();
}

$db = new Database();
$conn = $db->connect();

$success="";
$error="";

/* FETCH LEVELS */

$levels = $conn->query("
SELECT id,name FROM levels
ORDER BY id
")->fetchAll(PDO::FETCH_ASSOC);


/* ================= PREVENT SCORE OVERLAP ================= */

function hasOverlap($conn,$level,$min,$max){

$stmt = $conn->prepare("
SELECT COUNT(*) 
FROM grading_scales
WHERE level_id = :level
AND (
(:min BETWEEN min_score AND max_score)
OR
(:max BETWEEN min_score AND max_score)
OR
(min_score BETWEEN :min AND :max)
)
");

$stmt->execute([
':level'=>$level,
':min'=>$min,
':max'=>$max
]);

return $stmt->fetchColumn() > 0;

}


/* ================= ADD GRADE ================= */

if(isset($_POST['add_grade'])){

$level=$_POST['level_id'];
$min=$_POST['min_score'];
$max=$_POST['max_score'];

if(hasOverlap($conn,$level,$min,$max)){

$error="Score range overlaps with an existing grade.";

}else{

$stmt=$conn->prepare("
INSERT INTO grading_scales
(level_id,grade_letter,min_score,max_score,remark,gpa,status)
VALUES (:level,:grade,:min,:max,:remark,:gpa,'active')
");

$stmt->execute([
':level'=>$level,
':grade'=>$_POST['grade_letter'],
':min'=>$min,
':max'=>$max,
':remark'=>$_POST['remark'],
':gpa'=>$_POST['gpa']
]);

$success="Grade scale added successfully.";

}

}


/* ================= AUTO GENERATE SYSTEM ================= */

if(isset($_POST['generate_system'])){

$level=$_POST['level_id'];

$grades=[

['A',80,100,'Excellent',4],
['B',70,79,'Very Good',3],
['C',60,69,'Good',2],
['D',50,59,'Pass',1],
['F',0,49,'Fail',0]

];

foreach($grades as $g){

$stmt=$conn->prepare("
INSERT INTO grading_scales
(level_id,grade_letter,min_score,max_score,remark,gpa,status)
VALUES (:level,:grade,:min,:max,:remark,:gpa,'active')
");

$stmt->execute([
':level'=>$level,
':grade'=>$g[0],
':min'=>$g[1],
':max'=>$g[2],
':remark'=>$g[3],
':gpa'=>$g[4]
]);

}

$success="Standard grading system generated.";

}


/* ================= UPDATE GRADE ================= */

if(isset($_POST['update_grade'])){

$stmt=$conn->prepare("
UPDATE grading_scales
SET grade_letter=:grade,
min_score=:min,
max_score=:max,
remark=:remark,
gpa=:gpa
WHERE id=:id
");

$stmt->execute([
':grade'=>$_POST['grade_letter'],
':min'=>$_POST['min_score'],
':max'=>$_POST['max_score'],
':remark'=>$_POST['remark'],
':gpa'=>$_POST['gpa'],
':id'=>$_POST['id']
]);

$success="Grade updated successfully.";

}


/* ================= DELETE ================= */

if(isset($_GET['delete'])){

$stmt=$conn->prepare("
DELETE FROM grading_scales
WHERE id=:id
");

$stmt->execute([':id'=>$_GET['delete']]);

$success="Grade deleted successfully.";

}


/* ================= FETCH GRADES ================= */

$grades=$conn->query("
SELECT gs.*,levels.name as level_name
FROM grading_scales gs
JOIN levels ON gs.level_id=levels.id
ORDER BY levels.id,gs.max_score DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

<title>Grading Scales</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

/* MODAL */

.modal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.5);
z-index:999;
}

.modal-content{
background:white;
padding:25px;
width:420px;
margin:10% auto;
border-radius:10px;
box-shadow:0 8px 20px rgba(0,0,0,0.2);
}

.modal-content input{
width:100%;
margin-bottom:10px;
padding:8px;
border:1px solid #ddd;
border-radius:6px;
}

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

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Grading Scale Management</h2>

</div>


<?php if($success): ?>

<div class="toast success-toast">
<?php echo $success; ?>
</div>

<?php endif; ?>

<?php if($error): ?>

<div class="toast" style="background:#ef4444;color:white;">
<?php echo $error; ?>
</div>

<?php endif; ?>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Configure grading scales carefully for each level because result grading, remarks, and pass or fail interpretation depend on these ranges.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Generating or deleting grade ranges can affect how scores are interpreted for a level. Review existing ranges before applying large changes.</div>
</div>


<!-- ADD FORM -->

<div class="form-container">

<h3>Add Grade</h3>

<form method="POST" class="form-grid" id="addGradeForm">

<div class="form-group">

<label>Level</label>

<select name="level_id" required>

<?php foreach($levels as $level): ?>

<option value="<?php echo $level['id']; ?>">
<?php echo $level['name']; ?>
</option>

<?php endforeach; ?>

</select>

</div>

<div class="form-group">
<label>Grade Letter</label>
<input type="text" name="grade_letter" required>
</div>

<div class="form-group">
<label>Min Score</label>
<input type="number" name="min_score" required>
</div>

<div class="form-group">
<label>Max Score</label>
<input type="number" name="max_score" required>
</div>

<div class="form-group">
<label>Remark</label>
<input type="text" name="remark">
</div>

<div class="form-group">
<label>GPA</label>
<input type="number" step="0.01" name="gpa">
</div>

<div class="form-group">

<button type="submit" name="add_grade" class="submit-btn">
&#10003; Add Grade
</button>

</div>

</form>


<!-- AUTO GENERATE -->

<form method="POST" style="margin-top:20px;" id="generateGradeForm">

<label>Generate Standard System</label>

<select name="level_id">

<?php foreach($levels as $level): ?>

<option value="<?php echo $level['id']; ?>">
<?php echo $level['name']; ?>
</option>

<?php endforeach; ?>

</select>

<button type="submit" name="generate_system" class="submit-btn">
&#9881; Generate Grades
</button>

</form>

</div>



<!-- GRADES TABLE -->

<div class="table-card">

<h3>Existing Grading Scales</h3>

<table>

<thead>

<tr>

<th>Level</th>
<th>Grade</th>
<th>Score Range</th>
<th>Remark</th>
<th>GPA</th>
<th>Actions</th>

</tr>

</thead>

<tbody>

<?php foreach($grades as $grade): ?>

<tr>

<td><?php echo $grade['level_name']; ?></td>

<td><strong><?php echo $grade['grade_letter']; ?></strong></td>

<td><?php echo $grade['min_score']; ?> - <?php echo $grade['max_score']; ?></td>

<td><?php echo $grade['remark']; ?></td>

<td><?php echo number_format($grade['gpa'],2); ?></td>

<td>

<button class="edit-btn"
onclick="editGrade(
'<?php echo $grade['id']; ?>',
'<?php echo $grade['grade_letter']; ?>',
'<?php echo $grade['min_score']; ?>',
'<?php echo $grade['max_score']; ?>',
'<?php echo $grade['remark']; ?>',
'<?php echo $grade['gpa']; ?>'
)">
Edit
</button>

<a href="?delete=<?php echo $grade['id']; ?>"
class="delete-btn"
onclick="return confirm('Delete this grade?')">

Delete

</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>



<!-- EDIT MODAL -->

<div id="editModal" class="modal">

<div class="modal-content">

<h3>Edit Grade</h3>

<form method="POST" id="editGradeForm">

<input type="hidden" name="id" id="edit_id">

<label>Grade</label>
<input type="text" name="grade_letter" id="edit_grade">

<label>Min Score</label>
<input type="number" name="min_score" id="edit_min">

<label>Max Score</label>
<input type="number" name="max_score" id="edit_max">

<label>Remark</label>
<input type="text" name="remark" id="edit_remark">

<label>GPA</label>
<input type="number" step="0.01" name="gpa" id="edit_gpa">

<br>

<button type="submit" name="update_grade" class="submit-btn">
&#128190; Update Grade
</button>

</form>

</div>

</div>


<script>

/* EDIT MODAL */

function editGrade(id,grade,min,max,remark,gpa){

document.getElementById("editModal").style.display="block";

document.getElementById("edit_id").value=id;
document.getElementById("edit_grade").value=grade;
document.getElementById("edit_min").value=min;
document.getElementById("edit_max").value=max;
document.getElementById("edit_remark").value=remark;
document.getElementById("edit_gpa").value=gpa;

}

/* CLOSE MODAL */

window.onclick=function(event){

let modal=document.getElementById("editModal");

if(event.target==modal){

modal.style.display="none";

}

}


/* MOBILE SIDEBAR */

const mobileBtn=document.getElementById("mobileMenuBtn");
const sidebar=document.querySelector(".sidebar");

if(mobileBtn){

mobileBtn.addEventListener("click",function(){

sidebar.classList.toggle("active");

});

}

const addGradeForm=document.getElementById("addGradeForm");
const generateGradeForm=document.getElementById("generateGradeForm");
const editGradeForm=document.getElementById("editGradeForm");

if(addGradeForm){
addGradeForm.addEventListener("submit",function(event){
if(!window.confirm("Add this grade range? Confirm the score boundaries do not conflict with your intended grading system.")){
event.preventDefault();
}
});
}

if(generateGradeForm){
generateGradeForm.addEventListener("submit",function(event){
if(!window.confirm("Generate the standard grading system for this level? Existing ranges are not removed automatically.")){
event.preventDefault();
}
});
}

if(editGradeForm){
editGradeForm.addEventListener("submit",function(event){
if(!window.confirm("Update this grade range now? This change can affect how future results are interpreted.")){
event.preventDefault();
}
});
}

</script>

</body>
</html>

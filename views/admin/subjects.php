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

/* FETCH LEVELS */

$levels=$conn->query("SELECT * FROM levels ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

/* ADD SUBJECT */

if(isset($_POST['add_subject'])){

$name=trim($_POST['name']);
$level_id=$_POST['level_id'];
$type=$_POST['type'] ?? 'core';
$desc=trim($_POST['description']);

/* prevent duplicate */

$stmt=$conn->prepare("
SELECT id FROM subjects
WHERE name=:name AND level_id=:level
");

$stmt->execute([
':name'=>$name,
':level'=>$level_id
]);

if($stmt->rowCount()>0){

$error="Subject already exists for this level.";

}else{

$stmt=$conn->prepare("SELECT * FROM levels WHERE id=:id");
$stmt->execute([':id'=>$level_id]);
$level=$stmt->fetch(PDO::FETCH_ASSOC);

$subjectShort=strtoupper(substr($name,0,3));

$stmt=$conn->prepare("
SELECT COUNT(*) as total FROM subjects
WHERE level_id=:level
");

$stmt->execute([':level'=>$level_id]);

$count=$stmt->fetch(PDO::FETCH_ASSOC)['total']+1;

$number=str_pad($count,2,'0',STR_PAD_LEFT);

$code=$level['code']."-".$subjectShort.$number;

$stmt=$conn->prepare("
INSERT INTO subjects(name,level_id,code,type,description)
VALUES(:name,:level,:code,:type,:description)
");

$stmt->execute([
':name'=>$name,
':level'=>$level_id,
':code'=>$code,
':type'=>$type,
':description'=>$desc
]);

$success="Subject added successfully.";

}

}

/* UPDATE SUBJECT */

if(isset($_POST['update_subject'])){

$stmt=$conn->prepare("
UPDATE subjects
SET name=:name,type=:type,description=:description
WHERE id=:id
");

$stmt->execute([
':name'=>$_POST['edit_name'],
':type'=>$_POST['edit_type'],
':description'=>$_POST['edit_desc'],
':id'=>$_POST['edit_id']
]);

$success="Subject updated successfully.";

}

/* FETCH SUBJECTS */

$subjects=$conn->query("
SELECT subjects.*,levels.name as level_name
FROM subjects
JOIN levels ON subjects.level_id=levels.id
ORDER BY levels.id,subjects.name
")->fetchAll(PDO::FETCH_ASSOC);

/* STATS */

$totalSubjects=count($subjects);

$coreCount=0;
$electiveCount=0;

foreach($subjects as $s){

if($s['type']=="core") $coreCount++;
if($s['type']=="elective") $electiveCount++;

}

?>

<!DOCTYPE html>
<html>
<head>

<title>Subjects Management</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

.search-box{
margin-bottom:20px;
}

.search-box input{
width:100%;
padding:10px;
border:1px solid #ddd;
border-radius:8px;
}

.section-title{
margin-top:30px;
font-size:20px;
font-weight:700;
}

.core-badge{
background:#10b981;
color:white;
padding:4px 10px;
border-radius:20px;
font-size:12px;
}

.elective-badge{
background:#f59e0b;
color:white;
padding:4px 10px;
border-radius:20px;
font-size:12px;
}

.editModal{
display:none;
position:fixed;
inset:0;
background:rgba(0,0,0,0.5);
align-items:center;
justify-content:center;
z-index:999;
}

.modal-box{
background:white;
padding:25px;
border-radius:10px;
width:420px;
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

<h2>Subjects Management</h2>

</div>

<?php if($success): ?>
<div class="toast success-toast"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;"><?php echo $error; ?></div>
<?php endif; ?>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Set up core and elective subjects carefully because they affect teacher assignments, report cards, and promotion checks.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Changing a subject type from core to elective or back can change promotion outcomes where core passes are required.</div>
</div>

<!-- STATS -->

<div class="cards">

<div class="card">
<h3>Total Subjects</h3>
<p><?php echo $totalSubjects; ?></p>
</div>

<div class="card">
<h3>Core Subjects</h3>
<p><?php echo $coreCount; ?></p>
</div>

<div class="card">
<h3>Electives</h3>
<p><?php echo $electiveCount; ?></p>
</div>

</div>


<!-- SEARCH -->

<div class="search-box">

<input type="text" id="searchInput" placeholder="Search subjects...">

</div>


<!-- ADD SUBJECT -->

<div class="form-card">

<form method="POST" class="form-grid" id="subjectForm">

<div class="form-group">
<label>Subject Name</label>
<input type="text" name="name" required>
</div>

<div class="form-group">
<label>Level</label>
<select name="level_id" required>

<option value="">Select Level</option>

<?php foreach($levels as $level): ?>

<option value="<?php echo $level['id']; ?>">

<?php echo $level['name']; ?>

</option>

<?php endforeach; ?>

</select>
</div>

<div class="form-group">

<label>Type</label>

<select name="type">

<option value="core">Core</option>

<option value="elective">Elective</option>

</select>

</div>

<div class="form-group full-width">
<label>Description</label>
<textarea name="description"></textarea>
</div>

<div class="form-group">

<button type="submit" name="add_subject" class="submit-btn">

&#10003; Add Subject

</button>

</div>

</form>

</div>


<!-- CORE SUBJECTS -->

<h3 class="section-title">Core Subjects</h3>

<div class="table-card">

<table id="subjectTable">

<thead>

<tr>

<th>Level</th>
<th>Subject</th>
<th>Code</th>
<th>Type</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php foreach($subjects as $s): ?>

<?php if($s['type']=="core"): ?>

<tr>

<td><?php echo $s['level_name']; ?></td>

<td><?php echo $s['name']; ?></td>

<td><?php echo $s['code']; ?></td>

<td><span class="core-badge">Core</span></td>

<td>

<button class="edit-btn editBtn"

data-id="<?php echo $s['id']; ?>"

data-name="<?php echo $s['name']; ?>"

data-type="<?php echo $s['type']; ?>"

data-desc="<?php echo $s['description']; ?>"

>Edit</button>

</td>

</tr>

<?php endif; ?>

<?php endforeach; ?>

</tbody>

</table>

</div>


<!-- ELECTIVE SUBJECTS -->

<h3 class="section-title">Elective Subjects</h3>

<div class="table-card">

<table>

<thead>

<tr>

<th>Level</th>
<th>Subject</th>
<th>Code</th>
<th>Type</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php foreach($subjects as $s): ?>

<?php if($s['type']=="elective"): ?>

<tr>

<td><?php echo $s['level_name']; ?></td>

<td><?php echo $s['name']; ?></td>

<td><?php echo $s['code']; ?></td>

<td><span class="elective-badge">Elective</span></td>

<td>

<button class="edit-btn editBtn"

data-id="<?php echo $s['id']; ?>"

data-name="<?php echo $s['name']; ?>"

data-type="<?php echo $s['type']; ?>"

data-desc="<?php echo $s['description']; ?>"

>Edit</button>

</td>

</tr>

<?php endif; ?>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>


<!-- EDIT MODAL -->

<div class="editModal" id="editModal">

<div class="modal-box">

<h3>Edit Subject</h3>

<form method="POST" id="editSubjectForm">

<input type="hidden" name="edit_id" id="edit_id">

<div class="form-group">
<label>Name</label>
<input type="text" name="edit_name" id="edit_name">
</div>

<div class="form-group">
<label>Type</label>
<select name="edit_type" id="edit_type">

<option value="core">Core</option>
<option value="elective">Elective</option>

</select>
</div>

<div class="form-group">
<label>Description</label>
<textarea name="edit_desc" id="edit_desc"></textarea>
</div>

<button type="submit" name="update_subject" class="submit-btn">
&#128190; Update
</button>

</form>

</div>

</div>


<script>

/* SIDEBAR */

const mobileBtn=document.getElementById("mobileMenuBtn");
const sidebar=document.querySelector(".sidebar");

if(mobileBtn){
mobileBtn.addEventListener("click",()=>{
sidebar.classList.toggle("active");
});
}

/* SEARCH */

document.getElementById("searchInput").addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll("#subjectTable tbody tr");

rows.forEach(row=>{

row.style.display=row.innerText.toLowerCase().includes(value)?"":"none";

});

});

/* EDIT MODAL */

const modal=document.getElementById("editModal");

document.querySelectorAll(".editBtn").forEach(btn=>{

btn.addEventListener("click",function(){

document.getElementById("edit_id").value=this.dataset.id;

document.getElementById("edit_name").value=this.dataset.name;

document.getElementById("edit_type").value=this.dataset.type;

document.getElementById("edit_desc").value=this.dataset.desc;

modal.style.display="flex";

});

});

window.onclick=function(e){

if(e.target==modal){

modal.style.display="none";

}

};

const subjectForm=document.getElementById("subjectForm");
const editSubjectForm=document.getElementById("editSubjectForm");

function confirmSubjectChange(event,message){
if(!window.confirm(message)){
event.preventDefault();
}
}

if(subjectForm){
subjectForm.addEventListener("submit",function(event){
confirmSubjectChange(event,"Save this subject now? Confirm the level and subject type are correct.");
});
}

if(editSubjectForm){
editSubjectForm.addEventListener("submit",function(event){
confirmSubjectChange(event,"Update this subject? This may affect reporting and promotion logic for the linked level.");
});
}

</script>

</body>
</html>

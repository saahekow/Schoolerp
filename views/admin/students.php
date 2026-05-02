<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* DELETE STUDENT */
if(isset($_GET['delete'])){

    $id = $_GET['delete'];

    $stmt = $conn->prepare("
        UPDATE students 
        SET deleted_at = NOW()
        WHERE id = :id
    ");

    $stmt->execute([':id'=>$id]);

    header("Location: students.php");
    exit();
}


/* FETCH STUDENTS */

$students = $conn->query("
SELECT 
students.id,
students.admission_number,
students.photo,
students.status,
users.full_name,
users.email,
classes.name as class_name

FROM students

LEFT JOIN users 
ON students.user_id = users.id

LEFT JOIN classes 
ON students.class_id = classes.id

WHERE students.deleted_at IS NULL

ORDER BY students.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalStudents = count($students);

?>

<!DOCTYPE html>
<html>
<head>

<title>Students Management</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Students Management</h2>

<a href="add_student.php" class="submit-btn">
<i class="fas fa-plus"></i> Add Student
</a>

</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Use this page to review, search, and manage student records before editing details, generating reports, or processing promotions.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Deleting a student here performs a soft delete and removes the record from the main list. Confirm the student should no longer appear in active administration before continuing.</div>
</div>


<div class="table-card">


<div style="display:flex;gap:10px;margin-bottom:10px;">

<input 
type="text" 
id="searchInput"
placeholder="Search student..."
style="padding:8px;border:1px solid #ddd;border-radius:6px;"
>

</div>

<p><strong>Total:</strong> <?php echo $totalStudents; ?></p>


<table id="studentTable">

<thead>

<tr>

<th>PHOTO</th>
<th>ADMISSION NO</th>
<th>NAME</th>
<th>EMAIL</th>
<th>CLASS</th>
<th>STATUS</th>
<th>ACTION</th>

</tr>

</thead>

<tbody>

<?php foreach($students as $student): ?>

<tr>

<td>

<?php if($student['photo']): ?>

<img src="../../assets/uploads/<?php echo $student['photo']; ?>"
style="width:45px;height:45px;border-radius:50%;">

<?php else: ?>

<div style="
width:45px;
height:45px;
background:#ddd;
border-radius:50%;
display:flex;
align-items:center;
justify-content:center;
font-weight:bold;
">

<?php echo strtoupper(substr($student['full_name'],0,1)); ?>

</div>

<?php endif; ?>

</td>

<td><?php echo $student['admission_number']; ?></td>

<td><?php echo $student['full_name']; ?></td>

<td><?php echo $student['email']; ?></td>

<td><?php echo $student['class_name']; ?></td>

<td>

<span class="status <?php echo $student['status']; ?>">
<?php echo ucfirst($student['status']); ?>
</span>

</td>

<td style="display:flex;gap:6px;">

<a href="view_student.php?id=<?php echo $student['id']; ?>" 
class="edit-btn">

<i class="fas fa-eye"></i>

</a>

<a href="edit_student.php?id=<?php echo $student['id']; ?>" 
class="submit-btn">

<i class="fas fa-pen"></i>

</a>

<a href="students.php?delete=<?php echo $student['id']; ?>"
class="delete-btn"
onclick="return confirm('Delete student?')">

<i class="fas fa-trash"></i>

</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>


<script>

/* SEARCH */

document.getElementById("searchInput").addEventListener("keyup",function(){

let value=this.value.toLowerCase();

let rows=document.querySelectorAll("#studentTable tbody tr");

rows.forEach(row=>{

row.style.display=row.innerText.toLowerCase().includes(value)?"":"none";

});

});


/* MOBILE MENU */

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
mobileBtn.addEventListener("click", function(){
sidebar.classList.toggle("active");
});
}

document.querySelectorAll(".delete-btn").forEach(link=>{
link.addEventListener("click",function(event){
if(!window.confirm("Soft delete this student record from the active list?")){
event.preventDefault();
}
});
});

</script>

</body>
</html>

<?php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/database.php";

$db = new Database();
$conn = $db->connect();

/* ================= ADD CLASS ================= */

if(isset($_POST['add_class'])){
    $name = trim($_POST['name']);
    $section = trim($_POST['section']);

    if(!empty($name)){

        $stmt = $conn->prepare("
        INSERT INTO classes (name, section)
        VALUES (:name,:section)
        ");

        $stmt->execute([
            ':name'=>$name,
            ':section'=>$section
        ]);

        header("Location: classes.php");
        exit();
    }
}

/* ================= DELETE ================= */

if(isset($_GET['delete'])){

$id = $_GET['delete'];

$stmt = $conn->prepare("DELETE FROM classes WHERE id=:id");
$stmt->execute([':id'=>$id]);

header("Location: classes.php");
exit();

}

/* ================= FETCH ================= */

$classes = $conn->query("
SELECT * FROM classes
ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

<title>Classes</title>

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

<!-- MAIN -->

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">
&#9776; Menu
</button>

<h2>Manage Classes</h2>

</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Create and review class records here before assigning students, teachers, fees, or running promotions.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Deleting a class can affect linked student and reporting workflows. Make sure the class is no longer needed before removing it.</div>
</div>


<!-- ================= ADD CLASS ================= -->

<div class="form-card">

<h3 style="margin-bottom:15px;">Add New Class</h3>

<form method="POST" class="form-grid" id="classForm">

<div class="form-group">

<label>Class Name</label>

<input type="text"
name="name"
placeholder="Example: JHS 1"
required>

</div>

<div class="form-group">

<label>Section (Optional)</label>

<input type="text"
name="section"
placeholder="Example: A / Science">

</div>

<div class="form-group">

<label>&nbsp;</label>

<button type="submit"
name="add_class"
class="submit-btn">

<i class="fas fa-plus"></i> Add Class

</button>

</div>

</form>

</div>


<!-- ================= CLASS CARDS ================= -->

<div class="table-card">

<h3 style="margin-bottom:20px;">Existing Classes</h3>

<div class="class-grid">

<?php if($classes): ?>

<?php foreach($classes as $class): ?>

<div class="class-card">

<div class="class-icon">

<i class="fas fa-school"></i>

</div>

<div class="class-info">

<h4>

<?php echo htmlspecialchars($class['name']); ?>

</h4>

<p>

<?php echo $class['section'] ? $class['section'] : "No Section"; ?>

</p>

</div>

<div class="class-actions">

<a href="classes.php?delete=<?php echo $class['id']; ?>"
class="delete-btn"
onclick="return confirm('Delete this class?')">

<i class="fas fa-trash"></i>

</a>

</div>

</div>

<?php endforeach; ?>

<?php else: ?>

<p>No classes created yet.</p>

<?php endif; ?>

</div>

</div>

</div>


<script>

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){

mobileBtn.addEventListener("click",function(){

sidebar.classList.toggle("active");

});

}

const classForm = document.getElementById("classForm");

if(classForm){
classForm.addEventListener("submit",function(event){
if(!window.confirm("Add this class now? Make sure the class name and section are correct before saving.")){
event.preventDefault();
}
});
}

</script>

</body>
</html>

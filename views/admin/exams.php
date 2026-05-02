<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error = "";

/* ACTIVE YEAR */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

/* ACTIVE TERM */
$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

/* CREATE EXAM */
if(isset($_POST['create_exam'])){

    $name = trim($_POST['name']);

    if(empty($name)){
        $error = "Exam name required.";
    } else {

        try{

            $stmt = $conn->prepare("
                INSERT INTO exams
                (name, academic_year_id, term_id)
                VALUES (:name,:year,:term)
            ");

            $stmt->execute([
                ':name'=>$name,
                ':year'=>$year['id'],
                ':term'=>$term['id']
            ]);

            $success = "Exam created successfully!";

        } catch(PDOException $e){
            $error = "Exam already exists for this term.";
        }
    }
}

/* FETCH EXAMS */
$stmt = $conn->prepare("
    SELECT *
    FROM exams
    WHERE academic_year_id = :year
    AND term_id = :term
    ORDER BY id DESC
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

<title>Exam Management</title>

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

<h2>Exam Management</h2>

</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Create exams for the active term here, then publish them only when result entry and review are ready.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Publishing an exam changes its status immediately and can affect downstream result workflows. Review the exam carefully before publishing.</div>
</div>


<!-- CREATE EXAM -->

<div class="form-card">

<h3 style="margin-bottom:15px;">Create New Exam</h3>

<form method="POST" class="form-grid" id="examForm">

<div class="form-group">

<label>Exam Name</label>

<input type="text"
name="name"
placeholder="Example: Mid Term Exam"
required>

</div>

<div class="form-group">

<label>&nbsp;</label>

<button type="submit"
name="create_exam"
class="submit-btn">

<i class="fas fa-plus"></i> Create Exam

</button>

</div>

</form>

</div>


<!-- ALERTS -->

<?php if($success): ?>
<div class="toast success-toast"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;">
<?php echo $error; ?>
</div>
<?php endif; ?>


<!-- EXAM CARDS -->

<div class="table-card">

<h3 style="margin-bottom:20px;">Current Term Exams</h3>

<div class="exam-grid">

<?php if($exams): ?>

<?php foreach($exams as $exam): ?>

<div class="exam-card">

<div class="exam-icon">
<i class="fas fa-file-alt"></i>
</div>

<div class="exam-info">

<h4><?php echo htmlspecialchars($exam['name']); ?></h4>

<p>

<span class="status <?php echo $exam['status']; ?>">
<?php echo ucfirst($exam['status']); ?>
</span>

</p>

</div>

<div class="exam-actions">

<?php if($exam['status']=='draft'): ?>

<a href="publish_exam.php?id=<?php echo $exam['id']; ?>"
class="edit-btn publish-exam-btn"
data-name="<?php echo htmlspecialchars($exam['name']); ?>">

<i class="fas fa-upload"></i>

</a>

<?php else: ?>

<span style="color:green;font-weight:600;">
<i class="fas fa-check-circle"></i>
</span>

<?php endif; ?>

</div>

</div>

<?php endforeach; ?>

<?php else: ?>

<p>No exams created for this term.</p>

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

const examForm=document.getElementById("examForm");

if(examForm){
examForm.addEventListener("submit",function(event){
if(!window.confirm("Create this exam for the active academic year and term?")){
event.preventDefault();
}
});
}

document.querySelectorAll(".publish-exam-btn").forEach(link=>{
link.addEventListener("click",function(event){
const examName=this.dataset.name || "this exam";
if(!window.confirm("Publish " + examName + " now? This changes the exam status immediately.")){
event.preventDefault();
}
});
});

</script>

</body>
</html>

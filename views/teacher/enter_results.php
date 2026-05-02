<?php
session_start();
require_once "../../config/database.php";

ini_set('display_errors', 1);
error_reporting(E_ALL);

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit();
}

if(!isset($_GET['class_id'], $_GET['subject_id'], $_GET['exam_id'])){
    die("Invalid access.");
}

$db = new Database();
$conn = $db->connect();

$class_id   = intval($_GET['class_id']);
$subject_id = intval($_GET['subject_id']);
$exam_id    = intval($_GET['exam_id']);

$success = "";
$error = "";

// Post/Redirect/Get: after saving results, redirect back to this page so the UI reloads
// with the latest scores (no manual refresh and prevents accidental resubmission).
if(isset($_GET['saved']) && $_GET['saved'] === '1'){
    $success = "Results saved successfully!";
}

/* ================= GET TEACHER ================= */

$stmt = $conn->prepare("
SELECT teachers.id, users.full_name
FROM teachers
JOIN users ON teachers.user_id = users.id
WHERE teachers.user_id = :user_id
");

$stmt->execute([':user_id'=>$_SESSION['user_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$teacher){
    die("Teacher not found.");
}

/* ================= ACTIVE YEAR ================= */

$year = $conn->query("
SELECT * FROM academic_years 
WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

if(!$year){
    die("No active academic year.");
}

/* ================= GET CLASS ================= */

$stmt = $conn->prepare("
SELECT name, level_id 
FROM classes 
WHERE id=:id
");

$stmt->execute([':id'=>$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$class){
    die("Invalid class.");
}

/* ================= GET SUBJECT ================= */

$stmt = $conn->prepare("
SELECT name 
FROM subjects 
WHERE id=:id
");

$stmt->execute([':id'=>$subject_id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);

/* ================= CHECK EXAM ================= */

$stmt = $conn->prepare("
SELECT * FROM exams 
WHERE id=:exam
");

$stmt->execute([':exam'=>$exam_id]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

$isPublished = ($exam['status']=="published");

/* ================= LOAD STUDENTS ================= */

$stmt = $conn->prepare("
SELECT students.id,
users.full_name,
IFNULL(results.class_score,0) as class_score,
IFNULL(results.exam_score,0) as exam_score,
IFNULL(results.final_score,0) as final_score,
IFNULL(results.grade,'') as grade
FROM students
JOIN users ON students.user_id = users.id
LEFT JOIN (
    /* Pick the latest saved row per student for this subject+exam (protects UI from duplicates). */
    SELECT r1.*
    FROM results r1
    JOIN (
        SELECT student_id, MAX(id) AS max_id
        FROM results
        WHERE subject_id = :subject
          AND exam_id = :exam
        GROUP BY student_id
    ) latest ON latest.max_id = r1.id
) results ON results.student_id = students.id
WHERE students.class_id = :class
AND students.status='active'
ORDER BY users.full_name
");

$stmt->execute([
':subject'=>$subject_id,
':exam'=>$exam_id,
':class'=>$class_id
]);

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ================= GRADING SYSTEM ================= */

function gradeSystem($conn,$level_id,$score){

// Fix decimal comparison issue
$score = round($score);

$stmt=$conn->prepare("
SELECT *
FROM grading_scales
WHERE level_id = :level
AND min_score <= :score
AND max_score >= :score
AND status = 'active'
LIMIT 1
");

$stmt->execute([
':level'=>$level_id,
':score'=>$score
]);

$grade=$stmt->fetch(PDO::FETCH_ASSOC);

if(!$grade){
return[
'grade_letter'=>'F',
'remark'=>'Fail',
'gpa'=>0
];
}

return $grade;
}

/* ================= SAVE RESULTS ================= */

if(isset($_POST['save_results']) && !$isPublished){

$level_id = $class['level_id'];

$postedClassScores = $_POST['class_score'] ?? null;

// If inputs are disabled, browsers won't submit them, so guard to avoid warnings.
if(!is_array($postedClassScores) || empty($postedClassScores)){
    $error = "Click 'Edit Results' before saving (scores were not submitted).";
} else {

foreach($postedClassScores as $student_id=>$classScore){

$examScore = $_POST['exam_score'][$student_id] ?? 0;

$classScore = floatval($classScore);
$examScore  = floatval($examScore);

$classScore = max(0,min(100,$classScore));
$examScore  = max(0,min(100,$examScore));

$finalScore = ($classScore*0.30)+($examScore*0.70);

$grading = gradeSystem($conn,$level_id,$finalScore);

// Update latest existing result row (if any). This avoids relying on a UNIQUE key,
// and prevents accidental duplicate rows if the DB isn't constrained correctly yet.
$stmt = $conn->prepare("
    SELECT MAX(id) AS id
    FROM results
    WHERE student_id = :student
      AND subject_id = :subject
      AND exam_id    = :exam
");
$stmt->execute([
    ':student'=>$student_id,
    ':subject'=>$subject_id,
    ':exam'=>$exam_id
]);
$existingId = (int)($stmt->fetchColumn() ?? 0);

if($existingId > 0){
    $stmt = $conn->prepare("
        UPDATE results
        SET class_score = :class_score,
            exam_score  = :exam_score,
            final_score = :final_score,
            grade       = :grade,
            remark      = :remark,
            gpa         = :gpa
        WHERE id = :id
    ");

    $stmt->execute([
        ':class_score'=>$classScore,
        ':exam_score'=>$examScore,
        ':final_score'=>$finalScore,
        ':grade'=>$grading['grade_letter'],
        ':remark'=>$grading['remark'],
        ':gpa'=>$grading['gpa'],
        ':id'=>$existingId
    ]);
} else {
    $stmt = $conn->prepare("
        INSERT INTO results
        (student_id,subject_id,exam_id,
         class_score,exam_score,final_score,
         grade,remark,gpa)
        VALUES
        (:student,:subject,:exam,
         :class_score,:exam_score,:final_score,
         :grade,:remark,:gpa)
    ");

    $stmt->execute([
        ':student'=>$student_id,
        ':subject'=>$subject_id,
        ':exam'=>$exam_id,
        ':class_score'=>$classScore,
        ':exam_score'=>$examScore,
        ':final_score'=>$finalScore,
        ':grade'=>$grading['grade_letter'],
        ':remark'=>$grading['remark'],
        ':gpa'=>$grading['gpa']
    ]);
}

}

header("Location: enter_results.php?class_id=" . urlencode((string)$class_id) .
       "&subject_id=" . urlencode((string)$subject_id) .
       "&exam_id=" . urlencode((string)$exam_id) .
       "&saved=1");
exit();
}
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Enter Results</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">

<style>

.action-bar{
display:flex;
gap:10px;
margin-bottom:20px;
}

.nav-btn{
background:#2563eb;
color:white;
padding:10px 16px;
border-radius:8px;
text-decoration:none;
}

.edit-btn{
background:#f59e0b;
color:white;
border:none;
padding:10px 16px;
border-radius:8px;
cursor:pointer;
}

.results-table{
width:100%;
border-collapse:collapse;
background:white;
border-radius:10px;
overflow:hidden;
}

.results-table th{
background:#1e3a8a;
color:white;
padding:12px;
}

.results-table td{
padding:10px;
border-bottom:1px solid #e5e7eb;
}

.results-table input{
width:80px;
padding:6px;
text-align:center;
}

.final-score{
font-weight:bold;
color:#2563eb;
}

.rank-cell{
font-weight:bold;
color:#dc2626;
}

.notice-box,
.warning-box{
display:block;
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

<div class="main">

<h2>Enter Results</h2>

<div class="action-bar">

<a href="dashboard.php" class="nav-btn">&#8592; Back to Dashboard</a>

<button type="button" id="editBtn" class="edit-btn">
Edit Results
</button>

</div>

<?php if($success): ?>
<div class="toast success-toast">
<?php echo $success; ?>
</div>
<?php endif; ?>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;">
<?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Enable editing first, then enter class and exam scores carefully. Final scores and grades are recalculated automatically while you work.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Saving results overwrites the latest saved scores for this class, subject, and exam. Review all entries before you submit.</div>
</div>

<form method="POST" id="resultsForm">

<table class="results-table">

<thead>
<tr>
<th>Rank</th>
<th>Student</th>
<th>Class (30%)</th>
<th>Exam (70%)</th>
<th>Final</th>
<th>Grade</th>
</tr>
</thead>

<tbody id="resultsBody">

<?php foreach($students as $student): ?>

<tr>

<td class="rank-cell">-</td>

<td><?php echo $student['full_name']; ?></td>

<td>
<input type="number" step="0.01" max="100"
class="class-score"
data-id="<?php echo $student['id']; ?>"
name="class_score[<?php echo $student['id']; ?>]"
value="<?php echo $student['class_score']; ?>"
disabled>
</td>

<td>
<input type="number" step="0.01" max="100"
class="exam-score"
data-id="<?php echo $student['id']; ?>"
name="exam_score[<?php echo $student['id']; ?>]"
value="<?php echo $student['exam_score']; ?>"
disabled>
</td>

<td class="final-score" id="final_<?php echo $student['id']; ?>">
<?php echo number_format($student['final_score'],2); ?>
</td>

<td id="grade_<?php echo $student['id']; ?>">
<?php echo $student['grade']; ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

<br>

<button type="submit" id="saveBtn" name="save_results" class="submit-btn" disabled>
&#128190; Save Results
</button>

</form>

</div>

<script>

document.getElementById("editBtn").addEventListener("click",function(){

let inputs = document.querySelectorAll(".class-score, .exam-score");

inputs.forEach(input=>{
input.removeAttribute("disabled");
});

this.innerText="Editing Enabled";

// Enable Save once editing is turned on.
const saveBtn = document.getElementById("saveBtn");
if(saveBtn){
    saveBtn.disabled = false;
}

});

/* ================= GRADE SYSTEM ================= */

function getGrade(score){

if(score >= 80) return "A";
if(score >= 70) return "B";
if(score >= 60) return "C";
if(score >= 50) return "D";

return "F";

}

function calculateFinal(id){

let classScore=parseFloat(
document.querySelector('.class-score[data-id="'+id+'"]').value
)||0;

let examScore=parseFloat(
document.querySelector('.exam-score[data-id="'+id+'"]').value
)||0;

let finalScore=(classScore*0.30)+(examScore*0.70);

document.getElementById("final_"+id).innerText=finalScore.toFixed(2);

let grade = getGrade(finalScore);

document.getElementById("grade_"+id).innerText = grade;

updateRanking();

}

function updateRanking(){

let rows=Array.from(document.querySelectorAll("#resultsBody tr"));

rows.sort((a,b)=>{

let aScore=parseFloat(a.querySelector(".final-score").innerText)||0;
let bScore=parseFloat(b.querySelector(".final-score").innerText)||0;

return bScore-aScore;

});

rows.forEach((row,index)=>{
row.querySelector(".rank-cell").innerText=index+1;
});

}

document.querySelectorAll('.class-score, .exam-score').forEach(input=>{

input.addEventListener('input',function(){
calculateFinal(this.dataset.id);
});

});

updateRanking();

const resultsForm = document.getElementById("resultsForm");

if(resultsForm){
resultsForm.addEventListener("submit", function(event){
if(!window.confirm("Save these results now? Existing saved scores for this exam entry will be updated.")){
event.preventDefault();
}
});
}

</script>

</body>
</html>

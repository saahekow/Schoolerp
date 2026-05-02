<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$selectedExam = null;
$results = [];
$classAverage = 0;
$highest = 0;
$lowest = 0;

/* ================= FETCH EXAMS ================= */
$exams = $conn->query("
    SELECT * FROM exams
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= LOAD RESULTS ================= */
if(isset($_GET['exam_id']) && $_GET['exam_id'] != ''){

    $exam_id = $_GET['exam_id'];

    $stmt = $conn->prepare("SELECT * FROM exams WHERE id=:id");
    $stmt->execute([':id'=>$exam_id]);
    $selectedExam = $stmt->fetch(PDO::FETCH_ASSOC);

    if($selectedExam){

        $stmt = $conn->prepare("
            SELECT students.id as student_id,
                   users.full_name,
                   SUM(results.final_score) as total_score,
                   AVG(results.gpa) as avg_gpa
            FROM results
            JOIN students ON results.student_id = students.id
            JOIN users ON students.user_id = users.id
            WHERE results.exam_id = :exam_id
            GROUP BY students.id
            ORDER BY total_score DESC
        ");

        $stmt->execute([':exam_id'=>$exam_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if(!empty($results)){
            $scores = array_column($results,'total_score');
            $classAverage = array_sum($scores) / count($scores);
            $highest = max($scores);
            $lowest = min($scores);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Results Review</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.page-container{padding:30px;}
.header-title{font-size:26px;font-weight:700;margin-bottom:20px;}
.card-grid{display:flex;gap:20px;margin-top:20px;flex-wrap:wrap;}
.stat-card{
    flex:1;
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}
.stat-card h4{color:#6b7280;font-size:14px;margin-bottom:5px;}
.stat-card p{font-size:20px;font-weight:700;}
.table-wrapper{
    background:white;
    margin-top:30px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
    overflow:hidden;
}
table{
    width:100%;
    border-collapse:collapse;
}
th{
    background:#111827;
    color:white;
    padding:12px;
    text-align:left;
}
td{
    padding:12px;
    border-bottom:1px solid #f1f1f1;
}
tr:hover{background:#f9fafb;}
.rank-badge{
    background:#2563eb;
    color:white;
    padding:4px 10px;
    border-radius:20px;
    font-size:12px;
}
.gpa-good{color:#16a34a;font-weight:600;}
.gpa-average{color:#f59e0b;font-weight:600;}
.gpa-low{color:#dc2626;font-weight:600;}
.publish-btn{
    background:#2563eb;
    color:white;
    padding:10px 18px;
    border-radius:6px;
    text-decoration:none;
    display:inline-block;
    margin-top:20px;
}
.publish-btn:hover{background:#1e40af;}
.published-label{
    color:#16a34a;
    font-weight:700;
    margin-top:20px;
    display:inline-block;
}
</style>
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="page-container">

<div class="header-title">Results Review & Ranking</div>

<form method="GET" style="margin-bottom:20px;">
<select name="exam_id" required style="padding:8px;">
<option value="">Select Exam</option>
<?php foreach($exams as $exam): ?>
<option value="<?php echo $exam['id']; ?>"
<?php if($selectedExam && $selectedExam['id']==$exam['id']) echo "selected"; ?>>
<?php echo $exam['name']; ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit" class="submit-btn">&#128269; View Results</button>
</form>

<?php if($selectedExam && !empty($results)): ?>

<!-- STATS -->
<div class="card-grid">

<div class="stat-card">
<h4>Class Average</h4>
<p><?php echo number_format($classAverage,2); ?></p>
</div>

<div class="stat-card">
<h4>Highest Score</h4>
<p><?php echo number_format($highest,2); ?></p>
</div>

<div class="stat-card">
<h4>Lowest Score</h4>
<p><?php echo number_format($lowest,2); ?></p>
</div>

<div class="stat-card">
<h4>Total Students</h4>
<p><?php echo count($results); ?></p>
</div>

</div>

<!-- TABLE -->
<div class="table-wrapper">
<table>
<thead>
<tr>
<th>Rank</th>
<th>Student</th>
<th>Total Score</th>
<th>Average GPA</th>
</tr>
</thead>
<tbody>

<?php 
$rank = 1;
foreach($results as $row): 

$gpaClass = "gpa-average";
if($row['avg_gpa'] >= 3) $gpaClass = "gpa-good";
elseif($row['avg_gpa'] < 2) $gpaClass = "gpa-low";
?>

<tr>
<td><span class="rank-badge"><?php echo $rank++; ?></span></td>
<td><?php echo $row['full_name']; ?></td>
<td><?php echo number_format($row['total_score'],2); ?></td>
<td class="<?php echo $gpaClass; ?>">
<?php echo number_format($row['avg_gpa'],2); ?>
</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>

<?php if($selectedExam['status']=='draft'): ?>
<a href="publish_exam.php?id=<?php echo $selectedExam['id']; ?>" class="publish-btn">
Publish Results
</a>
<?php else: ?>
<span class="published-label">Results Published</span>
<?php endif; ?>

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

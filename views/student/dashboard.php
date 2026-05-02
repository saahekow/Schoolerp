<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ---------------- ACTIVE YEAR / TERM ---------------- */

$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

/* ---------------- GET STUDENT ---------------- */

$stmt = $conn->prepare("
SELECT students.id,
students.class_id,
students.photo,
users.full_name,
classes.name as class_name,
levels.id as level_id,
levels.name as level_name
FROM students
JOIN users ON students.user_id = users.id
JOIN classes ON students.class_id = classes.id
JOIN levels ON classes.level_id = levels.id
WHERE students.user_id = :user_id
");

$stmt->execute([':user_id'=>$_SESSION['user_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student){
    die("Student profile not found.");
}

$student_id = $student['id'];

/* ---------------- GPA ---------------- */

$stmt = $conn->prepare("
SELECT AVG(gpa) as avg_gpa
FROM results
WHERE student_id=:student
");

$stmt->execute([':student'=>$student_id]);
$gpaData = $stmt->fetch(PDO::FETCH_ASSOC);

$gpa = round($gpaData['avg_gpa'] ?? 0,2);


/* ---------------- ATTENDANCE ---------------- */

$stmt = $conn->prepare("
SELECT 
COUNT(*) as total_days,
SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present_days
FROM attendance
WHERE student_id=:student
");

$stmt->execute([':student'=>$student_id]);

$attendance = $stmt->fetch(PDO::FETCH_ASSOC);

$attendancePercent = 0;

if(($attendance['total_days'] ?? 0) > 0){

$attendancePercent = round(
($attendance['present_days'] / $attendance['total_days']) * 100
);

}


/* ---------------- RECENT RESULTS ---------------- */

$recentSql = "
SELECT
    subjects.name,
    COALESCE(results.final_score, results.score) AS score,
    results.grade
FROM results
JOIN subjects ON results.subject_id = subjects.id
";

// Prefer showing results for the currently active year/term (like a real school portal).
if($year && $term){
    $recentSql .= "
    JOIN exams ON results.exam_id = exams.id
    WHERE results.student_id = :student
      AND exams.academic_year_id = :year
      AND exams.term_id = :term
      AND exams.status = 'published'
    ";
} else {
    $recentSql .= " WHERE results.student_id = :student ";
}

$recentSql .= " ORDER BY results.id DESC LIMIT 5 ";

$stmt = $conn->prepare($recentSql);
$params = [':student'=>$student_id];
if($year && $term){
    $params[':year'] = $year['id'];
    $params[':term'] = $term['id'];
}
$stmt->execute($params);

$recentResults = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ---------------- UPCOMING EXAMS ---------------- */

$exams = $conn->query("
SELECT name
FROM exams
WHERE status='draft'
ORDER BY id DESC
LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);


/* ---------------- FEE BALANCE ---------------- */

// Fee balance should follow the same payment allocation flow used by the accountant pages:
// required fee (fee_structure) minus allocated payments (payment_allocations), for the active year/term.
$totalFee = 0.0;
$totalPaid = 0.0;

if($year && $term){
    $stmt = $conn->prepare("
        SELECT
            IFNULL(SUM(x.required_amount),0) AS total_fee,
            IFNULL(SUM(x.paid_amount),0)     AS total_paid
        FROM (
            SELECT
                fs.fee_category_id,
                MAX(fs.amount)                AS required_amount,
                IFNULL(SUM(pa.amount),0)      AS paid_amount
            FROM fee_structure fs
            LEFT JOIN payments p
                ON p.student_id = :student_id
                AND p.academic_year_id = :year_id
                AND p.term_id = :term_id
            LEFT JOIN payment_allocations pa
                ON pa.payment_id = p.id
                AND pa.fee_category_id = fs.fee_category_id
            WHERE fs.academic_year_id = :year_id
              AND fs.term_id = :term_id
              AND (
                    fs.class_id = :class_id
                    OR (
                        fs.level_id = :level_id
                        AND fs.class_id IS NULL
                        AND NOT EXISTS (
                            SELECT 1
                            FROM fee_structure fs2
                            WHERE fs2.fee_category_id = fs.fee_category_id
                              AND fs2.academic_year_id = fs.academic_year_id
                              AND fs2.term_id = fs.term_id
                              AND fs2.class_id = :class_id
                        )
                    )
              )
            GROUP BY fs.fee_category_id
        ) x
    ");

    $stmt->execute([
        ':student_id'=>$student_id,
        ':year_id'=>$year['id'],
        ':term_id'=>$term['id'],
        ':class_id'=>$student['class_id'],
        ':level_id'=>$student['level_id']
    ]);

    $feeTotals = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $totalFee = (float)($feeTotals['total_fee'] ?? 0);
    $totalPaid = (float)($feeTotals['total_paid'] ?? 0);
}

$balance = max(0, $totalFee - $totalPaid);

?>

<!DOCTYPE html>
<html>
<head>

<title>Student Dashboard</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* Keep the "Recent Results" table readable and aligned. */
.recent-results table th:nth-child(2),
.recent-results table th:nth-child(3),
.recent-results table td:nth-child(2),
.recent-results table td:nth-child(3){
    text-align:center;
    width:140px;
    white-space:nowrap;
}
.recent-results table td:nth-child(2){
    font-weight:700;
    color:#0f3d91;
}
</style>

</head>

<body>

<?php include '../../include/student_sidebar.php'; ?>

<div class="main">


<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Welcome, <?php echo $student['full_name']; ?></h2>

</div>



<!-- PROFILE -->

<div class="profile-card">

<div class="profile-header">

<?php if(!empty($student['photo'])): ?>

<img src="../../assets/uploads/<?php echo $student['photo']; ?>" class="profile-img">

<?php else: ?>

<div class="profile-avatar">
<?php echo strtoupper(substr($student['full_name'],0,1)); ?>
</div>

<?php endif; ?>

<div>

<h3><?php echo $student['full_name']; ?></h3>

<p>
<?php echo $student['class_name']; ?>
(<?php echo $student['level_name']; ?>)
</p>

</div>

</div>

</div>



<!-- DASHBOARD CARDS -->

<div class="cards">

<div class="card blue">
<h3>Class</h3>
<p><?php echo $student['class_name']; ?></p>
</div>

<div class="card green">
<h3>Attendance</h3>
<p><?php echo $attendancePercent; ?>%</p>
</div>

<div class="card orange">
<h3>Current GPA</h3>
<p><?php echo $gpa; ?></p>
</div>

<div class="card red">
<h3>Fee Balance</h3>
<p>GHS <?php echo number_format($balance,2); ?></p>
</div>

</div>



<!-- RECENT RESULTS -->

<div class="table-card recent-results" style="margin-top:30px;">

<h3>Recent Results</h3>

<table>

<thead>

<tr>
<th>Subject</th>
<th>Score</th>
<th>Grade</th>
</tr>

</thead>

<tbody>

<?php if($recentResults): ?>

<?php foreach($recentResults as $row): ?>

<tr>
 
<td><?php echo $row['name']; ?></td>
<td><?php echo ($row['score'] === null || $row['score'] === '') ? '-' : number_format((float)$row['score'], 2); ?></td>
<td><?php echo $row['grade']; ?></td>
 
</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="3">No results yet.</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>



<!-- UPCOMING EXAMS -->

<div class="table-card" style="margin-top:30px;">

<h3>Upcoming Exams</h3>

<table>

<thead>

<tr>
<th>Exam</th>
</tr>

</thead>

<tbody>

<?php if($exams): ?>

<?php foreach($exams as $exam): ?>

<tr>
<td><?php echo $exam['name']; ?></td>
</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td>No upcoming exams.</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>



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

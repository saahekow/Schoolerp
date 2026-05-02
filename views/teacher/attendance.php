<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";

/* GET TEACHER */
$stmt = $conn->prepare("SELECT id FROM teachers WHERE user_id=:user_id");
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
    die("Academic Year or Term not active.");
}

/* FETCH CLASSES FROM ASSIGNED LEVELS */
$stmt = $conn->prepare("
    SELECT DISTINCT c.id, c.name
    FROM teacher_assignments ta
    JOIN classes c ON ta.level_id = c.level_id
    WHERE ta.teacher_id = :teacher_id
    AND ta.academic_year_id = :year_id
    ORDER BY c.name
");

$stmt->execute([
    ':teacher_id'=>$teacher['id'],
    ':year_id'=>$year['id']
]);

$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$students = [];

/* LOAD STUDENTS */
if(isset($_GET['class_id']) && isset($_GET['date'])){

    $class_id = $_GET['class_id'];
    $date     = $_GET['date'];

    $stmt = $conn->prepare("
        SELECT students.id, users.full_name,
        attendance.status
        FROM students
        JOIN users ON students.user_id = users.id
        LEFT JOIN attendance
            ON attendance.student_id = students.id
            AND attendance.attendance_date = :date
            AND attendance.term_id = :term_id
        WHERE students.class_id = :class_id
        AND students.status='active'
        ORDER BY users.full_name
    ");

    $stmt->execute([
        ':class_id'=>$class_id,
        ':date'=>$date,
        ':term_id'=>$term['id']
    ]);

    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* SAVE ATTENDANCE */
if(isset($_POST['save_attendance'])){

    foreach($_POST['attendance'] as $student_id => $status){

        $stmt = $conn->prepare("
            INSERT INTO attendance
            (student_id, class_id, academic_year_id, term_id, attendance_date, status)
            VALUES (:student,:class,:year,:term,:date,:status)
            ON DUPLICATE KEY UPDATE
            status = VALUES(status)
        ");

        $stmt->execute([
            ':student'=>$student_id,
            ':class'=>$_POST['class_id'],
            ':year'=>$year['id'],
            ':term'=>$term['id'],
            ':date'=>$_POST['attendance_date'],
            ':status'=>$status
        ]);
    }

    $success = "Attendance saved successfully!";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Teacher Attendance</title>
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

<div class="topbar">
    <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

    <h2>Mark Attendance</h2>
</div>

<?php if($success): ?>
<div class="toast success-toast">
<?php echo $success; ?>
</div>
<?php endif; ?>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Load a class and date first, then mark attendance for every listed student before saving.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Saving attendance updates records for the selected date immediately. Make sure the class and date are correct before submitting.</div>
</div>

<div class="form-container">
<form method="GET" class="form-grid">

<div class="form-group">
<label>Select Class</label>
<select name="class_id" required>
<option value="">Choose Class</option>
<?php foreach($classes as $class): ?>
<option value="<?php echo $class['id']; ?>">
<?php echo $class['name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label>Select Date</label>
<input type="date" name="date" required>
</div>

<div class="form-group">
<button type="submit" class="submit-btn">
&#128194; Load Students
</button>
</div>

</form>
</div>

<?php if(!empty($students)): ?>
<form method="POST" id="attendanceForm">
<input type="hidden" name="class_id" value="<?php echo $_GET['class_id']; ?>">
<input type="hidden" name="attendance_date" value="<?php echo $_GET['date']; ?>">

<div class="table-card" style="margin-top:30px;">
<table>
<thead>
<tr>
<th>Student</th>
<th>Present</th>
<th>Absent</th>
<th>Late</th>
</tr>
</thead>
<tbody>

<?php foreach($students as $student): ?>
<tr>
<td><?php echo $student['full_name']; ?></td>

<td>
<input type="radio"
name="attendance[<?php echo $student['id']; ?>]"
value="present" <?php if(($student['status'] ?? '') === 'present') echo 'checked'; ?> required>
</td>

<td>
<input type="radio"
name="attendance[<?php echo $student['id']; ?>]"
value="absent" <?php if(($student['status'] ?? '') === 'absent') echo 'checked'; ?>>
</td>

<td>
<input type="radio"
name="attendance[<?php echo $student['id']; ?>]"
value="late" <?php if(($student['status'] ?? '') === 'late') echo 'checked'; ?>>
</td>

</tr>
<?php endforeach; ?>

</tbody>
</table>

<button type="submit" name="save_attendance" class="submit-btn" style="margin-top:20px;">
&#128190; Save Attendance
</button>
</div>
</form>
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

const attendanceForm = document.getElementById("attendanceForm");

if(attendanceForm){
    attendanceForm.addEventListener("submit", function(event){
        if(!window.confirm("Save attendance for this class and date now? Existing records for the same date will be updated.")){
            event.preventDefault();
        }
    });
}
</script>

</body>
</html>

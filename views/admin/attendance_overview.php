<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch classes
$classes = $conn->query("SELECT * FROM classes")
                 ->fetchAll(PDO::FETCH_ASSOC);

$records = [];
$percentage = null;

// Filter by class & student
if(isset($_GET['class_id'])){

    $query = "
        SELECT attendance.*, 
        users.full_name,
        classes.name as class_name
        FROM attendance
        JOIN students ON attendance.student_id = students.id
        JOIN users ON students.user_id = users.id
        JOIN classes ON attendance.class_id = classes.id
        WHERE attendance.class_id = :class_id
    ";

    if(!empty($_GET['student_id'])){
        $query .= " AND attendance.student_id = :student_id";
    }

    $query .= " ORDER BY attendance.attendance_date DESC";

    $stmt = $conn->prepare($query);

    $params = [':class_id'=>$_GET['class_id']];

    if(!empty($_GET['student_id'])){
        $params[':student_id'] = $_GET['student_id'];
    }

    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate attendance percentage for a student
if(isset($_GET['student_id']) && !empty($_GET['student_id'])){

    $stmt = $conn->prepare("
        SELECT 
        COUNT(*) as total_days,
        SUM(status='present') as present_days
        FROM attendance
        WHERE student_id = :student_id
    ");

    $stmt->execute([':student_id'=>$_GET['student_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    if($stats['total_days'] > 0){
        $percentage = round(
            ($stats['present_days'] / $stats['total_days']) * 100,
            1
        );
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Attendance Overview</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Attendance Overview</h2>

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
<label>Optional: Student ID</label>
<input type="number" name="student_id">
</div>

<div class="form-group">
<button type="submit" class="submit-btn">
&#10003; View Attendance
</button>
</div>

</form>

<?php if($percentage !== null): ?>
<div class="card green" style="margin-top:20px;">
<h3>Attendance Percentage</h3>
<p><?php echo $percentage; ?>%</p>
</div>
<?php endif; ?>

<?php if(!empty($records)): ?>

<div class="table-card" style="margin-top:30px;">

<table>
<thead>
<tr>
<th>Date</th>
<th>Student</th>
<th>Class</th>
<th>Status</th>
</tr>
</thead>

<tbody>
<?php foreach($records as $row): ?>
<tr>
<td><?php echo $row['attendance_date']; ?></td>
<td><?php echo $row['full_name']; ?></td>
<td><?php echo $row['class_name']; ?></td>
<td><?php echo ucfirst($row['status']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>

</table>

</div>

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

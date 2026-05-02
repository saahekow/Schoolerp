<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    exit();
}

$db = new Database();
$conn = $db->connect();

$summary = [];

if(isset($_GET['class_id']) && isset($_GET['month'])){

    $stmt = $conn->prepare("
        SELECT users.full_name,
        SUM(status='present') as presents,
        SUM(status='absent') as absents,
        SUM(status='late') as lates
        FROM attendance
        JOIN students ON attendance.student_id = students.id
        JOIN users ON students.user_id = users.id
        WHERE attendance.class_id = :class_id
        AND DATE_FORMAT(attendance_date,'%Y-%m') = :month
        GROUP BY student_id
    ");

    $stmt->execute([
        ':class_id' => $_GET['class_id'],
        ':month' => $_GET['month']
    ]);

    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<h2>Monthly Attendance Summary</h2>

<?php if(!empty($summary)): ?>
<table border="1" cellpadding="10">
<tr>
    <th>Student</th>
    <th>Present</th>
    <th>Absent</th>
    <th>Late</th>
</tr>

<?php foreach($summary as $row): ?>
<tr>
    <td><?php echo $row['full_name']; ?></td>
    <td><?php echo $row['presents']; ?></td>
    <td><?php echo $row['absents']; ?></td>
    <td><?php echo $row['lates']; ?></td>
</tr>
<?php endforeach; ?>

</table>
<?php endif; ?>

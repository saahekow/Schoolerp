<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$classes = $conn->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);

$records = [];

if(isset($_GET['class_id']) && isset($_GET['date'])){

    $stmt = $conn->prepare("
        SELECT attendance.*, users.full_name
        FROM attendance
        JOIN students ON attendance.student_id = students.id
        JOIN users ON students.user_id = users.id
        WHERE attendance.class_id = :class_id
        AND attendance.attendance_date = :date
    ");

    $stmt->execute([
        ':class_id' => $_GET['class_id'],
        ':date' => $_GET['date']
    ]);

    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Attendance Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main">

<h2>Attendance Report</h2>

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
        <button type="submit" class="submit-btn">&#128202; Generate Report</button>
    </div>

</form>

<?php if(!empty($records)): ?>

<div class="table-card" style="margin-top:30px;">
<table>
    <thead>
        <tr>
            <th>Student</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($records as $row): ?>
        <tr>
            <td><?php echo $row['full_name']; ?></td>
            <td><?php echo ucfirst($row['status']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php endif; ?>

</div>
</body>
</html>

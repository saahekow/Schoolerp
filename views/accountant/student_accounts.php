<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ---------------- ACTIVE YEAR & TERM ---------------- */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

/* ---------------- FETCH STUDENTS ---------------- */
$students = $conn->query("
    SELECT students.id, users.full_name, classes.name as class_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    WHERE students.status='active'
    ORDER BY users.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$studentData = null;
$categories  = [];
$payments    = [];
$totalRequired = 0;
$totalPaid     = 0;
$balance       = 0;
$statusLabel   = "";
$statusColor   = "";

/* ---------------- LOAD STUDENT ACCOUNT ---------------- */
if(isset($_GET['student_id'])){

    $student_id = $_GET['student_id'];

    /* GET STUDENT INFO */
    $stmt = $conn->prepare("
        SELECT students.*, users.full_name, classes.name as class_name, classes.level_id
        FROM students
        JOIN users ON students.user_id = users.id
        JOIN classes ON students.class_id = classes.id
        WHERE students.id = :id
    ");
    $stmt->execute([':id'=>$student_id]);
    $studentData = $stmt->fetch(PDO::FETCH_ASSOC);

    if($studentData){

         /* GET HYBRID FEE STRUCTURE */
         $stmt = $conn->prepare("
             SELECT fs.fee_category_id,
                    fc.name as category_name,
                    MAX(fs.amount) as required_amount,
                    IFNULL(SUM(pa.amount),0) as paid_amount
             FROM fee_structure fs
             JOIN fee_categories fc ON fs.fee_category_id = fc.id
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
         ");

        $stmt->execute([
            ':student_id'=>$student_id,
            ':class_id'=>$studentData['class_id'],
            ':level_id'=>$studentData['level_id'],
            ':year_id'=>$year['id'],
            ':term_id'=>$term['id']
        ]);

        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /* CALCULATE TOTALS */
        foreach($categories as $cat){
            $totalRequired += $cat['required_amount'];
            $totalPaid     += $cat['paid_amount'];
        }

        $balance = max(0, $totalRequired - $totalPaid);

        /* PAYMENT STATUS */
        if($balance <= 0 && $totalRequired > 0){
            $statusLabel = "Fully Paid";
            $statusColor = "green";
        }
        elseif($totalPaid > 0){
            $statusLabel = "Partially Paid";
            $statusColor = "orange";
        }
        else{
            $statusLabel = "Not Paid";
            $statusColor = "red";
        }

        /* PAYMENT HISTORY */
        $stmt = $conn->prepare("
            SELECT *
            FROM payments
            WHERE student_id = :student_id
            AND academic_year_id = :year_id
            AND term_id = :term_id
            ORDER BY payment_date DESC
        ");

        $stmt->execute([
            ':student_id'=>$student_id,
            ':year_id'=>$year['id'],
            ':term_id'=>$term['id']
        ]);

        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Account Summary</title>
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

<?php include '../../include/accountant_sidebar.php'; ?>

<div class="main">

<div class="topbar">
    <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

<h2>Student Account Summary</h2>
</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Load a student account here to review required fees, payments received, balance, and printable receipts for the active term.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Account summaries depend on the active academic year and term. Make sure the selected student and current finance period are correct before using the totals.</div>
</div>

<div class="form-container">
<form method="GET" class="form-grid">
<div class="form-group">
<label>Select Student</label>
<select name="student_id" required>
<option value="">Choose Student</option>
<?php foreach($students as $student): ?>
<option value="<?php echo $student['id']; ?>"
<?php if(isset($_GET['student_id']) && $_GET['student_id']==$student['id']) echo "selected"; ?>>
<?php echo $student['full_name']; ?> (<?php echo $student['class_name']; ?>)
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<button type="submit" class="submit-btn">
&#128194; Load Account
</button>
</div>
</form>
</div>

<?php if($studentData): ?>

<!-- SUMMARY CARDS -->
<div class="cards" style="margin-top:20px;">

<div class="card blue">
<h3>Total Required</h3>
<p>GHS <?php echo number_format($totalRequired,2); ?></p>
</div>

<div class="card green">
<h3>Total Paid</h3>
<p>GHS <?php echo number_format($totalPaid,2); ?></p>
</div>

<div class="card red">
<h3>Balance</h3>
<p>GHS <?php echo number_format($balance,2); ?></p>
</div>

<div class="card <?php echo $statusColor; ?>">
<h3>Status</h3>
<p><?php echo $statusLabel; ?></p>
</div>

</div>

<!-- CATEGORY BREAKDOWN -->
<div class="table-card" style="margin-top:30px;">
<h3>Fee Breakdown</h3>
<table>
<thead>
<tr>
<th>Category</th>
<th>Required</th>
<th>Paid</th>
<th>Remaining</th>
</tr>
</thead>
<tbody>

         <?php foreach($categories as $cat): 
         $remaining = max(0, $cat['required_amount'] - $cat['paid_amount']);
         ?>
<tr>
<td><?php echo $cat['category_name']; ?></td>
<td>GHS <?php echo number_format($cat['required_amount'],2); ?></td>
<td>GHS <?php echo number_format($cat['paid_amount'],2); ?></td>
<td>GHS <?php echo number_format($remaining,2); ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

<!-- PAYMENT HISTORY -->
<div class="table-card" style="margin-top:30px;">
<h3>Payment History</h3>

<table>
<thead>
<tr>
<th>Receipt</th>
<th>Total Amount</th>
<th>Date</th>
<th>Print</th>
</tr>
</thead>
<tbody>

<?php if($payments): ?>
<?php foreach($payments as $pay): ?>
<tr>
<td><?php echo $pay['receipt_number']; ?></td>
<td>GHS <?php echo number_format($pay['total_amount'],2); ?></td>
<td><?php echo $pay['payment_date']; ?></td>
<td>
<a href="receipt.php?payment_id=<?php echo $pay['id']; ?>" 
class="edit-btn" target="_blank">
&#128424; Print
</a>
</td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr>
<td colspan="4">No payments recorded.</td>
</tr>
<?php endif; ?>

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

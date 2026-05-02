<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ================= ACTIVE YEAR & TERM ================= */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

/* ================= FILTERS ================= */
$filterClass = $_GET['class_id'] ?? '';
$search = $_GET['search'] ?? '';

/* ================= FETCH CLASSES ================= */
$classes = $conn->query("
    SELECT id, name FROM classes ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= FETCH STUDENTS ================= */
$query = "
    SELECT students.id,
           students.class_id,
           classes.level_id,
           users.full_name,
           classes.name as class_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    WHERE students.status='active'
";

$params = [];

if($filterClass){
    $query .= " AND students.class_id = :class_id";
    $params[':class_id'] = $filterClass;
}

if($search){
    $query .= " AND users.full_name LIKE :search";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY users.full_name";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$outstandingList = [];
$totalOutstandingAmount = 0;

/* ================= PROCESS EACH STUDENT ================= */
foreach($students as $student){

    /* GET HYBRID FEE STRUCTURE */
     $stmtFee = $conn->prepare("
         SELECT fs.fee_category_id,
                MAX(fs.amount) as required_amount,
                IFNULL(SUM(pa.amount),0) as paid_amount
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
     ");

    $stmtFee->execute([
        ':student_id'=>$student['id'],
        ':class_id'=>$student['class_id'],
        ':level_id'=>$student['level_id'],
        ':year_id'=>$year['id'],
        ':term_id'=>$term['id']
    ]);

    $categories = $stmtFee->fetchAll(PDO::FETCH_ASSOC);

    $totalRequired = 0;
    $totalPaid = 0;

    foreach($categories as $cat){
        $totalRequired += $cat['required_amount'];
        $totalPaid += $cat['paid_amount'];
    }

    $balance = $totalRequired - $totalPaid;

    if($balance > 0){

        /* GET EARLIEST DUE DATE */
        $stmtDue = $conn->prepare("
            SELECT MIN(due_date) as due_date
             FROM fee_structure
             WHERE academic_year_id = :year_id
             AND term_id = :term_id
             AND (
                 class_id = :class_id
                 OR (
                     level_id = :level_id
                     AND class_id IS NULL
                     AND NOT EXISTS (
                         SELECT 1
                         FROM fee_structure fs2
                         WHERE fs2.academic_year_id = :year_id
                           AND fs2.term_id = :term_id
                           AND fs2.class_id = :class_id
                     )
                 )
             )
         ");

        $stmtDue->execute([
            ':year_id'=>$year['id'],
            ':term_id'=>$term['id'],
            ':class_id'=>$student['class_id'],
            ':level_id'=>$student['level_id']
        ]);

        $dueData = $stmtDue->fetch(PDO::FETCH_ASSOC);
        $dueDate = $dueData['due_date'] ?? null;

        $today = date('Y-m-d');
        $rowColor = "";
        $status = "Normal";

        if($dueDate){
            if($today > $dueDate){
                $status = "Overdue";
                $rowColor = "background:#fee2e2;"; // red
            }
            elseif(strtotime($dueDate) - strtotime($today) <= 7*86400){
                $status = "Due Soon";
                $rowColor = "background:#fef9c3;"; // yellow
            }
        }

        $totalOutstandingAmount += $balance;

        $outstandingList[] = [
            'name'=>$student['full_name'],
            'class'=>$student['class_name'],
            'required'=>$totalRequired,
            'paid'=>$totalPaid,
            'balance'=>$balance,
            'due_date'=>$dueDate,
            'status'=>$status,
            'rowColor'=>$rowColor
        ];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Outstanding Students</title>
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

<h2>Outstanding Students Report</h2>
</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Filter this report by class or student name to review who still owes fees in the active term.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>Printed reports reflect the current filters and active term only. Check the selected filters before sharing or printing the list.</div>
</div>

<!-- TOTAL OUTSTANDING -->
<div class="cards" style="margin-top:20px;">
<div class="card red">
<h3>Total Outstanding Amount</h3>
<p>GHS <?php echo number_format($totalOutstandingAmount,2); ?></p>
</div>
</div>

<!-- FILTERS -->
<div class="form-container" style="margin-top:20px;">
<form method="GET" class="form-grid">

<div class="form-group">
<label>Filter by Class</label>
<select name="class_id">
<option value="">All Classes</option>
<?php foreach($classes as $class): ?>
<option value="<?php echo $class['id']; ?>"
<?php if($filterClass==$class['id']) echo "selected"; ?>>
<?php echo $class['name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label>Search Student</label>
<input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>">
</div>

<div class="form-group">
<button type="submit" class="submit-btn">&#128269; Filter</button>
</div>

</form>
</div>

<!-- PRINT BUTTON -->
<div style="margin-top:20px;">
<a href="print_outstanding.php?class_id=<?php echo urlencode($filterClass); ?>&search=<?php echo urlencode($search); ?>" target="_blank" class="edit-btn">
Print Report
</a>
</div>

<!-- TABLE -->
<div class="table-card" style="margin-top:20px;">
<table>
<thead>
<tr>
<th>Student</th>
<th>Class</th>
<th>Required</th>
<th>Paid</th>
<th>Balance</th>
<th>Due Date</th>
<th>Status</th>
</tr>
</thead>
<tbody>

<?php if($outstandingList): ?>
<?php foreach($outstandingList as $student): ?>
<tr style="<?php echo $student['rowColor']; ?>">
<td><?php echo $student['name']; ?></td>
<td><?php echo $student['class']; ?></td>
<td>GHS <?php echo number_format($student['required'],2); ?></td>
<td>GHS <?php echo number_format($student['paid'],2); ?></td>
<td>GHS <?php echo number_format($student['balance'],2); ?></td>
<td><?php echo $student['due_date'] ?? '-'; ?></td>
<td><?php echo $student['status']; ?></td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr>
<td colspan="7">No outstanding students found.</td>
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

<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error   = "";

// Post/Redirect/Get: after recording a payment we redirect back with a flag,
// so the updated balances are immediately visible and the form cannot be resubmitted.
if(isset($_GET['success']) && $_GET['success'] == '1'){
    $success = "Payment recorded successfully!";
}

$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

$students = $conn->query("
    SELECT students.id, users.full_name, classes.name as class_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    WHERE students.status='active'
    ORDER BY users.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$categories = [];
$studentData = null;

/* ================= LOAD STUDENT ================= */
if(isset($_GET['student_id'])){

    $stmt = $conn->prepare("
        SELECT students.*, users.full_name, classes.name as class_name,
               classes.level_id
        FROM students
        JOIN users ON students.user_id = users.id
        JOIN classes ON students.class_id = classes.id
        WHERE students.id = :id
    ");
    $stmt->execute([':id'=>$_GET['student_id']]);
    $studentData = $stmt->fetch(PDO::FETCH_ASSOC);

    if($studentData){

         $stmt = $conn->prepare("
             SELECT 
                 fs.fee_category_id,
                 fc.name as category_name,
                 MAX(fs.amount) as required_amount,
                 IFNULL(SUM(pa.amount),0) as paid_amount
             FROM fee_structure fs
             JOIN fee_categories fc 
                 ON fs.fee_category_id = fc.id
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
             GROUP BY fs.fee_category_id, fc.name
         ");

        $stmt->execute([
            ':student_id'=>$studentData['id'],
            ':class_id'=>$studentData['class_id'],
            ':level_id'=>$studentData['level_id'],
            ':year_id'=>$year['id'],
            ':term_id'=>$term['id']
        ]);

        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/* ================= SAVE PAYMENT ================= */
if(isset($_POST['record_payment'])){

    $student_id = $_POST['student_id'];
    $allocations = $_POST['pay_amount'] ?? [];

    $totalPayment = 0;
    foreach($allocations as $amount){
        $totalPayment += floatval($amount);
    }

    if($totalPayment <= 0){
        $error = "Enter valid payment amount.";
    } else {

        $conn->beginTransaction();

        try {

            // Load student class/level for fee structure validation.
            $stmt = $conn->prepare("
                SELECT s.class_id, c.level_id
                FROM students s
                JOIN classes c ON s.class_id = c.id
                WHERE s.id = :id
            ");
            $stmt->execute([':id'=>$student_id]);
            $studentMeta = $stmt->fetch(PDO::FETCH_ASSOC);

            if(!$studentMeta){
                throw new Exception("Student not found.");
            }

            foreach($allocations as $cat_id => $amount){

                if($amount <= 0) continue;

                $stmt = $conn->prepare("
                    SELECT 
                        MAX(fs.amount) as required_amount,
                        IFNULL(SUM(pa.amount),0) as paid_amount
                    FROM fee_structure fs
                    LEFT JOIN payments p
                        ON p.student_id = :student
                        AND p.academic_year_id = :year
                        AND p.term_id = :term
                    LEFT JOIN payment_allocations pa
                        ON pa.payment_id = p.id
                        AND pa.fee_category_id = fs.fee_category_id
                    WHERE fs.fee_category_id = :category
                    AND fs.academic_year_id = :year
                    AND fs.term_id = :term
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
                    ':student'=>$student_id,
                    ':category'=>$cat_id,
                    ':year'=>$year['id'],
                    ':term'=>$term['id'],
                    ':class_id'=>$studentMeta['class_id'],
                    ':level_id'=>$studentMeta['level_id']
                ]);

                $data = $stmt->fetch(PDO::FETCH_ASSOC);

                if(!$data){
                    throw new Exception("Fee structure missing.");
                }

                // Compare currency using integer "pesewas" to avoid float rounding issues.
                $requiredCents  = (int) round(((float)$data['required_amount']) * 100);
                $paidCents      = (int) round(((float)$data['paid_amount']) * 100);
                $remainingCents = max(0, $requiredCents - $paidCents);
                $amountCents    = (int) round(((float)$amount) * 100);

                if($amountCents > $remainingCents){
                    throw new Exception("Overpayment detected.");
                }
            }

            $receipt = "RCPT-" . strtoupper(uniqid());

            $stmt = $conn->prepare("
                INSERT INTO payments
                (student_id, academic_year_id, term_id, total_amount,
                 payment_date, receipt_number, recorded_by)
                VALUES (:student,:year,:term,:total,NOW(),:receipt,:user)
            ");

            $stmt->execute([
                ':student'=>$student_id,
                ':year'=>$year['id'],
                ':term'=>$term['id'],
                ':total'=>round($totalPayment, 2),
                ':receipt'=>$receipt,
                ':user'=>$_SESSION['user_id']
            ]);

            $payment_id = $conn->lastInsertId();

            foreach($allocations as $cat_id => $amount){
                if($amount > 0){
                    $stmt = $conn->prepare("
                        INSERT INTO payment_allocations
                        (payment_id, fee_category_id, amount)
                        VALUES (:payment,:category,:amount)
                    ");
                    $stmt->execute([
                        ':payment'=>$payment_id,
                        ':category'=>$cat_id,
                        ':amount'=>$amount
                    ]);
                }
            }

            $conn->commit();

            header("Location: payments.php?student_id=" . urlencode($student_id) . "&success=1");
            exit();

        } catch(Exception $e){
            $conn->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Record Payment</title>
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

<h2>Record Payment</h2>
</div>

<?php if($success): ?>
<div class="toast success-toast"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;"><?php echo $error; ?></div>
<?php endif; ?>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Load a student first, review the current fee breakdown, then enter only the amount being paid now for each category.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Recording a payment creates a receipt immediately and affects the student's balance for the active term. Review the breakdown before submitting.</div>
</div>

<!-- STUDENT SELECT -->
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
<button type="submit" class="submit-btn">&#128194; Load Fees</button>
</div>
</form>
</div>

<?php if($studentData && $categories): ?>

<form method="POST" id="paymentForm">
<input type="hidden" name="student_id" value="<?php echo $studentData['id']; ?>">

<div class="table-card" style="margin-top:30px;">
<h3><?php echo $studentData['full_name']; ?> - Fee Breakdown</h3>

<table>
<thead>
<tr>
<th>Category</th>
<th>Required</th>
<th>Paid</th>
<th>Remaining</th>
<th>Pay Now</th>
</tr>
</thead>
<tbody>

<?php foreach($categories as $cat): 
$remaining = $cat['required_amount'] - $cat['paid_amount'];
?>

<tr>
<td><?php echo $cat['category_name']; ?></td>
<td>GHS <?php echo number_format($cat['required_amount'],2); ?></td>
<td>GHS <?php echo number_format($cat['paid_amount'],2); ?></td>
<td>GHS <?php echo number_format($remaining,2); ?></td>
<td>
<?php if($remaining > 0): ?>
<input type="number"
step="0.01"
max="<?php echo $remaining; ?>"
class="pay-input"
name="pay_amount[<?php echo $cat['fee_category_id']; ?>]"
placeholder="0.00">
<?php else: ?>
<span style="color:green;font-weight:600;">Paid</span>
<?php endif; ?>
</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>

<tfoot>
<tr style="background:#f3f4f6;font-weight:700;">
<td colspan="4">Total Payment</td>
<td><span id="paymentTotal">0.00</span></td>
</tr>
</tfoot>

<h3 style="margin-top:20px;">Total Payment: GHS <span id="totalDisplay">0.00</span></h3>

<button type="submit" name="record_payment"
class="submit-btn"
style="margin-top:20px;">
Record Payment
</button>

</div>
</form>

<?php endif; ?>

</div>

<script>
const inputs = document.querySelectorAll(".pay-input");
const totalDisplay = document.getElementById("totalDisplay");

inputs.forEach(input=>{
    input.addEventListener("input",()=>{
        let total = 0;
        inputs.forEach(i=>{
            total += parseFloat(i.value) || 0;
        });
        totalDisplay.innerText = total.toFixed(2);
    });
});

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

const paymentForm = document.getElementById("paymentForm");

if(paymentForm){
    paymentForm.addEventListener("submit", function(event){
        if(!window.confirm("Record this payment now? A receipt will be created and the student balance will be updated immediately.")){
            event.preventDefault();
        }
    });
}
</script>

</body>

<script>
const payInputs = document.querySelectorAll("input[name^='pay_amount']");

function calculatePaymentTotal() {
    let total = 0;

    payInputs.forEach(input => {
        total += parseFloat(input.value) || 0;
    });

    document.getElementById("paymentTotal").innerText =
        total.toLocaleString(undefined, {minimumFractionDigits:2});
}

payInputs.forEach(input => {
    input.addEventListener("input", calculatePaymentTotal);
});
</script>

</html>

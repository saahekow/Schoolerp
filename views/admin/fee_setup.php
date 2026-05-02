<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error   = "";

/* ================= ACTIVE YEAR ================= */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    $error = "Activate Academic Year and Term first.";
}

/* ================= FETCH LEVELS ================= */
$levels = $conn->query("SELECT * FROM levels ORDER BY id ASC")
               ->fetchAll(PDO::FETCH_ASSOC);

/* ================= FETCH CLASSES ================= */
$classes = $conn->query("
    SELECT classes.*, levels.name as level_name
    FROM classes
    JOIN levels ON classes.level_id = levels.id
    ORDER BY levels.id, classes.name
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= FETCH CATEGORIES ================= */
$categories = $conn->query("SELECT * FROM fee_categories ORDER BY name ASC")
                   ->fetchAll(PDO::FETCH_ASSOC);

/* ================= SAVE FEES ================= */
if(isset($_POST['save_fee']) && $year && $term){

    $level_id = $_POST['level_id'] ?: null;
    $class_id = $_POST['class_id'] ?: null;

    foreach($_POST['amount'] as $category_id => $amount){

        if($amount == "") continue;

        $stmt = $conn->prepare("
            INSERT INTO fee_structure
            (level_id, class_id, academic_year_id, term_id, fee_category_id, amount)
            VALUES (:level, :class, :year, :term, :category, :amount)
            ON DUPLICATE KEY UPDATE
            amount = VALUES(amount)
        ");

        $stmt->execute([
            ':level'=>$level_id,
            ':class'=>$class_id,
            ':year'=>$year['id'],
            ':term'=>$term['id'],
            ':category'=>$category_id,
            ':amount'=>$amount
        ]);
    }

    $success = "Fee structure saved successfully!";
}

if(isset($_POST['bulk_increase']) && $year && $term){

$percent = floatval($_POST['increase_percent']);

if($percent <= 0){
    $error = "Enter valid percentage.";
} else {

    $multiplier = 1 + ($percent / 100);

    $stmt = $conn->prepare("
        UPDATE fee_structure
        SET amount = amount * :multiplier
        WHERE academic_year_id = :year
        AND term_id = :term
    ");

    $stmt->execute([
        ':multiplier'=>$multiplier,
        ':year'=>$year['id'],
        ':term'=>$term['id']
    ]);

    $success = "Fees increased by {$percent}% successfully!";
}
}

?>

<!DOCTYPE html>
<html>
<head>
<title>Fee Setup</title>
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

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">
    <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

<h2>Hybrid Fee Setup</h2>
</div>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;">
<?php echo $error; ?>
</div>
<?php endif; ?>

<?php if($success): ?>
<div class="toast success-toast">
<?php echo $success; ?>
</div>
<?php endif; ?>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Use this page to define fee structures for the active academic year and term, either for an entire level or for a specific class override.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Saving fees or applying a bulk increase changes the current term setup immediately. Double-check the target level, class, and percentage before submitting.</div>
</div>

<div class="form-container">

<form method="POST" class="form-grid" id="feeSetupForm">

<div class="form-group">
<label>Select Level</label>
<select name="level_id" required>
<option value="">Choose Level</option>
<?php foreach($levels as $level): ?>
<option value="<?php echo $level['id']; ?>">
<?php echo $level['name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label>Select Class (Optional Override)</label>
<select name="class_id">
<option value="">No Override (Apply to whole Level)</option>
<?php foreach($classes as $class): ?>
<option value="<?php echo $class['id']; ?>">
<?php echo $class['level_name']." - ".$class['name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

</div>

<div class="table-card" style="margin-top:30px;">

<table>
<thead>
<tr>
<th>Category</th>
<th>Amount (GHS)</th>
</tr>
</thead>
<tbody>

<?php foreach($categories as $cat): ?>
<tr>
<td><?php echo $cat['name']; ?></td>
<td>
<input type="number" step="0.01"
name="amount[<?php echo $cat['id']; ?>]">
</td>
</tr>
<?php endforeach; ?>

</tbody>

<tfoot>
<tr style="background:#f3f4f6;font-weight:700;">
<td>Total</td>
<td>
<span id="totalFee">0.00</span>
</td>
</tr>
</tfoot>

</table>

<button type="submit" name="save_fee" class="submit-btn" style="margin-top:20px;">
&#128190; Save Fee Structure
</button>

</div>

</form>

<!-- ================= BULK INCREASE ================= -->

<div class="form-container" style="margin-top:50px;">

<h3>Bulk Fee Increase</h3>

<form method="POST" class="form-grid" id="bulkIncreaseForm">

<div class="form-group">
<label>Increase Percentage (%)</label>
<input type="number" step="0.01" name="increase_percent" required>
</div>

<div class="form-group">
<button type="submit" name="bulk_increase" class="submit-btn">
&#10003; Apply Increase
</button>
</div>

</form>

</div>

<!-- ================= FEE HISTORY ================= -->

<div class="table-card" style="margin-top:50px;">

<h3>Fee Structure History</h3>

<form method="GET" class="form-grid">

<div class="form-group">
<label>Academic Year</label>
<select name="history_year" required>
<option value="">Select Year</option>
<?php
$years = $conn->query("SELECT * FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach($years as $y):
?>
<option value="<?php echo $y['id']; ?>">
<?php echo $y['year_name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<label>Term</label>
<select name="history_term" required>
<option value="">Select Term</option>
<?php
$termsList = $conn->query("SELECT * FROM terms ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
foreach($termsList as $t):
?>
<option value="<?php echo $t['id']; ?>">
<?php echo $t['term_name']; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<button type="submit" class="submit-btn">&#128340; View History</button>
</div>

</form>

<?php
if(isset($_GET['history_year']) && isset($_GET['history_term'])){

$stmt = $conn->prepare("
SELECT fs.*, 
       levels.name as level_name,
       classes.name as class_name,
       fee_categories.name as category_name
FROM fee_structure fs
LEFT JOIN levels ON fs.level_id = levels.id
LEFT JOIN classes ON fs.class_id = classes.id
JOIN fee_categories ON fs.fee_category_id = fee_categories.id
WHERE fs.academic_year_id = :year
AND fs.term_id = :term
ORDER BY level_name, class_name
");

$stmt->execute([
':year'=>$_GET['history_year'],
':term'=>$_GET['history_term']
]);

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<table>
<thead>
<tr>
<th>Level</th>
<th>Class</th>
<th>Category</th>
<th>Amount</th>
</tr>
</thead>
<tbody>

<?php foreach($history as $h): ?>
<tr>
<td><?php echo $h['level_name']; ?></td>
<td><?php echo $h['class_name'] ?? 'Level Wide'; ?></td>
<td><?php echo $h['category_name']; ?></td>
<td>GHS <?php echo number_format($h['amount'],2); ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

<?php } ?>

</div>

<script>
const inputs = document.querySelectorAll("input[name^='amount']");

function calculateTotal() {
    let total = 0;

    inputs.forEach(input => {
        total += parseFloat(input.value) || 0;
    });

    document.getElementById("totalFee").innerText =
        total.toLocaleString(undefined, {minimumFractionDigits:2});
}

inputs.forEach(input => {
    input.addEventListener("input", calculateTotal);
});

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

const feeSetupForm = document.getElementById("feeSetupForm");
const bulkIncreaseForm = document.getElementById("bulkIncreaseForm");

if(feeSetupForm){
    feeSetupForm.addEventListener("submit", function(event){
        if(!window.confirm("Save this fee structure for the selected level or class in the active term?")){
            event.preventDefault();
        }
    });
}

if(bulkIncreaseForm){
    bulkIncreaseForm.addEventListener("submit", function(event){
        if(!window.confirm("Apply this bulk fee increase to all fee records in the active academic year and term?")){
            event.preventDefault();
        }
    });
}

</script>

</body>
</html>

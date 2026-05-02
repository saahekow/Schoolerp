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

$year = $conn->query("
SELECT * FROM academic_years 
WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

if(!$year){
    $error = "Activate an Academic Year first.";
}

/* ================= FETCH LEVELS ================= */

$levels = $conn->query("
SELECT * FROM levels
ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ================= SAVE SETTINGS ================= */

if(isset($_POST['save_settings']) && $year){

    $level_id = $_POST['level_id'];
    $min_avg  = floatval($_POST['min_average']);
    $max_fail = intval($_POST['max_failed_subjects']);
    $require_core = isset($_POST['require_core_pass']) ? 1 : 0;

    if($level_id == ""){
        $error = "Select a level.";
    }else{

        $stmt = $conn->prepare("
        INSERT INTO promotion_settings
        (level_id,min_average,max_failed_subjects,require_core_pass,status)
        VALUES(:level,:avg,:fail,:core,'active')
        ON DUPLICATE KEY UPDATE
        min_average = VALUES(min_average),
        max_failed_subjects = VALUES(max_failed_subjects),
        require_core_pass = VALUES(require_core_pass)
        ");

        $stmt->execute([
            ':level'=>$level_id,
            ':avg'=>$min_avg,
            ':fail'=>$max_fail,
            ':core'=>$require_core
        ]);

        $success = "Promotion rule saved successfully!";
    }
}

/* ================= LOAD SETTINGS ================= */

$settings = $conn->query("
SELECT ps.*,levels.name as level_name
FROM promotion_settings ps
JOIN levels ON ps.level_id = levels.id
ORDER BY levels.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
<title>Promotion Settings</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.form-box{
background:white;
padding:25px;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.checkbox{
transform:scale(1.2);
}

.notice-box,
.warning-box{
padding:16px 18px;
border-radius:10px;
margin:18px 0;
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
<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>
<h2>Promotion Rules Setup</h2>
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
<div>Set one promotion rule per level so the promotion dashboard can recommend whether students should be promoted or repeated automatically.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>If core subject pass is required, students with failed core subjects or no core results for the active academic year will stay on repeat until you change the rule.</div>
</div>

<!-- ================= FORM ================= -->

<div class="form-box">

<form method="POST" class="form-grid" id="ruleForm">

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
<label>Minimum Year Average (%)</label>
<input type="number" step="0.01" name="min_average" value="50" required>
</div>

<div class="form-group">
<label>Maximum Failed Subjects</label>
<input type="number" name="max_failed_subjects" value="2" required>
</div>

<div class="form-group">
<label>
<input type="checkbox" name="require_core_pass" class="checkbox">
Require Core Subjects Pass
</label>
</div>

<div class="form-group">
<button type="submit" name="save_settings" class="submit-btn">
&#128190; Save Promotion Rule
</button>
</div>

</form>

</div>

<!-- ================= CARD VIEW ================= -->

<div class="rules-container">

<h3>Existing Promotion Rules</h3>

<div class="rules-grid">

<?php if($settings): ?>

<?php foreach($settings as $set): ?>

<div class="rule-card">

<div class="rule-header">
<?php echo $set['level_name']; ?>
</div>

<div class="rule-body">

<div class="rule-item">
<span>Minimum Average</span>
<strong><?php echo $set['min_average']; ?>%</strong>
</div>

<div class="rule-item">
<span>Max Failed Subjects</span>
<strong><?php echo $set['max_failed_subjects']; ?></strong>
</div>

<div class="rule-item">
<span>Core Pass Required</span>

<?php
echo $set['require_core_pass']
? "<span class='status active'>Yes</span>"
: "<span class='status inactive'>No</span>";
?>

</div>

</div>

<div class="rule-footer">

<button class="edit-btn openEdit"
data-level="<?php echo $set['level_id']; ?>"
data-avg="<?php echo $set['min_average']; ?>"
data-fail="<?php echo $set['max_failed_subjects']; ?>"
data-core="<?php echo $set['require_core_pass']; ?>">
Edit Rule
</button>

</div>

</div>

<?php endforeach; ?>

<?php else: ?>

<p>No promotion rules configured yet.</p>

<?php endif; ?>

</div>

</div>

</div>


<!-- ================= EDIT MODAL ================= -->

<div class="modal-overlay" id="editModal">

<div class="modal-box">

<div class="modal-header">
<h3>Edit Promotion Rule</h3>
<span class="closeModal">&times;</span>
</div>

<div class="modal-content">

<form method="POST" id="editRuleForm">

<div class="form-group">
<label>Level</label>

<select name="level_id" id="editLevel">

<?php foreach($levels as $level): ?>

<option value="<?php echo $level['id']; ?>">
<?php echo $level['name']; ?>
</option>

<?php endforeach; ?>

</select>

</div>

<div class="form-group">
<label>Minimum Average</label>
<input type="number" step="0.01" name="min_average" id="editAvg">
</div>

<div class="form-group">
<label>Max Failed Subjects</label>
<input type="number" name="max_failed_subjects" id="editFail">
</div>

<div class="form-group">
<label>
<input type="checkbox" name="require_core_pass" id="editCore">
Require Core Subjects Pass
</label>
</div>

<button type="submit" name="save_settings" class="submit-btn">
&#128190; Update Rule
</button>

</form>

</div>

</div>

</div>

<script>

/* Sidebar Mobile */

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

mobileBtn.addEventListener("click",()=>{
sidebar.classList.toggle("active");
});

/* Edit Modal */

const modal = document.getElementById("editModal");

document.querySelectorAll(".openEdit").forEach(btn=>{

btn.addEventListener("click",function(){

document.getElementById("editLevel").value=this.dataset.level;
document.getElementById("editAvg").value=this.dataset.avg;
document.getElementById("editFail").value=this.dataset.fail;
document.getElementById("editCore").checked=this.dataset.core==1;

modal.classList.add("show");

});

});

document.querySelector(".closeModal").onclick=()=>{
modal.classList.remove("show");
};

window.onclick=(e)=>{
if(e.target===modal){
modal.classList.remove("show");
}
};

const ruleForm = document.getElementById("ruleForm");
const editRuleForm = document.getElementById("editRuleForm");

function confirmRuleSave(event){
const message =
"Save this promotion rule?\n\n" +
"This will change the automatic recommendation shown on the promotion dashboard for the selected level.";

if(!window.confirm(message)){
event.preventDefault();
}
}

if(ruleForm){
ruleForm.addEventListener("submit", confirmRuleSave);
}

if(editRuleForm){
editRuleForm.addEventListener("submit", confirmRuleSave);
}

</script>

</body>
</html>

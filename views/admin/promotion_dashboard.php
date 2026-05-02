<?php
session_start();
require_once "../../config/database.php";
require_once "../../include/promotion_engine.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = "";
$error   = "";

if (isset($_GET['success'])) {
    $success = "Promotion completed successfully.";
}

/* ================= ACTIVE YEAR ================= */
$year = $conn->query("
    SELECT * FROM academic_years 
    WHERE status='active'
")->fetch(PDO::FETCH_ASSOC);

if(!$year){
    die("Activate Academic Year first.");
}

/* ================= FETCH CLASSES ================= */
$classes = $conn->query("
    SELECT classes.*, levels.name as level_name
    FROM classes
    JOIN levels ON classes.level_id = levels.id
    ORDER BY classes.class_order
")->fetchAll(PDO::FETCH_ASSOC);

$students = [];
$missingResultsCount = 0;
$incompleteCoverageCount = 0;

$class_id = isset($_GET['class_id']) && $_GET['class_id'] !== '' ? intval($_GET['class_id']) :
            (isset($_POST['class_id']) ? intval($_POST['class_id']) : 0);

/* ================= LOAD STUDENTS ================= */
if($class_id > 0){
    $stmt = $conn->prepare("
        SELECT * FROM classes WHERE id=:id
    ");
    $stmt->execute([':id'=>$class_id]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$class) die("Invalid class.");

    /* Promotion Rule */
    $stmt = $conn->prepare("
        SELECT * FROM promotion_settings
        WHERE level_id=:level
    ");
    $stmt->execute([':level'=>$class['level_id']]);
    $rule = $stmt->fetch(PDO::FETCH_ASSOC);
    $requirements = getLevelPromotionRequirements($conn, (int)$class['level_id']);

    /* Load all active students in the selected class.
       Year performance is calculated per student so students without
       results are still visible in the dashboard. */
    $stmt = $conn->prepare("
        SELECT students.id,
               students.class_id,
               users.full_name,
               classes.name as current_class,
               levels.name as current_level
        FROM students
        JOIN users ON students.user_id = users.id
        JOIN classes ON students.class_id = classes.id
        JOIN levels ON classes.level_id = levels.id
        WHERE students.class_id = :class
        AND students.status = 'active'
        ORDER BY users.full_name ASC
    ");
    $stmt->execute([':class'=>$class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($students as &$student){
        $performance = calculateYearPerformance($conn, (int)$student['id'], (int)$year['id']);
        $eligibility = evaluatePromotionEligibility($rule, $performance, $requirements);

        $student['yearly_avg'] = $performance['average'] ?? null;
        $student['failed_count'] = $performance['failed_subjects'] ?? 0;
        $student['core_failed_count'] = $performance['failed_core_subjects'] ?? 0;
        $student['core_subject_count'] = $performance['core_subjects'] ?? 0;
        $student['total_subjects'] = $performance['total_subjects'] ?? 0;
        $student['has_results'] = $performance !== null;
        $student['expected_subject_count'] = $requirements['total_subjects'] ?? 0;
        $student['results_complete'] =
            $performance !== null &&
            (int)$student['total_subjects'] >= (int)$student['expected_subject_count'];
        $student['system'] = $eligibility['decision'];
        $student['system_reason'] = $eligibility['reason'];
    }
    unset($student);

    $missingResultsCount = count(array_filter($students, function($student){
        return empty($student['has_results']);
    }));

    $incompleteCoverageCount = count(array_filter($students, function($student){
        return !empty($student['has_results']) && empty($student['results_complete']);
    }));

    /* Promotion history for selected class (current year) */
    $historyStmt = $conn->prepare(" 
        SELECT ph.*, u.full_name,
               c1.name AS from_class, c2.name AS to_class,
               ay.year_name
        FROM promotion_history ph
        JOIN students s ON ph.student_id = s.id
        JOIN users u ON s.user_id = u.id
        JOIN classes c1 ON ph.from_class_id = c1.id
        JOIN classes c2 ON ph.to_class_id = c2.id
        JOIN academic_years ay ON ph.academic_year_id = ay.id
        WHERE ph.academic_year_id = :year_id
          AND (ph.from_class_id = :class_id OR ph.to_class_id = :class_id)
        ORDER BY ph.id DESC
        LIMIT 20
    ");
    $historyStmt->execute([':year_id' => $year['id'], ':class_id' => $class_id]);
    $promotion_history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
}


/* ================= APPLY PROMOTION ================= */
if(isset($_POST['apply_promotion'])){

    try{

        $conn->beginTransaction();

        foreach($_POST['decision'] as $student_id => $decision){

            $student_id = intval($student_id);
            $decision   = ($decision === "Promote") ? "Promote" : "Repeat";

            /* Prevent double promotion */
            $check = $conn->prepare("
                SELECT id FROM promotion_history
                WHERE student_id = :student
                AND academic_year_id = :year
            ");
            $check->execute([
                ':student'=>$student_id,
                ':year'=>$year['id']
            ]);

            if($check->rowCount() > 0){
                continue;
            }

            /* Get current class and order before applying the admin decision. */
            $stmt = $conn->prepare("
                SELECT students.class_id,
                       classes.class_order
                FROM students
                JOIN classes ON students.class_id = classes.id
                WHERE students.id = :id
            ");
            $stmt->execute([':id'=>$student_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if(!$data) continue;

            $from_class = $data['class_id'];
            $order      = $data['class_order'];

            $to_class = $from_class;
            $status   = "repeated";
            $avgScore = null;

            $performance = calculateYearPerformance($conn, $student_id, (int)$year['id']);

            if($performance){
                $avgScore = $performance['average'];
            }

            if($decision == "Promote"){

                /* Find next class globally by order (handles non-consecutive class_order) */
                $next = $conn->prepare("
                    SELECT id FROM classes
                    WHERE class_order > :order
                    ORDER BY class_order ASC
                    LIMIT 1
                ");
                $next->execute([
                    ':order'=>$order
                ]);

                $nextClass = $next->fetch(PDO::FETCH_ASSOC);

                if($nextClass){

                    $to_class = $nextClass['id'];
                    $status   = "promoted";

                    $update = $conn->prepare("
                        UPDATE students
                        SET class_id = :new_class,
                            status = 'active',
                            promotion_status = 'promoted',
                            graduated = 0
                        WHERE id = :student
                    ");
                    $update->execute([
                        ':new_class'=>$to_class,
                        ':student'=>$student_id
                    ]);

                } else {

                    /* Graduation (Last class reached) */
                    $status = "graduated";

                    $graduate = $conn->prepare("
                        UPDATE students
                        SET status = 'graduated',
                            promotion_status = 'graduated',
                            graduated = 1
                        WHERE id = :student
                    ");
                    $graduate->execute([
                        ':student'=>$student_id
                    ]);
                }
            } else {

                $repeat = $conn->prepare("
                    UPDATE students
                    SET status = 'active',
                        promotion_status = 'repeated',
                        graduated = 0
                    WHERE id = :student
                ");
                $repeat->execute([
                    ':student'=>$student_id
                ]);
            }

            /* Log Promotion */
            $log = $conn->prepare("
                INSERT INTO promotion_history
                (student_id, from_class_id, to_class_id,
                 academic_year_id, promoted_by, status, avg_score)
                VALUES
                (:student,:from,:to,:year,:admin,:status,:avg_score)
            ");

            $log->execute([
                ':student'=>$student_id,
                ':from'=>$from_class,
                ':to'=>$to_class,
                ':year'=>$year['id'],
                ':admin'=>$_SESSION['user_id'],
                ':status'=>$status,
                ':avg_score'=>$avgScore
            ]);
        }

        $conn->commit();
        // Redirect to refresh class list and show updated promotion results
        header("Location: promotion_dashboard.php?class_id=" . intval($class_id) . "&success=1");
        exit;

    } catch(Exception $e){

        $conn->rollBack();
        $error = "Promotion failed. No changes were made.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Promotion Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.page-wrapper{
    padding:30px;
}

.section-card{
    background:#ffffff;
    padding:25px;
    border-radius:12px;
    box-shadow:0 8px 20px rgba(0,0,0,0.05);
    margin-bottom:25px;
}

.section-title{
    font-size:20px;
    font-weight:600;
    margin-bottom:15px;
}

select{
    padding:8px 12px;
    border-radius:6px;
    border:1px solid #d1d5db;
}

.submit-btn{
    background:#2563eb;
    color:white;
    padding:10px 18px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:500;
}

.submit-btn:hover{
    background:#1e40af;
}

.table-container{
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#111827;
    color:white;
    padding:14px;
    text-align:left;
    font-size:14px;
}

td{
    padding:14px;
    border-bottom:1px solid #f1f5f9;
    font-size:14px;
}

tr:hover{
    background:#f9fafb;
}

.badge{
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.badge-promote{
    background:#dcfce7;
    color:#166534;
}

.badge-repeat{
    background:#fee2e2;
    color:#991b1b;
}

.badge-graduate{
    background:#dbeafe;
    color:#1e3a8a;
}

.top-stats{
    display:flex;
    gap:20px;
    margin-bottom:20px;
}

.stat-box{
    flex:1;
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.stat-box h4{
    font-size:13px;
    color:#6b7280;
    margin-bottom:5px;
}

.stat-box p{
    font-size:20px;
    font-weight:700;
}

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
<div class="page-wrapper">

<div class="topbar">
    <button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>
    <h2>Promotion Dashboard</h2>
    <a href="promotion_history.php" class="submit-btn" style="margin-left:auto; font-size:13px; padding:6px 10px;">&#128214; View full promotion history</a>
</div>

<?php if($success): ?>
<div class="toast success-toast"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="toast" style="background:#ef4444;color:white;">
<?php echo $error; ?>
</div>
<?php endif; ?>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Load a class to review the system recommendation for each student, then adjust any override before applying promotion for the active academic year.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Applying promotion updates student records immediately and each student can only be processed once per academic year, so review overrides carefully before you submit.</div>
</div>

<!-- SELECT CLASS -->
<div class="section-card">

<div class="section-title">Select Class</div>

<form method="GET">
<select name="class_id" required>
<option value="">Choose Class</option>
<?php foreach($classes as $c): ?>
<option value="<?php echo $c['id']; ?>"
<?php if(isset($_GET['class_id']) && $_GET['class_id']==$c['id']) echo "selected"; ?>>
<?php echo $c['level_name']." - ".$c['name']; ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit" class="submit-btn" style="margin-left:10px;">
&#128194; Load Students
</button>
</form>

</div>

<?php if(isset($rule) && $rule): ?>
<div class="section-card">
    <div class="section-title">Promotion Rule</div>
    <p>Minimum Average: <strong><?php echo htmlspecialchars($rule['min_average']); ?></strong></p>
    <p>Maximum Failed Subjects: <strong><?php echo htmlspecialchars($rule['max_failed_subjects']); ?></strong></p>
    <p>Core Subjects Pass Required: <strong><?php echo !empty($rule['require_core_pass']) ? 'Yes' : 'No'; ?></strong></p>
    <p>When promoted, student goes to the next class in order; if already in top class, student is marked as graduated.</p>
</div>
<?php endif; ?>

<?php if($class_id > 0 && empty($rule)): ?>
<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>No promotion rule has been configured for this level yet. Students will stay on repeat by default until you save a rule in Promotion Settings.</div>
</div>
<?php endif; ?>

<?php if(!empty($students)): ?>

<?php if($missingResultsCount > 0): ?>
<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div><?php echo $missingResultsCount; ?> student<?php echo $missingResultsCount > 1 ? 's have' : ' has'; ?> no results for the active academic year. They will remain on repeat unless you intentionally override them.</div>
</div>
<?php endif; ?>

<?php if($incompleteCoverageCount > 0): ?>
<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div><?php echo $incompleteCoverageCount; ?> student<?php echo $incompleteCoverageCount > 1 ? 's have' : ' has'; ?> incomplete subject results for this level. The system will recommend repeat until all required subjects are recorded, but the final apply step still follows the admin decision.</div>
</div>
<?php endif; ?>

<!-- STATS -->
<div class="top-stats">

<div class="stat-box">
<h4>Total Students</h4>
<p><?php echo count($students); ?></p>
</div>

<div class="stat-box">
<h4>System Promote</h4>
<p>
<?php
echo count(array_filter($students,function($s){
    return $s['system']=="Promote";
}));
?>
</p>
</div>

<div class="stat-box">
<h4>System Repeat</h4>
<p>
<?php
echo count(array_filter($students,function($s){
    return $s['system']=="Repeat";
}));
?>
</p>
</div>

</div>

<form method="POST" id="promotionForm">
<input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_id); ?>">

<div class="section-card">

<div class="section-title">Promotion Decisions</div>

<div class="table-container">

<table>
<thead>
<tr>
<th>#</th>
<th>Student</th>
<th>Level / Class</th>
<th>Year Avg</th>
<th>Failed</th>
<th>Subjects</th>
<th>System</th>
<th>Override</th>
</tr>
</thead>

<tbody>

<?php $count = 1; ?>
<?php foreach($students as $student): ?>

<tr>
<td><?php echo $count++; ?></td>

<td><?php echo $student['full_name']; ?></td>

<td><?php echo htmlspecialchars($student['current_level'] . ' / ' . $student['current_class']); ?></td>

<td>
<?php echo $student['has_results'] ? number_format((float)$student['yearly_avg'],2) : 'N/A'; ?>
</td>

<td>
<?php echo $student['has_results'] ? (int)$student['failed_count'] : '-'; ?>
</td>

<td>
<?php
if($student['has_results']){
    echo (int)$student['total_subjects'] . ' / ' . (int)$student['expected_subject_count'];
} else {
    echo '0 / ' . (int)$student['expected_subject_count'];
}
?>
</td>

<td>
<?php if($student['system']=="Promote"): ?>
<span class="badge badge-promote">Promote</span>
<?php else: ?>
<span class="badge badge-repeat">Repeat</span>
<?php endif; ?>
<div style="margin-top:6px; font-size:12px; color:#6b7280;">
<?php echo htmlspecialchars($student['system_reason']); ?>
</div>
</td>

<td>
<select name="decision[<?php echo $student['id']; ?>]">
<option value="Promote"
<?php if($student['system']=="Promote") echo "selected"; ?>>
Promote
</option>

<option value="Repeat"
<?php if($student['system']=="Repeat") echo "selected"; ?>>
Repeat
</option>
</select>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>

</div>

<br>

<button type="submit" name="apply_promotion" class="submit-btn">
&#10003; Apply Promotion
</button>

</div>

</form>

<?php if(!empty($promotion_history)): ?>
<div class="section-card" style="margin-top:20px;">
    <div class="section-title">Recent Promotion History</div>
    <div class="table-container">
    <table>
        <thead>
        <tr>
            <th>Student</th>
            <th>From Class</th>
            <th>To Class</th>
            <th>Status</th>
            <th>Year</th>
            <th>Date</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach($promotion_history as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td><?php echo htmlspecialchars($row['from_class']); ?></td>
            <td><?php echo htmlspecialchars($row['to_class']); ?></td>
            <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
            <td><?php echo htmlspecialchars($row['year_name']); ?></td>
            <td><?php echo htmlspecialchars($row['promoted_at']); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

</div>
</div>

<script>
const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");
const mobileOverlay = document.getElementById("mobileOverlay");

function toggleMobileSidebar() {
    sidebar.classList.toggle("active");
    if(mobileOverlay) mobileOverlay.classList.toggle("active");
}

if(mobileBtn){
    mobileBtn.addEventListener("click", toggleMobileSidebar);
}

if(mobileOverlay){
    mobileOverlay.addEventListener("click", function(){
        sidebar.classList.remove("active");
        mobileOverlay.classList.remove("active");
    });
}

// Hide sidebar if clicking outside of it
document.addEventListener("click", function(event){
    const target = event.target;
    if(!sidebar.contains(target) && mobileBtn && !mobileBtn.contains(target)){
        if(sidebar.classList.contains("active")){
            sidebar.classList.remove("active");
            if(mobileOverlay) mobileOverlay.classList.remove("active");
        }
    }
});

const promotionForm = document.getElementById("promotionForm");

if(promotionForm){
    promotionForm.addEventListener("submit", function(event){
        const decisions = Array.from(
            promotionForm.querySelectorAll('select[name^="decision["]')
        );

        const promoteCount = decisions.filter(select => select.value === "Promote").length;
        const repeatCount = decisions.filter(select => select.value === "Repeat").length;

        const message =
            "You are about to apply promotion decisions for " + decisions.length + " student(s).\n\n" +
            "Promote: " + promoteCount + "\n" +
            "Repeat: " + repeatCount + "\n\n" +
            "This updates student records and promotion history for the active academic year. Continue?";

        if(!window.confirm(message)){
            event.preventDefault();
        }
    });
}
</script>

</body>
</html>

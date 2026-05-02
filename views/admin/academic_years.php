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
$error = "";

// CREATE NEW ACADEMIC YEAR
if(isset($_POST['add_year'])){
    $year_name = trim($_POST['year_name']);

    if(!empty($year_name)){

        // Prevent duplicate year
        $check = $conn->prepare("SELECT id FROM academic_years WHERE year_name = :year_name");
        $check->execute([':year_name' => $year_name]);

        if($check->rowCount() > 0){
            $error = "Academic Year already exists!";
        } else {

            // Insert year
            $stmt = $conn->prepare("INSERT INTO academic_years (year_name) VALUES (:year_name)");
            $stmt->execute([':year_name' => $year_name]);

            $year_id = $conn->lastInsertId();

            // Auto-create 3 terms
            $terms = ["Term 1", "Term 2", "Term 3"];

            foreach($terms as $term){
                $stmt = $conn->prepare("INSERT INTO terms (academic_year_id, term_name) 
                                        VALUES (:year_id, :term_name)");
                $stmt->execute([
                    ':year_id' => $year_id,
                    ':term_name' => $term
                ]);
            }

            $success = "Academic Year Created Successfully!";
        }
    }
}

// SET ACTIVE YEAR
if(isset($_GET['activate'])){
    $id = $_GET['activate'];

    // Deactivate all
    $conn->query("UPDATE academic_years SET status='inactive'");

    // Activate selected
    $stmt = $conn->prepare("UPDATE academic_years SET status='active' WHERE id=:id");
    $stmt->execute([':id' => $id]);

    header("Location: academic_years.php");
    exit();
}

// FETCH YEARS + COUNT TERMS
$years = $conn->query("
    SELECT academic_years.*, 
    (SELECT COUNT(*) FROM terms WHERE terms.academic_year_id = academic_years.id) as total_terms
    FROM academic_years
    ORDER BY academic_years.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Academic Years</title>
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

        <h2>Academic Year Management</h2>
    </div>

    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> 
        <span> / </span> 
        <span>Academic Years</span>
    </div>

    <?php if(!empty($error)): ?>
        <div class="toast" style="background:#ef4444;color:white;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($success)): ?>
        <div class="toast success-toast">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="notice-box">
        <div class="notice-title">Prompt Message</div>
        <div>Create a new academic year here, then activate the correct year before working with terms, exams, fees, or promotions.</div>
    </div>

    <div class="warning-box">
        <div class="notice-title">Warning Message</div>
        <div>Changing the active academic year affects the whole admin workflow. Make sure the school is ready to switch before you activate another year.</div>
    </div>

    <!-- Add Year -->
    <div class="form-container">
        <form method="POST" class="form-grid" id="academicYearForm">

            <div class="form-group">
                <label>Academic Year (Example: 2025/2026)</label>
                <input type="text" name="year_name" required>
            </div>

            <div class="form-group">
                <button type="submit" name="add_year" class="submit-btn">
                    &#10003; Create Academic Year
                </button>
            </div>

        </form>
    </div>

    <!-- Year Table -->
    <div class="table-card" style="margin-top:30px;">
        <table>
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Terms</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach($years as $year): ?>
                <tr>
                    <td><?php echo $year['year_name']; ?></td>

                    <td><?php echo $year['total_terms']; ?> Terms</td>

                    <td>
                        <span class="status <?php echo $year['status']; ?>">
                            <?php echo ucfirst($year['status']); ?>
                        </span>
                    </td>

                    <td class="action-buttons">

                        <a href="terms.php?year_id=<?php echo $year['id']; ?>" 
                           class="view-btn" title="Manage Terms">
                           <i class="fas fa-layer-group"></i>
                        </a>

                        <?php if($year['status'] == 'inactive'): ?>
                            <a href="academic_years.php?activate=<?php echo $year['id']; ?>" 
                               class="edit-btn"
                               onclick="return confirm('Set this as active academic year?')"
                               title="Set Active">
                               <i class="fas fa-check-circle"></i>
                            </a>
                        <?php else: ?>
                            <span style="color:green;font-weight:600;">Active</span>
                        <?php endif; ?>

                    </td>
                </tr>
                <?php endforeach; ?>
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

const academicYearForm = document.getElementById("academicYearForm");

if(academicYearForm){
    academicYearForm.addEventListener("submit", function(event){
        if(!window.confirm("Create this academic year and automatically generate its three default terms?")){
            event.preventDefault();
        }
    });
}
</script>

</body>
</html>

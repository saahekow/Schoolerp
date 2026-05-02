<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

if(!isset($_GET['year_id'])){
    header("Location: academic_years.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$year_id = $_GET['year_id'];
$success = "";

// Get Academic Year Info
$stmt = $conn->prepare("SELECT * FROM academic_years WHERE id=:id");
$stmt->execute([':id' => $year_id]);
$academic_year = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$academic_year){
    header("Location: academic_years.php");
    exit();
}

// ACTIVATE TERM
if(isset($_GET['activate'])){

    $term_id = $_GET['activate'];

    // Only allow activation if academic year is active
    if($academic_year['status'] == 'active'){

        // Deactivate all terms for this year
        $stmt = $conn->prepare("UPDATE terms SET status='inactive' WHERE academic_year_id=:year_id");
        $stmt->execute([':year_id' => $year_id]);

        // Activate selected term
        $stmt = $conn->prepare("UPDATE terms SET status='active' WHERE id=:id");
        $stmt->execute([':id' => $term_id]);

        header("Location: terms.php?year_id=".$year_id);
        exit();

    } else {
        $success = "Cannot activate term. Academic Year must be active first.";
    }
}

// Fetch Terms for This Academic Year Only
$stmt = $conn->prepare("
    SELECT * FROM terms 
    WHERE academic_year_id = :year_id
    ORDER BY id ASC
");
$stmt->execute([':year_id' => $year_id]);
$terms = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Terms Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

    <div class="topbar">
        <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

        <h2>Terms - <?php echo $academic_year['year_name']; ?></h2>
        <a href="academic_years.php" class="view-btn">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <span> / </span>
        <a href="academic_years.php">Academic Years</a>
        <span> / </span>
        <span>Terms</span>
    </div>

    <?php if(!empty($success)): ?>
        <div class="toast success-toast"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="table-card">

        <table>
            <thead>
                <tr>
                    <th>Term Name</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach($terms as $term): ?>
                <tr>

                    <td><?php echo $term['term_name']; ?></td>

                    <td>
                        <span class="status <?php echo $term['status']; ?>">
                            <?php echo ucfirst($term['status']); ?>
                        </span>
                    </td>

                    <td>
                        <?php if($term['status'] == 'inactive'): ?>

                            <?php if($academic_year['status'] == 'active'): ?>
                                <a href="terms.php?year_id=<?php echo $year_id; ?>&activate=<?php echo $term['id']; ?>"
                                   class="edit-btn"
                                   onclick="return confirm('Activate this term?')">
                                   Activate
                                </a>
                            <?php else: ?>
                                <span style="color:#9ca3af;">Year Inactive</span>
                            <?php endif; ?>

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
</script>

</body>
</html>

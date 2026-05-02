<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* Soft Delete */
if(isset($_GET['delete'])){
    $id = $_GET['delete'];

    $stmt = $conn->prepare("UPDATE teachers SET deleted_at = NOW() WHERE id=:id");
    $stmt->execute([':id'=>$id]);

    header("Location: teachers.php?deleted=1");
    exit();
}

/* Fetch Teachers */
$teachers = $conn->query("
    SELECT teachers.*, users.full_name, users.email
    FROM teachers
    JOIN users ON teachers.user_id = users.id
    WHERE teachers.deleted_at IS NULL
    ORDER BY teachers.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Teachers Management</title>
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

    <div>
        <h2>Teachers Management</h2>
        <small class="sub-text">Manage all teaching staff</small>
    </div>

    <a href="add_teacher.php" class="add-btn">
        <i class="fas fa-plus"></i> Add Teacher
    </a>
</div>

<?php if(isset($_GET['deleted'])): ?>
<div class="toast success-toast">
    Teacher deleted successfully!
</div>
<?php endif; ?>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Review teacher records here before editing assignments, profiles, or employment status.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>Deleting a teacher here performs a soft delete. Confirm the staff record should be removed from the active teacher list before continuing.</div>
</div>

<div class="table-card">

    <!-- FILTER BAR -->
    <div class="filter-bar">

        <div class="filter-left">
            <input type="text" id="searchInput" placeholder="Search teacher...">

            <select id="statusFilter">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>

        <div class="filter-right">
            Total: <?php echo count($teachers); ?>
        </div>

    </div>

    <div style="overflow-x:auto;">
    <table id="teacherTable">
        <thead>
            <tr>
                <th>Photo</th>
                <th>Employee ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Qualification</th>
                <th>Status</th>
                <th style="text-align:center;">Action</th>
            </tr>
        </thead>
        <tbody>

        <?php if(count($teachers) > 0): ?>
        <?php foreach($teachers as $teacher): ?>
        <tr data-status="<?php echo $teacher['status']; ?>">

            <td>
                <?php if($teacher['photo']): ?>
                    <img src="../../assets/uploads/<?php echo $teacher['photo']; ?>" class="student-img">
                <?php else: ?>
                    <div class="avatar">
                        <?php echo strtoupper(substr($teacher['full_name'],0,1)); ?>
                    </div>
                <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($teacher['employee_id']); ?></td>

            <td style="font-weight:600;">
                <?php echo htmlspecialchars($teacher['full_name']); ?>
            </td>

            <td><?php echo htmlspecialchars($teacher['email']); ?></td>

            <td><?php echo htmlspecialchars($teacher['qualification']); ?></td>

            <td>
                <span class="status <?php echo $teacher['status']; ?>">
                    <?php echo ucfirst($teacher['status']); ?>
                </span>
            </td>

            <td style="text-align:center;">

                <button class="view-btn openModal"
                    data-name="<?php echo htmlspecialchars($teacher['full_name']); ?>"
                    data-id="<?php echo htmlspecialchars($teacher['employee_id']); ?>"
                    data-email="<?php echo htmlspecialchars($teacher['email']); ?>"
                    data-qualification="<?php echo htmlspecialchars($teacher['qualification']); ?>"
                    data-status="<?php echo ucfirst($teacher['status']); ?>">
                    <i class="fas fa-eye"></i>
                </button>

                <a href="edit_teacher.php?id=<?php echo $teacher['id']; ?>" 
                   class="edit-btn">
                   <i class="fas fa-edit"></i>
                </a>

                <a href="teachers.php?delete=<?php echo $teacher['id']; ?>"
                   class="delete-btn">
                   <i class="fas fa-trash"></i>
                </a>

            </td>

        </tr>
        <?php endforeach; ?>
        <?php endif; ?>

        </tbody>
    </table>
    </div>

</div>

</div>

<!-- MODAL -->
<div class="modal-overlay" id="teacherModal">
    <div class="modal-box">

        <div class="modal-header">
            <h3>Teacher Profile</h3>
            <span class="closeModal">&times;</span>
        </div>

        <div class="modal-content">
            <div class="modal-avatar" id="modalAvatar"></div>

            <div class="modal-info">
                <p><strong>Name:</strong> <span id="modalName"></span></p>
                <p><strong>Employee ID:</strong> <span id="modalId"></span></p>
                <p><strong>Email:</strong> <span id="modalEmail"></span></p>
                <p><strong>Qualification:</strong> <span id="modalQualification"></span></p>
                <p><strong>Status:</strong> <span id="modalStatus"></span></p>
            </div>
        </div>

    </div>
</div>

<script>
/* Search */
document.getElementById("searchInput").addEventListener("keyup", function() {
    let value = this.value.toLowerCase();
    document.querySelectorAll("#teacherTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
    });
});

/* Status Filter */
document.getElementById("statusFilter").addEventListener("change", function() {
    let selected = this.value;
    document.querySelectorAll("#teacherTable tbody tr").forEach(row => {
        if(!selected){
            row.style.display = "";
        } else {
            row.style.display = row.dataset.status === selected ? "" : "none";
        }
    });
});

/* Modal */
const modal = document.getElementById("teacherModal");

document.querySelectorAll(".openModal").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("modalName").innerText = this.dataset.name;
        document.getElementById("modalId").innerText = this.dataset.id;
        document.getElementById("modalEmail").innerText = this.dataset.email;
        document.getElementById("modalQualification").innerText = this.dataset.qualification;
        document.getElementById("modalStatus").innerText = this.dataset.status;
        document.getElementById("modalAvatar").innerText = this.dataset.name.charAt(0);
        modal.classList.add("show");
    });
});

document.querySelector(".closeModal").addEventListener("click", function(){
    modal.classList.remove("show");
});

window.addEventListener("click", function(e){
    if(e.target === modal){
        modal.classList.remove("show");
    }
});

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

document.querySelectorAll(".delete-btn").forEach(link => {
    link.addEventListener("click", function(event){
        if(!window.confirm("Soft delete this teacher from the active staff list?")){
            event.preventDefault();
        }
    });
});


</script>

</body>
</html>

<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: teachers.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT teachers.*, users.full_name, users.email
    FROM teachers
    JOIN users ON teachers.user_id = users.id
    WHERE teachers.id = :id
");

$stmt->execute([':id'=>$id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$teacher){
    header("Location: teachers.php");
    exit();
}

if(isset($_POST['update_teacher'])){

    $photo_name = $teacher['photo'];

if(!empty($_FILES['photo']['name'])){
    $photo_name = time()."_".$_FILES['photo']['name'];
    move_uploaded_file($_FILES['photo']['tmp_name'],
    "../../assets/uploads/".$photo_name);
}

    // Update users table
    $stmt = $conn->prepare("
        UPDATE users 
        SET full_name=:name, email=:email
        WHERE id=:user_id
    ");

    $stmt->execute([
        ':name'=>$_POST['full_name'],
        ':email'=>$_POST['email'],
        ':user_id'=>$teacher['user_id']
    ]);

    // Update teachers table
    $stmt = $conn->prepare("
        UPDATE teachers SET
        phone=:phone,
        gender=:gender,
        date_of_birth=:dob,
        qualification=:qualification,
        address=:address,
        status=:status
        photo=:photo
        WHERE id=:id
    ");

    $stmt->execute([
        ':phone'=>$_POST['phone'],
        ':gender'=>$_POST['gender'],
        ':dob'=>$_POST['dob'],
        ':qualification'=>$_POST['qualification'],
        ':address'=>$_POST['address'],
        ':status'=>$_POST['status'],
        ':photo'=>$photo_name,
        ':id'=>$id
    ]);

    header("Location: view_teacher.php?id=".$id);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Teacher</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<h2>Edit Teacher</h2>

<div class="form-container">

<form method="POST">

<div class="form-grid">

<div class="form-group">
<label>Full Name</label>
<input type="text" name="full_name" 
value="<?php echo $teacher['full_name']; ?>" required>
</div>

<div class="form-group">
<label>Email</label>
<input type="email" name="email"
value="<?php echo $teacher['email']; ?>" required>
</div>

<div class="form-group">
<label>Phone</label>
<input type="text" name="phone"
value="<?php echo $teacher['phone']; ?>">
</div>

<div class="form-group">
<label>Date of Birth</label>
<input type="date" name="dob"
value="<?php echo $teacher['date_of_birth']; ?>">
</div>

<div class="form-group">
<label>Gender</label>
<select name="gender">
<option value="male" <?php if($teacher['gender']=='male') echo 'selected'; ?>>Male</option>
<option value="female" <?php if($teacher['gender']=='female') echo 'selected'; ?>>Female</option>
</select>
</div>

<div class="form-group">
<label>Qualification</label>
<input type="text" name="qualification"
value="<?php echo $teacher['qualification']; ?>">
</div>

<div class="form-group">
<label>Status</label>
<select name="status">
<option value="active" <?php if($teacher['status']=='active') echo 'selected'; ?>>Active</option>
<option value="inactive" <?php if($teacher['status']=='inactive') echo 'selected'; ?>>Inactive</option>
</select>
</div>

<div class="form-group full-width">
<label>Address</label>
<textarea name="address"><?php echo $teacher['address']; ?></textarea>
</div>

<div class="form-group full-width">
<label>Change Photo</label>
<input type="file" name="photo" id="photoInput">
<img id="previewImage" class="preview-img"
<?php if($teacher['photo']): ?>
src="../../assets/uploads/<?php echo $teacher['photo']; ?>" 
style="display:block;"
<?php endif; ?>>
</div>

</div>

<button type="submit" name="update_teacher" class="submit-btn">
&#128190; Update Teacher
</button>

</form>

</div>

</div>

<script>
document.getElementById("photoInput").addEventListener("change", function(e){
    const reader = new FileReader();
    reader.onload = function(){
        document.getElementById("previewImage").src = reader.result;
        document.getElementById("previewImage").style.display = "block";
    }
    reader.readAsDataURL(e.target.files[0]);
});

const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}
s
</script>

</body>
</html>

<?php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/database.php";

$db = new Database();
$conn = $db->connect();

// Get active academic year and term
$activeYear = $conn->query("SELECT * FROM academic_years WHERE status='active'")->fetch(PDO::FETCH_ASSOC);
$activeTerm = $conn->query("SELECT * FROM terms WHERE status='active'")->fetch(PDO::FETCH_ASSOC);

// Get all students with their class information
$students = $conn->query("
    SELECT students.id,
           users.full_name,
           students.admission_number,
           classes.name as class_name,
           levels.name as level_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    JOIN levels ON classes.level_id = levels.id
    WHERE students.status = 'active'
    ORDER BY levels.name, classes.name, users.full_name
")->fetchAll(PDO::FETCH_ASSOC);

// Get all terms
$terms = $conn->query("SELECT * FROM terms ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$message = '';
if(isset($_POST['generate_report'])) {
    $student_id = $_POST['student_id'];
    $term_id = $_POST['term_id'];

    if($student_id && $term_id) {
        // Redirect to the report card generation
        header("Location: report_card.php?student_id=$student_id&term_id=$term_id");
        exit();
    } else {
        $message = "Please select both student and term.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Report Card - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    <style>
        .student-info {
            background: #f8fafc;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border-left: 4px solid #2563eb;
        }

        .student-info strong {
            color: #1e40af;
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
    </style>
    </style>
</head>
<body>
    <?php include '../../include/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>
            <h2><i class="fas fa-file-pdf"></i> Generate Report Card</h2>
            <div class="user-info">
                <button class="theme-btn" onclick="toggleTheme()">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>

        <div class="form-container">
            <?php if($message): ?>
                <div class="message error"><?php echo $message; ?></div>
            <?php endif; ?>

            <p style="text-align: center; color: var(--gray); margin-bottom: 30px;">
                Create and print individual student report cards
            </p>

            <form method="POST">
                <div class="form-group">
                    <label for="student_id"><i class="fas fa-user-graduate"></i> Select Student</label>
                    <select name="student_id" id="student_id" required onchange="showStudentInfo()">
                        <option value="">Choose a student...</option>
                        <?php
                        $current_level = '';
                        foreach($students as $student):
                            if($current_level != $student['level_name']):
                                if($current_level != '') echo '</optgroup>';
                                echo '<optgroup label="'.$student['level_name'].'">';
                                $current_level = $student['level_name'];
                            endif;
                        ?>
                            <option value="<?php echo $student['id']; ?>" data-class="<?php echo $student['class_name']; ?>" data-admission="<?php echo $student['admission_number']; ?>">
                                <?php echo $student['full_name'] . ' (' . $student['admission_number'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div id="student-info" class="student-info" style="display: none;">
                    <strong>Student Information:</strong><br>
                    <span id="student-details"></span>
                </div>

                <div class="form-group">
                    <label for="term_id"><i class="fas fa-calendar"></i> Select Term</label>
                    <select name="term_id" id="term_id" required>
                        <option value="">Choose a term...</option>
                        <?php foreach($terms as $term): ?>
                            <option value="<?php echo $term['id']; ?>" <?php echo ($activeTerm && $term['id'] == $activeTerm['id']) ? 'selected' : ''; ?>>
                                <?php echo $term['term_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" name="generate_report" class="submit-btn">
                    <i class="fas fa-print"></i> Generate & Print Report Card
                </button>
            </form>
        </div>
    </div>

    <script>
        function showStudentInfo() {
            const select = document.getElementById('student_id');
            const infoDiv = document.getElementById('student-info');
            const detailsSpan = document.getElementById('student-details');

            if(select.value) {
                const option = select.options[select.selectedIndex];
                const className = option.getAttribute('data-class');
                const admissionNo = option.getAttribute('data-admission');

                detailsSpan.innerHTML = `
                    Class: ${className}<br>
                    Admission No: ${admissionNo}
                `;
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        }

        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const themeBtn = document.querySelector('.theme-btn i');
            if(document.body.classList.contains('dark-mode')) {
                themeBtn.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            } else {
                themeBtn.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            }
        }

        // Mobile menu toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Load saved theme
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.querySelector('.theme-btn i').className = 'fas fa-sun';
        }
    </script>
</body>
</html>
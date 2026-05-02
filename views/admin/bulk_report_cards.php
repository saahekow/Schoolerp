<?php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/report_card_helper.php";

$db = new Database();
$conn = $db->connect();

// Get active academic year and term
$activeYear = $conn->query("SELECT * FROM academic_years WHERE status='active'")->fetch(PDO::FETCH_ASSOC);
$activeTerm = $conn->query("SELECT * FROM terms WHERE status='active'")->fetch(PDO::FETCH_ASSOC);

// Get all classes with student counts
$classes = $conn->query("
    SELECT classes.id,
           classes.name as class_name,
           levels.name as level_name,
           COUNT(students.id) as student_count
    FROM classes
    JOIN levels ON classes.level_id = levels.id
    LEFT JOIN students ON students.class_id = classes.id AND students.status = 'active'
    GROUP BY classes.id, classes.name, levels.name
    HAVING student_count > 0
    ORDER BY levels.name, classes.name
")->fetchAll(PDO::FETCH_ASSOC);

// Get all terms
$terms = $conn->query("SELECT * FROM terms ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$message = '';
$success = false;

// Direct download zip action
if(isset($_GET['download_zip']) && isset($_GET['class_id']) && isset($_GET['term_id'])) {
    $class_id = (int)$_GET['class_id'];
    $term_id = (int)$_GET['term_id'];

    $classInfo = $conn->prepare("SELECT classes.name AS class_name FROM classes WHERE classes.id = :class_id");
    $classInfo->execute([':class_id' => $class_id]);
    $classInfo = $classInfo->fetch(PDO::FETCH_ASSOC);

    $termInfo = $conn->prepare("SELECT term_name FROM terms WHERE id = :term_id");
    $termInfo->execute([':term_id' => $term_id]);
    $termInfo = $termInfo->fetch(PDO::FETCH_ASSOC);

    if($classInfo && $termInfo) {
        $yearName = isset($activeYear['year_name']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $activeYear['year_name']) : 'Year';
        $termName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $termInfo['term_name']);
        $className = preg_replace('/[^A-Za-z0-9_\-]/', '_', $classInfo['class_name']);

        $reportsRoot = realpath(__DIR__ . '/../../reports/bulk_report_cards');
        $reportsDir = $reportsRoot ? $reportsRoot . DIRECTORY_SEPARATOR . "{$yearName}_{$termName}" . DIRECTORY_SEPARATOR . "{$className}" . DIRECTORY_SEPARATOR : false;

        if(!$reportsDir || !is_dir($reportsDir)) {
            die('No reports available for download. Expected directory: ' . htmlspecialchars($reportsDir));
        }

        $pdfFiles = glob($reportsDir . '*.pdf');
        if(empty($pdfFiles)) {
            die('No report PDF files found in ' . htmlspecialchars($reportsDir));
        }

        if(!class_exists('ZipArchive')) {
            die('ZipArchive extension is not available on this server.');
        }

        $zipName = "report_cards_{$yearName}_{$termName}_{$className}.zip";
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;

        $zip = new ZipArchive();
        if($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($reportsDir));
            foreach($files as $file) {
                if(!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($reportsDir));
                    $zip->addFile($filePath, $relativePath);
                }
            }
            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($zipName) . '"');
            header('Content-Length: ' . filesize($zipPath));
            readfile($zipPath);
            unlink($zipPath);
            exit;
        }

        die('Failed to create ZIP file.');
    }
    die('Invalid class or term selection.');
}

if(isset($_POST['generate_bulk_reports'])) {
    $class_id = $_POST['class_id'];
    $term_id = $_POST['term_id'];

    if($class_id && $term_id) {
        // Get class and term names to build a folder path
        $classInfo = $conn->prepare("SELECT classes.name AS class_name, levels.name AS level_name FROM classes JOIN levels ON classes.level_id = levels.id WHERE classes.id = :class_id");
        $classInfo->execute([':class_id' => $class_id]);
        $classInfo = $classInfo->fetch(PDO::FETCH_ASSOC);

        $termInfo = $conn->prepare("SELECT term_name FROM terms WHERE id = :term_id");
        $termInfo->execute([':term_id' => $term_id]);
        $termInfo = $termInfo->fetch(PDO::FETCH_ASSOC);

        $yearName = isset($activeYear['year_name']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $activeYear['year_name']) : 'Year';
        $termName = isset($termInfo['term_name']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $termInfo['term_name']) : 'Term';
        $className = isset($classInfo['class_name']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $classInfo['class_name']) : 'Class';

        // Create reports directory per year-term-class
        $reportsDir = "../../reports/bulk_report_cards/{$yearName}_{$termName}/{$className}/";
        if(!is_dir($reportsDir)){
            mkdir($reportsDir, 0777, true);
        }

        // Get all students in the class
        $stmt = $conn->prepare("
            SELECT students.id, users.full_name
            FROM students
            JOIN users ON students.user_id = users.id
            WHERE students.class_id = :class_id AND students.status = 'active'
            ORDER BY users.full_name
        ");
        $stmt->execute([':class_id' => $class_id]);
        $classStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $generatedCount = 0;
        $errors = [];

        foreach($classStudents as $student) {
            // Check if student has results for this term
            $resultCheck = $conn->prepare("
                SELECT COUNT(*) as result_count
                FROM results
                JOIN exams ON results.exam_id = exams.id
                WHERE results.student_id = :student_id AND exams.term_id = :term_id
            ");
            $resultCheck->execute([
                ':student_id' => $student['id'],
                ':term_id' => $term_id
            ]);

            if($resultCheck->fetch()['result_count'] > 0) {
                $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $student['full_name']) . '_Report_Card.pdf';
                $filepath = $reportsDir . $filename;

                $errorMsg = null;
                $pdfData = generateReportCardPdfData($conn, $student['id'], $term_id, $errorMsg);

                if($pdfData !== false) {
                    file_put_contents($filepath, $pdfData);
                    $generatedCount++;
                } else {
                    $errors[] = "Failed to generate report for " . $student['full_name'] . ": " . $errorMsg;
                }
            }
        }

        if($generatedCount > 0) {
            $success = true;
            $downloadDir = "reports/bulk_report_cards/{$yearName}_{$termName}/{$className}/";
            $downloadZipUrl = "?download_zip=1&class_id={$class_id}&term_id={$term_id}";
            $message = "Successfully generated $generatedCount report cards. " .
                       "<a href='../../{$downloadDir}' target='_blank'>Open Folder</a> | " .
                       "<a href='{$downloadZipUrl}' target='_blank'>Download ZIP</a>";
        } else {
            $message = "No report cards were generated. Make sure students have results for the selected term.";
        }

        if(!empty($errors)) {
            $message .= "<br><strong>Errors:</strong><br>" . implode("<br>", $errors);
        }

    } else {
        $message = "Please select both class and term.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bulk Report Card Generation - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .class-info {
            background: #f0f9ff;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border-left: 4px solid #0ea5e9;
        }

        .class-info strong {
            color: #0c4a6e;
        }

        .info-box {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .info-box h3 {
            margin-top: 0;
            color: #92400e;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
    </style>
</head>
<body>
    <?php include '../../include/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>
            <h2><i class="fas fa-copy"></i> Bulk Report Card Generation</h2>
            <div class="user-info">
                <button class="theme-btn" onclick="toggleTheme()">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>

        <div class="form-container">
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> How it works</h3>
                <p>This tool generates report cards for all students in a selected class who have results for the chosen term. The PDFs will be saved in the <code>reports/bulk_report_cards/</code> directory.</p>
            </div>

            <?php if($message): ?>
                <div class="message <?php echo $success ? 'success' : 'error'; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="class_id"><i class="fas fa-school"></i> Select Class</label>
                    <select name="class_id" id="class_id" required onchange="showClassInfo()">
                        <option value="">Choose a class...</option>
                        <?php
                        $current_level = '';
                        foreach($classes as $class):
                            if($current_level != $class['level_name']):
                                if($current_level != '') echo '</optgroup>';
                                echo '<optgroup label="'.$class['level_name'].'">';
                                $current_level = $class['level_name'];
                            endif;
                        ?>
                            <option value="<?php echo $class['id']; ?>" data-students="<?php echo $class['student_count']; ?>">
                                <?php echo $class['class_name'] . ' (' . $class['student_count'] . ' students)'; ?>
                            </option>
                        <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div id="class-info" class="class-info" style="display: none;">
                    <strong>Class Information:</strong><br>
                    <span id="class-details"></span>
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

                <button type="submit" name="generate_bulk_reports" class="submit-btn">
                    <i class="fas fa-print"></i> Generate Bulk Report Cards
                </button>
            </form>
        </div>
    </div>

    <script>
        function showClassInfo() {
            const select = document.getElementById('class_id');
            const infoDiv = document.getElementById('class-info');
            const detailsSpan = document.getElementById('class-details');

            if(select.value) {
                const option = select.options[select.selectedIndex];
                const studentCount = option.getAttribute('data-students');

                detailsSpan.innerHTML = `
                    Number of Students: ${studentCount}<br>
                    <em>Note: Only students with results for the selected term will have report cards generated.</em>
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
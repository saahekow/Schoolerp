<?php
require("../../library/fpdf186/fpdf.php");
require_once "../../config/database.php";

session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    die("Unauthorized");
}

$db = new Database();
$conn = $db->connect();

if(!isset($_GET['class_id'], $_GET['term_id'])){
    die("Invalid access.");
}

$class_id = $_GET['class_id'];
$term_id  = $_GET['term_id'];

/* ================= GET CLASS INFO ================= */
$stmt = $conn->prepare("
    SELECT classes.name as class_name,
           academic_years.year_name,
           terms.term_name
    FROM classes
    JOIN academic_years ON academic_years.status='active'
    JOIN terms ON terms.id = :term
    WHERE classes.id = :class
");

$stmt->execute([
    ':class'=>$class_id,
    ':term'=>$term_id
]);

$classInfo = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$classInfo){
    die("Invalid class.");
}

/* ================= CREATE DIRECTORY ================= */
$folderName = "reports/" .
              str_replace(" ","_",$classInfo['year_name']) . "_" .
              str_replace(" ","_",$classInfo['term_name']) . "/" .
              str_replace(" ","_",$classInfo['class_name']);

if(!is_dir($folderName)){
    mkdir($folderName, 0777, true);
}

/* ================= GET STUDENTS ================= */
$stmt = $conn->prepare("
    SELECT students.id,
           users.full_name
    FROM students
    JOIN users ON students.user_id = users.id
    WHERE students.class_id = :class
    AND students.status='active'
");

$stmt->execute([':class'=>$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= GENERATE REPORT FOR EACH STUDENT ================= */
foreach($students as $student){

    $student_id = $student['id'];

    /* Get results */
    $stmt = $conn->prepare("
        SELECT subjects.name,
               results.class_score,
               results.exam_score,
               results.final_score,
               results.grade
        FROM results
        JOIN subjects ON results.subject_id = subjects.id
        JOIN exams ON exams.id = results.exam_id
        WHERE results.student_id = :student
        AND exams.term_id = :term
    ");

    $stmt->execute([
        ':student'=>$student_id,
        ':term'=>$term_id
    ]);

    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdf = new FPDF();
    $pdf->AddPage();

    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(0,10,"SUNSHINE INTERNATIONAL SCHOOL",0,1,'C');

    $pdf->SetFont('Arial','',12);
    $pdf->Cell(0,8,"Student: ".$student['full_name'],0,1);

    $pdf->Ln(5);

    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(60,8,"Subject",1);
    $pdf->Cell(30,8,"Class",1);
    $pdf->Cell(30,8,"Exam",1);
    $pdf->Cell(30,8,"Final",1);
    $pdf->Cell(30,8,"Grade",1);
    $pdf->Ln();

    $pdf->SetFont('Arial','',10);

    foreach($subjects as $sub){
        $pdf->Cell(60,8,$sub['name'],1);
        $pdf->Cell(30,8,$sub['class_score'],1);
        $pdf->Cell(30,8,$sub['exam_score'],1);
        $pdf->Cell(30,8,$sub['final_score'],1);
        $pdf->Cell(30,8,$sub['grade'],1);
        $pdf->Ln();
    }

    $fileName = $folderName . "/" .
                str_replace(" ","_",$student['full_name']) . ".pdf";

    $pdf->Output("F",$fileName);
}

echo "Class reports generated successfully!";

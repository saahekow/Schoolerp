<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if(!defined('FPDF_FONTPATH')) {
    define('FPDF_FONTPATH', __DIR__ . '/../../library/fpdf186/font/');
}

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../library/fpdf186/fpdf.php";

function generateReportCardPdfData($conn, $student_id, $term_id, &$error = null) {
    $error = null;

    $student_id = (int)$student_id;
    $term_id = (int)$term_id;

    if($student_id <= 0 || $term_id <= 0) {
        $error = 'Invalid student or term ID.';
        return false;
    }

    $stmt = $conn->prepare("SELECT students.id, students.class_id, users.full_name, students.admission_number, classes.name as class_name, levels.id as level_id, levels.name as level_name, academic_years.year_name, terms.term_name FROM students JOIN users ON students.user_id = users.id JOIN classes ON students.class_id = classes.id JOIN levels ON classes.level_id = levels.id JOIN academic_years ON academic_years.status = 'active' JOIN terms ON terms.id = :term_id WHERE students.id = :student");
    $stmt->execute([':student'=>$student_id, ':term_id'=>$term_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$student){
        $error = 'Student not found or invalid term.';
        return false;
    }

    $stmt = $conn->prepare("SELECT subjects.name, results.class_score, results.exam_score, results.final_score, results.grade FROM results JOIN subjects ON results.subject_id = subjects.id JOIN exams ON results.exam_id = exams.id WHERE results.student_id = :student AND exams.term_id = :term ORDER BY subjects.name");
    $stmt->execute([':student'=>$student_id, ':term'=>$term_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if(empty($subjects)){
        $error = 'No results found for this student in the selected term.';
        return false;
    }

    $total = 0;
    foreach($subjects as $sub){
        $total += (float)$sub['final_score'];
    }
    $average = count($subjects) ? $total / count($subjects) : 0;

    $stmt = $conn->prepare("SELECT student_id, SUM(final_score) as total_score FROM results JOIN students ON students.id = results.student_id JOIN exams ON exams.id = results.exam_id WHERE students.class_id = :class AND exams.term_id = :term GROUP BY student_id ORDER BY total_score DESC");
    $stmt->execute([':class'=>$student['class_id'], ':term'=>$term_id]);
    $classResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $position = 1;
    $classPosition = 0;
    $totalStudents = count($classResults);

    foreach($classResults as $row){
        if($row['student_id'] == $student_id){
            $classPosition = $position;
            break;
        }
        $position++;
    }

    $stmt = $conn->prepare("SELECT grade_letter, min_score, max_score, remark, gpa FROM grading_scales WHERE status='active' AND level_id = :level_id ORDER BY max_score DESC");
    $stmt->execute([':level_id'=>$student['level_id']]);
    $scales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFillColor(25, 90, 150);
    $pdf->Rect(0,0,210,35,'F');
    $pdf->Image('../../assets/images/logo.png',10,8,20);
    $pdf->SetFont('Arial','B',16);
    $pdf->SetTextColor(255,255,255);
    $pdf->Cell(0,20,"SUNSHINE INTERNATIONAL SCHOOL",0,1,'C');
    $pdf->SetFont('Arial','',11);
    $pdf->Cell(0,-5,"Academic Excellence With Integrity",0,1,'C');
    $pdf->Ln(15);
    $pdf->SetTextColor(0,0,0);

    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(95,8,"Student: " . $student['full_name'],0,0);
    $pdf->Cell(95,8,"Class: " . $student['class_name'],0,1);
    $pdf->Cell(95,8,"Level: " . $student['level_name'],0,0);
    $pdf->Cell(95,8,"Admission No: " . $student['admission_number'],0,1);
    $pdf->Cell(95,8,"Academic Year: " . $student['year_name'],0,0);
    $pdf->Cell(95,8,"Term: " . $student['term_name'],0,1);
    $pdf->Ln(8);

    $pdf->SetFont('Arial','B',10);
    $pdf->SetFillColor(91,140,170);
    $pdf->SetTextColor(255,255,255);
    $pdf->Cell(50,8,"Subject",1,0,'C',true);
    $pdf->Cell(25,8,"Class (30%)",1,0,'C',true);
    $pdf->Cell(25,8,"Exam (70%)",1,0,'C',true);
    $pdf->Cell(25,8,"Final",1,0,'C',true);
    $pdf->Cell(25,8,"Grade",1,1,'C',true);

    $pdf->SetFont('Arial','',10);
    $pdf->SetTextColor(0,0,0);
    foreach($subjects as $sub){
        $pdf->Cell(50,8,$sub['name'],1);
        $pdf->Cell(25,8,$sub['class_score'],1,0,'C');
        $pdf->Cell(25,8,$sub['exam_score'],1,0,'C');
        $pdf->Cell(25,8,$sub['final_score'],1,0,'C');
        $pdf->Cell(25,8,$sub['grade'],1,1,'C');
    }

    $pdf->Ln(8);
    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(95,8,"Total Score: " . $total,0,0);
    $pdf->Cell(95,8,"Average: " . number_format($average,2),0,1);
    $pdf->Cell(95,8,"Class Position: " . $classPosition . " / " . $totalStudents,0,1);

    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(0,8,"Grading Scale:",0,1);
    $pdf->SetFont('Arial','',10);
    foreach($scales as $scale){
        $pdf->Cell(0,6, $scale['grade_letter'] . " = " . $scale['min_score'] . " - " . $scale['max_score'],0,1);
    }

    $pdf->Ln(8);
    $pdf->Cell(0,8,"Teacher's Comment:",0,1);
    $pdf->Rect(10,$pdf->GetY(),190,20);
    $pdf->Ln(25);
    $pdf->Cell(0,8,"Principal's Comment:",0,1);
    $pdf->Rect(10,$pdf->GetY(),190,20);
    $pdf->Ln(30);
    $pdf->Cell(90,8,"_______________________",0,0);
    $pdf->Cell(90,8,"_______________________",0,1);
    $pdf->Cell(90,8,"Class Teacher",0,0);
    $pdf->Cell(90,8,"Principal",0,1);

    return $pdf->Output('S');
}

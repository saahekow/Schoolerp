<?php
// Prevent PHP notices/warnings from corrupting PDF output.
ob_start();

require('../../library/fpdf186/fpdf.php');
require_once "../../config/database.php";

session_start();

if(!isset($_SESSION['user_id'])){
    exit();
}

$db = new Database();
$conn = $db->connect();

if(!isset($_GET['payment_id'])){
    die("Invalid receipt.");
}

$stmt = $conn->prepare("
    SELECT payments.*, users.full_name, classes.name as class_name
    FROM payments
    JOIN students ON payments.student_id = students.id
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    WHERE payments.id = :id
");

$stmt->execute([':id'=>$_GET['payment_id']]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$data){
    die("Payment not found.");
}

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial','B',16);
$pdf->Cell(190,10,'SUNSHINE INTERNATIONAL SCHOOL PAYMENT RECEIPT',0,1,'C');

$pdf->Ln(10);

$pdf->SetFont('Arial','',12);

 $pdf->Cell(100,8,"Receipt No: ".$data['receipt_number'],0,1);
 $pdf->Cell(100,8,"Student: ".$data['full_name'],0,1);
 $pdf->Cell(100,8,"Class: ".$data['class_name'],0,1);

 $amountPaid =
     isset($data['total_amount']) ? (float)$data['total_amount'] :
     (isset($data['amount']) ? (float)$data['amount'] : 0.0);

 $pdf->Cell(100,8,"Amount Paid: GHS ".number_format($amountPaid,2),0,1);
 $pdf->Cell(100,8,"Payment Date: ".$data['payment_date'],0,1);

$pdf->Ln(15);
$pdf->Cell(100,8,"Authorized Signature: ____________________",0,1);

 // Clear any buffered output to avoid "Some data has already been output".
 if (ob_get_length()) {
     ob_end_clean();
 }

 $pdf->Output();

<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/report_card_helper.php";

$db = new Database();
$conn = $db->connect();

if(!isset($_GET['student_id'], $_GET['term_id'])){
    die("Invalid access. Please select a student and term.");
}

$student_id = (int)$_GET['student_id'];
$term_id = (int)$_GET['term_id'];

if($student_id <= 0 || $term_id <= 0){
    die("Invalid student or term ID.");
}

$error = null;
$pdfData = generateReportCardPdfData($conn, $student_id, $term_id, $error);
if($pdfData === false){
    die($error);
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="report_card_' . $student_id . '_' . $term_id . '.pdf"');
header('Content-Length: ' . strlen($pdfData));

echo $pdfData;
exit;

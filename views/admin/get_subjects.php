<?php
require_once "../../config/database.php";

if(!isset($_GET['class_id'])){
    exit();
}

$db = new Database();
$conn = $db->connect();

$class_id = $_GET['class_id'];

$stmt = $conn->prepare("
    SELECT id, name, code
    FROM subjects
    WHERE class_id = :class_id
    AND status = 'active'
    ORDER BY name
");

$stmt->execute([':class_id'=>$class_id]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($subjects);

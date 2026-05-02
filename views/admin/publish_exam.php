<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    exit();
}

$db = new Database();
$conn = $db->connect();

if(isset($_GET['id'])){

    $stmt = $conn->prepare("
        UPDATE exams
        SET status='published'
        WHERE id=:id
    ");

    $stmt->execute([':id'=>$_GET['id']]);
}

header("Location: exams.php");
exit();

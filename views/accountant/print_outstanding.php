<?php
// Outstanding Students PDF Report (Accountant)
// This file is linked from outstanding_students.php.

ob_start(); // prevent notices/warnings from corrupting PDF output

require('../../library/fpdf186/fpdf.php');
require_once "../../config/database.php";

session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* ================= ACTIVE YEAR & TERM ================= */
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

$term = $conn->query("SELECT * FROM terms WHERE status='active'")
             ->fetch(PDO::FETCH_ASSOC);

if(!$year || !$term){
    die("Activate Academic Year and Term first.");
}

/* ================= FILTERS ================= */
$filterClass = $_GET['class_id'] ?? '';
$search = $_GET['search'] ?? '';

/* ================= CLASS NAME (optional) ================= */
$filterClassName = "";
if($filterClass){
    $stmt = $conn->prepare("SELECT name FROM classes WHERE id = :id");
    $stmt->execute([':id'=>$filterClass]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $filterClassName = $row ? $row['name'] : "";
}

/* ================= FETCH STUDENTS ================= */
$query = "
    SELECT students.id,
           students.class_id,
           classes.level_id,
           users.full_name,
           classes.name as class_name
    FROM students
    JOIN users ON students.user_id = users.id
    JOIN classes ON students.class_id = classes.id
    WHERE students.status='active'
";

$params = [];

if($filterClass){
    $query .= " AND students.class_id = :class_id";
    $params[':class_id'] = $filterClass;
}

if($search){
    $query .= " AND users.full_name LIKE :search";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY users.full_name";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$outstandingList = [];
$totalOutstandingAmount = 0;

/* ================= PROCESS EACH STUDENT ================= */
foreach($students as $student){

    // Hybrid fee structure: class overrides level to avoid double counting.
    $stmtFee = $conn->prepare("
        SELECT fs.fee_category_id,
               fs.amount as required_amount,
               IFNULL(SUM(pa.amount),0) as paid_amount
        FROM fee_structure fs
        LEFT JOIN payments p
            ON p.student_id = :student_id
            AND p.academic_year_id = :year_id
            AND p.term_id = :term_id
        LEFT JOIN payment_allocations pa
            ON pa.payment_id = p.id
            AND pa.fee_category_id = fs.fee_category_id
        WHERE fs.academic_year_id = :year_id
        AND fs.term_id = :term_id
        AND (
            fs.class_id = :class_id
            OR (
                fs.level_id = :level_id
                AND fs.class_id IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM fee_structure fs2
                    WHERE fs2.fee_category_id = fs.fee_category_id
                      AND fs2.academic_year_id = fs.academic_year_id
                      AND fs2.term_id = fs.term_id
                      AND fs2.class_id = :class_id
                )
            )
        )
        GROUP BY fs.fee_category_id
    ");

    $stmtFee->execute([
        ':student_id'=>$student['id'],
        ':class_id'=>$student['class_id'],
        ':level_id'=>$student['level_id'],
        ':year_id'=>$year['id'],
        ':term_id'=>$term['id']
    ]);

    $categories = $stmtFee->fetchAll(PDO::FETCH_ASSOC);

    $totalRequired = 0;
    $totalPaid = 0;

    foreach($categories as $cat){
        $totalRequired += (float)$cat['required_amount'];
        $totalPaid += (float)$cat['paid_amount'];
    }

    $balance = $totalRequired - $totalPaid;

    if($balance > 0.00001){

        // Earliest due date
        $stmtDue = $conn->prepare("
            SELECT MIN(due_date) as due_date
            FROM fee_structure
            WHERE academic_year_id = :year_id
            AND term_id = :term_id
            AND (
                class_id = :class_id
                OR (
                    level_id = :level_id
                    AND class_id IS NULL
                    AND NOT EXISTS (
                        SELECT 1
                        FROM fee_structure fs2
                        WHERE fs2.academic_year_id = :year_id
                          AND fs2.term_id = :term_id
                          AND fs2.class_id = :class_id
                    )
                )
            )
        ");

        $stmtDue->execute([
            ':year_id'=>$year['id'],
            ':term_id'=>$term['id'],
            ':class_id'=>$student['class_id'],
            ':level_id'=>$student['level_id']
        ]);

        $dueData = $stmtDue->fetch(PDO::FETCH_ASSOC);
        $dueDate = $dueData ? ($dueData['due_date'] ?? null) : null;

        $today = date('Y-m-d');
        $status = "Normal";
        $rowKind = "normal"; // normal|soon|overdue

        if($dueDate){
            if($today > $dueDate){
                $status = "Overdue";
                $rowKind = "overdue";
            } elseif(strtotime($dueDate) - strtotime($today) <= 7*86400){
                $status = "Due Soon";
                $rowKind = "soon";
            }
        }

        $totalOutstandingAmount += $balance;

        $outstandingList[] = [
            'name'=>$student['full_name'],
            'class'=>$student['class_name'],
            'required'=>$totalRequired,
            'paid'=>$totalPaid,
            'balance'=>$balance,
            'due_date'=>$dueDate,
            'status'=>$status,
            'kind'=>$rowKind
        ];
    }
}

/* ================= PDF ================= */
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Outstanding Students Report',0,1,'C');

$pdf->SetFont('Arial','',11);
$pdf->Cell(0,7,'Academic Year: '.$year['name'].'   Term: '.$term['name'].'   Generated: '.date('Y-m-d H:i'),0,1,'C');

if($filterClassName || $search){
    $f1 = $filterClassName ? ('Class: '.$filterClassName) : 'Class: All';
    $f2 = $search ? ('Search: '.$search) : 'Search: -';
    $pdf->Cell(0,7,$f1.'   '.$f2,0,1,'C');
}

$pdf->Ln(3);

$pdf->SetFont('Arial','B',11);
$pdf->SetFillColor(8, 33, 78);
$pdf->SetTextColor(255,255,255);

// Column widths (A4 landscape usable width ~ 277mm)
$wStudent = 90;
$wClass   = 30;
$wMoney   = 30;
$wDue     = 32;
$wStatus  = 35;

$pdf->Cell($wStudent,8,'Student',1,0,'L',true);
$pdf->Cell($wClass,8,'Class',1,0,'L',true);
$pdf->Cell($wMoney,8,'Required',1,0,'R',true);
$pdf->Cell($wMoney,8,'Paid',1,0,'R',true);
$pdf->Cell($wMoney,8,'Balance',1,0,'R',true);
$pdf->Cell($wDue,8,'Due Date',1,0,'C',true);
$pdf->Cell($wStatus,8,'Status',1,1,'C',true);

$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(0,0,0);

foreach($outstandingList as $row){

    // Row coloring
    if($row['kind'] === 'overdue'){
        $pdf->SetFillColor(254, 226, 226); // light red
    } elseif($row['kind'] === 'soon'){
        $pdf->SetFillColor(254, 249, 195); // light yellow
    } else {
        $pdf->SetFillColor(255, 255, 255);
    }

    $pdf->Cell($wStudent,7,$row['name'],1,0,'L',true);
    $pdf->Cell($wClass,7,$row['class'],1,0,'L',true);
    $pdf->Cell($wMoney,7,'GHS '.number_format($row['required'],2),1,0,'R',true);
    $pdf->Cell($wMoney,7,'GHS '.number_format($row['paid'],2),1,0,'R',true);
    $pdf->Cell($wMoney,7,'GHS '.number_format($row['balance'],2),1,0,'R',true);
    $pdf->Cell($wDue,7,($row['due_date'] ? $row['due_date'] : '-'),1,0,'C',true);
    $pdf->Cell($wStatus,7,$row['status'],1,1,'C',true);
}

$pdf->Ln(4);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,8,'Total Outstanding Amount: GHS '.number_format($totalOutstandingAmount,2),0,1,'R');

// Ensure no buffered output breaks PDF headers.
if (ob_get_length()) {
    ob_end_clean();
}

$pdf->Output('I', 'outstanding_students_report.pdf');

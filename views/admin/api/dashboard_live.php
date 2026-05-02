<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

session_start();
require_once "../../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Unauthorized']);
    exit();
}

$db = new Database();
$conn = $db->connect();

try{
    $year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
                 ->fetch(PDO::FETCH_ASSOC);

    $term = $conn->query("SELECT * FROM terms WHERE status='active'")
                 ->fetch(PDO::FETCH_ASSOC);

    // Counts
    $studentCount = (int)$conn->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
    $classCount   = (int)$conn->query("SELECT COUNT(*) FROM classes")->fetchColumn();
    $teacherCount = (int)$conn->query("SELECT COUNT(*) FROM teachers WHERE deleted_at IS NULL")->fetchColumn();

    // Students by level (doughnut)
    $stmt = $conn->query("
        SELECT levels.name as level_name, COUNT(students.id) as cnt
        FROM students
        JOIN classes ON students.class_id = classes.id
        JOIN levels ON classes.level_id = levels.id
        WHERE students.status='active'
        GROUP BY levels.id, levels.name
        ORDER BY levels.name
    ");
    $levelRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $levelLabels = [];
    $levelTotals = [];
    foreach($levelRows as $r){
        $levelLabels[] = $r['level_name'];
        $levelTotals[] = (int)$r['cnt'];
    }

    // Revenue trend for active year/term (line)
    $labels = [];
    $daily = [];
    $todayTotal = 0.0;
    $termTotal  = 0.0;
    $txnCount   = 0;

    if($year && $term){
        $days = 14;

        // Inline safe int for MySQL DATE_SUB interval.
        $stmt = $conn->prepare("
            SELECT DATE(payment_date) as d,
                   SUM(total_amount) as total
            FROM payments
            WHERE academic_year_id = :year
              AND term_id = :term
              AND payment_date >= DATE_SUB(CURDATE(), INTERVAL " . (int)($days - 1) . " DAY)
            GROUP BY DATE(payment_date)
            ORDER BY d
        ");
        $stmt->execute([
            ':year'=>$year['id'],
            ':term'=>$term['id']
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach($rows as $r){
            $map[$r['d']] = (float)$r['total'];
        }

        $start = new DateTime();
        $start->setTime(0,0,0);
        $start->modify('-' . ($days - 1) . ' day');

        for($i=0; $i<$days; $i++){
            $d = clone $start;
            $d->modify('+' . $i . ' day');
            $key = $d->format('Y-m-d');
            $labels[] = $d->format('d M');
            $daily[] = isset($map[$key]) ? round($map[$key], 2) : 0.00;
        }

        $stmt = $conn->prepare("
            SELECT IFNULL(SUM(total_amount),0) as total
            FROM payments
            WHERE academic_year_id = :year
              AND term_id = :term
        ");
        $stmt->execute([
            ':year'=>$year['id'],
            ':term'=>$term['id']
        ]);
        $termTotal = (float)$stmt->fetchColumn();

        $stmt = $conn->prepare("
            SELECT IFNULL(SUM(total_amount),0) as total
            FROM payments
            WHERE academic_year_id = :year
              AND term_id = :term
              AND DATE(payment_date) = CURDATE()
        ");
        $stmt->execute([
            ':year'=>$year['id'],
            ':term'=>$term['id']
        ]);
        $todayTotal = (float)$stmt->fetchColumn();

        $stmt = $conn->prepare("
            SELECT COUNT(*) as cnt
            FROM payments
            WHERE academic_year_id = :year
              AND term_id = :term
        ");
        $stmt->execute([
            ':year'=>$year['id'],
            ':term'=>$term['id']
        ]);
        $txnCount = (int)$stmt->fetchColumn();
    }

    echo json_encode([
        'ok'=>true,
        'counts'=>[
            'students'=>$studentCount,
            'teachers'=>$teacherCount,
            'classes'=>$classCount
        ],
        'revenue'=>[
            'labels'=>$labels,
            'dailyTotals'=>$daily,
            'termTotal'=>round($termTotal, 2),
            'todayTotal'=>round($todayTotal, 2),
            'transactions'=>$txnCount
        ],
        'studentsByLevel'=>[
            'labels'=>$levelLabels,
            'totals'=>$levelTotals
        ],
        'yearName'=>$year['year_name'] ?? ($year['name'] ?? ''),
        'termName'=>$term['term_name'] ?? ($term['name'] ?? ''),
        'updatedAt'=>date('Y-m-d H:i:s')
    ]);
} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}


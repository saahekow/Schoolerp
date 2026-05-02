<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

session_start();
require_once "../../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Unauthorized']);
    exit();
}

$db = new Database();
$conn = $db->connect();

try {

    $year = $conn->query("SELECT * FROM academic_years WHERE status='active'")
                 ->fetch(PDO::FETCH_ASSOC);

    $term = $conn->query("SELECT * FROM terms WHERE status='active'")
                 ->fetch(PDO::FETCH_ASSOC);

    if(!$year || !$term){
        echo json_encode(['ok'=>false,'error'=>'Activate Academic Year and Term first.']);
        exit();
    }

    $days = 14;

    // MySQL does not allow binding in the INTERVAL position reliably. We inline a safe int.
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

    $labels = [];
    $daily = [];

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

    // Breakdown by fee category for the active year/term (top 8).
    $stmt = $conn->prepare("
        SELECT fc.name as category,
               SUM(pa.amount) as total
        FROM payment_allocations pa
        JOIN payments p ON p.id = pa.payment_id
        JOIN fee_categories fc ON fc.id = pa.fee_category_id
        WHERE p.academic_year_id = :year
          AND p.term_id = :term
        GROUP BY fc.id, fc.name
        ORDER BY total DESC
        LIMIT 8
    ");
    $stmt->execute([
        ':year'=>$year['id'],
        ':term'=>$term['id']
    ]);
    $catRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $catLabels = [];
    $catTotals = [];
    foreach($catRows as $r){
        $catLabels[] = $r['category'];
        $catTotals[] = round((float)$r['total'], 2);
    }

    echo json_encode([
        'ok'=>true,
        'rangeDays'=>$days,
        'labels'=>$labels,
        'dailyTotals'=>$daily,
        'termTotal'=>round($termTotal, 2),
        'todayTotal'=>round($todayTotal, 2),
        'transactions'=>$txnCount,
        'categoryLabels'=>$catLabels,
        'categoryTotals'=>$catTotals,
        'yearName'=>$year['name'] ?? ($year['academic_year'] ?? ''),
        'termName'=>$term['name'] ?? ($term['term_name'] ?? ''),
        'updatedAt'=>date('Y-m-d H:i:s')
    ]);

} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}

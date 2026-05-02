     <?php
require_once "../../config/database.php";

$db = new Database();
$conn = $db->connect();

$stmt = $conn->query("
SELECT * FROM notifications
ORDER BY created_at DESC
LIMIT 10
");

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

function notificationIconMeta($title, $message){
    $hay = strtolower(trim(($title ?? '') . ' ' . ($message ?? '')));

    $rules = [
        ['k'=>['payment','fee','receipt','invoice'], 'i'=>'fa-coins', 'bg'=>'#10b981'],
        ['k'=>['result','score','grade','exam'],      'i'=>'fa-clipboard-list', 'bg'=>'#2563eb'],
        ['k'=>['promotion','promoted','graduate'],   'i'=>'fa-arrow-up', 'bg'=>'#f59e0b'],
        ['k'=>['attendance','present','absent'],     'i'=>'fa-calendar-check', 'bg'=>'#0ea5e9'],
        ['k'=>['teacher','staff'],                   'i'=>'fa-chalkboard-teacher', 'bg'=>'#7c3aed'],
        ['k'=>['student','admission'],               'i'=>'fa-user-graduate', 'bg'=>'#0f3d91'],
        ['k'=>['warning','error','failed'],          'i'=>'fa-triangle-exclamation', 'bg'=>'#ef4444'],
    ];

    foreach($rules as $r){
        foreach($r['k'] as $kw){
            if($kw !== '' && strpos($hay, $kw) !== false){
                return ['icon'=>$r['i'], 'bg'=>$r['bg']];
            }
        }
    }

    return ['icon'=>'fa-bell', 'bg'=>'#6b7280'];
}

// Add icon metadata for UI clients (non-breaking: adds new fields).
foreach($notifications as &$n){
    $meta = notificationIconMeta($n['title'] ?? '', $n['message'] ?? '');
    $n['icon'] = $meta['icon'];
    $n['icon_bg'] = $meta['bg'];
}
unset($n);

echo json_encode($notifications);

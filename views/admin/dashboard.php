<?php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/database.php";

$db = new Database();
$conn = $db->connect();

/* ================= ADMIN NAME ================= */

$adminName = $_SESSION['full_name'] ?? 'Administrator';

/* ================= DASHBOARD COUNTS ================= */

$studentCount = $conn->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$classCount   = $conn->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$teacherCount = $conn->query("SELECT COUNT(*) FROM teachers WHERE deleted_at IS NULL")->fetchColumn();

/* ================= REVENUE (ACTIVE TERM) ================= */
$totalRevenue = 0.00;
$year = $conn->query("SELECT * FROM academic_years WHERE status='active'")->fetch(PDO::FETCH_ASSOC);
$term = $conn->query("SELECT * FROM terms WHERE status='active'")->fetch(PDO::FETCH_ASSOC);

if($year && $term){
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
    $totalRevenue = (float)$stmt->fetchColumn();
} else {
    $totalRevenue = (float)($conn->query("SELECT IFNULL(SUM(total_amount),0) FROM payments")->fetchColumn() ?? 0);
}

/* ================= RECENT ACTIVITY ================= */

$notifications = $conn->query("
SELECT * FROM notifications
ORDER BY created_at DESC
LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

function notificationIconMeta($title, $message){
    $hay = strtolower(trim(($title ?? '') . ' ' . ($message ?? '')));

    // Keep this simple and keyword-based since notifications table doesn't store a type yet.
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

?>

<!DOCTYPE html>
<html>
<head>

<title>Admin Dashboard</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../assets/css/style.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- Chart.js for live dashboard charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<style>

/* ================= THEME BUTTON ================= */

.theme-btn{
position:fixed;
top:20px;
right:20px;
z-index:999;
background:#111827;
color:white;
border:none;
padding:10px 14px;
border-radius:8px;
cursor:pointer;
}

/* ================= DASHBOARD GRID ================= */

.dashboard-grid{
display:grid;
grid-template-columns:3fr 1fr;
gap:25px;
margin-top:30px;
}

/* ================= HORIZONTAL CARDS ================= */

.cards{
display:flex;
gap:20px;
flex-wrap:wrap;
}

.cards .card{
flex:1;
min-width:200px;
padding:25px;
border-radius:16px;
color:white;
box-shadow:0 6px 18px rgba(0,0,0,0.15);
}

.card.blue{background:linear-gradient(135deg,#1e40af,#2563eb);}
.card.green{background:linear-gradient(135deg,#059669,#10b981);}
.card.orange{background:linear-gradient(135deg,#ea580c,#f97316);}
.card.red{background:linear-gradient(135deg,#dc2626,#ef4444);}

.card h3{
font-size:16px;
margin-bottom:8px;
opacity:0.9;
}

.card p{
font-size:30px;
font-weight:bold;
}

/* ================= CHART ================= */

.chart-card{
background:white;
padding:20px;
border-radius:12px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
margin-top:30px;
}

.chart-header{
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    gap:16px;
    flex-wrap:wrap;
}

.chart-meta{
    margin-top:6px;
    color:var(--gray);
    font-size:12px;
}

.kpi-row{
    display:flex;
    gap:18px;
    flex-wrap:wrap;
}

.kpi{
    min-width:120px;
}

.kpi .label{
    font-size:12px;
    color:var(--gray);
}

.kpi .value{
    font-weight:800;
    color:var(--dark);
}

body.dark-mode .kpi .value{
    color:white;
}

.chart-grid{
    display:grid;
    grid-template-columns: 2fr 1fr;
    gap:18px;
    align-items:stretch;
    margin-top:18px;
}

.chart-box{
    position:relative;
    height:320px;
}

@media(max-width: 980px){
    .dashboard-grid{ grid-template-columns: 1fr; }
    .chart-grid{ grid-template-columns: 1fr; }
    .chart-box{ height:280px; }
}

/* ================= ACTIVITY ================= */

.activity-card{
background:white;
padding:20px;
border-radius:12px;
box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

.activity-feed{
list-style:none;
padding:0;
margin:0;
}

.activity-feed li{
padding:10px 0;
border-bottom:1px solid #eee;
}

.activity-feed li:last-child{
border-bottom:none;
}

.activity-item{
    display:flex;
    gap:12px;
    align-items:flex-start;
}

.activity-icon{
    width:34px;
    height:34px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    flex:0 0 auto;
    box-shadow:0 8px 18px rgba(0,0,0,0.08);
}

.activity-content strong{
    display:block;
    line-height:1.2;
}

.activity-content small{
    display:block;
    margin-top:4px;
    opacity:0.75;
}

/* ================= NOTIFICATION BELL ================= */

.topbar-right{
    display:flex;
    align-items:center;
    gap:12px;
}

.notif-wrap{
    position:relative;
}

.notif-btn{
    position:relative;
    border:none;
    background:var(--white);
    color:var(--primary);
    width:40px;
    height:40px;
    border-radius:14px;
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    cursor:pointer;
    transition:transform 0.18s ease;
}

.notif-btn:hover{ transform:translateY(-1px); }

.notif-badge{
    position:absolute;
    top:-6px;
    right:-6px;
    min-width:18px;
    height:18px;
    padding:0 6px;
    border-radius:999px;
    background:var(--danger);
    color:white;
    font-size:11px;
    font-weight:800;
    display:flex;
    align-items:center;
    justify-content:center;
    border:2px solid var(--bg);
}

.notif-panel{
    position:absolute;
    right:0;
    top:52px;
    width:min(380px, calc(100vw - 40px));
    background:var(--white);
    border:1px solid rgba(0,0,0,0.06);
    border-radius:16px;
    box-shadow:0 18px 50px rgba(0,0,0,0.16);
    overflow:hidden;
    z-index:1000;
}

.notif-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:14px 14px 10px 14px;
    background:linear-gradient(135deg, rgba(15,61,145,0.10), rgba(212,175,55,0.10));
}

.notif-title{
    font-weight:800;
    color:var(--dark);
}

.notif-sub{
    margin-top:2px;
    font-size:12px;
    color:var(--gray);
}

.notif-close{
    border:none;
    background:transparent;
    cursor:pointer;
    color:var(--gray);
    width:34px;
    height:34px;
    border-radius:10px;
}

.notif-close:hover{ background:rgba(0,0,0,0.06); }

.notif-list{
    max-height:420px;
    overflow:auto;
    padding:10px 12px 12px 12px;
}

.notif-row{
    display:flex;
    gap:12px;
    padding:10px 10px;
    border-radius:14px;
}

.notif-row:hover{ background:#f1f5ff; }

.notif-ic{
    width:34px;
    height:34px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    flex:0 0 auto;
}

.notif-text strong{
    display:block;
    line-height:1.2;
    color:var(--dark);
}

.notif-text .msg{
    margin-top:3px;
    font-size:13px;
    color:#374151;
}

.notif-text small{
    display:block;
    margin-top:4px;
    font-size:11px;
    color:var(--gray);
}

body.dark-mode .notif-btn{
    background:#1e293b;
    color:#e5e7eb;
    box-shadow:0 10px 26px rgba(0,0,0,0.28);
}

body.dark-mode .notif-panel{
    background:#1e293b;
    border-color:rgba(255,255,255,0.08);
}

body.dark-mode .notif-title,
body.dark-mode .notif-text strong{
    color:white;
}

body.dark-mode .notif-sub,
body.dark-mode .notif-text small{
    color:#cbd5e1;
}

body.dark-mode .notif-text .msg{
    color:#e5e7eb;
}

body.dark-mode .notif-row:hover{ background:rgba(255,255,255,0.06); }

/* ================= DARK MODE ================= */

body.dark-mode{
background:#0f172a;
color:white;
}

body.dark-mode .chart-card,
body.dark-mode .activity-card{
background:#1e293b;
color:white;
}

body.dark-mode .sidebar{
background:#020617;
}

body.dark-mode .sidebar a{
color:#cbd5f5;
}

body.dark-mode .sidebar a.active{
background:#2563eb;
color:white;
}

</style>

</head>

<body>

<button id="themeToggle" class="theme-btn" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>

<?php include '../../include/sidebar.php'; ?>

<div class="main">

<div class="topbar">

<button id="mobileMenuBtn" class="mobile-menu-btn">&#9776; Menu</button>

<h2>Admin Dashboard</h2>

<div class="user-info">
<i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($adminName); ?>
</div>

</div>

<div class="dashboard-grid">

<!-- LEFT SIDE -->

<div>

<!-- HORIZONTAL CARDS -->

<div class="cards">

<div class="card blue">
<h3>Total Students</h3>
<p><?php echo $studentCount; ?></p>
</div>

<div class="card green">
<h3>Total Teachers</h3>
<p><?php echo $teacherCount; ?></p>
</div>

<div class="card orange">
<h3>Total Classes</h3>
<p><?php echo $classCount; ?></p>
</div>

<div class="card red">
<h3>Total Revenue</h3>
<p>GHS <?php echo number_format($totalRevenue,2); ?></p>
</div>

</div>

<!-- LIVE CHARTS -->
<div class="chart-card">
    <div class="chart-header">
        <div>
            <h3 style="margin:0;color:var(--primary);">Live Insights</h3>
            <div class="chart-meta">
                <span id="adminTerm">Term: -</span>
                &nbsp;|&nbsp;
                Updated: <span id="adminUpdated">-</span>
            </div>
        </div>

        <div class="kpi-row">
            <div class="kpi">
                <div class="label">Today Revenue</div>
                <div class="value" id="kpiToday">GHS 0.00</div>
            </div>
            <div class="kpi">
                <div class="label">Term Revenue</div>
                <div class="value" id="kpiTerm">GHS 0.00</div>
            </div>
            <div class="kpi">
                <div class="label">Transactions</div>
                <div class="value" id="kpiTxn">0</div>
            </div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-box">
            <canvas id="revenueChart"></canvas>
        </div>
        <div class="chart-box">
            <canvas id="levelChart"></canvas>
        </div>
    </div>

    <div id="adminChartError" style="display:none;margin-top:14px;color:#ef4444;font-size:13px;"></div>
</div>

</div>

<!-- RIGHT SIDE -->

<div class="activity-card">

<h3>Recent Activity</h3>

<ul class="activity-feed">

<?php if($notifications): ?>

<?php foreach($notifications as $note): ?>
<?php $meta = notificationIconMeta($note['title'] ?? '', $note['message'] ?? ''); ?>

<li>
    <div class="activity-item">
        <div class="activity-icon" style="background:<?php echo htmlspecialchars($meta['bg']); ?>;">
            <i class="fas <?php echo htmlspecialchars($meta['icon']); ?>"></i>
        </div>
        <div class="activity-content">
            <strong><?php echo htmlspecialchars($note['title']); ?></strong>
            <div><?php echo htmlspecialchars($note['message']); ?></div>
            <small><?php echo date("M d, H:i", strtotime($note['created_at'])); ?></small>
        </div>
    </div>

</li>

<?php endforeach; ?>

<?php else: ?>

<li>No recent activity</li>

<?php endif; ?>

</ul>

</div>

</div>

</div>

<script>

/* ================= LIVE CHARTS ================= */
let revenueChart = null;
let levelChart = null;
let timer = null;

const elUpdated = document.getElementById("adminUpdated");
const elTerm = document.getElementById("adminTerm");
const elToday = document.getElementById("kpiToday");
const elTermTotal = document.getElementById("kpiTerm");
const elTxn = document.getElementById("kpiTxn");
const elError = document.getElementById("adminChartError");

function fmtMoney(v){
    const n = Number(v || 0);
    return "GHS " + n.toFixed(2);
}

async function fetchLive(){
    const res = await fetch("api/dashboard_live.php?t=" + Date.now(), { cache: "no-store" });
    const data = await res.json();
    if(!data || !data.ok){
        throw new Error((data && data.error) ? data.error : "Failed to load live data.");
    }
    return data;
}

function makeGradient(ctx){
    const g = ctx.createLinearGradient(0, 0, 0, 320);
    g.addColorStop(0, "rgba(15, 61, 145, 0.25)");
    g.addColorStop(1, "rgba(15, 61, 145, 0.02)");
    return g;
}

function ensureCharts(data){
    if(typeof Chart === "undefined"){
        throw new Error("Chart library failed to load. Check internet access or CDN blocking.");
    }

    if(!revenueChart){
        const canvas = document.getElementById("revenueChart");
        const ctx = canvas.getContext("2d");
        const gradient = makeGradient(ctx);

        revenueChart = new Chart(ctx, {
            type: "line",
            data: {
                labels: (data.revenue && data.revenue.labels) ? data.revenue.labels : [],
                datasets: [{
                    label: "Revenue (GHS)",
                    data: (data.revenue && data.revenue.dailyTotals) ? data.revenue.dailyTotals : [],
                    borderColor: "#0f3d91",
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 0,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: "index", intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => fmtMoney(c.parsed.y)
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (v) => "GHS " + v }
                    }
                }
            }
        });
    }

    if(!levelChart){
        const ctx2 = document.getElementById("levelChart");
        levelChart = new Chart(ctx2, {
            type: "doughnut",
            data: {
                labels: (data.studentsByLevel && data.studentsByLevel.labels) ? data.studentsByLevel.labels : [],
                datasets: [{
                    label: "Students by Level",
                    data: (data.studentsByLevel && data.studentsByLevel.totals) ? data.studentsByLevel.totals : [],
                    backgroundColor: ["#0f3d91","#1d4ed8","#d4af37","#10b981","#f59e0b","#ef4444","#6b7280"],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "65%",
                plugins: {
                    legend: { position: "bottom" }
                }
            }
        });
    }
}

function updateCharts(data){
    const r = data.revenue || {};
    revenueChart.data.labels = r.labels || [];
    revenueChart.data.datasets[0].data = r.dailyTotals || [];
    revenueChart.update("none");

    const s = data.studentsByLevel || {};
    levelChart.data.labels = s.labels || [];
    levelChart.data.datasets[0].data = s.totals || [];
    levelChart.update("none");
}

async function refreshLive(){
    try{
        const data = await fetchLive();

        if(elTerm){
            const y = data.yearName ? data.yearName : "-";
            const t = data.termName ? data.termName : "-";
            elTerm.textContent = "Term: " + y + " / " + t;
        }
        if(elUpdated) elUpdated.textContent = data.updatedAt || "-";

        const r = data.revenue || {};
        if(elToday) elToday.textContent = fmtMoney(r.todayTotal);
        if(elTermTotal) elTermTotal.textContent = fmtMoney(r.termTotal);
        if(elTxn) elTxn.textContent = String(r.transactions || 0);

        if(elError){
            elError.style.display = "none";
            elError.textContent = "";
        }

        ensureCharts(data);
        updateCharts(data);

    } catch(e){
        if(elError){
            elError.style.display = "block";
            elError.textContent = e && e.message ? e.message : "Live chart error.";
        }
    }
}

function startLive(){
    if(timer) clearInterval(timer);
    refreshLive();
    timer = setInterval(refreshLive, 9000);
}

document.addEventListener("visibilitychange", () => {
    if(document.hidden){
        if(timer) clearInterval(timer);
        timer = null;
    } else {
        startLive();
    }
});

startLive();

/* ================= DARK MODE ================= */

const themeToggle=document.getElementById("themeToggle");

if(localStorage.getItem("theme")==="dark"){
document.body.classList.add("dark-mode");
themeToggle.innerHTML='<i class="fas fa-sun"></i>';
}

themeToggle.addEventListener("click",function(){

document.body.classList.toggle("dark-mode");

if(document.body.classList.contains("dark-mode")){
localStorage.setItem("theme","dark");
themeToggle.innerHTML='<i class="fas fa-sun"></i>';
}else{
localStorage.setItem("theme","light");
themeToggle.innerHTML='<i class="fas fa-moon"></i>';
}

});

/* ================= MOBILE MENU ================= */

const mobileBtn=document.getElementById("mobileMenuBtn");
const sidebar=document.querySelector(".sidebar");

mobileBtn.addEventListener("click",()=>{
sidebar.classList.toggle("active");
});

</script>

</body>
</html>

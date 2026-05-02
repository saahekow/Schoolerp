<?php
session_start();
require_once "../../config/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'accountant'){
    header("Location: ../auth/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

/* Total Students */
$totalStudents = $conn->query("
    SELECT COUNT(*) FROM students WHERE status='active'
")->fetchColumn();

/* Total Payments */
$totalPayments = $conn->query("
    SELECT SUM(total_amount) FROM payments
")->fetchColumn();

$totalPayments = $totalPayments ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>Accountant Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  .chart-grid{
      display:grid;
      grid-template-columns: 2fr 1fr;
      gap:18px;
      align-items:stretch;
  }
  .chart-box{
      position:relative;
      height:320px;
  }
  @media(max-width: 900px){
      .chart-grid{ grid-template-columns: 1fr; }
      .chart-box{ height:280px; }
  }
  .notice-box,
  .warning-box{
      padding:16px 18px;
      border-radius:10px;
      margin-bottom:18px;
      border:1px solid transparent;
  }
  .notice-box{
      background:#eff6ff;
      border-color:#bfdbfe;
      color:#1e3a8a;
  }
  .warning-box{
      background:#fff7ed;
      border-color:#fdba74;
      color:#9a3412;
  }
  .notice-title{
      font-weight:700;
      margin-bottom:6px;
  }
</style>
</head>
<body>

<?php include '../../include/accountant_sidebar.php'; ?>

<div class="main">

<div class="topbar">
    <button id="mobileMenuBtn" class="mobile-menu-btn">
    &#9776; Menu
</button>

<h2>Finance Dashboard</h2>
</div>

<div class="notice-box">
<div class="notice-title">Prompt Message</div>
<div>Use this dashboard to monitor live revenue activity, then move to payments, student accounts, or outstanding reports for detailed finance work.</div>
</div>

<div class="warning-box">
<div class="notice-title">Warning Message</div>
<div>All totals reflect live finance data. If figures look unexpected, confirm the active academic year and term before taking action.</div>
</div>

<div class="cards">

<div class="card blue">
<h3>Total Students</h3>
<p><?php echo $totalStudents; ?></p>
</div>

<div class="card green">
<h3>Total Revenue</h3>
<p>GHS <?php echo number_format($totalPayments,2); ?></p>
</div>

</div>

<div class="table-card" style="margin-top:25px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;color:var(--primary);">Live Payments</h3>
            <div style="margin-top:6px;color:var(--gray);font-size:12px;">
                <span id="liveTerm">Term: -</span>
                &nbsp;|&nbsp;
                Updated: <span id="liveUpdated">-</span>
            </div>
        </div>

        <div style="display:flex;gap:18px;flex-wrap:wrap;">
            <div style="min-width:120px;">
                <div style="font-size:12px;color:var(--gray);">Today</div>
                <div id="liveToday" style="font-weight:800;color:var(--dark);">GHS 0.00</div>
            </div>
            <div style="min-width:120px;">
                <div style="font-size:12px;color:var(--gray);">Term Total</div>
                <div id="liveTermTotal" style="font-weight:800;color:var(--dark);">GHS 0.00</div>
            </div>
            <div style="min-width:120px;">
                <div style="font-size:12px;color:var(--gray);">Transactions</div>
                <div id="liveTxn" style="font-weight:800;color:var(--dark);">0</div>
            </div>
        </div>
    </div>

    <div class="chart-grid" style="margin-top:18px;">
        <div class="chart-box">
            <canvas id="paymentsChart"></canvas>
        </div>
        <div class="chart-box">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <div id="liveError" style="display:none;margin-top:14px;color:#ef4444;font-size:13px;"></div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const mobileBtn = document.getElementById("mobileMenuBtn");
const sidebar = document.querySelector(".sidebar");

if(mobileBtn){
    mobileBtn.addEventListener("click", function(){
        sidebar.classList.toggle("active");
    });
}

const elUpdated = document.getElementById("liveUpdated");
const elTerm = document.getElementById("liveTerm");
const elToday = document.getElementById("liveToday");
const elTermTotal = document.getElementById("liveTermTotal");
const elTxn = document.getElementById("liveTxn");
const elError = document.getElementById("liveError");

let paymentsChart = null;
let categoryChart = null;
let timer = null;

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

function ensureCharts(data){
    if(typeof Chart === "undefined"){
        throw new Error("Chart library failed to load. Check internet access or CDN blocking.");
    }

    if(!paymentsChart){
        const ctx = document.getElementById("paymentsChart");
        paymentsChart = new Chart(ctx, {
            type: "line",
            data: {
                labels: data.labels,
                datasets: [{
                    label: "Daily Revenue (GHS)",
                    data: data.dailyTotals,
                    borderColor: "#0f3d91",
                    backgroundColor: "rgba(15, 61, 145, 0.16)",
                    fill: true,
                    tension: 0.35,
                    pointRadius: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => "GHS " + v
                        }
                    }
                }
            }
        });
    }

    if(!categoryChart){
        const ctx2 = document.getElementById("categoryChart");
        categoryChart = new Chart(ctx2, {
            type: "doughnut",
            data: {
                labels: data.categoryLabels || [],
                datasets: [{
                    label: "By Category",
                    data: data.categoryTotals || [],
                    backgroundColor: [
                        "#0f3d91","#1d4ed8","#d4af37","#10b981",
                        "#f59e0b","#ef4444","#6b7280","#7c3aed"
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: "bottom" }
                }
            }
        });
    }
}

function updateCharts(data){
    paymentsChart.data.labels = data.labels;
    paymentsChart.data.datasets[0].data = data.dailyTotals;
    paymentsChart.update("none");

    categoryChart.data.labels = data.categoryLabels || [];
    categoryChart.data.datasets[0].data = data.categoryTotals || [];
    categoryChart.update("none");
}

async function refreshLive(){
    try{
        const data = await fetchLive();

        if(elTerm){
            const y = data.yearName ? data.yearName : "-";
            const t = data.termName ? data.termName : "-";
            elTerm.textContent = "Term: " + y + " / " + t;
        }
        if(elUpdated) elUpdated.textContent = data.updatedAt;
        if(elToday) elToday.textContent = fmtMoney(data.todayTotal);
        if(elTermTotal) elTermTotal.textContent = fmtMoney(data.termTotal);
        if(elTxn) elTxn.textContent = String(data.transactions || 0);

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
    timer = setInterval(refreshLive, 8000);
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
</script>

</body>
</html>

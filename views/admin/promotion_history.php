<?php
session_start();
require_once "../../config/database.php";

if($_SESSION['role'] != 'admin'){
    exit();
}

$db = new Database();
$conn = $db->connect();

$query = "
    SELECT ph.*,
           u.full_name,
           c1.name as from_class,
           c2.name as to_class,
           ay.year_name
    FROM promotion_history ph
    JOIN students s ON ph.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN classes c1 ON ph.from_class_id = c1.id
    JOIN classes c2 ON ph.to_class_id = c2.id
    JOIN academic_years ay ON ph.academic_year_id = ay.id
";

$conditions = [];
$params = [];

if (!empty($_GET['student'])) {
    $conditions[] = "u.full_name LIKE :student";
    $params[':student'] = '%' . $_GET['student'] . '%';
}

if (!empty($_GET['status'])) {
    $conditions[] = "ph.status = :status";
    $params[':status'] = $_GET['status'];
}

if (!empty($_GET['class'])) {
    $conditions[] = "(ph.from_class_id = :class OR ph.to_class_id = :class)";
    $params[':class'] = (int)$_GET['class'];
}

if (!empty($_GET['year'])) {
    $conditions[] = "ph.academic_year_id = :year";
    $params[':year'] = (int)$_GET['year'];
}

if ($conditions) {
    $query .= " WHERE " . implode(' AND ', $conditions);
}

$query .= " ORDER BY ph.id DESC";

$historyStmt = $conn->prepare($query);
$historyStmt->execute($params);
$history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

$classes = $conn->query("SELECT id, name FROM classes ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$years = $conn->query("SELECT id, year_name FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.breadcrumb {
    font-size: 14px;
    margin-bottom: 10px;
    color: #4b5563;
}

.breadcrumb a {
    color: #2563eb;
    text-decoration: none;
    margin-right: 4px;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.table-container {
    overflow-x: auto;
    margin-top: 15px;
}

.styled-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    min-width: 700px;
}

.styled-table thead tr {
    background-color: #1f2937;
    color: #fff;
    text-align: left;
}

.styled-table th, .styled-table td {
    padding: 12px 14px;
    border: 1px solid #e5e7eb;
}

.styled-table tbody tr {
    background-color: #fff;
}

.styled-table tbody tr:nth-child(even) {
    background-color: #f3f4f6;
}

.styled-table tbody tr:hover {
    background-color: #e5e7eb;
}

.submit-btn {
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 8px 14px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.submit-btn:hover {
    background: #1d4ed8;
}

.notice-box,
.warning-box {
    padding: 14px 16px;
    border-radius: 10px;
    margin-bottom: 15px;
    border: 1px solid transparent;
}

.notice-box {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1e3a8a;
}

.warning-box {
    background: #fff7ed;
    border-color: #fdba74;
    color: #9a3412;
}

.notice-title {
    font-weight: 700;
    margin-bottom: 6px;
}
</style>

<div class="breadcrumb">
    <a href="dashboard.php">Dashboard</a> &gt;
    <a href="promotion_dashboard.php">Promotion Dashboard</a> &gt;
    <span>Promotion History</span>
</div>

<h2>Promotion History Log</h2>

<div class="notice-box">
    <div class="notice-title">Prompt Message</div>
    <div>Use the filters below to review promotion decisions by student, class, status, or academic year without changing any records.</div>
</div>

<div class="warning-box">
    <div class="notice-title">Warning Message</div>
    <div>This page is an audit trail. An average of N/A usually means the record was created before average-score logging was added.</div>
</div>

<form method="GET" style="margin-bottom:15px; display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
    <input type="text" name="student" placeholder="Student full name" value="<?php echo isset($_GET['student']) ? htmlspecialchars($_GET['student']) : ''; ?>" style="padding:6px; border:1px solid #ccc; border-radius:4px;" />
    <select name="status" style="padding:6px; border:1px solid #ccc; border-radius:4px;">
        <option value="">-- Status --</option>
        <option value="promoted" <?php echo (isset($_GET['status']) && $_GET['status'] == 'promoted') ? 'selected' : ''; ?>>Promoted</option>
        <option value="repeated" <?php echo (isset($_GET['status']) && $_GET['status'] == 'repeated') ? 'selected' : ''; ?>>Repeated</option>
        <option value="graduated" <?php echo (isset($_GET['status']) && $_GET['status'] == 'graduated') ? 'selected' : ''; ?>>Graduated</option>
    </select>
    <select name="class" style="padding:6px; border:1px solid #ccc; border-radius:4px;">
        <option value="">-- Class --</option>
        <?php foreach($classes as $c): ?>
            <option value="<?php echo $c['id']; ?>" <?php echo (isset($_GET['class']) && $_GET['class'] == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="year" style="padding:6px; border:1px solid #ccc; border-radius:4px;">
        <option value="">-- Year --</option>
        <?php foreach($years as $y): ?>
            <option value="<?php echo $y['id']; ?>" <?php echo (isset($_GET['year']) && $_GET['year'] == $y['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($y['year_name']); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="submit-btn">Filter</button>
    <a href="promotion_history.php" class="submit-btn" style="background:#6b7280">Reset</a>
</form>

<div class="table-container">
<table class="styled-table">
<thead>
<tr>
<th>Student</th>
<th>From</th>
<th>To</th>
<th>Status</th>
<th>Average</th>
<th>Academic Year</th>
<th>Date</th>
</tr>
</thead>
<tbody>
<?php if(empty($history)): ?>
<tr>
<td colspan="7" style="text-align:center; color:#6b7280;">No promotion history matches the selected filters yet.</td>
</tr>
<?php endif; ?>
<?php foreach($history as $row): ?>
<tr>
<td><?php echo htmlspecialchars($row['full_name']); ?></td>
<td><?php echo htmlspecialchars($row['from_class']); ?></td>
<td><?php echo htmlspecialchars($row['to_class']); ?></td>
<td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
<td><?php echo is_numeric($row['avg_score']) ? number_format($row['avg_score'], 2) : 'N/A'; ?></td>
<td><?php echo htmlspecialchars($row['year_name']); ?></td>
<td><?php echo htmlspecialchars($row['promoted_at']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

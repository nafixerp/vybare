<?php
$pageTitle = 'HR / Staff';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$totalStaff = $db->query("SELECT COUNT(*) as c FROM staff WHERE removed != 'Y' OR removed IS NULL")->fetch()['c'];
$activeToday = $db->query("SELECT COUNT(DISTINCT scode) as c FROM staff_log WHERE tdate = CURDATE()")->fetch()['c'];
?>
<div class="page-header">
    <h1>Staff / HR</h1>
    <div class="btn-group">
        <a href="staff.php" class="btn btn-primary">Staff List</a>
        <a href="attendance.php" class="btn btn-success">Attendance</a>
        <a href="leave.php" class="btn btn-warning">Leave Mgmt</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><h3>Total Staff</h3><div class="value"><?= $totalStaff ?></div></div>
    <div class="stat-card success"><h3>Present Today</h3><div class="value"><?= $activeToday ?></div></div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

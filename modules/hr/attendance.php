<?php
$pageTitle = 'Attendance';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$dateFilter = $_GET['date'] ?? date('Y-m-d');

$logs = $db->prepare("SELECT l.scode, l.tdate, l.ttime, l.status, s.name
    FROM staff_log l LEFT JOIN staff s ON l.scode = s.code
    WHERE l.tdate = ? ORDER BY l.ttime");
$logs->execute([$dateFilter]);
$logs = $logs->fetchAll();
?>
<div class="page-header"><h1>Attendance</h1></div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <div class="form-group"><label>Date</label><input type="date" name="date" class="form-control" value="<?= $dateFilter ?>"></div>
        <button type="submit" class="btn btn-primary">View</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Staff Code</th><th>Name</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= sanitize($l['scode']) ?></td>
                        <td><?= sanitize($l['name'] ?? '') ?></td>
                        <td><?= formatDate($l['tdate']) ?></td>
                        <td><?= sanitize($l['ttime'] ?? '') ?></td>
                        <td><?= $l['status'] === 'I' ? 'In' : ($l['status'] === 'O' ? 'Out' : sanitize($l['status'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center">No attendance records for this date</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

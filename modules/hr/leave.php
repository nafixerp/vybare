<?php
$pageTitle = 'Leave Management';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$month = $_GET['month'] ?? date('Y-m');
$staffFilter = $_GET['staff'] ?? '';

$where = "YEAR(l.tdate) = ? AND MONTH(l.tdate) = ?";
$params = [substr($month, 0, 4), substr($month, 5, 2)];
if ($staffFilter) { $where .= " AND l.staff = ?"; $params[] = $staffFilter; }

$stmt = $db->prepare("SELECT l.tdate, l.staff, l.leave as leavedays, s.name
    FROM staffleave l LEFT JOIN staff s ON l.staff = s.code WHERE $where ORDER BY l.tdate, s.name");
$stmt->execute($params);
$leaves = $stmt->fetchAll();

$staffList = $db->query("SELECT code, name FROM staff WHERE removed != 'Y' OR removed IS NULL ORDER BY name")->fetchAll();
?>
<div class="page-header"><h1>Leave Management</h1></div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <div class="form-group"><label>Month</label><input type="month" name="month" class="form-control" value="<?= $month ?>"></div>
        <div class="form-group"><label>Staff</label>
            <select name="staff" class="form-control">
                <option value="">All Staff</option>
                <?php foreach ($staffList as $s): ?>
                    <option value="<?= sanitize($s['code']) ?>" <?= $staffFilter === $s['code'] ? 'selected' : '' ?>><?= sanitize($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Date</th><th>Staff</th><th class="text-right">Leave Days</th></tr></thead>
                <tbody>
                <?php $totalLeave = 0; foreach ($leaves as $l): $totalLeave += $l['leavedays']; ?>
                    <tr>
                        <td><?= formatDate($l['tdate']) ?></td>
                        <td><?= sanitize($l['name'] ?? $l['staff']) ?></td>
                        <td class="text-right"><?= number_format($l['leavedays'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:bold"><td colspan="2" class="text-right">Total:</td><td class="text-right"><?= number_format($totalLeave, 2) ?></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

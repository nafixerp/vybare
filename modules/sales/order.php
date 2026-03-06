<?php
$pageTitle = 'Sales Orders';
require_once __DIR__ . '/../../includes/header.php';
requireLogin();
$db = Database::getConnection();

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if ($search) { $where .= " AND (o.docno LIKE ? OR o.cname LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status !== '') { $where .= " AND o.status = ?"; $params[] = $status; }

$query = "SELECT o.slno, o.tdate, o.docno, o.ccode, o.cname, o.billamt, o.discount,
                 o.duedate, o.status, o.smcode, sm.name as smanname
          FROM sorderm o
          LEFT JOIN sman sm ON o.smcode = sm.code
          WHERE $where ORDER BY o.slno DESC";

$result = paginate($db, $query, $params, $page);
?>
<div class="page-header">
    <h1>Sales Orders</h1>
</div>

<div class="filter-bar">
    <form method="GET" class="form-inline">
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= sanitize($search) ?>">
        <select name="status" class="form-control">
            <option value="">All Status</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Pending</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Completed</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Doc No</th><th>Date</th><th>Customer</th><th>Salesman</th>
                    <th>Due Date</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($result['data'] as $o): ?>
                    <tr>
                        <td><?= sanitize($o['docno']) ?></td>
                        <td><?= formatDate($o['tdate']) ?></td>
                        <td><?= sanitize($o['cname']) ?></td>
                        <td><?= sanitize($o['smanname'] ?? '') ?></td>
                        <td><?= formatDate($o['duedate']) ?></td>
                        <td class="text-right"><?= formatCurrency($o['billamt'] ?? 0) ?></td>
                        <td><?= $o['status'] == 0 ? '<span style="color:orange">Pending</span>' : '<span style="color:green">Completed</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
